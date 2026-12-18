<?php

namespace Tainacan\Migrations;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

use Tainacan\Entities;

/**
 * Copies metadata, sections and filters that a collection inherited from a
 * parent collection, then points that collection's item values at the copies.
 *
 * Parent collections were removed from the product. Until then a collection
 * with post_parent set kept showing the ancestor's metadata, sections and
 * filters, and item values were stored under the ancestor's metadatum IDs.
 * This runs once, for those collections only. Repository-level metadata and
 * filters stay shared.
 *
 * @since 1.6.0
 */
class Collection_Hierarchy_Migration {

	const COPIED_FROM_META = '_tainacan_copied_from';

	/**
	 * @return void
	 * @throws \Exception
	 */
	public static function run() {
		$child_ids = self::child_collection_ids();
		if ( empty( $child_ids ) ) {
			return;
		}

		$ancestors_by_child = array();
		$ancestor_ids       = array();
		foreach ( $child_ids as $child_id ) {
			$ancestors = self::collection_ancestors( $child_id );
			if ( empty( $ancestors ) ) {
				continue;
			}
			$ancestors_by_child[ $child_id ] = $ancestors;
			foreach ( $ancestors as $ancestor_id ) {
				$ancestor_ids[ $ancestor_id ] = true;
			}
		}

		if ( empty( $ancestors_by_child ) ) {
			return;
		}

		// Snapshot the original records before any copy is created. A child of
		// a child must receive the ancestor's own metadata, not a copy that
		// this same run just attached to the parent.
		$metadata_ids = array();
		$section_ids  = array();
		$filter_ids   = array();
		foreach ( array_keys( $ancestor_ids ) as $ancestor_id ) {
			$metadata_ids[ $ancestor_id ] = self::ids_for_collection( Entities\Metadatum::$post_type, $ancestor_id );
			$section_ids[ $ancestor_id ]  = self::ids_for_collection( Entities\Metadata_Section::$post_type, $ancestor_id );
			$filter_ids[ $ancestor_id ]   = self::ids_for_collection( Entities\Filter::$post_type, $ancestor_id );
		}

		$metadata_repository = \Tainacan\Repositories\Metadata::get_instance();
		remove_action( 'tainacan-insert-tainacan-metadatum', array( $metadata_repository, 'hook_metadata_update_order' ) );

		try {
			foreach ( $ancestors_by_child as $child_id => $ancestors ) {
				self::migrate_collection( $child_id, $ancestors, $metadata_ids, $section_ids, $filter_ids );
			}
		} finally {
			add_action( 'tainacan-insert-tainacan-metadatum', array( $metadata_repository, 'hook_metadata_update_order' ) );
		}

		// Copies made on this request were not present when taxonomies were
		// registered at the start of init.
		\Tainacan\Repositories\Taxonomies::get_instance()->register_taxonomies_for_all_collections();

		wp_cache_flush();
	}

