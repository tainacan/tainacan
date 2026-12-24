<?php

namespace Tainacan\Tests;

/**
 * @group api
 */
class TAINACAN_REST_Items_Submission extends TAINACAN_UnitApiTestCase {
	private $col_user_anonymous;
	private $col_user_logged;
	private $collections_metadatum;
	
	function setUp(): void {
		parent::setUp();

		// collections:
		$this->col_user_anonymous = $this->tainacan_entity_factory->create_entity(
			'collection',
			[
				'name'        => 'Col-1',
				'description' => 'Col-1',
				'status'      => 'publish',
				'submission_anonymous_user' => 'yes',
				'allows_submission' => 'yes'
			],
			true
		);

		$this->col_user_logged = $this->tainacan_entity_factory->create_entity(
			'collection',
			[
				'name'        => 'Col-2',
				'description' => 'Col-2',
				'status'      => 'publish',
				'submission_anonymous_user' => 'no',
				'allows_submission' => 'yes'
			],
			true
		);

		$this->collections_metadatum = array(
			$this->col_user_anonymous->get_id() => $this->create_metadatum($this->col_user_anonymous),
			$this->col_user_logged->get_id() => $this->create_metadatum($this->col_user_logged)
		);
	}

	function tearDown(): void {
		$this->remove_added_uploads();
		parent::tearDown();
	}

