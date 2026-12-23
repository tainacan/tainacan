<?php
/**
 * Opt-in migration for thumbnails stored outside item folders.
 *
 * @package Tainacan
 */

namespace Tainacan\Helpers;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

use Tainacan\Entities\Collection;
use Tainacan\Media;
use Tainacan\Private_Files;
use Tainacan\Repositories\Collections;
use Tainacan\Repositories\Logs;

/**
 * Manual item thumbnail migration shared by Management Tools and WP-CLI.
 * Only cursors and totals travel with the job. Each original carries its own
 * move decision until the entire item scan has finished.
 */
class Thumbnail_Migration {
	/** Only verified Move copies enter this queue. Keep decisions stay local to one run. */
	private const PENDING = '_tnc_thumbnail_move_pending';

	private const COMPANIONS = [ 'original_image', 'source_image', 'thumb', 'animated_video', 'animated_video_poster' ];

	/**
	 * User-selected operation.
	 *
	 * @var string
	 */
	private $mode;

	/**
	 * Only inspect the source files.
	 *
	 * @var bool
	 */
	private $dry_run;

	/**
	 * Run marker, cursors and counters persisted across workers.
	 *
	 * @var array
	 */
	private $state;

	/**
	 * Item and attachment changes for the current batch.
	 *
	 * @var string[]
	 */
	public $log = [];

	/**
	 * Failures for the current batch.
	 *
	 * @var string[]
	 */
	public $errors = [];

	/**
	 * Start a migration or restore a background job.
	 *
	 * @param string $mode    Either copy or move.
	 * @param array  $state   Previous get_state() result.
	 * @param bool   $dry_run Check files without creating copies or markers.
	 */
	public function __construct( $mode, array $state = [], $dry_run = false ) {
		$this->mode    = $mode;
		$this->dry_run = $dry_run;
		$this->state   = $state ? $state : [
			'marker'         => '_tnc_thumbnail_move_' . wp_generate_uuid4(),
			'cursor'         => 0,
			'cleanup_cursor' => 0,
			'scanned'        => false,
			'copied'         => 0,
			'skipped'        => 0,
			'failed'         => 0,
			'deleted'        => 0,
			'kept'           => 0,
			'delete_failed'  => 0,
			'manual_files'   => 0,
			'manual_records' => 0,
		];
	}

	/** Return the state to save before yielding to another worker. */
	public function get_state() {
		return $this->state;
	}

	/** Match item posts independently of collection visibility and registration. */
	private function item_pattern() {
		return '^' . Collection::$db_identifier_prefix . '[0-9]+' . Collection::$db_identifier_sufix . '$';
	}

