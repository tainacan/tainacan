# Migrations

***

* Full name: `\Tainacan\Migrations`

## Methods

### run_migrations

```php
public static run_migrations(): mixed
```

* This method is **static**.
***

### tainacan_create_bd_process_db

```php
public static tainacan_create_bd_process_db(): mixed
```

* This method is **static**.
***

### assure_bg_process_database

We had some cases of tainacan upgrades from very old versions that missed some migrations...
This migration make sure the table strucure is updated since the very first version

```php
public static assure_bg_process_database(): mixed
```

* This method is **static**.
***

### tainacan_migrate_post_type_field_to_metadatum

```php
public static tainacan_migrate_post_type_field_to_metadatum(): mixed
```

* This method is **static**.
***

### update_tainacan_selectbox_to_tainacan_radio_and_tainacan_taginput

```php
public static update_tainacan_selectbox_to_tainacan_radio_and_tainacan_taginput(): mixed
```

* This method is **static**.
***

### update_core_metadata

```php
public static update_core_metadata(): mixed
```

* This method is **static**.
***

### refresh_rewrite_rules

```php
public static refresh_rewrite_rules(): mixed
```

* This method is **static**.
***

### refresh_rewrite_rules_items

```php
public static refresh_rewrite_rules_items(): mixed
```

* This method is **static**.
***

### update_filters_definition

```php
public static update_filters_definition(): mixed
```

* This method is **static**.
***

### update_repository_filters_meta

```php
public static update_repository_filters_meta(): mixed
```

* This method is **static**.
***

### update_relationship_metadata_search_option

```php
public static update_relationship_metadata_search_option(): mixed
```

* This method is **static**.
***

### replace_custom_interval_filters

```php
public static replace_custom_interval_filters(): mixed
```

* This method is **static**.
***

### update_repository_rename_document_index_meta_key

```php
public static update_repository_rename_document_index_meta_key(): mixed
```

* This method is **static**.
***

### refresh_rewrite_rules_attachment_pages

```php
public static refresh_rewrite_rules_attachment_pages(): mixed
```

* This method is **static**.
***

### init_new_default_roles_and_migrate_users

```php
public static init_new_default_roles_and_migrate_users(): mixed
```

* This method is **static**.
***

### create_control_metadata

```php
public static create_control_metadata(): mixed
```

* This method is **static**.
***

### insert_meta_default_metadata_section

```php
public static insert_meta_default_metadata_section(): mixed
```

* This method is **static**.
***

### update_default_collections_orderby

```php
public static update_default_collections_orderby(): mixed
```

* This method is **static**.
***

### update_plugin_url_metadata_type_slug_to_core

```php
public static update_plugin_url_metadata_type_slug_to_core(): mixed
```

* This method is **static**.
***

### alter_table_tnc_bg_process_add_uuid_refactor

```php
public static alter_table_tnc_bg_process_add_uuid_refactor(): mixed
```

* This method is **static**.
***

### tainacan_create_logs_table

Creates the custom wp_tainacan_logs table that replaces the wp_posts/wp_postmeta
approach previously used to store Tainacan activity logs.

```php
public static tainacan_create_logs_table(): mixed
```

Each column corresponds to a field in the Log entity map:
- title, date, description, slug, user_id  → formerly wp_posts columns
- item_id … action, _user_edit_lastr        → formerly wp_postmeta rows

* This method is **static**.
***

### alter_table_tnc_bg_process_add_retry_columns

Adds retry tracking columns and a status index to the background
process table.

```php
public static alter_table_tnc_bg_process_add_retry_columns(): mixed
```

The retry mechanism (see Background_Process::maybe_handle()) relies on
the `retry_count` and `max_retries` columns, and the watchdog uses the
`status` column to detect stale processes. This migration ensures both
columns and the index exist for installations created before the retry
feature was introduced.

* This method is **static**.
***

### tainacan_queue_legacy_logs_migration

Queues the legacy logs migration (wp_posts -> tainacan_logs) in background.

```php
public static tainacan_queue_legacy_logs_migration(): mixed
```

Logs are now always read from the tainacan_logs table, so sites that were
using the legacy repository would see an empty activity history until the
migration runs. When there are legacy logs pending, this queues the
"Legacy logs migration" Management Tool, without purging the wp_posts records.

Must stay declared after tainacan_create_logs_table(), since migrations run
in declaration order. It runs only once: if queuing fails, the migration can
still be run from the Management Tools screen or with `wp tainacan logs migrate`.

* This method is **static**.
***

### remove_public_routes_for_filters_and_metadata_sections

Drops public routes for filters and metadata sections.

```php
public static remove_public_routes_for_filters_and_metadata_sections(): mixed
```

These post types are configuration records, like metadata. They no longer
have a public archive or public singles. Existing sites keep the old
rewrite rules until they are flushed.

* This method is **static**.
***

### add_nosniff_header_to_items_uploads_htaccess

Rewrites the uploads .htaccess rules on existing sites.

```php
public static add_nosniff_header_to_items_uploads_htaccess(): mixed
```

Private_Files::add_htaccess_rules() runs on plugin activation, which an
update does not trigger. Running it here adds the
X-Content-Type-Options: nosniff header for item files on sites that
were already active.

* This method is **static**.
***

### store_search_match_mode_for_existing_sites

Keep any-word matching when that old setting was turned on.

```php
public static store_search_match_mode_for_existing_sites(): mixed
```

The new option wins when it is already set. A site that never stored
a matching mode uses the new default, all words.

* This method is **static**.
***
