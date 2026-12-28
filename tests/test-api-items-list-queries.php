<?php

namespace Tainacan\Tests;

/**
 * Work done per item when the admin lists items (fetch_only + context=edit).
 *
 * @group api
 * @group queries
 */
class TAINACAN_REST_Items_List_Queries extends TAINACAN_UnitApiTestCase {

	private function create_collection_with_items( $total ) {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array( 'name' => 'Items list', 'status' => 'publish' ),
			true
		);

		$attachment_ids = [];
		for ( $i = 0; $i < $total; $i++ ) {
			$item = $this->tainacan_entity_factory->create_entity(
				'item',
				array( 'title' => 'Item ' . $i, 'collection' => $collection, 'status' => 'publish' ),
				true
			);
			$attachment_id = self::factory()->attachment->create_object(
				'document-' . $i . '.pdf',
				$item->get_id(),
				array( 'post_mime_type' => 'application/pdf', 'post_type' => 'attachment' )
			);
			update_post_meta( $item->get_id(), 'document_type', 'attachment' );
			update_post_meta( $item->get_id(), 'document', $attachment_id );
			$attachment_ids[] = $attachment_id;
		}

		return [ $collection, $attachment_ids ];
	}

	private function list_items_as_admin( $collection ) {
		$request = new \WP_REST_Request( 'GET', $this->namespace . '/collection/' . $collection->get_id() . '/items' );
		$request->set_query_params( [
			'fetch_only' => 'title,thumbnail',
			'context'    => 'edit',
			'perpage'    => 12,
		] );
		return $this->server->dispatch( $request );
	}

	public function test_related_item_filter_is_registered_once_per_request() {
		list( $collection ) = $this->create_collection_with_items( 5 );

		global $wp_filter;
		$count = function () use ( &$wp_filter ) {
			if ( ! isset( $wp_filter['tainacan_add_related_item'] ) ) {
				return 0;
			}
			return array_sum( array_map( 'count', $wp_filter['tainacan_add_related_item']->callbacks ) );
		};

		$before   = $count();
		$response = $this->list_items_as_admin( $collection );

		$this->assertEquals( 200, $response->get_status() );
		$this->assertCount( 5, $response->get_data()['items'] );
		$this->assertLessThanOrEqual( 1, $count() - $before, 'The filter must not be added once per item.' );
	}

	public function test_document_attachments_are_not_read_one_by_one() {
		list( $collection, $attachment_ids ) = $this->create_collection_with_items( 6 );

		wp_cache_flush();

		$single_reads = [];
		$watch        = function ( $query ) use ( &$single_reads ) {
			if ( preg_match( '/^\s*SELECT \* FROM \S*posts WHERE ID = (\d+)/i', $query, $matches ) ) {
				$single_reads[] = (int) $matches[1];
			}
			return $query;
		};
		add_filter( 'query', $watch );
		$response = $this->list_items_as_admin( $collection );
		remove_filter( 'query', $watch );

		$this->assertEquals( 200, $response->get_status() );
		$this->assertCount( 6, $response->get_data()['items'] );
		$this->assertSame(
			[],
			array_values( array_intersect( $single_reads, $attachment_ids ) ),
			'Document attachments must be loaded with the page, not one query per item.'
		);
		$this->assertEquals( 'application/pdf', $response->get_data()['items'][0]['document_mimetype'] );
	}
}
