# REST_Controller

Abstract base class for Tainacan REST API controllers.

Provides common functionality for all Tainacan REST API endpoints including
object filtering, attribute handling, and standard WordPress REST API integration.

***

* Full name: `\Tainacan\API\REST_Controller`
* Parent class: [`WP_REST_Controller`](../../WP_REST_Controller)
* This class is an **Abstract class**

## Class Diagram

```mermaid
classDiagram
    direction TB
    class REST_Controller {
        +__construct()
        #filter_object_by_attributes(object, attributes)
        #prepare_item_for_updating(object, new_values)
        #get_readonly_fields()
        #prepare_filters(request)
        -omit_metadata_the_current_user_cannot_read(args, request)
        -meta_key_is_present(key)
        -orderby_names_meta_value(args)
        -collection_from_request(request)
        -omit_unreadable_meta_query(meta_query, collection)
        -is_single_meta_query_clause(meta_query)
        -meta_query_has_clause(meta_query)
        -meta_query_has_keyed_clause(meta_query)
        -current_user_may_query_meta_key(key, collection)
        #get_minimum_safe_perpage()
        +add_support_to_tax_query_like(args)
        #sanitize_value(value, remove_links)
        -get_query_value_sanitizer(mapped, clause)
        -prepare_meta(mapped, request, query, mapped_v, args)
        -sanitize_date_query_value(key, value)
        -sanitize_tax_query_value(key, value)
        #contains_array(array, query)
        +get_fetch_only_param()
        +get_wp_query_params()
        #get_meta_queries_params()
        +get_repository_schema(repository)
        #get_permissions_schema()
        +get_base_properties_schema()
        +get_list_schema()
        +tainacan_sanitize_post_statuses(statuses, request, parameter)
        #validate_array_fields(body, fields)
        #get_param_schema(param_name, properties)
        #get_paginated_list_schema()
        #prepare_paginated_response(data, total, total_pages, per_page, response)
    }
```

## Constants

| Constant                       | Visibility | Type | Value                                                                                                                   |
|--------------------------------|------------|------|-------------------------------------------------------------------------------------------------------------------------|
| `DATE_QUERY_COLUMNS`           | public     |      | ['post_date', 'post_date_gmt', 'post_modified', 'post_modified_gmt']                                                    |
| `DATE_QUERY_COMPARE_OPERATORS` | public     |      | ['=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE', 'IN', 'NOT IN', 'BETWEEN', 'NOT BETWEEN', 'EXISTS', 'NOT EXISTS'] |
| `TAX_QUERY_OPERATORS`          | public     |      | ['IN', 'NOT IN', 'AND', 'EXISTS', 'NOT EXISTS', 'LIKE', 'NOT LIKE']                                                     |
| `QUERY_RELATIONS`              | public     |      | ['AND', 'OR']                                                                                                           |

## Methods

### __construct

Constructor for the REST_Controller class.

```php
public __construct(): mixed
```

Sets up the namespace and registers routes and filters.

***

### filter_object_by_attributes

Filters an object by specified attributes.

```php
protected filter_object_by_attributes(mixed $object, string|array $attributes): array
```

**Parameters:**

| Parameter     | Type              | Description                                       |
|---------------|-------------------|---------------------------------------------------|
| `$object`     | **mixed**         | The object to filter.                             |
| `$attributes` | **string\|array** | The attributes to include in the filtered result. |

**Return Value:**

Filtered object data.

***

### prepare_item_for_updating

Prepares an item for updating with new values.

```php
protected prepare_item_for_updating(mixed $object, array $new_values): \Tainacan\Entities\Entity
```

**Parameters:**

| Parameter     | Type      | Description                      |
|---------------|-----------|----------------------------------|
| `$object`     | **mixed** | The object to update.            |
| `$new_values` | **array** | New values to set on the object. |

**Return Value:**

The updated entity.

***

### get_readonly_fields

```php
protected get_readonly_fields(): mixed
```

***

### prepare_filters

