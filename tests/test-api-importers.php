<?php

namespace Tainacan\Tests;

/**
 * @group api
 */
class TAINACAN_REST_Importers_Controller extends TAINACAN_UnitApiTestCase {

	public function test_create() {
		$params = json_encode([ 'importer_slug' => 'csv' ]);

		$request  = new \WP_REST_Request('POST', $this->namespace . '/importers/session');
		$request->set_body($params);
		$response = $this->server->dispatch($request);
		$this->assertEquals(201, $response->get_status());
		$data = $response->get_data();
		$this->assertTrue( isset($data['id']) );
		$this->assertTrue( is_string($data['id']) );
	}

	public function test_update() {
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$slug='csv';
		$importer = $Tainacan_Importer_Handler->initialize_importer($slug);
		$Tainacan_Importer_Handler->save_importer_instance($importer);
		$session_id = $importer->get_id();

		$params = json_encode([
			'url'       => 'http://test.com',
			'options'   => ['delimiter' => ';'],
			'collection' => [
					'id' => 231,
					'map' => [
							30 => 'column1',
							31 => 'column2'
					],
					'total_items' => 1234
			]
		]);
		$request  = new \WP_REST_Request('PATCH', $this->namespace . '/importers/session/' . $session_id);
		$request->set_body($params);

		$response = $this->server->dispatch($request);
		$data = $response->get_data();

		$this->assertEquals(200, $response->get_status());
		$__importer = $Tainacan_Importer_Handler->get_importer_instance_by_session_id($session_id);
		$this->assertEquals('http://test.com', $__importer->get_url());
		$this->assertEquals(';', $__importer->get_option('delimiter'));
		$this->assertEquals($__importer->get_url(), $data['url']);
		$this->assertEquals(1234, $__importer->get_collections()[0]['total_items']);
	}

	public function test_update_rejects_tmp_file_and_does_not_apply_other_fields() {
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$importer = $Tainacan_Importer_Handler->initialize_importer( 'csv' );
		$Tainacan_Importer_Handler->save_importer_instance( $importer );
		$session_id = $importer->get_id();

		$params = json_encode([
			'url'      => 'http://should-not-stick.example',
			'tmp_file' => '/etc/passwd',
		]);
		$request = new \WP_REST_Request( 'PATCH', $this->namespace . '/importers/session/' . $session_id );
		$request->set_body( $params );

		$response = $this->server->dispatch( $request );

		$this->assertEquals( 400, $response->get_status() );
		$this->assertEquals( 'Unknown importer attribute.', $response->get_data()['error_message'] );

		$stored = $Tainacan_Importer_Handler->get_importer_instance_by_session_id( $session_id );
		$this->assertEmpty( $stored->get_url() );
		$this->assertNull( $stored->get_tmp_file() );

		$source = new \WP_REST_Request( 'GET', $this->namespace . '/importers/session/' . $session_id . '/source_info' );
		$source_response = $this->server->dispatch( $source );
		$this->assertEquals( 200, $source_response->get_status() );
		$this->assertStringNotContainsString( 'root:x:0:0', wp_json_encode( $source_response->get_data() ) );
	}

	private function count_bg_processes() {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tnc_bg_process" );
	}

	private function run_importer( $slug, $options = [] ) {
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$importer = $Tainacan_Importer_Handler->initialize_importer( $slug );
		$importer->set_options( $options );
		$Tainacan_Importer_Handler->save_importer_instance( $importer );

		$request = new \WP_REST_Request( 'POST', $this->namespace . '/importers/session/' . $importer->get_id() . '/run' );
		return $this->server->dispatch( $request );
	}

	public function test_run_rejects_terms_importer_without_taxonomy() {
		$before = $this->count_bg_processes();
		$response = $this->run_importer( 'terms' );

		$this->assertEquals( 400, $response->get_status() );
		$this->assertEquals( 'Select an existing taxonomy or enter a name for the new one.', $response->get_data()['error_message'] );
		$this->assertEquals( $before, $this->count_bg_processes() );
	}

	public function test_run_rejects_terms_importer_with_unknown_taxonomy() {
		$before = $this->count_bg_processes();
		$response = $this->run_importer( 'terms', [ 'select_taxonomy' => 'tnc_tax_999999' ] );

		$this->assertEquals( 400, $response->get_status() );
		$this->assertEquals( 'The selected taxonomy was not found.', $response->get_data()['error_message'] );
		$this->assertEquals( $before, $this->count_bg_processes() );
	}

	public function test_run_queues_terms_importer_with_new_taxonomy() {
		$response = $this->run_importer( 'terms', [ 'new_taxonomy' => 'Nova taxonomia' ] );

		$this->assertEquals( 200, $response->get_status() );
		$this->assertArrayHasKey( 'bg_process_id', $response->get_data() );
	}

	public function test_run_rejects_terms_importer_with_invalid_delimiter() {
		$before = $this->count_bg_processes();

		foreach ( [ '', ';;' ] as $delimiter ) {
			$response = $this->run_importer( 'terms', [
				'new_taxonomy' => 'Nova taxonomia',
				'delimiter'    => $delimiter,
			] );

			$this->assertEquals( 400, $response->get_status() );
			$this->assertEquals( 'The CSV delimiter must be a single character.', $response->get_data()['error_message'] );
			$this->assertEquals( $before, $this->count_bg_processes() );
		}
	}

	public function test_run_rejects_csv_importer_with_invalid_delimiter() {
		$before = $this->count_bg_processes();

		foreach ( [ '', ';;' ] as $delimiter ) {
			$response = $this->run_importer( 'csv', [ 'delimiter' => $delimiter ] );

			$this->assertEquals( 400, $response->get_status() );
			$this->assertEquals( 'The CSV delimiter must be a single character.', $response->get_data()['error_message'] );
			$this->assertEquals( $before, $this->count_bg_processes() );
		}
	}

