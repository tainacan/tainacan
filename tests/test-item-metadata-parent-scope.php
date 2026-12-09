<?php

namespace Tainacan\Tests;

use Tainacan\Entities\Item_Metadata_Entity;

/**
 * parent_meta_id must refer to a compound row of the item being edited.
 *
 * @group api
 * @group compound_metadatum
 */
class Test_Item_Metadata_Parent_Scope extends TAINACAN_UnitApiTestCase {

	private function create_compound_item() {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'collection',
				'status' => 'publish',
			),
			true
		);

		$compound = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'compound',
				'description'   => 'description',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Compound',
				'status'        => 'publish',
				'multiple'      => 'yes',
			),
			true
		);

		$child = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'child',
				'description'   => 'description',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
				'parent'        => $compound->get_id(),
			),
			true
		);

		$item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'item',
				'description' => 'description',
				'collection'  => $collection,
				'status'      => 'publish',
			),
			true
		);

		$repository = \Tainacan\Repositories\Item_Metadata::get_instance();
		$value = new Item_Metadata_Entity( $item, $child );
		$value->set_value( 'kept' );
		$value->validate();
		$value = $repository->insert( $value );

		return array(
			'collection'      => $collection,
			'compound'        => $compound,
			'child'           => $child,
			'item'            => $item,
			'parent_meta_id'  => (int) $value->get_parent_meta_id(),
		);
	}

	private function contributor_who_can_edit( $collection ) {
		$capabilities = $collection->get_items_capabilities();
		$user_id = $this->factory()->user->create( array( 'role' => 'subscriber' ) );
		$user = get_userdata( $user_id );
		$user->add_cap( $capabilities->edit_published_posts );
		$user->add_cap( $capabilities->edit_others_posts );
		return $user_id;
	}

	public function test_entity_rejects_parent_meta_from_another_item() {
		$own = $this->create_compound_item();
		$other = $this->create_compound_item();

		$rejected = new Item_Metadata_Entity( $own['item'], $own['child'], null, $other['parent_meta_id'] );
		$this->assertSame( 0, $rejected->get_parent_meta_id() );

		$accepted = new Item_Metadata_Entity( $own['item'], $own['child'], null, $own['parent_meta_id'] );
		$this->assertSame( $own['parent_meta_id'], $accepted->get_parent_meta_id() );
	}

	public function test_remove_compound_value_is_scoped_to_the_item() {
		$own = $this->create_compound_item();
		$other = $this->create_compound_item();
		$repository = \Tainacan\Repositories\Item_Metadata::get_instance();
		$page_id = $this->factory()->post->create( array(
			'post_type'   => 'page',
			'post_status' => 'publish',
		) );
		$page_meta_id = (int) add_post_meta( $page_id, 'unrelated', 'keep-me' );

		$this->setExpectedIncorrectUsage( 'Tainacan\Repositories\Item_Metadata::remove_compound_value' );
		$repository->remove_compound_value( $other['parent_meta_id'] );
		$repository->remove_compound_value( $other['parent_meta_id'], $own['item']->get_id(), $own['compound']->get_id() );
		$repository->remove_compound_value( $page_meta_id, $page_id, $own['compound']->get_id() );

		$this->assertNotFalse( get_metadata_by_mid( 'post', $other['parent_meta_id'] ) );
		$page_meta = get_metadata_by_mid( 'post', $page_meta_id );
		$this->assertIsObject( $page_meta );
		$this->assertSame( 'keep-me', $page_meta->meta_value );

		$own_parent = get_metadata_by_mid( 'post', $own['parent_meta_id'] );
		$this->assertIsArray( $own_parent->meta_value );
		$child_ids = $own_parent->meta_value;
		$child_ids[] = $page_meta_id;
		update_metadata_by_mid( 'post', $own['parent_meta_id'], $child_ids );

		$sibling = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'sibling',
				'description'   => 'description',
				'collection'    => $own['collection'],
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);
		$sibling_meta_id = (int) add_post_meta( $own['item']->get_id(), $sibling->get_id(), 'keep-sibling' );
		$child_ids[] = $sibling_meta_id;
		update_metadata_by_mid( 'post', $own['parent_meta_id'], $child_ids );

		$removed = $repository->remove_compound_value( $own['parent_meta_id'], $own['item']->get_id(), $own['compound']->get_id() );
		$this->assertContains( (int) $own_parent->meta_value[0], $removed );
		$this->assertNotContains( $sibling_meta_id, $removed );
		$this->assertFalse( get_metadata_by_mid( 'post', $own['parent_meta_id'] ) );
		$this->assertFalse( get_metadata_by_mid( 'post', (int) $own_parent->meta_value[0] ) );
		$page_meta = get_metadata_by_mid( 'post', $page_meta_id );
		$this->assertIsObject( $page_meta );
		$this->assertSame( 'keep-me', $page_meta->meta_value );
		$sibling_meta = get_metadata_by_mid( 'post', $sibling_meta_id );
		$this->assertIsObject( $sibling_meta );
		$this->assertSame( 'keep-sibling', $sibling_meta->meta_value );
	}

	public function test_compound_helpers_do_not_write_a_foreign_parent() {
		$own = $this->create_compound_item();
		$other = $this->create_compound_item();
		$repository = \Tainacan\Repositories\Item_Metadata::get_instance();
		$before = get_metadata_by_mid( 'post', $other['parent_meta_id'] );

		$forced = new Item_Metadata_Entity_Foreign_Parent( $own['item'], $own['child'] );
		$forced->force_parent_meta_id( $other['parent_meta_id'] );
		$child_id = (int) add_post_meta( $own['item']->get_id(), $own['child']->get_id(), 'extra' );

		$this->assertNull( $repository->add_compound_value( $forced, $child_id ) );
		$repository->upclean_compound_value( $forced );

		$after = get_metadata_by_mid( 'post', $other['parent_meta_id'] );
		$this->assertEquals( $before->meta_value, $after->meta_value );
	}

	public function test_get_value_ignores_a_meta_id_from_outside_this_metadatum() {
		$own = $this->create_compound_item();
		$other = $this->create_compound_item();
		$repository = \Tainacan\Repositories\Item_Metadata::get_instance();
		$own_parent = get_metadata_by_mid( 'post', $own['parent_meta_id'] );
		$other_parent = get_metadata_by_mid( 'post', $other['parent_meta_id'] );
		$this->assertIsArray( $own_parent->meta_value );
		$this->assertIsArray( $other_parent->meta_value );
		$own_child_meta_id = (int) $own_parent->meta_value[0];
		$other_child_meta_id = (int) $other_parent->meta_value[0];

		$owned = new Item_Metadata_Entity_Foreign_Parent( $own['item'], $own['child'] );
		$owned->force_meta_id( $own_child_meta_id );
		$this->assertSame( 'kept', $repository->get_value( $owned ) );

		$foreign = new Item_Metadata_Entity_Foreign_Parent( $own['item'], $own['child'] );
		$foreign->force_meta_id( $other_child_meta_id );
		$this->assertSame( '', $repository->get_value( $foreign ) );

		$wrong_key = new Item_Metadata_Entity_Foreign_Parent( $own['item'], $own['child'] );
		$wrong_key->force_meta_id( $own['parent_meta_id'] );
		$this->assertSame( '', $repository->get_value( $wrong_key ) );

		$this->assertNotFalse( get_metadata_by_mid( 'post', $other_child_meta_id ) );
		$this->assertNotFalse( get_metadata_by_mid( 'post', $own['parent_meta_id'] ) );
	}

	public function test_delete_rejects_same_item_meta_that_is_not_this_compound() {
		$own = $this->create_compound_item();
		$repository = \Tainacan\Repositories\Item_Metadata::get_instance();
		$parent = get_metadata_by_mid( 'post', $own['parent_meta_id'] );
		$this->assertIsArray( $parent->meta_value );
		$child_meta_id = (int) $parent->meta_value[0];

		$other_compound = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'other compound',
				'description'   => 'description',
				'collection'    => $own['collection'],
				'metadata_type' => 'Tainacan\Metadata_Types\Compound',
				'status'        => 'publish',
				'multiple'      => 'yes',
			),
			true
		);
		$other_child = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'other child',
				'description'   => 'description',
				'collection'    => $own['collection'],
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
				'parent'        => $other_compound->get_id(),
			),
			true
		);
		$other_value = new Item_Metadata_Entity( $own['item'], $other_child );
		$other_value->set_value( 'other-group' );
		$other_value->validate();
		$other_value = $repository->insert( $other_value );
		$other_group_id = (int) $other_value->get_parent_meta_id();

		$user_id = $this->contributor_who_can_edit( $own['collection'] );
		wp_set_current_user( $user_id );

		foreach ( array( $child_meta_id, $other_group_id ) as $parent_meta_id ) {
			$request = new \WP_REST_Request(
				'DELETE',
				$this->namespace . '/item/' . $own['item']->get_id() . '/metadata/' . $own['compound']->get_id()
			);
			$request->set_body( wp_json_encode( array(
				'parent_meta_id' => $parent_meta_id,
			) ) );
			$response = $this->server->dispatch( $request );
			$this->assertSame( 403, $response->get_status() );
		}

		$this->assertNotFalse( get_metadata_by_mid( 'post', $own['parent_meta_id'] ) );
		$this->assertNotFalse( get_metadata_by_mid( 'post', $child_meta_id ) );
		$this->assertNotFalse( get_metadata_by_mid( 'post', $other_group_id ) );
	}

	public function test_delete_rejects_parent_meta_outside_the_url_item() {
		$own = $this->create_compound_item();
		$other = $this->create_compound_item();
		$page_id = $this->factory()->post->create( array(
			'post_type'   => 'page',
			'post_status' => 'publish',
		) );
		$page_meta_id = (int) add_post_meta( $page_id, 'unrelated', 'keep-me' );

		$user_id = $this->contributor_who_can_edit( $own['collection'] );
		wp_set_current_user( $user_id );
		$this->assertTrue( $own['item']->can_edit() );
		$this->assertTrue( $own['compound']->can_read() );

		foreach ( array( $other['parent_meta_id'], $page_meta_id ) as $parent_meta_id ) {
			$request = new \WP_REST_Request(
				'DELETE',
				$this->namespace . '/item/' . $own['item']->get_id() . '/metadata/' . $own['compound']->get_id()
			);
			$request->set_body( wp_json_encode( array(
				'parent_meta_id' => $parent_meta_id,
			) ) );
			$response = $this->server->dispatch( $request );
			$this->assertSame( 403, $response->get_status() );
		}

		$this->assertNotFalse( get_metadata_by_mid( 'post', $other['parent_meta_id'] ) );
		$this->assertNotFalse( get_metadata_by_mid( 'post', $own['parent_meta_id'] ) );
		$page_meta = get_metadata_by_mid( 'post', $page_meta_id );
		$this->assertIsObject( $page_meta );
		$this->assertSame( 'keep-me', $page_meta->meta_value );
	}

	public function test_update_rejects_parent_meta_outside_the_url_item() {
		$own = $this->create_compound_item();
		$other = $this->create_compound_item();
		$before = get_metadata_by_mid( 'post', $other['parent_meta_id'] );

		$user_id = $this->contributor_who_can_edit( $own['collection'] );
		wp_set_current_user( $user_id );
		$this->assertTrue( $own['item']->can_edit() );
		$this->assertTrue( $own['child']->can_read() );

		$request = new \WP_REST_Request(
			'PATCH',
			$this->namespace . '/item/' . $own['item']->get_id() . '/metadata/' . $own['child']->get_id()
		);
		$request->set_body( wp_json_encode( array(
			'parent_meta_id' => (string) $other['parent_meta_id'],
			'values'         => 'overwrite',
		) ) );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 403, $response->get_status() );
		$after = get_metadata_by_mid( 'post', $other['parent_meta_id'] );
		$this->assertEquals( $before->meta_value, $after->meta_value );
	}

	public function test_contributor_can_delete_own_compound_group() {
		$own = $this->create_compound_item();
		$user_id = $this->contributor_who_can_edit( $own['collection'] );
		wp_set_current_user( $user_id );

		$request = new \WP_REST_Request(
			'DELETE',
			$this->namespace . '/item/' . $own['item']->get_id() . '/metadata/' . $own['compound']->get_id()
		);
		$request->set_body( wp_json_encode( array(
			'parent_meta_id' => $own['parent_meta_id'],
		) ) );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertFalse( get_metadata_by_mid( 'post', $own['parent_meta_id'] ) );
	}

	public function test_clearing_one_group_does_not_return_another_groups_value() {
		$own = $this->create_compound_item();
		$repository = \Tainacan\Repositories\Item_Metadata::get_instance();
		$first_parent = get_metadata_by_mid( 'post', $own['parent_meta_id'] );
		$this->assertIsArray( $first_parent->meta_value );
		$first_child_id = (int) $first_parent->meta_value[0];

		$second = new Item_Metadata_Entity( $own['item'], $own['child'] );
		$second->set_value( 'b2' );
		$second->validate();
		$second = $repository->insert( $second );
		$second_parent_id = (int) $second->get_parent_meta_id();
		$second_parent = get_metadata_by_mid( 'post', $second_parent_id );
		$this->assertIsArray( $second_parent->meta_value );
		$second_child_id = (int) $second_parent->meta_value[0];

		$request = new \WP_REST_Request(
			'PATCH',
			$this->namespace . '/item/' . $own['item']->get_id() . '/metadata/' . $own['child']->get_id()
		);
		$request->set_body( wp_json_encode( array(
			'parent_meta_id' => $second_parent_id,
			'values'         => '',
		) ) );
		$response = $this->server->dispatch( $request );
		$data = $response->get_data();

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( '', $data['value'] );
		$this->assertSame( 'kept', get_metadata_by_mid( 'post', $first_child_id )->meta_value );
		$this->assertFalse( get_metadata_by_mid( 'post', $second_child_id ) );
	}

	public function test_update_rejects_same_item_meta_that_is_not_this_compound() {
		$own = $this->create_compound_item();
		$repository = \Tainacan\Repositories\Item_Metadata::get_instance();
		$other_compound = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'other compound',
				'description'   => 'description',
				'collection'    => $own['collection'],
				'metadata_type' => 'Tainacan\Metadata_Types\Compound',
				'status'        => 'publish',
				'multiple'      => 'yes',
			),
			true
		);
		$other_child = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'other child',
				'description'   => 'description',
				'collection'    => $own['collection'],
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
				'parent'        => $other_compound->get_id(),
			),
			true
		);
		$other_value = new Item_Metadata_Entity( $own['item'], $other_child );
		$other_value->set_value( 'other-group' );
		$other_value->validate();
		$other_value = $repository->insert( $other_value );
		$before = get_metadata_by_mid( 'post', $own['parent_meta_id'] );

		$request = new \WP_REST_Request(
			'PATCH',
			$this->namespace . '/item/' . $own['item']->get_id() . '/metadata/' . $own['child']->get_id()
		);
		$request->set_body( wp_json_encode( array(
			'parent_meta_id' => (int) $other_value->get_parent_meta_id(),
			'values'         => 'overwrite',
		) ) );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 403, $response->get_status() );
		$after = get_metadata_by_mid( 'post', $own['parent_meta_id'] );
		$this->assertEquals( $before->meta_value, $after->meta_value );
		$this->assertNotFalse( get_metadata_by_mid( 'post', (int) $other_value->get_parent_meta_id() ) );
	}

	public function test_update_rejects_parent_meta_for_a_plain_metadatum() {
		$own = $this->create_compound_item();
		$plain = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'plain',
				'description'   => 'description',
				'collection'    => $own['collection'],
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);
		$before = get_metadata_by_mid( 'post', $own['parent_meta_id'] );

		$request = new \WP_REST_Request(
			'PATCH',
			$this->namespace . '/item/' . $own['item']->get_id() . '/metadata/' . $plain->get_id()
		);
		$request->set_body( wp_json_encode( array(
			'parent_meta_id' => $own['parent_meta_id'],
			'values'         => 'overwrite',
		) ) );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 403, $response->get_status() );
		$after = get_metadata_by_mid( 'post', $own['parent_meta_id'] );
		$this->assertEquals( $before->meta_value, $after->meta_value );
		$this->assertFalse( metadata_exists( 'post', $own['item']->get_id(), $plain->get_id() ) );
	}

	public function test_compound_value_skips_a_child_row_from_another_item() {
		$own = $this->create_compound_item();
		$other = $this->create_compound_item();
		$own_parent = get_metadata_by_mid( 'post', $own['parent_meta_id'] );
		$other_parent = get_metadata_by_mid( 'post', $other['parent_meta_id'] );
		$this->assertIsArray( $own_parent->meta_value );
		$this->assertIsArray( $other_parent->meta_value );
		$child_ids = $own_parent->meta_value;
		$child_ids[] = (int) $other_parent->meta_value[0];
		update_metadata_by_mid( 'post', $own['parent_meta_id'], $child_ids );

		$compound = new Item_Metadata_Entity( $own['item'], $own['compound'] );
		$groups = $compound->get_value();

		$this->assertCount( 1, $groups );
		$this->assertArrayHasKey( $own['child']->get_id(), $groups[0] );
		$this->assertSame( 'kept', $groups[0][ $own['child']->get_id() ]->get_value() );
		$this->assertArrayNotHasKey( $other['child']->get_id(), $groups[0] );
	}
}

/**
 * Test double that stores a parent id without the ownership check.
 */
class Item_Metadata_Entity_Foreign_Parent extends Item_Metadata_Entity {
	public function force_parent_meta_id( $parent_meta_id ) {
		$this->parent_meta_id = (int) $parent_meta_id;
	}

	public function force_meta_id( $meta_id ) {
		$this->meta_id = (int) $meta_id;
	}
}
