<?php
/**
 * Tests for resumable CSV attachment imports and per-iteration checkpoint persistence.
 *
 * @package Test_Tainacan
 */

namespace Tainacan\Tests;

/**
 * Class Test_CSV_Resumable_Attachments
 *
 * @group importer
 * @group csv-resumable
 * @package Test_Tainacan
 */
class Test_CSV_Resumable_Attachments extends TAINACAN_UnitTestCase {

	/**
	 * Background process IDs created during a test, for cleanup.
	 *
	 * @var array
	 */
	private $created_process_ids = array();

	/**
	 * Uploaded CSV attachment IDs created during a test, for cleanup.
	 *
	 * @var array
	 */
	private $created_attachment_ids = array();

	/**
	 * Temporary file paths created during a test, for cleanup.
	 *
	 * @var array
	 */
	private $created_files = array();

	/**
	 * Lock transient names set during a test, for cleanup.
	 *
	 * @var array
	 */
	private $created_lock_transients = array();

	/**
	 * Set up test environment before each test.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();

		$this->created_process_ids     = array();
		$this->created_attachment_ids  = array();
		$this->created_files           = array();
		$this->created_lock_transients = array();
	}

	/**
	 * Clean up background process rows, uploaded files, logs, and locks after each test.
	 *
	 * @return void
	 */
	public function tearDown(): void {
		global $wpdb;

		foreach ( $this->created_lock_transients as $transient_name ) {
			delete_site_transient( $transient_name );
		}

		$upload_dir  = wp_upload_dir();
		$logs_folder = trailingslashit( $upload_dir['basedir'] ) . 'tainacan';

		foreach ( $this->created_process_ids as $process_id ) {
			$row = $this->fetch_bg_process_row( $process_id );
			if ( $row ) {
				$key_log = ! empty( $row->bg_uuid ) ? $row->bg_uuid : $process_id;
				foreach ( array( '', '-error' ) as $suffix ) {
					$log_path = $logs_folder . '/bg-import-' . $key_log . $suffix . '.log';
					if ( file_exists( $log_path ) ) {
						wp_delete_file( $log_path );
					}
				}
			}

			$wpdb->delete(
				$wpdb->prefix . 'tnc_bg_process',
				array( 'ID' => $process_id ),
				array( '%d' )
			);
		}

		foreach ( $this->created_attachment_ids as $attachment_id ) {
			if ( get_post( $attachment_id ) ) {
				wp_delete_attachment( $attachment_id, true );
			}
		}

		foreach ( $this->created_files as $file_path ) {
			if ( ! empty( $file_path ) && file_exists( $file_path ) ) {
				wp_delete_file( $file_path );
			}
		}

		parent::tearDown();
	}

