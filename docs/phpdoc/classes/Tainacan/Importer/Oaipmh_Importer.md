# Oaipmh_Importer

Imports the records of an OAI-PMH 2.0 data provider (`oai_dc` format) as items of ONE
collection chosen by the user, through the standard importer flow: the user picks the
destination collection and maps the Dublin Core elements to its metadata (manual collection
and manual mapping, as in the CSV importer). The background job never creates collections.

Two sources are possible, chosen on the options form:

 - "One set": a single `ListRecords` harvest restricted to the set spec typed by the user
   (or taken from a pasted URL that has `set=`). `ListSets` is never called in this mode.
 - "Whole repository": a single `ListRecords` harvest with no `set` argument. Every setSpec
   of a record header becomes a term of one flat "OAI-PMH sets" taxonomy, through a multiple
   taxonomy metadatum created in the destination collection. The human names of the sets only
   exist in `ListSets`, which is walked first, one page per iteration, solely to fill a
   spec => name map.

Each iteration of the "Import Items" step fetches ONE `ListRecords` page and inserts its records.
`total_items` of the collection counts pages and grows while the provider returns resumption
tokens. When the token ends, or a page fails for good, the collection stops.

***

* Full name: `\Tainacan\Importer\Oaipmh_Importer`
* Parent class: [`\Tainacan\Importer\Importer`](./Importer)

## Class Diagram

```mermaid
classDiagram
    direction TB
    class Oaipmh_Importer {
        -metadata_cache : Metadatum
        -current_record_identifier : string
        -current_item_id : int
        +__construct(attributes)
        +set_url(url)
        +validate_options()
        +get_source_metadata()
        +add_collection(collection)
        +save_mapping(collection_id, mapping)
        +get_mapping(collection_id)
        +options_form()
        +read_set_names()
        #finish_set_names()
        #prepare_sets_metadatum()
        +process_collections()
        +process_item(index, collection_definition)
        +insert(records, collection_index)
        -insert_record(identifier, processed_item, collection_index)
        +remember_created_item(item)
        +after_inserted_item(inserted_item, collection_index)
        #values_for_mapping(record, mapping)
        #set_names_of(set_specs)
        #fit_term_name(name)
        #get_identifiers_inserted_by_this_run(collection_id, identifiers)
        #ensure_total_pages(minimum_pages, estimated_pages, is_final)
        #parse_record(record)
        #collect_dc_elements(metadata, elements)
        #get_mapped_metadatum(metadatum_id)
        #describe_source_field(source_field)
        #is_repository_mode()
        #get_set_spec()
        #fetch_oai(params)
        #get_max_response_size()
        #parse_retry_after(header)
        #schedule_flow_control_wait(seconds, code)
        #register_failed_attempt(can_retry)
        #reset_attempts()
        #wait_for_provider()
        #parse_xml(body)
    }
    class Importer {
        -id : identifier
        #tmp_file : string
        #tmp_file_id : int
        #collections : array
        -options : array
        #default_options : array
        -accepts : mixed
        #steps : array
        -transients : array
        -current_step : mixed
        -in_step_count : mixed
        -current_collection : mixed
        -current_collection_item : mixed
        -url : mixed
        -log : mixed
        -error_log : mixed
        -abort : bool
        -array_attributes : array
        +__construct(attributes)
        +_to_Array(short)
        +get_id()
        +set_url(url)
        +get_url()
        +get_current_step()
        +set_current_step(value)
        +get_in_step_count()
        +set_in_step_count(value)
        +get_current_collection()
        +set_current_collection(value)
        +get_current_collection_item()
        +set_current_collection_item(value)
        +get_tmp_file()
        +set_tmp_file(filepath)
        -resolve_allowed_tmp_file(filepath)
        +get_tmp_file_id()
        +set_tmp_file_id(id)
        +get_collections()
        +set_collections(value)
        +get_options()
        +set_options(options)
        #set_default_options(options)
        +set_steps(steps)
        +get_steps()
        -get_transients()
        -set_transients(data)
        +get_log()
        +get_error_log()
        +add_file(file)
        +delete_source_file()
        +add_log(message)
        +add_error_log(message)
        +add_collection(collection)
        +remove_collection(col_id)
        -upload_file(file_array)
        +fetch_from_remote(url)
        +get_option(key)
        +add_import_method(method)
        +remove_import_method(method)
        +add_transient(key, data)
        +delete_transient(key)
        +get_transient(key)
        +is_finished()
        #cancel_abort()
        #abort()
        +get_abort()
        +get_progress_label()
        +get_progress_value()
        #set_current_step_total(value)
        #set_step_total(step, value)
        +get_source_metadata()
        +get_source_number_of_items()
        +options_form()
        +get_output()
        +process_collections()
        #next_item()
        #next_collection()
        #next_step()
        +insert(processed_item, collection_index)
        +after_inserted_item(insertedItem, collection_index)
        +run()
        +create_new_metadata(metadata_description, collection_id, parent_id)
    }
    Importer <|-- Oaipmh_Importer
```

