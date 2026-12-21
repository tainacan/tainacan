<?php

namespace Tainacan;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * Implements the default Tainacan search engine.
 *
 * Replaces the default WordPress search behavior to search through item metadata
 * in addition to titles and content. This is a basic implementation that can be
 * disabled in favor of more performant solutions like Elasticsearch.
 *
 * This class is based on the Search Everything plugin by Sovrn, zemanta.
 * Original plugin: http://wordpress.org/plugins/search-everything/
 *
 * @since 0.1.0
 */
class Search_Engine {

	/**
	 * Whether to enable logging for search operations.
	 *
	 * @since 0.1.0
	 *
	 * @var bool
	 */
	var $logging = false;

	/**
	 * Search engine options.
	 *
	 * @since 0.1.0
	 *
	 * @var array
	 */
	var $options;

	/**
	 * Whether this is an AJAX request.
	 *
	 * @since 0.1.0
	 *
	 * @var bool
	 */
	var $ajax_request;

	/**
	 * Current query instance.
	 *
	 * @since 0.1.0
	 *
	 * @var \WP_Query
	 */
	private $query_instance;

	/**
	 * Taxonomies to search in.
	 *
	 * @since 0.1.0
	 *
	 * @var array
	 */
	private $taxonomies = [];

	/**
	 * Relationships to search in.
	 *
	 * @since 0.1.0
	 *
	 * @var array
	 */
	private $relationships = [];

	/**
	 * Ids of the metadata the current user can read in the collections being searched, control
	 * metadata included. Searches only match the values of these metadata.
	 *
	 * @var int[]
	 */
	private $metadata_ids = [];

	/**
	 * Whether this is a Tainacan-specific search.
	 *
	 * @since 0.1.0
	 *
	 * @var bool
	 */
	private $is_tainacan_search = false;

	/**
	 * Whether this is an inner query.
	 *
	 * @since 0.1.0
	 *
	 * @var bool
	 */
	private $is_inner_query = false;

	/**
	 * Constructor for the Search_Engine class.
	 *
	 * @since 0.1.0
	 *
	 * @param bool $ajax_query Whether this is an AJAX query.
	 */
	function __construct($ajax_query=false) {
		$this->ajax_request = $ajax_query ? true : false;
		$this->options = [];

		if ( !(
				defined('TAINACAN_DISABLE_DEFAULT_SEARCH_ENGINE') 
					? ( true === TAINACAN_DISABLE_DEFAULT_SEARCH_ENGINE )
					: !get_option('tainacan_option_enable_default_search_engine', true) 
		) ) {
			$this->search_hooks();
		}
	}

	/**
	 * Sets up WordPress hooks for search functionality.
	 *
	 * @since 0.1.0
	 *
	 * @return void
	 */
	function search_hooks() {

		// add_filter( 'posts_join', array( &$this, 'terms_join' ) );
		// add_filter( 'posts_join', array( &$this, 'search_metadata_join' ) );
		add_filter( 'posts_join', array( &$this, 'relationships_join' ) );

		//add_filter( 'posts_where', array( &$this, 'search_attachments' ) );

		add_filter( 'posts_search', array( &$this, 'search_where' ), 10, 2 );
		add_filter( 'posts_request', array( &$this, 'distinct' ) );
		//add_filter( 'posts_request', array( &$this, 'log_query' ), 10, 2 );
	}

	// creates the list of search keywords from the 's' parameters.
	function get_search_terms() {
		$s = isset( $this->query_instance->query_vars['s'] ) ? $this->query_instance->query_vars['s'] : '';
		$sentence = isset( $this->query_instance->query_vars['sentence'] )
			? $this->query_instance->query_vars['sentence']
			: $this->get_default_sentence();
		// The query string delivers sentence=false as the string "false", which is truthy
		// in PHP and would force a phrase search. rest_sanitize_boolean() maps "false" and "0" to false.
		$sentence = rest_sanitize_boolean( $sentence );
		$search_terms = array();

		if ( !empty( $s ) ) {
			// added slashes screw with quote grouping when done early, so done later
			$s = stripslashes( $s );
			if ( $sentence ) {
				$search_terms = array( trim($s, " '\"\n\r\t\v\0")  );
			} else {
				preg_match_all( '/".*?("|$)|((?<=[\\s",+])|^)[^\\s",+]+/', $s, $matches );

				// The method create_function is deprecated in PHP 7.2, then it was changed to anonymous functions
				$search_terms = array_filter(array_map(
					function($a) {
						return trim($a, " '\"\n\r\t\v\0");
					},
					$matches[0]
				));
			}
		}

		return $search_terms;
	}

