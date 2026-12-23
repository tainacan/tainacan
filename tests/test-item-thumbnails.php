<?php
namespace Tainacan\Tests;

use Tainacan\Media;
use Tainacan\Repositories\Items;

class Item_Thumbnails_Test extends TAINACAN_UnitApiTestCase {
	private $image = __DIR__ . '/attachment/tainacan.jpg';

	public function setUp(): void {
		parent::setUp();
		$this->collection = $this->tainacan_entity_factory->create_entity( 'collection', [
			'name' => 'Museum', 'status' => 'publish',
		], true );
		$this->item = $this->tainacan_entity_factory->create_entity( 'item', [
			'title' => 'Photographs', 'collection' => $this->collection, 'status' => 'publish',
		], true );
	}

	private function assert_thumbnail( $id, $prefix = '', $collection_prefix = '' ) {
		$this->assertGreaterThan( 0, $id );
		$this->assertEquals( $this->item->get_id(), wp_get_post_parent_id( $id ) );
		$folder = 'tainacan-items/' . $collection_prefix . $this->collection->get_id() . '/' . $prefix . $this->item->get_id();
		$file = get_attached_file( $id );
		$this->assertSame( wp_get_upload_dir()['basedir'] . '/' . $folder, dirname( $file ) );
		$this->assertFileExists( $file );
		$meta = wp_get_attachment_metadata( $id );
		$this->assertSame( $folder, dirname( $meta['file'] ) );
		foreach ( $meta['sizes'] as $size ) {
			$this->assertFileExists( dirname( $file ) . '/' . $size['file'] );
		}
		$this->assertSame( 'tainacan-item-thumbnail', get_post_meta( $id, '_wp_attachment_context', true ) );
	}

	public function test_gallery_keeps_all_ten_photos_and_excludes_replaced_previews() {
		$item_id = $this->item->get_id();
		$photos = [];
		for ( $i = 0; $i < 10; $i++ ) {
			$photos[] = Media::get_instance()->insert_attachment_from_file( $this->image, $item_id );
		}
		$preview = Media::get_instance()->insert_attachment_from_file( $this->image, $item_id );
		update_post_meta( $preview, '_wp_attachment_context', 'tainacan-item-thumbnail' );
		foreach ( array_merge( $photos, [ $preview ] ) as $attachment_id ) {
			wp_cache_delete( $attachment_id, 'post_meta' );
		}
		foreach ( [ $preview, $photos[0], 0 ] as $thumbnail ) {
			if ( $thumbnail ) {
				set_post_thumbnail( $item_id, $thumbnail );
			} else {
				delete_post_thumbnail( $item_id );
			}
			$before = get_num_queries();
			$this->assertEqualsCanonicalizing( $photos, wp_list_pluck( tainacan_get_the_attachments( null, $item_id ), 'ID' ) );
			$this->assertLessThan( count( $photos ), get_num_queries() - $before, 'Attachment contexts should load in a batch.' );
		}
	}

	public function test_private_pdf_cover_is_an_item_attachment_and_hidden_from_anonymous_media_requests() {
		$this->item->set_status( 'private' );
		$this->assertTrue( $this->item->validate() );
		$this->item = Items::get_instance()->update( $this->item );
		$pdf = Media::get_instance()->insert_attachment_from_blob( '%PDF-1.4', 'museum.pdf', $this->item->get_id() );
		$this->item->set_document_type( 'attachment' );
		$this->item->set_document( $pdf );
		add_filter( 'tainacan-extract-pdf-cover', function() {
			return file_get_contents( $this->image );
		} );
		$id = Items::get_instance()->get_thumbnail_id_from_document( $this->item );
		$this->assert_thumbnail( $id, '_x_' );
		$this->assertSame( [], $this->item->get_attachments() );
		wp_set_current_user( 0 );
		$this->assertContains( rest_do_request( '/wp/v2/media/' . $id )->get_status(), [ 401, 403, 404 ] );
		$request = new \WP_REST_Request( 'GET', '/wp/v2/media' );
		$request->set_param( 'include', [ $id ] );
		$this->assertSame( [], rest_do_request( $request )->get_data() );
	}

	public function test_published_item_in_a_private_collection_uses_the_protected_path() {
		$this->collection->set_status( 'private' );
		$this->assertTrue( $this->collection->validate() );
		\Tainacan\Repositories\Collections::get_instance()->update( $this->collection );
		$this->assertSame( 'publish', get_post_status( $this->item->get_id() ) );
		$id = Media::get_instance()->insert_attachment_from_file( $this->image, $this->item->get_id(), Media::ITEM_THUMBNAIL_CONTEXT );
		$this->assert_thumbnail( $id, '', '_x_' );
		$this->assertStringNotContainsString( '_x_', wp_get_attachment_url( $id ) );
		$this->assertSame( 200, rest_do_request( '/wp/v2/media/' . $id )->get_status() );
		$request = new \WP_REST_Request( 'GET', '/wp/v2/media' );
		$request->set_param( 'include', [ $id ] );
		$this->assertSame( [ $id ], wp_list_pluck( rest_do_request( $request )->get_data(), 'id' ) );
		wp_set_current_user( 0 );
		$this->assertSame( [], rest_do_request( $request )->get_data() );
		$this->assertContains( rest_do_request( '/wp/v2/media/' . $id )->get_status(), [ 401, 403, 404 ] );
	}