## Constants

| Constant                  | Visibility | Type | Value                                                                                                                                                                                                                   |
|---------------------------|------------|------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `OAI_DC_NAMESPACE`        | public     |      | 'http://www.openarchives.org/OAI/2.0/oai_dc/'                                                                                                                                                                           |
| `DC_NAMESPACE`            | public     |      | 'http://purl.org/dc/elements/1.1/'                                                                                                                                                                                      |
| `METADATA_PREFIX`         | public     |      | 'oai_dc'                                                                                                                                                                                                                |
| `IDENTIFIER_FIELD`        | public     |      | 'oai:identifier'                                                                                                                                                                                                        |
| `SETS_FIELD`              | public     |      | 'oai:setSpec'                                                                                                                                                                                                           |
| `ITEM_IDENTIFIER_META`    | public     |      | '_tainacan_oaipmh_identifier'                                                                                                                                                                                           |
| `ITEM_RUN_META`           | public     |      | '_tainacan_oaipmh_run'                                                                                                                                                                                                  |
| `COLLECTION_SETS_META`    | public     |      | '_tainacan_oaipmh_sets_metadatum'                                                                                                                                                                                       |
| `MAX_PAGE_ATTEMPTS`       | public     |      | 3                                                                                                                                                                                                                       |
| `MAX_PAGE_WAITS`          | public     |      | 20                                                                                                                                                                                                                      |
| `MAX_SET_PAGES`           | public     |      | 200                                                                                                                                                                                                                     |
| `MAX_TERM_NAME_LENGTH`    | public     |      | 200                                                                                                                                                                                                                     |
| `MAX_RETRY_AFTER`         | public     |      | 3600                                                                                                                                                                                                                    |
| `MAX_SLEEP_PER_ITERATION` | public     |      | 5                                                                                                                                                                                                                       |
| `DC_ELEMENTS`             | public     |      | ['dc:title', 'dc:creator', 'dc:subject', 'dc:description', 'dc:publisher', 'dc:contributor', 'dc:date', 'dc:type', 'dc:format', 'dc:identifier', 'dc:source', 'dc:language', 'dc:relation', 'dc:coverage', 'dc:rights'] |

## Properties

### metadata_cache

Metadatum entities of the mapping, cached while one page is inserted.

```php
private array<int,\Tainacan\Entities\Metadatum|false> $metadata_cache
```

***

### current_record_identifier

OAI identifier of the record being inserted, read by after_inserted_item().

```php
private string $current_record_identifier
```

***

### current_item_id

Id of the item created for the record being inserted, set by remember_created_item().

```php
private int $current_item_id
```

***

## Methods

### __construct

```php
public __construct(mixed $attributes = array()): mixed
```

**Parameters:**

| Parameter     | Type      | Description |
|---------------|-----------|-------------|
| `$attributes` | **mixed** |             |

***

### set_url

Stores the OAI-PMH base URL.

```php
public set_url(string $url): bool
```

Only scheme, host, port and path are kept: userinfo, query string and fragment are dropped,
so the verbs built by this class are always sent (a fragment would otherwise swallow them).
A `set` argument found in the query string is kept as the set spec to use when the options
form leaves it empty.

The URL typed by the user is used as is; it is never replaced by the `baseURL` advertised
by `Identify`, which may point to another host.

**Parameters:**

| Parameter | Type       | Description |
|-----------|------------|-------------|
| `$url`    | **string** |             |

***

### validate_options

Checks the source before the process is queued. Called by the `source_info` and `run`
endpoints, which refuse the request with the returned sentence.

```php
public validate_options(): true|string
```

**Return Value:**

True, or the message for the user.

***

### get_source_metadata

The fifteen Dublin Core elements plus the OAI header identifier, offered on the mapping screen.

