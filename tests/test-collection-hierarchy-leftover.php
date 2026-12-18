<?php

namespace Tainacan\Tests;

/**
 * Leftover collection parent/child compatibility.
 *
 * Collection parent/child is unsupported leftover storage. Writes are frozen,
 * ancestor reads still work, and the migration detaches only independent children.
 */
class CollectionHierarchyLeftover extends TAINACAN_UnitTestCase {

	function test_leftover_child_still_inherits_parent_metadata() {
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();

		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'leftover parent',
				'status' => 'publish',
			),
			true
		);

		$parent_metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'parent field',
				'collection_id' => $parent->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);

		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'leftover child',
				'status' => 'publish',
			),
			true
		);
		$child = $this->stamp_leftover_collection_parent( $child, $parent->get_id() );

		$metadata_ids = $Tainacan_Metadata->fetch_ids_by_collection( $child );
		$this->assertContains( $parent_metadatum->get_id(), $metadata_ids );
		$this->assertEquals( $parent->get_id(), $child->get_parent() );
	}

	function test_migration_detaches_independent_child() {
		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'independent parent',
				'status' => 'publish',
			),
			true
		);

		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'independent child',
				'status' => 'publish',
			),
			true
		);
		$child = $this->stamp_leftover_collection_parent( $child, $parent->get_id(), true );

		$migration = new \Tainacan\Migrations\Independent_Child_Collections();
		$this->assertTrue( $migration->can_detach( get_post( $child->get_id() ) ) );
		$migration->run();

		$this->assertEquals( 0, (int) wp_get_post_parent_id( $child->get_id() ) );
	}

	function test_migration_keeps_child_without_own_core_metadata() {
		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'core parent',
				'status' => 'publish',
			),
			true
		);

		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'core child',
				'status' => 'publish',
			),
			true
		);
		$child = $this->stamp_leftover_collection_parent( $child, $parent->get_id() );

		$migration = new \Tainacan\Migrations\Independent_Child_Collections();
		$this->assertFalse( $migration->can_detach( get_post( $child->get_id() ) ) );
		$migration->run();

		$this->assertEquals( $parent->get_id(), (int) wp_get_post_parent_id( $child->get_id() ) );
	}

	function test_migration_keeps_child_when_parent_has_extra_metadata() {
		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'structured parent',
				'status' => 'publish',
			),
			true
		);

		$this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'parent field',
				'collection_id' => $parent->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);

		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'structured child',
				'status' => 'publish',
			),
			true
		);
		$child = $this->stamp_leftover_collection_parent( $child, $parent->get_id(), true );

		$migration = new \Tainacan\Migrations\Independent_Child_Collections();
		$this->assertFalse( $migration->can_detach( get_post( $child->get_id() ) ) );
		$migration->run();

		$this->assertEquals( $parent->get_id(), (int) wp_get_post_parent_id( $child->get_id() ) );
	}

	function test_migration_keeps_child_when_items_use_parent_metadata() {
		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'valued parent',
				'status' => 'publish',
			),
			true
		);

		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'valued child',
				'status' => 'publish',
			),
			true
		);
		$child = $this->stamp_leftover_collection_parent( $child, $parent->get_id(), true );

		$item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'valued item',
				'status'     => 'publish',
				'collection' => $child,
			),
			true
		);

		$parent_title = $parent->get_core_title_metadatum();
		add_post_meta( $item->get_id(), (string) $parent_title->get_id(), 'stored under parent core' );

		$migration = new \Tainacan\Migrations\Independent_Child_Collections();
		$this->assertFalse( $migration->can_detach( get_post( $child->get_id() ) ) );
		$migration->run();

		$this->assertEquals( $parent->get_id(), (int) wp_get_post_parent_id( $child->get_id() ) );
	}

	function test_migration_keeps_child_when_settings_reference_parent_metadata() {
		$parent = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'ordered parent',
				'status' => 'publish',
			),
			true
		);

		$child = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'ordered child',
				'status' => 'publish',
			),
			true
		);
		$child = $this->stamp_leftover_collection_parent( $child, $parent->get_id(), true );

		$parent_title = $parent->get_core_title_metadatum();
		update_post_meta(
			$child->get_id(),
			'metadata_order',
			array(
				array(
					'id'      => $parent_title->get_id(),
					'enabled' => true,
				),
			)
		);

		$migration = new \Tainacan\Migrations\Independent_Child_Collections();
		$this->assertFalse( $migration->can_detach( get_post( $child->get_id() ) ) );
		$migration->run();

		$this->assertEquals( $parent->get_id(), (int) wp_get_post_parent_id( $child->get_id() ) );
	}
}
