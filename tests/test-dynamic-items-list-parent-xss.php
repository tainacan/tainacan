<?php

namespace Tainacan\Tests;

/**
 * Parent item objects used to travel in data-selected-items, which a
 * Contributor can forge. These tests cover the public shortcodes and the
 * internal parent payload used by related items.
 */
class Test_Dynamic_Items_List_Parent_Xss extends TAINACAN_UnitTestCase {

	/**
	 * @var \Tainacan\Entities\Collection
	 */
	private $collection;

	/**
	 * @var \Tainacan\Entities\Item
	 */
	private $item;

	public function setUp(): void {
		parent::setUp();

		$this->collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Parent XSS Collection',
				'status' => 'publish',
			),
			true
		);
		$this->item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'Trusted Parent Title',
				'collection' => $this->collection,
				'status'     => 'publish',
			),
			true
		);
	}

	/**
	 * @param string $html
	 * @param string $module
	 * @param string $name
	 * @return string
	 */
	private function attribute_from_html( $html, $module, $name ) {
		$this->assertTrue( class_exists( 'WP_HTML_Tag_Processor' ) );
		$processor = new \WP_HTML_Tag_Processor( $html );
		while ( $processor->next_tag() ) {
			if ( $module !== $processor->get_attribute( 'data-module' ) ) {
				continue;
			}
			$value = $processor->get_attribute( $name );
			return is_string( $value ) ? $value : '';
		}
		$this->fail( 'Mount div was not rendered for ' . $module );
	}

	/**
	 * @return array<string, mixed>
	 */
	private function forged_item() {
		return array(
			'id'    => $this->item->get_id(),
			'title' => '<img src=x onerror=alert(1)>',
			'url'   => 'https://example.org/item',
		);
	}

	public function test_dynamic_items_list_shortcode_rejects_parent_objects() {
		$html = \Tainacan\Theme_Helper::get_instance()->dynamic_items_list_shortcode(
			array(
				'collection_id'  => (string) $this->collection->get_id(),
				'load_strategy'  => 'parent',
				'selected_items' => wp_json_encode( array( $this->forged_item() ) ),
			)
		);

		$selected = $this->attribute_from_html( $html, 'dynamic-items-list', 'data-selected-items' );
		$strategy = $this->attribute_from_html( $html, 'dynamic-items-list', 'data-load-strategy' );

		$this->assertSame( 'selection', $strategy );
		$this->assertSame( wp_json_encode( array( $this->item->get_id() ) ), $selected );
		$this->assertStringNotContainsString( 'onerror', $html );
		$this->assertStringNotContainsString( 'tainacan-parent-items-payload', $html );
		$this->assertStringNotContainsString( 'Trusted Parent Title', $selected );
	}

	public function test_carousel_shortcode_rejects_parent_objects() {
		$html = \Tainacan\Theme_Helper::get_instance()->items_carousel_shortcode(
			array(
				'collection_id'  => (string) $this->collection->get_id(),
				'load_strategy'  => 'parent',
				'selected_items' => wp_json_encode( array( $this->forged_item() ) ),
			)
		);

		$selected = $this->attribute_from_html( $html, 'carousel-items-list', 'data-selected-items' );
		$strategy = $this->attribute_from_html( $html, 'carousel-items-list', 'data-load-strategy' );

		$this->assertSame( 'selection', $strategy );
		$this->assertSame( wp_json_encode( array( $this->item->get_id() ) ), $selected );
		$this->assertStringNotContainsString( 'onerror', $html );
		$this->assertStringNotContainsString( 'tainacan-parent-items-payload', $html );
	}

	public function test_internal_parent_renderer_keeps_objects_out_of_data_attributes() {
		$item_array          = $this->item->_toArray();
		$item_array['title'] = 'Trusted Parent Title';

		$html = \Tainacan\Theme_Helper::get_instance()->get_tainacan_dynamic_items_list(
			array(
				'collection_id'  => $this->collection->get_id(),
				'load_strategy'  => 'parent',
				'selected_items' => wp_json_encode( array( $item_array ) ),
			)
		);

		$selected = $this->attribute_from_html( $html, 'dynamic-items-list', 'data-selected-items' );
		$strategy = $this->attribute_from_html( $html, 'dynamic-items-list', 'data-load-strategy' );
		$block_id = $this->attribute_from_html( $html, 'dynamic-items-list', 'id' );

		$this->assertSame( 'parent', $strategy );
		$this->assertSame( wp_json_encode( array( $this->item->get_id() ) ), $selected );
		$this->assertStringNotContainsString( 'Trusted Parent Title', $selected );
		$this->assertStringContainsString( 'tainacan-parent-items-payload', $html );
		$this->assertStringContainsString( 'data-block-id="' . $block_id . '"', $html );
		$this->assertMatchesRegularExpression( '/<script type="application\/json" class="tainacan-parent-items-payload"[^>]*>.*Trusted Parent Title.*<\/script>/s', $html );
	}

	public function test_internal_parent_renderer_with_ids_does_not_print_a_payload() {
		$html = \Tainacan\Theme_Helper::get_instance()->get_tainacan_items_carousel(
			array(
				'collection_id'  => $this->collection->get_id(),
				'load_strategy'  => 'parent',
				'selected_items' => array( $this->item->get_id() ),
			)
		);

		$selected = $this->attribute_from_html( $html, 'carousel-items-list', 'data-selected-items' );

		$this->assertSame( wp_json_encode( array( $this->item->get_id() ) ), $selected );
		$this->assertStringNotContainsString( 'tainacan-parent-items-payload', $html );
	}

	public function test_shortcode_drops_a_custom_api_root() {
		$html = \Tainacan\Theme_Helper::get_instance()->dynamic_items_list_shortcode(
			array(
				'collection_id'     => (string) $this->collection->get_id(),
				'tainacan_api_root' => 'https://evil.example/wp-json/tainacan/v2',
			)
		);

		$this->assertStringNotContainsString( 'evil.example', $html );
		$this->assertSame( '', $this->attribute_from_html( $html, 'dynamic-items-list', 'data-tainacan-api-root' ) );
	}

	public function test_carousel_template_tag_rejects_parent_objects() {
		$html = \Tainacan\Theme_Helper::get_instance()->items_carousel_template_tag(
			array(
				'collection_id'  => (string) $this->collection->get_id(),
				'load_strategy'  => 'parent',
				'selected_items' => wp_json_encode( array( $this->forged_item() ) ),
			)
		);

		$selected = $this->attribute_from_html( $html, 'carousel-items-list', 'data-selected-items' );
		$strategy = $this->attribute_from_html( $html, 'carousel-items-list', 'data-load-strategy' );

		$this->assertSame( 'selection', $strategy );
		$this->assertSame( wp_json_encode( array( $this->item->get_id() ) ), $selected );
		$this->assertStringNotContainsString( 'onerror', $html );
		$this->assertStringNotContainsString( 'tainacan-parent-items-payload', $html );
	}

	public function test_theme_mount_scripts_resolve_selected_items_through_the_helper() {
		$plugin_dir = dirname( __DIR__ ) . '/src/views/gutenberg-blocks/blocks/';
		$dynamic    = file_get_contents( $plugin_dir . 'dynamic-items-list/theme.js' );
		$carousel   = file_get_contents( $plugin_dir . 'carousel-items-list/theme.js' );
		$helper     = file_get_contents( dirname( __DIR__ ) . '/src/views/gutenberg-blocks/js/compatibility/tainacan-blocks-parent-items.js' );

		$this->assertNotFalse( $dynamic );
		$this->assertNotFalse( $carousel );
		$this->assertNotFalse( $helper );
		$this->assertStringContainsString( 'resolveSelectedItemsForMount', $dynamic );
		$this->assertStringContainsString( 'resolveSelectedItemsForMount', $carousel );
		$this->assertStringNotContainsString( 'JSON.parse(getDataAttribute(block, \'selected-items\'', $dynamic );
		$this->assertStringNotContainsString( 'JSON.parse(getDataAttribute(block, \'selected-items\'', $carousel );
		$this->assertStringContainsString( 'extractItemIds(selectedItems)', $helper );
		$this->assertStringContainsString( 'readParentItemsPayload(block.id)', $helper );
	}

	public function test_consecutive_shortcode_renders_get_distinct_mount_ids() {
		$helper = \Tainacan\Theme_Helper::get_instance();
		$args   = array(
			'collection_id' => (string) $this->collection->get_id(),
		);

		$first  = $this->attribute_from_html( $helper->dynamic_items_list_shortcode( $args ), 'dynamic-items-list', 'id' );
		$second = $this->attribute_from_html( $helper->dynamic_items_list_shortcode( $args ), 'dynamic-items-list', 'id' );

		$this->assertNotSame( '', $first );
		$this->assertNotSame( $first, $second );
	}
}
