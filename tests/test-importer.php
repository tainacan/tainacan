<?php

namespace Tainacan\Tests;
use Tainacan\Importer;
/**
* Class Importer
*
* @group importer
* @package Test_Tainacan
*/

class ImporterTests extends TAINACAN_UnitTestCase {

	public function __construct(){
		parent::__construct();
		@session_start();
	}

	public function __destruct() {
		session_write_close();
	}
	
	/**
	 * @group importer
	 */
	public function test_file_csv () {
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$file_name = 'demosaved.csv';
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = $Tainacan_Importer_Handler->initialize_importer('csv');
		$Tainacan_Importer_Handler->save_importer_instance($csv_importer);
		$id = $csv_importer->get_id();

		// open the file "demosaved.csv" for writing
		$file = fopen($file_name, 'w');

		// save the column headers
		fputcsv($file, array('Column 1', 'Column 2', 'Column 3', 'Column 4', 'Column 5'));

		// Sample data
		$data = array(
			array('Data 11', 'Data 12', 'Data 13', 'Data 14', 'Data 15'),
			array('Data 21', 'Data 22', 'Data 23', 'Data 24', 'Data 25'),
			array('Data 31', 'Data 32', 'Data 33', 'Data 34', 'Data 35'),
			array('Data 41', 'Data 42', 'Data 43', 'Data 44', 'Data 45'),
			array('Data 51', 'Data 52', 'Data 53', 'Data 54', 'Data 55')
		);

		// save each row of the data
		foreach ($data as $row){
			fputcsv($file, $row);
		}

		// Close the file
		fclose($file);

		$importer_instance = $Tainacan_Importer_Handler->get_importer_instance_by_session_id($id); 
		$file_name = $this->move_source_into_uploads( $file_name );
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );
		
		// file isset on importer
		$this->assertTrue( !empty( $importer_instance->get_tmp_file() ) );

		// count size of csv
		$this->assertEquals( 5, $importer_instance->get_source_number_of_items() );

		// get metadata to mapping
		$headers =  $importer_instance->get_source_metadata();
		$this->assertEquals( $headers[4], 'Column 5' );

