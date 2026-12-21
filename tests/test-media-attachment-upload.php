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
}
