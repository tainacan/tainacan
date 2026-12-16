<?php

namespace Tainacan\Tests;

/**
 * Covers the declarative-mapper half of the mappers refactor: registering a
 * mapper from a plain definition array (instead of a PHP class), instantiating
 * it through the shared factory, and disabling/enabling mappers.
 *
 * @group mappers
 */
class Test_Mappers_Handler extends TAINACAN_UnitTestCase {

	public function test_register_mapper_accepts_a_definition_array() {
		$handler = \Tainacan\Mappers_Handler::get_instance();

		$handler->register_mapper(
			[
				'slug'     => 'test-standard',
				'name'     => 'Test Standard',
				'prefixes' => [ 'ex' => 'https://example.org/' ],
				'metadata' => [
					'ex:title' => [ 'label' => 'Title' ],
				],
			]
		);

		$mapper = $handler->get_mapper( 'test-standard' );

		$this->assertNotFalse( $mapper );
		$this->assertInstanceOf( \Tainacan\Mappers\Generic_Mapper::class, $mapper );
		$this->assertSame( 'test-standard', $mapper->slug );
		$this->assertSame( 'https://example.org/title', $mapper->get_url( 'ex:title' ) );
	}

	public function test_get_mappers_object_instantiates_array_definitions() {
		$handler = \Tainacan\Mappers_Handler::get_instance();

		$handler->register_mapper(
			[ 'slug' => 'test-object-standard', 'name' => 'Object Standard', 'metadata' => [] ]
		);

		$slugs = array_map(
			static function ( $mapper ) {
				return $mapper->slug;
			},
			$handler->get_mappers( 'OBJECT' )
		);

		$this->assertContains( 'test-object-standard', $slugs );
	}

	public function test_disable_mapper_hides_it_from_listing_and_resolution() {
		$handler = \Tainacan\Mappers_Handler::get_instance();

		$handler->register_mapper(
			[ 'slug' => 'test-disabled', 'name' => 'Disabled Standard', 'metadata' => [] ]
		);

		$this->assertTrue( $handler->mapper_exists( 'test-disabled' ) );

		$handler->disable_mapper( 'test-disabled' );

		$this->assertFalse( $handler->mapper_exists( 'test-disabled' ) );
		$this->assertFalse( $handler->get_mapper( 'test-disabled' ) );
		$this->assertNotContains( 'test-disabled', array_keys( $handler->get_mappers( 'ARRAY_N' ) ) );

		$handler->enable_mapper( 'test-disabled' );

		$this->assertTrue( $handler->mapper_exists( 'test-disabled' ) );
	}

	public function test_builtin_mappers_still_resolve_after_refactor() {
		$handler = \Tainacan\Mappers_Handler::get_instance();

		$mapper = $handler->get_mapper( 'dublin-core' );

		$this->assertNotFalse( $mapper );
		$this->assertSame( 'dublin-core', $mapper->slug );
		$this->assertSame( 'http://purl.org/dc/elements/1.1/title', $mapper->get_url( 'dc:title' ) );
	}

	public function test_wiki_data_mapper_is_registered() {
		$mapper = \Tainacan\Mappers_Handler::get_instance()->get_mapper( 'wiki-data' );

		$this->assertNotFalse( $mapper );
		$this->assertInstanceOf( \Tainacan\Mappers\Wiki_Data::class, $mapper );
		$this->assertSame( 'http://www.wikidata.org/prop/direct/P31', $mapper->get_url( 'wd:P31' ) );
	}

	public function test_get_mapper_by_slug_resolves_and_misses_cleanly() {
		$mapper = \Tainacan\Mappers_Handler::get_mapper_by_slug( 'dublin-core' );

		$this->assertNotFalse( $mapper );
		$this->assertSame( 'dublin-core', $mapper->slug );

		$this->assertFalse( \Tainacan\Mappers_Handler::get_mapper_by_slug( 'no-such-mapper' ) );
	}

	public function test_get_metadata_folds_in_collection_custom_mappings() {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			[ 'name' => 'Mapper custom collection' ],
			true,
			true
		);

		$this->tainacan_entity_factory->create_entity(
			'metadatum',
			[
				'name'            => 'Wikidata property',
				'collection'      => $collection,
				'metadata_type'   => 'Tainacan\Metadata_Types\Text',
				'exposer_mapping' => [
					'wiki-data' => [
						'slug'  => 'wd:P31',
						'uri'   => 'http://www.wikidata.org/prop/direct/P31',
						'label' => 'Instance of',
					],
				],
			],
			true,
			true
		);

		$mapper   = \Tainacan\Mappers_Handler::get_instance()->get_mapper( 'wiki-data' );
		$metadata = $mapper->get_metadata( $collection->get_id() );

		$this->assertArrayHasKey( 'wd:P31', $metadata );
		$this->assertSame( 'Instance of', $metadata['wd:P31']['label'] );
	}

	public function test_collection_disabled_mappers_round_trip() {
		$collection = new \Tainacan\Entities\Collection();

		$collection->set_disabled_mappers( [ 'dublin-core', 'wiki-data' ] );

		$this->assertSame( [ 'dublin-core', 'wiki-data' ], $collection->get_disabled_mappers() );
	}

	public function test_mappers_rest_controller_lists_and_resolves() {
		$controller = new \Tainacan\API\EndPoints\REST_Mappers_Controller();
		$controller->init_objects();

		$request  = new \WP_REST_Request( 'GET', '/tainacan/v2/mappers' );
		$response = $controller->get_items( $request );
		$data     = $response->get_data();

		$this->assertIsArray( $data );
		$slugs = array_map(
			static function ( $row ) {
				return $row['slug'];
			},
			$data
		);
		$this->assertContains( 'dublin-core', $slugs );
		$this->assertContains( 'wiki-data', $slugs );

		$item_req = new \WP_REST_Request( 'GET', '/tainacan/v2/mappers/dublin-core' );
		$item_req->set_param( 'slug', 'dublin-core' );
		$item = $controller->get_item( $item_req );
		$this->assertSame( 200, $item->get_status() );
		$this->assertSame( 'dublin-core', $item->get_data()['slug'] );

		$missing_req = new \WP_REST_Request( 'GET', '/tainacan/v2/mappers/nope' );
		$missing_req->set_param( 'slug', 'nope' );
		$missing = $controller->get_item( $missing_req );
		$this->assertSame( 404, $missing->get_status() );
	}

	public function test_wiki_data_switches_metadata_type_component() {
		// Instantiating the mapper registers init_filters().
		\Tainacan\Mappers_Handler::get_instance()->get_mapper( 'wiki-data' );

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			[ 'name' => 'WikiData filter collection' ],
			true,
			true
		);

		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			[
				'name'            => 'Wikidata property',
				'collection'      => $collection,
				'metadata_type'   => 'Tainacan\Metadata_Types\Text',
				'exposer_mapping' => [
					'wiki-data' => [
						'slug'  => 'wd:P31',
						'uri'   => 'http://www.wikidata.org/prop/direct/P31',
						'label' => 'Instance of',
					],
				],
			],
			true,
			true
		);

		$object_type = $metadatum->get_metadata_type_object();

		$this->assertSame( 'tainacan-wiki-data', $object_type->get_component() );
	}
}
