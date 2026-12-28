# REST_Items_Controller

REST API controller for managing Tainacan items.

Handles all REST API endpoints for item operations including
creation, updates, deletion, and querying of items within collections.

***

* Full name: `\Tainacan\API\EndPoints\REST_Items_Controller`
* Parent class: [`\Tainacan\API\REST_Controller`](../REST_Controller)

## Class Diagram

```mermaid
classDiagram
    direction TB
    class REST_Items_Controller {
        -items_repository : mixed
        -item : mixed
        -item_metadata : mixed
        -collections_repository : mixed
        -metadatum_repository : mixed
        -terms_repository : mixed
        -filters_repository : mixed
        -taxonomies_repository : mixed
        -related_item_edit_context_filter_added : bool
        -new_terms_ids : mixed
        +__construct()
        +init_objects()
        +register_routes()
        -add_metadata_to_item(item_object, item_array, args)
        -prime_items_attachments_cache(posts)
        +get_context_edit(item)
        +prepare_item_for_response(item, request)
        +get_item(request)
        +get_item_attachments(request)
        -prepare_filters_arguments(args, collection_id, ignore_filter_arguments)
        +get_items(request)
        +get_item_permissions_check(request)
        +get_item_attachments_permissions_check(request)
        +get_items_permissions_check(request)
        -get_items_permissions_check_for_taxonomy(taxonomies)
        +prepare_item_for_database(request)
        +create_item(request)
        +create_item_permissions_check(request)
        +delete_item(request)
        +delete_item_permissions_check(request)
        +update_item(request)
        +update_item_permissions_check(request)
        +extract_document_content_index(request)
        -add_document_content_index_truncation_to_response(response)
        +duplicate_item(request)
        -submission_item_metadata(item_metadata, request)
        -submission_process_terms(value, taxonomy)
        -submission_rollback_new_terms()
        -remove_submitted_attachment_references(item)
        -get_submission_thumbnail_from_document(item)
        +submission_item(request)
        -get_submission_thumbnail_mimes()
        -submission_upload_matches_type(file, mimes)
        -submission_thumbnail_is_image(file)
        +submission_item_finish(request)
        +submission_item_permissions_check(request)
        -submission_item_check_recaptcha(request)
        +get_endpoint_args_for_item_schema(method)
        +get_wp_query_params()
        -get_default_search_sentence()
        +process_request_filters(args)
        +get_attachments_schema()
        +get_list_schema()
        +get_schema()
    }
```

## Properties

### items_repository

```php
private $items_repository
```

***

### item

```php
private $item
```

***

### item_metadata

```php
private $item_metadata
```

***

### collections_repository

```php
private $collections_repository
```

***

### metadatum_repository

```php
private $metadatum_repository
```

***

### terms_repository

```php
private $terms_repository
```

***

### filters_repository

```php
private $filters_repository
```

***

### taxonomies_repository

```php
private $taxonomies_repository
```

***

### related_item_edit_context_filter_added

Whether the filter that adds the edit context to related items was already
registered in this request. It must be registered once, not once per item.

```php
private bool $related_item_edit_context_filter_added
```

***

### new_terms_ids

```php
private $new_terms_ids
```

***

## Methods

### __construct

REST_Items_Controller constructor.

```php
public __construct(): mixed
```

Define the namespace, rest base and instantiate your attributes.

***

### init_objects

Initialize objects after post_type register

```php
public init_objects(): mixed
```

***

### register_routes

Register items routes, and their endpoints

```php
public register_routes(): mixed
```

***

### add_metadata_to_item

```php
private add_metadata_to_item(mixed $item_object, mixed $item_array, array $args = []): mixed
```

**Parameters:**

| Parameter      | Type      | Description |
|----------------|-----------|-------------|
| `$item_object` | **mixed** |             |
| `$item_array`  | **mixed** |             |
| `$args`        | **array** |             |

***

### prime_items_attachments_cache

Loads, in a single query, the attachments used by the items of a page.

```php
private prime_items_attachments_cache(array $posts): void
```

Each item may point to one attachment as its document and another as its
thumbnail. Reading them item by item (get_post_mime_type(),
wp_get_attachment_image_src()) costs one query per item when there is no
persistent object cache. The item metadata is already cached by WP_Query.

**Parameters:**

| Parameter | Type      | Description                        |
|-----------|-----------|------------------------------------|
| `$posts`  | **array** | Posts returned by the items query. |

***

### get_context_edit

```php
public get_context_edit(\Tainacan\Entities\Item $item): array
```

**Parameters:**

| Parameter | Type                        | Description |
|-----------|-----------------------------|-------------|
| `$item`   | **\Tainacan\Entities\Item** | \|int       |

***

### prepare_item_for_response

```php
public prepare_item_for_response(mixed $item, \WP_REST_Request $request): mixed|string|void|\WP_Error|\WP_REST_Response
```

**Parameters:**

| Parameter  | Type                 | Description |
|------------|----------------------|-------------|
| `$item`    | **mixed**            |             |
| `$request` | **\WP_REST_Request** |             |

