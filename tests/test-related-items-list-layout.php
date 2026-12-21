<?php

namespace Tainacan\Tests;

/**
 * Related items list must render when the caller omits itemsListLayout.
 */
class Test_Related_Items_List_Layout extends TAINACAN_UnitTestCase {

	/**
	 * @var \Tainacan\Entities\Collection
	 */
	private $source_collection;

	/**
	 * @var \Tainacan\Entities\Collection
	 */
	private $related_collection;

	/**
	 * @var \Tainacan\Entities\Item
	 */
	private $source_item;

	/**
	 * @var \Tainacan\Entities\Item
	 */
	private $related_item;

	public function setUp(): void {
		parent::setUp();

		$this->source_collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Related Layout Source',
				'status' => 'publish',
			),
			true
		);
		$this->related_collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Related Layout Target',
				'status' => 'publish',
			),
			true
		);

		$relationship = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                   => 'Related item',
				'collection'             => $this->source_collection,
				'metadata_type'          => 'Tainacan\Metadata_Types\Relationship',
				'status'                 => 'publish',
				'metadata_type_options'  => array(
					'display_in_related_items' => 'yes',
					'collection_id'            => $this->related_collection->get_id(),
					'search'                   => '',
				),
			),
			true
		);

		$this->source_item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'Source Item',
				'collection' => $this->source_collection,
				'status'     => 'publish',
			),
			true
		);
		$this->related_item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'Related Item',
				'collection' => $this->related_collection,
				'status'     => 'publish',
			),
			true
		);

		$this->tainacan_item_metadata_factory->create_item_metadata(
			$this->source_item,
			$relationship,
			$this->related_item->get_id()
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

	public function test_related_items_list_without_layout_uses_grid() {
		$html = \Tainacan\Theme_Helper::get_instance()->get_tainacan_related_items_list(
			array(
				'item_id' => $this->related_item->get_id(),
			)
		);

		$this->assertIsString( $html );
		$this->assertStringNotContainsString( 'Undefined array key', $html );
		$this->assertSame( 'grid', $this->attribute_from_html( $html, 'dynamic-items-list', 'data-layout' ) );
		$this->assertStringContainsString( (string) $this->source_item->get_id(), $html );
	}

	public function test_related_items_carousel_keeps_carousel_layout() {
		$html = \Tainacan\Theme_Helper::get_instance()->get_tainacan_related_items_carousel(
			array(
				'item_id' => $this->related_item->get_id(),
			)
		);

		$this->assertIsString( $html );
		$this->assertStringContainsString( 'data-module="carousel-items-list"', $html );
		$this->assertStringNotContainsString( 'data-module="dynamic-items-list"', $html );
	}
}
