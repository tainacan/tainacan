<?php

namespace Tainacan\Metadata_Types;

use Tainacan\Entities\Item_Metadata_Entity;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * Class TainacanMetadatumType
 */
class Date extends Metadata_Type {

	private $format;
	public $output_date_format;

	function __construct() {
		// call metadatum type constructor
		parent::__construct();
		$this->set_primitive_type('date');
		$this->set_component('tainacan-date');
		$this->set_name( __('Date', 'tainacan') );
		$this->set_form_component('tainacan-form-date');
		$this->set_description( __('Exact date type, with day, month and year.', 'tainacan') );
		$this->set_preview_template('
			<div>
				<div class="control is-inline">
					<input type="text" placeholder="mm/dd/yyyy" class="input"></input>
				</div>
			</div>
		');
		$this->output_date_format = get_option('date_format');
		$this->format = 'Y-m-d';
	}

	/**
	 * @inheritdoc
	 */
	public function get_form_labels(){
		return [
			'min' => [
				'title' => __( 'Minimum', 'tainacan' ),
				'description' => __( 'The minimum value that the input will accept.', 'tainacan' ),
			],
			'max' => [
				'title' => __( 'Maximum', 'tainacan' ),
				'description' => __( 'The maximum value that the input will accept.', 'tainacan' ),
			]
		];
	}

	public function validate( Item_Metadata_Entity $item_metadata) {
		$value = $item_metadata->get_value();
		$value = is_array($value) ? $value : [$value];

		foreach ($value as $date_value) {
			if ( !empty($date_value) ) {
				$d = \DateTime::createFromFormat($this->format, $date_value);
				if ( !$d || $d->format($this->format) !== $date_value ) {
					$this->add_error($this->format_error_msg($date_value));
					return false;
				}
			}
		}
		return true;
	}
	
	/**
	 * Get the value as a HTML string with proper date format set in admin
	 * @return string
	 */
	public function get_value_as_html(\Tainacan\Entities\Item_Metadata_Entity $item_metadata) {
		
		$value = $item_metadata->get_value();
		$return = '';

		if ( $item_metadata->is_multiple() ) {
			$html_formatting = $item_metadata->get_metadatum()->get_html_formatting();
			if ( $html_formatting === 'list' ) {
				$list_items = [];
				foreach ( $value as $el ) {
					if ( empty( $el ) ) {
						continue;
					}
					$list_items[] = $this->format_date_value($el);
				}
				$total = count( $list_items );
				if ( $total === 1 ) {
					$return .= $list_items[0];
				} elseif ( $total > 1 ) {
					$return .= '<ul>';
					foreach ( $list_items as $item ) {
						$return .= '<li>' . $item . '</li>';
					}
					$return .= '</ul>';
				}
			} else {
				$total = sizeof($value);
				$count = 0;
				$prefix = $item_metadata->get_multivalue_prefix();
				$suffix = $item_metadata->get_multivalue_suffix();
				$separator = $item_metadata->get_multivalue_separator();
				foreach ( $value as $el ) {
					if ( empty( $el ) ) {
						continue;
					}
					$return .= $prefix;
					$return .= $this->format_date_value($el);
					$return .= $suffix;
					$count++;
					if ( $count < $total ) {
						$return .= $separator;
					}
				}
			}
		} else {
			$return = $this->format_date_value($value);
		}

		return 
			/**
			 * Filter the HTML representation of the value of a date metadatum
			 * 
			 * @param string $return The HTML representation of the value
			 * @param \Tainacan\Entities\Item_Metadata_Entity $item_metadata The Item_Metadata_Entity object
			 * 
			 * @return string The HTML representation of the item metadatum value
			 */
			apply_filters( 'tainacan-item-metadata-get-value-as-html--type-date', $return, $item_metadata );
	}

	/**
	 * Formatted dates joined by the plain multivalue separator.
	 *
	 * @param \Tainacan\Entities\Item_Metadata_Entity $item_metadata
	 * @return string
	 */
	public function get_value_as_string( \Tainacan\Entities\Item_Metadata_Entity $item_metadata ) {
		$value = $item_metadata->get_value();
		$values = $item_metadata->is_multiple() ? (array) $value : array( $value );
		$parts = array();

		foreach ( $values as $el ) {
			if ( $el === '' || $el === null || $el === false ) {
				continue;
			}
			$formatted = $this->format_date_value( $el );
			if ( ! is_string( $formatted ) || $formatted === '' ) {
				continue;
			}
			$parts[] = $formatted;
		}

		$return = implode( $item_metadata->get_multivalue_separator_as_string(), $parts );

		return apply_filters( 'tainacan-item-metadata-get-value-as-string', $return, $item_metadata );
	}

	private function format_date_value($value) {
		if (empty($value))
			return "";
		return mysql2date($this->output_date_format, ($value));
	}

	private function format_error_msg($value) {
		return sprintf(
			/* translators: %1$s is the expected format, %2$s is the value given to the date metadatum */
			__('Invalid date format. Expected format is %1$s, got %2$s.', 'tainacan'),
			$this->format,
			$value
		);
	}

}