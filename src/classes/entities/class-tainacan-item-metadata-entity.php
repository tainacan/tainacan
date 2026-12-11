<?php

namespace Tainacan\Entities;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * Represents a Tainacan Item Metadata Entity.
 *
 * Represents the relationship between items and their metadata values,
 * storing the actual data content for specific metadata fields.
 *
 * @since 1.0.0
 */
class Item_Metadata_Entity extends Entity {
	protected static $post_type = false;
	/**
	 * {@inheritDoc}
	 * @see \Tainacan\Entities\Entity::repository
	 * @var string
	 */
	protected $repository = 'Item_Metadata';
	
	protected
		$item,
		$metadatum,
		$parent_meta_id,
		$meta_id,
		$has_value,
		$value;
	
	/**
	 * 
	 * @param Item|null   $item    Item Entity
	 * @param Metadatum|null  $metadatum   Metadatum Entity
	 * @param int $meta_id ID for a specific meta row 
	 */
	function __construct(?Item $item = null, ?Metadatum $metadatum = null, $meta_id = null, $parent_meta_id = null) {
		$this->set_item($item);
		$this->set_metadatum($metadatum);

		// A parent row is stored only when it belongs to this item. Its value is
		// reused for the child lookup, which is already limited to this post and
		// meta key, so that result is stored without a second read.
		$meta_id_from_parent = false;
		if ( $item && $metadatum && ! is_null( $parent_meta_id ) && is_int( $parent_meta_id ) && $parent_meta_id > 0 ) {
			$repository = \Tainacan\Repositories\Item_Metadata::get_instance();
			$parent_key = $repository->get_compound_parent_meta_key( $metadatum );
			$parent = null === $parent_key ? null : $repository->get_item_post_meta( $parent_meta_id, $item->get_id(), $parent_key );
			if ( $parent ) {
				$this->parent_meta_id = (int) $parent->meta_id;
				$childrens = $parent->meta_value;
				if ( is_array( $childrens ) && ! empty( $childrens ) ) {
					$children_ids = wp_parse_id_list( $childrens );
					if ( ! empty( $children_ids ) ) {
						global $wpdb;
						$placeholders = implode( ',', array_fill( 0, count( $children_ids ), '%d' ) );
						// Placeholders are post_id, meta_key, then each child meta ID.
						$item_metadata = $wpdb->get_results( $wpdb->prepare(
							"SELECT * FROM $wpdb->postmeta
								WHERE post_id = %d AND
											meta_key = %s AND
											meta_id IN ($placeholders)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $placeholders is a generated list of %d tokens.
								array_merge( array( $item->get_id(), $metadatum->get_id() ), $children_ids )
						), ARRAY_A );
						if ( is_array( $item_metadata ) && ! empty( $item_metadata ) ) {
							$this->meta_id = (int) $item_metadata[0]['meta_id'];
							$meta_id_from_parent = true;
						}
					}
				}
			}
		}

		if ( ! $meta_id_from_parent && ! is_null( $meta_id ) && is_int( $meta_id ) ) {
			$this->set_meta_id( $meta_id );
		}
	}
	
	/**
	 * Gets the string used before each value when concatenating multiple values 
	 * to display item metadata value as html or string 
	 * 
	 * @return string 
	 */
	public function get_multivalue_prefix() {
		$metadatum = $this->get_metadatum();
		$value = '';
		if (is_object($metadatum)) {
			$fto = $metadatum->get_metadata_type_object();
			if (is_object($fto)) {
				
				if ( method_exists($fto, 'get_multivalue_prefix') ) {
					$value = $fto->get_multivalue_prefix();
				}
				
			}
		}
		return apply_filters('tainacan-item-metadata-get-multivalue-prefix', $value, $this);
	}
	
	/**
	 * Gets the string used after each value when concatenating multiple values 
	 * to display item metadata value as html or string 
	 * 
	 * @return string 
	 */
	public function get_multivalue_suffix() {
		$metadatum = $this->get_metadatum();
		$value = '';
		if (is_object($metadatum)) {
			$fto = $metadatum->get_metadata_type_object();
			if (is_object($fto)) {
				
				if ( method_exists($fto, 'get_multivalue_suffix') ) {
					$value = $fto->get_multivalue_suffix();
				}
				
			}
		}
		return apply_filters('tainacan-item-metadata-get-multivalue-suffix', $value, $this);
	}
	
