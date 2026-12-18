<?php

namespace Tainacan\API\EndPoints;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

use Tainacan\Repositories;
use Tainacan\Entities;
use \Tainacan\API\REST_Controller;

/**
 * REST API controller for managing Tainacan facets.
 *
 * Handles all REST API endpoints for facet operations including
 * querying one facet or every requested facet of a collection in one request.
 *
 * @since 1.0.0
 */
class REST_Facets_Controller extends REST_Controller {
	private $metadatum_repository;

	/**
	 * REST_Facets_Controller constructor.
	 */
	public function __construct() {
		$this->rest_base = 'facets';
		parent::__construct();
        add_action('init', array(&$this, 'init_objects'), 11);
	}

	/**
	 * Initialize objects after post_type register
	 */
	public function init_objects() {
		$this->metadatum_repository = Repositories\Metadata::get_instance();
	}

	public function register_routes() {
		register_rest_route($this->namespace, '/collection/(?P<collection_id>[\d]+)/' . $this->rest_base, array(
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array($this, 'get_batch'),
				'permission_callback' => array($this, 'get_batch_permissions_check'),
				'args'                => $this->get_batch_params(),
			),
			'schema' => [$this, 'get_batch_schema']
		));

		register_rest_route($this->namespace, '/' . $this->rest_base, array(
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array($this, 'get_batch'),
				'permission_callback' => array($this, 'get_batch_permissions_check'),
				'args'                => $this->get_batch_params(),
			),
			'schema' => [$this, 'get_batch_schema']
		));

		register_rest_route($this->namespace, '/collection/(?P<collection_id>[\d]+)/' . $this->rest_base . '/(?P<metadatum_id>[\d]+)', array(
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array($this, 'get_items'),
				'permission_callback' => array($this, 'get_items_permissions_check'),
				'args'				  => array(
					'collection_id' => array(
						'description'       => __('Collection ID.', 'tainacan'),
						'required' 			=> true,
					),
					'metadatum_id' => array(
						'description'       => __('Metadatum ID.', 'tainacan'),
						'required' 			=> true,
					)
				)
			),
			'schema' =>	[$this, 'get_schema']
		));

		register_rest_route($this->namespace, '/' . $this->rest_base . '/(?P<metadatum_id>[\d]+)', array(
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array($this, 'get_items'),
				'permission_callback' => array($this, 'get_items_permissions_check'),
				'args'				  => array(
					'metadatum_id' => array(
						'description'       => __('Metadatum ID.', 'tainacan'),
						'required' 			=> true,
					)
				)
			),
			'schema' =>	[$this, 'get_schema']
		));
	}

	/**
	 * @param \WP_REST_Request $request
	 *
	 * @return \WP_Error|\WP_REST_Response
	 */
	public function get_items( $request ) {

		// Free php session early so simultaneous requests dont get queued
		session_write_close();

		$metadatum_id = $request['metadatum_id'];

		if( !empty($metadatum_id) ) {

			$metadatum = $this->metadatum_repository->fetch($metadatum_id);
			if ( ! $metadatum instanceof Entities\Metadatum ) {
				return new \WP_Error(
					'tainacan_facet_not_found',
					__( 'Facet not found.', 'tainacan' ),
					array( 'status' => 404 )
				);
			}
			$metadatum_type = $metadatum->get_metadata_type();
			$metadatum_type_object = $metadatum->get_metadata_type_object();

			$offset = null;
			$number = null;
			$_search = null;
			$collection_id = ( isset($request['collection_id']) ) ? $request['collection_id'] : null;
			$last_term = ( isset($request['last_term']) ) ? $request['last_term'] : '';

			$query_args = $request['current_query'];
			if (
				defined('TAINACAN_FACETS_DISABLE_FILTER_ITEMS') 
					? ( true === TAINACAN_FACETS_DISABLE_FILTER_ITEMS )
					: !get_option( 'tainacan_option_facets_enable_filter_items', true )
			) {
				$query_args = is_user_logged_in() && is_admin() ? ["status" =>  ["publish", "private", "draft"]] : [];
			}
			$query_args = $this->prepare_filters($query_args);

			// current_query is not a registered REST argument, so sentence arrives as the
			// query-string value. The string "false" must not be treated as a phrase search.
			if ( is_array( $query_args ) && array_key_exists( 'sentence', $query_args ) ) {
				$query_args['sentence'] = rest_sanitize_boolean( $query_args['sentence'] );
			}

			if ( isset($request['hideempty']) && $request['hideempty'] == 0 ) {
				$query_args = false;
			}

			if($request['offset'] >= 0 && $request['number'] >= 1){
				$offset = $request['offset'];
				$number = $request['number'];
			}

			if ( isset( $request['search'] ) && is_string( $request['search'] ) && '' !== trim( $request['search'] ) ) {
				$_search = $request['search'];
			}

			$include = [];
			if ( isset($request['getSelected']) && $request['getSelected'] == 1 ) {
				if ( $metadatum_type === 'Tainacan\Metadata_Types\Taxonomy' ) {
					$metadatum_options = $metadatum->get_metadata_type_options();
					$taxonomy_id = $metadatum_options['taxonomy_id'];
					$taxonomy_slug = Repositories\Taxonomies::get_instance()->get_db_identifier_by_id($taxonomy_id);
					if( isset($request['current_query']['taxquery']) && is_array($request['current_query']['taxquery']) ){
						foreach( $request['current_query']['taxquery'] as $taxquery ){
							if( is_array($taxquery) && isset($taxquery['taxonomy']) && isset($taxquery['terms']) && $taxquery['taxonomy'] === $taxonomy_slug && $this->clause_selects_values( $taxquery, 'operator' ) ){
								// several clauses on the same taxonomy (e.g. joined by OR): select all their terms
								$include = array_merge( $include, (array) $taxquery['terms'] );
							}
						}
					}
				} else {
					if( isset($request['current_query']['metaquery']) && is_array($request['current_query']['metaquery']) ){
						foreach( $request['current_query']['metaquery'] as $metaquery ){
							if( is_array($metaquery) && isset($metaquery['key']) && isset($metaquery['value']) && $metaquery['key'] == $metadatum_id && $this->clause_selects_values( $metaquery, 'compare' ) ){
								// several clauses on the same metadatum (e.g. joined by OR): select all their values.
								// A scalar value becomes a one-element array, since the repository only includes arrays.
								$include = array_merge( $include, (array) $metaquery['value'] );
							}
						}
					}
				}
			}

			$include = array_values( array_unique( $include ) );

			$parent_id = 0;
			if ( isset($request['parent']) ) {
				$parent_id = (int) $request['parent'];
			}

			$count_items = isset($request['count_items']) ? $request['count_items'] : true;

			$args = [
				'collection_id' => $collection_id,
				'search' => $_search,
				'offset' => $offset,
				'number' => $number,
				'items_filter' => $query_args,
				'include' => $include,
				'parent_id' => $parent_id,
				'count_items' => ( 
					defined('TAINACAN_FACETS_DISABLE_COUNT_ITEMS')
						? ( true === TAINACAN_FACETS_DISABLE_COUNT_ITEMS )
						: !get_option('tainacan_option_facets_enable_count_items', true)
				) ? false : $count_items,
				'last_term' => $last_term
			];

			$all_values = $this->metadatum_repository->fetch_all_metadatum_values( $metadatum_id, $args );
			if ( is_wp_error( $all_values ) ) {
				return $all_values;
			}

			if (isset($request['context']) && $request['context'] == 'extended') {

				if ($metadatum_type_object->get_repository() instanceof \Tainacan\Repositories\Repository) {
					$all_values['values'] = array_map(function($val) use($metadatum_type_object) {

						$second_arg = [];
						if (isset($val['taxonomy'])) {
							$second_arg = $val['taxonomy'];
						}
						$entity = $metadatum_type_object->get_repository()->fetch( (int) $val['value'], $second_arg );

						// The referenced entity may no longer exist (e.g. a deleted item still indexed as a value).
						if ( ! $entity instanceof Entities\Entity || ! $entity->get_id() ) {
							return $val;
						}

						$add_attt_item = function($array_item, $item) {
							$array_item['thumbnail'] = $item->get_thumbnail();
							return $array_item;
						};
						add_filter('tainacan-item-to-array', $add_attt_item, 10, 2);
						$val['entity'] = $entity->_toArray();
						remove_filter( 'tainacan-item-to-array', $add_attt_item, 10);

						return $val;

					}, $all_values['values']);
				}

			}

			$response = [
				'values' => $all_values['values'],
				'last_term' => $all_values['last_term']
			];

			$rest_response = new \WP_REST_Response($response, 200);

			$rest_response->header('X-WP-Total', isset($all_values['total']) ? $all_values['total'] : 0 );
			$rest_response->header('X-WP-TotalPages', isset($all_values['pages']) ? $all_values['pages'] : 0 );

			return $rest_response;

		}

	}

	/**
	 * Loads several facets in one request.
	 *
	 * Each metadatum goes through {@see self::get_items()}, so the values and the
	 * counts match the per-facet endpoint, including the ElasticPress filter.
	 * Facets that do not remove a clause of their own share one matched-items
	 * base. A facet that still has a clause of its own keeps its own base.
	 *
	 * The time limit stops the batch from starting another facet. The facet that
	 * is already running finishes. The rest come back as `deferred` and the client
	 * requests them one by one. The same happens past the maximum number of ids.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_Error|\WP_REST_Response
	 */
	public function get_batch( $request ) {
		// One bootstrap for every facet. The per-facet callback closes it again; that is a no-op.
		session_write_close();

		$ids = $this->parse_metadatum_ids( $request );
		if ( empty( $ids ) ) {
			return new \WP_Error(
				'tainacan_facets_batch_ids',
				__( 'metadatum_ids is required.', 'tainacan' ),
				array( 'status' => 400 )
			);
		}

		$max = (int) apply_filters( 'tainacan-facets-batch-max', 50 );
		if ( $max < 1 ) {
			$max = 50;
		}
		$overflow = array();
		if ( count( $ids ) > $max ) {
			$overflow = array_slice( $ids, $max );
			$ids      = array_slice( $ids, 0, $max );
		}

		$this->metadatum_repository->begin_facet_items_base();
		$started = microtime( true );
		$limit   = $this->batch_time_limit( $request );
		$payload = array();

		try {
			$index = 0;
			foreach ( $ids as $id ) {
				/**
				 * Elapsed seconds used to decide whether the next facet still fits in this request.
				 *
				 * @param float $elapsed Seconds since the batch started.
				 * @param int   $index   Zero-based position of this metadatum.
				 * @param int   $id      Metadatum ID about to be loaded.
				 */
				$elapsed = (float) apply_filters( 'tainacan-facets-batch-elapsed', microtime( true ) - $started, $index, $id );
				if ( $limit > 0 && $index > 0 && $elapsed >= $limit ) {
					$payload[ (string) $id ] = array( 'deferred' => true );
					$index++;
					continue;
				}

				$metadatum = $this->metadatum_repository->fetch( $id );
				if ( ! $metadatum instanceof Entities\Metadatum ) {
					$payload[ (string) $id ] = array(
						'error' => array(
							'code'    => 'tainacan_facet_not_found',
							'message' => __( 'Facet not found.', 'tainacan' ),
						),
					);
					$index++;
					continue;
				}
				if ( ! $metadatum->can_read() ) {
					$payload[ (string) $id ] = array(
						'error' => array(
							'code'    => 'rest_forbidden',
							'message' => __( 'Sorry, you are not allowed to read this facet.', 'tainacan' ),
						),
					);
					$index++;
					continue;
				}

				$result = $this->get_items( $this->request_for_metadatum( $request, $id ) );
				if ( is_wp_error( $result ) ) {
					$payload[ (string) $id ] = array(
						'deferred' => true,
						'error'    => array(
							'code'    => $result->get_error_code(),
							'message' => $result->get_error_message(),
						),
					);
				} elseif ( $result instanceof \WP_REST_Response ) {
					$data    = $result->get_data();
					$payload[ (string) $id ] = array(
						'values'    => ( is_array( $data ) && isset( $data['values'] ) ) ? $data['values'] : array(),
						'last_term' => ( is_array( $data ) && isset( $data['last_term'] ) ) ? $data['last_term'] : '',
						'total'     => (int) $this->response_header( $result, 'X-WP-Total' ),
						'pages'     => (int) $this->response_header( $result, 'X-WP-TotalPages' ),
					);
				} else {
					$payload[ (string) $id ] = array( 'deferred' => true );
				}
				$index++;
			}
		} finally {
			$this->metadatum_repository->end_facet_items_base();
		}

		foreach ( $overflow as $id ) {
			$payload[ (string) $id ] = array( 'deferred' => true );
		}

		return new \WP_REST_Response( $payload, 200 );
	}

	/**
	 * The batch is readable when each metadatum in it is. That check happens per id
	 * inside {@see self::get_batch()} so one unreadable metadatum does not reject the others.
	 *
	 * @param \WP_REST_Request $request
	 * @return bool
	 */
	public function get_batch_permissions_check( $request ) {
		// $request is part of the REST permission signature. Each metadatum is checked
		// in get_batch(), so one unreadable id does not hide the facets the reader may see.
		return true;
	}

	/**
	 * @param \WP_REST_Request $request
	 *
	 * @return bool|\WP_Error
	 */
	public function get_items_permissions_check( $request ) {
		$metadatum_id = $request['metadatum_id'];
		$metadatum = $this->metadatum_repository->fetch($metadatum_id);

		if ($metadatum instanceof Entities\Metadatum) {
			return $metadatum->can_read();
		}

		return false;

	}

	function get_schema() {
		$schema = [
			'$schema'  => 'http://json-schema.org/draft-04/schema#',
			'title' => $this->rest_base,
			'type' => 'object',
			'tags' => [ $this->rest_base ],
			'properties' => array(
				'values' => array(
					'type' => 'array',
					'description' => __( 'Values for the facet', 'tainacan' ),
					'items' => [
						'type' => 'object',
						'properties' => [
							'value' => [
								'type' => 'string',
								'description' => __( 'Value of the facet', 'tainacan' ),
							],
							'label' => [
								'type' => 'string',
								'description' => __( 'Label of the facet', 'tainacan' ),
							],
							'total_children' => [
								'type' => 'string',
								'description' => __( 'Total of children of the facet', 'tainacan' ),
							],
							'taxonomy' => [
								'type' => 'string',
								'description' => __( 'Taxonomy associated with the facet, if coming from a Taxonomy metadata type. This will be the id of the taxonomy with the prefix "tnc_col_"', 'tainacan' ),
							],
							'taxonomy_id' => [
								'type' => 'integer',
								'description' => __( 'Taxonomy associated with the facet, if coming from a Taxonomy metadata type.', 'tainacan' ),
							],
							'parent' => [
								'type' => 'string',
								'description' => __( 'Parent term id, if coming from a Taxonomy metadata type that has hierarchy.', 'tainacan' ),
							],
							'ancestors' => [
								'type' => 'array',
								'description' => __( 'Ancestor term ids, nearest parent first, when the facet comes from a hierarchical taxonomy.', 'tainacan' ),
								'items' => [
									'type' => 'integer',
								],
							],
							'total_items' => [
								'type' => 'integer',
								'description' => __( 'Total of items of the facet', 'tainacan' ),
							],
							'type' => [
								'type' => 'string',
								'description' => __( 'Type of the metadatum related to the facet', 'tainacan' ),
							],
							'hierarchy_path' => [
								'type' => 'string',
								'description' => __( 'Hierarchy path to be appended to the facet label if it is related to a Taxonomy metadata and it has terms with hierarchy.', 'tainacan' ),
							]
						]
					]
				),
				'last_term' => array(
					'type' => 'string',
					'description' => __( 'Last term passed for pagination when Elastic Search is used.', 'tainacan' ),
				),
			)
		];

		return $schema;
    }

	/**
	 * Schema of one entry in a batch response. The object is keyed by metadatum ID.
	 *
	 * @return array
	 */
	public function get_batch_schema() {
		$facet = $this->get_schema();
		$facet['properties']['total'] = array(
			'type'        => 'integer',
			'description' => __( 'Total number of values for the facet.', 'tainacan' ),
		);
		$facet['properties']['pages'] = array(
			'type'        => 'integer',
			'description' => __( 'Total number of pages for the facet with the requested page size.', 'tainacan' ),
		);
		$facet['properties']['deferred'] = array(
			'type'        => 'boolean',
			'description' => __( 'The facet was not loaded. Request it from the per-facet endpoint.', 'tainacan' ),
		);

		return array(
			'$schema'              => 'http://json-schema.org/draft-04/schema#',
			'title'                => 'facets-batch',
			'type'                 => 'object',
			'tags'                 => array( $this->rest_base ),
			'description'          => __( 'Facet values keyed by metadatum ID.', 'tainacan' ),
			'additionalProperties' => $facet,
		);
	}

	/**
	 * @return array
	 */
	private function get_batch_params() {
		return array(
			'collection_id' => array(
				'description' => __( 'Collection ID. Limits every facet to items of this collection.', 'tainacan' ),
				'type'        => 'integer',
			),
			'metadatum_ids' => array(
				'description' => __( 'Metadata whose facets to load. A list of IDs or a comma-separated string.', 'tainacan' ),
				'required'    => true,
			),
			'time_limit'    => array(
				'description' => __( 'Seconds after which remaining facets are returned as deferred. 0 disables the limit.', 'tainacan' ),
				'type'        => 'number',
			),
		);
	}

	/**
	 * @param \WP_REST_Request $request
	 * @return int[]
	 */
	private function parse_metadatum_ids( $request ) {
		$raw = $request->get_param( 'metadatum_ids' );
		if ( is_string( $raw ) ) {
			$raw = preg_split( '/\s*,\s*/', $raw );
		}
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$ids = array();
		foreach ( $raw as $id ) {
			if ( is_numeric( $id ) && (int) $id > 0 ) {
				$ids[] = (int) $id;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * A per-facet request that carries the shared current_query and that metadatum's own page size.
	 *
	 * @param \WP_REST_Request $request
	 * @param int              $metadatum_id
	 * @return \WP_REST_Request
	 */
	private function request_for_metadatum( $request, $metadatum_id ) {
		$sub = new \WP_REST_Request( 'GET' );
		$sub->set_query_params( $request->get_query_params() );

		$url_params = $request->get_url_params();
		$url_params['metadatum_id'] = $metadatum_id;
		if ( null !== $request->get_param( 'collection_id' ) ) {
			$url_params['collection_id'] = $request->get_param( 'collection_id' );
		}
		$sub->set_url_params( $url_params );
		$sub->set_param( 'metadatum_id', $metadatum_id );

		$facet_args = $request->get_param( 'facet_args' );
		$for_id     = null;
		if ( is_array( $facet_args ) ) {
			if ( isset( $facet_args[ $metadatum_id ] ) && is_array( $facet_args[ $metadatum_id ] ) ) {
				$for_id = $facet_args[ $metadatum_id ];
			} elseif ( isset( $facet_args[ (string) $metadatum_id ] ) && is_array( $facet_args[ (string) $metadatum_id ] ) ) {
				$for_id = $facet_args[ (string) $metadatum_id ];
			}
		}
		if ( is_array( $for_id ) ) {
			$allowed = array( 'number', 'offset', 'parent', 'getSelected', 'count_items', 'search', 'last_term', 'hideempty', 'context' );
			foreach ( $allowed as $key ) {
				if ( array_key_exists( $key, $for_id ) ) {
					$sub->set_param( $key, $for_id[ $key ] );
				}
			}
		}
		return $sub;
	}

	/**
	 * Seconds the batch may spend before it stops starting facets.
	 *
	 * The `tainacan-facets-batch-time-limit` filter sets the default (8). A request
	 * can ask for less. 0 means every requested facet is loaded. The cap is 30.
	 *
	 * @param \WP_REST_Request $request
	 * @return float
	 */
	private function batch_time_limit( $request ) {
		$default = apply_filters( 'tainacan-facets-batch-time-limit', 8 );
		$default = is_numeric( $default ) ? (float) $default : 8.0;
		if ( $default < 0 ) {
			$default = 8.0;
		}

		if ( null !== $request->get_param( 'time_limit' ) && is_numeric( $request->get_param( 'time_limit' ) ) ) {
			$requested = (float) $request->get_param( 'time_limit' );
			if ( $requested <= 0 ) {
				return 0.0;
			}
			$limit = $default > 0 ? min( $default, $requested ) : $requested;
		} else {
			$limit = $default;
		}

		if ( $limit > 30 ) {
			return 30.0;
		}
		return $limit;
	}

	/**
	 * @param \WP_REST_Response $response
	 * @param string            $name
	 * @return mixed
	 */
	private function response_header( $response, $name ) {
		$headers = $response->get_headers();
		if ( isset( $headers[ $name ] ) ) {
			return $headers[ $name ];
		}
		$lower = strtolower( $name );
		if ( isset( $headers[ $lower ] ) ) {
			return $headers[ $lower ];
		}
		return 0;
	}

	/**
	 * Whether a clause of the current query picks values of the facet, so they can be listed as
	 * selected options. Only `=`, `IN` and no comparator do (WordPress defaults a meta clause to
	 * `=` and a taxonomy clause to `IN`). The text of a `LIKE`, `NOT LIKE`, `!=`, `>` or `<`
	 * criterion of the advanced search is not an option of the facet.
	 *
	 * @param array  $clause         A clause of metaquery or taxquery, as sent in current_query.
	 * @param string $comparator_key 'compare' for metaquery, 'operator' for taxquery. A taxonomy
	 *                               clause with no `operator` falls back to `compare`, which is
	 *                               what the checkbox filters store.
	 *
	 * @return bool
	 */
	private function clause_selects_values( array $clause, $comparator_key ) {
		$comparator = isset( $clause[ $comparator_key ] ) ? $clause[ $comparator_key ] : ( isset( $clause['compare'] ) ? $clause['compare'] : '' );

		return is_string( $comparator ) && in_array( strtoupper( trim( $comparator ) ), [ '', '=', 'IN' ], true );
	}
}

?>
