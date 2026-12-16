<?php

namespace Tainacan\API;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * Abstract base class for Tainacan REST API controllers.
 *
 * Provides common functionality for all Tainacan REST API endpoints including
 * object filtering, attribute handling, and standard WordPress REST API integration.
 *
 * @since 1.0.0
 */
abstract class REST_Controller extends \WP_REST_Controller {

	/**
	 * Constructor for the REST_Controller class.
	 *
	 * Sets up the namespace and registers routes and filters.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->namespace = TAINACAN_REST_NAMESPACE;
		add_action('rest_api_init', array($this, 'register_routes'));
		add_filter('tainacan-api-prepare-items-args', array($this, 'add_support_to_tax_query_like'));
	}

	/**
	 * Filters an object by specified attributes.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed  $object     The object to filter.
	 * @param string|array $attributes The attributes to include in the filtered result.
	 * @return array Filtered object data.
	 */
	protected function filter_object_by_attributes($object, $attributes){
		$object_filtered = [];

		if (is_array($attributes)) {
			foreach ( $attributes as $attribute ) {
				if ( ! is_array( $attribute ) ) {
					$object_filtered[ $attribute ] = $object->get( $attribute );
				}
			}
		} else {
			if(strstr($attributes, ',')){
				$attributes = explode(',', $attributes);

				return $this->filter_object_by_attributes($object, $attributes);
			} else {
				$object_filtered[ $attributes ] = $object->get( $attributes );
			}
		}

		return $object_filtered;
	}

	/**
	 * Prepares an item for updating with new values.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $object     The object to update.
	 * @param array $new_values New values to set on the object.
	 * @return \Tainacan\Entities\Entity The updated entity.
	 */
	protected function prepare_item_for_updating($object, $new_values){
		$readonly = $this->get_readonly_fields();
		foreach ($new_values as $key => $value) {
			if ( in_array($key, $readonly, true) ) {
				continue;
			}
			$object->set($key, $value);
		}
		return $object;
	}

	protected function get_readonly_fields() {
		// author_id is intentionally NOT readonly. Authorship changes are
		// supported (import flows, user deletion), so the field must remain
		// writable through the REST API.
		return [ 'id', 'creation_date', 'modification_date' ];
	}

	/**
	 * @param $request
	 *
	 * @return array
	 * @throws \Exception
	 */
	protected function prepare_filters($request){
		$queries = [
			'name'         => 'title',
			'title'        => 'title',
			'id'           => 'p',
			'authorid'     => 'author',
			'authorname'   => 'author_name',
			'search'       => 's',
			's'			   => 's',	
			'searchterm'   => 'search',
			'status'       => 'post_status',
			'offset'       => 'offset',
			'metaquery'    => 'meta_query',
			'datequery'    => 'date_query',
			'taxquery'     => 'tax_query',
			'order'        => 'order',
			'orderby'      => 'orderby',
			'metakey'      => 'meta_key',
			'metavalue'    => 'meta_value',
			'metavaluenum' => 'meta_value_num',
			'metacompare'  => 'meta_compare',
			'hideempty'    => 'hide_empty',
			'perpage'      => 'posts_per_page',
			'number'	   => 'number',
			'parent'	   => 'parent',
			'paged'        => 'paged',
			'postin'       => 'post__in',
			'relation'     => 'relation',
			'metatype'     => 'meta_type',
			'hierarchical' => 'hierarchical',
			'exclude'      => 'post__not_in',
			'excludetree'  => 'exclude_tree',
			'exclude_tree' => 'exclude_tree',
			'include'      => 'include',
			'sentence'     => 'sentence'
		];

		$meta_query = [
			'key'       	=> 'key',
			'value'     	=> 'value',
			'compare'   	=> 'compare',
			'relation'  	=> 'relation',
			'metadatumtype' => 'type',
		];

		$date_query = [
			'year'      => 'year',
			'month'     => 'month',
			'day'       => 'day',
			'week'      => 'week',
			'hour'      => 'hour',
			'minute'    => 'minute',
			'second'    => 'second',
			'compare'   => 'compare',
			'dayofweek' => 'dayofweek',
			'inclusive' => 'inclusive',
			'before'    => 'before',
			'after'     => 'after',
			'column'    => 'column',
		];

		$tax_query = [
			'taxonomy'  => 'taxonomy',
			'metadatum' => 'field',
			'terms'     => 'terms',
			'operator'  => 'operator',
			'relation'  => 'relation',
		];

		$args = [];

		foreach ($queries as $mapped => $mapped_v){
			if(isset($request[$mapped])){
				if($mapped === 'metaquery'){
					$args = $this->prepare_meta($mapped, $request, $meta_query, $mapped_v, $args);
				} elseif($mapped === 'datequery'){
					$args = $this->prepare_meta($mapped, $request, $date_query, $mapped_v, $args);
				} elseif($mapped === 'taxquery'){
					$args = $this->prepare_meta($mapped, $request, $tax_query, $mapped_v, $args);
				}
				else {
					if ( $mapped === 'perpage' && (int) $request[ $mapped ] < 1 ) {
						$args[ $mapped_v ] = $this->get_minimum_safe_perpage();
					} elseif ( $mapped === 'metatype' ) {
						// meta_type is not a registered REST argument and reaches strtoupper() in
						// WP_Meta_Query; a non-scalar value would fatal. Only forward a string.
						if ( is_scalar( $request[ $mapped ] ) ) {
							$args[ $mapped_v ] = (string) $request[ $mapped ];
						}
					} else {
						$args[ $mapped_v ] = in_array( $mapped, [ 'title', 'name' ], true )
							? $this->sanitize_value( $request[ $mapped ] )
							: $request[ $mapped ];
					}
				}
			}
		}

		$args['perm'] = 'readable';

		// A metaquery or metakey that names metadata the current user cannot read.
		// would otherwise reach WP_Query and reveal which items hold that value.
		// The list matches the request without those clauses. See #1372.
		$args = $this->omit_metadata_the_current_user_cannot_read( $args, $request );

		return apply_filters('tainacan-api-prepare-items-args', $args, $request);
	}

