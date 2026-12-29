# URL

Class TainacanMetadatumType

***

* Full name: `\Tainacan\Metadata_Types\URL`
* Parent class: [`\Tainacan\Metadata_Types\Metadata_Type`](./Metadata_Type)

## Class Diagram

```mermaid
classDiagram
    direction TB
    class URL {
        +__construct()
        +get_form_labels()
        +get_value_as_html(item_metadata)
        +get_single_value_as_html(value)
        +get_value_as_string(item_metadata)
        +validate(item_metadata)
        -get_allowed_url_protocols()
        -is_allowed_url(url)
        -parse_url_value(value)
        -escape_allowed_url(url)
    }
```

## Methods

### __construct

```php
public __construct(): mixed
```

***

### get_form_labels

allow i18n from messages

```php
public get_form_labels(): mixed
```

***

### get_value_as_html

Get the value as a HTML string with links

```php
public get_value_as_html(\Tainacan\Entities\Item_Metadata_Entity $item_metadata): string
```

**Parameters:**

| Parameter        | Type                                        | Description |
|------------------|---------------------------------------------|-------------|
| `$item_metadata` | **\Tainacan\Entities\Item_Metadata_Entity** |             |

***

### get_single_value_as_html

Get the a single value as a HTML string with links

```php
public get_single_value_as_html(mixed $value): string
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$value`  | **mixed** |             |

***

### get_value_as_string

Get the value as a HTML string with links

```php
public get_value_as_string(\Tainacan\Entities\Item_Metadata_Entity $item_metadata): string
```

**Parameters:**

| Parameter        | Type                                        | Description |
|------------------|---------------------------------------------|-------------|
| `$item_metadata` | **\Tainacan\Entities\Item_Metadata_Entity** |             |

***

### validate

Checks if the value passed is a valid URL or markdown link

```php
public validate(\Tainacan\Entities\Item_Metadata_Entity $item_metadata): bool
```

Values stored before this rule existed are checked too. Item::validate() checks every
metadatum of the item, so an item holding such a value cannot be saved, including by
bulk edit, until the URL is corrected. Until then, the value is rendered as plain text.

**Parameters:**

| Parameter        | Type                                        | Description |
|------------------|---------------------------------------------|-------------|
| `$item_metadata` | **\Tainacan\Entities\Item_Metadata_Entity** |             |

***

### get_allowed_url_protocols

Protocols accepted in URL metadata.

```php
private get_allowed_url_protocols(): string[]
```

***

### is_allowed_url

Whether a URL uses an allowed scheme, or the www. form already accepted by this type.

```php
private is_allowed_url(mixed $url): bool
```

**Parameters:**

| Parameter | Type      | Description    |
|-----------|-----------|----------------|
| `$url`    | **mixed** | URL candidate. |

***

### parse_url_value

Parse a stored value as a whole URL or a whole Markdown link.

```php
private parse_url_value(mixed $value): array|null
```

**Parameters:**

| Parameter | Type      | Description   |
|-----------|-----------|---------------|
| `$value`  | **mixed** | Stored value. |

**Return Value:**

Label and URL, or null when the value is not allowed. The label is null for a bare URL.

***

### escape_allowed_url

Escape an allowed URL for an HTML attribute.

```php
private escape_allowed_url(string $url): string
```

**Parameters:**

| Parameter | Type       | Description    |
|-----------|------------|----------------|
| `$url`    | **string** | URL to escape. |

**Return Value:**

Escaped URL, or an empty string when the URL is not allowed.

***

## Inherited methods

### __construct

```php
public __construct(): mixed
```

***

### validate

```php
public validate(\Tainacan\Entities\Item_Metadata_Entity $item_metadata): mixed
```

**Parameters:**

| Parameter        | Type                                        | Description |
|------------------|---------------------------------------------|-------------|
| `$item_metadata` | **\Tainacan\Entities\Item_Metadata_Entity** |             |

***

### get_related_mapped_prop

```php
public get_related_mapped_prop(): mixed
```

***

### set_related_mapped_prop

```php
public set_related_mapped_prop(mixed $related_mapped_prop): mixed
```

**Parameters:**

| Parameter              | Type      | Description |
|------------------------|-----------|-------------|
| `$related_mapped_prop` | **mixed** |             |

***

### get_validation_errors

```php
public get_validation_errors(): mixed
```

***

### get_primitive_type

```php
public get_primitive_type(): mixed
```

***

### set_primitive_type

```php
public set_primitive_type(mixed $primitive_type): mixed
```