	/**
	 * HTML placed between values when a multivalued metadatum is displayed inline.
	 *
	 * The default is a span.multivalue-separator, which themes style. The filter
	 * receives and returns that HTML. Plain text, such as an export or the API
	 * field value_as_string, uses get_multivalue_separator_as_string().
	 *
	 * @return string
	 */
	public function get_multivalue_separator() {
		$metadatum = $this->get_metadatum();
		$value = '<span class="multivalue-separator"> | </span>';
		if (is_object($metadatum)) {
			$fto = $metadatum->get_metadata_type_object();
			if (is_object($fto)) {
				
				if ( method_exists($fto, 'get_multivalue_separator') ) {
					$value = $fto->get_multivalue_separator();
				}
				
			}
		}
		return apply_filters('tainacan-item-metadata-get-multivalue-separator', $value, $this);
	}

	/**
	 * Plain text placed between values of a multivalued metadatum.
	 *
	 * Read from get_multivalue_separator() with the tags removed, so a filter
	 * that still returns the span keeps reaching exports and other strings.
	 * Nothing left after that falls back to " | ", and the values are never
	 * joined with an empty string. The text filter can then replace it, and
	 * its return is kept as given: exporters set their own delimiter there.
	 * List or inline is a display choice and does not change this text.
	 *
	 * @return string
	 */
	public function get_multivalue_separator_as_string() {
		$value = $this->get_multivalue_separator();
		// wp_strip_all_tags() trims, and the spaces in " | " belong to the separator.
		// A character that is not whitespace is added on each side and removed after the trim.
		$value = is_string( $value ) ? substr( wp_strip_all_tags( 'X' . $value . 'X' ), 1, -1 ) : '';
		if ( '' === trim( $value ) ) {
			$value = ' | ';
		}

		/**
		 * Filters the plain text placed between values of a multivalued metadatum.
		 *
		 * @param string                $value Plain separator.
		 * @param Item_Metadata_Entity $this  The item metadatum.
		 */
		return apply_filters( 'tainacan-item-metadata-get-multivalue-separator-as-string', $value, $this );
	}

	/**
	 * Get the value as a HTML string, with markup and links
	 * @return string
	 */
	public function get_value_as_html() {
		$metadatum = $this->get_metadatum();
		
		if (is_object($metadatum)) {
			$fto = $metadatum->get_metadata_type_object();
			if (is_object($fto)) {
				if ( method_exists($fto, 'get_value_as_html') ) {
					return $fto->get_value_as_html($this);
				}
			}
		}
		
		$value = $this->get_value();

		if ($value === false)
			return '';
		
		$return = '';
		
		if ( $this->is_multiple() ) {
			$html_formatting = $metadatum->get_html_formatting();
			if ( $html_formatting === 'list' ) {
				$total = count( $value );
				if ( $total === 1 ) {
					$return .= ( (string) reset( $value ) );
				} elseif ( $total > 1 ) {
					$return .= '<ul>';
					foreach ( $value as $v ) {
						$return .= '<li>' . ( (string) $v ) . '</li>';
					}
					$return .= '</ul>';
				}
			} else {
				$total = sizeof($value);
				$count = 0;
				$prefix = $this->get_multivalue_prefix();
				$suffix = $this->get_multivalue_suffix();
				$separator = $this->get_multivalue_separator();
				foreach ( $value as $v ) {
					$return .= $prefix;
					$return .= (string) $v;
					$return .= $suffix;
					$count++;
					if ( $count < $total ) {
						$return .= $separator;
					}
				}
			}
		} else {
			$return = (string) $value;
		}

		return 
			/**
			 * Filter the item metadatum value as HTML
			 * 
			 * @param string $return the item metadatum value HTML string 
			 * @param Item_Metadata_Entity $this the item metadatum entity
			 * 
			 * @return string the item metadatum value HTML string 
			 */
			apply_filters( 'tainacan-item-metadata-get-value-as-html', $return, $this );
	}

