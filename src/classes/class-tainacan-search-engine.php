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
	 * @var int[]
	 */
	private $relationships = [];

	/**
	 * Collections the current user can read that those relationships point at.
	 *
	 * @var \Tainacan\Entities\Collection[]
	 */
	private $relationship_targets = [];

	/**
	 * Compound metadata. Their rows store child meta ids, not text.
	 *
	 * @var int[]
	 */
	private $compound_ids = [];

	/**
	 * Ids of the metadata the current user can read in the collections being searched, control
	 * metadata included. Searches only match the values of these metadata.
	 *
	 * @var int[]
	 */
	private $metadata_ids = [];

	/**
	 * Item post types of the current search.
	 *
	 * @var string[]
	 */
	private $searched_post_types = [];

	/**
	 * Metadata id => item post types where that value may be matched.
	 *
	 * A repository-level metadatum can sit in a private section of one collection
	 * and stay readable in another, so the same id is not always allowed everywhere.
	 *
	 * @var array<int, string[]>
	 */
	private $metadata_post_types = [];

	/**
	 * Relationship metadatum id => item post types where the related item may be matched.
	 *
	 * @var array<int, string[]>
	 */
	private $relationship_post_types = [];

	/**
	 * Taxonomy db identifier => item post types where its terms may be matched.
	 *
	 * @var array<string, string[]>
	 */
	private $taxonomy_post_types = [];

	/**
	 * Item post types whose title takes part in the textual search.
	 *
	 * @var string[]
	 */
	private $title_post_types = [];

	/**
	 * Item post types whose description takes part in the textual search.
	 *
	 * @var string[]
	 */
	private $content_post_types = [];

	/**
	 * Item post types whose document content and URL address take part in the textual search.
	 *
	 * @var string[]
	 */
	private $document_post_types = [];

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

		// Sentence must be a real boolean before WP_Query::parse_search() fills search_terms.
		add_action( 'pre_get_posts', array( &$this, 'normalize_search_sentence' ) );

		//add_filter( 'posts_where', array( &$this, 'search_attachments' ) );

		add_filter( 'posts_search', array( &$this, 'search_where' ), 10, 2 );
		add_filter( 'posts_search_orderby', array( &$this, 'guard_exclusion_only_orderby' ), 10, 2 );
		add_filter( 'posts_request', array( &$this, 'distinct' ) );
		//add_filter( 'posts_request', array( &$this, 'log_query' ), 10, 2 );
	}

	/**
	 * Cast the sentence query var before WordPress tokenizes the search.
	 *
	 * The query string delivers sentence=false as the string "false", which is
	 * truthy and would make parse_search() keep the whole phrase. An omitted
	 * sentence is stored as an empty string by fill_query_vars(); that stays
	 * per-word here, because the items route applies the repository default
	 * before the query is built.
	 *
	 * @param \WP_Query $wp_query Query about to run.
	 * @return void
	 */
	public function normalize_search_sentence( $wp_query ) {
		if ( ! $wp_query instanceof \WP_Query || ! strlen( (string) $wp_query->get( 's' ) ) ) {
			return;
		}
		if ( ! $this->query_has_only_item_post_types( $wp_query ) ) {
			return;
		}
		$wp_query->set( 'sentence', rest_sanitize_boolean( $wp_query->get( 'sentence' ) ) );
	}

	/**
	 * Whether every requested post type is a collection item type.
	 *
	 * @param \WP_Query $wp_query Query to inspect.
	 * @return bool
	 */
	private function query_has_only_item_post_types( $wp_query ) {
		$post_types = $wp_query->get( 'post_type' );
		if ( empty( $post_types ) || ! is_array( $post_types ) ) {
			return false;
		}
		$pattern = '/^' . \Tainacan\Entities\Collection::$db_identifier_prefix . '\d+' . \Tainacan\Entities\Collection::$db_identifier_sufix . '$/';
		foreach ( $post_types as $post_type ) {
			if ( ! is_string( $post_type ) || ! preg_match( $pattern, $post_type ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Search words for the query in progress.
	 *
	 * Uses the list WordPress built in parse_search(): stopwords removed,
	 * quoted phrases kept, and a leading exclusion prefix left in place.
	 * The previous tokenizer remains only when that list has not been built yet.
	 *
	 * @return string[]
	 */
	function get_search_terms() {
		$query_vars = $this->query_instance->query_vars;
		if ( isset( $query_vars['search_terms'] ) && is_array( $query_vars['search_terms'] ) ) {
			// parse_search() keeps a sentence as the raw string, spaces and quotes included.
			if ( ! empty( $query_vars['sentence'] ) ) {
				return array_map( array( $this, 'trim_search_term' ), $query_vars['search_terms'] );
			}
			return $query_vars['search_terms'];
		}

		$s = isset( $query_vars['s'] ) ? $query_vars['s'] : '';
		$sentence = isset( $query_vars['sentence'] )
			? $query_vars['sentence']
			: $this->get_default_sentence();
		$sentence = rest_sanitize_boolean( $sentence );
		$search_terms = array();

		if ( ! empty( $s ) ) {
			$s = stripslashes( $s );
			if ( $sentence ) {
				$search_terms = array( $this->trim_search_term( $s ) );
			} else {
				preg_match_all( '/".*?("|$)|((?<=[\\s",+])|^)[^\\s",+]+/', $s, $matches );
				$search_terms = array_filter( array_map(
					array( $this, 'trim_search_term' ),
					$matches[0]
				) );
			}
		}

		return $search_terms;
	}

	function init_tainacan_search_vars() {
		$this->taxonomies = [];
		$this->relationships = [];
		$this->relationship_targets = [];
		$this->compound_ids = [];
		$this->metadata_ids = [];
		$this->searched_post_types = [];
		$this->metadata_post_types = [];
		$this->relationship_post_types = [];
		$this->taxonomy_post_types = [];
		$this->title_post_types = [];
		$this->content_post_types = [];
		$this->document_post_types = [];
		$this->is_tainacan_search = false;

		if (!$this->query_instance->is_search() || empty($this->query_instance->query_vars['s']) ) {
			return;
		}

		$post_types = $this->query_instance->get('post_type');

		$targets = [];
		$compounds = [];

		if (!$post_types || empty($post_types) || !is_array($post_types)) {
			return;
		}

		foreach ($post_types as $pt) {
			$pattern = '/^' . \Tainacan\Entities\Collection::$db_identifier_prefix . '(\d+)' . \Tainacan\Entities\Collection::$db_identifier_sufix . '$/';
			if ( ! preg_match( $pattern, $pt, $matches ) ) {
				return;
			}
			if ( ! isset( $matches[1] ) ) {
				continue;
			}
			$this->searched_post_types[] = $pt;
			$this->is_inner_query = true;
			$collection_id = (int) $matches[1];
			$collection = \Tainacan\Repositories\Collections::get_instance()->fetch( $collection_id );
			$metadata = $this->omit_repository_metadata_in_private_sections(
				$this->get_searchable_metadata( $collection ),
				$collection_id
			);
			$this->title_post_types[] = $pt;
			$description_included = true;
			$textual_metadata = array();
			foreach ( $metadata as $metadatum ) {
				$type = $metadatum->get_metadata_type();
				if ( 'Tainacan\Metadata_Types\Core_Title' === $type ) {
					continue;
				}
				if ( 'Tainacan\Metadata_Types\Core_Description' === $type ) {
					if ( (string) $metadatum->get_collection_id() === (string) $collection_id ) {
						$description_included = $metadatum->includes_in_textual_search();
					}
					continue;
				}
				if ( ! $metadatum->includes_in_textual_search() ) {
					continue;
				}
				$textual_metadata[] = $metadatum;
			}
			if ( $description_included ) {
				$this->content_post_types[] = $pt;
			}
			if ( ! $collection instanceof \Tainacan\Entities\Collection || $collection->includes_document_content_in_textual_search() ) {
				$this->document_post_types[] = $pt;
			}
			foreach ( $this->get_searchable_taxonomies( $textual_metadata ) as $taxonomy ) {
				$this->allow_for_post_type( $this->taxonomy_post_types, $taxonomy, $pt );
			}
			foreach ( $textual_metadata as $metadatum ) {
				$metadatum_id = (int) $metadatum->get_id();
				$this->allow_for_post_type( $this->metadata_post_types, $metadatum_id, $pt );
				if ( 'Tainacan\Metadata_Types\Compound' === $metadatum->get_metadata_type() ) {
					$compounds[] = $metadatum_id;
					continue;
				}
				if ( 'Tainacan\Metadata_Types\Relationship' !== $metadatum->get_metadata_type() ) {
					continue;
				}
				$target = $this->relationship_target_collection( $metadatum );
				if ( $target instanceof \Tainacan\Entities\Collection ) {
					if ( ! $this->user_can_read_collection( $target ) ) {
						continue;
					}
					$targets[ $target->get_id() ] = $target;
				}
				$this->allow_for_post_type( $this->relationship_post_types, $metadatum_id, $pt );
			}
			$this->is_inner_query = false;
		}

		$this->searched_post_types = array_values( array_unique( $this->searched_post_types ) );
		sort( $this->searched_post_types );
		$this->title_post_types = array_values( array_unique( $this->title_post_types ) );
		sort( $this->title_post_types );
		$this->content_post_types = array_values( array_unique( $this->content_post_types ) );
		sort( $this->content_post_types );
		$this->document_post_types = array_values( array_unique( $this->document_post_types ) );
		sort( $this->document_post_types );
		$this->is_tainacan_search = true;
		$this->taxonomies = array_keys( $this->taxonomy_post_types );
		$this->relationships = array_map( 'intval', array_keys( $this->relationship_post_types ) );
		$this->relationship_targets = array_values( $targets );
		$this->compound_ids = array_values( array_unique( $compounds ) );
		$this->metadata_ids = array_map( 'intval', array_keys( $this->metadata_post_types ) );
	}

	/**
	 * Record that a metadata key may be matched on items of one post type.
	 *
	 * @param array  $scopes    Key => post type list, updated in place.
	 * @param int|string $key   Metadata id or taxonomy identifier.
	 * @param string $post_type Item post type being searched.
	 */
	private function allow_for_post_type( &$scopes, $key, $post_type ) {
		if ( ! isset( $scopes[ $key ] ) ) {
			$scopes[ $key ] = array();
		}
		$scopes[ $key ][] = $post_type;
	}

	/**
	 * Drop repository-level metadata placed in a private section of this collection.
	 *
	 * fetch_by_collection() skips that check for repository-level metadata, because one
	 * metadatum stores a different section id per collection. Children of a dropped
	 * compound are dropped with it.
	 *
	 * @param \Tainacan\Entities\Metadatum[] $metadata     Metadata returned for the collection.
	 * @param int                             $collection_id Collection being searched.
	 * @return \Tainacan\Entities\Metadatum[]
	 */
	private function omit_repository_metadata_in_private_sections( $metadata, $collection_id ) {
		if ( current_user_can( 'tnc_col_' . $collection_id . '_read_private_metasection' ) ) {
			return $metadata;
		}

		$hidden = array();
		foreach ( $metadata as $metadatum ) {
			if ( $this->repository_section_is_private( $metadatum, $collection_id ) ) {
				$hidden[ (int) $metadatum->get_id() ] = true;
			}
		}
		if ( empty( $hidden ) ) {
			return $metadata;
		}

		$changed = true;
		while ( $changed ) {
			$changed = false;
			foreach ( $metadata as $metadatum ) {
				$id = (int) $metadatum->get_id();
				$parent = (int) $metadatum->get_parent();
				if ( $parent && isset( $hidden[ $parent ] ) && ! isset( $hidden[ $id ] ) ) {
					$hidden[ $id ] = true;
					$changed = true;
				}
			}
		}

		$visible = array();
		foreach ( $metadata as $metadatum ) {
			if ( ! isset( $hidden[ (int) $metadatum->get_id() ] ) ) {
				$visible[] = $metadatum;
			}
		}
		return $visible;
	}

	/**
	 * Whether a repository-level metadatum is assigned to a private section of this collection.
	 *
	 * Other collections' section ids on the same metadatum are ignored. A metadatum with
	 * no section in this collection stays searchable.
	 *
	 * @param \Tainacan\Entities\Metadatum $metadatum     Metadatum to test.
	 * @param int                           $collection_id Collection being searched.
	 * @return bool
	 */
	private function repository_section_is_private( $metadatum, $collection_id ) {
		if ( ! $metadatum->is_repository_level() ) {
			return false;
		}
		$section_ids = get_post_meta( $metadatum->get_id(), 'metadata_section_id', false );
		if ( ! is_array( $section_ids ) ) {
			return false;
		}
		$private_statuses = get_post_stati( array( 'private' => true ) );
		foreach ( $section_ids as $section_id ) {
			if ( ! is_numeric( $section_id ) ) {
				continue;
			}
			$section_id = (int) $section_id;
			if ( (string) get_post_meta( $section_id, 'collection_id', true ) !== (string) $collection_id ) {
				continue;
			}
			if ( isset( $private_statuses[ get_post_status( $section_id ) ] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Collection a relationship metadatum points at.
	 *
	 * @param \Tainacan\Entities\Metadatum $metadatum Relationship metadatum.
	 * @return \Tainacan\Entities\Collection|null
	 */
	private function relationship_target_collection( $metadatum ) {
		$options = $metadatum->get_metadata_type_options();
		if ( ! is_array( $options ) || empty( $options['collection_id'] ) ) {
			return null;
		}
		$target = \Tainacan\Repositories\Collections::get_instance()->fetch( (int) $options['collection_id'] );
		return $target instanceof \Tainacan\Entities\Collection ? $target : null;
	}

	/**
	 * Whether the current user may read items of a collection through search.
	 *
	 * @param \Tainacan\Entities\Collection $collection Target collection.
	 * @return bool
	 */
	private function user_can_read_collection( $collection ) {
		$status = get_post_status_object( $collection->get_status() );
		if ( ! $status ) {
			return false;
		}
		if ( $status->public ) {
			return true;
		}
		return current_user_can( $collection->get_capabilities()->read_private_posts );
	}

	/**
	 * Lists the metadata whose values the current user may match through the search.
	 *
	 * Metadata::fetch_by_collection() already restricts them by capability: a private metadatum
	 * and a metadatum in a private section are only returned to users who can read them, and
	 * the children of a compound are only reached through a compound the user can read.
	 * Repository-level metadata are the exception: their section is one value per collection,
	 * so omit_repository_metadata_in_private_sections() applies that check afterwards.
	 * Disabled metadata are included, as their values were always searchable, and so are the
	 * control metadata (document type, thumbnail and collection), which fetch_by_collection()
	 * leaves out unless asked.
	 *
	 * @param \Tainacan\Entities\Collection|null $collection Collection being searched.
	 * @return \Tainacan\Entities\Metadatum[]
	 */
	private function get_searchable_metadata( $collection ) {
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
	 * @param \Tainacan\Entities\Metadatum[] $metadata Metadata that still take part in the textual search.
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

	/**
	 * LIKE match on a post column, limited to the collections that still include it.
	 *
	 * @param string   $column     posts column. Caller-controlled.
	 * @param string[] $post_types Item post types that still include the column.
	 * @param string   $esc_term   Quoted LIKE pattern.
	 * @return string SQL boolean expression, or an empty string when no collection includes it.
	 */
	private function post_field_like_sql( $column, $post_types, $esc_term ) {
		global $wpdb;
		if ( empty( $post_types ) ) {
			return '';
		}
		$like = "$column LIKE {$esc_term}";
		$types = array_values( array_unique( $post_types ) );
		sort( $types );
		if ( $types === $this->searched_post_types ) {
			return $like;
		}
		return '(' . $like . " AND $wpdb->posts.post_type IN (" . $this->sql_string_list( $types ) . '))';
	}

	/**
	 * LIKE pattern for one search word, matching the previous unescaped wildcards.
	 *
	 * @param string $term Search word.
	 * @return string Quoted SQL string.
	 */
	private function like_pattern( $term ) {
		global $wpdb;
		$not_exact = empty( $this->query_instance->query_vars['exact'] );
		return $wpdb->prepare( '%s', $not_exact ? '%' . $term . '%' : $term );
	}

	/**
	 * Trim the characters the previous tokenizer removed from a search word.
	 *
	 * @param string $term Search word.
	 * @return string
	 */
	private function trim_search_term( $term ) {
		return trim( (string) $term, " '\"\n\r\t\v\0" );
	}

	/**
	 * Drop WordPress's relevance ORDER BY when every surviving word is excluded.
	 *
	 * parse_search_order() still runs for orderby=relevance when search_orderby_title
	 * is empty. A lone -word becomes " DESC", and a stopword plus -word becomes
	 * "WHEN  THEN 2". There is no positive term to rank, so the date order stands.
	 *
	 * @param string    $search_orderby ORDER BY fragment from parse_search_order().
	 * @param \WP_Query $wp_query       Query being ordered.
	 * @return string
	 */
	public function guard_exclusion_only_orderby( $search_orderby, $wp_query ) {
		if ( ! $wp_query instanceof \WP_Query || ! $this->query_has_only_item_post_types( $wp_query ) ) {
			return $search_orderby;
		}
		$terms = isset( $wp_query->query_vars['search_terms'] ) ? $wp_query->query_vars['search_terms'] : array();
		if ( ! is_array( $terms ) ) {
			return $search_orderby;
		}
		foreach ( $terms as $term ) {
			if ( ! is_string( $term ) || '' === $term ) {
				continue;
			}
			list( $excluded, $word ) = $this->strip_exclusion_prefix( $term );
			if ( ! $excluded && '' !== $word ) {
				return $search_orderby;
			}
		}
		return '';
	}

	/**
	 * Split a WordPress exclusion prefix off a search word.
	 *
	 * @param string $term Search word, possibly starting with the exclusion prefix.
	 * @return array{0: bool, 1: string} Whether the word is excluded, and the word without the prefix.
	 */
	private function strip_exclusion_prefix( $term ) {
		$prefix = apply_filters( 'wp_query_search_exclusion_prefix', '-' );
		if ( ! is_string( $prefix ) || '' === $prefix ) {
			return array( false, $term );
		}
		if ( substr( $term, 0, strlen( $prefix ) ) !== $prefix ) {
			return array( false, $term );
		}
		return array( true, substr( $term, strlen( $prefix ) ) );
	}

	/**
	 * One word matched in the title, the description, a related item, a term, or a metadata value.
	 *
	 * @param string $term Search word, without an exclusion prefix.
	 * @return string SQL boolean expression, or an empty string when the word is empty.
	 */
	private function build_term_clause( $term ) {
		global $wpdb;
		if ( '' === $term ) {
			return '';
		}

		$esc_term = $this->like_pattern( $term );
		$parts = array();
		$title = $this->post_field_like_sql( "$wpdb->posts.post_title", $this->title_post_types, $esc_term );
		$content = $this->post_field_like_sql( "$wpdb->posts.post_content", $this->content_post_types, $esc_term );
		if ( '' !== $title && '' !== $content && $this->title_post_types === $this->searched_post_types && $this->content_post_types === $this->searched_post_types ) {
			$parts[] = "($title OR $content)";
		} else {
			if ( '' !== $title ) {
				$parts[] = $title;
			}
			if ( '' !== $content ) {
				$parts[] = $content;
			}
		}

		$related = $this->related_item_exists_sql( $esc_term );
		if ( '' !== $related ) {
			$parts[] = $related;
		}
		$terms = $this->taxonomy_exists_sql( $esc_term );
		if ( '' !== $terms ) {
			$parts[] = $terms;
		}
		$meta = $this->meta_exists_sql( $esc_term );
		if ( '' !== $meta ) {
			$parts[] = $meta;
		}
		if ( empty( $parts ) ) {
			return '';
		}

		return '(' . implode( ' OR ', $parts ) . ')';
	}

	/**
	 * Statuses of a related item the current user is allowed to match.
	 *
	 * A public item of the target collection always matches. Private and pending
	 * match for a user who can read private items of that collection, and for the
	 * author. A draft matches on those same terms only when the query asked for
	 * drafts, which is how Items::_filter_where() treats the items list.
	 *
	 * @return string SQL boolean expression.
	 */
	private function related_item_status_sql() {
		$public = array_values( get_post_stati( array( 'public' => true ) ) );
		$restricted = array_values( get_post_stati( array( 'private' => true ) ) );
		$restricted = array_merge( $restricted, array_values( get_post_stati( array( 'pending' => true ) ) ) );
		if ( $this->related_query_includes_status( 'draft' ) ) {
			$restricted[] = 'draft';
		}
		$restricted = array_values( array_unique( $restricted ) );

		$target_types = array();
		$readable_types = array();
		$hidden_types = array();
		foreach ( $this->relationship_targets as $collection ) {
			$post_type = $collection->get_db_identifier();
			$target_types[] = $post_type;
			if ( current_user_can( $collection->get_items_capabilities()->read_private_posts ) ) {
				$readable_types[] = $post_type;
			} else {
				$hidden_types[] = $post_type;
			}
		}
		$target_types = array_values( array_unique( $target_types ) );
		$readable_types = array_values( array_unique( $readable_types ) );
		$hidden_types = array_values( array_unique( $hidden_types ) );

		$parts = array();
		if ( ! empty( $target_types ) ) {
			$parts[] = '(p2.post_type IN (' . $this->sql_string_list( $target_types ) . ') AND p2.post_status IN (' . $this->sql_string_list( $public ) . '))';
		}
		if ( empty( $restricted ) ) {
			return empty( $parts ) ? '(1=0)' : '(' . implode( ' OR ', $parts ) . ')';
		}
		$restricted_sql = $this->sql_string_list( $restricted );
		if ( ! empty( $readable_types ) ) {
			$parts[] = '(p2.post_type IN (' . $this->sql_string_list( $readable_types ) . ") AND p2.post_status IN ($restricted_sql))";
		}
		$user_id = (int) get_current_user_id();
		if ( $user_id && ! empty( $hidden_types ) ) {
			$parts[] = "(p2.post_author = $user_id AND p2.post_type IN (" . $this->sql_string_list( $hidden_types ) . ") AND p2.post_status IN ($restricted_sql))";
		}

		return empty( $parts ) ? '(1=0)' : '(' . implode( ' OR ', $parts ) . ')';
	}

	/**
	 * Whether the items query explicitly asked for one post status.
	 *
	 * An omitted post_status does not include draft. Items::_filter_where()
	 * uses the same rule.
	 *
	 * @param string $status Post status.
	 * @return bool
	 */
	private function related_query_includes_status( $status ) {
		if ( ! $this->query_instance instanceof \WP_Query ) {
			return false;
		}
		$post_status = $this->query_instance->get( 'post_status' );
		if ( empty( $post_status ) ) {
			return false;
		}
		if ( ! is_array( $post_status ) ) {
			$post_status = explode( ',', (string) $post_status );
		}
		return in_array( $status, $post_status, true );
	}

	/**
	 * Quote a list of SQL string literals.
	 *
	 * @param string[] $values Raw values.
	 * @return string Comma-separated quoted list.
	 */
	private function sql_string_list( $values ) {
		$quoted = array();
		foreach ( $values as $value ) {
			$quoted[] = "'" . esc_sql( (string) $value ) . "'";
		}
		return implode( ',', $quoted );
	}

	/**
	 * One word matched in a related item the current user can read.
	 *
	 * @param string $esc_term Quoted LIKE pattern.
	 * @return string EXISTS expression, or an empty string when there is no relationship.
	 */
	private function related_item_exists_sql( $esc_term ) {
		if ( empty( $this->relationships ) ) {
			return '';
		}
		global $wpdb;
		$content = ( defined( 'TAINACAN_DISABLE_CONTENT_RELATIONSHIP_SEARCH' ) && TAINACAN_DISABLE_CONTENT_RELATIONSHIP_SEARCH === true )
			? ''
			: "OR p2.post_content LIKE {$esc_term}";

		$keys = $this->scoped_in_sql( 'm_rel.meta_key', $this->relationship_post_types );
		return "EXISTS (
			SELECT 1
			FROM $wpdb->postmeta m_rel
			INNER JOIN $wpdb->posts p2 ON (m_rel.meta_value = p2.ID)
			WHERE $wpdb->posts.ID = m_rel.post_id
				AND $keys
				AND " . $this->related_item_status_sql() . "
				AND (p2.post_title LIKE {$esc_term} $content)
		)";
	}

	/**
	 * One word matched in a taxonomy term the current user can read.
	 *
	 * @param string $esc_term Quoted LIKE pattern.
	 * @return string EXISTS expression, or an empty string when there is no taxonomy.
	 */
	private function taxonomy_exists_sql( $esc_term ) {
		if ( ! $this->is_tainacan_search || empty( $this->taxonomies ) ) {
			return '';
		}
		global $wpdb;
		$tax_where = $this->scoped_in_sql( 'ttax.taxonomy', $this->taxonomy_post_types );
		if ( '' === $tax_where ) {
			return '';
		}
		return "EXISTS (
			SELECT trel.object_id
			FROM
				$wpdb->term_relationships AS trel
				INNER JOIN $wpdb->term_taxonomy AS ttax ON trel.term_taxonomy_id = ttax.term_taxonomy_id
				INNER JOIN $wpdb->terms AS tter ON ttax.term_id = tter.term_id
			WHERE
				$wpdb->posts.ID = trel.object_id AND $tax_where AND (tter.name LIKE {$esc_term})
		)";
	}

	/**
	 * One word matched in a metadata value the current user can read.
	 *
	 * Relationship rows and compound parent rows are left out: they store ids.
	 * The related item is matched in related_item_exists_sql(), and compound
	 * children stay in the metadata list.
	 *
	 * @param string $esc_term Quoted LIKE pattern.
	 * @return string EXISTS expression, or an empty string outside a Tainacan search.
	 */
	private function meta_exists_sql( $esc_term ) {
		if ( ! $this->is_tainacan_search ) {
			return '';
		}
		global $wpdb;
		$excluded = array_fill_keys( array_map( 'intval', array_merge( $this->relationships, $this->compound_ids ) ), true );
		$scopes = $this->metadata_post_types;
		foreach ( array_keys( $scopes ) as $metadata_id ) {
			if ( isset( $excluded[ (int) $metadata_id ] ) ) {
				unset( $scopes[ $metadata_id ] );
			}
		}
		if ( ! empty( $this->document_post_types ) ) {
			$scopes[ \Tainacan\Media::$content_index_meta ] = $this->document_post_types;
		}
		$meta_keys_sql = $this->scoped_in_sql( 'm.meta_key', $scopes );
		$url_sql = $this->url_document_sql();

		$matchers = array();
		if ( '' !== $meta_keys_sql ) {
			$matchers[] = $meta_keys_sql;
		}
		if ( '' !== $url_sql ) {
			$matchers[] = $url_sql;
		}
		if ( empty( $matchers ) ) {
			return '';
		}
		$matcher_sql = 1 === count( $matchers ) ? $matchers[0] : '(' . implode( ' OR ', $matchers ) . ')';

		// The raw document is searched only when the item says it is a URL.
		// An attachment and a text document are searched through their indexed content.
		return "EXISTS (
			SELECT m.post_id
			FROM $wpdb->postmeta m
			WHERE (
				$wpdb->posts.ID = m.post_id
				AND $matcher_sql
				AND (m.meta_value LIKE {$esc_term})
			)
		)";
	}

	/**
	 * URL document address, limited to collections that still include document content.
	 *
	 * @return string SQL boolean expression, or an empty string when no collection includes it.
	 */
	private function url_document_sql() {
		global $wpdb;
		if ( empty( $this->document_post_types ) ) {
			return '';
		}
		$document = "(
						m.meta_key = 'document'
						AND EXISTS (
							SELECT 1
							FROM $wpdb->postmeta dt
							WHERE dt.post_id = m.post_id AND dt.meta_key = 'document_type' AND dt.meta_value = 'url'
						)";
		$types = $this->document_post_types;
		if ( $types !== $this->searched_post_types ) {
			$document .= " AND $wpdb->posts.post_type IN (" . $this->sql_string_list( $types ) . ')';
		}
		$document .= '
					)';
		return $document;
	}

	/**
	 * SQL predicate limiting a column to the keys the current user may read.
	 *
	 * A key allowed on every searched collection is a plain IN. A key allowed on
	 * only some of them is also limited to those item post types.
	 *
	 * @param string $column SQL column name. Caller-controlled, never request data.
	 * @param array  $scopes Key => post types where that key may be matched.
	 * @return string Boolean expression, or an empty string when there are no keys.
	 */
	private function scoped_in_sql( $column, $scopes ) {
		global $wpdb;
		$all = $this->searched_post_types;
		$universal = array();
		$groups = array();
		foreach ( $scopes as $key => $types ) {
			$types = array_values( array_unique( $types ) );
			sort( $types );
			if ( $types === $all ) {
				$universal[] = $key;
				continue;
			}
			$signature = implode( "\n", $types );
			if ( ! isset( $groups[ $signature ] ) ) {
				$groups[ $signature ] = array(
					'keys'  => array(),
					'types' => $types,
				);
			}
			$groups[ $signature ]['keys'][] = $key;
		}

		$parts = array();
		if ( ! empty( $universal ) ) {
			$parts[] = $column . ' IN (' . $this->sql_string_list( $universal ) . ')';
		}
		foreach ( $groups as $group ) {
			$parts[] = '(' . $column . ' IN (' . $this->sql_string_list( $group['keys'] ) . ')'
				. " AND $wpdb->posts.post_type IN (" . $this->sql_string_list( $group['types'] ) . '))';
		}
		if ( empty( $parts ) ) {
			return '';
		}
		return 1 === count( $parts ) ? $parts[0] : '(' . implode( ' OR ', $parts ) . ')';
	}

	/**
	 * OR of one clause per word. Words with the exclusion prefix are required to miss.
	 *
	 * @return string SQL boolean expression, or an empty string when there are no words.
	 */
	private function search_clauses() {
		$includes = array();
		$excludes = array();
		foreach ( $this->get_search_terms() as $term ) {
			if ( ! is_string( $term ) || '' === $term ) {
				continue;
			}
			list( $excluded, $word ) = $this->strip_exclusion_prefix( $term );
			$clause = $this->build_term_clause( $word );
			if ( '' === $clause ) {
				continue;
			}
			if ( $excluded ) {
				$excludes[] = $clause;
			} else {
				$includes[] = $clause;
			}
		}
		if ( empty( $includes ) && empty( $excludes ) ) {
			return '';
		}
		$sql = empty( $includes ) ? '1=1' : '(' . implode( ' OR ', $includes ) . ')';
		foreach ( $excludes as $excluded ) {
			$sql .= " AND NOT ($excluded)";
		}
		return $sql;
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

		$search_query = $this->search_clauses();

		if ( $search_query != '' ) {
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