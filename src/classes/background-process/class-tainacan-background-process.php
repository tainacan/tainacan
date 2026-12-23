<?php

namespace Tainacan;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * Abstract Tainacan\Background_Process class.
 *
 * Uses modified version of https://github.com/A5hleyRich/wp-background-processing
 * to handle DB updates in the background.
 *
 */
abstract class Background_Process extends Background_Process_Base {

	/**
	 * Table name where the queue is stored
	 * @var string
	 */
	protected $table = '';

	/**
	 * ID of the process in the database
	 * @var false|int
	 */
	public $ID = false;

	/**
	 * Whether this worker lost the ownership of the process it was running.
	 *
	 * Set when another request took the process over, typically after the
	 * watchdog re-queued it. It stops this worker before its next iteration and
	 * keeps the shutdown handler from closing a process that belongs to someone
	 * else now.
	 *
	 * @since 1.5.0
	 * @var bool
	 */
	protected $ownership_lost = false;
	
	/**
	 * Prefix
	 *
	 * (default value: 'wp')
	 *
	 * @var string
	 * @access protected
	 */
	protected $prefix = 'tnc-bg';
	
	/**
	 * Action
	 *
	 * (default value: 'process')
	 *
	 * @var string
	 * @access protected
	 */
	protected $action = 'process';

	/**
	 * Name
	 *
	 * @var string
	 * @access protected
	 */
	protected $name = 'Background Process';

	/**
	 * Initiate new background process
	 */
	public function __construct() {
		parent::__construct();
		global $wpdb;
		$this->table = $wpdb->prefix . 'tnc_bg_process';

		/**
		 * The name is defined after 'init' hook due to the loading of translation files.
		 * 
		 * @see https://make.wordpress.org/core/2024/10/21/i18n-improvements-6-7/
		 */
		add_action( 'init', function() { $this->set_name( __('Background Process', 'tainacan') ); } );
	}

	public function get_id() {
		return $this->ID;
	}

	/**
	 * Gets the name of the process.
	 * 
	 * Override this method to set a name to the process
	 * 
	 * Default "Background Process"
	 * 
	 * @return string
	 */
	public function get_name() {
		return $this->name;
	}

	/**
	 * Set name
	 *
	 * @return $this
	 */
	public function set_name($name) {
		$this->name = $name;
		return $this;
	}
	
	
	/**
	 * Save queue
	 *
	 * @return $this
	 */
	public function save($priority = 10) {

		if ( ! empty( $this->data ) ) {
			global $wpdb;
			$wpdb->query('START TRANSACTION');
			$wpdb->insert(
				$this->table, 
				[
					'data' => maybe_serialize($this->data),
					'progress_value' => 0,
					'user_id' => get_current_user_id(),
					'priority' => $priority,
					'action' => $this->action,
					'name' => $this->get_name(),
					'queued_on' => $this->utc_now(),
					'status' => 'waiting',
					'bg_uuid' => uniqid(),
				]
			);
			$this->ID = $wpdb->insert_id;
			$wpdb->query('COMMIT');
		}

		return $this;
	}
	
	/**
	 * Update queue
	 *
	 * @param string $key Key.
	 * @param array|object  $batch Data.
	 *
	 * @return $this
	 */
	public function update( $key, $batch ) {
		$data = $batch->data;
		if ( ! empty( $data ) ) {
			global $wpdb;
			if (!isset($batch->output)) {
				$batch->output = '';
			}
			$wpdb->query('START TRANSACTION');
			$wpdb->update(
				$this->table, 
				[
					'data' => maybe_serialize($data),
					'processed_last' => $this->utc_now(),
					'progress_label' => $batch->progress_label,
					'progress_value' => $batch->progress_value,
					'output' => $batch->output
				],
				['ID' => $key]
			);
			$wpdb->query('COMMIT');
		}

		return $this;
	}
	
	/**
	 * Set batch as running
	 *
	 * @param string $key Key.
	 *
	 * @return $this
	 */
	public function open( $key ) {
		global $wpdb;
		$wpdb->query('START TRANSACTION');
		$wpdb->update(
			$this->table, 
			[
				'status' => 'running'
			],
			['ID' => $key]
		);
		$wpdb->query('COMMIT');

		return $this;
	}
	
	/**
	 * Mark a process as done
	 *
	 * @param string $key Key.
	 * @param array  $data Data.
	 *
	 * @return $this
	 */
	/**
	 * Default maximum number of retries for a failed background process.
	 *
	 * @since 1.4.0
	 * @var int
	 */
	protected $default_max_retries = 3;

