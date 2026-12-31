<?php

namespace Tainacan\Importer;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

use Tainacan;
use Tainacan\Entities;

class CSV extends Importer {
	private $items_repo;
	
	public function __construct($attributes = array()) {
		parent::__construct($attributes);
		$this->items_repo = \Tainacan\Repositories\Items::get_instance();
		$this->set_default_options([
			'delimiter' => ',',
			'multivalued_delimiter' => '||',
			'encode' => 'automatic',
			'enclosure' => '',
			'escape_empty_value' => '[empty value]'
		]);
	}

	public function validate_options() {
		if ( strlen( $this->get_option('delimiter') ) !== 1 ) {
			return __('The CSV delimiter must be a single character.', 'tainacan');
		}

		return true;
	}

	/**
	 * Opens the temporary CSV file for reading, skipping a UTF-8 BOM when present.
	 *
	 * Excel and other tools often save UTF-8 CSV files with a leading BOM (EF BB BF),
	 * which would otherwise become part of the first column name and break exact
	 * matches such as special_item_id.
	 *
	 * @return resource|false File handle positioned after the BOM, or false on failure.
	 */
	protected function open_tmp_file() {
		$tmp_file = $this->get_tmp_file();
		if ( empty( $tmp_file ) || ! is_file( $tmp_file ) ) {
			return false;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Return a handle positioned after the UTF-8 BOM. WP_Filesystem::get_contents() would load the whole import file.
		$handle = fopen( $this->tmp_file, 'r' );
		if ( $handle === false ) {
			return false;
		}

		$bom = fread( $handle, 3 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Read only the 3-byte UTF-8 BOM so the returned handle stays positioned for the importer.
		if ( $bom !== "\xEF\xBB\xBF" ) {
			rewind( $handle );
		}

		return $handle;
	}

	/**
	 * alter the default options
	 */
	public function set_option($key,$value) {
		$this->default_options[$key] = $value;
	}

	/**
	 * Quote character passed to fgetcsv() and str_getcsv().
	 *
	 * An empty option keeps the usual double quote. fgetcsv() accepts only one
	 * byte, so any other length uses that double quote as well.
	 *
	 * @return string
	 */
	private function get_csv_enclosure() {
		$enclosure = $this->get_option( 'enclosure' );
		if ( is_string( $enclosure ) && 1 === strlen( $enclosure ) ) {
			return $enclosure;
		}
		return '"';
	}

	/**
	 * Reads one CSV record. A quoted field may span more than one line.
	 *
	 * The escape argument is the historical backslash. Omitting it warns on
	 * PHP 8.4 and newer. An empty escape would stop treating "\" as an escape,
	 * which changes values such as a Windows path.
	 *
	 * fgetcsv() throws on PHP 8 when the delimiter is not one byte. Return
	 * false instead, so the caller logs an unreadable row and the import stops.
	 *
	 * @param resource $handle File handle positioned at the start of a record.
	 * @return array|false
	 */
	private function read_csv_row( $handle ) {
		$delimiter = $this->get_option( 'delimiter' );
		if ( ! is_string( $delimiter ) || 1 !== strlen( $delimiter ) ) {
			return false;
		}

		return fgetcsv(
			$handle,
			0,
			$delimiter,
			$this->get_csv_enclosure(),
			'\\'
		);
	}

	/**
	 * Reads the header row and converts each name with the file encoding option.
	 *
	 * Column names must go through the same conversion as cell values. A
	 * Windows-1252 header such as "Título" is not valid UTF-8, so the mapping
	 * response would otherwise store the sanitized "T?tulo" and the import
	 * would never match that column.
	 *
	 * @return array|false Header cells, or false when the file cannot be read.
	 */
	private function read_header_row() {
		$handle = $this->open_tmp_file();
		if ( false === $handle ) {
			return false;
		}

		$columns = $this->read_csv_row( $handle );

		if ( ! is_array( $columns ) ) {
			return false;
		}

		$decoded = array();
		foreach ( $columns as $column ) {
			$decoded[] = $this->handle_encoding( $column );
		}
		return $decoded;
	}

	/**
	 * @inheritdoc
	 */
	public function get_source_metadata() {
		$rawColumns = $this->read_header_row();

		$columns = [];
		if ($rawColumns) {
			foreach( $rawColumns as $index => $rawColumn ) {
				if ( strpos($rawColumn,'special_') === 0 ) {
					if ( $rawColumn === 'special_document' ) {
						$this->set_option('document_index', $index);
					} else if ($rawColumn === 'special_document|REPLACE') {
						$this->set_option('document_import_mode', 'replace');
						$this->set_option('document_index', $index);
					} else if ( $rawColumn === 'special_thumbnail' ) {
						$this->set_option('thumbnail_index', $index);
					} else if ($rawColumn === 'special_thumbnail|REPLACE') {
						$this->set_option('thumbnail_import_mode', 'replace');
						$this->set_option('thumbnail_index', $index);
					} else if (
						$rawColumn === 'special_attachments' ||
						$rawColumn === 'special_attachments|APPEND' ||
						$rawColumn === 'special_attachments|REPLACE'
					) {
						$this->set_option('attachment_index', $index);
						$attachment_type = explode('|', $rawColumn);
						$this->set_option('attachment_operation_type', sizeof($attachment_type)==2?$attachment_type[1]:'APPEND');
					} else if ( $rawColumn === 'special_item_status' ) {
						$this->set_option('item_status_index', $index);
					} else if ( $rawColumn === 'special_item_id' ) {
						$this->set_option('item_id_index', $index);
					} else if ( $rawColumn === 'special_comment_status' ) {
						$this->set_option('item_comment_status_index', $index);
					} else if ( $rawColumn === 'special_item_author' ) {
						$this->set_option('item_author_id_index', $index);
					} else if ( $rawColumn === 'special_item_slug' ) {
						$this->set_option('special_item_slug_index', $index);
					}
				} else {
					$listed = $this->describe_listed_column( $rawColumn );
					if ( is_array( $listed ) && null !== $listed['children'] ) {
						$columns[] = array( $listed['label'] => explode( $this->get_option( 'delimiter' ), $listed['children'] ) );
					} elseif ( is_array( $listed ) ) {
						$columns[] = $listed['label'];
					}
				}
			}
			return $columns;
		}
		return [];
	}

	public function get_source_file_name() {
		$tmp_file = $this->get_tmp_file();
		if ( ! empty( $tmp_file ) && is_file( $tmp_file ) ) {
			return basename( $tmp_file );
		}
		return false;
	}

	public function get_source_special_fields() {
		$rawColumns = $this->read_header_row();

		$columns = [];

		if ( $rawColumns ) {
			foreach( $rawColumns as $index => $rawColumn ) {
				if ( strpos($rawColumn,'special_') === 0 ) {
					if ( in_array( $rawColumn, [
						'special_document', 'special_thumbnail', 'special_attachments', 'special_item_status',
						'special_item_id', 'special_comment_status', 'special_attachments|APPEND',
						'special_attachments|REPLACE', 'special_document|REPLACE', 'special_thumbnail|REPLACE',
						'special_item_author', 'special_item_slug'
					] ) ) {
						$columns[] = $rawColumn;
					}
				}
			}
			if ( !empty($columns) )
				return $columns;
		}
		return false;
	}

	/**
	 *
	 * returns all header including special
	 */
	public function raw_source_metadata() {
		return $this->read_header_row();
	}

	/**
	 * Index of the file column a mapped header names, or null when it is absent.
	 *
	 * @param array        $headers Header cells already converted to the file encoding.
	 * @param string|array $header  Mapped column name, or a compound map whose key is that name.
	 * @return int|null
	 */
	private function find_mapped_column( $headers, $header ) {
		$column = null;
		foreach ( $headers as $index_raw => $header_raw ) {
			if ( ( is_array( $header ) && $header_raw === key( $header ) ) || ( $header_raw === $header ) ) {
				$column = $index_raw;
			}
		}
		return $column;
	}

	/**
	 * Records each mapped column that is not in the file header.
	 *
	 * The header does not change between rows. Call this for the first row only,
	 * and before a short row returns, so a bad match is not lost for the whole file.
	 *
	 * @param array $headers Header cells already converted to the file encoding.
	 * @param array $mapping Metadatum id => source header.
	 */
	private function log_missing_mapped_columns( $headers, $mapping ) {
		if ( ! is_array( $mapping ) ) {
			return;
		}
		foreach ( $mapping as $header ) {
			if ( null !== $this->find_mapped_column( $headers, $header ) ) {
				continue;
			}
			$missing_header = is_array( $header ) ? key( $header ) : $header;
			$this->add_error_log(
				sprintf(
					/* translators: %s: column name saved in the mapping. */
					__( 'Mapped column "%s" was not found in the CSV header.', 'tainacan' ),
					(string) $missing_header
				)
			);
		}
	}

	/**
	 * @inheritdoc
	 */
	public function process_item( $index, $collection_definition ) {
		// The compound value loop below must not reuse this. A later mapped
		// column is compared after that loop has walked the value list.
		$row_index = (int) $index;
		$processedItem = [];
		$compoundHeaders = [];

		// raw_source_metadata() returns false when the source file can no longer be
		// opened (deleted, moved or unreadable). Guard against it so a missing file
		// produces a readable log entry instead of a fatal array_map() TypeError.
		$raw_headers = $this->raw_source_metadata();
		if ( ! is_array( $raw_headers ) ) {
			$this->add_error_log( __( 'Unable to read the source file. It may have been deleted, moved or made unreadable.', 'tainacan' ) );
			$this->abort();
			return false;
		}

		$headers = array();
		foreach ( $raw_headers as $raw_header ) {
			$listed = $this->describe_listed_column( $raw_header );
			if ( is_array( $listed ) && null !== $listed['children'] ) {
				$compoundHeaders[ $listed['label'] ] = $listed['children'];
				$headers[] = $listed['label'];
			} elseif ( is_array( $listed ) ) {
				$headers[] = $listed['label'];
			} else {
				$headers[] = $raw_header;
			}
		}

		$item_line = (int) $index + 2;

		$this->add_log( 'Processing item on line ' . $item_line );
		$this->add_log( 'Target collection: ' . $collection_definition['id'] );

		if (($handle = $this->open_tmp_file()) !== false) {
			$file = $handle;
		} else {
			$this->add_error_log(' Error reading the file ');
			return false;
		}

		if ( $index === 0 ) {
			// moves the pointer forward
			$this->read_csv_row( $file );
		} else {
			//get the pointer
			$csv_pointer= $this->get_transient('csv_pointer');
			if ( $csv_pointer ) {
				fseek($file, $csv_pointer);
			}
		}

		$this->add_transient('csv_last_pointer', ftell($file)); // add reference to post_process item in after_inserted_item()

		$values = $this->read_csv_row( $file );

		// fgetcsv() returns false at end of file / on read failure. Bail out with a
		// readable log entry rather than letting the count() below fail on a non-array.
		if ( ! is_array( $values ) ) {
			$this->add_error_log( __( 'Unable to read a row from the source file.', 'tainacan' ) );
			return false;
		}

		$this->add_transient('csv_pointer', ftell($file)); // add reference for insert

		// Headers are independent of this row. A short first row returns below,
		// and later rows are not row 0, so the miss has to be recorded here.
		if ( 0 === $row_index && isset( $collection_definition['mapping'] ) ) {
			$this->log_missing_mapped_columns( $headers, $collection_definition['mapping'] );
		}

		if ( count( $headers ) !== count( $values ) ) {
			$string = (is_array($values)) ? implode('::', $values ) : $values;

			$this->add_error_log(' Mismatch count headers and row columns ');
			$this->add_error_log(' Headers count: ' . count( $headers ) );
			$this->add_error_log(' Values count: ' . count( $values ) );
			$this->add_error_log(' enclosure : ' .  $this->get_option('enclosure') );
			$this->add_error_log(' Values string: ' . $string );
			return false;
		}

		if ( is_numeric($this->get_option('item_id_index')) ) {
			$this->handle_item_id( $values );
		}
		foreach ( $collection_definition['mapping'] as $metadatum_id => $header) {
			$column = $this->find_mapped_column( $headers, $header );

			if ( is_null( $column ) ) {
				continue;
			}

			$valueToInsert = $this->handle_encoding( $values[ $column ] );

			$metadatum = new \Tainacan\Entities\Metadatum($metadatum_id);
			if ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Compound' ) {
				$valueToInsert = $metadatum->is_multiple()
					? explode( $this->get_option('multivalued_delimiter'), $valueToInsert)
					: [$valueToInsert];

				if (!is_array($header)) {
					$this->add_error_log('the compound metadata specification is invalid');
					continue;
				}
				$key = key($header);

				$returnValue = [];
				foreach ( $valueToInsert as $metadatumValue ) {
					$childrenHeaders = str_getcsv( $compoundHeaders[ $key ], $this->get_option( 'delimiter' ), $this->get_csv_enclosure(), '\\' );
					$childrenValue = $this->is_clear_value($metadatumValue) ?
						array_fill(0, sizeof($childrenHeaders), $this->get_option('escape_empty_value') ) :
						str_getcsv( $metadatumValue, $this->get_option( 'delimiter' ), $this->get_csv_enclosure(), '\\' );

					if ( sizeof($childrenHeaders) != sizeof($childrenValue) ) {
						$this->add_error_log('Mismatch count headers childrens and row columns in compound metadata. file value:' . $metadatumValue);
						return false;
					}
					$tmp = [];
					foreach($childrenValue as $i => $value ) {
						$tmp[ $childrenHeaders[$i] ] = $value;
					}
					$returnValue[] = $tmp;
				}
				$processedItem[ $key ] = $returnValue;
			} else {
				$processedItem[ $header ] = ( $metadatum->is_multiple() ) ?
					explode( $this->get_option('multivalued_delimiter'), $valueToInsert) : $valueToInsert;
			}
		}
		if ( !empty( $this->get_option('document_index') ) ) $processedItem['special_document'] = '';
		if ( !empty( $this->get_option('thumbnail_index') ) ) $processedItem['special_thumbnail'] = '';
		if ( $this->has_attachment_column() ) {
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- Legacy local variable in process_item().
			$processedItem['special_attachments'] = '';
		}
		if ( !empty( $this->get_option('item_status_index') ) ) $processedItem['special_item_status'] = '';
		if ( !empty( $this->get_option('item_author_id_index') ) ) $processedItem['special_item_author'] = '';
		if ( !empty( $this->get_option('special_item_slug_index') ) ) $processedItem['special_item_slug'] = '';
		if ( !empty( $this->get_option('item_comment_status_index') ) ) $processedItem['special_comment_status'] = '';

		$this->add_log('Success processing index: ' . $index  );
		return $processedItem;
	}

	/**
	 * @inheritdoc
	 */
	public function after_inserted_item( $inserted_item, $collection_index ) {
		$column_document = $this->get_option('document_index');
		$column_thumbnail = $this->get_option('thumbnail_index');
		$column_attachment = $this->get_option('attachment_index');
		$column_item_status = $this->get_option('item_status_index');
		$column_item_slug = $this->get_option('special_item_slug_index');
		$column_item_author_id = $this->get_option('item_author_id_index');
		$column_item_comment_status = $this->get_option('item_comment_status_index');
		$has_attachment_column      = $this->has_attachment_column();

		if ( ! empty( $column_document ) || ! empty( $column_thumbnail ) || $has_attachment_column ||
			 !empty( $column_item_status ) || !empty( $column_item_comment_status ) ||
			 !empty( $column_item_slug ) || !empty( $column_item_author_id )
			){

			if (($handle = $this->open_tmp_file()) !== false) {
				$file = $handle;
			} else {
				$this->add_error_log(' Error reading the file ');
				return false;
			}

			$csv_pointer= $this->get_transient('csv_last_pointer');
			fseek($file, $csv_pointer);

			$values = $this->read_csv_row( $file );

			if ( is_array($values) && !empty($column_thumbnail) ) {
				$this->handle_thumbnail( $values[$column_thumbnail], $inserted_item);
			}

			if ( is_array($values) && !empty($column_document) ) {
				$this->handle_document( $values[$column_document], $inserted_item);
			}

			if ( is_array( $values ) && $has_attachment_column && array_key_exists( (int) $column_attachment, $values ) ) {
				$this->handle_attachment( $values[ (int) $column_attachment ], $inserted_item );
			}

			if ( is_array($values) && !empty($column_item_status) ) {
				$this->handle_item_status( $values[$column_item_status], $inserted_item);
			}

			if ( is_array($values) && !empty($column_item_comment_status) ) {
				$this->handle_item_comment_status( $values[$column_item_comment_status], $inserted_item);
			}

			if ( is_array($values) && !empty($column_item_author_id) ) {
				$this->handle_item_author_id( $values[$column_item_author_id], $inserted_item);
			}

			if ( is_array($values) && !empty($column_item_slug) ) {
				$this->handle_item_slug( $values[$column_item_slug], $inserted_item);
			}
		}
	}

	/**
	 * Processes one unit of work across configured collections.
	 *
	 * Drains queued item attachments one per iteration before advancing to the
	 * next item so the background process can enforce time and memory limits
	 * and persist checkpoints between files.
	 *
	 * @return int|false Next step counter or false when all collections are done.
	 */
	public function process_collections() {
		if ( $this->has_pending_attachments() ) {
			if ( $this->process_one_pending_attachment() ) {
				return $this->next_item();
			}

			return $this->stay_on_current_item();
		}

		$current_collection      = $this->get_current_collection();
		$collections             = $this->get_collections();
		$collection_definition   = isset( $collections[ $current_collection ] ) ? $collections[ $current_collection ] : false;
		$current_collection_item = $this->get_current_collection_item();

		$this->add_log( 'Processing item ' . $current_collection_item );
		$processed_item = $this->process_item( $current_collection_item, $collection_definition );

		if ( $processed_item ) {
			if ( is_bool( $processed_item ) ) {
				return $this->next_item();
			}

			$this->add_log( 'Inserting item ' . $current_collection_item );
			$this->insert( $processed_item, $current_collection );

			if ( $this->has_pending_attachments() ) {
				return $this->stay_on_current_item();
			}
		} else {
			$this->add_error_log( 'failed on item ' . $current_collection_item );
		}

		return $this->next_item();
	}

	/**
	 * Gets the progress label shown in the background process monitor.
	 *
	 * Appends live per-item attachment progress while an item's attachment
	 * queue is draining so large queues visibly advance across iterations.
	 *
	 * @return string
	 */
	public function get_progress_label() {
		$base_label = parent::get_progress_label();

		if ( ! $this->has_pending_attachments() ) {
			return $base_label;
		}

		$pending   = $this->get_transient( 'csv_pending_attachments' );
		$remaining = is_array( $pending ) ? count( $pending ) : 0;
		$total     = max( (int) $this->get_transient( 'csv_pending_attachments_total' ), $remaining );
		$processed = max( 0, $total - $remaining );
		$item_id   = (int) $this->get_transient( 'csv_pending_item_id' );

		if ( $item_id > 0 && $total > 0 ) {
			return sprintf(
				/* translators: 1: base progress label, 2: item ID, 3: number of processed attachments, 4: total queued attachments. */
				__( '%1$s (item %2$d: %3$d/%4$d attachments)', 'tainacan' ),
				$base_label,
				$item_id,
				$processed,
				$total
			);
		}

		return $base_label;
	}

	/**
	 * @inheritdoc
	 */
	public function get_source_number_of_items() {
		if ( ($handle = $this->open_tmp_file()) !== false ) {
			$cont = 0;
			while ( $this->read_csv_row( $handle ) !== false ) {
				$cont++;
			}
			// does not count the header
			return $cont - 1;
		}
		return false;
	}

	public function options_form() {
		ob_start();
		?>
		<div class="columns is-multiline is-align-items-end">
			<div class="column is-6-tablet is-3-desktop">
				<div class="field">
					<label class="label" style="position: relative">
						<?php esc_html_e('CSV Delimiter', 'tainacan'); ?>
						<span class="help-wrapper">
							<a class="help-button">
								<span class="icon is-small">
									<i class="tainacan-icon tainacan-icon-help" ></i>
								</span>
							</a>
							<div class="help-tooltip">
								<div class="help-tooltip-header">
									<h5><?php esc_html_e('CSV Delimiter', 'tainacan'); ?></h5>
								</div>
								<div class="help-tooltip-body">
									<p><?php esc_html_e('The character used to separate each column in your CSV (e.g. , or ;)', 'tainacan'); ?></p>
								</div>
							</div>
						</span>
					</label>
					<div class="control is-clearfix">
						<input class="input" type="text" name="delimiter" value="<?php echo esc_attr($this->get_option('delimiter')); ?>">
					</div>
				</div>
			</div>
			<div class="column is-6-tablet is-3-desktop">
				<div class="field">
					<label class="label" style="position: relative">
						<?php esc_html_e('Multivalued metadata delimiter', 'tainacan'); ?>
						<span class="help-wrapper">
							<a class="help-button">
								<span class="icon is-small">
									<i class="tainacan-icon tainacan-icon-help" ></i>
								</span>
							</a>
							<div class="help-tooltip">
								<div class="help-tooltip-header">
									<h5><?php esc_html_e('Multivalued metadata delimiter', 'tainacan'); ?></h5>
								</div>
								<div class="help-tooltip-body">
									<p><?php esc_html_e('The character used to separate each value inside a cell with multiple values (e.g. ||). Note that the target metadatum must accept multiple values.', 'tainacan'); ?></p>
								</div>
							</div>
						</span>
					</label>	
					<div class="control is-clearfix">
						<input class="input" type="text" name="multivalued_delimiter" value="<?php echo esc_attr($this->get_option('multivalued_delimiter')); ?>">
					</div>
				</div>
			</div>
			<div class="column is-6-tablet is-3-desktop">
				<div class="field">
					<label class="label" style="position: relative">
						<?php esc_html_e('Enclosure', 'tainacan'); ?>
						<span class="help-wrapper">
							<a class="help-button">
								<span class="icon is-small">
									<i class="tainacan-icon tainacan-icon-help" ></i>
								</span>
							</a>
							<div class="help-tooltip">
								<div class="help-tooltip-header">
									<h5><?php esc_html_e('Enclosure', 'tainacan'); ?></h5>
								</div>
								<div class="help-tooltip-body">
									<p><?php esc_html_e('The character that wraps the content of each cell in your CSV. (e.g. ")', 'tainacan'); ?></p>
								</div>
							</div>
						</span>
					</label>
					<div class="control is-clearfix">
						<input class="input" type="text" name="enclosure" value="<?php echo esc_attr($this->get_option('enclosure')); ?>">
					</div>
				</div>
			</div>

			<div class="column">
				<div class="field">
					<label class="label" style="position: relative">
						<?php esc_html_e('Empty value', 'tainacan'); ?>
						<span class="help-wrapper">
							<a class="help-button">
								<span class="icon is-small">
									<i class="tainacan-icon tainacan-icon-help" ></i>
								</span>
							</a>
							<div class="help-tooltip">
								<div class="help-tooltip-header">
									<h5><?php esc_html_e('Empty value', 'tainacan'); ?></h5>
								</div>
								<div class="help-tooltip-body">
									<p><?php esc_html_e('The string representing a value not specified for the metadata. (e.g. \EMPTY)', 'tainacan'); ?></p>
								</div>
							</div>
						</span>
					</label>
					<div class="control is-clearfix">
						<input class="input" type="text" name="escape_empty_value" value="<?php echo esc_attr($this->get_option('escape_empty_value')); ?>">
					</div>
				</div>
			</div>

		</div>

		<div class="columns">

			<div class="column">
				<div class="field is-expanded">
					<label class="label" style="position: relative">
						<?php esc_html_e('File Encoding', 'tainacan'); ?>
						<span class="help-wrapper">
							<a class="help-button">
								<span class="icon is-small">
									<i class="tainacan-icon tainacan-icon-help" ></i>
								</span>
							</a>
							<div class="help-tooltip">
								<div class="help-tooltip-header">
									<h5><?php esc_html_e('File Encoding', 'tainacan'); ?></h5>
								</div>
								<div class="help-tooltip-body">
									<p><?php esc_html_e('The encoding of the CSV file.', 'tainacan'); ?></p>
								</div>
							</div>
						</span>
					</label>
					<div class="control is-clearfix">
						<div class="select is-fullwidth">
							<select name="encode">
								<option value="automatic" <?php selected($this->get_option('encode'), 'automatic'); ?> ><?php esc_html_e('Automatic', 'tainacan'); ?> </option>
								<option value="utf8" <?php selected($this->get_option('encode'), 'utf8'); ?> >UTF-8</option>
								<option value="iso88591" <?php selected($this->get_option('encode'), 'iso88591'); ?> >ISO-88591</option>
							</select>
						</div>
					</div>
				</div>
			</div>

			<div class="column">
				<div class="field is-expanded">
					<label class="label" style="position: relative">
						<?php esc_html_e('Repeated Item', 'tainacan'); ?>
						<span class="help-wrapper">
							<a class="help-button">
								<span class="icon is-small">
									<i class="tainacan-icon tainacan-icon-help" ></i>
								</span>
							</a>
							<div class="help-tooltip">
								<div class="help-tooltip-header">
									<h5><?php esc_html_e('Repeated Item', 'tainacan'); ?></h5>
								</div>
								<div class="help-tooltip-body">
									<p><?php esc_html_e('Choose the action when a repeated item is found', 'tainacan'); ?></p>
								</div>
							</div>
						</span>
					</label>
					<div class="control is-clearfix">
						<div class="select is-fullwidth">
							<select name="repeated_item">
								<option value="update" <?php selected($this->get_option('repeated_item'), 'update'); ?> ><?php esc_html_e('Update', 'tainacan'); ?></option>
								<option value="ignore" <?php selected($this->get_option('repeated_item'), 'ignore'); ?> ><?php esc_html_e('Ignore', 'tainacan'); ?></option>
							</select>
						</div>
					</div>
				</div>
			</div>

			<div class="column is-half">
				<div class="field is-expanded">
					<label class="label" style="position: relative">
						<?php esc_html_e('Server path', 'tainacan'); ?>
						<span class="help-wrapper">
							<a class="help-button">
								<span class="icon is-small">
									<i class="tainacan-icon tainacan-icon-help" ></i>
								</span>
							</a>
							<div class="help-tooltip">
								<div class="help-tooltip-header">
									<h5><?php esc_html_e('Server path', 'tainacan'); ?></h5>
								</div>
								<div class="help-tooltip-body">
									<p><?php esc_html_e("When using CSV special field to add documents or attachments that you've uploaded to the server, specify the full path to the folder here (e.g. /home/user/files/)", 'tainacan'); ?></p>
								</div>
							</div>
						</span>
					</label>
					<div class="control is-clearfix">
						<input class="input" type="text" name="server_path" value="<?php echo esc_attr($this->get_option('server_path')); ?>">
					</div>
					<p class="help">
						<strong><?php esc_html_e('Importing attachments', 'tainacan'); ?>: </strong><?php echo wp_kses_post(__('Check the documentation to learn how to set up your .csv file correctly for importing files <a href="https://tainacan.github.io/tainacan-wiki/#/importers?id=importador-csv-items">on this link.</a>', 'tainacan')); ?>
					</p>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * get the encode option and return as expected
	 */
	private function handle_encoding($string) {
		// blank lines yield null cells; nothing to convert
		if ($string === null || $string === '') {
			return $string;
		}
		switch( $this->get_option('encode') ) {
			case 'automatic':
				// mb_detect_encoding() changes between PHP versions (8.1+ ignores the candidate
				// order), so only the UTF-8 check, which is stable, decides anything here.
				if ( mb_check_encoding( $string, 'UTF-8' ) ) {
					return $string;
				}
				// Windows-1252 matches the printable Latin-1 range, and it is what
				// Excel and other legacy exports actually write for 0x80-0x9F.
				return mb_convert_encoding( $string, 'UTF-8', 'Windows-1252' );
			case 'utf8':
				return $string;
			case 'iso88591':
				return mb_convert_encoding($string, 'UTF-8', 'ISO-8859-1');
		}
		return $string;
	}

	/**
	 * Method responsible to insert the item document
	 */
	private function handle_document($column_value, $item_inserted) {
		$TainacanMedia = \Tainacan\Media::get_instance();
		$this->items_repo->disable_logs();

		if ( strpos($column_value,'url:') === 0 ) {
			$correct_value = trim(substr($column_value, 4));
			$item_inserted->set_document( $correct_value );
			$item_inserted->set_document_type( 'url' );

			if ( $item_inserted->validate() ) {
				$item_inserted = $this->items_repo->update($item_inserted);
			}
		} else if ( strpos($column_value,'text:') === 0 ) {
			$correct_value = trim(substr($column_value, 5));
			$item_inserted->set_document( $correct_value );
			$item_inserted->set_document_type( 'text' );

			if ( $item_inserted->validate() ) {
				$item_inserted = $this->items_repo->update($item_inserted);
			}
		} else if ( strpos($column_value,'file:') === 0 ) {
			$correct_value = trim(substr($column_value, 5));
			$old_document_id = ( $this->get_option('document_import_mode') === 'replace' && $item_inserted->get_document_type() == 'attachment' ) ?
				$item_inserted->get_document() : false;

			if (isset(wp_parse_url($correct_value)['scheme'] )) {
				$id = $TainacanMedia->insert_attachment_from_url($correct_value, $item_inserted->get_id());

				if (!$id){
					$this->add_error_log('Error in Document file imported from URL ' . $correct_value);
					$this->items_repo->enable_logs();
					return false;
				}

				$this->add_log('Document file URL imported from ' . $correct_value);
			} else {
				$server_path_files = trailingslashit($this->get_option('server_path'));
				$id = $TainacanMedia->insert_attachment_from_file($server_path_files . $correct_value, $item_inserted->get_id());

				if (!$id) {
					$this->add_error_log('Error in Document file imported from server ' . $server_path_files . $correct_value);
					$this->items_repo->enable_logs();
					return false;
				}

				$this->add_log('Document file in Server imported from ' . $correct_value);
			}

			$item_inserted->set_document( $id );
			$item_inserted->set_document_type( 'attachment' );
			if ( $item_inserted->validate() ) {
				$item_inserted = $this->items_repo->update($item_inserted);
			}

			//removing the old document attachment only after the new one was successfully imported
			if ( $old_document_id && $old_document_id != $id ) {
				wp_delete_attachment($old_document_id, true);
				$this->add_log('Deleted previous Item Documents ... ');
			}
		}

		$thumb_id = $this->items_repo->get_thumbnail_id_from_document($item_inserted);
		if (!is_null($thumb_id)) {
			$this->add_log('Setting item thumbnail: ' . $thumb_id);
			set_post_thumbnail( $item_inserted->get_id(), (int) $thumb_id );
		}

		$this->items_repo->enable_logs();
		return true;
	}

	/**
	 * Method responsible to insert the item thumbnail
	 */
	private function handle_thumbnail($column_value, $item_inserted) {
		$TainacanMedia = \Tainacan\Media::get_instance();
		$replace = $this->get_option('thumbnail_import_mode') === 'replace';
		$old_thumbnail_id = $item_inserted->get__thumbnail_id();
		$column_value = trim( (string) $column_value );

		// empty value: on REPLACE mode removes the current thumbnail, otherwise does nothing
		if ( empty($column_value) ) {
			if ( $replace && $old_thumbnail_id ) {
				wp_delete_attachment($old_thumbnail_id, true);
				$this->add_log('Deleted previous Item Thumbnail (empty value on replace mode) ... ');
			}
			return true;
		}

		$this->items_repo->disable_logs();

		if (isset(wp_parse_url($column_value)['scheme'] )) {
			$id = $TainacanMedia->insert_attachment_from_url($column_value);

			if (!$id){
				$this->add_error_log('Error in Thumbnail file imported from URL ' . $column_value);
				$this->items_repo->enable_logs();
				return false;
			}

			$this->add_log('Thumbnail file URL imported from ' . $column_value);
		} else {
			$server_path_files = trailingslashit($this->get_option('server_path'));
			$id = $TainacanMedia->insert_attachment_from_file($server_path_files . $column_value);

			if (!$id) {
				$this->add_error_log('Error in Thumbnail file imported from server ' . $server_path_files . $column_value);
				$this->items_repo->enable_logs();
				return false;
			}

			$this->add_log('Thumbnail file in Server imported from ' . $column_value);
		}

		$item_inserted->set__thumbnail_id( $id );
		if ( $item_inserted->validate() ) {
			$item_inserted = $this->items_repo->update($item_inserted);
		}

		//removing the old item thumbnail only after the new one was successfully imported
		if ( $replace && $old_thumbnail_id && $old_thumbnail_id != $id ) {
			wp_delete_attachment($old_thumbnail_id, true);
			$this->add_log('Deleted previous Item Thumbnail ... ');
		}

		$this->items_repo->enable_logs();
		return true;
	}

	/**
	 * Checks whether a valid special_attachments column index is configured.
	 *
	 * Uses is_numeric() instead of empty() so column index 0 is honored.
	 *
	 * @return bool
	 */
	private function has_attachment_column() {
		return is_numeric( $this->get_option( 'attachment_index' ) );
	}

	/**
	 * Checks whether queued attachments remain for the current CSV item.
	 *
	 * @return bool
	 */
	private function has_pending_attachments() {
		$pending = $this->get_transient( 'csv_pending_attachments' );
		return is_array( $pending ) && ! empty( $pending );
	}

	/**
	 * Clears queued attachment transients for the current CSV item.
	 *
	 * @return void
	 */
	private function clear_pending_attachments() {
		$this->delete_transient( 'csv_pending_attachments' );
		$this->delete_transient( 'csv_pending_item_id' );
		$this->delete_transient( 'csv_pending_attachments_total' );
		$this->delete_transient( 'csv_pending_attachments_failed' );
	}

	/**
	 * Returns the 1-based CSV file line number for the current item index.
	 *
	 * Header is line 1, so item index 0 maps to CSV line 2 (matching process_item()).
	 *
	 * @return int
	 */
	private function get_current_csv_line() {
		return (int) $this->get_current_collection_item() + 2;
	}

	/**
	 * Returns a positive step counter so Importer::run() stays on the current
	 * item without advancing to the next step.
	 *
	 * @return int
	 */
	private function stay_on_current_item() {
		$count = $this->get_in_step_count();
		return ( is_numeric( $count ) && $count > 0 ) ? (int) $count : 1;
	}

	/**
	 * Enqueues item attachments to be processed one per background iteration.
	 *
	 * In REPLACE mode, deletes previous item attachments once before queuing
	 * new files (including when the cell resolves to zero new attachments).
	 *
	 * @param mixed         $column_value  Raw CSV cell value for special_attachments.
	 * @param Entities\Item $item_inserted Target item entity.
	 * @return bool
	 */
	private function handle_attachment( $column_value, $item_inserted ) {
		if ( ! ( $item_inserted instanceof Entities\Item ) ) {
			return false;
		}

		$column_value = (string) $column_value;
		$delimiter    = (string) $this->get_option( 'multivalued_delimiter' );
		$raw_values   = '' !== $delimiter ? explode( $delimiter, $column_value ) : array( $column_value );
		$attachments  = array_values(
			array_filter(
				$raw_values,
				function ( $attachment ) {
					return ! empty( $attachment );
				}
			)
		);

		$operation_type = $this->get_option( 'attachment_operation_type' );
		if ( 'REPLACE' === $operation_type ) {
			$this->add_log( 'Attachment REPLACE file ' );
			$this->delete_previous_document_imgs(
				$item_inserted->get_id(),
				$item_inserted->get_document(),
				$item_inserted->get_document_type()
			);
		} elseif ( 'APPEND' === $operation_type && ! empty( $attachments ) ) {
			$this->add_log( 'Attachment APPEND file ' );
		}

		if ( empty( $attachments ) ) {
			return true;
		}

		$total = count( $attachments );
		$mode  = 'REPLACE' === $operation_type ? 'REPLACE' : 'APPEND';

		$this->add_transient( 'csv_pending_attachments', $attachments );
		$this->add_transient( 'csv_pending_item_id', (int) $item_inserted->get_id() );
		$this->add_transient( 'csv_pending_attachments_total', $total );
		$this->add_transient( 'csv_pending_attachments_failed', 0 );
		$this->add_log(
			sprintf(
				'Queued %d attachment(s) for item %d (CSV line %d) [mode: %s]',
				$total,
				(int) $item_inserted->get_id(),
				$this->get_current_csv_line(),
				$mode
			)
		);

		return true;
	}

	/**
	 * Imports the next queued attachment for the current CSV item.
	 *
	 * Updates or clears the queue transient before importing so a checkpoint
	 * persisted after this iteration reflects remaining work accurately.
	 *
	 * @return bool True when no pending attachments remain and the importer can advance.
	 */
	private function process_one_pending_attachment() {
		$pending = $this->get_transient( 'csv_pending_attachments' );
		if ( ! is_array( $pending ) || empty( $pending ) ) {
			$this->clear_pending_attachments();
			return true;
		}

		$remaining_before = count( $pending );
		$total            = max( (int) $this->get_transient( 'csv_pending_attachments_total' ), $remaining_before );
		$failed           = max( 0, (int) $this->get_transient( 'csv_pending_attachments_failed' ) );
		$position         = $total - $remaining_before + 1;
		$csv_line         = $this->get_current_csv_line();

		$item_id = $this->get_transient( 'csv_pending_item_id' );
		$item    = is_numeric( $item_id ) ? $this->items_repo->fetch( (int) $item_id ) : null;

		if ( ! ( $item instanceof Entities\Item ) ) {
			$message = sprintf(
				'Item %s (CSV line %d) — Item not found while processing attachment %d/%d; skipping %d remaining attachment(s).',
				(string) $item_id,
				$csv_line,
				$position,
				$total,
				$remaining_before
			);
			$this->add_log( $message );
			$this->add_error_log( $message );
			$this->clear_pending_attachments();
			return true;
		}

		$attachment = array_shift( $pending );
		$is_last    = empty( $pending );

		if ( $is_last ) {
			$this->clear_pending_attachments();
		} else {
			$this->add_transient( 'csv_pending_attachments', $pending );
			$this->add_transient( 'csv_pending_attachments_total', $total );
		}

		$imported = $this->import_single_attachment( $attachment, $item, $position, $total, $csv_line );
		if ( ! $imported ) {
			++$failed;
		}

		if ( ! $is_last ) {
			$this->add_transient( 'csv_pending_attachments_failed', $failed );
		} else {
			$imported_count = max( 0, $total - $failed );
			$this->add_log(
				sprintf(
					'Finished attachments for item %d (CSV line %d): %d imported, %d failed (%d total)',
					(int) $item->get_id(),
					$csv_line,
					$imported_count,
					$failed,
					$total
				)
			);
		}

		return $is_last;
	}

	/**
	 * Imports a single attachment from a URL or local server path for the given item.
	 *
	 * @param string        $attachment Attachment URL or relative path under server_path.
	 * @param Entities\Item $item       Target item entity.
	 * @param int           $position   1-based position of this attachment in the item queue.
	 * @param int           $total      Total attachments queued for this item.
	 * @param int           $csv_line   1-based CSV line number for this item.
	 * @return bool True when the attachment was imported, false otherwise.
	 */
	private function import_single_attachment( $attachment, Entities\Item $item, $position = 1, $total = 1, $csv_line = 0 ) {
		if ( empty( $attachment ) ) {
			return false;
		}

		$attachment = (string) $attachment;
		$item_id    = (int) $item->get_id();
		$csv_line   = $csv_line > 0 ? (int) $csv_line : $this->get_current_csv_line();
		$media      = \Tainacan\Media::get_instance();
		$this->items_repo->disable_logs();

		try {
			$parsed = wp_parse_url( $attachment );
			if ( is_array( $parsed ) && isset( $parsed['scheme'] ) ) {
				$id = $media->insert_attachment_from_url( $attachment, $item_id );
				if ( ! $id ) {
					$this->log_attachment_failure(
						$item_id,
						$csv_line,
						$position,
						$total,
						'URL',
						$attachment,
						$this->diagnose_url_attachment_failure( $attachment )
					);
					return false;
				}

				$this->log_attachment_success( $item_id, $csv_line, $position, $total, (int) $id, 'URL', $attachment );
				return true;
			}

			$raw_server_path = (string) $this->get_option( 'server_path' );
			$full_path       = trailingslashit( $raw_server_path ) . $attachment;
			$id              = $media->insert_attachment_from_file( $full_path, $item_id );

			if ( ! $id ) {
				$this->log_attachment_failure(
					$item_id,
					$csv_line,
					$position,
					$total,
					'server',
					$full_path,
					$this->diagnose_server_attachment_failure( $raw_server_path, $full_path )
				);
				return false;
			}

			$this->log_attachment_success( $item_id, $csv_line, $position, $total, (int) $id, 'server', $full_path );
			return true;
		} finally {
			$this->items_repo->enable_logs();
		}
	}

	/**
	 * Records a structured success entry in the main importer log.
	 *
	 * @param int    $item_id       Target item ID.
	 * @param int    $csv_line      1-based CSV line number.
	 * @param int    $position      1-based attachment position in queue.
	 * @param int    $total         Total attachments queued for the item.
	 * @param int    $attachment_id Newly created WordPress attachment ID.
	 * @param string $source_type   Source type label ('server' or 'URL').
	 * @param string $source_target Full server path or URL.
	 * @return void
	 */
	private function log_attachment_success( $item_id, $csv_line, $position, $total, $attachment_id, $source_type, $source_target ) {
		$this->add_log(
			sprintf(
				'Attachment %d/%d for item %d (CSV line %d): IMPORTED (attachment ID %d) [%s] %s',
				$position,
				$total,
				$item_id,
				$csv_line,
				$attachment_id,
				$source_type,
				$source_target
			)
		);
	}

	/**
	 * Records a structured failure entry in both the main and error importer logs.
	 *
	 * @param int    $item_id       Target item ID.
	 * @param int    $csv_line      1-based CSV line number.
	 * @param int    $position      1-based attachment position in queue.
	 * @param int    $total         Total attachments queued for the item.
	 * @param string $source_type   Source type label ('server' or 'URL').
	 * @param string $source_target Full server path or URL.
	 * @param string $reason        Human-readable failure diagnosis.
	 * @return void
	 */
	private function log_attachment_failure( $item_id, $csv_line, $position, $total, $source_type, $source_target, $reason ) {
		$this->add_log(
			sprintf(
				'Attachment %d/%d for item %d (CSV line %d): FAILED [%s] %s — Reason: %s (see error log)',
				$position,
				$total,
				$item_id,
				$csv_line,
				$source_type,
				$source_target,
				$reason
			)
		);
		$this->add_error_log(
			sprintf(
				'Item %d (CSV line %d) — Attachment %d/%d FAILED [%s]: %s — Reason: %s',
				$item_id,
				$csv_line,
				$position,
				$total,
				$source_type,
				$source_target,
				$reason
			)
		);
	}

	/**
	 * Diagnoses why importing a local server attachment file failed.
	 *
	 * @param string $raw_server_path Raw configured server_path option value.
	 * @param string $full_path       Resolved full filesystem path attempted.
	 * @return string
	 */
	private function diagnose_server_attachment_failure( $raw_server_path, $full_path ) {
		if ( '' === trim( $raw_server_path ) && ! file_exists( $full_path ) ) {
			return 'server_path is not set';
		}

		if ( ! file_exists( $full_path ) ) {
			return 'File not found';
		}

		if ( ! is_file( $full_path ) ) {
			return 'Path is not a regular file';
		}

		if ( ! is_readable( $full_path ) ) {
			return 'File is not readable';
		}

		if ( 0 === filesize( $full_path ) ) {
			return 'File is empty';
		}

		return 'Rejected by media validation or upload failed (unsupported/mismatched file type or upload error)';
	}

	/**
	 * Diagnoses why importing a remote URL attachment failed.
	 *
	 * @param string $url Attachment URL attempted.
	 * @return string
	 */
	private function diagnose_url_attachment_failure( $url ) {
		if ( false === wp_http_validate_url( $url ) ) {
			return 'Invalid or blocked URL';
		}

		return 'Download failed or media validation rejected the file (see server error log for details)';
	}

	/**
	 * Sets the item status. Accepts any non-internal registered post status
	 * (so `trash`, `auto-draft`, `inherit`, etc. are rejected); anything else falls back to `draft`.
	 *
	 * @param $status string the item status
	 */
	private function handle_item_status( $status, $item_inserted ) {
		$status = strtolower( trim( (string) $status ) );
		$status = ( $status == 'public' ) ? 'publish' : $status;

		if ( ! in_array( $status, get_post_stati( array( 'internal' => false ) ), true ) ) {
			if ( $status !== '' ) {
				$this->add_log( sprintf( "Item %d: invalid status '%s'. Item saved as draft.", $item_inserted->get_id(), $status ) );
			}
			$status = 'draft';
		}

		$item_inserted->set_status($status);
		if ( $item_inserted->validate() ) {
			$item_inserted = $this->items_repo->update($item_inserted);
		}
	}

	/**
	 * @param $comment_status string the item comment status
	 */
	private function handle_item_comment_status( $comment_status, $item_inserted ) {
		if ( ! in_array( $comment_status, array( 'open', 'closed' ) ) ) {
			$comment_status = 'closed';
		}

		$item_inserted->set_comment_status($comment_status);
		if ( $item_inserted->validate() ) {
			$item_inserted = $this->items_repo->update($item_inserted);
		}
	}

	/**
	 * @param $author_id string|integer with item author name or ID
	 */
	private function handle_item_author_id( $author, $item_inserted ) {
		$user = ctype_digit($author) ? get_user_by('id', $author) : get_user_by('login', $author);
		if ($user) {
			$author_id = $user->ID;
			$item_inserted->set_author_id($author_id);
			if ( $item_inserted->validate() ) {
				$item_inserted = $this->items_repo->update($item_inserted);
			}
		} else {
			$this->add_error_log("User: $author not found");
		}
	}

	/**
	 * @param $author_id integer wwith item author ID
	 */
	private function handle_item_slug( $slug, $item_inserted ) {
		$item_inserted->set_slug($slug);
		if ( $item_inserted->validate() ) {
			$item_inserted = $this->items_repo->update($item_inserted);
		}
	}

	/**
	 * @param $status string the item ID
	 */
	private function handle_item_id( $values ) {
		$item_id_index = $this->get_option('item_id_index');
		if ( is_numeric($item_id_index ) && isset($values[intval($item_id_index)]) ){
			$this->add_transient( 'item_id',$values[intval($item_id_index)] );
			$this->add_transient( 'item_action',$this->get_option('repeated_item') );
		}
	}

	/**
	 * insert processed item from source to Tainacan
	 *
	 * @param array $processed_item Associative array with metadatum source's as index with
	 *                              its value or values
	 * @param integer $collection_index The index in the $this->collections array of the collection the item is being inserted into
	 *
	 * @return bool|Tainacan\Entities\Item Item inserted
	 */
	public function insert( $processed_item, $collection_index ) {
		remove_action( 'post_updated', 'wp_save_post_revision' );
		$collections = $this->get_collections();
		$collection_definition = isset($collections[$collection_index]) ? $collections[$collection_index] : false;

		if ( !$collection_definition || !is_array($collection_definition) || !isset($collection_definition['id']) || !isset($collection_definition['mapping']) ) {
			$this->add_error_log('Collection misconfigured');
			return false;
		}

		$collection = \Tainacan\Repositories\Collections::get_instance()->fetch($collection_definition['id']);

		if ( $collection instanceof Entities\Collection && ! $collection->user_can('edit_items') ) {
			$this->add_error_log( __("You don't have permission to create items in this collection.", 'tainacan') );
			return false;
		}

		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$Tainacan_Item_Metadata = \Tainacan\Repositories\Item_Metadata::get_instance();
		$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
		$special_columns = false;

		$itemMetadataArray = [];

		$updating_item = false;

		$Tainacan_Items->disable_logs();
		$Tainacan_Metadata->disable_logs();
		$Tainacan_Item_Metadata->disable_logs();
		if ( is_numeric($this->get_transient('item_id')) ) {
			$item = $Tainacan_Items->fetch( (int) $this->get_transient('item_id') );
			if ($item instanceof Entities\Item && ($item->get_collection() == null || $item->get_collection()->get_id() != $collection->get_id() ) ) {
				$this->add_log('item with ID ' . $this->get_transient('item_id') . ' not found in collection ' . $collection->get_name() );
				$item = new Entities\Item();
			}
		} else {
			$item = new Entities\Item();
		}

		if ( is_numeric($this->get_transient('item_id')) ) {
			if ( $item instanceof Entities\Item && $item->get_id() == $this->get_transient('item_id') ) {
				if ( ! $item->can_edit() ) {
					$this->add_error_log("You don't have permission to edit item:" . $item->get_id() );
					return $item;
				}
				$this->add_log('item will be updated ID:' . $item->get_id() );
				$updating_item = true;
				// When creating a new item, disable log for each metadata to speed things up
				$Tainacan_Item_Metadata->enable_logs();
			} else {
				$this->add_log('item with ID ' . $this->get_transient('item_id') . ' not found. Unable to update. Creating a new one.' );
				$item = new Entities\Item();
			}

		}

		if ( $this->get_transient('item_id') && $item instanceof Entities\Item && is_numeric($item->get_id()) && $item->get_id() > 0 && $this->get_transient('item_action') == 'ignore' ){
			$this->add_log('Ignoring repeated Item');
			return $item;
		}

		if ( is_array( $processed_item ) ) {
			foreach ( $processed_item as $metadatum_source => $values ) {

				if (
					$metadatum_source == 'special_document' ||
					$metadatum_source == 'special_thumbnail' ||
					$metadatum_source == 'special_attachments' ||
					$metadatum_source == 'special_item_status' ||
					$metadatum_source == 'special_comment_status'
				) {
					$special_columns = true;
					continue;
				}

				foreach($collection_definition['mapping'] as $id => $value) {
					if ( (is_array($value) && key($value) == $metadatum_source) || ($value == $metadatum_source) )
						$tainacan_metadatum_id = $id;
				}
				$metadatum = $Tainacan_Metadata->fetch( $tainacan_metadatum_id );

				if ($this->is_empty_value($values)) continue;

				if ($metadatum instanceof Entities\Metadatum) {
					$singleItemMetadata = new Entities\Item_Metadata_Entity( $item, $metadatum); // *empty item will be replaced by inserted in the next foreach
					if ($this->is_clear_value($values)) {
						$singleItemMetadata->set_value("");
					} else if ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Taxonomy' ) {
						if ( !is_array( $values ) ) {
							$tmp = $this->insert_hierarchy( $metadatum, $values);
							if ($tmp !== false) {
								$singleItemMetadata->set_value( $tmp );
							}
						} else {
							$terms = [];
							foreach($values as $k => $v) {
								$tmp = $this->insert_hierarchy( $metadatum, $v);
								if ($tmp !== false) {
									$terms[] = $tmp;
								}
							}
							$singleItemMetadata->set_value( $terms );
						}
					} elseif ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\Compound' ) {
						$children_mapping = $collection_definition['mapping'][$tainacan_metadatum_id][$metadatum_source];
						$singleItemMetadata = [];
						foreach($values as $compoundValue) {
							$tmp = [];
							foreach($children_mapping as $tainacan_children_metadatum_id => $tainacan_children_header) {
								$metadatumChildren = $Tainacan_Metadata->fetch( $tainacan_children_metadatum_id, 'OBJECT' );
								$compoundItemMetadata = new Entities\Item_Metadata_Entity( $item, $metadatumChildren);
								$childrenCompoundvalue = $compoundValue[$tainacan_children_header];
								if ($this->is_clear_value($childrenCompoundvalue)) {
									$compoundItemMetadata->set_value("");
								} else {
									$compoundItemMetadata->set_value($childrenCompoundvalue);
								}
								$tmp[] = $compoundItemMetadata;
							}
							$singleItemMetadata[] = $tmp;
						}
					} else {
						$singleItemMetadata->set_value( $values );
					}
					$itemMetadataArray[] = $singleItemMetadata;
				} else {
					$this->add_error_log('Metadata ' . $metadatum_source . ' not found');
				}
			}
		}

		if ( !( $collection instanceof Entities\Collection ) ) {
			$this->add_error_log(  'Collection not set');
			return false;
		}

		if ( ( empty( $itemMetadataArray ) && !$special_columns ) ) {
			$this->add_log( 'Found one empty value' );
			return false;
		}


		$item->set_collection( $collection );
		if ( !$updating_item ) {
			if ( $item->validate() ) {
				$insertedItem = $Tainacan_Items->insert( $item );
			} else {
				$this->add_error_log( 'Error inserting Item Title: ' . $item->get_title() );
				$this->add_error_log( $item->get_errors() );
				return false;
			}
		} else {
			$insertedItem = $item;
		}

		global $wpdb;
		$wpdb->query( 'SET autocommit = 0;' );

		foreach ( $itemMetadataArray as $itemMetadata ) {
			if ($itemMetadata instanceof Entities\Item_Metadata_Entity ) {
				$itemMetadata->set_item( $insertedItem );  // *I told you
				if ( $itemMetadata->validate() ) {
					$Tainacan_Item_Metadata->insert( $itemMetadata );
				} else {
					$insertedItemId = $updating_item == true ? ' (special_item_id: ' . $insertedItem->get_id() . ')' : '';
					$this->add_error_log('Error saving value for ' . $itemMetadata->get_metadatum()->get_name() . " in item " . $insertedItem->get_title() . $insertedItemId);
					$this->add_error_log($itemMetadata->get_errors());
					continue;
				}
			} elseif ( is_array($itemMetadata) ) {
				if ($updating_item == true) {
					$this->deleteAllValuesCompoundItemMetadata($insertedItem, $itemMetadata[0][0]->get_metadatum()->get_parent());
				}
				foreach($itemMetadata as $compoundItemMetadata) {
					$parent_meta_id = null;
					foreach($compoundItemMetadata as $itemChildren) {
						$itemChildren->set_parent_meta_id($parent_meta_id);
						if ( $itemChildren->validate() ) {
							$item_children_metadata = $Tainacan_Item_Metadata->insert($itemChildren);
							$parent_meta_id = $item_children_metadata->get_parent_meta_id();
						} else {
							$this->add_error_log('Error saving value for ' . $itemChildren->get_metadatum()->get_name() . " in item " . $insertedItem->get_title());
							$this->add_error_log($itemChildren->get_errors());
							continue;
						}
					}
				}
			}

			//if ( $result ){
			//	$values = ( is_array( $itemMetadata->get_value() ) ) ? implode( PHP_EOL, $itemMetadata->get_value() ) : $itemMetadata->get_value();
			//    $this->add_log( 'Item ' . $insertedItem->get_id() .
			//        ' has inserted the values: ' . $values . ' on metadata: ' . $itemMetadata->get_metadatum()->get_name() );
			//} else {
			//    $this->add_error_log( 'Item ' . $insertedItem->get_id() . ' has an error' );
			//}
		}
		$wpdb->query( 'COMMIT;' );
		$wpdb->query( 'SET autocommit = 1;' );

		if ( ! $updating_item ) {
			$insertedItem->set_status('publish' );
		}

		if ( $insertedItem->validate() ) {
			$insertedItem = $Tainacan_Items->update( $insertedItem );
			$this->after_inserted_item(  $insertedItem, $collection_index );
		} else {
			$this->add_error_log( 'Error publishing, Item Title: ' . $insertedItem->get_title()  );
			$this->add_error_log( 'Error publishing, Item ID: ' . $insertedItem->get_id()  );
			$this->add_error_log( $insertedItem->get_errors() );
			return false;
		}
		return $insertedItem;
	}

