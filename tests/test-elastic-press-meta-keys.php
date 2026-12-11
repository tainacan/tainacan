<?php

namespace Tainacan\Tests;

use Tainacan\Integrations\Elastic_Press;

/**
 * The meta keys the ElasticPress integration allows to be indexed. It needs
 * neither ElasticPress nor Elasticsearch: the list comes from the collections
 * and metadata in the database.
 *
 * @group elasticpress
 */
class Elastic_Press_Meta_Keys extends TAINACAN_UnitTestCase {

	private function create_collection( $args = [] ) {
		return $this->tainacan_entity_factory->create_entity(
			'collection',
			array_merge( [ 'name' => 'Collection', 'status' => 'publish' ], $args ),
			true
		);
	}

	private function create_metadatum( $collection_id ) {
		return $this->tainacan_entity_factory->create_entity(
			'metadatum',
			[
				'name'          => 'Metadatum',
				'collection_id' => $collection_id,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			],
			true
		)->get_id();
	}

	private function allowed_keys( $allowed_keys = [] ) {
		return Elastic_Press::get_instance()->prepare_meta_allowed_keys( $allowed_keys );
	}

	public function test_metadata_of_a_collection_is_allowed() {
		$metadatum_id = $this->create_metadatum( $this->create_collection()->get_id() );

		$this->assertContains( $metadatum_id, $this->allowed_keys() );
	}

	public function test_repository_level_metadata_is_allowed() {
		$metadatum_id = $this->create_metadatum( 'default' );

		$this->assertContains( $metadatum_id, $this->allowed_keys() );
	}

	public function test_metadata_of_a_trashed_collection_is_not_allowed() {
		$collection   = $this->create_collection();
		$kept_id      = $this->create_metadatum( $this->create_collection()->get_id() );
		$metadatum_id = $this->create_metadatum( $collection->get_id() );

		\Tainacan\Repositories\Collections::get_instance()->trash( $collection );

		// The metadatum is not trashed with its collection, which is why its status cannot be the criterion.
		$this->assertSame( 'publish', get_post_status( $metadatum_id ) );
		$this->assertNotContains( $metadatum_id, $this->allowed_keys() );
		$this->assertContains( $kept_id, $this->allowed_keys() );
	}

	public function test_metadata_of_a_restored_collection_is_allowed_again() {
		$collection   = $this->create_collection();
		$metadatum_id = $this->create_metadatum( $collection->get_id() );

		\Tainacan\Repositories\Collections::get_instance()->trash( $collection );
		$this->assertNotContains( $metadatum_id, $this->allowed_keys() );

		wp_untrash_post( $collection->get_id() );
		$this->assertContains( $metadatum_id, $this->allowed_keys() );
	}

	public function test_metadata_of_a_deleted_collection_is_not_allowed() {
		$collection   = $this->create_collection();
		$metadatum_id = $this->create_metadatum( $collection->get_id() );

		\Tainacan\Repositories\Collections::get_instance()->delete( $collection );

		$this->assertSame( 'publish', get_post_status( $metadatum_id ) );
		$this->assertNotContains( $metadatum_id, $this->allowed_keys() );
	}

	public function test_metadata_inherited_from_a_trashed_parent_collection_stays_allowed() {
		$parent       = $this->create_collection();
		$child        = $this->create_collection( [ 'parent' => $parent->get_id() ] );
		$metadatum_id = $this->create_metadatum( $parent->get_id() );

		\Tainacan\Repositories\Collections::get_instance()->trash( $parent );

		// The items of the child collection still have values for it.
		$inherited = \Tainacan\Repositories\Metadata::get_instance()->fetch_ids_by_collection( $child->get_id() );
		$this->assertContains( $metadatum_id, $inherited );
		$this->assertContains( $metadatum_id, $this->allowed_keys() );
	}

	public function test_metadata_of_a_collection_that_is_not_public_is_allowed() {
		$private_id = $this->create_metadatum( $this->create_collection( [ 'status' => 'private' ] )->get_id() );
		$draft_id   = $this->create_metadatum( $this->create_collection( [ 'status' => 'draft' ] )->get_id() );

		// No user is logged in, as when the index is synchronised from WP-CLI.
		wp_set_current_user( 0 );

		$this->assertContains( $private_id, $this->allowed_keys() );
		$this->assertContains( $draft_id, $this->allowed_keys() );
	}

	public function test_list_is_the_same_when_asked_again() {
		$metadatum_id = $this->create_metadatum( $this->create_collection()->get_id() );

		// ElasticPress asks once per indexed post, so the second answer comes from the query cache.
		$first = $this->allowed_keys();

		$this->assertContains( $metadatum_id, $first );
		$this->assertSame( $first, $this->allowed_keys() );
	}

	public function test_keys_are_added_to_the_ones_already_allowed() {
		$metadatum_id = $this->create_metadatum( $this->create_collection()->get_id() );

		$allowed_keys = $this->allowed_keys( [ 'a_key_from_elasticpress' ] );

		$this->assertContains( 'a_key_from_elasticpress', $allowed_keys );
		$this->assertContains( 'collection_id', $allowed_keys );

		// ElasticPress compares the keys strictly with the meta keys of the post, which PHP holds as integers.
		$this->assertContains( $metadatum_id, $allowed_keys );
		$this->assertIsInt( $metadatum_id );
	}
}