	/**
	 * Verify that Background_Importer::task() persists the updated checkpoint
	 * to the database immediately after each non-final iteration.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_bg_importer_task_persists_checkpoint_after_each_iteration() {
		$setup      = $this->create_csv_bg_import_fixture( array( 'Item 1', 'Item 2', 'Item 3' ) );
		$process_id = $setup['process_id'];

		$bg_importer = $this->create_owned_bg_importer( $process_id );
		$batch       = $this->load_batch_from_db( $process_id );

		$result = $bg_importer->task( $batch );

		$this->assertNotFalse( $result, 'First iteration of a 3-item import should return the updated batch.' );

		$row = $this->fetch_bg_process_row( $process_id );
		$this->assertNotNull( $row, 'Background process row should still exist.' );

		$persisted_data = maybe_unserialize( $row->data );
		$this->assertIsArray( $persisted_data );
		$this->assertSame(
			1,
			(int) $persisted_data['current_collection_item'],
			'Database checkpoint should already advance current_collection_item to 1 after iteration 1.'
		);
		$this->assertNotEmpty(
			$row->processed_last,
			'processed_last timestamp should be persisted after iteration 1.'
		);
		$this->assertNotSame(
			'0000-00-00 00:00:00',
			$row->processed_last,
			'processed_last timestamp should be updated from its default after iteration 1.'
		);
		$this->assertGreaterThan(
			0,
			strtotime( $row->processed_last . ' UTC' ),
			'processed_last should be a valid UTC timestamp after iteration 1.'
		);
		$this->assertSame(
			33,
			(int) $row->progress_value,
			'progress_value should be updated in the database after iteration 1.'
		);
	}

	/**
	 * Verify that resuming from the persisted DB row after an abrupt mid-batch
	 * crash finishes the import without duplicating already-imported items.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_bg_importer_resumes_from_last_persisted_iteration_without_duplicating_items() {
		$titles     = array( 'Item Alpha', 'Item Beta', 'Item Gamma' );
		$setup      = $this->create_csv_bg_import_fixture( $titles );
		$process_id = $setup['process_id'];
		$collection = $setup['collection'];

		$worker_one = new \Tainacan\Background_Importer();
		$batch      = $this->load_batch_from_db( $process_id );

		// Process the first two items, then discard in-memory state to simulate a PHP fatal timeout.
		$batch = $worker_one->task( $batch );
		$this->assertNotFalse( $batch );

		$batch = $worker_one->task( $batch );
		$this->assertNotFalse( $batch );

		unset( $batch, $worker_one );

		// Resume from the database row in a brand-new worker instance.
		$worker_two    = new \Tainacan\Background_Importer();
		$resumed_batch = $this->load_batch_from_db( $process_id );
		$steps         = 0;

		while ( false !== $resumed_batch ) {
			$resumed_batch = $worker_two->task( $resumed_batch );
			++$steps;
			$this->assertLessThanOrEqual( 10, $steps, 'Resumed import should finish within a bounded number of iterations.' );
		}

		$items_repo = \Tainacan\Repositories\Items::get_instance();
		$items      = $items_repo->fetch( array(), $collection, 'OBJECT' );

		$this->assertCount( 3, $items, 'Resumed import must create exactly 3 items without duplicating items 1 or 2.' );

		$imported_titles = array();
		foreach ( $items as $item ) {
			$imported_titles[] = $item->get_title();
		}
		sort( $imported_titles );
		sort( $titles );

		$this->assertSame( $titles, $imported_titles, 'Imported item titles should match all 3 CSV rows.' );
	}

	/**
	 * Verify that Background_Importer::task() does not overwrite the database row
	 * when an active worker has lost ownership of the process (issue #1285).
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_bg_importer_task_skips_checkpoint_write_when_worker_lost_ownership() {
		global $wpdb;

		$setup      = $this->create_csv_bg_import_fixture( array( 'Row 1', 'Row 2' ) );
		$process_id = $setup['process_id'];
		$table      = $wpdb->prefix . 'tnc_bg_process';

		$bg_importer = $this->create_owned_bg_importer( $process_id );
		$batch       = $this->load_batch_from_db( $process_id );
		$before_row  = $this->fetch_bg_process_row( $process_id );

		// Case 1: Watchdog re-queued the process (status changed from running to waiting).
		$wpdb->update(
			$table,
			array( 'status' => 'waiting' ),
			array( 'ID' => $process_id ),
			array( '%s' ),
			array( '%d' )
		);

		$after_step_one = $bg_importer->task( $batch );
		$this->assertNotFalse( $after_step_one );

		$row_after_requeue = $this->fetch_bg_process_row( $process_id );
		$this->assertSame(
			$before_row->data,
			$row_after_requeue->data,
			'Stale worker must not overwrite DB checkpoint after status changed to waiting.'
		);
		$this->assertSame(
			(int) $before_row->progress_value,
			(int) $row_after_requeue->progress_value,
			'Stale worker must not overwrite progress_value after losing status ownership.'
		);

		// Case 2: Status is running again, but another worker holds the process lock (final iteration).
		$wpdb->update(
			$table,
			array( 'status' => 'running' ),
			array( 'ID' => $process_id ),
			array( '%s' ),
			array( '%d' )
		);

		$lock_transient = $this->get_object_property( $bg_importer, 'identifier' ) . '_process_lock';
		set_site_transient( $lock_transient, 'another-worker' );

		$after_step_two = $bg_importer->task( $after_step_one );
		$this->assertFalse( $after_step_two );

		$row_after_takeover = $this->fetch_bg_process_row( $process_id );
		$this->assertSame(
			$before_row->data,
			$row_after_takeover->data,
			'Stale worker must not overwrite DB checkpoint on final iteration after another worker took the lock.'
		);
	}

	/**
	 * Verify that an aborted importer iteration throws the expected exception
	 * without overwriting the last valid persisted checkpoint.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_bg_importer_task_throws_on_abort_without_overwriting_last_checkpoint() {
		$setup         = $this->create_csv_bg_import_fixture( array( 'First', 'Second', 'Third' ) );
		$process_id    = $setup['process_id'];
		$uploaded_file = $setup['uploaded_file'];

		$bg_importer = new \Tainacan\Background_Importer();
		$batch       = $this->load_batch_from_db( $process_id );

		// Iteration 1 succeeds and persists current_collection_item === 1.
		$batch = $bg_importer->task( $batch );
		$this->assertNotFalse( $batch );

		$checkpoint_row  = $this->fetch_bg_process_row( $process_id );
		$checkpoint_data = maybe_unserialize( $checkpoint_row->data );
		$this->assertSame(
			1,
			(int) $checkpoint_data['current_collection_item'],
			'Checkpoint after iteration 1 should record current_collection_item === 1.'
		);

		// Remove the CSV source file so iteration 2 triggers CSV::process_item() -> abort().
		wp_delete_file( $uploaded_file );
		$this->assertFileDoesNotExist( $uploaded_file );

		$thrown = null;
		try {
			$bg_importer->task( $batch );
		} catch ( \Exception $e ) {
			$thrown = $e;
		}

		$this->assertInstanceOf( \Exception::class, $thrown, 'Aborted importer must throw an Exception.' );
		$this->assertSame( 'Process aborted by Importer', $thrown->getMessage() );

		$row_after_abort  = $this->fetch_bg_process_row( $process_id );
		$data_after_abort = maybe_unserialize( $row_after_abort->data );

		$this->assertSame(
			$checkpoint_row->data,
			$row_after_abort->data,
			'Database checkpoint must remain unchanged when task() aborts.'
		);
		$this->assertSame(
			1,
			(int) $data_after_abort['current_collection_item'],
			'Persisted current_collection_item should retain the last valid checkpoint.'
		);
	}

	/**
	 * Create a collection, a single-column Title CSV file, and a running Background_Importer DB row.
	 *
	 * @param array $titles List of item titles to write as CSV rows.
	 * @return array Fixture data containing collection, process_id, uploaded_file, and attachment_id.
	 */
	private function create_csv_bg_import_fixture( array $titles ) {
		$collection = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'CSV Checkpoint Collection ' . uniqid(),
				'status' => 'publish',
			),
			true
		);

		$title_metadatum = $collection->get_core_title_metadatum();

		$source_name = 'csv-checkpoint-' . uniqid() . '.csv';
		$tmp_path    = wp_tempnam( $source_name );
		$this->assertNotFalse( $tmp_path );
		$this->created_files[] = $tmp_path;

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Write small test CSV fixture.
		$handle = fopen( $tmp_path, 'w' );
		$this->assertNotFalse( $handle );
		fputcsv( $handle, array( 'Title' ), ',', '"', '\\' );
		foreach ( $titles as $title ) {
			fputcsv( $handle, array( $title ), ',', '"', '\\' );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close test CSV fixture handle.
		fclose( $handle );

		$handler  = \Tainacan\Importer_Handler::get_instance();
		$importer = $handler->initialize_importer( 'csv' );

		$file_array = array(
			'name'     => $source_name,
			'type'     => 'text/csv',
			'tmp_name' => $tmp_path,
			'error'    => 0,
			'size'     => filesize( $tmp_path ),
		);
		$this->assertTrue( $importer->add_file( $file_array ) );

		$uploaded_file = $importer->get_tmp_file();
		$attachment_id = (int) $importer->get_tmp_file_id();

		$this->created_files[]          = $uploaded_file;
		$this->created_attachment_ids[] = $attachment_id;

		$importer->add_collection(
			array(
				'id'          => $collection->get_id(),
				'total_items' => count( $titles ),
				'mapping'     => array(
					$title_metadatum->get_id() => 'Title',
				),
			)
		);

		$queue = new \Tainacan\Background_Importer();
		$queue
			->data( $importer->_to_Array( true ) )
			->set_name( 'CSV Importer' )
			->save();

		$process_id = (int) $queue->ID;
		$this->assertGreaterThan( 0, $process_id );
		$this->created_process_ids[] = $process_id;

		$queue->open( $process_id );

		return array(
			'collection'    => $collection,
			'process_id'    => $process_id,
			'uploaded_file' => $uploaded_file,
			'attachment_id' => $attachment_id,
		);
	}

	/**
	 * Instantiate a Background_Importer configured as an active handle() worker
	 * owning the given process ID and lock transient.
	 *
	 * @param int $process_id Background process row ID.
	 * @return \Tainacan\Background_Importer
	 */
	private function create_owned_bg_importer( $process_id ) {
		$bg_importer     = new \Tainacan\Background_Importer();
		$bg_importer->ID = (int) $process_id;

		$lock_value     = 'test-lock-' . $process_id . '-' . uniqid();
		$lock_transient = $this->get_object_property( $bg_importer, 'identifier' ) . '_process_lock';

		$this->set_object_property( $bg_importer, 'process_lock_in_time', $lock_value );
		set_site_transient( $lock_transient, $lock_value );
		$this->created_lock_transients[] = $lock_transient;

		return $bg_importer;
	}

	/**
	 * Fetch a raw row from the tnc_bg_process table.
	 *
	 * @param int $process_id Background process row ID.
	 * @return object|null
	 */
	private function fetch_bg_process_row( $process_id ) {
		global $wpdb;

		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}tnc_bg_process WHERE ID = %d",
				$process_id
			)
		);
	}

	/**
	 * Build a batch object from the persisted tnc_bg_process row.
	 *
	 * @param int $process_id Background process row ID.
	 * @return \stdClass
	 */
	private function load_batch_from_db( $process_id ) {
		$row = $this->fetch_bg_process_row( $process_id );
		$this->assertNotNull( $row );

		$batch          = new \stdClass();
		$batch->key     = $row->ID;
		$batch->data    = maybe_unserialize( $row->data );
		$batch->status  = $row->status;
		$batch->bg_uuid = $row->bg_uuid;

		return $batch;
	}

	/**
	 * Read a protected or private property via reflection.
	 *
	 * @param object $target Target object.
	 * @param string $name   Property name.
	 * @return mixed
	 */
	private function get_object_property( $target, $name ) {
		$property = new \ReflectionProperty( $target, $name );
		if ( PHP_VERSION_ID < 80100 ) {
			$property->setAccessible( true );
		}
		return $property->getValue( $target );
	}

	/**
	 * Write a protected or private property via reflection.
	 *
	 * @param object $target Target object.
	 * @param string $name   Property name.
	 * @param mixed  $value  Property value.
	 * @return void
	 */
	private function set_object_property( $target, $name, $value ) {
		$property = new \ReflectionProperty( $target, $name );
		if ( PHP_VERSION_ID < 80100 ) {
			$property->setAccessible( true );
		}
		$property->setValue( $target, $value );
	}
}
