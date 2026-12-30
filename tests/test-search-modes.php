<?php

namespace Tainacan\Tests;

/**
 * Matching modes: phrase, all words, and any word.
 *
 * @group search
 */
class Test_Search_Modes extends TAINACAN_UnitTestCase {

	private function collection() {
		return $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Search modes',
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
	 * @param array                          $extra      Extra WP_Query args.
	 * @return int[]
	 */
	private function item_ids( $collection, $search, $extra = array() ) {
		$query = new \WP_Query( array_merge(
			array(
				'post_type'      => array( $collection->get_db_identifier() ),
				's'              => $search,
				'posts_per_page' => -1,
				'post_status'    => array( 'publish', 'private', 'draft' ),
				'fields'         => 'ids',
			),
			$extra
		) );
		$ids = array_map( 'intval', $query->posts );
		sort( $ids );
		return $ids;
	}

	/**
	 * All requires every word, any keeps OR, and phrase keeps word order.
	 */
	public function test_all_requires_every_word_and_any_keeps_or() {
		$collection = $this->collection();
		$both       = $this->item( $collection, 'zelda maracatu' );
		$alpha      = $this->item( $collection, 'zelda only' );
		$beta       = $this->item( $collection, 'maracatu only' );

		$all = $this->item_ids( $collection, 'zelda maracatu', array( 'search_mode' => 'all' ) );
		$this->assertSame( array( (int) $both->get_id() ), $all );

		$any = $this->item_ids( $collection, 'zelda maracatu', array( 'search_mode' => 'any' ) );
		$this->assertContains( (int) $both->get_id(), $any );
		$this->assertContains( (int) $alpha->get_id(), $any );
		$this->assertContains( (int) $beta->get_id(), $any );

		$phrase = $this->item_ids( $collection, 'zelda maracatu', array( 'search_mode' => 'phrase' ) );
		$this->assertSame( array( (int) $both->get_id() ), $phrase );

		$split = $this->item( $collection, 'maracatu then zelda' );
		$phrase_again = $this->item_ids( $collection, 'zelda maracatu', array( 'search_mode' => 'phrase' ) );
		$this->assertNotContains( (int) $split->get_id(), $phrase_again );
		$all_again = $this->item_ids( $collection, 'zelda maracatu', array( 'search_mode' => 'all' ) );
		$this->assertContains( (int) $split->get_id(), $all_again );
	}

	/**
	 * Legacy sentence true maps to phrase and sentence false maps to any.
	 */
	public function test_sentence_maps_to_phrase_and_any() {
		$collection = $this->collection();
		$both       = $this->item( $collection, 'zelda maracatu' );
		$alpha      = $this->item( $collection, 'zelda only' );

		$phrase = $this->item_ids( $collection, 'zelda maracatu', array( 'sentence' => true ) );
		$this->assertSame( array( (int) $both->get_id() ), $phrase );

		$any = $this->item_ids( $collection, 'zelda maracatu', array( 'sentence' => 'false' ) );
		$this->assertContains( (int) $alpha->get_id(), $any );
	}

	/**
	 * Quoted phrases, exclusions and stopwords still apply in all mode.
	 */
	public function test_quoted_phrase_and_exclusion_and_stopword_in_all_mode() {
		$collection = $this->collection();
		$quoted     = $this->item( $collection, 'texto poesia' );
		$split      = $this->item( $collection, 'texto and later poesia' );
		$excluded   = $this->item( $collection, 'zelda maracatu' );
		$kept       = $this->item( $collection, 'zelda only' );

		$quoted_ids = $this->item_ids( $collection, '"texto poesia"', array( 'search_mode' => 'all' ) );
		$this->assertContains( (int) $quoted->get_id(), $quoted_ids );
		$this->assertNotContains( (int) $split->get_id(), $quoted_ids );

		$excluded_ids = $this->item_ids( $collection, 'zelda -maracatu', array( 'search_mode' => 'all' ) );
		$this->assertContains( (int) $kept->get_id(), $excluded_ids );
		$this->assertNotContains( (int) $excluded->get_id(), $excluded_ids );

		$query     = new \WP_Query();
		$method    = new \ReflectionMethod( $query, 'get_search_stopwords' );
		$method->setAccessible( true );
		$stopwords = $method->invoke( $query );
		$stopword  = '';
		foreach ( $stopwords as $candidate ) {
			if ( strlen( $candidate ) > 2 ) {
				$stopword = $candidate;
				break;
			}
		}
		if ( '' === $stopword ) {
			$this->markTestSkipped( 'This locale has no stopword long enough to tokenize.' );
		}

		$stop_hit  = $this->item( $collection, 'cerrado' );
		$stop_only = $this->item( $collection, $stopword . ' alone' );
		$stop_ids  = $this->item_ids( $collection, 'cerrado ' . $stopword, array( 'search_mode' => 'all' ) );
		$this->assertContains( (int) $stop_hit->get_id(), $stop_ids );
		$this->assertNotContains( (int) $stop_only->get_id(), $stop_ids );
	}

	/**
	 * All can collect words from title, terms, metadata, related items and compound children.
	 */
	public function test_all_matches_words_across_title_term_metadata_related_and_compound() {
		$collection = $this->collection();

		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'            => 'Assunto',
				'status'          => 'publish',
				'collections_ids' => array( $collection->get_id() ),
			),
			true
		);
		$tax_meta = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'Subject',
				'status'                => 'publish',
				'collection'            => $collection,
				'metadata_type'         => 'Tainacan\Metadata_Types\Taxonomy',
				'metadata_type_options' => array( 'taxonomy_id' => $taxonomy->get_id() ),
			),
			true
		);
		$term = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'name'     => 'uniao',
				'taxonomy' => $taxonomy->get_db_identifier(),
				'user'     => get_current_user_id(),
			),
			true
		);
		$title_and_term = $this->item( $collection, 'terras altas' );
		wp_set_object_terms( $title_and_term->get_id(), array( (int) $term->get_id() ), $taxonomy->get_db_identifier() );

		$meta_a = $this->text_metadatum( $collection, 'Field A' );
		$meta_b = $this->text_metadatum( $collection, 'Field B' );
		$two_meta = $this->item( $collection, 'plain host' );
		$this->tainacan_item_metadata_factory->create_item_metadata( $two_meta, $meta_a, 'alphaone' );
		$this->tainacan_item_metadata_factory->create_item_metadata( $two_meta, $meta_b, 'betatwo' );

		$related_a = $this->item( $collection, 'related alpha' );
		$related_b = $this->item( $collection, 'related beta' );
		$host      = $this->item( $collection, 'relationship host' );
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
		$this->tainacan_item_metadata_factory->create_item_metadata(
			$host,
			$relationship,
			array( (int) $related_a->get_id(), (int) $related_b->get_id() )
		);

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
		$compound_item = $this->item( $collection, 'compound host' );
		$this->tainacan_item_metadata_factory->create_item_metadata( $compound_item, $child, 'vermelho' );

		$this->assertContains(
			(int) $title_and_term->get_id(),
			$this->item_ids( $collection, 'terras uniao', array( 'search_mode' => 'all' ) )
		);
		$this->assertContains(
			(int) $two_meta->get_id(),
			$this->item_ids( $collection, 'alphaone betatwo', array( 'search_mode' => 'all' ) )
		);
		$this->assertContains(
			(int) $host->get_id(),
			$this->item_ids( $collection, 'alpha beta', array( 'search_mode' => 'all' ) )
		);
		$this->assertContains(
			(int) $compound_item->get_id(),
			$this->item_ids( $collection, 'compound vermelho', array( 'search_mode' => 'all' ) )
		);

		$filtered = $this->item_ids(
			$collection,
			'alphaone betatwo',
			array(
				'search_mode' => 'all',
				'meta_query'  => array(
					array(
						'key'   => (string) $meta_a->get_id(),
						'value' => 'alphaone',
					),
				),
			)
		);
		$this->assertSame( array( (int) $two_meta->get_id() ), $filtered );

		$tax_filtered = $this->item_ids(
			$collection,
			'terras uniao',
			array(
				'search_mode' => 'all',
				'tax_query'   => array(
					array(
						'taxonomy' => $taxonomy->get_db_identifier(),
						'field'    => 'term_id',
						'terms'    => array( (int) $term->get_id() ),
					),
				),
			)
		);
		$this->assertSame( array( (int) $title_and_term->get_id() ), $tax_filtered );
	}

	/**
	 * Private metadata never contributes a word in all mode.
	 */
	public function test_private_metadata_never_matches_in_all_mode() {
		$collection   = $this->collection();
		$private_meta = $this->text_metadatum( $collection, 'Private note', 'private' );
		$item         = $this->item( $collection, 'public host' );
		$this->tainacan_item_metadata_factory->create_item_metadata( $item, $private_meta, 'criptograma' );

		$subscriber = $this->factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber );
		$hidden = $this->item_ids( $collection, 'public criptograma', array( 'search_mode' => 'all' ) );
		$this->assertNotContains( (int) $item->get_id(), $hidden );
		wp_set_current_user( $this->user_id );
	}

	/**
	 * search_mode wins over sentence, and an omitted pair uses the site default.
	 */
	public function test_search_mode_wins_and_omitted_pair_uses_site_default() {
		$collection = $this->collection();
		$both       = $this->item( $collection, 'zelda maracatu' );
		$alpha      = $this->item( $collection, 'zelda only' );
		$split      = $this->item( $collection, 'maracatu then zelda' );

		update_option( 'tainacan_option_search_match_mode', 'all' );
		$default_all = $this->item_ids( $collection, 'zelda maracatu' );
		$this->assertContains( (int) $both->get_id(), $default_all );
		$this->assertContains( (int) $split->get_id(), $default_all );
		$this->assertNotContains( (int) $alpha->get_id(), $default_all );

		$wins = $this->item_ids(
			$collection,
			'zelda maracatu',
			array(
				'search_mode' => 'any',
				'sentence'    => true,
			)
		);
		$this->assertContains( (int) $alpha->get_id(), $wins );

		update_option( 'tainacan_option_search_match_mode', 'phrase' );
		$default_phrase = $this->item_ids( $collection, 'zelda maracatu' );
		$this->assertSame( array( (int) $both->get_id() ), $default_phrase );

		delete_option( 'tainacan_option_search_match_mode' );
	}

	/**
	 * The saved mode wins. A missing mode is all, or any when the old option is on.
	 * Collections do not change that fallback.
	 */
	public function test_missing_mode_uses_the_saved_setting_not_collections() {
		delete_option( 'tainacan_option_search_match_mode' );
		delete_option( 'tainacan_option_search_each_word_by_default' );
		$this->collection();

		$this->assertSame( 'all', \Tainacan\Search_Engine::get_default_search_mode() );

		update_option( 'tainacan_option_search_each_word_by_default', true );
		$this->assertSame( 'any', \Tainacan\Search_Engine::get_default_search_mode() );

		update_option( 'tainacan_option_search_match_mode', 'phrase' );
		$this->assertSame( 'phrase', \Tainacan\Search_Engine::get_default_search_mode() );

		delete_option( 'tainacan_option_search_match_mode' );
		delete_option( 'tainacan_option_search_each_word_by_default' );
	}

	/**
	 * The migration copies any from the old option and leaves an untouched site unset.
	 */
	public function test_migration_keeps_any_only_when_the_old_setting_was_on() {
		delete_option( 'tainacan_option_search_match_mode' );
		delete_option( 'tainacan_option_search_each_word_by_default' );

		\Tainacan\Migrations::store_search_match_mode_for_existing_sites();
		$this->assertFalse( get_option( 'tainacan_option_search_match_mode' ) );
		$this->assertSame( 'all', \Tainacan\Search_Engine::get_default_search_mode() );

		update_option( 'tainacan_option_search_each_word_by_default', false );
		\Tainacan\Migrations::store_search_match_mode_for_existing_sites();
		$this->assertFalse( get_option( 'tainacan_option_search_match_mode' ) );
		$this->assertSame( 'all', \Tainacan\Search_Engine::get_default_search_mode() );

		update_option( 'tainacan_option_search_each_word_by_default', true );
		\Tainacan\Migrations::store_search_match_mode_for_existing_sites();
		$this->assertSame( 'any', get_option( 'tainacan_option_search_match_mode' ) );

		update_option( 'tainacan_option_search_match_mode', 'phrase' );
		update_option( 'tainacan_option_search_each_word_by_default', true );
		\Tainacan\Migrations::store_search_match_mode_for_existing_sites();
		$this->assertSame( 'phrase', get_option( 'tainacan_option_search_match_mode' ) );

		delete_option( 'tainacan_option_search_match_mode' );
		delete_option( 'tainacan_option_search_each_word_by_default' );
	}

	/**
	 * The query ElasticPress 4+ builds, after the integrations move its three
	 * `should` clauses into `must` (phrase_prefix, fuzzy match, cross_fields).
	 *
	 * @return array
	 */
	private function elasticpress_formatted_args() {
		$fields = array( 'post_title', 'post_content', 'meta.123.value' );
		return array(
			'query' => array(
				'bool' => array(
					'must' => array(
						array(
							'multi_match' => array(
								'query'  => 'zelda maracatu',
								'type'   => 'phrase_prefix',
								'fields' => $fields,
								'boost'  => 3,
							),
						),
						array(
							'multi_match' => array(
								'query'     => 'zelda maracatu',
								'fields'    => $fields,
								'boost'     => 1,
								'fuzziness' => 'auto',
							),
						),
						array(
							'multi_match' => array(
								'query'       => 'zelda maracatu',
								'type'        => 'cross_fields',
								'fields'      => $fields,
								'boost'       => 1,
								'analyzer'    => 'default',
								'tie_breaker' => 0.5,
							),
						),
					),
				),
			),
		);
	}

	/**
	 * ElasticPress query args carry the requested mode into the formatted query.
	 * All and any match word by word, in any field, with ElasticPress's fuzziness;
	 * the phrase clause only ranks.
	 */
	public function test_elasticpress_args_follow_the_requested_mode() {
		$formatted = $this->elasticpress_formatted_args();
		$fields    = $formatted['query']['bool']['must'][0]['multi_match']['fields'];

		$phrase = \Tainacan\Search_Engine::apply_search_mode_to_elasticpress_args( $formatted, array( 'search_mode' => 'phrase' ) );
		$this->assertSame( $formatted, $phrase );

		// All: one required clause per word, so the words may sit in different fields.
		$all = \Tainacan\Search_Engine::apply_search_mode_to_elasticpress_args( $formatted, array( 'search_mode' => 'all' ) );
		$this->assertCount( 2, $all['query']['bool']['must'] );
		foreach ( array( 'zelda', 'maracatu' ) as $index => $word ) {
			$match = $all['query']['bool']['must'][ $index ]['multi_match'];
			$this->assertSame( $word, $match['query'] );
			$this->assertSame( 'best_fields', $match['type'] );
			$this->assertSame( 'auto', $match['fuzziness'] );
			$this->assertSame( $fields, $match['fields'] );
		}
		$this->assertCount( 1, $all['query']['bool']['should'] );
		$this->assertSame( 'phrase_prefix', $all['query']['bool']['should'][0]['multi_match']['type'] );

		// Any: the same word clauses, at least one required.
		$any = \Tainacan\Search_Engine::apply_search_mode_to_elasticpress_args( $formatted, array( 'search_mode' => 'any' ) );
		$this->assertCount( 1, $any['query']['bool']['must'] );
		$any_bool = $any['query']['bool']['must'][0]['bool'];
		$this->assertSame( 1, $any_bool['minimum_should_match'] );
		$this->assertCount( 2, $any_bool['should'] );
		$this->assertSame( 'auto', $any_bool['should'][1]['multi_match']['fuzziness'] );

		// Terms parsed by WordPress win: stopwords gone, exclusions and quoted groups kept.
		$query = new \WP_Query();
		$query->set( 'search_mode', 'all' );
		$query->set( 'search_terms', array( 'zelda', '-maracatu', 'texto poesia' ) );
		$parsed = \Tainacan\Search_Engine::apply_search_mode_to_elasticpress_args( $formatted, $query );
		$this->assertCount( 2, $parsed['query']['bool']['must'] );
		$this->assertSame( 'zelda', $parsed['query']['bool']['must'][0]['multi_match']['query'] );
		$this->assertSame( 'phrase', $parsed['query']['bool']['must'][1]['multi_match']['type'] );
		$this->assertArrayNotHasKey( 'fuzziness', $parsed['query']['bool']['must'][1]['multi_match'] );
		$this->assertSame( 'maracatu', $parsed['query']['bool']['must_not'][0]['multi_match']['query'] );
		$this->assertArrayNotHasKey( 'fuzziness', $parsed['query']['bool']['must_not'][0]['multi_match'] );

		// Only an exclusion: nothing is required, so the phrase clause must not become required either.
		$query->set( 'search_terms', array( '-maracatu' ) );
		$excluded_only = \Tainacan\Search_Engine::apply_search_mode_to_elasticpress_args( $formatted, $query );
		$this->assertSame( array(), $excluded_only['query']['bool']['must'] );
		$this->assertArrayNotHasKey( 'should', $excluded_only['query']['bool'] );

		// The exclusion prefix follows WordPress's filter, as in the SQL search.
		$tilde = function () {
			return '~';
		};
		add_filter( 'wp_query_search_exclusion_prefix', $tilde );
		$query->set( 'search_terms', array( 'zelda', '~maracatu', '-texto' ) );
		$prefixed = \Tainacan\Search_Engine::apply_search_mode_to_elasticpress_args( $formatted, $query );
		remove_filter( 'wp_query_search_exclusion_prefix', $tilde );
		$this->assertSame( 'maracatu', $prefixed['query']['bool']['must_not'][0]['multi_match']['query'] );
		$this->assertSame( '-texto', $prefixed['query']['bool']['must'][1]['multi_match']['query'] );

		// No fuzziness configured: none added.
		unset( $formatted['query']['bool']['must'][1]['multi_match']['fuzziness'] );
		$plain = \Tainacan\Search_Engine::apply_search_mode_to_elasticpress_args( $formatted, array( 'search_mode' => 'all' ) );
		$this->assertArrayNotHasKey( 'fuzziness', $plain['query']['bool']['must'][0]['multi_match'] );
	}

	/**
	 * The deprecated sentence filter still selects a mode: false is any word, true on an
	 * any default is the exact phrase, and returning the value unchanged keeps the mode.
	 * True no longer forces phrase over the all default; tainacan-default-search-mode does.
	 */
	public function test_legacy_sentence_filter_keeps_its_meaning() {
		$this->setExpectedDeprecated( 'tainacan-default-search-sentence' );
		delete_option( 'tainacan_option_search_match_mode' );
		delete_option( 'tainacan_option_search_each_word_by_default' );

		add_filter( 'tainacan-default-search-sentence', '__return_true' );
		$this->assertSame( 'all', \Tainacan\Search_Engine::get_default_search_mode() );
		remove_filter( 'tainacan-default-search-sentence', '__return_true' );

		add_filter( 'tainacan-default-search-sentence', '__return_false' );
		$this->assertSame( 'any', \Tainacan\Search_Engine::get_default_search_mode() );
		remove_filter( 'tainacan-default-search-sentence', '__return_false' );

		$unchanged = function ( $sentence ) {
			return $sentence;
		};
		add_filter( 'tainacan-default-search-sentence', $unchanged );
		$this->assertSame( 'all', \Tainacan\Search_Engine::get_default_search_mode() );
		update_option( 'tainacan_option_search_match_mode', 'any' );
		$this->assertSame( 'any', \Tainacan\Search_Engine::get_default_search_mode() );
		remove_filter( 'tainacan-default-search-sentence', $unchanged );

		add_filter( 'tainacan-default-search-sentence', '__return_true' );
		$this->assertSame( 'phrase', \Tainacan\Search_Engine::get_default_search_mode() );
		remove_filter( 'tainacan-default-search-sentence', '__return_true' );

		$this->assertSame( 'any', \Tainacan\Search_Engine::get_configured_search_mode() );
		delete_option( 'tainacan_option_search_match_mode' );
	}

	/**
	 * With the engine off, the native any-word clause keeps WordPress's guard for
	 * password-protected posts and honors search_columns.
	 */
	public function test_native_any_search_keeps_password_guard_and_search_columns() {
		$collection = $this->collection();
		$engine     = ( new \ReflectionClass( '\Tainacan\Search_Engine' ) )->newInstanceWithoutConstructor();

		$query = new \WP_Query();
		$query->query_vars = array(
			's'            => 'zelda maracatu',
			'search_mode'  => 'any',
			'search_terms' => array( 'zelda', 'maracatu' ),
			'post_type'    => array( $collection->get_db_identifier() ),
		);

		wp_set_current_user( 0 );
		$visitor = $engine->native_any_search( '', $query );
		$this->assertStringContainsString( "post_password = ''", $visitor );
		$this->assertStringContainsString( 'post_excerpt LIKE', $visitor );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertStringNotContainsString( 'post_password', $engine->native_any_search( '', $query ) );

		$query->query_vars['search_columns'] = array( 'post_title' );
		$title_only = $engine->native_any_search( '', $query );
		$this->assertStringContainsString( 'post_title LIKE', $title_only );
		$this->assertStringNotContainsString( 'post_content LIKE', $title_only );
		$this->assertStringNotContainsString( 'post_excerpt LIKE', $title_only );

		// The post_search_columns result WordPress computed is reused, never
		// filtered again, and cannot add an unknown column.
		unset( $query->query_vars['search_columns'] );
		$calls        = 0;
		$content_only = function () use ( &$calls ) {
			$calls++;
			return array( 'post_content', 'post_name' );
		};
		add_filter( 'post_search_columns', $content_only );
		$columns = apply_filters( 'post_search_columns', array( 'post_title', 'post_excerpt', 'post_content' ), 'zelda maracatu', $query );
		$engine->remember_search_columns( $columns, 'zelda maracatu', $query );
		$filtered = $engine->native_any_search( '', $query );
		remove_filter( 'post_search_columns', $content_only );
		$this->assertSame( 1, $calls );
		$this->assertStringContainsString( 'post_content LIKE', $filtered );
		$this->assertStringNotContainsString( 'post_title LIKE', $filtered );
		$this->assertStringNotContainsString( 'post_name', $filtered );
	}
}
