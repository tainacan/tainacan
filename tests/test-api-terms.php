<?php

namespace Tainacan\Tests;

/**
 * @group api
 */
class TAINACAN_REST_Terms extends TAINACAN_UnitApiTestCase {

	public function test_create_term(){
		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'         => '1genero',
				'description'  => 'tipos de musica',
				'allow_insert' => 'yes',
				'status'       => 'publish'
			),
			true
		);

		$request = new \WP_REST_Request(
			'POST', $this->namespace . '/taxonomy/' . $taxonomy->get_id() . '/terms'
		);

		$term = json_encode([
			'name' => 'Termo teste',
			'user' => get_current_user_id()
		]);

		$request->set_body($term);

		$response = $this->server->dispatch($request);

		$data = $response->get_data();

		$this->assertEquals('Termo teste', $data['name']);
		$this->assertEquals($taxonomy->get_db_identifier(), $data['taxonomy']);
	}

	public function test_create_term_does_not_leak_previous_fields(){
		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'         => 'genres',
				'description'  => 'music genres',
				'allow_insert' => 'yes',
				'status'       => 'publish'
			),
			true
		);

		$parent = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'Parent term',
				'user'     => get_current_user_id(),
			),
			true
		);

		// First term with a parent and a description.
		$first_json = json_encode([
			'name'        => 'First term',
			'parent'      => $parent->get_term_id(),
			'description' => 'kept description',
			'user'        => get_current_user_id()
		]);
		$request = new \WP_REST_Request( 'POST', $this->namespace . '/taxonomy/' . $taxonomy->get_id() . '/terms' );
		$request->set_body( $first_json );
		$first = $this->server->dispatch( $request )->get_data();
		$this->assertEquals( 'First term', $first['name'] );

		// Second term without parent/description. It must not inherit them.
		$second_json = json_encode([
			'name' => 'Second term',
			'user' => get_current_user_id()
		]);
		$request2 = new \WP_REST_Request( 'POST', $this->namespace . '/taxonomy/' . $taxonomy->get_id() . '/terms' );
		$request2->set_body( $second_json );
		$second = $this->server->dispatch( $request2 )->get_data();

		$this->assertEquals( 'Second term', $second['name'] );
		$this->assertEquals( 0, (int) $second['parent'] );
	}

	public function test_delete(){

		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'         => '1genero',
				'description'  => 'tipos de musica',
				'allow_insert' => 'yes',
				'status'       => 'publish'
			),
			true
		);

		$term = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'Rock',
				'user'     => get_current_user_id(),
			),
			true
		);

		$request = new \WP_REST_Request('DELETE', $this->namespace . '/taxonomy/' . $taxonomy->get_id() . '/terms/' . $term->get_term_id());

		$response = $this->server->dispatch($request);

		$data = $response->get_data();

		$this->assertTrue($data);

		$term = get_term($term->get_term_id());

		$this->assertNull($term);
	}

	public function test_update_term(){
		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'         => '1genero',
				'description'  => 'tipos de musica',
				'allow_insert' => 'yes',
				'status'       => 'publish'
			),
			true
		);

		$term = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'Rock',
				'user'     => get_current_user_id(),
			),
			true
		);

		$new_attributes = json_encode([
			'name' => 'Trap',
			'user' => 7
		]);

		$request = new \WP_REST_Request(
			'PATCH', $this->namespace . '/taxonomy/' . $taxonomy->get_id() . '/terms/' . $term->get_term_id()
		);

		$request->set_body($new_attributes);

		$response = $this->server->dispatch($request);

		$data = $response->get_data();

		$this->assertNotEquals('Rock', $data['name']);
		$this->assertEquals('Trap', $data['name']);
		$this->assertEquals(7, $data['user']);

		$this->assertEquals($taxonomy->get_db_identifier(), $data['taxonomy']);
	}

	public function test_fetch_terms(){
		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'         => 'Gender',
				'description'  => 'Music types',
				'allow_insert' => 'yes',
				'status'       => 'publish'
			),
			true
		);

		$term1 = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'Rock',
				'user'     => get_current_user_id(),
			),
			true
		);

		$term2 = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'Trap',
				'user'     => get_current_user_id(),
			),
			true
		);

		$request = new \WP_REST_Request(
			'GET', $this->namespace . '/taxonomy/' . $taxonomy->get_id() . '/terms'
		);

		$request->set_query_params([
			'hideempty' => false
		]);

		$response = $this->server->dispatch($request);

		$data = $response->get_data();

		$terms_name = [$data[0]['name'], $data[1]['name']];

		$this->assertContains('Rock', $terms_name);
		$this->assertContains('Trap', $terms_name);

		#### FETCH A TERM ####

		$request = new \WP_REST_Request(
			'GET', $this->namespace  . '/taxonomy/' . $taxonomy->get_id() . '/terms/' . $term2->get_term_id()
		);

		$response = $this->server->dispatch($request);

		$data = $response->get_data();

		$this->assertEquals('Trap', $data['name']);

		$request = new \WP_REST_Request(
			'GET', $this->namespace . '/taxonomy/' . $taxonomy->get_id() . '/terms'
		);
		$request->set_query_params([
			'hideempty' => false,
			'include' => [$term2->get_term_id()]
		]);
		$response = $this->server->dispatch($request);
		$data = $response->get_data();
		$this->assertEquals(1, sizeof($data));

		$request = new \WP_REST_Request(
			'GET', $this->namespace . '/taxonomy/' . $taxonomy->get_id() . '/terms'
		);
		$request->set_query_params([
			'hideempty' => false,
			'include' => [$term1->get_term_id(), $term2->get_term_id()]
		]);
		$response = $this->server->dispatch($request);
		$data = $response->get_data();
		$this->assertEquals(2, sizeof($data));
	}
	
	
	function test_terms_of_draft_taxonomy() {
		
		$taxonomy = $this->tainacan_entity_factory->create_entity(
        	'taxonomy',
	        array(
	        	'name'         => 'genero',
		        'description'  => 'tipos de musica',
		        'allow_insert' => 'yes',
				'status'       => 'auto-draft'
	        ),
	        true
        );
		
		$Tainacan_Taxonomies = \Tainacan\Repositories\Taxonomies::get_instance();
		$Tainacan_Terms = \Tainacan\Repositories\Terms::get_instance();
		
		$new_attributes = [
			'hideempty' => false,
		];
		$request = new \WP_REST_Request(
			'GET', $this->namespace  . '/taxonomy/' . $taxonomy->get_id() . '/terms'
		);
		
		$request->set_query_params($new_attributes);
		
		$response = $this->server->dispatch($request);
		
		$data = $response->get_data();
		
		$this->assertEquals(0, sizeof($data), 'new auto draft taxonomy should return 0 terms');
		
	}

	function test_term_cover_page_id() {
		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'         => 'genero',
				'description'  => 'tipos de musica',
				'allow_insert' => 'yes',
				'status'       => 'publish'
			),
			true
		);

		// Create a mock page to use as cover page
		$cover_page_id = $this->factory->post->create([
			'post_type' => 'page',
			'post_title' => 'Cover Page for Term'
		]);

		$request = new \WP_REST_Request(
			'POST', $this->namespace . '/taxonomy/' . $taxonomy->get_id() . '/terms'
		);

		$term = json_encode([
			'name' => 'Termo com Cover Page',
			'user' => get_current_user_id(),
			'cover_page_id' => $cover_page_id
		]);

		$request->set_body($term);
		$response = $this->server->dispatch($request);
		$data = $response->get_data();

		$this->assertEquals('Termo com Cover Page', $data['name']);
		$this->assertEquals($cover_page_id, $data['cover_page_id']);

		// Fetch the term from repository to verify database persistence
		$repository = \Tainacan\Repositories\Terms::get_instance();
		$fetched_term = $repository->fetch($data['id'], $taxonomy->get_db_identifier());
		$this->assertEquals($cover_page_id, $fetched_term->get_cover_page_id());
	}

	/**
	 * A user who cannot edit the taxonomy may only create a term through an item
	 * they can edit. A non-numeric or unknown item_id must be refused with 403,
	 * not reach $item->can_edit() on a non-item and fail with 500.
	 */
	public function test_create_term_with_invalid_item_id_is_forbidden() {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Terms permission collection',
				'status' => 'publish'
			),
			true
		);

		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'         => 'Terms permission taxonomy',
				'allow_insert' => 'yes',
				'status'       => 'publish'
			),
			true
		);

		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'Terms permission metadatum',
				'status'                => 'publish',
				'collection'            => $collection,
				'metadata_type'         => 'Tainacan\Metadata_Types\Taxonomy',
				'metadata_type_options' => [
					'allow_new_terms' => 'yes',
					'taxonomy_id'     => $taxonomy->get_id()
				]
			),
			true
		);

		$subscriber = $this->factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber );

		foreach ( array( 'not-a-number', 999999 ) as $item_id ) {
			$request = new \WP_REST_Request(
				'POST', $this->namespace . '/taxonomy/' . $taxonomy->get_id() . '/terms'
			);
			$request->set_body( wp_json_encode( array(
				'name'         => 'Term from item ' . $item_id,
				'metadatum_id' => $metadatum->get_id(),
				'item_id'      => $item_id
			) ) );

			$response = $this->server->dispatch( $request );

			$this->assertEquals( 403, $response->get_status(), 'item_id ' . $item_id );
		}
	}
}

?>