	function init_tainacan_search_vars() {

		if (!$this->query_instance->is_search() || empty($this->query_instance->query_vars['s']) ) {
			$this->is_tainacan_search = false;
			return;
		}

		$post_types = $this->query_instance->get('post_type');

		$taxonomies = [];
		$relationships = [];
		$metadata_ids = [];

		if (!$post_types || empty($post_types) || !is_array($post_types)) {
			$this->is_tainacan_search = false;
		} else {
			foreach ($post_types as $pt) {
				$pattern = '/^' . \Tainacan\Entities\Collection::$db_identifier_prefix . '(\d+)' . \Tainacan\Entities\Collection::$db_identifier_sufix . '$/';
				if ( preg_match_all($pattern, $pt, $matches) ) {
					if (isset($matches[1][0])) {
						$this->is_inner_query = true;
						$metadata = $this->get_searchable_metadata( (int) $matches[1][0] );
						$taxonomies = array_merge( $taxonomies, $this->get_searchable_taxonomies( $metadata ) );
						$readable_ids = [];
						foreach ( $metadata as $metadatum ) {
							$readable_ids[] = (int) $metadatum->get_id();
						}
						$metadata_ids = array_merge( $metadata_ids, $readable_ids );
						// fetch_ids_by_collection() does not look at the section of the metadatum.
						$relationships = array_merge( $relationships, array_intersect( \Tainacan\Repositories\Metadata::get_instance()->fetch_ids_by_collection( (int) $matches[1][0], ['metadata_type' => 'Tainacan\Metadata_Types\Relationship'] ), $readable_ids ) );
						$this->is_inner_query = false;
					}
					$this->is_tainacan_search = true;
				} else {
					$this->is_tainacan_search = false;
					break;
				}
			}
		}
		if ( $this->is_tainacan_search ) {
			$taxonomies = array_unique($taxonomies);
			$relationships = array_unique($relationships);
			$this->taxonomies = $taxonomies;
			$this->relationships = $relationships;
			$this->metadata_ids = array_unique($metadata_ids);
		}
	}

	/**
	 * Lists the metadata whose values the current user may match through the search.
	 *
	 * Metadata::fetch_by_collection() already restricts them by capability: a private metadatum
	 * and a metadatum in a private section are only returned to users who can read them, and
	 * the children of a compound are only reached through a compound the user can read.
	 * Disabled metadata are included, as their values were always searchable, and so are the
	 * control metadata (document type, thumbnail and collection), which fetch_by_collection()
	 * leaves out unless asked.
	 *
	 * @param int $collection_id Collection being searched.
	 * @return \Tainacan\Entities\Metadatum[]
	 */
	private function get_searchable_metadata( $collection_id ) {
		$collection = \Tainacan\Repositories\Collections::get_instance()->fetch( $collection_id );
		if ( ! $collection instanceof \Tainacan\Entities\Collection ) {
			return [];
		}

		$metadata_repository = \Tainacan\Repositories\Metadata::get_instance();
		$metadata            = [];

		$queue = $metadata_repository->fetch_by_collection(
			$collection,
			[
				'include_disabled'               => true,
				'include_control_metadata_types' => true,
				'add_only_repository'            => true,
			]
		);
		while ( ! empty( $queue ) ) {
			$metadatum = array_shift( $queue );
			if ( ! $metadatum instanceof \Tainacan\Entities\Metadatum ) {
				continue;
			}

			$metadata[] = $metadatum;
			if ( 'Tainacan\Metadata_Types\Compound' === $metadatum->get_metadata_type() ) {
				$children = $metadata_repository->fetch_by_collection(
					$collection,
					[
						'parent'           => $metadatum->get_id(),
						'include_disabled' => true,
					]
				);
				$queue    = array_merge( $queue, is_array( $children ) ? $children : [] );
			}
		}

		return $metadata;
	}

	/**
	 * Lists the taxonomies whose terms the current user may match through the search: those
	 * used by Taxonomy metadata the user can read.
	 *
	 * @param \Tainacan\Entities\Metadatum[] $metadata Metadata the user can read.
	 * @return string[] Taxonomy db identifiers.
	 */
	private function get_searchable_taxonomies( $metadata ) {
		$taxonomies_repository = \Tainacan\Repositories\Taxonomies::get_instance();
		$taxonomies            = [];

		foreach ( $metadata as $metadatum ) {
			if ( 'Tainacan\Metadata_Types\Taxonomy' !== $metadatum->get_metadata_type() ) {
				continue;
			}

			$options = $metadatum->get_metadata_type_options();
			if ( empty( $options['taxonomy_id'] ) ) {
				continue;
			}
			$taxonomies[] = $taxonomies_repository->get_db_identifier_by_id( (int) $options['taxonomy_id'] );
		}

		return $taxonomies;
	}