	private function is_assoc(array $arr) {
		if (array() === $arr) return false;
		return array_keys($arr) !== range(0, count($arr) - 1);
	}

	private function deleteAllValuesCompoundItemMetadata($item, $compoundMetadataID) {
		$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();
		$Tainacan_Item_Metadata = \Tainacan\Repositories\Item_Metadata::get_instance();
		$compound_metadata = $Tainacan_Metadata->fetch($compoundMetadataID, 'OBJECT');
		$compound_item_metadata = new Entities\Item_Metadata_Entity($item, $compound_metadata);
		$compound_item_metadata_value = $compound_item_metadata->get_value();
		$compound_item_metadata_value = $this->is_assoc($compound_item_metadata_value) ? [$compound_item_metadata_value] : $compound_item_metadata_value;
		foreach($compound_item_metadata_value as $item_metadata_value) {
			foreach ($item_metadata_value as $itemMetadata) {
				$Tainacan_Item_Metadata->remove_compound_value(
					$itemMetadata->get_parent_meta_id(),
					$item->get_id(),
					$compoundMetadataID
				);
			}
		}
	}

	/**
	 * @param $value
	 * @return bool
	 */
	public function is_empty_value( $value ){
		if ( is_array( $value ) ){
			return ( empty( array_filter( $value ) ) );
		} else {
			return ( trim( $value ) === '' );
		}
	}

