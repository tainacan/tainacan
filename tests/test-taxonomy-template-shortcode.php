<?php

namespace Tainacan\Tests;

/**
 * Query text copied into the taxonomy terms template must not run as a shortcode.
 */
class Test_Taxonomy_Template_Shortcode extends TAINACAN_UnitTestCase {

	/**
	 * @var int
	 */
	private $marker_runs = 0;

	/**
	 * @var array<string, mixed>
	 */
	private $original_get = array();

	public function setUp(): void {
		parent::setUp();
		$this->marker_runs = 0;
		$this->original_get = $_GET;
		add_shortcode( 'tnc_terms_marker', array( $this, 'marker_shortcode' ) );
	}

	public function tearDown(): void {
		$_GET = $this->original_get;
		remove_shortcode( 'tnc_terms_marker' );
		parent::tearDown();
	}

	/**
	 * A shortcode in the taxonomy post body still runs. The same shortcode in
	 * the search field, or in any other query parameter copied into the form,
	 * does not.
	 */
	public function test_query_string_shortcode_is_not_executed() {
		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'        => 'Lab Taxonomy',
				'description' => '[tnc_terms_marker]',
				'status'      => 'publish',
			),
			true
		);

		$post_id = $taxonomy->get_id();
		wp_update_post( array(
			'ID'           => $post_id,
			'post_content' => '[tnc_terms_marker]',
			'post_status'  => 'publish',
		) );

		$this->go_to( get_permalink( $post_id ) );
		$this->assertTrue( is_singular( 'tainacan-taxonomy' ) );

		$marker = '[tnc_terms_marker]';
		set_query_var( 'search', $marker );
		$_GET['search'] = $marker;
		$_GET['tnc_extra'] = $marker;

		$html = apply_filters( 'the_content', get_post( $post_id )->post_content );

		$this->assertSame( 1, $this->marker_runs );
		$this->assertSame( 1, substr_count( $html, 'TNC_TERMS_MARKER_OUTPUT' ) );
		$this->assertNotFalse( strpos( $html, 'value="' . $marker . '"' ) );
		$this->assertNotFalse( strpos( $html, 'name="tnc_extra" value="' . $marker . '"' ) );
	}

	/**
	 * @return string
	 */
	public function marker_shortcode() {
		$this->marker_runs++;
		return 'TNC_TERMS_MARKER_OUTPUT';
	}
}
