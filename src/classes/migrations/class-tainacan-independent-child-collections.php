<?php
/**
 * Detach leftover child collections that do not depend on a stored parent.
 *
 * @package Tainacan
 */

namespace Tainacan\Migrations;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * Detach leftover child collections that do not depend on a stored parent.
 *
 * Collection parent/child is unsupported leftover storage. Reads still honour
 * a stored post_parent. This migration only clears post_parent when the child
 * already stands on its own: it has its own core title and description, its
 * items and settings do not use ancestor IDs, and ancestors have no extra
 * metadata, sections or filters.
 */
class Independent_Child_Collections {

	/**
	 * Core metadata types that every collection may own.
	 *
	 * @var string[]
	 */
	private $core_metadata_types = array(
		'Tainacan\Metadata_Types\Core_Title',
		'Tainacan\Metadata_Types\Core_Description',
	);

	/**
	 * Run the detach pass.
	 *
	 * @return void
	 */
	public function run() {
		$children = $this->get_child_collections();

		foreach ( $children as $child ) {
			if ( $this->can_detach( $child ) ) {
				$this->detach( $child );
			}
		}
	}

	/**
	 * Collections that still store a leftover parent.
	 *
	 * @return \WP_Post[]
	 */
	private function get_child_collections() {
		return get_posts(
			array(
				'post_type'           => 'tainacan-collection',
				'post_status'         => 'any',
				'posts_per_page'      => -1,
				'post_parent__not_in' => array( 0 ),
			)
		);
	}