	/**
	 * Drop item-metadata clauses and sorts the current user cannot read.
	 *
	 * Applies to a private metadatum (`tnc_col_{id}_read_private_metadata`, or
	 * `tnc_rep_read_private_metadata` for repository metadata), a metadatum in a
	 * private section, and a child of a compound the user cannot read. A named key
	 * that is not a metadatum, such as collection_id, is left in place. Someone who
	 * can read the metadatum still filters and sorts by it.
	 *
	 * A clause or metavalue with no key matches every meta field, so it is removed
	 * for every user. The value goes with the key. The default meta_compare stays
	 * while a clause that names a field remains, because WordPress ignores a flat
	 * clause (`metaquery[key]=`) unless that compare is there to wrap it. A
	 * meta_value sort is removed only when no key remains, so a sort that belongs
	 * to a clause that was kept is still sent.
	 *
	 * @param array $args    Query arguments built from the request.
	 * @param mixed $request Request or the query array passed to prepare_filters().
	 * @return array
	 */
	private function omit_metadata_the_current_user_cannot_read( $args, $request ) {
		$has_meta_query = isset( $args['meta_query'] ) && is_array( $args['meta_query'] );
		$has_meta_key   = isset( $args['meta_key'] ) && $this->meta_key_is_present( $args['meta_key'] );

		// A value with no key matches every meta field. Compare stays for now:
		// a flat clause is only applied when meta_compare wraps it.
		if ( ! $has_meta_key ) {
			unset( $args['meta_key'], $args['meta_value'], $args['meta_value_num'] );
		}

		if ( ! $has_meta_query && ! $has_meta_key ) {
			unset( $args['meta_compare'] );
			// A plain list has nothing to strip. A meta_value sort with no key has no column.
			if ( $this->orderby_names_meta_value( $args ) ) {
				return $this->drop_sort_by_rejected_meta_key( $args, '' );
			}
			return $args;
		}

		$collection = $this->collection_from_request( $request );

		if ( $has_meta_query ) {
			$args['meta_query'] = $this->omit_unreadable_meta_query( $args['meta_query'], $collection );
			if ( ! $this->meta_query_has_clause( $args['meta_query'] ) ) {
				unset( $args['meta_query'] );
			}
		}

		if ( $has_meta_key && ! $this->current_user_may_query_meta_key( $args['meta_key'], $collection ) ) {
			$rejected_key = $args['meta_key'];
			unset( $args['meta_key'], $args['meta_value'], $args['meta_value_num'], $args['meta_compare'] );
			return $this->drop_sort_by_rejected_meta_key( $args, $rejected_key );
		}

		if ( ! $has_meta_key && ! $this->meta_query_has_keyed_clause( isset( $args['meta_query'] ) ? $args['meta_query'] : null ) ) {
			unset( $args['meta_compare'] );
			return $this->drop_sort_by_rejected_meta_key( $args, '' );
		}

		return $args;
	}

	/**
	 * Whether a meta key names a field.
	 *
	 * An empty string matches every field, the same as a missing key. An array is
	 * present when one of its elements is.
	 *
	 * @param mixed $key Meta key from the request.
	 * @return bool
	 */
	private function meta_key_is_present( $key ) {
		if ( is_array( $key ) ) {
			foreach ( $key as $one ) {
				if ( $this->meta_key_is_present( $one ) ) {
					return true;
				}
			}
			return false;
		}

		return is_scalar( $key ) && '' !== trim( (string) $key );
	}