	public function close( $key, $status = 'finished' ) {
		global $wpdb;

		// If the process errored and still has retries left, re-queue it for another attempt.
		$retry_state = $this->get_retry_state( $key, $status );

		if ( $retry_state ) {
			// Increment retry count and re-queue the process for another attempt.
			$wpdb->query('START TRANSACTION');
			$wpdb->update(
				$this->table,
				[
					'retry_count' => (int) $retry_state->retry_count + 1,
					'status'      => 'waiting',
					'done'        => 0,
				],
				[ 'ID' => $key ]
			);
			$wpdb->query('COMMIT');

			$this->debug( sprintf( 'Process %d re-queued for retry (attempt %d of %d)', $key, (int) $retry_state->retry_count + 1, (int) $retry_state->max_retries ) );
			$this->write_log( $key, [
				[
					'datetime' => gmdate( 'Y-m-d H:i:s' ),
					'message'  => sprintf(
						/* translators: %1$d is the retry attempt number, %2$d is the max retries */
						__( 'Process re-queued for retry (attempt %1$d of %2$d)', 'tainacan' ),
						(int) $retry_state->retry_count + 1,
						(int) $retry_state->max_retries
					),
				],
			] );

			// Re-dispatch so the retried process starts immediately.
			$this->is_cron_dispatch = true;
			$this->dispatch();
			return $this;
		}

		$params = [
			'done' => 1,
			'status' => $status
		];
		if ($status == 'finished') {
			$params['progress_label'] = __('Process completed','tainacan');
			$params['progress_value'] = 100;
		} else if ($status == 'finished-errors') {
			$params['progress_label'] = __('Process completed with errors','tainacan');
			$params['progress_value'] = 100;
		}
		$wpdb->query('START TRANSACTION');
		$wpdb->update(
			$this->table,
			$params,
			['ID' => $key]
		);
		$wpdb->query('COMMIT');
		return $this;
	}