	/**
	 * Whether this leftover child can lose post_parent without hiding data.
	 *
	 * @param \WP_Post $child Child collection post.
	 * @return bool
	 */
	public function can_detach( $child ) {
		$child_id     = (int) $child->ID;
		$ancestor_ids = array_map( 'intval', get_post_ancestors( $child_id ) );

		if ( empty( $ancestor_ids ) ) {
			return false;
		}

		if ( ! $this->collection_has_own_core_metadata( $child_id ) ) {
			return false;
		}

		if ( $this->ancestors_have_extra_structure( $ancestor_ids ) ) {
			return false;
		}

		$ancestor_object_ids = $this->get_ancestor_object_ids( $ancestor_ids );

		if ( $this->settings_reference_ids( $child_id, $ancestor_object_ids ) ) {
			return false;
		}

		if ( $this->items_use_ancestor_ids( $child_id, $ancestor_ids, $ancestor_object_ids ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Clear the leftover parent pointer.
	 *
	 * @param \WP_Post $child Child collection post.
	 * @return void
	 */
	private function detach( $child ) {
		wp_update_post(
			array(
				'ID'          => (int) $child->ID,
				'post_parent' => 0,
			)
		);
		clean_post_cache( (int) $child->ID );

		$collection = \tainacan_collections()->fetch( (int) $child->ID );
		if ( $collection instanceof \Tainacan\Entities\Collection ) {
			\tainacan_metadata()->register_core_metadata( $collection );
		}
	}

	/**
	 * Own core metadata is stored with collection_id equal to the child.
	 * fetch_by_collection() cannot be used here: a leftover child can resolve
	 * the parent core fields.
	 *
	 * @param int $collection_id Collection ID.
	 * @return bool
	 */
	private function collection_has_own_core_metadata( $collection_id ) {
		foreach ( $this->core_metadata_types as $metadata_type ) {
			$found = get_posts(
				array(
					'post_type'      => 'tainacan-metadatum',
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'meta_query'     => array(
						array(
							'key'   => 'collection_id',
							'value' => $collection_id,
						),
						array(
							'key'   => 'metadata_type',
							'value' => $metadata_type,
						),
					),
				)
			);

			if ( empty( $found ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Ancestors with extra metadata, sections or filters still feed leftover reads.
	 *
	 * @param int[] $ancestor_ids Ancestor collection IDs.
	 * @return bool
	 */
	private function ancestors_have_extra_structure( $ancestor_ids ) {
		$extra_metadata = get_posts(
			array(
				'post_type'      => 'tainacan-metadatum',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'     => 'collection_id',
						'value'   => $ancestor_ids,
						'compare' => 'IN',
					),
					array(
						'key'     => 'metadata_type',
						'value'   => array_merge( $this->core_metadata_types, array( 'Tainacan\Metadata_Types\Control' ) ),
						'compare' => 'NOT IN',
					),
				),
			)
		);

		if ( ! empty( $extra_metadata ) ) {
			return true;
		}

		$sections = get_posts(
			array(
				'post_type'      => 'tainacan-metasection',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'     => 'collection_id',
						'value'   => $ancestor_ids,
						'compare' => 'IN',
					),
				),
			)
		);

		if ( ! empty( $sections ) ) {
			return true;
		}

		$filters = get_posts(
			array(
				'post_type'      => 'tainacan-filter',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'     => 'collection_id',
						'value'   => $ancestor_ids,
						'compare' => 'IN',
					),
				),
			)
		);

		return ! empty( $filters );
	}

	/**
	 * Metadata, section and filter IDs owned by ancestor collections.
	 *
	 * @param int[] $ancestor_ids Ancestor collection IDs.
	 * @return int[]
	 */
	private function get_ancestor_object_ids( $ancestor_ids ) {
		$ids = array();

		foreach ( array( 'tainacan-metadatum', 'tainacan-metasection', 'tainacan-filter' ) as $post_type ) {
			$found = get_posts(
				array(
					'post_type'      => $post_type,
					'post_status'    => 'any',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'meta_query'     => array(
						array(
							'key'     => 'collection_id',
							'value'   => $ancestor_ids,
							'compare' => 'IN',
						),
					),
				)
			);

			if ( is_array( $found ) ) {
				$ids = array_merge( $ids, array_map( 'intval', $found ) );
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Collection settings that still point at ancestor objects.
	 *
	 * @param int   $collection_id Collection ID.
	 * @param int[] $ancestor_object_ids Ancestor metadata, section and filter IDs.
	 * @return bool
	 */
	private function settings_reference_ids( $collection_id, $ancestor_object_ids ) {
		if ( empty( $ancestor_object_ids ) ) {
			return false;
		}

		$settings = array(
			get_post_meta( $collection_id, 'metadata_order', true ),
			get_post_meta( $collection_id, 'metadata_section_order', true ),
			get_post_meta( $collection_id, 'filters_order', true ),
			get_post_meta( $collection_id, 'default_orderby', true ),
			get_post_meta( $collection_id, 'default_displayed_metadata', true ),
		);

		$referenced = array();
		foreach ( $settings as $setting ) {
			$referenced = array_merge( $referenced, $this->collect_numeric_ids( $setting ) );
		}

		return (bool) array_intersect( $referenced, $ancestor_object_ids );
	}

	/**
	 * Item values stored under ancestor metadata IDs, or terms in ancestor taxonomies.
	 *
	 * @param int   $collection_id Collection ID.
	 * @param int[] $ancestor_ids Ancestor collection IDs.
	 * @param int[] $ancestor_object_ids Ancestor metadata, section and filter IDs.
	 * @return bool
	 */
	private function items_use_ancestor_ids( $collection_id, $ancestor_ids, $ancestor_object_ids ) {
		global $wpdb;

		$item_post_type = 'tnc_col_' . $collection_id . '_item';

		foreach ( $ancestor_object_ids as $object_id ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names come from $wpdb.
			$used = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT pm.meta_id
					FROM {$wpdb->postmeta} pm
					INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
					WHERE p.post_type = %s
					AND pm.meta_key = %s
					LIMIT 1",
					$item_post_type,
					(string) $object_id
				)
			);

			if ( $used ) {
				return true;
			}
		}

		$taxonomy_ids = $this->get_ancestor_taxonomy_ids( $ancestor_ids );
		foreach ( $taxonomy_ids as $taxonomy_id ) {
			$taxonomy = 'tnc_tax_' . $taxonomy_id;
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names come from $wpdb.
			$used = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT tr.object_id
					FROM {$wpdb->term_relationships} tr
					INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
					INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
					WHERE p.post_type = %s
					AND tt.taxonomy = %s
					LIMIT 1",
					$item_post_type,
					$taxonomy
				)
			);

			if ( $used ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Taxonomy IDs used by ancestor taxonomy metadata.
	 *
	 * @param int[] $ancestor_ids Ancestor collection IDs.
	 * @return int[]
	 */
	private function get_ancestor_taxonomy_ids( $ancestor_ids ) {
		$metadata_ids = get_posts(
			array(
				'post_type'      => 'tainacan-metadatum',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'     => 'collection_id',
						'value'   => $ancestor_ids,
						'compare' => 'IN',
					),
					array(
						'key'   => 'metadata_type',
						'value' => 'Tainacan\Metadata_Types\Taxonomy',
					),
				),
			)
		);

		$taxonomy_ids = array();
		foreach ( $metadata_ids as $metadata_id ) {
			$taxonomy_id = (int) get_post_meta( $metadata_id, '_option_taxonomy_id', true );
			if ( $taxonomy_id ) {
				$taxonomy_ids[] = $taxonomy_id;
			}
		}

		return array_values( array_unique( $taxonomy_ids ) );
	}

	/**
	 * Collect numeric IDs from nested collection settings.
	 *
	 * @param mixed $value Setting value.
	 * @return int[]
	 */
	private function collect_numeric_ids( $value ) {
		if ( is_numeric( $value ) ) {
			return array( (int) $value );
		}

		if ( is_string( $value ) ) {
			$unserialized = maybe_unserialize( $value );
			if ( $unserialized !== $value ) {
				return $this->collect_numeric_ids( $unserialized );
			}
			return array();
		}

		if ( ! is_array( $value ) ) {
			return array();
		}

		$ids = array();
		foreach ( $value as $key => $item ) {
			if ( 'id' === $key || 'metakey' === $key || is_int( $key ) ) {
				$ids = array_merge( $ids, $this->collect_numeric_ids( $item ) );
			} elseif ( is_array( $item ) ) {
				$ids = array_merge( $ids, $this->collect_numeric_ids( $item ) );
			}
		}

		return $ids;
	}
}
