<?php

namespace Tainacan\Metadata_Types;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

class URL extends Metadata_Type {
	use \Tainacan\Traits\Formatter_Text;

	function __construct() {

		parent::__construct();

        // Basic options
        $this->set_name( __('URL', 'tainacan') );
        $this->set_description( __('An URL link, possibly with embedded content.', 'tainacan') );
        $this->set_primitive_type('string');
        $this->set_component('tainacan-url');
        $this->set_form_component('tainacan-form-url');
        $this->set_default_options([
			'link-as-button' => 'no',
			'force-iframe' => 'no',
			'iframe-min-height' => '',
			'iframe-allowfullscreen' => 'no',
			'is-image' => 'no'
		]);
		$this->set_preview_template('
			<div>
				<div class="control is-clearfix">
					<input type="url" placeholder="https://youtube.com/?v=abc123456" class="input">
				</div>
			</div>
		');
	}
	
	/**
     * @inheritdoc
     */
	public function get_form_labels() {
		return [
			'link-as-button' => [
				'title' 	  => __( 'Display link as a button', 'tainacan' ),
				'description' => __( 'Style the link to be displayed as a button instead of a simple textual link.', 'tainacan' ),
			],
			'force-iframe' => [
				'title' 	  => __( 'Force iframe', 'tainacan' ),
				'description' => __( 'Force the URL to be displayed in an iframe in case the content is not embeddable by WordPress.', 'tainacan' ),
			],
			'iframe-min-height' => [
				'title' 	  => __( 'Forced iframe minimum height', 'tainacan' ),
				'description' => __( 'If forcing the use of an iframe, sets the height attribute, in pixels. Leave it empty to be 100% of the container.', 'tainacan' ),
			],
			'iframe-allowfullscreen' => [
				'title' 	  => __( 'Allow fullscreen on forced iframe', 'tainacan' ),
				'description' => __( 'If forcing the use of an iframe, allows it to request fullscreen to the browser.', 'tainacan' ),
			],
			'is-image' => [
				'title' 	  => __( 'Is link to external image', 'tainacan' ),
				'description' => __( 'If you are linking directly to an external image, use this option so it can be properly embedded.', 'tainacan' ),
			]
		];
	}

	/**
	 * Get the value as a HTML string with links
	 * @return string
	 */
	public function get_value_as_html(\Tainacan\Entities\Item_Metadata_Entity $item_metadata) {
		
		$value = $item_metadata->get_value();
		$link_as_button = $this->get_option('link-as-button') == 'yes';
		$return = '';

		$return .= $link_as_button ? '<div class="wp-block-buttons">' : '';
		
		if ( is_array($value) && $item_metadata->is_multiple() ) {
			$html_formatting = $item_metadata->get_metadatum()->get_html_formatting();
			if ( $html_formatting === 'list' ) {
				$list_items = [];
				foreach ( $value as $el ) {
					if ( !empty($el) ) {
						$list_items[] = $this->get_single_value_as_html($el);
					}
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
					if ( !empty($el) ) {
						$return .= $prefix;
						$return .= $this->get_single_value_as_html($el);
						$return .= $suffix;
						$count++;
						if ( $count < $total && !$link_as_button ) {
							$return .= $separator;
						}
					}
				}
			}
		} else {			
			$return .= $this->get_single_value_as_html($value);	
		}
		$return .= $link_as_button ? '</div>' : '';

		return 
			/**
			 * Filter the HTML representation of the value of a url metadatum
			 * 
			 * @param string $return The HTML representation of the value
			 * @param \Tainacan\Entities\Item_Metadata_Entity $item_metadata The Item_Metadata_Entity object
			 * 
			 * @return string The HTML representation of the item metadatum value
			 */
			apply_filters( 'tainacan-item-metadata-get-value-as-html--type-url', $return, $item_metadata );
	}

	/**
	 * Get the a single value as a HTML string with links
	 * @return string
	 */
	public function get_single_value_as_html($value) {

		$link_as_button = $this->get_option('link-as-button') == 'yes';
		$parsed         = $this->parse_url_value( is_string( $value ) ? $value : '' );

		// Values stored before validation required an allowed scheme are shown as text.
		if ( null === $parsed ) {
			return esc_html( is_scalar( $value ) ? (string) $value : '' );
		}

		list( $label, $url ) = $parsed;
		$safe_url            = $this->escape_allowed_url( $url );

		if ( '' === $safe_url ) {
			return esc_html( $value );
		}

		if ( $link_as_button ) {
			$text = null === $label ? $url : $label;
			return '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . $safe_url . '" target="_blank" title="' . esc_attr( $text ) . '">' . esc_html( $text ) . '</a></div>';
		}

		// First, we try WordPress autoembed. A labelled link stays a link, so its label is kept.
		$tainacan_embed = \Tainacan\Embed::get_instance();
		$embed          = null === $label ? $tainacan_embed->embed( $url ) : $url;

		// If it didn't work, it will still ba a URL
		if ( esc_url( $embed ) == esc_url( $url ) ) {

			// Than we can force the usage of an iframe
			if ( $this->get_option( 'force-iframe' ) == 'yes' ) {

				// URL points to an image file
				if ( $this->get_option( 'is-image' ) == 'yes' ) {
					return sprintf( '<a href="%s" target="_blank"><img src="%s" /></a>', $safe_url, $safe_url );
				}

				$iframeMininumHeight = '100%';

				if ( ! empty( $this->get_option( 'iframe-min-height' ) ) ) {
					$iframeMininumHeight = $this->get_option( 'iframe-min-height' );
				}

				$iframe_allowfullscreen = $this->get_option( 'iframe-allowfullscreen' ) == 'yes' ? ' allowfullscreen' : '';
				return $tainacan_embed->add_responsive_wrapper( '<iframe src="' . $safe_url . '" width="100%" height="' . esc_attr( $iframeMininumHeight ) . '" style="border:none;"' . $iframe_allowfullscreen . '></iframe>' );
			}

			if ( null !== $label ) {
				return '<a href="' . $safe_url . '" target="_blank" title="' . esc_attr( $label ) . '">' . esc_html( $label ) . '</a>';
			}

			return '<a href="' . $safe_url . '" rel="nofollow">' . esc_html( $url ) . '</a>';
		}

		// If the autoembed did work, we pass the responsive wrapper to it
		return $tainacan_embed->add_responsive_wrapper( $embed );
	}

	/**
	 * Get the value as a HTML string with links
	 * @return string
	 */
	public function get_value_as_string(\Tainacan\Entities\Item_Metadata_Entity $item_metadata) {
		$value = $item_metadata->get_value();
		$return = '';

		if ( is_array($value) && $item_metadata->is_multiple() ) {
			$total = sizeof($value);
			$count = 0;
			$prefix = $item_metadata->get_multivalue_prefix();
			$suffix = $item_metadata->get_multivalue_suffix();
			$separator = $item_metadata->get_multivalue_separator_as_string();

			foreach ( $value as $el ) {
				if ( !empty($el) ) {
					$return .= $prefix;
					
					$return .= $el;

					$return .= $suffix;
					
					$count ++;

					if ($count < $total)
						$return .= $separator;
				}
			}
			
		} else {			
			$return .= $value;	
		}

		return 
			/**
			 * Filter the STRING representation of the value of a url metadatum
			 * 
			 * @param string $return The STRING representation of the value
			 * @param \Tainacan\Entities\Item_Metadata_Entity $item_metadata The Item_Metadata_Entity object
			 * 
			 * @return string The STRING representation of the item metadatum value
			 */
			apply_filters( 'tainacan-item-metadata-get-value-as-string--type-url', wp_strip_all_tags($return), $item_metadata );
	}

	/**
	 * Checks if the value passed is a valid URL or markdown link
	 *
	 * Values stored before this rule existed are checked too. Item::validate() checks every
	 * metadatum of the item, so an item holding such a value cannot be saved, including by
	 * bulk edit, until the URL is corrected. Until then, the value is rendered as plain text.
	 *
	 * @return boolean
	 */
	public function validate(\Tainacan\Entities\Item_Metadata_Entity $item_metadata) {
		$value = $item_metadata->get_value();

		// Multivalued metadata --------------
		if ( is_array($value) ) {
			foreach ($value as $url_value) {

				// Empty strings are valid
				if ( !empty($url_value) ) {

					$url_value = is_string( $url_value ) ? trim( $url_value ) : $url_value;

					if ( null === $this->parse_url_value( $url_value ) ) {
						/* translators: %s is the value given to the URL metadatum */
						$this->add_error( sprintf( __('"%s" is invalid. Please provide a valid, full URL or a Markdown link in the form of [label](url).', 'tainacan'), is_scalar( $url_value ) ? $url_value : '' ) );
						return false;
					}
				}
			}
			return true;
		}

		// Single valued metadata --------------
		// Empty strings are valid
		if ( !empty($value) ) {

			$value = is_string( $value ) ? trim( $value ) : $value;

			if ( null === $this->parse_url_value( $value ) ) {
				/* translators: %s is the value given to the URL metadatum */
				$this->add_error( sprintf( __('"%s" is invalid. Please provide a valid, full URL or a Markdown link in the form of [label](url).', 'tainacan'), is_scalar( $value ) ? $value : '' ) );
				return false;
			}
		}
		return true;
	}

	/**
	 * Protocols accepted in URL metadata.
	 *
	 * @return string[]
	 */
	private function get_allowed_url_protocols() {
		return array( 'http', 'https', 'ftp', 'ftps' );
	}

	/**
	 * Whether a URL uses an allowed scheme, or the www. form already accepted by this type.
	 *
	 * @param mixed $url URL candidate.
	 * @return bool
	 */
	private function is_allowed_url( $url ) {
		if ( ! is_string( $url ) ) {
			return false;
		}

		$url = trim( $url );
		if ( '' === $url || preg_match( '/["<>\s]/', $url ) ) {
			return false;
		}

		$candidate = $url;
		if ( preg_match( '~^www\.~i', $candidate ) && false === strpos( $candidate, '://' ) ) {
			$candidate = 'https://' . $candidate;
		}

		$scheme = wp_parse_url( $candidate, PHP_URL_SCHEME );
		$host   = wp_parse_url( $candidate, PHP_URL_HOST );
		if ( ! is_string( $scheme ) || ! is_string( $host ) || '' === $host ) {
			return false;
		}

		if ( ! in_array( strtolower( $scheme ), $this->get_allowed_url_protocols(), true ) ) {
			return false;
		}

		return '' !== $this->escape_allowed_url( $url );
	}

	/**
	 * Parse a stored value as a whole URL or a whole Markdown link.
	 *
	 * @param mixed $value Stored value.
	 * @return array|null Label and URL, or null when the value is not allowed. The label is null for a bare URL.
	 */
	private function parse_url_value( $value ) {
		if ( ! is_string( $value ) ) {
			return null;
		}

		$value = trim( $value );
		if ( preg_match( '~^\[([^\]]+)\]\(((?:[^()\s]+|\([^()\s]*\))+)\)$~', $value, $matches ) ) {
			$url = trim( $matches[2] );
			if ( ! $this->is_allowed_url( $url ) ) {
				return null;
			}
			return array( $matches[1], $url );
		}

		if ( ! $this->is_allowed_url( $value ) ) {
			return null;
		}

		return array( null, $value );
	}

	/**
	 * Escape an allowed URL for an HTML attribute.
	 *
	 * @param string $url URL to escape.
	 * @return string Escaped URL, or an empty string when the URL is not allowed.
	 */
	private function escape_allowed_url( $url ) {
		$url = trim( $url );
		if ( preg_match( '~^www\.~i', $url ) && false === strpos( $url, '://' ) ) {
			$url = 'https://' . $url;
		}

		return esc_url( $url, $this->get_allowed_url_protocols() );
	}

}
?>