	function get_where_to_title_and_content() {
		global $wpdb;
		$searchQuery = '';
		$seperator = '';
		$not_exact = empty($this->query_instance->query_vars['exact']);
		$terms = $this->get_search_terms();
		foreach ( $terms as $term ) {
			$esc_term = $wpdb->prepare("%s", $not_exact ? "%".$term."%" : $term);
			if ( !empty( $this->relationships ) ) {
				$relation_content =  (defined('TAINACAN_DISABLE_CONTENT_RELATIONSHIP_SEARCH') && TAINACAN_DISABLE_CONTENT_RELATIONSHIP_SEARCH === true) ? "" : "OR p2.post_content LIKE {$esc_term}";
				$searchQuery .= "{$seperator}($wpdb->posts.post_title LIKE {$esc_term} OR $wpdb->posts.post_content LIKE {$esc_term} OR p2.post_title LIKE {$esc_term} $relation_content)";
			} else {
				$searchQuery .= "{$seperator}($wpdb->posts.post_title LIKE {$esc_term} OR $wpdb->posts.post_content LIKE {$esc_term})";
			}
			$seperator = ' OR ';
		}
		return empty($searchQuery) ? false : "($searchQuery)";
	}

	function get_where_to_term_taxonomies() {
		if ( $this->is_tainacan_search && !empty( $this->taxonomies ) ) {
			global $wpdb;
			$search_tax_query = '';
			$seperator = '';
			$not_exact = empty($this->query_instance->query_vars['exact']);
			$terms = $this->get_search_terms();
			foreach ( $terms as $term ) {
				$esc_term = $wpdb->prepare("%s", $not_exact ? "%".$term."%" : $term);
				$search_tax_query .= "{$seperator}(tter.name LIKE {$esc_term})";
				$seperator = ' OR ';
			}
			if (empty($search_tax_query)) return '';

			$tax_where = ' ttax.taxonomy IN ( \'' . implode( '\',\'', $this->taxonomies ) . '\' ) ';
			return "EXISTS (
				SELECT trel.object_id
				FROM
					$wpdb->term_relationships AS trel
					INNER JOIN $wpdb->term_taxonomy AS ttax ON trel.term_taxonomy_id = ttax.term_taxonomy_id
					INNER JOIN $wpdb->terms AS tter ON ttax.term_id = tter.term_id
				WHERE
					$wpdb->posts.ID = trel.object_id AND $tax_where AND ( $search_tax_query )
			)";
		}
		return '';
	}

	function get_where_to_postmeta() {
		if ( $this->is_tainacan_search ) {
			global $wpdb;
			$search_meta_query = '';
			$seperator = '';
			$not_exact = empty($this->query_instance->query_vars['exact']);
			$terms = $this->get_search_terms();
			foreach ( $terms as $term ) {
				$esc_term = $wpdb->prepare("%s", $not_exact ? "%".$term."%" : $term);
				$search_meta_query .= "{$seperator}(m.meta_value LIKE {$esc_term})";
				$seperator = ' OR ';
			}
			if ( empty($search_meta_query) ) return '';
			
			// Only what the current user can read is matched, whoever the user is: the readable
			// metadata, the indexed content of the document and the address of a URL document.
			// The raw document is searched only when the item says it is a URL, the one value
			// the index does not cover: an attachment and a text document are searched through
			// their indexed content, and the document of an attachment is only its id.
			$meta_keys   = array_map( 'intval', $this->metadata_ids );
			$meta_keys[] = \Tainacan\Media::$content_index_meta;
			$meta_keys   = "'" . implode( "','", $meta_keys ) . "'";

			return "EXISTS (
				SELECT m.post_id
				FROM $wpdb->postmeta m
				WHERE (
					$wpdb->posts.ID = m.post_id
					AND (
						m.meta_key IN ($meta_keys)
						OR (
							m.meta_key = 'document'
							AND EXISTS (
								SELECT 1
								FROM $wpdb->postmeta dt
								WHERE dt.post_id = m.post_id AND dt.meta_key = 'document_type' AND dt.meta_value = 'url'
							)
						)
					)
					AND ($search_meta_query)
				)
			)";
		}
		return '';
	}

	// add where clause to the search query
	function search_where( $where, $wp_query ) {

		if ($this->is_inner_query) {
			return $where;
		}

		$this->query_instance = &$wp_query;
		$this->init_tainacan_search_vars();

		if ( !$this->is_tainacan_search && !$this->ajax_request)
			return $where;

		$search_query = $this->get_where_to_title_and_content();
		$search_tax_query = $this->get_where_to_term_taxonomies();
		$search_meta_query = $this->get_where_to_postmeta();
		$search_query = "($search_query) ";
		if(!empty($search_tax_query)) $search_query .= " OR ($search_tax_query) "; 
		if(!empty($search_meta_query)) $search_query .= " OR ($search_meta_query) ";

		if ( $search_query != '' && $search_query != '()' ) {
			// lets use _OUR_ query instead of WP's, as we have posts already included in our query as well(assuming it's not empty which we check for)
			$where = " AND ((" . $search_query . ")) ";
		}
		return $where;
	}

	//Duplicate fix provided by Tiago.Pocinho
	function distinct( $query ) {
		if ( !empty( $this->query_instance->query_vars['s'] ) ) {
			if ( strstr( $query, 'DISTINCT' ) ) {}
			else {
				$query = str_replace( 'SELECT', 'SELECT DISTINCT', $query );
			}
		}
		return $query;
	}

	// join for relationship metadata
	function relationships_join( $join ) {
		
		if ($this->is_inner_query) {
			return $join;
		}
		
		global $wpdb;

		if ( $this->is_tainacan_search && !empty( $this->relationships ) ) {

			$relationships = implode(',', $this->relationships);
			$join .= "
				LEFT JOIN $wpdb->postmeta m_rel ON ($wpdb->posts.ID = m_rel.post_id AND m_rel.meta_key IN ($relationships))
				LEFT JOIN $wpdb->posts p2 ON (m_rel.meta_value = p2.ID) ";
		}
		return $join;
	}

