<?php
namespace Tainacan\Tests;

use Tainacan\GenericProcess\Management_Tools_Process;
use Tainacan\Helpers\Thumbnail_Migration;
use Tainacan\Media;

class Thumbnail_Migration_Test extends TAINACAN_UnitApiTestCase {
	private $original;
	private $file;
	private $uploads;

	public function setUp(): void {
		parent::setUp();
		// A previous run can reuse collection IDs, including their private directories.
		$this->uploads = wp_get_upload_dir()['basedir'] . '/migration-' . wp_generate_uuid4();
		add_filter(
			'upload_dir',
			function ( $paths ) {
				$paths['basedir'] = $this->uploads;
				$paths['path']    = $this->uploads . $paths['subdir'];
				return $paths;
			},
			1
		);
		$this->collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			[
				'name'   => 'Migration',
				'status' => 'publish',
			],
			true
		);
		$this->original   = Media::get_instance()->insert_attachment_from_file( __DIR__ . '/attachment/tainacan.jpg' );
		$this->file       = get_attached_file( $this->original );
	}

	public function tearDown(): void {
		$this->rmdir( $this->uploads );
		$this->delete_folders( $this->uploads );
		parent::tearDown();
	}

	private function item( $status = 'publish' ) {
		$item = $this->tainacan_entity_factory->create_entity(
			'item',
			[
				'title'      => 'Photo',
				'collection' => $this->collection,
				'status'     => $status,
			],
			true
		);
		set_post_thumbnail( $item->get_id(), $this->original );
		return $item->get_id();
	}

	private function process( $mode ) {
		$process = new Management_Tools_Process(
			[
				'command'      => 'thumbnail_migration',
				'command_args' => [
					'mode'       => $mode,
					'batch_size' => 1,
				],
			]
		);
		$this->assertNotFalse( $process->run(), 'The selected migration must be available in Management Tools.' );
		return $process;
	}

	private function finish( $process ) {
		for ( $i = 0; $i < 20; $i++ ) {
			$process = new Management_Tools_Process( $process->_to_Array() );
			$result  = $process->run();
			$this->assertFalse( $process->get_abort() );
			if ( false === $result ) {
				return $process->get_output();
			}
		}
		$this->fail( 'The migration did not finish.' );
	}

	private function markers() {
		return array_filter(
			array_keys( get_post_meta( $this->original ) ),
			static function ( $key ) {
				return 0 === strpos( $key, '_tnc_thumbnail_move_' );
			}
		);
	}

	public function test_management_tools_require_a_valid_mode() {
		$command = Management_Tools_Process::find_command( 'thumbnail_migration' );
		$this->assertIsArray( $command );
		foreach ( [ null, 'delete', true, [ 'move' ] ] as $mode ) {
			$this->assertWPError( Management_Tools_Process::sanitize_args( $command, [ 'mode' => $mode ] ) );
		}
	}

	public function test_copy_preserves_files_and_metadata_updates_oembed_and_skips_repeat_runs() {
		$item = $this->item( 'private' );
		$key  = '_https://example.org/preview.jpg__thumb';
		update_post_meta( $item, $key, $this->original );
		update_post_meta( $this->original, '_wp_attachment_image_alt', 'Exhibit' );
		wp_update_post(
			[
				'ID'           => $this->original,
				'post_excerpt' => 'Caption',
			]
		);
		$output = $this->finish( $this->process( 'copy' ) );
		$new    = get_post_thumbnail_id( $item );
		$this->assertNotSame( $this->original, $new );
		$this->assertEquals( $new, get_post_meta( $item, $key, true ) );
		$this->assertSame( $item, wp_get_post_parent_id( $new ) );
		$this->assertTrue( Media::is_item_thumbnail( $new ) );
		$this->assertSame( 'Exhibit', get_post_meta( $new, '_wp_attachment_image_alt', true ) );
		$this->assertSame( 'Caption', get_post( $new )->post_excerpt );
		$file = get_attached_file( $new );
		$this->assertSame( wp_get_upload_dir()['basedir'] . '/tainacan-items/' . $this->collection->get_id() . '/_x_' . $item, dirname( $file ) );
		$this->assertFileEquals( $this->file, $file );
		$meta = wp_get_attachment_metadata( $new );
		$this->assertSame( _wp_relative_upload_path( $file ), $meta['file'] );
		foreach ( wp_get_attachment_metadata( $this->original )['sizes'] as $size => $info ) {
			$this->assertFileEquals( dirname( $this->file ) . '/' . $info['file'], dirname( $file ) . '/' . $meta['sizes'][ $size ]['file'] );
		}
		$this->assertSame( 0, wp_get_post_parent_id( $this->original ) );
		$this->assertSame( $this->file, get_attached_file( $this->original ) );
		$this->assertEmpty( $this->markers() );
		$this->assertStringContainsString( 'Copy', $output );
		$this->finish( $this->process( 'move' ) );
		$this->assertSame( $new, get_post_thumbnail_id( $item ) );
		$this->assertFileExists( $this->file );
	}

	public function test_move_waits_for_all_items_then_deletes_shared_original_once() {
		$first   = $this->item();
		$second  = $this->item( 'draft' );
		$process = $this->process( 'move' );
		$process->run();
		$this->assertNotSame( $this->original, get_post_thumbnail_id( $first ) );
		$this->assertSame( $this->original, get_post_thumbnail_id( $second ) );
		$this->assertFileExists( $this->file );
		$this->assertCount( 1, $this->markers() );
		$output = $this->finish( $process );
		$this->assertSame( $first, wp_get_post_parent_id( get_post_thumbnail_id( $first ) ) );
		$this->assertSame( $second, wp_get_post_parent_id( get_post_thumbnail_id( $second ) ) );
		$this->assertNull( get_post( $this->original ) );
		$this->assertFileDoesNotExist( $this->file );
		$this->assertStringContainsString( 'Move', $output );
		$this->assertStringContainsString( '1 original', $output );
	}

	public function test_move_preserves_an_unrelated_owner() {
		$parent = self::factory()->post->create();
		wp_update_post(
			[
				'ID'          => $this->original,
				'post_parent' => $parent,
			]
		);
		$item = $this->item();
		$this->finish( $this->process( 'move' ) );
		$this->assertTrue( Media::is_item_thumbnail( get_post_thumbnail_id( $item ) ) );
		$this->assertSame( $parent, wp_get_post_parent_id( $this->original ) );
		$this->assertFileExists( $this->file );
		$this->assertEmpty( $this->markers() );
	}

	public function test_same_parent_copy_keeps_both_gallery_photos() {
		$item = $this->item();
		wp_update_post(
			[
				'ID'          => $this->original,
				'post_parent' => $item,
			]
		);
		$this->finish( $this->process( 'copy' ) );
		$new = get_post_thumbnail_id( $item );
		$this->assertNotSame( $this->original, $new );
		$this->assertFalse( Media::is_item_thumbnail( $new ) );
		$this->assertEqualsCanonicalizing( [ $this->original, $new ], wp_list_pluck( tainacan_get_the_attachments( null, $item ), 'ID' ) );
	}

	public function test_owner_participating_after_another_item_makes_original_eligible() {
		$other = $this->item();
		$owner = $this->item();
		wp_update_post(
			[
				'ID'          => $this->original,
				'post_parent' => $owner,
			]
		);
		$this->finish( $this->process( 'move' ) );
		$this->assertTrue( Media::is_item_thumbnail( get_post_thumbnail_id( $other ) ) );
		$this->assertFalse( Media::is_item_thumbnail( get_post_thumbnail_id( $owner ) ) );
		$this->assertFileDoesNotExist( $this->file );
	}

	public function test_failure_blocks_deletion_even_after_later_success() {
		$first   = $this->item();
		$second  = $this->item();
		$third   = $this->item();
		$process = $this->process( 'move' );
		$process->run();
		$process = new Management_Tools_Process( $process->_to_Array() );
		$fail    = static function ( $check, $id, $key ) use ( $second ) {
			return $second === $id && '_thumbnail_id' === $key ? false : $check;
		};
		add_filter( 'update_post_metadata', $fail, 10, 3 );
		try {
			$process->run();
		} finally {
			remove_filter( 'update_post_metadata', $fail, 10 );
		}
		$this->assertNotEmpty( $process->get_error_log() );
		$this->finish( $process );
		$this->assertNotSame( $this->original, get_post_thumbnail_id( $first ) );
		$this->assertSame( $this->original, get_post_thumbnail_id( $second ) );
		$this->assertEmpty( get_attached_media( 'image', $second ) );
		$this->assertNotSame( $this->original, get_post_thumbnail_id( $third ) );
		$this->assertFileExists( $this->file );
		$this->assertEmpty( $this->markers() );
	}

	public function test_move_keeps_original_if_parent_changes_before_cleanup() {
		$item    = $this->item();
		$process = $this->process( 'move' );
		$process->run();
		$parent = self::factory()->post->create();
		wp_update_post(
			[
				'ID'          => $this->original,
				'post_parent' => $parent,
			]
		);
		$this->finish( $process );
		$this->assertNotSame( $this->original, get_post_thumbnail_id( $item ) );
		$this->assertSame( $parent, wp_get_post_parent_id( $this->original ) );
		$this->assertFileExists( $this->file );
		$this->assertEmpty( $this->markers() );
	}

	public function test_move_keeps_a_replacement_file_at_the_original_id() {
		$this->item();
		$process = $this->process( 'move' );
		$process->run();
		$replacement = Media::get_instance()->insert_attachment_from_file( __DIR__ . '/attachment/tainacan.jpg' );
		$file        = get_attached_file( $replacement );
		update_attached_file( $this->original, $file );
		$this->finish( $process );
		$this->assertFileExists( $file );
		$this->assertNotNull( get_post( $this->original ) );
		$this->assertEmpty( $this->markers() );
	}

	public function test_failed_oembed_update_keeps_original_selected_and_retryable() {
		$item = $this->item();
		$key  = '_https://example.org/image.jpg__thumb';
		update_post_meta( $item, $key, $this->original );
		$fail = static function ( $value, $id, $name ) use ( $key ) {
			return $key === $name ? false : $value;
		};
		add_filter( 'update_post_metadata', $fail, 10, 3 );
		try {
			$this->finish( $this->process( 'move' ) );
		} finally {
			remove_filter( 'update_post_metadata', $fail, 10 );
		}
		$this->assertSame( $this->original, get_post_thumbnail_id( $item ) );
		$this->assertEmpty( get_attached_media( 'image', $item ) );
		$this->assertFileExists( $this->file );
		$this->finish( $this->process( 'move' ) );
		$this->assertEquals( get_post_thumbnail_id( $item ), get_post_meta( $item, $key, true ) );
		$this->assertFileDoesNotExist( $this->file );
	}

	public function test_only_a_later_move_retries_a_failed_deletion_once_per_run() {
		$item     = $this->item();
		$attempts = 0;
		$prevent  = function ( $result, $post ) use ( &$attempts ) {
			if ( $post->ID === $this->original ) {
				++$attempts;
				return false;
			}
			return $result;
		};
		add_filter( 'pre_delete_attachment', $prevent, 10, 2 );
		try {
			$output = $this->finish( $this->process( 'move' ) );
			$copy   = get_post_thumbnail_id( $item );
			$this->assertNotSame( $this->original, $copy );
			$this->assertSame( 1, $attempts );
			$this->assertCount( 1, $this->markers() );
			$this->assertStringContainsString( 'Move again', $output );
			$this->finish( $this->process( 'copy' ) );
			$preview = new Thumbnail_Migration( 'move', [], true );
			$preview->copy_batch( 25 );
			$preview->delete_batch( 25 );
			$this->assertStringContainsString( '1 pending', $preview->summary() );
			$this->assertSame( 1, $attempts );
			$this->finish( $this->process( 'move' ) );
			$this->assertSame( 2, $attempts );
			$this->assertCount( 1, $this->markers() );
			$this->assertFileExists( $this->file );
		} finally {
			remove_filter( 'pre_delete_attachment', $prevent, 10 );
		}
		$this->finish( $this->process( 'move' ) );
		$this->assertNull( get_post( $this->original ) );
		$this->assertFileDoesNotExist( $this->file );
		$this->assertSame( $copy, get_post_thumbnail_id( $item ) );
		$this->assertCount( 1, get_attached_media( 'image', $item ) );
	}

	public function test_new_move_recovers_pending_cleanup_after_interruption() {
		$item        = $this->item();
		$interrupted = new Thumbnail_Migration( 'move' );
		$interrupted->copy_batch( 25 );
		$copy = get_post_thumbnail_id( $item );
		$this->assertFileExists( $this->file );
		$this->finish( $this->process( 'move' ) );
		$this->assertFileDoesNotExist( $this->file );
		$this->assertSame( $copy, get_post_thumbnail_id( $item ) );
	}

	public function test_failed_record_deletion_after_wordpress_removes_metadata_needs_manual_review() {
		global $wpdb;
		$this->item();
		$migration = new Thumbnail_Migration( 'move' );
		$migration->copy_batch( 25 );
		// WordPress clears postmeta before issuing the final DELETE for the attachment.
		$prevent = function ( $sql ) use ( $wpdb ) {
			if ( 0 === strpos( $sql, "DELETE FROM `$wpdb->posts`" ) ) {
				return $sql . ' AND 1 = 0';
			}
			return $sql;
		};
		add_filter( 'query', $prevent );
		try {
			$migration->delete_batch( 25 );
		} finally {
			remove_filter( 'query', $prevent );
		}
		$this->assertNotNull( get_post( $this->original ) );
		$this->assertEmpty( $this->markers() );
		$this->assertStringNotContainsString( 'Move again', $migration->summary() );
		$this->assertStringContainsString( 'manual review', $migration->summary() );
		$this->assertStringContainsString( _wp_relative_upload_path( $this->file ), implode( "\n", $migration->errors ) );
		$this->finish( $this->process( 'move' ) );
		$this->assertFileExists( $this->file );
	}

	public function test_retry_preserves_the_original_if_its_replacement_is_missing() {
		$item        = $this->item();
		$interrupted = new Thumbnail_Migration( 'move' );
		$interrupted->copy_batch( 25 );
		wp_delete_attachment( get_post_thumbnail_id( $item ), true );
		$this->finish( $this->process( 'move' ) );
		$this->assertFileExists( $this->file );
		$this->assertEmpty( $this->markers() );
	}

	public function test_retry_preserves_the_original_if_the_copy_now_points_to_a_different_file() {
		$item        = $this->item();
		$interrupted = new Thumbnail_Migration( 'move' );
		$interrupted->copy_batch( 25 );
		$copy        = get_post_thumbnail_id( $item );
		$replacement = dirname( get_attached_file( $copy ) ) . '/replacement.jpg';
		copy( $this->file, $replacement );
		update_attached_file( $copy, $replacement );
		$this->finish( $this->process( 'move' ) );
		$this->assertFileExists( $this->file );
		$this->assertEmpty( $this->markers() );
	}

	public function test_retry_does_not_delete_a_shared_original_if_another_copy_fails() {
		$this->item();
		$second      = $this->item();
		$interrupted = new Thumbnail_Migration( 'move' );
		$interrupted->copy_batch( 1 );
		$this->assertCount( 1, $this->markers() );
		$fail = static function ( $check, $id, $key ) use ( $second ) {
			return $second === $id && '_thumbnail_id' === $key ? false : $check;
		};
		add_filter( 'update_post_metadata', $fail, 10, 3 );
		try {
			$this->finish( $this->process( 'move' ) );
		} finally {
			remove_filter( 'update_post_metadata', $fail, 10 );
		}
		$this->assertSame( $this->original, get_post_thumbnail_id( $second ) );
		$this->assertFileExists( $this->file );
		$this->finish( $this->process( 'move' ) );
		$this->assertFileDoesNotExist( $this->file );
	}

	public function test_retry_rechecks_parent_even_if_the_item_already_has_its_copy() {
		$this->item();
		$interrupted = new Thumbnail_Migration( 'move' );
		$interrupted->copy_batch( 25 );
		$parent = self::factory()->post->create();
		wp_update_post(
			[
				'ID'          => $this->original,
				'post_parent' => $parent,
			]
		);
		$this->finish( $this->process( 'move' ) );
		$this->assertSame( $parent, wp_get_post_parent_id( $this->original ) );
		$this->assertFileExists( $this->file );
		$this->assertEmpty( $this->markers() );
	}

	public function test_manual_cleanup_reports_each_remaining_file_without_retrying_it() {
		$this->item();
		$meta    = wp_get_attachment_metadata( $this->original );
		$size    = dirname( $this->file ) . '/' . reset( $meta['sizes'] )['file'];
		$prevent = function ( $path ) use ( $size ) {
			return $path === $size || $path === $this->file ? '' : $path;
		};
		add_filter( 'wp_delete_file', $prevent );
		try {
			$migration = new Thumbnail_Migration( 'move' );
			$migration->copy_batch( 25 );
			$migration->delete_batch( 25 );
		} finally {
			remove_filter( 'wp_delete_file', $prevent );
		}
		$this->assertNull( get_post( $this->original ) );
		$errors = implode( "\n", $migration->errors );
		$this->assertStringContainsString( _wp_relative_upload_path( $size ), $errors );
		$this->assertStringContainsString( _wp_relative_upload_path( $this->file ), $errors );
		$this->assertStringNotContainsString( $this->uploads, $errors );
		$this->assertStringContainsString( 'Deleted 1 original attachment record', $migration->summary() );
		$this->assertStringContainsString( '2 files', $migration->summary() );
		$this->assertStringContainsString( 'manual', $migration->summary() );
		$this->assertStringNotContainsString( 'Move again', $migration->summary() );
		$this->finish( $this->process( 'move' ) );
		$this->assertFileExists( $this->file );
		$this->assertFileExists( $size );
	}

	public function test_missing_derivative_does_not_change_item_or_leave_a_partial_copy() {
		$item                     = $this->item();
		$meta                     = wp_get_attachment_metadata( $this->original );
		$meta['sizes']['missing'] = [ 'file' => 'unavailable-size.jpg' ];
		wp_update_attachment_metadata( $this->original, $meta );
		$output = $this->finish( $this->process( 'move' ) );
		$this->assertSame( $this->original, get_post_thumbnail_id( $item ) );
		$this->assertFileExists( $this->file );
		$folder = wp_get_upload_dir()['basedir'] . '/tainacan-items/' . $this->collection->get_id() . '/' . $item;
		$this->assertEmpty( glob( $folder . '/*.jpg' ) );
		$this->assertStringContainsString( '1 copy failed', $output );
		$this->assertEmpty( $this->markers() );
	}

	public function test_dry_run_and_premature_cleanup_make_no_changes() {
		$item      = $this->item();
		$migration = new Thumbnail_Migration( 'move', [], true );
		$this->assertSame( 1, $migration->copy_batch( 25 ) );
		$this->assertSame( 0, $migration->delete_batch( 25 ) );
		$this->assertEmpty( $this->markers() );
		$this->assertSame( $this->original, get_post_thumbnail_id( $item ) );
		$this->assertEmpty( get_attached_media( 'image', $item ) );
		$migration = new Thumbnail_Migration( 'move' );
		$migration->copy_batch( 1 );
		$this->assertSame( 0, $migration->delete_batch( 1 ) );
		$this->assertFileExists( $this->file );
	}

	public function test_private_collection_and_filename_collision_without_a_logged_in_user() {
		$item = $this->item();
		wp_update_post(
			[
				'ID'          => $this->collection->get_id(),
				'post_status' => 'private',
			]
		);
		$dir = wp_get_upload_dir()['basedir'] . '/tainacan-items/_x_' . $this->collection->get_id() . '/' . $item;
		wp_mkdir_p( $dir );
		$existing = $dir . '/' . basename( $this->file );
		file_put_contents( $existing, 'existing' );
		wp_set_current_user( 0 );
		$migration = new Thumbnail_Migration( 'copy' );
		$migration->copy_batch( 25 );
		$this->assertEmpty( $migration->errors );
		$new = get_attached_file( get_post_thumbnail_id( $item ) );
		$this->assertSame( $dir, dirname( $new ) );
		$this->assertFileEquals( $this->file, $new );
		$this->assertSame( 'existing', file_get_contents( $existing ) );
	}

	public function test_a_shared_parentless_image_already_in_one_item_folder_is_still_needed() {
		$first  = $this->item();
		$second = $this->item();
		$image  = Media::get_instance()->insert_attachment_from_file( __DIR__ . '/attachment/tainacan.jpg', $first );
		wp_update_post(
			[
				'ID'          => $image,
				'post_parent' => 0,
			]
		);
		set_post_thumbnail( $first, $image );
		set_post_thumbnail( $second, $image );
		$this->finish( $this->process( 'move' ) );
		$this->assertSame( $image, get_post_thumbnail_id( $first ) );
		$this->assertFileExists( get_attached_file( $image ) );
		$this->assertSame( $second, wp_get_post_parent_id( get_post_thumbnail_id( $second ) ) );
	}

	public function test_move_does_not_delete_if_wordpress_cannot_store_attachment_context() {
		$item = $this->item();
		$fail = static function ( $value, $id, $name ) {
			return '_wp_attachment_context' === $name ? false : $value;
		};
		add_filter( 'add_post_metadata', $fail, 10, 3 );
		try {
			$this->finish( $this->process( 'move' ) );
		} finally {
			remove_filter( 'add_post_metadata', $fail, 10 );
		}
		$this->assertSame( $this->original, get_post_thumbnail_id( $item ) );
		$this->assertFileExists( $this->file );
		$this->assertEmpty( get_attached_media( 'image', $item ) );
	}

	public function test_thumbnail_migration_is_admin_only_and_does_not_queue_without_a_choice() {
		$request = new \WP_REST_Request( 'POST', $this->namespace . '/management-tools/thumbnail_migration' );
		$this->assertSame( 400, rest_do_request( $request )->get_status() );
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'editor' ] ) );
		$request->set_body_params( [ 'mode' => 'move' ] );
		$this->assertSame( 403, rest_do_request( $request )->get_status() );
	}
}
