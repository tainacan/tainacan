<?php

namespace Tainacan\Tests;

use Tainacan\Integrations\Elastic_Press;

/**
 * The post statuses of a query sent to Elasticsearch by the ElasticPress
 * integration. It needs neither ElasticPress nor Elasticsearch: the status
 * filter is rewritten over the arguments ElasticPress has already formatted.
 *
 * @group elasticpress
 */
class Elastic_Press_Post_Status extends TAINACAN_UnitTestCase {

	/**
	 * The filters ElasticPress builds for a query: a "terms" clause for several
	 * statuses, a "term" clause for a single one.
	 */
	private function elasticpress_args( $statuses ) {
		$clause = count( $statuses ) > 1 ? [ 'terms' => [ 'post_status' => $statuses ] ] : [ 'term' => [ 'post_status' => $statuses[0] ] ];

		return [
			'post_filter' => [
				'bool' => [
					'must' => [
						[ 'terms' => [ 'post_type.raw' => [ 'tnc_col_1_item' ] ] ],
						$clause,
					],
				],
			],
		];
	}

	/**
	 * The status clause left by the integration for the given WP_Query arguments.
	 */
	private function status_clause( $formatted_statuses, $query_args ) {
		$formatted_args = Elastic_Press::get_instance()->modify_formatted_args( $this->elasticpress_args( $formatted_statuses ), $query_args );

		return $formatted_args['post_filter']['bool']['must'][1];
	}

	public function test_requested_statuses_are_kept() {
		$statuses = [ 'draft', 'pending', 'private', 'publish' ];

		$clause = $this->status_clause( $statuses, [ 'post_status' => $statuses ] );

		// The user is logged in, which is when they used to be replaced by private and publish.
		$this->assertTrue( is_user_logged_in() );
		$this->assertSame( [ 'terms' => [ 'post_status' => $statuses ] ], $clause );
	}

	public function test_requested_statuses_given_as_a_string_are_kept() {
		$clause = $this->status_clause( [ 'draft', 'pending' ], [ 'post_status' => 'draft,pending' ] );

		$this->assertSame( [ 'terms' => [ 'post_status' => [ 'draft', 'pending' ] ] ], $clause );
	}

	public function test_private_is_not_added_to_the_requested_statuses() {
		$clause = $this->status_clause( [ 'draft', 'publish' ], [ 'post_status' => [ 'draft', 'publish' ] ] );

		$this->assertNotContains( 'private', $clause['terms']['post_status'] );
	}

	public function test_single_requested_status_is_kept() {
		$clause = $this->status_clause( [ 'draft' ], [ 'post_status' => 'draft' ] );

		$this->assertSame( [ 'term' => [ 'post_status' => 'draft' ] ], $clause );
	}

	public function test_private_is_included_when_no_status_was_requested() {
		// Without a requested status, ElasticPress filters by the public ones.
		$clause = $this->status_clause( [ 'publish', 'acf-disabled' ], [ 's' => 'engenharia' ] );

		$this->assertSame( [ 'terms' => [ 'post_status' => [ 'private', 'publish' ] ] ], $clause );
	}

	public function test_statuses_of_a_visitor_are_untouched() {
		wp_set_current_user( 0 );

		$clause = $this->status_clause( [ 'publish', 'acf-disabled' ], [ 's' => 'engenharia' ] );

		$this->assertSame( [ 'terms' => [ 'post_status' => [ 'publish', 'acf-disabled' ] ] ], $clause );
	}

	public function test_query_without_a_status_filter_is_untouched() {
		// In the WordPress admin ElasticPress adds no status filter when none was requested.
		$formatted_args = [ 'post_filter' => [ 'bool' => [ 'must' => [ [ 'terms' => [ 'post_type.raw' => [ 'tnc_col_1_item' ] ] ] ] ] ] ];

		$modified_args = Elastic_Press::get_instance()->modify_formatted_args( $formatted_args, [] );

		$this->assertSame( $formatted_args['post_filter'], $modified_args['post_filter'] );
	}
}
