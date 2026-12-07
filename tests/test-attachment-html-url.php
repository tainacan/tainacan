<?php

namespace Tainacan\Tests;

use Tainacan\Media;

/**
 * @group media
 * @group attachment-html-url
 */
class Attachment_Html_Url extends TAINACAN_UnitTestCase {
        private $filter_name = 'tainacan-get-attachment-html-url';

        public function tearDown(): void {
                remove_all_filters( $this->filter_name );
                parent::tearDown();
        }

        public function test_default_url_is_used_without_filter() {
                $url = Media::get_instance()->get_attachment_html_url( 12 );
                $this->assertStringEndsWith( '/12', $url );
        }

        public function test_safe_custom_url_is_returned() {
                add_filter( $this->filter_name, function () {
                        return 'https://example.org/viewer/12.pdf';
                } );

                $this->assertSame(
                        'https://example.org/viewer/12.pdf',
                        Media::get_instance()->get_attachment_html_url( 12 )
                );
        }

        public function test_attribute_breaking_url_is_escaped() {
                add_filter( $this->filter_name, function () {
                        return 'https://example.org/" onload="alert(1)';
                } );

                $url = Media::get_instance()->get_attachment_html_url( 12 );

                $this->assertStringNotContainsString( '"', $url );
                $this->assertStringNotContainsString( ' ', $url );
        }

        public function test_javascript_url_falls_back_to_default() {
                $default = Media::get_instance()->get_attachment_html_url( 12 );

                remove_all_filters( $this->filter_name );
                add_filter( $this->filter_name, function () {
                        return 'javascript:alert(1)';
                } );

                $this->assertSame( $default, Media::get_instance()->get_attachment_html_url( 12 ) );
        }

        public function test_non_string_filter_result_falls_back_to_default() {
                $default = Media::get_instance()->get_attachment_html_url( 12 );

                remove_all_filters( $this->filter_name );
                add_filter( $this->filter_name, function () {
                        return null;
                } );

                $this->assertSame( $default, Media::get_instance()->get_attachment_html_url( 12 ) );
        }
}
