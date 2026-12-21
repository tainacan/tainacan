<?php

namespace Tainacan\API\EndPoints;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

use \Tainacan\API\REST_Controller;

/**
 * REST controller for the mappers admin UI.
 *
 * Lists the registered mappers (with a per-collection disabled flag), resolves a
 * single mapper by slug, and applies metadata-mapping and enable/disable
 * changes. This is a new surface (`/mappers`) and does not replace the legacy
 * `metadatum-mappers` controller.
 *
 * @since 1.5.0
 */
class REST_Mappers_Controller extends REST_Controller {

	private $mappers;
	private $metadata;
	private $collections;

	/**
	 * REST_Mappers_Controller constructor.
	 */
	public function __construct() {
		$this->rest_base = 'mappers';
		parent::__construct();
		add_action( 'init', array( &$this, 'init_objects' ), 11 );
	}

	/**
	 * Initialize repositories after post types are registered.
	 */
	public function init_objects() {
		$this->mappers     = \Tainacan\Mappers_Handler::get_instance();
		$this->metadata    = \Tainacan\Repositories\Metadata::get_instance();
		$this->collections = \Tainacan\Repositories\Collections::get_instance();
	}

	public function get_schema() {
		return [
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			'title'      => 'mappers',
			'type'       => 'object',
			'tags'       => [ $this->rest_base ],
			'properties' => [
				'slug'        => [
					'description' => __( 'The mapper slug', 'tainacan' ),
					'type'        => 'string',
				],
				'name'        => [
					'description' => __( 'The mapper name', 'tainacan' ),
					'type'        => 'string',
				],
				'description' => [
					'description' => __( 'The mapper description', 'tainacan' ),
					'type'        => 'string',
				],
				'disabled'    => [
					'description' => __( 'Whether the mapper is disabled for the collection', 'tainacan' ),
					'type'        => 'boolean',
				],
				'metadata'    => [
					'description' => __( 'The mapper metadata definitions', 'tainacan' ),
					'type'        => [ 'array', 'object', 'string' ],
				],
			],
		];
	}

