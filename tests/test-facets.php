<?php

namespace Tainacan\Tests;

/**
 * Class TestCollections
 *
 * @package Test_Tainacan
 */

use Tainacan\Entities;

/**
 * Sample test case.
 */
class Facets extends TAINACAN_UnitApiTestCase {

	public $items_ids = [];
	
	/**
	 * 
	 * This tests use sample data in this format 
	 *
	 * Taxonomy 1
	 * + Term for collection 1
	 * +-- Term 1 Child 
	 * + Term for collection 2
	 * +-- Term 2 Child
	 * + Term for All 
	 * +-- Term for All child
	 * + Term for nobody
	 *
	 * Taxonomy 2
	 * + Root
	 * +-- Children (with items)
	 * +-- Children2
	 * +---- GChildren
	 * +---- GChildren2
	 * + Root2
	 * +-- Children (with items)
	 * +-- Children2
	 * +---- GChildren
	 * +---- GChildren2 (with items)
	 * +------ GGChildren (with items)
	 *
	 * Text Metadata in repository level (inherited by two collections)
	 * *** Evey item as has a value of "Value %d" where %d is the item number (1 to 80)
	 * 
	 * Collection 1
	 * * 40 items 
	 * * Taxonomy metadata (Taxonomy 1)
	 * ** items 1 - 10 => Term for collection 1
	 * ** items 11 - 20 => Term 1 Child 
	 * ** items 21 - 30 => Term for All 
	 * ** items 31 - 40 => Term for All child
	 *
	 * * Taxonomy metadata (Taxonomy 2)
	 * ** items 1 - 10 => Root Children
	 * ** items 11 - 20 => Root2 Children
	 * ** items 21 - 30 => Root2 GChildren2
	 * ** items 31 - 40 => Root2 GGChildren
	 * 
	 * * Text Metadata
	 * ** items 1 - 40 => even/odd 
	 * 
	 *
	 * Collection 2
	 * * 40 items
	 * * Taxonomy metadata (Taxonomy 1)
	 * ** items 41 - 50 => Term for All 
	 * ** items 51 - 60 => Term for All child
	 * ** items 61 - 70 => Term for collection 2
	 * ** items 71 - 80 => Term 2 Child 
	 * 
	 * * Relationship Metadata (pointing to collection 1)
	 * ** items 41 - 80 => related to items 1 - 40 in sequence
	 *
	 *
	 * 
	 */
	
