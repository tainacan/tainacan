<?php

namespace Tainacan\Repositories;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

use Tainacan\Entities;
use \Respect\Validation\Validator as v;
use Tainacan\Entities\Item;

/**
 * Repository for managing Tainacan items.
 *
 * Handles all database operations for items including creation,
 * updates, deletion, and querying with proper validation and logging.
 *
 * @since 1.0.0
 */
class Items extends Repository {
	use \Tainacan\Traits\Singleton_Instance;

	public $entities_type = '\Tainacan\Entities\Item';

	// temporary variable used to filter items query
	private $fetching_from_collections = [];

	/**
	 * Temporary state for the optional relationship metaquery posts_where filter.
	 *
	 * @var array{meta_id?: string, search_meta_id?: string, search_meta_value?: string}
	 */
	private $relationsip_metaquery = [];

	/**
	 * Secondary ORDER BY used after WordPress search relevance, for the query in progress.
	 *
	 * @var string|null
	 */
	private $search_relevance_tail = null;

	protected function init() {
		add_filter( 'comments_open', [$this, 'hook_comments_open'], 10, 2);
		add_action( 'tainacan-api-item-updated', array( &$this, 'hook_api_updated_item' ), 10, 2 );
		add_filter( 'map_meta_cap', array( $this, 'map_meta_cap' ), 10, 4 );
	}

	/**
	 * Post statuses Tainacan lists and counts as items.
	 *
	 * Trash has its own tab. `future` stays a valid WordPress status: it is
	 * hidden from these totals and from the items query unless a site adds it
	 * through the `tainacan-managed-item-statuses` filter. A status added there
	 * is listed even when WordPress has not registered it, and recovery leaves
	 * it alone. Other unknown statuses stay out of the total and can be moved
	 * to draft.
	 *
	 * @return string[]
	 */
	public function get_managed_item_statuses() {
		$statuses = apply_filters( 'tainacan-managed-item-statuses', array( 'publish', 'private', 'pending', 'draft' ) );
		$statuses = array_values( array_filter( array_map( 'sanitize_key', (array) $statuses ) ) );

		if ( empty( $statuses ) ) {
			return array( 'publish', 'private', 'pending', 'draft' );
		}

		return $statuses;
	}

	/**
	 * Statuses that must not be reported as unrecognized.
	 *
	 * Trash is a Tainacan tab. `inherit` and `auto-draft` are WordPress internals.
	 *
	 * @return string[]
	 */
	public function get_item_statuses_not_warned() {
		return array( 'trash', 'inherit', 'auto-draft' );
	}