```php
protected prepare_filters(mixed $request): array
```

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$request` | **mixed** |             |

**Throws:**

- [`Exception`](../../Exception)

***

### omit_metadata_the_current_user_cannot_read

Drop item-metadata clauses and sorts the current user cannot read.

```php
private omit_metadata_the_current_user_cannot_read(array $args, mixed $request): array
```

Applies to a private metadatum (`tnc_col_{id}_read_private_metadata`, or
`tnc_rep_read_private_metadata` for repository metadata), a metadatum in a
private section, and a child of a compound the user cannot read. A named key
that is not a metadatum, such as collection_id, is left in place. Someone who
can read the metadatum still filters and sorts by it.

A clause or metavalue with no key matches every meta field, so it is removed
for every user. The value goes with the key. The default meta_compare stays
while a clause that names a field remains, because WordPress ignores a flat
clause (`metaquery[key]=`) unless that compare is there to wrap it. A
meta_value sort is removed only when no key remains, so a sort that belongs
to a clause that was kept is still sent.

**Parameters:**

| Parameter  | Type      | Description                                             |
|------------|-----------|---------------------------------------------------------|
| `$args`    | **array** | Query arguments built from the request.                 |
| `$request` | **mixed** | Request or the query array passed to prepare_filters(). |

***

### meta_key_is_present

Whether a meta key names a field.

```php
private meta_key_is_present(mixed $key): bool
```

An empty string matches every field, the same as a missing key. An array is
present when one of its elements is.

**Parameters:**

| Parameter | Type      | Description                |
|-----------|-----------|----------------------------|
| `$key`    | **mixed** | Meta key from the request. |

***

### orderby_names_meta_value

Whether the sort still names meta_value or meta_value_num.

```php
private orderby_names_meta_value(array $args): bool
```

**Parameters:**

| Parameter | Type      | Description      |
|-----------|-----------|------------------|
| `$args`   | **array** | Query arguments. |

***

### collection_from_request

Collection named on the request, when there is one.

```php
private collection_from_request(\WP_REST_Request|array $request): \Tainacan\Entities\Collection|null
```

**Parameters:**

| Parameter  | Type                        | Description             |
|------------|-----------------------------|-------------------------|
| `$request` | **\WP_REST_Request\|array** | Request or query array. |

***

### omit_unreadable_meta_query

Meta query without clauses that target metadata the current user cannot read.

```php
private omit_unreadable_meta_query(array $meta_query, \Tainacan\Entities\Collection|null $collection): array
```

A single clause (`metaquery[key]=`) and a list of clauses (`metaquery[0][key]=`)
are both accepted, including a nested group. `relation` is kept. A clause with
no key is dropped. A clause whose key was kept is copied unchanged.

**Parameters:**

| Parameter     | Type                                    | Description                                 |
|---------------|-----------------------------------------|---------------------------------------------|
| `$meta_query` | **array**                               | Meta query.                                 |
| `$collection` | **\Tainacan\Entities\Collection\|null** | Collection the list belongs to, when known. |

***

### is_single_meta_query_clause

Whether this array is one meta clause rather than a list of clauses.

```php
private is_single_meta_query_clause(array $meta_query): bool
```

**Parameters:**

| Parameter     | Type      | Description           |
|---------------|-----------|-----------------------|
| `$meta_query` | **array** | Meta query or clause. |

***

### meta_query_has_clause

Whether a meta query still contains a clause.

```php
private meta_query_has_clause(mixed $meta_query): bool
```

**Parameters:**

| Parameter     | Type      | Description |
|---------------|-----------|-------------|
| `$meta_query` | **mixed** | Meta query. |

***

### meta_query_has_keyed_clause

Whether a meta query still contains a clause that names a field.

```php
private meta_query_has_keyed_clause(mixed $meta_query): bool
```

**Parameters:**

| Parameter     | Type      | Description |
|---------------|-----------|-------------|
| `$meta_query` | **mixed** | Meta query. |

***

### current_user_may_query_meta_key

Whether every key in this meta_key may be queried by the current user.

```php
private current_user_may_query_meta_key(mixed $key, \Tainacan\Entities\Collection|null $collection): bool
```

The key is trimmed first, because WP_Meta_Query trims it before matching.
A key that is not an ASCII name and not a decimal id is refused: full-width
digits compare equal to the metadatum id in the database collation. A named
key that is not a metadatum stays queryable. A blank key does not.
An array of keys is allowed only when each of them is.

**Parameters:**

| Parameter     | Type                                    | Description                                 |
|---------------|-----------------------------------------|---------------------------------------------|
| `$key`        | **mixed**                               | Meta key from the request.                  |
| `$collection` | **\Tainacan\Entities\Collection\|null** | Collection the list belongs to, when known. |

***

### get_minimum_safe_perpage

Positive page size used when a request asks for a non-positive perpage.

```php
protected get_minimum_safe_perpage(): int
```

perpage=-1 would otherwise become posts_per_page=-1 and skip the LIMIT.

***

### add_support_to_tax_query_like

```php
public add_support_to_tax_query_like(mixed $args): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$args`   | **mixed** |             |

***

### sanitize_value

Sanitize query values as post HTML. Anchor tags are removed unless the field stores rich text.

```php
protected sanitize_value(mixed $value, bool $remove_links = true): mixed
```

**Parameters:**

| Parameter       | Type      | Description                          |
|-----------------|-----------|--------------------------------------|
| `$value`        | **mixed** | Value to sanitize.                   |
| `$remove_links` | **bool**  | Whether anchor tags must be removed. |

***

### get_query_value_sanitizer

Keep anchors in a query value only when the targeted metadata type allows them.

```php
private get_query_value_sanitizer(string $mapped, array $clause): \Closure
```

**Parameters:**

| Parameter | Type       | Description           |
|-----------|------------|-----------------------|
| `$mapped` | **string** | Query parameter name. |
| `$clause` | **array**  | Query clause.         |

***

### prepare_meta

```php
private prepare_meta(mixed $mapped, mixed $request, mixed $query, mixed $mapped_v, mixed $args): mixed
```

**Parameters:**

| Parameter   | Type      | Description |
|-------------|-----------|-------------|
| `$mapped`   | **mixed** |             |
| `$request`  | **mixed** |             |
| `$query`    | **mixed** |             |
| `$mapped_v` | **mixed** |             |
| `$args`     | **mixed** |             |

**Throws:**

- [`Exception`](../../Exception)

***

### sanitize_date_query_value

Restrict a date query clause value to the types WP_Date_Query expects, so no key
can carry a nested sub-query (and its unsanitized 'relation') into the SQL.

```php
private sanitize_date_query_value(string $key, mixed $value): mixed|null
```

**Parameters:**

| Parameter | Type       | Description                                  |
|-----------|------------|----------------------------------------------|
| `$key`    | **string** | Date query key (year, before, compare, ...). |
| `$value`  | **mixed**  | Value sent in the request.                   |

**Return Value:**

The sanitized value, or null to drop the key.

***

### sanitize_tax_query_value

Restrict a tax_query clause 'operator'/'relation' to a known allowlist, so an array value
(which would fatal in WP_Tax_Query's strtoupper()) never reaches the query.

```php
private sanitize_tax_query_value(string $key, mixed $value): string|null
```

**Parameters:**

| Parameter | Type       | Description                               |
|-----------|------------|-------------------------------------------|
| `$key`    | **string** | Tax query key ('operator' or 'relation'). |
| `$value`  | **mixed**  | Value sent in the request.                |

**Return Value:**

The uppercased value if allowed, or null to drop the key.

***

### contains_array

```php
protected contains_array(mixed $array, mixed $query): bool
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$array`  | **mixed** |             |
| `$query`  | **mixed** |             |

***

### get_fetch_only_param

Return the fetch_only param

```php
public get_fetch_only_param(): array|void
```

***

### get_wp_query_params

Return the common params

```php
public get_wp_query_params(): array|void
```

***

### get_meta_queries_params

Return the common meta, date and tax queries params

```php
protected get_meta_queries_params(): array
```

***

### get_repository_schema

```php
public get_repository_schema(\Tainacan\Repositories\Repository $repository): mixed
```

**Parameters:**

| Parameter     | Type                                  | Description |
|---------------|---------------------------------------|-------------|
| `$repository` | **\Tainacan\Repositories\Repository** |             |

***

### get_permissions_schema

Returns a schema definition for permission-related object properties.

```php
protected get_permissions_schema(): array
```

This helper builds a schema object describing whether the current user
can edit or delete the object, including the context in which the
permissions apply. It is used for documenting API endpoints and for
client-side validation.

**Return Value:**

The schema definition.

***

### get_base_properties_schema

```php
public get_base_properties_schema(): mixed
```

***

### get_schema

```php
protected get_schema(): mixed
```

* This method is **abstract**.
***

### get_list_schema

```php
public get_list_schema(): mixed
```

***

### tainacan_sanitize_post_statuses

Sanitizes and validates a list of post statuses for use in REST requests.

```php
public tainacan_sanitize_post_statuses(string|array $statuses, \WP_REST_Request $request, string $parameter): array|\WP_Error
```

Accepts a list of status slugs (string or array). If it contains 'any',
returns all non-internal post statuses. Otherwise, validates each
status against those allowed by get_post_stati(); returns WP_Error if any
status is invalid.

**Parameters:**

| Parameter    | Type                 | Description                                                    |
|--------------|----------------------|----------------------------------------------------------------|
| `$statuses`  | **string\|array**    | List of statuses (comma-separated string or array of slugs).   |
| `$request`   | **\WP_REST_Request** | REST request object (not used in the current logic).           |
| `$parameter` | **string**           | Parameter name in the request (not used in the current logic). |

**Return Value:**

Array of valid status slugs or WP_Error if any status is not allowed.

***

### validate_array_fields

Reject named fields that are present in a decoded JSON body but are not arrays.

```php
protected validate_array_fields(mixed $body, array $fields): true|\WP_REST_Response
```

JSON bodies read via get_body() bypass REST schema type checks when
Content-Type is not application/json (for example text/plain).

**Parameters:**

| Parameter | Type      | Description                                   |
|-----------|-----------|-----------------------------------------------|
| `$body`   | **mixed** | Decoded request body or nested object.        |
| `$fields` | **array** | Field names that must be arrays when present. |

***

### get_param_schema

Returns a single schema property definition for a field.

```php
protected get_param_schema(string $param_name, array $properties): array
```

The return value is keyed by the field name so it can be safely merged
into an object schema's `properties` map via `array_merge()`. Each call
therefore contributes one distinct property instead of overwriting the
shared `title`/`description`/`type` keys (which previously caused every
merged property except the last one to be lost).

**Parameters:**

| Parameter     | Type       | Description                      |
|---------------|------------|----------------------------------|
| `$param_name` | **string** | The name of the parameter.       |
| `$properties` | **array**  | The properties of the parameter. |

**Return Value:**

A single-entry map of field name => property schema.

***

### get_paginated_list_schema

Returns a schema definition for paginated list responses.

```php
protected get_paginated_list_schema(): array
```

This helper builds a schema object describing the structure of paginated
list responses returned by the API. It includes fields for the total
number of items, total number of pages, the current page number, the
number of items per page, and the array of items.

**Return Value:**

The schema definition.

***

### prepare_paginated_response

Prepares a paginated response with the standard total headers.

```php
protected prepare_paginated_response(array $data, int $total, int $total_pages, int $per_page, \WP_REST_Response|null $response = null): \WP_REST_Response
```

Sets X-WP-Total, X-WP-TotalPages, and X-WP-ItemsPerPage. It is designed
to work with the get_paginated_list_schema() method.

**Parameters:**

| Parameter      | Type                        | Description                              |
|----------------|-----------------------------|------------------------------------------|
| `$data`        | **array**                   | The data to include in the response.     |
| `$total`       | **int**                     | Total number of items.                   |
| `$total_pages` | **int**                     | Total number of pages.                   |
| `$per_page`    | **int**                     | Number of items per page.                |
| `$response`    | **\WP_REST_Response\|null** | Optional. The response object to modify. |

**Return Value:**

The paginated response.

***