	private function create_metadatum(&$collection) {
		$tax = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name'   => 'tax_test',
				'collections' => [$collection],
				'status' => 'publish'
			),
			true
		);

		$this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $tax->get_db_identifier(),
				'name'     => 'term-1',
			),
			true
		);

		$this->tainacan_entity_factory->create_entity(
			'term',
			array(
				'taxonomy' => $tax->get_db_identifier(),
				'name'     => 'term-2',
			),
			true
		);

		$metadatum_compound = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'metadatum_compound',
				'status'        => 'publish',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Compound',
			),
			true
		);

		$metadatum_child1 = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'metadatum_child1',
				'status'        => 'publish',
				'collection'    => $collection,
				'parent'        => $metadatum_compound->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
			),
			true
		);

		$metadatum_child2 = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'metadatum_child2',
				'status'        => 'publish',
				'collection'    => $collection,
				'parent'        => $metadatum_compound->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
			),
			true
		);

		$metadatum_compound_multiple = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'metadatum_compound_multiple',
				'status'        => 'publish',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Compound',
				'multiple'      => 'yes'
			),
			true
		);

		$metadatum_child1_multiple = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'metadatum_child1_multiple',
				'status'        => 'publish',
				'collection'    => $collection,
				'parent'        => $metadatum_compound_multiple->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
			),
			true
		);

		$metadatum_child2_multiple = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'metadatum_child2_multiple',
				'status'        => 'publish',
				'collection'    => $collection,
				'parent'        => $metadatum_compound_multiple->get_id(),
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
			),
			true
		);

		$metadatum = array(
			'text' => $this->tainacan_entity_factory->create_entity(
				'metadatum',
				array(
					'name'          => 'text',
					'status'        => 'publish',
					'collection'    => $collection,
					'metadata_type' => 'Tainacan\Metadata_Types\Text',
				),
				true
			)->get_id(),
			
			'textarea' => $this->tainacan_entity_factory->create_entity(
				'metadatum',
				array(
					'name'          => 'textarea',
					'status'        => 'publish',
					'collection'    => $collection,
					'metadata_type' => 'Tainacan\Metadata_Types\Textarea',
				),
				true
			)->get_id(),

			'numeric' => $this->tainacan_entity_factory->create_entity(
				'metadatum',
				array(
					'name'          => 'numeric',
					'status'        => 'publish',
					'collection'    => $collection,
					'metadata_type' => 'Tainacan\Metadata_Types\Numeric',
				),
				true
			)->get_id(),

			'date' => $this->tainacan_entity_factory->create_entity(
				'metadatum',
				array(
					'name'          => 'date',
					'status'        => 'publish',
					'collection'    => $collection,
					'metadata_type' => 'Tainacan\Metadata_Types\Date',
				),
				true
			)->get_id(),

			'selectbox' => $this->tainacan_entity_factory->create_entity(
				'metadatum',
				array(
					'name'          => 'selectbox',
					'status'        => 'publish',
					'collection'    => $collection,
					'metadata_type' => 'Tainacan\Metadata_Types\Selectbox',
					'metadata_type_options' => [
						'options' => ['op1', 'op2', 'op3']
					]
				),
				true
			)->get_id(),

			'taxonomy' => $this->tainacan_entity_factory->create_entity(
				'metadatum',
				array(
					'name'          => 'taxonomy',
					'status'        => 'publish',
					'collection'    => $collection,
					'metadata_type' => 'Tainacan\Metadata_Types\Taxonomy',
					'metadata_type_options' => [
						'taxonomy_id' => $tax->get_id(),
						'allow_new_terms' => 'no'
					],
				),
				true
			)->get_id(),

			'compound' => [
				'parent' => $metadatum_compound->get_id(),
				'childrens' => [
					$metadatum_child1->get_id(),
					$metadatum_child2->get_id()
				]
			],

			'compound_multiple' => [
				'parent' => $metadatum_compound_multiple->get_id(),
				'childrens' => [
					$metadatum_child1_multiple->get_id(),
					$metadatum_child2_multiple->get_id()
				]
			]
		);
		//relationship?
		//user?
		return $metadatum;
	}

	public function test_submission_item_user_anonymous() {
		wp_logout();
		$this->assertEquals($this->col_user_anonymous->get_submission_anonymous_user(), 'yes');
		$this->assertEquals($this->col_user_logged->get_submission_anonymous_user(), 'no');

		$metadatums = $this->collections_metadatum[$this->col_user_anonymous->get_id()];

		$item_json = json_encode([
			'title'       => 'Item submission',
			'description' => 'one item send by submission',
			'metadata'    => array(
				[
					'metadatum_id' => $metadatums['text'],
					'value' => 'Text submission'
				],
				[
					'metadatum_id' => $metadatums['textarea'],
					'value' => 'textarea submission'
				],
				[
					'metadatum_id' => $metadatums['date'],
					'value' => '2020-12-31'
				],
				[
					'metadatum_id' => $metadatums['numeric'],
					'value' => 10
				],
				[
					'metadatum_id' => $metadatums['selectbox'],
					'value' => 'op2'
				],
				[
					'metadatum_id' => $metadatums['taxonomy'],
					'value' => 'term-1'
				],
				[
					'metadatum_id' => $metadatums['compound']['parent'],
					'value' => [
						['metadatum_id' => $metadatums['compound']['childrens'][0], 'value' => 'metadatum_child1'],
						['metadatum_id' => $metadatums['compound']['childrens'][1], 'value' => 'metadatum_child2']
					]
				],
				[
					'metadatum_id' => $metadatums['compound_multiple']['parent'],
					'value' => [
						[
							['metadatum_id' => $metadatums['compound_multiple']['childrens'][0], 'value' => 'metadatum_child1_multiple_row_1'],
							['metadatum_id' => $metadatums['compound_multiple']['childrens'][1], 'value' => 'metadatum_child2_multiple_row_1']
						],
						[
							['metadatum_id' => $metadatums['compound_multiple']['childrens'][0], 'value' => 'metadatum_child1_multiple_row_2'],
							['metadatum_id' => $metadatums['compound_multiple']['childrens'][1], 'value' => 'metadatum_child2_multiple_row_2']
						]
						
					]
				]
			)
		]);

		$request  = new \WP_REST_Request('POST', $this->namespace . '/collection/' . $this->col_user_anonymous->get_id() . '/items/submission');
		$request->set_body($item_json);

		$response = $this->server->dispatch($request);
		$this->assertEquals(201, $response->get_status());
		$data = $response->get_data();

		$request  = new \WP_REST_Request('POST', $this->namespace . '/collection/' . $this->col_user_logged->get_id() . '/items/submission');
		$response = $this->server->dispatch($request);
		$this->assertEquals(401, $response->get_status());
	}

	public function test_submission_item_user_logged() {
		// echo "user_id" . $this->user_id;
		$this->assertEquals($this->col_user_anonymous->get_submission_anonymous_user(), 'yes');
		$this->assertEquals($this->col_user_logged->get_submission_anonymous_user(), 'no');

		$metadatums = $this->collections_metadatum[$this->col_user_anonymous->get_id()];
		$item_json = json_encode([
			'title'       => 'Item submission',
			'description' => 'one item send by submission',
			'metadata'    => array(
				[
					'metadatum_id' => $metadatums['text'],
					'value' => 'Text submission'
				],
				[
					'metadatum_id' => $metadatums['numeric'],
					'value' => 10
				]
			)
		]);

		$request  = new \WP_REST_Request('POST', $this->namespace . '/collection/' . $this->col_user_anonymous->get_id() . '/items/submission');
		$request->set_body($item_json);

		$response = $this->server->dispatch($request);
		$this->assertEquals(201, $response->get_status());
		$data = $response->get_data();


		$metadatums = $this->collections_metadatum[$this->col_user_logged->get_id()];
		$item_json = json_encode([
			'title'       => 'Item submission',
			'description' => 'one item send by submission',
			'metadata'    => array(
				[
					'metadatum_id' => $metadatums['text'],
					'value' => 'Text submission'
				],
				[
					'metadatum_id' => $metadatums['numeric'],
					'value' => 10
				]
			)
		]);

		$request  = new \WP_REST_Request('POST', $this->namespace . '/collection/' . $this->col_user_logged->get_id() . '/items/submission');
		$request->set_body($item_json);
		$response = $this->server->dispatch($request);
		$this->assertEquals(201, $response->get_status());
	}

	public function test_submission_item_finish_with_files() {
		$collection_id = $this->col_user_logged->get_id();
		$metadatums    = $this->collections_metadatum[ $collection_id ];

		$item_json = wp_json_encode(
			array(
				'title'       => 'Item submission with files',
				'description' => 'Item sent by submission with document, thumbnail and attachments',
				'metadata'    => array(
					array(
						'metadatum_id' => $metadatums['text'],
						'value'        => 'Text submission',
					),
					array(
						'metadatum_id' => $metadatums['numeric'],
						'value'        => 10,
					),
				),
			)
		);

		$request = new \WP_REST_Request( 'POST', $this->namespace . '/collection/' . $collection_id . '/items/submission' );
		$request->set_body( $item_json );
		$response = $this->server->dispatch( $request );
		$this->assertEquals( 201, $response->get_status() );

		$submission_data = $response->get_data();
		$submission_id   = $submission_data['id'];

		$doc_tmp   = sys_get_temp_dir() . '/document-file.jpg';
		$thumb_tmp = sys_get_temp_dir() . '/custom-thumb.jpg';
		$attach_b  = sys_get_temp_dir() . '/beta-attachment.jpg';
		$attach_a  = sys_get_temp_dir() . '/alpha-attachment.jpg';

		copy( './tests/attachment/tainacan.jpg', $doc_tmp );
		copy( './tests/attachment/codeispoetrywp.jpg', $thumb_tmp );
		copy( './tests/attachment/codeispoetrywp.jpg', $attach_b );
		copy( './tests/attachment/tainacan.jpg', $attach_a );

		$finish_request = new \WP_REST_Request(
			'POST',
			$this->namespace . '/collection/' . $collection_id . '/items/submission/' . $submission_id . '/finish'
		);
		$finish_request->set_file_params(
			array(
				'document'    => array(
					'name'     => 'document-file.jpg',
					'type'     => 'image/jpeg',
					'tmp_name' => $doc_tmp,
					'error'    => 0,
					'size'     => filesize( $doc_tmp ),
				),
				'thumbnail'   => array(
					'name'     => 'custom-thumb.jpg',
					'type'     => 'image/jpeg',
					'tmp_name' => $thumb_tmp,
					'error'    => 0,
					'size'     => filesize( $thumb_tmp ),
				),
				'attachments' => array(
					'name'     => array( 'beta-attachment.jpg', 'alpha-attachment.jpg' ),
					'type'     => array( 'image/jpeg', 'image/jpeg' ),
					'tmp_name' => array( $attach_b, $attach_a ),
					'error'    => array( 0, 0 ),
					'size'     => array( filesize( $attach_b ), filesize( $attach_a ) ),
				),
			)
		);

		$finish_response = $this->server->dispatch( $finish_request );
		$this->assertEquals( 201, $finish_response->get_status() );
		$this->assertFalse( isset( $GLOBALS['TAINACAN_UPLOADING_ATTACHMENT_TO_POST'] ) );

		$finish_data = $finish_response->get_data();
		$item        = \Tainacan\Repositories\Items::get_instance()->fetch( (int) $finish_data['id'] );
		$this->assertInstanceOf( \Tainacan\Entities\Item::class, $item );

		$expected_item_folder = 'tainacan-items/' . $collection_id . '/_x_' . $item->get_id();

		// verify document upload, original filename/title (no uniqid prefix), and Private_Files directory
		$this->assertEquals( 'attachment', $item->get_document_type() );
		$document_id   = (int) $item->get_document();
		$document_post = get_post( $document_id );
		$this->assertNotNull( $document_post );
		$this->assertEquals( $item->get_id(), $document_post->post_parent );
		$this->assertEquals( 'document-file', $document_post->post_title );
		$this->assertEquals( 'document-file.jpg', wp_basename( get_attached_file( $document_id ) ) );
		$this->assertStringContainsString( $expected_item_folder, get_attached_file( $document_id ) );

		// verify thumbnail upload stays in standard WP uploads directory (post_parent = 0)
		$thumbnail_id   = (int) $item->get__thumbnail_id();
		$thumbnail_post = get_post( $thumbnail_id );
		$this->assertNotNull( $thumbnail_post );
		$this->assertEquals( 0, $thumbnail_post->post_parent );
		$this->assertEquals( 'custom-thumb', $thumbnail_post->post_title );
		$this->assertEquals( 'custom-thumb.jpg', wp_basename( get_attached_file( $thumbnail_id ) ) );
		$this->assertStringNotContainsString( 'tainacan-items', get_attached_file( $thumbnail_id ) );

		// verify attachments preserve original filenames/titles, are sorted alphabetically, and use Private_Files directory
		$attachments = $item->get_attachments();
		$this->assertCount( 2, $attachments );
		$this->assertEquals( 'alpha-attachment', $attachments[0]->post_title );
		$this->assertEquals( 'alpha-attachment.jpg', wp_basename( get_attached_file( $attachments[0]->ID ) ) );
		$this->assertStringContainsString( $expected_item_folder, get_attached_file( $attachments[0]->ID ) );

		$this->assertEquals( 'beta-attachment', $attachments[1]->post_title );
		$this->assertEquals( 'beta-attachment.jpg', wp_basename( get_attached_file( $attachments[1]->ID ) ) );
		$this->assertStringContainsString( $expected_item_folder, get_attached_file( $attachments[1]->ID ) );
	}

	public function test_anonymous_submission_finish_accepts_image_thumbnail() {
		wp_set_current_user( 0 );

		$finish_response = $this->finish_submission_with_files(
			$this->col_user_anonymous,
			array(
				'thumbnail' => $this->make_submission_file( 'anonymous-thumb.jpg', file_get_contents( './tests/attachment/tainacan.jpg' ), 'image/jpeg' ),
			)
		);

		$this->assertEquals( 201, $finish_response->get_status() );

		$item = \Tainacan\Repositories\Items::get_instance()->fetch( (int) $finish_response->get_data()['id'] );
		$this->assertInstanceOf( \Tainacan\Entities\Item::class, $item );
		$this->assertTrue( wp_attachment_is_image( $item->get__thumbnail_id() ) );
		$this->assertNotFalse( wp_getimagesize( get_attached_file( $item->get__thumbnail_id() ) ) );
	}

	public function test_anonymous_submission_finish_rejects_non_image_thumbnail() {
		wp_set_current_user( 0 );

		$finish_response = $this->finish_submission_with_files(
			$this->col_user_anonymous,
			array(
				'thumbnail' => $this->make_submission_file( 'anonymous-thumb.txt', 'not an image', 'text/plain' ),
			)
		);

		$this->assertEquals( 400, $finish_response->get_status() );
		$this->assertTrue( $this->submission_errors_contain( $finish_response, 'thumbnail' ) );
	}

	public function test_submission_finish_rejects_thumbnail_whose_contents_are_not_an_image() {
		$finish_response = $this->finish_submission_with_files(
			$this->col_user_logged,
			array(
				'thumbnail' => $this->make_submission_file( 'spoofed-thumb.jpg', 'not an image', 'image/jpeg' ),
			)
		);

		$this->assertEquals( 400, $finish_response->get_status() );
		$this->assertTrue( $this->submission_errors_contain( $finish_response, 'thumbnail' ) );
	}

	public function test_submission_finish_rejects_document_whose_contents_do_not_match_the_extension() {
		$finish_response = $this->finish_submission_with_files(
			$this->col_user_logged,
			array(
				'document' => $this->make_submission_file( 'spoofed-document.jpg', 'not an image', 'image/jpeg' ),
			)
		);

		$this->assertEquals( 400, $finish_response->get_status() );
		$this->assertTrue( $this->submission_errors_contain( $finish_response, 'document' ) );
	}

	public function test_submission_finish_rejects_attachment_whose_contents_do_not_match_the_extension() {
		$finish_response = $this->finish_submission_with_files(
			$this->col_user_logged,
			array(
				'attachments' => $this->make_submission_file( 'spoofed-attachment.jpg', 'not an image', 'image/jpeg' ),
			)
		);

		$this->assertEquals( 400, $finish_response->get_status() );
		$this->assertTrue( $this->submission_errors_contain( $finish_response, 'attachments' ) );
	}

	/**
	 * An HTML document followed by binary bytes: fileinfo reports it as
	 * application/octet-stream, which wp_check_filetype_and_ext() accepts
	 * under media and application extensions.
	 */
	private function html_with_binary_tail() {
		return "<body onload=\"document.title=origin\">\n" . str_repeat( "\0", 64 ) . str_repeat( "\x01\x02\x03", 32 );
	}

	/**
	 * The start of a 3GP file: an ftyp box that fileinfo reports as video/3gpp.
	 */
	private function minimal_3gp() {
		return "\0\0\0\x18ftyp3gp4\0\0\0\0isom3gp4" . str_repeat( "\x01\x02\x03\x04", 256 );
	}

	public function test_anonymous_submission_finish_rejects_html_thumbnail_named_3gp() {
		wp_set_current_user( 0 );

		$finish_response = $this->finish_submission_with_files(
			$this->col_user_anonymous,
			array(
				'thumbnail' => $this->make_submission_file( 'clip.3gp', $this->html_with_binary_tail(), 'video/3gpp' ),
			)
		);

		$this->assertEquals( 400, $finish_response->get_status() );
		$this->assertTrue( $this->submission_errors_contain( $finish_response, 'thumbnail' ) );
	}

	public function test_anonymous_submission_finish_rejects_svg_thumbnail_even_when_the_site_allows_svg() {
		wp_set_current_user( 0 );

		$allow_svg = function ( $mimes ) {
			$mimes['svg'] = 'image/svg+xml';
			return $mimes;
		};
		add_filter( 'upload_mimes', $allow_svg );

		$finish_response = $this->finish_submission_with_files(
			$this->col_user_anonymous,
			array(
				'thumbnail' => $this->make_submission_file(
					'drawing.svg',
					'<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><script>document.title=origin</script></svg>',
					'image/svg+xml'
				),
			)
		);

		remove_filter( 'upload_mimes', $allow_svg );

		$this->assertEquals( 400, $finish_response->get_status() );
		$this->assertTrue( $this->submission_errors_contain( $finish_response, 'thumbnail' ) );
	}

	public function test_anonymous_submission_finish_rejects_html_document_named_3gp() {
		wp_set_current_user( 0 );

		$finish_response = $this->finish_submission_with_files(
			$this->col_user_anonymous,
			array(
				'document' => $this->make_submission_file( 'clip.3gp', $this->html_with_binary_tail(), 'video/3gpp' ),
			)
		);

		$this->assertEquals( 400, $finish_response->get_status() );
		$this->assertTrue( $this->submission_errors_contain( $finish_response, 'document' ) );
	}

	public function test_anonymous_submission_finish_rejects_html_attachment_named_pdf() {
		wp_set_current_user( 0 );

		$finish_response = $this->finish_submission_with_files(
			$this->col_user_anonymous,
			array(
				'attachments' => $this->make_submission_file( 'report.pdf', $this->html_with_binary_tail(), 'application/pdf' ),
			)
		);

		$this->assertEquals( 400, $finish_response->get_status() );
		$this->assertTrue( $this->submission_errors_contain( $finish_response, 'attachments' ) );
	}

	public function test_anonymous_submission_finish_accepts_3gp_document() {
		wp_set_current_user( 0 );

		$finish_response = $this->finish_submission_with_files(
			$this->col_user_anonymous,
			array(
				'document' => $this->make_submission_file( 'clip.3gp', $this->minimal_3gp(), 'video/3gpp' ),
			)
		);

		$this->assertEquals( 201, $finish_response->get_status() );

		$item = \Tainacan\Repositories\Items::get_instance()->fetch( (int) $finish_response->get_data()['id'] );
		$this->assertEquals( 'attachment', $item->get_document_type() );
		$this->assertEquals( 'video/3gpp', get_post_mime_type( (int) $item->get_document() ) );
	}

	public function test_submission_finish_accepts_unidentified_document_when_filter_allows_it() {
		add_filter( 'tainacan-allow-unidentified-file-contents', '__return_true' );

		$finish_response = $this->finish_submission_with_files(
			$this->col_user_logged,
			array(
				'document' => $this->make_submission_file( 'clip.3gp', $this->html_with_binary_tail(), 'video/3gpp' ),
			)
		);

		remove_filter( 'tainacan-allow-unidentified-file-contents', '__return_true' );

		$this->assertEquals( 201, $finish_response->get_status() );
	}

	public static function upload_destination_parameters() {
		return array(
			'post_id of a published item' => array( 'post_id', true ),
			'post_id that does not exist' => array( 'post_id', false ),
			'post of a published item'    => array( 'post', true ),
			'post that does not exist'    => array( 'post', false ),
		);
	}

	/** @dataProvider upload_destination_parameters */
	public function test_anonymous_submission_finish_ignores_upload_destination_from_the_request( $parameter, $use_published_item ) {
		$published_item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'Published item',
				'status'     => 'publish',
				'collection' => $this->col_user_anonymous,
			),
			true
		);
		wp_set_current_user( 0 );

		$image            = file_get_contents( './tests/attachment/tainacan.jpg' );
		$original_request = $_REQUEST;

		$_REQUEST[ $parameter ] = (string) ( $use_published_item ? $published_item->get_id() : PHP_INT_MAX );
		try {
			$finish_response = $this->finish_submission_with_files(
				$this->col_user_anonymous,
				array(
					'document'    => $this->make_submission_file( 'draft-document.jpg', $image, 'image/jpeg' ),
					'thumbnail'   => $this->make_submission_file( 'draft-thumb.jpg', $image, 'image/jpeg' ),
					'attachments' => $this->make_submission_file( 'draft-attachment.jpg', $image, 'image/jpeg' ),
				)
			);
		} finally {
			$_REQUEST = $original_request;
		}

		$this->assertEquals( 201, $finish_response->get_status() );

		$item        = \Tainacan\Repositories\Items::get_instance()->fetch( (int) $finish_response->get_data()['id'] );
		$item_folder = 'tainacan-items/' . $this->col_user_anonymous->get_id() . '/_x_' . $item->get_id() . '/';
		$attachments = $item->get_attachments();

		$this->assertStringContainsString( $item_folder, get_attached_file( (int) $item->get_document() ) );
		$this->assertCount( 1, $attachments );
		$this->assertStringContainsString( $item_folder, get_attached_file( $attachments[0]->ID ) );
		$this->assertStringNotContainsString( 'tainacan-items', get_attached_file( (int) $item->get__thumbnail_id() ) );
	}

	public static function submitted_attachment_references() {
		return array(
			'document'                 => array( array( 'document_type' => 'attachment' ), 'document' ),
			'document in other case'   => array( array( 'Document_Type' => 'attachment' ), 'DOCUMENT' ),
			'document without a type'  => array( array(), 'document' ),
			'thumbnail'                => array( array(), '_thumbnail_id' ),
			'thumbnail in other case'  => array( array(), '_THUMBNAIL_ID' ),
		);
	}

	/** @dataProvider submitted_attachment_references */
	public function test_anonymous_submission_cannot_use_or_delete_an_existing_attachment( $body, $id_key ) {
		$existing_id   = $this->factory->attachment->create_upload_object( './tests/attachment/tainacan.jpg' );
		$existing_file = get_attached_file( $existing_id );
		wp_set_current_user( 0 );

		$body[ $id_key ] = (string) $existing_id;

		$failed_response = $this->finish_submission_with_files(
			$this->col_user_anonymous,
			array( 'attachments' => $this->make_submission_file( 'a.xyz', 'x', 'text/plain' ) ),
			$body
		);

		$this->assertEquals( 400, $failed_response->get_status() );
		$this->assertInstanceOf( \WP_Post::class, get_post( $existing_id ) );
		$this->assertFileExists( $existing_file );

		$finish_response = $this->finish_submission_with_files( $this->col_user_anonymous, array(), $body );

		$this->assertEquals( 201, $finish_response->get_status() );
		$item = \Tainacan\Repositories\Items::get_instance()->fetch( (int) $finish_response->get_data()['id'] );
		$this->assertEquals( 'empty', $item->get_document_type() );
		$this->assertEmpty( $item->get_document() );
		$this->assertEmpty( get_post_thumbnail_id( $item->get_id() ) );
	}

	/**
	 * The cleanup must hold even if a site's code sets the document itself.
	 */
	public function test_failed_submission_keeps_attachment_set_by_a_filter() {
		$existing_id   = $this->factory->attachment->create_upload_object( './tests/attachment/tainacan.jpg' );
		$existing_file = get_attached_file( $existing_id );
		wp_set_current_user( 0 );

		$set_document = function ( $item ) use ( $existing_id ) {
			$item->set_document_type( 'attachment' );
			$item->set_document( $existing_id );
			return $item;
		};
		$use_existing = function () use ( $existing_id ) {
			return $existing_id;
		};
		$bad_files    = array( 'attachments' => $this->make_submission_file( 'a.xyz', 'x', 'text/plain' ) );

		add_filter( 'tainacan-submission-item-data', $set_document );
		$document_response = $this->finish_submission_with_files( $this->col_user_anonymous, $bad_files );
		remove_filter( 'tainacan-submission-item-data', $set_document );

		add_filter( 'tainacan-get-thumbnail-id-from-document', $use_existing );
		$thumbnail_response = $this->finish_submission_with_files( $this->col_user_anonymous, $bad_files );
		remove_filter( 'tainacan-get-thumbnail-id-from-document', $use_existing );

		$this->assertEquals( 400, $document_response->get_status() );
		$this->assertEquals( 400, $thumbnail_response->get_status() );
		$this->assertInstanceOf( \WP_Post::class, get_post( $existing_id ) );
		$this->assertFileExists( $existing_file );
	}

	public function test_failed_submission_deletes_the_attachments_it_created() {
		wp_set_current_user( 0 );
		$count_attachments = function () {
			return count( get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) ) );
		};
		$create_thumbnail  = function () {
			return \Tainacan\Media::get_instance()->insert_attachment_from_file( './tests/attachment/codeispoetrywp.jpg' );
		};
		$before            = $count_attachments();
		$created           = 0;
		$count_created     = function () use ( &$created ) {
			++$created;
		};

		add_action( 'add_attachment', $count_created );
		add_filter( 'tainacan-get-thumbnail-id-from-document', $create_thumbnail );
		$finish_response = $this->finish_submission_with_files(
			$this->col_user_anonymous,
			array(
				'document'    => $this->make_submission_file( 'document.jpg', file_get_contents( './tests/attachment/tainacan.jpg' ), 'image/jpeg' ),
				'attachments' => $this->make_submission_file( 'a.xyz', 'x', 'text/plain' ),
			)
		);
		remove_filter( 'tainacan-get-thumbnail-id-from-document', $create_thumbnail );
		remove_action( 'add_attachment', $count_created );

		$this->assertEquals( 400, $finish_response->get_status() );
		$this->assertSame( 2, $created );
		$this->assertSame( $before, $count_attachments() );
	}

	public function test_anonymous_submission_uses_its_own_image_document_as_thumbnail() {
		wp_set_current_user( 0 );

		$finish_response = $this->finish_submission_with_files(
			$this->col_user_anonymous,
			array( 'document' => $this->make_submission_file( 'document.jpg', file_get_contents( './tests/attachment/tainacan.jpg' ), 'image/jpeg' ) ),
			// The form also sends the type in the first step, with the file serialized as an empty object.
			array(
				'document_type' => 'attachment',
				'document'      => new \stdClass(),
			)
		);

		$this->assertEquals( 201, $finish_response->get_status() );
		$item = \Tainacan\Repositories\Items::get_instance()->fetch( (int) $finish_response->get_data()['id'] );
		$this->assertEquals( 'attachment', $item->get_document_type() );
		$this->assertNotEmpty( $item->get_document() );
		$this->assertEquals( $item->get_document(), get_post_thumbnail_id( $item->get_id() ) );
	}

	public function test_anonymous_submission_keeps_text_document() {
		wp_set_current_user( 0 );

		$finish_response = $this->finish_submission_with_files(
			$this->col_user_anonymous,
			array(),
			array(
				'document_type' => 'text',
				'document'      => 'Submitted text',
			)
		);

		$this->assertEquals( 201, $finish_response->get_status() );
		$item = \Tainacan\Repositories\Items::get_instance()->fetch( (int) $finish_response->get_data()['id'] );
		$this->assertEquals( 'text', $item->get_document_type() );
		$this->assertEquals( 'Submitted text', $item->get_document() );
	}

	private function submit_anonymously( $body ) {
		wp_set_current_user( 0 );

		$request = new \WP_REST_Request( 'POST', $this->namespace . '/collection/' . $this->col_user_anonymous->get_id() . '/items/submission' );
		$request->set_body( wp_json_encode( $body + array( 'metadata' => array( array( 'metadatum_id' => 0 ) ) ) ) );
		$response = $this->server->dispatch( $request );
		$this->assertEquals( 201, $response->get_status() );

		return (int) get_transient( 'tnc_transient_submission_' . $response->get_data()['id'] );
	}

	public static function submitted_statuses() {
		return array(
			'status'                          => array( array( 'status' => 'publish' ) ),
			'status in other case'            => array( array( 'Status' => 'publish' ) ),
			'both, the other case comes last' => array( array( 'status' => 'draft', 'STATUS' => 'publish' ) ),
		);
	}

	/** @dataProvider submitted_statuses */
	public function test_anonymous_submission_cannot_choose_the_item_status( $body ) {
		$item_id = $this->submit_anonymously( array( 'title' => 'Submitted item' ) + $body );

		$this->assertSame( 'auto-draft', get_post_status( $item_id ) );
	}

	private function submission_errors_contain( $response, $key ) {
		$errors = $response->get_data()['errors'];
		if ( isset( $errors[ $key ] ) ) {
			return true;
		}

		foreach ( $errors as $error ) {
			if ( is_array( $error ) && isset( $error[ $key ] ) ) {
				return true;
			}
		}

		return false;
	}

	private function finish_submission_with_files( $collection, $files, $body = array() ) {
		$collection_id = $collection->get_id();
		$metadatums    = $this->collections_metadatum[ $collection_id ];

		$request = new \WP_REST_Request( 'POST', $this->namespace . '/collection/' . $collection_id . '/items/submission' );
		$request->set_body(
			wp_json_encode(
				array_merge(
					array(
						'title'       => 'Submission with checked files',
						'description' => 'Submission used to check uploaded files',
						'metadata'    => array(
							array(
								'metadatum_id' => $metadatums['text'],
								'value'        => 'Submission with checked files',
							),
						),
					),
					$body
				)
			)
		);
		$response = $this->server->dispatch( $request );
		$this->assertEquals( 201, $response->get_status() );

		$finish_request = new \WP_REST_Request(
			'POST',
			$this->namespace . '/collection/' . $collection_id . '/items/submission/' . $response->get_data()['id'] . '/finish'
		);
		$finish_request->set_file_params( $files );

		return $this->server->dispatch( $finish_request );
	}

	private function make_submission_file( $name, $contents, $type ) {
		$tmp_name = sys_get_temp_dir() . '/' . uniqid( 'tnc-submission-', true ) . '-' . $name;
		file_put_contents( $tmp_name, $contents );

		return array(
			'name'     => $name,
			'type'     => $type,
			'tmp_name' => $tmp_name,
			'error'    => 0,
			'size'     => filesize( $tmp_name ),
		);
	}

}

?>