	/**
	 * Whether the sort still names meta_value or meta_value_num.
	 *
	 * @param array $args Query arguments.
	 * @return bool
	 */
	private function orderby_names_meta_value( $args ) {
		if ( ! isset( $args['orderby'] ) ) {
			return false;
		}
		if ( is_string( $args['orderby'] ) ) {
			return in_array( $args['orderby'], array( 'meta_value', 'meta_value_num' ), true );
		}
		if ( ! is_array( $args['orderby'] ) ) {
			return false;
		}
		foreach ( array_keys( $args['orderby'] ) as $column ) {
			if ( in_array( (string) $column, array( 'meta_value', 'meta_value_num' ), true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Collection named on the request, when there is one.
	 *
	 * @param \WP_REST_Request|array $request Request or query array.
	 * @return \Tainacan\Entities\Collection|null
	 */
	private function collection_from_request( $request ) {
		if ( ! isset( $request['collection_id'] ) || ! is_numeric( $request['collection_id'] ) ) {
			return null;
		}

		$collection = \Tainacan\Repositories\Collections::get_instance()->fetch( (int) $request['collection_id'] );

		return $collection instanceof \Tainacan\Entities\Collection ? $collection : null;
	}

	/**
	 * Meta query without clauses that target metadata the current user cannot read.
	 *
	 * A single clause (`metaquery[key]=`) and a list of clauses (`metaquery[0][key]=`)
	 * are both accepted, including a nested group. `relation` is kept. A clause with
	 * no key is dropped. A clause whose key was kept is copied unchanged.
	 *
	 * @param array                              $meta_query Meta query.
	 * @param \Tainacan\Entities\Collection|null $collection Collection the list belongs to, when known.
	 * @return array
	 */
	private function omit_unreadable_meta_query( $meta_query, $collection ) {
		if ( ! is_array( $meta_query ) ) {
			return array();
		}

		if ( $this->is_single_meta_query_clause( $meta_query ) ) {
			if ( ! isset( $meta_query['key'] ) || ! $this->current_user_may_query_meta_key( $meta_query['key'], $collection ) ) {
				return array();
			}
			return $meta_query;
		}

		$kept = array();
		foreach ( $meta_query as $index => $clause ) {
			if ( 'relation' === $index ) {
				$kept['relation'] = $clause;
				continue;
			}
			if ( ! is_array( $clause ) ) {
				continue;
			}
			$stripped = $this->omit_unreadable_meta_query( $clause, $collection );
			if ( $this->meta_query_has_clause( $stripped ) ) {
				$kept[ $index ] = $stripped;
			}
		}

		return $kept;
	}

	/**
	 * Whether this array is one meta clause rather than a list of clauses.
	 *
	 * @param array $meta_query Meta query or clause.
	 * @return bool
	 */
	private function is_single_meta_query_clause( $meta_query ) {
		foreach ( $meta_query as $index => $value ) {
			if ( is_int( $index ) && is_array( $value ) ) {
				return false;
			}
		}

		return isset( $meta_query['key'] ) || isset( $meta_query['value'] ) || isset( $meta_query['compare'] );
	}

	/**
	 * Whether a meta query still contains a clause.
	 *
	 * @param mixed $meta_query Meta query.
	 * @return bool
	 */
	private function meta_query_has_clause( $meta_query ) {
		if ( ! is_array( $meta_query ) ) {
			return false;
		}
		foreach ( $meta_query as $index => $clause ) {
			if ( 'relation' !== $index ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a meta query still contains a clause that names a field.
	 *
	 * @param mixed $meta_query Meta query.
	 * @return bool
	 */
	private function meta_query_has_keyed_clause( $meta_query ) {
		if ( ! is_array( $meta_query ) ) {
			return false;
		}
		if ( $this->is_single_meta_query_clause( $meta_query ) ) {
			return isset( $meta_query['key'] ) && $this->meta_key_is_present( $meta_query['key'] );
		}
		foreach ( $meta_query as $index => $clause ) {
			if ( 'relation' === $index || ! is_array( $clause ) ) {
				continue;
			}
			if ( $this->meta_query_has_keyed_clause( $clause ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether every key in this meta_key may be queried by the current user.
	 *
	 * A named key that is not a metadatum stays queryable. A blank key does not.
	 * An array of keys is allowed only when each of them is.
	 *
	 * @param mixed                              $key        Meta key from the request.
	 * @param \Tainacan\Entities\Collection|null $collection Collection the list belongs to, when known.
	 * @return bool
	 */
	private function current_user_may_query_meta_key( $key, $collection ) {
		if ( is_array( $key ) ) {
			if ( ! $key ) {
				return false;
			}
			foreach ( $key as $one ) {
				if ( ! $this->current_user_may_query_meta_key( $one, $collection ) ) {
					return false;
				}
			}
			return true;
		}

		if ( ! is_scalar( $key ) || '' === trim( (string) $key ) ) {
			return false;
		}

		if ( ! ctype_digit( (string) $key ) ) {
			return true;
		}

		if ( \Tainacan\Entities\Metadatum::get_post_type() !== get_post_type( (int) $key ) ) {
			return true;
		}

		$metadatum = \Tainacan\Repositories\Metadata::get_instance()->fetch( (int) $key );
		if ( ! $metadatum instanceof \Tainacan\Entities\Metadatum ) {
			return true;
		}

		return $this->current_user_can_read_metadatum_values( $metadatum, $collection, array() );
	}

	/**
	 * Whether the current user may match or sort by this metadatum's values.
	 *
	 * @param \Tainacan\Entities\Metadatum       $metadatum  Metadatum.
	 * @param \Tainacan\Entities\Collection|null $collection Collection the list belongs to, when known.
	 * @param array<int,bool>                    $seen       Metadatum ids already visited, to break a parent cycle.
	 * @return bool
	 */
	private function current_user_can_read_metadatum_values( $metadatum, $collection, $seen ) {
		$id = (int) $metadatum->get_id();
		if ( isset( $seen[ $id ] ) ) {
			return false;
		}
		$seen[ $id ] = true;

		if ( ! $metadatum->can_read() ) {
			return false;
		}

		$section_ids = array_map( 'intval', array_filter( (array) $metadatum->get_metadata_section_id(), 'is_numeric' ) );
		foreach ( $section_ids as $section_id ) {
			$section = \Tainacan\Repositories\Metadata_Sections::get_instance()->fetch( $section_id );
			if ( ! $section instanceof \Tainacan\Entities\Metadata_Section ) {
				continue;
			}
			if ( $collection instanceof \Tainacan\Entities\Collection && (int) $section->get_collection_id() !== (int) $collection->get_id() ) {
				continue;
			}
			if ( ! $section->can_read() ) {
				return false;
			}
		}

		$parent_id = (int) $metadatum->get_parent();
		if ( $parent_id < 1 ) {
			return true;
		}

		$parent = \Tainacan\Repositories\Metadata::get_instance()->fetch( $parent_id );
		if ( ! $parent instanceof \Tainacan\Entities\Metadatum ) {
			return true;
		}

		return $this->current_user_can_read_metadatum_values( $parent, $collection, $seen );
	}

	/**
	 * Remove a sort that still names metadata just dropped from meta_key.
	 *
	 * Sorting by meta_value, whether orderby is the string or orderby[meta_value]=ASC,
	 * would otherwise keep ordering items by the private value. One remaining column
	 * is written back as a string, which is the form Items::fetch() reads the direction from.
	 *
	 * @param array $args         Query arguments, after the rejected key was removed.
	 * @param mixed $rejected_key Meta key that was removed.
	 * @return array
	 */
	private function drop_sort_by_rejected_meta_key( $args, $rejected_key ) {
		if ( ! isset( $args['orderby'] ) ) {
			return $args;
		}

		$blocked = array( 'meta_value', 'meta_value_num' );
		if ( is_scalar( $rejected_key ) && '' !== (string) $rejected_key ) {
			$blocked[] = (string) $rejected_key;
		}

		if ( is_string( $args['orderby'] ) ) {
			if ( in_array( $args['orderby'], $blocked, true ) ) {
				unset( $args['orderby'] );
			}
			return $args;
		}

		if ( ! is_array( $args['orderby'] ) ) {
			unset( $args['orderby'] );
			return $args;
		}

		foreach ( array_keys( $args['orderby'] ) as $column ) {
			if ( in_array( (string) $column, $blocked, true ) ) {
				unset( $args['orderby'][ $column ] );
			}
		}

		if ( array() === $args['orderby'] ) {
			unset( $args['orderby'] );
			return $args;
		}

		if ( 1 === count( $args['orderby'] ) ) {
			foreach ( $args['orderby'] as $column => $direction ) {
				$args['orderby'] = (string) $column;
				if ( is_string( $direction ) && in_array( strtoupper( $direction ), array( 'ASC', 'DESC' ), true ) ) {
					$args['order'] = strtoupper( $direction );
				}
				break;
			}
		}

		return $args;
	}

	/**
	 * Positive page size used when a request asks for a non-positive perpage.
	 *
	 * perpage=-1 would otherwise become posts_per_page=-1 and skip the LIMIT.
	 *
	 * @return int
	 */
	protected function get_minimum_safe_perpage() {
		global $TAINACAN_API_MAX_ITEMS_PER_PAGE;

		$max = isset( $TAINACAN_API_MAX_ITEMS_PER_PAGE ) ? (int) $TAINACAN_API_MAX_ITEMS_PER_PAGE : 96;

		return $max > 0 ? $max : 96;
	}

	public function add_support_to_tax_query_like($args) {

		if (!isset($args['tax_query']) || !is_array($args['tax_query'])) {
			return $args;
		}

		$new_tax_query = [];

		foreach ($args['tax_query'] as $index => $tax_query) {

			// Keep root-level string keys (the 'relation' key) in place, otherwise
			// the AND/OR relation would be reindexed as a clause and lost by WP_Tax_Query
			if ( ! is_int($index) ) {
				$new_tax_query[$index] = $tax_query;
				continue;
			}

			// A clause must be an array; anything else is dropped, as the other tax_query loops do
			if ( ! is_array($tax_query) ) {
				continue;
			}

			if ( isset($tax_query['operator']) && $tax_query['operator'] == 'LIKE' &&
		 		isset($tax_query['terms']) && is_string($tax_query['terms']) ) {

				$terms = get_terms([
					'taxonomy' => $tax_query['taxonomy'],
					'fields' => 'ids',
					'hide_empty' => isset($args['hide_empty']) ? $args['hide_empty'] : true,
					'search' => $tax_query['terms']
				]);

				$new_tax_query[] = [
					'taxonomy' => $tax_query['taxonomy'],
					'terms' => $terms,
				];

			} elseif ( isset($tax_query['operator']) && $tax_query['operator'] == 'NOT LIKE' &&
		 		isset($tax_query['terms']) && is_string($tax_query['terms']) ) {

				$terms = get_terms([
					'taxonomy' => $tax_query['taxonomy'],
					'fields' => 'ids',
					'hide_empty' => isset($args['hide_empty']) ? $args['hide_empty'] : true,
					'search' => $tax_query['terms']
				]);
				if ($terms) {
					$new_tax_query[] = [
						'taxonomy' => $tax_query['taxonomy'],
						'terms' => $terms,
						'operator' => 'NOT IN'
					];
				}


			} else {
				$new_tax_query[] = $tax_query;
			}

		}

		$args['tax_query'] = $new_tax_query;

		return $args;

	}

	/**
	 * Sanitize query values as post HTML. Anchor tags are removed unless the field stores rich text.
	 *
	 * @param mixed $value Value to sanitize.
	 * @param bool $remove_links Whether anchor tags must be removed.
	 * @return mixed
	 */
	protected function sanitize_value($value, $remove_links = true) {
		if (is_numeric($value) || empty($value) ) {
			return $value;
		}

		$allowed_html = wp_kses_allowed_html('post');
		if ( $remove_links ) {
			unset($allowed_html['a']);
		}
	
		return trim(wp_kses($value, $allowed_html));
	}

	/**
	 * Keep anchors in a query value only when the targeted metadata type allows them.
	 *
	 * @param string $mapped Query parameter name.
	 * @param array $clause Query clause.
	 * @return \Closure
	 */
	private function get_query_value_sanitizer( $mapped, $clause ) {
		$remove_links = true;
		if ( $mapped === 'metaquery' && isset( $clause['key'] ) && is_numeric( $clause['key'] ) ) {
			$metadatum = \Tainacan\Repositories\Metadata::get_instance()->fetch( (int) $clause['key'] );
			$metadata_type = $metadatum instanceof \Tainacan\Entities\Metadatum ? $metadatum->get_metadata_type_object() : null;
			$remove_links = ! ( $metadata_type && $metadata_type->allows_links() );
		}
		return function ( $value ) use ( $remove_links ) {
			return $this->sanitize_value( $value, $remove_links );
		};
	}

	/**
	 * @param $mapped
	 * @param $request
	 * @param $query
	 * @param $mapped_v
	 * @param $args
	 *
	 * @return mixed
	 * @throws \Exception
	 */
	private function prepare_meta($mapped, $request, $query, $mapped_v, $args){
		$request_meta_query = $request[$mapped];
		$query_field_scaped = ["value", "terms"];

		// if the meta/date/taxquery has a root relation
        if( isset( $request_meta_query['relation']) && is_string( $request_meta_query['relation'] )
			&& in_array( strtoupper( $request_meta_query['relation'] ), self::QUERY_RELATIONS, true ) )
            $args[ $mapped_v ]['relation'] = strtoupper( $request_meta_query['relation'] );

		// If is a multidimensional array (array of array)
		if($this->contains_array($request_meta_query, $query)) {
			
			foreach ( $request_meta_query as $index1 => $a ) {
				$sanitize = $this->get_query_value_sanitizer( $mapped, $a );

				foreach ( $query as $mapped_meta => $meta_v ) {
					if ( isset( $a[ $mapped_meta ] ) ) {
						if( in_array($mapped_meta, $query_field_scaped) ) {
							$valeu =  is_array($request[ $mapped ][ $index1 ][ $mapped_meta ])
								? array_map( $sanitize, $request[ $mapped ][ $index1 ][ $mapped_meta ] )
								: $sanitize( $request[ $mapped ][ $index1 ][ $mapped_meta ] );
							$args[ $mapped_v ][ $index1 ][ $meta_v ] = $valeu;
						} elseif ( $mapped === 'datequery' ) {
							$date_value = $this->sanitize_date_query_value( $mapped_meta, $a[ $mapped_meta ] );
							if ( $date_value !== null ) {
								$args[ $mapped_v ][ $index1 ][ $meta_v ] = $date_value;
							}
						} elseif ( $mapped === 'taxquery' && in_array( $mapped_meta, ['operator', 'relation'], true ) ) {
							$tax_value = $this->sanitize_tax_query_value( $mapped_meta, $a[ $mapped_meta ] );
							if ( $tax_value !== null ) {
								$args[ $mapped_v ][ $index1 ][ $meta_v ] = $tax_value;
							}
						} else {
							$args[ $mapped_v ][ $index1 ][ $meta_v ] = $request[ $mapped ][ $index1 ][ $mapped_meta ];

						}
					}
				}

			}

		} else {
			$sanitize = $this->get_query_value_sanitizer( $mapped, $request_meta_query );
			foreach ( $query as $mapped_meta => $meta_v ) {
				if(isset($request[$mapped][$mapped_meta])) {
					if( in_array($mapped_meta, $query_field_scaped) ) {
						$args[ $mapped_v ][ $meta_v ] =  is_array($request[ $mapped ][ $mapped_meta ])
							? array_map( $sanitize, $request[ $mapped ][ $mapped_meta ] )
							: $sanitize( $request[ $mapped ][ $mapped_meta ] );
					} elseif ( $mapped === 'datequery' ) {
						$date_value = $this->sanitize_date_query_value( $mapped_meta, $request[ $mapped ][ $mapped_meta ] );
						if ( $date_value !== null ) {
							$args[ $mapped_v ][ $meta_v ] = $date_value;
						}
					} elseif ( $mapped === 'taxquery' && in_array( $mapped_meta, ['operator', 'relation'], true ) ) {
						$tax_value = $this->sanitize_tax_query_value( $mapped_meta, $request[ $mapped ][ $mapped_meta ] );
						if ( $tax_value !== null ) {
							$args[ $mapped_v ][ $meta_v ] = $tax_value;
						}
					} else {
						$args[ $mapped_v ][ $meta_v ] = $request[ $mapped ][ $mapped_meta ];
					}
				}
			}
		}

		return $args;
	}

	/**
	 * Post columns WP_Date_Query may be queried against. Mirrors the default allowlist in
	 * WP_Date_Query::validate_column() for post date queries, so the client cannot pick the identifier.
	 */
	const DATE_QUERY_COLUMNS = ['post_date', 'post_date_gmt', 'post_modified', 'post_modified_gmt'];

	/**
	 * Comparison operators accepted for a date_query clause (same set as the REST schema enum).
	 */
	const DATE_QUERY_COMPARE_OPERATORS = ['=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE', 'IN', 'NOT IN', 'BETWEEN', 'NOT BETWEEN', 'EXISTS', 'NOT EXISTS'];

	/**
	 * Operators accepted for a tax_query clause. Besides the ones WP_Tax_Query interpolates,
	 * LIKE/NOT LIKE are kept because add_support_to_tax_query_like() turns them into term queries.
	 */
	const TAX_QUERY_OPERATORS = ['IN', 'NOT IN', 'AND', 'EXISTS', 'NOT EXISTS', 'LIKE', 'NOT LIKE'];

	/**
	 * Logical relations accepted for a meta/date/tax query (clause level or root).
	 */
	const QUERY_RELATIONS = ['AND', 'OR'];

	/**
	 * Restrict a date query clause value to the types WP_Date_Query expects, so no key
	 * can carry a nested sub-query (and its unsanitized 'relation') into the SQL.
	 *
	 * @param string $key   Date query key (year, before, compare, ...).
	 * @param mixed  $value Value sent in the request.
	 *
	 * @return mixed|null The sanitized value, or null to drop the key.
	 */
	private function sanitize_date_query_value( $key, $value ) {
		// 'before'/'after': a date string or an array of date parts
		if ( in_array( $key, ['before', 'after'], true ) ) {
			if ( ! is_array( $value ) ) {
				return is_scalar( $value ) ? (string) $value : null;
			}
			$date = [];
			foreach ( ['year', 'month', 'day', 'hour', 'minute', 'second'] as $part ) {
				if ( isset( $value[ $part ] ) && is_scalar( $value[ $part ] ) ) {
					$date[ $part ] = (int) $value[ $part ];
				}
			}
			return empty( $date ) ? null : $date;
		}

		// 'column': only real date columns, so the client can never choose the identifier
		if ( $key === 'column' ) {
			return ( is_string( $value ) && in_array( $value, self::DATE_QUERY_COLUMNS, true ) ) ? $value : null;
		}

		// 'compare': only the operators WP_Date_Query understands
		if ( $key === 'compare' ) {
			return ( is_string( $value ) && in_array( $value, self::DATE_QUERY_COMPARE_OPERATORS, true ) ) ? $value : null;
		}

		// 'inclusive': scalar only
		if ( $key === 'inclusive' ) {
			return is_scalar( $value ) ? $value : null;
		}

		// year, month, day, week, hour, minute, second, dayofweek: a number or a list of numbers
		if ( is_array( $value ) ) {
			return array_values( array_map( 'intval', array_filter( $value, 'is_scalar' ) ) );
		}
		return is_scalar( $value ) ? (int) $value : null;
	}

	/**
	 * Restrict a tax_query clause 'operator'/'relation' to a known allowlist, so an array value
	 * (which would fatal in WP_Tax_Query's strtoupper()) never reaches the query.
	 *
	 * @param string $key   Tax query key ('operator' or 'relation').
	 * @param mixed  $value Value sent in the request.
	 *
	 * @return string|null The uppercased value if allowed, or null to drop the key.
	 */
	private function sanitize_tax_query_value( $key, $value ) {
		if ( ! is_string( $value ) ) {
			return null;
		}
		$value = strtoupper( $value );
		if ( $key === 'operator' ) {
			return in_array( $value, self::TAX_QUERY_OPERATORS, true ) ? $value : null;
		}
		// 'relation'
		return in_array( $value, self::QUERY_RELATIONS, true ) ? $value : null;
	}

	/**
	 * @param $array
	 *
	 * @param $query
	 *
	 * @return bool
	 */
	protected function contains_array($array, $query){
		foreach ($array as $index => $value){
			// Not will pass named meta query, which use reserved names
			if(is_array($value) && !key_exists($index, $query)){
				return true;
			}
		}

		return false;
	}

	/**
	 * Return the fetch_only param
	 *
	 * @param string $object_name
	 *
	 * @return array|void
	 */
	public function get_fetch_only_param(){
		return [
			'fetch_only' => array(
				'type'        => ['string','array'],
				'description' => __( 'Fetch only specific attribute. The specifics attributes are the same in schema.', 'tainacan' ),
				//TODO: explicar o fetch only meta.. cabe aqui?
			)
		];
	}

	/**
	 * Return the common params
	 *
	 * @param string $object_name
	 *
	 * @return array|void
	 */
	public function get_wp_query_params(){

		$query_params['id'] = array(
			'description' => __("Limit result to objects with specific id.", 'tainacan'),
			'type'        => 'integer',
		);

		$query_params['context'] = array(
			'type'    	  => 'string',
			'default' 	  => 'view',
			'description' => 'The context in which the request is made.',
			'enum'    	  => array(
				'view',
				'edit'
			),
		);

		$query_params['search'] = array(
			'description'        => __( 'Limit results to those matching a string.', 'tainacan' ),
			'type'               => 'string',
			'sanitize_callback'  => 'sanitize_text_field',
			'validate_callback'  => 'rest_validate_request_arg',
		);

		$query_params['sentence'] = array(
			'description'        => __( 'Whether to treat the search string as a single phrase.', 'tainacan' ),
			'type'               => 'boolean',
			'default'            => true,
		);

		$query_params['authorid'] = array(
			'description' => __("Limit result set to objects assigned to specific authors by id.", 'tainacan'),
			'type'        => 'integer',
		);

		$query_params['authorname'] = array(
			'description' => __("Limit result set to objects assigned to specific authors by name", 'tainacan'),
			'type'        => 'string',
		);

		$query_params['status'] = array(
			'description' => __("Limit result set to objects assigned one or more statuses.", 'tainacan'),
			'type'        => 'array',
			'items'       => array(
				'enum'    => array_merge(array_keys(get_post_stati()), array('any')),
				'type'    => 'string',
			),
			'sanitize_callback' => array( $this, 'tainacan_sanitize_post_statuses' ),
		);

		$query_params['offset'] = array(
			'description'        => __( "Offset the result set by a specific number of objects.", 'tainacan' ),
			'type'               => 'integer',
		);

		$query_params['order'] = array(
			'description'        => __( 'Order sort attribute ascending or descending.', 'tainacan' ),
			'type'               => ['string','array'],
			'default'            => 'desc',
			'enum'               => array( 'asc', 'desc', 'ASC', 'DESC' ),
		);

		$query_params['orderby'] = array(
			'description'        => __( "Sort objects by object attribute.", 'tainacan' ),
			'type'               => ['string', 'array'],
			'default'            => 'date',
			// 'items' => [
			// 	'type' => 'string'
			// ],
			'enum'               => array(
				'author',
				'date',
				'id',
				'include',
				'modified',
				'parent',
				'relevance',
				'slug',
				'include_slugs',
				'title',
				'meta_value',
				'meta_value_num',
				'menu_order',
				'rand',
				'post__in'
			),
		);

		$query_params['perpage'] = array(
			'description'        => __( "Maximum number of objects to be returned in result set.", 'tainacan' ),
			'type'               => 'number',
			'default'            => 10,
			'minimum'            => 1,
			'validate_callback'  => function( $value ) {
				if ( (int) $value < 1 ) {
					return new \WP_Error(
						'rest_invalid_param',
						__( 'perpage must be a positive number.', 'tainacan' )
					);
				}

				return true;
			},
		);

		$query_params['paged'] = array(
			'description' => __("The results page to be returned.", 'tainacan'),
			'type'        => 'integer',
		);

		$query_params['exclude'] = array(
			'description' => __("Ensure result set excludes specific IDs.", 'tainacan'),
			'type'        => 'array',
			'items' => [
				'type' => 'integer'
			]
		);

		return $query_params;
	}

	/**
	 * Return the common meta, date and tax queries params
	 *
	 * @return array
	 */
	protected function get_meta_queries_params(){

		$datequery_date_schema = array(
			'type'                 => ['string', 'object'],
			'properties'           => array(
				'year'   => array( 'type' => 'integer' ),
				'month'  => array( 'type' => 'integer' ),
				'day'    => array( 'type' => 'integer' ),
				'hour'   => array( 'type' => 'integer' ),
				'minute' => array( 'type' => 'integer' ),
				'second' => array( 'type' => 'integer' ),
			),
			'additionalProperties' => false,
		);

		$datequery_number_schema = array(
			'type'  => ['integer', 'array'],
			'items' => array( 'type' => 'integer' ),
		);

		$datequery_clause_properties = array(
			'year'      => array_merge( $datequery_number_schema, array(
				'description' => __('4 digit year (e.g. 2018).', 'tainacan'),
			) ),
			'month'     => array_merge( $datequery_number_schema, array(
				'description' => __('Month number (from 1 to 12).', 'tainacan'),
			) ),
			'day'       => array_merge( $datequery_number_schema, array(
				'description' => __('Day of the month (from 1 to 31).', 'tainacan'),
			) ),
			'week'      => array_merge( $datequery_number_schema, array(
				'description' => __('Week of the year (from 0 to 53).', 'tainacan'),
			) ),
			'hour'      => array_merge( $datequery_number_schema, array(
				'description' => __('Hour (from 0 to 23).', 'tainacan'),
			) ),
			'minute'    => array_merge( $datequery_number_schema, array(
				'description' => __('Minute (from 0 to 59).', 'tainacan'),
			) ),
			'second'    => array_merge( $datequery_number_schema, array(
				'description' => __('Second (from 0 to 59).', 'tainacan'),
			) ),
			'dayofweek' => $datequery_number_schema,
			'compare'   => array(
				'type'        => 'string',
				'description' => __('Operator to test.', 'tainacan'),
				'enum'        => self::DATE_QUERY_COMPARE_OPERATORS,
			),
			'inclusive' => array(
				'type'        => 'boolean',
				'description' => __('For after/before, whether exact value should be matched or not.', 'tainacan'),
			),
			'before'    => array_merge( $datequery_date_schema, array(
				'description' => __('Date to retrieve posts before. Accepts strtotime()-compatible string, or array of year, month, day ', 'tainacan'),
			) ),
			'after'     => array_merge( $datequery_date_schema, array(
				'description' => __('Date to retrieve posts after. Accepts strtotime()-compatible string, or array of year, month, day ', 'tainacan'),
			) ),
			'column'    => array(
				'type'        => 'string',
				'description' => __('Posts column to query against, possible values: post_date, post_date_gmt, post_modified, post_modified_gmt. Default: ‘post_date’.', 'tainacan'),
				'enum'        => self::DATE_QUERY_COLUMNS,
			),
		);

		$datequery_clause_schema = array(
			'type'                 => 'object',
			'properties'           => $datequery_clause_properties,
			'additionalProperties' => false,
		);

		$metaquery_properties = array(
			'key'      => array(
				'type'        => ['integer', 'string'],
				'description' => __('Custom metadata key.', 'tainacan'),
			),
			'value'    => array(
				'type'        => ['string', 'array'],
				'items'       => array('type' => 'string'),
				'description' => __('Custom metadata value. It can be an array only when compare is IN, NOT IN, BETWEEN, or NOT BETWEEN. You dont have to specify a value when using the EXISTS or NOT EXISTS comparisons in WordPress 3.9 and up. (Note: Due to bug #23268, value is required for NOT EXISTS comparisons to work correctly prior to 3.9. You must supply some string for the value parameter. An empty string or NULL will NOT work. However, any other string will do the trick and will NOT show up in your SQL when using NOT EXISTS. Need inspiration? How about \'bug #23268\'.', 'tainacan'),
				'sanitize_callback'  => 'sanitize_text_field',
			),
			'compare'  => array(
				'type'        => 'string',
				'description' => __('Operator to test.', 'tainacan'),
				'default'     => '=',
				'enum'		  => array(
					'=',
					'!=',
					'>',
					'>=',
					'<',
					'<=',
					'LIKE',
					'NOT LIKE',
					'IN',
					'NOT IN',
					'BETWEEN',
					'NOT BETWEEN',
					'EXISTS',
					'NOT EXISTS'
				)
			),
			'relation' => array(
				'type'        => 'string',
				'description' => __('OR or AND, how the sub-arrays should be compared.', 'tainacan'),
				'default'     => 'AND',
			),
			'metadatumtype' => array(
				'type'        => 'string',
				'description' => __('Custom metadata type. Possible values are NUMERIC, BINARY, CHAR, DATE, DATETIME, DECIMAL, SIGNED, TIME, UNSIGNED. Default value is CHAR. You can also specify precision and scale for the DECIMAL and NUMERIC types (for example, DECIMAL(10,5) or NUMERIC(10) are valid). The type DATE works with the compare value BETWEEN only if the date is stored at the format YYYY-MM-DD and tested with this format.', 'tainacan'),
			),
		);

		// Typed properties so a nested array under 'operator'/'relation' (which would fatal in
		// WP_Tax_Query's strtoupper()) is rejected with HTTP 400 before reaching WP_Query.
		$taxquery_clause_properties = array(
			'taxonomy'  => array(
				'type'        => 'string',
				'description' => __('The taxonomy data base identifier.', 'tainacan'),
			),
			'metadatum' => array(
				'type'        => 'string',
				'description' => __('Select taxonomy term by', 'tainacan'),
				'enum'        => array( 'term_id', 'name', 'slug', 'term_taxonomy_id' ),
			),
			'terms'     => array(
				'type'              => ['integer', 'string', 'array'],
				'sanitize_callback' => 'sanitize_text_field',
				'description'       => __('Taxonomy term(s).', 'tainacan'),
			),
			'operator'  => array(
				'type'        => 'string',
				'description' => __('Operator to test.', 'tainacan'),
			),
			'relation'  => array(
				'type'        => 'string',
				'description' => __('The logical relationship between each inner taxonomy array when there is more than one. Do not use with a single inner taxonomy array.', 'tainacan'),
			),
		);

		$taxquery_clause_schema = array(
			'type'       => 'object',
			'properties' => $taxquery_clause_properties,
		);

		return array(
			'metakey'      => array(
				'type'        => ['integer', 'string'],
				'description' => __('Custom metadata key.', 'tainacan'),
			),
			'metavalue'    => array(
				'type'        => ['string', 'array'],
				'description' => __('Custom metadata value', 'tainacan'),
				'sanitize_callback'  => 'sanitize_text_field',
			),
			'metavaluenum' => array(
				'type'        => 'number',
				'description' => __('Custom metadata value', 'tainacan'),
			),
			'metacompare'  => array(
				'type'        => 'string',
				'description' => __('Operator to test the metavalue', 'tainacan'),
				'default'     => '=',
				'enum'        => array(
					'=',
					'!=',
					'>',
					'>=',
					'<',
					'<=',
					'LIKE',
					'NOT LIKE',
					'IN',
					'NOT IN',
					'BETWEEN',
					'NOT BETWEEN',
					'NOT EXISTS',
					'REGEXP',
					'NOT REGEXP',
					'RLIKE'
				)
			),
			'metaquery'    => array(
				'description' => __('Limits result set to items that have specific custom metadata', 'tainacan'),
				'type'        => ['array', 'object',],
				'properties'  => $metaquery_properties,
				'items'       => array(
					'type'            => 'object',
					'properties'  => $metaquery_properties,
				),
			),
			'datequery'    => array(
				'description' => __('Limits the result set to items that were created or modified in some specific date', 'tainacan'),
				'type'        => ['array', 'object'],
				// Single clause (datequery[after]=...) or clauses with a root relation (datequery[relation]=OR&datequery[0][after]=...)
				'properties'           => array_merge( $datequery_clause_properties, array(
					'relation' => array(
						'type' => 'string',
						// Lowercase accepted too; prepare_meta() normalises it to AND/OR before it reaches WP_Query.
						'enum' => array( 'AND', 'OR', 'and', 'or' ),
					),
				) ),
				'patternProperties'    => array(
					'^\d+$' => $datequery_clause_schema,
				),
				'additionalProperties' => false,
				// List of clauses (datequery[0][after]=...)
				'items'       => $datequery_clause_schema,
			),
			'taxquery'     => array(
				'description' => __('Show items associated with certain taxonomy.', 'tainacan'),
				'type'        => ['array', 'object'],
				// Single clause (taxquery[taxonomy]=...) or clauses with a root relation (taxquery[relation]=OR&taxquery[0][taxonomy]=...)
				'properties'           => array_merge( $taxquery_clause_properties, array(
					'relation' => array(
						'type' => 'string',
						// Lowercase accepted too; prepare_meta() normalises it to AND/OR before it reaches WP_Query.
						'enum' => array( 'AND', 'OR', 'and', 'or' ),
					),
				) ),
				'patternProperties'    => array(
					'^\d+$' => $taxquery_clause_schema,
				),
				// List of clauses (taxquery[0][taxonomy]=...)
				'items'       => $taxquery_clause_schema,
			),
		);
	}

	function get_repository_schema( \Tainacan\Repositories\Repository $repository ) {

		$schema = [];

		$map = $repository->get_map();

		foreach ($map as $mapped => $value){
			$schema[$mapped] = [
				'description' => $value['description'],
				'type' => $value['type']
			];
			if( isset($value['items'])) {
				$schema[$mapped]['items'] = $value['items'];
			}
		}

		return $schema;

	}

	/**
	 * Returns a schema definition for permission-related object properties.
	 *
	 * This helper builds a schema object describing whether the current user
	 * can edit or delete the object, including the context in which the
	 * permissions apply. It is used for documenting API endpoints and for
	 * client-side validation.
	 *
	 * @since 1.2.0
	 *
	 * @return array The schema definition.
	 */
	protected function get_permissions_schema() {
		return [
			'current_user_can_edit' => [
				'description' => __( 'Whether current user can edit this object', 'tainacan' ),
				'type'        => 'boolean',
				'context'     => 'edit',
			],
			'current_user_can_delete' => [
				'description' => __( 'Whether current user can delete this object', 'tainacan' ),
				'type'        => 'boolean',
				'context'     => 'edit',
			],
		];
	}

	function get_base_properties_schema() {
		return [

			'id' => [
				'description'  => __('Unique identifier for the object.', 'tainacan'),
				'type'         => 'integer',
				'context'      => array( 'view', 'edit' ),
				'readonly'     => true
			]
		];
	}

	protected abstract function get_schema();

	function get_list_schema() {
		$schema = [
			'$schema'  => 'http://json-schema.org/draft-04/schema#',
			'type' => 'array',
			'items' => $this->get_schema(),
			'title' => $this->rest_base,
			'tags' => [$this->rest_base],
		];
		return $schema;
	}

	/**
	 * Sanitizes and validates a list of post statuses for use in REST requests.
	 *
	 * Accepts a list of status slugs (string or array). If it contains 'any',
	 * returns all non-internal post statuses. Otherwise, validates each
	 * status against those allowed by get_post_stati(); returns WP_Error if any
	 * status is invalid.
	 *
	 * @param string|array $statuses   List of statuses (comma-separated string or array of slugs).
	 * @param \WP_REST_Request $request REST request object (not used in the current logic).
	 * @param string $parameter        Parameter name in the request (not used in the current logic).
	 *
	 * @return array|\WP_Error Array of valid status slugs or WP_Error if any status is not allowed.
	 */
	public function tainacan_sanitize_post_statuses( $statuses, $request, $parameter ) {
		$statuses = wp_parse_slug_list( $statuses );
		$allowStatuses = array_values(get_post_stati([]));
		foreach ( $statuses as $status ) {
			if ( $status === 'any' ) {
				$allstatuses = get_post_stati(
					['internal' => false]
				);
				return array_values($allstatuses);
			} else {
				if(!in_array($status, $allowStatuses)) {
				return new \WP_Error(
					'rest_forbidden_status',
					__( 'Status is forbidden.', 'tainacan' ),
					array( 'status' => rest_authorization_required_code() )
				);
			}

			}
		}
		return $statuses;
	}

	/**
	 * Reject named fields that are present in a decoded JSON body but are not arrays.
	 *
	 * JSON bodies read via get_body() bypass REST schema type checks when
	 * Content-Type is not application/json (for example text/plain).
	 *
	 * @since 1.3.1
	 *
	 * @param mixed $body   Decoded request body or nested object.
	 * @param array $fields Field names that must be arrays when present.
	 * @return true|\WP_REST_Response
	 */
	protected function validate_array_fields( $body, $fields ) {
		if ( ! is_array( $body ) ) {
			return true;
		}

		foreach ( $fields as $field ) {
			if ( array_key_exists( $field, $body ) && ! is_array( $body[ $field ] ) ) {
				return new \WP_REST_Response([
					'error_message' => __( 'This value must be an array.', 'tainacan' ),
					'param'         => $field,
				], 400);
			}
		}

		return true;
	}

	/**
	 * Returns a single schema property definition for a field.
	 *
	 * The return value is keyed by the field name so it can be safely merged
	 * into an object schema's `properties` map via `array_merge()`. Each call
	 * therefore contributes one distinct property instead of overwriting the
	 * shared `title`/`description`/`type` keys (which previously caused every
	 * merged property except the last one to be lost).
	 *
	 * @since 1.2.0
	 *
	 * @param string $param_name The name of the parameter.
	 * @param array  $properties The properties of the parameter.
	 * @return array A single-entry map of field name => property schema.
	 */
	protected function get_param_schema( $param_name, $properties ) {
		$schema = [
			'description' => isset( $properties['description'] ) ? $properties['description'] : '',
			'type'        => isset( $properties['type'] ) ? $properties['type'] : 'string',
		];

		if ( isset( $properties['enum'] ) ) {
			$schema['enum'] = $properties['enum'];
		}

		if ( isset( $properties['default'] ) ) {
			$schema['default'] = $properties['default'];
		}

		if ( isset( $properties['items'] ) ) {
			$schema['items'] = $properties['items'];
		}

		if ( isset( $properties['properties'] ) ) {
			$schema['properties'] = $properties['properties'];
		}

		return [ $param_name => $schema ];
	}

	/**
	 * Returns a schema definition for paginated list responses.
	 *
	 * This helper builds a schema object describing the structure of paginated
	 * list responses returned by the API. It includes fields for the total
	 * number of items, total number of pages, the current page number, the
	 * number of items per page, and the array of items.
	 *
	 * @since 1.2.0
	 *
	 * @return array The schema definition.
	 */
	protected function get_paginated_list_schema() {
		return [
			'$schema'  => 'http://json-schema.org/draft-04/schema#',
			'type'     => 'object',
			'title'    => $this->rest_base,
			'tags'     => [ $this->rest_base ],
			'properties' => [
				'total' => [
					'description' => __( 'Total number of items in the result set', 'tainacan' ),
					'type'        => 'integer',
				],
				'total_pages' => [
					'description' => __( 'Total number of pages', 'tainacan' ),
					'type'        => 'integer',
				],
				'current_page' => [
					'description' => __( 'Current page number', 'tainacan' ),
					'type'        => 'integer',
				],
				'per_page' => [
					'description' => __( 'Number of items per page', 'tainacan' ),
					'type'        => 'integer',
				],
				'items' => [
					'description' => __( 'Array of items on the current page', 'tainacan' ),
					'type'        => 'array',
					'items'       => [
						'type' => 'object',
					],
				],
			],
		];
	}

	/**
	 * Prepares a paginated response with the standard total headers.
	 *
	 * Sets X-WP-Total, X-WP-TotalPages, and X-WP-ItemsPerPage. It is designed
	 * to work with the get_paginated_list_schema() method.
	 *
	 * @param array        $data        The data to include in the response.
	 * @param int          $total       Total number of items.
	 * @param int          $total_pages Total number of pages.
	 * @param int          $per_page    Number of items per page.
	 * @param \WP_REST_Response|null $response Optional. The response object to modify.
	 *
	 * @return \WP_REST_Response The paginated response.
	 *
	 * @since 1.3.0
	 */
	protected function prepare_paginated_response( $data, $total, $total_pages, $per_page, $response = null ) {
		$response = $response ?: new \WP_REST_Response( $data, 200 );

		$response->header( 'X-WP-Total', (int) $total );
		$response->header( 'X-WP-TotalPages', (int) $total_pages );
		$response->header( 'X-WP-ItemsPerPage', (int) $per_page );

		return $response;
	}

}
