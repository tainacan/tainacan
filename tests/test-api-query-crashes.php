<?php

namespace Tainacan\Tests;

/**
 * The public items/collections routes map taxquery, geoquery and metatype onto WP_Query.
 * A non-scalar value under one of those used to reach strtoupper() (WP_Tax_Query / WP_Meta_Query)
 * or explode() (the geocoordinate posts_where helper) and throw an uncaught TypeError, so an
 * unauthenticated request returned HTTP 500 (denial of service).
 *
 * Covers both layers of the fix: the REST schema (taxquery) and the sanitization in
 * REST_Controller::prepare_filters()/prepare_meta() and the geocoordinate helper.
 *
 * @group api
 */
class TAINACAN_REST_Query_Crash_Security extends TAINACAN_UnitApiTestCase {

	const SQL_MARKER = 'OR SLEEP(0) OR';

	public function setUp() : void {
		parent::setUp();

		$this->tainacan_entity_factory->create_entity(
			'collection',
			[
				'name'        => 'Query crash collection',
				'description' => 'Created today',
				'status'      => 'publish',
			],
			true
		);

		// Requests from an anonymous visitor, as in the report
		wp_set_current_user( 0 );
	}

	/**
	 * @param string $route
	 * @param array  $params
	 * @return \WP_REST_Response
	 */
	private function request( $route, $params ) {
		$request = new \WP_REST_Request( 'GET', $this->namespace . $route );
		$request->set_query_params( $params );
		return $this->server->dispatch( $request );
	}

	/**
	 * Calls the protected prepare_filters() directly, skipping the REST schema validation,
	 * so the sanitization layer is tested on its own.
	 *
	 * @param array $params
	 * @return array
	 */
	private function prepare_filters( $params ) {
		$controller = new \Tainacan\API\EndPoints\REST_Items_Controller();
		$request    = new \WP_REST_Request( 'GET', $this->namespace . '/items' );
		$request->set_query_params( $params );

		$method = new \ReflectionMethod( $controller, 'prepare_filters' );
		$method->setAccessible( true );
		return $method->invoke( $controller, $request );
	}

	/**
	 * Each entry is a full set of query params that used to crash the public items route.
	 */
	public static function crashing_params() {
		return [
			'taxquery operator as array'        => [ [ 'taxquery' => [ [ 'taxonomy' => 'category', 'operator' => [ self::SQL_MARKER ] ] ] ] ],
			'taxquery clause relation as array' => [ [ 'taxquery' => [ [ 'taxonomy' => 'category', 'relation' => [ self::SQL_MARKER ] ] ] ] ],
			'taxquery root relation as array'   => [ [ 'taxquery' => [ 'relation' => [ self::SQL_MARKER ], 0 => [ 'taxonomy' => 'category' ] ] ] ],
			'geoquery polygon as array'         => [ [ 'geoquery' => [ [ 'compare' => 'CONTAINS', 'key' => 1, 'polygon' => [ '0' ] ] ] ] ],
			'geoquery point as array'           => [ [ 'geoquery' => [ [ 'compare' => 'DISTANCE', 'key' => 1, 'point' => [ '1', '2' ], 'distance' => 1 ] ] ] ],
			'metatype as array'                 => [ [ 'metatype' => [ 'CHAR' ] ] ],
		];
	}

	/**
	 * No input may produce a 500: the schema rejects it (400) or the sanitizer drops it (200).
	 *
	 * @dataProvider crashing_params
	 */
	public function test_items_route_does_not_crash( $params ) {
		$response = $this->request( '/items', $params );
		$this->assertNotEquals( 500, $response->get_status() );
		$this->assertContains( $response->get_status(), [ 200, 400 ] );
	}

	/**
	 * taxquery and metatype also run on the collections route.
	 *
	 * @dataProvider crashing_params
	 */
	public function test_collections_route_does_not_crash( $params ) {
		$response = $this->request( '/collections', $params );
		$this->assertNotEquals( 500, $response->get_status() );
		$this->assertContains( $response->get_status(), [ 200, 400 ] );
	}

