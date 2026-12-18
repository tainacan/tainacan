<?php

namespace Tainacan\Tests;

/**
 * @group collections
 */
class Test_Collection_Hierarchy_Migration extends TAINACAN_UnitTestCase {

	function test_copies_inherited_metadata_and_moves_item_values() {
		$metadata_repository = \Tainacan\Repositories\Metadata::get_instance();
		$collections         = \Tainacan\Repositories\Collections::get_instance();

		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Parent',
				'status' => 'publish',
			),
			true
		);

		$section = $this->tainacan_entity_factory->create_entity(
			'metadata_section',
			array(
				'name'       => 'Inherited section',
				'collection' => $parent,
				'status'     => 'publish',
			),
			true
		);

		$text = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                => 'Inherited text',
				'collection'         => $parent,
				'metadata_type'      => 'Tainacan\Metadata_Types\Text',
				'metadata_section_id' => $section->get_id(),
				'status'             => 'publish',
			),
			true
		);

		$section->set_is_conditional_section( 'yes' );
		$section->set_conditional_section_rules(
			array(
				(int) $text->get_id() => array( 'marked' ),
			)
		);
		$section->validate();
		\Tainacan\Repositories\Metadata_Sections::get_instance()->update( $section );

		$compound = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Inherited compound',
				'collection'    => $parent,
				'metadata_type' => 'Tainacan\Metadata_Types\Compound',
				'status'        => 'publish',
			),
			true
		);

		$inner = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Inherited inner',
				'collection'    => $parent,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'parent'        => $compound->get_id(),
				'status'        => 'publish',
			),
			true
		);

		$filter = $this->tainacan_entity_factory->create_entity(
			'filter',
			array(
				'name'         => 'Inherited filter',
				'collection'   => $parent,
				'metadatum'    => $text,
				'filter_type'  => 'Tainacan\Filter_Types\Selectbox',
				'status'       => 'publish',
			),
			true
		);

		$repository = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Repository text',
				'collection_id' => $metadata_repository->get_default_metadata_attribute(),
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);

		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Child',
				'status' => 'publish',
			),
			true
		);

		wp_update_post(
			array(
				'ID'          => $child->get_id(),
				'post_parent' => $parent->get_id(),
			)
		);

		$child = $collections->fetch( $child->get_id() );
		$child->set_metadata_section_order(
			array(
				array(
					'id'             => $section->get_id(),
					'enabled'        => true,
					'metadata_order' => array(
						array(
							'id'      => $text->get_id(),
							'enabled' => false,
						),
					),
				),
			)
		);
		$child->set_filters_order(
			array(
				array(
					'id'      => $filter->get_id(),
					'enabled' => true,
				),
			)
		);
		$child->validate();
		$collections->update( $child );

		$own = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Own text',
				'collection'    => $child,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);

		$child_item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'Child item',
				'collection' => $child,
				'status'     => 'publish',
			),
			true
		);
		$this->tainacan_item_metadata_factory->create_item_metadata( $child_item, $text, 'child value' );

		$parent_item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'Parent item',
				'collection' => $parent,
				'status'     => 'publish',
			),
			true
		);
		$this->tainacan_item_metadata_factory->create_item_metadata( $parent_item, $text, 'parent value' );

		\Tainacan\Migrations\Collection_Hierarchy_Migration::run();
		\Tainacan\Migrations\Collection_Hierarchy_Migration::run();

		$child = $collections->fetch( $child->get_id() );
		$this->assertEquals( 0, (int) wp_get_post_parent_id( $child->get_id() ) );

		$ids = array_map( 'intval', $metadata_repository->fetch_ids_by_collection( $child, array( 'include_disabled' => true ) ) );
		$this->assertContains( (int) $own->get_id(), $ids );
		$this->assertContains( (int) $repository->get_id(), $ids );
		$this->assertNotContains( (int) $text->get_id(), $ids );
		$child_metadata = $metadata_repository->fetch_by_collection( $child, array( 'include_disabled' => true ) );
		$this->assertEquals( 1, $this->count_named( $child_metadata, 'Inherited text' ) );
		$this->assertEquals( 1, $this->count_named( $child_metadata, 'Repository text' ) );

		$text_copy_id = $this->copy_id( \Tainacan\Entities\Metadatum::$post_type, $child->get_id(), $text->get_id() );
		$inner_copy   = new \Tainacan\Entities\Metadatum( $this->copy_id( \Tainacan\Entities\Metadatum::$post_type, $child->get_id(), $inner->get_id() ) );
		$section_copy = new \Tainacan\Entities\Metadata_Section( $this->copy_id( \Tainacan\Entities\Metadata_Section::$post_type, $child->get_id(), $section->get_id() ) );
		$filter_copy  = new \Tainacan\Entities\Filter( $this->copy_id( \Tainacan\Entities\Filter::$post_type, $child->get_id(), $filter->get_id() ) );

		$this->assertGreaterThan( 0, $text_copy_id );
		$this->assertEquals( 'child value', get_post_meta( $child_item->get_id(), $text_copy_id, true ) );
		$this->assertSame( '', get_post_meta( $child_item->get_id(), $text->get_id(), true ) );
		$this->assertEquals( 'parent value', get_post_meta( $parent_item->get_id(), $text->get_id(), true ) );

		$this->assertEquals( (int) $child->get_id(), (int) $section_copy->get_collection_id() );
		$rules = $section_copy->get_conditional_section_rules();
		$this->assertArrayHasKey( $text_copy_id, (array) $rules );
		$this->assertEquals( (int) $section_copy->get_id(), (int) ( new \Tainacan\Entities\Metadatum( $text_copy_id ) )->get_metadata_section_id() );
		$this->assertEquals( (int) $child->get_id(), (int) $inner_copy->get_collection_id() );
		$this->assertEquals(
			$this->copy_id( \Tainacan\Entities\Metadatum::$post_type, $child->get_id(), $compound->get_id() ),
			(int) $inner_copy->get_parent()
		);
		$this->assertEquals( $text_copy_id, (int) $filter_copy->get_metadatum_id() );
		$this->assertEquals( (int) $child->get_id(), (int) $filter_copy->get_collection_id() );

		$section_order = $child->get_metadata_section_order();
		$this->assertEquals( (int) $section_copy->get_id(), (int) $section_order[0]['id'] );
		$this->assertEquals( $text_copy_id, (int) $section_order[0]['metadata_order'][0]['id'] );
		$this->assertFalse( $section_order[0]['metadata_order'][0]['enabled'] );

		$filters_order = $child->get_filters_order();
		$this->assertEquals( (int) $filter_copy->get_id(), (int) $filters_order[0]['id'] );
	}

	function test_core_metadata_values_move_to_the_child() {
		$collections = \Tainacan\Repositories\Collections::get_instance();

		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Core parent',
				'status' => 'publish',
			),
			true
		);
		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Core child',
				'status' => 'publish',
			),
			true
		);

		wp_update_post(
			array(
				'ID'          => $child->get_id(),
				'post_parent' => $parent->get_id(),
			)
		);

		$child = $collections->fetch( $child->get_id() );
		foreach ( $child->get_core_metadata() as $core ) {
			update_post_meta( $core->get_id(), 'metadata_type', 'to_delete' );
			wp_delete_post( $core->get_id(), true );
		}

		$item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'Kept title',
				'description' => 'Kept description',
				'collection'  => $child,
				'status'      => 'publish',
			),
			true
		);
		$parent_title = $parent->get_core_title_metadatum();
		update_post_meta( $item->get_id(), $parent_title->get_id(), 'Kept title' );

		\Tainacan\Migrations\Collection_Hierarchy_Migration::run();

		$child = $collections->fetch( $child->get_id() );
		$child_title = $child->get_core_title_metadatum();

		$this->assertInstanceOf( '\Tainacan\Entities\Metadatum', $child_title );
		$this->assertNotEquals( (int) $parent_title->get_id(), (int) $child_title->get_id() );
		$this->assertEquals( (int) $child->get_id(), (int) $child_title->get_collection_id() );
		$this->assertEquals( 'Kept title', get_post_meta( $item->get_id(), $child_title->get_id(), true ) );
		$this->assertSame( '', get_post_meta( $item->get_id(), $parent_title->get_id(), true ) );
		$this->assertEquals( 'Kept title', get_post( $item->get_id() )->post_title );
		$this->assertEquals( 0, (int) wp_get_post_parent_id( $child->get_id() ) );
	}

	function test_grandchild_copies_original_ancestor_metadata() {
		$metadata_repository = \Tainacan\Repositories\Metadata::get_instance();

		$grandfather = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Grandfather',
				'status' => 'publish',
			),
			true
		);
		$grandfather_text = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'From grandfather',
				'collection'    => $grandfather,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);

		$father = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Father',
				'status' => 'publish',
			),
			true
		);
		wp_update_post(
			array(
				'ID'          => $father->get_id(),
				'post_parent' => $grandfather->get_id(),
			)
		);
		$father_text = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'From father',
				'collection'    => $father,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);

		$son = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Son',
				'status' => 'publish',
			),
			true
		);
		wp_update_post(
			array(
				'ID'          => $son->get_id(),
				'post_parent' => $father->get_id(),
			)
		);

		\Tainacan\Migrations\Collection_Hierarchy_Migration::run();

		$son_metadata = $metadata_repository->fetch_by_collection( \Tainacan\Repositories\Collections::get_instance()->fetch( $son->get_id() ) );
		$this->assertEquals( 1, $this->count_named( $son_metadata, 'From grandfather' ) );
		$this->assertEquals( 1, $this->count_named( $son_metadata, 'From father' ) );
		$this->assertEquals(
			(int) $grandfather_text->get_id(),
			(int) get_post_meta( $this->copy_id( \Tainacan\Entities\Metadatum::$post_type, $son->get_id(), $grandfather_text->get_id() ), \Tainacan\Migrations\Collection_Hierarchy_Migration::COPIED_FROM_META, true )
		);
		$this->assertEquals(
			(int) $father_text->get_id(),
			(int) get_post_meta( $this->copy_id( \Tainacan\Entities\Metadatum::$post_type, $son->get_id(), $father_text->get_id() ), \Tainacan\Migrations\Collection_Hierarchy_Migration::COPIED_FROM_META, true )
		);
		$this->assertEquals( 0, (int) wp_get_post_parent_id( $father->get_id() ) );
		$this->assertEquals( 0, (int) wp_get_post_parent_id( $son->get_id() ) );
	}

	function test_default_orderby_follows_the_copied_field() {
		$collections = \Tainacan\Repositories\Collections::get_instance();

		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Order parent',
				'status' => 'publish',
			),
			true
		);
		$text = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Sort field',
				'collection'    => $parent,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);
		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Order child',
				'status' => 'publish',
			),
			true
		);
		wp_update_post(
			array(
				'ID'          => $child->get_id(),
				'post_parent' => $parent->get_id(),
			)
		);
		$child = $collections->fetch( $child->get_id() );
		$child->set_default_orderby(
			array(
				'metakey' => $text->get_id(),
				'orderby' => 'meta_value',
			)
		);
		$child->validate();
		$collections->update( $child );

		\Tainacan\Migrations\Collection_Hierarchy_Migration::run();

		$child = $collections->fetch( $child->get_id() );
		$orderby = $child->get_default_orderby();
		if ( is_string( $orderby ) ) {
			$orderby = tainacan_maybe_unserialize_array( $orderby );
		}
		$copy_id = $this->copy_id( \Tainacan\Entities\Metadatum::$post_type, $child->get_id(), $text->get_id() );

		$this->assertGreaterThan( 0, $copy_id );
		$this->assertEquals( $copy_id, (int) $orderby['metakey'] );
	}

	function test_taxonomy_field_is_copied_and_registered_on_the_child() {
		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Taxonomy parent',
				'status' => 'publish',
			),
			true
		);
		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'        => 'Inherited taxonomy',
				'collections' => array( $parent ),
				'status'      => 'publish',
			),
			true
		);
		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'Inherited taxonomy field',
				'collection'            => $parent,
				'metadata_type'         => 'Tainacan\Metadata_Types\Taxonomy',
				'status'                => 'publish',
				'metadata_type_options' => array(
					'taxonomy_id'     => $taxonomy->get_id(),
					'allow_new_terms' => 'no',
				),
			),
			true
		);
		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Taxonomy child',
				'status' => 'publish',
			),
			true
		);
		wp_update_post(
			array(
				'ID'          => $child->get_id(),
				'post_parent' => $parent->get_id(),
			)
		);

		\Tainacan\Migrations\Collection_Hierarchy_Migration::run();

		$child = \Tainacan\Repositories\Collections::get_instance()->fetch( $child->get_id() );
		$copy_id = $this->copy_id( \Tainacan\Entities\Metadatum::$post_type, $child->get_id(), $metadatum->get_id() );
		$copy = new \Tainacan\Entities\Metadatum( $copy_id );

		$this->assertGreaterThan( 0, $copy_id );
		$this->assertEquals( (int) $child->get_id(), (int) $copy->get_collection_id() );
		$this->assertTrue( is_object_in_taxonomy( $child->get_db_identifier(), $taxonomy->get_db_identifier() ) );
	}

	function test_trashed_child_is_migrated() {
		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Trash parent',
				'status' => 'publish',
			),
			true
		);
		$text = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Trash inherited',
				'collection'    => $parent,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);
		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Trash child',
				'status' => 'publish',
			),
			true
		);
		wp_update_post(
			array(
				'ID'          => $child->get_id(),
				'post_parent' => $parent->get_id(),
			)
		);
		wp_trash_post( $child->get_id() );

		\Tainacan\Migrations\Collection_Hierarchy_Migration::run();

		$this->assertEquals( 0, (int) wp_get_post_parent_id( $child->get_id() ) );
		$this->assertGreaterThan( 0, $this->copy_id( \Tainacan\Entities\Metadatum::$post_type, $child->get_id(), $text->get_id() ) );
	}

	function test_grandchild_item_value_moves_to_the_copy() {
		$grandfather = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Value grandfather',
				'status' => 'publish',
			),
			true
		);
		$text = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Grandfather value',
				'collection'    => $grandfather,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);
		$father = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Value father',
				'status' => 'publish',
			),
			true
		);
		wp_update_post(
			array(
				'ID'          => $father->get_id(),
				'post_parent' => $grandfather->get_id(),
			)
		);
		$son = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Value son',
				'status' => 'publish',
			),
			true
		);
		wp_update_post(
			array(
				'ID'          => $son->get_id(),
				'post_parent' => $father->get_id(),
			)
		);
		$item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'Grandchild item',
				'collection' => $son,
				'status'     => 'publish',
			),
			true
		);
		$this->tainacan_item_metadata_factory->create_item_metadata( $item, $text, 'kept on the son' );

		\Tainacan\Migrations\Collection_Hierarchy_Migration::run();

		$copy_id = $this->copy_id( \Tainacan\Entities\Metadatum::$post_type, $son->get_id(), $text->get_id() );
		$this->assertGreaterThan( 0, $copy_id );
		$this->assertEquals( 'kept on the son', get_post_meta( $item->get_id(), $copy_id, true ) );
		$this->assertSame( '', get_post_meta( $item->get_id(), $text->get_id(), true ) );
	}

	function test_private_inherited_field_is_copied_as_private() {
		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Private parent',
				'status' => 'publish',
			),
			true
		);
		$private = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Private inherited',
				'collection'    => $parent,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'private',
			),
			true
		);
		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Private child',
				'status' => 'publish',
			),
			true
		);
		wp_update_post(
			array(
				'ID'          => $child->get_id(),
				'post_parent' => $parent->get_id(),
			)
		);

		\Tainacan\Migrations\Collection_Hierarchy_Migration::run();

		$copy_id = $this->copy_id( \Tainacan\Entities\Metadatum::$post_type, $child->get_id(), $private->get_id() );
		$copy    = new \Tainacan\Entities\Metadatum( $copy_id );

		$this->assertGreaterThan( 0, $copy_id );
		$this->assertEquals( 'private', $copy->get_status() );
	}

	function test_inherited_field_with_empty_name_is_still_copied() {
		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Empty name parent',
				'status' => 'publish',
			),
			true
		);
		$text = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Empty inherited',
				'collection'    => $parent,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);
		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Empty name child',
				'status' => 'publish',
			),
			true
		);
		wp_update_post(
			array(
				'ID'          => $child->get_id(),
				'post_parent' => $parent->get_id(),
			)
		);
		wp_update_post(
			array(
				'ID'         => $text->get_id(),
				'post_title' => '',
			)
		);

		\Tainacan\Migrations\Collection_Hierarchy_Migration::run();

		$copy_id = $this->copy_id( \Tainacan\Entities\Metadatum::$post_type, $child->get_id(), $text->get_id() );
		$this->assertGreaterThan( 0, $copy_id );
		$this->assertEquals( 'publish', get_post_status( $copy_id ) );
		$this->assertEquals( 0, (int) wp_get_post_parent_id( $child->get_id() ) );
	}

	function test_taxonomy_field_stays_readable_when_the_taxonomy_is_gone() {
		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Missing taxonomy parent',
				'status' => 'publish',
			),
			true
		);
		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'        => 'Soon deleted taxonomy',
				'collections' => array( $parent ),
				'status'      => 'publish',
			),
			true
		);
		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'Orphan taxonomy field',
				'collection'            => $parent,
				'metadata_type'         => 'Tainacan\Metadata_Types\Taxonomy',
				'status'                => 'publish',
				'metadata_type_options' => array(
					'taxonomy_id'     => $taxonomy->get_id(),
					'allow_new_terms' => 'no',
				),
			),
			true
		);
		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Missing taxonomy child',
				'status' => 'publish',
			),
			true
		);
		wp_update_post(
			array(
				'ID'          => $child->get_id(),
				'post_parent' => $parent->get_id(),
			)
		);
		wp_delete_post( $taxonomy->get_id(), true );

		\Tainacan\Migrations\Collection_Hierarchy_Migration::run();

		$child   = \Tainacan\Repositories\Collections::get_instance()->fetch( $child->get_id() );
		$copy_id = $this->copy_id( \Tainacan\Entities\Metadatum::$post_type, $child->get_id(), $metadatum->get_id() );
		$ids     = array_map( 'intval', \Tainacan\Repositories\Metadata::get_instance()->fetch_ids_by_collection( $child ) );

		$this->assertGreaterThan( 0, $copy_id );
		$this->assertEquals( 'publish', get_post_status( $copy_id ) );
		$this->assertContains( $copy_id, $ids );
	}

	function test_public_taxonomy_field_is_copied_when_the_taxonomy_is_private() {
		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Private taxonomy parent',
				'status' => 'publish',
			),
			true
		);
		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'        => 'Later private taxonomy',
				'collections' => array( $parent ),
				'status'      => 'publish',
			),
			true
		);
		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'Public taxonomy field',
				'collection'            => $parent,
				'metadata_type'         => 'Tainacan\Metadata_Types\Taxonomy',
				'status'                => 'publish',
				'metadata_type_options' => array(
					'taxonomy_id'     => $taxonomy->get_id(),
					'allow_new_terms' => 'no',
				),
			),
			true
		);
		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Private taxonomy child',
				'status' => 'publish',
			),
			true
		);
		wp_update_post(
			array(
				'ID'          => $child->get_id(),
				'post_parent' => $parent->get_id(),
			)
		);
		wp_update_post(
			array(
				'ID'          => $taxonomy->get_id(),
				'post_status' => 'private',
			)
		);

		\Tainacan\Migrations\Collection_Hierarchy_Migration::run();

		$copy_id = $this->copy_id( \Tainacan\Entities\Metadatum::$post_type, $child->get_id(), $metadatum->get_id() );
		$this->assertGreaterThan( 0, $copy_id );
		$this->assertEquals( 'publish', get_post_status( $copy_id ) );
		$this->assertEquals( 0, (int) wp_get_post_parent_id( $child->get_id() ) );
	}

	function test_existing_child_taxonomy_field_does_not_duplicate_item_meta() {
		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Shared taxonomy parent',
				'status' => 'publish',
			),
			true
		);
		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'        => 'Shared taxonomy',
				'collections' => array( $parent ),
				'status'      => 'publish',
			),
			true
		);
		$parent_field = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'Parent taxonomy field',
				'collection'            => $parent,
				'metadata_type'         => 'Tainacan\Metadata_Types\Taxonomy',
				'status'                => 'publish',
				'metadata_type_options' => array(
					'taxonomy_id'     => $taxonomy->get_id(),
					'allow_new_terms' => 'no',
				),
			),
			true
		);
		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Shared taxonomy child',
				'status' => 'publish',
			),
			true
		);
		$child_field = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'Child taxonomy field',
				'collection'            => $child,
				'metadata_type'         => 'Tainacan\Metadata_Types\Taxonomy',
				'status'                => 'publish',
				'metadata_type_options' => array(
					'taxonomy_id'     => $taxonomy->get_id(),
					'allow_new_terms' => 'no',
				),
			),
			true
		);
		wp_update_post(
			array(
				'ID'          => $child->get_id(),
				'post_parent' => $parent->get_id(),
			)
		);
		$item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'Child item with two keys',
				'collection' => $child,
				'status'     => 'publish',
			),
			true
		);
		add_post_meta( $item->get_id(), $child_field->get_id(), 'own value' );
		add_post_meta( $item->get_id(), $parent_field->get_id(), 'inherited value' );

		\Tainacan\Migrations\Collection_Hierarchy_Migration::run();

		$this->assertEquals( array( 'own value' ), get_post_meta( $item->get_id(), $child_field->get_id(), false ) );
		$this->assertSame( '', get_post_meta( $item->get_id(), $parent_field->get_id(), true ) );
		$this->assertEquals( 0, $this->copy_id( \Tainacan\Entities\Metadatum::$post_type, $child->get_id(), $parent_field->get_id() ) );
	}

	function test_failed_copy_leaves_the_migration_retryable() {
		delete_option( '_migration_copy_inherited_collection_metadata' );

		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Retry parent',
				'status' => 'publish',
			),
			true
		);
		$text = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Retry inherited',
				'collection'    => $parent,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);
		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Retry child',
				'status' => 'publish',
			),
			true
		);
		wp_update_post(
			array(
				'ID'          => $child->get_id(),
				'post_parent' => $parent->get_id(),
			)
		);

		$fail_insert = true;
		$block_copy  = function ( $maybe_empty, $postarr ) use ( &$fail_insert ) {
			if ( $fail_insert && isset( $postarr['post_title'] ) && 'Retry inherited' === $postarr['post_title'] ) {
				return true;
			}
			return $maybe_empty;
		};
		add_filter( 'wp_insert_post_empty_content', $block_copy, 10, 2 );

		\Tainacan\Migrations::run_migrations();

		$this->assertEmpty( get_option( '_migration_copy_inherited_collection_metadata' ) );
		$this->assertEquals( (int) $parent->get_id(), (int) wp_get_post_parent_id( $child->get_id() ) );

		$fail_insert = false;
		\Tainacan\Migrations::run_migrations();
		remove_filter( 'wp_insert_post_empty_content', $block_copy, 10 );

		$this->assertEquals( 1, (int) get_option( '_migration_copy_inherited_collection_metadata' ) );
		$this->assertEquals( 0, (int) wp_get_post_parent_id( $child->get_id() ) );
		$this->assertGreaterThan( 0, $this->copy_id( \Tainacan\Entities\Metadatum::$post_type, $child->get_id(), $text->get_id() ) );
	}

	private function copy_id( $post_type, $collection_id, $source_id ) {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} src ON src.post_id = p.ID AND src.meta_key = %s AND src.meta_value = %s
				INNER JOIN {$wpdb->postmeta} col ON col.post_id = p.ID AND col.meta_key = 'collection_id' AND col.meta_value = %s
				WHERE p.post_type = %s
				LIMIT 1",
				\Tainacan\Migrations\Collection_Hierarchy_Migration::COPIED_FROM_META,
				(string) $source_id,
				(string) $collection_id,
				$post_type
			)
		);
	}

	private function count_named( $metadata, $name ) {
		$count = 0;
		foreach ( (array) $metadata as $metadatum ) {
			if ( $metadatum instanceof \Tainacan\Entities\Metadatum && $metadatum->get_name() === $name ) {
				$count++;
			}
		}
		return $count;
	}
}
