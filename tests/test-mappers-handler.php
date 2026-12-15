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
}
