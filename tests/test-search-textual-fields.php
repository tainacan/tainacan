<?php

namespace Tainacan\Tests;

/**
 * Textual search honors which fields a collection leaves included.
 *
 * @group search
 */
class Test_Search_Textual_Fields extends TAINACAN_UnitTestCase {

	private function collection( $name = 'Textual fields' ) {
		return $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => $name,
				'status' => 'publish',
			),
			true
		);
	}

	private function item( $collection, $title, $args = array() ) {
		return $this->tainacan_entity_factory->create_entity(
			'item',
			array_merge(
				array(
					'title'      => $title,
					'status'     => 'publish',
					'collection' => $collection,
				),
				$args
			),
			true
		);
	}

	private function text_metadatum( $collection, $name, $status = 'publish' ) {
		return $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => $name,
				'status'        => $status,
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
			),
			true
		);
	}

	private function item_ids( $collections, $search ) {
		if ( $collections instanceof \Tainacan\Entities\Collection ) {
			$collections = array( $collections );
		}
		$post_types = array();
		foreach ( $collections as $collection ) {
			$post_types[] = $collection->get_db_identifier();
		}
		$query = new \WP_Query(
			array(
				'post_type'      => $post_types,
				's'              => $search,
				'sentence'       => false,
				'posts_per_page' => -1,
				'post_status'    => 'publish',
				'fields'         => 'ids',
			)
		);
		$ids = array_map( 'intval', $query->posts );
		sort( $ids );
		return $ids;
	}

	private function exclude_from_textual_search( $metadatum ) {
		$metadatum->set_include_in_textual_search( 'no' );
		$this->assertTrue( $metadatum->validate(), wp_json_encode( $metadatum->get_errors() ) );
		\Tainacan\Repositories\Metadata::get_instance()->update( $metadatum );
	}

	public function test_missing_switch_keeps_the_current_fields() {
		$collection = $this->collection();
		$metadatum  = $this->text_metadatum( $collection, 'Notes' );
		$item       = $this->item( $collection, 'plain title', array( 'description' => 'plain description' ) );
		$this->tainacan_item_metadata_factory->create_item_metadata( $item, $metadatum, 'hidden zebra note' );

		$this->assertSame( 'yes', $metadatum->get_include_in_textual_search() );
		$this->assertSame( 'yes', $collection->get_item_include_document_content_in_textual_search() );
		$this->assertContains( $item->get_id(), $this->item_ids( $collection, 'zebra' ) );
		$this->assertContains( $item->get_id(), $this->item_ids( $collection, 'plain title' ) );
		$this->assertContains( $item->get_id(), $this->item_ids( $collection, 'plain description' ) );
	}

	public function test_metadatum_switched_off_does_not_match() {
		$collection = $this->collection();
		$kept       = $this->text_metadatum( $collection, 'Kept' );
		$dropped    = $this->text_metadatum( $collection, 'Dropped' );
		$kept_item  = $this->item( $collection, 'kept item' );
		$dropped_item = $this->item( $collection, 'dropped item' );
		$this->tainacan_item_metadata_factory->create_item_metadata( $kept_item, $kept, 'maracatu value' );
		$this->tainacan_item_metadata_factory->create_item_metadata( $dropped_item, $dropped, 'maracatu value' );

		$dropped->set_allow_advanced_search( 'yes' );
		$this->exclude_from_textual_search( $dropped );

		$ids = $this->item_ids( $collection, 'maracatu' );
		$this->assertContains( $kept_item->get_id(), $ids );
		$this->assertNotContains( $dropped_item->get_id(), $ids );
		$this->assertSame( 'yes', $dropped->get_allow_advanced_search() );
	}

	public function test_disabled_metadatum_switched_off_does_not_match() {
		$collection = $this->collection();
		$metadatum  = $this->text_metadatum( $collection, 'Disabled notes' );
		$item       = $this->item( $collection, 'disabled host' );
		$this->tainacan_item_metadata_factory->create_item_metadata( $item, $metadatum, 'capoeira value' );

		$collection->set_metadata_order(
			array(
				array(
					'id'      => $metadatum->get_id(),
					'enabled' => false,
				),
			)
		);
		$this->assertTrue( $collection->validate(), wp_json_encode( $collection->get_errors() ) );
		\Tainacan\Repositories\Collections::get_instance()->update( $collection );
		$this->assertContains( $item->get_id(), $this->item_ids( $collection, 'capoeira' ) );

		$this->exclude_from_textual_search( $metadatum );
		$this->assertNotContains( $item->get_id(), $this->item_ids( $collection, 'capoeira' ) );
	}

	public function test_taxonomy_switched_off_does_not_match_term_names() {
		$collection = $this->collection();
		$taxonomy   = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'            => 'Subjects',
				'status'          => 'publish',
				'allow_insert'    => 'yes',
				'collections_ids' => array( $collection->get_id() ),
			),
			true
		);
		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'Subject',
				'status'                => 'publish',
				'collection'            => $collection,
				'metadata_type'         => 'Tainacan\Metadata_Types\Taxonomy',
				'metadata_type_options' => array(
					'taxonomy_id'     => $taxonomy->get_id(),
					'allow_new_terms' => 'yes',
				),
			),
			true
		);
		$term = $this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $taxonomy->get_db_identifier(),
				'name'     => 'ciranda',
				'user'     => get_current_user_id(),
			),
			true
		);
		$item = $this->item( $collection, 'taxonomy host' );
		$item_metadata = $this->tainacan_item_metadata_factory->create_item_metadata( $item, $metadatum, 'ciranda' );
		$this->assertTrue( $item_metadata->validate(), wp_json_encode( $item_metadata->get_errors() ) );

		$this->assertContains( $item->get_id(), $this->item_ids( $collection, 'ciranda' ) );
		$this->exclude_from_textual_search( $metadatum );
		$this->assertNotContains( $item->get_id(), $this->item_ids( $collection, 'ciranda' ) );
	}

	public function test_relationship_switched_off_does_not_match_the_related_item() {
		$collection   = $this->collection();
		$related      = $this->item( $collection, 'maracatu target' );
		$host         = $this->item( $collection, 'relationship host' );
		$relationship = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'Links',
				'status'                => 'publish',
				'collection'            => $collection,
				'metadata_type'         => 'Tainacan\Metadata_Types\Relationship',
				'multiple'              => 'yes',
				'metadata_type_options' => array(
					'collection_id' => $collection->get_id(),
					'search'        => $collection->get_core_title_metadatum()->get_id(),
				),
			),
			true
		);
		$item_metadata = $this->tainacan_item_metadata_factory->create_item_metadata( $host, $relationship, array( (int) $related->get_id() ) );
		$this->assertTrue( $item_metadata->validate(), wp_json_encode( $item_metadata->get_errors() ) );

		$this->assertContains( $host->get_id(), $this->item_ids( $collection, 'maracatu' ) );
		$this->exclude_from_textual_search( $relationship );
		$this->assertNotContains( $host->get_id(), $this->item_ids( $collection, 'maracatu' ) );
		$this->assertContains( $related->get_id(), $this->item_ids( $collection, 'maracatu' ) );
	}

	public function test_user_switched_off_does_not_match_the_stored_user_id() {
		$collection = $this->collection();
		$user_id    = $this->factory()->user->create(
			array(
				'role'         => 'subscriber',
				'display_name' => 'Searchable Person',
			)
		);
		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Responsible',
				'status'        => 'publish',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\User',
			),
			true
		);
		$item = $this->item( $collection, 'user host' );
		$item_metadata = $this->tainacan_item_metadata_factory->create_item_metadata( $item, $metadatum, $user_id );
		$this->assertTrue( $item_metadata->validate(), wp_json_encode( $item_metadata->get_errors() ) );

		$this->assertContains( $item->get_id(), $this->item_ids( $collection, (string) $user_id ) );
		$this->exclude_from_textual_search( $metadatum );
		$this->assertNotContains( $item->get_id(), $this->item_ids( $collection, (string) $user_id ) );
	}

	public function test_core_fields_can_be_left_out_per_collection() {
		$first  = $this->collection( 'First' );
		$second = $this->collection( 'Second' );
		$first_item  = $this->item( $first, 'uniquealpha', array( 'description' => 'sharedbravo' ) );
		$second_item = $this->item( $second, 'uniquealpha', array( 'description' => 'sharedbravo' ) );

		$this->exclude_from_textual_search( $first->get_core_title_metadatum() );
		$this->exclude_from_textual_search( $first->get_core_description_metadatum() );

		$this->assertContains( $first_item->get_id(), $this->item_ids( $first, 'uniquealpha' ) );
		$this->assertNotContains( $first_item->get_id(), $this->item_ids( $first, 'sharedbravo' ) );

		$repository = $this->item_ids( array( $first, $second ), 'uniquealpha' );
		$this->assertContains( $first_item->get_id(), $repository );
		$this->assertContains( $second_item->get_id(), $repository );

		$descriptions = $this->item_ids( array( $first, $second ), 'sharedbravo' );
		$this->assertNotContains( $first_item->get_id(), $descriptions );
		$this->assertContains( $second_item->get_id(), $descriptions );
	}

	public function test_child_collection_uses_its_own_description_switch() {
		$parent = $this->collection( 'Parent' );
		$child  = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Child',
				'status' => 'publish',
				'parent' => $parent->get_id(),
			),
			true
		);
		$parent_item = $this->item( $parent, 'parent host', array( 'description' => 'parentonlydelta' ) );
		$child_item  = $this->item( $child, 'child host', array( 'description' => 'childonlydelta' ) );

		$this->exclude_from_textual_search( $parent->get_core_description_metadatum() );

		$this->assertNotContains( $parent_item->get_id(), $this->item_ids( $parent, 'parentonlydelta' ) );
		$this->assertContains( $child_item->get_id(), $this->item_ids( $child, 'childonlydelta' ) );

		$repository = $this->item_ids( array( $parent, $child ), 'childonlydelta' );
		$this->assertContains( $child_item->get_id(), $repository );
		$this->assertNotContains( $parent_item->get_id(), $this->item_ids( array( $parent, $child ), 'parentonlydelta' ) );
	}

	public function test_document_content_switched_off_does_not_match() {
		$collection = $this->collection();
		$indexed    = $this->item( $collection, 'indexed host' );
		$url_item   = $this->item( $collection, 'url host' );
		update_post_meta( $indexed->get_id(), \Tainacan\Media::$content_index_meta, 'extracted frevo text' );

		$url_item->set_document_type( 'url' );
		$url_item->set_document( 'https://archive.example.org/frevo-page' );
		$this->assertTrue( $url_item->validate(), wp_json_encode( $url_item->get_errors() ) );
		\Tainacan\Repositories\Items::get_instance()->insert( $url_item );

		$this->assertContains( $indexed->get_id(), $this->item_ids( $collection, 'frevo' ) );
		$this->assertContains( $url_item->get_id(), $this->item_ids( $collection, 'frevo-page' ) );

		$collection->set_item_include_document_content_in_textual_search( 'no' );
		$this->assertTrue( $collection->validate(), wp_json_encode( $collection->get_errors() ) );
		\Tainacan\Repositories\Collections::get_instance()->update( $collection );

		$this->assertNotContains( $indexed->get_id(), $this->item_ids( $collection, 'frevo' ) );
		$this->assertNotContains( $url_item->get_id(), $this->item_ids( $collection, 'frevo-page' ) );
	}

	public function test_elasticpress_fields_follow_the_same_switches() {
		$first  = $this->collection( 'Elastic first' );
		$second = $this->collection( 'Elastic second' );
		$kept   = $this->text_metadatum( $first, 'Kept field' );
		$dropped = $this->text_metadatum( $first, 'Dropped field' );
		$this->exclude_from_textual_search( $dropped );
		$this->exclude_from_textual_search( $first->get_core_title_metadatum() );
		$first->set_item_include_document_content_in_textual_search( 'no' );
		$this->assertTrue( $first->validate(), wp_json_encode( $first->get_errors() ) );
		\Tainacan\Repositories\Collections::get_instance()->update( $first );

		$single = \Tainacan\Integrations\Elastic_Press::textual_search_configuration( array( $first->get_db_identifier() ) );
		$this->assertContains( 'post_title', $single['search_fields'] );
		$this->assertContains( 'post_content', $single['search_fields'] );
		$this->assertContains( 'post_excerpt', $single['search_fields'] );
		$this->assertContains( (string) $kept->get_id(), $single['search_fields']['meta'] );
		$this->assertNotContains( (string) $dropped->get_id(), $single['search_fields']['meta'] );

		$relationship = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'Elastic links',
				'status'                => 'publish',
				'collection'            => $first,
				'metadata_type'         => 'Tainacan\Metadata_Types\Relationship',
				'metadata_type_options' => array(
					'collection_id' => $first->get_id(),
					'search'        => $first->get_core_title_metadatum()->get_id(),
				),
			),
			true
		);
		$user = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Elastic user',
				'status'        => 'publish',
				'collection'    => $first,
				'metadata_type' => 'Tainacan\Metadata_Types\User',
			),
			true
		);
		$with_links = \Tainacan\Integrations\Elastic_Press::textual_search_configuration( array( $first->get_db_identifier() ) );
		$this->assertContains( (string) $relationship->get_id(), $with_links['search_fields']['meta'] );
		$this->assertContains( (string) $user->get_id(), $with_links['search_fields']['meta'] );
		$this->exclude_from_textual_search( $relationship );
		$this->exclude_from_textual_search( $user );
		$without_links = \Tainacan\Integrations\Elastic_Press::textual_search_configuration( array( $first->get_db_identifier() ) );
		$this->assertNotContains( (string) $relationship->get_id(), $without_links['search_fields']['meta'] );
		$this->assertNotContains( (string) $user->get_id(), $without_links['search_fields']['meta'] );
		$this->assertNotContains( \Tainacan\Media::$content_index_meta, $single['search_fields']['meta'] );
		$this->assertFalse( $single['rewrite'] );

		$mixed = \Tainacan\Integrations\Elastic_Press::textual_search_configuration(
			array( $first->get_db_identifier(), $second->get_db_identifier() )
		);
		$this->assertContains( 'post_title', $mixed['search_fields'] );
		$this->assertTrue( $mixed['rewrite'] );

		$formatted = \Tainacan\Integrations\Elastic_Press::restrict_formatted_query_to_collections(
			array(
				'query' => array(
					'bool' => array(
						'must' => array(
							array(
								'multi_match' => array(
									'query'  => 'alpha',
									'fields' => array(
										'post_title',
										'post_content',
										'post_excerpt',
										'meta.' . $kept->get_id() . '.value',
										'meta.' . \Tainacan\Media::$content_index_meta . '.value',
									),
								),
							),
						),
					),
				),
			),
			$mixed
		);

		$first_fields  = $formatted['query']['bool']['should'][0]['bool']['must'][0]['bool']['must'][0]['multi_match']['fields'];
		$second_fields = $formatted['query']['bool']['should'][1]['bool']['must'][0]['bool']['must'][0]['multi_match']['fields'];
		$this->assertContains( 'post_title', $first_fields );
		$this->assertContains( 'post_content', $first_fields );
		$this->assertNotContains( 'meta.' . \Tainacan\Media::$content_index_meta . '.value', $first_fields );
		$this->assertContains( 'post_title', $second_fields );
		$this->assertContains( 'meta.' . \Tainacan\Media::$content_index_meta . '.value', $second_fields );
		$this->assertSame( $first->get_db_identifier(), $formatted['query']['bool']['should'][0]['bool']['filter'][0]['term']['post_type.raw'] );
	}
}
