<?php

namespace Tainacan\Tests;

/**
 * Empty all-words searches fall back to any-word once.
 *
 * @group api
 * @group search
 */
class Test_Api_Search_Fallback extends TAINACAN_UnitApiTestCase {

	/**
	 * @var \Tainacan\Entities\Collection
	 */
	private $fallback_collection;

	/**
	 * @var \Tainacan\Entities\Item
	 */
	private $alpha_item;

	/**
	 * @var \Tainacan\Entities\Item
	 */
	private $beta_item;

	/**
	 * @var \Tainacan\Entities\Item
	 */
	private $both_item;

	public function setUp(): void {
		parent::setUp();

		update_option( 'tainacan_option_search_match_mode', 'all' );
		update_option( 'tainacan_option_enable_search_fallback_to_any', true );

		$this->fallback_collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Search fallback',
				'status' => 'publish',
			),
			true
		);

		$this->both_item  = $this->create_item( 'zelda maracatu' );
		$this->alpha_item = $this->create_item( 'zelda only' );
		$this->beta_item  = $this->create_item( 'maracatu only' );
	}

	public function tearDown(): void {
		delete_option( 'tainacan_option_search_match_mode' );
		delete_option( 'tainacan_option_enable_search_fallback_to_any' );
		remove_all_filters( 'tainacan-search-fallback-to-any' );
		parent::tearDown();
	}

	/**
	 * @param string $title Item title.
	 * @return \Tainacan\Entities\Item
	 */
	private function create_item( $title ) {
		return $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => $title,
				'status'     => 'publish',
				'collection' => $this->fallback_collection,
			),
			true
		);
	}

	/**
	 * @param array $params Query params.
	 * @return \WP_REST_Response
	 */
	private function search( $params ) {
		$request = new \WP_REST_Request( 'GET', $this->namespace . '/collection/' . $this->fallback_collection->get_id() . '/items' );
		$request->set_query_params( $params );
		return $this->server->dispatch( $request );
	}

	/**
	 * @param \WP_REST_Response $response REST response.
	 * @return int[]
	 */
	private function item_ids( $response ) {
		$ids = array_map(
			function ( $item ) {
				return (int) $item['id'];
			},
			$response->get_data()['items']
		);
		sort( $ids );
		return $ids;
	}

	/**
	 * @param \WP_REST_Response $response REST response.
	 * @return string
	 */
	private function fallback_header( $response ) {
		$headers = $response->get_headers();
		if ( isset( $headers['X-Tainacan-Search-Fallback'] ) ) {
			return (string) $headers['X-Tainacan-Search-Fallback'];
		}
		if ( isset( $headers['x-tainacan-search-fallback'] ) ) {
			return (string) $headers['x-tainacan-search-fallback'];
		}
		return '';
	}

	public function test_empty_all_words_search_falls_back_to_any() {
		$response = $this->search(
			array(
				'search'      => 'zelda maracatu missingword',
				'search_mode' => 'all',
			)
		);

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'any', $this->fallback_header( $response ) );
		$this->assertEqualsCanonicalizing(
			array( (int) $this->both_item->get_id(), (int) $this->alpha_item->get_id(), (int) $this->beta_item->get_id() ),
			$this->item_ids( $response )
		);
		$this->assertSame( 3, (int) $response->get_headers()['X-WP-Total'] );
	}

	public function test_fallback_does_not_run_when_all_words_already_match() {
		$response = $this->search(
			array(
				'search'      => 'zelda maracatu',
				'search_mode' => 'all',
			)
		);

		$this->assertSame( '', $this->fallback_header( $response ) );
		$this->assertSame( array( (int) $this->both_item->get_id() ), $this->item_ids( $response ) );
	}

	public function test_phrase_and_any_and_one_word_do_not_fall_back() {
		$phrase = $this->search(
			array(
				'search'      => 'zelda missingword',
				'search_mode' => 'phrase',
			)
		);
		$this->assertSame( '', $this->fallback_header( $phrase ) );
		$this->assertSame( array(), $this->item_ids( $phrase ) );

		$any = $this->search(
			array(
				'search'      => 'nobody here',
				'search_mode' => 'any',
			)
		);
		$this->assertSame( '', $this->fallback_header( $any ) );
		$this->assertSame( array(), $this->item_ids( $any ) );

		$one = $this->search(
			array(
				'search'      => 'missingword',
				'search_mode' => 'all',
			)
		);
		$this->assertSame( '', $this->fallback_header( $one ) );
		$this->assertSame( array(), $this->item_ids( $one ) );
	}

	public function test_quoted_phrase_counts_as_one_term() {
		$response = $this->search(
			array(
				'search'      => '"zelda missingword"',
				'search_mode' => 'all',
			)
		);

		$this->assertSame( '', $this->fallback_header( $response ) );
		$this->assertSame( array(), $this->item_ids( $response ) );
	}

	public function test_fallback_keeps_active_filters() {
		$meta = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Group',
				'status'        => 'publish',
				'collection'    => $this->fallback_collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
			),
			true
		);
		$this->tainacan_item_metadata_factory->create_item_metadata( $this->alpha_item, $meta, 'keep' );
		$this->tainacan_item_metadata_factory->create_item_metadata( $this->beta_item, $meta, 'drop' );
		$this->tainacan_item_metadata_factory->create_item_metadata( $this->both_item, $meta, 'drop' );

		$response = $this->search(
			array(
				'search'      => 'zelda maracatu missingword',
				'search_mode' => 'all',
				'metaquery'   => array(
					array(
						'key'   => $meta->get_id(),
						'value' => 'keep',
					),
				),
			)
		);

		$this->assertSame( 'any', $this->fallback_header( $response ) );
		$this->assertSame( array( (int) $this->alpha_item->get_id() ), $this->item_ids( $response ) );
	}

	public function test_fallback_can_be_disabled_per_request_setting_and_filter() {
		$params = array(
			'search'      => 'zelda maracatu missingword',
			'search_mode' => 'all',
		);

		$strict = $this->search( array_merge( $params, array( 'search_fallback' => false ) ) );
		$this->assertSame( '', $this->fallback_header( $strict ) );
		$this->assertSame( array(), $this->item_ids( $strict ) );

		update_option( 'tainacan_option_enable_search_fallback_to_any', false );
		$setting = $this->search( $params );
		$this->assertSame( '', $this->fallback_header( $setting ) );
		$this->assertSame( array(), $this->item_ids( $setting ) );
		update_option( 'tainacan_option_enable_search_fallback_to_any', true );

		add_filter( 'tainacan-search-fallback-to-any', '__return_false' );
		$filtered = $this->search( $params );
		$this->assertSame( '', $this->fallback_header( $filtered ) );
		$this->assertSame( array(), $this->item_ids( $filtered ) );
	}

	public function test_fallback_paginates_the_any_word_result() {
		$first = $this->search(
			array(
				'search'      => 'zelda maracatu missingword',
				'search_mode' => 'all',
				'perpage'     => 1,
				'paged'       => 1,
			)
		);
		$this->assertSame( 'any', $this->fallback_header( $first ) );
		$this->assertCount( 1, $first->get_data()['items'] );
		$this->assertSame( 3, (int) $first->get_headers()['X-WP-Total'] );

		$second = $this->search(
			array(
				'search'      => 'zelda maracatu missingword',
				'search_mode' => 'all',
				'perpage'     => 1,
				'paged'       => 2,
			)
		);
		$this->assertSame( 'any', $this->fallback_header( $second ) );
		$this->assertCount( 1, $second->get_data()['items'] );
		$this->assertSame( 3, (int) $second->get_headers()['X-WP-Total'] );
		$this->assertNotSame( $this->item_ids( $first ), $this->item_ids( $second ) );
	}

	public function test_facets_do_not_fall_back_on_their_own() {
		$title_meta = $this->fallback_collection->get_core_title_metadatum();
		foreach ( array( $this->both_item, $this->alpha_item, $this->beta_item ) as $item ) {
			$this->tainacan_item_metadata_factory->create_item_metadata( $item, $title_meta, $item->get_title() );
		}

		$request = new \WP_REST_Request( 'GET', $this->namespace . '/collection/' . $this->fallback_collection->get_id() . '/facets/' . $title_meta->get_id() );
		$request->set_query_params(
			array(
				'offset'        => 0,
				'number'        => 20,
				'count_items'   => 1,
				'current_query' => array(
					'search'      => 'zelda maracatu missingword',
					'search_mode' => 'all',
				),
			)
		);
		$response = $this->server->dispatch( $request );
		$this->assertSame( 200, $response->get_status() );

		$values = $response->get_data()['values'];
		foreach ( $values as $value ) {
			$this->assertSame( 0, (int) $value['total_items'] );
		}

		$request->set_query_params(
			array(
				'offset'        => 0,
				'number'        => 20,
				'count_items'   => 1,
				'current_query' => array(
					'search'      => 'zelda maracatu missingword',
					'search_mode' => 'any',
				),
			)
		);
		$any_response = $this->server->dispatch( $request );
		$any_values   = $any_response->get_data()['values'];
		$any_total    = 0;
		foreach ( $any_values as $value ) {
			$any_total += (int) $value['total_items'];
		}
		$this->assertGreaterThan( 0, $any_total );
	}

	/**
	 * Excluded words do not count toward the two words a fallback needs, and the
	 * exclusion prefix follows WordPress's filter.
	 */
	public function test_excluded_words_do_not_count_as_search_terms() {
		$query = new \WP_Query();
		$query->set( 'search_terms', array( 'alpha', '-beta', '~gamma' ) );
		$this->assertSame( 2, \Tainacan\Search_Engine::count_included_search_terms( $query ) );

		$tilde = function () {
			return '~';
		};
		add_filter( 'wp_query_search_exclusion_prefix', $tilde );
		$count = \Tainacan\Search_Engine::count_included_search_terms( $query );
		remove_filter( 'wp_query_search_exclusion_prefix', $tilde );
		$this->assertSame( 2, $count );
	}

	/**
	 * found_posts stays 0 when no_found_rows is set, so listed posts also block the fallback.
	 */
	public function test_listed_posts_block_the_fallback_without_found_rows() {
		$query = new \WP_Query();
		$query->set( 's', 'alpha beta' );
		$query->set( 'search_mode', 'all' );
		$query->set( 'search_terms', array( 'alpha', 'beta' ) );
		$query->found_posts = 0;
		$query->posts       = array( get_post( $this->both_item->get_id() ) );
		$this->assertFalse( \Tainacan\Search_Engine::items_query_should_fallback_to_any( $query ) );

		$query->posts = array();
		$this->assertTrue( \Tainacan\Search_Engine::items_query_should_fallback_to_any( $query ) );
	}

	/**
	 * Only the items lists accept search_fallback; facets and other routes do not list it.
	 */
	public function test_search_fallback_param_is_only_on_items_lists() {
		$routes = rest_get_server()->get_routes();
		$checked = array();
		foreach ( $routes as $route => $handlers ) {
			if ( 0 !== strpos( $route, '/tainacan/v2/' ) ) {
				continue;
			}
			$is_items_list = (bool) preg_match( '#/items$#', $route );
			$is_facets     = false !== strpos( $route, '/facets/' );
			if ( ! $is_items_list && ! $is_facets ) {
				continue;
			}
			foreach ( $handlers as $handler ) {
				if ( empty( $handler['methods']['GET'] ) ) {
					continue;
				}
				$args = isset( $handler['args'] ) ? $handler['args'] : array();
				$this->assertSame( $is_items_list, array_key_exists( 'search_fallback', $args ), $route );
				$checked[ $is_items_list ? 'items' : 'facets' ] = true;
			}
		}
		$this->assertArrayHasKey( 'items', $checked );
		$this->assertArrayHasKey( 'facets', $checked );
	}
}