```php
public get_source_metadata(): string[]
```

***

### add_collection

Stores the destination collection and its mapping. There is only one: a collection informed
later replaces the previous one, since both would share the same harvest.

```php
public add_collection(array $collection): bool
```

Mapping keys that ask for a new metadatum (`create_metadata*`, `create_repository_metadata*`)
create one named after the Dublin Core element. New metadata are multiple, since OAI records
repeat elements (subjects, dates, identifiers...). `total_items` counts `ListRecords` pages:
it starts at 1 and grows while the provider returns resumption tokens.

**Parameters:**

| Parameter     | Type      | Description |
|---------------|-----------|-------------|
| `$collection` | **array** |             |

***

### save_mapping

```php
public save_mapping(int $collection_id, array $mapping): mixed
```

**Parameters:**

| Parameter        | Type      | Description                  |
|------------------|-----------|------------------------------|
| `$collection_id` | **int**   |                              |
| `$mapping`       | **array** | metadatum ID => source field |

***

### get_mapping

```php
public get_mapping(int $collection_id): array|false
```

**Parameters:**

| Parameter        | Type    | Description |
|------------------|---------|-------------|
| `$collection_id` | **int** |             |

***

### options_form

Renders the options form: the source of the records and the set spec.

```php
public options_form(): string
```

***

### read_set_names

Walks `ListSets`, one page per iteration, to fill the spec => name map used for the set
terms. Only runs when importing the whole repository; it never creates collections.

```php
public read_set_names(): int|false
```

Failing to read the names is not fatal: the raw specs are used instead. The same happens to
the sets that were not reached when the provider never ends the list.

**Return Value:**

A positive number while there are pages left, false when done.

***

### finish_set_names

Ends the set names step: sets that share a name get their spec appended, so two different
sets never collapse into the same term. Names too long for a term are shortened when used,
by fit_term_name().

```php
protected finish_set_names(): false
```

***

### prepare_sets_metadatum

Creates (or reuses) the flat "OAI-PMH sets" taxonomy and its multiple metadatum in the
destination collection, and maps it to the internal sets field.

```php
protected prepare_sets_metadatum(): mixed
```

***

### process_collections

Fetches ONE `ListRecords` page and inserts its records.

```php
public process_collections(): int|false
```

The page index (current collection item) only advances after a page was read. A page that
must wait (Retry-After) or be retried keeps its index; a page that fails for good, an OAI
error, or the end of the resumption tokens stops the collection.

***

### process_item

Fetches and parses one `ListRecords` page.

```php
public process_item(int $index, array $collection_definition): array
```

**Parameters:**

| Parameter                | Type      | Description                     |
|--------------------------|-----------|---------------------------------|
| `$index`                 | **int**   | Page index (0 = first page).    |
| `$collection_definition` | **array** | Entry of the collections queue. |

**Return Value:**

{
    @type string $status          'ok', 'retry' (same page again later) or 'stop' (end of the collection).
    @type array  $records         Parsed records ('ok').
    @type bool   $has_more        Whether a resumption token was returned ('ok').
    @type int    $estimated_pages Pages announced through completeListSize, or 0 ('ok').
}

***

### insert

Inserts the records of one page through the standard insert(), so every item is published
only after its metadata are saved and after_inserted_item() runs.

```php
public insert(array $records, int $collection_index): \Tainacan\Entities\Item|false
```

Records already inserted by this import run (a page processed again after a retry) are skipped.
A record that cannot be saved is logged and the page goes on.

**Parameters:**

| Parameter           | Type      | Description                     |
|---------------------|-----------|---------------------------------|
| `$records`          | **array** | Parsed records of the page.     |
| `$collection_index` | **int**   | Index in the collections queue. |

**Return Value:**

The last inserted item.

***

### insert_record

Inserts one record. Saving a value may throw (Terms::insert() does, when WordPress refuses a
term). If that reached the background process, the whole page would be tried again, the same
record would fail again and the next pages would never be read.

```php
private insert_record(string $identifier, array $processed_item, int $collection_index): \Tainacan\Entities\Item|false
```

**Parameters:**

| Parameter           | Type       | Description                     |
|---------------------|------------|---------------------------------|
| `$identifier`       | **string** | OAI identifier of the record.   |
| `$processed_item`   | **array**  | Source field => value.          |
| `$collection_index` | **int**    | Index in the collections queue. |

***

