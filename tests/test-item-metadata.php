<?php

namespace Tainacan\Tests;

use Tainacan\Entities\Item_Metadata_Entity;

/**
 * Class Item_Metadata
 *
 * @package Test_Tainacan
 */

/**
 * Item_Metadata test case.
 */
class Item_Metadata extends TAINACAN_UnitTestCase {

	private $collection = null;
	private $item = null;
	private $separator = '<span class="multivalue-separator"> | </span>';

	public function setUp(): void {
		parent::setUp();
		$c = $this->tainacan_entity_factory->create_entity('collection', ['name' => 'My Collection'], true);
		$i = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'My test item',
				'description' => 'item description',
				'collection'  => $c,
				'status'      => 'publish'
			),
			true
		);

		$this->collection = $c;
		$this->item = $i;
	}

	/**
	 * Teste da insercao de um metadado simples sem o tipo
	 */
	function test_add() {
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$Tainacan_Item_Metadata = \Tainacan\Repositories\Item_Metadata::get_instance();

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name' => 'test',
				'description' => 'No description',
			),
			true
		);

		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'metadado',
				'description'   => 'descricao',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
			),
			true
		);

		$test = $Tainacan_Metadata->fetch($metadatum->get_id());
		
		$i = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'item teste title',
				'description' => 'item description',
				'collection'  => $collection
			),
			true
		);
		
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		
		$item = $Tainacan_Items->fetch($i->get_id());

		$item_metadata = new Item_Metadata_Entity($item, $test);
		$item_metadata->set_value('teste_value');
		
		$item_metadata->validate();
		
		$item_metadata = $Tainacan_Item_Metadata->insert($item_metadata);
		
		$this->assertEquals('teste_value', $item_metadata->get_value());
	}

	/**
	 * Teste da insercao de um metadado simples com o tipo
	 */
	function test_required(){
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$Tainacan_Item_Metadata = \Tainacan\Repositories\Item_Metadata::get_instance();

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name' => 'teste',
				'description' => 'No description',
			),
			true
		);

		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'              => 'metadado',
				'description'       => 'descricao',
				'collection'        => $collection,
				'required'          => 'yes',
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
			),
			true
		);

		$test = $Tainacan_Metadata->fetch($metadatum->get_id());
		
		$i = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'item teste',
				'status'      => 'publish',
				'description' => 'adasdasdsa',
				'collection'  => $collection
			),
			true
		);
		
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		
		$item = $Tainacan_Items->fetch($i->get_id());
		$item_metadata = new Item_Metadata_Entity($item, $test);
		
		// false because its required
		$this->assertFalse($item_metadata->validate());
		
		$item_metadata->set_value('teste_value');
		
		$this->assertTrue($item_metadata->validate());
		
		$item_metadata = $Tainacan_Item_Metadata->insert($item_metadata);
		
		$this->assertEquals('teste_value', $item_metadata->get_value());
	}
	
	function test_collection_key(){
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$Tainacan_Item_Metadata = \Tainacan\Repositories\Item_Metadata::get_instance();

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name' => 'teste',
				'description' => 'No description',
			),
			true
		);

		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'              => 'metadado',
				'description'       => 'descricao',
				'collection'        => $collection,
				'collection_key'    => 'yes',
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
			),
			true
		);

		$i = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'item teste',
				'description' => 'adasdasdsa',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);
		
		$i2 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'other item',
				'description' => 'adasdasdsa',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);
		
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();

		$value = 'teste_val';
		
		$item_metadata = new Item_Metadata_Entity($i, $metadatum);
		$item_metadata->set_value($value);

		$this->assertTrue($item_metadata->validate());

		$item_metadata->validate();
		$item_metadata = $Tainacan_Item_Metadata->insert($item_metadata);

		$n_item_metadata = new Item_Metadata_Entity($i, $metadatum);
		$n_item_metadata->set_value($value);
		$this->assertTrue($n_item_metadata->validate(), 'trying to validate the same item with same value should be ok');

		$n_item_metadata2 = new Item_Metadata_Entity($i2, $metadatum);
		$n_item_metadata2->set_value($value);
		$this->assertFalse($n_item_metadata2->validate(), 'Collection key should not validate another item metadatada with the same value');
	}

	function test_collection_key_cannot_be_multiple(){
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name' => 'teste',
				'description' => 'No description',
			),
			true
		);

		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'              => 'metadado',
				'description'       => 'descricao',
				'collection'        => $collection,
				'collection_key'    => 'yes',
				'multiple'          => 'yes',
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
			)
		);

		$this->assertFalse($metadatum->validate(), 'Metadatum should not validate with unique value and multiple values at the same time');
		$errors = $metadatum->get_errors();
		$this->assertIsArray($errors);
		$this->assertArrayHasKey('collection_key', $errors[0]);

		$metadatum->set_multiple('no');
		$this->assertTrue($metadatum->validate(), 'Metadatum should validate with unique value only');
	}

	function test_collection_key_taxonomy(){
		$Tainacan_Item_Metadata = \Tainacan\Repositories\Item_Metadata::get_instance();

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name' => 'teste',
				'description' => 'No description',
			),
			true
		);

		$tax = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'   => 'tax_test',
				'collections' => [$collection],
				'status' => 'publish'
			),
			true
		);

		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'              => 'metadado',
				'description'       => 'descricao',
				'collection'        => $collection,
				'collection_key'    => 'yes',
				'metadata_type'  => 'Tainacan\Metadata_Types\Taxonomy',
				'status'            => 'publish',
				'metadata_type_options' => [
					'taxonomy_id' => $tax->get_id(),
					'allow_new_terms' => 'no'
				]
			),
			true
		);

		$term = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $tax->get_db_identifier(),
				'name'     => 'Red',
			),
			true
		);

		$other_term = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $tax->get_db_identifier(),
				'name'     => 'Blue',
			),
			true
		);

		$i = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'item teste',
				'description' => 'adasdasdsa',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$i2 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'other item',
				'description' => 'adasdasdsa',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$item_metadata = new Item_Metadata_Entity($i, $metadatum);
		$item_metadata->set_value($term->get_id());
		$this->assertTrue($item_metadata->validate());
		$Tainacan_Item_Metadata->insert($item_metadata);

		// Value loaded from database is a Term object
		$saved_item_metadata = new Item_Metadata_Entity($i, $metadatum);
		$this->assertTrue($saved_item_metadata->validate(), 'the saved term should validate for the same item');

		$n_item_metadata = new Item_Metadata_Entity($i2, $metadatum);
		$n_item_metadata->set_value($term->get_id());
		$this->assertFalse($n_item_metadata->validate(), 'Collection key should not validate another item with the same term');

		$n_item_metadata->set_value($other_term->get_id());
		$this->assertTrue($n_item_metadata->validate(), 'Collection key should validate another item with a different term');
	}

	function test_collection_key_multiple_taxonomy_saved_before_validation(){
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$Tainacan_Item_Metadata = \Tainacan\Repositories\Item_Metadata::get_instance();

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name' => 'teste',
				'description' => 'No description',
			),
			true
		);

		$tax = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'   => 'tax_test',
				'collections' => [$collection],
				'status' => 'publish'
			),
			true
		);

		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'              => 'metadado',
				'description'       => 'descricao',
				'collection'        => $collection,
				'multiple'          => 'yes',
				'metadata_type'  => 'Tainacan\Metadata_Types\Taxonomy',
				'status'            => 'publish',
				'metadata_type_options' => [
					'taxonomy_id' => $tax->get_id(),
					'allow_new_terms' => 'no'
				]
			),
			true
		);

		// Metadata created before the unique value and multiple values rule may still have both enabled
		update_post_meta($metadatum->get_id(), 'collection_key', 'yes');
		$metadatum = $Tainacan_Metadata->fetch($metadatum->get_id());
		$this->assertTrue($metadatum->is_collection_key() && $metadatum->is_multiple());

		$term = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $tax->get_db_identifier(),
				'name'     => 'Red',
			),
			true
		);

		$i = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'item teste',
				'description' => 'adasdasdsa',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$i2 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'other item',
				'description' => 'adasdasdsa',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$item_metadata = new Item_Metadata_Entity($i, $metadatum);
		$item_metadata->set_value([$term->get_id()]);
		$this->assertTrue($item_metadata->validate());
		$Tainacan_Item_Metadata->insert($item_metadata);

		// Value loaded from database is a list of Term objects, which used to cause a fatal error
		$saved_item_metadata = new Item_Metadata_Entity($i, $metadatum);
		$this->assertTrue($saved_item_metadata->validate(), 'the saved terms should validate for the same item');

		$n_item_metadata = new Item_Metadata_Entity($i2, $metadatum);
		$n_item_metadata->set_value([$term->get_id()]);
		$this->assertFalse($n_item_metadata->validate(), 'Collection key should not validate another item with the same term');
	}
	
	function test_fetch(){
		$Tainacan_Item_Metadata = \Tainacan\Repositories\Item_Metadata::get_instance();

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name' => 'teste',
				'description' => 'No description',
			),
			true
		);


		$this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'              => 'metadado',
				'description'       => 'descricao',
				'collection'        => $collection,
				'status'            => 'publish',
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
			),
			true
		);

		//$test = $Tainacan_Metadata->fetch($metadatum->get_id());
		
		$i = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title' => 'item teste',
				'description' => 'adasdasdsa',
				'collection' => $collection
			),
			true
		);

		$item_metadatas = $Tainacan_Item_Metadata->fetch($i, 'OBJECT');

		$names = [];
		foreach ($item_metadatas as $item_metadata) {
			$names[] = $item_metadata->get_metadatum()->get_name();
		}
		
		$this->assertTrue(is_array($item_metadatas));

		// notice for repository metadata
		$this->assertEquals(3, sizeof($item_metadatas));
		//first 2 metadata are repository metadata
		$this->assertTrue( in_array('metadado', $names) );
		
	}
	
	function test_metadata_text_textarea() {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name' => 'teste'
			),
			true
		);
		
		$i = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'item teste',
				'description' => 'description',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$metadatum_text = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'              => 'metadadoText',
				'description'       => 'descricao',
				'collection_id'     => $collection->get_id(),
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
			),
			true
		);
		
		$metadatum_textarea = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'              => 'metadadoTextarea',
				'description'       => 'descricao',
				'collection_id'     => $collection->get_id(),
				'metadata_type'  => 'Tainacan\Metadata_Types\Textarea',
			),
			true
		);
		
		$value_text = 'GOOGLE: www.google.com';
		$item_metadata_text = new Item_Metadata_Entity($i, $metadatum_text);
		$item_metadata_text->set_value($value_text);
		
		$value_textarea = 'GOOGLE: www.google.com \\n GOOGLE: https://www.google.com';
		$item_metadata_textarea = new Item_Metadata_Entity($i, $metadatum_textarea);
		$item_metadata_textarea->set_value($value_textarea);

		$response_text = 'GOOGLE: <a href="http://www.google.com" rel="nofollow">http://www.google.com</a>';
		$response_textarea = $response_text . ' \\n GOOGLE: <a href="https://www.google.com" rel="nofollow">https://www.google.com</a>';

		$this->assertSame($response_text, $item_metadata_text->get_value_as_html());
		$this->assertSame("<p>" . $response_textarea . "</p>\n", $item_metadata_textarea->get_value_as_html());

		// Poor HTML entry tests
		$badFormatted_HTML = "<p> I started my content <div> and make something else here </div> without closing its HTML properly";

		$item_metadata_text->set_value($badFormatted_HTML);
		$item_metadata_textarea->set_value($badFormatted_HTML);

		$this->assertSame($badFormatted_HTML . "</p>", $item_metadata_text->get_value_as_html());
		$this->assertSame(force_balance_tags(wpautop($badFormatted_HTML)), $item_metadata_textarea->get_value_as_html());

		$item_metadata_textarea->set_value("First paragraph\n\nSecond line\nLast line");
		$this->assertSame("<p>First paragraph</p>\n<p>Second line<br />\nLast line</p>\n", $item_metadata_textarea->get_value_as_html());

		$metadatum_textarea->set_multiple('yes');
		$metadatum_textarea->set_html_formatting('list');
		$item_metadata_textarea->set_value(['First']);
		$this->assertSame("<p>First</p>\n", $item_metadata_textarea->get_value_as_html());
		$item_metadata_textarea->set_value(['First', 'Second']);
		$this->assertSame("<ul><li><p>First</p>\n</li><li><p>Second</p>\n</li></ul>", $item_metadata_textarea->get_value_as_html());
		$this->assertSame('First | Second', $item_metadata_textarea->get_value_as_string());

		$metadatum_textarea->set_html_formatting('');
		$this->assertSame(
			'<div class="metadata-value"><p>First</p>' . "\n</div>" . $this->separator . '<div class="metadata-value"><p>Second</p>' . "\n</div>",
			$item_metadata_textarea->get_value_as_html()
		);
	}

	function test_value_as_string_keeps_separator_with_list_formatting() {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name' => 'teste'
			),
			true
		);

		$i = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'item teste',
				'description' => 'description',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'              => 'metadadoText',
				'description'       => 'descricao',
				'collection_id'     => $collection->get_id(),
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				'multiple'          => 'yes',
				'html_formatting'   => 'list',
			),
			true
		);

		$item_metadata = new Item_Metadata_Entity($i, $metadatum);
		$item_metadata->set_value(['First', 'Second']);

		$this->assertTrue($metadatum->validate());

		$this->assertSame('<ul><li>First</li><li>Second</li></ul>', $item_metadata->get_value_as_html());
		$this->assertSame('First | Second', $item_metadata->get_value_as_string(), 'list formatting should not remove the separator from the plain text value');

		// The metadatum is not changed while the value is read
		$this->assertTrue($metadatum->get_validated(), 'reading the plain text value should not invalidate the metadatum');

		// The list formatting is kept for the HTML value
		$this->assertSame('list', $metadatum->get_html_formatting());
		$this->assertSame('<ul><li>First</li><li>Second</li></ul>', $item_metadata->get_value_as_html());

		// Exporters replace the separator with their multivalued delimiter
		$replace_separator = function() {
			return '||';
		};
		add_filter('tainacan-item-metadata-get-multivalue-separator', $replace_separator);
		$this->assertSame('First||Second', $item_metadata->get_value_as_string());
		remove_filter('tainacan-item-metadata-get-multivalue-separator', $replace_separator);
	}

	/**
	 * The separator a theme concatenates is HTML. Its text, with the tags
	 * removed, is what a string gets. Markup with no text must not glue the values,
	 * and the plain-text filter does not change the HTML.
	 */
	function test_separator_markup_stays_in_the_html_and_out_of_the_string() {
		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Separator markup',
				'collection_id' => $this->collection->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
				'multiple'      => 'yes',
			),
			true
		);

		$item_metadata = new Item_Metadata_Entity($this->item, $metadatum);
		$item_metadata->set_value(array('First', 'Second'));

		$this->assertSame('<span class="multivalue-separator"> | </span>', $item_metadata->get_multivalue_separator());
		$this->assertSame(' | ', $item_metadata->get_multivalue_separator_as_string());
		$this->assertSame('First | Second', $item_metadata->get_value_as_string());
		$this->assertStringNotContainsString('<', $item_metadata->get_value_as_string());
		$this->assertStringContainsString($this->separator, $item_metadata->get_value_as_html());
		$this->assertStringNotContainsString('&lt;', $item_metadata->get_value_as_html());

		$markup = function() {
			return '<span class="custom-separator"> / </span>';
		};
		add_filter('tainacan-item-metadata-get-multivalue-separator', $markup);
		try {
			$this->assertSame('First / Second', $item_metadata->get_value_as_string());
			$this->assertStringNotContainsString('<', $item_metadata->get_value_as_string());
			$html = $item_metadata->get_value_as_html();
			$this->assertStringContainsString('<span class="custom-separator"> / </span>', $html);
			$this->assertStringNotContainsString('&lt;span', $html);
		} finally {
			remove_filter('tainacan-item-metadata-get-multivalue-separator', $markup);
		}

		$empty_markup = function() {
			return '<span class="multivalue-separator"></span>';
		};
		add_filter('tainacan-item-metadata-get-multivalue-separator', $empty_markup);
		try {
			$this->assertSame('First | Second', $item_metadata->get_value_as_string());
			$this->assertStringContainsString('<span class="multivalue-separator"></span>', $item_metadata->get_value_as_html());
		} finally {
			remove_filter('tainacan-item-metadata-get-multivalue-separator', $empty_markup);
		}

		$delimiter = function() {
			return '||';
		};
		add_filter('tainacan-item-metadata-get-multivalue-separator-as-string', $delimiter);
		try {
			$this->assertSame('First||Second', $item_metadata->get_value_as_string());
			$this->assertStringContainsString($this->separator, $item_metadata->get_value_as_html());
		} finally {
			remove_filter('tainacan-item-metadata-get-multivalue-separator-as-string', $delimiter);
		}
	}

	/**
	 * The CSV exporter's delimiter is the plain separator, at the priority
	 * process_item() registers and removes. It never replaces the HTML.
	 */
	function test_csv_delimiter_is_the_plain_separator_only() {
		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Exported text',
				'collection_id' => $this->collection->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
				'multiple'      => 'yes',
			),
			true
		);

		$item_metadata = new Item_Metadata_Entity($this->item, $metadatum);
		$item_metadata->set_value(array('First', 'Second'));

		$exporter = new \Tainacan\Exporter\CSV();
		add_filter('tainacan-item-metadata-get-multivalue-separator-as-string', array($exporter, 'filter_multivalue_separator'), 20);
		try {
			$this->assertSame('||', $exporter->filter_multivalue_separator(' | '));
			$this->assertSame('First||Second', $item_metadata->get_value_as_string());
			$this->assertStringContainsString($this->separator, $item_metadata->get_value_as_html());
		} finally {
			remove_filter('tainacan-item-metadata-get-multivalue-separator-as-string', array($exporter, 'filter_multivalue_separator'), 20);
		}

		$this->assertSame('First | Second', $item_metadata->get_value_as_string());
		$this->assertFalse(has_filter('tainacan-item-metadata-get-multivalue-separator-as-string', array($exporter, 'filter_multivalue_separator')));
	}

	function test_value_as_string_does_not_render_html() {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name' => 'teste'
			),
			true
		);

		$i = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'item teste',
				'description' => 'description',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'              => 'metadadoText',
				'description'       => 'descricao',
				'collection_id'     => $collection->get_id(),
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				'multiple'          => 'yes',
				'html_formatting'   => 'list',
			),
			true
		);

		$item_metadata = new Item_Metadata_Entity($i, $metadatum);
		$item_metadata->set_value(['First', 'Second']);

		$throw_exception = function() {
			throw new \Exception('Rendering failed');
		};
		add_filter('tainacan-item-metadata-get-value-as-html--type-text', $throw_exception);
		try {
			$this->assertSame('First | Second', $item_metadata->get_value_as_string());
		} finally {
			remove_filter('tainacan-item-metadata-get-value-as-html--type-text', $throw_exception);
		}

		$this->assertSame('list', $metadatum->get_html_formatting());
		$this->assertSame('<ul><li>First</li><li>Second</li></ul>', $item_metadata->get_value_as_html());
	}

	function test_value_as_string_from_rich_text() {
		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Rich text',
				'collection_id' => $this->collection->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Textarea',
				'status'        => 'publish',
			),
			true
		);

		$item_metadata = new Item_Metadata_Entity($this->item, $metadatum);

		$item_metadata->set_value('<p>Hello</p>');
		$this->assertSame('Hello', $item_metadata->get_value_as_string());

		$item_metadata->set_value("<p>First paragraph</p>\n<p>Second paragraph</p>\n");
		$this->assertSame("First paragraph\nSecond paragraph", $item_metadata->get_value_as_string());

		$item_metadata->set_value("<p>Line one<br />\nLine two</p>");
		$this->assertSame("Line one\nLine two", $item_metadata->get_value_as_string());

		$item_metadata->set_value('<p>Line one<br class="soft">Line two</p>');
		$this->assertSame("Line one\nLine two", $item_metadata->get_value_as_string());

		$item_metadata->set_value('<div>Alpha</div><div>Beta</div>');
		$this->assertSame("Alpha\nBeta", $item_metadata->get_value_as_string());

		$item_metadata->set_value('<ul><li>One</li><li>Two</li></ul>');
		$this->assertSame("One\nTwo", $item_metadata->get_value_as_string());

		$item_metadata->set_value('<p>See <a href="http://example.com">the catalog</a>.</p>');
		$this->assertSame('See the catalog.', $item_metadata->get_value_as_string());

		$item_metadata->set_value("First paragraph\n\nSecond line");
		$this->assertSame("First paragraph\n\nSecond line", $item_metadata->get_value_as_string());

		$item_metadata->set_value("\nFirst paragraph\n\nSecond line\n");
		$this->assertSame("\nFirst paragraph\n\nSecond line\n", $item_metadata->get_value_as_string());

		$item_metadata->set_value('See www.example.com');
		$this->assertSame('See www.example.com', $item_metadata->get_value_as_string());

		$metadatum->set_multiple('yes');
		$item_metadata->set_value(array('<p>First</p>', '<p>Second</p>'));
		$this->assertSame('First | Second', $item_metadata->get_value_as_string());
	}

	function test_date_value_as_string() {
		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Date meta',
				'collection_id' => $this->collection->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Date',
				'status'        => 'publish',
				'multiple'      => 'yes',
				'html_formatting' => 'list',
			),
			true
		);

		$item_metadata = new Item_Metadata_Entity($this->item, $metadatum);
		$item_metadata->set_value(array('2021-04-05', '', '2021-12-30'));
		$this->assertTrue($item_metadata->validate());

		$this->assertSame('April 5, 2021 | December 30, 2021', $item_metadata->get_value_as_string());
		$this->assertStringNotContainsString('<', $item_metadata->get_value_as_string());

		$replace_separator = function() {
			return '||';
		};
		add_filter('tainacan-item-metadata-get-multivalue-separator', $replace_separator);
		try {
			$type = $metadatum->get_metadata_type_object();
			$type->output_date_format = 'Y-m-d';
			$this->assertSame('2021-04-05||2021-12-30', $type->get_value_as_string($item_metadata));
		} finally {
			remove_filter('tainacan-item-metadata-get-multivalue-separator', $replace_separator);
		}

		$item_metadata->set_value(array('2021-04-05', 'not-a-date'));
		$this->assertSame('April 5, 2021', $item_metadata->get_value_as_string());
	}

	function test_user_value_as_string() {
		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'User metadata',
				'collection_id' => $this->collection->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\User',
				'status'        => 'publish',
				'multiple'      => 'yes',
			),
			true
		);

		$first = $this->factory()->user->create(array( 'role' => 'subscriber', 'display_name' => 'User Name' ));
		$second = $this->factory()->user->create(array( 'role' => 'subscriber', 'display_name' => 'User Name 2' ));

		$item_metadata = new Item_Metadata_Entity($this->item, $metadatum);
		$item_metadata->set_value(array($first, $second));
		$this->assertTrue($item_metadata->validate());
		$this->assertSame('User Name | User Name 2', $item_metadata->get_value_as_string());

		$wrap_name = function( $name ) {
			return '<strong>' . $name . '</strong>';
		};
		add_filter('tainacan-item-get-author-name', $wrap_name);
		try {
			$this->assertSame('User Name | User Name 2', $item_metadata->get_value_as_string());
		} finally {
			remove_filter('tainacan-item-get-author-name', $wrap_name);
		}

		$item_metadata->set_value(array($first, 99999999));
		$this->assertSame('User Name', $item_metadata->get_value_as_string());
	}

	function test_taxonomy_value_as_string() {
		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'        => 'Hierarchy',
				'collections' => array($this->collection),
				'status'      => 'publish',
			),
			true
		);

		$parent = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'Poesia',
			),
			true
		);
		$child = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'Soneto',
				'parent'   => $parent->get_id(),
			),
			true
		);

		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Terms',
				'status'        => 'publish',
				'collection'    => $this->collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Taxonomy',
				'multiple'      => 'yes',
				'metadata_type_options' => array(
					'taxonomy_id' => $taxonomy->get_id(),
				),
			),
			true
		);

		$item_metadata = new Item_Metadata_Entity($this->item, $metadatum);
		$item_metadata->set_value(array($parent, $child));
		$this->assertTrue($item_metadata->validate());
		$this->assertSame('Poesia | Poesia > Soneto', $item_metadata->get_value_as_string());

		$metadatum->set_html_formatting('list');
		$this->assertSame('Poesia | Poesia > Soneto', $item_metadata->get_value_as_string());

		$options = $metadatum->get_metadata_type_options();
		$options['hide_hierarchy_path'] = 'yes';
		$metadatum->set_metadata_type_options($options);
		$this->assertSame('Poesia | Soneto', $item_metadata->get_value_as_string());

		$options['hide_hierarchy_path'] = 'no';
		$metadatum->set_metadata_type_options($options);
		$metadatum->set_html_formatting('');

		$replace_separator = function() {
			return '>>';
		};
		add_filter('tainacan-terms-hierarchy-html-separator', $replace_separator);
		try {
			$this->assertSame('Poesia | Poesia>>Soneto', $item_metadata->get_value_as_string());
		} finally {
			remove_filter('tainacan-terms-hierarchy-html-separator', $replace_separator);
		}

		$html_separator = function() {
			return '<span class="hierarchy-separator"> > </span>';
		};
		add_filter('tainacan-terms-hierarchy-html-separator', $html_separator);
		try {
			$this->assertSame('Poesia | Poesia > Soneto', $item_metadata->get_value_as_string());
			$this->assertStringNotContainsString('<', $item_metadata->get_value_as_string());
		} finally {
			remove_filter('tainacan-terms-hierarchy-html-separator', $html_separator);
		}

		$loop = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'Loop',
			),
			true
		);
		global $wpdb;
		$loop_id = (int) $loop->get_id();
		$wpdb->update(
			$wpdb->term_taxonomy,
			array( 'parent' => $loop_id ),
			array(
				'term_id'  => $loop_id,
				'taxonomy' => $taxonomy->get_db_identifier(),
			)
		);
		clean_term_cache( $loop_id, $taxonomy->get_db_identifier() );
		$item_metadata->set_value( array( $loop ) );
		$this->assertSame( 'Loop', $item_metadata->get_value_as_string() );
	}

	function test_relationship_value_as_string_is_the_label() {
		$referenced = $this->tainacan_entity_factory->create_entity(
			'collection',
			array( 'name' => 'Albums' ),
			true
		);
		$album = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Album',
				'collection_id' => $referenced->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);
		$mystify = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'Mystify',
				'description' => 'A long description that belongs on the page.',
				'collection'  => $referenced,
				'status'      => 'publish',
			),
			true
		);
		$disappear = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'Disappear',
				'description' => 'Another description.',
				'collection'  => $referenced,
				'status'      => 'publish',
			),
			true
		);

		$album_value = new Item_Metadata_Entity($mystify, $album);
		$album_value->set_value('Kick');
		$this->assertTrue($album_value->validate());
		\Tainacan\Repositories\Item_Metadata::get_instance()->insert($album_value);

		$title_id = $referenced->get_core_title_metadatum()->get_id();
		$description_id = $referenced->get_core_description_metadatum()->get_id();
		$relationship = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Related song',
				'collection'    => $this->collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Relationship',
				'status'        => 'publish',
				'multiple'      => 'yes',
				'metadata_type_options' => array(
					'collection_id' => $referenced->get_id(),
					'search'        => $album->get_id(),
					'display_related_item_metadata' => array( $album->get_id(), $description_id ),
				),
			),
			true
		);

		$item_metadata = new Item_Metadata_Entity($this->item, $relationship);
		$item_metadata->set_value(array( $mystify->get_id(), $disappear->get_id() ));
		$this->assertTrue($item_metadata->validate());

		$this->assertSame('Kick | Disappear', $item_metadata->get_value_as_string());
		$this->assertStringNotContainsString('long description', $item_metadata->get_value_as_string());
		$this->assertStringContainsString('long description', $item_metadata->get_value_as_html());

		$options = $relationship->get_metadata_type_options();
		$options['search'] = $title_id;
		$relationship->set_metadata_type_options($options);
		$this->assertSame('Mystify | Disappear', $item_metadata->get_value_as_string());
	}

	function test_relationship_string_matches_single_html_visibility() {
		$private = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Private albums',
				'status' => 'private',
			),
			true
		);
		$secret = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'Secret',
				'collection' => $private,
				'status'     => 'publish',
			),
			true
		);
		$relationship = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Related private',
				'collection'    => $this->collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Relationship',
				'status'        => 'publish',
				'metadata_type_options' => array(
					'collection_id' => $private->get_id(),
					'search'        => $private->get_core_title_metadatum()->get_id(),
				),
			),
			true
		);

		$item_metadata = new Item_Metadata_Entity($this->item, $relationship);
		$item_metadata->set_value($secret->get_id());

		$subscriber = $this->factory()->user->create(array( 'role' => 'subscriber' ));
		$previous = get_current_user_id();
		wp_set_current_user($subscriber);
		try {
			$this->assertSame('Secret', $item_metadata->get_value_as_string());
			$this->assertStringContainsString('Secret', $item_metadata->get_value_as_html());
		} finally {
			wp_set_current_user($previous);
		}
	}

	function test_geocoordinate_value_as_string_has_no_separator_tag() {
		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Point',
				'collection_id' => $this->collection->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\GeoCoordinate',
				'status'        => 'publish',
				'multiple'      => 'yes',
			),
			true
		);

		$item_metadata = new Item_Metadata_Entity($this->item, $metadatum);
		$item_metadata->set_value(array('1,2', '3,4'));
		$this->assertTrue($item_metadata->validate());
		$this->assertSame('1,2 | 3,4', $item_metadata->get_value_as_string());
	}

	/**
	 * @group test_item_metadata_has_value
	 */
	function test_item_metadata_has_value() {
		$test_value = 'has_value';
		$Tainacan_Item_Metadata = \Tainacan\Repositories\Item_Metadata::get_instance();

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name' => 'teste'
			),
			true
		);

		$i = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'item teste',
				'description' => 'description',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);


		$metadatum_textarea = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'              => 'metadadoTextarea',
				'description'       => 'descricao',
				'collection_id'     => $collection->get_id(),
				'metadata_type'  => 'Tainacan\Metadata_Types\Textarea',
			),
			true
		);

		$value_textarea = '';
		$item_metadata_textarea = new Item_Metadata_Entity($i, $metadatum_textarea);
		$item_metadata_textarea->set_value($value_textarea);

		$item_metadata_textarea->validate();
		$item_metadata_textarea = $Tainacan_Item_Metadata->insert($item_metadata_textarea);

		$this->assertFalse($item_metadata_textarea->has_value());

		$item_metadata_textarea->set_value($test_value);
		$item_metadata_textarea->validate();
		$item_metadata_textarea = $Tainacan_Item_Metadata->insert($item_metadata_textarea);

		$this->assertTrue($item_metadata_textarea->has_value());

		$metadatum_text = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'              => 'metadadoText',
				'description'       => 'descricao',
				'collection_id'     => $collection->get_id(),
				'metadata_type'     => 'Tainacan\Metadata_Types\Text',
				'multiple'          => 'yes'
			),
			true
		);

		$item_metadata_text = new Item_Metadata_Entity($i, $metadatum_text);

		$item_metadata_text->set_value([ $value_textarea ]);

		$item_metadata_text->validate();
		$item_metadata = $Tainacan_Item_Metadata->insert($item_metadata_text);

		$this->assertFalse($item_metadata->has_value());

		$item_metadata_text->set_value([ $test_value ]);

		$item_metadata_text->validate();
		$item_metadata_text = $Tainacan_Item_Metadata->insert($item_metadata_text);

		$this->assertTrue($item_metadata_text->has_value());
	}

	function test_numeric_metadata_html() {
		// Simple numeric metadata
		$metadatum_numeric = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Numeric important meta',
				'description'   => 'and its description',
				'collection_id' => $this->collection->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Numeric',
				'status'      	=> 'publish'
			),
			true
		);

		// Multiple numeric metadata
		$metadatum_numeric_multiple = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Numeric important meta',
				'description'   => 'and its description',
				'collection_id' => $this->collection->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Numeric',
				'status'      	=> 'publish',
				'multiple'		=> 'yes'
			),
			true
		);

		$item_metadata_numeric = new Item_Metadata_Entity($this->item, $metadatum_numeric);
		$item_metadata_numeric->set_value(10);
		$item_metadata_numeric->validate();
		$this->assertEquals($item_metadata_numeric->get_value_as_html(), 10);

		$item_metadata_numeric_mult = new Item_Metadata_Entity($this->item, $metadatum_numeric_multiple);
		$item_metadata_numeric_mult->set_value([10,22,4]);
		$item_metadata_numeric_mult->validate();
		$this->assertEquals($item_metadata_numeric_mult->get_value_as_html(), "10" . $this->separator . "22" . $this->separator . "4");
	}

	function test_date_metadata_html() {
		// Simple date metadata
		$metadatum_date = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Date important meta',
				'description'   => 'and its description',
				'collection_id' => $this->collection->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Date',
				'status'      	=> 'publish'
			),
			true
		);

		// Multiple date metadata
		$metadatum_date_multiple = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Date meta',
				'description'   => 'and its description',
				'collection_id' => $this->collection->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Date',
				'status'      	=> 'publish',
				'multiple'		=> 'yes'
			),
			true
		);

		$item_metadata_date = new Item_Metadata_Entity($this->item, $metadatum_date);
		// Invalid date value
		$item_metadata_date->set_value(10);
		$item_metadata_date->validate();
		$this->assertFalse($item_metadata_date->get_value_as_html());

		$item_metadata_date->set_value("2021-04-05");
		$item_metadata_date->validate();
		$this->assertEquals($item_metadata_date->get_value_as_html(), "April 5, 2021");

		$item_metadata_date_mult = new Item_Metadata_Entity($this->item, $metadatum_date_multiple);
		// Invalid date values
		$item_metadata_date_mult->set_value([10,22,4]);
		$item_metadata_date_mult->validate();
		$this->assertEquals($item_metadata_date_mult->get_value_as_html(),  $this->separator . $this->separator );
		
		$item_metadata_date_mult->set_value(["2021-04-05", "2021-12-30"]); 
		$item_metadata_date_mult->validate();
		$this->assertEquals($item_metadata_date_mult->get_value_as_html(), 'April 5, 2021' . $this->separator . 'December 30, 2021');
	}

	function test_user_metadata_html() {
		$user_metadata = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'User metadata',
				'description'   => 'and its description',
				'collection_id' => $this->collection->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\User',
				'status'      	=> 'publish'
			),
			true
		);

		$user_meta = new Item_Metadata_Entity($this->item, $user_metadata);
		// Empty val
		$this->assertEmpty($user_meta->get_value_as_html());

		$new_user = $this->factory()->user->create(array( 'role' => 'subscriber', 'display_name' => 'User Name' ));

		$user_meta->set_value($new_user);
		$user_meta->validate();
		$this->assertEquals($user_meta->get_value_as_html(), "User Name");
		
		$user_metadata_multiple = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'User metadata',
				'description'   => 'and its description',
				'collection_id' => $this->collection->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\User',
				'status'      	=> 'publish',
				'multiple'		=> 'yes'
			),
			true
		);
		$user_meta_multi = new Item_Metadata_Entity($this->item, $user_metadata_multiple);
		$this->assertEmpty($user_meta_multi->get_value_as_html());

		$sec_user = $this->factory()->user->create(array( 'role' => 'subscriber', 'display_name' => 'User Name 2' ));
		$user_meta_multi->set_value([$new_user, $sec_user]);
		$user_meta_multi->validate();
		$this->assertEquals($user_meta_multi->get_value_as_html(), 'User Name' . $this->separator . 'User Name 2');
	}

	function test_selectbox_metadata_html() {
		$selectbox_metadata = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'My selectbox meta',
				'status'        => 'publish',
				'collection'    => $this->collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Selectbox',
				'metadata_type_options' => [
					'options' => ['tainacan', 'wordpress', 'php']
				]
			),
			true
		);

		$selectbox_metadata_multiple = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'My selectbox meta',
				'status'        => 'publish',
				'collection'    => $this->collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Selectbox',
				'multiple'		=> 'yes',
				'metadata_type_options' => [
					'options' => ['tainacan', 'wordpress', 'php']
				]
			),
			true
		);

		$sb_meta = new Item_Metadata_Entity($this->item, $selectbox_metadata);
		$sb_meta->set_value('tainacan');
		$sb_meta->validate();
		$this->assertEquals($sb_meta->get_value_as_html(), 'tainacan');

		$sb_meta->set_value('php');
		$this->assertEquals($sb_meta->get_value_as_html(), 'php');

		$sb_meta_multi = new Item_Metadata_Entity($this->item, $selectbox_metadata_multiple);
		$sb_meta_multi->set_value(['tainacan', 'wordpress']);
		$sb_meta_multi->validate();
		$this->assertEquals($sb_meta_multi->get_value_as_html(), 'tainacan' . $this->separator . 'wordpress');
	}

	function test_relationship_metadata_html() {
		$referenced_collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			['name' => 'INXS Songs'],
			true
		);
		$mystify = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'Mystify',
				'description' => '"Mystify" is the 9th track of INXS 6th album "Kick".',
				'collection'  => $referenced_collection,
				'status'      => 'publish'
			),
			true
		);
		$disappear = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'Disappear',
				'description' => '"Disappear" is the second single from INXS 7th album "X".It was released in December 1990.',
				'collection'  => $referenced_collection,
				'status'      => 'publish'
			),
			true
		);
		$expected_return  = $this->relationship_expected_return($mystify->get_id(), $mystify->get_title());
		$expected_return2 = $this->relationship_expected_return($disappear->get_id(), $disappear->get_title());

		$relationship_metadata = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Relationship meta',
				'description'	=> 'My desc',
				'collection'    => $this->collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Relationship',
				'status'        => 'publish',
				'metadata_type_options' => [
					'collection_id' => $referenced_collection->get_id(),
					'search' => $referenced_collection->get_core_title_metadatum()->get_id()
				]
			),
			true
		);

		$item_metadata_relationship = new Item_Metadata_Entity($this->item, $relationship_metadata);
		$item_metadata_relationship->validate();
		$this->assertEquals($item_metadata_relationship->get_value_as_html(), '');

		$item_metadata_relationship->set_value($mystify->get_id());
		$item_metadata_relationship->validate();
		$this->assertEquals($item_metadata_relationship->get_value_as_html(), $expected_return);

		$item_metadata_relationship->set_value([$this->collection->get_id()]);
		$item_metadata_relationship->validate();
		$this->assertEquals($item_metadata_relationship->get_value_as_html(), '');

		$relationship_metadata->set_multiple('yes');
		$item_metadata_relationship->set_value([ $mystify->get_id(), $disappear->get_id() ]);
		$this->assertEquals($item_metadata_relationship->get_value_as_html(), "$expected_return" . $this->separator . "$expected_return2");
	}

	function test_taxonomy_metadata_html() {
		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'   => 'My Taxonomy test',
				'collections' => [$this->collection],
				'status' => 'publish'
			),
			true
		);

		$term = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'first term from my tax',
			),
			true
		);

		$term2 = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'Second term from my tax',
			),
			true
		);

		$taxonomy_meta = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'   => 'My tax meta',
				'status' => 'publish',
				'collection' => $this->collection,
				'metadata_type'  => 'Tainacan\Metadata_Types\Taxonomy',
				'metadata_type_options' => [
					'taxonomy_id' => $taxonomy->get_id(),
				]
			),
			true
		);

		$item_taxonomy_metadata = new Item_Metadata_Entity($this->item, $taxonomy_meta);
		$item_taxonomy_metadata->set_value('');
		$item_taxonomy_metadata->validate();
		$this->assertEmpty($item_taxonomy_metadata->get_value_as_html());
		
		$item_taxonomy_metadata->set_value($term);
		$item_taxonomy_metadata->validate();
		$term_id = $term->get_id();
		$link = get_term_link( (int) $term_id );
		$this->assertEquals($item_taxonomy_metadata->get_value_as_html(), "<a data-linkto='term' data-id='{$term_id}' href='{$link}'>first term from my tax</a>");

		$taxonomy_meta->set_multiple('yes');
		$item_taxonomy_metadata->set_value([ $term, $term2 ]);
		$item_taxonomy_metadata->validate();
		$term_id = $term->get_id();
		$term_id2 = $term2->get_id();
		$link = get_term_link( (int) $term_id );
		$link2 = get_term_link( (int) $term_id2 );
		$this->assertEquals($item_taxonomy_metadata->get_value_as_html(), "<a data-linkto='term' data-id='{$term_id}' href='{$link}'>first term from my tax</a><span class=\"multivalue-separator\"> | </span><a data-linkto='term' data-id='{$term_id2}' href='{$link2}'>Second term from my tax</a>");
	}

	function test_compound_metadata_html() {
		$compound_meta = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name' => 'My compound Meta',
				'status'        => 'publish',
				'collection'    => $this->collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Compound',
			),
			true
		);
		$text_meta = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'My Text meta',
				'status'        => 'publish',
				'collection'    => $this->collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'parent'        => $compound_meta->get_id()
			),
			true
		);
		$textarea_meta = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'My Textarea meta!',
				'status'        => 'publish',
				'collection'    => $this->collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Textarea',
				'parent'        => $compound_meta->get_id()
			),
			true
		);
		$item_compound_metadata = new Item_Metadata_Entity($this->item, $compound_meta);
		$item_compound_metadata->set_value(['invalid meta value!']);
		$this->assertEquals($item_compound_metadata->get_value_as_html(), "<div class='tainacan-compound-group'>  </div>");
	}

	private function relationship_expected_return($id, $title) {
		$URL = get_permalink($id);
		
		return "<a data-linkto='item' data-id='$id' href='$URL'>$title</a>";
	}

	function test_multiple_with_cardinality() {
		// Multiple numeric metadata
		$metadatum_numeric_multiple = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Numeric important meta',
				'description'   => 'and its description',
				'collection_id' => $this->collection->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Numeric',
				'status'        => 'publish',
				'multiple'      => 'yes',
				'cardinality'   => 3
			),
			true
		);

		$item_metadata_numeric_mult = new Item_Metadata_Entity($this->item, $metadatum_numeric_multiple);
		$item_metadata_numeric_mult->set_value([10,22,4]);
		$ok = $item_metadata_numeric_mult->validate();
		$this->assertTrue($ok);

		$item_metadata_numeric_mult->set_value([10,22,4,4]);
		$fail = $item_metadata_numeric_mult->validate();
		$this->assertFalse($fail);

		$metadatum_numeric_multiple = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Numeric important meta',
				'description'   => 'and its description',
				'collection_id' => $this->collection->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Numeric',
				'status'        => 'publish',
				'multiple'      => 'yes',
				'cardinality'   => 0
			),
			true
		);

		$item_metadata_numeric_mult = new Item_Metadata_Entity($this->item, $metadatum_numeric_multiple);
		$item_metadata_numeric_mult->set_value([10,22,4]);
		$ok = $item_metadata_numeric_mult->validate();
		$this->assertTrue($ok);

		$item_metadata_numeric_mult->set_value([10,22,4,4]);
		$fail = $item_metadata_numeric_mult->validate();
		$this->assertTrue($fail);
	}
}
