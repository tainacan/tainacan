<?php

namespace Tainacan\Tests;

use Tainacan\Integrations\Elastic_Press;

/**
 * The query rewrite of the ElasticPress integration. It needs neither
 * ElasticPress nor Elasticsearch: the rewrite is a pure function over the
 * arguments ElasticPress has already formatted.
 *
 * @group elasticpress
 */
class Elastic_Press_Query extends TAINACAN_UnitTestCase {

	/**
	 * The text search clauses of the ElasticPress 4.0 search algorithm.
	 */
	private function elasticpress_args( $search = 'engen' ) {
		$fields = [ 'post_title', 'post_content', 'meta.123.value' ];

		return [
			'query' => [
				'bool' => [
					'should' => [
						[ 'multi_match' => [ 'query' => $search, 'type' => 'phrase', 'fields' => $fields, 'boost' => 3 ] ],
						[ 'multi_match' => [ 'query' => $search, 'fields' => $fields, 'operator' => 'and', 'boost' => 1, 'fuzziness' => 'auto' ] ],
						[ 'multi_match' => [ 'query' => $search, 'type' => 'cross_fields', 'fields' => $fields, 'boost' => 1, 'operator' => 'and' ] ],
					],
				],
			],
		];
	}

	public function test_only_the_phrase_prefix_clause_is_required() {
		$bool = Elastic_Press::require_prefix_match( $this->elasticpress_args() )['query']['bool'];

		// Requiring the whole-word clauses too is what made a partial word return nothing.
		$this->assertCount( 1, $bool['must'] );
		$this->assertSame( 'phrase_prefix', $bool['must'][0]['multi_match']['type'] );
		$this->assertSame( 'engen', $bool['must'][0]['multi_match']['query'] );
		$this->assertSame( [ 'post_title', 'post_content', 'meta.123.value' ], $bool['must'][0]['multi_match']['fields'] );
	}

	public function test_elasticpress_clauses_stay_optional() {
		$bool = Elastic_Press::require_prefix_match( $this->elasticpress_args() )['query']['bool'];

		$this->assertCount( 3, $bool['should'] );
		$this->assertSame( 'phrase', $bool['should'][0]['multi_match']['type'] );
		$this->assertEquals( 3, $bool['should'][0]['multi_match']['boost'] );
		$this->assertSame( 'auto', $bool['should'][1]['multi_match']['fuzziness'] );
		$this->assertSame( 'cross_fields', $bool['should'][2]['multi_match']['type'] );
		$this->assertSame( 'default', $bool['should'][2]['multi_match']['analyzer'] );

		foreach ( $bool['should'] as $clause ) {
			$this->assertArrayNotHasKey( 'operator', $clause['multi_match'] );
		}
	}

	public function test_prefix_clause_scores_below_the_phrase_clause() {
		$bool = Elastic_Press::require_prefix_match( $this->elasticpress_args() )['query']['bool'];

		// Whole-word matches rank first because the prefix clause weighs a tenth.
		$this->assertEquals( 0.3, $bool['must'][0]['multi_match']['boost'] );
		$this->assertLessThan( $bool['should'][0]['multi_match']['boost'], $bool['must'][0]['multi_match']['boost'] );
	}

	public function test_algorithm_with_two_clauses() {
		$args = $this->elasticpress_args();
		array_pop( $args['query']['bool']['should'] );

		$bool = Elastic_Press::require_prefix_match( $args )['query']['bool'];

		$this->assertCount( 1, $bool['must'] );
		$this->assertCount( 2, $bool['should'] );
		$this->assertArrayNotHasKey( 'analyzer', $bool['should'][1]['multi_match'] );
	}

	public function test_unknown_clauses_are_all_required() {
		$args = [
			'query' => [
				'bool' => [
					'should' => [
						[ 'match' => [ 'post_title' => 'engen' ] ],
						[ 'match' => [ 'post_content' => 'engen' ] ],
					],
				],
			],
		];

		$bool = Elastic_Press::require_prefix_match( $args )['query']['bool'];

		$this->assertSame( $args['query']['bool']['should'], $bool['must'] );
		$this->assertArrayNotHasKey( 'should', $bool );
	}

	public function test_query_without_text_search_is_untouched() {
		$args = [ 'query' => [ 'match_all' => [ 'boost' => 1 ] ], 'post_filter' => [ 'bool' => [ 'must' => [] ] ] ];

		$this->assertSame( $args, Elastic_Press::require_prefix_match( $args ) );
	}
}
