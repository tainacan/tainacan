<?php

namespace Tainacan\Tests;

/**
 * The item submission shortcode copies author attributes into data-* values.
 * esc_attr() does not double-encode, so an entity-encoded tag is decoded by
 * the browser and was rendered as HTML. These tests cover that sink.
 */
class Test_Item_Submission_Shortcode_Xss extends TAINACAN_UnitTestCase {

	/**
	 * @param string $html
	 * @param string $name
	 * @return string
	 */
	private function attribute_from_html( $html, $name ) {
		$this->assertTrue( class_exists( 'WP_HTML_Tag_Processor' ) );
		$processor = new \WP_HTML_Tag_Processor( $html );
		while ( $processor->next_tag() ) {
			if ( 'item-submission-form' !== $processor->get_attribute( 'data-module' ) ) {
				continue;
			}
			$value = $processor->get_attribute( $name );
			return is_string( $value ) ? $value : '';
		}
		$this->fail( 'Item submission mount div was not rendered.' );
	}

	/**
	 * @param array<string, mixed> $args
	 * @param string               $name
	 * @return string
	 */
	private function attribute_from_shortcode( $args, $name ) {
		$html = \Tainacan\Theme_Helper::get_instance()->item_submission_shortcode( $args );
		return $this->attribute_from_html( $html, $name );
	}

	/**
	 * @param string $value
	 * @param int    $times
	 * @return string
	 */
	private function encode_times( $value, $times ) {
		for ( $i = 0; $i < $times; $i++ ) {
			$value = htmlspecialchars( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8', true );
		}
		return $value;
	}

	public function test_entity_encoded_terms_payload_is_not_markup() {
		$payload = '&lt;img src=x onerror=alert(document.domain)&gt;';
		$html    = \Tainacan\Theme_Helper::get_instance()->item_submission_shortcode( array(
			'collection_id'                 => '5',
			'show_terms_agreement_checkbox' => '1',
			'terms_agreement_message'       => $payload,
		) );

		$message = $this->attribute_from_html( $html, 'data-terms-agreement-message' );

		$this->assertStringNotContainsString( 'onerror', $message );
		$this->assertStringNotContainsString( 'alert(', $message );
		$this->assertStringNotContainsString( 'onerror', $html );
		$this->assertStringContainsString( '<img', $message );
		$this->assertSame( '5', $this->attribute_from_html( $html, 'data-collection-id' ) );
		$this->assertSame( '1', $this->attribute_from_html( $html, 'data-show-terms-agreement-checkbox' ) );
	}

	public function test_repeatedly_encoded_and_raw_terms_payloads_are_not_markup() {
		$raw = '<img src=x onerror=alert(1)>';
		foreach ( array( $raw, $this->encode_times( $raw, 1 ), $this->encode_times( $raw, 5 ) ) as $payload ) {
			$message = $this->attribute_from_shortcode(
				array( 'terms_agreement_message' => $payload ),
				'data-terms-agreement-message'
			);
			$this->assertStringNotContainsString( 'onerror', $message );
			$this->assertStringNotContainsString( 'alert(', $message );
			$this->assertStringContainsString( '<img', $message );
		}
	}

	public function test_terms_message_keeps_a_safe_image() {
		$message = $this->attribute_from_shortcode(
			array(
				'terms_agreement_message' => '<img src="https://example.org/logo.png" alt="Logo" onerror="alert(1)">',
			),
			'data-terms-agreement-message'
		);

		$this->assertStringContainsString( 'https://example.org/logo.png', $message );
		$this->assertStringContainsString( 'Logo', $message );
		$this->assertStringNotContainsString( 'onerror', $message );
	}

	public function test_terms_message_keeps_links_and_emphasis_and_drops_script_urls() {
		$message = $this->attribute_from_shortcode(
			array(
				'terms_agreement_message' => 'I agree to the <a href="https://example.org/terms">terms</a> and <strong>conditions</strong>.',
			),
			'data-terms-agreement-message'
		);

		$this->assertStringContainsString( 'https://example.org/terms', $message );
		$this->assertStringContainsString( '<strong>', $message );
		$this->assertStringContainsString( 'terms', $message );

		$script = $this->attribute_from_shortcode(
			array(
				'terms_agreement_message' => '<a href="javascript:alert(1)">x</a><a href="java&#10;script:alert(1)">y</a>',
			),
			'data-terms-agreement-message'
		);
		$this->assertStringNotContainsString( 'javascript:', strtolower( $script ) );
		$this->assertStringNotContainsString( '<script', strtolower( $script ) );
		$this->assertStringContainsString( 'x', $script );
	}

	public function test_plain_text_attributes_drop_decoded_tags() {
		$sent = $this->attribute_from_shortcode(
			array( 'sent_form_message' => '&lt;img src=x onerror=alert(1)&gt;' ),
			'data-sent-form-message'
		);
		$this->assertStringNotContainsString( '<', $sent );
		$this->assertStringNotContainsString( 'onerror', $sent );

		$label = $this->attribute_from_shortcode(
			array( 'document_section_label' => 'Document &amp; files' ),
			'data-document-section-label'
		);
		$this->assertSame( 'Document & files', $label );

		$flag = $this->attribute_from_shortcode(
			array( 'hide_file_modal_button' => '&lt;img src=x onerror=alert(1)&gt;' ),
			'data-hide-file-modal-button'
		);
		$this->assertStringNotContainsString( '<', $flag );
		$this->assertStringNotContainsString( 'onerror', $flag );
	}

	public function test_enabled_metadata_json_survives_plain_text_sanitizing() {
		$json = '{"12":true,"34":false}';
		$this->assertSame( $json, $this->attribute_from_shortcode(
			array( 'enabled_metadata' => $json ),
			'data-enabled-metadata'
		) );
	}
}