### remember_created_item

`tainacan-insert-tainacan-item` callback: keeps the id of the first item saved for the record.

```php
public remember_created_item(mixed $item): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$item`   | **mixed** |             |

***

### after_inserted_item

Stores the OAI identifier and the import run on the item, once it is published.

```php
public after_inserted_item(\Tainacan\Entities\Item $inserted_item, int $collection_index): mixed
```

**Parameters:**

| Parameter           | Type                        | Description |
|---------------------|-----------------------------|-------------|
| `$inserted_item`    | **\Tainacan\Entities\Item** |             |
| `$collection_index` | **int**                     |             |

***

### values_for_mapping

Builds the source field => value array that the standard insert() expects.

```php
protected values_for_mapping(array $record, array $mapping): array
```

Every repeated element is kept: a multiple metadatum receives the whole list. A single-valued
metadatum receives the first value, except the core description, which keeps every
paragraph; dropped values are reported in the log.

**Parameters:**

| Parameter  | Type      | Description                   |
|------------|-----------|-------------------------------|
| `$record`  | **array** | Output of parse_record().     |
| `$mapping` | **array** | metadatum ID => source field. |

***

### set_names_of

Term names for the setSpecs of a record (whole repository mode).

```php
protected set_names_of(string[] $set_specs): string[]
```

**Parameters:**

| Parameter    | Type         | Description |
|--------------|--------------|-------------|
| `$set_specs` | **string[]** |             |

***

### fit_term_name

Shortens a name that WordPress would refuse as a term. The end is replaced by a hash of the
whole name, so the same name always gives the same term and two long names never share one.

```php
protected fit_term_name(string $name): string
```

**Parameters:**

| Parameter | Type       | Description |
|-----------|------------|-------------|
| `$name`   | **string** |             |

***

### get_identifiers_inserted_by_this_run

Which of the given OAI identifiers were already inserted in the collection by this import run.

```php
protected get_identifiers_inserted_by_this_run(int $collection_id, string[] $identifiers): array<string,true>
```

**Parameters:**

| Parameter        | Type         | Description |
|------------------|--------------|-------------|
| `$collection_id` | **int**      |             |
| `$identifiers`   | **string[]** |             |

***

### ensure_total_pages

Raises (or, at the end, fixes) the number of pages of the current collection, for the progress bar.

```php
protected ensure_total_pages(int $minimum_pages, int $estimated_pages = 0, bool $is_final = false): mixed
```

**Parameters:**

| Parameter          | Type     | Description                                 |
|--------------------|----------|---------------------------------------------|
| `$minimum_pages`   | **int**  | Pages known to exist.                       |
| `$estimated_pages` | **int**  | Pages announced by the provider, or 0.      |
| `$is_final`        | **bool** | Whether $minimum_pages is the final number. |

***

### parse_record

Converts one `<record>` element into an array.

```php
protected parse_record(\SimpleXMLElement $record): array|null
```

Deleted records (`<header status="deleted">`) and records without metadata are skipped.
Dublin Core elements are keyed as `dc:<element>` (attributes such as xml:lang are ignored)
and always hold the list of their values, in the order of the record.

**Parameters:**

| Parameter | Type                  | Description |
|-----------|-----------------------|-------------|
| `$record` | **\SimpleXMLElement** |             |

**Return Value:**

['identifier' => string, 'sets' => string[], 'metadata' => array<string, string[]>]

***

### collect_dc_elements

Appends non-empty element values to $metadata, keyed as `dc:<element>`.

```php
protected collect_dc_elements(array& $metadata, \SimpleXMLElement $elements): mixed
```

**Parameters:**

| Parameter   | Type                  | Description                 |
|-------------|-----------------------|-----------------------------|
| `$metadata` | **array**             | Accumulator (by reference). |
| `$elements` | **\SimpleXMLElement** |                             |

***

### get_mapped_metadatum

Fetches a metadatum of the mapping once per page.

```php
protected get_mapped_metadatum(int $metadatum_id): \Tainacan\Entities\Metadatum|false
```

**Parameters:**

| Parameter       | Type    | Description |
|-----------------|---------|-------------|
| `$metadatum_id` | **int** |             |

***

### describe_source_field

Description passed to create_new_metadata() for a source field: the Dublin Core label,
a text type, and multiple values.

```php
protected describe_source_field(string $source_field): string
```

**Parameters:**