	/** Count references once for the copy step progress bar. */
	public function count_items() {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID = m.post_id
			 WHERE m.meta_key = '_thumbnail_id' AND p.post_type REGEXP %s",
				$this->item_pattern()
			)
		);
	}

	/** Count distinct marked attachments for the cleanup progress bar. */
	public function count_originals() {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM $wpdb->postmeta WHERE meta_key IN (%s, %s)",
				$this->state['marker'],
				self::PENDING
			)
		);
	}

	/**
	 * Include all item statuses. Updating the existing reference leaves its meta_id unchanged.
	 *
	 * @param int $limit Maximum references to inspect.
	 * @return int References examined, including failures and skips.
	 * @throws \RuntimeException If the scan fails or a marker cannot be saved.
	 */
	public function copy_batch( $limit ) {
		global $wpdb;
		$this->log    = [];
		$this->errors = [];

		if ( 'move' === $this->mode && ! isset( $this->state['previous'] ) ) {
			// Never adopt candidates first recorded by another worker after our scan began.
			$this->state['previous'] = (int) $wpdb->get_var( "SELECT MAX(meta_id) FROM $wpdb->postmeta" );
		}

		// Drive the join from the meta_id cursor. Starting with posts can force
		// a temporary table and a sort of all remaining references on every batch.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT m.meta_id, m.post_id, m.meta_value, p.post_type
				 FROM $wpdb->postmeta m STRAIGHT_JOIN $wpdb->posts p ON p.ID = m.post_id
				 WHERE m.meta_key = '_thumbnail_id' AND m.meta_id > %d AND p.post_type REGEXP %s
				 ORDER BY m.meta_id LIMIT %d",
				$this->state['cursor'],
				$this->item_pattern(),
				$limit
			)
		);
		if ( $wpdb->last_error ) {
			throw new \RuntimeException( esc_html__( 'Could not read item thumbnails. Cleanup stopped.', 'tainacan' ) );
		}
		_prime_post_caches( array_merge( wp_list_pluck( $rows, 'post_id' ), array_map( 'absint', wp_list_pluck( $rows, 'meta_value' ) ) ), false );
		foreach ( $rows as $row ) {
			$this->state['cursor'] = (int) $row->meta_id;
			$item_id               = (int) $row->post_id;
			$id                    = (int) $row->meta_value;
			$collection_id         = Collections::get_instance()->get_id_by_db_identifier( $row->post_type );
			$source                = $id > 0 ? get_post( $id ) : null;
			try {
				if ( ! $source || 'attachment' !== $source->post_type || ! wp_attachment_is_image( $id )
					|| ! $collection_id || Collection::get_post_type() !== get_post_type( $collection_id ) ) {
					throw new \RuntimeException( esc_html__( 'Invalid image attachment or collection.', 'tainacan' ) );
				}
				$uploads = wp_get_upload_dir();
				$dir     = $uploads['basedir'] . Private_Files::get_instance()->get_item_upload_subdir( $collection_id, $item_id );
				$file    = get_attached_file( $id, true );
				if ( $file && wp_normalize_path( dirname( $file ) ) === wp_normalize_path( $dir ) ) {
					// A parentless original could otherwise be deleted when another item copies it.
					if ( ! $source->post_parent ) {
						$this->mark( $source, $item_id, 'in_use' );
					}
					++$this->state['skipped'];
					continue;
				}
				$new_id = $this->copy_image( $source, $item_id, $dir, $file, $uploads );
			} catch ( \RuntimeException $error ) {
				++$this->state['failed'];
				/* translators: 1: item ID, 2: original attachment ID, 3: error message */
				$this->errors[] = sprintf( __( 'Item %1$d, attachment %2$d. %3$s', 'tainacan' ), $item_id, $id, $error->getMessage() );
				if ( $source && 'attachment' === $source->post_type ) {
					$this->mark( $source, $item_id, 'blocked' );
				}
				continue;
			}

			++$this->state['copied'];
			if ( $this->dry_run ) {
				/* translators: 1: item ID, 2: original attachment ID */
				$this->log[] = sprintf( __( 'Item %1$d would receive a copy of attachment %2$d.', 'tainacan' ), $item_id, $id );
				continue;
			}
			$this->mark( $source, $item_id, '', $new_id );
			/* translators: 1: item ID, 2: new attachment ID, 3: original attachment ID */
			$this->log[] = sprintf( __( 'Item %1$d now uses attachment %2$d, copied from %3$d.', 'tainacan' ), $item_id, $new_id, $id );
		}
		$this->state['scanned'] = count( $rows ) < $limit;
		return count( $rows );
	}

	/**
	 * A source with a parent becomes eligible only when the owner itself succeeds.
	 * A failed reference vetoes deletion regardless of processing order.
	 *
	 * @param \WP_Post $source Original attachment.
	 * @param int      $item_id Item being processed.
	 * @param string   $retain Optional reason to keep this attachment.
	 * @param int      $copy_id Verified copy belonging to this item.
	 * @throws \RuntimeException If the deletion decision cannot be saved.
	 */
	private function mark( $source, $item_id, $retain = '', $copy_id = 0 ) {
		if ( 'move' !== $this->mode || $this->dry_run ) {
			return;
		}
		$key      = $this->state['marker'];
		$previous = get_post_meta( $source->ID, $key, true );
		$parent   = (int) $source->post_parent;
		if ( 'blocked' === $previous || 'in_use' === $previous ) {
			return;
		}
		$pending = get_post_meta( $source->ID, self::PENDING, true );
		if ( $retain ) {
			// A failed or still-needed reference vetoes even a previous Move's retry.
			if ( $pending && ! delete_post_meta( $source->ID, self::PENDING ) ) {
				throw new \RuntimeException( esc_html__( 'Could not cancel a pending deletion. Cleanup stopped.', 'tainacan' ) );
			}
			$value = $retain;
		} elseif ( $pending ) {
			return;
		} elseif ( ! $parent || $parent === $item_id ) {
			$value = wp_json_encode(
				[
					'run'    => $key,
					'source' => $this->source_identity( $source ),
					'item'   => $item_id,
					'copy'   => $copy_id,
					'file'   => get_post_meta( $copy_id, '_wp_attached_file', true ),
				]
			);
			if ( ! $value || ! add_post_meta( $source->ID, self::PENDING, wp_slash( $value ), true ) ) {
				throw new \RuntimeException( esc_html__( 'Could not queue the original attachment. Cleanup stopped.', 'tainacan' ) );
			}
			if ( 'other' === $previous ) {
				delete_post_meta( $source->ID, $key );
			}
			return;
		} else {
			$value = 'other';
		}
		if ( $value !== $previous && ! update_post_meta( $source->ID, $key, wp_slash( $value ) ) ) {
			throw new \RuntimeException( esc_html__( 'Could not record the original attachment. Cleanup stopped.', 'tainacan' ) );
		}
	}

	/**
	 * Delete once per original, only after the last successful scan query.
	 *
	 * @param int $limit Maximum number of originals to review.
	 * @return int Number of markers reviewed.
	 * @throws \RuntimeException If the markers cannot be read.
	 */
	public function delete_batch( $limit ) {
		global $wpdb;
		$this->log    = [];
		$this->errors = [];
		if ( 'move' !== $this->mode || $this->dry_run || ! $this->state['scanned'] ) {
			return 0;
		}
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT meta_id, post_id, meta_key, meta_value FROM $wpdb->postmeta
				 WHERE meta_key IN (%s, %s) AND meta_id > %d ORDER BY meta_id LIMIT %d",
				$this->state['marker'],
				self::PENDING,
				$this->state['cleanup_cursor'],
				$limit
			)
		);
		if ( $wpdb->last_error ) {
			throw new \RuntimeException( esc_html__( 'Could not read the list of original attachments.', 'tainacan' ) );
		}
		// Load the originals, their replacements and the owning items in one batch.
		$ids = wp_list_pluck( $rows, 'post_id' );
		foreach ( $rows as $row ) {
			if ( self::PENDING === $row->meta_key ) {
				$row->entry = json_decode( $row->meta_value, true );
				if ( is_int( $row->entry['item'] ?? null ) && is_int( $row->entry['copy'] ?? null ) ) {
					$ids[] = $row->entry['item'];
					$ids[] = $row->entry['copy'];
				}
			}
		}
		_prime_post_caches( $ids, false );
		foreach ( $rows as $row ) {
			$this->state['cleanup_cursor'] = (int) $row->meta_id;
			$id                            = (int) $row->post_id;
			$pending                       = self::PENDING === $row->meta_key;
			$retry                         = $pending && ( $row->entry['run'] ?? '' ) !== $this->state['marker'];
			if ( $retry && $row->meta_id > ( $this->state['previous'] ?? 0 ) ) {
				continue;
			}
			if ( ! $pending || ! $this->can_delete( $id, $row->entry ) ) {
				++$this->state['kept'];
				if ( 'blocked' === $row->meta_value ) {
					/* translators: %d: attachment ID */
					$this->log[] = sprintf( __( 'Kept attachment %d because a copy failed.', 'tainacan' ), $id );
				} elseif ( 'in_use' === $row->meta_value ) {
					/* translators: %d: attachment ID */
					$this->log[] = sprintf( __( 'Kept attachment %d because another item already uses it in its own folder.', 'tainacan' ), $id );
				} elseif ( $pending ) {
					/* translators: %d: attachment ID */
					$this->log[] = sprintf( __( 'Kept attachment %d because the original or its replacement changed. Review it manually.', 'tainacan' ), $id );
				} else {
					/* translators: %d: attachment ID */
					$this->log[] = sprintf( __( 'Kept attachment %d because its owner did not participate.', 'tainacan' ), $id );
				}
				delete_post_meta( $id, $row->meta_key, wp_slash( $row->meta_value ) );
				continue;
			}

			if ( $retry ) {
				/* translators: %d: attachment ID */
				$this->log[] = sprintf( __( 'Retrying pending deletion of original attachment %d.', 'tainacan' ), $id );
			}
			$file      = get_attached_file( $id, true );
			$remaining = $this->delete_original( $id, $file );
			if ( false === $remaining ) {
				// Core deletes postmeta before deleting the post. A database failure
				// between those operations can leave a record with no retry marker.
				if ( get_post_meta( $id, self::PENDING, true ) !== $row->meta_value ) {
					++$this->state['manual_records'];
					/* translators: 1: attachment ID, 2: file path relative to uploads */
					$this->errors[] = sprintf( __( 'WordPress kept attachment record %1$d but lost its deletion information. Review the record and “%2$s” in uploads manually. Move cannot retry this deletion.', 'tainacan' ), $id, $this->report_path( $file ) );
					continue;
				}
				// Leave the same row behind the cursor. Only a new Move may retry it.
				++$this->state['delete_failed'];
				/* translators: %d: attachment ID */
				$this->errors[] = sprintf( __( 'Original attachment %d could not be deleted. Resolve the problem and run Move again to retry.', 'tainacan' ), $id );
				continue;
			}
			++$this->state['deleted'];
			if ( $remaining ) {
				$this->state['manual_files'] += count( $remaining );
				foreach ( $remaining as $path ) {
					/* translators: 1: former attachment ID, 2: file path relative to uploads */
					$this->errors[] = sprintf( __( 'WordPress deleted attachment record %1$d but left “%2$s” in uploads. Check whether the file is still needed before removing it manually. Move will not retry this file.', 'tainacan' ), $id, $path );
				}
			} else {
				/* translators: %d: attachment ID */
				$this->log[] = sprintf( __( 'Deleted original attachment %d.', 'tainacan' ), $id );
			}
		}
		return count( $rows );
	}

	/**
	 * Revalidate the original and its replacement, including after an interruption.
	 *
	 * @param int        $id    Original attachment ID.
	 * @param array|null $entry Saved Move decision.
	 * @return bool Whether this attachment is still eligible.
	 */
	private function can_delete( $id, $entry ) {
		$source = get_post( $id );
		if ( ! $source || 'attachment' !== $source->post_type
			|| ! is_int( $entry['item'] ?? null ) || $entry['item'] <= 0
			|| ! is_int( $entry['copy'] ?? null ) || $entry['copy'] <= 0 || $entry['copy'] === $id
			|| $this->source_identity( $source ) !== ( $entry['source'] ?? '' )
			|| ( $source->post_parent && (int) $source->post_parent !== $entry['item'] ) ) {
			return false;
		}
		$item_id       = $entry['item'];
		$copy_id       = $entry['copy'];
		$copy          = get_attached_file( $copy_id, true );
		$collection_id = Collections::get_instance()->get_id_by_db_identifier( get_post_type( $item_id ) );
		return $collection_id && Collection::get_post_type() === get_post_type( $collection_id )
			&& 'attachment' === get_post_type( $copy_id ) && wp_attachment_is_image( $copy_id )
			&& $copy && is_file( $copy ) && ! is_link( $copy ) && realpath( $copy ) !== realpath( get_attached_file( $id, true ) )
			&& get_post_meta( $copy_id, '_wp_attached_file', true ) === ( $entry['file'] ?? '' )
			&& (int) wp_get_post_parent_id( $copy_id ) === $item_id
			&& (int) get_post_meta( $item_id, '_thumbnail_id', true ) === $copy_id
			&& wp_normalize_path( dirname( $copy ) ) === wp_normalize_path( wp_get_upload_dir()['basedir'] . Private_Files::get_instance()->get_item_upload_subdir( $collection_id, $item_id ) );
	}

	/**
	 * Do not delete a file that was replaced or reparented between phases.
	 *
	 * @param \WP_Post $source Original attachment.
	 * @return string Parent and path at the time of the copy.
	 */
	private function source_identity( $source ) {
		return $source->post_parent . ':' . get_post_meta( $source->ID, '_wp_attached_file', true );
	}

	/**
	 * WordPress returns the deleted post even if some files could not be removed.
	 *
	 * @param int    $id   Original attachment ID.
	 * @param string $file Local file before WordPress removes the metadata.
	 * @return string[]|false Remaining paths relative to uploads, or false if the record remains.
	 */
	private function delete_original( $id, $file ) {
		if ( ! $file || get_attached_file( $id ) !== $file ) {
			return false;
		}
		$meta    = wp_get_attachment_metadata( $id, true );
		$backups = get_post_meta( $id, '_wp_attachment_backup_sizes', true );
		if ( ! $meta || ! wp_attachment_is_image( $id ) ) {
			return false;
		}
		$names = wp_list_pluck( $meta['sizes'] ?? [], 'file' );
		if ( is_array( $backups ) ) {
			$names = array_merge( $names, wp_list_pluck( $backups, 'file' ) );
		}
		$names[] = wp_basename( $file );
		$names   = array_merge( $names, array_intersect_key( $meta, array_flip( self::COMPANIONS ) ) );
		wp_delete_attachment( $id, true );
		if ( get_post( $id ) ) {
			return false;
		}
		// No record remains. Never schedule a raw path for later deletion.
		$remaining = [];
		foreach ( array_unique( array_filter( $names ) ) as $name ) {
			$path = dirname( $file ) . '/' . $name;
			if ( file_exists( $path ) ) {
				$remaining[] = $this->report_path( $path );
			}
		}
		return $remaining;
	}

	/**
	 * Keep each uploads-relative path on a single log line.
	 *
	 * @param string $path Local file path.
	 * @return string
	 */
	private function report_path( $path ) {
		return str_replace( [ "\r", "\n" ], '', _wp_relative_upload_path( $path ) );
	}

	/** Explain completed changes in the process output and WP-CLI. */
	public function summary() {
		$s = $this->state;
		if ( $this->dry_run ) {
			/* translators: %d: number of thumbnails that could be copied */
			$output = sprintf( _n( 'Dry run. %d thumbnail could be copied.', 'Dry run. %d thumbnails could be copied.', $s['copied'], 'tainacan' ), $s['copied'] );
			if ( 'move' === $this->mode ) {
				$count = $this->count_originals();
				/* translators: %d: pending records from earlier Move runs */
				$output .= ' ' . sprintf( _n( '%d pending deletion would be reviewed.', '%d pending deletions would be reviewed.', $count, 'tainacan' ), $count );
			}
			$output .= ' ' . __( 'No files or records changed.', 'tainacan' );
		} else {
			$output = 'move' === $this->mode ? __( 'Move finished.', 'tainacan' ) : __( 'Copy finished.', 'tainacan' );
			/* translators: %d: number of items that received a copy */
			$output .= ' ' . sprintf( _n( '%d item received a new thumbnail.', '%d items received a new thumbnail.', $s['copied'], 'tainacan' ), $s['copied'] );
		}
		if ( $s['skipped'] ) {
			/* translators: %d: number of skipped thumbnails */
			$output .= ' ' . sprintf( _n( '%d thumbnail was already in the item folder.', '%d thumbnails were already in item folders.', $s['skipped'], 'tainacan' ), $s['skipped'] );
		}
		if ( $s['failed'] ) {
			/* translators: %d: number of failed copies */
			$output .= ' ' . sprintf( _n( '%d copy failed.', '%d copies failed.', $s['failed'], 'tainacan' ), $s['failed'] );
		}
		if ( $this->dry_run ) {
			return $output;
		}
		if ( 'move' === $this->mode ) {
			/* translators: %d: number of deleted attachment records */
			$output .= ' ' . sprintf( _n( 'Deleted %d original attachment record.', 'Deleted %d original attachment records.', $s['deleted'], 'tainacan' ), $s['deleted'] );
			if ( $s['kept'] ) {
				/* translators: %d: number of originals kept */
				$output .= ' ' . sprintf( _n( 'Kept %d original attachment.', 'Kept %d original attachments.', $s['kept'], 'tainacan' ), $s['kept'] );
			}
			if ( $s['delete_failed'] ) {
				/* translators: %d: number of failed deletions */
				$output .= ' ' . sprintf( _n( '%d deletion is pending. Run Move again to retry.', '%d deletions are pending. Run Move again to retry.', $s['delete_failed'], 'tainacan' ), $s['delete_failed'] );
			}
			if ( $s['manual_records'] ) {
				/* translators: %d: number of records that lost their retry markers */
				$output .= ' ' . sprintf( _n( '%d attachment record needs manual review. Move cannot retry its deletion.', '%d attachment records need manual review. Move cannot retry their deletion.', $s['manual_records'], 'tainacan' ), $s['manual_records'] );
			}
			if ( $s['manual_files'] ) {
				/* translators: %d: number of files left after their attachment records were removed */
				$output .= ' ' . sprintf( _n( 'WordPress left %d file without an attachment record.', 'WordPress left %d files without attachment records.', $s['manual_files'], 'tainacan' ), $s['manual_files'] );
				$output .= ' ' . __( 'Review the reported paths before manual removal. Move will not retry these files.', 'tainacan' );
			}
			if ( $s['deleted'] ) {
				$output .= ' ' . __( 'Check links and featured images that used the original attachments.', 'tainacan' );
			}
		} else {
			$output .= ' ' . __( 'All originals were kept.', 'tainacan' );
		}
		if ( ( 'copy' === $this->mode && $s['copied'] ) || $s['kept'] || $s['delete_failed'] || $s['manual_files'] || $s['manual_records'] || $s['failed'] ) {
			$output .= ' ' . __( 'Originals left outside item folders may still be public.', 'tainacan' );
		}
		return $output;
	}

	/**
	 * Reuse existing sizes and edits byte-for-byte, including shared size filenames.
	 *
	 * @param \WP_Post $source  Original attachment.
	 * @param int      $item_id Destination item ID.
	 * @param string   $dir     Destination folder.
	 * @param string   $file    Local path of the original.
	 * @param array    $uploads Current WordPress upload directory information.
	 * @return int New attachment ID or zero for a dry run.
	 * @throws \RuntimeException If the copy or reference update fails.
	 */
	private function copy_image( $source, $item_id, $dir, $file, $uploads ) {
		$id      = $source->ID;
		$meta    = wp_get_attachment_metadata( $id, true );
		$backups = get_post_meta( $id, '_wp_attachment_backup_sizes', true );
		$base    = realpath( $uploads['basedir'] );
		if ( ! $base || ! $file || 0 !== strpos( (string) realpath( $file ), $base . DIRECTORY_SEPARATOR )
			|| ! is_file( $file ) || ! $meta || ! wp_get_image_mime( $file ) ) {
			throw new \RuntimeException( esc_html__( 'The local image or its metadata is missing or invalid.', 'tainacan' ) );
		}
		if ( ! $this->dry_run && ( ! wp_mkdir_p( $dir ) || 0 !== strpos( realpath( $dir ), $base . DIRECTORY_SEPARATOR ) ) ) {
			throw new \RuntimeException( esc_html__( 'Could not create the item folder.', 'tainacan' ) );
		}
		$copies = [];
		$new_id = 0;
		try {
			$copy = function ( $name ) use ( &$copies, $dir, $file ) {
				return $this->copy_file( $name, dirname( $file ), $dir, $copies );
			};

			$target       = $dir . '/' . $copy( wp_basename( $file ) );
			$meta['file'] = _wp_relative_upload_path( $target );
			foreach ( $meta['sizes'] ?? [] as $key => $size ) {
				$meta['sizes'][ $key ]['file'] = $copy( $size['file'] ?? '' );
			}
			foreach ( self::COMPANIONS as $key ) {
				if ( ! empty( $meta[ $key ] ) ) {
					$meta[ $key ] = $copy( $meta[ $key ] );
				}
			}
			if ( is_array( $backups ) ) {
				foreach ( $backups as $key => $size ) {
					$backups[ $key ]['file'] = $copy( $size['file'] ?? '' );
				}
			}
			if ( $this->dry_run ) {
				return 0;
			}

			$new_id = $this->register_copy( $source, $item_id, $target, $uploads['baseurl'] . '/' . $meta['file'] );
			$alt    = get_post_meta( $id, '_wp_attachment_image_alt', true );
			if ( ! $new_id || get_attached_file( $new_id, true ) !== $target || (int) wp_get_post_parent_id( $new_id ) !== $item_id
				|| ( (int) $source->post_parent !== $item_id && ! Media::is_item_thumbnail( $new_id ) )
			) {
				throw new \RuntimeException( esc_html__( 'Could not register the new attachment in the item folder.', 'tainacan' ) );
			}
			if ( ! wp_update_attachment_metadata( $new_id, wp_slash( $meta ) )
				|| ( $backups && ! update_post_meta( $new_id, '_wp_attachment_backup_sizes', wp_slash( $backups ) ) )
				|| ( '' !== $alt && ! update_post_meta( $new_id, '_wp_attachment_image_alt', wp_slash( $alt ) ) )
			) {
				throw new \RuntimeException( esc_html__( 'Could not save the new attachment metadata.', 'tainacan' ) );
			}
			if ( (int) get_post_meta( $item_id, '_thumbnail_id', true ) !== $id
				|| ! update_post_meta( $item_id, '_thumbnail_id', $new_id, $id ) ) {
				throw new \RuntimeException( esc_html__( 'Could not save the new thumbnail or the item changed.', 'tainacan' ) );
			}

			$this->update_preview_cache( $item_id, $id, $new_id );
		} catch ( \RuntimeException $error ) {
			if ( $new_id && (int) get_post_meta( $item_id, '_thumbnail_id', true ) === $new_id ) {
				throw $error;
			}
			if ( $new_id ) {
				wp_delete_attachment( $new_id, true );
			}
			foreach ( $copies as $name ) {
				wp_delete_file_from_directory( "$dir/$name", $dir );
			}
			throw $error;
		}

		return $new_id;
	}

	/**
	 * Copy a local file once even if several registered sizes share it.
	 *
	 * @param string $name   Source basename.
	 * @param string $from   Source folder.
	 * @param string $dir    Item folder.
	 * @param array  $copies Map from original to destination filenames.
	 * @return string Destination filename.
	 * @throws \RuntimeException If a file is invalid or cannot be copied.
	 */
	private function copy_file( $name, $from, $dir, &$copies ) {
		if ( ! is_string( $name ) || ! $name || wp_basename( wp_normalize_path( $name ) ) !== $name
			|| ! preg_match( '#^(image|video)/#', (string) wp_check_filetype( $name )['type'] ) ) {
			throw new \RuntimeException( esc_html__( 'Invalid attachment filename.', 'tainacan' ) );
		}
		if ( isset( $copies[ $name ] ) ) {
			return $copies[ $name ];
		}
		$path = $from . '/' . $name;
		if ( ! is_file( $path ) || ! is_readable( $path ) || is_link( $path ) ) {
			throw new \RuntimeException( esc_html__( 'An image file or size is missing or unreadable.', 'tainacan' ) );
		}
		if ( $this->dry_run ) {
			return $name;
		}
		$target = file_exists( "$dir/$name" ) ? wp_unique_filename( $dir, $name ) : $name;
		// Exclusive creation protects files uploaded while this batch is running.
		$out = @fopen( "$dir/$target", 'xb' );
		if ( ! $out ) {
			throw new \RuntimeException( esc_html__( 'Could not create an image file.', 'tainacan' ) );
		}
		$copies[ $name ] = $target;
		$in              = @fopen( $path, 'rb' );
		$bytes           = $in ? stream_copy_to_stream( $in, $out ) : false;
		fclose( $out );
		if ( $in ) {
			fclose( $in );
		}
		if ( ! $bytes || filesize( $path ) !== $bytes ) {
			throw new \RuntimeException( esc_html__( 'Could not copy the complete image file.', 'tainacan' ) );
		}
		return $target;
	}

	/**
	 * Register the copy as a child of the destination item.
	 *
	 * @param \WP_Post $source  Original attachment.
	 * @param int      $item_id Destination item ID.
	 * @param string   $target Absolute path of the copy.
	 * @param string   $url     URL of the copy.
	 * @return int Attachment ID or zero on failure.
	 */
	private function register_copy( $source, $item_id, $target, $url ) {
		$data = [
			'post_title'     => $source->post_title,
			'post_excerpt'   => $source->post_excerpt,
			'post_content'   => $source->post_content,
			'post_mime_type' => $source->post_mime_type,
			'post_status'    => 'inherit',
			'guid'           => $url,
			'context'        => (int) $source->post_parent === $item_id ? '' : Media::ITEM_THUMBNAIL_CONTEXT,
		];
		// The activity hook loads all readable collections and throws on a private
		// collection without a CLI user. The migration logs each old/new pair.
		$hook    = [ Logs::get_instance(), 'insert_attachment' ];
		$restore = remove_action( 'add_attachment', $hook );
		try {
			return wp_insert_attachment( wp_slash( $data ), $target, $item_id );
		} finally {
			if ( $restore ) {
				add_action( 'add_attachment', $hook );
			}
		}
	}

	/**
	 * Replace matching oEmbed entries without contacting the provider.
	 *
	 * @param int $item_id Item whose reference was just changed.
	 * @param int $id      Original attachment ID.
	 * @param int $new_id  New attachment ID.
	 * @throws \RuntimeException If a cached reference could not be updated.
	 */
	private function update_preview_cache( $item_id, $id, $new_id ) {
		$updated = [];
		foreach ( get_post_meta( $item_id ) as $key => $values ) {
			if ( 0 !== strpos( $key, '_' ) || '__thumb' !== substr( $key, -7 ) || (int) $values[0] !== $id ) {
				continue;
			}
			if ( ! update_post_meta( $item_id, wp_slash( $key ), $new_id, $id ) ) {
				foreach ( $updated as $changed ) {
					update_post_meta( $item_id, wp_slash( $changed ), $id, $new_id );
				}
				update_post_meta( $item_id, '_thumbnail_id', $id, $new_id );
				throw new \RuntimeException( esc_html__( 'Could not update the cached preview. The original was kept.', 'tainacan' ) );
			}
			$updated[] = $key;
		}
	}
}
