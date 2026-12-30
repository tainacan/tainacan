<?php

namespace Tainacan\Tests;

/**
 * Per-term search clauses: WordPress tokens, relationship EXISTS, id rows left out.
 *
 * @group search
 */
class Test_Search_Clauses extends TAINACAN_UnitTestCase {

	private function collection() {
		return $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Search clauses',
				'status' => 'publish',
			),
			true
		);
	}

	private function item( $collection, $title, $args = array() ) {
		return $this->tainacan_entity_factory->create_entity(
			'item',
			array_merge(
				array(
					'title'      => $title,
					'status'     => 'publish',
					'collection' => $collection,
				),
				$args
			),
			true
		);
	}

	private function text_metadatum( $collection, $name, $status = 'publish' ) {
		return $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => $name,
				'status'        => $status,
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
			),
			true
		);
	}

	/**
	 * @param \Tainacan\Entities\Collection $collection Collection to search.
	 * @param string                         $search     Search text.
	 * @param bool|string                    $sentence   Sentence query var.
	 * @return int[]
	 */
	private function item_ids( $collection, $search, $sentence, $statuses = null ) {
		if ( null === $statuses ) {
			$statuses = array( 'publish', 'private', 'draft' );
		}
		$query = new \WP_Query( array(
			'post_type'      => array( $collection->get_db_identifier() ),
			's'              => $search,
			'sentence'       => $sentence,
			'posts_per_page' => -1,
			'post_status'    => $statuses,
			'fields'         => 'ids',
		) );
		$ids = array_map( 'intval', $query->posts );
		sort( $ids );
		return $ids;
	}

	private function stopword() {
		$query = new \WP_Query();
		$method = new \ReflectionMethod( $query, 'get_search_stopwords' );
		$method->setAccessible( true );
		$stopwords = $method->invoke( $query );
		foreach ( $stopwords as $stopword ) {
			if ( strlen( $stopword ) > 2 ) {
				return $stopword;
			}
		}
		$this->markTestSkipped( 'This locale has no stopword long enough to tokenize.' );
	}

	public function test_per_word_search_matches_any_word() {
		$collection = $this->collection();
		$alpha = $this->item( $collection, 'zelda only' );
		$beta = $this->item( $collection, 'maracatu only' );

		$ids = $this->item_ids( $collection, 'zelda maracatu', false );

		$this->assertContains( $alpha->get_id(), $ids );
		$this->assertContains( $beta->get_id(), $ids );
	}

	public function test_phrase_search_trims_spaces_and_quotes() {
		$collection = $this->collection();
		$item = $this->item( $collection, 'cerrado' );

		$spaced = $this->item_ids( $collection, 'cerrado ', true );
		$this->assertContains( $item->get_id(), $spaced );

		$quoted = $this->item_ids( $collection, '"cerrado"', true );
		$this->assertContains( $item->get_id(), $quoted );
	}

	public function test_phrase_search_keeps_the_whole_string() {
		$collection = $this->collection();
		$phrase = $this->item( $collection, 'zelda maracatu' );
		$single = $this->item( $collection, 'zelda only' );

		$ids = $this->item_ids( $collection, 'zelda maracatu', true );

		$this->assertSame( array( (int) $phrase->get_id() ), $ids );
		$this->assertNotContains( $single->get_id(), $ids );
	}

	public function test_sentence_false_string_stays_per_word() {
		$collection = $this->collection();
		$single = $this->item( $collection, 'zelda only' );

		$ids = $this->item_ids( $collection, 'zelda maracatu', 'false' );

		$this->assertContains( $single->get_id(), $ids );
	}

	public function test_stopword_is_dropped_from_a_per_word_search() {
		$stopword = $this->stopword();
		$collection = $this->collection();
		$alpha = $this->item( $collection, 'zelda' );
		$only_stopword = $this->item( $collection, $stopword . ' alone' );

		$ids = $this->item_ids( $collection, 'zelda ' . $stopword, false );

		$this->assertContains( $alpha->get_id(), $ids );
		$this->assertNotContains( $only_stopword->get_id(), $ids );
	}

	public function test_exclusion_only_search_keeps_a_valid_relevance_order() {
		$collection = $this->collection();
		$keep = $this->item( $collection, 'zelda only' );
		$drop = $this->item( $collection, 'maracatu only' );
		$items = \Tainacan\Repositories\Items::get_instance();

		$excluded = $items->fetch(
			array(
				's'              => '-maracatu',
				'sentence'       => false,
				'orderby'        => 'relevance',
				'posts_per_page' => -1,
				'post_status'    => 'publish',
			),
			$collection
		);
		global $wpdb;
		$this->assertSame( '', $wpdb->last_error );
		$this->assertDoesNotMatchRegularExpression( '/ORDER BY\s+DESC/i', $excluded->request );
		$this->assertStringNotContainsString( 'WHEN  THEN', $excluded->request );
		$ids = array_map( 'intval', wp_list_pluck( $excluded->posts, 'ID' ) );
		$this->assertContains( $keep->get_id(), $ids );
		$this->assertNotContains( $drop->get_id(), $ids );

		$stopword = $this->stopword();
		$wpdb->last_error = '';
		$after_stopword = $items->fetch(
			array(
				's'              => $stopword . ' -maracatu',
				'sentence'       => false,
				'orderby'        => 'relevance',
				'posts_per_page' => -1,
				'post_status'    => 'publish',
			),
			$collection
		);
		$this->assertSame( '', $wpdb->last_error );
		$this->assertStringNotContainsString( 'WHEN  THEN', $after_stopword->request );
		$ids = array_map( 'intval', wp_list_pluck( $after_stopword->posts, 'ID' ) );
		$this->assertContains( $keep->get_id(), $ids );
		$this->assertNotContains( $drop->get_id(), $ids );
	}

	public function test_exclusion_prefix_removes_matches() {
		$collection = $this->collection();
		$both = $this->item( $collection, 'zelda maracatu' );
		$alpha = $this->item( $collection, 'zelda only' );

		$ids = $this->item_ids( $collection, 'zelda -maracatu', false );

		$this->assertNotContains( $both->get_id(), $ids );
		$this->assertContains( $alpha->get_id(), $ids );
	}

	public function test_related_item_matches_without_a_join_and_ignores_stored_ids() {
		$collection = $this->collection();
		$related = $this->item( $collection, 'maracatu target' );
		$host = $this->item( $collection, 'host publicado' );
		$relationship = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'Links',
				'status'                => 'publish',
				'collection'            => $collection,
				'metadata_type'         => 'Tainacan\Metadata_Types\Relationship',
				'multiple'              => 'yes',
				'metadata_type_options' => array(
					'collection_id' => $collection->get_id(),
					'search'        => $collection->get_core_title_metadatum()->get_id(),
				),
			),
			true
		);
		$this->tainacan_item_metadata_factory->create_item_metadata( $host, $relationship, array( (int) $related->get_id() ) );

		$query = new \WP_Query( array(
			'post_type'      => array( $collection->get_db_identifier() ),
			's'              => 'maracatu',
			'sentence'       => false,
			'posts_per_page' => -1,
			'post_status'    => 'publish',
			'fields'         => 'ids',
		) );

		$this->assertContains( (int) $host->get_id(), array_map( 'intval', $query->posts ) );
		$this->assertStringNotContainsString( 'LEFT JOIN', $query->request );
		$this->assertStringContainsString( 'EXISTS', $query->request );

		$id_hits = $this->item_ids( $collection, (string) $related->get_id(), false );
		$this->assertNotContains( $host->get_id(), $id_hits );
	}

	public function test_private_related_item_matches_only_for_a_reader() {
		$collection = $this->collection();
		$secret = $this->item( $collection, 'xarope secreto', array( 'status' => 'private' ) );
		$host = $this->item( $collection, 'host sigiloso' );
		$relationship = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'Links',
				'status'                => 'publish',
				'collection'            => $collection,
				'metadata_type'         => 'Tainacan\Metadata_Types\Relationship',
				'metadata_type_options' => array(
					'collection_id' => $collection->get_id(),
					'search'        => $collection->get_core_title_metadatum()->get_id(),
				),
			),
			true
		);
		$this->tainacan_item_metadata_factory->create_item_metadata( $host, $relationship, (int) $secret->get_id() );

		$subscriber = $this->factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber );
		$hidden = $this->item_ids( $collection, 'xarope', false, array( 'publish' ) );
		$this->assertNotContains( $host->get_id(), $hidden );
		$this->assertNotContains( $secret->get_id(), $hidden );

		wp_set_current_user( $this->user_id );
		$visible = $this->item_ids( $collection, 'xarope', false );
		$this->assertContains( $host->get_id(), $visible );
		$this->assertContains( $secret->get_id(), $visible );
	}

	public function test_related_draft_is_hidden_until_drafts_are_requested() {
		$collection = $this->collection();
		$author_id = $this->factory()->user->create( array( 'role' => 'subscriber' ) );
		$draft = $this->item( $collection, 'donor agreement', array(
			'status'    => 'draft',
			'author_id' => $author_id,
		) );
		$host = $this->item( $collection, 'published host' );
		$relationship = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'Links',
				'status'                => 'publish',
				'collection'            => $collection,
				'metadata_type'         => 'Tainacan\Metadata_Types\Relationship',
				'metadata_type_options' => array(
					'collection_id' => $collection->get_id(),
					'search'        => $collection->get_core_title_metadatum()->get_id(),
				),
			),
			true
		);
		$this->tainacan_item_metadata_factory->create_item_metadata( $host, $relationship, (int) $draft->get_id() );

		$reader_id = $this->factory()->user->create( array( 'role' => 'subscriber' ) );
		$reader = get_user_by( 'id', $reader_id );
		$reader->add_cap( 'tnc_col_' . $collection->get_id() . '_read_private_items' );

		wp_set_current_user( $reader_id );
		$publish_only = $this->item_ids( $collection, 'donor', false, array( 'publish' ) );
		$this->assertNotContains( $host->get_id(), $publish_only );
		$with_drafts = $this->item_ids( $collection, 'donor', false, array( 'publish', 'draft' ) );
		$this->assertContains( $host->get_id(), $with_drafts );

		wp_set_current_user( $author_id );
		$author_publish = $this->item_ids( $collection, 'donor', false, array( 'publish' ) );
		$this->assertNotContains( $host->get_id(), $author_publish );
		$author_drafts = $this->item_ids( $collection, 'donor', false, array( 'publish', 'draft' ) );
		$this->assertContains( $host->get_id(), $author_drafts );

		wp_set_current_user( $this->user_id );
	}

	public function test_related_value_does_not_match_a_published_non_item() {
		$collection = $this->collection();
		$host = $this->item( $collection, 'published host' );
		$relationship = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'Links',
				'status'                => 'publish',
				'collection'            => $collection,
				'metadata_type'         => 'Tainacan\Metadata_Types\Relationship',
				'metadata_type_options' => array(
					'collection_id' => $collection->get_id(),
					'search'        => $collection->get_core_title_metadatum()->get_id(),
				),
			),
			true
		);
		$page_id = wp_insert_post( array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'paginaorquidea',
		) );
		$this->assertGreaterThan( 0, $page_id );
		add_post_meta( $host->get_id(), (string) $relationship->get_id(), (string) $page_id );

		$hits = $this->item_ids( $collection, 'paginaorquidea', false, array( 'publish' ) );
		$this->assertNotContains( $host->get_id(), $hits );
	}

	public function test_compound_parent_id_is_not_searched() {
		$collection = $this->collection();
		$compound = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Group',
				'status'        => 'publish',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Compound',
			),
			true
		);
		$child = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Child',
				'status'        => 'publish',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'parent'        => $compound->get_id(),
			),
			true
		);
		$item = $this->item( $collection, 'compound host' );
		$this->tainacan_item_metadata_factory->create_item_metadata( $item, $child, 'vermelho' );

		$parent = get_post_meta( $item->get_id(), $compound->get_id(), true );
		$this->assertIsArray( $parent );
		$stored_id = (int) reset( $parent );
		$this->assertGreaterThan( 0, $stored_id );

		$text_hits = $this->item_ids( $collection, 'vermelho', false );
		$this->assertContains( $item->get_id(), $text_hits );

		$id_hits = $this->item_ids( $collection, (string) $stored_id, false );
		$this->assertNotContains( $item->get_id(), $id_hits );
	}

	public function test_private_metadata_stays_hidden_and_url_documents_stay_searchable() {
		$collection = $this->collection();
		$private_meta = $this->text_metadatum( $collection, 'Private note', 'private' );
		$item = $this->item( $collection, 'public host' );
		$this->tainacan_item_metadata_factory->create_item_metadata( $item, $private_meta, 'criptograma' );

		$url = $this->item( $collection, 'url host', array(
			'document_type' => 'url',
			'document'      => 'https://example.test/orquidea-url',
		) );

		$admin_private = $this->item_ids( $collection, 'criptograma', false );
		$this->assertContains( $item->get_id(), $admin_private );
		$url_hits = $this->item_ids( $collection, 'orquidea-url', false );
		$this->assertContains( $url->get_id(), $url_hits );

		$subscriber = $this->factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber );
		$hidden = $this->item_ids( $collection, 'criptograma', false );
		$this->assertNotContains( $item->get_id(), $hidden );
		wp_set_current_user( $this->user_id );
	}

	private function ids_across( $collections, $search, $statuses = array( 'publish' ) ) {
		$query = new \WP_Query( array(
			'post_type'      => array_map( function ( $collection ) {
				return $collection->get_db_identifier();
			}, $collections ),
			's'              => $search,
			'sentence'       => false,
			'posts_per_page' => -1,
			'post_status'    => $statuses,
			'fields'         => 'ids',
		) );
		return array_map( 'intval', $query->posts );
	}

	private function set_term( $item, $metadatum, $term_name ) {
		$item_metadata = new \Tainacan\Entities\Item_Metadata_Entity( $item, $metadatum );
		$item_metadata->set_value( $term_name );
		$this->assertTrue( $item_metadata->validate(), wp_json_encode( $item_metadata->get_errors() ) );
		\Tainacan\Repositories\Item_Metadata::get_instance()->insert( $item_metadata );
	}

	public function test_relationship_to_an_unreadable_collection_matches_nothing() {
		$host_collection = $this->collection();
		$private_collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Closed collection',
				'status' => 'private',
			),
			true
		);
		$hidden = $this->item( $private_collection, 'segredopublico' );
		$host = $this->item( $host_collection, 'host aberto' );
		$relationship = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'Links to closed',
				'status'                => 'publish',
				'collection'            => $host_collection,
				'metadata_type'         => 'Tainacan\Metadata_Types\Relationship',
				'metadata_type_options' => array(
					'collection_id' => $private_collection->get_id(),
					'search'        => $private_collection->get_core_title_metadatum()->get_id(),
				),
			),
			true
		);
		add_post_meta( $host->get_id(), (string) $relationship->get_id(), (string) $hidden->get_id() );

		$subscriber = $this->factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber );
		$this->assertNotContains( $host->get_id(), $this->item_ids( $host_collection, 'segredopublico', false, array( 'publish' ) ) );
		$this->assertNotContains( $host->get_id(), $this->item_ids( $host_collection, (string) $hidden->get_id(), false, array( 'publish' ) ) );

		wp_set_current_user( $this->user_id );
		$this->assertContains( $host->get_id(), $this->item_ids( $host_collection, 'segredopublico', false, array( 'publish' ) ) );
	}

	public function test_private_metadatum_stays_hidden_in_a_search_across_collections() {
		$first = $this->collection();
		$second = $this->collection();
		$private = $this->text_metadatum( $first, 'Secret note', 'private' );
		$public = $this->text_metadatum( $second, 'Open note' );
		$secret_host = $this->item( $first, 'zelda alpha' );
		$open_host = $this->item( $second, 'open host' );
		$this->tainacan_item_metadata_factory->create_item_metadata( $secret_host, $private, 'sigilocruzado' );
		$this->tainacan_item_metadata_factory->create_item_metadata( $open_host, $public, 'abertocruzado' );

		$subscriber = $this->factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber );
		$ids = $this->ids_across( array( $first, $second ), 'sigilocruzado abertocruzado' );
		$this->assertContains( $open_host->get_id(), $ids );
		$this->assertNotContains( $secret_host->get_id(), $ids );
		// Excluding a word stored only in a private field must not remove the item either.
		$this->assertContains( $secret_host->get_id(), $this->ids_across( array( $first, $second ), 'zelda -sigilocruzado' ) );

		wp_set_current_user( $this->user_id );
		$ids = $this->ids_across( array( $first, $second ), 'sigilocruzado abertocruzado' );
		$this->assertContains( $secret_host->get_id(), $ids );
		$this->assertContains( $open_host->get_id(), $ids );
	}

	public function test_shared_taxonomy_stays_hidden_where_its_metadatum_is_private() {
		$open = $this->collection();
		$closed = $this->collection();
		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'            => 'Shared vocabulary',
				'allow_insert'    => 'yes',
				'status'          => 'publish',
				'collections_ids' => array( $open->get_id(), $closed->get_id() ),
			),
			true
		);
		$metadatum = function ( $collection, $status ) use ( $taxonomy ) {
			return $this->tainacan_entity_factory->create_entity(
				'metadatum',
				array(
					'name'                  => 'Vocabulary ' . $status,
					'collection'            => $collection,
					'metadata_type'         => 'Tainacan\Metadata_Types\Taxonomy',
					'status'                => $status,
					'metadata_type_options' => array(
						'allow_new_terms' => 'yes',
						'taxonomy_id'     => $taxonomy->get_id(),
					),
				),
				true
			);
		};
		$open_meta = $metadatum( $open, 'publish' );
		$closed_meta = $metadatum( $closed, 'private' );
		$open_item = $this->item( $open, 'open term host' );
		$closed_item = $this->item( $closed, 'closed term host' );
		$this->set_term( $open_item, $open_meta, 'termoaberto' );
		$this->set_term( $closed_item, $closed_meta, 'termofechado' );

		$subscriber = $this->factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber );
		$ids = $this->ids_across( array( $open, $closed ), 'termoaberto termofechado' );
		$this->assertContains( $open_item->get_id(), $ids );
		$this->assertNotContains( $closed_item->get_id(), $ids );

		wp_set_current_user( $this->user_id );
		$this->assertContains( $closed_item->get_id(), $this->ids_across( array( $open, $closed ), 'termofechado' ) );
	}

	public function test_collection_metadata_are_not_restricted_by_post_type_across_collections() {
		$first = $this->collection();
		$second = $this->collection();
		$first_meta = $this->text_metadatum( $first, 'First note' );
		$second_meta = $this->text_metadatum( $second, 'Second note' );
		$first_item = $this->item( $first, 'first host' );
		$second_item = $this->item( $second, 'second host' );
		$this->tainacan_item_metadata_factory->create_item_metadata( $first_item, $first_meta, 'cruzado' );
		$this->tainacan_item_metadata_factory->create_item_metadata( $second_item, $second_meta, 'cruzado' );

		$query = new \WP_Query( array(
			'post_type'      => array( $first->get_db_identifier(), $second->get_db_identifier() ),
			's'              => 'cruzado',
			'sentence'       => false,
			'posts_per_page' => -1,
			'post_status'    => 'publish',
			'fields'         => 'ids',
		) );
		$ids = array_map( 'intval', $query->posts );
		$this->assertContains( $first_item->get_id(), $ids );
		$this->assertContains( $second_item->get_id(), $ids );

		global $wpdb;
		$this->assertStringNotContainsString( "AND {$wpdb->posts}.post_type IN ('" . $first->get_db_identifier() . "')", $query->request );
		$this->assertStringNotContainsString( "AND {$wpdb->posts}.post_type IN ('" . $second->get_db_identifier() . "')", $query->request );
	}

	public function test_repository_metadatum_in_a_private_section_is_hidden_for_that_collection() {
		$hidden_collection = $this->collection();
		$open_collection = $this->collection();
		$section = $this->tainacan_entity_factory->create_entity(
			'Metadata_Section',
			array(
				'name'       => 'Internal repository',
				'collection' => $hidden_collection,
				'status'     => 'private',
			),
			true
		);
		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Repository note',
				'collection_id' => 'default',
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);
		add_post_meta( $metadatum->get_id(), 'metadata_section_id', (string) $section->get_id() );

		$hidden_item = $this->item( $hidden_collection, 'hidden host' );
		$open_item = $this->item( $open_collection, 'open host' );
		add_post_meta( $hidden_item->get_id(), (string) $metadatum->get_id(), 'repositoriosigilo' );
		add_post_meta( $open_item->get_id(), (string) $metadatum->get_id(), 'repositoriosigilo' );

		$subscriber = $this->factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber );
		$this->assertNotContains( $hidden_item->get_id(), $this->item_ids( $hidden_collection, 'repositoriosigilo', false ) );
		$this->assertContains( $open_item->get_id(), $this->item_ids( $open_collection, 'repositoriosigilo', false ) );

		$both = new \WP_Query( array(
			'post_type'      => array( $hidden_collection->get_db_identifier(), $open_collection->get_db_identifier() ),
			's'              => 'repositoriosigilo',
			'sentence'       => false,
			'posts_per_page' => -1,
			'post_status'    => 'publish',
			'fields'         => 'ids',
		) );
		$both_ids = array_map( 'intval', $both->posts );
		$this->assertNotContains( $hidden_item->get_id(), $both_ids );
		$this->assertContains( $open_item->get_id(), $both_ids );

		wp_set_current_user( $this->user_id );
		$this->assertContains( $hidden_item->get_id(), $this->item_ids( $hidden_collection, 'repositoriosigilo', false ) );
	}
}