	/**
	 * The schema rejects a taxquery whose operator/relation is an array, before the permission
	 * callback and before prepare_meta()'s foreach is reached.
	 */
	public function test_schema_rejects_array_taxquery() {
		$payloads = [
			'operator as array'      => [ [ 'taxonomy' => 'category', 'operator' => [ self::SQL_MARKER ] ] ],
			'clause relation array'  => [ [ 'taxonomy' => 'category', 'relation' => [ self::SQL_MARKER ] ] ],
			'root relation as array' => [ 'relation' => [ self::SQL_MARKER ], 0 => [ 'taxonomy' => 'category' ] ],
		];

		foreach ( $payloads as $label => $taxquery ) {
			$response = $this->request( '/items', [ 'taxquery' => $taxquery ] );
			$this->assertEquals( 400, $response->get_status(), $label );
		}
	}

	/**
	 * Second layer: a non-scalar operator, relation or metatype never reaches the built query.
	 */
	public function test_prepare_filters_drops_non_scalar_values() {
		// taxquery operator as array -> clause has no operator (WP defaults it to IN)
		$args = $this->prepare_filters( [
			'taxquery' => [ [ 'taxonomy' => 'category', 'operator' => [ self::SQL_MARKER ] ] ],
		] );
		$this->assertStringNotContainsString( self::SQL_MARKER, wp_json_encode( $args ) );
		$this->assertFalse( isset( $args['tax_query'][0]['operator'] ) && is_array( $args['tax_query'][0]['operator'] ) );

		// taxquery clause relation as array -> clause has no relation
		$args = $this->prepare_filters( [
			'taxquery' => [ [ 'taxonomy' => 'category', 'relation' => [ self::SQL_MARKER ] ] ],
		] );
		$this->assertStringNotContainsString( self::SQL_MARKER, wp_json_encode( $args ) );
		$this->assertFalse( isset( $args['tax_query'][0]['relation'] ) && is_array( $args['tax_query'][0]['relation'] ) );

		// taxquery root relation as array -> no root relation
		$args = $this->prepare_filters( [
			'taxquery' => [ 'relation' => [ self::SQL_MARKER ], 0 => [ 'taxonomy' => 'category' ] ],
		] );
		$this->assertStringNotContainsString( self::SQL_MARKER, wp_json_encode( $args ) );
		$this->assertFalse( isset( $args['tax_query']['relation'] ) && is_array( $args['tax_query']['relation'] ) );

		// metatype as array -> meta_type is not forwarded
		$args = $this->prepare_filters( [ 'metatype' => [ self::SQL_MARKER ] ] );
		$this->assertStringNotContainsString( self::SQL_MARKER, wp_json_encode( $args ) );
		$this->assertFalse( isset( $args['meta_type'] ) && is_array( $args['meta_type'] ) );
	}

	/**
	 * Valid values keep working: a lowercase operator/relation is normalised to uppercase, a scalar
	 * metatype is forwarded, and a LIKE clause is still turned into a term query by
	 * add_support_to_tax_query_like() (which only runs because LIKE stays on the allowlist).
	 */
	public function test_prepare_filters_keeps_valid_values() {
		$args = $this->prepare_filters( [
			'taxquery' => [
				'relation' => 'or',
				0          => [ 'taxonomy' => 'category', 'operator' => 'in', 'terms' => [ 1, 2 ] ],
				1          => [ 'taxonomy' => 'category', 'operator' => 'LIKE', 'terms' => 'abc' ],
			],
			'metatype' => 'CHAR',
		] );

		// Root relation and a normal operator are kept, uppercased.
		$this->assertEquals( 'OR', $args['tax_query']['relation'] );
		$this->assertEquals( 'IN', $args['tax_query'][0]['operator'] );

		// The LIKE clause was converted to a term query (operator dropped, terms resolved),
		// which only happens because sanitize_tax_query_value() let LIKE through.
		$this->assertArrayNotHasKey( 'operator', $args['tax_query'][1] );
		$this->assertArrayHasKey( 'terms', $args['tax_query'][1] );

		$this->assertEquals( 'CHAR', $args['meta_type'] );
	}
}
