<?php

namespace Tainacan;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

class Migrations {

	static function run_migrations() {

		$migrations = get_class_methods('Tainacan\Migrations');

		foreach ($migrations as $migration) {
			$option_name = '_migration_' . $migration;
			if ('run_migrations' == $migration || get_option($option_name)) {
				continue;
			}

			// This copy has to finish before it is marked done. A failed run
			// leaves child collections on their parent, and the next request
			// retries. The copy marker makes that retry reuse what was saved.
			if ( 'copy_inherited_collection_metadata' === $migration ) {
				try {
					call_user_func(array('Tainacan\Migrations', $migration));
					update_option($option_name, 1);
				} catch ( \Throwable $e ) {
					error_log( 'Tainacan: collection hierarchy migration failed and will retry: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				}
				continue;
			}

			update_option($option_name, 1);

			call_user_func(array('Tainacan\Migrations', $migration));

		}

	}


	// Migrations methods below

	static function tainacan_create_bd_process_db() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'tnc_bg_process';
		$charset_collate = $wpdb->get_charset_collate();
		$max_index_length = 191;

		$query = "CREATE TABLE IF NOT EXISTS $table_name (
		  ID bigint(20) unsigned NOT NULL auto_increment,
		  user_id bigint(20) unsigned NOT NULL default '0',
		  priority bigint(20) unsigned NOT NULL default 10,
		  queued_on datetime NOT NULL default '0000-00-00 00:00:00',
		  processed_last datetime NOT NULL default '0000-00-00 00:00:00',
		  data longtext NOT NULL,
		  action text NOT NULL,
		  name text NOT NULL,
		  done boolean not null default 0,
		  progress_label text,
		  progress_value int,
		  status ENUM('waiting','running','paused','cancelled','errored','finished','finished-errors'),
		  output longtext,
		  PRIMARY KEY (ID),
		  KEY user_id (user_id),
		  KEY action (action($max_index_length))
		) $charset_collate;\n";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Static DDL. It only interpolates the table prefix, the charset collation and a fixed index length.
		$wpdb->query($query);

	}