	public function register_routes() {
		register_rest_route( $this->namespace, '/' . $this->rest_base, array(
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_items' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			),
		) );

		register_rest_route( $this->namespace, '/' . $this->rest_base . '/(?P<slug>[a-zA-Z0-9-]+)', array(
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_item' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			),
			array(
				'methods'             => \WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_item' ),
				'permission_callback' => array( $this, 'update_item_permissions_check' ),
			),
		) );

		register_rest_route( $this->namespace, '/collection/(?P<collection_id>[\d]+)/' . $this->rest_base, array(
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_items' ),
				'permission_callback' => array( $this, 'get_items_permissions_check' ),
			),
		) );
	}

	public function get_items_permissions_check( $request ) {
		return true;
	}

	/**
	 * List mappers, optionally scoped to one collection with its disabled flag.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public function get_items( $request ) {
		$collection_id    = isset( $request['collection_id'] ) ? (int) $request['collection_id'] : 0;
		$disabled_mappers = $this->get_disabled_mappers( $collection_id );

		$prepared = [];
		foreach ( $this->mappers->get_mappers( 'OBJECT' ) as $mapper ) {
			if ( ! $mapper->show_ui ) {
				continue;
			}
			$item              = $this->prepare_mapper_for_response( $mapper, $request );
			$item['disabled']  = in_array( $mapper->slug, $disabled_mappers, true );
			$prepared[]        = $item;
		}

		return new \WP_REST_Response( $prepared, 200 );
	}

	/**
	 * Resolve one mapper by slug.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public function get_item( $request ) {
		$slug = isset( $request['slug'] ) ? sanitize_text_field( $request['slug'] ) : '';

		if ( '' === $slug || ! $this->mappers->mapper_exists( $slug ) ) {
			return new \WP_REST_Response( [ 'error_message' => __( 'Mapper not found', 'tainacan' ) ], 404 );
		}

		$collection_id    = isset( $request['collection_id'] ) ? (int) $request['collection_id'] : 0;
		$disabled_mappers = $this->get_disabled_mappers( $collection_id );
		$mapper           = $this->mappers->get_mapper( $slug );

		$prepared            = $this->prepare_mapper_for_response( $mapper, $request );
		$prepared['disabled'] = in_array( $slug, $disabled_mappers, true );

		return new \WP_REST_Response( $prepared, 200 );
	}

	/**
	 * Write permissions: mapping requires editing each metadatum; disabling
	 * requires editing the collection.
	 *
	 * @param \WP_REST_Request $request
	 * @return bool|\WP_Error
	 */
	public function update_item_permissions_check( $request ) {
		$body = json_decode( $request->get_body(), true );

		if ( isset( $request['collection_id'] ) && is_array( $body ) && array_key_exists( 'disabled', $body ) ) {
			$collection = $this->collections->fetch( (int) $request['collection_id'] );
			if ( ! $collection instanceof \Tainacan\Entities\Collection || ! $collection->can_edit() ) {
				return false;
			}
		}

		if ( is_array( $body ) && isset( $body['mapping'] ) && is_array( $body['mapping'] ) ) {
			foreach ( $body['mapping'] as $mapping ) {
				if ( ! isset( $mapping['metadatum_id'] ) ) {
					return false;
				}
				$metadatum = $this->metadata->fetch( (int) $mapping['metadatum_id'] );
				if ( ! $metadatum instanceof \Tainacan\Entities\Metadatum || ! $metadatum->can_edit() ) {
					return false;
				}
			}
		}

		return true;
	}

	/**
	 * Apply metadata mappings and/or the collection disabled flag for a mapper.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public function update_item( $request ) {
		$slug = isset( $request['slug'] ) ? sanitize_text_field( $request['slug'] ) : '';

		if ( '' === $slug || ! $this->mappers->mapper_exists( $slug ) ) {
			return new \WP_REST_Response( [ 'error_message' => __( 'Mapper not found', 'tainacan' ) ], 404 );
		}

		$mapper = $this->mappers->get_mapper( $slug );
		$body   = json_decode( $request->get_body(), true );

		if ( empty( $body ) ) {
			return new \WP_REST_Response( [ 'error_message' => __( 'Body cannot be empty.', 'tainacan' ) ], 400 );
		}

		$collection_id = isset( $request['collection_id'] ) ? (int) $request['collection_id'] : 0;
		$response      = [
			'mapper'   => $this->prepare_mapper_for_response( $mapper, $request ),
			'mappings' => [],
		];

		if ( isset( $body['mapping'] ) && is_array( $body['mapping'] ) ) {
			foreach ( $body['mapping'] as $mapping ) {
				$metadatum_id = (int) $mapping['metadatum_id'];
				$metadatum    = $this->metadata->fetch( $metadatum_id );

				if ( ! $metadatum instanceof \Tainacan\Entities\Metadatum ) {
					continue;
				}

				$value = isset( $mapping['mapper_metadata'] ) ? $mapping['mapper_metadata'] : '';
				if ( is_array( $value ) ) {
					foreach ( $value as $k => $tag ) {
						$value[ $k ] = sanitize_text_field( $tag );
					}
				} else {
					$value = sanitize_text_field( $value );
				}

				$exposer_mapping = $metadatum->get_exposer_mapping();
				if ( '' === $value ) {
					if ( isset( $exposer_mapping[ $mapper->slug ] ) ) {
						unset( $exposer_mapping[ $mapper->slug ] );
					}
				} else {
					$exposer_mapping[ $mapper->slug ] = $value;
				}

				$metadatum->set_exposer_mapping( $exposer_mapping );
				if ( $metadatum->validate() ) {
					$this->metadata->update( $metadatum );
				} else {
					return new \WP_REST_Response( [
						'error_message' => __( 'One or more values are invalid.', 'tainacan' ),
						'errors'        => $metadatum->get_errors(),
					], 400 );
				}

				$response['mappings'][] = [
					'metadatum_id'   => $metadatum_id,
					'exposer_mapping' => $exposer_mapping,
				];
			}
		}

		if ( $collection_id > 0 && array_key_exists( 'disabled', $body ) ) {
			$collection = $this->collections->fetch( $collection_id );

			if ( $collection instanceof \Tainacan\Entities\Collection ) {
				$disabled_mappers = (array) $collection->get_disabled_mappers();
				$disabled         = (bool) $body['disabled'];

				if ( $disabled && ! in_array( $slug, $disabled_mappers, true ) ) {
					$disabled_mappers[] = $slug;
				} elseif ( ! $disabled ) {
					$disabled_mappers = array_values( array_diff( $disabled_mappers, [ $slug ] ) );
				}

				$collection->set_disabled_mappers( $disabled_mappers );
				if ( $collection->validate() ) {
					$this->collections->update( $collection );
					$response['disabled'] = $disabled;
				}
			}
		}

		return new \WP_REST_Response( $response, 200 );
	}

	/**
	 * @param int $collection_id Collection id or 0.
	 * @return array
	 */
	private function get_disabled_mappers( $collection_id ) {
		if ( $collection_id <= 0 ) {
			return [];
		}
		$collection = $this->collections->fetch( $collection_id );

		return $collection instanceof \Tainacan\Entities\Collection ? (array) $collection->get_disabled_mappers() : [];
	}

	/**
	 * @param \Tainacan\Mappers\Mapper $mapper Mapper.
	 * @param \WP_REST_Request         $request Request.
	 * @return array
	 */
	private function prepare_mapper_for_response( $mapper, $request ) {
		$collection_id = isset( $request['collection_id'] ) ? (int) $request['collection_id'] : 0;

		return $mapper->_toArray( $collection_id > 0 ? $collection_id : null );
	}
}