		// inserting the collection
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'          => 'Other',
				'description'   => 'adasdasdsa',
				'default_order' => 'DESC',
				'status'		=> 'publish'
			),
			true
		);
		
		$collection_definition = [
			'id' => $collection->get_id(),
			'total_items' => $importer_instance->get_source_number_of_items(),
		];
		
		// get collection metadata to map
		$metadata = $Tainacan_Metadata->fetch_by_collection( $collection ) ;

		//create a random mapping
		$map = [];
		foreach ( $metadata as $index => $metadatum ){
			$map[$metadatum->get_id()] = $headers[$index];
		}
		
		$collection_definition['mapping'] = $map;

		// add the collection
		$importer_instance->add_collection( $collection_definition );

		//execute the process
		$this->assertEquals(1, $importer_instance->run(), 'first step should import 1 item');
		$this->assertEquals(2, $importer_instance->run(), 'second step should import 2 items');
		$this->assertEquals(3, $importer_instance->run(), 'third step should import 3 items');
		$this->assertEquals(4, $importer_instance->run(), 'third step should import 4 items');
		$this->assertEquals(false, $importer_instance->run(), '5 items and return false because its finished');
		$this->assertEquals(false, $importer_instance->run(), 'if call run again after finish, do nothing');

		$items = $Tainacan_Items->fetch( [], $collection, 'OBJECT' );

		$this->assertEquals( $importer_instance->get_source_number_of_items(), count( $items ) );
	}

	/**
	 * @group importer
	 */
	public function test_source_file_is_removed_when_background_import_finishes() {
		$this->assert_source_file_is_removed_when_background_import_closes( 'finished' );
	}

	/**
	 * @group importer
	 */
	public function test_source_file_is_removed_when_background_import_finishes_with_errors() {
		$this->assert_source_file_is_removed_when_background_import_closes( 'finished-errors' );
	}

	/**
	 * A process that errored but still has retries left is re-queued, so the source
	 * file must be kept: deleting it here makes every retry fail (issue #1249).
	 *
	 * @group importer
	 */
	public function test_source_file_is_kept_when_background_import_errors_and_will_retry() {
		$this->assert_source_file_is_kept_when_background_import_will_retry( 'errored' );
	}

	/**
	 * Once the retries are exhausted the process is finalised, so the source file
	 * is finally removed.
	 *
	 * @group importer
	 */
	public function test_source_file_is_removed_when_background_import_errors_and_retries_are_exhausted() {
		$this->assert_source_file_is_removed_when_background_import_closes( 'errored', 'csv', false, 3 );
	}

	/**
	 * @group importer
	 */
	public function test_source_file_is_removed_when_background_import_is_cancelled() {
		$this->assert_source_file_is_removed_when_background_import_closes( 'cancelled', 'csv', true );
	}

	private function assert_source_file_is_removed_when_background_import_closes( $status, $importer_slug = 'csv', $cancel_via_api = false, $retry_count = 0 ) {
		list( $uploaded_file, $attachment_id, $background_importer, $process_id ) = $this->create_csv_background_import( $importer_slug, $retry_count );

		if ( $cancel_via_api ) {
			$request = new \WP_REST_Request( 'POST', '/' );
			$request->set_param( 'id', $process_id );
			$request->set_body( wp_json_encode( [ 'status' => 'closed' ] ) );

			$controller = new \Tainacan\API\EndPoints\REST_Background_Processes_Controller();
			$response = $controller->update_item( $request );

			$this->assertEquals( 200, $response->get_status() );
			$response_data = $response->get_data();
			$this->assertEquals( 'cancelled', $response_data->status );
		} else {
			$background_importer->close( $process_id, $status );
		}

		$file_exists_after_close = file_exists( $uploaded_file );
		$attachment_after_close = get_post( $attachment_id );

		// Prevent test artifacts from remaining when an assertion fails.
		$this->cleanup_background_import( $background_importer, $process_id, $attachment_id, $uploaded_file );

		$this->assertFalse(
			$file_exists_after_close,
			'The importer source file should be removed when the background import reaches a terminal state.'
		);

		$this->assertNull(
			$attachment_after_close,
			'The WordPress attachment should also be removed when the background import reaches a terminal state.'
		);
	}

	/**
	 * Asserts the source file survives an errored close while a retry is still pending.
	 */
	private function assert_source_file_is_kept_when_background_import_will_retry( $status, $importer_slug = 'csv' ) {
		global $wpdb;

		list( $uploaded_file, $attachment_id, $background_importer, $process_id ) = $this->create_csv_background_import( $importer_slug );

		$background_importer->close( $process_id, $status );

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT status, done, retry_count FROM {$wpdb->prefix}tnc_bg_process WHERE ID = %d",
				$process_id
			)
		);

		$file_exists_after_close = file_exists( $uploaded_file );
		$attachment_after_close = get_post( $attachment_id );

		$this->cleanup_background_import( $background_importer, $process_id, $attachment_id, $uploaded_file );

		$this->assertTrue(
			$file_exists_after_close,
			'The importer source file must be kept while a retry is still pending (issue #1249).'
		);

		$this->assertNotNull(
			$attachment_after_close,
			'The WordPress attachment must be kept while a retry is still pending (issue #1249).'
		);

		$this->assertEquals( 'waiting', $row->status, 'An errored process with retries left should be re-queued.' );
		$this->assertEquals( 0, (int) $row->done, 'A re-queued process should have done=0.' );
		$this->assertEquals( 1, (int) $row->retry_count, 'The retry counter should be incremented.' );
	}

	/**
	 * Uploads a small CSV as an importer source file and stores a background process row.
	 *
	 * @return array [ uploaded_file_path, attachment_id, Background_Importer, process_id ]
	 */
	private function create_csv_background_import( $importer_slug = 'csv', $retry_count = 0 ) {
		// The retry columns are added by a migration that may not have run in the
		// test environment; make sure they exist before close() reads them.
		\Tainacan\Migrations::alter_table_tnc_bg_process_add_retry_columns();

		// Use a unique filename so tests cannot collide on a reused uploads path.
		$source_name = 'issue-1249-' . uniqid() . '.csv';
		$file_name = wp_tempnam( $source_name );
		$this->assertNotFalse( $file_name );

		$file = fopen( $file_name, 'w' );
		fputcsv( $file, [ 'Name' ] );
		fputcsv( $file, [ 'Item 1' ] );
		fclose( $file );

		$handler = \Tainacan\Importer_Handler::get_instance();
		$importer = $handler->initialize_importer( $importer_slug );

		$file_array = [
			'name'     => $source_name,
			'type'     => 'text/csv',
			'tmp_name' => $file_name,
			'error'    => 0,
			'size'     => filesize( $file_name ),
		];

		$this->assertTrue( $importer->add_file( $file_array ) );

		$uploaded_file = $importer->get_tmp_file();
		$this->assertFileExists( $uploaded_file );

		// Read the attachment from the importer itself: querying by the attached
		// file path can match a stale attachment that reused the same uploads path.
		$attachment_id = (int) $importer->get_tmp_file_id();
		$this->assertGreaterThan( 0, $attachment_id );

		$background_importer = new \Tainacan\Background_Importer();

		$background_importer
			->data( $importer->_to_Array( true ) )
			->set_name( 'CSV Importer' )
			->save();

		$process_id = $background_importer->ID;

		if ( $retry_count > 0 ) {
			global $wpdb;
			$wpdb->update(
				$wpdb->prefix . 'tnc_bg_process',
				[ 'retry_count' => $retry_count ],
				[ 'ID' => $process_id ],
				[ '%d' ],
				[ '%d' ]
			);
		}

		return [ $uploaded_file, $attachment_id, $background_importer, $process_id ];
	}

	/**
	 * Removes the background process row and the uploaded attachment/file after a test.
	 */
	private function cleanup_background_import( $background_importer, $process_id, $attachment_id, $uploaded_file ) {
		$background_importer->delete( $process_id );

		if ( get_post( $attachment_id ) ) {
			wp_delete_attachment( $attachment_id, true );
		} elseif ( file_exists( $uploaded_file ) ) {
			wp_delete_file( $uploaded_file );
		}
	}

	/**
	 * Regression test for issue #1249: when the source file is gone, process_item()
	 * must log a readable error and abort the run instead of raising a fatal
	 * TypeError from array_map() or skipping through every remaining item.
	 *
	 * @group importer
	 */
	public function test_process_item_aborts_when_source_file_is_missing() {
		$file_name = wp_tempnam( 'issue-1249-missing.csv' );
		$this->assertNotFalse( $file_name );

		$file = fopen( $file_name, 'w' );
		fputcsv( $file, [ 'Name' ] );
		fputcsv( $file, [ 'Item 1' ] );
		fclose( $file );

		$handler = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = $handler->initialize_importer( 'csv' );

		$file_array = [
			'name'     => 'issue-1249-missing.csv',
			'type'     => 'text/csv',
			'tmp_name' => $file_name,
			'error'    => 0,
			'size'     => filesize( $file_name ),
		];
		$this->assertTrue( $csv_importer->add_file( $file_array ) );

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			[ 'name' => 'missing_source_file', 'status' => 'publish' ],
			true
		);

		$uploaded_file = $csv_importer->get_tmp_file();
		$this->assertFileExists( $uploaded_file );

		// Remove the source file behind the importer's back, mimicking the watchdog
		// deleting the CSV before a retry (issue #1249).
		wp_delete_file( $uploaded_file );
		$this->assertFileDoesNotExist( $uploaded_file );

		$collection_definition = [
			'id'          => $collection->get_id(),
			'total_items' => 1,
			'mapping'     => [],
		];

		$result = $csv_importer->process_item( 0, $collection_definition );

		$this->assertFalse( $result, 'process_item() should return false instead of raising a fatal error when the source file is missing.' );
		$this->assertTrue( $csv_importer->get_abort(), 'The import should be aborted when the source file is missing, not continue item by item.' );
		$this->assertGreaterThan( 0, count( $csv_importer->get_error_log() ), 'A readable error should be logged when the source file is missing.' );

		// Cleanup: remove the attachment that add_file() created.
		$csv_importer->delete_source_file();
	}

	/**
	 * @group importer
	 */
	public function test_vocabulary_csv_source_file_is_removed_when_background_import_finishes() {
		$this->assert_source_file_is_removed_when_background_import_closes( 'finished', 'terms' );
	}

	/**
	 * @group importer
	 */
	/*
	public function test_fetch_file(){
		$csv_importer = new Importer\CSV();
		$id = $csv_importer->get_id();
		$_SESSION['tainacan_importer'][$id]->fetch_from_remote( 'http://localhost/wordpress-test/wp-json' );

		if(!isset( $_SESSION['tainacan_importer'][$id]->tmp_file )){
			#TODO: Remove dependence of web server (see fetch_from_remote)
			$this->markTestSkipped('This test need a apache installation available.');
		}

		$this->assertTrue( isset( $_SESSION['tainacan_importer'][$id]->tmp_file ) );
	}
	*/
	
	/**
	 * @group importer_created
	 */
	public function test_file_csv_multiple () {
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$file_name = 'demosaved.csv';
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = $Tainacan_Importer_Handler->initialize_importer('csv');
		$Tainacan_Importer_Handler->save_importer_instance($csv_importer);
		$id = $csv_importer->get_id();
		$importer_instance = $Tainacan_Importer_Handler->get_importer_instance_by_session_id($id);

		// open the file "demosaved.csv" for writing
		$file = fopen($file_name, 'w');

		// save the column headers
		fputcsv($file, array('author', 'Column 1', 'Column 2', 'Column 3', 'Column 4', 'Column 5'));

		// Sample data
		$data = array(
			array(get_current_user_id(), 'Data 11', 'Data 12', 'Data 13||TESTE', 'Data 14', 'Data 15>>DATA 151'),
			array(get_current_user_id(), 'Data 21', 'Data 22', 'this
			is
			having
			multiple
			lines', 'Data 24', 'Data 25'),
			array(get_current_user_id(), 'Data 31', 'Data 32', mb_convert_encoding('Data 33||Rééço', 'UTF-8', 'ISO-8859-1'), 'Data 34', 'Data 35'),
			array(get_current_user_id(), 'Data 41', 'Data 42', 'Data 43||limbbo', 'Data 44', 'Data 45'),
			array(get_current_user_id(), 'Data 51', 'Data 52', 'Data 53', 'Data 54', 'Data 55>>DATA551')
		);

		// save each row of the data
		foreach ($data as $row){
			fputcsv($file, $row);
		}

		// Close the file
		fclose($file);

		$file_name = $this->move_source_into_uploads( $file_name );
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );
		
		// file isset on importer
		$this->assertTrue( !empty( $importer_instance->get_tmp_file() ) );

		// count size of csv
		$this->assertEquals( 5, $importer_instance->get_source_number_of_items() );

		// get metadata to mapping
		$headers =  $importer_instance->get_source_metadata();
		$this->assertEquals( $headers[5], 'Column 5' );

		// inserting the collection
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'          => 'Other',
				'description'   => 'adasdasdsa',
				'default_order' => 'DESC',
				'status'		=> 'publish'
			),
			true
		);

		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'        => 'Data multiplo',
				'description' => 'Descreve o dado do campo data.',
				'collection'  => $collection,
				'status'      => 'publish',
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				'multiple'    => 'yes'
			),
			true
		);
		
		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'        => 'Texto simples',
				'description' => 'Descreve o dado do campo data.',
				'collection'  => $collection,
				'status'      => 'publish',
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				'multiple'    => 'no'
			),
			true
		);
		
		$taxonomy = $this->tainacan_entity_factory->create_entity(
			'taxonomy',
			array(
				'name' => 'genero',
				'status' => 'publish'
			),
			true
		);
		
		$metadata_taxonomy =$this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'              => 'taxonomia',
				'collection_id'     => $collection->get_id(),
				'metadata_type_options' => ['taxonomy_id' => $taxonomy->get_id(), 'allow_new_terms' => 'yes' ],
				'metadata_type'  => 'Tainacan\Metadata_Types\Taxonomy',
				'status'            => 'publish'
			),
			true
		);

		$collection_definition = [
			'id' => $collection->get_id(),
			'total_items' => $importer_instance->get_source_number_of_items(),
		];
		
		// get collection metadata to map
		$metadata = $Tainacan_Metadata->fetch_by_collection( $collection ) ;

		//create a random mapping
		$map = [];
		$index = 1;
		foreach ( $metadata as $metadatum ){
			if ($metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Author') {
				$map[$metadatum->get_id()] = $headers[0];
				continue;
			}
			if( $index === 1){
				$map['create_metadata'] = $headers[$index];
			} else {
				$map[$metadatum->get_id()] = $headers[$index];
			}
			$index++;
		}

		$collection_definition['mapping'] = $map;

		// add the collection
		$importer_instance->add_collection( $collection_definition );
		$importer_instance->set_option('encode','iso88591');

		//execute the process
		$this->assertEquals(1, $importer_instance->run(), 'first step should import 1 item');
		$this->assertEquals(2, $importer_instance->run(), 'second step should import 2 items');
		$this->assertEquals(3, $importer_instance->run(), 'third step should import 3 items');
		$this->assertEquals(4, $importer_instance->run(), 'third step should import 4 items');
		$this->assertEquals(false, $importer_instance->run(), '5 items and return false because its finished');
		$this->assertEquals(false, $importer_instance->run(), 'if call run again after finish, do nothing');

		$items = $Tainacan_Items->fetch( ['order'=> 'ASC','orderby' => 'date'], $collection, 'OBJECT' );

		$this->assertEquals( $importer_instance->get_source_number_of_items(), count( $items ) );
	}

	/**
	 * @group xis
	 */
	public function test_get_registered() {
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = new Importer\CSV();
		$registered = $Tainacan_Importer_Handler->get_importer_by_object($csv_importer);
		$this->assertEquals('csv', $registered['slug']);
		$this->assertEquals('CSV', $registered['name']);
	}

	/**
	 * @group importer_csv_special_fields
	 */
	public function test_special_fields(){
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$file_name = 'demosaved.csv';
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = $Tainacan_Importer_Handler->initialize_importer('csv');
		$Tainacan_Importer_Handler->save_importer_instance($csv_importer);
		$id = $csv_importer->get_id();
		$importer_instance = $Tainacan_Importer_Handler->get_importer_instance_by_session_id($id);

		// open the file "demosaved.csv" for writing
		$file = fopen($file_name, 'w');

		// save the column headers
		fputcsv($file, array('Column 1', 'special_ID', 'Column 3', 'special_attachments', 'special_document', 'special_thumbnail'));

		// Sample data
		$data = array(
			array('Data 11', '456', 'Data 13||TESTE', 'https://www.w3schools.com/w3css/img_lights.jpg', 'text:Vou dormir mais tarde', 'https://www.w3schools.com/w3css/img_lights.jpg'),
			array('Data 21', '457', 'Data 23', 'photos/unnamed.jpg', 'url:https://www.youtube.com/watch?v=V8dpmD4HG5s&start_radio=1&list=RDEMZS6OrHEAut8dOA38mVtVpg', ''),
			array(
				'Data 31', 
				'458', 
				mb_convert_encoding( 'Data 33||Rééço', 'ISO-8859-1', 'UTF-8' ), 
				'https://www.codeproject.com/KB/GDI-plus/ImageProcessing2/img.jpg||https://cloud.netlifyusercontent.com/assets/344dbf88-fdf9-42bb-adb4-46f01eedd629/58f72418-b5ee-4765-8e80-e463623a921d/01-httparchive-opt-small.png', 
				'file:https://images.pexels.com/photos/248797/pexels-photo-248797.jpeg', 'https://images.pexels.com/photos/15074398/pexels-photo-15074398.jpeg'),
			array('Data 41', '459', 'Data 43||limbbo', 'photos/SamplePNGImage_100kbmb.png||audios/SampleAudio_0.4mb.mp3', 'url:http://www.pdf995.com/samples/pdf.pdf','photos/unnamed.jpg'),
			array('Data 51', '500', 'Data 53', 'https://upload.wikimedia.org/wikipedia/commons/7/7b/Space_station_Penyulap.ogv', '', '')
		);

		// save each row of the data
		foreach ($data as $row){
			fputcsv($file, $row);
		}

		// Close the file
		fclose($file);

		$file_name = $this->move_source_into_uploads( $file_name );
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );
		
		// file isset on importer
		$this->assertTrue( !empty( $importer_instance->get_tmp_file() ) );

		// count total items
		$this->assertEquals( 5, $importer_instance->get_source_number_of_items() );

		// get metadata to mapping AVOIDING special fields
		$headers =  $importer_instance->get_source_metadata();
		$this->assertEquals( $headers[1], 'Column 3' );

		$this->assertEquals( $importer_instance->get_option('attachment_index'), 3 );
		$this->assertEquals( $importer_instance->get_option('document_index'), 4 );
		$this->assertEquals( $importer_instance->get_option('thumbnail_index'), 5 );

		// inserting the collection
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'          => 'Other',
				'description'   => 'adasdasdsa',
				'default_order' => 'DESC',
				'status'		=> 'publish'
			),
			true
		);

		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'        => 'Data multiplo',
				'description' => 'Descreve o dado do campo data.',
				'collection'  => $collection,
				'status'      => 'publish',
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				'multiple'    => 'yes'
			),
			true
		);
		
		$metadatum = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'        => 'Texto simples',
				'description' => 'Descreve o dado do campo data.',
				'collection'  => $collection,
				'status'      => 'publish',
				'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				'multiple'    => 'no'
			),
			true
		);
		
		$collection_definition = [
			'id' => $collection->get_id(),
			'total_items' => $importer_instance->get_source_number_of_items(),
		];
		
		// get collection metadata to map
		$metadata = $Tainacan_Metadata->fetch_by_collection( $collection ) ;

		//create a random mapping
		$map = [];
		foreach ( $metadata as $index => $metadatum ){
			if(isset($headers[$index]))
				$map[$metadatum->get_id()] = $headers[$index];
		}

		$collection_definition['mapping'] = $map;

		// add the collection
		$importer_instance->add_collection( $collection_definition );
		$importer_instance->set_option('encode','iso88591');
		
		while($importer_instance->run()) {
			continue;
		}

		$items = $Tainacan_Items->fetch( ['order'=> 'ASC', 'orderby' => 'ID'], $collection, 'OBJECT' );

		$this->assertEquals( $importer_instance->get_source_number_of_items(), count( $items ) );

		// test rows
		$document_id = $items[0]->get_document();
		$this->assertFalse( is_numeric($document_id) );

		$thumbnail_id = $items[0]->get__thumbnail_id();
		$this->assertFalse( is_numeric($thumbnail_id) );

		$attachments = $items[0]->get_attachments();

		if(@file_get_contents ( 'https://www.w3schools.com/w3css/img_lights.jpg' ))
			$this->assertEquals( 1, count( $attachments ) );

		$document_id = $items[2]->get_document();

		if(@file_get_contents ( 'https://www.codeproject.com/KB/GDI-plus/ImageProcessing2/img.jpg' ))
			$this->assertTrue( is_numeric($document_id) );

		$thumbnail_id = $items[2]->get__thumbnail_id();

		if (@file_get_contents ( 'https://images.pexels.com/photos/15074398/pexels-photo-15074398.jpeg' ))
			$this->assertTrue( is_numeric($thumbnail_id) );
		
		$document = $items[3]->get_document();
		$this->assertTrue( wp_http_validate_url($document) !== false );

		$document_id = $items[4]->get_document();
		$this->assertFalse( is_numeric($document_id) );

	}

	/**
	 * @group importer_csv_special_fields
	 */
	public function test_special_fields_status_and_id(){
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$file_name = 'demosaved.csv';
		$csv_importer = $Tainacan_Importer_Handler->initialize_importer('csv');
		$Tainacan_Importer_Handler->save_importer_instance($csv_importer);
		$id = $csv_importer->get_id();
		$importer_instance = $Tainacan_Importer_Handler->get_importer_instance_by_session_id($id);
		// open the file "demosaved.csv" for writing
		$file = fopen($file_name, 'w');

		// save the column headers
		fputcsv($file, array('Column 1', 'special_item_status', 'Unknow Column', 'special_comment_status'));

		// Sample data
		$data = array(
			array('Data 11', 'publish', 'nothing', 'open'),
			array('Data 21', 'private', 'void', 'closed'),
			array('Data 31', 'trash', 'empty', 'open'),
			array('Data 41', 'future', 'null', 'closed'),
			array('Data 51', 'trash', 'zero', 'open')
		);

		// save each row of the data
		foreach ($data as $row){
			fputcsv($file, $row);
		}

		// Close the file
		fclose($file);

		$file_name = $this->move_source_into_uploads( $file_name );
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );
		
		// file isset on importer
		$this->assertTrue( !empty( $importer_instance->get_tmp_file() ) );

		// count total items
		$this->assertEquals( 5, $importer_instance->get_source_number_of_items() );
  
		// get metadata to mapping AVOIDING special fields
		$headers =  $importer_instance->get_source_metadata();
		$this->assertEquals( $headers[1], 'Unknow Column' );
  
		$this->assertEquals( $importer_instance->get_option('item_status_index'), 1 );
  
		// inserting the collection
		$collection = $this->tainacan_entity_factory->create_entity(
			  'collection',
			  array(
				  'name'          => 'Other',
				  'description'   => 'adasdasdsa',
				  'default_order' => 'DESC',
				  'status'		=> 'publish'
			  ),
			  true
		  );
  
		  $metadatum = $this->tainacan_entity_factory->create_entity(
			  'metadatum',
			  array(
				  'name'        => 'Data multiplo',
				  'description' => 'Descreve o dado do campo data.',
				  'collection'  => $collection,
				  'status'      => 'publish',
				  'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				  'multiple'    => 'yes'
			  ),
			  true
		  );
		  
		  $metadatum = $this->tainacan_entity_factory->create_entity(
			  'metadatum',
			  array(
				  'name'        => 'Texto simples',
				  'description' => 'Descreve o dado do campo data.',
				  'collection'  => $collection,
				  'status'      => 'publish',
				  'metadata_type'  => 'Tainacan\Metadata_Types\Text',
				  'multiple'    => 'no'
			  ),
			  true
		  );
		  
		  $collection_definition = [
			  'id' => $collection->get_id(),
			  'total_items' => $importer_instance->get_source_number_of_items(),
		  ];

		  // get collection metadata to map
		$metadata = $Tainacan_Metadata->fetch_by_collection( $collection ) ;

		//create a random mapping
		$map = [];
		foreach ( $metadata as $index => $metadatum ){
			if(isset($headers[$index]))
				$map[$metadatum->get_id()] = $headers[$index];
		}

		$collection_definition['mapping'] = $map;

		// add the collection
		$importer_instance->add_collection( $collection_definition );

		while($importer_instance->run()){
			continue;
		}

		$items = $Tainacan_Items->fetch( ['order'=> 'DESC', 'orderby' => 'ID'], $collection, 'OBJECT' );

		// only 3 items should be published
		$this->assertEquals( 3, count( $items ) );

		//foreach ($items as $item) {
		//  if ( \in_array( $item->get_description(), ['Data 11', 'Data 31', 'Data 51'] ) ) {
		//    $this->assertEquals( 'open', $item->get_comment_status() );
		//  } else {
		//    $this->assertEquals( 'closed', $item->get_comment_status() );
		//  }
		//}
	}

	/**
	 * Regression test: with the default `encode` option (`automatic`), a cell
	 * holding non UTF-8 bytes (ISO-8859-1 or Windows-1252) must be converted to
	 * UTF-8 instead of being imported as an empty string, and Windows-1252-only
	 * bytes (euro sign, curly quotes) must not be read as ISO-8859-1 control chars.
	 *
	 * @group importer
	 */
	public function test_encode_automatic_converts_iso88591_to_utf8() {
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$file_name = 'demosaved_iso88591.csv';
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = $Tainacan_Importer_Handler->initialize_importer('csv');
		$Tainacan_Importer_Handler->save_importer_instance($csv_importer);
		$id = $csv_importer->get_id();
		$importer_instance = $Tainacan_Importer_Handler->get_importer_instance_by_session_id($id);

		$expected_title = 'Conceição';
		$expected_description = 'Descrição com acentuação';
		// 0x80 is the euro sign only in Windows-1252 (a C1 control char in ISO-8859-1)
		$expected_cp1252_title = "Preço: 10\u{20AC}";
		$expected_cp1252_description = "\u{201C}Aspas curvas\u{201D}";

		// first row in ISO-8859-1, second row with Windows-1252-only bytes
		$file_name = $this->write_csv_fixture(
			$file_name,
			[ 'Column 1', 'Column 2' ],
			[
				[
					mb_convert_encoding( $expected_title, 'ISO-8859-1', 'UTF-8' ),
					mb_convert_encoding( $expected_description, 'ISO-8859-1', 'UTF-8' ),
				],
				[
					mb_convert_encoding( $expected_cp1252_title, 'Windows-1252', 'UTF-8' ),
					mb_convert_encoding( $expected_cp1252_description, 'Windows-1252', 'UTF-8' ),
				],
			]
		);

		$file_name = $this->move_source_into_uploads( $file_name );
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );

		$this->assertEquals( 2, $importer_instance->get_source_number_of_items() );

		$headers = $importer_instance->get_source_metadata();
		$this->assertEquals( array( 'Column 1', 'Column 2' ), $headers );

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'          => 'Other',
				'description'   => 'adasdasdsa',
				'default_order' => 'DESC',
				'status'		=> 'publish'
			),
			true
		);

		$collection_definition = [
			'id' => $collection->get_id(),
			'total_items' => $importer_instance->get_source_number_of_items(),
		];

		// map core title and core description to the two columns
		$map = [];
		$metadata = $Tainacan_Metadata->fetch_by_collection( $collection );
		foreach ( $metadata as $metadatum ) {
			if ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Title' ) {
				$map[$metadatum->get_id()] = $headers[0];
			} elseif ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Description' ) {
				$map[$metadatum->get_id()] = $headers[1];
			}
		}
		$this->assertEquals( 2, count( $map ) );

		$collection_definition['mapping'] = $map;

		$importer_instance->add_collection( $collection_definition );
		// default option, kept explicit so the test documents what it covers
		$importer_instance->set_option('encode', 'automatic');

		while ( $importer_instance->run() ) {
			continue;
		}

		$items = $Tainacan_Items->fetch( [], $collection, 'OBJECT' );
		$this->assertEquals( 2, count( $items ) );

		// map of title => description: assertEquals() compares it by key, so the import order does not matter
		$imported = [];
		foreach ( $items as $item ) {
			$imported[ $item->get_title() ] = $item->get_description();
		}
		$this->assertEquals(
			[
				$expected_title        => $expected_description,
				$expected_cp1252_title => $expected_cp1252_description,
			],
			$imported
		);

		unlink( $file_name );
	}

	/**
	 * A Windows-1252 column name must be converted with the default automatic option,
	 * so the mapping screen and the import compare the same UTF-8 header.
	 *
	 * @group importer
	 */
	public function test_automatic_encoding_converts_windows1252_column_names() {
		$this->assert_windows1252_column_names_are_imported( 'automatic' );
	}

	/**
	 * The explicit ISO-8859-1 option converts accented column names as well as values.
	 *
	 * @group importer
	 */
	public function test_iso88591_encoding_converts_windows1252_column_names() {
		$this->assert_windows1252_column_names_are_imported( 'iso88591' );
	}

	/**
	 * A mapped column that is not in the file is reported once, not skipped in silence.
	 *
	 * @group importer
	 */
	public function test_missing_mapped_column_is_logged_once() {
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = $Tainacan_Importer_Handler->initialize_importer( 'csv' );
		$Tainacan_Importer_Handler->save_importer_instance( $csv_importer );
		$importer_instance = $Tainacan_Importer_Handler->get_importer_instance_by_session_id( $csv_importer->get_id() );

		$file_name = $this->write_csv_fixture(
			'demosaved_missing_column.csv',
			array( 'Column 1', 'Column 2' ),
			array(
				array( 'First title', 'First description' ),
				array( 'Second title', 'Second description' ),
			)
		);
		$file_name = $this->move_source_into_uploads( $file_name );
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );

		$headers = $importer_instance->get_source_metadata();
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Missing column',
				'status' => 'publish',
			),
			true
		);

		$map = array();
		$metadata = $Tainacan_Metadata->fetch_by_collection( $collection );
		foreach ( $metadata as $metadatum ) {
			if ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Title' ) {
				$map[ $metadatum->get_id() ] = $headers[0];
			} elseif ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Description' ) {
				$map[ $metadatum->get_id() ] = 'Número da Norma';
			}
		}
		$this->assertEquals( 2, count( $map ) );

		$importer_instance->add_collection(
			array(
				'id'          => $collection->get_id(),
				'mapping'     => $map,
				'total_items' => 2,
			)
		);

		while ( $importer_instance->run() ) {
			continue;
		}

		$items = $Tainacan_Items->fetch( array(), $collection, 'OBJECT' );
		$titles = array();
		foreach ( $items as $item ) {
			$titles[] = $item->get_title();
			$this->assertSame( '', $item->get_description() );
		}
		sort( $titles );
		$this->assertEquals( array( 'First title', 'Second title' ), $titles );

		$messages = array();
		foreach ( $importer_instance->get_error_log() as $entry ) {
			if ( isset( $entry['message'] ) && is_string( $entry['message'] ) ) {
				$messages[] = $entry['message'];
			}
		}
		$expected = 'Mapped column "Número da Norma" was not found in the CSV header.';
		$this->assertEquals( 1, count( array_keys( $messages, $expected, true ) ) );

		unlink( $file_name );
	}

	/**
	 * A matching compound column is expanded before the next mapped name is checked.
	 * Two compound values used to leave the row index above 0, so a later missing
	 * column was never reported.
	 *
	 * @group importer
	 */
	public function test_missing_column_after_compound_is_logged_once() {
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = $Tainacan_Importer_Handler->initialize_importer( 'csv' );
		$Tainacan_Importer_Handler->save_importer_instance( $csv_importer );
		$importer_instance = $Tainacan_Importer_Handler->get_importer_instance_by_session_id( $csv_importer->get_id() );

		$file_name = 'demosaved_compound_then_missing.csv';
		$file = fopen( $file_name, 'w' );
		fwrite( $file, "\"Group|compound(Child1,Child2)\",\"Column 1\"\n" );
		fwrite( $file, "\"Red,Blue||Green,Yellow\",\"First title\"\n" );
		fwrite( $file, "\"One,Two||Three,Four\",\"Second title\"\n" );
		fclose( $file );

		$file_name = $this->move_source_into_uploads( $file_name );
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );
		$importer_instance->set_option( 'enclosure', '"' );

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Compound then missing',
				'status' => 'publish',
			),
			true
		);
		$compound = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Group',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Compound',
				'status'        => 'publish',
				'multiple'      => 'yes',
			),
			true
		);
		$child1 = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Child1',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
				'parent'        => $compound->get_id(),
			),
			true
		);
		$child2 = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Child2',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
				'parent'        => $compound->get_id(),
			),
			true
		);

		$title_id = null;
		$description_id = null;
		foreach ( $Tainacan_Metadata->fetch_by_collection( $collection ) as $metadatum ) {
			if ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Title' ) {
				$title_id = $metadatum->get_id();
			} elseif ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Description' ) {
				$description_id = $metadatum->get_id();
			}
		}

		// Compound is first, so its value list is walked before the missing name.
		$map = array(
			$compound->get_id() => array(
				'Group|compound' => array(
					$child1->get_id() => 'Child1',
					$child2->get_id() => 'Child2',
				),
			),
			$title_id       => 'Column 1',
			$description_id => 'Missing column',
		);

		$importer_instance->add_collection(
			array(
				'id'          => $collection->get_id(),
				'mapping'     => $map,
				'total_items' => 2,
			)
		);

		while ( $importer_instance->run() ) {
			continue;
		}

		$titles = array();
		foreach ( $Tainacan_Items->fetch( array(), $collection, 'OBJECT' ) as $item ) {
			$titles[] = $item->get_title();
		}
		sort( $titles );
		$this->assertEquals( array( 'First title', 'Second title' ), $titles );

		$messages = $this->importer_error_messages( $importer_instance );
		$expected = 'Mapped column "Missing column" was not found in the CSV header.';
		$this->assertEquals( 1, count( array_keys( $messages, $expected, true ) ) );

		unlink( $file_name );
	}

	/**
	 * A short first data row returns before values are mapped. The missing column
	 * must still be recorded, because later rows are not row 0.
	 *
	 * @group importer
	 */
	public function test_missing_column_is_logged_when_first_row_is_short() {
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = $Tainacan_Importer_Handler->initialize_importer( 'csv' );
		$Tainacan_Importer_Handler->save_importer_instance( $csv_importer );
		$importer_instance = $Tainacan_Importer_Handler->get_importer_instance_by_session_id( $csv_importer->get_id() );

		$file_name = 'demosaved_short_first_row.csv';
		$file = fopen( $file_name, 'w' );
		fwrite( $file, "Column 1,Column 2\nOnly one\nSecond title,Second description\n" );
		fclose( $file );

		$file_name = $this->move_source_into_uploads( $file_name );
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Short first row',
				'status' => 'publish',
			),
			true
		);

		$map = array();
		foreach ( $Tainacan_Metadata->fetch_by_collection( $collection ) as $metadatum ) {
			if ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Title' ) {
				$map[ $metadatum->get_id() ] = 'Column 1';
			} elseif ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Description' ) {
				$map[ $metadatum->get_id() ] = 'Número da Norma';
			}
		}

		$importer_instance->add_collection(
			array(
				'id'          => $collection->get_id(),
				'mapping'     => $map,
				'total_items' => 2,
			)
		);

		while ( $importer_instance->run() ) {
			continue;
		}

		$titles = array();
		foreach ( $Tainacan_Items->fetch( array(), $collection, 'OBJECT' ) as $item ) {
			$titles[] = $item->get_title();
		}
		$this->assertEquals( array( 'Second title' ), $titles );

		$messages = $this->importer_error_messages( $importer_instance );
		$expected = 'Mapped column "Número da Norma" was not found in the CSV header.';
		$this->assertEquals( 1, count( array_keys( $messages, $expected, true ) ) );

		unlink( $file_name );
	}

	/**
	 * A saved match for a header this file does not have is kept for a later
	 * file, and this run does not report it as missing. The screen never
	 * listed that header, so the submission omits it.
	 *
	 * @group importer
	 */
	public function test_saved_mapping_for_absent_column_is_kept_and_not_logged() {
		list( $importer_instance, $file_name ) = $this->open_csv_importer(
			array( 'Subject' ),
			array(
				array( 'Alpha' ),
				array( 'Beta' ),
			)
		);

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Absent saved columns',
				'status' => 'publish',
			),
			true
		);
		$signature  = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Data de assinatura',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);
		$group      = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Group',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);

		$ids             = $this->core_metadata_ids( $collection );
		$stale_title     = 'Title|core_title|display_yes';
		$stale_signature = 'Data de assinatura|text|display_no';
		$stale_group     = array(
			'Group|compound|display_no' => array(
				$signature->get_id() => 'Child',
			),
		);

		$importer_instance->save_mapping(
			$collection->get_id(),
			array(
				$ids['title']        => $stale_title,
				$signature->get_id() => $stale_signature,
				$group->get_id()     => $stale_group,
				$ids['description']  => 'Subject',
			)
		);

		// What the mapping screen sends: Subject is on screen, the others are not.
		$importer_instance->add_collection(
			array(
				'id'          => $collection->get_id(),
				'mapping'     => array(
					$ids['description'] => 'Subject',
				),
				'total_items' => 2,
			)
		);

		while ( $importer_instance->run() ) {
			continue;
		}

		$descriptions = array();
		foreach ( \Tainacan\Repositories\Items::get_instance()->fetch( array(), $collection, 'OBJECT' ) as $item ) {
			$descriptions[] = $item->get_description();
		}
		sort( $descriptions );
		$this->assertEquals( array( 'Alpha', 'Beta' ), $descriptions );

		$messages = $this->importer_error_messages( $importer_instance );
		$this->assertNotContains( 'Mapped column "' . $stale_title . '" was not found in the CSV header.', $messages );
		$this->assertNotContains( 'Mapped column "' . $stale_signature . '" was not found in the CSV header.', $messages );
		$this->assertNotContains( 'Mapped column "Group|compound|display_no" was not found in the CSV header.', $messages );

		$saved = $importer_instance->get_mapping( $collection->get_id() );
		$this->assertSame( $stale_title, $saved[ $ids['title'] ] );
		$this->assertSame( $stale_signature, $saved[ $signature->get_id() ] );
		$this->assertEquals( $stale_group, $saved[ $group->get_id() ] );
		$this->assertSame( 'Subject', $saved[ $ids['description'] ] );

		unlink( $file_name );
	}

	/**
	 * A column this file lists is decided by the submission. Clearing it on
	 * the screen drops that saved match. A header the file does not have stays.
	 *
	 * @group importer
	 */
	public function test_submitted_mapping_replaces_columns_present_in_the_file() {
		list( $importer_instance, $file_name ) = $this->open_csv_importer(
			array( 'Column 1', 'Column 2' ),
			array(
				array( 'First title', 'First description' ),
				array( 'Second title', 'Second description' ),
			)
		);

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Replace visible mapping',
				'status' => 'publish',
			),
			true
		);
		$signature  = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Data de assinatura',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
			),
			true
		);

		$ids             = $this->core_metadata_ids( $collection );
		$stale_signature = 'Data de assinatura|text|display_no';
		$importer_instance->save_mapping(
			$collection->get_id(),
			array(
				$ids['description']  => 'Column 2',
				$signature->get_id() => $stale_signature,
			)
		);

		// Column 2 was cleared. Column 1 is newly mapped to the title.
		$importer_instance->add_collection(
			array(
				'id'          => $collection->get_id(),
				'mapping'     => array(
					$ids['title'] => 'Column 1',
				),
				'total_items' => 2,
			)
		);

		while ( $importer_instance->run() ) {
			continue;
		}

		$titles = array();
		foreach ( \Tainacan\Repositories\Items::get_instance()->fetch( array(), $collection, 'OBJECT' ) as $item ) {
			$titles[] = $item->get_title();
			$this->assertSame( '', $item->get_description() );
		}
		sort( $titles );
		$this->assertEquals( array( 'First title', 'Second title' ), $titles );

		$messages = $this->importer_error_messages( $importer_instance );
		$this->assertNotContains( 'Mapped column "' . $stale_signature . '" was not found in the CSV header.', $messages );

		$saved = $importer_instance->get_mapping( $collection->get_id() );
		$this->assertSame( 'Column 1', $saved[ $ids['title'] ] );
		$this->assertSame( $stale_signature, $saved[ $signature->get_id() ] );
		$this->assertArrayNotHasKey( $ids['description'], $saved );

		unlink( $file_name );
	}

	/**
	 * Choosing a title column replaces the saved title match, including one
	 * whose header is not in this file. Skip would omit that header instead.
	 *
	 * @group importer
	 */
	public function test_reassigning_title_replaces_saved_match_for_absent_header() {
		list( $importer_instance, $file_name ) = $this->open_csv_importer(
			array( 'Nome' ),
			array(
				array( 'Item one' ),
			)
		);

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Replace stale title',
				'status' => 'publish',
			),
			true
		);

		$ids         = $this->core_metadata_ids( $collection );
		$stale_title = 'Title|core_title|display_yes';
		$importer_instance->save_mapping(
			$collection->get_id(),
			array(
				$ids['title'] => $stale_title,
			)
		);

		$importer_instance->add_collection(
			array(
				'id'          => $collection->get_id(),
				'mapping'     => array(
					$ids['title'] => 'Nome',
				),
				'total_items' => 1,
			)
		);

		while ( $importer_instance->run() ) {
			continue;
		}

		$items = \Tainacan\Repositories\Items::get_instance()->fetch( array(), $collection, 'OBJECT' );
		$this->assertEquals( 1, count( $items ) );
		$item = array_shift( $items );
		$this->assertSame( 'Item one', $item->get_title() );

		$messages = $this->importer_error_messages( $importer_instance );
		$this->assertNotContains( 'Mapped column "' . $stale_title . '" was not found in the CSV header.', $messages );

		$saved = $importer_instance->get_mapping( $collection->get_id() );
		$this->assertSame( 'Nome', $saved[ $ids['title'] ] );
		$this->assertEquals( 1, count( $saved ) );

		unlink( $file_name );
	}

	/**
	 * A file whose header is only special_* columns lists nothing on the
	 * mapping screen. The submission is empty, the saved matches stay, and
	 * this run does not report them as missing.
	 *
	 * @group importer
	 */
	public function test_special_only_file_keeps_saved_mapping_and_does_not_log_it() {
		list( $importer_instance, $file_name ) = $this->open_csv_importer(
			array( 'special_item_id', 'special_document' ),
			array(
				array( '10', 'https://example.test/file.pdf' ),
			)
		);

		$this->assertSame( array(), $importer_instance->get_source_metadata() );

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Special columns only',
				'status' => 'publish',
			),
			true
		);

		$ids         = $this->core_metadata_ids( $collection );
		$stale_title = 'Title|core_title|display_yes';
		$importer_instance->save_mapping(
			$collection->get_id(),
			array(
				$ids['title'] => $stale_title,
			)
		);

		$importer_instance->add_collection(
			array(
				'id'          => $collection->get_id(),
				'mapping'     => array(),
				'total_items' => 1,
			)
		);

		while ( $importer_instance->run() ) {
			continue;
		}

		$messages = $this->importer_error_messages( $importer_instance );
		$this->assertNotContains( 'Mapped column "' . $stale_title . '" was not found in the CSV header.', $messages );

		$saved = $importer_instance->get_mapping( $collection->get_id() );
		$this->assertSame( $stale_title, $saved[ $ids['title'] ] );

		unlink( $file_name );
	}

	/**
	 * A file that cannot be read is not an empty header list. The stored map
	 * stays as it was, including a column the submission no longer contains.
	 *
	 * @group importer
	 */
	public function test_unreadable_file_does_not_rewrite_saved_mapping() {
		list( $importer_instance, $file_name ) = $this->open_csv_importer(
			array( 'Column 1', 'Column 2' ),
			array(
				array( 'First title', 'First description' ),
			)
		);

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Unreadable mapping file',
				'status' => 'publish',
			),
			true
		);

		$ids = $this->core_metadata_ids( $collection );
		$importer_instance->save_mapping(
			$collection->get_id(),
			array(
				$ids['title']       => 'Column 1',
				$ids['description'] => 'Column 2',
			)
		);

		unlink( $file_name );
		$this->assertFileDoesNotExist( $file_name );

		$importer_instance->add_collection(
			array(
				'id'          => $collection->get_id(),
				'mapping'     => array(
					$ids['title'] => 'Column 1',
				),
				'total_items' => 1,
			)
		);

		$saved = $importer_instance->get_mapping( $collection->get_id() );
		$this->assertSame( 'Column 1', $saved[ $ids['title'] ] );
		$this->assertSame( 'Column 2', $saved[ $ids['description'] ] );
	}

	/**
	 * Bytes 0x80 and 0x93/0x94 are a euro sign and curly quotes in Windows-1252,
	 * and C1 controls in ISO-8859-1. Automatic header decoding must keep the
	 * Windows-1252 characters.
	 *
	 * @group importer
	 */
	public function test_automatic_encoding_reads_windows1252_only_header_bytes() {
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = $Tainacan_Importer_Handler->initialize_importer( 'csv' );
		$Tainacan_Importer_Handler->save_importer_instance( $csv_importer );
		$importer_instance = $Tainacan_Importer_Handler->get_importer_instance_by_session_id( $csv_importer->get_id() );

		$title_header = "Preço: 10\u{20AC}";
		$description_header = "\u{201C}Aspas curvas\u{201D}";

		$file_name = $this->write_csv_fixture(
			'demosaved_cp1252_header.csv',
			array(
				mb_convert_encoding( $title_header, 'Windows-1252', 'UTF-8' ),
				mb_convert_encoding( $description_header, 'Windows-1252', 'UTF-8' ),
			),
			array(
				array( 'Item', 'Note' ),
			)
		);
		$file_name = $this->move_source_into_uploads( $file_name );
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );
		$importer_instance->set_option( 'encode', 'automatic' );

		$headers = $importer_instance->get_source_metadata();
		$this->assertSame( array( $title_header, $description_header ), $headers );
		$this->assertSame( $headers, $importer_instance->raw_source_metadata() );

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Windows-1252 header bytes',
				'status' => 'publish',
			),
			true
		);

		$map = array();
		foreach ( $Tainacan_Metadata->fetch_by_collection( $collection ) as $metadatum ) {
			if ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Title' ) {
				$map[ $metadatum->get_id() ] = $headers[0];
			} elseif ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Description' ) {
				$map[ $metadatum->get_id() ] = $headers[1];
			}
		}

		$importer_instance->add_collection(
			array(
				'id'          => $collection->get_id(),
				'mapping'     => $map,
				'total_items' => 1,
			)
		);

		while ( $importer_instance->run() ) {
			continue;
		}

		$items = $Tainacan_Items->fetch( array(), $collection, 'OBJECT' );
		$this->assertEquals( 1, count( $items ) );
		$item = array_shift( $items );
		$this->assertSame( 'Item', $item->get_title() );
		$this->assertSame( 'Note', $item->get_description() );

		unlink( $file_name );
	}

	/**
	 * Enclosure set to a double quote still allows quotes only on cells that need them.
	 *
	 * @group importer
	 */
	public function test_set_enclosure_quotes_only_cells_that_need_them() {
		$this->assert_optional_quotes_are_imported( '"' );
	}

	/**
	 * A blank Enclosure option uses the same double quote, so a partially quoted file splits.
	 *
	 * @group importer
	 */
	public function test_blank_enclosure_quotes_only_cells_that_need_them() {
		$this->assert_optional_quotes_are_imported( '' );
	}

	/**
	 * A quoted field that contains a line break stays one record when Enclosure is set.
	 *
	 * @group importer
	 */
	public function test_quoted_newline_stays_one_record_when_enclosure_is_set() {
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = $Tainacan_Importer_Handler->initialize_importer( 'csv' );
		$Tainacan_Importer_Handler->save_importer_instance( $csv_importer );
		$importer_instance = $Tainacan_Importer_Handler->get_importer_instance_by_session_id( $csv_importer->get_id() );

		$file_name = 'demosaved_quoted_newline.csv';
		$file = fopen( $file_name, 'w' );
		fwrite( $file, "Column 1,Column 2\n\"line one\nline two\",other\n" );
		fclose( $file );

		$file_name = $this->move_source_into_uploads( $file_name );
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );
		$importer_instance->set_option( 'enclosure', '"' );

		$this->assertSame( array( 'Column 1', 'Column 2' ), $importer_instance->get_source_metadata() );
		$this->assertEquals( 1, $importer_instance->get_source_number_of_items() );

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Quoted newline',
				'status' => 'publish',
			),
			true
		);
		$map = array();
		foreach ( $Tainacan_Metadata->fetch_by_collection( $collection ) as $metadatum ) {
			if ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Title' ) {
				$map[ $metadatum->get_id() ] = 'Column 1';
			} elseif ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Description' ) {
				$map[ $metadatum->get_id() ] = 'Column 2';
			}
		}
		$importer_instance->add_collection(
			array(
				'id'          => $collection->get_id(),
				'mapping'     => $map,
				'total_items' => 1,
			)
		);

		while ( $importer_instance->run() ) {
			continue;
		}

		$items = $Tainacan_Items->fetch( array(), $collection, 'OBJECT' );
		$this->assertEquals( 1, count( $items ) );
		$item = array_shift( $items );
		$this->assertSame( "line one\nline two", $item->get_title() );
		$this->assertSame( 'other', $item->get_description() );

		unlink( $file_name );
	}

	/**
	 * A one-byte enclosure other than " must be the character fgetcsv() uses.
	 *
	 * @group importer
	 */
	public function test_single_quote_enclosure_is_honored() {
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = $Tainacan_Importer_Handler->initialize_importer( 'csv' );
		$Tainacan_Importer_Handler->save_importer_instance( $csv_importer );
		$importer_instance = $Tainacan_Importer_Handler->get_importer_instance_by_session_id( $csv_importer->get_id() );

		$file_name = 'demosaved_single_quote_enclosure.csv';
		$file = fopen( $file_name, 'w' );
		fwrite( $file, "Title,Number\n'Norma, única',123\n" );
		fclose( $file );

		$file_name = $this->move_source_into_uploads( $file_name );
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );
		$importer_instance->set_option( 'enclosure', "'" );

		$this->assertSame( array( 'Title', 'Number' ), $importer_instance->get_source_metadata() );

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Single quote enclosure',
				'status' => 'publish',
			),
			true
		);
		$map = array();
		foreach ( $Tainacan_Metadata->fetch_by_collection( $collection ) as $metadatum ) {
			if ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Title' ) {
				$map[ $metadatum->get_id() ] = 'Title';
			} elseif ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Description' ) {
				$map[ $metadatum->get_id() ] = 'Number';
			}
		}
		$importer_instance->add_collection(
			array(
				'id'          => $collection->get_id(),
				'mapping'     => $map,
				'total_items' => 1,
			)
		);

		while ( $importer_instance->run() ) {
			continue;
		}

		$items = $Tainacan_Items->fetch( array(), $collection, 'OBJECT' );
		$this->assertEquals( 1, count( $items ) );
		$item = array_shift( $items );
		$this->assertSame( 'Norma, única', $item->get_title() );
		$this->assertSame( '123', $item->get_description() );

		unlink( $file_name );
	}

	/**
	 * A blank Enclosure still passes a double quote into str_getcsv() for a compound cell.
	 * An empty string throws on PHP 8.
	 *
	 * @group importer
	 */
	public function test_blank_enclosure_parses_a_compound_cell() {
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = $Tainacan_Importer_Handler->initialize_importer( 'csv' );
		$Tainacan_Importer_Handler->save_importer_instance( $csv_importer );
		$importer_instance = $Tainacan_Importer_Handler->get_importer_instance_by_session_id( $csv_importer->get_id() );

		$file_name = 'demosaved_compound_blank_enclosure.csv';
		$file = fopen( $file_name, 'w' );
		fwrite( $file, "\"Group|compound(Child1,Child2)\",Column 1\n\"Red,Blue\",First title\n" );
		fclose( $file );

		$file_name = $this->move_source_into_uploads( $file_name );
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );
		$this->assertSame( '', $importer_instance->get_option( 'enclosure' ) );

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Compound blank enclosure',
				'status' => 'publish',
			),
			true
		);
		$compound = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Group',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Compound',
				'status'        => 'publish',
			),
			true
		);
		$child1 = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Child1',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
				'parent'        => $compound->get_id(),
			),
			true
		);
		$child2 = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Child2',
				'collection'    => $collection,
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'publish',
				'parent'        => $compound->get_id(),
			),
			true
		);

		$title_id = null;
		foreach ( $Tainacan_Metadata->fetch_by_collection( $collection ) as $metadatum ) {
			if ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Title' ) {
				$title_id = $metadatum->get_id();
			}
		}
		$importer_instance->add_collection(
			array(
				'id'          => $collection->get_id(),
				'mapping'     => array(
					$compound->get_id() => array(
						'Group|compound' => array(
							$child1->get_id() => 'Child1',
							$child2->get_id() => 'Child2',
						),
					),
					$title_id => 'Column 1',
				),
				'total_items' => 1,
			)
		);

		while ( $importer_instance->run() ) {
			continue;
		}

		$items = $Tainacan_Items->fetch( array(), $collection, 'OBJECT' );
		$this->assertEquals( 1, count( $items ) );
		$item = array_shift( $items );
		$this->assertSame( 'First title', $item->get_title() );

		unlink( $file_name );
	}

	/**
	 * A delimiter longer than one byte must be reported, not thrown as a ValueError.
	 *
	 * @group importer
	 */
	public function test_delimiter_longer_than_one_byte_is_logged() {
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = $Tainacan_Importer_Handler->initialize_importer( 'csv' );
		$Tainacan_Importer_Handler->save_importer_instance( $csv_importer );
		$importer_instance = $Tainacan_Importer_Handler->get_importer_instance_by_session_id( $csv_importer->get_id() );

		$file_name = $this->move_source_into_uploads(
			$this->write_csv_fixture( 'demosaved_long_delimiter.csv', array( 'Column 1' ), array( array( 'Value' ) ) )
		);
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );
		$importer_instance->set_option( 'delimiter', '||' );

		$this->assertSame( array(), $importer_instance->get_source_metadata() );

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Long delimiter',
				'status' => 'publish',
			),
			true
		);
		$importer_instance->add_collection(
			array(
				'id'          => $collection->get_id(),
				'mapping'     => array(),
				'total_items' => 1,
			)
		);

		while ( $importer_instance->run() ) {
			continue;
		}

		$found = false;
		foreach ( $this->importer_error_messages( $importer_instance ) as $message ) {
			if ( false !== strpos( $message, 'Unable to read the source file' ) ) {
				$found = true;
			}
		}
		$this->assertTrue( $found );

		unlink( $file_name );
	}

	/**
	 * UTF-8 BOM on the first column must not break special field detection.
	 *
	 * @group importer_csv_special_fields
	 */
	public function test_utf8_bom_special_item_id() {
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$file_name = 'demosaved_bom.csv';
		$csv_importer = $Tainacan_Importer_Handler->initialize_importer('csv');
		$Tainacan_Importer_Handler->save_importer_instance($csv_importer);
		$id = $csv_importer->get_id();
		$importer_instance = $Tainacan_Importer_Handler->get_importer_instance_by_session_id($id);

		$file = fopen($file_name, 'w');
		fwrite($file, "\xEF\xBB\xBF");
		fputcsv($file, array('special_item_id', 'Column 1', 'Column 2'));
		fputcsv($file, array('101', 'Data 11', 'Data 12'));
		fputcsv($file, array('102', 'Data 21', 'Data 22'));
		fclose($file);

		$file_name = $this->move_source_into_uploads( $file_name );
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );

		$this->assertEquals( 2, $importer_instance->get_source_number_of_items() );

		$raw_headers = $importer_instance->raw_source_metadata();
		$this->assertEquals( 'special_item_id', $raw_headers[0] );
		$this->assertStringNotContainsString( "\xEF\xBB\xBF", $raw_headers[0] );

		$headers = $importer_instance->get_source_metadata();
		$this->assertEquals( array( 'Column 1', 'Column 2' ), $headers );
		$this->assertEquals( 0, $importer_instance->get_option('item_id_index') );

		$special_fields = $importer_instance->get_source_special_fields();
		$this->assertEquals( array( 'special_item_id' ), $special_fields );
	}

	/**
	 * @group importer
	 */
	public function test_set_tmp_file_rejects_paths_outside_uploads() {
		$importer = \Tainacan\Importer_Handler::get_instance()->initialize_importer( 'csv' );

		$this->assertFalse( $importer->set_tmp_file( '/etc/passwd' ) );
		$this->assertFalse( $importer->set_tmp_file( '../../../wp-config.php' ) );
		$this->assertNull( $importer->get_tmp_file() );

		$file_name = 'outside-uploads.csv';
		$file = fopen( $file_name, 'w' );
		fputcsv( $file, [ 'Column 1' ] );
		fputcsv( $file, [ 'Value' ] );
		fclose( $file );

		$this->assertFalse( $importer->set_tmp_file( $file_name ) );
		$this->assertNull( $importer->get_tmp_file() );
		$this->assertSame( [], $importer->get_source_metadata() );
		unlink( $file_name );

		$allowed = $this->move_source_into_uploads( $this->write_csv_fixture( 'inside-uploads.csv', [ 'Column 1' ], [ [ 'Value' ] ] ) );
		$this->assertNotFalse( $allowed );
		$this->assertTrue( $importer->set_tmp_file( $allowed ) );
		$this->assertSame( [ 'Column 1' ], $importer->get_source_metadata() );
	}

	/**
	 * A path already stored on the object, outside uploads, must not be opened.
	 *
	 * @group importer
	 */
	public function test_get_tmp_file_ignores_unvalidated_stored_path() {
		$importer = \Tainacan\Importer_Handler::get_instance()->initialize_importer( 'csv' );
		$reflection = new \ReflectionProperty( $importer, 'tmp_file' );
		$reflection->setAccessible( true );
		$reflection->setValue( $importer, '/etc/passwd' );

		$this->assertNull( $importer->get_tmp_file() );
		$this->assertSame( [], $importer->get_source_metadata() );
	}

	/**
	 * Imports one Windows-1252 row whose column names contain accents.
	 *
	 * @param string $encode Importer encoding option, `automatic` or `iso88591`.
	 */
	private function assert_windows1252_column_names_are_imported( $encode ) {
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = $Tainacan_Importer_Handler->initialize_importer( 'csv' );
		$Tainacan_Importer_Handler->save_importer_instance( $csv_importer );
		$importer_instance = $Tainacan_Importer_Handler->get_importer_instance_by_session_id( $csv_importer->get_id() );

		$expected_title = 'Conceição';
		$expected_description = 'Norma única';
		$title_header = 'Título';
		$description_header = 'Número da Norma';

		$file_name = $this->write_delimited_csv_fixture(
			'demosaved_header_' . $encode . '.csv',
			array(
				mb_convert_encoding( $title_header, 'Windows-1252', 'UTF-8' ),
				mb_convert_encoding( $description_header, 'Windows-1252', 'UTF-8' ),
			),
			array(
				array(
					mb_convert_encoding( $expected_title, 'Windows-1252', 'UTF-8' ),
					mb_convert_encoding( $expected_description, 'Windows-1252', 'UTF-8' ),
				),
			),
			';'
		);
		$file_name = $this->move_source_into_uploads( $file_name );
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );
		$importer_instance->set_option( 'delimiter', ';' );
		$importer_instance->set_option( 'encode', $encode );

		$headers = $importer_instance->get_source_metadata();
		$this->assertSame( array( $title_header, $description_header ), $headers );
		$this->assertSame( $headers, $importer_instance->raw_source_metadata() );

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Header ' . $encode,
				'status' => 'publish',
			),
			true
		);

		$map = array();
		$metadata = $Tainacan_Metadata->fetch_by_collection( $collection );
		foreach ( $metadata as $metadatum ) {
			if ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Title' ) {
				$map[ $metadatum->get_id() ] = $headers[0];
			} elseif ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Description' ) {
				$map[ $metadatum->get_id() ] = $headers[1];
			}
		}
		$this->assertEquals( 2, count( $map ) );

		$importer_instance->add_collection(
			array(
				'id'          => $collection->get_id(),
				'mapping'     => $map,
				'total_items' => 1,
			)
		);

		while ( $importer_instance->run() ) {
			continue;
		}

		$items = $Tainacan_Items->fetch( array(), $collection, 'OBJECT' );
		$this->assertEquals( 1, count( $items ) );
		$item = array_shift( $items );
		$this->assertSame( $expected_title, $item->get_title() );
		$this->assertSame( $expected_description, $item->get_description() );

		foreach ( $importer_instance->get_error_log() as $entry ) {
			if ( isset( $entry['message'] ) && is_string( $entry['message'] ) ) {
				$this->assertSame( false, strpos( $entry['message'], 'was not found in the CSV header' ) );
			}
		}

		unlink( $file_name );
	}

	/**
	 * Imports a semicolon file that quotes a cell only when the cell contains the delimiter.
	 *
	 * @param string $enclosure Enclosure option. Empty string and `"` must parse the same way.
	 */
	private function assert_optional_quotes_are_imported( $enclosure ) {
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$Tainacan_Importer_Handler = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = $Tainacan_Importer_Handler->initialize_importer( 'csv' );
		$Tainacan_Importer_Handler->save_importer_instance( $csv_importer );
		$importer_instance = $Tainacan_Importer_Handler->get_importer_instance_by_session_id( $csv_importer->get_id() );

		$suffix = ( '' === $enclosure ) ? 'blank' : 'set';
		$file_name = 'demosaved_optional_quotes_' . $suffix . '.csv';
		$file = fopen( $file_name, 'w' );
		fwrite( $file, "Título;Número;Codigo\n\"Norma; única\";123;abc\nplain;456;def\n" );
		fclose( $file );

		$file_name = $this->move_source_into_uploads( $file_name );
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );
		$importer_instance->set_option( 'delimiter', ';' );
		$importer_instance->set_option( 'enclosure', $enclosure );

		$this->assertSame(
			array( 'Título', 'Número', 'Codigo' ),
			$importer_instance->get_source_metadata()
		);
		$this->assertEquals( 2, $importer_instance->get_source_number_of_items() );

		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Optional quotes ' . $suffix,
				'status' => 'publish',
			),
			true
		);
		$map = array();
		foreach ( $Tainacan_Metadata->fetch_by_collection( $collection ) as $metadatum ) {
			if ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Title' ) {
				$map[ $metadatum->get_id() ] = 'Título';
			} elseif ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Core_Description' ) {
				$map[ $metadatum->get_id() ] = 'Número';
			}
		}
		$this->assertEquals( 2, count( $map ) );

		$importer_instance->add_collection(
			array(
				'id'          => $collection->get_id(),
				'mapping'     => $map,
				'total_items' => 2,
			)
		);

		while ( $importer_instance->run() ) {
			continue;
		}

		$imported = array();
		foreach ( $Tainacan_Items->fetch( array(), $collection, 'OBJECT' ) as $item ) {
			$imported[ $item->get_title() ] = $item->get_description();
		}
		$this->assertEquals(
			array(
				'Norma; única' => '123',
				'plain'        => '456',
			),
			$imported
		);

		unlink( $file_name );
	}

	/**
	 * Opens a CSV importer on a fixture stored in the uploads directory.
	 *
	 * @param string[] $headers Header cells.
	 * @param array[]  $rows    Data rows.
	 * @return array Importer instance and the uploads path of the fixture.
	 */
	private function open_csv_importer( array $headers, array $rows ) {
		$handler      = \Tainacan\Importer_Handler::get_instance();
		$csv_importer = $handler->initialize_importer( 'csv' );
		$handler->save_importer_instance( $csv_importer );
		$importer_instance = $handler->get_importer_instance_by_session_id( $csv_importer->get_id() );

		$file_name = $this->write_csv_fixture(
			'demosaved-' . uniqid( '', true ) . '.csv',
			$headers,
			$rows
		);
		$file_name = $this->move_source_into_uploads( $file_name );
		$this->assertNotFalse( $file_name );
		$importer_instance->set_tmp_file( $file_name );

		return array( $importer_instance, $file_name );
	}

	/**
	 * Core title and description ids for a collection.
	 *
	 * @param \Tainacan\Entities\Collection $collection Collection that owns the metadata.
	 * @return array Title and description metadatum ids.
	 */
	private function core_metadata_ids( $collection ) {
		$ids = array(
			'title'       => null,
			'description' => null,
		);
		foreach ( \Tainacan\Repositories\Metadata::get_instance()->fetch_by_collection( $collection ) as $metadatum ) {
			if ( $metadatum->get_metadata_type() === 'Tainacan\Metadata_Types\Core_Title' ) {
				$ids['title'] = $metadatum->get_id();
			} elseif ( $metadatum->get_metadata_type() === 'Tainacan\Metadata_Types\Core_Description' ) {
				$ids['description'] = $metadatum->get_id();
			}
		}
		$this->assertNotNull( $ids['title'] );
		$this->assertNotNull( $ids['description'] );
		return $ids;
	}

	/**
	 * Error log messages recorded by an importer.
	 *
	 * @param \Tainacan\Importer\Importer $importer Importer instance.
	 * @return string[]
	 */
	private function importer_error_messages( $importer ) {
		$messages = array();
		foreach ( $importer->get_error_log() as $entry ) {
			if ( isset( $entry['message'] ) && is_string( $entry['message'] ) ) {
				$messages[] = $entry['message'];
			}
		}
		return $messages;
	}

	private function write_csv_fixture( $file_name, array $headers, array $rows ) {
		$file = fopen( $file_name, 'w' );
		fputcsv( $file, $headers );
		foreach ( $rows as $row ) {
			fputcsv( $file, $row );
		}
		fclose( $file );
		return $file_name;
	}

	/**
	 * Writes a CSV fixture with an explicit field delimiter.
	 *
	 * @param string $file_name Destination file name.
	 * @param array  $headers   Header cells, already encoded as the file should store them.
	 * @param array  $rows      Data rows, already encoded as the file should store them.
	 * @param string $delimiter Field delimiter.
	 * @return string Path of the written file.
	 */
	private function write_delimited_csv_fixture( $file_name, array $headers, array $rows, $delimiter ) {
		$file = fopen( $file_name, 'w' );
		fputcsv( $file, $headers, $delimiter );
		foreach ( $rows as $row ) {
			fputcsv( $file, $row, $delimiter );
		}
		fclose( $file );
		return $file_name;
	}

	/**
	 * set_tmp_file() only accepts files inside the uploads directory.
	 *
	 * @param string $file_name Path to an existing file.
	 * @return string|false Destination path, or false on failure.
	 */
	private function move_source_into_uploads( $file_name ) {
		$upload_dir = wp_upload_dir();
		if ( ! empty( $upload_dir['error'] ) ) {
			return false;
		}

		$destination = trailingslashit( $upload_dir['basedir'] ) . wp_unique_filename( $upload_dir['basedir'], basename( $file_name ) );
		$moved = @rename( $file_name, $destination );
		if ( ! $moved ) {
			$moved = copy( $file_name, $destination );
			if ( $moved && file_exists( $file_name ) ) {
				unlink( $file_name );
			}
		}

		return $moved ? $destination : false;
	}
}