	/**
	 * Determine whether a process that is being closed will be re-queued for a retry.
	 *
	 * Returns the process row (with `retry_count` and `max_retries`) when another
	 * attempt is still due, or false when the process is going to be finalised.
	 *
	 * Subclasses use this to avoid irreversible side effects while a retry is still
	 * pending. For example, the importer must not delete its source file before the
	 * retried run has had a chance to read it (see issue #1249).
	 *
	 * @since 1.4.1
	 *
	 * @param int    $key    The process ID.
	 * @param string $status The status the process is being closed with.
	 * @return object|false Process row when a retry will happen, false otherwise.
	 */
	protected function get_retry_state( $key, $status ) {
		if ( $status !== 'errored' ) {
			return false;
		}

		global $wpdb;

		$process = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT retry_count, max_retries FROM {$this->table} WHERE ID = %d",
				$key
			)
		);

		if ( ! $process || (int) $process->retry_count >= (int) $process->max_retries ) {
			return false;
		}

		return $process;
	}

	/**
	 * Delete queue
	 *
	 * @param string $key Key.
	 *
	 * @return $this
	 */
	public function delete( $key ) {
		global $wpdb;
		$wpdb->query('START TRANSACTION');
		$wpdb->delete(
			$this->table, 
			['ID' => $key]
		);
		$wpdb->query('COMMIT');
		return $this;
	}
	
	/**
	 * Is queue empty
	 *
	 * @return bool
	 */
	protected function is_queue_empty() {
		global $wpdb;

		$table  = $this->table;

		$count = $wpdb->get_var( $wpdb->prepare( "
			SELECT COUNT(*)
			FROM {$table}
			WHERE action = %s AND
			done = false
		", $this->action ) );

		return ( $count > 0 ) ? false : true;
	}
	
	/**
	 * Get batch
	 *
	 * @return stdClass Return the first batch from the queue
	 */
	protected function get_batch() {
		global $wpdb;

		$table        = $this->table;

		$query = $wpdb->get_row( $wpdb->prepare( "
			SELECT *
			FROM {$table}
			WHERE action = %s
			AND done = FALSE
			ORDER BY priority DESC, queued_on ASC
			LIMIT 1
		", $this->action ) );

		$batch       = new \stdClass();
		$batch->key  = $query->ID;
		$batch->data = maybe_unserialize( $query->data );
		$batch->status = $query->status;
		$batch->bg_uuid = $query->bg_uuid;
		
		if ($batch->status != 'running') {
			$this->open($batch->key);
		}
		
		return $batch;
	}


	/**
	 * Get batch by key ID
	 *
	 * @return stdClass Return the batch
	 */
	protected function get_batch_by_key($key) {
		global $wpdb;

		$table = $this->table;

		$query = $wpdb->get_row( $wpdb->prepare( "
			SELECT *
			FROM {$table}
			WHERE action = %s
			AND ID = %s
			LIMIT 1
		", $this->action, $key  ) );

		$batch       = new \stdClass();
		$batch->key  = $query->ID;
		$batch->data = maybe_unserialize( $query->data );
		$batch->status = $query->status;
		$batch->bg_uuid = $query->bg_uuid;		
		return $batch;
	}

	/**
	 * Handle
	 *
	 * Pass each queue item to the task handler, while remaining
	 * within server memory and time limit constraints.
	 *
	 * Tainacan comments: This is where we changed the mos from otiginal class.
	 * Each batch is a single array of data. There is no queue inside a batch.
	 */
	protected function handle() {
		$this->lock_process();
		$batch = $this->get_batch();

		if($this->process_lock_in_time != get_site_transient( $this->identifier . '_process_lock' )) {
			$this->write_log($batch->key, [['datetime' => gmdate("Y-m-d H:i:s"), 'message' => 'New request has ignored']]);
			wp_die();
		}
		
		$this->write_log($batch->key, [['datetime' => gmdate("Y-m-d H:i:s"), 'message' => 'New Request']]);

		// Record the initial heartbeat so the watchdog knows this process is alive.
		$this->ID = $batch->key;
		$this->record_heartbeat();

		register_shutdown_function(function() use($batch) {
			$error = error_get_last();

			if ( is_null($error) ||
				!is_array($error) ||
				!isset($error['type']) ||
				$error['type'] !== 1
			) {
				return;
			}
			
			// A worker that lost the ownership of the process must not close it:
			// another request may be running the same batch already. See #1285.
			if ( $this->ownership_lost ) {
				$this->debug('Shutdown after ownership loss: leaving the process to its current worker');
				return;
			}

			$error_str = "Fatal error: " . json_encode($error);
			if ( is_array($error) ) {
				$error_str = $error['message'] . ' - ' . $error['file'] . ' - Line: ' . $error['line'];
			}

			$this->debug('Shutdown with Fatal error captured');
			$this->debug($error_str);
			$this->write_error_log($batch->key, [['datetime' => gmdate("Y-m-d H:i:s"), 'message' => 'Fatal Error: see the server error log for more details']] );
			$this->write_error_log($batch->key, [['datetime' => gmdate("Y-m-d H:i:s"), 'message' => 'Process aborted']]);
			$this->close( $batch->key, 'errored' );
			$this->debug('Batch closed due to captured error');
			$this->unlock_process();
			// Record final heartbeat so the watchdog sees the updated processed_last timestamp.
			$this->record_heartbeat();
		});

		$task = $batch;
		$close_status = 'finished';

		do {
			// Another request may have taken this process over (the watchdog can
			// have re-queued it and re-dispatched it). Stop here instead of
			// processing the same batch range twice. See #1285.
			if ( ! $this->owns_process( $batch->key ) ) {
				$this->abort_worker_ownership_lost( $batch->key );
			}

			// Update heartbeat on each iteration so the watchdog can track live processes.
			$this->record_heartbeat();
			try {
				$task = $this->task( $task );
			} catch (\Exception $e) {
				// TODO: Add Stacktrace
				$this->debug('Fatal Error: ' . $e->getMessage());
				$this->write_error_log($batch->key, [['datetime' => gmdate("Y-m-d H:i:s"), 'message' => 'Try Fatal Error: see the server error log for more details']]);
				$this->write_error_log($batch->key, [['datetime' => gmdate("Y-m-d H:i:s"), 'message' => 'Process aborted']]);
				$task = false;
				$close_status = 'errored';
			}
		} while ( false !== $task && ! $this->time_exceeded() && ! $this->memory_exceeded() );

		// Ownership can also be lost between the last iteration and the writes
		// below; writing then would overwrite the data of the worker that owns
		// the row now.
		if ( ! $this->owns_process( $batch->key ) ) {
			$this->abort_worker_ownership_lost( $batch->key );
		}

		$this->debug('process limit reached');

		if ( false !== $task )  {
			$this->update( $batch->key, $task );
			$this->debug('Batch updated');
		} else {
			// Match the filename used by write_error_log(), including older jobs without a UUID.
			if ( 'finished' === $close_status && $this->has_errors( $batch->bg_uuid ?? $batch->key ) ) {
				$close_status = 'finished-errors';
			}
			$this->close( $batch->key, $close_status );
			$this->debug('Batch closed');
		}

		$this->unlock_process();

		// Start next batch or complete process.
		if ( ! $this->is_queue_empty() ) {
			$this->debug('Dispatch after limit reached');
			$this->dispatch();
		} else {
			$this->debug('Complete');
			$this->complete();
			$this->write_log($batch->key, [['datetime' => gmdate("Y-m-d H:i:s"), 'message' => 'Process Finished']] );
		}

		$this->debug('dying');
		wp_die();
	}

	/**
	 * Whether this request still owns the given process.
	 *
	 * A worker owns a process while the row is still 'running' and the process
	 * lock still holds the value this request stored in lock_process(). Ownership
	 * is lost when someone else closes and re-queues the process (the watchdog
	 * after a false stale detection, for example) or when another request takes
	 * the lock after unlock_process(). Continuing to run in that situation leaves
	 * two workers writing the same batch and the same output.
	 *
	 * @see https://github.com/tainacan/tainacan/issues/1285
	 *
	 * @since 1.5.0
	 *
	 * @param int $key Process ID.
	 * @return bool
	 */
	protected function owns_process( $key ) {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT status, done FROM {$this->table} WHERE ID = %d",
				$key
			)
		);

		if ( ! $row || 'running' !== $row->status || (int) $row->done !== 0 ) {
			return false;
		}

		$lock = get_site_transient( $this->identifier . '_process_lock' );

		return ! empty( $lock ) && $lock == $this->process_lock_in_time;
	}

	/**
	 * Stop this worker because another request owns the process now.
	 *
	 * Nothing is updated, closed or unlocked here on purpose: the row and the
	 * lock belong to the current owner, and closing the row from a stale worker is
	 * what produced the duplicated batches reported in #1285.
	 *
	 * @since 1.5.0
	 *
	 * @param int $key Process ID.
	 * @return void
	 */
	protected function abort_worker_ownership_lost( $key ) {
		$this->ownership_lost = true;
		$this->debug( sprintf( 'Worker of process %d aborted: another request owns it now', $key ) );
		$this->write_log( $key, [
			[
				'datetime' => $this->utc_now(),
				'message'  => __( 'Process aborted: another worker owns this process now.', 'tainacan' ),
			],
		] );
		wp_die();
	}

	/**
	 * Delete all batches.
	 *
	 * @return WC_Background_Process
	 */
	public function delete_all_batches() {
		global $wpdb;

		$table  = $this->table;
		$wpdb->query('START TRANSACTION');
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE done = FALSE AND action LIKE %s", $this->action ) ); // @codingStandardsIgnoreLine.
		$wpdb->query('COMMIT');
		return $this;
	}

	/**
	 * Kill process.
	 *
	 * Stop processing queue items, clear cronjob and delete all batches.
	 */
	public function kill_process() {
		if ( ! $this->is_queue_empty() ) {
			$this->delete_all_batches();
			wp_clear_scheduled_hook( $this->cron_hook_identifier );
		}
	}
	
	
	
	/**
	 * LOG
	 */
	
	protected function write_log_to_file($key, array $log, $type = '') {
		
		$upload_dir = wp_upload_dir();
		$upload_dir = trailingslashit( $upload_dir['basedir'] );
		$logs_folder = $upload_dir . 'tainacan';
		
		if (sizeof($log) < 1) {
			return false;
		}
		
		if (!is_dir($logs_folder)) {
			if (!wp_mkdir_p($logs_folder)) {
				return false;
			}
		}
		
		$suffix = $type ? '-' . $type : '';
		
		$filename = 'bg-' . $this->action . '-' . $key . $suffix . '.log';
		
		$filepath = $logs_folder . '/' . $filename;
		
		if (\ob_get_level() > 0) {
			\ob_clean();
		}
		\flush();
		file_put_contents($filepath, $this->recursive_stingify_log_array($log), FILE_APPEND);
		
		//$fh = fopen($filepath, 'a');
		//
		//foreach ($log as $message) {
		//	fwrite($fh, $message."\n");
		//}
		//
		//fclose($fh);
		
	}
	
	protected function write_log($key, $log) {
		$batch = $this->get_batch_by_key($key);
		$key_log = $batch->bg_uuid ?? $key;
		$this->write_log_to_file($key_log, $log);
	}
	protected function write_error_log($key, $log) {
		$batch = $this->get_batch_by_key($key);
		$key_log = $batch->bg_uuid ?? $key;
		$this->write_log_to_file($key_log, $log, 'error');
	}
	
	private function recursive_stingify_log_array(array $log, $break = true) {
		$return = '';
		foreach ($log as $k => $l) {
			$l_datetime = $l['datetime'];
			$l_message = $l['message'];

			$return .= "[$l_datetime]   ";
			if (!is_numeric($k)) {
				$return .= $k . ': ';
			}
			if (is_array($l_message)) {
				//$return .= $this->recursive_stingify_log_array($l_message, false);
				$return .= print_r($l_message, true);
			} elseif (is_string($l_message)) {
				$return .= $l_message;
			}
			$return .="\n";
			//$return .= $break ? "\n" : ', ';
		}
		
		return $return;
		
	}
	
	private function has_errors($key) {
		$upload_dir = wp_upload_dir();
		$upload_dir = trailingslashit( $upload_dir['basedir'] );
		$logs_folder = $upload_dir . 'tainacan';
		
		$filename = 'bg-' . $this->action . '-' . $key . '-error' . '.log';
		
		$filepath = $logs_folder . '/' . $filename;
		
		return file_exists($filepath);
	}

}
