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

	public function test_migration_adds_nosniff_header_to_existing_items_uploads_htaccess() {
		$uploads_dir   = wp_upload_dir();
		$folder        = defined( 'TAINACAN_ITEMS_UPLOADS_DIR' ) ? TAINACAN_ITEMS_UPLOADS_DIR : 'tainacan-items';
		$htaccess_file = trailingslashit( $uploads_dir['basedir'] ) . $folder . '/.htaccess';

		// The rules a site activated before this change has.
		wp_mkdir_p( dirname( $htaccess_file ) );
		insert_with_markers(
			$htaccess_file,
			'Tainacan Items Rules',
			array(
				'RewriteEngine On',
				'Options -MultiViews',
				'RewriteRule ^(.*/)?_x_\d+/.+$ - [F,L]',
			)
		);
		$this->assertStringNotContainsString( 'nosniff', implode( "\n", extract_from_markers( $htaccess_file, 'Tainacan Items Rules' ) ) );

		\Tainacan\Migrations::add_nosniff_header_to_items_uploads_htaccess();

		$rules = implode( "\n", extract_from_markers( $htaccess_file, 'Tainacan Items Rules' ) );
		$this->assertStringContainsString( 'Header set X-Content-Type-Options "nosniff"', $rules );
		$this->assertSame( 1, substr_count( file_get_contents( $htaccess_file ), '# BEGIN Tainacan Items Rules' ) );
	}

	/**
	 * A PDF that Imagick cannot read, or a server without Ghostscript, must not
	 * end the request with a fatal error.
	 */
	public function test_unreadable_pdf_does_not_leave_a_fatal_error_for_shutdown() {
		if ( ! class_exists( '\Imagick' ) ) {
			$this->markTestSkipped( 'Imagick is not available.' );
		}

		$pdf_file = sys_get_temp_dir() . '/' . uniqid( 'tnc-broken-', true ) . '.pdf';
		file_put_contents( $pdf_file, "%PDF-1.4\nnot a real document" );

		$media = \Tainacan\Media::get_instance();
		$this->assertSame( 'application/pdf', $media->get_mime_content_type( $pdf_file ) );
		$cover = $media->get_pdf_cover( $pdf_file );
		wp_delete_file( $pdf_file );

		$this->assertNull( $cover );
		// Throws when get_pdf_cover() left its fatal error flag on.
		$media->shutdown_function();
	}

	public function test_pdf_cover_is_stored_as_an_image_attachment() {
		if ( ! class_exists( '\Imagick' ) ) {
			$this->markTestSkipped( 'Imagick is not available.' );
		}

		$pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
			. "3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
		$pdf_file = sys_get_temp_dir() . '/' . uniqid( 'tnc-cover-', true ) . '.pdf';
		file_put_contents( $pdf_file, $pdf );

		$media = \Tainacan\Media::get_instance();
		$cover = $media->get_pdf_cover( $pdf_file );
		wp_delete_file( $pdf_file );
		if ( ! $cover ) {
			$this->markTestSkipped( 'Imagick could not read the PDF on this server.' );
		}

		// Items::get_thumbnail_id_from_document() passes the cover object as it comes from get_pdf_cover().
		$attachment_id = $media->insert_attachment_from_blob( $cover, basename( $pdf_file ) . '-cover.jpg' );

		$this->assertNotFalse( $attachment_id );
		$this->assertTrue( wp_attachment_is_image( $attachment_id ) );

		wp_delete_attachment( $attachment_id, true );
	}
}