| Parameter       | Type       | Description |
|-----------------|------------|-------------|
| `$source_field` | **string** |             |

***

### is_repository_mode

```php
protected is_repository_mode(): bool
```

***

### get_set_spec

The set spec typed on the form (a pasted URL with `set=` is accepted), or the `set` argument
of the URL informed as source.

```php
protected get_set_spec(): string
```

***

### fetch_oai

Requests one OAI-PMH verb and parses the answer.

```php
protected fetch_oai(array $params): array
```

**Parameters:**

| Parameter | Type      | Description                                                   |
|-----------|-----------|---------------------------------------------------------------|
| `$params` | **array** | Query arguments (verb, metadataPrefix, set, resumptionToken). |

**Return Value:**

{
    @type string            $status  'ok' (with xml), 'wait' (flow control, waiting scheduled),
                                     'failed' (may be retried) or 'fatal' (retrying cannot help).
    @type \SimpleXMLElement $xml
    @type string            $message
}

***

### get_max_response_size

Largest response body accepted, in bytes.

```php
protected get_max_response_size(): int
```

***

### parse_retry_after

Reads a Retry-After header: delta seconds or an HTTP date. Capped at MAX_RETRY_AFTER.

```php
protected parse_retry_after(string|array $header): int|null
```

**Parameters:**

| Parameter | Type              | Description |
|-----------|-------------------|-------------|
| `$header` | **string\|array** |             |

**Return Value:**

Seconds to wait, or null when the header is missing or invalid.

***

### schedule_flow_control_wait

Schedules the wait asked by the provider (OAI-PMH flow control) without consuming the request.

```php
protected schedule_flow_control_wait(int $seconds, int $code): array
```

**Parameters:**

| Parameter  | Type    | Description  |
|------------|---------|--------------|
| `$seconds` | **int** |              |
| `$code`    | **int** | HTTP status. |

**Return Value:**

fetch_oai() result.

***

### register_failed_attempt

Counts a failed attempt of the current request and, if attempts are left, schedules the next one.

```php
protected register_failed_attempt(bool $can_retry): bool
```

**Parameters:**

| Parameter    | Type     | Description                                |
|--------------|----------|--------------------------------------------|
| `$can_retry` | **bool** | False for errors that retrying cannot fix. |

**Return Value:**

Whether the request will be retried.

***

### reset_attempts

Clears the attempt and wait counters after a request is answered.

```php
protected reset_attempts(): mixed
```

***

### wait_for_provider

Waits for a scheduled retry. A pause never exceeds MAX_SLEEP_PER_ITERATION, so a long wait
spans several iterations and the background process keeps recording heartbeats.

```php
protected wait_for_provider(): bool
```

**Return Value:**

True when the request must still wait (nothing is fetched in this iteration).

***

### parse_xml

Parses an XML body without resolving external entities or fetching remote resources.

```php
protected parse_xml(string $body): \SimpleXMLElement|false
```

**Parameters:**

| Parameter | Type       | Description |
|-----------|------------|-------------|
| `$body`   | **string** |             |

***

## Inherited methods

### __construct

```php
public __construct(mixed $attributes = array()): mixed
```

**Parameters:**

| Parameter     | Type      | Description |
|---------------|-----------|-------------|
| `$attributes` | **mixed** |             |

***

### _to_Array

```php
public _to_Array(mixed $short = false): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$short`  | **mixed** |             |

***

### get_id

```php
public get_id(): string
```

***

### set_url

Set URL

```php
public set_url(mixed $url): bool
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$url`    | **mixed** | string      |

***

### get_url

```php
public get_url(): string
```

**Return Value:**

or bool

***

### get_current_step

```php
public get_current_step(): mixed
```

***

### set_current_step

```php
public set_current_step(mixed $value): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$value`  | **mixed** |             |

***

### get_in_step_count

```php
public get_in_step_count(): mixed
```

***

### set_in_step_count

```php
public set_in_step_count(mixed $value): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$value`  | **mixed** |             |

***

### get_current_collection

```php
public get_current_collection(): mixed
```

***

### set_current_collection

```php
public set_current_collection(mixed $value): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$value`  | **mixed** |             |

***

### get_current_collection_item

```php
public get_current_collection_item(): mixed
```

***

### set_current_collection_item

```php
public set_current_collection_item(mixed $value): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$value`  | **mixed** |             |

***

### get_tmp_file

```php
public get_tmp_file(): mixed
```