	/**
	 * Get the value as a plain text string
	 * @return string
	 */
	public function get_value_as_string() {
		$metadatum = $this->get_metadatum();
		if (is_object($metadatum)) {
			$fto = $metadatum->get_metadata_type_object();
			if (is_object($fto)) {
				if ( method_exists($fto, 'get_value_as_string') ) {
					return $fto->get_value_as_string($this);
				}
			}
		}

		$value = $this->get_value();
		if ( $value === false || $value === null ) {
			$return = '';
		} elseif ( $this->is_multiple() ) {
			$parts = [];
			foreach ( (array) $value as $part ) {
				$parts[] = $this->plain_scalar( $part );
			}
			$return = implode( $this->get_multivalue_separator_as_string(), $parts );
		} else {
			$return = $this->plain_scalar( $value );
		}

		return 
			/**
			 * Filter the item metadatum value as string
			 * 
			 * @param string $return the item metadatum value string 
			 * @param Item_Metadata_Entity $this the item metadatum entity
			 * 
			 * @return string the item metadatum value string 
			 */
			apply_filters( 'tainacan-item-metadata-get-value-as-string', $return, $this );
	}

	/**
	 * Plain text for one stored value that has no type-specific string renderer.
	 *
	 * Paragraphs, line breaks and list items become lines. One paragraph stays
	 * one line, and adjacent blocks are separated by a single newline. Text
	 * without tags is returned as stored. Other markup is reduced to its text.
	 *
	 * @param mixed $value Stored value.
	 * @return string
	 */
	private function plain_scalar( $value ) {
		if ( is_array( $value ) || is_object( $value ) ) {
			return '';
		}
		$text = (string) $value;
		if ( strpos( $text, '<' ) === false ) {
			return $text;
		}
		$block = '/<br\b[^>]*>|<\/(?:p|div|h[1-6]|li|tr|blockquote|pre|section|article)>/i';
		$has_block = preg_match( $block, $text ) === 1;

		$text = preg_replace( '/<br\b[^>]*>/i', "\n", $text );
		$text = preg_replace( '/<\/(?:p|div|h[1-6]|li|tr|blockquote|pre|section|article)>/i', "\n", $text );
		$text = wp_strip_all_tags( $text );

		if ( ! $has_block ) {
			return $text;
		}

		$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
		$lines = array();
		foreach ( preg_split( "/\n/", $text ) as $line ) {
			$line = trim( $line );
			if ( $line !== '' ) {
				$lines[] = $line;
			}
		}
		return implode( "\n", $lines );
	}
	
	/**
	 * Get value as an array
	 * @return [type] [description]
	 */
	public function get_value_as_array() {
		$value = $this->get_value();
		$primitive_type = $this->get_metadatum()->get_metadata_type_object()->get_primitive_type();
		$return = [];

		if ($this->is_multiple()) {
			foreach ($value as $v) {
				if( is_array($v) ) {
					$options = $this->get_metadatum()->get_metadata_type_object()->get_options();
					$order = $options['children_order'];
					$compounds = [];
					$compounds_not_ordinate = [];
					foreach ($v as $metadatum_id => $itemMetadata) {
						if ( $itemMetadata instanceof Item_Metadata_Entity ) {
							$index = array_search( $metadatum_id, array_column( $order, 'id' ) );
							if ( $index !== false ) {
								$compounds[$index] = array_merge( ['metadatum_id' => $metadatum_id], $itemMetadata->_toArray() );
							} else {
								$compounds_not_ordinate[] = array_merge( ['metadatum_id' => $metadatum_id], $itemMetadata->_toArray() );
							}
						}
					}
					ksort( $compounds );
					$return[] = array_merge($compounds, $compounds_not_ordinate);
				} else if ( $v instanceof Term || $v instanceof Item_Metadata_Entity ) {
					$return[] = $v->_toArray();
				} else {
					$return[] = $v;
				}
			}
		} else {
			if ($primitive_type === 'compound') {
				$compounds = [];
				$compounds_not_ordinate = [];
				$options = $this->get_metadatum()->get_metadata_type_object()->get_options();
				$order = $options['children_order'];

				//dealing with categories
				if( isset( $options['children_objects'] ) ) {
					foreach ( $options['children_objects'] as $child ) {
						$metadata = new Metadatum( $child['id'] );
						$itemMetadata = new self( $this->get_item(), $metadata );
						$child_primitive_type = $metadata->get_metadata_type_object()->get_primitive_type();
						if ( $itemMetadata instanceof Item_Metadata_Entity && $child_primitive_type === 'term' ) {
							$compounds[] = array_merge( ['metadatum_id' => $child['id']], $itemMetadata->_toArray() );
						}
					}
				}

				if( is_array($value) ) {
					foreach ($value as $itemMetadata) {
						$child_primitive_type = $itemMetadata->get_metadatum()->get_metadata_type_object()->get_primitive_type();
						if ( $itemMetadata instanceof Item_Metadata_Entity && $child_primitive_type !== 'term' ) {
							$metadatum_id = $itemMetadata->get_metadatum()->get_id();
							$index = array_search( $metadatum_id, array_column( $order, 'id' ) );
							if ( $index !== false ) {
								$compounds[$index] = array_merge( ['metadatum_id' => $metadatum_id], $itemMetadata->_toArray() );
							} else {
								$compounds_not_ordinate[] = array_merge( ['metadatum_id' => $metadatum_id], $itemMetadata->_toArray() );
							}
						}
					}
				}
				ksort( $compounds );
				$return = array_merge($compounds, $compounds_not_ordinate);
			} else if ( $value instanceof Term || $value instanceof Item_Metadata_Entity ) {
				$return = $value->_toArray();
			} else {
				$return = $value;
			}
		}

		return $return;
	}
	
