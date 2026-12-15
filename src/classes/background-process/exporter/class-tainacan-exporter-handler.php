<?php 

namespace Tainacan;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

class Exporter_Handler {
	use \Tainacan\Traits\Singleton_Instance;

	/**
	 * bg_exporter
	 *
	 * @var Background_Exporter
	 * @access protected
	 */
	protected $bg_exporter;

	private $registered_exporters = [];
	
	private function init() {
		$this->bg_exporter = new Background_Exporter();
		add_action('init', array(&$this, 'register_exporters'));
	}

	public function register_exporters() {

		$this->register_exporter([
			'name' => __('CSV', 'tainacan'),
			'description' => __('Allows you to export one collection to a CSV file', 'tainacan'),
			'slug' => 'csv',
			'class_name' => '\Tainacan\Exporter\CSV'
		]);

		$this->register_exporter([
			'name' => __('Vocabulary CSV', 'tainacan'),
			'description' => __('Allows you to export a taxonomy to a CSV file', 'tainacan'),
			'slug' => 'vocabularycsv',
			'class_name' => '\Tainacan\Exporter\Term_Exporter',
			'manual_mapping' => false,
			'manual_collection' => false
		]);

		// PhpSpreadsheet 5.9+ requires PHP 8.2, but the writer and reader used
		// here still run on PHP 8.1. Helper/Handler.php is the only file that
		// does not parse on 8.1, and this exporter never loads it.
		if ( version_compare( PHP_VERSION, '8.1', '>=' ) ) {
			$this->register_exporter([
				'name' => 'XLSX',
				'description' => __('Allows you to export one collection to a XLSX file', 'tainacan'),
				'slug' => 'xlsx',
				'class_name' => '\Tainacan\Exporter\XLSX_Exporter',
				'manual_mapping' => false,
				'manual_collection' => true
			]);
		}

		$this->register_exporter([
			'name' => __('Activity History (CSV or JSON)', 'tainacan'),
			'description' => __('Export the complete activity history to a CSV or JSON file.', 'tainacan'),
			'slug' => 'logscsv',
			'class_name' => '\Tainacan\Exporter\Logs_Exporter',
			'manual_mapping' => false,
			'manual_collection' => false
		]);

		do_action('tainacan-register-exporters', $this);

		add_action( 'tainacan-enqueue-admin-scripts', array($this, 'enqueue_scripts') );
	}

	function enqueue_scripts() {
		return null;
	}

	public function register_exporter(array $exporter) {
		
		$defaults = [ //isso aqui vai mudar de acordo com a opção de exportação a se utilizada!
			'manual_mapping' => false,
			'manual_collection' => true
		];

		$attrs = wp_parse_args($exporter, $defaults);

		if (!isset($attrs['slug']) || !isset($attrs['class_name']) || !isset($attrs['name'])) {
			return false;
		}
		
		$this->registered_exporters[$exporter['slug']] = $attrs;

		return true;
	}
	
	function add_to_queue(\Tainacan\Exporter\Exporter $exporter_object) {
		$data = $exporter_object->_to_Array(true);
		$exporter = $this->get_exporter_by_object($exporter_object);
		
		/* translators: %s is the name of the exporter */
		$exporter_name = sprintf( __('%s Exporter', 'tainacan'), $exporter['name'] );
		
		$bg_process = $this->bg_exporter->data($data)->set_name($exporter_name)->save();
		if ( is_wp_error($bg_process->dispatch()) ) {
			return false;
		}
		return $bg_process;
	}

	public function unregister_exporter($slug) {
		unset($this->registered_exporters[$slug]);
	}

	public function get_registered_exporters() {
	 	return $this->registered_exporters;
	}

	public function get_exporter($slug) {
		$exporters = $this->get_registered_exporters();
		if (isset($exporters[$slug])) {
			return $exporters[$slug];
		}
		return null;
	}

	function get_exporter_by_object(\Tainacan\exporter\Exporter $exporter_object) {
		$class_name = get_class($exporter_object);
		$class_name = '\\' . $class_name;
		$exporters = $this->get_registered_exporters();
		foreach ($exporters as $exporter) {
			if ($exporter['class_name'] == $class_name)
				return $exporter;
		}
		return null;
	}

	public function initialize_exporter($slug) {
		$exporter = $this->get_exporter($slug);
		if ( is_array($exporter) && isset($exporter['class_name']) && class_exists($exporter['class_name']) ) {
			return new $exporter['class_name']();
		}
		return false;
	}
	
	/**
	 * Save exporter instance to the database
	 * @param  Tainacan\Exporter\Exporter $exporter The Importer object
	 * @return void
	 */
	public function save_exporter_instance(\Tainacan\Exporter\Exporter $exporter) {
		update_option('tnc_transient_' . $exporter->get_id(), $exporter, false);
	}
	
	/**
	 * Retrieves an Importer instance from the database based on its session_id
	 * @param  string $session_id The Importer ID
	 * @return \Tainacan\Exporter\Exporter|false The Importer object, if found. False otherwise
	 */
	public function get_exporter_instance_by_session_id($session_id) {
		$exporter = get_option('tnc_transient_' . $session_id);
		return $exporter;
	}
	
	/**
	 * Deletes this exporter instance from the database
	 * @param  Tainacan\Exporter\Exporter $exporter The Importer object
	 * @return bool True, if exporter is successfully deleted. False on failure.
	 */
	public function delete_exporter_instance(\Tainacan\Exporter\Exporter $exporter) {
		return delete_option('tnc_transient_' . $exporter->get_id());
	}
}