***

### set_tmp_file

Store the importer source file.

```php
public set_tmp_file(mixed $filepath): bool
```

The path must be an existing file inside the WordPress uploads directory.
Absolute paths are accepted only after realpath() confirms that location,
which is how attachments from media_handle_sideload() are stored.

**Parameters:**

| Parameter   | Type      | Description |
|-------------|-----------|-------------|
| `$filepath` | **mixed** |             |

***

### get_tmp_file_id

```php
public get_tmp_file_id(): mixed
```

***

### set_tmp_file_id

```php
public set_tmp_file_id(mixed $id): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$id`     | **mixed** |             |

***

### get_collections

```php
public get_collections(): mixed
```

***

### set_collections

```php
public set_collections(mixed $value): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$value`  | **mixed** |             |

***

### get_options

Gets the options for this importer, including default values for options
that were not set yet.

```php
public get_options(): array
```

**Return Value:**

Importer options

***

### set_options

Set the options array

```php
public set_options(array $options): mixed
```

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$options` | **array** |             |

***

### set_default_options

Set the default options values.

```php
protected set_default_options(array $options): mixed
```

Must be called from the __construct method of the child importer class to set default values.

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$options` | **array** |             |

***

### set_steps

```php
public set_steps(mixed $steps): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$steps`  | **mixed** |             |

***

### get_steps

```php
public get_steps(): mixed
```

***

### get_log

```php
public get_log(): mixed
```

***

### get_error_log

```php
public get_error_log(): mixed
```

***

### add_file

```php
public add_file(mixed $file): bool
```

**Parameters:**

| Parameter | Type      | Description                    |
|-----------|-----------|--------------------------------|
| `$file`   | **mixed** | File to be managed by importer |

***

### delete_source_file

Delete the uploaded source file and its WordPress attachment.

```php
public delete_source_file(): bool
```

***

### add_log

log the actions from importer

```php
public add_log(mixed $message): mixed
```

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$message` | **mixed** |             |

***

### add_error_log

```php
public add_error_log(mixed $message): mixed
```

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$message` | **mixed** |             |

***

### add_collection

```php
public add_collection(array $collection): mixed
```

**Parameters:**

| Parameter     | Type      | Description |
|---------------|-----------|-------------|
| `$collection` | **array** |             |

***

### remove_collection

```php
public remove_collection(mixed $col_id): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$col_id` | **mixed** |             |

***

### fetch_from_remote

get the content form url and creates a file

```php
public fetch_from_remote(mixed $url): array
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$url`    | **mixed** |             |

***

### get_option

Gets one option from the options array.

```php
public get_option(string $key): mixed
```

Checks if option exist or if it have a default value. Otherwise return an empty string

**Parameters:**

| Parameter | Type       | Description        |
|-----------|------------|--------------------|
| `$key`    | **string** | the desired option |

**Return Value:**

the option value, the default value or an empty string

***

### add_import_method

Adds a new method accepeted by the importer

```php
public add_import_method(string $method): bool
```

Current possible methods are file and url

**Parameters:**

| Parameter | Type       | Description |
|-----------|------------|-------------|
| `$method` | **string** | file or url |

**Return Value:**

true for success, false if method does not exist

***

### remove_import_method

Removes method accepeted by the importer

```php
public remove_import_method(string $method): bool
```

Current possible methods are file and url

**Parameters:**

| Parameter | Type       | Description |
|-----------|------------|-------------|
| `$method` | **string** | file or url |

**Return Value:**

true for success, false if method does not exist

***

### add_transient

```php
public add_transient(mixed $key, mixed $data): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$key`    | **mixed** |             |
| `$data`   | **mixed** |             |

***

### delete_transient

```php
public delete_transient(mixed $key): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$key`    | **mixed** |             |

***

### get_transient

```php
public get_transient(mixed $key): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$key`    | **mixed** |             |

***

### is_finished

```php
public is_finished(): mixed
```

***

### cancel_abort

Cancel Scheduled abortion at the end of run()

```php
protected cancel_abort(): void
```

***

### abort

Schedule importer abortion at the end of run()

```php
protected abort(): void
```

***

### get_abort

Return whether importer should abort execution or not

```php
public get_abort(): bool
```

***

### get_progress_label

Gets the current label to be displayed below the progress bar to give
feedback to the user.

```php
public get_progress_label(): string
```

