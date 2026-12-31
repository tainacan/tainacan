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
	 * Temporary directory paths created during a test, for cleanup.
	 *
	 * @var array
	 */
	private $created_dirs = array();

	/**
	 * Lock transient names set during a test, for cleanup.
	 *
	 * @var array
	 */
	private $created_lock_transients = array();

	/**
	 * Define TAINACAN_DOING_IMPORT as false before tests call Background_Importer::task()
	 * so it cannot permanently leak as true into later test classes (e.g., test-api-logs.php,
	 * where Logs::filter_log_title() appends "(Importer)"). Running in-process avoids
	 * PHPUnit 9.6 @runInSeparateProcess failures caused by WP/vendor deprecation notices on stderr.
	 *
	 * @return void
	 */
	public static function setUpBeforeClass(): void {
		parent::setUpBeforeClass();

		if ( ! defined( 'TAINACAN_DOING_IMPORT' ) ) {
			define( 'TAINACAN_DOING_IMPORT', false );
		}
	}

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
		$this->created_dirs            = array();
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

		foreach ( array_reverse( $this->created_dirs ) as $dir_path ) {
			if ( ! empty( $dir_path ) && is_dir( $dir_path ) ) {
				$entries = scandir( $dir_path );
				if ( is_array( $entries ) ) {
					foreach ( $entries as $entry ) {
						if ( '.' === $entry || '..' === $entry ) {
							continue;
						}
						$entry_path = $dir_path . DIRECTORY_SEPARATOR . $entry;
						if ( is_file( $entry_path ) ) {
							wp_delete_file( $entry_path );
						}
					}
				}
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Clean up temporary test fixture directory.
				rmdir( $dir_path );
			}
		}

		\Tainacan\Repositories\Items::get_instance()->enable_logs();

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
	 * Verify that CSV::run() drains special_attachments one file per iteration
	 * before advancing to the next item.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_csv_drains_special_attachments_one_per_run_iteration() {
		$server_dir = $this->create_server_attachment_dir( array( 'a.jpg', 'b.jpg', 'c.jpg' ) );
		$setup      = $this->create_csv_importer_fixture(
			array( 'Title', 'special_attachments' ),
			array(
				array( 'Item With Three', 'a.jpg||b.jpg||c.jpg' ),
				array( 'Item Without Attachments', '' ),
			),
			array( 'server_path' => $server_dir )
		);

		$importer   = $setup['importer'];
		$collection = $setup['collection'];
		$items_repo = \Tainacan\Repositories\Items::get_instance();

		// Iteration 1: inserts Item 1 with 0 attachments and queues 3 attachments.
		$r1 = $importer->run();
		$this->assertNotFalse( $r1 );
		$this->assertSame( 0, (int) $importer->get_current_collection_item() );

		$items = $items_repo->fetch( array(), $collection, 'OBJECT' );
		$this->assertCount( 1, $items );
		$item_one = $items[0];
		$this->assertCount( 0, $item_one->get_attachments(), 'Iteration 1 should queue attachments without importing them synchronously.' );

		// Iteration 2: imports 1st attachment, stays on Item 0.
		$r2 = $importer->run();
		$this->assertNotFalse( $r2 );
		$this->assertSame( 0, (int) $importer->get_current_collection_item() );
		$this->assertCount( 1, $item_one->get_attachments() );

		// Iteration 3: imports 2nd attachment, stays on Item 0.
		$r3 = $importer->run();
		$this->assertNotFalse( $r3 );
		$this->assertSame( 0, (int) $importer->get_current_collection_item() );
		$this->assertCount( 2, $item_one->get_attachments() );

		// Iteration 4: imports 3rd attachment and advances to Item 1.
		$r4 = $importer->run();
		$this->assertNotFalse( $r4 );
		$this->assertSame( 1, (int) $importer->get_current_collection_item() );
		$this->assertCount( 3, $item_one->get_attachments() );

		// Iteration 5: inserts Item 2 (0 attachments) and finishes.
		$r5 = $importer->run();
		$this->assertFalse( $r5 );
		$this->assertTrue( $importer->is_finished() );

		$all_items = $this->index_items_by_title( $items_repo->fetch( array(), $collection, 'OBJECT' ) );
		$this->assertCount( 2, $all_items );
		$this->assertCount( 3, $all_items['Item With Three']->get_attachments() );
		$this->assertCount( 0, $all_items['Item Without Attachments']->get_attachments() );
	}

	/**
	 * Verify that a 1-row CSV with attachments stays on item 0 and returns
	 * a positive integer step count on every non-final iteration.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_single_row_csv_with_attachments_stays_on_item_zero_with_positive_step_count() {
		$server_dir = $this->create_server_attachment_dir( array( 'one.jpg', 'two.jpg' ) );
		$setup      = $this->create_csv_importer_fixture(
			array( 'Title', 'special_attachments' ),
			array(
				array( 'Single Row Item', 'one.jpg||two.jpg' ),
			),
			array( 'server_path' => $server_dir )
		);

		$importer   = $setup['importer'];
		$collection = $setup['collection'];

		$this->assertSame( 0, (int) $importer->get_current_collection_item() );
		$this->assertSame( 0, (int) $importer->get_in_step_count() );

		$r1 = $importer->run();
		$this->assertIsInt( $r1 );
		$this->assertGreaterThanOrEqual( 1, $r1 );
		$this->assertSame( 0, (int) $importer->get_current_collection_item() );
		$this->assertFalse( $importer->is_finished() );

		$r2 = $importer->run();
		$this->assertIsInt( $r2 );
		$this->assertGreaterThanOrEqual( 1, $r2 );
		$this->assertSame( 0, (int) $importer->get_current_collection_item() );
		$this->assertFalse( $importer->is_finished() );

		$r3 = $importer->run();
		$this->assertFalse( $r3 );
		$this->assertTrue( $importer->is_finished() );

		$items = \Tainacan\Repositories\Items::get_instance()->fetch( array(), $collection, 'OBJECT' );
		$this->assertCount( 1, $items );
		$this->assertCount( 2, $items[0]->get_attachments() );
	}

	/**
	 * Verify that a mid-queue crash resumes from the persisted Background_Importer
	 * checkpoint without duplicating the item or already-imported attachments.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_crash_mid_attachment_queue_resumes_via_bg_importer_without_duplicating_item_or_attachments() {
		$server_dir = $this->create_server_attachment_dir( array( 'f1.jpg', 'f2.jpg', 'f3.jpg', 'f4.jpg' ) );
		$setup      = $this->create_csv_importer_fixture(
			array( 'Title', 'special_attachments' ),
			array(
				array( 'Resumable Four', 'f1.jpg||f2.jpg||f3.jpg||f4.jpg' ),
			),
			array( 'server_path' => $server_dir )
		);

		$collection = $setup['collection'];
		$process_id = $this->enqueue_bg_importer( $setup['importer'] );

		$worker_one = new \Tainacan\Background_Importer();
		$batch      = $this->load_batch_from_db( $process_id );

		// Iteration 1: creates item and queues 4 attachments.
		$batch = $worker_one->task( $batch );
		$this->assertNotFalse( $batch );

		// Iteration 2: imports attachment 1.
		$batch = $worker_one->task( $batch );
		$this->assertNotFalse( $batch );

		// Iteration 3: imports attachment 2.
		$batch = $worker_one->task( $batch );
		$this->assertNotFalse( $batch );

		// Simulate PHP fatal timeout before attachment 3 by discarding in-memory objects.
		unset( $batch, $worker_one );

		$worker_two    = new \Tainacan\Background_Importer();
		$resumed_batch = $this->load_batch_from_db( $process_id );
		$resumed_steps = 0;

		while ( false !== $resumed_batch ) {
			$resumed_batch = $worker_two->task( $resumed_batch );
			++$resumed_steps;
			$this->assertLessThanOrEqual( 10, $resumed_steps );
		}

		$this->assertSame( 2, $resumed_steps, 'Resumed worker should only process the remaining 2 attachments.' );

		$items = \Tainacan\Repositories\Items::get_instance()->fetch( array(), $collection, 'OBJECT' );
		$this->assertCount( 1, $items, 'Item must not be duplicated after resuming mid-queue.' );
		$this->assertCount( 4, $items[0]->get_attachments(), 'Item must have exactly 4 attachments with zero duplicates.' );
	}

	/**
	 * Verify that special_attachments at column index 0 and attachment-only
	 * update CSVs (empty metadata mapping) both work cleanly.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_special_attachments_at_column_zero_and_attachment_only_update_csv() {
		$server_dir = $this->create_server_attachment_dir( array( 'col0_a.jpg', 'col0_b.jpg', 'upd_a.jpg', 'upd_b.jpg' ) );
		$items_repo = \Tainacan\Repositories\Items::get_instance();

		// Subcase A: special_attachments is column 0.
		$setup_a = $this->create_csv_importer_fixture(
			array( 'special_attachments', 'Title' ),
			array(
				array( 'col0_a.jpg||col0_b.jpg', 'Column Zero Item' ),
			),
			array( 'server_path' => $server_dir )
		);

		$this->assertSame( 0, $setup_a['importer']->get_option( 'attachment_index' ) );
		$steps_a = $this->run_importer_to_completion( $setup_a['importer'] );
		$this->assertSame( 3, $steps_a );
		$this->assertEmpty( $setup_a['importer']->get_error_log() );

		$items_a = $items_repo->fetch( array(), $setup_a['collection'], 'OBJECT' );
		$this->assertCount( 1, $items_a );
		$this->assertSame( 'Column Zero Item', $items_a[0]->get_title() );
		$this->assertCount( 2, $items_a[0]->get_attachments() );

		// Subcase B: attachment-only update CSV with empty metadata mapping.
		$collection_b  = $this->create_test_collection();
		$existing_item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'Existing Target',
				'collection' => $collection_b,
				'status'     => 'publish',
			),
			true
		);

		$setup_b = $this->create_csv_importer_fixture(
			array( 'special_item_id', 'special_attachments' ),
			array(
				array( (string) $existing_item->get_id(), 'upd_a.jpg||upd_b.jpg' ),
			),
			array(
				'server_path'   => $server_dir,
				'repeated_item' => 'update',
			),
			$collection_b,
			array()
		);

		$steps_b = $this->run_importer_to_completion( $setup_b['importer'] );
		$this->assertSame( 3, $steps_b );
		$this->assertEmpty( $setup_b['importer']->get_error_log() );

		$items_b = $items_repo->fetch( array(), $collection_b, 'OBJECT' );
		$this->assertCount( 1, $items_b, 'Attachment-only update must not duplicate the target item.' );
		$this->assertCount( 2, $items_b[0]->get_attachments() );
	}

	/**
	 * Verify empty cells, repeated delimiters, and "0" tokens are filtered out
	 * without extra iterations while sparse valid entries enqueue cleanly.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_empty_cells_repeated_delimiters_and_zero_token_filtering() {
		$server_dir = $this->create_server_attachment_dir( array( 'a.jpg', 'b.jpg' ) );
		$setup      = $this->create_csv_importer_fixture(
			array( 'Title', 'special_attachments' ),
			array(
				array( 'Empty Cell', '' ),
				array( 'Repeated Delims', '||||' ),
				array( 'Sparse Values', 'a.jpg||||b.jpg||' ),
				array( 'Zero Token', '0' ),
			),
			array( 'server_path' => $server_dir )
		);

		$importer = $setup['importer'];

		// Row 0 (""): 1 iteration -> advances to item 1.
		$this->assertNotFalse( $importer->run() );
		$this->assertSame( 1, (int) $importer->get_current_collection_item() );

		// Row 1 ("||||"): 1 iteration -> advances to item 2.
		$this->assertNotFalse( $importer->run() );
		$this->assertSame( 2, (int) $importer->get_current_collection_item() );

		// Row 2 ("a.jpg||||b.jpg||"): 1 + 2 = 3 iterations -> advances to item 3.
		$this->assertNotFalse( $importer->run() );
		$this->assertSame( 2, (int) $importer->get_current_collection_item() );
		$this->assertNotFalse( $importer->run() );
		$this->assertSame( 2, (int) $importer->get_current_collection_item() );
		$this->assertNotFalse( $importer->run() );
		$this->assertSame( 3, (int) $importer->get_current_collection_item() );

		// Row 3 ("0"): 1 iteration -> finishes.
		$this->assertFalse( $importer->run() );
		$this->assertTrue( $importer->is_finished() );

		$items = $this->index_items_by_title(
			\Tainacan\Repositories\Items::get_instance()->fetch( array(), $setup['collection'], 'OBJECT' )
		);
		$this->assertCount( 4, $items );
		$this->assertCount( 0, $items['Empty Cell']->get_attachments() );
		$this->assertCount( 0, $items['Repeated Delims']->get_attachments() );
		$this->assertCount( 2, $items['Sparse Values']->get_attachments() );
		$this->assertCount( 0, $items['Zero Token']->get_attachments() );
	}

	/**
	 * Verify UTF-8 BOM, custom semicolon delimiter, double-quote enclosure, and
	 * quoted multiline metadata work together with resumable attachments.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_custom_delimiter_enclosure_and_utf8_bom_with_attachments() {
		$server_dir = $this->create_server_attachment_dir( array( 'bom_a.jpg', 'bom_b.jpg' ) );
		$collection = $this->create_test_collection();

		$title_meta = $collection->get_core_title_metadatum();
		$desc_meta  = $collection->get_core_description_metadatum();

		$multiline_desc = "First line; with semicolon\nSecond line of description";
		$csv_content    = "\xEF\xBB\xBF"
			. "\"Title\";\"Description\";\"special_attachments\"\n"
			. '"BOM Multiline Item";"' . $multiline_desc . "\";\"bom_a.jpg||bom_b.jpg\"\n";

		$importer = $this->create_importer_from_raw_csv(
			$csv_content,
			array(
				'delimiter'   => ';',
				'enclosure'   => '"',
				'server_path' => $server_dir,
			),
			$collection,
			array(
				$title_meta->get_id() => 'Title',
				$desc_meta->get_id()  => 'Description',
			),
			1
		);

		$steps = $this->run_importer_to_completion( $importer );
		$this->assertSame( 3, $steps );
		$this->assertEmpty( $importer->get_error_log() );

		$items = \Tainacan\Repositories\Items::get_instance()->fetch( array(), $collection, 'OBJECT' );
		$this->assertCount( 1, $items );
		$this->assertSame( 'BOM Multiline Item', $items[0]->get_title() );
		$this->assertSame( $multiline_desc, $items[0]->get_description() );
		$this->assertCount( 2, $items[0]->get_attachments() );
	}

	/**
	 * Verify that special_attachments|REPLACE deletes more than 10 previous
	 * attachments once, preserves the item's document and thumbnail, and does not
	 * delete newly imported attachments on subsequent iterations.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_replace_mode_deletes_more_than_ten_previous_attachments_once_and_preserves_document_and_thumbnail() {
		$server_dir = $this->create_server_attachment_dir( array( 'new1.jpg', 'new2.jpg' ) );
		$collection = $this->create_test_collection();
		$items_repo = \Tainacan\Repositories\Items::get_instance();
		$media      = \Tainacan\Media::get_instance();

		$item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'Item With Many Attachments',
				'collection' => $collection,
				'status'     => 'publish',
			),
			true
		);

		$fixture_img = __DIR__ . '/attachment/tainacan.jpg';
		$old_ids     = array();
		for ( $i = 0; $i < 12; $i++ ) {
			$old_ids[] = $media->insert_attachment_from_file( $fixture_img, $item->get_id() );
		}

		$doc_att_id   = $media->insert_attachment_from_file( $fixture_img, $item->get_id() );
		$thumb_att_id = $media->insert_attachment_from_file( __DIR__ . '/attachment/codeispoetrywp.jpg', $item->get_id() );

		$item->set_document( $doc_att_id );
		$item->set_document_type( 'attachment' );
		$item->set__thumbnail_id( $thumb_att_id );
		$this->assertTrue( $item->validate() );
		$item = $items_repo->update( $item );

		$this->assertCount( 12, $item->get_attachments() );

		$setup = $this->create_csv_importer_fixture(
			array( 'special_item_id', 'special_attachments|REPLACE' ),
			array(
				array( (string) $item->get_id(), 'new1.jpg||new2.jpg' ),
			),
			array(
				'server_path'   => $server_dir,
				'repeated_item' => 'update',
			),
			$collection,
			array()
		);

		$importer = $setup['importer'];

		// Iteration 1: deletes all 12 old attachments once and queues new1.jpg + new2.jpg.
		$this->assertNotFalse( $importer->run() );
		foreach ( $old_ids as $old_id ) {
			$this->assertNull( get_post( $old_id ), 'All 12 previous attachments must be deleted on REPLACE.' );
		}
		$this->assertNotNull( get_post( $doc_att_id ), 'Attachment document must be preserved on REPLACE.' );
		$this->assertNotNull( get_post( $thumb_att_id ), 'Item thumbnail must be preserved on REPLACE.' );

		// Iteration 2: imports new1.jpg.
		$this->assertNotFalse( $importer->run() );
		$after_first = $items_repo->fetch( $item->get_id() )->get_attachments();
		$this->assertCount( 1, $after_first );
		$first_new_id = (int) $after_first[0]->ID;

		// Iteration 3: imports new2.jpg without deleting new1.jpg.
		$this->assertFalse( $importer->run() );

		$reloaded = $items_repo->fetch( $item->get_id() );
		$this->assertNotNull( get_post( $first_new_id ), 'First newly imported attachment must not be deleted when second runs.' );
		$this->assertNotNull( get_post( $doc_att_id ), 'Attachment document must still exist after import finishes.' );
		$this->assertNotNull( get_post( $thumb_att_id ), 'Thumbnail attachment must still exist after import finishes.' );
		$this->assertSame( (int) $doc_att_id, (int) $reloaded->get_document() );
		$this->assertSame( 'attachment', $reloaded->get_document_type() );
		$this->assertSame( (int) $thumb_att_id, (int) get_post_thumbnail_id( $item->get_id() ) );
		$this->assertCount( 2, $reloaded->get_attachments() );
	}

	/**
	 * Verify that special_attachments|REPLACE with an empty cell deletes previous
	 * attachments while preserving the item's document and thumbnail in 1 iteration.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_replace_mode_with_empty_cell_deletes_previous_attachments_and_preserves_document_and_thumbnail() {
		$collection = $this->create_test_collection();
		$items_repo = \Tainacan\Repositories\Items::get_instance();
		$media      = \Tainacan\Media::get_instance();

		$item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'Clear Attachments Item',
				'collection' => $collection,
				'status'     => 'publish',
			),
			true
		);

		$fixture_img = __DIR__ . '/attachment/tainacan.jpg';
		$old_ids     = array(
			$media->insert_attachment_from_file( $fixture_img, $item->get_id() ),
			$media->insert_attachment_from_file( $fixture_img, $item->get_id() ),
			$media->insert_attachment_from_file( $fixture_img, $item->get_id() ),
		);

		$doc_att_id   = $media->insert_attachment_from_file( $fixture_img, $item->get_id() );
		$thumb_att_id = $media->insert_attachment_from_file( __DIR__ . '/attachment/codeispoetrywp.jpg', $item->get_id() );

		$item->set_document( $doc_att_id );
		$item->set_document_type( 'attachment' );
		$item->set__thumbnail_id( $thumb_att_id );
		$this->assertTrue( $item->validate() );
		$item = $items_repo->update( $item );

		$setup = $this->create_csv_importer_fixture(
			array( 'special_item_id', 'special_attachments|REPLACE' ),
			array(
				array( (string) $item->get_id(), '' ),
			),
			array(
				'repeated_item' => 'update',
			),
			$collection,
			array()
		);

		$importer = $setup['importer'];

		// Should finish in a single iteration with no pending queue.
		$this->assertFalse( $importer->run() );
		$this->assertTrue( $importer->is_finished() );
		$this->assertNull( $importer->get_transient( 'csv_pending_attachments' ) );

		foreach ( $old_ids as $old_id ) {
			$this->assertNull( get_post( $old_id ) );
		}

		$reloaded = $items_repo->fetch( $item->get_id() );
		$this->assertNotNull( get_post( $doc_att_id ) );
		$this->assertNotNull( get_post( $thumb_att_id ) );
		$this->assertSame( (int) $doc_att_id, (int) $reloaded->get_document() );
		$this->assertSame( (int) $thumb_att_id, (int) get_post_thumbnail_id( $item->get_id() ) );
		$this->assertCount( 0, $reloaded->get_attachments() );
		$this->assertTrue( $items_repo->get_enabled_logs(), 'Items repository logs must be enabled after REPLACE with an empty cell.' );
	}

	/**
	 * Verify that special_attachments|REPLACE suppresses delete-attachment activity
	 * logs even when special_document runs beforehand and re-enables items_repo logs.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_replace_mode_with_special_document_suppresses_delete_attachment_logs_and_reenables_repo_logs() {
		$collection = $this->create_test_collection();
		$items_repo = \Tainacan\Repositories\Items::get_instance();
		$logs_repo  = \Tainacan\Repositories\Logs::get_instance();
		$media      = \Tainacan\Media::get_instance();

		$item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'Item With Document And Replaced Attachments',
				'collection' => $collection,
				'status'     => 'publish',
			),
			true
		);

		$fixture_img = __DIR__ . '/attachment/tainacan.jpg';
		$old_ids     = array(
			$media->insert_attachment_from_file( $fixture_img, $item->get_id() ),
			$media->insert_attachment_from_file( $fixture_img, $item->get_id() ),
			$media->insert_attachment_from_file( $fixture_img, $item->get_id() ),
		);

		$before_count = $logs_repo->fetch_count(
			array(
				'item_id' => $item->get_id(),
				'action'  => 'delete-attachment',
			)
		);

		$setup = $this->create_csv_importer_fixture(
			array( 'special_item_id', 'special_document', 'special_attachments|REPLACE' ),
			array(
				array( (string) $item->get_id(), '', '' ),
			),
			array(
				'repeated_item' => 'update',
			),
			$collection,
			array()
		);

		$importer = $setup['importer'];

		$this->assertFalse( $importer->run() );
		$this->assertTrue( $importer->is_finished() );

		foreach ( $old_ids as $old_id ) {
			$this->assertNull( get_post( $old_id ), 'All previous attachments must be deleted on REPLACE.' );
		}

		$this->assertSame(
			$before_count,
			$logs_repo->fetch_count(
				array(
					'item_id' => $item->get_id(),
					'action'  => 'delete-attachment',
				)
			),
			'REPLACE deletions must suppress delete-attachment activity logs even after handle_document() runs.'
		);
		$this->assertTrue(
			$items_repo->get_enabled_logs(),
			'Items repository logs must remain enabled after REPLACE deletion completes.'
		);
	}

	/**
	 * Verify that special_attachments|REPLACE suppresses SQL query filters when
	 * deleting previous child attachments, logs WP_Post titles, and preserves
	 * the item document and thumbnail.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_replace_mode_suppresses_query_filters_when_deleting_previous_attachments() {
		$server_dir = $this->create_server_attachment_dir( array( 'replacement.jpg' ) );
		$collection = $this->create_test_collection();
		$items_repo = \Tainacan\Repositories\Items::get_instance();
		$media      = \Tainacan\Media::get_instance();

		$item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'Item With Filtered Attachments',
				'collection' => $collection,
				'status'     => 'publish',
			),
			true
		);

		$fixture_img = __DIR__ . '/attachment/tainacan.jpg';
		$old_ids     = array(
			$media->insert_attachment_from_file( $fixture_img, $item->get_id() ),
			$media->insert_attachment_from_file( $fixture_img, $item->get_id() ),
			$media->insert_attachment_from_file( $fixture_img, $item->get_id() ),
		);

		$old_titles = array();
		foreach ( $old_ids as $old_id ) {
			$old_post = get_post( $old_id );
			$this->assertInstanceOf( \WP_Post::class, $old_post );
			$old_titles[ $old_id ] = $old_post->post_title;
		}

		$doc_att_id   = $media->insert_attachment_from_file( $fixture_img, $item->get_id() );
		$thumb_att_id = $media->insert_attachment_from_file( __DIR__ . '/attachment/codeispoetrywp.jpg', $item->get_id() );

		$item->set_document( $doc_att_id );
		$item->set_document_type( 'attachment' );
		$item->set__thumbnail_id( $thumb_att_id );
		$this->assertTrue( $item->validate() );
		$item = $items_repo->update( $item );

		$this->assertCount( 3, $item->get_attachments() );

		$setup = $this->create_csv_importer_fixture(
			array( 'special_item_id', 'special_attachments|REPLACE' ),
			array(
				array( (string) $item->get_id(), 'replacement.jpg' ),
			),
			array(
				'server_path'   => $server_dir,
				'repeated_item' => 'update',
			),
			$collection,
			array()
		);

		$importer = $setup['importer'];

		$hide_attachments_where = function ( $where, $query ) {
			if ( $query instanceof \WP_Query && 'attachment' === $query->get( 'post_type' ) ) {
				return $where . ' AND 1=0 ';
			}
			return $where;
		};

		add_filter( 'posts_where', $hide_attachments_where, 10, 2 );

		try {
			$steps = $this->run_importer_to_completion( $importer );
		} finally {
			remove_filter( 'posts_where', $hide_attachments_where, 10 );
		}

		$this->assertSame( 2, $steps );
		$this->assertTrue( $importer->is_finished() );
		$this->assertEmpty( $importer->get_error_log() );

		$log_messages = $this->collect_log_messages( $importer->get_log() );
		$this->assertContains(
			sprintf(
				'Queued 1 attachment(s) for item %d (CSV line 2) [mode: REPLACE]',
				$item->get_id()
			),
			$log_messages,
			'REPLACE enqueue log must record item ID, CSV line, and REPLACE mode.'
		);
		foreach ( $old_ids as $old_id ) {
			$this->assertNull(
				get_post( $old_id ),
				'Previous child attachment must be deleted on REPLACE even when a posts_where filter is active.'
			);
			$this->assertContains(
				'Deleting attachment [' . $old_id . '] ' . $old_titles[ $old_id ],
				$log_messages,
				'Importer log must record the deleted attachment ID and WP_Post title.'
			);
		}

		$reloaded = $items_repo->fetch( $item->get_id() );
		$this->assertNotNull( get_post( $doc_att_id ), 'Attachment document must survive REPLACE.' );
		$this->assertNotNull( get_post( $thumb_att_id ), 'Thumbnail attachment must survive REPLACE.' );
		$this->assertSame( (int) $doc_att_id, (int) $reloaded->get_document() );
		$this->assertSame( 'attachment', $reloaded->get_document_type() );
		$this->assertSame( (int) $thumb_att_id, (int) get_post_thumbnail_id( $item->get_id() ) );

		$final_attachments = $reloaded->get_attachments();
		$this->assertCount( 1, $final_attachments, 'Item must have only the 1 newly imported attachment after REPLACE.' );
		$this->assertNotContains( (int) $final_attachments[0]->ID, array_map( 'intval', $old_ids ) );
	}

	/**
	 * Verify that special_attachments|APPEND preserves existing attachments
	 * and appends new ones incrementally across iterations.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_append_mode_preserves_existing_attachments_and_adds_new_ones_incrementally() {
		$server_dir = $this->create_server_attachment_dir( array( 'app1.jpg', 'app2.jpg' ) );
		$collection = $this->create_test_collection();
		$items_repo = \Tainacan\Repositories\Items::get_instance();
		$media      = \Tainacan\Media::get_instance();

		$item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => 'Append Target Item',
				'collection' => $collection,
				'status'     => 'publish',
			),
			true
		);

		$fixture_img  = __DIR__ . '/attachment/tainacan.jpg';
		$existing_one = $media->insert_attachment_from_file( $fixture_img, $item->get_id() );
		$existing_two = $media->insert_attachment_from_file( $fixture_img, $item->get_id() );

		$setup = $this->create_csv_importer_fixture(
			array( 'special_item_id', 'special_attachments|APPEND' ),
			array(
				array( (string) $item->get_id(), 'app1.jpg||app2.jpg' ),
			),
			array(
				'server_path'   => $server_dir,
				'repeated_item' => 'update',
			),
			$collection,
			array()
		);

		$importer = $setup['importer'];

		// Iteration 1: queues app1.jpg and app2.jpg; 2 existing remain.
		$this->assertNotFalse( $importer->run() );
		$this->assertCount( 2, $items_repo->fetch( $item->get_id() )->get_attachments() );

		// Iteration 2: appends app1.jpg -> 3 attachments.
		$this->assertNotFalse( $importer->run() );
		$this->assertCount( 3, $items_repo->fetch( $item->get_id() )->get_attachments() );

		// Iteration 3: appends app2.jpg -> 4 attachments and finishes.
		$this->assertFalse( $importer->run() );

		$final_attachments = $items_repo->fetch( $item->get_id() )->get_attachments();
		$this->assertCount( 4, $final_attachments );
		$this->assertNotNull( get_post( $existing_one ) );
		$this->assertNotNull( get_post( $existing_two ) );
	}

	/**
	 * Verify that a missing server attachment logs to error_log, re-enables
	 * repository logs, and continues importing remaining queued attachments.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_failed_server_attachment_logs_to_error_log_reenables_repo_logs_and_continues_queue() {
		$server_dir = $this->create_server_attachment_dir( array( 'valid1.jpg', 'valid2.jpg' ) );
		$setup      = $this->create_csv_importer_fixture(
			array( 'Title', 'special_attachments' ),
			array(
				array( 'Server Resilience Item', 'valid1.jpg||missing-does-not-exist.jpg||valid2.jpg' ),
			),
			array( 'server_path' => $server_dir )
		);

		$importer   = $setup['importer'];
		$items_repo = \Tainacan\Repositories\Items::get_instance();

		// Iteration 1: inserts item and queues 3 attachments.
		$this->assertNotFalse( $importer->run() );

		// Iteration 2: imports valid1.jpg.
		$this->assertNotFalse( $importer->run() );
		$items = $items_repo->fetch( array(), $setup['collection'], 'OBJECT' );
		$this->assertCount( 1, $items );
		$this->assertCount( 1, $items[0]->get_attachments() );

		// Iteration 3: fails on missing-does-not-exist.jpg; must re-enable logs immediately.
		$this->assertNotFalse( $importer->run() );
		$this->assertTrue( $items_repo->get_enabled_logs(), 'Items repository logs must be re-enabled immediately after a failed server attachment.' );
		$error_messages = $this->collect_log_messages( $importer->get_error_log() );
		$this->assertStringContainsString(
			'missing-does-not-exist.jpg',
			implode( "\n", $error_messages ),
			'Missing server attachment must be recorded in error_log.'
		);
		$this->assertCount( 1, $items_repo->fetch( $items[0]->get_id() )->get_attachments() );

		// Iteration 4: imports valid2.jpg and finishes.
		$this->assertFalse( $importer->run() );
		$this->assertTrue( $importer->is_finished() );

		$items = $items_repo->fetch( array(), $setup['collection'], 'OBJECT' );
		$this->assertCount( 1, $items );
		$this->assertCount( 2, $items[0]->get_attachments(), 'Both valid attachments must be imported despite the missing middle file.' );
		$this->assertTrue( $items_repo->get_enabled_logs(), 'Items repository logs must remain enabled after remaining attachments finish.' );
	}

	/**
	 * Verify that a failed URL attachment does not abort remaining queued
	 * attachments, logs to error_log, and re-enables repository logs.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_failed_url_attachment_does_not_abort_remaining_queue_and_reenables_repo_logs() {
		$fixture_ok1 = __DIR__ . '/attachment/tainacan.jpg';
		$fixture_ok2 = __DIR__ . '/attachment/codeispoetrywp.jpg';

		$http_callback = function ( $preempt, $parsed_args, $url ) use ( $fixture_ok1, $fixture_ok2 ) {
			if ( 'https://example.test/fail.jpg' === $url ) {
				return new \WP_Error( 'http_request_failed', 'Simulated URL download failure.' );
			}

			$source = null;
			if ( 'https://example.test/ok1.jpg' === $url ) {
				$source = $fixture_ok1;
			} elseif ( 'https://example.test/ok2.jpg' === $url ) {
				$source = $fixture_ok2;
			}

			if ( null === $source ) {
				return $preempt;
			}

			if ( ! empty( $parsed_args['stream'] ) && ! empty( $parsed_args['filename'] ) ) {
				copy( $source, $parsed_args['filename'] );
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Read local test image fixture bytes.
			$body = file_get_contents( $source );

			return array(
				'headers'  => array( 'content-type' => 'image/jpeg' ),
				'body'     => $body,
				'response' => array(
					'code'    => 200,
					'message' => 'OK',
				),
				'cookies'  => array(),
				'filename' => ! empty( $parsed_args['filename'] ) ? $parsed_args['filename'] : null,
			);
		};

		add_filter( 'pre_http_request', $http_callback, 10, 3 );

		try {
			$setup = $this->create_csv_importer_fixture(
				array( 'Title', 'special_attachments' ),
				array(
					array(
						'URL Resilience Item',
						'https://example.test/ok1.jpg||https://example.test/fail.jpg||https://example.test/ok2.jpg',
					),
				)
			);

			$importer   = $setup['importer'];
			$items_repo = \Tainacan\Repositories\Items::get_instance();

			// Iteration 1: inserts item and queues 3 URL attachments.
			$this->assertNotFalse( $importer->run() );

			// Iteration 2: imports ok1.jpg.
			$this->assertNotFalse( $importer->run() );
			$items = $items_repo->fetch( array(), $setup['collection'], 'OBJECT' );
			$this->assertCount( 1, $items );
			$ok1_atts = $items[0]->get_attachments();
			$this->assertCount( 1, $ok1_atts );
			$this->assertContains(
				sprintf(
					'Attachment 1/3 for item %d (CSV line 2): IMPORTED (attachment ID %d) [URL] https://example.test/ok1.jpg',
					$items[0]->get_id(),
					(int) $ok1_atts[0]->ID
				),
				$this->collect_log_messages( $importer->get_log() ),
				'Successful URL attachment import must log structured [URL] entry with attachment ID.'
			);

			// Iteration 3: fails on fail.jpg; must re-enable logs immediately.
			$this->assertNotFalse( $importer->run() );
			$this->assertTrue( $items_repo->get_enabled_logs(), 'Items repository logs must be re-enabled immediately after a failed URL attachment.' );
			$error_messages = $this->collect_log_messages( $importer->get_error_log() );
			$this->assertStringContainsString(
				'https://example.test/fail.jpg',
				implode( "\n", $error_messages ),
				'Failed URL attachment must be recorded in error_log.'
			);
			$this->assertCount( 1, $items_repo->fetch( $items[0]->get_id() )->get_attachments() );

			// Iteration 4: imports ok2.jpg and finishes.
			$this->assertFalse( $importer->run() );
			$this->assertTrue( $importer->is_finished() );

			$items = $items_repo->fetch( array(), $setup['collection'], 'OBJECT' );
			$this->assertCount( 1, $items );
			$this->assertCount( 2, $items[0]->get_attachments(), 'Both ok1.jpg and ok2.jpg must be attached even when fail.jpg fails.' );
			$this->assertTrue( $items_repo->get_enabled_logs(), 'Items repository logs must remain enabled after remaining URL attachments finish.' );
		} finally {
			remove_filter( 'pre_http_request', $http_callback, 10 );
		}
	}

	/**
	 * Verify that deleting the target item mid-queue logs an error, clears pending
	 * transients, and advances cleanly to the next CSV row without looping.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_deleted_item_mid_attachment_queue_logs_error_clears_transients_and_advances() {
		$server_dir = $this->create_server_attachment_dir( array( 'a.jpg', 'b.jpg' ) );
		$setup      = $this->create_csv_importer_fixture(
			array( 'Title', 'special_attachments' ),
			array(
				array( 'Doomed Item', 'a.jpg||b.jpg' ),
				array( 'Surviving Item', '' ),
			),
			array( 'server_path' => $server_dir )
		);

		$importer   = $setup['importer'];
		$collection = $setup['collection'];
		$items_repo = \Tainacan\Repositories\Items::get_instance();

		// Iteration 1: inserts Doomed Item and queues 2 attachments.
		$this->assertNotFalse( $importer->run() );
		$items_after_one = $items_repo->fetch( array(), $collection, 'OBJECT' );
		$this->assertCount( 1, $items_after_one );
		$doomed_id = $items_after_one[0]->get_id();

		// Delete Item 1 before its attachments drain.
		wp_delete_post( $doomed_id, true );

		// Iteration 2: detects missing item, logs error, clears pending transients, advances to item 1.
		$this->assertNotFalse( $importer->run() );
		$this->assertNull( $importer->get_transient( 'csv_pending_attachments' ) );
		$this->assertNull( $importer->get_transient( 'csv_pending_item_id' ) );
		$this->assertSame( 1, (int) $importer->get_current_collection_item() );
		$this->assertNotEmpty( $importer->get_error_log() );

		// Iteration 3: imports Surviving Item and finishes cleanly.
		$this->assertFalse( $importer->run() );
		$this->assertTrue( $importer->is_finished() );

		$remaining_items = $items_repo->fetch( array(), $collection, 'OBJECT' );
		$this->assertCount( 1, $remaining_items );
		$this->assertSame( 'Surviving Item', $remaining_items[0]->get_title() );
	}

	/**
	 * Verify that a multi-collection CSV import finishes draining the last item's
	 * attachments in Collection 0 before switching to Collection 1.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_multi_collection_csv_import_drains_last_item_attachments_before_switching_collection() {
		$server_dir = $this->create_server_attachment_dir( array( 'mc1.jpg', 'mc2.jpg' ) );
		$col_zero   = $this->create_test_collection();
		$col_one    = $this->create_test_collection();
		$items_repo = \Tainacan\Repositories\Items::get_instance();

		$setup = $this->create_csv_importer_fixture(
			array( 'Title', 'special_attachments' ),
			array(
				array( 'First Row Item', '' ),
				array( 'Last Col Zero Item', 'mc1.jpg||mc2.jpg' ),
			),
			array( 'server_path' => $server_dir ),
			$col_zero
		);

		$importer = $setup['importer'];
		$importer->add_collection(
			array(
				'id'          => $col_one->get_id(),
				'total_items' => 1,
				'mapping'     => array(
					$col_one->get_core_title_metadatum()->get_id() => 'Title',
				),
			)
		);

		// Iteration 1: Col 0 Row 0 (no attachments) -> advances to Col 0 item 1.
		$this->assertNotFalse( $importer->run() );
		$this->assertSame( 0, (int) $importer->get_current_collection() );
		$this->assertSame( 1, (int) $importer->get_current_collection_item() );

		// Iteration 2: Col 0 Row 1 (queues 2 attachments) -> stays on Col 0 item 1.
		$this->assertNotFalse( $importer->run() );
		$this->assertSame( 0, (int) $importer->get_current_collection() );
		$this->assertSame( 1, (int) $importer->get_current_collection_item() );

		// Iteration 3: drains mc1.jpg on Col 0 Row 1 -> still on Col 0.
		$this->assertNotFalse( $importer->run() );
		$this->assertSame( 0, (int) $importer->get_current_collection() );

		// Iteration 4: drains mc2.jpg on Col 0 Row 1 -> switches to Col 1 item 0.
		$this->assertNotFalse( $importer->run() );
		$this->assertSame( 1, (int) $importer->get_current_collection() );
		$this->assertSame( 0, (int) $importer->get_current_collection_item() );

		$col_zero_items = $this->index_items_by_title( $items_repo->fetch( array(), $col_zero, 'OBJECT' ) );
		$this->assertCount( 2, $col_zero_items );
		$this->assertCount( 2, $col_zero_items['Last Col Zero Item']->get_attachments() );

		// Iteration 5: imports Row 0 into Col 1 and finishes.
		$this->assertFalse( $importer->run() );
		$this->assertTrue( $importer->is_finished() );

		$col_one_items = $items_repo->fetch( array(), $col_one, 'OBJECT' );
		$this->assertCount( 1, $col_one_items );
		$this->assertSame( 'First Row Item', $col_one_items[0]->get_title() );
	}

	/**
	 * Verify coexistence with an external CSV subclass mirroring Bhaus\Tainacan\CSV_Resumable
	 * (unsets attachment_index around parent::after_inserted_item and manages its own queue).
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_coexistence_with_external_csv_resumable_subclass() {
		$server_dir = $this->create_server_attachment_dir( array( 'ext1.jpg', 'ext2.jpg' ) );
		$setup      = $this->create_csv_importer_fixture(
			array( 'Title', 'special_attachments' ),
			array(
				array( 'Coexistence Item', 'ext1.jpg||ext2.jpg' ),
			),
			array( 'server_path' => $server_dir )
		);

		$serialized = $setup['importer']->_to_Array( true );

		$subclass = new class( $serialized ) extends \Tainacan\Importer\CSV {

			/**
			 * Processes collections while honoring external pending attachment transients.
			 *
			 * @return int|false
			 */
			public function process_collections() {
				$pending = $this->get_transient( 'bhaus_pending_attachments' );
				if ( is_array( $pending ) && ! empty( $pending ) ) {
					$item_id    = (int) $this->get_transient( 'bhaus_pending_item_id' );
					$item       = \Tainacan\Repositories\Items::get_instance()->fetch( $item_id );
					$attachment = array_shift( $pending );

					if ( empty( $pending ) ) {
						$this->delete_transient( 'bhaus_pending_attachments' );
						$this->delete_transient( 'bhaus_pending_item_id' );
					} else {
						$this->add_transient( 'bhaus_pending_attachments', $pending );
					}

					if ( $item instanceof \Tainacan\Entities\Item ) {
						$server_path = trailingslashit( $this->get_option( 'server_path' ) );
						\Tainacan\Media::get_instance()->insert_attachment_from_file( $server_path . $attachment, $item->get_id() );
					}

					if ( empty( $pending ) ) {
						return $this->next_item();
					}

					$count = $this->get_in_step_count();
					return ( is_numeric( $count ) && $count > 0 ) ? (int) $count : 1;
				}

				$current_collection      = $this->get_current_collection();
				$collections             = $this->get_collections();
				$collection_definition   = isset( $collections[ $current_collection ] ) ? $collections[ $current_collection ] : false;
				$current_collection_item = $this->get_current_collection_item();

				$processed_item = $this->process_item( $current_collection_item, $collection_definition );
				if ( $processed_item ) {
					if ( is_bool( $processed_item ) ) {
						return $this->next_item();
					}
					$this->insert( $processed_item, $current_collection );

					$queued = $this->get_transient( 'bhaus_pending_attachments' );
					if ( is_array( $queued ) && ! empty( $queued ) ) {
						$count = $this->get_in_step_count();
						return ( is_numeric( $count ) && $count > 0 ) ? (int) $count : 1;
					}
				}

				return $this->next_item();
			}

			/**
			 * Unsets attachment_index before delegating to parent, then queues into external transient.
			 *
			 * @param \Tainacan\Entities\Item $inserted_item    Inserted item entity.
			 * @param int                     $collection_index Collection index.
			 * @return void
			 */
			public function after_inserted_item( $inserted_item, $collection_index ) {
				$options          = $this->get_options();
				$attachment_index = isset( $options['attachment_index'] ) ? $options['attachment_index'] : '';
				$has_attachments  = ! empty( $attachment_index );

				if ( $has_attachments ) {
					$without_attachments = $options;
					unset( $without_attachments['attachment_index'] );
					$this->set_options( $without_attachments );
				}

				parent::after_inserted_item( $inserted_item, $collection_index );

				if ( $has_attachments ) {
					$this->set_options( $options );
					$handle = $this->open_tmp_file();
					if ( false !== $handle ) {
						fseek( $handle, (int) $this->get_transient( 'csv_last_pointer' ) );
						$values = fgetcsv( $handle, 0, $this->get_option( 'delimiter' ), '"', '\\' );
						// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close test subclass handle.
						fclose( $handle );

						if ( is_array( $values ) && isset( $values[ $attachment_index ] ) ) {
							$attachments = array_values(
								array_filter(
									explode( $this->get_option( 'multivalued_delimiter' ), $values[ $attachment_index ] ),
									function ( $value ) {
										return ! empty( $value );
									}
								)
							);
							if ( ! empty( $attachments ) ) {
								$this->add_transient( 'bhaus_pending_attachments', $attachments );
								$this->add_transient( 'bhaus_pending_item_id', $inserted_item->get_id() );
							}
						}
					}
				}
			}
		};

		$steps = $this->run_importer_to_completion( $subclass );
		$this->assertSame( 3, $steps );
		$this->assertNull( $subclass->get_transient( 'csv_pending_attachments' ), 'Core queue must stay unused when external subclass intercepts attachment_index.' );
		$this->assertNull( $subclass->get_transient( 'bhaus_pending_attachments' ) );
		$this->assertEmpty( $subclass->get_error_log() );

		$items = \Tainacan\Repositories\Items::get_instance()->fetch( array(), $setup['collection'], 'OBJECT' );
		$this->assertCount( 1, $items );
		$this->assertCount( 2, $items[0]->get_attachments(), 'External subclass coexistence must produce exactly 2 attachments without double queuing.' );
	}

	/**
	 * Verify structured attachment logs include enqueue mode, CSV line, progress
	 * position, full server path, WordPress attachment ID, error log entry, and
	 * final queue summary, and that auxiliary transients are cleared afterward.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_attachment_logs_include_progress_full_path_attachment_id_csv_line_and_summary() {
		$server_dir = $this->create_server_attachment_dir( array( 'valid1.jpg', 'valid2.jpg' ) );
		$setup      = $this->create_csv_importer_fixture(
			array( 'Title', 'special_attachments' ),
			array(
				array( 'Row Zero Item', '' ),
				array( 'Row One Line Three', 'valid1.jpg||missing.jpg||valid2.jpg' ),
			),
			array( 'server_path' => $server_dir )
		);

		$importer   = $setup['importer'];
		$collection = $setup['collection'];
		$items_repo = \Tainacan\Repositories\Items::get_instance();

		// Iteration 1: inserts Row 0 (CSV line 2) and advances to Row 1 (CSV line 3).
		$this->assertNotFalse( $importer->run() );
		$this->assertSame( 1, (int) $importer->get_current_collection_item() );

		// Iteration 2: inserts Row 1 (CSV line 3) and queues 3 attachments.
		$this->assertNotFalse( $importer->run() );
		$items   = $this->index_items_by_title( $items_repo->fetch( array(), $collection, 'OBJECT' ) );
		$item_id = (int) $items['Row One Line Three']->get_id();

		// Iteration 3: imports valid1.jpg (1/3).
		$this->assertNotFalse( $importer->run() );
		$atts_after_one = $items_repo->fetch( $item_id )->get_attachments();
		$this->assertCount( 1, $atts_after_one );
		$att1_id = (int) $atts_after_one[0]->ID;

		// Iteration 4: fails missing.jpg (2/3).
		$this->assertNotFalse( $importer->run() );

		// Iteration 5: imports valid2.jpg (3/3) and finishes.
		$this->assertFalse( $importer->run() );
		$this->assertTrue( $importer->is_finished() );

		$atts_after_three = $items_repo->fetch( $item_id )->get_attachments();
		$this->assertCount( 2, $atts_after_three );
		$att2_id = 0;
		foreach ( $atts_after_three as $att ) {
			if ( (int) $att->ID !== $att1_id ) {
				$att2_id = (int) $att->ID;
			}
		}
		$this->assertGreaterThan( 0, $att2_id );

		$full_valid1  = trailingslashit( $server_dir ) . 'valid1.jpg';
		$full_missing = trailingslashit( $server_dir ) . 'missing.jpg';
		$full_valid2  = trailingslashit( $server_dir ) . 'valid2.jpg';

		$main_logs  = $this->collect_log_messages( $importer->get_log() );
		$error_logs = $this->collect_log_messages( $importer->get_error_log() );

		$expected_enqueue = sprintf(
			'Queued 3 attachment(s) for item %d (CSV line 3) [mode: APPEND]',
			$item_id
		);
		$expected_att1    = sprintf(
			'Attachment 1/3 for item %d (CSV line 3): IMPORTED (attachment ID %d) [server] %s',
			$item_id,
			$att1_id,
			$full_valid1
		);
		$expected_att2    = sprintf(
			'Attachment 2/3 for item %d (CSV line 3): FAILED [server] %s — Reason: File not found (see error log)',
			$item_id,
			$full_missing
		);
		$expected_err2    = sprintf(
			'Item %d (CSV line 3) — Attachment 2/3 FAILED [server]: %s — Reason: File not found',
			$item_id,
			$full_missing
		);
		$expected_att3    = sprintf(
			'Attachment 3/3 for item %d (CSV line 3): IMPORTED (attachment ID %d) [server] %s',
			$item_id,
			$att2_id,
			$full_valid2
		);
		$expected_summary = sprintf(
			'Finished attachments for item %d (CSV line 3): 2 imported, 1 failed (3 total)',
			$item_id
		);

		$this->assertContains( $expected_enqueue, $main_logs );
		$this->assertContains( $expected_att1, $main_logs );
		$this->assertContains( $expected_att2, $main_logs );
		$this->assertContains( $expected_err2, $error_logs );
		$this->assertContains( $expected_att3, $main_logs );
		$this->assertContains( $expected_summary, $main_logs );

		$att3_index    = array_search( $expected_att3, $main_logs, true );
		$summary_index = array_search( $expected_summary, $main_logs, true );
		$this->assertIsInt( $att3_index );
		$this->assertIsInt( $summary_index );
		$this->assertGreaterThan( $att3_index, $summary_index, 'Summary line must be logged after the final attachment.' );

		$this->assertNull( $importer->get_transient( 'csv_pending_attachments' ) );
		$this->assertNull( $importer->get_transient( 'csv_pending_item_id' ) );
		$this->assertNull( $importer->get_transient( 'csv_pending_attachments_total' ) );
		$this->assertNull( $importer->get_transient( 'csv_pending_attachments_failed' ) );
	}

	/**
	 * Verify failure diagnostics distinguish specific server-path and URL causes
	 * in both the error log and main log.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_attachment_failure_diagnostics_distinguish_server_and_url_causes() {
		$items_repo = \Tainacan\Repositories\Items::get_instance();

		// Case 1: Unset server_path.
		$unset_setup = $this->create_csv_importer_fixture(
			array( 'Title', 'special_attachments' ),
			array(
				array( 'Unset Server Path Item', 'orphan.jpg' ),
			)
		);
		$this->run_importer_to_completion( $unset_setup['importer'] );
		$unset_items = $items_repo->fetch( array(), $unset_setup['collection'], 'OBJECT' );
		$this->assertCount( 1, $unset_items );
		$unset_id = (int) $unset_items[0]->get_id();

		$unset_errors = $this->collect_log_messages( $unset_setup['importer']->get_error_log() );
		$this->assertContains(
			sprintf(
				'Item %d (CSV line 2) — Attachment 1/1 FAILED [server]: /orphan.jpg — Reason: server_path is not set',
				$unset_id
			),
			$unset_errors
		);

		// Cases 2-4: Directory, empty 0-byte file, and HTML disguised as .jpg.
		$server_dir = $this->create_server_attachment_dir( array() );
		$subdir     = $server_dir . DIRECTORY_SEPARATOR . 'nested-dir';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Create subdirectory fixture for non-regular-file test.
		$this->assertTrue( mkdir( $subdir, 0777, true ) );
		$this->created_dirs[] = $subdir;

		$empty_file = $server_dir . DIRECTORY_SEPARATOR . 'empty.jpg';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Write empty fixture file.
		$this->assertNotFalse( file_put_contents( $empty_file, '' ) );

		$html_fake_jpg = $server_dir . DIRECTORY_SEPARATOR . 'disguised.jpg';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Write HTML payload disguised as .jpg.
		$this->assertNotFalse( file_put_contents( $html_fake_jpg, '<html><body>not an image</body></html>' ) );

		// Cases 5-6: Blocked loopback URL and valid public URL failing download.
		$blocked_url = 'http://127.0.0.1:1/blocked.jpg';
		$public_url  = 'https://93.184.216.34/fail.jpg';
		$this->assertFalse( wp_http_validate_url( $blocked_url ), 'Loopback URL on port 1 must be rejected by wp_http_validate_url().' );
		$this->assertNotFalse( wp_http_validate_url( $public_url ), 'Public IPv4 URL must pass wp_http_validate_url() without DNS.' );

		$http_callback = function ( $preempt, $parsed_args, $url ) use ( $blocked_url, $public_url ) {
			if ( $url === $blocked_url || $url === $public_url ) {
				return new \WP_Error( 'http_request_failed', 'Simulated HTTP failure.' );
			}
			return $preempt;
		};

		add_filter( 'pre_http_request', $http_callback, 10, 3 );

		try {
			$diag_setup = $this->create_csv_importer_fixture(
				array( 'Title', 'special_attachments' ),
				array(
					array(
						'Diagnostics Item',
						implode(
							'||',
							array(
								'nested-dir',
								'empty.jpg',
								'disguised.jpg',
								$blocked_url,
								$public_url,
							)
						),
					),
				),
				array( 'server_path' => $server_dir )
			);

			$this->run_importer_to_completion( $diag_setup['importer'] );
		} finally {
			remove_filter( 'pre_http_request', $http_callback, 10 );
		}

		$diag_items = $items_repo->fetch( array(), $diag_setup['collection'], 'OBJECT' );
		$this->assertCount( 1, $diag_items );
		$diag_id = (int) $diag_items[0]->get_id();

		$prefix    = trailingslashit( $server_dir );
		$diag_errs = $this->collect_log_messages( $diag_setup['importer']->get_error_log() );
		$diag_logs = $this->collect_log_messages( $diag_setup['importer']->get_log() );

		$this->assertContains(
			sprintf(
				'Item %d (CSV line 2) — Attachment 1/5 FAILED [server]: %snested-dir — Reason: Path is not a regular file',
				$diag_id,
				$prefix
			),
			$diag_errs
		);
		$this->assertContains(
			sprintf(
				'Item %d (CSV line 2) — Attachment 2/5 FAILED [server]: %sempty.jpg — Reason: File is empty',
				$diag_id,
				$prefix
			),
			$diag_errs
		);
		$this->assertContains(
			sprintf(
				'Item %d (CSV line 2) — Attachment 3/5 FAILED [server]: %sdisguised.jpg — Reason: Rejected by media validation or upload failed (unsupported/mismatched file type or upload error)',
				$diag_id,
				$prefix
			),
			$diag_errs
		);
		$this->assertContains(
			sprintf(
				'Item %d (CSV line 2) — Attachment 4/5 FAILED [URL]: %s — Reason: Invalid or blocked URL',
				$diag_id,
				$blocked_url
			),
			$diag_errs
		);
		$this->assertContains(
			sprintf(
				'Item %d (CSV line 2) — Attachment 5/5 FAILED [URL]: %s — Reason: Download failed or media validation rejected the file (see server error log for details)',
				$diag_id,
				$public_url
			),
			$diag_errs
		);
		$this->assertContains(
			sprintf(
				'Attachment 4/5 for item %d (CSV line 2): FAILED [URL] %s — Reason: Invalid or blocked URL (see error log)',
				$diag_id,
				$blocked_url
			),
			$diag_logs
		);
		$this->assertContains(
			sprintf(
				'Finished attachments for item %d (CSV line 2): 0 imported, 5 failed (5 total)',
				$diag_id
			),
			$diag_logs
		);
	}

	/**
	 * Verify that deleting the target item before attachment 2/3 records the item
	 * ID, CSV line, position, and remaining count in both main and error logs.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_deleted_item_mid_queue_logs_item_csv_line_and_position_in_both_logs() {
		$server_dir = $this->create_server_attachment_dir( array( 'd1.jpg', 'd2.jpg', 'd3.jpg' ) );
		$setup      = $this->create_csv_importer_fixture(
			array( 'Title', 'special_attachments' ),
			array(
				array( 'Deleted Mid Queue', 'd1.jpg||d2.jpg||d3.jpg' ),
				array( 'Subsequent Row', '' ),
			),
			array( 'server_path' => $server_dir )
		);

		$importer   = $setup['importer'];
		$collection = $setup['collection'];
		$items_repo = \Tainacan\Repositories\Items::get_instance();

		// Iteration 1: creates item on CSV line 2 and queues 3 attachments.
		$this->assertNotFalse( $importer->run() );
		$items = $items_repo->fetch( array(), $collection, 'OBJECT' );
		$this->assertCount( 1, $items );
		$item_id = (int) $items[0]->get_id();

		// Iteration 2: imports attachment 1/3.
		$this->assertNotFalse( $importer->run() );
		$this->assertCount( 1, $items_repo->fetch( $item_id )->get_attachments() );

		// Delete target item before attachment 2/3 runs.
		wp_delete_post( $item_id, true );

		// Iteration 3: detects missing item at 2/3, logs in both logs, clears queue, advances.
		$this->assertNotFalse( $importer->run() );

		$expected_msg = sprintf(
			'Item %d (CSV line 2) — Item not found while processing attachment 2/3; skipping 2 remaining attachment(s).',
			$item_id
		);
		$this->assertContains( $expected_msg, $this->collect_log_messages( $importer->get_log() ) );
		$this->assertContains( $expected_msg, $this->collect_log_messages( $importer->get_error_log() ) );
		$this->assertNull( $importer->get_transient( 'csv_pending_attachments' ) );
		$this->assertNull( $importer->get_transient( 'csv_pending_item_id' ) );
		$this->assertNull( $importer->get_transient( 'csv_pending_attachments_total' ) );
		$this->assertNull( $importer->get_transient( 'csv_pending_attachments_failed' ) );

		// Iteration 4: imports row 2 cleanly and finishes.
		$this->assertFalse( $importer->run() );
		$this->assertTrue( $importer->is_finished() );
	}

	/**
	 * Verify get_progress_label() reports live attachment progress across
	 * iterations, resets after the queue drains, and handles legacy batches
	 * missing csv_pending_attachments_total without negative counts or warnings.
	 *
	 * @group importer
	 * @group csv-resumable
	 * @return void
	 */
	public function test_progress_label_reports_live_attachment_progress_and_resets_after_drain() {
		$server_dir = $this->create_server_attachment_dir( array( 'p1.jpg', 'p2.jpg', 'p3.jpg' ) );
		$setup      = $this->create_csv_importer_fixture(
			array( 'Title', 'special_attachments' ),
			array(
				array( 'Progress Label Item', 'p1.jpg||p2.jpg||p3.jpg' ),
				array( 'Trailing Item', '' ),
			),
			array( 'server_path' => $server_dir )
		);

		$importer   = $setup['importer'];
		$collection = $setup['collection'];
		$items_repo = \Tainacan\Repositories\Items::get_instance();

		// Before run: base progress label.
		$this->assertSame( 'Importing Items', $importer->get_progress_label() );

		// Iteration 1: item inserted, 3 attachments queued.
		$this->assertNotFalse( $importer->run() );
		$items = $items_repo->fetch( array(), $collection, 'OBJECT' );
		$this->assertCount( 1, $items );
		$item_id = (int) $items[0]->get_id();
		$this->assertSame(
			sprintf( 'Importing Items (item %d: 0/3 attachments)', $item_id ),
			$importer->get_progress_label()
		);

		// Iteration 2: 1st attachment imported.
		$this->assertNotFalse( $importer->run() );
		$this->assertSame(
			sprintf( 'Importing Items (item %d: 1/3 attachments)', $item_id ),
			$importer->get_progress_label()
		);

		// Iteration 3: 2nd attachment imported.
		$this->assertNotFalse( $importer->run() );
		$this->assertSame(
			sprintf( 'Importing Items (item %d: 2/3 attachments)', $item_id ),
			$importer->get_progress_label()
		);

		// Iteration 4: 3rd attachment imported, queue cleared, resets to base label.
		$this->assertNotFalse( $importer->run() );
		$this->assertSame( 'Importing Items', $importer->get_progress_label() );

		// Iteration 5: finishes trailing row.
		$this->assertFalse( $importer->run() );
		$this->assertTrue( $importer->is_finished() );

		// Legacy fallback check: remove csv_pending_attachments_total while 2 items remain.
		$legacy_setup = $this->create_csv_importer_fixture(
			array( 'Title', 'special_attachments' ),
			array(
				array( 'Legacy Queue Item', 'p1.jpg||p2.jpg||p3.jpg' ),
			),
			array( 'server_path' => $server_dir )
		);

		$legacy_importer = $legacy_setup['importer'];

		// Iteration 1 (queues 3) + Iteration 2 (imports 1st, 2 remain).
		$this->assertNotFalse( $legacy_importer->run() );
		$legacy_items   = $items_repo->fetch( array(), $legacy_setup['collection'], 'OBJECT' );
		$legacy_item_id = (int) $legacy_items[0]->get_id();

		$this->assertNotFalse( $legacy_importer->run() );
		$this->assertCount( 2, $legacy_importer->get_transient( 'csv_pending_attachments' ) );

		// Simulate an older serialized batch that predates csv_pending_attachments_total.
		$legacy_importer->delete_transient( 'csv_pending_attachments_total' );

		$this->assertSame(
			sprintf( 'Importing Items (item %d: 0/2 attachments)', $legacy_item_id ),
			$legacy_importer->get_progress_label()
		);

		// Drain remaining 2 attachments cleanly without negative counts or warnings.
		$this->assertNotFalse( $legacy_importer->run() );
		$this->assertSame(
			sprintf( 'Importing Items (item %d: 1/2 attachments)', $legacy_item_id ),
			$legacy_importer->get_progress_label()
		);

		$this->assertFalse( $legacy_importer->run() );
		$this->assertTrue( $legacy_importer->is_finished() );
		$this->assertEmpty( $legacy_importer->get_error_log() );
		$this->assertCount( 3, $items_repo->fetch( $legacy_item_id )->get_attachments() );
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
	 * Create a published test collection.
	 *
	 * @return \Tainacan\Entities\Collection
	 */
	private function create_test_collection() {
		return $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'CSV Resumable Collection ' . uniqid(),
				'status' => 'publish',
			),
			true
		);
	}

	/**
	 * Create a temporary directory populated with copies of local fixture images
	 * for server_path attachment tests.
	 *
	 * @param array $filenames Relative filenames to create inside the temporary directory.
	 * @return string Path to the temporary directory.
	 */
	private function create_server_attachment_dir( array $filenames ) {
		$dir = trailingslashit( sys_get_temp_dir() ) . 'tainacan-csv-att-' . uniqid();
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Create isolated temp directory for test fixtures.
		$this->assertTrue( mkdir( $dir, 0777, true ) );
		$this->created_dirs[] = $dir;

		$sources = array(
			__DIR__ . '/attachment/tainacan.jpg',
			__DIR__ . '/attachment/codeispoetrywp.jpg',
		);

		foreach ( array_values( $filenames ) as $index => $filename ) {
			$source = $sources[ $index % count( $sources ) ];
			$target = $dir . DIRECTORY_SEPARATOR . $filename;
			$this->assertTrue( copy( $source, $target ) );
		}

		return $dir;
	}

	/**
	 * Create a configured CSV importer from header and data rows.
	 *
	 * @param array                              $headers    CSV header row.
	 * @param array                              $rows       CSV data rows.
	 * @param array                              $options    Optional importer options to set.
	 * @param \Tainacan\Entities\Collection|null $collection Optional existing collection.
	 * @param array|null                         $mapping    Optional custom mapping array.
	 * @return array Fixture containing importer and collection.
	 */
	private function create_csv_importer_fixture( array $headers, array $rows, array $options = array(), $collection = null, $mapping = null ) {
		if ( ! ( $collection instanceof \Tainacan\Entities\Collection ) ) {
			$collection = $this->create_test_collection();
		}

		if ( null === $mapping ) {
			$title_meta = $collection->get_core_title_metadatum();
			$mapping    = array(
				$title_meta->get_id() => 'Title',
			);
		}

		$source_name = 'csv-resumable-' . uniqid() . '.csv';
		$tmp_path    = wp_tempnam( $source_name );
		$this->assertNotFalse( $tmp_path );
		$this->created_files[] = $tmp_path;

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Write test CSV fixture.
		$handle = fopen( $tmp_path, 'w' );
		$this->assertNotFalse( $handle );
		fputcsv( $handle, $headers, ',', '"', '\\' );
		foreach ( $rows as $row ) {
			fputcsv( $handle, $row, ',', '"', '\\' );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close test CSV fixture handle.
		fclose( $handle );

		$handler  = \Tainacan\Importer_Handler::get_instance();
		$importer = $handler->initialize_importer( 'csv' );

		foreach ( $options as $key => $value ) {
			$importer->set_option( $key, $value );
		}

		$file_array = array(
			'name'     => $source_name,
			'type'     => 'text/csv',
			'tmp_name' => $tmp_path,
			'error'    => 0,
			'size'     => filesize( $tmp_path ),
		);
		$this->assertTrue( $importer->add_file( $file_array ) );

		$this->created_files[]          = $importer->get_tmp_file();
		$this->created_attachment_ids[] = (int) $importer->get_tmp_file_id();

		$importer->get_source_metadata();

		$importer->add_collection(
			array(
				'id'          => $collection->get_id(),
				'total_items' => count( $rows ),
				'mapping'     => $mapping,
			)
		);

		return array(
			'importer'   => $importer,
			'collection' => $collection,
		);
	}

	/**
	 * Create a configured CSV importer from raw CSV string contents.
	 *
	 * @param string                        $csv_content Raw CSV bytes.
	 * @param array                         $options     Importer options.
	 * @param \Tainacan\Entities\Collection $collection  Target collection.
	 * @param array                         $mapping     Metadata mapping.
	 * @param int                           $total_items Total items count.
	 * @return \Tainacan\Importer\CSV
	 */
	private function create_importer_from_raw_csv( $csv_content, array $options, $collection, array $mapping, $total_items ) {
		$source_name = 'csv-raw-' . uniqid() . '.csv';
		$tmp_path    = wp_tempnam( $source_name );
		$this->assertNotFalse( $tmp_path );
		$this->created_files[] = $tmp_path;

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Write raw CSV fixture bytes.
		$this->assertNotFalse( file_put_contents( $tmp_path, $csv_content ) );

		$handler  = \Tainacan\Importer_Handler::get_instance();
		$importer = $handler->initialize_importer( 'csv' );

		foreach ( $options as $key => $value ) {
			$importer->set_option( $key, $value );
		}

		$file_array = array(
			'name'     => $source_name,
			'type'     => 'text/csv',
			'tmp_name' => $tmp_path,
			'error'    => 0,
			'size'     => filesize( $tmp_path ),
		);
		$this->assertTrue( $importer->add_file( $file_array ) );

		$this->created_files[]          = $importer->get_tmp_file();
		$this->created_attachment_ids[] = (int) $importer->get_tmp_file_id();

		$importer->get_source_metadata();

		$importer->add_collection(
			array(
				'id'          => $collection->get_id(),
				'total_items' => $total_items,
				'mapping'     => $mapping,
			)
		);

		return $importer;
	}

	/**
	 * Persist a CSV importer into the tnc_bg_process table and open it as running.
	 *
	 * @param \Tainacan\Importer\Importer $importer Configured importer instance.
	 * @return int Background process row ID.
	 */
	private function enqueue_bg_importer( $importer ) {
		$queue = new \Tainacan\Background_Importer();
		$queue
			->data( $importer->_to_Array( true ) )
			->set_name( 'CSV Importer' )
			->save();

		$process_id = (int) $queue->ID;
		$this->assertGreaterThan( 0, $process_id );
		$this->created_process_ids[] = $process_id;

		$queue->open( $process_id );

		return $process_id;
	}

	/**
	 * Run an importer until run() returns false and return the iteration count.
	 *
	 * @param \Tainacan\Importer\Importer $importer   Importer instance.
	 * @param int                         $max_steps  Safety bound to avoid infinite loops.
	 * @return int Total iterations executed including the final false return.
	 */
	private function run_importer_to_completion( $importer, $max_steps = 30 ) {
		$steps = 0;

		do {
			$result = $importer->run();
			++$steps;
			$this->assertLessThanOrEqual( $max_steps, $steps, 'Importer exceeded expected maximum iterations.' );
		} while ( false !== $result );

		return $steps;
	}

	/**
	 * Extract message strings from an importer log or error log array.
	 *
	 * @param array $entries Importer log entries.
	 * @return array List of string messages.
	 */
	private function collect_log_messages( array $entries ) {
		$messages = array();
		foreach ( $entries as $entry ) {
			if ( is_array( $entry ) && isset( $entry['message'] ) ) {
				$messages[] = is_scalar( $entry['message'] ) ? (string) $entry['message'] : wp_json_encode( $entry['message'] );
			}
		}
		return $messages;
	}

	/**
	 * Index an array of Item entities by their title.
	 *
	 * @param array $items List of \Tainacan\Entities\Item objects.
	 * @return array Map of item title => item entity.
	 */
	private function index_items_by_title( array $items ) {
		$indexed = array();
		foreach ( $items as $item ) {
			$indexed[ $item->get_title() ] = $item;
		}
		return $indexed;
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