	/**
	 * Item IDs in this collection whose post_status WordPress does not know
	 * and that Tainacan does not list.
	 *
	 * Registered statuses are left alone, including `future` and any status
	 * the admin already lists as a tab. A slug added through
	 * `tainacan-managed-item-statuses` is left alone too, even when WordPress
	 * has not registered it. WordPress queries only registered statuses, so
	 * this lookup is SQL.
	 *
	 * @param \Tainacan\Entities\Collection $collection
	 * @return int[]
	 */
	public function fetch_unmanaged_status_item_ids( $collection ) {
		global $wpdb;

		$left_alone = array_values( array_unique( array_filter( array_map(
			'sanitize_key',
			array_merge( array_keys( get_post_stati() ), $this->get_managed_item_statuses() )
		) ) ) );
		if ( empty( $left_alone ) ) {
			return array();
		}

		$placeholders = implode( ', ', array_fill( 0, count( $left_alone ), '%s' ) );
		$params = array_merge( array( $collection->get_db_identifier() ), $left_alone );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- placeholders are a repeated %s list.
		$ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ($placeholders)",
			...$params
		) );

		return array_map( 'intval', is_array( $ids ) ? $ids : array() );
	}

	protected function _get_map() {
		$entity = $this->get_name();
		return apply_filters( "tainacan-get-map-$entity", [
			'title'             => [
				'map'         => 'post_title',
				'title'       => __( 'Title', 'tainacan' ),
				'type'        => 'string',
				'description' => __( 'Title of the item', 'tainacan' ),
				'on_error'    => __( 'The title should be a text value and not empty', 'tainacan' ),
				//'validation'  => v::stringType()->notEmpty(),
			],
			'status'            => [
				'map'         => 'post_status',
				'title'       => __( 'Status', 'tainacan' ),
				'type'        => 'string',
				'default'     => 'draft',
				'description' => __( 'The current situation of the item. Notice that the item visibility also depends on the collection status.', 'tainacan' )
			],
			'description'       => [
				'map'         => 'post_content',
				'title'       => __( 'Description', 'tainacan' ),
				'type'        => 'string',
				'description' => __( 'The item description', 'tainacan' ),
				'default'     => '',
				'validation'  => ''
			],
			'collection_id'     => [
				'map'         => 'meta',
				'title'       => __( 'Collection', 'tainacan' ),
				'type'        => 'integer',
				'description' => __( 'The collection ID', 'tainacan' ),
				'validation'  => ''
			],
			'author_id'         => [
				'map'         => 'post_author',
				'title'       => __( 'Author', 'tainacan' ),
				'type'        => 'string',
				'description' => __( 'The item author\'s user ID (numeric string)', 'tainacan' )
			],
			'slug' => [
				'map'         => 'post_name',
				'title'       => __( 'Slug', 'tainacan' ),
				'type'        => 'string',
				'description' => __( 'Slug is the editable portion of a page link, located a the end of an URL. Usually presents the title of the item without special characters, separated by hiphen instead of spaces.', 'tainacan' ),
				//'validation' => v::stringType(),
			],
			'creation_date'     => [
				'map'         => 'post_date',
				'title'       => __( 'Creation Date', 'tainacan' ),
				'type'        => 'string',
				'description' => __( 'The item creation date', 'tainacan' )
			],
			'modification_date' => [
				'map'         => 'post_modified',
				'title'       => __( 'Modification Date', 'tainacan' ),
				'type'        => 'string',
				'description' => __( 'The item modification date', 'tainacan' )
			],
			'terms'             => [
				'map'         => 'terms',
				'title'       => __( 'Term IDs', 'tainacan' ),
				'type'        => 'array',
				'description' => __( 'The item term IDs', 'tainacan' ),
				'items'       => [ 'type' => ['string', 'integer']	],
			],
			'document_type'     => [
				'map'         => 'meta',
				'title'       => __( 'Document Type', 'tainacan' ),
				'type'        => 'string',
				'description' => __( 'The document type, can be a local attachment, an external URL or a text', 'tainacan' ),
				'on_error'    => __( 'Invalid document type', 'tainacan' ),
				'enum'		  => [ 'attachment', 'url', 'text', 'empty' ],
				'validation'  => v::stringType()->in( [ 'attachment', 'url', 'text', 'empty' ] ),
				'default'     => 'empty'
			],
			'document'          => [
				'map'         => 'meta',
				'title'       => __( 'Document', 'tainacan' ),
				'type'        => 'string',
				'description' => __( 'The item main content. May be a file attached, an URL or a text depending on the type of the document.', 'tainacan' ),
				'on_error'    => __( 'Invalid document', 'tainacan' ),
				'default'     => ''
			],
			'document_options'=> [
				'map'         => 'meta',
				'title'       => __( 'Document options', 'tainacan' ),
				'type'        => 'object',
				'description' => __( 'Object of options related to the document display.', 'tainacan' ),
				'on_error'    => __( 'Invalid document options', 'tainacan' ),
				'properties'  => array(
					'forced_iframe' => array(
						'description' => __( 'Render content in iframe', 'tainacan' ),
						'type'        => 'boolean',
						'context'     => array( 'view', 'edit', 'embed' ),
						'default'     => false
					),
					'is_image' => array(
						'title' => __( 'Is link to external image', 'tainacan' ),
						'description' => __( 'Is link to external image', 'tainacan' ),
						'type'        => 'boolean',
						'context'     => array( 'view', 'edit', 'embed' ),
						'default'     => false
					),
					'forced_iframe_height'      => array(
						'description' => __( 'Iframe height (px)', 'tainacan' ),
						'type'        => 'number',
						'context'     => array( 'view', 'edit', 'embed' ),
						'default'     => 450
					),
					'forced_iframe_width' => array(
						'description' => __( 'Iframe width (px)' , 'tainacan'),
						'type'        => 'number',
						'context'     => array( 'view', 'edit', 'embed' ),
						'default'     => 600
					),
					'forced_iframe_allowfullscreen' => array(
						'description' => __( 'Allow fullscreen on forced iframe', 'tainacan' ),
						'type'        => 'boolean',
						'context'     => array( 'view', 'edit', 'embed' ),
						'default'     => false
					),
				)
			],
			'document_content_index'     => [
				'map'         => 'meta',
				'title'       => __( 'Document Content Index', 'tainacan' ),
				'type'        => 'string',
				'description' => __( 'The document content to be used in textual search', 'tainacan' ),
			],
			'_thumbnail_id'     => [
				'map'         => 'meta',
				'title'       => __( 'Thumbnail', 'tainacan' ),
				'description' => __( 'Squared reduced-size version of a picture that helps recognizing and organizing files', 'tainacan' ),
				'type'        => ['integer', 'string'],
			],
			'comment_status'  => [
				'map'         => 'comment_status',
				'title'       => __( 'Comment Status', 'tainacan' ),
				'type'        => 'string',
				'description' => __( 'Item comment status: "open" means comments are allowed, "closed" means comments are not allowed.', 'tainacan' ),
				'default'     => get_default_comment_status(Entities\Collection::get_post_type()),
				'enum'        => [ 'open', 'closed' ],
				'validation' => v::optional(v::stringType()->in( [ 'open', 'closed' ] )),
			],
		] );
	}

	/**
	 * Get generic labels for the custom post types created for each collection
	 *
	 * @see \Tainacan\Entities\Collection::register_collection_item_post_type()
	 *
	 * @return array Labels in the format expected by register_post_type()
	 */
	public function get_cpt_labels() {
		return array(
			'name'               => __( 'Items', 'tainacan' ),
			'singular_name'      => __( 'Item', 'tainacan' ),
			'add_new'            => __( 'Add new', 'tainacan' ),
			'add_new_item'       => __( 'Add new', 'tainacan' ),
			'edit_item'          => __( 'Edit Item', 'tainacan' ),
			'new_item'           => __( 'New Item', 'tainacan' ),
			'view_item'          => __( 'View Item', 'tainacan' ),
			'search_items'       => __( 'Search items', 'tainacan' ),
			'not_found'          => __( 'No items found', 'tainacan' ),
			'not_found_in_trash' => __( 'No items found in trash', 'tainacan' ),
			'parent_item_colon'  => __( 'Parent item:', 'tainacan' ),
		);
	}

	/**
	 * Register each Item post_type
	 * {@inheritDoc}
	 *
	 * @see \Tainacan\Repositories\Repository::register_post_type()
	 */
	public function register_post_type() {
		
		$Tainacan_Collections = \Tainacan\Repositories\Collections::get_instance();
		$Tainacan_Taxonomies  = \Tainacan\Repositories\Taxonomies::get_instance();

		// TODO: This can be a problem in large repositories.
		$collections = $Tainacan_Collections->fetch( ['nopaging' => true], 'OBJECT' );
		$taxonomies  = $Tainacan_Taxonomies->fetch( [
			'status' => [
				'auto-draft',
				'draft',
				'publish',
				'private',
				'pending'
			]
		], 'OBJECT' );

		if ( ! is_array( $collections ) ) {
			return;
		}

		// register collections post type and associate taxonomies
		foreach ( $collections as $collection ) {
			$collection->register_collection_item_post_type();
		}

		// register taxonomies
		if ( is_array( $taxonomies ) && sizeof( $taxonomies ) > 0 ) {
			foreach ( $taxonomies as $taxonomy ) {
				$taxonomy->tainacan_register_taxonomy();
			}
		}

		// register taxonomies to collections considering metadata inheritance
		$Tainacan_Taxonomies->register_taxonomies_for_all_collections($collections);

	}

	public function insert( $item ) {
		return parent::insert( $item );
	}

	/**
	 * fetch items based on ID or WP_Query args
	 *
	 * Items are stored as posts. Check WP_Query docs
	 * to learn all args accepted in the $args parameter (@see https://developer.wordpress.org/reference/classes/wp_query/)
	 * You can also use a mapped property, such as name and description, as an argument and it will be mapped to the
	 * appropriate WP_Query argument
	 *
	 * If a number is passed to $args, it will return a \Tainacan\Entities\Item object.  But if the post is not found or
	 * does not match the entity post type, it will return an empty array
	 *
	 * The second paramater specifies from which collections item should be fetched.
	 * You can pass the Collection ID or object, or an Array of IDs or collection objects
	 *
	 * @param array $args WP_Query args || int $args the item id
	 * @param array $collections Array Entities\Collection || Array int collections IDs || int collection id || Entities\Collection collection object
	 * @param string $output The desired output format (@see \Tainacan\Repositories\Repository::fetch_output() for possible values)
	 *
	 * @return \WP_Query|Array|Item an instance of wp query OR array of entities OR a Item;
	 */
	public function fetch( $args = [], $collections = [], $output = null ) {

		$Tainacan_Collections = \Tainacan\Repositories\Collections::get_instance();

		if ( is_numeric( $args ) ) {

			$existing_post = get_post( $args );
			if ( $existing_post instanceof \WP_Post ) {
				try {
					$item = new Entities\Item( $existing_post );
					$collection = $item->get_collection();
					if (isset($collection) && $collection->can_read()) {
						return $item;
					}
					return [];
				} catch (\Exception $e) {
					return [];
				}
			} else {
				return [];
			}

		}

		$no_collection_set = false;

		/**
		 * We cannot use $collections->fetch() here because facets
		 * filter wp_query to just return the query and not the results
		 * See Repositories\Metadata::fetch_all_metadatum_values()
		 *
		 * Conceptually, it's a good idea that a fetch() method like this only
		 * produces one WP_Query request
		 */
		if ( empty( $collections ) ) {
			$no_collection_set = true;
			$post_types = get_post_types();

			$collections = array_map( function($el) use ($Tainacan_Collections) {
				if ( $id = $Tainacan_Collections->get_id_by_db_identifier($el) ) {
					return $id;
				}
			} , $post_types);
		}

		if ( is_numeric( $collections ) ) {
			$collections = $Tainacan_Collections->fetch( $collections );
		}

		$collections_objects = [];
		$cpt                 = [];

		if ( $collections instanceof Entities\Collection ) {
			$collections_objects[] = $collections;
		} elseif ( is_array( $collections ) ) {
			foreach ( $collections as $col ) {
				if ( is_numeric( $col ) ) {
					$col = $Tainacan_Collections->fetch( $col );
				}
				if ( $col instanceof Entities\Collection ) {
					$collections_objects[] = $col;
				}
			}
		}

		foreach ( $collections_objects as $collection ) {
			/**
			 * If no specific collection was queried, we will fetch
			 * mimick WordPress behavior and return only collections current user can read
			 */
			if ( $no_collection_set) {
				$status_obj = get_post_status_object( $collection->get_status() );
				if ( $status_obj->public || current_user_can( $collection->cap->read_private_posts ) ) {

					$cpt[] = $collection->get_db_identifier();
				}
			} else {
				$cpt[] = $collection->get_db_identifier();
			}

		}

		$this->fetching_from_collections = $collections_objects;

		if ( empty( $cpt ) ) {
			$cpt[] = 'please-return-nothing';
		}

		$args = $this->parse_fetch_args( $args );

		$args['post_type'] = $cpt;

		// If no orderby was passed, or if only one orderby parameter is passed
		// we add a second criteria to order by ID and make sure items are always returned in the same order
		// See #337
		if ( ! isset($args['orderby']) ) {
			$args['orderby'] = 'post_date';
		}
		if ( ! isset($args['order']) ) {
			$args['order'] = 'DESC';
		}
		if ( is_string( $args['orderby'] ) ) {
			$new_order = [
				$args['orderby'] => $args['order'],
				'ID' => 'DESC'
			];
			$args['orderby'] = $new_order;
		}

		$args = $this->maybe_order_search_by_relevance( $args );

		if ( defined('TAINACAN_ENABLE_RELATIONSHIP_METAQUERY') && true === TAINACAN_ENABLE_RELATIONSHIP_METAQUERY ) {
			$args = $this->parse_relationship_metaquery($args);
		}

		if ( !defined('TAINACAN_DISABLE_CORE_METADATA_ON_ADVANCED_SEARCH') || false === TAINACAN_DISABLE_CORE_METADATA_ON_ADVANCED_SEARCH ) {
			$args = $this->parse_core_metadata_for_advanced_search($args, $collections_objects);
		}

		$args = apply_filters( 'tainacan-fetch-args', $args, 'items' );

		$should_filter = is_user_logged_in() && sizeof($cpt) > 1;

		if ( $should_filter ) {
			add_filter('posts_where', [$this, '_filter_where'], 10, 2);
		}

		$wp_query = new \WP_Query( $args );
		$this->remove_search_relevance_order();

		if ( $should_filter ) {
			remove_filter('posts_where', [$this, '_filter_where']);
		}

		return $this->fetch_output( $wp_query, $output );
	}

	/**
	 * Rank a textual search by title and description when the requested sort is relevance.
	 *
	 * WordPress only applies that ranking when orderby is the string "relevance".
	 * The ranking stays best-match-first. Creation date, in the requested direction,
	 * is the tiebreak, then the item ID. Any other orderby is left untouched, so an
	 * explicit title, date or metadata sort replaces the ranking. ID-only queries
	 * (the facets subquery) keep their own order. When the Search and performance
	 * option is off, or TAINACAN_DISABLE_SEARCH_RELEVANCE is defined, the relevance
	 * key is rewritten to creation date and the ranking is not built.
	 *
	 * @param array $args WP_Query args, after the string orderby has been normalized.
	 * @return array
	 */
	private function maybe_order_search_by_relevance( $args ) {
		if ( empty( $args['s'] ) || ( isset( $args['fields'] ) && 'ids' === $args['fields'] ) ) {
			return $args;
		}
		if ( ! is_array( $args['orderby'] ) || ! isset( $args['orderby']['relevance'] ) ) {
			return $args;
		}

		$relevance_enabled = defined( 'TAINACAN_DISABLE_SEARCH_RELEVANCE' )
			? ! TAINACAN_DISABLE_SEARCH_RELEVANCE
			: (bool) get_option( 'tainacan_option_enable_search_relevance', true );
		if ( ! $relevance_enabled ) {
			$direction = $args['orderby']['relevance'];
			unset( $args['orderby']['relevance'] );
			if ( ! isset( $args['orderby']['date'] ) && ! isset( $args['orderby']['post_date'] ) ) {
				$args['orderby'] = array( 'post_date' => is_string( $direction ) ? $direction : 'DESC' ) + $args['orderby'];
			}
			return $args;
		}

		$orderby   = $args['orderby'];
		$direction = $orderby['relevance'];
		unset( $orderby['relevance'] );
		if ( ! isset( $orderby['date'] ) && ! isset( $orderby['post_date'] ) ) {
			$orderby = array( 'post_date' => is_string( $direction ) ? $direction : 'DESC' ) + $orderby;
		}

		$tail = $this->compile_orderby_tail( $orderby );
		if ( '' === $tail ) {
			return $args;
		}

		$this->search_relevance_tail       = $tail;
		$args['orderby']                    = 'relevance';
		$args['tainacan_relevance_order']   = true;
		add_filter( 'posts_orderby', array( $this, 'search_relevance_orderby' ), 10, 2 );

		return $args;
	}

	/**
	 * Replace the date tail WordPress adds for orderby=relevance with the requested sort.
	 *
	 * @param string    $orderby ORDER BY clause without the ORDER BY keyword.
	 * @param \WP_Query $query   Query being ordered.
	 * @return string
	 */
	public function search_relevance_orderby( $orderby, $query ) {
		if ( ! $query instanceof \WP_Query || empty( $query->query_vars['tainacan_relevance_order'] ) || ! is_string( $this->search_relevance_tail ) || '' === $this->search_relevance_tail ) {
			return $orderby;
		}

		global $wpdb;
		$stripped = preg_replace(
			'/,\s*' . preg_quote( $wpdb->posts, '/' ) . '\.post_date\s+(ASC|DESC)\s*$/i',
			'',
			$orderby,
			1
		);
		if ( ! is_string( $stripped ) || $stripped === $orderby ) {
			return $orderby;
		}

		return $stripped . ', ' . $this->search_relevance_tail;
	}

	/**
	 * @param array $orderby Map of orderby key to ASC or DESC.
	 * @return string Empty when a key is not a post column WordPress can sort without an extra join.
	 */
	private function compile_orderby_tail( $orderby ) {
		global $wpdb;

		$columns = array(
			'date'          => 'post_date',
			'post_date'     => 'post_date',
			'title'         => 'post_title',
			'post_title'    => 'post_title',
			'name'          => 'post_name',
			'post_name'     => 'post_name',
			'modified'      => 'post_modified',
			'post_modified' => 'post_modified',
			'ID'            => 'ID',
			'menu_order'    => 'menu_order',
			'author'        => 'post_author',
			'post_author'   => 'post_author',
		);
		$parts = array();

		foreach ( $orderby as $key => $direction ) {
			if ( 'rand' === $key ) {
				$parts[] = 'RAND()';
				continue;
			}
			if ( ! isset( $columns[ $key ] ) ) {
				return '';
			}
			$direction = ( is_string( $direction ) && 'ASC' === strtoupper( $direction ) ) ? 'ASC' : 'DESC';
			$parts[]   = "{$wpdb->posts}.{$columns[ $key ]} {$direction}";
		}

		return implode( ', ', $parts );
	}

	private function remove_search_relevance_order() {
		remove_filter( 'posts_orderby', array( $this, 'search_relevance_orderby' ), 10 );
		$this->search_relevance_tail = null;
	}

	/**
	 * fetch items IDs based on WP_Query args
	 *
	 * to learn all args accepted in the $args parameter (@see https://developer.wordpress.org/reference/classes/wp_query/)
	 * You can also use a mapped property, such as name and description, as an argument and it will be mapped to the
	 * appropriate WP_Query argument
	 *
	 * The second paramater specifies from which collections item should be fetched.
	 * You can pass the Collection ID or object, or an Array of IDs or collection objects
	 *
	 * @param array $args WP_Query args || int $args the item id
	 * @param array $collections Array Entities\Collection || Array int collections IDs || int collection id || Entities\Collection collection object
	 *
	 * @return Array array of IDs;
	 */
	public function fetch_ids( $args = [], $collections = [] ) {

		$args['fields'] = 'ids';

		return $this->fetch( $args, $collections )->get_posts();
	}

	/**
	 * Fetch one Item entity based on query args.
	 *
	 * @param array $args WP_Query args
	 * @param array $collections Array Entities\Collection || Array int collections IDs || int collection id || Entities\Collection collection object
	 *
	 * @return false|Entities\Item The Item entity or false if none was found
	 */
	public function fetch_one( $args = [], $collections = [] ) {
		if ( ! is_array( $args ) ) {
			return false;
		}

		$args['posts_per_page'] = 1;

		$results = $this->fetch( $args, $collections, 'OBJECT' );

		if ( is_array( $results ) && sizeof( $results ) > 0 && $results[0] instanceof Entities\Item ) {
			return $results[0];
		}

		return false;
	}

	/**
	 * When querying posts without explictly asking for a post_status, WordPress will
	 * check current user capabilities and return posts user can read based on read_private_posts capabilities.
	 *
	 * However, when querying for multiple post types, WordPress does not handle a per post type permission check. It either
	 * return only public posts or all private posts if read_private_multiple_post_types cap is present.
	 *
	 * This hook fixes this, modifying the where clause.
	 *
	 * @param string $where the wehere clause
	 * @param \WP_Query $wp_query
	 * @return string The modified where clause
	 */
	public function _filter_where($where, $wp_query) {
		global $wpdb;
		$clauses = [];
		$user_id = get_current_user_id();
		$post_status = $wp_query->get( 'post_status' );
		$post_status = is_array($post_status) || empty($post_status) ? $post_status : explode(",", $post_status);

		foreach ($this->fetching_from_collections as $collection) {

			$read_private_cap = $collection->get_items_capabilities()->read_private_posts;

			$clause = '(';

				$clause .= "{$wpdb->posts}.post_type = '{$collection->get_db_identifier()}' AND (";
					$status_clause = [];

					// public status
					$public_states = get_post_stati( array( 'public' => true ) );
					foreach ( (array) $public_states as $state ) {
						if( empty($post_status) || in_array($state, $post_status) )
							$status_clause[] = "{$wpdb->posts}.post_status = '$state'";
					}

					// private statuses
					$private_states = get_post_stati( array( 'private' => true ) );
					foreach ( (array) $private_states as $state ) {
						if( empty($post_status) || in_array($state, $post_status) )
						$status_clause[] = current_user_can( $read_private_cap ) ? " {$wpdb->posts}.post_status = '$state'" : " {$wpdb->posts}.post_author = $user_id AND {$wpdb->posts}.post_status = '$state'";
					}

					// pending statuses
					$pending_states = get_post_stati( array( 'pending' => true ) );
					foreach ( (array) $pending_states as $state ) {
						if( empty($post_status) || in_array($state, $post_status) )
						$status_clause[] = current_user_can( $read_private_cap ) ? " {$wpdb->posts}.post_status = '$state'" : " {$wpdb->posts}.post_author = $user_id AND {$wpdb->posts}.post_status = '$state'";
					}

					//draft
					// $draft_states = get_post_stati( array( 'draft' => true ) );
					$draft_states = ['draft'];
					foreach ( $draft_states as $state ) {
						if( !empty($post_status) && in_array($state, $post_status) )
						$status_clause[] = current_user_can( $read_private_cap ) ? " {$wpdb->posts}.post_status = '$state'" : " {$wpdb->posts}.post_author = $user_id AND {$wpdb->posts}.post_status = '$state'";
					}
					$clause .= implode(' OR ', $status_clause);
				$clause .= ')';

			$clause .= ')';

			$clauses[] = $clause;

		}

		$final = '(' . implode(' OR ', $clauses) . ')';

		// find post_type and post_status queries. They always come one right after another
		$regexp = '/(' . $wpdb->posts . '\.post_type.+AND \(' . $wpdb->posts . '\.post_status.+\))/';

		return \preg_replace($regexp, $final, $where);

	}

	public function update( $object, $new_values = null ) {
		return $this->insert( $object );
	}

	/**
	 * generate a content of document to index.
	 *
	 * @param  Entities\Item $item The item
	 *
	 * @return boolean
	 */
	public function generate_index_content(Entities\Item $item) {
		$TainacanMedia = \Tainacan\Media::get_instance();
		if ( empty( $item->get_document() ) || $item->get_document_type() === 'empty' ) {
			return $TainacanMedia->clear_document_content_index( $item->get_ID() );
		} elseif ( $item->get_document_type() == 'attachment' ) {
			if (! wp_attachment_is_image( $item->get_document() ) ) {
				$filepath = get_attached_file( $item->get_document() );
				return $TainacanMedia->index_pdf_content( $filepath, $item->get_ID() );
			}
		} elseif ( $item->get_document_type() == 'text' ) {
			return $TainacanMedia->index_text_document_content( $item->get_document(), $item->get_ID() );
		}
		return true;
	}

	/**
	 * Extract document textual content without persisting it to the item.
	 *
	 * Plugins may short-circuit default extraction via the
	 * `tainacan_extract_document_content` filter (for example, to handle URL
	 * documents or alternate PDF pipelines).
	 *
	 * @param  Entities\Item       $item    The item.
	 * @param  mixed               $context Optional context passed to filters (e.g. a REST request).
	 *
	 * @return string|false|\WP_Error Extracted text, false on generic failure, or WP_Error with a message.
	 */
	public function extract_document_content( Entities\Item $item, $context = null ) {
		/**
		 * Filters document content extraction for an item.
		 *
		 * Return a non-null value to bypass Tainacan's default PDF attachment extraction:
		 * - string: extracted text (empty string is allowed)
		 * - false: extraction failed; REST uses a generic error message
		 * - \WP_Error: extraction failed; REST uses the error message
		 *
		 * Return null to use the default extraction path.
		 *
		 * @param null|string|false|\WP_Error $extracted_content Extracted content or error.
		 * @param Entities\Item               $item              The item.
		 * @param mixed                       $context           Optional context (e.g. \WP_REST_Request).
		 */
		$extracted_content = apply_filters( 'tainacan_extract_document_content', null, $item, $context );

		if ( $extracted_content !== null ) {
			if ( is_string( $extracted_content ) ) {
				$extracted_content = \Tainacan\Media::sanitize_document_content_index_text( $extracted_content );
			}

			return $extracted_content;
		}

		return $this->extract_document_content_default( $item );
	}

	/**
	 * Whether document content extraction is available for an item in the admin UI.
	 *
	 * @param Entities\Item $item The item.
	 *
	 * @return bool
	 */
	public function supports_document_content_extraction( Entities\Item $item ) {
		$supports = ! is_wp_error( $this->validate_default_pdf_document_extraction( $item ) );

		/**
		 * Filters whether document content extraction is available for an item.
		 *
		 * Plugins may return true for document types handled by
		 * `tainacan_extract_document_content` (for example, URL documents).
		 *
		 * @param bool          $supports Whether Tainacan's default extraction is supported.
		 * @param Entities\Item $item     The item.
		 */
		return (bool) apply_filters( 'tainacan_item_supports_document_content_extraction', $supports, $item );
	}

	/**
	 * Validates that an item qualifies for default PDF document content extraction.
	 *
	 * @param Entities\Item $item The item.
	 *
	 * @return true|\WP_Error True when valid, WP_Error otherwise.
	 */
	private function validate_default_pdf_document_extraction( Entities\Item $item ) {
		if ( empty( $item->get_document() ) ) {
			return new \WP_Error(
				'no_document',
				__( 'This item has no document.', 'tainacan' )
			);
		}

		if ( ! \Tainacan\Media::is_index_pdf_content_enabled() ) {
			return new \WP_Error(
				'pdf_extraction_disabled',
				__( 'PDF text extraction is disabled in settings.', 'tainacan' )
			);
		}

		if ( $item->get_document_type() !== 'attachment' ) {
			return new \WP_Error(
				'unsupported_document_type',
				__( 'Document text extraction is only available for file documents.', 'tainacan' )
			);
		}

		if ( wp_attachment_is_image( $item->get_document() ) ) {
			return new \WP_Error(
				'unsupported_document_type',
				__( 'Document text extraction is not available for image documents.', 'tainacan' )
			);
		}

		if ( get_post_mime_type( $item->get_document() ) !== 'application/pdf' ) {
			return new \WP_Error(
				'unsupported_document_type',
				__( 'Document text extraction is only available for PDF documents.', 'tainacan' )
			);
		}

		return true;
	}

	/**
	 * Default PDF attachment extraction used when no filter overrides the request.
	 *
	 * @param Entities\Item $item The item.
	 *
	 * @return string|false|\WP_Error
	 */
	private function extract_document_content_default( Entities\Item $item ) {
		$validation = $this->validate_default_pdf_document_extraction( $item );

		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		$filepath = get_attached_file( $item->get_document() );

		if ( empty( $filepath ) || ! file_exists( $filepath ) ) {
			return new \WP_Error(
				'document_file_not_found',
				__( 'The document file could not be found.', 'tainacan' )
			);
		}

		$content = \Tainacan\Media::get_instance()->extract_pdf_content( $filepath, $item->get_ID() );

		if ( ! is_string( $content ) ) {
			return false;
		}

		return $content;
	}

	/**
	 * Get a default thumbnail ID from the item document.
	 *
	 * @param  Entities\Item $item The item
	 *
	 * @return int|null           The thumbnail ID or null if it was not possible to find a thumbnail
	 */
	public function get_thumbnail_id_from_document( Entities\Item $item ) {
		/**
		 * Hook to get thumbnail from document
		 */
		$thumb_id = apply_filters( 'tainacan-get-thumbnail-id-from-document', null, $item );

		if ( ! is_null( $thumb_id ) ) {
			return $thumb_id;
		}

		if ( empty( $item->get_document() ) ) {
			return null;
		}

		if ( $item->get_document_type() == 'attachment' ) {
			if ( wp_attachment_is_image( $item->get_document() ) ) {
				return $item->get_document();
			} else {

				$filepath      = get_attached_file( $item->get_document() );
				$TainacanMedia = \Tainacan\Media::get_instance();
				$thumb_blob    = $TainacanMedia->get_pdf_cover( $filepath );
				if ( $thumb_blob ) {
					$thumb_id = $TainacanMedia->insert_attachment_from_blob( $thumb_blob, basename( $filepath ) . '-cover.jpg' );

					return $thumb_id;
				}

			}
		} elseif ( $item->get_document_type() == 'url' ) {

			$TainacanEmbed = \Tainacan\Embed::get_instance();
			if ( $thumb_url = $TainacanEmbed->oembed_get_thumbnail( $item->get_document() ) ) {
				$meta_key = '_' . $thumb_url . '__thumb';

				$existing_thumb = get_post_meta( $item->get_id(), $meta_key, true );

				if ( is_numeric( $existing_thumb ) ) {
					return $existing_thumb;
				} else {
					$TainacanMedia = \Tainacan\Media::get_instance();
					$thumb_id      = $TainacanMedia->insert_attachment_from_url( $thumb_url );
					update_post_meta( $item->get_id(), $meta_key, $thumb_id );

					return $thumb_id;
				}
			}

		}

		return $thumb_id;
	}

	/**
	 * When updating an item document, set a default thumbnail to the item if it does not have one yet
	 *
	 * @param  Entities\Item $updated_item
	 * @param  array $attributes The paramaters sent to the API
	 *
	 * @return void
	 */
	public function hook_api_updated_item( Entities\Item $updated_item, $attributes ) {
		if ( array_key_exists( 'document', $attributes )
			&& empty( $updated_item->get__thumbnail_id() )
			&& ! empty( $updated_item->get_document() )
		) {

			$thumb_id = $this->get_thumbnail_id_from_document( $updated_item );
			if ( ! is_null( $thumb_id ) ) {
				set_post_thumbnail( $updated_item->get_id(), (int) $thumb_id );
			}

		}
		$this->generate_index_content( $updated_item );
	}

	/**
	 * Return if comment are open for this item (post_id) and the collection too
	 *
	 * @param bool $comments_open
	 * @param integer $post_id Item id
	 * @return bool
	 */
	public function hook_comments_open($comments_open, $post_id) {
		$item = self::get_entity_by_post($post_id);

		if($item != false && $item instanceof Entities\Item) {
			$collection = $item->get_collection();
			if( $collection != null && $collection->get_allow_comments() !== 'open' ) return false;
		}

		return $comments_open;
	}

	/**
	 * Filter to handle special permissions
	 *
	 * @see https://developer.wordpress.org/reference/hooks/map_meta_cap/
	 *
	 */
	public function map_meta_cap( $caps, $cap, $user_id, $args ) {

		// Even if the item is public, user must have read_private_posts if the collection is private
		if ( $cap == 'read_post' && is_array( $args ) && array_key_exists( 0, $args ) ) {

			$entity = $args[0];

			if ( is_numeric( $entity ) || $entity instanceof Entities\Item ) {

				if ( is_numeric( $entity ) ) {
					$entity = $this->fetch( (int) $entity );
				}

				if ( $entity instanceof Entities\Item ) {

					$collection = $entity->get_collection();

					if ( $collection instanceof Entities\Collection ) {
						$status_obj = get_post_status_object( $collection->get_status() );
						if ( ! $status_obj->public ) {
							$caps[] = $collection->get_capabilities()->read_private_posts;
						}
					}


				}
			}
		}

		return $caps;
	}

	private function get_related_items_by_collection($item, $collection, $metadata, $args=[]) {
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		if (!$collection instanceof \Tainacan\Entities\Collection || !$metadata instanceof \Tainacan\Entities\Metadatum || !$Tainacan_Metadata->metadata_is_enabled($collection, $metadata))
			return false;

		$prepared_items = array();
		$items = $this->fetch(array_merge([
			'meta_query' => [
				[
					'key'   => $metadata->get_id(),
					'value' => $item->get_id()
				]
			]
		], $args), $collection->get_id(), 'WP_Query');

		if ($items->have_posts()) {
			while ( $items->have_posts() ) {
				$items->the_post();
				$item_related = new \Tainacan\Entities\Item($items->post);
				$item_arr = $item_related->_toArray();
				$item_arr['thumbnail'] = $item_related->get_thumbnail();
				array_push($prepared_items, apply_filters( 'tainacan_add_related_item', $item_arr ) );
			}
			wp_reset_postdata();
		}

		return array(
			"found_posts" => $items->found_posts,
			'items' => $prepared_items
		);
	}

	public function fetch_related_items($item, $args=[]) {
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$Tainacan_Collections = \Tainacan\Repositories\Collections::get_instance();
		$current_collection = $item->get_collection();
		$metadatas = $Tainacan_Metadata->fetch([
			'meta_query' => [
				[
					'key'   => 'metadata_type',
					'value' => 'Tainacan\Metadata_Types\Relationship'
				],
				[
					'key' => '_option_collection_id',
					'value' => $current_collection->get_id()
				],
				[
					'key' => '_option_display_in_related_items',
					'value' => 'yes'
				]
			]
		], 'OBJECT');
		
		$response = array();
		foreach($metadatas as $metadata) {
			if($metadata->get_collection_id() == $Tainacan_Metadata->get_default_metadata_attribute()) {
				$collections = $Tainacan_Collections->fetch([], 'OBJECT');
				foreach($collections as $collection) {
					$related_items = $this->get_related_items_by_collection($item, $collection, $metadata, $args);
					if($related_items == false) continue;
					$response[$metadata->get_id() . '_' . $collection->get_id()] = array(
						'collection_id' => $collection->get_id(),
						'collection_name' => $collection->get_name(),
						'collection_url' => $collection->get_url(),
						'collection_slug' => $collection->get_slug(),
						'metadata_id' => $metadata->get_id(),
						'metadata_name' => $metadata->get_name(),
						'total_items' => $related_items['found_posts'],
						'items' => $related_items['items']
					);
				}
			} else {
				$collection = $metadata->get_collection();
				$related_items = $this->get_related_items_by_collection($item, $collection, $metadata, $args);
				if($related_items == false) continue;
				$response[$metadata->get_id()] = array(
					'collection_id' => $collection->get_id(),
					'collection_name' => $collection->get_name(),
					'collection_url' => $collection->get_url(),
					'collection_slug' => $collection->get_slug(),
					'metadata_id' => $metadata->get_id(),
					'metadata_name' => $metadata->get_name(),
					'total_items' => $related_items['found_posts'],
					'items' => $related_items['items']
				);
			}
		}

		return $response;
	}

	private function parse_relationship_metaquery ($args) {
		if ( isset($args['meta_query']) ) {
			$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
			foreach($args['meta_query'] as $idx => $meta) {
				// Nested group (relation plus indexed clauses): look for the relationship clause inside it.
				// The extra `posts_where` condition is still appended at the top level of the query.
				if ( Repository::is_query_group( $meta ) ) {
					$parsed_group = $this->parse_relationship_metaquery( [ 'meta_query' => $meta ] );
					$args['meta_query'][$idx] = $parsed_group['meta_query'];
					if ( has_filter( 'posts_where', array( $this, 'posts_where_relationship_metaquery' ) ) ) {
						return $args;
					}
					continue;
				}
				if ( ! is_array( $meta ) || ! isset( $meta['key'] ) || $meta['key'] === '' ) {
					continue;
				}
				$meta_id = $meta['key'];
				$metadata = $Tainacan_Metadata->fetch($meta_id);
				if (
					isset($metadata) &&
					$metadata instanceof \Tainacan\Entities\Metadatum &&
					$metadata->get_metadata_type() === 'Tainacan\\Metadata_Types\\Relationship' &&
					(isset($meta['compare']) && !in_array($meta['compare'], ['IN', 'NOT IN', '=']))
				) {
					$options  = $metadata->get_metadata_type_options();
					if ( isset($options) && isset($options['search']) ) {
						$search_meta_value = $args['meta_query'][$idx]['value'] ?? '';
						// metaquery value may be a string or an array. This SQL path only
						// supports one LIKE term, so take the first value for now.
						// How to handle multiple values (OR vs AND vs a single phrase)
						// is still an open decision.
						if ( is_array( $search_meta_value ) ) {
							$search_meta_value = reset( $search_meta_value );
						}
						$this->relationsip_metaquery = array(
							'meta_id' => (string) $meta_id,
							'search_meta_id' => (string) $options['search'],
							'search_meta_value' => (string) $search_meta_value,
						);
						$args['meta_query'][$idx]['compare'] = '!=';
						$args['meta_query'][$idx]['value'] = '';
						add_filter( 'posts_where' , array($this, 'posts_where_relationship_metaquery'), 10, 1 );
						return $args;
					}
				}
			}
		}
		return $args;
	}

	function posts_where_relationship_metaquery( $where ) {
		global $wpdb;

		$meta_id = $this->relationsip_metaquery['meta_id'] ?? '';
		$search_meta_id = $this->relationsip_metaquery['search_meta_id'] ?? '';
		$search_meta_value = $this->relationsip_metaquery['search_meta_value'] ?? '';
		$like = '%' . $wpdb->esc_like( $search_meta_value ) . '%';

		$where .= $wpdb->prepare(
			" AND ({$wpdb->postmeta}.meta_key = %s AND {$wpdb->postmeta}.meta_value IN (
				SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s
			) ) ",
			$meta_id,
			$search_meta_id,
			$like
		);
		remove_filter( 'posts_where', array($this, 'posts_where_relationship_metaquery') );
		return $where;
	}

	/**
	 * checks if there is `tainacan_core_title` or `tainacan_core_description` as a key for a meta_query,
	 * and replaces the ids of the metadata referring to `title_core` and `description_core`.
	 *
	 * @param array $args WP_Query args
	 * @param array $collections Array \Taainacan\Entities\Collection
	 *
	 * @return \WP_Query|Array;
	 */
	private function parse_core_metadata_for_advanced_search($args, $collections = [])
	{
		if (
			isset($args["meta_query"]) &&
			!empty($args["meta_query"]) &&
			is_array($args["meta_query"])
		) {

			foreach ($args["meta_query"] as $key => $meta_query) {
				$core_title_meta_query = [];
				$core_description_meta_query = [];

				// Nested group (relation plus indexed clauses): resolve the special keys inside it
				if ( Repository::is_query_group($meta_query) ) {
					$parsed_group = $this->parse_core_metadata_for_advanced_search(["meta_query" => $meta_query], $collections);
					$args["meta_query"][$key] = $parsed_group["meta_query"];
					continue;
				}

				// Finds a special key value, that should represent all core title or core description
				if (
					isset($meta_query["key"]) &&
					($meta_query["key"] === "tainacan_core_title" ||
					$meta_query["key"] === "tainacan_core_description")
				) {
					// Gets every collection to build the OR query
					if( empty($collections) ) {
						$collections = \Tainacan\Repositories\Collections::get_instance()->fetch(
							[],
							"OBJECT"
						);
					}

					foreach ($collections as $collection) {
						if ( $meta_query["key"] === "tainacan_core_title" ) {

							$title_meta = $collection->get_core_title_metadatum();

							if ( !$title_meta ) // The metadata may be disabled in the collection
								continue;

							// Builds inner meta_queries for each collection, using the same settings of the special one
							$core_title_meta_query[] = [
								"key" => $title_meta->get_id(),
								"compare" => $meta_query["compare"],
								"value" => $meta_query["value"],
							];
						} elseif ( $meta_query["key"] === "tainacan_core_description" ) {

							$description_meta = $collection->get_core_description_metadatum();

							if ( !$description_meta ) // The metadata may be disabled in the collection
								continue;

							// Builds inner meta_queries for each collection, using the same settings of the special one
							$core_description_meta_query[] = [
								"key" => $description_meta->get_id(),
								"compare" => $meta_query["compare"],
								"value" => $meta_query["value"],
							];
						}
					}
					unset($args["meta_query"][$key]);
				}
				if (count($core_title_meta_query)) {
					$core_title_meta_query["relation"] = "OR";
					$args["meta_query"][] = $core_title_meta_query;
				}
				if (count($core_description_meta_query)) {
					$core_description_meta_query["relation"] = "OR";
					$args["meta_query"][] = $core_description_meta_query;
				}
			}
		}
		return $args;
	}

}