	/**
	 * @param $value
	 * @return bool
	 */
	private function is_clear_value($value) {
		if ( !empty($value) && is_array($value) )
			return false;
		return $this->get_option('escape_empty_value') == $value;
	}

	/**
	 * @param $metadatum the metadata
	 * @param $values the categories names
	 *
	 * @return bool|array empty with no category or array with IDs
	 */
	private function insert_hierarchy( $metadatum, $values ) {
		if (empty($values)) {
			return false;
		}

		$Tainacan_Terms = \Tainacan\Repositories\Terms::get_instance();
		$taxonomy = new Entities\Taxonomy( $metadatum->get_metadata_type_options()['taxonomy_id']);

		if ( strpos($values, '>>') === false ) {
			return $values;
		}

		$exploded_values = explode(">>",$values);

		if (empty($exploded_values)) {
			return false;
		}

		if ( is_array($exploded_values) ) {
			$parent = 0;
			foreach ( $exploded_values as $key => $value) {
				$value = trim($value);
				if ($value=='') {
					$this->add_error_log('Malformed term hierarchy for Item ' . $this->get_current_collection_item() . '. Term skipped. Value: ' . $values);
					return false;
				}
				$exists = $Tainacan_Terms->term_exists( $value ,$taxonomy->get_db_identifier(), $parent, true );
				if (false !== $exists && isset($exists->term_id)) {
					$parent = $exists->term_id;
				} else {
					$this->add_log('New term created: ' . $value . ' in tax_id: ' . $taxonomy->get_db_identifier() . '; parent: ' . $parent);
					$term = new Entities\Term();
					$term->set_name( $value );
					$term->set_parent( $parent );
					$term->set_taxonomy( $taxonomy->get_db_identifier() );
					if ( $term->validate() ) {
						$term = $Tainacan_Terms->insert( $term );
						$parent = $term->get_id();
					} else {
						$this->add_error_log('Invalid Term for Item ' . $this->get_current_collection_item() . ' on Metadatum ' . $metadatum->get_name() . '. Term skipped. Value: ' . $values);
						$this->add_error_log( implode(',', $term->get_errors()) );
						return false;
					}

				}
			}
			return $parent !== 0 ? (int)$parent : false;
		} else {
			return false;
		}
	}