	/**
	 * Convert the object to an Array
	 *
	 * @param bool $formatted_values Whether to add or not values formatted as html and string to the response
	 * @param bool $cascade Whether to add or not Item and Metadatum Entities as arrays to the response
	 * 
	 * @return array the representation of this object as an array
	 */
	public function _toArray( $formatted_values = true, $cascade = false ){
		$as_array = [];
		
		$as_array['value'] = $this->get_value_as_array();
		$as_array['parent_meta_id'] = $this->get_parent_meta_id();
		if ( $formatted_values ) {
			$as_array['value_as_html'] = $this->get_value_as_html();
			$as_array['value_as_string'] = $this->get_value_as_string();

			if($this->get_metadatum()->get_metadata_type_object()->get_primitive_type() === 'date'){
				$as_array['date_i18n'] = $this->get_date_i18n($this->get_value_as_string());
			}
		}
		
		if ( $cascade ) {
			$as_array['item']  = $this->get_item()->_toArray();
			$as_array['metadatum'] = $this->get_metadatum()->_toArray();
		}
		

		return apply_filters('tainacan-item-metadata-to-array', $as_array, $this);
	}
	
	/**
	 * Define the item
	 *
	 * @param Item|null $item
	 * @return void
	 */
	function set_item(?Item $item = null) {
		$this->item = $item;
	}
	
	/**
	 * Define the metadatum value
	 *
	 * @param [integer | string] $value
	 * @return void
	 */
	function set_value($value) {
		$this->value = $value;
	}
	
	/**
	 * Define the metadatum
	 *
	 * @param Metadatum|null $metadatum
	 * @return void
	 */
	function set_metadatum(?Metadatum $metadatum = null) {
		$this->metadatum = $metadatum;
	}
	
	/**
	 * Set the specific meta ID for this metadata.
	 *
	 * When this value is set, get_value() will use it to fetch the value from 
	 * the post_meta table, instead of considering the item and metadatum IDs
	 * 
	 * @param int $meta_id the ID of a specifica post_meta row
	 */
	function set_meta_id($meta_id) {
		if ( ! is_int( $meta_id ) || $meta_id <= 0 ) {
			return false;
		}
		$item = $this->get_item();
		$metadatum = $this->get_metadatum();
		if ( ! $item || ! $metadatum ) {
			return false;
		}
		$owned = \Tainacan\Repositories\Item_Metadata::get_instance()->get_item_post_meta(
			$meta_id,
			$item->get_id(),
			$metadatum->get_id()
		);
		if ( ! $owned ) {
			return false;
		}
		$this->meta_id = (int) $owned->meta_id;
		return true;
	}
	
	/**
	 * Set parent_meta_id. Used when a item_metadata is inside a compound Metadatum 
	 *
	 * When you have a multiple compound metadatum, this indicates of which instace of the value this item_metadata is attached to
	 * 
	 * @param [type] $parent_meta_id [description]
	 */
	function set_parent_meta_id($parent_meta_id) {
		if ( ! is_int( $parent_meta_id ) || $parent_meta_id <= 0 ) {
			return false;
		}
		$item = $this->get_item();
		$metadatum = $this->get_metadatum();
		if ( ! $item || ! $metadatum ) {
			return false;
		}
		$meta_key = \Tainacan\Repositories\Item_Metadata::get_instance()->get_compound_parent_meta_key( $metadatum );
		if ( null === $meta_key ) {
			return false;
		}
		$owned = \Tainacan\Repositories\Item_Metadata::get_instance()->get_item_post_meta(
			$parent_meta_id,
			$item->get_id(),
			$meta_key
		);
		if ( ! $owned ) {
			return false;
		}
		$this->parent_meta_id = (int) $owned->meta_id;
		return true;
	}
	
