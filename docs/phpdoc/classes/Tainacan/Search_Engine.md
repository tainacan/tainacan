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
        -relationships : int[]
        -relationship_targets : Collection[]
        -compound_ids : int[]
        -metadata_ids : int[]
        -searched_post_types : string[]
        -metadata_post_types : array
        -relationship_post_types : array
        -taxonomy_post_types : array
        -hidden_metadata_ids : array
        -is_tainacan_search : bool
        -is_inner_query : bool
        +__construct(ajax_query)
        +remember_search_columns(columns, search, wp_query)
        +register_search_query_vars(vars)
        +$get_search_match_modes()
        +$sanitize_search_mode(mode)
        +$get_default_search_mode()
        +$get_configured_search_mode()
        +$get_search_mode_forced_by_constant()
        +$apply_default_search_mode_filters(mode)
        +$resolve_search_mode(search_mode, sentence, sentence_was_provided)
        +$apply_search_mode_to_query_args(args, raw)
        +$get_search_terms_summary(wp_query)
        +$apply_search_mode_to_elasticpress_args(formatted_args, query)
        +$split_search_words(search)
        +search_hooks()
        +normalize_search_sentence(wp_query)
        -query_has_only_item_post_types(wp_query)
        +get_search_terms()
        +init_tainacan_search_vars()
        -widen_unrestricted_scopes()
        -allow_for_post_type(scopes, key, post_type)
        -omit_repository_metadata_in_private_sections(metadata, collection_id)
        -repository_section_is_private(metadatum, collection_id)
        -relationship_target_collection(metadatum)
        -user_can_read_collection(collection)
        -get_searchable_metadata(collection_id)
        -get_searchable_taxonomies(metadata)
        -like_pattern(term)
        -trim_search_term(term)
        +guard_exclusion_only_orderby(search_orderby, wp_query)
        +$strip_exclusion_prefix(term)
        -build_term_clause(term)
        -related_item_status_sql()
        -related_query_includes_status(status)
        -sql_string_list(values)
        -related_item_exists_sql(esc_term)
        -taxonomy_exists_sql(esc_term)
        -meta_exists_sql(esc_term)
        -scoped_in_sql(column, scopes)
        -get_active_search_mode()
        -search_clauses()
        +native_any_search(search, wp_query)
        +search_where(where, wp_query)
        +distinct(query)
    }
```

## Constants

| Constant             | Visibility | Type | Value    |
|----------------------|------------|------|----------|
| `SEARCH_MODE_PHRASE` | public     |      | 'phrase' |
| `SEARCH_MODE_ALL`    | public     |      | 'all'    |
| `SEARCH_MODE_ANY`    | public     |      | 'any'    |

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
private int[] $relationships
```

***

### relationship_targets

Collections the current user can read that those relationships point at.

```php
private \Tainacan\Entities\Collection[] $relationship_targets
```

***

### compound_ids

Compound metadata. Their rows store child meta ids, not text.

```php
private int[] $compound_ids
```

***

### metadata_ids

Ids of the metadata the current user can read in the collections being searched, control
metadata included. Searches only match the values of these metadata.

```php
private int[] $metadata_ids
```

***

### searched_post_types

Item post types of the current search.

```php
private string[] $searched_post_types
```

***

### metadata_post_types

Metadata id => item post types where that value may be matched.

```php
private array<int,string[]> $metadata_post_types
```

A repository-level metadatum can sit in a private section of one collection
and stay readable in another, so the same id is not always allowed everywhere.

***

### relationship_post_types

Relationship metadatum id => item post types where the related item may be matched.

```php
private array<int,string[]> $relationship_post_types
```

***

### taxonomy_post_types

Taxonomy db identifier => item post types where its terms may be matched.

```php
private array<string,string[]> $taxonomy_post_types
```

***

### hidden_metadata_ids

Metadata ids dropped from at least one searched collection, keyed by id.

```php
private array<int,bool> $hidden_metadata_ids
```

Only these keep a per-post-type restriction. Any other key is stored only on
items of collections where it was returned, so a plain IN already scopes it.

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

### remember_search_columns

Keep the columns WordPress resolved for the search, so native_any_search
does not run post_search_columns a second time.