***

### get_item

```php
public get_item(\WP_REST_Request $request): \WP_Error|\WP_REST_Response
```

**Parameters:**

| Parameter  | Type                 | Description |
|------------|----------------------|-------------|
| `$request` | **\WP_REST_Request** |             |

***

### get_item_attachments

```php
public get_item_attachments(\WP_REST_Request $request): \WP_Error|\WP_REST_Response
```

**Parameters:**

| Parameter  | Type                 | Description |
|------------|----------------------|-------------|
| `$request` | **\WP_REST_Request** |             |

***

### prepare_filters_arguments

```php
private prepare_filters_arguments(array $args, mixed $collection_id = false, mixed $ignore_filter_arguments = []): array
```

**Parameters:**

| Parameter                  | Type      | Description                 |
|----------------------------|-----------|-----------------------------|
| `$args`                    | **array** | — array of query arguments. |
| `$collection_id`           | **mixed** |                             |
| `$ignore_filter_arguments` | **mixed** |                             |

**Throws:**

- [`Exception`](../../../Exception)

***

### get_items

```php
public get_items(\WP_REST_Request $request): \WP_Error|\WP_REST_Response
```

**Parameters:**

| Parameter  | Type                 | Description |
|------------|----------------------|-------------|
| `$request` | **\WP_REST_Request** |             |

**Throws:**

- [`Exception`](../../../Exception)

***

### get_item_permissions_check

```php
public get_item_permissions_check(\WP_REST_Request $request): bool|\WP_Error
```

**Parameters:**

| Parameter  | Type                 | Description |
|------------|----------------------|-------------|
| `$request` | **\WP_REST_Request** |             |

***

### get_item_attachments_permissions_check

```php
public get_item_attachments_permissions_check(\WP_REST_Request $request): bool|\WP_Error
```

**Parameters:**

| Parameter  | Type                 | Description |
|------------|----------------------|-------------|
| `$request` | **\WP_REST_Request** |             |

***

### get_items_permissions_check

```php
public get_items_permissions_check(\WP_REST_Request $request): bool|\WP_Error
```

**Parameters:**

| Parameter  | Type                 | Description |
|------------|----------------------|-------------|
| `$request` | **\WP_REST_Request** |             |

***

### get_items_permissions_check_for_taxonomy

```php
private get_items_permissions_check_for_taxonomy(mixed $taxonomies): mixed
```

**Parameters:**

| Parameter     | Type      | Description |
|---------------|-----------|-------------|
| `$taxonomies` | **mixed** |             |

***

### prepare_item_for_database

```php
public prepare_item_for_database(\WP_REST_Request $request): object|\Tainacan\Entities\Item|\WP_Error
```

**Parameters:**

| Parameter  | Type                 | Description |
|------------|----------------------|-------------|
| `$request` | **\WP_REST_Request** |             |

**Throws:**

- [`Exception`](../../../Exception)

***

### create_item

```php
public create_item(\WP_REST_Request $request): \WP_Error|\WP_REST_Response
```

**Parameters:**

| Parameter  | Type                 | Description |
|------------|----------------------|-------------|
| `$request` | **\WP_REST_Request** |             |

**Throws:**

- [`Exception`](../../../Exception)

***

### create_item_permissions_check

```php
public create_item_permissions_check(\WP_REST_Request $request): bool|\WP_Error
```

**Parameters:**

| Parameter  | Type                 | Description |
|------------|----------------------|-------------|
| `$request` | **\WP_REST_Request** |             |

**Throws:**

- [`Exception`](../../../Exception)

***

### delete_item

```php
public delete_item(\WP_REST_Request $request): \WP_Error|\WP_REST_Response
```

**Parameters:**

| Parameter  | Type                 | Description |
|------------|----------------------|-------------|
| `$request` | **\WP_REST_Request** |             |

***

### delete_item_permissions_check

```php
public delete_item_permissions_check(\WP_REST_Request $request): bool|\WP_Error
```

**Parameters:**

| Parameter  | Type                 | Description |
|------------|----------------------|-------------|
| `$request` | **\WP_REST_Request** |             |

**Throws:**

- [`Exception`](../../../Exception)

***

### update_item

```php
public update_item(\WP_REST_Request $request): \WP_Error|\WP_REST_Response
```

**Parameters:**

| Parameter  | Type                 | Description |
|------------|----------------------|-------------|
| `$request` | **\WP_REST_Request** |             |

***

### update_item_permissions_check

```php
public update_item_permissions_check(\WP_REST_Request $request): bool|\WP_Error
```

**Parameters:**

| Parameter  | Type                 | Description |
|------------|----------------------|-------------|
| `$request` | **\WP_REST_Request** |             |

**Throws:**

- [`Exception`](../../../Exception)

***

### extract_document_content_index

```php
public extract_document_content_index(\WP_REST_Request $request): \WP_Error|\WP_REST_Response
```

**Parameters:**