	/**
	 * Return the item
	 *
	 * @return Item
	 */
	function get_item() {
		return $this->item;
	}
	
	/**
	 * Return the metadatum
	 *
	 * @return Metadatum
	 */
	function get_metadatum() {
		return $this->metadatum;
	}
	
	/**
	 * Return the meta_id
	 *
	 * @return Metadatum
	 */
	function get_meta_id() {
		return isset($this->meta_id) ? $this->meta_id : null;
	}
	
	/**
	 * Return the meta_id
	 *
	 * @return Metadatum
	 */
	function get_parent_meta_id() {
		return isset($this->parent_meta_id) ? $this->parent_meta_id : 0;
	}
	
	/**
	 * Return the metadatum value
	 *
	 * @return string|integer|Array
	 */
	function get_value() {
		if (isset($this->value))
			return $this->value;
		
		$Tainacan_Item_Metadata = \Tainacan\Repositories\Item_Metadata::get_instance();
		return $Tainacan_Item_Metadata->get_value($this);
	}
	
	/**
	 * Check whether the item has a value stored in the database or not
	 *
	 * @return bool
	 */
	function has_value() {
		if (isset($this->has_value))
			return $this->has_value;
		
		$value = $this->get_value();
		$this->has_value = (is_array($value)) ? !empty(array_filter($value)) : (is_numeric($value) || !empty($value));
		return $this->has_value;
	}

	/**
	 * Whether the stored values satisfy one conditional-section rule.
	 *
	 * A hierarchical taxonomy term matches a rule term when it is that term or
	 * a descendant of it. Other metadata match the stored value exactly.
	 *
	 * @param array $rule_values Values configured on the section for this metadatum.
	 * @return bool
	 */
	function matches_conditional_values( $rule_values ) {
		$rule_values   = (array) $rule_values;
		$stored_values = $this->get_value();

		if ( $stored_values instanceof Term ) {
			$stored_values = [ $stored_values->get_id() ];
		} elseif ( is_array( $stored_values ) ) {
			$stored_values = array_map( function( $value ) {
				return $value instanceof Term ? $value->get_id() : $value;
			}, $stored_values );
		} elseif ( $stored_values === null || $stored_values === false || $stored_values === '' ) {
			$stored_values = [];
		} else {
			$stored_values = [ $stored_values ];
		}

		$metadatum_type = $this->get_metadatum()->get_metadata_type_object();

		if ( ! $metadatum_type || $metadatum_type->get_primitive_type() != 'term' ) {
			return (bool) array_intersect( $stored_values, $rule_values );
		}

		$taxonomy_id = $metadatum_type->get_option( 'taxonomy_id' );
		if ( ! is_numeric( $taxonomy_id ) ) {
			return (bool) array_intersect( $stored_values, $rule_values );
		}

		$taxonomy_slug = \Tainacan\Repositories\Taxonomies::get_instance()->get_db_identifier_by_id( (int) $taxonomy_id );
		if ( ! is_taxonomy_hierarchical( $taxonomy_slug ) ) {
			return (bool) array_intersect( $stored_values, $rule_values );
		}

		$rules = array_map( 'intval', $rule_values );
		foreach ( $stored_values as $stored_id ) {
			$stored_id = (int) $stored_id;
			if ( $stored_id <= 0 ) {
				continue;
			}
			if ( in_array( $stored_id, $rules, true ) ) {
				return true;
			}
			if ( array_intersect( get_ancestors( $stored_id, $taxonomy_slug, 'taxonomy' ), $rules ) ) {
				return true;
			}
		}

		return false;
	}
	
	/**
	 * Return true if metadatum is multiple, else return false
	 *
	 * @return boolean
	 */
	function is_multiple() {
		return $this->get_metadatum()->is_multiple();
	}
	
	/**
	 * Return true if metadatum is key
	 *
	 * @return boolean
	 */
	function is_collection_key() {
		return $this->get_metadatum()->is_collection_key();
	}
	
	/**
	 * Return true if metadatum is required
	 *
	 * @return boolean
	 */
	function is_required() {
		return $this->get_metadatum()->is_required();
	}
	