	/**
	 * Column label the mapping screen lists for one header cell.
	 *
	 * Special columns are not listed. A compound header is listed under the
	 * parent key the mapping stores (`Name|compound`, plus `|display_*` when
	 * the cell has that suffix), not under the raw `name|compound(...)` text.
	 *
	 * @param string $raw_column Header cell after encoding conversion.
	 * @return array{label: string, children: string|null}|null Null for a special column.
	 */
	private function describe_listed_column( $raw_column ) {
		if ( ! is_string( $raw_column ) || strpos( $raw_column, 'special_' ) === 0 ) {
			return null;
		}

		if ( preg_match( '/.*\|compound\(.*\)/', $raw_column ) ) {
			$data = preg_split( '/[()]+/', $raw_column, -1, PREG_SPLIT_NO_EMPTY );
			return array(
				'label'    => $data[0] . ( isset( $data[2] ) ? $data[2] : '' ),
				'children' => isset( $data[1] ) ? $data[1] : '',
			);
		}

		return array(
			'label'    => $raw_column,
			'children' => null,
		);
	}

	/**
	 * Header labels the mapping screen lists for the current file.
	 *
	 * Null means the file could not be read. An empty list means it was read
	 * and has no regular columns, for example only special_* headers.
	 *
	 * @return string[]|null
	 */
	private function listed_header_names() {
		$raw_columns = $this->raw_source_metadata();
		if ( ! is_array( $raw_columns ) ) {
			return null;
		}

		$names = array();
		foreach ( $raw_columns as $raw_column ) {
			$listed = $this->describe_listed_column( $raw_column );
			if ( is_array( $listed ) ) {
				$names[] = $listed['label'];
			}
		}
		return $names;
	}