// 	//search attachments
// 	function search_attachments( $where ) {
// 		global $wpdb;
// 		if ( !empty( $this->query_instance->query_vars['s'] ) ) {
// 			$where = str_replace( '"', '\'', $where );
// 			if ( !$this->wp_ver28 ) {
// 				$where = str_replace( " AND (post_status = 'publish'", " AND (post_status = 'publish' OR post_type = 'attachment'", $where );
// 				$where = str_replace( "AND post_type != 'attachment'", "", $where );
// 			}
// 			else {
// 				$where = str_replace( " AND ($wpdb->posts.post_status = 'publish'", " AND ($wpdb->posts.post_status = 'publish' OR $wpdb->posts.post_type = 'attachment'", $where );
// 				$where = str_replace( "AND $wpdb->posts.post_type != 'attachment'", "", $where );
// 			}
// 		}
// 		return $where;
// 	}

// 	//join for searching metadata
// 	function search_metadata_join( $join ) {
		
// 		if ($this->is_inner_query) {
// 			return $join;
// 		}
		
// 		global $wpdb;
// 		if ( $this->is_tainacan_search ) {
// 			$searchMetaQuery = $this->build_search_terms_query('meta_terms');
// 			$join .= <<<EOF
// 			LEFT JOIN
// 			(
// 				SELECT
// 					m.post_id, true as contains
// 				FROM 
// 					$wpdb->postmeta m
// 				WHERE
// 					( $searchMetaQuery )
// 			) AS metas ON $wpdb->posts.ID = metas.post_id
// EOF;
// 		}
// 		return $join;
// 	}

// 	//join for searching taxonomies terms
// 	function terms_join( $join ) {
		
// 		if ($this->is_inner_query) {
// 			return $join;
// 		}
		
// 		global $wpdb;
// 		$searchTaxQuery = $this->build_search_terms_query('tax_terms');
// 		if ( $this->is_tainacan_search && !empty( $this->taxonomies ) ) {
// 			$tax_where = ' ttax.taxonomy IN ( \'' . implode( '\',\'', $this->taxonomies ) . '\' ) ';
// 			$join .= <<<EOF
// 				LEFT JOIN (
// 					SELECT DISTINCT
// 						trel.object_id as post_id,
// 						true as contains
// 					FROM
// 						$wpdb->term_relationships AS trel
// 						INNER JOIN $wpdb->term_taxonomy AS ttax ON trel.term_taxonomy_id = ttax.term_taxonomy_id
// 						INNER JOIN $wpdb->terms AS tter ON ttax.term_id = tter.term_id
// 					WHERE
// 						$tax_where AND ( $searchTaxQuery )
// 				) tax_terms ON $wpdb->posts.ID = tax_terms.post_id 
// EOF;
// 		}
// 		return $join;
// 	}

	/**
	 * Default value for the sentence query var when not explicitly set.
	 *
	 * @return bool
	 */
	private function get_default_sentence() {
		$search_each_word_by_default = defined( 'TAINACAN_SEARCH_EACH_WORD_BY_DEFAULT' )
			? TAINACAN_SEARCH_EACH_WORD_BY_DEFAULT
			: (bool) get_option( 'tainacan_option_search_each_word_by_default', false );

		return apply_filters( 'tainacan-default-search-sentence', ! $search_each_word_by_default );
	}

}