	public function test_source_info_rejects_csv_importer_with_invalid_delimiter() {
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$upload_dir = wp_upload_dir();
		wp_mkdir_p( $upload_dir['basedir'] );
		$csv_path   = trailingslashit( $upload_dir['basedir'] ) . wp_unique_filename( $upload_dir['basedir'], 'source-info-delimiter-test.csv' );
		file_put_contents( $csv_path, "Title,Description\nItem 1,Desc 1\n" );

		try {
			foreach ( [ '', ';;' ] as $delimiter ) {
				$importer = $Tainacan_Importer_Handler->initialize_importer( 'csv' );
				$this->assertTrue( $importer->set_tmp_file( $csv_path ) );
				$importer->set_options( [ 'delimiter' => $delimiter ] );
				$Tainacan_Importer_Handler->save_importer_instance( $importer );

				$request  = new \WP_REST_Request( 'GET', $this->namespace . '/importers/session/' . $importer->get_id() . '/source_info' );
				$response = $this->server->dispatch( $request );

				$this->assertEquals( 400, $response->get_status() );
				$this->assertEquals( 'The CSV delimiter must be a single character.', $response->get_data()['error_message'] );
				$this->assertEquals( $importer->get_id(), $response->get_data()['session_id'] );
			}

			$importer = $Tainacan_Importer_Handler->initialize_importer( 'csv' );
			$this->assertTrue( $importer->set_tmp_file( $csv_path ) );
			$importer->set_options( [ 'delimiter' => ',' ] );
			$Tainacan_Importer_Handler->save_importer_instance( $importer );

			$request  = new \WP_REST_Request( 'GET', $this->namespace . '/importers/session/' . $importer->get_id() . '/source_info' );
			$response = $this->server->dispatch( $request );

			$this->assertEquals( 200, $response->get_status() );
			$this->assertEquals( [ 'Title', 'Description' ], $response->get_data()['source_metadata'] );
			$this->assertEquals( 1, $response->get_data()['source_total_items'] );
		} finally {
			if ( file_exists( $csv_path ) ) {
				unlink( $csv_path );
			}
		}
	}


	/**
	 * Creates an OAI-PMH session and asks for one of its endpoints.
	 */
	private function request_oaipmh( $endpoint, $url, $options ) {
		$handler  = \Tainacan\Importer_Handler::get_instance();
		$importer = $handler->initialize_importer( 'oaipmh_importer' );
		$handler->save_importer_instance( $importer );
		$session = $this->namespace . '/importers/session/' . $importer->get_id();

		// The same two requests sent by the form: the options, then the URL.
		foreach ( [ [ 'options' => $options ], [ 'url' => $url ] ] as $body ) {
			$request = new \WP_REST_Request( 'PATCH', $session );
			$request->set_body( wp_json_encode( $body ) );
			$this->assertEquals( 200, $this->server->dispatch( $request )->get_status() );
		}

		return $this->server->dispatch( new \WP_REST_Request( 'run' === $endpoint ? 'POST' : 'GET', $session . '/' . $endpoint ) );
	}

	public function test_oaipmh_importer_is_refused_without_base_url() {
		$before = $this->count_bg_processes();

		foreach ( [ 'run', 'source_info' ] as $endpoint ) {
			foreach ( [ '', 'not a url', 'ftp://oai.example.org/request' ] as $url ) {
				$response = $this->request_oaipmh( $endpoint, $url, [ 'source' => 'repository' ] );

				$this->assertEquals( 400, $response->get_status(), "$endpoint $url" );
				$this->assertEquals( 'Enter the base URL of the OAI-PMH data provider, starting with http:// or https://.', $response->get_data()['error_message'] );
			}
		}
		$this->assertEquals( $before, $this->count_bg_processes() );
	}

	public function test_oaipmh_importer_is_refused_without_set_spec() {
		$before = $this->count_bg_processes();

		foreach ( [ 'run', 'source_info' ] as $endpoint ) {
			$response = $this->request_oaipmh( $endpoint, 'https://oai.example.org/request', [ 'source' => 'set', 'set_spec' => ' ' ] );

			$this->assertEquals( 400, $response->get_status(), $endpoint );
			$this->assertEquals( 'No set spec was informed. Type the set spec, or choose to import the whole repository.', $response->get_data()['error_message'] );
		}
		$this->assertEquals( $before, $this->count_bg_processes() );
	}

	public function test_oaipmh_importer_accepts_a_set_from_the_form_or_the_url_and_the_whole_repository() {
		$accepted = [
			[ 'https://oai.example.org/request', [ 'source' => 'set', 'set_spec' => 'col1' ] ],
			[ 'https://oai.example.org/request?verb=ListRecords&set=col1', [ 'source' => 'set', 'set_spec' => '' ] ],
			[ 'https://oai.example.org/request', [ 'source' => 'repository', 'set_spec' => '' ] ],
		];
		foreach ( $accepted as $source ) {
			$response = $this->request_oaipmh( 'source_info', $source[0], $source[1] );
			$this->assertEquals( 200, $response->get_status(), wp_json_encode( $source ) );
			$this->assertContains( 'dc:title', $response->get_data()['source_metadata'] );

			$response = $this->request_oaipmh( 'run', $source[0], $source[1] );
			$this->assertEquals( 200, $response->get_status(), wp_json_encode( $source ) );
			$this->assertArrayHasKey( 'bg_process_id', $response->get_data() );
		}
	}
}