	/**
	 * Source header a stored or submitted mapping value points at.
	 *
	 * @param string|array $header Column name, or a compound map whose key is that name.
	 * @return string|null
	 */
	private function mapped_header_name( $header ) {
		if ( is_string( $header ) ) {
			return $header;
		}
		if ( is_array( $header ) && ! empty( $header ) ) {
			return (string) key( $header );
		}
		return null;
	}

	/**
	 * Saved mapping to keep after this file's submission.
	 *
	 * Columns this file lists are taken from the submission, including a
	 * column the user cleared. Columns the screen did not list stay as they
	 * were, unless this submission assigns that same metadatum to a column
	 * it did list. The value returned here is stored only. The import run
	 * keeps using the submission.
	 *
	 * @param int   $collection_id Collection the mapping belongs to.
	 * @param array $submitted     Metadatum id => source header sent for this run.
	 * @return array|null Null when the file cannot be read, so the stored map is left as it is.
	 */
	private function merge_mapping_for_storage( $collection_id, array $submitted ) {
		$listed = $this->listed_header_names();
		if ( ! is_array( $listed ) ) {
			return null;
		}

		$stored = $this->get_mapping( $collection_id );
		if ( ! is_array( $stored ) ) {
			return $submitted;
		}

		$merged = array();

		foreach ( $stored as $metadatum_id => $header ) {
			$name = $this->mapped_header_name( $header );
			if ( null === $name ) {
				continue;
			}
			if ( in_array( $name, $listed, true ) ) {
				continue;
			}
			if ( array_key_exists( $metadatum_id, $submitted ) ) {
				continue;
			}
			$merged[ $metadatum_id ] = $header;
		}

		foreach ( $submitted as $metadatum_id => $header ) {
			$merged[ $metadatum_id ] = $header;
		}

		return $merged;
	}

