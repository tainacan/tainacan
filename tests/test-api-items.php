<?php

namespace Tainacan\Tests;

/**
 * @group api
 */
class TAINACAN_REST_Items_Controller extends TAINACAN_UnitApiTestCase {

	public function test_create_item_in_a_collection(){
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'        => 'Javascript Frameworks',
				'description' => 'The best framework to javascript',
				'status' => 'publish'
			),
			true
		);

		$item_json = json_encode([
			'title'       => 'Vue JS 2',
			'description' => 'The Progressive JavasScript Framework'
		]);

		$request  = new \WP_REST_Request('POST', $this->namespace . '/collection/' . $collection->get_id() . '/items');
		$request->set_body($item_json);

		$response = $this->server->dispatch($request);

		$this->assertEquals(201, $response->get_status());

		$data = $response->get_data();

		$this->assertEquals('Vue JS 2', $data['title']);
	}

	public function test_create_invalid_item_returns_400_instead_of_500() {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Collection with required metadata',
				'status' => 'publish'
			),
			true
		);

		$this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'required_meta',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'required'      => 'yes',
				'status'        => 'publish'
			),
			true
		);

		// Publishing without filling the required metadatum must fail validation,
		// not reach Repository::insert() and throw "Entities must be validated".
		$request = new \WP_REST_Request( 'POST', $this->namespace . '/collection/' . $collection->get_id() . '/items' );
		$request->set_body( wp_json_encode( array(
			'title'  => 'Invalid item',
			'status' => 'publish'
		) ) );

		$response = $this->server->dispatch( $request );
		$data     = $response->get_data();

		$this->assertEquals( 400, $response->get_status() );
		$this->assertArrayHasKey( 'errors', $data );
		$this->assertNotEmpty( $data['errors'] );
	}

	public function test_fetch_items_from_a_collection(){
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'        => 'Agile',
				'description' => 'Agile methods',
                'status'      => 'publish'
			),
			true
		);

		$item1 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'Lean Startup',
				'description' => 'Um processo ágil de criação de novos negócios.',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$item2 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'SCRUM',
				'description' => 'Um framework ágil para gerenciamento de tarefas.',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$request  = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $collection->get_id() . '/items');
		$response = $this->server->dispatch($request);

		$this->assertEquals(200, $response->get_status());
		$data = $response->get_data()['items'];
		$items_titles = [$data[0]['title'], $data[1]['title']];

		$this->assertContains($item1->get_title(), $items_titles);
		$this->assertContains($item2->get_title(), $items_titles);
	}

	/**
	 * @dataProvider collection_items_access_provider
	 */
	public function test_fetch_items_respects_collection_access( $status, $role, $expected_status ) {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array( 'name' => 'Collection access', 'status' => $status ),
			true
		);
		$item = $this->tainacan_entity_factory->create_entity(
			'item',
			array( 'title' => 'Published item', 'collection' => $collection, 'status' => 'publish' ),
			true
		);

		$user_id = $role ? $this->factory()->user->create( array( 'role' => $role ) ) : 0;
		wp_set_current_user( $user_id );

		$request = new \WP_REST_Request( 'GET', $this->namespace . '/collection/' . $collection->get_id() . '/items' );
		$response = $this->server->dispatch( $request );
		$data = $response->get_data();

		$this->assertEquals( $expected_status, $response->get_status() );
		if ( 200 === $expected_status ) {
			$this->assertEquals( array( $item->get_id() ), array_column( $data['items'], 'id' ) );
		} else {
			$this->assertSame( 'rest_forbidden', $data['code'] );
			$this->assertArrayNotHasKey( 'items', $data );
		}
	}

	public static function collection_items_access_provider() {
		return array(
			'private collection, anonymous' => array( 'private', null, 401 ),
			'private collection, subscriber' => array( 'private', 'subscriber', 403 ),
			'private collection, administrator' => array( 'private', 'administrator', 200 ),
			'public collection, anonymous' => array( 'publish', null, 200 ),
		);
	}

	/**
	 * @dataProvider missing_collection_ids_provider
	 */
	public function test_fetch_items_from_missing_collection_is_denied( $collection_id ) {
		wp_set_current_user( 0 );

		$request = new \WP_REST_Request( 'GET', $this->namespace . '/collection/' . $collection_id . '/items' );
		$response = $this->server->dispatch( $request );
		$data = $response->get_data();

		$this->assertEquals( 401, $response->get_status() );
		$this->assertSame( 'rest_forbidden', $data['code'] );
		$this->assertArrayNotHasKey( 'items', $data );
	}

	public static function missing_collection_ids_provider() {
		return array(
			'nonexistent collection' => array( 999999999 ),
			'zero collection ID' => array( 0 ),
		);
	}

	public function test_fetch_items_anonymously_across_collections() {
		$items = array();
		foreach ( array( 'publish', 'private' ) as $status ) {
			$collection = $this->tainacan_entity_factory->create_entity(
				'collection',
				array( 'name' => $status . ' collection', 'status' => $status ),
				true
			);
			$items[$status] = $this->tainacan_entity_factory->create_entity(
				'item',
				array( 'title' => $status . ' collection item', 'collection' => $collection, 'status' => 'publish' ),
				true
			);
		}

		wp_set_current_user( 0 );

		$request = new \WP_REST_Request( 'GET', $this->namespace . '/items' );
		$response = $this->server->dispatch( $request );

		$this->assertEquals( 200, $response->get_status() );
		$item_ids = array_column( $response->get_data()['items'], 'id' );
		$this->assertContains( $items['publish']->get_id(), $item_ids );
		$this->assertNotContains( $items['private']->get_id(), $item_ids );
	}

	public function test_delete_or_trash_item_from_a_collection(){
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'        => 'Agile',
				'description' => 'Agile methods',
                'status'      => 'publish'
			),
			true
		);
		$item1 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'Lean Startup',
				'description' => 'Um processo ágil de criação de novos negócios.',
				'collection'  => $collection
			),
			true
		);

		// Move to trash
		$delete_permanently = ['permanently' => false];

		$request  = new \WP_REST_Request(
			'DELETE',
			$this->namespace . '/items/' . $item1->get_id()
		);
		$request->set_query_params($delete_permanently);

		$response = $this->server->dispatch($request);

		$this->assertEquals(200, $response->get_status());

		$data = $response->get_data();

		$this->assertEquals($item1->get_id(), $data['id']);

		$post_meta = get_post_meta($item1->get_id(), '_wp_trash_meta_status', true);

		$this->assertNotEmpty($post_meta);

		#######################################################################################

		$item2 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'SCRUM',
				'description' => 'Um framework ágil para gerenciamento de tarefas.',
				'collection'  => $collection
			),
			true
		);

		// Delete permanently
		$delete_permanently = ['permanently' => true];

		$request  = new \WP_REST_Request(
			'DELETE',
			$this->namespace . '/items/' . $item2->get_id()
		);
		$request->set_query_params($delete_permanently);

		$response = $this->server->dispatch($request);

		$this->assertEquals(200, $response->get_status());

		$data = $response->get_data();

		$this->assertEquals($item2->get_id(), $data['id']);

		$no_post = get_post($item2->get_id());

		$this->assertNull($no_post);
	}

	public function test_update_item(){
		$collection = $this->tainacan_entity_factory->create_entity('collection', array(
			'name'        => 'Agile',
			'description' => 'Agile methods',
			'status'      => 'publish'
		), true);

		$item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'SCRUM e PMBOK',
				'description' => 'Unidos no Gerenciamento de Projetos',
				'collection'  => $collection,
				'status' => 'publish'
			),
			true
		);

		$new_attributes = json_encode([
			'title' => 'SCRUM e XP',
			'description' => 'Direto da trincheiras',
		]);

		$request = new \WP_REST_Request(
			'PATCH', $this->namespace . '/items/' . $item->get_id()
		);

		$request->set_body($new_attributes);

		$response = $this->server->dispatch($request);

		$data = $response->get_data();
		$this->assertNotEquals($item->get_title(), $data['title']);
		$this->assertEquals('SCRUM e XP', $data['title']);
	}

	public function test_get_items_with_metadata_not_filled(){
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'        => 'Agile',
				'description' => 'Agile methods',
				'status'      => 'publish'
			),
			true
		);

		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'   => 'metadatum',
				'status' => 'publish',
				'collection' => $collection,
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
			),
			true
		);

		$item1 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'Lean Startup',
				'description' => 'Um processo ágil para validação de ideias.',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$item2 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'SCRUM',
				'description' => 'Um framework ágil para gerenciamento de produto.',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$itemMetaRepo = \Tainacan\Repositories\Item_Metadata::get_instance();

		$newMeta = new \Tainacan\Entities\Item_Metadata_Entity($item1, $metadatum);

		// Fills item metadata only for item 1
		$newMeta->set_value('test');
		$newMeta->validate();

		$itemMetaRepo->insert($newMeta);

		$attributes = [
			'metaquery' => [
				'key'     => $metadatum->get_id(),
				'compare' => 'NOT EXISTS'
			],
		];

		$request = new \WP_REST_Request(
			'GET', $this->namespace . '/collection/'. $collection->get_id() .'/items'
		);

		$request->set_query_params($attributes);

		$response = $this->server->dispatch($request);

		$data = $response->get_data()['items'];

		$this->assertCount(1, $data);
		$this->assertEquals('SCRUM', $data[0]['title']);
		$this->assertEquals($item2->get_id(), $data[0]['id']);
	}

	public function test_fetch_only() {

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'        => 'Agile',
				'description' => 'Agile methods',
                'status'      => 'publish'
			),
			true
		);

		$private_meta = $this->tainacan_entity_factory->create_entity(
		    'metadatum',
		    array(
			    'name'   => 'private_meta',
			    'collection' => $collection,
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				'status' => 'private'
		    ),
		    true
		);

		$public_meta = $this->tainacan_entity_factory->create_entity(
		    'metadatum',
		    array(
			    'name'   => 'public_meta',
			    'collection' => $collection,
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				'status' => 'publish'
		    ),
		    true
		);

		$discarded = $this->tainacan_entity_factory->create_entity(
		    'metadatum',
		    array(
			    'name'   => 'discarded',
			    'collection' => $collection,
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				'status' => 'publish'
		    ),
		    true
	    );

		$item1 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'Lean Startup',
				'description' => 'Um processo ágil de criação de novos negócios.',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$item2 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'SCRUM',
				'description' => 'Um framework ágil para gerenciamento de tarefas.',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$itemMetaRepo = \Tainacan\Repositories\Item_Metadata::get_instance();

		$newMeta = new \Tainacan\Entities\Item_Metadata_Entity($item1, $public_meta);
		$newMeta->set_value('test');
		$newMeta->validate();
		$itemMetaRepo->insert($newMeta);
		$newMeta = new \Tainacan\Entities\Item_Metadata_Entity($item1, $private_meta);
		$newMeta->set_value('test');
		$newMeta->validate();
		$itemMetaRepo->insert($newMeta);
		$newMeta = new \Tainacan\Entities\Item_Metadata_Entity($item1, $discarded);
		$newMeta->set_value('test');
		$newMeta->validate();
		$itemMetaRepo->insert($newMeta);

		$newMeta = new \Tainacan\Entities\Item_Metadata_Entity($item2, $public_meta);
		$newMeta->set_value('test');
		$newMeta->validate();
		$itemMetaRepo->insert($newMeta);
		$newMeta = new \Tainacan\Entities\Item_Metadata_Entity($item2, $private_meta);
		$newMeta->set_value('test');
		$newMeta->validate();
		$itemMetaRepo->insert($newMeta);
		$newMeta = new \Tainacan\Entities\Item_Metadata_Entity($item2, $discarded);
		$newMeta->set_value('test');
		$newMeta->validate();
		$itemMetaRepo->insert($newMeta);


		$attributes = [
			'fetch_only' => [
				'meta' => [
					$public_meta->get_id(),
					$private_meta->get_id()
				]
			],
		];


		// First without fetch only
		$request = new \WP_REST_Request(
			'GET', $this->namespace . '/items'
		);
		$response = $this->server->dispatch($request);
		$data = $response->get_data()['items'];

		$this->assertEquals( 2, sizeof($data) );
		$this->assertEquals( 5, sizeof($data[0]['metadata']) );

		// Fetch only as admin
		$request = new \WP_REST_Request(
			'GET', $this->namespace . '/items'
		);
		$request->set_query_params($attributes);
		$response = $this->server->dispatch($request);
		$data = $response->get_data()['items'];


		$this->assertEquals( 2, sizeof($data) );
		$this->assertEquals( 2, sizeof($data[0]['metadata']) );


		////

		$new_user = $this->factory()->user->create(array( 'role' => 'subscriber' ));
		wp_set_current_user($new_user);

		// Fetch only as subscriber
		$request = new \WP_REST_Request(
			'GET', $this->namespace . '/items'
		);
		$request->set_query_params($attributes);
		$response = $this->server->dispatch($request);
		$data = $response->get_data()['items'];

		$this->assertEquals( 2, sizeof($data) );
		$this->assertEquals( 1, sizeof($data[0]['metadata']) );
		$this->assertEquals( 'public_meta', $data[0]['metadata']['public_meta']['name'] );



	}

    /**
     * @group api_item_author
     */
	public function test_create_item_as_auhor()
    {

        //create user as tainacan author

        $new_user = $this->factory()->user->create(array('role' => 'tainacan-author'));
        //$new_user = $this->factory()->user->create(array( 'role' => 'administrator' ));
        wp_set_current_user($new_user);
        $user_id = get_current_user_id();
        $this->assertEquals($new_user, $user_id);

        // create collection as auto-draft

        $collection_JSON = json_encode([
            'name' => 'TesteJsonAdd',
            'description' => 'Teste JSON',
            "status" => "auto-draft"
        ]);

        $request = new \WP_REST_Request('POST', $this->namespace . '/collections');
        $request->set_body($collection_JSON);

        $response = $this->server->dispatch($request);
        $this->assertEquals(201, $response->get_status(), sprintf('response: %s', print_r($response, true)));

        $collection = $response->get_data();
        $id = $collection['id'];

        // publish collection

        $new_values = json_encode([
            "status" => "publish"
        ]);

        $request = new \WP_REST_Request(
            'PATCH', $this->namespace . '/collections/' . $id
        );

        $request->set_body($new_values);

        $response = $this->server->dispatch($request);

        $data = $response->get_data();
        $this->assertEquals('publish', $data['status']);

        // try create item in own collection

        $item_json = json_encode([
            'title' => 'SCRUM',
            'description' => 'Um framework ágil para gerenciamento de produto.',
            "status" => "auto-draft"
        ]);

        $request = new \WP_REST_Request('POST', $this->namespace . '/collection/' . $id . '/items');
        $request->set_body($item_json);

        $response = $this->server->dispatch($request);

        //$this->assertEquals(403, $response->get_status());
        $this->assertEquals(201, $response->get_status());
    }

	public function test_create_default_user_value_metadata() {
		$user_id = get_current_user_id();

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'        => 'Agile',
				'description' => 'Agile methods',
				'status'      => 'publish'
			),
			true
		);

		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name' => 'creator',
				'description' => 'description of creator',
				'collection' => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\User',
				'status'	 => 'publish',
				'metadata_type_options' => [
					'default_author' => 'yes',
				]
			),
			true
		);

		$item_json = json_encode([
			'status' => "auto-draft",
			'collection_id' => $collection->get_id()
		]);

		$request  = new \WP_REST_Request('POST', $this->namespace . '/collection/' . $collection->get_id() . '/items');
		$request->set_body($item_json);
		$response_item = $this->server->dispatch($request);
		$data_item = $response_item->get_data();

		$request = new \WP_REST_Request('GET', $this->namespace . '/item/' . $data_item['id'] . '/metadata');
		$this->server->dispatch($request);
		$request = new \WP_REST_Request('GET', $this->namespace . '/item/' . $data_item['id'] . '/metadata/' . $metadatum->get_id());
		$response = $this->server->dispatch($request);
		$data = $response->get_data();
		$this->assertEquals($data['value'], $user_id);
	}

	/**
	 * @group duplicate
	 */
	function test_duplicate() {

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'        => 'Agile',
				'description' => 'Agile methods',
                'status'      => 'publish'
			),
			true
		);


		$public_meta = $this->tainacan_entity_factory->create_entity(
		    'metadatum',
		    array(
			    'name'   => 'public_meta',
			    'collection' => $collection,
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				'status' => 'publish'
		    ),
		    true
		);

		$multiple_meta = $this->tainacan_entity_factory->create_entity(
		    'metadatum',
		    array(
			    'name'   => 'public_meta',
			    'collection' => $collection,
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				'multiple' => 'yes',
				'status' => 'publish'
		    ),
		    true
		);

		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'         => 'taxonomy_public',
				'description'  => 'taxonomy_public',
				'status' => 'publish'
			),
			true
		);

		$taxonomy2 = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'         => 'taxonomy_public2',
				'description'  => 'taxonomy_public2',
				'status' => 'publish'
			),
			true
		);

		$tax_meta = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'   => 'metadata-public',
				'status' => 'publish',
				'collection' => $collection,
				'metadata_type'  => 'Tainacan\Metadata_Types\Taxonomy',
				'metadata_type_options' => [
					'allow_new_terms' => 'yes',
					'taxonomy_id' => $taxonomy->get_id()
				],
				'multiple' => 'yes'
			),
			true
		);

		$tax_meta_single = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'   => 'metadata-public-single',
				'status' => 'publish',
				'collection' => $collection,
				'metadata_type'  => 'Tainacan\Metadata_Types\Taxonomy',
				'metadata_type_options' => [
					'allow_new_terms' => 'yes',
					'taxonomy_id' => $taxonomy2->get_id()
				],
				'multiple' => 'no'
			),
			true
		);

		$item1 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'Lean Startup',
				'description' => 'Um processo ágil de criação de novos negócios.',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$itemMetaRepo = \Tainacan\Repositories\Item_Metadata::get_instance();

		$newMeta = new \Tainacan\Entities\Item_Metadata_Entity($item1, $public_meta);
		$newMeta->set_value('test');
		$newMeta->validate();
		$itemMetaRepo->insert($newMeta);

		$newMeta = new \Tainacan\Entities\Item_Metadata_Entity($item1, $multiple_meta);
		$newMeta->set_value(['test1', 'test2']);
		$newMeta->validate();
		$itemMetaRepo->insert($newMeta);

		$newMeta = new \Tainacan\Entities\Item_Metadata_Entity($item1, $tax_meta);
		$newMeta->set_value(['blue', 'red']);
		$newMeta->validate();
		$itemMetaRepo->insert($newMeta);

		$newMeta = new \Tainacan\Entities\Item_Metadata_Entity($item1, $tax_meta_single);
		$newMeta->set_value('test term');
		$newMeta->validate();
		$itemMetaRepo->insert($newMeta);

		$request  = new \WP_REST_Request('POST', $this->namespace . '/collection/' . $collection->get_id() . '/items/' . $item1->get_id() . '/duplicate');

		$response = $this->server->dispatch($request);

		$this->assertEquals(201, $response->get_status());

		$data = $response->get_data();

		$this->assertEquals('Lean Startup', $data['items'][0]['title']);

		$metadata_1 = $item1->get_metadata();
		sort($metadata_1);

		$duplicated = \Tainacan\Repositories\Items::get_instance()->fetch( (int) $data['items'][0]['id'] );

		$metadata_2 = $duplicated->get_metadata();
		sort($metadata_2);

		foreach( $metadata_1 as $k => $m ) {
			$this->assertEquals( $m->get_value(), $metadata_2[$k]->get_value() );
		}


		$request  = new \WP_REST_Request('POST', $this->namespace . '/collection/' . $collection->get_id() . '/items/' . $item1->get_id() . '/duplicate');

		$params = json_encode([
			'copies' => 4,
			'status' => 'publish'
		]);

		$request->set_body($params);

		$response = $this->server->dispatch($request);

		$data = $response->get_data();

		$this->assertEquals(4, count($data['items']));

		foreach ( $data['items'] as $created_item ) {
			$duplicated = \Tainacan\Repositories\Items::get_instance()->fetch( (int) $created_item['id'] );

			$this->assertEquals('publish', $created_item['status']);

			$metadata_2 = $duplicated->get_metadata();
			sort($metadata_2);

			foreach( $metadata_1 as $k => $m ) {
				$this->assertEquals( $m->get_value(), $metadata_2[$k]->get_value() );
			}
		}


		// Create a required metadata
		$required_meta = $this->tainacan_entity_factory->create_entity(
		    'metadatum',
		    array(
			    'name'   => 'required_meta',
			    'collection' => $collection,
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				'multiple' => 'no',
				'required' => 'yes',
				'status' => 'publish'
		    ),
		    true
		);

		// $metas = \Tainacan\Repositories\Metadata::get_instance()->fetch_by_collection($collection);
		//
		// foreach ($metas as $m) {
		// 	var_dump($m->get_name());
		// }

		$request  = new \WP_REST_Request('POST', $this->namespace . '/collection/' . $collection->get_id() . '/items/' . $item1->get_id() . '/duplicate');

		$params = json_encode([
			'copies' => 3,
			'status' => 'publish'
		]);

		$request->set_body($params);

		$response = $this->server->dispatch($request);

		$data = $response->get_data();

		$this->assertEquals(3, count($data['items']));

		foreach ( $data['items'] as $created_item ) {
			$duplicated = \Tainacan\Repositories\Items::get_instance()->fetch( (int) $created_item['id'] );

			// item does not validate because required meta is empty and stays draft
			$this->assertEquals('draft', $duplicated->get_status());
			$this->assertEquals('draft', $created_item['status']);

		}




	}

	/*
	* @group tax_query
	 */
	function test_support_tax_query_like() {

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'        => 'Agile',
				'description' => 'Agile methods',
                'status'      => 'publish'
			),
			true
		);


		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'         => 'taxonomy_public',
				'description'  => 'taxonomy_public',
				'status' => 'publish'
			),
			true
		);

		$tax_meta = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'   => 'metadata-public',
				'status' => 'publish',
				'collection' => $collection,
				'metadata_type'  => 'Tainacan\Metadata_Types\Taxonomy',
				'metadata_type_options' => [
					'allow_new_terms' => 'yes',
					'taxonomy_id' => $taxonomy->get_id()
				],
				'multiple' => 'yes'
			),
			true
		);

		$item1 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'Lean Startup',
				'description' => 'Um processo ágil de criação de novos negócios.',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$itemMetaRepo = \Tainacan\Repositories\Item_Metadata::get_instance();

		$newMeta = new \Tainacan\Entities\Item_Metadata_Entity($item1, $tax_meta);
		$newMeta->set_value(['blue', 'mellon']);
		$newMeta->validate();
		$itemMetaRepo->insert($newMeta);

		$item2 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'XXLean Startup',
				'description' => 'Um processo ágil de criação de novos negócios.',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$newMeta = new \Tainacan\Entities\Item_Metadata_Entity($item2, $tax_meta);
		$newMeta->set_value(['red', 'watermellon']);
		$newMeta->validate();
		$itemMetaRepo->insert($newMeta);

		$item3 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'XXLean Startup',
				'description' => 'Um processo ágil de criação de novos negócios.',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$newMeta = new \Tainacan\Entities\Item_Metadata_Entity($item3, $tax_meta);
		$newMeta->set_value(['red', 'blue']);
		$newMeta->validate();
		$itemMetaRepo->insert($newMeta);


		####################################################

		$request  = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $collection->get_id() . '/items');

		$attributes = [
			'taxquery' => [
				[
					'taxonomy' => $taxonomy->get_db_identifier(),
					'operator' => 'LIKE',
					'terms' => 'mellon'
				]
			]
		];

		$request->set_query_params($attributes);
		$response = $this->server->dispatch($request);

		$this->assertEquals(200, $response->get_status());
		$data = $response->get_data()['items'];

		$this->assertEquals(2, count($data));
		$ids = array_map(function($e) { return $e['id']; }, $data);
		$this->assertContains($item1->get_id(), $ids);
		$this->assertContains($item2->get_id(), $ids);

		####################################################

		$request  = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $collection->get_id() . '/items');

		$attributes = [
			'taxquery' => [
				[
					'taxonomy' => $taxonomy->get_db_identifier(),
					'operator' => 'LIKE',
					'terms' => 'red'
				]
			]
		];

		$request->set_query_params($attributes);
		$response = $this->server->dispatch($request);

		$this->assertEquals(200, $response->get_status());
		$data = $response->get_data()['items'];

		$this->assertEquals(2, count($data));
		$ids = array_map(function($e) { return $e['id']; }, $data);
		$this->assertContains($item2->get_id(), $ids);
		$this->assertContains($item3->get_id(), $ids);

		####################################################

		$request  = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $collection->get_id() . '/items');

		$attributes = [
			'taxquery' => [
				[
					'taxonomy' => $taxonomy->get_db_identifier(),
					'operator' => 'LIKE',
					'terms' => 'water'
				]
			]
		];

		$request->set_query_params($attributes);
		$response = $this->server->dispatch($request);

		$this->assertEquals(200, $response->get_status());
		$data = $response->get_data()['items'];

		$this->assertEquals(1, count($data));
		$ids = array_map(function($e) { return $e['id']; }, $data);
		$this->assertContains($item2->get_id(), $ids);

		####################################################

		$request  = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $collection->get_id() . '/items');

		$attributes = [
			'taxquery' => [
				[
					'taxonomy' => $taxonomy->get_db_identifier(),
					'operator' => 'NOT LIKE',
					'terms' => 'mellon'
				]
			]
		];

		$request->set_query_params($attributes);
		$response = $this->server->dispatch($request);

		$this->assertEquals(200, $response->get_status());
		$data = $response->get_data()['items'];

		$this->assertEquals(1, count($data));
		$ids = array_map(function($e) { return $e['id']; }, $data);
		$this->assertContains($item3->get_id(), $ids);

		####################################################

		$request  = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $collection->get_id() . '/items');

		$attributes = [
			'taxquery' => [
				[
					'taxonomy' => $taxonomy->get_db_identifier(),
					'operator' => 'NOT LIKE',
					'terms' => '__does_not_exists'
				]
			]
		];

		$request->set_query_params($attributes);
		$response = $this->server->dispatch($request);

		$this->assertEquals(200, $response->get_status());
		$data = $response->get_data()['items'];

		$this->assertEquals(3, count($data));

		####################################################

		$request  = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $collection->get_id() . '/items');

		$attributes = [
			'taxquery' => [
				[
					'taxonomy' => $taxonomy->get_db_identifier(),
					'operator' => 'LIKE',
					'terms' => '__does_not_exists'
				]
			]
		];

		$request->set_query_params($attributes);
		$response = $this->server->dispatch($request);

		$this->assertEquals(200, $response->get_status());
		$data = $response->get_data()['items'];

		$this->assertEquals(0, count($data));

	}

	public function test_fetch_items_exclude(){
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'        => 'Agile',
				'description' => 'Agile methods',
                'status'      => 'publish'
			),
			true
		);

		$item1 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'Lean Startup',
				'description' => 'Um processo ágil de criação de novos negócios.',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$item2 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'SCRUM',
				'description' => 'Um framework ágil para gerenciamento de tarefas.',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$item3 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'SCRUM3',
				'description' => 'Um framework ágil para gerenciamento de tarefas.',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$item4 = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'       => 'SCRUM4',
				'description' => 'Um framework ágil para gerenciamento de tarefas.',
				'collection'  => $collection,
				'status'      => 'publish'
			),
			true
		);

		$request  = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $collection->get_id() . '/items');

		$attributes = [
			'exclude' => [
				$item1->get_id(),
				$item2->get_id()
			]
		];

		$request->set_query_params($attributes);

		$response = $this->server->dispatch($request);

		$this->assertEquals(200, $response->get_status());
		$data = $response->get_data()['items'];

		$this->assertEquals(2, sizeof($data));

		$items_titles = [$data[0]['title'], $data[1]['title']];

		$this->assertContains($item3->get_title(), $items_titles);
		$this->assertContains($item4->get_title(), $items_titles);

		// test using an string
		$request  = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $collection->get_id() . '/items');

		$attributes = [
			'exclude' => implode(',', [
				$item1->get_id(),
				$item2->get_id()
			])
		];

		$request->set_query_params($attributes);

		$response = $this->server->dispatch($request);

		$this->assertEquals(200, $response->get_status());
		$data = $response->get_data()['items'];

		$this->assertEquals(2, sizeof($data));

		$items_titles = [$data[0]['title'], $data[1]['title']];

		$this->assertContains($item3->get_title(), $items_titles);
		$this->assertContains($item4->get_title(), $items_titles);

	}

	/*
	* @group Documents
	*/
	function test_item_get_thumbnail() {
		$TainacanMedia = \Tainacan\Media::get_instance();
		$ItemsRepo = \Tainacan\Repositories\Items::get_instance();

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'collectionComments',
				'allow_comments' => 'closed'
			),
			true,
			true
		);
		$item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'itemComments1',
				'collection' => $collection,
			),
			true,
			true
		);

		$orig_file = './tests/attachment/tainacan.jpg';
		$test_file = '/tmp/tainacan.jpg';
		copy( $orig_file, $test_file );
		$request = new \WP_REST_Request( 'POST', '/wp/v2/media' );
		$request->set_header( 'Content-Type', 'image/jpeg' );
		$request->set_header( 'Content-Disposition', 'attachment; filename=codeispoetrywp.jpg' );
		$request->set_param( 'post', $item->get_id() );
		
		global $TAINACAN_UPLOADING_ATTACHMENT_TO_POST;
		$TAINACAN_UPLOADING_ATTACHMENT_TO_POST = $item->get_id();
		
		$request->set_body( file_get_contents( $test_file ) );
		$response = rest_get_server()->dispatch( $request );
		$data     = $response->get_data();
		unset($TAINACAN_UPLOADING_ATTACHMENT_TO_POST);
		
		$this->assertEquals( 201, $response->get_status() );
		$attachment = get_post( $data['id'] );

		$item->set_document( $attachment->ID );
		$item->set_document_type( 'attachment' );

		if( $item->validate() ) {
			$item = $ItemsRepo->update($item);
		}
		
		$thumb_id = $ItemsRepo->get_thumbnail_id_from_document($item);
		if (!is_null($thumb_id)) {
			set_post_thumbnail( $item->get_id(), (int) $thumb_id );
		}
		
		$thumbs = $item->get_thumbnail();
		foreach ( $thumbs as $thumb ) {
			if (is_array($thumb) && count($thumb) == 5) {
				$this->assertContains($thumb[4], ['V4P?:h00Rj~qM{of%MRjWBRjD%%MRjayofj[%M-;RjRj', 'LATI:i~qNG~W~qNGxaNGM|xaNGxa']);
			}
		}
	}

	public function test_rejects_non_positive_perpage() {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Paged items',
				'status' => 'publish'
			),
			true
		);

		$this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'First',
				'collection' => $collection,
				'status'     => 'publish'
			),
			true
		);

		$this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'Second',
				'collection' => $collection,
				'status'     => 'publish'
			),
			true
		);

		$route = $this->namespace . '/collection/' . $collection->get_id() . '/items';

		foreach ( array( -1, 0 ) as $perpage ) {
			$request = new \WP_REST_Request( 'GET', $route );
			$request->set_query_params( array( 'perpage' => $perpage ) );

			$response = $this->server->dispatch( $request );

			$this->assertEquals( 400, $response->get_status() );
			$this->assertEquals( 'rest_invalid_param', $response->get_data()['code'] );
		}

		$request = new \WP_REST_Request( 'GET', $route );
		$request->set_query_params( array( 'perpage' => 1 ) );

		$response = $this->server->dispatch( $request );

		$this->assertEquals( 200, $response->get_status() );
		$this->assertCount( 1, $response->get_data()['items'] );
	}

	/**
	 * Creates a published collection with three text metadata and four items whose values are:
	 *
	 *  item | color | shape  | size
	 *  -----|-------|--------|------
	 *  1    | red   | -      | big
	 *  2    | -     | square | big
	 *  3    | red   | square | small
	 *  4    | -     | -      | big
	 *
	 * @return array{collection: \Tainacan\Entities\Collection, metadata: array<string, \Tainacan\Entities\Metadatum>, items: array<int, \Tainacan\Entities\Item>}
	 */
	private function create_relation_fixtures() {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Relation fixtures',
				'status' => 'publish'
			),
			true
		);

		$metadata = [];
		foreach ( [ 'color', 'shape', 'size' ] as $name ) {
			$metadata[ $name ] = $this->tainacan_entity_factory->create_entity(
				'metadatum',
				array(
					'name'          => $name,
					'status'        => 'publish',
					'collection'    => $collection,
					'metadata_type' => 'Tainacan\Metadata_Types\Text',
				),
				true
			);
		}

		$values = [
			1 => [ 'color' => 'red', 'size' => 'big' ],
			2 => [ 'shape' => 'square', 'size' => 'big' ],
			3 => [ 'color' => 'red', 'shape' => 'square', 'size' => 'small' ],
			4 => [ 'size' => 'big' ],
		];

		$item_metadata_repository = \Tainacan\Repositories\Item_Metadata::get_instance();
		$items = [];

		foreach ( $values as $number => $item_values ) {
			$item = $this->tainacan_entity_factory->create_entity(
				'item',
				array(
					'title'      => 'Item ' . $number,
					'collection' => $collection,
					'status'     => 'publish'
				),
				true
			);

			foreach ( $item_values as $name => $value ) {
				$item_metadata = new \Tainacan\Entities\Item_Metadata_Entity( $item, $metadata[ $name ] );
				$item_metadata->set_value( $value );
				$item_metadata->validate();
				$item_metadata_repository->insert( $item_metadata );
			}

			$items[ $number ] = $item;
		}

		return [ 'collection' => $collection, 'metadata' => $metadata, 'items' => $items ];
	}

	/**
	 * Fetches the items of a collection with the given query params and returns their ids.
	 *
	 * @param \Tainacan\Entities\Collection $collection
	 * @param array $attributes Query params (metaquery, taxquery...), as the JS client sends them.
	 * @return int[]
	 */
	private function fetch_item_ids( $collection, array $attributes ) {
		// Round-trip through JSON so the params have the same shape the REST client sends
		$attributes = json_decode( wp_json_encode( $attributes ), true );

		$request = new \WP_REST_Request( 'GET', $this->namespace . '/collection/' . $collection->get_id() . '/items' );
		$request->set_query_params( $attributes );

		$response = $this->server->dispatch( $request );

		$this->assertEquals( 200, $response->get_status() );

		return array_map( function ( $item ) { return $item['id']; }, $response->get_data()['items'] );
	}

	public function test_items_metaquery_relation_or() {
		$fixtures = $this->create_relation_fixtures();
		$collection = $fixtures['collection'];
		$metadata = $fixtures['metadata'];
		$items = $fixtures['items'];

		$clauses = [
			[
				'key'     => $metadata['color']->get_id(),
				'compare' => 'LIKE',
				'value'   => 'red'
			],
			[
				'key'     => $metadata['shape']->get_id(),
				'compare' => 'LIKE',
				'value'   => 'square'
			],
		];

		// OR: union of items 1, 2 and 3
		$ids = $this->fetch_item_ids( $collection, [
			'metaquery' => array_merge( $clauses, [ 'relation' => 'OR' ] )
		] );

		$this->assertCount( 3, $ids );
		$this->assertContains( $items[1]->get_id(), $ids );
		$this->assertContains( $items[2]->get_id(), $ids );
		$this->assertContains( $items[3]->get_id(), $ids );

		// AND: intersection, only item 3
		$ids = $this->fetch_item_ids( $collection, [
			'metaquery' => array_merge( $clauses, [ 'relation' => 'AND' ] )
		] );

		$this->assertEquals( [ $items[3]->get_id() ], $ids );

		// No relation: WP_Query defaults to AND
		$ids = $this->fetch_item_ids( $collection, [ 'metaquery' => $clauses ] );

		$this->assertEquals( [ $items[3]->get_id() ], $ids );
	}

	public function test_items_nested_meta_query_group() {
		$fixtures = $this->create_relation_fixtures();
		$collection = $fixtures['collection'];
		$metadata = $fixtures['metadata'];
		$items = $fixtures['items'];

		// (color LIKE red OR shape LIKE square) AND size = big: items 1 and 2
		$ids = $this->fetch_item_ids( $collection, [
			'metaquery' => [
				[
					'relation' => 'OR',
					[
						'key'     => $metadata['color']->get_id(),
						'compare' => 'LIKE',
						'value'   => 'red'
					],
					[
						'key'     => $metadata['shape']->get_id(),
						'compare' => 'LIKE',
						'value'   => 'square'
					],
				],
				[
					'key'     => $metadata['size']->get_id(),
					'compare' => '=',
					'value'   => 'big'
				],
			]
		] );

		$this->assertCount( 2, $ids );
		$this->assertContains( $items[1]->get_id(), $ids );
		$this->assertContains( $items[2]->get_id(), $ids );
	}

	/**
	 * A numeric metadatum with an enabled filter, inside an OR group nested under a facet:
	 * (year >= 10 OR color LIKE red) AND kind = coin.
	 *
	 *  item | year | color | kind
	 *  -----|------|-------|-----
	 *  1    | 9    | blue  | coin
	 *  2    | 12   | blue  | coin
	 *  3    | 100  | green | coin
	 *  4    | 5    | red   | coin
	 *
	 * Compared as text, '9' >= '10' is true and item 1 would come back. The response also lists
	 * every clause in filters_arguments, the inner ones too, each with its group's relation.
	 */
	public function test_items_nested_meta_query_group_numeric_filter() {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Nested numeric fixtures',
				'status' => 'publish'
			),
			true
		);

		$metadata = [];
		foreach ( [ 'year' => 'Tainacan\Metadata_Types\Numeric', 'color' => 'Tainacan\Metadata_Types\Text', 'kind' => 'Tainacan\Metadata_Types\Text' ] as $name => $type ) {
			$metadata[ $name ] = $this->tainacan_entity_factory->create_entity(
				'metadatum',
				array(
					'name'          => $name,
					'status'        => 'publish',
					'collection'    => $collection,
					'metadata_type' => $type,
				),
				true
			);
		}

		$filter = $this->tainacan_entity_factory->create_entity(
			'filter',
			array(
				'name'        => 'year',
				'status'      => 'publish',
				'collection'  => $collection,
				'metadatum'   => $metadata['year'],
				'filter_type' => 'Tainacan\Filter_Types\Numeric',
			),
			true
		);
		$collection->set_filters_order( [ [ 'id' => $filter->get_id(), 'enabled' => true ] ] );
		$this->assertTrue( $collection->validate(), wp_json_encode( $collection->get_errors() ) );
		\Tainacan\Repositories\Collections::get_instance()->insert( $collection );

		$values = [
			1 => [ 'year' => 9, 'color' => 'blue' ],
			2 => [ 'year' => 12, 'color' => 'blue' ],
			3 => [ 'year' => 100, 'color' => 'green' ],
			4 => [ 'year' => 5, 'color' => 'red' ],
		];
		$item_metadata_repository = \Tainacan\Repositories\Item_Metadata::get_instance();
		$items = [];
		foreach ( $values as $number => $item_values ) {
			$items[ $number ] = $this->tainacan_entity_factory->create_entity(
				'item',
				array(
					'title'      => 'Coin ' . $number,
					'collection' => $collection,
					'status'     => 'publish'
				),
				true
			);
			foreach ( $item_values + [ 'kind' => 'coin' ] as $name => $value ) {
				$item_metadata = new \Tainacan\Entities\Item_Metadata_Entity( $items[ $number ], $metadata[ $name ] );
				$item_metadata->set_value( $value );
				$this->assertTrue( $item_metadata->validate(), wp_json_encode( $item_metadata->get_errors() ) );
				$item_metadata_repository->insert( $item_metadata );
			}
		}

		$or_criteria = [
			[
				'key'     => $metadata['year']->get_id(),
				'compare' => '>=',
				'value'   => '10'
			],
			[
				'key'     => $metadata['color']->get_id(),
				'compare' => 'LIKE',
				'value'   => 'red'
			],
		];
		$facet = [
			'key'     => $metadata['kind']->get_id(),
			'compare' => 'IN',
			'value'   => [ 'coin' ]
		];
		$expected = [ $items[2]->get_id(), $items[3]->get_id(), $items[4]->get_id() ];

		// The OR search alone, and the same search with a facet applied on top of it
		$queries = [
			'flat OR'      => [ 'relation' => 'OR' ] + $or_criteria,
			'nested group' => [ [ 'relation' => 'OR' ] + $or_criteria, $facet ],
		];
		$expected_arguments = [
			'flat OR'      => [
				$metadata['year']->get_id()  => [ 'compare' => '>=', 'type' => 'NUMERIC', 'relation' => 'OR' ],
				$metadata['color']->get_id() => [ 'compare' => 'LIKE', 'type' => 'CHAR', 'relation' => 'OR' ],
			],
			'nested group' => [
				$metadata['year']->get_id()  => [ 'compare' => '>=', 'type' => 'NUMERIC', 'relation' => 'OR' ],
				$metadata['color']->get_id() => [ 'compare' => 'LIKE', 'type' => 'CHAR', 'relation' => 'OR' ],
				$metadata['kind']->get_id()  => [ 'compare' => 'IN', 'type' => 'CHAR', 'relation' => 'AND' ],
			],
		];

		foreach ( $queries as $label => $metaquery ) {
			$request = new \WP_REST_Request( 'GET', $this->namespace . '/collection/' . $collection->get_id() . '/items' );
			$request->set_query_params( json_decode( wp_json_encode( [ 'metaquery' => $metaquery ] ), true ) );
			$response = $this->server->dispatch( $request );
			$this->assertEquals( 200, $response->get_status() );
			$data = $response->get_data();

			$ids = array_map( function ( $item ) { return $item['id']; }, $data['items'] );
			$this->assertEqualSets( $expected, $ids, "Items of the $label query" );

			$arguments = [];
			foreach ( $data['filters_arguments'] as $argument ) {
				$id = isset( $argument['metadatum']['metadatum_id'] ) ? $argument['metadatum']['metadatum_id'] : $argument['metadatum']['id'];
				$arguments[ $id ] = [
					'compare'  => $argument['compare'],
					'type'     => $argument['type'],
					'relation' => isset( $argument['relation'] ) ? $argument['relation'] : null,
				];
			}
			$this->assertEquals( $expected_arguments[ $label ], $arguments, "filters_arguments of the $label query" );
			$this->assertSame( $filter->get_id(), $data['filters_arguments'][0]['filter']['id'], "The year clause of the $label query is the one of the enabled filter" );
		}
	}

	/**
	 * Taxonomy terms per item: 1 => blue; 2 => red; 3 => red, green; 4 => green.
	 * Query: (terms LIKE "blu" OR terms LIKE "red") AND terms LIKE "green" => only item 3.
	 * The LIKE operators inside the nested group must be converted to IN, otherwise
	 * WP_Tax_Query would treat "blu"/"red" as term ids and match nothing.
	 */
	public function test_items_taxquery_relation_or_nested_with_facet() {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Tax relation fixtures',
				'status' => 'publish'
			),
			true
		);

		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'   => 'colors',
				'status' => 'publish'
			),
			true
		);

		$tax_metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'color',
				'status'                => 'publish',
				'collection'            => $collection,
				'metadata_type'         => 'Tainacan\Metadata_Types\Taxonomy',
				'metadata_type_options' => [
					'allow_new_terms' => 'yes',
					'taxonomy_id'     => $taxonomy->get_id()
				],
				'multiple'              => 'yes'
			),
			true
		);

		$item_metadata_repository = \Tainacan\Repositories\Item_Metadata::get_instance();
		$items = [];

		foreach ( [ 1 => [ 'blue' ], 2 => [ 'red' ], 3 => [ 'red', 'green' ], 4 => [ 'green' ] ] as $number => $terms ) {
			$items[ $number ] = $this->tainacan_entity_factory->create_entity(
				'item',
				array(
					'title'      => 'Item ' . $number,
					'collection' => $collection,
					'status'     => 'publish'
				),
				true
			);

			$item_metadata = new \Tainacan\Entities\Item_Metadata_Entity( $items[ $number ], $tax_metadatum );
			$item_metadata->set_value( $terms );
			$item_metadata->validate();
			$item_metadata_repository->insert( $item_metadata );
		}

		$db_identifier = $taxonomy->get_db_identifier();

		// Sanity check: the OR group alone lists items 1, 2 and 3
		$ids = $this->fetch_item_ids( $collection, [
			'taxquery' => [
				[ 'taxonomy' => $db_identifier, 'operator' => 'LIKE', 'terms' => 'blu' ],
				[ 'taxonomy' => $db_identifier, 'operator' => 'LIKE', 'terms' => 'red' ],
				'relation' => 'OR'
			]
		] );

		$this->assertCount( 3, $ids );
		$this->assertContains( $items[1]->get_id(), $ids );
		$this->assertContains( $items[2]->get_id(), $ids );
		$this->assertContains( $items[3]->get_id(), $ids );

		// Nested OR group ANDed with a facet clause
		$ids = $this->fetch_item_ids( $collection, [
			'taxquery' => [
				[
					'relation' => 'OR',
					[ 'taxonomy' => $db_identifier, 'operator' => 'LIKE', 'terms' => 'blu' ],
					[ 'taxonomy' => $db_identifier, 'operator' => 'LIKE', 'terms' => 'red' ],
				],
				[ 'taxonomy' => $db_identifier, 'operator' => 'LIKE', 'terms' => 'green' ],
			]
		] );

		$this->assertEquals( [ $items[3]->get_id() ], $ids );
	}
}

?>
