<?php

namespace Tainacan\Exporter;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

use Tainacan;
use Tainacan\Entities;
use Tainacan\Repositories;

/**
 * @author: MediaLab-UFG(Eduardo Humberto).
 * Term Exporter
 *
 * Class to export files CSV with terms
 *
 */
class Term_Exporter extends Exporter {

    protected $steps = [
        [
            'name' => 'Export Terms',
            'progress_label' => 'Exporting terms',
            'callback' => 'exporting_terms'
        ]
    ];

    public function __construct($attributes = array()){
        parent::__construct($attributes);

        $this->set_default_options([
            'delimiter' => ',',
            'enclosure' => '"'
        ]);
    }

    public function validate_options() {
        if ( $this->get_option('select_taxonomy') == '' ) {
            return __('The source taxonomy is required.', 'tainacan');
        }

        if ( ! \Tainacan\Repositories\Taxonomies::get_instance()->fetch_by_db_identifier( $this->get_option('select_taxonomy') ) ) {
            return __('The selected taxonomy was not found.', 'tainacan');
        }

        return true;
    }

    /**
     * When exporter is finished, gets the final output
     */
    public function get_output( $for_email = false ) {
        $files = $this->get_output_files();

        if ( is_array($files) && isset($files['csvvocabularyexporter.csv'])) {
            $file = $files['csvvocabularyexporter.csv'];
            $taxonomy = \Tainacan\Repositories\Taxonomies::get_instance()->fetch_by_db_identifier( $this->get_option('select_taxonomy') );
            if ( !empty($taxonomy) ) {
                $message = __('target taxonomy:', 'tainacan');
                $message .= " <b>" . $taxonomy->get_name() . "</b><br/>";
            }
            $message .= __( 'Your CSV file is ready! Access it in the link below:', 'tainacan' );
            $message .= '<br/><br/>';
            $message .= $this->get_output_link( $file['url'], $for_email );

            return $message;

        } else {
            $this->add_error_log('Output file not found! Maybe you need to correct the permissions of your upload folder');
        }
    }

    function str_putcsv($item, $delimiter = ',', $enclosure = '"') {
        // Open a memory "file" for read/write...
        $fp = fopen('php://temp', 'r+'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- In-memory stream so fputcsv() can format one row. There is no disk file.

        fputcsv($fp, $item, $delimiter, $enclosure);
        rewind($fp);
        //Getting detailed stats to check filesize:
        $fstats = fstat($fp);
        $data = fread($fp, $fstats['size']); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Read the formatted row back from the in-memory stream.
        fclose($fp); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the in-memory stream used to format one CSV row.
        return rtrim($data, "\n");
    }

    public function output_header() {
        return false;
    }

    public function output_footer() {
        return false;
    }

    public function options_form() {
        ob_start();
        ?>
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

        <div class="field export_term_csv_taxonomies">
            <label class="label" style="position: relative">
                <?php esc_html_e('Source Taxonomy:', 'tainacan'); ?>
                <span class="help-wrapper">
					<a class="help-button">
						<span class="icon is-small">
							<i class="tainacan-icon tainacan-icon-help" ></i>
						</span>
					</a>
					<div class="help-tooltip">
						<div class="help-tooltip-header">
							<h5><?php esc_html_e('Source Taxonomy', 'tainacan'); ?></h5>
						</div>
						<div class="help-tooltip-body">
							<p><?php esc_html_e('Specify the taxonomy you want to export the terms from.', 'tainacan'); ?></p>
						</div>
					</div>
				</span>
            </label>
            <div class="control is-clearfix">
                <div class="select">
                    <select name="select_taxonomy" class="select_taxonomy" required>
                        <option value="" selected><?php esc_html_e('Select a taxonomy', 'tainacan'); ?></option>
                        <?php
                        $Tainacan_Taxonomies  = \Tainacan\Repositories\Taxonomies::get_instance();
                        $taxonomies  = $Tainacan_Taxonomies->fetch( ['nopaging' => true], 'OBJECT' );
                        foreach( $taxonomies as $taxonomy) {
                            ?>
                            <option value="<?php echo esc_attr($taxonomy->get_db_identifier());?>"><?php echo esc_attr($taxonomy->get_name()); ?> </option>
                            <?php
                        }
                        ?>
                    </select>

                </div>

            </div>

        </div>

        <?php
        return ob_get_clean();
    }

    public function process_item($index, $collection_definition) {
        return true;
    }

    public function exporting_terms(){

        if ( $this->get_option('select_taxonomy') == '' ) {
            $this->abort();
            $this->add_error_log('No taxonomy selected');
            return false;
        }

        $id = str_replace('tnc_tax_', '', $this->get_option('select_taxonomy'));
        $tax = new Entities\Taxonomy($id);
        $term_repo = Repositories\Terms::get_instance();

        $this->get_terms_recursively( $term_repo, $tax );
        return true;
    }

    /**
     * @param $term_repo Repositories\Terms the terms repository
     * @param $taxonomy Entities\Taxonomy the taxonomy to fetch the terms
     * @param $parent int the id of term father
     * @param $level int the level to create the csv line
     *
     * @return string
     */
    public function get_terms_recursively( $term_repo, $taxonomy, $parent = 0, $level = 0 ){
        $terms = $term_repo->fetch([ 'parent' => $parent, 'hide_empty' => false ], $taxonomy->get_id());
        if( $terms && sizeof($terms) > 0 ){
            $line = [];

            foreach ( $terms as $term ) {
                $line[] = $term->get_name();
                $line[] = $term->get_description();

               for ($i =0; $i < $level; $i++){
                   array_unshift($line, "" );
               }

                $line_string = $this->str_putcsv($line);
                $this->append_to_file('csvvocabularyexporter.csv', $line_string."\n");

                $this->get_terms_recursively($term_repo, $taxonomy, $term->get_id(), $level + 1);
                $line = array();
            }
        }
    }
}