	/**
	 * @param $collection_id int the collection id
	 * @param $mapping array the headers-metadata mapping
	 */
	public function save_mapping( $collection_id, $mapping ){
		update_post_meta( $collection_id, 'metadata_mapping', $mapping );
	}

	/**
	 * @param $collection_id
	 *
	 * @return array|bool false if has no mapping or associated array with metadata id and header
	 */
	public function get_mapping( $collection_id ){
		$mapping = get_post_meta( $collection_id, 'metadata_mapping', true );
		return $mapping ?: false;
	}

	/**
	 * @inheritdoc
	 *
	 * allow save mapping
	 */
	public function add_collection(array $collection) {
		if (isset($collection['id'])) {

			if (isset($collection['mapping']) && is_array($collection['mapping'])) {

				foreach( $collection['mapping'] as $metadatum_id => $header ){

					if (!is_numeric($metadatum_id)) {
						$metadatum_id_str = (string) $metadatum_id;
						$is_create_collection = strpos( $metadatum_id_str, 'create_metadata' ) === 0;
						$is_create_repository = strpos( $metadatum_id_str, 'create_repository_metadata' ) === 0;

						// Ignore empty/placeholder mapping keys (e.g. "null", "") instead of
						// treating every non-numeric key as a request to create metadata.
						if ( ! $is_create_collection && ! $is_create_repository ) {
							unset( $collection['mapping'][ $metadatum_id ] );
							continue;
						}

						$collection_id = $is_create_repository ? 'default' : $collection['id'];
						$metadatum = $this->create_new_metadata($header, $collection_id);

						if ($metadatum == false) {
							$this->add_error_log( __("Error while creating metadatum, please review the metadatum description.", 'tainacan') );
							$this->abort();
							return false;
						}

						if (is_object($metadatum) && $metadatum instanceof \Tainacan\Entities\Metadatum) {
							$collection['mapping'][$metadatum->get_id()] = $header;
						} elseif ( is_array($metadatum) && sizeof($metadatum) == 2) {
							$parent_header = key($header);
							$collection['mapping'][$metadatum[0]->get_id()] = [$parent_header=>$metadatum[1]];
						}
						unset($collection['mapping'][$metadatum_id]);
					}
				}

				// The run keeps the submitted mapping, so a column the screen did
				// not list is not imported and is not written to the error log.
				// The stored map still remembers that column for a later file.
				// When the file cannot be read, leave the stored map unchanged.
				$mapping_to_store = $this->merge_mapping_for_storage( $collection['id'], $collection['mapping'] );
				if ( is_array( $mapping_to_store ) ) {
					$this->save_mapping( $collection['id'], $mapping_to_store );
				}

				$coll = \Tainacan\Repositories\Collections::get_instance()->fetch($collection['id']);
				if (empty($coll->get_metadata_order())) {
					$metadata_order = array_map(
						function($meta) { return ["enabled"=>true, "id"=>$meta]; },
						array_keys( $collection['mapping'] )
					);
					$coll->set_metadata_order( $metadata_order );
				}

				if ( $coll->validate() ) {
					\Tainacan\Repositories\Collections::get_instance()->update( $coll );
				} else {
					$this->add_error_log( __("Don't save metadata order collection.", 'tainacan') );
				}

			}

			$this->remove_collection($collection['id']);
			$this->collections[] = $collection;
			return true;
		}
	}