**Parameters:**

| Parameter         | Type      | Description |
|-------------------|-----------|-------------|
| `$primitive_type` | **mixed** |             |

***

### get_errors

```php
public get_errors(): mixed
```

***

### get_component

```php
public get_component(): mixed
```

***

### set_component

```php
public set_component(mixed $component): mixed
```

**Parameters:**

| Parameter    | Type      | Description |
|--------------|-----------|-------------|
| `$component` | **mixed** |             |

***

### get_form_component

```php
public get_form_component(): mixed
```

***

### set_form_component

```php
public set_form_component(mixed $form_component): mixed
```

**Parameters:**

| Parameter         | Type      | Description |
|-------------------|-----------|-------------|
| `$form_component` | **mixed** |             |

***

### get_preview_template

```php
public get_preview_template(): mixed
```

***

### set_preview_template

```php
public set_preview_template(mixed $preview_template): mixed
```

**Parameters:**

| Parameter           | Type      | Description |
|---------------------|-----------|-------------|
| `$preview_template` | **mixed** |             |

***

### get_name

```php
public get_name(): mixed
```

***

### set_name

```php
public set_name(mixed $name): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$name`   | **mixed** |             |

***

### get_description

```php
public get_description(): mixed
```

***

### set_description

```php
public set_description(mixed $description): mixed
```

**Parameters:**

| Parameter      | Type      | Description |
|----------------|-----------|-------------|
| `$description` | **mixed** |             |

***

### add_error

```php
public add_error(mixed $msg): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$msg`    | **mixed** |             |

***

### set_options

```php
public set_options(mixed $options): mixed
```

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$options` | **mixed** |             |

***

### set_default_options

```php
public set_default_options(array $options): mixed
```

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$options` | **array** |             |

***

### get_options

Gets the options for this metadatum types, including default values for options
that were not set yet.

```php
public get_options(): array
```

**Return Value:**

Metadatum type options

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

### get_options_as_html

Gets print-ready version of the options list in html

```php
public get_options_as_html(): string
```

Checks if at least one option exists, otherwise return an empty string

**Return Value:**

An html content with labels and values for the options or an empty string

***

### get_form_labels

allow i18n from messages

```php
public get_form_labels(): mixed
```

***

### form

generate the metadata for this metadatum type

```php
public form(): mixed
```

***

### validate_options

Validates the options Array

```php
public validate_options(\Tainacan\Entities\Metadatum $metadatum): true|array
```

This method should be declared by each metadatum type sub classes

**Parameters:**

| Parameter    | Type                             | Description                                   |
|--------------|----------------------------------|-----------------------------------------------|
| `$metadatum` | **\Tainacan\Entities\Metadatum** | The metadatum object that is beeing validated |

**Return Value:**

True if optinos are valid. If invalid, returns an array where keys are the metadatum keys and values are error messages.

***

### get_core

```php
public get_core(): mixed
```

***

### set_core

```php
public set_core(mixed $core): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$core`   | **mixed** |             |

***

### get_repository

```php
public get_repository(): mixed
```

***

### set_repository

```php
public set_repository(mixed $repository): mixed
```

**Parameters:**

| Parameter     | Type      | Description |
|---------------|-----------|-------------|
| `$repository` | **mixed** |             |

***

### get_sortable

```php
public get_sortable(): mixed
```

***

### set_sortable

```php
public set_sortable(mixed $sortable): mixed
```

**Parameters:**

| Parameter   | Type      | Description |
|-------------|-----------|-------------|
| `$sortable` | **mixed** |             |

***

### get_manage_multiple_input

```php
public get_manage_multiple_input(): mixed
```

***

### set_manage_multiple_input

```php
public set_manage_multiple_input(mixed $manage_multiple_input): mixed
```

**Parameters:**

| Parameter                | Type      | Description |
|--------------------------|-----------|-------------|
| `$manage_multiple_input` | **mixed** |             |

***

### allows_links

Whether stored values and queries for this type may keep anchor tags.

```php
public allows_links(): bool
```

***

### get_slug

Gets a slug based on the class name to represent the metadata type

```php
public get_slug(): mixed
```

***

### _toArray

```php
public _toArray(): mixed
```

***

### make_clickable_links

```php
public static make_clickable_links(mixed $text): string
```

* This method is **static**.
**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$text`   | **mixed** |             |

**Return Value:**

Texts with url's and emails transformed in html tag <a>. It uses WordPress function make_clickable() to do this.

***