```php
public remember_search_columns(string[] $columns, string $search, \WP_Query $wp_query): string[]
```

**Parameters:**

| Parameter   | Type          | Description                                        |
|-------------|---------------|----------------------------------------------------|
| `$columns`  | **string[]**  | Columns after other post_search_columns callbacks. |
| `$search`   | **string**    | Search string.                                     |
| `$wp_query` | **\WP_Query** | Query being parsed.                                |

**Return Value:**

The columns, unchanged.

***

### register_search_query_vars

Keep search_mode on WP_Query when it arrives from the query string.

```php
public register_search_query_vars(string[] $vars): string[]
```

**Parameters:**

| Parameter | Type         | Description        |
|-----------|--------------|--------------------|
| `$vars`   | **string[]** | Public query vars. |

***

### get_search_match_modes

Allowed matching modes.

```php
public static get_search_match_modes(): string[]
```

* This method is **static**.
***

### sanitize_search_mode

Return a known matching mode, or an empty string.

```php
public static sanitize_search_mode(mixed $mode): string
```

* This method is **static**.
**Parameters:**

| Parameter | Type      | Description     |
|-----------|-----------|-----------------|
| `$mode`   | **mixed** | Candidate mode. |

***

### get_default_search_mode

Site default matching mode.

```php
public static get_default_search_mode(): string
```

A saved mode wins. The old each-word setting still means any until the
new option exists. Otherwise the default is all. Filters can still
change the result, see apply_default_search_mode_filters().

* This method is **static**.
***

### get_configured_search_mode

Matching mode set by constants or options, before filters.

```php
public static get_configured_search_mode(): string
```

TAINACAN_SEARCH_EACH_WORD_BY_DEFAULT keeps its old meaning: true is any
word, false is the exact phrase.

* This method is **static**.
***

### get_search_mode_forced_by_constant

Matching mode a constant forces, or an empty string.

```php
public static get_search_mode_forced_by_constant(): string
```

* This method is **static**.
***

### apply_default_search_mode_filters

Run the default matching mode through its filters.

```php
public static apply_default_search_mode_filters(string $mode): string
```

The legacy tainacan-default-search-sentence filter is deprecated in favour
of tainacan-default-search-mode. It receives true unless the mode is any,
as it did when the only choices were phrase and each word. A callback
returning false selects any; one returning true selects phrase only when
the default is any, so it no longer forces phrase over the all default.

* This method is **static**.
**Parameters:**

| Parameter | Type       | Description      |
|-----------|------------|------------------|
| `$mode`   | **string** | Configured mode. |

***

### resolve_search_mode

Resolve the matching mode for one search.

```php
public static resolve_search_mode(mixed $search_mode, mixed $sentence, bool $sentence_was_provided): string
```

search_mode wins when it names a known mode. Otherwise sentence true maps
to phrase and sentence false maps to any. An omitted pair uses the site default.

* This method is **static**.
**Parameters:**

| Parameter                | Type      | Description                                  |
|--------------------------|-----------|----------------------------------------------|
| `$search_mode`           | **mixed** | Requested search_mode, if any.               |
| `$sentence`              | **mixed** | Requested sentence, if any.                  |
| `$sentence_was_provided` | **bool**  | Whether sentence was present on the request. |

***

### apply_search_mode_to_query_args

Apply the resolved matching mode to WP_Query arguments.

```php
public static apply_search_mode_to_query_args(array $args, array $raw): array
```

* This method is **static**.
**Parameters:**

| Parameter | Type      | Description                                         |
|-----------|-----------|-----------------------------------------------------|
| `$args`   | **array** | Query args after REST mapping.                      |
| `$raw`    | **array** | Raw request parameters used to detect omitted keys. |

***

### get_search_terms_summary

Words of a search as the query used them.

```php
public static get_search_terms_summary(\WP_Query $wp_query): array|null
```

Reads the list WordPress built in parse_search(): `terms` are the words
that must match, `excluded` the words prefixed with a dash, and `ignored`
the words WordPress dropped (stopwords and single letters). A phrase, or a
search WordPress kept whole, has no ignored words. Returns null when the
query has no parsed terms, as can happen when another engine runs it.

