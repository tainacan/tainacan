<?php

namespace Tainacan\Tests;

use Tainacan\Entities\Item_Metadata_Entity;
use Tainacan\Repositories;

/**
 * @group metadata
 * @group url-metadata
 */
class URL_Metadatum_Types extends TAINACAN_UnitTestCase {

	private $collection;
	private $item;
	private $metadatum;

	public function setUp(): void {
		parent::setUp();

		$this->collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'URL collection',
				'status' => 'publish',
			),
			true
		);
		$this->item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'URL item',
				'collection' => $this->collection,
				'status'     => 'publish',
			),
			true
		);
		$this->metadatum = $this->create_url_metadatum();
	}

	private function create_url_metadatum( $options = array(), $multiple = 'no' ) {
		return $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                   => 'URL field',
				'collection'             => $this->collection,
				'status'                 => 'publish',
				'metadata_type'          => 'Tainacan\\Metadata_Types\\URL',
				'metadata_type_options'  => $options,
				'multiple'               => $multiple,
			),
			true
		);
	}

	private function metadata_for( $value, $metadatum = null ) {
		$metadatum = $metadatum ? $metadatum : $this->metadatum;
		$item_metadata = new Item_Metadata_Entity( $this->item, $metadatum );
		$item_metadata->set_value( $value );
		return $item_metadata;
	}

	public function test_validate_accepts_whole_allowed_urls_and_markdown_links() {
		$accepted = array(
			'https://example.org/path?q=1',
			'http://example.org',
			'ftp://example.org/file',
			'ftps://example.org/file',
			'www.example.org/path',
			'[Example](https://example.org)',
			'[Example](www.example.org)',
		);

		foreach ( $accepted as $value ) {
			$item_metadata = $this->metadata_for( $value );
			$this->assertTrue( $item_metadata->validate(), $value );
		}
	}

	public function test_validate_rejects_values_that_are_not_a_whole_allowed_url() {
		$rejected = array(
			'javascript:alert(1)',
			'javascript:alert(1)//[label](https://example.org)',
			'https://example.org extra',
			'see [label](https://example.org)',
			'[label]()',
			'[label](javascript:alert(1))',
			'[a](https://x.org)[b](https://y.net)',
			'[a](https://x.org)(b)',
			'[a](https://x.org))',
			'mailto:person@example.org',
		);

		foreach ( $rejected as $value ) {
			$item_metadata = $this->metadata_for( $value );
			$this->assertFalse( $item_metadata->validate(), $value );
		}
	}

	public function test_validate_rejects_a_multiple_value_when_one_entry_is_unsafe() {
		$metadatum     = $this->create_url_metadatum( array(), 'yes' );
		$item_metadata = $this->metadata_for(
			array( 'https://example.org', 'javascript:alert(1)//[label](https://example.org)' ),
			$metadatum
		);

		$this->assertFalse( $item_metadata->validate() );
	}

	public function test_forced_iframe_escapes_the_url_and_drops_disallowed_schemes() {
		$metadatum = $this->create_url_metadatum( array( 'force-iframe' => 'yes' ) );

		$safe = $this->metadata_for( 'https://example.org/embed', $metadatum );
		$html = $safe->get_value_as_html();
		$this->assertStringContainsString( 'src="https://example.org/embed"', $html );

		update_post_meta( $this->item->get_id(), $metadatum->get_id(), 'javascript:alert(1)//[label](https://example.org)' );
		$stored = new Item_Metadata_Entity( $this->item, $metadatum );
		$html   = $stored->get_value_as_html();

		$this->assertSame( esc_html( 'javascript:alert(1)//[label](https://example.org)' ), $html );
		$this->assertStringNotContainsString( '<iframe', $html );
		$this->assertStringNotContainsString( 'src=', $html );
	}

	public function test_forced_image_escapes_href_and_src() {
		$metadatum = $this->create_url_metadatum(
			array(
				'force-iframe' => 'yes',
				'is-image'     => 'yes',
			)
		);

		$safe = $this->metadata_for( 'https://example.org/photo.jpg?name=a&size=b', $metadatum );
		$html = $safe->get_value_as_html();
		$this->assertStringContainsString( 'href="https://example.org/photo.jpg?name=a&#038;size=b"', $html );
		$this->assertStringContainsString( 'src="https://example.org/photo.jpg?name=a&#038;size=b"', $html );

		update_post_meta( $this->item->get_id(), $metadatum->get_id(), 'javascript:alert(1)' );
		$stored = new Item_Metadata_Entity( $this->item, $metadatum );
		$html   = $stored->get_value_as_html();

		$this->assertSame( 'javascript:alert(1)', $html );
		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringNotContainsString( 'href=', $html );
	}

	public function test_markdown_label_is_escaped_in_html_and_api_output() {
		$item_metadata = $this->metadata_for( '[<b>Label</b>](https://example.org)' );
		$this->assertTrue( $item_metadata->validate() );

		$html = $item_metadata->get_value_as_html();
		$this->assertStringContainsString( 'href="https://example.org"', $html );
		$this->assertStringNotContainsString( '<b>', $html );

		$as_array = $item_metadata->_toArray();
		$this->assertSame( $html, $as_array['value_as_html'] );
		$this->assertStringNotContainsString( 'javascript:', $as_array['value_as_html'] );
	}

	public function test_markdown_link_accepts_a_url_with_parentheses() {
		$item_metadata = $this->metadata_for( '[Foo](https://en.wikipedia.org/wiki/Foo_(bar))' );
		$this->assertTrue( $item_metadata->validate() );

		$html = $item_metadata->get_value_as_html();
		$this->assertStringContainsString( 'href="https://en.wikipedia.org/wiki/Foo_(bar)"', $html );
		$this->assertStringContainsString( '>Foo</a>', $html );

		$two_links = $this->metadata_for( '[a](https://example.org) and [b](https://example.net)' );
		$this->assertFalse( $two_links->validate() );
	}

	public function test_bare_url_renders_as_a_link_and_www_uses_https() {
		$html = $this->metadata_for( 'https://example.org/path?a=1&b=2' )->get_value_as_html();
		$this->assertSame( '<a href="https://example.org/path?a=1&#038;b=2" rel="nofollow">https://example.org/path?a=1&amp;b=2</a>', $html );

		$html = $this->metadata_for( 'www.example.org' )->get_value_as_html();
		$this->assertSame( '<a href="https://www.example.org" rel="nofollow">www.example.org</a>', $html );
	}

	public function test_labelled_link_to_an_embeddable_url_keeps_its_label() {
		$html = $this->metadata_for( '[Watch the interview](https://www.youtube.com/watch?v=dQw4w9WgXcQ)' )->get_value_as_html();

		$this->assertStringContainsString( 'href="https://www.youtube.com/watch?v=dQw4w9WgXcQ"', $html );
		$this->assertStringContainsString( '>Watch the interview</a>', $html );
		$this->assertStringNotContainsString( '<iframe', $html );
	}

	public function test_link_as_button_escapes_the_url_and_label() {
		$metadatum = $this->create_url_metadatum( array( 'link-as-button' => 'yes' ) );

		$html = $this->metadata_for( '[<b>Open</b>](https://example.org/a?b=1&c=2)', $metadatum )->get_value_as_html();
		$this->assertStringContainsString( 'class="wp-block-button__link wp-element-button"', $html );
		$this->assertStringContainsString( 'href="https://example.org/a?b=1&#038;c=2"', $html );
		$this->assertStringContainsString( '&lt;b&gt;Open&lt;/b&gt;', $html );
		$this->assertStringNotContainsString( '<b>', $html );

		$html = $this->metadata_for( 'www.example.org', $metadatum )->get_value_as_html();
		$this->assertStringContainsString( 'href="https://www.example.org"', $html );
	}

	public function test_multiple_values_render_each_link() {
		$metadatum = $this->create_url_metadatum( array(), 'yes' );
		$html      = $this->metadata_for( array( 'https://example.org', '[Net](https://example.net)' ), $metadatum )->get_value_as_html();

		$this->assertStringContainsString( 'href="https://example.org"', $html );
		$this->assertStringContainsString( 'href="https://example.net"', $html );
		$this->assertStringContainsString( '>Net</a>', $html );
	}

	public function test_stored_value_that_no_longer_validates_blocks_saving_the_item() {
		update_post_meta( $this->item->get_id(), $this->metadatum->get_id(), 'see [label](https://example.org)' );
		$item = Repositories\Items::get_instance()->fetch( $this->item->get_id() );
		$item->set_title( 'New title' );

		$this->assertFalse( $item->validate() );

		$stored = new Item_Metadata_Entity( $item, $this->metadatum );
		$this->assertSame( esc_html( 'see [label](https://example.org)' ), $stored->get_value_as_html() );

		update_post_meta( $this->item->get_id(), $this->metadatum->get_id(), '[label](https://example.org)' );
		$item = Repositories\Items::get_instance()->fetch( $this->item->get_id() );
		$item->set_title( 'New title' );

		$this->assertTrue( $item->validate() );
	}

	public function test_unsafe_url_metadata_cannot_be_saved() {
		$item_metadata = $this->metadata_for( 'javascript:alert(1)//[label](https://example.org)' );

		$this->assertFalse( $item_metadata->validate() );
		$this->expectException( \Exception::class );
		Repositories\Item_Metadata::get_instance()->insert( $item_metadata );
	}
}
