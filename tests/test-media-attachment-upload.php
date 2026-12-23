<?php

namespace Tainacan\Tests;

/**
 * @group media
 */
class Test_Media_Attachment_Upload extends TAINACAN_UnitTestCase {

	public function test_insert_attachment_from_blob_accepts_matching_image_contents() {
		$media         = \Tainacan\Media::get_instance();
		$attachment_id = $media->insert_attachment_from_blob(
			file_get_contents( './tests/attachment/tainacan.jpg' ),
			'tainacan-blob.jpg'
		);

		$this->assertNotFalse( $attachment_id );
		$this->assertTrue( wp_attachment_is_image( $attachment_id ) );

		wp_delete_attachment( $attachment_id, true );
	}

	public function test_insert_attachment_from_blob_rejects_contents_that_do_not_match_the_extension() {
		$media         = \Tainacan\Media::get_instance();
		$attachment_id = $media->insert_attachment_from_blob( 'not an image', 'spoofed-blob.jpg' );

		$this->assertFalse( $attachment_id );
	}

	public function test_insert_attachment_from_file_rejects_contents_that_do_not_match_the_extension() {
		$tmp_file = sys_get_temp_dir() . '/spoofed-file.jpg';
		file_put_contents( $tmp_file, 'not an image' );

		$media         = \Tainacan\Media::get_instance();
		$attachment_id = $media->insert_attachment_from_file( $tmp_file );

		$this->assertFalse( $attachment_id );

		wp_delete_file( $tmp_file );
	}

	public function test_insert_attachment_from_blob_rejects_html_named_3gp() {
		$html_with_binary_tail = "<body onload=\"document.title=origin\">\n" . str_repeat( "\0", 64 ) . str_repeat( "\x01\x02\x03", 32 );

		$media         = \Tainacan\Media::get_instance();
		$attachment_id = $media->insert_attachment_from_blob( $html_with_binary_tail, 'clip.3gp' );

		$this->assertFalse( $attachment_id );
	}

	public function test_insert_attachment_from_blob_accepts_3gp_contents() {
		$minimal_3gp = "\0\0\0\x18ftyp3gp4\0\0\0\0isom3gp4" . str_repeat( "\x01\x02\x03\x04", 256 );

		$media         = \Tainacan\Media::get_instance();
		$attachment_id = $media->insert_attachment_from_blob( $minimal_3gp, 'clip.3gp' );

		$this->assertNotFalse( $attachment_id );
		$this->assertEquals( 'video/3gpp', get_post_mime_type( $attachment_id ) );

		wp_delete_attachment( $attachment_id, true );
	}

	public function test_items_uploads_htaccess_sends_nosniff_header() {
		\Tainacan\Private_Files::add_htaccess_rules();

		$uploads_dir = wp_upload_dir();
		$folder      = defined( 'TAINACAN_ITEMS_UPLOADS_DIR' ) ? TAINACAN_ITEMS_UPLOADS_DIR : 'tainacan-items';
		$rules       = implode( "\n", extract_from_markers( trailingslashit( $uploads_dir['basedir'] ) . $folder . '/.htaccess', 'Tainacan Items Rules' ) );

		$this->assertStringContainsString( 'Header set X-Content-Type-Options "nosniff"', $rules );
		$this->assertStringContainsString( 'RewriteRule ^(.*/)?_x_\\d+/.+$ - [F,L]', $rules );
	}
}