| Parameter  | Type                 | Description |
|------------|----------------------|-------------|
| `$request` | **\WP_REST_Request** |             |

***

### add_document_content_index_truncation_to_response

Adds truncation warning fields to an API response array.

```php
private add_document_content_index_truncation_to_response(array $response): array
```

**Parameters:**

| Parameter   | Type      | Description    |
|-------------|-----------|----------------|
| `$response` | **array** | Response data. |

***

### duplicate_item

```php
public duplicate_item(\WP_REST_Request $request): \WP_Error|\WP_REST_Response
```

**Parameters:**

| Parameter  | Type                 | Description |
|------------|----------------------|-------------|
| `$request` | **\WP_REST_Request** |             |

***

### submission_item_metadata

```php
private submission_item_metadata(\Tainacan\Entities\Item_Metadata_Entity& $item_metadata, mixed $request): mixed
```

**Parameters:**

| Parameter        | Type                                        | Description |
|------------------|---------------------------------------------|-------------|
| `$item_metadata` | **\Tainacan\Entities\Item_Metadata_Entity** |             |
| `$request`       | **mixed**                                   |             |

***

### submission_process_terms

```php
private submission_process_terms(mixed $value, mixed $taxonomy): mixed
```

**Parameters:**

| Parameter   | Type      | Description |
|-------------|-----------|-------------|
| `$value`    | **mixed** |             |
| `$taxonomy` | **mixed** |             |

***

### submission_rollback_new_terms

```php
private submission_rollback_new_terms(): mixed
```

***

### remove_submitted_attachment_references

Drops references to existing attachments from a submitted item.

```php
private remove_submitted_attachment_references(\Tainacan\Entities\Item $item): void
```

Anonymous users can submit items, so an attachment may only come from a
file uploaded in the finish step, never from an ID in the request. This
works on the entity, not on the request keys, because Entity::set() calls
the setters by name and PHP method names are case-insensitive.

**Parameters:**

| Parameter | Type                        | Description                  |
|-----------|-----------------------------|------------------------------|
| `$item`   | **\Tainacan\Entities\Item** | Item built from the request. |

***

### get_submission_thumbnail_from_document

Gets a submission's thumbnail from its document.

```php
private get_submission_thumbnail_from_document(\Tainacan\Entities\Item $item): array{0: int|null, 1: bool}
```

**Parameters:**

| Parameter | Type                        | Description      |
|-----------|-----------------------------|------------------|
| `$item`   | **\Tainacan\Entities\Item** | Submission item. |

**Return Value:**

Thumbnail ID, and whether this call created the attachment.

***

### submission_item

```php
public submission_item(mixed $request): mixed
```

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$request` | **mixed** |             |

***

### get_submission_thumbnail_mimes

Image MIME types accepted as a submission thumbnail.

```php
private get_submission_thumbnail_mimes(): array
```

SVG is left out even when a site allows it, because a thumbnail is rendered
as an image and SVG can carry script.

***

### submission_upload_matches_type

Whether an uploaded file's contents match an allowed extension.

```php
private submission_upload_matches_type(array $file, array|null $mimes = null): bool
```

**Parameters:**

| Parameter | Type            | Description                                                             |
|-----------|-----------------|-------------------------------------------------------------------------|
| `$file`   | **array**       | One $_FILES-style entry.                                                |
| `$mimes`  | **array\|null** | Allowed MIME types keyed by extension regex, or null for the site list. |

***

### submission_thumbnail_is_image

Whether a submission thumbnail is a real image of an allowed type.

```php
private submission_thumbnail_is_image(array $file): bool
```

**Parameters:**

| Parameter | Type      | Description              |
|-----------|-----------|--------------------------|
| `$file`   | **array** | One $_FILES-style entry. |

***

### submission_item_finish

```php
public submission_item_finish(mixed $request): mixed
```

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$request` | **mixed** |             |

***

### submission_item_permissions_check

```php
public submission_item_permissions_check(mixed $request): mixed
```

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$request` | **mixed** |             |

***

### submission_item_check_recaptcha

```php
private submission_item_check_recaptcha(mixed $request): mixed
```

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$request` | **mixed** |             |

***

### get_endpoint_args_for_item_schema

```php
public get_endpoint_args_for_item_schema(string $method = null): array|mixed
```

**Parameters:**

| Parameter | Type       | Description |
|-----------|------------|-------------|
| `$method` | **string** |             |

***

### get_wp_query_params

Return the common params

```php
public get_wp_query_params(): array|void
```

***

### get_default_search_sentence

Default value for the sentence query var on items search requests.

```php
private get_default_search_sentence(): bool
```

***

### process_request_filters

```php
public process_request_filters(mixed $args): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$args`   | **mixed** |             |

***

### get_attachments_schema

```php
public get_attachments_schema(): mixed
```

***

### get_list_schema

```php
public get_list_schema(): mixed
```

***

### get_schema

```php
public get_schema(): mixed
```

***

## Inherited methods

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

- [`Exception`](../../../Exception)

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