	function setUp() : void{
		parent::setUp();
		$collection1 = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'test_col',
				'status' => 'publish'
			),
			true
		);
		$this->collection1 = $collection1;
		
		$collection2 = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'test_col',
				'status' => 'publish'
			),
			true
		);
		$this->collection2 = $collection2;
		
		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'         => 'genero',
				'description'  => 'tipos de musica',
				'allow_insert' => 'yes',
				'status' => 'publish'
			),
			true
		);
		
		$this->taxonomy = $taxonomy;
		
		$taxonomy2 = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'         => 'genero2',
				'description'  => 'tipos de musica2',
				'allow_insert' => 'yes',
				'status' => 'publish'
			),
			true
		);
		
		$this->taxonomy = $taxonomy;
		
		$term_1 = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'Term for collection 1'
			),
			true
		);
		$term_2 = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'Term for collection 2'
			),
			true
		);
		$term_all = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'Term for all'
			),
			true
		);
		$term_1_c = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'Term for collection 1 child',
				'parent' => $term_1->get_id()
			),
			true
		);
		$term_2_c = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'Term for collection 2 child',
				'parent' => $term_2->get_id()
			),
			true
		);
		$term_all_c = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'Term for all child',
				'parent' => $term_all->get_id()
			),
			true
		);
		
		$term_nobody = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'Term for nobody',
			),
			true
		);
		
		$term2_root = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy2->get_db_identifier(),
				'name'     => 'Root'
			),
			true
		);
		$this->term2_root = $term2_root;
		$term2_root2 = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy2->get_db_identifier(),
				'name'     => 'Root2'
			),
			true
		);
		$this->term2_root2 = $term2_root2;
		$term2_root_c1 = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy2->get_db_identifier(),
				'name'     => 'Children',
				'parent' => $term2_root->get_id()
			),
			true
		);
		$term2_root_c2 = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy2->get_db_identifier(),
				'name'     => 'Children2',
				'parent' => $term2_root->get_id()
			),
			true
		);
		$term2_root_gc1 = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy2->get_db_identifier(),
				'name'     => 'GChildren',
				'parent' => $term2_root_c2->get_id()
			),
			true
		);
		$term2_root_gc2 = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy2->get_db_identifier(),
				'name'     => 'GChildren2',
				'parent' => $term2_root_c2->get_id()
			),
			true
		);
		$term2_root2_c1 = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy2->get_db_identifier(),
				'name'     => 'Children',
				'parent' => $term2_root2->get_id()
			),
			true
		);
		$term2_root2_c2 = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy2->get_db_identifier(),
				'name'     => 'Children2',
				'parent' => $term2_root2->get_id()
			),
			true
		);
		$this->term2_root2_c2 = $term2_root2_c2;
		$term2_root2_gc1 = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy2->get_db_identifier(),
				'name'     => 'GChildren',
				'parent' => $term2_root2_c2->get_id()
			),
			true
		);
		$term2_root2_gc2 = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy2->get_db_identifier(),
				'name'     => 'GChildren2',
				'parent' => $term2_root2_c2->get_id()
			),
			true
		);
		$this->term2_root2_gc2 = $term2_root2_gc2;
		$term2_root2_ggc1 = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy2->get_db_identifier(),
				'name'     => 'GGChildren1',
				'parent' => $term2_root2_gc2->get_id()
			),
			true
		);
		
		$meta_1_tax = $this->tainacan_entity_factory->create_entity(
		    'metadatum',
		    array(
			    'name'   => 'category1',
			    'status' => 'publish',
			    'collection' => $collection1,
				'metadata_type'  => 'Tainacan\Metadata_Types\Taxonomy',
				'metadata_type_options' => [
					'allow_new_terms' => 'yes',
					'taxonomy_id' => $taxonomy->get_id()
				],
				'multiple' => 'yes'
		    ),
		    true
	    );
		
		$this->meta_1_tax = $meta_1_tax;
		
		
		$meta_2_tax = $this->tainacan_entity_factory->create_entity(
		    'metadatum',
		    array(
			    'name'   => 'category2',
			    'status' => 'publish',
			    'collection' => $collection2,
				'metadata_type'  => 'Tainacan\Metadata_Types\Taxonomy',
				'metadata_type_options' => [
					'allow_new_terms' => 'yes',
					'taxonomy_id' => $taxonomy->get_id()
				],
				'multiple' => 'yes'
		    ),
		    true
	    );
		
		$this->meta_2_tax = $meta_2_tax;
		
		$meta_3_tax = $this->tainacan_entity_factory->create_entity(
		    'metadatum',
		    array(
			    'name'   => 'test taxonomy',
			    'status' => 'publish',
			    'collection' => $collection1,
				'metadata_type'  => 'Tainacan\Metadata_Types\Taxonomy',
				'metadata_type_options' => [
					'allow_new_terms' => 'yes',
					'taxonomy_id' => $taxonomy2->get_id()
				],
				'multiple' => 'yes'
		    ),
		    true
	    );
		
		$this->meta_3_tax = $meta_3_tax;
		
		$metadatum_text = $this->tainacan_entity_factory->create_entity(
		    'metadatum',
		    array(
			    'name'   => 'text',
			    'status' => 'publish',
			    'collection' => $collection1,
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
		    ),
		    true
		);
		
		$this->metadatum_text = $metadatum_text;
		
		$metadatum_repo = $this->tainacan_entity_factory->create_entity(
		    'metadatum',
		    array(
			    'name'   => 'repo',
			    'status' => 'publish',
			    'collection_id' => 'default',
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
		    ),
		    true
		);
		
		$this->metadatum_repo = $metadatum_repo;
		
		$meta_relationship = $this->tainacan_entity_factory->create_entity(
		    'metadatum',
		    array(
			    'name'   => 'relationship',
			    'status' => 'publish',
			    'collection' => $collection2,
				'metadata_type'  => 'Tainacan\Metadata_Types\Relationship',
				'metadata_type_options' => [
					'allow_new_terms' => 'yes',
					'collection_id' => $collection1->get_id(),
					'search' => ''
				]
		    ),
		    true
	    );
		
		$this->meta_relationship = $meta_relationship;


		for ($i = 1; $i<=80; $i++) {
			
			$title = 'testeItem ' . str_pad($i, 2, "0", STR_PAD_LEFT); 
			
			$col = $i <= 40 ? $collection1 : $collection2;
			
			$item = $this->tainacan_entity_factory->create_entity(
				'item',
				array(
					'title'      => $title,
					'collection' => $col,
					'status' => 'publish'
				),
				true
			);
			
			$this->items_ids[] = $item->get_id();
			
			$this->tainacan_item_metadata_factory->create_item_metadata($item, $metadatum_repo, 'Value ' . $i);
			
			if ($i <= 40) {
				$this->tainacan_item_metadata_factory->create_item_metadata($item, $metadatum_text, $i % 2 == 0 ? 'even' : 'odd');
			} else {
				$this->tainacan_item_metadata_factory->create_item_metadata($item, $meta_relationship, $this->items_ids[$i - 41]);
			}
			
			if ($i <= 10) {
				$this->tainacan_item_metadata_factory->create_item_metadata($item, $meta_1_tax, [$term_1->get_id()]);
			} elseif($i <= 20) {
				$this->tainacan_item_metadata_factory->create_item_metadata($item, $meta_1_tax, [$term_1_c->get_id()]);
			} elseif($i <= 30) {
				$this->tainacan_item_metadata_factory->create_item_metadata($item, $meta_1_tax, [$term_all->get_id()]);
			} elseif($i <= 40) {
				$this->tainacan_item_metadata_factory->create_item_metadata($item, $meta_1_tax, [$term_all_c->get_id()]);
			} elseif($i <= 50) {
				$this->tainacan_item_metadata_factory->create_item_metadata($item, $meta_2_tax, [$term_all->get_id()]);
			} elseif($i <= 60) {
				$this->tainacan_item_metadata_factory->create_item_metadata($item, $meta_2_tax, [$term_all_c->get_id()]);
			} elseif($i <= 70) {
				$this->tainacan_item_metadata_factory->create_item_metadata($item, $meta_2_tax, [$term_2->get_id()]);
			} elseif($i <= 80) {
				$this->tainacan_item_metadata_factory->create_item_metadata($item, $meta_2_tax, [$term_2_c->get_id()]);
			}
			
			// hierarchical taxonomy 
			if ($i <= 10) {
				$this->tainacan_item_metadata_factory->create_item_metadata($item, $meta_3_tax, [$term2_root_c1->get_id()]);
			} elseif($i <= 20) {
				$this->tainacan_item_metadata_factory->create_item_metadata($item, $meta_3_tax, [$term2_root2_c1->get_id()]);
			} elseif($i <= 30) {
				$this->tainacan_item_metadata_factory->create_item_metadata($item, $meta_3_tax, [$term2_root2_gc2->get_id()]);
			} elseif($i <= 40) {
				$this->tainacan_item_metadata_factory->create_item_metadata($item, $meta_3_tax, [$term2_root2_ggc1->get_id()]);
			} 
		}
		
		$this->repository = \Tainacan\Repositories\Metadata::get_instance();

		
	}
	
	// function test_setup() {
	// 	$this->assertEquals(80, sizeof($this->items_ids));
	// }
	
	/**
	* get the values from the method response (useful for refactoring)
	*/
	private function get_values($response) {
		return $response['values'];
	}
	
	function test_defaults_values() {
		
		
		
		$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id() );
		
		//$items = \Tainacan\Repositories\Items::get_instance()->fetch( [], null );
		
		// var_dump($items->request);
		// var_dump($items->found_posts);
		
		//var_dump($values);
		// 
		// $metas = ($items[0]->get_metadata());
		// 
		// foreach($metas as $m) {
		// 	var_dump( $m->get_metadatum()->get_id() );
		// 	var_dump( $m->get_metadatum()->get_name() );
		// 	var_dump( $m->get_value() );
		// }
		// 
		// $metas = ($items[39]->get_metadata());
		// 
		// foreach($metas as $m) {
		// 	var_dump( $m->get_metadatum()->get_id() );
		// 	var_dump( $m->get_metadatum()->get_name() );
		// 	var_dump( $m->get_value() );
		// }
		// 
		// var_dump($this->metadatum_repo->get_id());
		// 
		$values = $this->get_values($values);
		
		$this->assertEquals( 80, sizeof($values) );
		
		// test defaults with filter 
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_1_tax->get_id(), [
			'items_filter' => [
				'meta_query' => [
					[
						'key' => $this->metadatum_repo->get_id(),
						'value' => ['Value 1', 'Value 10', 'Value 20', 'Value 30', 'Value 40', 'Value 50', 'Value 60', 'Value 70', 'Value 80']
					]
				]
			]
		]);
		$values = $this->get_values($values);
		$this->assertEquals( 3, sizeof($values) );

		// test defaults 1 collection with filter
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_1_tax->get_id(), [
			'collection_id' => $this->collection1->get_id(),
			'items_filter' => [
				'meta_query' => [
					[
						'key' => $this->metadatum_repo->get_id(),
						'value' => ['Value 1', 'Value 10', 'Value 20', 'Value 30', 'Value 40', 'Value 50', 'Value 60', 'Value 70', 'Value 80']
					]
				]
			]
		]);
		$values = $this->get_values($values);
		$this->assertEquals( 2, sizeof($values) );
		
		// test defaults 1 collection 
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_1_tax->get_id(), [
			'collection_id' => $this->collection1->get_id()
		]);
		$values = $this->get_values($values);
		$this->assertEquals( 2, sizeof($values) );
		
		// test default text metadata 
		$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_text->get_id());
		$values = $this->get_values($values);
		$this->assertEquals( 2, sizeof($values) );

		// test default relationship 
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_relationship->get_id());
		$values = $this->get_values($values);
		$this->assertEquals( 40, sizeof($values) );

		// test default metadatum repo 
		$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id());
		$values = $this->get_values($values);
		$this->assertEquals( 80, sizeof($values) );

		// test defaults 1 collection with filter
		$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), [
			'collection_id' => $this->collection1->get_id(),
			'items_filter' => [
				'meta_query' => [
					[
						'key' => $this->metadatum_text->get_id(),
						'value' => 'odd'
					]
				]
			]
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 20, sizeof($values) );

		// test default text metadata with filter 
		$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_text->get_id(), [
			'count_items' => true,
			'items_filter' => [
				'meta_query' => [
					[
						'key' => $this->metadatum_repo->get_id(),
						'value' => ['Value 2', 'Value 4', 'Value 6', 'Value 8', 'Value 1', 'Value 3', 'Value 80', 'Value 78', 'Value 79']
					]
				]
			]
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 2, sizeof($values) );
		$this->assertEquals( 4, $values[0]['total_items']);
		$this->assertEquals( 2, $values[1]['total_items']);

		$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_text->get_id(), [
			'count_items' => true,
			'items_filter' => [
				'tax_query' => [
					[
						'taxonomy'  => $this->taxonomy->get_db_identifier(),
						'field' 		=> 'name',
						'terms'     => 'Term for collection 1'
					]
				]
			]
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 2, sizeof($values) );
		$this->assertEquals(10, $values[0]['total_items']);
		$this->assertEquals(10, $values[1]['total_items']);

		$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_text->get_id(), [
			'count_items' => true,
			'items_filter' => [
				'tax_query' => [
					[
						'taxonomy'  => $this->taxonomy->get_db_identifier(),
						'field' 		=> 'name',
						'terms'     => 'Term for collection 1 child'
					]
				]
			]
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 2, sizeof($values) );
		$this->assertEquals(5, $values[0]['total_items']);
		$this->assertEquals(5, $values[1]['total_items']);
		
		// test default taxonomy with filter
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_2_tax->get_id(),[
			//'collection_id' => $this->collection2->get_id(),
			'items_filter' => [
				'meta_query' => [
					[
						'key' => $this->meta_relationship->get_id(),
						'value' => [$this->items_ids[1], $this->items_ids[10], $this->items_ids[20], $this->items_ids[30], $this->items_ids[40]]
					]
				]
			]
		]);
		$values = $this->get_values($values);
		$this->assertEquals( 2, sizeof($values) );
		
		// test default relationship with filter
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_relationship->get_id(), [
			//'collection_id' => $this->collection2->get_id(),
			'items_filter' => [
				'tax_query' => [
					[
						'taxonomy'  => $this->taxonomy->get_db_identifier(),
						'field' 		=> 'name',
						'terms'     => ['Term for collection 2','Term for collection 2 child', 'Term for all child']
					]
				]
			]
		]);
		$values = $this->get_values($values);
		$this->assertEquals( 30, sizeof($values) );

		$values = $this->repository->fetch_all_metadatum_values( $this->meta_relationship->get_id(), [
			//'collection_id' => $this->collection2->get_id(),
			'items_filter' => [
				'tax_query' => [
					[
						'taxonomy'  => $this->taxonomy->get_db_identifier(),
						'field' 		=> 'name',
						'terms'     => ['Term for collection 2','Term for collection 2 child', 'Term for all child']
					]
				],
				'meta_query' => [
					[
						'key' => $this->metadatum_repo->get_id(),
						'value' => ['Value 80', 'Value 75', 'Value 70', 'Value 65', 'Value 60','Value 55','Value 50','Value 45','Value 40']
					]
				]
			]
		]);
		$values = $this->get_values($values);
		$this->assertEquals( 6, sizeof($values) );
		
		// test defaults 1 collection without filter
		// test default text metadata without filter 
		$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_text->get_id(), [
			'collection_id' => $this->collection1->get_id(),
			'items_filter' => false
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 2, sizeof($values) );
		
		
		// test default relationship without filter
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_relationship->get_id(), [
			'collection_id' => $this->collection2->get_id(),
			'items_filter' => false
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 40, sizeof($values) );
		
		// test search
		$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), [
			'search' => '23'
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 1, sizeof($values) );
		$this->assertEquals( 'Value 23', $values[0]['value']);
		
		$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), [
			'search' => '2'
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 17, sizeof($values) ); // 2, 12, 20, 21, 22, 23 ... 32, 42...
		
		// test search relationship 
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_relationship->get_id(), [
			'collection_id' => $this->collection2->get_id(),
			'search' => '23'
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 1, sizeof($values) );
		$this->assertEquals( 'testeItem 23', $values[0]['label']);
		
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_relationship->get_id(), [
			'collection_id' => $this->collection2->get_id(),
			'search' => '66'
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 0, sizeof($values) );
		
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_relationship->get_id(), [
			'collection_id' => $this->collection2->get_id(),
			'search' => '2'
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 13, sizeof($values) ); // 2, 12, 20, 21, 22, 23 ... 32
		
		// test search with filter
		$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), [
			'search' => '2',
			'items_filter' => [
				'tax_query' => [
					[
						'taxonomy' => $this->taxonomy->get_db_identifier(),
						'field' => 'name',
						'terms' => ['Term for all child', 'Term for collection 1 child', 'Term for collection 2 child']
					]
				]
			]
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 5, sizeof($values) ); // 12, 20, 32, 52, 72
		$valuesParsed = array_map(function($el) {
			return $el['label'];
		}, $values);
		$this->assertContains( 'Value 12', $valuesParsed); 
		$this->assertContains( 'Value 20', $valuesParsed); 
		$this->assertContains( 'Value 32', $valuesParsed); 
		$this->assertContains( 'Value 52', $valuesParsed); 
		$this->assertContains( 'Value 72', $valuesParsed); 
		
		// test search relationship  with filter
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_relationship->get_id(), [
			'search' => '2',
			'items_filter' => [
				'tax_query' => [
					[
						'taxonomy' => $this->taxonomy->get_db_identifier(),
						'field' => 'name',
						'terms' => ['Term for all child', 'Term for collection 2 child']
					]
				]
			]
		] );
		$values = $this->get_values($values);
		// items in the range of 51-60 and 71-80 have the queried terms and are related to items in the firts collection with the number -40
		$this->assertEquals( 3, sizeof($values) ); // 12, 20, 32
		$valuesParsed = array_map(function($el) {
			return $el['label'];
		}, $values);
		$this->assertContains( 'testeItem 12', $valuesParsed); 
		$this->assertContains( 'testeItem 20', $valuesParsed); 
		$this->assertContains( 'testeItem 32', $valuesParsed);
		
		// test search without filter
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_relationship->get_id(), [
			'search' => '2',
			'items_filter' => false
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 13, sizeof($values) ); // 2,12,20-29,32

		$values = $this->repository->fetch_all_metadatum_values( $this->meta_2_tax->get_id(), [
			'count_items' => true,
			'search' => 'child',
			'items_filter' => false,
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 3, sizeof($values) );

		$valuesParsed = array_map(function($el) {
			//$this->assertEquals( 10, $el['total_items'] );
			$this->assertContains($el['total_items'], [10,20]);
			return $el['label'];
		}, $values);

		$this->assertContains( 'Term for collection 2 child', $valuesParsed);
		$this->assertContains( 'Term for collection 1 child', $valuesParsed);
		$this->assertContains( 'Term for all child', $valuesParsed);
		
		// test search relationship  without filter
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_relationship->get_id(), [
			'search' => 'testeItem 1',
			'items_filter' => false
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 10, sizeof($values) );
		
		// test offset normal
		$values_p1 = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), [
			'number' => 10,
			'offset' => 0,
			'items_filter' => false
		] );
		$values_p1 = $this->get_values($values_p1);
		$values_p2 = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), [
			'number' => 10,
			'offset' => 10,
			'items_filter' => false
		] );
		$values_p2 = $this->get_values($values_p2);
		$values_p3 = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), [
			'number' => 10,
			'offset' => 20,
			'items_filter' => false
		] );
		$values_p3 = $this->get_values($values_p3);
		
		$this->assertEquals($values_p1[9]['label'], 'Value 18');
		$this->assertEquals($values_p2[9]['label'], 'Value 27');
		$this->assertEquals($values_p3[9]['label'], 'Value 36');
		
		// test include normal
		$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), [
			'include' => ['Value 1','Value 2','Value 55','Value 77'],
			'number' => 10,
			'offset' => 0,
			'items_filter' => [
				'meta_query' => [
					[
						'key' => $this->metadatum_text->get_id(),
						'value' => ['even']
					]
				]
			]
		] );
		$values = $this->get_values($values);
		$valuesParsed = array_map(function($el) {
			return $el['label'];
		}, $values);
		$this->assertContains( 'Value 1', $valuesParsed);
		$this->assertContains( 'Value 2', $valuesParsed);
		$this->assertContains( 'Value 55', $valuesParsed);
		$this->assertContains( 'Value 77', $valuesParsed);
		
		// test count items normal
		
		// test default taxonomy
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id());
		$values = $this->get_values($values);
		$this->assertEquals(2, sizeof($values));
		
		// test default taxonomy without filter
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), [
			'items_filter' => false
		]);
		$values = $this->get_values($values);
		$this->assertEquals(2, sizeof($values));

		//test search taxonomy
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), [
			'items_filter' => false,
			'search' => 't2',
		]);
		$values = $this->get_values($values);
		$this->assertEquals(1, sizeof($values));

		$values = $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), [
			'items_filter' => false,
			'search' => 'Children',
		]);
		$values = $this->get_values($values);
		$this->assertEquals(9, sizeof($values));

		$values = $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), [
			'items_filter' => false,
			'search' => 'GGC',
		]);
		$values = $this->get_values($values);
		$this->assertEquals(1, sizeof($values));

		// test search taxonomy  with filter
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), [
			'count_items' => true,
			'search' => 'GGC',
			'items_filter' => [
				'meta_query' => [
					[
						'key' => $this->metadatum_text->get_id(),
						'value' => ['even']
					]
				]
			]
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 1, sizeof($values) );
		$this->assertEquals( 5, $values[0]['total_items']);

		// test offset taxonomy 
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), [
			'items_filter' => false,
			'search' => 'Children',
			'number' => 9,
			'offset' => 0
		]);
		$values = $this->get_values($values);
		$this->assertEquals(9, sizeof($values));

		$values_p1 = $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), [
			'items_filter' => false,
			'search' => 'Children',
			'number' => 3,
			'offset' => 0
		]);
		$values_p1 = $this->get_values($values_p1);
		$this->assertEquals(3, sizeof($values_p1));

		$values_p2 = $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), [
			'items_filter' => false,
			'search' => 'Children',
			'number' => 3,
			'offset' => 3
		]);
		$values_p2 = $this->get_values($values_p2);
		$this->assertEquals(3, sizeof($values_p2));

		$values_p3 = $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), [
			'items_filter' => false,
			'search' => 'Children',
			'number' => 3,
			'offset' => 6
		]);
		$values_p3 = $this->get_values($values_p3);
		$this->assertEquals(3, sizeof($values_p3));

		$this->assertEquals($values[0]['label'], $values_p1[0]['label']);
		$this->assertEquals($values[3]['label'], $values_p2[0]['label']);
		$this->assertEquals($values[6]['label'], $values_p3[0]['label']);
		
		// test include taxonomy 
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), [
			'count_items' => true,
			'include' => [$this->term2_root2_gc2->get_id(), $this->term2_root2_c2->get_id()], //['18','16'],
			'search' => 'GGC',
			'items_filter' => [
				'meta_query' => [
					[
						'key' => $this->metadatum_text->get_id(),
						'value' => ['even']
					]
				]
			]
		] );
		$values = $this->get_values($values);
		$this->assertEquals(2, sizeof($values));
		
		// test parent 
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), [
			'count_items' => true,
			'parent_id' => $this->term2_root2_c2->get_id()
		] );
		$values = $this->get_values($values);
		$this->assertEquals(1, sizeof($values));
		$this->assertEquals($values[0]['value'], $this->term2_root2_gc2->get_id());
		
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), [
			'count_items' => true,
			'items_filter' => false,
			'parent' => $this->term2_root2_c2->get_id()
		] );
		$values = $this->get_values($values);
		$this->assertEquals(2, sizeof($values));
		
		

		// test search taxonomy  without filter
		// test count items taxonomy 
		
		
	}
	
	/**
	 * meta_query with a root 'relation' key (sent by the admin advanced search) must not
	 * break fetch_all_metadatum_values (PHP 8 TypeError on string offset).
	 */
	function test_fetch_all_metadatum_values_meta_query_with_relation() {

		// relation + one clause on another metadatum: same result as without relation
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_1_tax->get_id(), [
			'items_filter' => [
				'meta_query' => [
					'relation' => 'AND',
					[
						'key' => $this->metadatum_repo->get_id(),
						'value' => ['Value 1', 'Value 10', 'Value 20', 'Value 30', 'Value 40', 'Value 50', 'Value 60', 'Value 70', 'Value 80']
					]
				]
			]
		]);
		$values = $this->get_values($values);
		$this->assertEquals( 3, sizeof($values) );

		// relation OR + two clauses on other metadata
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_1_tax->get_id(), [
			'collection_id' => $this->collection1->get_id(),
			'items_filter' => [
				'meta_query' => [
					'relation' => 'OR',
					[
						'key' => $this->metadatum_repo->get_id(),
						'value' => ['Value 1', 'Value 10']
					],
					[
						'key' => $this->metadatum_text->get_id(),
						'value' => 'odd'
					]
				]
			]
		]);
		$values = $this->get_values($values);
		$this->assertEquals( 2, sizeof($values) );

		// relation AND + clause on the metadatum itself: the clause is dropped, nothing else is filtered
		$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), [
			'items_filter' => [
				'meta_query' => [
					'relation' => 'AND',
					[
						'key' => $this->metadatum_repo->get_id(),
						'value' => 'Value 1'
					]
				]
			]
		]);
		$values = $this->get_values($values);
		$this->assertEquals( 80, sizeof($values) );

		// relation OR + only clauses on the metadatum itself: dropped as under AND, nothing else is filtered
		$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), [
			'items_filter' => [
				'meta_query' => [
					'relation' => 'OR',
					[
						'key' => $this->metadatum_repo->get_id(),
						'value' => 'Value 1'
					],
					[
						'key' => $this->metadatum_repo->get_id(),
						'value' => 'Value 2'
					]
				]
			]
		]);
		$values = $this->get_values($values);
		$this->assertEquals( 80, sizeof($values) );

		// relation OR + clause on the metadatum itself and on another metadatum: the clause is kept (dropping a disjunct would narrow the set)
		$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), [
			'items_filter' => [
				'meta_query' => [
					'relation' => 'OR',
					[
						'key' => $this->metadatum_repo->get_id(),
						'value' => ['Value 1', 'Value 2']
					],
					[
						'key' => $this->metadatum_text->get_id(),
						'value' => 'odd'
					]
				]
			]
		]);
		$values = $this->get_values($values);
		// odd items of collection 1 (20) + 'Value 2' (even)
		$this->assertEquals( 21, sizeof($values) );
	}

	/**
	 * tax_query with a root 'relation' key must not break fetch_all_metadatum_values.
	 */
	function test_fetch_all_metadatum_values_tax_query_with_relation() {

		// relation + one clause on a taxonomy other than the facet's one
		$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_text->get_id(), [
			'count_items' => true,
			'items_filter' => [
				'tax_query' => [
					'relation' => 'AND',
					[
						'taxonomy'  => $this->taxonomy->get_db_identifier(),
						'field'     => 'name',
						'terms'     => 'Term for collection 1 child'
					]
				]
			]
		] );
		$values = $this->get_values($values);
		$this->assertEquals( 2, sizeof($values) );
		$this->assertEquals(5, $values[0]['total_items']);
		$this->assertEquals(5, $values[1]['total_items']);

		// relation AND + clause on the facet's own taxonomy: the clause is dropped, result equals the unfiltered one
		$unfiltered = $this->get_values( $this->repository->fetch_all_metadatum_values( $this->meta_1_tax->get_id(), [
			'collection_id' => $this->collection1->get_id(),
		] ) );
		$this->assertEquals( 2, sizeof($unfiltered) );
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_1_tax->get_id(), [
			'collection_id' => $this->collection1->get_id(),
			'items_filter' => [
				'tax_query' => [
					'relation' => 'AND',
					[
						'taxonomy'  => $this->taxonomy->get_db_identifier(),
						'field'     => 'name',
						'terms'     => 'Term for collection 1 child'
					]
				]
			]
		] );
		$values = $this->get_values($values);
		$this->assertEquals( sizeof($unfiltered), sizeof($values) );

		// relation OR + only the facet's own clause: one clause matches the same items under OR, AND
		// or no relation, so it is dropped as under AND and the list (with counts) equals the unfiltered one
		$unfiltered_counted = $this->get_values( $this->repository->fetch_all_metadatum_values( $this->meta_1_tax->get_id(), [
			'collection_id' => $this->collection1->get_id(),
			'count_items' => true,
		] ) );
		$this->assertEquals( 2, sizeof($unfiltered_counted) );
		$values = $this->repository->fetch_all_metadatum_values( $this->meta_1_tax->get_id(), [
			'collection_id' => $this->collection1->get_id(),
			'count_items' => true,
			'items_filter' => [
				'tax_query' => [
					'relation' => 'OR',
					[
						'taxonomy'  => $this->taxonomy->get_db_identifier(),
						'field'     => 'name',
						'terms'     => 'Term for collection 1 child'
					]
				]
			]
		] );
		$values = $this->get_values($values);
		$this->assertEquals( $unfiltered_counted, $values );
	}

	/**
	 * The facets REST endpoint must answer 200 when the current query carries
	 * metaquery[relation] with two or more clauses (admin advanced search).
	 */
	function test_facets_endpoint_meta_query_with_relation() {

		$term = get_term_by('name', 'Term for collection 1', $this->taxonomy->get_db_identifier());

		// taxonomy facet: taxquery on its own taxonomy (with relation) goes through the getSelected branch
		$request = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $this->collection1->get_id() . '/facets/' . $this->meta_1_tax->get_id());
		$request->set_query_params([
			'getSelected' => 1,
			'current_query' => [
				'metaquery' => [
					'relation' => 'AND',
					[
						'key' => $this->metadatum_repo->get_id(),
						'value' => ['Value 1', 'Value 10'],
						'compare' => 'IN'
					],
					[
						'key' => $this->metadatum_text->get_id(),
						'value' => 'odd',
						'compare' => '='
					]
				],
				'taxquery' => [
					'relation' => 'AND',
					[
						'taxonomy' => $this->taxonomy->get_db_identifier(),
						'terms'    => [ $term->term_id ]
					]
				]
			]
		]);
		$response = $this->server->dispatch($request);
		$this->assertEquals( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$data = $response->get_data();
		$this->assertArrayHasKey( 'values', $data );
		// item 1 only (Value 1 AND odd) => root term "Term for collection 1"
		$this->assertEquals( 1, sizeof($data['values']) );
		$this->assertEquals( $term->term_id, $data['values'][0]['value'] );
		$this->assertEquals( 1, $data['values'][0]['total_items'] );

		// text facet: the metaquery branch of getSelected runs over the 'relation' entry, and the
		// taxquery (Term for collection 1 child = items 11-20) really narrows the result
		$request = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $this->collection1->get_id() . '/facets/' . $this->metadatum_text->get_id());
		$request->set_query_params([
			'getSelected' => 1,
			'current_query' => [
				'metaquery' => [
					'relation' => 'OR',
					[
						'key' => $this->metadatum_repo->get_id(),
						'value' => ['Value 1', 'Value 10'],
						'compare' => 'IN'
					],
					[
						'key' => $this->metadatum_text->get_id(),
						'value' => 'odd',
						'compare' => '='
					]
				],
				'taxquery' => [
					'relation' => 'AND',
					[
						'taxonomy'  => $this->taxonomy->get_db_identifier(),
						'metadatum' => 'name',
						'terms'     => 'Term for collection 1 child'
					]
				]
			]
		]);
		$response = $this->server->dispatch($request);
		$this->assertEquals( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$data = $response->get_data();
		// items 11-20 AND (Value 1 OR Value 10 OR odd) => items 11, 13, 15, 17, 19 => only "odd"
		$this->assertEquals( 1, sizeof($data['values']) );
		$this->assertEquals( 'odd', $data['values'][0]['value'] );
		$this->assertEquals( 5, $data['values'][0]['total_items'] );
	}

	/**
	 * taxquery[relation]=OR sent to the REST API must reach WP_Query: two clauses whose
	 * OR yields more items than their AND.
	 */
	function test_items_endpoint_tax_query_relation_or_is_preserved() {

		$base_query = [
			'perpage' => 1,
			'taxquery' => [
				[
					'taxonomy'  => $this->taxonomy->get_db_identifier(),
					'metadatum' => 'name',
					'terms'     => 'Term for collection 1'
				],
				[
					'taxonomy'  => $this->taxonomy->get_db_identifier(),
					'metadatum' => 'name',
					'terms'     => 'Term for all'
				]
			]
		];

		// AND (default): no item has both terms
		$request = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $this->collection1->get_id() . '/items');
		$request->set_query_params( array_merge( $base_query, [ 'taxquery' => array_merge( $base_query['taxquery'], [ 'relation' => 'AND' ] ) ] ) );
		$response = $this->server->dispatch($request);
		$this->assertEquals( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$this->assertEquals( 0, (int) $response->get_headers()['X-WP-Total'] );

		// OR: items 1-20 (Term for collection 1 and its child) + items 21-40 (Term for all and its child)
		$request = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $this->collection1->get_id() . '/items');
		$request->set_query_params( array_merge( $base_query, [ 'taxquery' => array_merge( $base_query['taxquery'], [ 'relation' => 'OR' ] ) ] ) );
		$response = $this->server->dispatch($request);
		$this->assertEquals( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$this->assertEquals( 40, (int) $response->get_headers()['X-WP-Total'] );
	}

	/**
	 * getSelected must select the values of every clause on the facet's metadatum (two clauses
	 * joined by OR), and a scalar meta value must be selected too. number=1 keeps the selected
	 * values out of the first page, so they are only listed if the include path runs.
	 */
	function test_facets_endpoint_get_selected_unions_clauses_and_accepts_scalars() {
		$route = $this->namespace . '/collection/' . $this->collection1->get_id() . '/facets/';

		// meta facet: one scalar and one array value, on two OR clauses of the same metadatum.
		// Unselected, the first page (ordered by value) is only "Value 1".
		$request = new \WP_REST_Request( 'GET', $route . $this->metadatum_repo->get_id() );
		$request->set_query_params( [
			'getSelected'   => 1,
			'offset'        => 0,
			'number'        => 1,
			'current_query' => [
				'metaquery' => [
					'relation' => 'OR',
					[
						'key'     => $this->metadatum_repo->get_id(),
						'value'   => 'Value 5',
						'compare' => '='
					],
					[
						'key'     => $this->metadatum_repo->get_id(),
						'value'   => [ 'Value 7' ],
						'compare' => 'IN'
					]
				]
			]
		] );
		$response = $this->server->dispatch( $request );
		$this->assertEquals( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$listed = array_column( $response->get_data()['values'], 'value' );
		sort( $listed );
		$this->assertEquals( [ 'Value 5', 'Value 7' ], $listed );

		// text facet with a single scalar value: unselected, the first page is only "even"
		$request = new \WP_REST_Request( 'GET', $route . $this->metadatum_text->get_id() );
		$request->set_query_params( [
			'getSelected'   => 1,
			'offset'        => 0,
			'number'        => 1,
			'current_query' => [
				'metaquery' => [
					[
						'key'     => $this->metadatum_text->get_id(),
						'value'   => 'odd',
						'compare' => '='
					]
				]
			]
		] );
		$response = $this->server->dispatch( $request );
		$this->assertEquals( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$this->assertEquals( [ 'odd' ], array_column( $response->get_data()['values'], 'value' ) );

		// taxonomy facet: two OR clauses on the same taxonomy, one root term each.
		// Unselected, the first page (ordered by name) is only "Term for all".
		$term_c1  = get_term_by( 'name', 'Term for collection 1', $this->taxonomy->get_db_identifier() );
		$term_all = get_term_by( 'name', 'Term for all', $this->taxonomy->get_db_identifier() );
		$request = new \WP_REST_Request( 'GET', $route . $this->meta_1_tax->get_id() );
		$request->set_query_params( [
			'getSelected'   => 1,
			'offset'        => 0,
			'number'        => 1,
			'current_query' => [
				'taxquery' => [
					'relation' => 'OR',
					[
						'taxonomy' => $this->taxonomy->get_db_identifier(),
						'terms'    => [ $term_all->term_id ]
					],
					[
						'taxonomy' => $this->taxonomy->get_db_identifier(),
						'terms'    => $term_c1->term_id
					]
				]
			]
		] );
		$response = $this->server->dispatch( $request );
		$this->assertEquals( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$listed = array_map( 'intval', array_column( $response->get_data()['values'], 'value' ) );
		sort( $listed );
		$expected = [ (int) $term_all->term_id, (int) $term_c1->term_id ];
		sort( $expected );
		$this->assertEquals( $expected, $listed );
	}

	/**
	 * add_support_to_tax_query_like() rebuilds the tax_query: the LIKE / NOT LIKE clauses must
	 * keep working, and the root relation must survive the rebuild.
	 */
	function test_facets_endpoint_get_selected_ignores_clauses_that_do_not_pick_values() {
		$list = function ( $metadatum, $current_query ) {
			$request = new \WP_REST_Request( 'GET', $this->namespace . '/collection/' . $this->collection1->get_id() . '/facets/' . $metadatum->get_id() );
			$request->set_query_params( [
				'getSelected'   => 1,
				'offset'        => 0,
				'number'        => 1,
				'current_query' => $current_query
			] );
			$response = $this->server->dispatch( $request );
			$this->assertEquals( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
			return array_map( 'strval', array_column( $response->get_data()['values'], 'value' ) );
		};

		// The clauses on the facet itself are removed from its own query, so the list must be
		// the one with no query at all, with no extra option and the same first page.
		$unfiltered = $list( $this->metadatum_repo, [] );
		$this->assertEquals( [ 'Value 1' ], $unfiltered );
		foreach ( [ 'LIKE', 'like', 'NOT LIKE', '!=', '>', '<' ] as $compare ) {
			$this->assertEquals( $unfiltered, $list( $this->metadatum_repo, [
				'metaquery' => [
					[
						'key'     => $this->metadatum_repo->get_id(),
						'value'   => 'Value 5',
						'compare' => $compare
					]
				]
			] ), "compare $compare" );
		}

		// Only the clause that picks a value is listed when both kinds are in the query
		$this->assertEquals( [ 'Value 7' ], $list( $this->metadatum_repo, [
			'metaquery' => [
				'relation' => 'OR',
				[
					'key'     => $this->metadatum_repo->get_id(),
					'value'   => 'Value 5',
					'compare' => 'LIKE'
				],
				[
					'key'     => $this->metadatum_repo->get_id(),
					'value'   => [ 'Value 7' ],
					'compare' => 'IN'
				]
			]
		] ) );

		// A numeric text in a taxonomy LIKE is not a term id, even when a term has that id
		$taxonomy = $this->taxonomy->get_db_identifier();
		$term_all = get_term_by( 'name', 'Term for all', $taxonomy );
		$term_c1  = get_term_by( 'name', 'Term for collection 1', $taxonomy );
		$this->assertEquals( [ (string) $term_all->term_id ], $list( $this->meta_1_tax, [] ) );
		foreach ( [ [ 'operator' => 'LIKE' ], [ 'operator' => 'NOT LIKE' ], [ 'operator' => 'LIKE', 'compare' => 'IN' ], [ 'compare' => 'LIKE' ] ] as $comparator ) {
			$this->assertEquals( [ (string) $term_all->term_id ], $list( $this->meta_1_tax, [
				'taxquery' => [
					array_merge( [
						'taxonomy' => $taxonomy,
						'terms'    => (string) $term_c1->term_id
					], $comparator )
				]
			] ), wp_json_encode( $comparator ) );
		}

		// The checkbox filters store compare=IN and no operator: still a selection
		$this->assertEquals( [ (string) $term_c1->term_id ], $list( $this->meta_1_tax, [
			'taxquery' => [
				[
					'taxonomy' => $taxonomy,
					'terms'    => [ $term_c1->term_id ],
					'compare'  => 'IN'
				]
			]
		] ) );
	}

	function test_items_endpoint_tax_query_like_with_relation() {
		$taxonomy = $this->taxonomy->get_db_identifier();
		$route    = $this->namespace . '/collection/' . $this->collection1->get_id() . '/items';

		// LIKE "collection 1" (Term for collection 1 and its child: items 1-20) OR Term for all (with child: items 21-40)
		$request = new \WP_REST_Request( 'GET', $route );
		$request->set_query_params( [
			'perpage'  => 1,
			'taxquery' => [
				'relation' => 'OR',
				[
					'taxonomy' => $taxonomy,
					'terms'    => 'collection 1',
					'operator' => 'LIKE'
				],
				[
					'taxonomy'  => $taxonomy,
					'metadatum' => 'name',
					'terms'     => 'Term for all'
				]
			]
		] );
		$response = $this->server->dispatch( $request );
		$this->assertEquals( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$this->assertEquals( 40, (int) $response->get_headers()['X-WP-Total'] );

		// same clauses with AND: no item has both
		$params = $request->get_query_params();
		$params['taxquery']['relation'] = 'AND';
		$request->set_query_params( $params );
		$response = $this->server->dispatch( $request );
		$this->assertEquals( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$this->assertEquals( 0, (int) $response->get_headers()['X-WP-Total'] );

		// NOT LIKE "child" (drops items 11-20 and 31-40) AND Term for collection 1 (with child: items 1-20) => items 1-10
		$request = new \WP_REST_Request( 'GET', $route );
		$request->set_query_params( [
			'perpage'  => 1,
			'taxquery' => [
				'relation' => 'AND',
				[
					'taxonomy' => $taxonomy,
					'terms'    => 'child',
					'operator' => 'NOT LIKE'
				],
				[
					'taxonomy'  => $taxonomy,
					'metadatum' => 'name',
					'terms'     => 'Term for collection 1'
				]
			]
		] );
		$response = $this->server->dispatch( $request );
		$this->assertEquals( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$this->assertEquals( 10, (int) $response->get_headers()['X-WP-Total'] );
	}

	/**
	 * add_support_to_tax_query_like() must skip a clause that is not an array instead of reading keys from it.
	 */
	function test_add_support_to_tax_query_like_skips_non_array_clauses() {
		$controller = new \Tainacan\API\EndPoints\REST_Items_Controller();
		$args = $controller->add_support_to_tax_query_like( [
			'tax_query' => [
				'relation' => 'OR',
				'not-a-clause',
				[
					'taxonomy' => $this->taxonomy->get_db_identifier(),
					'terms'    => 'Term for all',
					'field'    => 'name'
				]
			]
		] );
		$this->assertSame( 'OR', $args['tax_query']['relation'] );
		$this->assertCount( 2, $args['tax_query'] );
		$this->assertNotContains( 'not-a-clause', $args['tax_query'] );
	}

	/**
	* @group term_tree
	*/
	public function test_process_term_tree() {
		
		$data = [
			(object) [
				'term_id' => 1,
				'name' => 'Root',
				'parent' => 0,
				'have_items' => 0
			],
			(object) [
				'term_id' => 2,
				'name' => 'Child 1',
				'parent' => 1,
				'have_items' => 0
			],
			(object) [
				'term_id' => 3,
				'name' => 'G Child 1',
				'parent' => 2,
				'have_items' => 0
			],
			(object) [
				'term_id' => 4,
				'name' => 'G G Child',
				'parent' => 3,
				'have_items' => 0
			],
			(object) [
				'term_id' => 5,
				'name' => 'G G Child 2',
				'parent' => 3,
				'have_items' => 0
			],
			(object) [
				'term_id' => 6,
				'name' => 'G G G Child',
				'parent' => 4,
				'have_items' => 0
			],
			(object) [
				'term_id' => 7,
				'name' => 'G G G Child 2',
				'parent' => 5,
				'have_items' => 0
			],
			(object) [
				'term_id' => 8,
				'name' => '2 Root',
				'parent' => 0,
				'have_items' => 0
			],
			(object) [
				'term_id' => 9,
				'name' => '2 Child',
				'parent' => 8,
				'have_items' => 0
			],
			(object) [
				'term_id' => 10,
				'name' => '2 Child 2',
				'parent' => 8,
				'have_items' => 0
			],
			(object) [
				'term_id' => 11,
				'name' => '2 G Child',
				'parent' => 10,
				'have_items' => 0
			],
			(object) [
				'term_id' => 12,
				'name' => '2 G Child 2',
				'parent' => 10,
				'have_items' => 0
			]
		];
		
		$data_b = $data;
		
		
		$MetaRepo = \Tainacan\Repositories\Metadata::get_instance();
		
		
		// items on 5 and 12 
		$data[4]->have_items = 1;
		$data[11]->have_items = 1;
		$i = 0;
		while ($i<100) {
			$i++;
			
			shuffle($data);
			
			$results = $MetaRepo->_process_terms_tree($data, 0);
			
			$this->assertEquals(2, count($results));
			$ids = array_map(function($el) {return $el->term_id; }, $results);
			$this->assertContains(1, $ids);
			$this->assertContains(8, $ids);
			
			
			$results = $MetaRepo->_process_terms_tree($data, 3);
			
			$this->assertEquals(1, count($results));
			$ids = array_map(function($el) {return $el->term_id; }, $results);
			$this->assertContains(5, $ids);
			
			$results = $MetaRepo->_process_terms_tree($data, 5);
			$this->assertEquals(0, count($results));
			
			$results = $MetaRepo->_process_terms_tree($data, 10);
			$this->assertEquals(1, count($results));			
			$this->assertEquals(12, $results[0]->term_id);
			
		}
		
		// items on 6, 7 and 8 
		$data = $data_b;
		$data[4]->have_items = 0;
		$data[11]->have_items = 0;
		$data[7]->have_items = 1;
		$data[6]->have_items = 1;
		$data[5]->have_items = 1;
		
		$i = 0;
		while ($i<100) {
			$i++;
			
			shuffle($data);
			
			$results = $MetaRepo->_process_terms_tree($data, 0);
			
			$this->assertEquals(2, count($results));
			$ids = array_map(function($el) {return $el->term_id; }, $results);
			$this->assertContains(1, $ids);
			$this->assertContains(8, $ids);
			
			
			$results = $MetaRepo->_process_terms_tree($data, 3);
			$this->assertEquals(2, count($results));
			$ids = array_map(function($el) {return $el->term_id; }, $results);
			$this->assertContains(5, $ids);
			$this->assertContains(4, $ids);
			
			$results = $MetaRepo->_process_terms_tree($data, 5);
			$this->assertEquals(1, count($results));
			$ids = array_map(function($el) {return $el->term_id; }, $results);
			$this->assertContains(7, $ids);
			
			$results = $MetaRepo->_process_terms_tree($data, 10);
			$this->assertEquals(0, count($results));
			
			$results = $MetaRepo->_process_terms_tree($data, 6);
			$this->assertEquals(0, count($results));
			
		}
		
		
	}

	/**
	* @group term_tree
	*/
	public function test_process_term_tree_naria() {
		$MetaRepo = \Tainacan\Repositories\Metadata::get_instance();
		
		$nchildrens = 3;
		$h = 6;
		$data = $this->generate_narias_tree_test($nchildrens, $h);
		$this->set_items_in_tree($data, $nchildrens, $h, [1,3], 1);
		//var_dump($data);
		$start = microtime(true);
		$results = $MetaRepo->_process_terms_tree($data, 0);
		$time = microtime(true) - $start;

		$this->assertEquals(2, count($results));
		$ids = array_map(function($el) {return $el->term_id; }, $results);
		$this->assertContains(1, $ids);
		$this->assertContains(3, $ids);
	}

	private function set_items_in_tree($data, $nchildrens, $h, $parents=[], $items_repeat=1) {
		if (empty($parents) || $nchildrens < 2 || $h < 1)
			return $data;

		foreach ($parents as $parent) {
			for($i=0; $i < $items_repeat; $i++) {
				$rando_h = wp_rand(1, $h);
				$id = $parent;
				for ($count=0; $count < $rando_h; $count++ ) {
					$rando_c = wp_rand(1, $nchildrens) - 1;
					$idx = ($id * $nchildrens) + $rando_c;
					if($idx > count($data)-1) {
						$idx = ($parent * $nchildrens) + $rando_c;
					}
					$id = $data[$idx]->term_id;
				}
				$data[$idx]->have_items = 1;
			}
		}
	}

	/*
	* generate n-árias trees
	*
	* $nchildrens ||  $h=2 | $h=4 | $h=8  | $h=9
	*           2 ||    3  |  15  |  255  |  511
	*           3 ||    4  |  40  |  3280 |  9841
	*           4 ||    5  |  85  |  21845|  87381
	*           5 ||    6  |  156 |  97656|  488281
	*/
	private function generate_narias_tree_test($nchildrens, $h) {
		if ($nchildrens < 2 || $h < 2)
			return [];

		$n = (pow($nchildrens, $h) - 1) / ($nchildrens - 1);
		$data = [];
		for ($i = 0; $i < $n-1; $i++) {
			$id = $i+1;
			$parent = floor($i/$nchildrens);
			$data[] = (object) [
				'term_id' => $id,
				'name'		=> "i-$id",
				'parent'	=> $parent,
				'have_items' => 0
			];
		}
		return $data;
	}

	/**
	 * Parent terms count items tagged only with a descendant, and an item tagged
	 * with two of those terms counts once. Direct child totals stay one grouped read.
	 */
	public function test_facet_counts_roll_up_hierarchical_terms_once_per_item() {
		$values = $this->values_by_label( $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), array(
			'collection_id' => $this->collection1->get_id(),
			'count_items'   => true,
		) ) );
		$this->assertEquals( 10, $values['Root']['total_items'] );
		$this->assertEquals( 30, $values['Root2']['total_items'] );
		$this->assertEquals( '2', $values['Root']['total_children'] );
		$this->assertEquals( '2', $values['Root2']['total_children'] );
		$this->assertArrayHasKey( 'hierarchy_path', $values['Root'] );
		$this->assertArrayHasKey( 'ancestors', $values['Root'] );

		$values = $this->values_by_label( $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), array(
			'collection_id' => $this->collection1->get_id(),
			'count_items'   => true,
			'parent_id'     => $this->term2_root2->get_id(),
		) ) );
		$this->assertEquals( 10, $values['Children']['total_items'] );
		$this->assertEquals( '0', $values['Children']['total_children'] );
		$this->assertEquals( 20, $values['Children2']['total_items'] );
		$this->assertEquals( '2', $values['Children2']['total_children'] );

		$taxonomy   = get_term( (int) $this->term2_root->get_id() )->taxonomy;
		$children2  = get_terms( array(
			'taxonomy'   => $taxonomy,
			'parent'     => (int) $this->term2_root->get_id(),
			'name'       => 'Children2',
			'hide_empty' => false,
		) );
		$this->assertCount( 1, $children2 );
		$grandchildren = get_terms( array(
			'taxonomy'   => $taxonomy,
			'parent'     => (int) $children2[0]->term_id,
			'hide_empty' => false,
		) );
		$this->assertCount( 2, $grandchildren );

		$item_a = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'tagged with two siblings',
				'collection' => $this->collection1,
				'status'     => 'publish',
			),
			true
		);
		$item_b = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'tagged with parent and child',
				'collection' => $this->collection1,
				'status'     => 'publish',
			),
			true
		);
		$this->tainacan_item_metadata_factory->create_item_metadata( $item_a, $this->meta_3_tax, array( (int) $grandchildren[0]->term_id, (int) $grandchildren[1]->term_id ) );
		$this->tainacan_item_metadata_factory->create_item_metadata( $item_b, $this->meta_3_tax, array( (int) $children2[0]->term_id, (int) $grandchildren[0]->term_id ) );

		$values = $this->values_by_label( $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), array(
			'collection_id' => $this->collection1->get_id(),
			'count_items'   => true,
			'parent_id'     => (int) $children2[0]->term_id,
		) ) );
		$grandchild_counts = array( $values[ $grandchildren[0]->name ]['total_items'], $values[ $grandchildren[1]->name ]['total_items'] );
		sort( $grandchild_counts );
		// One grandchild is shared by both new items, the other only by the sibling item.
		$this->assertEquals( array( 1, 2 ), $grandchild_counts );

		$values = $this->values_by_label( $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), array(
			'collection_id' => $this->collection1->get_id(),
			'count_items'   => true,
			'parent_id'     => (int) $this->term2_root->get_id(),
		) ) );
		$this->assertEquals( 10, $values['Children']['total_items'] );
		// Two items, not three or four: each item counts once for the parent.
		$this->assertEquals( 2, $values['Children2']['total_items'] );

		$values = $this->values_by_label( $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), array(
			'collection_id' => $this->collection1->get_id(),
			'count_items'   => true,
		) ) );
		$this->assertEquals( 12, $values['Root']['total_items'] );
		$this->assertEquals( 30, $values['Root2']['total_items'] );
	}

	/**
	 * Descendant roll-up still applies when another facet narrows the items.
	 * Even items are half of each block of ten.
	 */
	public function test_facet_counts_roll_up_with_an_active_filter() {
		$filter = array(
			'collection_id' => $this->collection1->get_id(),
			'count_items'   => true,
			'items_filter'  => array(
				'meta_query' => array(
					array(
						'key'   => $this->metadatum_text->get_id(),
						'value' => 'even',
					),
				),
			),
		);

		$values = $this->values_by_label( $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), $filter ) );
		$this->assertEquals( 5, $values['Root']['total_items'] );
		$this->assertEquals( 15, $values['Root2']['total_items'] );

		$filter['parent_id'] = $this->term2_root2->get_id();
		$values = $this->values_by_label( $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), $filter ) );
		$this->assertEquals( 5, $values['Children']['total_items'] );
		$this->assertEquals( 10, $values['Children2']['total_items'] );
	}

	/**
	 * An OR group keeps the facet's own clause when another clause survives.
	 * Dropping it would narrow the set and change these counts.
	 */
	public function test_facet_counts_keep_the_facet_clause_of_an_or_group() {
		$taxonomy2 = get_term( (int) $this->term2_root->get_id() )->taxonomy;
		$values    = $this->values_by_label( $this->repository->fetch_all_metadatum_values( $this->meta_1_tax->get_id(), array(
			'collection_id' => $this->collection1->get_id(),
			'count_items'   => true,
			'items_filter'  => array(
				'tax_query' => array(
					'relation' => 'OR',
					array(
						'taxonomy' => $this->taxonomy->get_db_identifier(),
						'field'    => 'name',
						'terms'    => 'Term for collection 1 child',
					),
					array(
						'taxonomy' => $taxonomy2,
						'field'    => 'name',
						'terms'    => 'GGChildren1',
					),
				),
			),
		) ) );
		$this->assertEquals( 10, $values['Term for collection 1']['total_items'] );
		$this->assertEquals( 10, $values['Term for all']['total_items'] );

		$unfiltered = $this->values_by_label( $this->repository->fetch_all_metadatum_values( $this->meta_1_tax->get_id(), array(
			'collection_id' => $this->collection1->get_id(),
			'count_items'   => true,
		) ) );
		$filtered   = $this->values_by_label( $this->repository->fetch_all_metadatum_values( $this->meta_1_tax->get_id(), array(
			'collection_id' => $this->collection1->get_id(),
			'count_items'   => true,
			'items_filter'  => array(
				'tax_query' => array(
					'relation' => 'AND',
					array(
						'taxonomy' => $this->taxonomy->get_db_identifier(),
						'field'    => 'name',
						'terms'    => 'Term for collection 1 child',
					),
				),
			),
		) ) );
		$this->assertEquals( $unfiltered['Term for collection 1']['total_items'], $filtered['Term for collection 1']['total_items'] );
		$this->assertEquals( $unfiltered['Term for all']['total_items'], $filtered['Term for all']['total_items'] );
		$this->assertEquals( 20, $filtered['Term for collection 1']['total_items'] );

		$values = $this->values_by_label( $this->repository->fetch_all_metadatum_values( $this->metadatum_text->get_id(), array(
			'collection_id' => $this->collection1->get_id(),
			'count_items'   => true,
			'items_filter'  => array(
				'meta_query' => array(
					'relation' => 'OR',
					array(
						'key'   => $this->metadatum_text->get_id(),
						'value' => 'odd',
					),
					array(
						'key'   => $this->metadatum_repo->get_id(),
						'value' => 'Value 2',
					),
				),
			),
		) ) );
		$this->assertEquals( 20, $values['odd']['total_items'] );
		$this->assertEquals( 1, $values['even']['total_items'] );
	}

	/**
	 * Counting a page of values stays one grouped query, however large the page is.
	 */
	public function test_facet_counts_use_one_group_by_query() {
		$arguments = array(
			'collection_id' => $this->collection1->get_id(),
			'count_items'   => true,
			'items_filter'  => false,
			'search'        => 'Children',
		);
		$queries = $this->queries_during( function () use ( $arguments ) {
			$this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), $arguments );
		} );
		$this->assertCount( 9, $this->get_values( $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), $arguments ) ) );
		$this->assertEquals( 1, $this->count_queries_containing( $queries, 'GROUP BY parent' ) );
		$this->assertEquals( 1, $this->count_queries_containing( $queries, 'COUNT(DISTINCT tr.object_id)' ) );
		$this->assertEquals( 0, $this->count_queries_containing( $queries, 'SQL_CALC_FOUND_ROWS' ) );

		$term_page = function ( $number ) {
			return $this->queries_during( function () use ( $number ) {
				$result = $this->repository->fetch_all_metadatum_values( $this->meta_3_tax->get_id(), array(
					'count_items'  => true,
					'items_filter' => false,
					'search'       => 'Children',
					'number'       => $number,
					'offset'       => 0,
				) );
				$this->assertCount( $number, $result['values'] );
			} );
		};
		$few_terms  = $term_page( 3 );
		$many_terms = $term_page( 9 );
		$this->assertEquals( 1, $this->count_queries_containing( $few_terms, 'GROUP BY parent' ) );
		$this->assertEquals( 1, $this->count_queries_containing( $many_terms, 'GROUP BY parent' ) );
		$this->assertEquals( 1, $this->count_queries_containing( $few_terms, 'COUNT(DISTINCT tr.object_id)' ) );
		$this->assertEquals( 1, $this->count_queries_containing( $many_terms, 'COUNT(DISTINCT tr.object_id)' ) );
		$this->assertEquals( 0, $this->count_queries_containing( $many_terms, 'SQL_CALC_FOUND_ROWS' ) );
		$this->assertEquals( 1, $this->count_queries_containing( $many_terms, 'UNION ALL' ) );

		$this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), array(
			'count_items' => true,
			'number'      => 2,
			'offset'      => 0,
		) );
		$small = $this->queries_during( function () {
			$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), array(
				'count_items' => true,
				'number'      => 2,
				'offset'      => 0,
			) );
			$this->assertCount( 2, $values['values'] );
			$this->assertEquals( 1, $values['values'][0]['total_items'] );
		} );
		$large = $this->queries_during( function () {
			$values = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), array(
				'count_items' => true,
				'number'      => 10,
				'offset'      => 0,
			) );
			$this->assertCount( 10, $values['values'] );
			$this->assertEquals( 1, $values['values'][0]['total_items'] );
		} );
		$this->assertEquals( 1, $this->count_queries_containing( $small, 'COUNT(DISTINCT pm.post_id)' ) );
		$this->assertEquals( 1, $this->count_queries_containing( $large, 'COUNT(DISTINCT pm.post_id)' ) );
		$this->assertEquals( 0, $this->count_queries_containing( $large, 'SQL_CALC_FOUND_ROWS' ) );
		$this->assertEquals( 1, $this->count_queries_containing( $large, 'UNION ALL' ) );
		$this->assertEquals( 1, $this->count_queries_containing( $large, 'GROUP BY BINARY' ) );
		$this->assertEquals( count( $small ), count( $large ) );

		$values = $this->values_by_label( $this->repository->fetch_all_metadatum_values( $this->metadatum_text->get_id(), array(
			'count_items'  => true,
			'items_filter' => false,
		) ) );
		$this->assertEquals( 20, $values['even']['total_items'] );
		$this->assertEquals( 20, $values['odd']['total_items'] );
	}

	/**
	 * Relationship values are item ids stored as meta. Each link is one item,
	 * including when a taxonomy filter narrows the set.
	 */
	public function test_facet_counts_for_relationship_values() {
		$page = $this->repository->fetch_all_metadatum_values( $this->meta_relationship->get_id(), array(
			'count_items' => true,
			'number'      => 5,
			'offset'      => 0,
		) );
		$this->assertCount( 5, $page['values'] );
		foreach ( $page['values'] as $value ) {
			$this->assertEquals( 1, $value['total_items'] );
		}

		$filtered = $this->repository->fetch_all_metadatum_values( $this->meta_relationship->get_id(), array(
			'count_items'  => true,
			'items_filter' => array(
				'tax_query' => array(
					array(
						'taxonomy' => $this->taxonomy->get_db_identifier(),
						'field'    => 'name',
						'terms'    => 'Term for all child',
					),
				),
			),
		) );
		$this->assertCount( 10, $filtered['values'] );
		foreach ( $filtered['values'] as $value ) {
			$this->assertEquals( 1, $value['total_items'] );
		}

		$queries = $this->queries_during( function () {
			$this->repository->fetch_all_metadatum_values( $this->meta_relationship->get_id(), array(
				'count_items' => true,
				'number'      => 8,
				'offset'      => 0,
			) );
		} );
		$this->assertEquals( 1, $this->count_queries_containing( $queries, 'COUNT(DISTINCT pm.post_id)' ) );
		$this->assertEquals( 0, $this->count_queries_containing( $queries, 'SQL_CALC_FOUND_ROWS' ) );
	}

	/**
	 * User values are user ids stored as meta, counted by the same grouped query.
	 */
	public function test_facet_counts_for_user_values() {
		$user_id = self::factory()->user->create( array(
			'display_name' => 'Facet Owner',
		) );
		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'owner',
				'status'        => 'publish',
				'collection'    => $this->collection1,
				'metadata_type' => 'Tainacan\Metadata_Types\User',
			),
			true
		);
		$items_repository = \Tainacan\Repositories\Items::get_instance();
		for ( $i = 0; $i < 10; $i++ ) {
			$item = $items_repository->fetch( $this->items_ids[ $i ] );
			$this->tainacan_item_metadata_factory->create_item_metadata( $item, $metadatum, $user_id );
		}

		$values = $this->values_by_label( $this->repository->fetch_all_metadatum_values( $metadatum->get_id(), array(
			'collection_id' => $this->collection1->get_id(),
			'count_items'   => true,
		) ) );
		$this->assertEquals( 10, $values['Facet Owner']['total_items'] );

		$values = $this->values_by_label( $this->repository->fetch_all_metadatum_values( $metadatum->get_id(), array(
			'collection_id' => $this->collection1->get_id(),
			'count_items'   => true,
			'items_filter'  => array(
				'meta_query' => array(
					array(
						'key'   => $this->metadatum_text->get_id(),
						'value' => 'even',
					),
				),
			),
		) ) );
		$this->assertEquals( 5, $values['Facet Owner']['total_items'] );
	}

	/**
	 * Two spellings of the same value stay on one page and each receives the
	 * case-insensitive item count. The join still matches "Even" to "even".
	 */
	public function test_facet_counts_keep_both_spellings_of_a_value() {
		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'spelling',
				'status'        => 'publish',
				'collection'    => $this->collection1,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
			),
			true
		);
		$items_repository = \Tainacan\Repositories\Items::get_instance();
		for ( $i = 0; $i < 4; $i++ ) {
			$item = $items_repository->fetch( $this->items_ids[ $i ] );
			$this->tainacan_item_metadata_factory->create_item_metadata( $item, $metadatum, 'Even' );
		}

		$values = $this->values_by_label( $this->repository->fetch_all_metadatum_values( $metadatum->get_id(), array(
			'collection_id' => $this->collection1->get_id(),
			'count_items'   => true,
			'include'       => array( 'even', 'Even' ),
		) ) );
		$this->assertArrayHasKey( 'even', $values );
		$this->assertArrayHasKey( 'Even', $values );
		$this->assertEquals( 4, $values['even']['total_items'] );
		$this->assertEquals( 4, $values['Even']['total_items'] );
	}

	/**
	 * A failed count query is an error with a fixed message. The database text
	 * stays out of the value a public facet request would return.
	 */
	public function test_facet_counts_return_an_error_when_the_count_query_fails() {
		$listener = function ( $sql ) {
			if ( false !== strpos( $sql, 'COUNT(DISTINCT pm.post_id)' ) ) {
				return 'SELECT facet_count_should_fail';
			}
			return $sql;
		};
		global $wpdb;
		$suppressed = $wpdb->suppress_errors( true );
		add_filter( 'query', $listener );
		try {
			$result = $this->repository->fetch_all_metadatum_values( $this->metadatum_text->get_id(), array(
				'collection_id' => $this->collection1->get_id(),
				'count_items'   => true,
			) );
		} finally {
			remove_filter( 'query', $listener );
			$wpdb->suppress_errors( $suppressed );
		}

		$this->assertWPError( $result );
		$this->assertSame( 'tainacan_facet_count_failed', $result->get_error_code() );
		$this->assertSame( 'The facet count query failed.', $result->get_error_message() );
		$this->assertStringNotContainsString( 'facet_count_should_fail', $result->get_error_message() );
		$this->assertEmpty( $result->get_error_data() );
	}

	public function tearDown() : void {
		if ( isset( $this->repository ) && $this->repository instanceof \Tainacan\Repositories\Metadata ) {
			$this->repository->end_facet_items_base();
		}
		parent::tearDown();
	}

	/**
	 * Facets with no clause of their own share one items base. A facet that still
	 * has a clause keeps a second base. Counts stay equal to a request that does
	 * not share the base.
	 */
	public function test_facet_batch_shares_one_items_base() {
		$plain = function () {
			return array(
				'collection_id' => $this->collection1->get_id(),
				'count_items'   => true,
				'number'        => 4,
				'offset'        => 0,
				'items_filter'  => array(),
			);
		};

		$single_text = $this->repository->fetch_all_metadatum_values( $this->metadatum_text->get_id(), $plain() );
		$single_repo = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), $plain() );

		$this->repository->begin_facet_items_base();
		try {
			$batched_text = $this->repository->fetch_all_metadatum_values( $this->metadatum_text->get_id(), $plain() );
			$batched_repo = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), $plain() );
			$this->assertSame( 1, $this->repository->get_facet_items_base_count() );
		} finally {
			$this->repository->end_facet_items_base();
		}

		$this->assertEquals( $single_text, $batched_text );
		$this->assertEquals( $single_repo, $batched_repo );
		$this->assertSame( 0, $this->repository->get_facet_items_base_count() );

		$filtered = function () {
			return array(
				'collection_id' => $this->collection1->get_id(),
				'count_items'   => true,
				'items_filter'  => array(
					'meta_query' => array(
						array(
							'key'   => $this->metadatum_text->get_id(),
							'value' => 'odd',
						),
					),
				),
			);
		};

		$single_text_filtered = $this->repository->fetch_all_metadatum_values( $this->metadatum_text->get_id(), $filtered() );
		$single_repo_filtered = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), $filtered() );

		$this->repository->begin_facet_items_base();
		try {
			$batched_text_filtered = $this->repository->fetch_all_metadatum_values( $this->metadatum_text->get_id(), $filtered() );
			$batched_repo_filtered = $this->repository->fetch_all_metadatum_values( $this->metadatum_repo->get_id(), $filtered() );
			$this->assertSame( 2, $this->repository->get_facet_items_base_count() );
		} finally {
			$this->repository->end_facet_items_base();
		}

		$this->assertEquals( $single_text_filtered, $batched_text_filtered );
		$this->assertEquals( $single_repo_filtered, $batched_repo_filtered );
	}

	/**
	 * The batch endpoint returns the same values and counts as one request per facet.
	 * A slow tail is deferred. An unknown id does not drop the others.
	 */
	public function test_facets_batch_endpoint_matches_per_facet_endpoint() {
		$this->assertTrue( ( new \Tainacan\Filter_Types\Checkbox() )->get_facet_batch() );
		$this->assertTrue( ( new \Tainacan\Filter_Types\Selectbox() )->get_facet_batch() );
		$this->assertTrue( ( new \Tainacan\Filter_Types\TaxonomyCheckbox() )->get_facet_batch() );
		$this->assertTrue( ( new \Tainacan\Filter_Types\TaxonomySelectbox() )->get_facet_batch() );
		$this->assertFalse( ( new \Tainacan\Filter_Types\Taginput() )->get_facet_batch() );

		$collection_route = $this->namespace . '/collection/' . $this->collection1->get_id() . '/facets';
		$current_query    = array(
			'metaquery' => array(
				array(
					'key'   => $this->metadatum_text->get_id(),
					'value' => 'odd',
				),
			),
		);
		$shared = array(
			'number'        => 4,
			'offset'        => 0,
			'parent'        => 0,
			'getSelected'   => 1,
			'current_query' => $current_query,
		);
		$ids = array(
			$this->metadatum_text->get_id(),
			$this->metadatum_repo->get_id(),
			$this->meta_1_tax->get_id(),
		);

		$batch = new \WP_REST_Request( 'GET', $collection_route );
		$batch->set_query_params( array_merge( $shared, array(
			'metadatum_ids' => $ids,
			'facet_args'    => array(
				$this->metadatum_text->get_id() => array(
					'number' => 1,
					'offset' => 0,
				),
			),
		) ) );
		$batch_response = $this->server->dispatch( $batch );
		$this->assertEquals( 200, $batch_response->get_status(), wp_json_encode( $batch_response->get_data() ) );
		$slices = $batch_response->get_data();

		foreach ( $ids as $id ) {
			$single_params = $shared;
			if ( (int) $id === (int) $this->metadatum_text->get_id() ) {
				$single_params['number'] = 1;
			}
			$single = new \WP_REST_Request( 'GET', $collection_route . '/' . $id );
			$single->set_query_params( $single_params );
			$single_response = $this->server->dispatch( $single );
			$this->assertEquals( 200, $single_response->get_status(), wp_json_encode( $single_response->get_data() ) );
			$this->assert_batch_slice_matches_facet_response( $single_response, $slices[ $id ] );
		}

		$repository = new \WP_REST_Request( 'GET', $this->namespace . '/facets' );
		$repository->set_query_params( array(
			'metadatum_ids' => (string) $this->metadatum_repo->get_id(),
			'number'        => 3,
			'offset'        => 0,
		) );
		$repository_batch = $this->server->dispatch( $repository );
		$this->assertEquals( 200, $repository_batch->get_status(), wp_json_encode( $repository_batch->get_data() ) );
		$repository_single = new \WP_REST_Request( 'GET', $this->namespace . '/facets/' . $this->metadatum_repo->get_id() );
		$repository_single->set_query_params( array(
			'number' => 3,
			'offset' => 0,
		) );
		$repository_single_response = $this->server->dispatch( $repository_single );
		$this->assertEquals( 200, $repository_single_response->get_status() );
		$this->assert_batch_slice_matches_facet_response(
			$repository_single_response,
			$repository_batch->get_data()[ $this->metadatum_repo->get_id() ]
		);

		$missing = new \WP_REST_Request( 'GET', $collection_route );
		$missing->set_query_params( array(
			'metadatum_ids' => $this->metadatum_text->get_id() . ',99999999',
			'number'        => 1,
			'offset'        => 0,
		) );
		$missing_response = $this->server->dispatch( $missing );
		$this->assertEquals( 200, $missing_response->get_status(), wp_json_encode( $missing_response->get_data() ) );
		$missing_data = $missing_response->get_data();
		$this->assertArrayHasKey( 'values', $missing_data[ $this->metadatum_text->get_id() ] );
		$this->assertSame( 'tainacan_facet_not_found', $missing_data[99999999]['error']['code'] );

		$empty = new \WP_REST_Request( 'GET', $collection_route );
		$empty->set_query_params( array( 'metadatum_ids' => '' ) );
		$empty_response = $this->server->dispatch( $empty );
		$this->assertEquals( 400, $empty_response->get_status() );

		$elapsed = function ( $seconds, $index ) {
			unset( $seconds );
			return $index > 0 ? 10 : 0;
		};
		add_filter( 'tainacan-facets-batch-elapsed', $elapsed, 10, 2 );
		try {
			$limited = new \WP_REST_Request( 'GET', $collection_route );
			$limited->set_query_params( array(
				'metadatum_ids' => $ids,
				'number'        => 2,
				'offset'        => 0,
				'time_limit'    => 8,
			) );
			$limited_response = $this->server->dispatch( $limited );
		} finally {
			remove_filter( 'tainacan-facets-batch-elapsed', $elapsed, 10 );
		}
		$this->assertEquals( 200, $limited_response->get_status(), wp_json_encode( $limited_response->get_data() ) );
		$limited_data = $limited_response->get_data();
		$this->assertArrayHasKey( 'values', $limited_data[ $ids[0] ] );
		$this->assertTrue( $limited_data[ $ids[1] ]['deferred'] );
		$this->assertTrue( $limited_data[ $ids[2] ]['deferred'] );
	}

	/**
	 * @param \WP_REST_Response $response Per-facet response.
	 * @param array             $slice    One entry of the batch response.
	 */
	private function assert_batch_slice_matches_facet_response( $response, $slice ) {
		$this->assertIsArray( $slice );
		$this->assertArrayNotHasKey( 'deferred', $slice );
		$this->assertArrayNotHasKey( 'error', $slice );
		$data = $response->get_data();
		$this->assertEquals( $data['values'], $slice['values'] );
		$this->assertEquals( $data['last_term'], $slice['last_term'] );
		$this->assertSame( (int) $response->get_headers()['X-WP-Total'], (int) $slice['total'] );
		$this->assertSame( (int) $response->get_headers()['X-WP-TotalPages'], (int) $slice['pages'] );
	}

	/**
	 * Index a facet response by label.
	 *
	 * @param array $response Return value of fetch_all_metadatum_values().
	 * @return array<string,array>
	 */
	private function values_by_label( $response ) {
		$by_label = array();
		foreach ( $response['values'] as $value ) {
			$by_label[ $value['label'] ] = $value;
		}
		return $by_label;
	}

	/**
	 * Collect the SQL run while a callback executes.
	 *
	 * @param callable $callback Code that queries the database.
	 * @return string[] SQL run while the callback executes.
	 */
	private function queries_during( $callback ) {
		$logged   = array();
		$listener = function ( $sql ) use ( &$logged ) {
			$logged[] = $sql;
			return $sql;
		};
		add_filter( 'query', $listener );
		$callback();
		remove_filter( 'query', $listener );
		return $logged;
	}

	/**
	 * Count logged queries that contain a fragment.
	 *
	 * @param string[] $queries  SQL statements.
	 * @param string   $fragment Text that identifies the query.
	 * @return int
	 */
	private function count_queries_containing( $queries, $fragment ) {
		$total = 0;
		foreach ( $queries as $sql ) {
			if ( false !== strpos( $sql, $fragment ) ) {
				++$total;
			}
		}
		return $total;
	}
}