	/**
	 * Returns whether metadata value is valid
	 *
	 * @return boolean
	 */
	function validate() {
		$value = $this->get_value();
		$metadatum = $this->get_metadatum();
		$item = $this->get_item();

		if (!isset($metadatum)) {
			$this->add_error('not_found', ['metadatum not found'] );
			return false;
		}

		if (empty($value) && $value !== '0' && $value !== 0) {
			if ($this->is_required()) {
				$validation_statuses = ['publish', 'future', 'private', 'pending'];
				if (in_array($item->get_status(), apply_filters( 'tainacan-status-require-validation', $validation_statuses) )) {
					// translators: %s = metadatum name. ex: Title is required
					$this->add_error( 'required', sprintf( __('%s is required', 'tainacan'), $metadatum->get_name() ) );
					return false;
				} else {
					return $this->set_as_valid();
				}
			} else {
				return $this->set_as_valid();
			}
		}

		$classMetadatumType = $metadatum->get_metadata_type_object();
		if (is_object($classMetadatumType)) {
			if( method_exists ( $classMetadatumType , 'validate' ) ){
				if( ! $classMetadatumType->validate( $this ) ) {
					$this->add_error('metadata_type_error', $classMetadatumType->get_errors() );
					return false;
				}
			}
		}

		$is_term = is_object( $classMetadatumType ) && $classMetadatumType->get_primitive_type() == 'term';
		$taxonomy_slug = null;
		if ( $is_term ) {
			$taxonomy_id = $classMetadatumType->get_option( 'taxonomy_id' );
			if ( is_numeric( $taxonomy_id ) ) {
				$taxonomy_slug = \Tainacan\Repositories\Taxonomies::get_instance()->get_db_identifier_by_id( (int) $taxonomy_id );
			}
		}

		if ($this->is_multiple()) {
			if (is_array($value)) {
				$cardinality = $metadatum->get_cardinality();
				if ( !empty($cardinality) && $cardinality > 1 && count($value) > $cardinality ) {
					/* translators: %1$s is the metadatum name, %2$s is the maximum number of values allowed */
					$this->add_error( 'invalid', sprintf( __('Metadatum %1$s is set to accept a maximum of %2$s values.', 'tainacan'), $metadatum->get_name(), $cardinality ) );
					return false;
				}
				// if its required, at least one must be filled
				$one_filled = false;
				$valid = true;
				$dupe_array = array();
				foreach($value as $val) {
					if (!empty($val))
						$one_filled = true;

					if ($this->is_collection_key()) {
						$term_id = ( $is_term && $taxonomy_slug ) ? $this->resolve_term_id( $val, $taxonomy_slug ) : null;
						$val_key = $term_id ?? ( ( $val instanceof \Tainacan\Entities\Entity ) ? $val->get_id() : $val );

						if ( !isset($dupe_array[$val_key]) ) {
							$dupe_array[$val_key] = 1;
						} else
						if (++$dupe_array[$val_key] > 1) {
							/* translators: %s is the metadatum name */
							$this->add_error( 'key_exists', sprintf( __('%s is a collection key and there is another item with the same value', 'tainacan'), $metadatum->get_name() ) );
							return false;
						}

						$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
						if ( $is_term && $taxonomy_slug ) {
							$test = $term_id ? $Tainacan_Items->fetch([
								'tax_query' => [
									[
										'taxonomy'         => $taxonomy_slug,
										'terms'            => $term_id,
										'include_children' => false
									]
								],
								'post__not_in' => [$item->get_id()]
							], $item->get_collection()) : null;
						} else {
							$test = $Tainacan_Items->fetch([
								'meta_query' => [
									[
										'key'   => $this->metadatum->get_id(),
										'value' => $val_key
									]
								],
								'post__not_in' => [$item->get_id()]
							], $item->get_collection());
						}

						if ($test && $test->have_posts()) {	
							/* translators: %s is the metadatum name */
							$this->add_error( 'key_exists', sprintf( __('%s is a collection key and there is another item with the same value', 'tainacan'), $metadatum->get_name() ) );
							return false;
						}
					}
				}

				if ($this->is_required() && !$one_filled) {
					// translators: %s = metadatum name. ex: Title is required
					$this->add_error( 'required', sprintf( __('%s is required', 'tainacan'), $metadatum->get_name() ) );
					return false;
				}

				if (!$valid) {
					// translators: %s = metadatum name. ex: Title is invalid
					$this->add_error( 'invalid', sprintf( __('%s is invalid', 'tainacan'), $metadatum->get_name() ) );
					return false;
				}

				$this->set_as_valid();
				return true;
			} else {
				// translators: %s = metadatum name. ex: Title is invalid
				$this->add_error( 'invalid', sprintf( __('%s is invalid', 'tainacan'), $metadatum->get_name() ) );
				return false;
			}
		} else {

			if( is_array($value) ){
				// translators: %s = metadatum name. ex: Title accepts only one single value and not a list of values
				$this->add_error( 'not_multiple', sprintf( __('%s accepts only one single value and not a list of values', 'tainacan'), $metadatum->get_name() ) );
				return false;
			}
			
			if ($this->is_collection_key()) {
				$term_id = ( $is_term && $taxonomy_slug ) ? $this->resolve_term_id( $value, $taxonomy_slug ) : null;
				$value_key = $term_id ?? ( ( $value instanceof \Tainacan\Entities\Entity ) ? $value->get_id() : $value );
				$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
				if($metadatum->get_parent()) {
					$patent_metadatum = \tainacan_metadata()->fetch( $metadatum->get_parent(), 'OBJECT' );
					if($patent_metadatum->is_multiple()) {
						global $wpdb;
						$test = get_post_meta( $item->get_id(), $this->metadatum->get_id(), true);
						$rows = $wpdb->get_results(
							$wpdb->prepare( "SELECT * FROM $wpdb->postmeta WHERE post_id = %d AND meta_key = %s AND meta_value = %s AND meta_id <> %d",
							$item->get_id(), $this->metadatum->get_id(), $value_key, $this->get_meta_id()),
						ARRAY_A );
						if ( is_array( $rows ) &&  count($rows) > 0 ) {
							if( !$this->get_meta_id() ) {
								$current_meta_value = array_column($rows, "meta_value");
								if ( count($current_meta_value) !== count(array_unique($current_meta_value)) ) {
									// translators: %s = metadatum name. ex: Register ID is a collection key and there is another item with the same value
									$this->add_error( 'key_exists', sprintf( __('%s is a collection key and there is another item with the same value', 'tainacan'), $metadatum->get_name() ) );
									return false;
								}
							} else {
								// translators: %s = metadatum name. ex: Register ID is a collection key and there is another item with the same value
								$this->add_error( 'key_exists', sprintf( __('%s is a collection key and there is another item with the same value', 'tainacan'), $metadatum->get_name() ) );
								return false;
							}
						}
					}
				}
				if ( $is_term && $taxonomy_slug ) {
					$test = $term_id ? $Tainacan_Items->fetch([
						'tax_query' => [
							[
								'taxonomy'         => $taxonomy_slug,
								'terms'            => $term_id,
								'include_children' => false
							]
						],
						'post__not_in' => [$item->get_id()]
					], $item->get_collection()) : null;
				} else {
					$test = $Tainacan_Items->fetch([
						'meta_query' => [
							[
								'key'   => $this->metadatum->get_id(),
								'value' => $value_key
							],
						],
						'post__not_in' => [$item->get_id()]
					], $item->get_collection());
				}

				if ($test && $test->have_posts()) {
					// translators: %s = metadatum name. ex: Register ID is a collection key and there is another item with the same value
					$this->add_error( 'key_exists', sprintf( __('%s is a collection key and there is another item with the same value', 'tainacan'), $metadatum->get_name() ) );
					return false;
				}
			}

			$this->set_as_valid();
			return true;
		}
	}

	/**
	 * Resolves a term value to its term ID the same way save_terms_metadatum_value() does.
	 *
	 * @param mixed  $term_value    A Term entity, term ID, or term name.
	 * @param string $taxonomy_slug The taxonomy database identifier.
	 * @return int|null The term ID if the term exists, or null otherwise.
	 */
	private function resolve_term_id( $term_value, $taxonomy_slug ) {
		if ( $term_value instanceof Term ) {
			return $term_value->get_id();
		}

		$exists = \Tainacan\Repositories\Terms::get_instance()->term_exists( $term_value, $taxonomy_slug, null, true );
		if ( ! $exists && is_numeric( $term_value ) ) {
			$exists = \Tainacan\Repositories\Terms::get_instance()->term_exists( (int) $term_value, $taxonomy_slug, null, true );
		}

		return ( $exists && isset( $exists->term_id ) ) ? (int) $exists->term_id : null;
	}
}