	/**
	 * @return int[]
	 */
	private static function child_collection_ids() {
		global $wpdb;

		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_parent > 0",
				Entities\Collection::$post_type
			)
		);

		return array_map( 'intval', $ids );
	}

	/**
	 * Ancestor collection IDs, nearest parent first. Stops when the parent is
	 * not a collection, so an unrelated post_parent is left untouched.
	 *
	 * @param int $collection_id
	 * @return int[]
	 */
	private static function collection_ancestors( $collection_id ) {
		$ancestors = array();
		foreach ( get_post_ancestors( $collection_id ) as $ancestor_id ) {
			if ( get_post_type( $ancestor_id ) !== Entities\Collection::$post_type ) {
				break;
			}
			$ancestors[] = (int) $ancestor_id;
		}
		return $ancestors;
	}

	/**
	 * @param string $post_type
	 * @param int    $collection_id
	 * @return int[]
	 */
	private static function ids_for_collection( $post_type, $collection_id ) {
		global $wpdb;

		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'collection_id' AND m.meta_value = %s
				WHERE p.post_type = %s AND p.post_status NOT IN ('trash', 'auto-draft')",
				(string) $collection_id,
				$post_type
			)
		);

		return array_map( 'intval', $ids );
	}

	/**
	 * @param int   $child_id
	 * @param int[] $ancestors
	 * @param array $metadata_ids
	 * @param array $section_ids
	 * @param array $filter_ids
	 * @return void
	 * @throws \Exception
	 */
	private static function migrate_collection( $child_id, $ancestors, $metadata_ids, $section_ids, $filter_ids ) {
		$metadata_repository = \Tainacan\Repositories\Metadata::get_instance();
		$post = get_post( $child_id );
		if ( ! $post instanceof \WP_Post || $post->post_type !== Entities\Collection::$post_type ) {
			return;
		}
		// Load the post directly. The migration can run for a visitor who
		// cannot read a private or trashed collection.
		$collection = new Entities\Collection( $post );

		$metadata_repository->register_core_metadata( $collection, true );

		$map = self::core_metadata_map( $collection, $ancestors );

		$source_sections = self::ids_from_ancestors( $ancestors, $section_ids );
		foreach ( $source_sections as $section_id ) {
			$map[ $section_id ] = self::copy_section( $section_id, $collection );
		}

		$source_metadata = self::ids_from_ancestors( $ancestors, $metadata_ids );
		$cloned_metadata = self::copy_metadata( $source_metadata, $collection, $map );

		self::remap_relationship_search( $cloned_metadata, $map );
		self::remap_section_rules( $source_sections, $map );
		self::copy_filters( self::ids_from_ancestors( $ancestors, $filter_ids ), $collection, $map );

		$post = get_post( $child_id );
		if ( $post instanceof \WP_Post ) {
			$collection = new Entities\Collection( $post );
		}
		self::remap_collection_settings( $collection, $map );
		self::rewrite_item_meta( $collection, $map );
		self::sync_search_index( $collection );

		wp_update_post(
			array(
				'ID'          => $child_id,
				'post_parent' => 0,
			)
		);
	}

	/**
	 * @param int[] $ancestors
	 * @param array $ids_by_ancestor
	 * @return int[]
	 */
	private static function ids_from_ancestors( $ancestors, $ids_by_ancestor ) {
		$ids = array();
		foreach ( $ancestors as $ancestor_id ) {
			if ( empty( $ids_by_ancestor[ $ancestor_id ] ) ) {
				continue;
			}
			foreach ( $ids_by_ancestor[ $ancestor_id ] as $id ) {
				$ids[] = (int) $id;
			}
		}
		return $ids;
	}

	/**
	 * Maps each ancestor core title and description to the child's own.
	 * Those definitions are not copied: the child keeps a single pair, and
	 * item meta that was rewritten onto the parent keys is moved back.
	 *
	 * @param Entities\Collection $collection
	 * @param int[]               $ancestors
	 * @return array<int,int>
	 */
	private static function core_metadata_map( Entities\Collection $collection, $ancestors ) {
		$map = array();
		$child_title = self::core_metadatum_id( $collection->get_id(), 'Tainacan\Metadata_Types\Core_Title' );
		$child_description = self::core_metadatum_id( $collection->get_id(), 'Tainacan\Metadata_Types\Core_Description' );

		foreach ( $ancestors as $ancestor_id ) {
			$title = self::core_metadatum_id( $ancestor_id, 'Tainacan\Metadata_Types\Core_Title' );
			if ( $title && $child_title ) {
				$map[ $title ] = $child_title;
			}
			$description = self::core_metadatum_id( $ancestor_id, 'Tainacan\Metadata_Types\Core_Description' );
			if ( $description && $child_description ) {
				$map[ $description ] = $child_description;
			}
		}

		return $map;
	}

	/**
	 * @param int    $collection_id
	 * @param string $metadata_type
	 * @return int
	 */
	private static function core_metadatum_id( $collection_id, $metadata_type ) {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} col ON col.post_id = p.ID AND col.meta_key = 'collection_id' AND col.meta_value = %s
				INNER JOIN {$wpdb->postmeta} typ ON typ.post_id = p.ID AND typ.meta_key = 'metadata_type' AND typ.meta_value = %s
				WHERE p.post_type = %s AND p.post_status NOT IN ('trash', 'auto-draft')
				LIMIT 1",
				(string) $collection_id,
				$metadata_type,
				Entities\Metadatum::$post_type
			)
		);
	}

	/**
	 * @param int                 $section_id
	 * @param Entities\Collection $collection
	 * @return int
	 * @throws \Exception
	 */
	private static function copy_section( $section_id, Entities\Collection $collection ) {
		$existing = self::existing_copy( Entities\Metadata_Section::$post_type, $collection->get_id(), $section_id );
		if ( $existing ) {
			$source = new Entities\Metadata_Section( $section_id );
			return self::restore_copy_status( $existing, $source->get_status() );
		}

		$source = new Entities\Metadata_Section( $section_id );
		$copy   = new Entities\Metadata_Section();
		$copy->set_name( $source->get_name() );
		$copy->set_description( $source->get_description() );
		$copy->set_status( $source->get_status() );
		$copy->set_collection( $collection );
		if ( $source->get_slug() ) {
			$copy->set_slug( $source->get_slug() );
		}
		if ( $source->get_description_bellow_name() ) {
			$copy->set_description_bellow_name( $source->get_description_bellow_name() );
		}

		$saved = self::save( \Tainacan\Repositories\Metadata_Sections::get_instance(), $copy, $section_id );
		update_post_meta( $saved->get_id(), self::COPIED_FROM_META, (string) $section_id );
		return (int) $saved->get_id();
	}

	/**
	 * @param int[]               $source_ids
	 * @param Entities\Collection $collection
	 * @param array<int,int>      $map
	 * @return int[] IDs of the copies.
	 * @throws \Exception
	 */
	private static function copy_metadata( $source_ids, Entities\Collection $collection, &$map ) {
		$metadata_repository = \Tainacan\Repositories\Metadata::get_instance();
		$remaining           = $source_ids;
		$cloned              = array();
		$guard               = 0;

		while ( ! empty( $remaining ) ) {
			$guard++;
			if ( $guard > count( $source_ids ) + 1 ) {
				throw new \Exception( 'Collection hierarchy migration could not resolve compound metadata parents.' );
			}

			$deferred = array();
			$progress = false;
			foreach ( $remaining as $source_id ) {
				$source = new Entities\Metadatum( $source_id );
				if ( ! $source->get_id() ) {
					$progress = true;
					continue;
				}
				if ( in_array( $source->get_metadata_type(), $metadata_repository->core_metadata, true ) ) {
					$progress = true;
					continue;
				}

				$parent = (int) $source->get_parent();
				if ( $parent > 0 && in_array( $parent, $source_ids, true ) && ! isset( $map[ $parent ] ) ) {
					$deferred[] = $source_id;
					continue;
				}

				$existing_taxonomy_field = self::child_field_for_same_taxonomy( $source, $collection );
				if ( $existing_taxonomy_field ) {
					$map[ $source_id ] = $existing_taxonomy_field;
					$progress          = true;
					continue;
				}

				$map[ $source_id ] = self::copy_metadatum( $source, $collection, $map );
				$cloned[]          = $map[ $source_id ];
				$progress          = true;
			}

			if ( ! $progress ) {
				throw new \Exception( 'Collection hierarchy migration could not resolve compound metadata parents.' );
			}
			$remaining = $deferred;
		}

		return $cloned;
	}

	/**
	 * @param Entities\Metadatum  $source
	 * @param Entities\Collection $collection
	 * @param array<int,int>      $map
	 * @return int
	 * @throws \Exception
	 */
	private static function copy_metadatum( Entities\Metadatum $source, Entities\Collection $collection, $map ) {
		$existing = self::existing_copy( Entities\Metadatum::$post_type, $collection->get_id(), $source->get_id() );
		if ( $existing ) {
			return self::restore_copy_status( $existing, $source->get_status() );
		}

		$copy = new Entities\Metadatum();
		$copy->set_name( $source->get_name() );
		$copy->set_description( $source->get_description() );
		$copy->set_status( $source->get_status() );
		$copy->set_collection( $collection );
		$copy->set_metadata_type( $source->get_metadata_type() );
		if ( $source->get_slug() ) {
			$copy->set_slug( $source->get_slug() );
		}

		$parent = (int) $source->get_parent();
		if ( $parent > 0 && isset( $map[ $parent ] ) ) {
			$copy->set_parent( (int) $map[ $parent ] );
		} else {
			$copy->set_parent( 0 );
		}

		$section_ids = get_post_meta( $source->get_id(), 'metadata_section_id', false );
		$copy->set_metadata_section_id( self::remap_section_ids( $section_ids, $map ) );

		self::copy_optional_metadatum_props( $source, $copy );

		$saved = self::save( \Tainacan\Repositories\Metadata::get_instance(), $copy, $source->get_id() );
		update_post_meta( $saved->get_id(), self::COPIED_FROM_META, (string) $source->get_id() );
		return (int) $saved->get_id();
	}

	/**
	 * @param Entities\Metadatum $source
	 * @param Entities\Metadatum $copy
	 * @return void
	 */
	private static function copy_optional_metadatum_props( Entities\Metadatum $source, Entities\Metadatum $copy ) {
		$copy->set_metadata_type_options( $source->get_metadata_type_options() );
		if ( $source->get_placeholder() ) {
			$copy->set_placeholder( $source->get_placeholder() );
		}
		if ( $source->get_required() ) {
			$copy->set_required( $source->get_required() );
		}
		if ( $source->get_multiple() ) {
			$copy->set_multiple( $source->get_multiple() );
		}
		if ( $source->get_cardinality() ) {
			$copy->set_cardinality( $source->get_cardinality() );
		}
		if ( $source->get_collection_key() ) {
			$copy->set_collection_key( $source->get_collection_key() );
		}
		if ( $source->get_default_value() ) {
			$copy->set_default_value( $source->get_default_value() );
		}
		if ( $source->get_display() ) {
			$copy->set_display( $source->get_display() );
		}
		if ( $source->get_html_formatting() ) {
			$copy->set_html_formatting( $source->get_html_formatting() );
		}
		if ( $source->get_allow_advanced_search() ) {
			$copy->set_allow_advanced_search( $source->get_allow_advanced_search() );
		}
		if ( $source->get_semantic_uri() ) {
			$copy->set_semantic_uri( $source->get_semantic_uri() );
		}
		if ( $source->get_description_bellow_name() ) {
			$copy->set_description_bellow_name( $source->get_description_bellow_name() );
		}
		if ( $source->get_accept_suggestion() !== null && $source->get_accept_suggestion() !== '' ) {
			$copy->set_accept_suggestion( $source->get_accept_suggestion() );
		}
		$mapping = $source->get_exposer_mapping();
		if ( ! empty( $mapping ) ) {
			$copy->set_exposer_mapping( $mapping );
		}
		if ( $source->get_order() !== null && $source->get_order() !== '' ) {
			$copy->set_order( $source->get_order() );
		}
	}

	/**
	 * @param array          $section_ids
	 * @param array<int,int> $map
	 * @return string[]|int[]
	 */
	private static function remap_section_ids( $section_ids, $map ) {
		$remapped = array();
		foreach ( (array) $section_ids as $section_id ) {
			if ( $section_id === Entities\Metadata_Section::$default_section_slug || $section_id === '' || $section_id === null ) {
				$remapped[] = Entities\Metadata_Section::$default_section_slug;
				continue;
			}
			$section_id = (int) $section_id;
			$remapped[] = isset( $map[ $section_id ] ) ? (int) $map[ $section_id ] : Entities\Metadata_Section::$default_section_slug;
		}
		if ( empty( $remapped ) ) {
			$remapped[] = Entities\Metadata_Section::$default_section_slug;
		}
		return $remapped;
	}

	/**
	 * @param int[]          $cloned_metadata
	 * @param array<int,int> $map
	 * @return void
	 * @throws \Exception
	 */
	private static function remap_relationship_search( $cloned_metadata, $map ) {
		$metadata_repository = \Tainacan\Repositories\Metadata::get_instance();
		foreach ( $cloned_metadata as $metadatum_id ) {
			$metadatum = new Entities\Metadatum( $metadatum_id );
			$options   = $metadatum->get_metadata_type_options();
			if ( ! is_array( $options ) || ! isset( $options['search'] ) || ! is_numeric( $options['search'] ) ) {
				continue;
			}
			$search = (int) $options['search'];
			if ( ! isset( $map[ $search ] ) || (int) $map[ $search ] === $search ) {
				continue;
			}
			$options['search'] = (int) $map[ $search ];
			$metadatum->set_metadata_type_options( $options );
			self::save( $metadata_repository, $metadatum, $metadatum_id );
		}
	}

	/**
	 * @param int[]          $source_sections
	 * @param array<int,int> $map
	 * @return void
	 * @throws \Exception
	 */
	private static function remap_section_rules( $source_sections, $map ) {
		$sections = \Tainacan\Repositories\Metadata_Sections::get_instance();
		foreach ( $source_sections as $source_id ) {
			if ( empty( $map[ $source_id ] ) ) {
				continue;
			}
			$source  = new Entities\Metadata_Section( $source_id );
			$section = new Entities\Metadata_Section( $map[ $source_id ] );
			if ( $source->get_is_conditional_section() !== 'yes' ) {
				continue;
			}

			$rules    = $source->get_conditional_section_rules();
			$remapped = array();
			if ( is_array( $rules ) || is_object( $rules ) ) {
				foreach ( (array) $rules as $metadatum_id => $values ) {
					$metadatum_id = (int) $metadatum_id;
					if ( isset( $map[ $metadatum_id ] ) ) {
						$remapped[ $map[ $metadatum_id ] ] = $values;
					} else {
						$remapped[ $metadatum_id ] = $values;
					}
				}
			}

			// The conditional flag is applied after the copy exists. A new section
			// has no ID yet, and validation treats that as the default section.
			$section->set_is_conditional_section( 'yes' );
			$section->set_conditional_section_rules( $remapped );
			self::save( $sections, $section, $source_id );
		}
	}

	/**
	 * @param int[]               $source_ids
	 * @param Entities\Collection $collection
	 * @param array<int,int>      $map
	 * @return void
	 * @throws \Exception
	 */
	private static function copy_filters( $source_ids, Entities\Collection $collection, &$map ) {
		$filters = \Tainacan\Repositories\Filters::get_instance();
		foreach ( $source_ids as $source_id ) {
			$existing = self::existing_copy( Entities\Filter::$post_type, $collection->get_id(), $source_id );
			if ( $existing ) {
				$source = new Entities\Filter( $source_id );
				$map[ $source_id ] = self::restore_copy_status( $existing, $source->get_status() );
				continue;
			}

			$source = new Entities\Filter( $source_id );
			if ( ! $source->get_id() ) {
				continue;
			}

			$metadatum_id = (int) $source->get_metadatum_id();
			if ( isset( $map[ $metadatum_id ] ) ) {
				$metadatum_id = (int) $map[ $metadatum_id ];
			}

			$copy = new Entities\Filter();
			$copy->set_name( $source->get_name() );
			$copy->set_description( $source->get_description() );
			$copy->set_status( $source->get_status() );
			$copy->set_collection( $collection );
			if ( $metadatum_id ) {
				$copy->set_metadatum_id( $metadatum_id );
			}
			if ( $source->get_filter_type() ) {
				$copy->set_filter_type( $source->get_filter_type() );
			}
			$options = $source->get_filter_type_options();
			if ( ! empty( $options ) ) {
				$copy->set_filter_type_options( $options );
			}
			if ( $source->get_initial_display() ) {
				$copy->set_initial_display( $source->get_initial_display() );
			}
			if ( $source->get_display_in_repository_level_lists() ) {
				$copy->set_display_in_repository_level_lists( $source->get_display_in_repository_level_lists() );
			}
			if ( $source->get_description_bellow_name() ) {
				$copy->set_description_bellow_name( $source->get_description_bellow_name() );
			}
			if ( $source->get_placeholder() ) {
				$copy->set_placeholder( $source->get_placeholder() );
			}
			if ( $source->get_max_options() ) {
				$copy->set_max_options( $source->get_max_options() );
			}
			if ( $source->get_order() !== null && $source->get_order() !== '' ) {
				$copy->set_order( $source->get_order() );
			}

			$saved = self::save( $filters, $copy, $source_id );
			update_post_meta( $saved->get_id(), self::COPIED_FROM_META, (string) $source_id );
			$map[ $source_id ] = (int) $saved->get_id();
		}
	}

	/**
	 * @param Entities\Collection $collection
	 * @param array<int,int>      $map
	 * @return void
	 */
	private static function remap_collection_settings( Entities\Collection $collection, $map ) {
		$section_order = $collection->get_metadata_section_order();
		$filters_order = $collection->get_filters_order();
		$changed       = false;

		if ( ! empty( $section_order ) ) {
			$collection->set_metadata_section_order( self::remap_ids( $section_order, $map ) );
			$changed = true;
		} else {
			$metadata_order = $collection->get_metadata_order();
			if ( ! empty( $metadata_order ) ) {
				$collection->set_metadata_order( self::remap_ids( $metadata_order, $map ) );
				$changed = true;
			}
		}

		if ( ! empty( $filters_order ) ) {
			$collection->set_filters_order( self::remap_ids( $filters_order, $map ) );
			$changed = true;
		}

		$orderby = $collection->get_default_orderby();
		if ( is_string( $orderby ) ) {
			$unserialized = tainacan_maybe_unserialize_array( $orderby );
			if ( is_array( $unserialized ) ) {
				$orderby = $unserialized;
			}
		}
		if ( is_array( $orderby ) && isset( $orderby['metakey'] ) && is_numeric( $orderby['metakey'] ) && isset( $map[ (int) $orderby['metakey'] ] ) ) {
			$orderby['metakey'] = (int) $map[ (int) $orderby['metakey'] ];
			$collection->set_default_orderby( $orderby );
			$changed = true;
		}

		$displayed = $collection->get_default_displayed_metadata();
		if ( is_string( $displayed ) ) {
			$displayed = tainacan_maybe_unserialize_array( $displayed );
		}
		if ( is_array( $displayed ) && ! empty( $displayed ) ) {
			$remapped_displayed = self::remap_displayed_metadata( $displayed, $map );
			if ( $remapped_displayed !== $displayed ) {
				$collection->set_default_displayed_metadata( $remapped_displayed );
				$changed = true;
			}
		}

		if ( ! $changed ) {
			return;
		}

		if ( $collection->validate() ) {
			\Tainacan\Repositories\Collections::get_instance()->update( $collection );
			return;
		}

		// Keep the remapped settings even when the collection itself does not
		// validate. Dropping them would re-enable a field the child had turned off.
		update_post_meta( $collection->get_id(), 'metadata_order', $collection->get_metadata_order() );
		update_post_meta( $collection->get_id(), 'metadata_section_order', $collection->get_metadata_section_order() );
		update_post_meta( $collection->get_id(), 'filters_order', $collection->get_filters_order() );
		update_post_meta( $collection->get_id(), 'default_orderby', $collection->get_default_orderby() );
		update_post_meta( $collection->get_id(), 'default_displayed_metadata', $collection->get_default_displayed_metadata() );
	}

	/**
	 * @param array          $displayed
	 * @param array<int,int> $map
	 * @return array
	 */
	private static function remap_displayed_metadata( $displayed, $map ) {
		$remapped = array();
		foreach ( $displayed as $key => $item ) {
			if ( is_numeric( $item ) && isset( $map[ (int) $item ] ) ) {
				$remapped[ $key ] = (int) $map[ (int) $item ];
			} elseif ( is_array( $item ) ) {
				$remapped[ $key ] = self::remap_ids( $item, $map );
			} else {
				$remapped[ $key ] = $item;
			}
		}
		return $remapped;
	}

	/**
	 * When the child already has a field for the same taxonomy, item values
	 * move onto that field. Copying a second one would fail validation.
	 *
	 * @param Entities\Metadatum  $source
	 * @param Entities\Collection $collection
	 * @return int
	 */
	private static function child_field_for_same_taxonomy( Entities\Metadatum $source, Entities\Collection $collection ) {
		if ( 'Tainacan\Metadata_Types\Taxonomy' !== $source->get_metadata_type() ) {
			return 0;
		}
		$options = $source->get_metadata_type_options();
		$taxonomy_id = is_array( $options ) && isset( $options['taxonomy_id'] ) ? (int) $options['taxonomy_id'] : 0;
		if ( $taxonomy_id <= 0 ) {
			return 0;
		}

		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} col ON col.post_id = p.ID AND col.meta_key = 'collection_id' AND col.meta_value = %s
				INNER JOIN {$wpdb->postmeta} typ ON typ.post_id = p.ID AND typ.meta_key = 'metadata_type' AND typ.meta_value = %s
				INNER JOIN {$wpdb->postmeta} tax ON tax.post_id = p.ID AND tax.meta_key = '_option_taxonomy_id' AND tax.meta_value = %s
				WHERE p.post_type = %s AND p.post_status NOT IN ('trash', 'auto-draft')
				LIMIT 1",
				(string) $collection->get_id(),
				'Tainacan\Metadata_Types\Taxonomy',
				(string) $taxonomy_id,
				Entities\Metadatum::$post_type
			)
		);
	}

	/**
	 * ElasticPress indexes item values by metadatum ID. The rewrite changes
	 * those keys, so the child's items are synced again when ElasticPress is on.
	 *
	 * @param Entities\Collection $collection
	 * @return void
	 */
	private static function sync_search_index( Entities\Collection $collection ) {
		if ( ! function_exists( 'ep_sync_post' ) || ! $collection->get_db_identifier() ) {
			return;
		}

		global $wpdb;

		$post_type = $collection->get_db_identifier();
		$batch     = 200;
		$offset    = 0;

		do {
			$item_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT ID FROM {$wpdb->posts}
					WHERE post_type = %s AND post_status != 'auto-draft'
					ORDER BY ID ASC
					LIMIT %d OFFSET %d",
					$post_type,
					$batch,
					$offset
				)
			);
			foreach ( $item_ids as $item_id ) {
				ep_sync_post( (int) $item_id );
			}
			$offset += $batch;
		} while ( count( $item_ids ) === $batch );
	}

	/**
	 * @param mixed          $value
	 * @param array<int,int> $map
	 * @return mixed
	 */
	private static function remap_ids( $value, $map ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}
		$remapped = array();
		foreach ( $value as $key => $item ) {
			if ( $key === 'id' && is_numeric( $item ) && isset( $map[ (int) $item ] ) ) {
				$remapped[ $key ] = (int) $map[ (int) $item ];
			} elseif ( is_array( $item ) ) {
				$remapped[ $key ] = self::remap_ids( $item, $map );
			} else {
				$remapped[ $key ] = $item;
			}
		}
		return $remapped;
	}

	/**
	 * @param Entities\Collection $collection
	 * @param array<int,int>      $map
	 * @return void
	 */
	private static function rewrite_item_meta( Entities\Collection $collection, $map ) {
		global $wpdb;

		$post_type = $collection->get_db_identifier();
		if ( ! $post_type ) {
			return;
		}

		foreach ( $map as $old_id => $new_id ) {
			$old_id = (int) $old_id;
			$new_id = (int) $new_id;
			if ( $old_id <= 0 || $new_id <= 0 || $old_id === $new_id ) {
				continue;
			}
			if ( get_post_type( $old_id ) !== Entities\Metadatum::$post_type ) {
				continue;
			}

			// Keep the value already stored on the destination field. Rewriting
			// the inherited key on top of it would leave two rows with the same key.
			$wpdb->query(
				$wpdb->prepare(
					"DELETE pm FROM {$wpdb->postmeta} pm
					INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
					INNER JOIN {$wpdb->postmeta} dest ON dest.post_id = pm.post_id AND dest.meta_key = %s
					WHERE pm.meta_key = %s AND p.post_type = %s",
					(string) $new_id,
					(string) $old_id,
					$post_type
				)
			);

			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->postmeta} pm
					INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
					SET pm.meta_key = %s
					WHERE pm.meta_key = %s AND p.post_type = %s",
					(string) $new_id,
					(string) $old_id,
					$post_type
				)
			);
		}
	}

	/**
	 * @param string $post_type
	 * @param int    $collection_id
	 * @param int    $source_id
	 * @return int
	 */
	private static function existing_copy( $post_type, $collection_id, $source_id ) {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} src ON src.post_id = p.ID AND src.meta_key = %s AND src.meta_value = %s
				INNER JOIN {$wpdb->postmeta} col ON col.post_id = p.ID AND col.meta_key = 'collection_id' AND col.meta_value = %s
				WHERE p.post_type = %s AND p.post_status NOT IN ('trash', 'auto-draft')
				LIMIT 1",
				self::COPIED_FROM_META,
				(string) $source_id,
				(string) $collection_id,
				$post_type
			)
		);
	}

	/**
	 * @param \Tainacan\Repositories\Repository $repository
	 * @param Entities\Entity                   $entity
	 * @param int                               $source_id
	 * @return Entities\Entity
	 * @throws \Exception
	 */
	private static function save( $repository, Entities\Entity $entity, $source_id ) {
		$original_status      = $entity->get_status();
		$restore_after_insert = false;

		$valid = false;
		try {
			$valid = $entity->validate();
		} catch ( \Throwable $e ) {
			$valid = false;
		}

		if ( ! $valid ) {
			// The source record is already stored. Current validation can reject
			// leftover data, such as a taxonomy that was deleted later. Insert the
			// copy as a draft, which does not require validation, then restore the
			// original status so the field stays readable.
			if ( 'draft' === $original_status || '' === (string) $original_status ) {
				throw new \Exception(
					sprintf(
						'Collection hierarchy migration could not copy %d: %s',
						(int) $source_id,
						wp_json_encode( $entity->get_errors() )
					)
				);
			}
			$entity->set_status( 'draft' );
			$restore_after_insert = true;
		}

		try {
			$saved = $repository->insert( $entity );
		} catch ( \Throwable $e ) {
			throw new \Exception(
				sprintf( 'Collection hierarchy migration could not save a copy of %d.', (int) $source_id ),
				0,
				$e
			);
		}
		if ( ! $saved instanceof Entities\Entity || ! $saved->get_id() ) {
			throw new \Exception(
				sprintf( 'Collection hierarchy migration could not save a copy of %d.', (int) $source_id )
			);
		}

		update_post_meta( $saved->get_id(), self::COPIED_FROM_META, (string) $source_id );

		if ( $restore_after_insert ) {
			self::restore_copy_status( $saved->get_id(), $original_status );
			$saved->set_status( $original_status );
		}

		return $saved;
	}

	/**
	 * @param int    $copy_id
	 * @param string $status
	 * @return int
	 */
	private static function restore_copy_status( $copy_id, $status ) {
		$copy_id = (int) $copy_id;
		if ( $copy_id > 0 && $status && get_post_status( $copy_id ) !== $status ) {
			wp_update_post(
				array(
					'ID'          => $copy_id,
					'post_status' => $status,
				)
			);
		}
		return $copy_id;
	}
}
