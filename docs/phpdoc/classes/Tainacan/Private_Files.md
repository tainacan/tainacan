# Private_Files

Handles private file management for Tainacan.

Provides methods for managing private file uploads, access control,
and file organization within Tainacan collections and items.

***

* Full name: `\Tainacan\Private_Files`

## Class Diagram

```mermaid
classDiagram
    direction TB
    class Private_Files {
        +dir_separator : string
        -fixed_upload_item_id : int
        #init()
        +pre_tainacan_upload(blob, filename, post_id)
        +post_tainacan_upload(attach_id, attach_data, post_id)
        +pre_upload(file)
        +post_upload(fileinfo)
        +get_items_uploads_folder()
        +get_private_folder_prefix()
        +with_fixed_upload_item(item_id, upload)
        +change_upload_dir(path)
        +$get_file_response_headers(file)
        +template_redirect()
        +image_get_intermediate_size(data, post_id, size)
        +wp_get_attachment_url(url, post_id)
        +rename_item_and_collection_folder_path(obj, permanent_delete)
        +bulk_edit(status, group, select_query, query)
        +$add_htaccess_rules()
    }
```

## Properties

### dir_separator

Directory separator for file paths.

```php
public string $dir_separator
```

***

### fixed_upload_item_id

Upload destination fixed by the server, or null when there is none.

```php
private int|null $fixed_upload_item_id
```

Holds an item ID, or 0 for the default WordPress uploads folder.

***

## Methods

### init

Initializes the private files functionality.

```php
protected init(): void
```

Sets up WordPress hooks for file upload handling, access control,
and template redirection for private files.

***

### pre_tainacan_upload

Handles pre-upload processing for Tainacan attachments.

```php
public pre_tainacan_upload(mixed $blob, string $filename, int $post_id): void
```

**Parameters:**

| Parameter   | Type       | Description    |
|-------------|------------|----------------|
| `$blob`     | **mixed**  | The file data. |
| `$filename` | **string** | The filename.  |
| `$post_id`  | **int**    | The post ID.   |

***

### post_tainacan_upload

Handles post-upload processing for Tainacan attachments.

```php
public post_tainacan_upload(int $attach_id, array $attach_data, int $post_id): void
```

**Parameters:**

| Parameter      | Type      | Description          |
|----------------|-----------|----------------------|
| `$attach_id`   | **int**   | The attachment ID.   |
| `$attach_data` | **array** | The attachment data. |
| `$post_id`     | **int**   | The post ID.         |

***

### pre_upload

Adds a filter to the upload_dir hook when uploading a new file

```php
public pre_upload(mixed $file): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$file`   | **mixed** |             |

***

### post_upload

Removes a filter to the upload_dir hook after uploading a new file

```php
public post_upload(mixed $fileinfo): mixed
```

**Parameters:**

| Parameter   | Type      | Description |
|-------------|-----------|-------------|
| `$fileinfo` | **mixed** |             |

***

### get_items_uploads_folder

Gets the base directory inside the uploads folder where
attachments and documents for items will be uploaded

```php
public get_items_uploads_folder(): string
```

**Return Value:**

The folder name

***

### get_private_folder_prefix

Gets the directory prefix to be added to folders holding
attachments and documents for private items or collections

```php
public get_private_folder_prefix(): string
```

**Return Value:**

The folder prefix

***

### with_fixed_upload_item

Runs an upload with its destination fixed by the server.

```php
public with_fixed_upload_item(int $item_id, callable $upload): mixed
```

change_upload_dir() normally reads the item from the post_id or post
request parameters. An endpoint open to anonymous users must not let the
request choose the folder, because a file meant for a draft item could
be stored in a public one.

**Parameters:**

| Parameter  | Type         | Description                                                             |
|------------|--------------|-------------------------------------------------------------------------|
| `$item_id` | **int**      | Item that owns the file, or 0 for the default WordPress uploads folder. |
| `$upload`  | **callable** | Function that does the upload.                                          |

**Return Value:**

The return value of $upload.

***

### change_upload_dir

Change the upload directory for items attachments and documents

```php
public change_upload_dir(mixed $path): mixed
```

It replaces the default WordPress strucutre, which is YYYY/MM/file
with a path containing the collection id and the item id inside the @see get_items_uploads_folder():
ex: * tainacan-items/$collection_id/$item_id

It also add a prefix in the folder name of private items or collections:
tainacan-items/$collection_id/_x_$item_id ($item_id is a private item)

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$path`   | **mixed** |             |

***

### get_file_response_headers

Headers that describe a private file by its extension, never by its contents.

```php
public static get_file_response_headers(string $file): array
```

A type sniffed from the contents would send a file holding HTML as
text/html whatever its name. The type comes from the extension instead,
the browser is told not to sniff, and only images (not SVG), audio,
video and PDF are shown inline. Every other file is downloaded. Except
for PDF, which browsers cannot display in a sandboxed document, the
response is sandboxed so it cannot run scripts on the site's origin.

* This method is **static**.
**Parameters:**

| Parameter | Type       | Description                    |
|-----------|------------|--------------------------------|
| `$file`   | **string** | Path to the file being served. |

**Return Value:**

Header values keyed by header name.

***

### template_redirect

```php
public template_redirect(): mixed
```

***

### image_get_intermediate_size

Filters the image_get_intermediate_size hook to strip out the
private uploads folder prefix from the attachments URLs

```php
public image_get_intermediate_size(mixed $data, mixed $post_id, mixed $size): mixed
```

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$data`    | **mixed** |             |
| `$post_id` | **mixed** |             |
| `$size`    | **mixed** |             |

***

### wp_get_attachment_url

Filters the wp_get_attachment_url hook to strip out the
private uploads folder prefix from the attachments URLs

```php
public wp_get_attachment_url(mixed $url, mixed $post_id): mixed
```

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$url`     | **mixed** |             |
| `$post_id` | **mixed** |             |

***

### rename_item_and_collection_folder_path

When an item or collection is saved, it checks if the status was changed and
if the items upload directory must be renamed to add or remove the
private folder prefix

```php
public rename_item_and_collection_folder_path(mixed $obj, mixed $permanent_delete = false): mixed
```

TODO: when deleting an item or collection, the folder must be deleted. However this is challenging because
we need to build the path with information that may not be available after the deletion.

**Parameters:**

| Parameter           | Type      | Description |
|---------------------|-----------|-------------|
| `$obj`              | **mixed** |             |
| `$permanent_delete` | **mixed** |             |

***

### bulk_edit

Rename all folders from items after a bulk edit operation move their statuses

```php
public bulk_edit(mixed $status, mixed $group, mixed $select_query, mixed $query): mixed
```

TODO: In the upcoming bulk edit refactor this must be handled as there are performance issues

**Parameters:**

| Parameter       | Type      | Description |
|-----------------|-----------|-------------|
| `$status`       | **mixed** |             |
| `$group`        | **mixed** |             |
| `$select_query` | **mixed** |             |
| `$query`        | **mixed** |             |

***

### add_htaccess_rules

Function to add rules to [upload_dir]/tainacan/.htaccess

```php
public static add_htaccess_rules(): mixed
```

This function is used as callback for the register_activation_hook

* This method is **static**.
***

## Inherited methods

### get_instance

```php
public static get_instance(): mixed
```

* This method is **static**.
***

### __construct

```php
private __construct(): mixed
```

***