	private function fake_remote_image() {
		add_filter( 'pre_http_request', function( $response, $args, $url ) {
			if ( 'https://example.org/preview.jpg' !== $url ) {
				return $response;
			}
			if ( ! empty( $args['filename'] ) ) {
				copy( $this->image, $args['filename'] );
			}
			return [ 'headers' => [], 'response' => [ 'code' => 200 ], 'body' => '' ];
		}, 10, 3 );
	}

	public function test_oembed_thumbnail_is_created_once_in_the_item_folder() {
		$this->fake_remote_image();
		add_filter( 'pre_oembed_result', function() {
			return 'https://example.org/preview.jpg';
		} );
		$this->item->set_document_type( 'url' );
		$this->item->set_document( 'https://example.org/video' );
		$items = Items::get_instance();
		$id = $items->get_thumbnail_id_from_document( $this->item );
		$this->assert_thumbnail( $id );
		$this->assertEquals( $id, $items->get_thumbnail_id_from_document( $this->item ) );
	}

	public function test_no_thumbnail_is_generated_for_a_trashed_item() {
		$this->fake_remote_image();
		add_filter( 'pre_oembed_result', function() {
			return 'https://example.org/preview.jpg';
		} );
		$this->item->set_status( 'trash' );
		$this->item->set_document_type( 'url' );
		$this->item->set_document( 'https://example.org/video' );
		$this->assertNull( Items::get_instance()->get_thumbnail_id_from_document( $this->item ) );
	}

	public function test_youtube_preview_is_hidden_after_replacement() {
		$this->fake_remote_image();
		$import = new \Tainacan\Importer\Youtube_Importer();
		$import->add_transient( 'image_url', 'https://example.org/preview.jpg' );
		$import->after_inserted_item( $this->item, 0 );
		$this->assert_thumbnail( get_post_thumbnail_id( $this->item->get_id() ) );
		delete_post_thumbnail( $this->item->get_id() );
		$this->assertSame( [], $this->item->get_attachments() );
	}

	public function test_csv_replacing_attachments_preserves_the_thumbnail() {
		$previous = Media::get_instance()->insert_attachment_from_file( $this->image, $this->item->get_id(), Media::ITEM_THUMBNAIL_CONTEXT );
		$csv = new \Tainacan\Importer\CSV();
		$file = wp_upload_bits( 'photos.csv', null, "item,tainacan.jpg,codeispoetrywp.jpg\n" );
		$csv->set_tmp_file( $file['file'] );
		$csv->set_option( 'thumbnail_index', 1 );
		$csv->set_option( 'attachment_index', 2 );
		$csv->set_option( 'attachment_operation_type', 'REPLACE' );
		$csv->set_option( 'server_path', dirname( $this->image ) );
		$csv->add_transient( 'csv_last_pointer', 0 );
		$csv->after_inserted_item( $this->item, 0 );
		$this->assert_thumbnail( get_post_thumbnail_id( $this->item->get_id() ) );
		$this->assertCount( 1, $this->item->get_attachments() );
		$this->assert_thumbnail( $previous );
	}

	public function test_csv_replacing_a_thumbnail_preserves_the_original_gallery_photo() {
		$id = $this->item->get_id();
		$photo = Media::get_instance()->insert_attachment_from_file( $this->image, $id );
		set_post_thumbnail( $id, $photo );
		$csv = new \Tainacan\Importer\CSV();
		$file = wp_upload_bits( 'photos.csv', null, "item,tainacan.jpg\n" );
		$csv->set_tmp_file( $file['file'] );
		$csv->set_option( 'thumbnail_index', 1 );
		$csv->set_option( 'thumbnail_import_mode', 'replace' );
		$csv->set_option( 'server_path', dirname( $this->image ) );
		$csv->add_transient( 'csv_last_pointer', 0 );
		$csv->after_inserted_item( Items::get_instance()->fetch( $id ), 0 );
		$this->assert_thumbnail( get_post_thumbnail_id( $id ) );
		$this->assertSame( [ $photo ], wp_list_pluck( $this->item->get_attachments(), 'ID' ) );
	}