* This method is **static**.
**Parameters:**

| Parameter   | Type          | Description                               |
|-------------|---------------|-------------------------------------------|
| `$wp_query` | **\WP_Query** | Query that has already parsed the search. |

**Return Value:**

Array with `terms`, `excluded` and `ignored` lists of strings.

***

### apply_search_mode_to_elasticpress_args

Map the matching mode onto an ElasticPress formatted query.

```php
public static apply_search_mode_to_elasticpress_args(array $formatted_args, \WP_Query|array|null $query = null): array
```

Phrase keeps the current query. ElasticPress builds three clauses (phrase,
fuzzy match, cross_fields) and the integrations move them all into `must`,
so every clause would have to match. All and any replace them with one
clause per word, like the SQL search: each word may match in any field,
a quoted group matches as a phrase, and an excluded word goes to
`must_not`. Words match without fuzziness: ElasticPress's `auto` applies
to stemmed tokens, which are often short enough for one edit to match
unrelated words. All requires every word, any at least
one. The phrase clause moves to `should`, where it only raises the score
of items with the exact phrase.

* This method is **static**.
**Parameters:**

| Parameter         | Type                       | Description                         |
|-------------------|----------------------------|-------------------------------------|
| `$formatted_args` | **array**                  | ElasticPress query.                 |
| `$query`          | **\WP_Query\|array\|null** | Query being formatted, or its args. |

***

### split_search_words

Split a raw search into words the way WP_Query::parse_search() does,
for queries that did not go through it. Stopwords are kept.

```php
public static split_search_words(string $search): string[]
```

* This method is **static**.
**Parameters:**

| Parameter | Type       | Description        |
|-----------|------------|--------------------|
| `$search` | **string** | Raw search string. |

***

### search_hooks

Sets up WordPress hooks for search functionality.

```php
public search_hooks(): void
```

***

### normalize_search_sentence

Resolve search_mode and cast sentence before WordPress tokenizes the search.

```php
public normalize_search_sentence(\WP_Query $wp_query): void
```

The query string delivers sentence=false as the string "false", which is
truthy and would make parse_search() keep the whole phrase. Phrase keeps
sentence true. All and any set sentence false so WordPress splits the words.

**Parameters:**

| Parameter   | Type          | Description         |
|-------------|---------------|---------------------|
| `$wp_query` | **\WP_Query** | Query about to run. |

***

### query_has_only_item_post_types

Whether every requested post type is a collection item type.

```php
private query_has_only_item_post_types(\WP_Query $wp_query): bool
```

**Parameters:**

| Parameter   | Type          | Description       |
|-------------|---------------|-------------------|
| `$wp_query` | **\WP_Query** | Query to inspect. |

***

### get_search_terms

Search words for the query in progress.

```php
public get_search_terms(): string[]
```

Uses the list WordPress built in parse_search(): stopwords removed,
quoted phrases kept, and a leading exclusion prefix left in place.
The previous tokenizer remains only when that list has not been built yet.

***

### init_tainacan_search_vars

```php
public init_tainacan_search_vars(): mixed
```

***

### widen_unrestricted_scopes

Allow a key on every searched post type when no searched collection hides it.

```php
private widen_unrestricted_scopes(): mixed
```

A collection metadatum is returned, with the same capability checks, for every
collection whose items can store its values, so a plain IN already scopes it. A
repository-level metadatum is restricted only where it was dropped. A taxonomy
stays restricted when it is registered on a searched post type that may not
match it.

***

### allow_for_post_type

Record that a metadata key may be matched on items of one post type.

```php
private allow_for_post_type(array& $scopes, int|string $key, string $post_type): mixed
```

**Parameters:**

| Parameter    | Type            | Description                              |
|--------------|-----------------|------------------------------------------|
| `$scopes`    | **array**       | Key => post type list, updated in place. |
| `$key`       | **int\|string** | Metadata id or taxonomy identifier.      |
| `$post_type` | **string**      | Item post type being searched.           |

***

### omit_repository_metadata_in_private_sections

Drop repository-level metadata placed in a private section of this collection.

