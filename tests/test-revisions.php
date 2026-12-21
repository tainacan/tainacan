<?php
/**
 * Tests that collections and items do not store WordPress revisions.
 *
 * @package Tainacan\Tests
 */

namespace Tainacan\Tests;

use Tainacan\Entities;
use Tainacan\Repositories;

/**
 * Collections and items must not store WordPress revisions.
 *
 * @see https://github.com/tainacan/tainacan/issues/1393
 */
class Revisions extends TAINACAN_UnitTestCase {

	/**
	 * Counts the revision rows stored for a post.
	 *
	 * Queries the table directly because wp_get_post_revisions() returns an
	 * empty array whenever revisions are disabled for the post type, even if
	 * rows exist.
	 *
	 * @param int $post_id Parent post ID.
	 * @return int
	 */
	private function count_revisions( $post_id ) {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM $wpdb->posts WHERE post_parent = %d AND post_type = 'revision'",
				$post_id
			)
		);
	}

	/**
	 * Creates a published collection with one published item.
	 *
	 * @return array{0: Entities\Collection, 1: Entities\Item}
	 */
	private function create_collection_and_item() {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'        => 'Revisions collection',
				'description' => 'Original collection description',
				'status'      => 'publish',
			),
			true
		);

		$item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'Original title',
				'description' => 'Original description',
				'collection'  => $collection,
				'status'      => 'publish',
			),
			true
		);

		return array( $collection, $item );
	}

	/**
	 * The collection post type and item post types are registered without 'revisions'.
	 *
	 * Since WordPress 6.4, editor support implies autosave, so the autosave routes
	 * stay registered. WordPress 5.9, still in the CI matrix, has no autosave feature.
	 */
	public function test_collection_and_item_post_types_do_not_support_revisions() {
		list( $collection ) = $this->create_collection_and_item();

		$collection_post_type = Entities\Collection::get_post_type();
		$item_post_type       = $collection->get_db_identifier();

		$this->assertFalse( post_type_supports( $collection_post_type, 'revisions' ) );
		$this->assertFalse( post_type_supports( $item_post_type, 'revisions' ) );

		if ( post_type_supports( 'post', 'autosave' ) ) {
			$this->assertTrue( post_type_supports( $collection_post_type, 'autosave' ) );
			$this->assertTrue( post_type_supports( $item_post_type, 'autosave' ) );
		}
	}

	/**
	 * Saving title and description changes writes no revision rows.
	 */
	public function test_updating_collection_and_item_does_not_create_revisions() {
		$this->assertNotFalse(
			has_action( 'post_updated', 'wp_save_post_revision' ),
			'Core revision hook is not active, so this test would pass for the wrong reason.'
		);

		list( $collection, $item ) = $this->create_collection_and_item();

		$collections_repository = Repositories\Collections::get_instance();
		$items_repository       = Repositories\Items::get_instance();

		for ( $i = 1; $i <= 2; $i++ ) {
			$item->set_title( "Title $i" );
			$item->set_description( "Description $i" );
			$this->assertTrue( $item->validate(), print_r( $item->get_errors(), true ) );
			$item = $items_repository->update( $item );

			$collection->set_name( "Collection $i" );
			$collection->set_description( "Collection description $i" );
			$this->assertTrue( $collection->validate(), print_r( $collection->get_errors(), true ) );
			$collection = $collections_repository->update( $collection );
		}

		$this->assertSame( 'Title 2', get_post_field( 'post_title', $item->get_id() ) );
		$this->assertSame( 'Collection 2', get_post_field( 'post_title', $collection->get_id() ) );

		$this->assertSame( 0, $this->count_revisions( $item->get_id() ) );
		$this->assertSame( 0, $this->count_revisions( $collection->get_id() ) );
	}

	/**
	 * Sites that want revisions back can add them with the core register_post_type_args filter.
	 *
	 * The filter is removed in a finally block so a failed save cannot leave it
	 * attached. Collection support is also removed explicitly: register_post_type()
	 * only adds features, and the collection post type is not unregistered first.
	 */
	public function test_revisions_can_be_enabled_through_register_post_type_args() {
		list( $collection, $item ) = $this->create_collection_and_item();

		$item_collection      = $collection;
		$item_post_type       = $collection->get_db_identifier();
		$collection_post_type = Entities\Collection::get_post_type();
		$add_revisions        = function ( $args, $post_type ) use ( $item_post_type, $collection_post_type ) {
			if ( $item_post_type === $post_type || $collection_post_type === $post_type ) {
				$args['supports'][] = 'revisions';
			}
			return $args;
		};

		add_filter( 'register_post_type_args', $add_revisions, 10, 2 );

		try {
			$collection->register_collection_item_post_type();
			Repositories\Collections::get_instance()->register_post_type();

			$this->assertTrue( post_type_supports( $item_post_type, 'revisions' ) );
			$this->assertTrue( post_type_supports( $collection_post_type, 'revisions' ) );

			$item->set_title( 'Changed title' );
			$this->assertTrue( $item->validate(), print_r( $item->get_errors(), true ) );
			$item = Repositories\Items::get_instance()->update( $item );

			$collection->set_name( 'Changed collection' );
			$this->assertTrue( $collection->validate(), print_r( $collection->get_errors(), true ) );
			$collection = Repositories\Collections::get_instance()->update( $collection );

			$this->assertSame( 1, $this->count_revisions( $item->get_id() ) );
			$this->assertSame( 1, $this->count_revisions( $collection->get_id() ) );
		} finally {
			remove_filter( 'register_post_type_args', $add_revisions, 10 );
			remove_post_type_support( $collection_post_type, 'revisions' );
			$item_collection->register_collection_item_post_type();
		}

		$this->assertFalse( post_type_supports( $item_post_type, 'revisions' ) );
		$this->assertFalse( post_type_supports( $collection_post_type, 'revisions' ) );
	}
}