	public function test_internal_thumbnail_uses_its_explicit_parent_even_with_a_request_post_id() {
		$_REQUEST['post_id'] = $this->collection->get_id();
		try {
			$id = Media::get_instance()->insert_attachment_from_file( $this->image, $this->item->get_id(), 'tainacan-item-thumbnail' );
		} finally {
			unset( $_REQUEST['post_id'] );
		}
		$this->assert_thumbnail( $id );
	}

	public function test_failed_thumbnail_upload_does_not_redirect_the_next_upload() {
		$before = wp_get_upload_dir()['path'];
		$result = Media::get_instance()->insert_attachment_from_blob( '', '', $this->item->get_id(), 'tainacan-item-thumbnail' );
		$this->assertFalse( $result );
		$this->assertSame( $before, wp_get_upload_dir()['path'] );
	}

	public function test_picker_includes_only_the_current_legacy_image_and_item_images() {
		$media = Media::get_instance();
		$item_id = $this->item->get_id();
		$legacy = $media->insert_attachment_from_file( $this->image );
		$other = $media->insert_attachment_from_file( $this->image );
		$photo = $media->insert_attachment_from_file( $this->image, $item_id );
		set_post_thumbnail( $item_id, $legacy );
		$args = [
			'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image',
			'post_parent' => $item_id, 'fields' => 'ids', 'posts_per_page' => 1, 'orderby' => 'ID', 'order' => 'ASC',
		];
		$_REQUEST['query']['tainacan_item_thumbnail'] = $other;
		try {
			$query = new \WP_Query( apply_filters( 'ajax_query_attachments_args', $args ) );
			$this->assertSame( [ $legacy ], $query->posts );
			$this->assertEquals( 2, $query->found_posts );
			$next = new \WP_Query( apply_filters( 'ajax_query_attachments_args', [ 'paged' => 2 ] + $args ) );
			$this->assertSame( [ $photo ], $next->posts );
			set_post_thumbnail( $item_id, $photo );
			$query = new \WP_Query( apply_filters( 'ajax_query_attachments_args', $args ) );
			$this->assertSame( [ $photo ], $query->posts );
			$this->assertEquals( 1, $query->found_posts );
			wp_set_current_user( 0 );
			$query = new \WP_Query( apply_filters( 'ajax_query_attachments_args', $args ) );
			$this->assertSame( [], $query->posts );
		} finally {
			unset( $_REQUEST['query'] );
		}
		$this->assertSame( $args, apply_filters( 'ajax_query_attachments_args', $args ) );
	}

	private function crop( $source ) {
		$_POST = [
			'id' => $source, 'item_id' => $this->item->get_id(),
			'cropDetails' => [ 'x1' => 0, 'y1' => 0, 'width' => 50, 'height' => 50 ],
		];
		$_REQUEST['nonce'] = wp_create_nonce( 'image_editor-' . $source );
		add_filter( 'wp_doing_ajax', '__return_true' );
		add_filter( 'wp_die_ajax_handler', function() {
			return function() {
				throw new \RuntimeException( 'End AJAX request' );
			};
		} );
		ob_start();
		try {
			do_action( 'wp_ajax_tainacan-crop-item-thumbnail' );
		} catch ( \RuntimeException $error ) {
			$this->assertSame( 'End AJAX request', $error->getMessage() );
		} finally {
			$data = json_decode( ob_get_clean(), true );
			unset( $_REQUEST['nonce'] );
			$_POST = [];
		}
		$this->assertIsArray( $data );
		return $data;
	}

	public function test_crop_preserves_source_and_stores_only_the_new_preview_in_the_item() {
		$id = $this->item->get_id();
		$original = Media::get_instance()->insert_attachment_from_file( $this->image, $id );
		$hash = md5_file( get_attached_file( $original ) );
		$result = $this->crop( $original );
		$this->assertTrue( $result['success'] );
		$this->assert_thumbnail( $result['data']['id'] );
		$this->assertSame( $hash, md5_file( get_attached_file( $original ) ) );
		$this->assertSame( [ $original ], wp_list_pluck( $this->item->get_attachments(), 'ID' ) );
	}

	public function test_crop_only_allows_unattached_images_when_they_are_the_current_thumbnail() {
		update_option( 'uploads_use_yearmonth_folders', 0 );
		$legacy = Media::get_instance()->insert_attachment_from_file( $this->image );
		$this->assertFalse( $this->crop( $legacy )['success'] );
		set_post_thumbnail( $this->item->get_id(), $legacy );
		$result = $this->crop( $legacy );
		$this->assertTrue( $result['success'] );
		$this->assert_thumbnail( $result['data']['id'] );
		$this->assertSame( $result['data']['url'], get_post_field( 'guid', $result['data']['id'], 'raw' ) );
		$this->assertEquals( 0, wp_get_post_parent_id( $legacy ) );
		wp_set_current_user( 0 );
		$this->assertFalse( $this->crop( $legacy )['success'] );
	}
}