```php
private omit_repository_metadata_in_private_sections(\Tainacan\Entities\Metadatum[] $metadata, int $collection_id): \Tainacan\Entities\Metadatum[]
```

fetch_by_collection() skips that check for repository-level metadata, because one
metadatum stores a different section id per collection. Children of a dropped
compound are dropped with it.

**Parameters:**

| Parameter        | Type                               | Description                           |
|------------------|------------------------------------|---------------------------------------|
| `$metadata`      | **\Tainacan\Entities\Metadatum[]** | Metadata returned for the collection. |
| `$collection_id` | **int**                            | Collection being searched.            |

***

### repository_section_is_private

Whether a repository-level metadatum is assigned to a private section of this collection.

```php
private repository_section_is_private(\Tainacan\Entities\Metadatum $metadatum, int $collection_id): bool
```

Other collections' section ids on the same metadatum are ignored. A metadatum with
no section in this collection stays searchable.

**Parameters:**

| Parameter        | Type                             | Description                |
|------------------|----------------------------------|----------------------------|
| `$metadatum`     | **\Tainacan\Entities\Metadatum** | Metadatum to test.         |
| `$collection_id` | **int**                          | Collection being searched. |

***

### relationship_target_collection

Collection a relationship metadatum points at.

```php
private relationship_target_collection(\Tainacan\Entities\Metadatum $metadatum): \Tainacan\Entities\Collection|null
```

**Parameters:**

| Parameter    | Type                             | Description             |
|--------------|----------------------------------|-------------------------|
| `$metadatum` | **\Tainacan\Entities\Metadatum** | Relationship metadatum. |

***

### user_can_read_collection

Whether the current user may read items of a collection through search.

```php
private user_can_read_collection(\Tainacan\Entities\Collection $collection): bool
```

**Parameters:**

| Parameter     | Type                              | Description        |
|---------------|-----------------------------------|--------------------|
| `$collection` | **\Tainacan\Entities\Collection** | Target collection. |

***

### get_searchable_metadata

Lists the metadata whose values the current user may match through the search.

```php
private get_searchable_metadata(int $collection_id): \Tainacan\Entities\Metadatum[]
```

Metadata::fetch_by_collection() already restricts them by capability: a private metadatum
and a metadatum in a private section are only returned to users who can read them, and
the children of a compound are only reached through a compound the user can read.
Repository-level metadata are the exception: their section is one value per collection,
so omit_repository_metadata_in_private_sections() applies that check afterwards.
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

### like_pattern

LIKE pattern for one search word, matching the previous unescaped wildcards.

```php
private like_pattern(string $term): string
```

**Parameters:**

| Parameter | Type       | Description  |
|-----------|------------|--------------|
| `$term`   | **string** | Search word. |

**Return Value:**

Quoted SQL string.

***

### trim_search_term

Trim the characters the previous tokenizer removed from a search word.

```php
private trim_search_term(string $term): string
```

**Parameters:**

| Parameter | Type       | Description  |
|-----------|------------|--------------|
| `$term`   | **string** | Search word. |

***

### guard_exclusion_only_orderby

Drop WordPress's relevance ORDER BY when every surviving word is excluded.

```php
public guard_exclusion_only_orderby(string $search_orderby, \WP_Query $wp_query): string
```

parse_search_order() still runs for orderby=relevance when search_orderby_title
is empty. A lone -word becomes " DESC", and a stopword plus -word becomes
"WHEN  THEN 2". There is no positive term to rank, so the date order stands.

**Parameters:**

| Parameter         | Type          | Description                                  |
|-------------------|---------------|----------------------------------------------|
| `$search_orderby` | **string**    | ORDER BY fragment from parse_search_order(). |
| `$wp_query`       | **\WP_Query** | Query being ordered.                         |

***

### strip_exclusion_prefix

Split a WordPress exclusion prefix off a search word.

```php
public static strip_exclusion_prefix(string $term): array{0: bool, 1: string}
```

* This method is **static**.
**Parameters:**

| Parameter | Type       | Description                                               |
|-----------|------------|-----------------------------------------------------------|
| `$term`   | **string** | Search word, possibly starting with the exclusion prefix. |