It automatically gets the attribute progress_label from the current step running.

Importers may change this label whenever they want

***

### get_progress_value

Gets the current value to build the progress bar and give feedback to the user
on the background process that is running the importer.

```php
public get_progress_value(): mixed
```

It does so by comparing the "size" attribute with the $in_step_count class attribute
where size indicates the total size of iterations the step will take and $this->in_step_count
is the current iteration.

For the step with "process_items" as a callback, this method will look for the the $this->collections array
and sum the value of all "total_items" attributes of each collection. Then it will look for
$this->get_current_collection and $this->set_current_collection_item to calculate the progress.

The value must be from 0 to 100

If a negative value is passed, it is assumed that the progress is unknown

***

### set_current_step_total

Sets the total attribute for the current step

```php
protected set_current_step_total(mixed $value): mixed
```

The "total" attribute of a step indicates the number of iterations this step will take to complete.

The iteration is counted using $this->in_step_count attribute, and comparing the two values gives us
the current progress of the process.

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$value`  | **mixed** |             |

***

### set_step_total

Sets the total attribute for a given step

```php
protected set_step_total(mixed $step, mixed $value): mixed
```

The "total" attribute of a step indicates the number of iterations this step will take to complete.

The iteration is counted using $this->in_step_count attribute, and comparing the two values gives us
the current progress of the process.

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$step`   | **mixed** |             |
| `$value`  | **mixed** |             |

***

### get_source_metadata

get the metadata of file/url to allow mapping
should return an array

```php
public get_source_metadata(): array
```

Used when $manual_mapping is set to true, to build the mapping interface

**Return Value:**

$metadata_source the metadata from the source

***

### process_item

get values for a single item

```php
public process_item(mixed $index, mixed $collection_id): array
```

* This method is **abstract**.
**Parameters:**

| Parameter        | Type      | Description |
|------------------|-----------|-------------|
| `$index`         | **mixed** |             |
| `$collection_id` | **mixed** |             |

**Return Value:**

with metadatum_source's as the index and values for the
item

Ex: [ 'Metadatum1' => 'value1', 'Metadatum2' => [ 'value2','value3' ]

***

### get_source_number_of_items

Method implemented by the child importer class to return the total number of items that will be imported

```php
public get_source_number_of_items(): int
```

Used to build the progress bar

***

### options_form

Method implemented by child importer to return the HTML of the Options Form to be rendered in the Importer page

```php
public options_form(): mixed
```

***

### get_output

Called when the process is finished. returns the final message to the user with a
short description of what happened. May contain HTML code and links

```php
public get_output(): string
```

***

### process_collections

process an item from the collections queue

```php
public process_collections(): mixed
```

***

### next_item

```php
protected next_item(): mixed
```

***

### next_collection

```php
protected next_collection(): mixed
```

***

### next_step

```php
protected next_step(): mixed
```

***

### insert

insert processed item from source to Tainacan

```php
public insert(array $processed_item, \Tainacan\Importer\integet $collection_index): \Tainacan\Entities\Item
```

**Parameters:**

| Parameter           | Type                           | Description                                                                                  |
|---------------------|--------------------------------|----------------------------------------------------------------------------------------------|
| `$processed_item`   | **array**                      | Associative array with metadatum source's as index with
its value or values                  |
| `$collection_index` | **\Tainacan\Importer\integet** | The index in the $this->collections array of the collection the item is beeing inserted into |

**Return Value:**

Item inserted

***

### after_inserted_item

allow importers executes process after item is insertes

```php
public after_inserted_item(array $insertedItem, int $collection_index): mixed
```

**Parameters:**

| Parameter           | Type      | Description                                                                                  |
|---------------------|-----------|----------------------------------------------------------------------------------------------|
| `$insertedItem`     | **array** | Associative array with inserted item                                                         |
| `$collection_index` | **int**   | The index in the $this->collections array of the collection the item is beeing inserted into |

***

### run

runs one iteration

```php
public run(): mixed
```

***

### create_new_metadata

```php
public create_new_metadata(mixed $metadata_description, mixed $collection_id, mixed $parent_id = null): bool
```

**Parameters:**

| Parameter               | Type      | Description |
|-------------------------|-----------|-------------|
| `$metadata_description` | **mixed** |             |
| `$collection_id`        | **mixed** |             |
| `$parent_id`            | **mixed** |             |

**Throws:**

- [`Exception`](../../Exception)

***
