<?php

namespace Tainacan\Tests;

/**
 * @group api
 * **/
class TAINACAN_REST_Search extends TAINACAN_UnitApiTestCase {
	function setUp(): void {
		parent::setUp();
		$Tainacan_Item_Metadata = \Tainacan\Repositories\Item_Metadata::get_instance();
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();

		// Populate the database
		$author = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'              => 'Autor',
				'collection_id'     => $Tainacan_Metadata->get_default_metadata_attribute(),
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				'status'            => 'publish'
			),
			true
		);

		$keywords = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'              => 'keywords',
				'collection_id'     => $Tainacan_Metadata->get_default_metadata_attribute(),
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				'status'            => 'publish'
			),
			true
		);


		// collections:
		$this->collection_poemas = $this->tainacan_entity_factory->create_entity(
			'collection',
			[
				'name'        => 'Poemas',
				'description' => 'Poemas',
				'status'      => 'publish'
			],
			true
		);

		$taxonomy_tipo = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'            => 'Tipo',
				'description'     => 'Classificação poesia',
				'allow_insert'    => 'no',
				'status'          => 'publish',
				'collections_ids' => [$this->collection_poemas->get_id()]
			),
			true
		);

		// Create Term
		$term_poesia = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy_tipo->get_db_identifier(),
				'name'     => 'Poesia',
				'user'     => get_current_user_id(),
			),
			true
		);

		$term_soneto = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy_tipo->get_db_identifier(),
				'name'     => 'Soneto',
				'user'     => get_current_user_id(),
				'parent'   => $term_poesia->get_id()
			),
			true
		);

		$metadatum_tipo = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'              => 'tipo',
				'description'       => 'tipo',
				'collection'        => $this->collection_poemas,
				'metadata_type'  => 'Tainacan\Metadata_Types\Taxonomy',
				'metadata_type_options' => [
					'allow_new_terms' => 'yes',
					'taxonomy_id' => $taxonomy_tipo->get_id()
				],
			),
			true
		);

		//items:
		$soneto = $this->tainacan_entity_factory->create_entity(
			'item',
			[
				'status'      => 'publish',
				'collection'  => $this->collection_poemas,
				'title'       => 'Soneto de fidelidade',
				'description' => "
					De tudo ao meu amor serei atento
					Antes, e com tal zelo, e sempre, e tanto
					Que mesmo em face do maior encanto
					Dele se encante mais meu pensamento.
					
					Quero vivê-lo em cada vão momento
					E em seu louvor hei de espalhar meu canto
					E rir meu riso e derramar meu pranto
					Ao seu pesar ou seu contentamento
					
					E assim, quando mais tarde me procure
					Quem sabe a morte, angústia de quem vive
					Quem sabe a solidão, fim de quem ama
					
					Eu possa me dizer do amor (que tive):
					Que não seja imortal, posto que é chama
					Mas que seja infinito enquanto dure."
			],
			true
		);

		$dialetica = $this->tainacan_entity_factory->create_entity(
			'item',
			[
				'status'      => 'publish',
				'collection'  => $this->collection_poemas,
				'title'       => 'Dialética',
				'description' => "
					É claro que a vida é boa
					E a alegria, a única indizível emoção
					É claro que te acho linda
					Em ti bendigo o amor das coisas simples
					É claro que te amo
					E tenho tudo para ser feliz
					Mas acontece que eu sou triste"
			],
			true
		);

		$soneto_meta = new \Tainacan\Entities\Item_Metadata_Entity($soneto, $metadatum_tipo);
		$soneto_meta->set_value('Soneto');
		$soneto_meta->validate();
		$Tainacan_Item_Metadata->insert($soneto_meta);
		$this->tainacan_item_metadata_factory->create_item_metadata($soneto, $author, 'Vinícius de Moraes');

		$poesia_meta = new \Tainacan\Entities\Item_Metadata_Entity($dialetica, $metadatum_tipo);
		$poesia_meta->set_value('Poesia');
		$poesia_meta->validate();
		$Tainacan_Item_Metadata->insert($poesia_meta);
		$this->tainacan_item_metadata_factory->create_item_metadata($dialetica, $author, 'Vinícius de Moraes');


		$this->collection_frases = $this->tainacan_entity_factory->create_entity(
			'collection',
			[
				'name'        => 'Frases',
				'description' => 'Frases',
				'status'      => 'publish'
			],
			true
		);

		//items:
		$frase_1 = $this->tainacan_entity_factory->create_entity(
			'item',
			[
				'status'      => 'publish',
				'collection'  => $this->collection_frases,
				'title'       => 'Frase 1',
				'description' => "Eu estou triste como sapo na água suja"
			],
			true
		);

		$frase_2 = $this->tainacan_entity_factory->create_entity(
			'item',
			[
				'status'      => 'publish',
				'collection'  => $this->collection_frases,
				'title'       => 'Frase 2',
				'description' => "O mais importante e bonito, do mundo, é isto: que as pessoas não estão sempre iguais,
													ainda não foram terminadas - mas que elas vão sempre mudando. Afinam ou desafinam,
													verdade maior. É o que a vida me ensinou. Isso que me alegra montão."
			],
			true
		);

		$origem = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'           => 'Origem',
				'collection'     => $this->collection_frases,
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				'status'         => 'publish'
			),
			true
		);

		$this->tainacan_item_metadata_factory->create_item_metadata($frase_1, $author, 'Guimarães Rosa');
		$this->tainacan_item_metadata_factory->create_item_metadata($frase_1, $origem, 'Sagarana');

		$this->tainacan_item_metadata_factory->create_item_metadata($frase_2, $author, 'Guimarães Rosa');
		$this->tainacan_item_metadata_factory->create_item_metadata($frase_2, $origem, 'Grande sertão: Veredas');

		$this->tainacan_item_metadata_factory->create_item_metadata($soneto,    $keywords, 'poema poesia texto vinicius moraes soneto');
		$this->tainacan_item_metadata_factory->create_item_metadata($dialetica, $keywords, 'poema texto poesia vinicius moraes');
		$this->tainacan_item_metadata_factory->create_item_metadata($frase_2,   $keywords, 'texto frase veredas guimaraes rosa sertao grande');
		$this->tainacan_item_metadata_factory->create_item_metadata($frase_1,   $keywords, 'frase texto guimaraes rosa sagarana');

	}

	public function test_search() {

		$search_collection_poemas = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $this->collection_poemas->get_id() . '/items');
		$search_query = ['search' => '"Vinícius de Moraes"', 'sentence' => false];
		$search_collection_poemas->set_query_params($search_query);
		$search_response = $this->server->dispatch($search_collection_poemas);
		$items = $search_response->get_data()['items'];

		$this->assertCount(2, $items);

		$search_collection_poemas = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $this->collection_poemas->get_id() . '/items');
		$search_query = ['search' => 'Vinícius de Moraes', 'sentence' => true];
		$search_collection_poemas->set_query_params($search_query);
		$search_response = $this->server->dispatch($search_collection_poemas);
		$items = $search_response->get_data()['items'];

		$this->assertCount(2, $items);

		$search_collection_frase = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $this->collection_frases->get_id() . '/items');
		$search_query = ['search' => '"Guimarães Rosa"', 'sentence' => false];
		$search_collection_frase->set_query_params($search_query);
		$search_response = $this->server->dispatch($search_collection_frase);
		$items = $search_response->get_data()['items'];

		$this->assertCount(2, $items);

		$search_collection_frase = new \WP_REST_Request('GET', $this->namespace . '/collection/' . $this->collection_frases->get_id() . '/items');
		$search_query = ['search' => 'Guimarães Rosa', 'sentence' => true];
		$search_collection_frase->set_query_params($search_query);
		$search_response = $this->server->dispatch($search_collection_frase);
		$items = $search_response->get_data()['items'];

		$this->assertCount(2, $items);


		$search_items = new \WP_REST_Request('GET', $this->namespace . '/items');
		$search_query = ['search' => 'texto', 'sentence' => false];
		$search_items->set_query_params($search_query);
		$search_response = $this->server->dispatch($search_items);
		$items = $search_response->get_data()['items'];

		$this->assertCount(4, $items);

		$search_items = new \WP_REST_Request('GET', $this->namespace . '/items');
		$search_query = ['search' => 'texto poesia', 'sentence' => false];
		$search_items->set_query_params($search_query);
		$search_response = $this->server->dispatch($search_items);
		$items = $search_response->get_data()['items'];

		$this->assertCount(4, $items);

		$search_items = new \WP_REST_Request('GET', $this->namespace . '/items');
		$search_query = ['search' => '"texto poesia"', 'sentence' => false];
		$search_items->set_query_params($search_query);
		$search_response = $this->server->dispatch($search_items);
		$items = $search_response->get_data()['items'];

		$this->assertCount(1, $items);

		$search_items = new \WP_REST_Request('GET', $this->namespace . '/items');
		$search_query = ['search' => '"texto poesia" sagarana', 'sentence' => false];
		$search_items->set_query_params($search_query);
		$search_response = $this->server->dispatch($search_items);
		$items = $search_response->get_data()['items'];
		$this->assertCount(2, $items);
		

		$search_items = new \WP_REST_Request('GET', $this->namespace . '/items');
		$search_query = ['search' => 'infinito dure', 'sentence' => false];
		$search_items->set_query_params($search_query);
		$search_response = $this->server->dispatch($search_items);
		$items = $search_response->get_data()['items'];

		$this->assertCount(1, $items);

		
	}

	public function test_search_sentence_default() {
		$search_collection_poemas = new \WP_REST_Request( 'GET', $this->namespace . '/collection/' . $this->collection_poemas->get_id() . '/items' );
		$search_items = new \WP_REST_Request( 'GET', $this->namespace . '/items' );

		update_option( 'tainacan_option_search_match_mode', 'phrase' );
		$search_collection_poemas->set_query_params( [ 'search' => 'Vinícius de Moraes' ] );
		$search_response = $this->server->dispatch( $search_collection_poemas );
		$items = $search_response->get_data()['items'];
		$this->assertCount( 2, $items );

		update_option( 'tainacan_option_search_match_mode', 'any' );
		$search_items->set_query_params( [ 'search' => 'texto poesia' ] );
		$search_response = $this->server->dispatch( $search_items );
		$items = $search_response->get_data()['items'];
		$this->assertCount( 4, $items );

		update_option( 'tainacan_option_search_match_mode', 'all' );
		$search_items->set_query_params( [ 'search' => 'texto poesia' ] );
		$search_response = $this->server->dispatch( $search_items );
		$items = $search_response->get_data()['items'];
		$this->assertCount( 2, $items );

		$search_items->set_query_params( [ 'search' => 'texto poesia', 'sentence' => true ] );
		$search_response = $this->server->dispatch( $search_items );
		$items = $search_response->get_data()['items'];
		$this->assertCount( 1, $items );

		$search_items->set_query_params( [ 'search' => 'texto poesia', 'sentence' => false ] );
		$search_response = $this->server->dispatch( $search_items );
		$items = $search_response->get_data()['items'];
		$this->assertCount( 4, $items );

		$search_items->set_query_params( [ 'search' => 'texto poesia', 'search_mode' => 'all', 'sentence' => false ] );
		$search_response = $this->server->dispatch( $search_items );
		$items = $search_response->get_data()['items'];
		$this->assertCount( 2, $items );

		delete_option( 'tainacan_option_search_match_mode' );
		delete_option( 'tainacan_option_search_each_word_by_default' );
	}

	/**
	 * Facets receive current_query[sentence] as the query-string value "false".
	 * That must select per-word search, the same as boolean false on the items route.
	 */
	public function test_facets_per_word_sentence_query_string() {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			[
				'name'   => 'Leis',
				'status' => 'publish',
			],
			true
		);
		$title_meta = $collection->get_core_title_metadatum();

		foreach ( [ 'Lei 123', 'Lei 456', 'Decreto 456' ] as $title ) {
			$item = $this->tainacan_entity_factory->create_entity(
				'item',
				[
					'status'     => 'publish',
					'collection' => $collection,
					'title'      => $title,
				],
				true
			);
			$this->tainacan_item_metadata_factory->create_item_metadata( $item, $title_meta, $title );
		}

		$collection_id = $collection->get_id();
		$metadatum_id  = $title_meta->get_id();

		$labels = $this->facet_title_labels( $collection_id, $metadatum_id, 'Lei', 'Lei 456', 'false' );
		sort( $labels );
		$this->assertSame( [ 'Lei 123', 'Lei 456' ], $labels );
		$this->assertSame(
			[ 'Lei 123' ],
			$this->facet_title_labels( $collection_id, $metadatum_id, '123', 'Lei 456', 'false' )
		);
		$this->assertSame(
			[ 'Lei 456' ],
			$this->facet_title_labels( $collection_id, $metadatum_id, 'Lei', 'Lei 456', 'true' )
		);

		$request = new \WP_REST_Request( 'GET', $this->namespace . '/collection/' . $collection_id . '/facets/' . $metadatum_id );
		$request->set_query_params(
			[
				'search'        => 'Lei',
				'offset'        => 0,
				'number'        => 20,
				'count_items'   => 0,
				'current_query' => [
					'search'      => 'Lei 456',
					'search_mode' => 'all',
				],
			]
		);
		$response = $this->server->dispatch( $request );
		$this->assertSame( 200, $response->get_status() );
		$all_labels = array_map(
			function ( $value ) {
				return $value['label'];
			},
			$response->get_data()['values']
		);
		$this->assertSame( [ 'Lei 456' ], $all_labels );
	}

	/**
	 * orderby=relevance ranks title and description matches first and keeps
	 * creation date as the tiebreak. Title and the default date sort stay
	 * plain sorts, including while a textual search is active.
	 */
	public function test_search_relevance_ranks_title_before_metadata() {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			[
				'name'   => 'Leis ordenadas',
				'status' => 'publish',
			],
			true
		);
		$note = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			[
				'name'          => 'Nota',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			],
			true
		);

		$created = array();
		foreach ( array( 'Lei 456', 'Decreto 456', 'Lei 123' ) as $title ) {
			$created[ $title ] = $this->tainacan_entity_factory->create_entity(
				'item',
				[
					'status'     => 'publish',
					'collection' => $collection,
					'title'      => $title,
				],
				true
			);
		}
		$other = $this->tainacan_entity_factory->create_entity(
			'item',
			[
				'status'      => 'publish',
				'collection'  => $collection,
				'title'       => 'Outro registro',
				'description' => '',
			],
			true
		);
		$this->tainacan_item_metadata_factory->create_item_metadata( $other, $note, 'menciona Lei e tambem 456' );

		// Distinct dates, so the relevance tiebreak is the date direction and not the item ID.
		$dates = array(
			'Lei 456'     => '2020-01-01 00:00:00',
			'Decreto 456' => '2020-01-02 00:00:00',
			'Lei 123'     => '2020-01-03 00:00:00',
		);
		foreach ( $dates as $title => $mysql_date ) {
			wp_update_post(
				array(
					'ID'            => $created[ $title ]->get_id(),
					'post_date'     => $mysql_date,
					'post_date_gmt' => get_gmt_from_date( $mysql_date ),
				)
			);
		}
		wp_update_post(
			array(
				'ID'            => $other->get_id(),
				'post_date'     => '2020-01-04 00:00:00',
				'post_date_gmt' => get_gmt_from_date( '2020-01-04 00:00:00' ),
			)
		);

		$by_date = $this->search_collection_titles( $collection->get_id(), 'Lei 456', array() );
		$this->assertSame(
			array( 'Outro registro', 'Lei 123', 'Decreto 456', 'Lei 456' ),
			$by_date
		);
		$this->assertSame(
			$by_date,
			$this->search_collection_titles(
				$collection->get_id(),
				'Lei 456',
				array(
					'orderby' => 'date',
					'order'   => 'desc',
				)
			)
		);

		$by_relevance = $this->search_collection_titles(
			$collection->get_id(),
			'Lei 456',
			array(
				'orderby' => 'relevance',
				'order'   => 'desc',
			)
		);
		$this->assertSame(
			array( 'Lei 456', 'Lei 123', 'Decreto 456', 'Outro registro' ),
			$by_relevance
		);
		$this->assertSame(
			array( 'Lei 456', 'Decreto 456', 'Lei 123', 'Outro registro' ),
			$this->search_collection_titles(
				$collection->get_id(),
				'Lei 456',
				array(
					'orderby' => 'relevance',
					'order'   => 'asc',
				)
			)
		);

		update_option( 'tainacan_option_enable_search_relevance', '' );
		$disabled = $this->search_collection_titles(
			$collection->get_id(),
			'Lei 456',
			array(
				'orderby' => 'relevance',
				'order'   => 'desc',
			)
		);
		delete_option( 'tainacan_option_enable_search_relevance' );
		$this->assertSame( $by_date, $disabled );

		$by_title = $this->search_collection_titles(
			$collection->get_id(),
			'Lei 456',
			array(
				'orderby' => 'title',
				'order'   => 'asc',
			)
		);
		$this->assertSame(
			array( 'Decreto 456', 'Lei 123', 'Lei 456', 'Outro registro' ),
			$by_title
		);

		unset( $created );
	}

	/**
	 * Titles returned by a per-word search in this collection, in result order.
	 *
	 * @param int                  $collection_id Collection ID.
	 * @param string               $search        Textual search.
	 * @param array<string,mixed>  $args          Extra query args, such as orderby.
	 * @return string[]
	 */
	private function search_collection_titles( $collection_id, $search, $args ) {
		$request = new \WP_REST_Request( 'GET', $this->namespace . '/collection/' . $collection_id . '/items' );
		$request->set_query_params(
			array_merge(
				array(
					'search'   => $search,
					'sentence' => false,
					'perpage'  => 20,
				),
				$args
			)
		);
		$response = $this->server->dispatch( $request );
		$this->assertSame( 200, $response->get_status() );

		return array_map(
			function ( $item ) {
				return $item['title'];
			},
			$response->get_data()['items']
		);
	}

	/**
	 * Title facet labels for a textual search, with sentence passed as a query-string value.
	 *
	 * @param int    $collection_id Collection ID.
	 * @param int    $metadatum_id  Title metadatum ID.
	 * @param string $facet_search  Text typed in the facet.
	 * @param string $items_search  Current textual search.
	 * @param string $sentence      Query-string sentence value, "true" or "false".
	 * @return string[]
	 */
	private function facet_title_labels( $collection_id, $metadatum_id, $facet_search, $items_search, $sentence ) {
		$request = new \WP_REST_Request( 'GET', $this->namespace . '/collection/' . $collection_id . '/facets/' . $metadatum_id );
		$request->set_query_params(
			[
				'search'        => $facet_search,
				'offset'        => 0,
				'number'        => 20,
				'count_items'   => 0,
				'current_query' => [
					'search'   => $items_search,
					'sentence' => $sentence,
				],
			]
		);
		$response = $this->server->dispatch( $request );
		$this->assertSame( 200, $response->get_status() );

		return array_map(
			function ( $value ) {
				return $value['label'];
			},
			$response->get_data()['values']
		);
	}

	/**
	 * Terms of a private taxonomy metadatum must not be matched by the search of users
	 * who cannot read private metadata, while terms of public taxonomy metadata still are.
	 *
	 * @see https://github.com/tainacan/tainacan/issues/1125
	 */
	public function test_private_taxonomy_metadata_is_not_searched_without_permission() {
		$soneto    = $this->item_titled( 'Soneto de fidelidade' );
		$dialetica = $this->item_titled( 'Dialética' );

		$this->set_taxonomy_value( $soneto, $this->create_taxonomy_metadatum( 'Acervo interno', 'private' ), 'My taxonomy 001' );
		$this->set_taxonomy_value( $dialetica, $this->create_taxonomy_metadatum( 'Acervo aberto', 'publish' ), 'Publico 001' );

		wp_set_current_user( 0 );
		$this->assertCount( 0, $this->search_poemas( 'My taxonomy 001' ), 'Term of a private taxonomy metadatum leaked to an anonymous user' );
		$this->assertCount( 1, $this->search_poemas( 'Publico 001' ), 'Term of a public taxonomy metadatum must still be searchable' );
		$this->assertCount( 1, $this->search_poemas( 'Soneto de fidelidade' ) );

		wp_set_current_user( $this->user_id );
		$this->assertCount( 1, $this->search_poemas( 'My taxonomy 001' ), 'Users who can read private metadata still find the term' );
	}

	/**
	 * Values of a public metadatum that a visitor cannot read, because its section or its
	 * compound parent is private, must not be matched by that visitor's search, logged in or not.
	 *
	 * Metadata::fetch_by_collection() already leaves these metadata out, which is why the
	 * item page does not show the values and why taxonomy terms in the same situation are
	 * not matched. Only the text values were still being found.
	 */
	public function test_metadata_hidden_by_section_or_parent_is_not_searched() {
		$soneto    = $this->item_titled( 'Soneto de fidelidade' );
		$dialetica = $this->item_titled( 'Dialética' );

		$private_section = $this->tainacan_entity_factory->create_entity(
			'Metadata_Section',
			[
				'name'       => 'Internal',
				'collection' => $this->collection_poemas,
				'status'     => 'private',
			],
			true
		);
		$in_section      = $this->create_text_metadatum( 'In private section', [ 'metadata_section_id' => $private_section->get_id() ] );
		$this->set_text_value( $soneto, $in_section, 'Section value 001' );

		$private_compound = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			[
				'name'          => 'Private compound',
				'collection'    => $this->collection_poemas,
				'metadata_type' => 'Tainacan\Metadata_Types\Compound',
				'status'        => 'private',
			],
			true
		);
		$child            = $this->create_text_metadatum( 'Child of private compound', [ 'parent' => $private_compound->get_id() ] );
		// The value is written directly: only its presence in the postmeta matters to the search.
		add_post_meta( $soneto->get_id(), (string) $child->get_id(), 'Compound value 001' );

		$public_compound = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			[
				'name'          => 'Public compound',
				'collection'    => $this->collection_poemas,
				'metadata_type' => 'Tainacan\Metadata_Types\Compound',
				'status'        => 'publish',
			],
			true
		);
		$public_child    = $this->create_text_metadatum( 'Child of public compound', [ 'parent' => $public_compound->get_id() ] );
		add_post_meta( $dialetica->get_id(), (string) $public_child->get_id(), 'Public child value 001' );

		$public = $this->create_text_metadatum( 'Public', [] );
		$this->set_text_value( $dialetica, $public, 'Public value 001' );

		$private = $this->create_text_metadatum( 'Private', [ 'status' => 'private' ] );
		$this->set_text_value( $dialetica, $private, 'Private value 001' );

		// A relationship in a private section must not match through the title of the related item.
		$related = $this->tainacan_entity_factory->create_entity(
			'item',
			[
				'title'      => 'Related title 001',
				'status'     => 'publish',
				'collection' => $this->collection_poemas,
			],
			true
		);
		$relationship = $this->create_text_metadatum(
			'Relationship in private section',
			[
				'metadata_type'         => 'Tainacan\Metadata_Types\Relationship',
				'metadata_section_id'   => $private_section->get_id(),
				'metadata_type_options' => [ 'collection_id' => $this->collection_poemas->get_id() ],
			]
		);
		add_post_meta( $soneto->get_id(), (string) $relationship->get_id(), (string) $related->get_id() );

		// Metadata that do not belong to the collection itself must keep being searched.
		$repository_level = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			[
				'name'          => 'Repository level',
				'collection_id' => 'default',
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			],
			true
		);
		add_post_meta( $dialetica->get_id(), (string) $repository_level->get_id(), 'Repository value 001' );

		$child_collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			[
				'name'   => 'Child of poems',
				'status' => 'publish',
				'parent' => $this->collection_poemas->get_id(),
			],
			true
		);
		$child_item       = $this->tainacan_entity_factory->create_entity(
			'item',
			[
				'title'      => 'Item of the child collection',
				'status'     => 'publish',
				'collection' => $child_collection,
			],
			true
		);
		add_post_meta( $child_item->get_id(), (string) $public->get_id(), 'Inherited value 001' );

		wp_set_current_user( 0 );
		$this->assertCount( 0, $this->search_poemas( 'Section value 001' ), 'Value in a private section leaked to an anonymous search' );
		$this->assertCount( 0, $this->search_poemas( 'Compound value 001' ), 'Value under a private compound leaked to an anonymous search' );
		$this->assertCount( 1, $this->search_poemas( 'Public value 001' ), 'Value of a public metadatum must still be searchable' );
		$this->assertCount( 1, $this->search_poemas( 'Public child value 001' ), 'Value under a public compound must still be searchable' );
		$this->assertCount( 1, $this->search_poemas( 'Soneto de fidelidade' ) );
		$this->assertSame( [ 'Related title 001' ], wp_list_pluck( $this->search_poemas( 'Related title 001' ), 'title' ), 'Relationship in a private section leaked to an anonymous search' );
		$this->assertCount( 1, $this->search_poemas( 'Repository value 001' ), 'Value of a repository-level metadatum must still be searchable' );

		$request = new \WP_REST_Request( 'GET', $this->namespace . '/collection/' . $child_collection->get_id() . '/items' );
		$request->set_query_params( [ 'search' => 'Inherited value 001', 'sentence' => true ] );
		$this->assertCount( 1, $this->server->dispatch( $request )->get_data()['items'], 'Value of a metadatum inherited from the parent collection must still be searchable' );

		// Being logged in is not enough: these users can read the items, not the private sections or metadata.
		foreach ( [ 'subscriber', 'tainacan-author' ] as $role ) {
			wp_set_current_user( $this->factory()->user->create( [ 'role' => $role ] ) );
			$this->assertCount( 0, $this->search_poemas( 'Section value 001' ), "Value in a private section leaked to a $role" );
			$this->assertCount( 0, $this->search_poemas( 'Compound value 001' ), "Value under a private compound leaked to a $role" );
			$this->assertCount( 0, $this->search_poemas( 'Private value 001' ), "Value of a private metadatum leaked to a $role" );
			$this->assertSame( [ 'Related title 001' ], wp_list_pluck( $this->search_poemas( 'Related title 001' ), 'title' ), "Relationship in a private section leaked to a $role" );
			$this->assertCount( 1, $this->search_poemas( 'Public value 001' ), "A $role must still find the value of a public metadatum" );
			$this->assertCount( 1, $this->search_poemas( 'Public child value 001' ), "A $role must still find the value under a public compound" );
			$this->assertCount( 1, $this->search_poemas( 'Repository value 001' ), "A $role must still find the value of a repository-level metadatum" );
		}

		wp_set_current_user( $this->user_id );
		$this->assertCount( 1, $this->search_poemas( 'Private value 001' ), 'Users who can read private metadata still find the value of a private metadatum' );
		$this->assertCount( 2, $this->search_poemas( 'Related title 001' ), 'Users who can read private sections still find the item through the relationship' );
		$this->assertCount( 1, $this->search_poemas( 'Section value 001' ), 'Users who can read private sections still find the value' );
		$this->assertCount( 1, $this->search_poemas( 'Compound value 001' ), 'Users who can read private metadata still find the value' );
	}

	/**
	 * The search of every user also matches the control metadata, the indexed content of the
	 * document and the address of a URL document, and nothing else stored in the postmeta.
	 * The raw document is searched only for a URL: a text document is found through its index.
	 */
	public function test_search_matches_the_same_item_fields_for_every_user() {
		$items     = \Tainacan\Repositories\Items::get_instance();
		$soneto    = $this->item_titled( 'Soneto de fidelidade' );
		$dialetica = $this->item_titled( 'Dialética' );

		$soneto->set_document_type( 'url' );
		$soneto->set_document( 'https://archive.example.org/sonnet-page' );
		$this->assertTrue( $soneto->validate(), wp_json_encode( $soneto->get_errors() ) );
		$items->insert( $soneto );

		// A text document longer than the index: the index keeps the first sentence only,
		// and the second one stays in the raw document, which is not searched.
		$elegia = $this->tainacan_entity_factory->create_entity(
			'item',
			[
				'status'        => 'publish',
				'collection'    => $this->collection_poemas,
				'title'         => 'Elegia',
				'document_type' => 'text',
				'document'      => 'Opening line 001. Closing line 001.',
			],
			true
		);
		update_option( 'tainacan_option_document_content_index_max_characters', strlen( 'Opening line 001.' ) );
		$items->generate_index_content( $elegia );
		delete_option( 'tainacan_option_document_content_index_max_characters' );
		$this->assertSame( 'Opening line 001.', get_post_meta( $elegia->get_id(), \Tainacan\Media::$content_index_meta, true ) );
		$this->assertSame( 'Opening line 001. Closing line 001.', get_post_meta( $elegia->get_id(), 'document', true ) );

		// What an attachment document leaves in the postmeta: its id and its indexed content.
		update_post_meta( $dialetica->get_id(), 'document', '987654321' );
		update_post_meta( $dialetica->get_id(), \Tainacan\Media::$content_index_meta, 'Indexed content 001' );
		update_post_meta( $dialetica->get_id(), '_some_plugin_key', 'Internal value 001' );

		$control = [];
		foreach ( \Tainacan\Repositories\Metadata::get_instance()->fetch( [ 'include_control_metadata_types' => true, 'metadata_type' => 'Tainacan\Metadata_Types\Control' ], 'OBJECT' ) as $metadatum ) {
			$control[ $metadatum->get_metadata_type_options()['control_metadatum'] ] = (string) $metadatum->get_id();
		}
		$this->assertEqualSets( [ 'document_type', 'collection_id', 'has_thumbnail' ], array_keys( $control ) );
		foreach ( $control as $name => $id ) {
			update_post_meta( $dialetica->get_id(), $id, "Control $name 001" );
		}

		$users = [
			'anonymous'     => 0,
			'subscriber'    => $this->factory()->user->create( [ 'role' => 'subscriber' ] ),
			'administrator' => $this->user_id,
		];
		foreach ( $users as $name => $user_id ) {
			wp_set_current_user( $user_id );
			$this->assertSame( [ 'Soneto de fidelidade' ], wp_list_pluck( $this->search_poemas( 'archive.example.org/sonnet' ), 'title' ), "URL document, $name" );
			$this->assertSame( [ 'Dialética' ], wp_list_pluck( $this->search_poemas( 'Indexed content 001' ), 'title' ), "Indexed content, $name" );
			$this->assertSame( [ 'Elegia' ], wp_list_pluck( $this->search_poemas( 'Opening line 001' ), 'title' ), "Indexed content of a text document, $name" );
			$this->assertCount( 0, $this->search_poemas( 'Closing line 001' ), "Text document past the index, $name" );
			foreach ( array_keys( $control ) as $control_name ) {
				$this->assertSame( [ 'Dialética' ], wp_list_pluck( $this->search_poemas( "Control $control_name 001" ), 'title' ), "Control metadatum $control_name, $name" );
			}
			$this->assertCount( 0, $this->search_poemas( '987654321' ), "Attachment id of the document, $name" );
			$this->assertCount( 0, $this->search_poemas( 'Internal value 001' ), "Key that is not a metadatum, $name" );
		}
	}

	/**
	 * Creates a text metadatum in the poems collection.
	 *
	 * @param string $name Metadatum name.
	 * @param array  $args Other attributes.
	 * @return \Tainacan\Entities\Metadatum
	 */
	private function create_text_metadatum( $name, $args ) {
		return $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array_merge(
				[
					'name'          => $name,
					'collection'    => $this->collection_poemas,
					'metadata_type' => 'Tainacan\Metadata_Types\Text',
					'status'        => 'publish',
				],
				$args
			),
			true
		);
	}

	/**
	 * Sets the value of a text metadatum.
	 *
	 * @param \Tainacan\Entities\Item      $item      Item.
	 * @param \Tainacan\Entities\Metadatum $metadatum Text metadatum.
	 * @param string                       $value     Value.
	 */
	private function set_text_value( $item, $metadatum, $value ) {
		$item_metadata = new \Tainacan\Entities\Item_Metadata_Entity( $item, $metadatum );
		$item_metadata->set_value( $value );
		$this->assertTrue( $item_metadata->validate(), 'Could not set value: ' . print_r( $item_metadata->get_errors(), true ) );
		\Tainacan\Repositories\Item_Metadata::get_instance()->insert( $item_metadata );
	}

	/**
	 * Creates a taxonomy plus a taxonomy metadatum (accepting new terms) in the poems collection.
	 *
	 * @param string $name   Taxonomy and metadatum name.
	 * @param string $status Metadatum status.
	 * @return \Tainacan\Entities\Metadatum
	 */
	private function create_taxonomy_metadatum( $name, $status ) {
		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'            => $name,
				'allow_insert'    => 'yes',
				'status'          => 'publish',
				'collections_ids' => [ $this->collection_poemas->get_id() ],
			),
			true
		);

		return $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => $name,
				'collection'            => $this->collection_poemas,
				'metadata_type'         => 'Tainacan\Metadata_Types\Taxonomy',
				'status'                => $status,
				'metadata_type_options' => [
					'allow_new_terms' => 'yes',
					'taxonomy_id'     => $taxonomy->get_id(),
				],
			),
			true
		);
	}

	/**
	 * Assigns a (new) term to an item through a taxonomy metadatum.
	 *
	 * @param \Tainacan\Entities\Item      $item      Item.
	 * @param \Tainacan\Entities\Metadatum $metadatum Taxonomy metadatum.
	 * @param string                       $term_name Term to create and assign.
	 */
	private function set_taxonomy_value( $item, $metadatum, $term_name ) {
		$item_metadata = new \Tainacan\Entities\Item_Metadata_Entity( $item, $metadatum );
		$item_metadata->set_value( $term_name );
		$this->assertTrue( $item_metadata->validate(), 'Could not assign term ' . $term_name . ': ' . print_r( $item_metadata->get_errors(), true ) );
		\Tainacan\Repositories\Item_Metadata::get_instance()->insert( $item_metadata );
	}

	/**
	 * Finds an item of the poems collection by its title.
	 *
	 * @param string $title Item title.
	 * @return \Tainacan\Entities\Item
	 */
	private function item_titled( $title ) {
		$items = \Tainacan\Repositories\Items::get_instance()->fetch( [ 'posts_per_page' => -1 ], $this->collection_poemas, 'OBJECT' );
		foreach ( $items as $item ) {
			if ( $item->get_title() === $title ) {
				return $item;
			}
		}
		$this->fail( 'Item not found: ' . $title );
	}

	/**
	 * The items response lists the words that took part in the search, the excluded
	 * ones and the ones WordPress ignored, so the UI can explain the result.
	 */
	public function test_items_response_reports_search_terms() {
		$url = $this->namespace . '/collection/' . $this->collection_poemas->get_id() . '/items';
		$get = function ( $params ) use ( $url ) {
			$request = new \WP_REST_Request( 'GET', $url );
			$request->set_query_params( $params );
			return $this->server->dispatch( $request )->get_data();
		};

		$data = $get( [ 'search' => 'texto poesia', 'search_mode' => 'all' ] );
		$this->assertSame( [ 'texto', 'poesia' ], $data['search']['terms'] );
		$this->assertSame( [], $data['search']['excluded'] );
		$this->assertSame( [], $data['search']['ignored'] );

		$data = $get( [ 'search' => 'texto -poesia', 'search_mode' => 'all' ] );
		$this->assertSame( [ 'texto' ], $data['search']['terms'] );
		$this->assertSame( [ 'poesia' ], $data['search']['excluded'] );

		$data = $get( [ 'search' => '"texto poesia"', 'search_mode' => 'all' ] );
		$this->assertSame( [ 'texto poesia' ], $data['search']['terms'] );
		$this->assertSame( [], $data['search']['ignored'] );

		$data = $get( [ 'search' => 'texto poesia', 'search_mode' => 'phrase' ] );
		$this->assertSame( [], $data['search']['ignored'] );

		$data = $get( [] );
		$this->assertArrayNotHasKey( 'search', $data );

		$query  = new \WP_Query();
		$method = new \ReflectionMethod( $query, 'get_search_stopwords' );
		$method->setAccessible( true );
		$stopword = '';
		foreach ( $method->invoke( $query ) as $candidate ) {
			if ( strlen( $candidate ) > 1 ) {
				$stopword = $candidate;
				break;
			}
		}
		if ( '' === $stopword ) {
			$this->markTestSkipped( 'This locale has no usable stopword.' );
		}

		$data = $get( [ 'search' => 'texto ' . $stopword, 'search_mode' => 'all' ] );
		$this->assertSame( [ 'texto' ], $data['search']['terms'] );
		$this->assertSame( [ $stopword ], $data['search']['ignored'] );

		// Only stopwords: WordPress keeps the raw search as one term, nothing is reported as ignored.
		$data = $get( [ 'search' => $stopword . ' ' . $stopword, 'search_mode' => 'all' ] );
		$this->assertSame( [], $data['search']['ignored'] );
	}

	/**
	 * Searches the poems collection through the REST API with an exact sentence.
	 *
	 * @param string $search Search sentence.
	 * @return array Items of the response.
	 */
	private function search_poemas( $search ) {
		$request = new \WP_REST_Request( 'GET', $this->namespace . '/collection/' . $this->collection_poemas->get_id() . '/items' );
		$request->set_query_params( [ 'search' => $search, 'sentence' => true ] );
		return $this->server->dispatch( $request )->get_data()['items'];
	}
}