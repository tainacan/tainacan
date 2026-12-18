<?php

namespace Tainacan\Metadata_Types;

use Tainacan\Entities\Metadatum;
use Tainacan\Entities\Item_Metadata_Entity;
use Tainacan\Repositories\Metadata;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * Class TainacanMetadatumType
 */
class Taxonomy extends Metadata_Type {

	function __construct(){
		// call metadatum type constructor
		parent::__construct();
		$this->set_primitive_type('term');
		$this->set_repository( \Tainacan\Repositories\Terms::get_instance() );
		
		$this->set_default_options([
			'allow_new_terms' => 'no',
			'link_filtered_by_current_collection' => 'no',
			'link_filtered_by_collections' => [],
			'input_type' => 'tainacan-taxonomy-radio',
			'hide_hierarchy_path' => 'no',
			'do_not_dispaly_term_as_link' => 'no',
		]);

		$this->set_form_component('tainacan-form-taxonomy');
		$this->set_component('tainacan-taxonomy');
		$this->set_name( __('Taxonomy', 'tainacan') );
		$this->set_description( __('A metadatum to use a taxonomy in this collection', 'tainacan') );
		$this->set_sortable( false );
		$this->set_manage_multiple_input( true );
		$this->set_preview_template('
			<div>
				<div>
					<p class="has-text-dark" style="font-size: 0.75em;">'. __('Selected terms', 'tainacan') . ': </p>
					<div class="field selected-tags is-grouped-multiline is-grouped">
						<div>
							<div class="tags has-addons">
								<span class="tag is-small"><span>'. __('Term', 'tainacan') . ' 2</span></span>
								<a class="tag is-delete is-small"></a>
							</div>
						</div>
						<div>
							<div class="tags has-addons">
								<span class="tag is-small"><span>'. __('Term', 'tainacan') . ' 3</span></span>
								<a class="tag is-delete is-small"></a>
							</div>
						</div>
					</div>
					<div>
						<label class="b-checkbox checkbox" border="" style="padding-left: 8px;">
							<input type="checkbox" value="option1">
							<span class="check"></span>
							<span class="control-label">'. __('Term', 'tainacan') . ' 1</span>
						</label>
						<br>
					</div>
					<div>
						<label class="b-checkbox checkbox" border="" style="padding-left: 8px;">
							<input type="checkbox" checked value="option2">
							<span class="check"></span>
							<span class="control-label">'. __('Term', 'tainacan') . ' 2</span>
						</label>
					</div>
					<div>
						<label class="b-checkbox checkbox" border="" style="padding-left: 8px;">
							<input type="checkbox" checked value="option3">
							<span class="check"></span>
							<span class="control-label">'. __('Term', 'tainacan') . ' 3</span>
						</label>
					</div>
				</div>
				<a class="add-new-term">'. __('View all', 'tainacan') . '</a>
			</div>
		');

	}

	/**
	 * @inheritdoc
		*/
	public function get_form_labels(){
		return [
			'taxonomy_id' => [
				'title' => __( 'Related Taxonomy', 'tainacan' ),
				'description' => __( 'Select the taxonomy to fetch terms', 'tainacan' ),
			],
			'input_type' => [
				'title' => __( 'Input type', 'tainacan' ),
				'description' => __( 'The html type of the terms list ', 'tainacan' ),
			],
			'visible_options_list' => [
				'title' => __( 'Always visible options list', 'tainacan' ),
				'description' => __( 'Check this option if you are displaying a checkbox or radio input type and wish the options list to always be visible.', 'tainacan' ),
			],
			'allow_new_terms' => [
				'title' => __( 'Allow new terms', 'tainacan' ),
				'description' => __( 'Allows to create new terms directly on the item form.', 'tainacan' ),
			],
			'link_filtered_by_current_collection' => [
				'title' => __( 'Link filtered by current collection', 'tainacan' ),
				'description' => __( 'Links to term items list filtered by the collection of the current item instead of a repository level term items page.', 'tainacan' ),
			],
			'link_filtered_by_collections' => [
				'title' => __( 'Link filtered by collections', 'tainacan' ),
				'description' => __( 'Links to term items list filtered by certain collections instead of repository level term items page.', 'tainacan' ),
			],
			'hide_hierarchy_path' => [
				'title' => __( 'Hide hierarchy path', 'tainacan' ),
				'description' => __( 'Inline: display only the current term (no "Parent > Term" path). List: show a flat list of selected terms only, without nesting or ancestor terms.', 'tainacan' ),
			],
			'do_not_dispaly_term_as_link' => [
				'title' => __( 'Do not display term as link', 'tainacan' ),
				'description' => __( 'Do not show terms page link in the term name.', 'tainacan' ),
			]
		];
	}

	/**
     * Gets print-ready version of the options list in html
     *
     * Checks if at least one option exists, otherwise return an empty string
     * 
     * @return string An html content with labels and values for the options or an empty string
     */
    public function get_options_as_html() {
        $options_as_html = '';
        $options = $this->get_options();
		
        if ( count($options) > 0 ) {

			// Remove this option as it doesn't matter if using a taginput
			if ( isset($options['visible_options_list']) && isset($options['input_type']) && $options['input_type'] == 'tainacan-taxonomy-tag-input' )
				unset($options['visible_options_list']);

			$form_labels = $this->get_form_labels();
			
			foreach($options as $option_label => $option_value) {

				if ( $option_value != '' && $option_label != 'taxonomy' ) {
					$options_as_html .= '<div class="field"><div class="label">' . ( isset($form_labels[$option_label]) && isset($form_labels[$option_label]['title']) ? $form_labels[$option_label]['title'] : $option_label ) .'</div>';
					
					$readable_option_value = '';

					switch($option_label) {
						
						case 'taxonomy_id':
							$taxonomy = \tainacan_taxonomies()->fetch( (int) $option_value );
							if ( $taxonomy instanceof \Tainacan\Entities\Taxonomy )
								$readable_option_value = $taxonomy->get_name();
							else
								$readable_option_value = $option_value;
						break;

						case 'input_type':
								if ($option_value == 'tainacan-taxonomy-radio')
									$readable_option_value = __('Radio', 'tainacan');
								else if ($option_value == 'tainacan-taxonomy-checkbox')
									$readable_option_value = __('Checkbox', 'tainacan');
								else if ($option_value == 'tainacan-taxonomy-tag-input')
									$readable_option_value = __('Taginput', 'tainacan');
								else
									$readable_option_value = $option_value;
						break;

						case 'visible_options_list':
							if ($option_value == 1)
								$readable_option_value = __('Yes', 'tainacan');
							else if ($option_value == 0)
								$readable_option_value = __('No', 'tainacan');
							else
								$readable_option_value = $option_value;
						break;

						case 'allow_new_terms':
						case 'do_not_dispaly_term_as_link':
						case 'link_filtered_by_current_collection':
							if ($option_value == 'yes')
								$readable_option_value = __('Yes', 'tainacan');
							else if ($option_value == 'no')
								$readable_option_value = __('No', 'tainacan');
							else
								$readable_option_value = $option_value;
						break;

						case 'link_filtered_by_collections':
							if (count($option_value) > 0) {
								$collections = \tainacan_collections()->fetch( [ 'post__in' => $option_value ], 'OBJECT' );
								
								if ( is_array($collections) ) {
									
									$collection_names = '';
									for ($i = 0; $i < count($collections); $i++) {
										$collection_names .= $collections[$i]->get_name();
										if ($i < count($collections) - 1)
											$collection_names .= ', ';
									}

									$readable_option_value = $collection_names;
								}
								else
									$readable_option_value = $option_value;
							} else
								$readable_option_value = __( 'None', 'tainacan' );
						break;

						case 'hide_hierarchy_path':
							if ($option_value == 'yes')
								$readable_option_value = __('Yes', 'tainacan');
							else if ($option_value == 'no')
								$readable_option_value = __('No', 'tainacan');
							else
								$readable_option_value = $option_value;
						break;

						default:
							$readable_option_value = $option_value;
					}
					$options_as_html .= '<div class="value">' . $readable_option_value . '</div></div>';
				}
            }
        }
        return $options_as_html;
    }

	public function validate_options( Metadatum $metadatum) {

		if ( !in_array($metadatum->get_status(), apply_filters('tainacan-status-require-validation', ['publish','future','private'])) )
			return true;

		if (empty($this->get_option('taxonomy_id')))
			return ['taxonomy_id' => __('Please select a taxonomy', 'tainacan')];

		$options = $metadatum->get_metadata_type_options();
		if ( !$metadatum->is_multiple() && $this->get_option('input_type') !== 'tainacan-taxonomy-radio' ) {
			return ['input_type' => __('A taxonomy metadata that does not accept multiple values should use a radio type input', 'tainacan')];
		}

		$Tainacan_Metadata = Metadata::get_instance();

		// Check taxonomy visibility
		$status = get_post_status( $this->get_option('taxonomy_id') );
		$post_status_obj = get_post_status_object($status);
		if ( ! $post_status_obj->public ) {
			$meta_status_obj = get_post_status_object($metadatum->get_status());
			if ( $meta_status_obj->public ) {
				return ['taxonomy_id' => __('This metadatum cannot be public because chosen taxonomy is not.', 'tainacan')];
			}
		}

		if ( $this->get_option('allow_new_terms') == 'yes' ) {
			$taxonomy = \tainacan_taxonomies()->fetch( (int) $this->get_option('taxonomy_id') );
			if ( $taxonomy instanceof \Tainacan\Entities\Taxonomy ) {
				if ( $taxonomy->get_allow_insert() != 'yes' ) {
					return ['allow_new_terms' => __('This metadatum cannot allow new terms to be created because the chosen taxonomy does not allow it.', 'tainacan')];
				}
			}
		}

		$collections = $metadatum->get_collection_id() == 'default' ? [] : [$metadatum->get_collection_id(), 'default'];
		$taxonomy_metadata = $Tainacan_Metadata->fetch([
			'collection_id' => $collections,
			'metadata_type' => 'Tainacan\\Metadata_Types\\Taxonomy'
		], 'OBJECT');

		$taxonomy_metadata = array_map(function ($metadatum_map) {
			$fto = $metadatum_map->get_metadata_type_object();
			return [ $metadatum_map->get_id() => $fto->get_option('taxonomy_id') ];
		}, $taxonomy_metadata);

		if( is_array( $taxonomy_metadata ) ){
			foreach ($taxonomy_metadata as $metadatum_id => $taxonomy_metadatum) {
				if ( is_array( $taxonomy_metadatum ) && key($taxonomy_metadatum) != $metadatum->get_id()
					&& in_array($this->get_option('taxonomy_id'), $taxonomy_metadatum)) {
					return ['taxonomy_id' => __('You cannot have 2 taxonomy metadata using the same taxonomy in a collection or repository level.', 'tainacan')];
				}
			}
		}
		
		// Leftover collection parent/child. Unsupported, kept for old child collections.
		$collection_ancestors = get_post_ancestors( $metadatum->get_collection_id() );
		$descendants = $this->get_collection_children( $metadatum->get_collection_id() );
		$collections_id = array_merge($collection_ancestors, $descendants);
		if (!empty($collections_id)) {
			$taxonomy_metadata = $Tainacan_Metadata->fetch([
				'collection_id' =>  $collections_id,
				'metadata_type' => 'Tainacan\\Metadata_Types\\Taxonomy'
			], 'OBJECT');
	
			$taxonomy_metadata = array_map(function ($metadatum_map) {
				$fto = $metadatum_map->get_metadata_type_object();
				return [ $metadatum_map->get_id() => $fto->get_option('taxonomy_id') ];
			}, $taxonomy_metadata);
	
			if( is_array( $taxonomy_metadata ) ){
				foreach ($taxonomy_metadata as $metadatum_id => $taxonomy_metadatum) {
					if ( is_array( $taxonomy_metadatum ) && key($taxonomy_metadatum) != $metadatum->get_id()
						&& in_array($this->get_option('taxonomy_id'), $taxonomy_metadatum)) {
						return ['taxonomy_id' => __('You cannot have 2 taxonomy metadata using the same taxonomy in a ancestors or descendants collection.', 'tainacan')];
					}
				}
			}
		}

		return true;

	}

	/**
	 * Validate item based on metadatum type taxonomies options
	 *
	 * @param Item_Metadata_Entity $item_metadata
	 *
	 * @return bool Valid or not
	 */
	public function validate( Item_Metadata_Entity $item_metadata) {

		$item = $item_metadata->get_item();

		// if ( !in_array($item->get_status(), apply_filters('tainacan-status-require-validation', ['publish','future','pending','private'])) )
		// 	return true;

		$valid = true;

		if ('no' === $this->get_option('allow_new_terms') || false === $this->get_option('allow_new_terms')) { //support legacy bug when it was saved as false
			$terms = $item_metadata->get_value();

			if (false === $terms)
				return true;

			if (!is_array($terms))
				$terms = array($terms);

			foreach ($terms as $term) {
				if (is_object($term) && $term instanceof \Tainacan\Entities\Term) {
					$term = $term->get_id();
				}

				// TODO term_exists is not fully reliable. Use $terms_repository->term_exists. see issue #159
				if (!term_exists($term)) {
					$valid = false;
					$this->add_error(__('term not found.', 'tainacan'));
					break;
				}
			}

		}

		return $valid;
	}
	
	/**
	 * Return the value of an Item_Metadata_Entity using a metadatum of this metadatum type as an html string
	 * 
	 * @param Item_Metadata_Entity $item_metadata
	 * @return string The HTML representation of the value, containing one or multiple terms, separated by comma, linked to term page
	 */
	public function get_value_as_html(Item_Metadata_Entity $item_metadata) {
		$value = $item_metadata->get_value();
		
		$return = '';

		if ( isset($value) ) {

			if ( $item_metadata->is_multiple() ) {
				$html_formatting = $item_metadata->get_metadatum()->get_html_formatting();
				if ( $html_formatting === 'list' ) {
					$terms_repo = \Tainacan\Repositories\Terms::get_instance();
					$taxonomy_id = $this->get_option('taxonomy_id');
					$resolved_terms = [];
					foreach ( $value as $term ) {
						if ( is_integer($term) ) {
							$term = $terms_repo->fetch($term, $taxonomy_id);
						}
						if ( $term instanceof \Tainacan\Entities\Term ) {
							$resolved_terms[] = $term;
						}
					}
					if ( count( $resolved_terms ) === 1 ) {
						$return .= $this->get_term_hierarchy_html($resolved_terms[0], $item_metadata->get_item());
					} elseif ( count( $resolved_terms ) > 1 ) {
						if ( $this->get_option('hide_hierarchy_path') === 'yes' ) {
							$return .= $this->render_terms_flat_list($resolved_terms, $item_metadata->get_item());
						} else {
							$return .= $this->render_terms_hierarchy_tree($resolved_terms, $item_metadata->get_item());
						}
					}
				} else {
					$count = 1;
					$total = sizeof($value);
					$prefix = $item_metadata->get_multivalue_prefix();
					$suffix = $item_metadata->get_multivalue_suffix();
					$separator = $item_metadata->get_multivalue_separator();
					foreach ( $value as $term ) {
						$count++;
						if ( is_integer($term) ) {
							$term = \Tainacan\Repositories\Terms::get_instance()->fetch($term, $this->get_option('taxonomy_id'));
						}
						if ( $term instanceof \Tainacan\Entities\Term ) {
							$return .= $prefix;
							$return .= $this->get_term_hierarchy_html($term, $item_metadata->get_item());
							$return .= $suffix;
							if ( $count <= $total ) {
								$return .= $separator;
							}
						}
					}
				}
			} else {
				if ( $value instanceof \Tainacan\Entities\Term ) {
					$return .= $this->get_term_hierarchy_html($value, $item_metadata->get_item());
				}
			}
		}

		return 
			/**
			 * Filter the HTML representation of the value of a taxonomy metadatum
			 * 
			 * @param string $return The HTML representation of the value
			 * @param \Tainacan\Entities\Item_Metadata_Entity $item_metadata The Item_Metadata_Entity object
			 * 
			 * @return string The HTML representation of the item metadatum value
			 */
			apply_filters( 'tainacan-item-metadata-get-value-as-html--type-taxonomy', $return, $item_metadata );
	}

	/**
	 * Term names, with the hierarchy path when it is shown, joined by the plain multivalue separator.
	 *
	 * @param Item_Metadata_Entity $item_metadata
	 * @return string
	 */
	public function get_value_as_string( Item_Metadata_Entity $item_metadata ) {
		$value = $item_metadata->get_value();
		$values = $item_metadata->is_multiple() ? (array) $value : array( $value );
		$parts = array();

		foreach ( $values as $term ) {
			$term = $this->resolve_term( $term );
			if ( $term instanceof \Tainacan\Entities\Term ) {
				$parts[] = $this->get_term_hierarchy_string( $term );
			}
		}

		$return = implode( $item_metadata->get_multivalue_separator_as_string(), $parts );

		return apply_filters( 'tainacan-item-metadata-get-value-as-string', $return, $item_metadata );
	}

	/**
	 * @param mixed $term Term entity or term id.
	 * @return mixed
	 */
	private function resolve_term( $term ) {
		if ( $term instanceof \Tainacan\Entities\Term || ! is_numeric( $term ) ) {
			return $term;
		}
		return \Tainacan\Repositories\Terms::get_instance()->fetch( (int) $term, $this->get_option( 'taxonomy_id' ) );
	}

	/**
	 * @param \Tainacan\Entities\Term $term
	 * @return string
	 */
	private function get_term_hierarchy_string( \Tainacan\Entities\Term $term ) {
		if ( $this->get_option( 'hide_hierarchy_path' ) == 'yes' ) {
			return (string) $term->get_name();
		}

		$taxonomy = $term->get_taxonomy();
		$term_id = (int) $term->get_id();
		// Closest parent first, so the reverse is root to leaf. A parent that
		// points back at this term is already in the list; do not append it again.
		$ids = array_reverse( get_ancestors( $term_id, $taxonomy, 'taxonomy' ) );
		if ( ! in_array( $term_id, $ids, true ) ) {
			$ids[] = $term_id;
		}

		$names = array();
		foreach ( $ids as $id ) {
			if ( (int) $id === $term_id ) {
				$names[] = (string) $term->get_name();
				continue;
			}
			$ancestor = get_term( (int) $id, $taxonomy );
			if ( $ancestor instanceof \WP_Term ) {
				$names[] = (string) $ancestor->name;
			}
		}

		$glue = apply_filters( 'tainacan-terms-hierarchy-html-separator', ' > ' );
		// wp_strip_all_tags() trims, and the spaces in " > " belong to the separator.
		// A character that is not whitespace is added on each side and removed after the trim.
		if ( ! is_string( $glue ) ) {
			$glue = '';
		} else {
			$glue = substr( wp_strip_all_tags( 'X' . $glue . 'X' ), 1, -1 );
		}
		if ( '' === trim( $glue ) ) {
			$glue = ' > ';
		}

		return implode( $glue, $names );
	}

	/**
	 * Renders a flat <ul><li> list of the given terms only (no ancestors, no nesting).
	 * Used when html_formatting is list and hide_hierarchy_path is yes.
	 *
	 * @param \Tainacan\Entities\Term[] $terms Selected terms only.
	 * @param \Tainacan\Entities\Item|null $item Optional item for link context.
	 * @return string HTML <ul><li>...</li></ul>.
	 */
	private function render_terms_flat_list( array $terms, ?\Tainacan\Entities\Item $item = null ) {
		$out = '<ul>';
		foreach ( $terms as $term ) {
			$out .= '<li>' . $this->term_to_html( $term, $item ) . '</li>';
		}
		$out .= '</ul>';
		return $out;
	}

	/**
	 * Builds and returns an HTML list tree from multiple terms, including ancestors so hierarchy is shown without repeating parents.
	 * Uses get_ancestors() and a single get_terms() call (like wp_list_categories with 'include') to avoid N+1 queries.
	 *
	 * @see https://developer.wordpress.org/reference/functions/wp_list_categories/
	 * @param \Tainacan\Entities\Term[] $terms Selected terms (may be at any level).
	 * @param \Tainacan\Entities\Item|null $item Optional item for link context.
	 * @return string Nested <ul>/<li> markup.
	 */
	private function render_terms_hierarchy_tree( array $terms, ?\Tainacan\Entities\Item $item = null ) {
		$taxonomy_id = $this->get_option('taxonomy_id');
		$taxonomy_slug = \Tainacan\Repositories\Taxonomies::get_instance()->get_db_identifier_by_id( (int) $taxonomy_id );
		if ( ! $taxonomy_slug || ! taxonomy_exists( $taxonomy_slug ) ) {
			return '';
		}

		$ids_to_include = [];
		foreach ( $terms as $term ) {
			if ( ! $term instanceof \Tainacan\Entities\Term ) {
				continue;
			}
			$id = (int) $term->get_id();
			$ids_to_include[ $id ] = true;
			foreach ( get_ancestors( $id, $taxonomy_slug, 'taxonomy' ) as $ancestor_id ) {
				$ids_to_include[ (int) $ancestor_id ] = true;
			}
		}
		$ids_to_include = array_keys( $ids_to_include );
		if ( empty( $ids_to_include ) ) {
			return '';
		}

		$wp_terms = get_terms( [
			'taxonomy'   => $taxonomy_slug,
			'include'    => $ids_to_include,
			'hide_empty' => false,
			'orderby'    => 'parent',
			'order'      => 'ASC',
		] );
		if ( is_wp_error( $wp_terms ) || empty( $wp_terms ) ) {
			return '';
		}

		$term_by_id = [];
		foreach ( $wp_terms as $wp_term ) {
			$term_by_id[ (int) $wp_term->term_id ] = new \Tainacan\Entities\Term( $wp_term, $taxonomy_slug );
		}
		$ids_to_include = array_fill_keys( $ids_to_include, true );

		$children_by_parent = [];
		foreach ( $term_by_id as $id => $term ) {
			if ( ! isset( $ids_to_include[ $id ] ) ) {
				continue;
			}
			$parent_id = (int) $term->get_parent();
			if ( isset( $ids_to_include[ $parent_id ] ) ) {
				if ( ! isset( $children_by_parent[ $parent_id ] ) ) {
					$children_by_parent[ $parent_id ] = [];
				}
				$children_by_parent[ $parent_id ][] = $term;
			}
		}
		foreach ( array_keys( $children_by_parent ) as $parent_id ) {
			usort( $children_by_parent[ $parent_id ], function ( $a, $b ) {
				return strcmp( $a->get_name(), $b->get_name() );
			} );
		}

		$roots = [];
		foreach ( $term_by_id as $id => $term ) {
			if ( ! isset( $ids_to_include[ $id ] ) ) {
				continue;
			}
			$parent_id = (int) $term->get_parent();
			if ( $parent_id === 0 || ! isset( $ids_to_include[ $parent_id ] ) ) {
				$roots[] = $term;
			}
		}
		usort( $roots, function ( $a, $b ) {
			return strcmp( $a->get_name(), $b->get_name() );
		} );

		return $this->render_terms_tree_level( $roots, $children_by_parent, $item );
	}

	/**
	 * Renders one level of the term tree as <ul><li>...</li></ul>.
	 * Caller must have already filtered to the desired terms and built children_by_parent.
	 *
	 * @param \Tainacan\Entities\Term[] $terms Terms at this level.
	 * @param array $children_by_parent Map parent_id => Term[].
	 * @param \Tainacan\Entities\Item|null $item Optional item.
	 * @return string HTML fragment.
	 */
	private function render_terms_tree_level( array $terms, array $children_by_parent, ?\Tainacan\Entities\Item $item = null ) {
		if ( empty( $terms ) ) {
			return '';
		}
		$out = '<ul class="tainacan-taxonomy-tree-level">';
		foreach ( $terms as $term ) {
			$id = (int) $term->get_id();
			$children = isset( $children_by_parent[ $id ] ) ? $children_by_parent[ $id ] : [];
			$child_html = ! empty( $children ) ? $this->render_terms_tree_level( $children, $children_by_parent, $item ) : '';
			$out .= '<li>' . $this->term_to_html( $term, $item );
			if ( $child_html !== '' ) {
				$out .= $child_html;
			}
			$out .= '</li>';
		}
		$out .= '</ul>';
		return $out;
	}

	private function get_term_hierarchy_html( \Tainacan\Entities\Term $term, ?\Tainacan\Entities\Item $item = null) {

		if ( $this->get_option('hide_hierarchy_path') == 'yes' )
			return $this->term_to_html($term, $item);

		$terms = [];
		$terms[] = $this->term_to_html($term, $item);

		while ($term->get_parent() > 0) {
			$term = \Tainacan\Repositories\Terms::get_instance()->fetch( (int) $term->get_parent(), $term->get_taxonomy() );
			$terms[] = $this->term_to_html($term, $item);
		}

		$terms = \array_reverse($terms);
		$glue = apply_filters('tainacan-terms-hierarchy-html-separator', '<span class="hierarchy-separator"> > </span>');

		return \implode($glue, $terms);
	}

	private function term_to_html($term, ?\Tainacan\Entities\Item $item = null) {
		$collections = ( isset($item) && $this->get_option( 'link_filtered_by_current_collection' ) === 'yes' ) ? [ $item->get_collection_id() ] : $this->get_option( 'link_filtered_by_collections' );
		$do_not_display_term_as_link = $this->get_option('do_not_dispaly_term_as_link') == 'yes';

		if ( !empty( $collections ) ) {
			$return = '';
			$id = $term->get_id();

			if ( $id ) {
				if ( $do_not_display_term_as_link )
					$return = $term->get_name();
				else {
					$link = get_term_link( (int) $id );
					if (is_string($link)) {
						$meta_query = [
							'metaquery' => [
								[
									'key' => 'collection_id',
									'compare' => 'IN',
									'value' => $collections
								]
							]
						];
						$link = $link . '?' . http_build_query( $meta_query );
						$return = "<a data-linkto='term' data-id='$id' href='$link'>";
						$return.= $term->get_name();
						$return .= "</a>";
					}
				}
			}
			return $return;
		}
		return $do_not_display_term_as_link ? $term->get_name() : $term->_toHtml();
	}

	public function _toArray() {

		$array = parent::_toArray();

		if ( isset($array['options']['taxonomy_id']) ) {
			$term_taxonomy = $this->get_taxonomy();

			$array['options']['taxonomy'] = \Tainacan\Repositories\Taxonomies::get_instance()->get_db_identifier_by_id( $array['options']['taxonomy_id'] );
			$array['options']['hierarchical'] = $term_taxonomy == false ? true : $term_taxonomy->get_hierarchical();
		}
		return $array;

	}

	function get_collection_children($parent_id){
		$children = array();
		// grab the posts children
		$posts = get_posts(
			[
				'numberposts' => -1, 
				'post_status' => 'any',
				'post_type' => \Tainacan\Entities\Collection::get_post_type(),
				'post_parent' => $parent_id
			]
		);
		foreach( $posts as $child ){
			$gchildren = $this->get_collection_children($child->ID);
			if( !empty($gchildren) ) {
				$children = array_merge($children, $gchildren);
			}
		}
		$children = array_merge($children, array_map( function($p) { return $p->ID; }, $posts) );
		return $children;
	}

	/**
	 * Get related taxonomy object
	 * @return \Tainacan\Entities\Taxonomy|false The Taxonomy object or false
	 */
	public function get_taxonomy() {

		$taxonomy_id = $this->get_option('taxonomy_id');

		if ( is_numeric($taxonomy_id) ) {
			$taxonomy = \Tainacan\Repositories\Taxonomies::get_instance()->fetch( (int) $taxonomy_id );
			if ( $taxonomy instanceof \Tainacan\Entities\Taxonomy ) {
				return $taxonomy;
			}
		}

		return false;

	}

}