**Return Value:**

Whether the word is excluded, and the word without the prefix.

***

### build_term_clause

One word matched in the title, the description, a related item, a term, or a metadata value.

```php
private build_term_clause(string $term): string
```

**Parameters:**

| Parameter | Type       | Description                               |
|-----------|------------|-------------------------------------------|
| `$term`   | **string** | Search word, without an exclusion prefix. |

**Return Value:**

SQL boolean expression, or an empty string when the word is empty.

***

### related_item_status_sql

Statuses of a related item the current user is allowed to match.

```php
private related_item_status_sql(): string
```

A public item of the target collection always matches. Private and pending
match for a user who can read private items of that collection, and for the
author. A draft matches on those same terms only when the query asked for
drafts, which is how Items::_filter_where() treats the items list.

**Return Value:**

SQL boolean expression.

***

### related_query_includes_status

Whether the items query explicitly asked for one post status.

```php
private related_query_includes_status(string $status): bool
```

An omitted post_status does not include draft. Items::_filter_where()
uses the same rule.

**Parameters:**

| Parameter | Type       | Description  |
|-----------|------------|--------------|
| `$status` | **string** | Post status. |

***

### sql_string_list

Quote a list of SQL string literals.

```php
private sql_string_list(string[] $values): string
```

**Parameters:**

| Parameter | Type         | Description |
|-----------|--------------|-------------|
| `$values` | **string[]** | Raw values. |

**Return Value:**

Comma-separated quoted list.

***

### related_item_exists_sql

One word matched in a related item the current user can read.

```php
private related_item_exists_sql(string $esc_term): string
```

**Parameters:**

| Parameter   | Type       | Description          |
|-------------|------------|----------------------|
| `$esc_term` | **string** | Quoted LIKE pattern. |

**Return Value:**

EXISTS expression, or an empty string when there is no relationship.

***

### taxonomy_exists_sql

One word matched in a taxonomy term the current user can read.

```php
private taxonomy_exists_sql(string $esc_term): string
```

**Parameters:**

| Parameter   | Type       | Description          |
|-------------|------------|----------------------|
| `$esc_term` | **string** | Quoted LIKE pattern. |

**Return Value:**

EXISTS expression, or an empty string when there is no taxonomy.

***

### meta_exists_sql

One word matched in a metadata value the current user can read.

```php
private meta_exists_sql(string $esc_term): string
```

Relationship rows and compound parent rows are left out: they store ids.
The related item is matched in related_item_exists_sql(), and compound
children stay in the metadata list.

**Parameters:**

| Parameter   | Type       | Description          |
|-------------|------------|----------------------|
| `$esc_term` | **string** | Quoted LIKE pattern. |

**Return Value:**

EXISTS expression, or an empty string outside a Tainacan search.

***

### scoped_in_sql

SQL predicate limiting a column to the keys the current user may read.

```php
private scoped_in_sql(string $column, array $scopes): string
```

A key allowed on every searched collection is a plain IN. A key allowed on
only some of them is also limited to those item post types.

**Parameters:**

| Parameter | Type       | Description                                             |
|-----------|------------|---------------------------------------------------------|
| `$column` | **string** | SQL column name. Caller-controlled, never request data. |
| `$scopes` | **array**  | Key => post types where that key may be matched.        |

**Return Value:**

Boolean expression, or an empty string when there are no keys.

***

### get_active_search_mode

Matching mode of the query in progress.

```php
private get_active_search_mode(): string
```

***

### search_clauses

One clause per word. All joins those clauses with AND, any with OR.

```php
private search_clauses(): string
```

Words with the exclusion prefix are required to miss.

**Return Value:**

SQL boolean expression, or an empty string when there are no words.

***

### native_any_search

OR native title, excerpt and content matches when the engine is disabled.

```php
public native_any_search(string $search, \WP_Query $wp_query): string
```

WordPress ANDs the words. Phrase and all keep that native clause.

**Parameters:**

| Parameter   | Type          | Description                |
|-------------|---------------|----------------------------|
| `$search`   | **string**    | Search SQL from WordPress. |
| `$wp_query` | **\WP_Query** | Query being built.         |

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