	private function get_collections_names() {
		$collections_names = [];
		foreach($this->collections as $col) {
			$collection = \Tainacan\Repositories\Collections::get_instance()->fetch( (int) $col['id'], 'OBJECT' );
			$collections_names[] = $collection->get_name();
		}
		return $collections_names;
	}

	/**
	* Called when the process is finished. returns the final message to the user with a
	* short description of what happened. May contain HTML code and links
	*
	* @return string
	*/
	public function get_output() {
		$imported_file = basename($this->get_tmp_file());
		$current_user = wp_get_current_user();
		$author = $current_user->user_login;

		$message  = __('imported file:', 'tainacan');
		$message .= " <b> $imported_file </b><br/>";
		$message .= __('target collections:', 'tainacan');
		$message .= " <b>" . implode(", ", $this->get_collections_names() ) . "</b><br/>";
		$message .= __('Imported by:', 'tainacan');
		$message .= " <b> $author </b><br/>";

		return $message;
	}

	/**
	 * Deletes previous child attachments of an item while preserving its
	 * thumbnail and attachment-type document.
	 *
	 * @param int    $item_id       Item post ID.
	 * @param mixed  $item_document Current item document value.
	 * @param string $document_type Current item document type.
	 * @return void
	 */
	private function delete_previous_document_imgs( $item_id, $item_document, $document_type = 'attachment' ) {
		$excluded_ids = array();
		$thumbnail_id = (int) get_post_thumbnail_id( $item_id );
		if ( $thumbnail_id > 0 ) {
			$excluded_ids[] = $thumbnail_id;
		}
		if ( 'attachment' === $document_type && is_numeric( $item_document ) && (int) $item_document > 0 ) {
			$excluded_ids[] = (int) $item_document;
		}

		$previous_imgs = array(
			'post_parent'      => $item_id,
			'post_type'        => 'attachment',
			'post_status'      => 'any',
			'posts_per_page'   => -1,
			'no_found_rows'    => true,
			'suppress_filters' => true,
		);
		$posts_query   = new \WP_Query();
		$attachs       = $posts_query->query( $previous_imgs );

		$this->items_repo->disable_logs();
		try {
			foreach ( $attachs as $att ) {
				if ( in_array( (int) $att->ID, $excluded_ids, true ) ) {
					continue;
				}
				$this->add_log( 'Deleting attachment [' . $att->ID . '] ' . $att->post_title );
				wp_delete_attachment( $att->ID, true );
			}
		} finally {
			$this->items_repo->enable_logs();
		}
	}

}
