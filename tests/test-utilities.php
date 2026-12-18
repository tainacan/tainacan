<?php

namespace Tainacan\Tests;

/**
 * Class TestUtilities
 *
 * @package Test_Tainacan
 */

/**
 * TestUtilities
 */
class TestUtilities extends TAINACAN_UnitTestCase {

    function test_initials() {
        $string = 'Roberto Carlos';

        $this->assertEquals('RC', tainacan_get_initials($string));

        $string = 'Ronaldo';

        $this->assertEquals('RO', tainacan_get_initials($string));
        $this->assertEquals('R', tainacan_get_initials($string, true));

        $string = 'Marilia Mendonça das Neves Costa Silva Fonseca';

        $this->assertEquals('MF', tainacan_get_initials($string));
        $this->assertEquals('M', tainacan_get_initials($string, true));
        
        $string = 'Machado de Assis';

        $this->assertEquals('MA', tainacan_get_initials($string));

        $string = 'b';

        $this->assertEquals('B', tainacan_get_initials($string));

        $string = '';

        $this->assertEquals('', tainacan_get_initials($string));
	}
	
	function test_get_descendants_ids() {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'test',
				'status' => 'publish',
			),
			true
		);

		$root = $this->create_metadatum( $collection, 'root' );
		$unrelated = $this->create_metadatum( $collection, 'unrelated' );
		$child = $this->create_metadatum( $collection, 'child', $root->get_id() );
		$grandchild = $this->create_metadatum( $collection, 'grandchild', $child->get_id() );
		$grandchild2 = $this->create_metadatum( $collection, 'grandchild2', $child->get_id() );
		$great = $this->create_metadatum( $collection, 'great', $grandchild->get_id() );

		$metadata = \Tainacan\Repositories\Metadata::get_instance();

		$this->assertEquals( 4, sizeof( $metadata->get_descendants_ids( $root ) ) );
		$this->assertEquals( 3, sizeof( $metadata->get_descendants_ids( $child ) ) );
		$this->assertEquals( 1, sizeof( $metadata->get_descendants_ids( $grandchild ) ) );
		$this->assertEquals( 0, sizeof( $metadata->get_descendants_ids( $great ) ) );
		$this->assertEquals( 0, sizeof( $metadata->get_descendants_ids( $unrelated ) ) );
		$this->assertEquals( 3, sizeof( $metadata->get_descendants_ids( $root, 2 ) ) );
		$this->assertEquals( 1, sizeof( $metadata->get_descendants_ids( $root, 1 ) ) );
		$this->assertEquals( 2, sizeof( $metadata->get_descendants_ids( $child, 1 ) ) );
	}

	private function create_metadatum( $collection, $name, $parent = 0 ) {
		$args = array(
			'name'          => $name,
			'collection'    => $collection,
			'metadata_type' => 'Tainacan\Metadata_Types\Text',
			'status'        => 'publish',
		);
		if ( $parent ) {
			$args['parent'] = $parent;
		}
		return $this->tainacan_entity_factory->create_entity( 'metadatum', $args, true );
	}

	function test_replace_links_to_clickable_tag() {
		$text = new \Tainacan\Metadata_Types\Text;

		$this->assertSame(
			'Plain text without a URL.',
			$text->make_clickable_links('Plain text without a URL.')
		);
		$this->assertSame(
			'External <a href="http://google.com" rel="nofollow">http://google.com</a> and <a href="https://www.tainacan.org/" rel="nofollow">https://www.tainacan.org/</a>',
			$text->make_clickable_links('External http://google.com and https://www.tainacan.org/')
		);
		$this->assertSame(
			'Bare <a href="http://www.abc.com" rel="nofollow">http://www.abc.com</a> and email <a href="mailto:hello@example.net">hello@example.net</a>',
			$text->make_clickable_links('Bare www.abc.com and email hello@example.net')
		);
		$this->assertSame(
			'<a href="https://example.net/path">Existing link</a> then <a href="http://google.com" rel="nofollow">http://google.com</a>',
			$text->make_clickable_links('<a href="https://example.net/path">Existing link</a> then http://google.com')
		);
		$this->assertSame(
			'See (<a href="http://google.com/path" rel="nofollow">http://google.com/path</a>).',
			$text->make_clickable_links('See (http://google.com/path).')
		);
	}

	function test_make_clickable_links_internal_url() {
		$text = new \Tainacan\Metadata_Types\Text;
		$url = home_url('/inside/');
		// WordPress 5.9 adds nofollow to internal URLs; 6.2+ does not.
		$rel = version_compare( get_bloginfo('version'), '6.2', '<' ) ? ' rel="nofollow"' : '';

		$this->assertSame(
			'Internal <a href="' . $url . '"' . $rel . '>' . $url . '</a>',
			$text->make_clickable_links('Internal ' . $url)
		);
	}

	function test_maybe_unserialize_array() {
		$this->assertSame( array( 1, 2 ), tainacan_maybe_unserialize_array( array( 1, 2 ) ) );
		$this->assertSame( array(), tainacan_maybe_unserialize_array( null ) );
		$this->assertSame( array(), tainacan_maybe_unserialize_array( '' ) );
		$this->assertSame( array(), tainacan_maybe_unserialize_array( 0 ) );
		$this->assertSame( array(), tainacan_maybe_unserialize_array( 'not-serialized' ) );

		$order = array( array( 'id' => 12, 'enabled' => true ) );
		$this->assertEquals( $order, tainacan_maybe_unserialize_array( serialize( $order ) ) );

		Tainacan_POI_Canary::reset();
		$this->assertSame( array(), tainacan_maybe_unserialize_array( serialize( new Tainacan_POI_Canary() ) ) );
		$this->assertFalse( Tainacan_POI_Canary::$woke );
	}
	
}
