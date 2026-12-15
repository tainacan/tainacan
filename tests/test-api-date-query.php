<?php

namespace Tainacan\Tests;

/**
 * The datequery REST parameter is mapped to WP_Query's date_query. A nested array
 * under a time key (e.g. datequery[before][compare][relation]) used to reach
 * WP_Date_Query, whose nested 'relation' is written raw into the WHERE clause (SQL injection).
 *
 * Covers both layers of the fix: the REST schema of the argument and the sanitization
 * done in REST_Controller::prepare_meta().
 *
 * @group api
 */
class TAINACAN_REST_Date_Query_Security extends TAINACAN_UnitApiTestCase {

	const SQL_MARKER = 'OR SLEEP(0) OR';

	public function setUp() : void {
		parent::setUp();

		$this->tainacan_entity_factory->create_entity(
			'collection',
			[
				'name'        => 'Date query collection',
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
	 * so the second layer (prepare_meta) is tested alone.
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
	 * Runs a WP_Query with the given date_query and returns the SQL that was built.
	 *
	 * @param array $date_query
	 * @return string
	 */
	private function sql_for_date_query( $date_query ) {
		$sql      = '';
		$callback = function ( $request ) use ( &$sql ) {
			$sql = $request;
			return $request;
		};
		add_filter( 'posts_request', $callback );
		new \WP_Query( [ 'post_type' => 'post', 'date_query' => $date_query ] );
		remove_filter( 'posts_request', $callback );
		return $sql;
	}

	public static function malicious_payloads() {
		$nested = [
			'relation' => self::SQL_MARKER,
			0          => [ 'year' => 2000 ],
			1          => [ 'year' => 2001 ],
		];

		return [
			'before compare in list of clauses' => [ [ [ 'before' => [ 'compare' => $nested ] ] ] ],
			'before compare in single clause'   => [ [ 'before' => [ 'compare' => $nested ] ] ],
			'after compare in list of clauses'  => [ [ [ 'after' => [ 'compare' => $nested ] ] ] ],
			'compare as array'                  => [ [ [ 'compare' => $nested ] ] ],
			'column as array'                   => [ [ [ 'column' => $nested ] ] ],
			'root relation'                     => [ [ 'relation' => self::SQL_MARKER, 0 => [ 'year' => 2000 ] ] ],
			// Inputs that fatal (HTTP 500) on an unpatched install: a non-numeric year reaches
			// mktime() and a relation array reaches strtoupper() inside WP_Date_Query.
			'non numeric year'                  => [ [ [ 'year' => self::SQL_MARKER ] ] ],
			'relation as array'                 => [ [ 'relation' => [ self::SQL_MARKER ], 0 => [ 'year' => 2000 ] ] ],
			// A client-chosen column/compare identifier must not reach WP_Date_Query.
			'column outside allowlist'          => [ [ [ 'year' => 2000, 'column' => 'wp_posts.post_password' ] ] ],
			'compare outside allowlist'         => [ [ [ 'year' => 2000, 'compare' => self::SQL_MARKER ] ] ],
		];
	}

	/**
	 * @dataProvider malicious_payloads
	 */
	public function test_schema_rejects_malicious_datequery_on_items( $datequery ) {
		$response = $this->request( '/items', [ 'datequery' => $datequery ] );
		$this->assertEquals( 400, $response->get_status() );
	}

	/**
	 * @dataProvider malicious_payloads
	 */
	public function test_schema_rejects_malicious_datequery_on_collections( $datequery ) {
		$response = $this->request( '/collections', [ 'datequery' => $datequery ] );
		$this->assertEquals( 400, $response->get_status() );
	}

	/**
	 * @dataProvider malicious_payloads
	 */
	public function test_prepare_filters_does_not_forward_injection( $datequery ) {
		$args = $this->prepare_filters( [ 'datequery' => $datequery ] );

		$date_query = isset( $args['date_query'] ) ? $args['date_query'] : [];

		// The attacker-controlled marker must not survive anywhere in the sanitized query.
		$this->assertStringNotContainsString( self::SQL_MARKER, wp_json_encode( $date_query ) );

		// Assert the shape of the sanitized date_query, not only the absence of the marker:
		// a root relation is only ever AND/OR, every date part is an integer, and no clause key
		// carries a nested sub-query (the 'relation' injection vector).
		$this->assert_sanitized_date_query( $date_query );

		$this->assertStringNotContainsString( self::SQL_MARKER, $this->sql_for_date_query( $date_query ) );
	}

	/**
	 * Asserts that a sanitized date_query only holds the shapes WP_Date_Query expects:
	 * relation restricted to AND/OR, integer date parts, scalar compare/column/inclusive,
	 * and no nested 'relation' key under any clause or before/after value.
	 *
	 * @param array $date_query
	 */
	private function assert_sanitized_date_query( $date_query ) {
		if ( isset( $date_query['relation'] ) ) {
			$this->assertContains( $date_query['relation'], [ 'AND', 'OR' ] );
		}

		$date_parts = [ 'year', 'month', 'day', 'week', 'hour', 'minute', 'second', 'dayofweek' ];

		foreach ( $date_query as $key => $clause ) {
			if ( 'relation' === $key || ! is_array( $clause ) ) {
				continue;
			}

			// A clause must never carry a relation of its own.
			$this->assertArrayNotHasKey( 'relation', $clause );

			foreach ( $date_parts as $part ) {
				if ( ! isset( $clause[ $part ] ) ) {
					continue;
				}
				$values = is_array( $clause[ $part ] ) ? $clause[ $part ] : [ $clause[ $part ] ];
				foreach ( $values as $value ) {
					$this->assertTrue( is_int( $value ), "date part '$part' must be an integer" );
				}
			}

			foreach ( [ 'compare', 'column', 'inclusive' ] as $scalar_key ) {
				if ( isset( $clause[ $scalar_key ] ) ) {
					$this->assertFalse( is_array( $clause[ $scalar_key ] ), "'$scalar_key' must be a scalar" );
				}
			}

			foreach ( [ 'before', 'after' ] as $date_key ) {
				if ( isset( $clause[ $date_key ] ) && is_array( $clause[ $date_key ] ) ) {
					$this->assertArrayNotHasKey( 'relation', $clause[ $date_key ] );
					foreach ( $clause[ $date_key ] as $value ) {
						$this->assertTrue( is_int( $value ), "'$date_key' date parts must be integers" );
					}
				}
			}
		}
	}

	public function test_valid_datequery_formats_still_work() {
		$today = getdate();

		$valid = [
			'list of clauses'      => [ [ 'year' => $today['year'], 'month' => $today['mon'], 'day' => $today['mday'] ] ],
			'single clause'        => [ 'year' => $today['year'], 'column' => 'post_date' ],
			'after/before strings' => [ [ 'after' => '-1 day', 'before' => '+1 day', 'inclusive' => true ] ],
			'before as date parts' => [ [ 'before' => [ 'year' => $today['year'] + 1, 'month' => 1, 'day' => 1 ] ] ],
			'year list with IN'    => [ [ 'year' => [ $today['year'], 1995 ], 'compare' => 'IN' ] ],
			'root relation OR'     => [ 'relation' => 'OR', 0 => [ 'year' => 1995 ], 1 => [ 'year' => $today['year'] ] ],
			'root relation or'     => [ 'relation' => 'or', 0 => [ 'year' => 1995 ], 1 => [ 'year' => $today['year'] ] ],
		];

		foreach ( $valid as $label => $datequery ) {
			$response = $this->request( '/collections', [ 'datequery' => $datequery ] );
			$this->assertEquals( 200, $response->get_status(), $label );
			$this->assertCount( 1, $response->get_data(), $label );
		}

		// A date with no collections still filters the results
		$response = $this->request( '/collections', [ 'datequery' => [ [ 'year' => 1995 ] ] ] );
		$this->assertEquals( 200, $response->get_status() );
		$this->assertCount( 0, $response->get_data() );
	}

	public function test_prepare_filters_keeps_valid_values() {
		$args = $this->prepare_filters( [
			'datequery' => [
				'relation' => 'or',
				0          => [ 'before' => [ 'year' => '2020', 'month' => '2', 'evil' => 'x' ], 'inclusive' => true ],
				1          => [ 'year' => [ '2020', '2021' ], 'compare' => 'IN' ],
			],
		] );

		$this->assertEquals( 'OR', $args['date_query']['relation'] );
		$this->assertEquals( [ 'year' => 2020, 'month' => 2 ], $args['date_query'][0]['before'] );
		$this->assertTrue( $args['date_query'][0]['inclusive'] );
		$this->assertEquals( [ 2020, 2021 ], $args['date_query'][1]['year'] );
		$this->assertEquals( 'IN', $args['date_query'][1]['compare'] );
	}
}