	/**
	 * We had some cases of tainacan upgrades from very old versions that missed some migrations...
	 * This migration make sure the table strucure is updated since the very first version
	 */
	static function assure_bg_process_database() {
		global $wpdb;

		$table_name = $wpdb->prefix . 'tnc_bg_process';

		$column_exists = $wpdb->get_results(  "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '{$wpdb->prefix}tnc_bg_process' AND column_name = 'progress_label'"  );

	    if(empty($column_exists)) {
			$wpdb->query("
	        ALTER TABLE $table_name
	        ADD progress_label text,
	        ADD progress_value int
	        ");
		}

		$column_exists = $wpdb->get_results(  "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '{$wpdb->prefix}tnc_bg_process' AND column_name = 'name'"  );

	    if(empty($column_exists)) {
			$wpdb->query("
	        ALTER TABLE $table_name
	        ADD name text NOT NULL
	        ");
		}


		$column_exists = $wpdb->get_results(  "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '{$wpdb->prefix}tnc_bg_process' AND column_name = 'output'"  );

	    if(empty($column_exists)) {
			$wpdb->query("
	        ALTER TABLE $table_name
	        ADD output longtext
	        ");
		}

		$column_exists = $wpdb->get_results(  "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '{$wpdb->prefix}tnc_bg_process' AND column_name = 'status'"  );

        if(empty($column_exists)) {
            $wpdb->query("
	        ALTER TABLE $table_name
	        ADD status ENUM('waiting','running','paused','cancelled','errored','finished','finished-errors')
	        ");
        }

	}

	static function tainacan_migrate_post_type_field_to_metadatum(){
		global $wpdb;

	    $wpdb->update($wpdb->posts,
	        ['post_type' => 'tainacan-metadatum'],
	        ['post_type' => 'tainacan-field'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_key' => 'default_displayed_metadata'],
	        ['meta_key' => 'default_displayed_fields'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_key' => 'metadata_order'],
	        ['meta_key' => 'fields_order'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_key' => 'metadatum'],
	        ['meta_key' => 'field'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_key' => 'metadata_type'],
	        ['meta_key' => 'field_type'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_key' => 'metadata_type_options'],
	        ['meta_key' => 'field_type_options'],
	        '%s', '%s');

		$wpdb->update($wpdb->postmeta,
	        ['meta_key' => 'metadata_type'],
	        ['meta_key' => 'metadatum_type'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_key' => 'metadata_type_options'],
	        ['meta_key' => 'metadatum_type_options'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_value' => 'Tainacan\Metadata_Types\Core_Description'],
	        ['meta_value' => 'Tainacan\Field_Types\Core_Description'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_value' => 'Tainacan\Metadata_Types\Core_Title'],
	        ['meta_value' => 'Tainacan\Field_Types\Core_Title'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_value' => 'Tainacan\Metadata_Types\Text'],
	        ['meta_value' => 'Tainacan\Field_Types\Text'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_value' => 'Tainacan\Metadata_Types\Textarea'],
	        ['meta_value' => 'Tainacan\Field_Types\Textarea'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_value' => 'Tainacan\Metadata_Types\Date'],
	        ['meta_value' => 'Tainacan\Field_Types\Date'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_value' => 'Tainacan\Metadata_Types\Numeric'],
	        ['meta_value' => 'Tainacan\Field_Types\Numeric'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_value' => 'Tainacan\Metadata_Types\Selectbox'],
	        ['meta_value' => 'Tainacan\Field_Types\Selectbox'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_value' => 'Tainacan\Metadata_Types\Relationship'],
	        ['meta_value' => 'Tainacan\Field_Types\Relationship'],
	        '%s', '%s');


	    $wpdb->update($wpdb->postmeta,
	        ['meta_value' => 'Tainacan\Metadata_Types\Taxonomy'],
	        ['meta_value' => 'Tainacan\Field_Types\Category'],
	        '%s', '%s');


	    $wpdb->update($wpdb->postmeta,
	        ['meta_value' => 'Tainacan\Metadata_Types\Compound'],
	        ['meta_value' => 'Tainacan\Field_Types\Compound'],
	        '%s', '%s');


		$wpdb->update($wpdb->postmeta,
		    ['meta_value' => 'Tainacan\Metadata_Types\Core_Description'],
		    ['meta_value' => 'Tainacan\Metadatum_Types\Core_Description'],
		    '%s', '%s');

		$wpdb->update($wpdb->postmeta,
		    ['meta_value' => 'Tainacan\Metadata_Types\Core_Title'],
		    ['meta_value' => 'Tainacan\Metadatum_Types\Core_Title'],
		    '%s', '%s');

		$wpdb->update($wpdb->postmeta,
		    ['meta_value' => 'Tainacan\Metadata_Types\Text'],
		    ['meta_value' => 'Tainacan\Metadatum_Types\Text'],
		    '%s', '%s');

		$wpdb->update($wpdb->postmeta,
		    ['meta_value' => 'Tainacan\Metadata_Types\Textarea'],
		    ['meta_value' => 'Tainacan\Metadatum_Types\Textarea'],
		    '%s', '%s');

		$wpdb->update($wpdb->postmeta,
		    ['meta_value' => 'Tainacan\Metadata_Types\Date'],
		    ['meta_value' => 'Tainacan\Metadatum_Types\Date'],
		    '%s', '%s');

		$wpdb->update($wpdb->postmeta,
		    ['meta_value' => 'Tainacan\Metadata_Types\Numeric'],
		    ['meta_value' => 'Tainacan\Metadatum_Types\Numeric'],
		    '%s', '%s');

		$wpdb->update($wpdb->postmeta,
		    ['meta_value' => 'Tainacan\Metadata_Types\Selectbox'],
		    ['meta_value' => 'Tainacan\Metadatum_Types\Selectbox'],
		    '%s', '%s');

		$wpdb->update($wpdb->postmeta,
		    ['meta_value' => 'Tainacan\Metadata_Types\Relationship'],
		    ['meta_value' => 'Tainacan\Metadatum_Types\Relationship'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
		    ['meta_value' => 'Tainacan\Metadata_Types\Compound'],
		    ['meta_value' => 'Tainacan\Metadatum_Types\Compound'],
	        '%s', '%s');

		$wpdb->update($wpdb->postmeta,
		    ['meta_value' => 'Tainacan\Metadata_Types\Taxonomy'],
		    ['meta_value' => 'Tainacan\Metadatum_Types\Category'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
		    ['meta_value' => 'Tainacan\Metadata_Types\Taxonomy'],
		    ['meta_value' => 'Tainacan\Metadata_Types\Category'],
		    '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_value' => 'Tainacan\Filter_Types\TaxonomyTaginput'],
	        ['meta_value' => 'Tainacan\Filter_Types\CategoryTaginput'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_value' => 'Tainacan\Filter_Types\TaxonomyCheckbox'],
	        ['meta_value' => 'Tainacan\Filter_Types\CategoryCheckbox'],
	        '%s', '%s');

	    $wpdb->update($wpdb->postmeta,
	        ['meta_value' => 'Tainacan\Filter_Types\TaxonomySelectbox'],
	        ['meta_value' => 'Tainacan\Filter_Types\CategorySelectbox'],
	        '%s', '%s');
	}

	static function update_tainacan_selectbox_to_tainacan_radio_and_tainacan_taginput(){
		global $wpdb;

		// update filter type
		$wpdb->update($wpdb->postmeta,
			['meta_value' => 'Tainacan\Filter_Types\TaxonomyTaginput'],
			['meta_value' => 'Tainacan\Filter_Types\TaxonomySelectbox'],
			'%s', '%s');

		// update input type
		$wpdb->query("UPDATE $wpdb->postmeta SET meta_value = REPLACE(meta_value, 'tainacan-taxonomy-selectbox', 'tainacan-taxonomy-radio')");
	}

	static function update_core_metadata() {
		global $wpdb;
        $collections = \Tainacan\Repositories\Collections::get_instance()->fetch([], 'OBJECT');

        foreach ($collections as $collection) {

            // get title
            $title_meta = $collection->get_core_title_metadatum();

            // delete metadata if exists
            $wpdb->query( $wpdb->prepare("DELETE FROM $wpdb->postmeta WHERE meta_key = %s", $title_meta->get_id() ));
            // create metadata
            $wpdb->query( $wpdb->prepare("INSERT INTO $wpdb->postmeta
                (post_id,meta_key,meta_value)
                SELECT ID, %s, post_title FROM $wpdb->posts WHERE post_type = %s
                ", $title_meta->get_id(), $collection->get_db_identifier() ));

            // get description
            $description_meta = $collection->get_core_description_metadatum();

            // delete metadata if exists
            $wpdb->query( $wpdb->prepare("DELETE FROM $wpdb->postmeta WHERE meta_key = %s", $description_meta->get_id() ));

            // create metadata
            $wpdb->query( $wpdb->prepare("INSERT INTO $wpdb->postmeta
                (post_id,meta_key,meta_value)
                SELECT ID, %s, post_content FROM $wpdb->posts WHERE post_type = %s
                ", $description_meta->get_id(), $collection->get_db_identifier() ));

        }
	}

	static function refresh_rewrite_rules() {
		// needed after we changed the Collections post type rewrite slug

		$option_name = '_migration_refresh_rewrite_rules_items';
		if (!get_option($option_name)) {
			return; // avoid running twice cause there is the same update right below this one
		}

		flush_rewrite_rules(false);
	}

	static function refresh_rewrite_rules_items() {
		// needed after we added the /items rewrite rule
		flush_rewrite_rules(false);
	}

	static function update_filters_definition() {
		global $wpdb;

		$wpdb->query("UPDATE $wpdb->postmeta SET meta_key = 'metadatum_id' WHERE
			meta_key = 'metadatum' AND post_id IN (
				SELECT ID FROM $wpdb->posts WHERE post_type = 'tainacan-filter'
			)");

	}

	static function update_repository_filters_meta() {
		global $wpdb;

		$wpdb->query( "UPDATE $wpdb->postmeta SET meta_value = 'default' WHERE
			post_id IN (
				SELECT ID FROM $wpdb->posts WHERE post_type = 'tainacan-filter'
			) AND meta_key = 'collection_id' AND meta_value = 'filter_in_repository'"
		);

	}

	static function update_relationship_metadata_search_option() {
		global $wpdb;

		$ids = $wpdb->get_col( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = 'metadata_type' AND meta_value = 'Tainacan\\\\Metadata_Types\\\\Relationship'" );

		foreach ($ids as $id) {
			$meta = get_post_meta($id, 'metadata_type_options', true);
			if ( is_array($meta) && isset($meta['search']) && is_array($meta['search']) && isset($meta['search'][0]) && is_numeric($meta['search'][0]) ) {
				$meta['search'] = $meta['search'][0];
				update_post_meta($id, 'metadata_type_options', $meta);
			}
		}

	}

	static function replace_custom_interval_filters() {
		$tainacan_filters = \Tainacan\Repositories\Filters::get_instance();
		$filters = $tainacan_filters->fetch([
			'nopaging' => true,
			'filter_type' => 'Tainacan\Filter_Types\Custom_Interval',
			'post_status' => 'any'
		], 'OBJECT');

		foreach ($filters as $filter) {
			$meta = $filter->get_metadatum();
			#echo 'found filter:' . $filter->get_name(). "<br>";
			if ($meta instanceof \Tainacan\Entities\Metadatum) {
				$type = $meta->get_metadata_type();
				#echo 'found meta:' . $meta->get_name(). "<br>";
				#echo 'found meta:' . $meta->get_metadata_type(). "<br>";

				$newtype = false;
				if ( $type == 'Tainacan\Metadata_Types\Date' ) {
					$newtype = 'Tainacan\Filter_Types\Date_Interval';
				} elseif ( $type == 'Tainacan\Metadata_Types\Numeric' ) {
					$newtype = 'Tainacan\Filter_Types\Numeric_Interval';
				}

				#echo 'New type:' . $newtype. "<br>";

				if ($newtype) {
					$filter->set_filter_type($newtype);
					if ($filter->validate()) {
						#echo "INSERT\n\n";
						$tainacan_filters->insert($filter);
					}

				}

			}




		}

	}

	static function update_repository_rename_document_index_meta_key() {
		global $wpdb;
		$wpdb->query( "UPDATE $wpdb->postmeta SET meta_key = 'document_content_index' WHERE meta_key = '_document_content_index'");
	}

	static function refresh_rewrite_rules_attachment_pages() {
		// needed after we added the /tainacan_attachments url
		flush_rewrite_rules(false);
	}

	static function init_new_default_roles_and_migrate_users() {
		remove_role('tainacan-administrator');
		remove_role('tainacan-editor');
		remove_role('tainacan-author');

		\tainacan_roles()->init_default_roles();

		$q = new \WP_User_Query([
			'role' => 'tainacan-contributor'
		]);

		$contribs = $q->get_results();

		foreach ( $contribs as $contrib ) {
			$contrib->set_role('tainacan-author');
		}

		remove_role('tainacan-contributor');

	}

	static function create_control_metadata() {
		$items_repository = \Tainacan\Repositories\Items::get_instance();
		$collection_repository = \Tainacan\Repositories\Collections::get_instance();
		$metadata_repository = \Tainacan\Repositories\Metadata::get_instance();
		$collections = $collection_repository->fetch(['posts_per_page' => -1], 'OBJECT');
		$helper = \Tainacan\Metadata_Types\Control::get_helper();

		foreach ($collections as $collection) {
			$collection_id = $collection->get_id();
			$metadata_repository->register_control_metadata( $collection );
			$per_page = 50; $page = 1;
			$args = [
				'posts_per_page'=> $per_page,
				'paged' => $page,
				'post_status' => get_post_stati()
			];
			$collection_items = $items_repository->fetch($args, $collection_id, 'WP_Query');
			$total = $collection_items->found_posts;
			$last_page = ceil($total/$per_page);
			while ($page++ <= $last_page) {
				if ($collection_items->have_posts()) {
					while ( $collection_items->have_posts() ) {
						$collection_items->the_post();
						$item = new \Tainacan\Entities\Item($collection_items->post);
						if ( $item instanceof \Tainacan\Entities\Item) {
							$helper->update_control_metadatum($item);
						}
					}
				}
				$args['paged'] = $page;
				$collection_items = $items_repository->fetch($args, $collection_id, 'WP_Query');
			}
		}
	}

	static function insert_meta_default_metadata_section() {
		global $wpdb;
		// create metadata
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO $wpdb->postmeta (post_id,meta_key,meta_value)
				SELECT ID,'metadata_section_id', %s FROM $wpdb->posts 
				WHERE post_type = %s AND ID NOT IN (
					SELECT post_id FROM $wpdb->postmeta WHERE meta_key = %s
				)"
				,\Tainacan\Entities\Metadata_Section::$default_section_slug
				,\Tainacan\Entities\Metadatum::$post_type
				,\Tainacan\Entities\Metadata_Section::$default_section_slug
			)
		);
	}

	static function update_default_collections_orderby() {
		global $wpdb;
		// update default order by "creation_date" to "date"
		$wpdb->query(
			"UPDATE $wpdb->postmeta SET meta_value = 'date'
			WHERE meta_key='default_orderby'
				AND meta_value='creation_date'
				AND post_id IN (SELECT ID from $wpdb->posts WHERE post_type='tainacan-collection')
			"
		);
	}

	static function update_plugin_url_metadata_type_slug_to_core() {
		global $wpdb;
		// Brings plugin metadata type url to core
		$wpdb->update($wpdb->postmeta,
	        	['meta_value' => 'Tainacan\Metadata_Types\URL'],
	        	['meta_value' => 'TAINACAN_URL_Plugin_Metadata_Type'],
	        	'%s', '%s'
		);

		if ( function_exists('deactivate_plugins') )
			\deactivate_plugins( 'tainacan-url-metadata-type/tainacan-metadata-type-url.php' );
	}

	static function alter_table_tnc_bg_process_add_uuid_refactor() {
		global $wpdb;
		// update default order by "creation_date" to "date"
		$table_name = $wpdb->prefix . 'tnc_bg_process';
		$database_name = DB_NAME;
		$column_exists = $wpdb->get_results(  "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '$table_name' AND column_name = 'bg_uuid' AND table_schema = '$database_name'"  );

	    if(empty($column_exists)) {
			$wpdb->query("
	        ALTER TABLE $table_name
	        ADD bg_uuid text NULL
	        ");
		}
	}

	/**
	 * Creates the custom wp_tainacan_logs table that replaces the wp_posts/wp_postmeta
	 * approach previously used to store Tainacan activity logs.
	 *
	 * Each column corresponds to a field in the Log entity map:
	 *   - title, date, description, slug, user_id  → formerly wp_posts columns
	 *   - item_id … action, _user_edit_lastr        → formerly wp_postmeta rows
	 */
	static function tainacan_create_logs_table() {
		global $wpdb;

		$table_name      = $wpdb->prefix . 'tainacan_logs';
		$charset_collate = $wpdb->get_charset_collate();

		$query = "CREATE TABLE IF NOT EXISTS $table_name (
			ID bigint(20) unsigned NOT NULL auto_increment,
			title text NOT NULL,
			date datetime NOT NULL default '0000-00-00 00:00:00',
			description longtext,
			slug varchar(200) default NULL,
			user_id bigint(20) unsigned NOT NULL default '0',
			item_id bigint(20) unsigned NOT NULL default '0',
			collection_id varchar(64) default NULL,
			object_id varchar(64) default NULL,
			object_type varchar(255) default NULL,
			old_value longtext,
			new_value longtext,
			action varchar(100) default NULL,
			user_edit_lastr bigint(20) unsigned NOT NULL default '0',
			`_wp_posts_log_migration_ref` bigint(20) DEFAULT NULL,
			PRIMARY KEY (ID),
			KEY user_id (user_id),
			KEY collection_id (collection_id),
			KEY item_id (item_id),
			KEY object_type (object_type),
			KEY action (action),
			KEY `wp_tainacan_logs__wp_posts_log_migration_ref_IDX` (`_wp_posts_log_migration_ref`) USING BTREE
		) $charset_collate;\n";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Static DDL. It only interpolates the table prefix and the charset collation.
		$wpdb->query( $query );
	}

	/**
		* Adds retry tracking columns and a status index to the background
		* process table.
		*
		* The retry mechanism (see Background_Process::maybe_handle()) relies on
		* the `retry_count` and `max_retries` columns, and the watchdog uses the
		* `status` column to detect stale processes. This migration ensures both
		* columns and the index exist for installations created before the retry
		* feature was introduced.
		*
		* @since 1.2.1
		*/
	static function alter_table_tnc_bg_process_add_retry_columns() {
		global $wpdb;

		$table_name    = $wpdb->prefix . 'tnc_bg_process';
		$database_name = DB_NAME;

		// Add retry_count column if it does not exist.
		$column_exists = $wpdb->get_results(
			"SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '$table_name' AND column_name = 'retry_count' AND table_schema = '$database_name'"
		);

		if ( empty( $column_exists ) ) {
			$wpdb->query(
				"ALTER TABLE $table_name ADD retry_count int unsigned NOT NULL default 0"
			);
		}

		// Add max_retries column if it does not exist.
		$column_exists = $wpdb->get_results(
			"SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name = '$table_name' AND column_name = 'max_retries' AND table_schema = '$database_name'"
		);

		if ( empty( $column_exists ) ) {
			$wpdb->query(
				"ALTER TABLE $table_name ADD max_retries int unsigned NOT NULL default 3"
			);
		}

		// Add an index on the status column to speed up watchdog queries.
		$index_exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT INDEX_NAME FROM INFORMATION_SCHEMA.STATISTICS WHERE table_schema = %s AND table_name = %s AND index_name = 'status'",
				$database_name,
				$table_name
			)
		);

		if ( empty( $index_exists ) ) {
			$wpdb->query(
				"ALTER TABLE $table_name ADD INDEX status (status)"
			);
		}
	}

	/**
	 * Queues the legacy logs migration (wp_posts -> tainacan_logs) in background.
	 *
	 * Logs are now always read from the tainacan_logs table, so sites that were
	 * using the legacy repository would see an empty activity history until the
	 * migration runs. When there are legacy logs pending, this queues the
	 * "Legacy logs migration" Management Tool, without purging the wp_posts records.
	 *
	 * Must stay declared after tainacan_create_logs_table(), since migrations run
	 * in declaration order. It runs only once: if queuing fails, the migration can
	 * still be run from the Management Tools screen or with `wp tainacan logs migrate`.
	 *
	 * @since 1.5.0
	 */
	static function tainacan_queue_legacy_logs_migration() {
		try {
			$migration = new \Tainacan\Helpers\Logs_Wp_Posts_Migration();
			if ( $migration->count_pending() <= 0 ) {
				return;
			}

			$process = \Tainacan\GenericProcess\Management_Tools_Process::queue( 'logs_migration', [ 'purge' => false ] );
			if ( is_wp_error( $process ) ) {
				error_log( 'Tainacan: unable to queue the legacy logs migration: ' . $process->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
		} catch ( \Throwable $e ) {
			error_log( 'Tainacan: unable to queue the legacy logs migration: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}

	/**
	 * Drops public routes for filters and metadata sections.
	 *
	 * These post types are configuration records, like metadata. They no longer
	 * have a public archive or public singles. Existing sites keep the old
	 * rewrite rules until they are flushed.
	 */
	static function remove_public_routes_for_filters_and_metadata_sections() {
		flush_rewrite_rules( false );
	}

	/**
	 * Copies inherited collection metadata, sections and filters onto the child.
	 *
	 * Collections that still have a parent from the hierarchy removed in 0.18
	 * kept showing that parent's fields. This gives the child its own copies
	 * and moves existing item values onto them before the parent link is cleared.
	 *
	 * @since 1.6.0
	 */
	static function copy_inherited_collection_metadata() {
		\Tainacan\Migrations\Collection_Hierarchy_Migration::run();
	}
}
