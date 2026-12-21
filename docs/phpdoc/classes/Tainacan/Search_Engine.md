# Search_Engine

Implements the default Tainacan search engine.

Replaces the default WordPress search behavior to search through item metadata
in addition to titles and content. This is a basic implementation that can be
disabled in favor of more performant solutions like Elasticsearch.

This class is based on the Search Everything plugin by Sovrn, zemanta.
Original plugin: http://wordpress.org/plugins/search-everything/

***

* Full name: `\Tainacan\Search_Engine`

## Class Diagram

```mermaid
classDiagram
    direction TB
    class Search_Engine {
        +logging : bool
        +options : array
        +ajax_request : bool
        -query_instance : WP_Query
        -taxonomies : array
        -relationships : array
        -metadata_ids : int[]
        -is_tainacan_search : bool
        -is_inner_query : bool
        +__construct(ajax_query)
        +search_hooks()
        +get_search_terms()
        +init_tainacan_search_vars()
        -get_searchable_metadata(collection_id)
        -get_searchable_taxonomies(metadata)
        +get_where_to_title_and_content()
        +get_where_to_term_taxonomies()
        +get_where_to_postmeta()
        +search_where(where, wp_query)
        +distinct(query)
        +relationships_join(join)
        -get_default_sentence()
    }
```

## Properties

### logging

Whether to enable logging for search operations.

```php
public bool $logging
```

***

### options

Search engine options.

```php
public array $options
```

***

### ajax_request

Whether this is an AJAX request.

```php
public bool $ajax_request
```

***

### query_instance

Current query instance.

```php
private \WP_Query $query_instance
```

***

### taxonomies

Taxonomies to search in.

```php
private array $taxonomies
```

***

### relationships

Relationships to search in.

```php
private array $relationships
```

***

### metadata_ids

Ids of the metadata the current user can read in the collections being searched, control
metadata included. Searches only match the values of these metadata.

```php
private int[] $metadata_ids
```

***

### is_tainacan_search

Whether this is a Tainacan-specific search.

```php
private bool $is_tainacan_search
```

***

### is_inner_query

Whether this is an inner query.

```php
private bool $is_inner_query
```

***

## Methods

### __construct

Constructor for the Search_Engine class.

```php
public __construct(bool $ajax_query = false): mixed
```

**Parameters:**

| Parameter     | Type     | Description                    |
|---------------|----------|--------------------------------|
| `$ajax_query` | **bool** | Whether this is an AJAX query. |

***

### search_hooks

Sets up WordPress hooks for search functionality.

```php
public search_hooks(): void
```

***

### get_search_terms

```php
public get_search_terms(): mixed
```

***

### init_tainacan_search_vars

```php
public init_tainacan_search_vars(): mixed
```

***

### get_searchable_metadata

Lists the metadata whose values the current user may match through the search.

```php
private get_searchable_metadata(int $collection_id): \Tainacan\Entities\Metadatum[]
```

Metadata::fetch_by_collection() already restricts them by capability: a private metadatum
and a metadatum in a private section are only returned to users who can read them, and
the children of a compound are only reached through a compound the user can read.
Disabled metadata are included, as their values were always searchable, and so are the
control metadata (document type, thumbnail and collection), which fetch_by_collection()
leaves out unless asked.

**Parameters:**

| Parameter        | Type    | Description                |
|------------------|---------|----------------------------|
| `$collection_id` | **int** | Collection being searched. |

***

### get_searchable_taxonomies

Lists the taxonomies whose terms the current user may match through the search: those
used by Taxonomy metadata the user can read.

```php
private get_searchable_taxonomies(\Tainacan\Entities\Metadatum[] $metadata): string[]
```

**Parameters:**

| Parameter   | Type                               | Description                 |
|-------------|------------------------------------|-----------------------------|
| `$metadata` | **\Tainacan\Entities\Metadatum[]** | Metadata the user can read. |

**Return Value:**

Taxonomy db identifiers.

***

### get_where_to_title_and_content

```php
public get_where_to_title_and_content(): mixed
```

***

### get_where_to_term_taxonomies

```php
public get_where_to_term_taxonomies(): mixed
```

***

### get_where_to_postmeta

```php
public get_where_to_postmeta(): mixed
```

***

### search_where

```php
public search_where(mixed $where, mixed $wp_query): mixed
```

**Parameters:**

| Parameter   | Type      | Description |
|-------------|-----------|-------------|
| `$where`    | **mixed** |             |
| `$wp_query` | **mixed** |             |

***

### distinct

```php
public distinct(mixed $query): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$query`  | **mixed** |             |

***

### relationships_join

```php
public relationships_join(mixed $join): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$join`   | **mixed** |             |

***

### get_default_sentence

Default value for the sentence query var when not explicitly set.

```php
private get_default_sentence(): bool
```

***
