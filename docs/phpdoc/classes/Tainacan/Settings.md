# Settings

Pages is an abstract base class for all Tainacan admin pages.

***

* Full name: `\Tainacan\Settings`
* Parent class: [`\Tainacan\Pages`](./Pages)

## Class Diagram

```mermaid
classDiagram
    direction TB
    class Settings {
        #get_page_slug()
        +init()
        +add_admin_menu()
        +admin_enqueue_css()
        +admin_enqueue_js()
        #get_help_tabs()
        #get_help_sidebar()
        +render_page_content()
        +settings_init()
        +create_tainacan_setting(args)
        +tainacan_settings_field_callback(args)
        +default_field_callback(args)
        +sanitize_search_match_mode(value)
        +sanitize_document_content_index_max_characters(value)
        +sanitize_datepickers_year_min(value)
        +sanitize_datepickers_year_max(value)
        +search_and_performance_section_description()
        +input_fields_section_description()
        +theme_templates_section_description()
        +items_list_defaults_section_description()
        +repository_items_list_section_description()
        +sanitize_repository_core_display(value)
        +sanitize_repository_core_advanced_search(value)
        +gutenberg_blocks_section_description()
        +sanitize_enabled_blocks(input)
        +print_section_info()
        +tnc_option_recaptch_site_key()
        +tnc_option_recaptch_secret_key()
    }
```

## Constants

| Constant                       | Visibility | Type | Value |
|--------------------------------|------------|------|-------|
| `DATEPICKERS_YEAR_MIN_DEFAULT` | public     |      | -200  |
| `DATEPICKERS_YEAR_MAX_DEFAULT` | public     |      | 50    |

## Methods

### get_page_slug

This method must be implemented, providing a page_slug (page's ID or Slug), used to identify the page in the admin menu.

```php
protected get_page_slug(): string
```

***

### init

init adds WordPress basic admin hooks

```php
public init(): void
```

Registers user meta, check admin menu collapse state and add links to the admin menu.

***

### add_admin_menu

add_admin_menu is called from the 'admin_menu' action and should register whatever menu links the page has.

```php
public add_admin_menu(): void
```

If a page or group of pages is to be listed in the root level of the Tainacan admin, the parent should be
$this->tainacan_root_menu_slug. A child slug then should be defined so that child submenus are added to it
(see class-tainacan-admin for an example). If the page is to be listed in the "Others" menu collapse, the
parent should be $this->tainacan_other_links_slug.

***

### admin_enqueue_css

admin_enqueue_css is called from the 'admin_enqueue_scripts' action only when the page is loaded and should
enqueue the page's CSS using wp_enqueue_script()

```php
public admin_enqueue_css(): void
```

***

### admin_enqueue_js

admin_enqueue_js is called from the 'admin_enqueue_scripts' action only when the page is loaded and should
enqueue the page's JS using wp_enqueue_script()

```php
public admin_enqueue_js(): void
```

***

### get_help_tabs

Returns help tabs for the settings page.

```php
protected get_help_tabs(): array
```

***

### get_help_sidebar

Returns help sidebar content for the settings page.

```php
protected get_help_sidebar(): string
```

***

### render_page_content

render_page_content defines the inner content of the page. It is called from the render_page method, aside the menu.

```php
public render_page_content(): void
```

***

### settings_init

```php
public settings_init(): mixed
```

***

### create_tainacan_setting

Creates a Tainacan setting.

```php
public create_tainacan_setting(array $args): mixed
```

This function registers a new setting field and its associated options in the Tainacan settings page.
It acts as a wrapper for WordPress functions add_settings_field and register_setting.

**Parameters:**

| Parameter | Type      | Description                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                   |
|-----------|-----------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `$args`   | **array** | {
    An array of arguments for creating the setting.

    @type string   $id                The ID or 'slug' of the setting. Will be concatenated with 'tainacan_option_'.
    @type string   $title             The title of the setting, that will appear on the left side of the form.
    @type callable $callback          The callback function for rendering the setting field. Default is 'default_field_callback'.
    @type string   $page              The settings page where the field will be displayed. Default is 'tainacan_settings'.
    @type string   $section           The section of the settings page where the field will be displayed.
    @type string   $class             The CSS class for the setting field. Will be added to the <tr> tag tha contains the field.
    @type string   $type              The type of the setting. Valid values are 'string', 'boolean', 'integer', 'number', 'array', and 'object'. Default is 'string'.
    @type string   $input_type        The input type for the setting field. Valid values are 'text', 'checkbox', 'radio', 'select', 'textarea', 'email', 'url', 'number', 'password', 'hidden', 'color', 'date', 'datetime-local', 'month', 'range', 'search', 'tel', 'time', 'week'. Default is 'text'.
    @type string   $input_attrs       Additional attributes for the input field markup. May be used for passsing, for example, min and max values.
    @type bool     $input_disabled    Whether the input field is disabled. Default is false.
    @type string   $input_inner_html  Inner HTML content for the input field. May be used for setting select <option> elements.
    @type string   $description       Description of the setting, used for help.
    @type callable $sanitize_callback The callback function for sanitizing the setting value. Default is 'sanitize_text_field'.
    @type mixed    $default           The default value of the setting. Will be passed to get_option() if the setting is not set.
    @type string   $label             The label for the setting field.
    @type mixed    $forced_value      A value that overrides the setting value.
} |

***

### tainacan_settings_field_callback

Callback wrapper to allow receiving args in the callback function.

```php
public tainacan_settings_field_callback(mixed $args): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$args`   | **mixed** |             |

***

### default_field_callback

Generic field callback to be used in the create_tainacan_setting function.

```php
public default_field_callback(mixed $args): mixed
```

Renders a basic input field with a description.

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$args`   | **mixed** |             |

***

### sanitize_search_match_mode

Sanitizes the search matching mode setting.

```php
public sanitize_search_match_mode(mixed $value): string
```

**Parameters:**

| Parameter | Type      | Description        |
|-----------|-----------|--------------------|
| `$value`  | **mixed** | Raw setting value. |

***

### sanitize_document_content_index_max_characters

Sanitizes the document content index maximum character length setting.

```php
public sanitize_document_content_index_max_characters(mixed $value): int
```

**Parameters:**

| Parameter | Type      | Description        |
|-----------|-----------|--------------------|
| `$value`  | **mixed** | Raw setting value. |

***

### sanitize_datepickers_year_min

Sanitizes the datepickers minimum year setting, which can not be positive.

```php
public sanitize_datepickers_year_min(mixed $value): int
```

**Parameters:**

| Parameter | Type      | Description        |
|-----------|-----------|--------------------|
| `$value`  | **mixed** | Raw setting value. |

***

### sanitize_datepickers_year_max

Sanitizes the datepickers maximum year setting, which can not be negative.

```php
public sanitize_datepickers_year_max(mixed $value): int
```

**Parameters:**

| Parameter | Type      | Description        |
|-----------|-----------|--------------------|
| `$value`  | **mixed** | Raw setting value. |

***

### search_and_performance_section_description

```php
public search_and_performance_section_description(): mixed
```

***

### input_fields_section_description

```php
public input_fields_section_description(): mixed
```

***

### theme_templates_section_description

```php
public theme_templates_section_description(): mixed
```

***

### items_list_defaults_section_description

```php
public items_list_defaults_section_description(): mixed
```

***

### repository_items_list_section_description

```php
public repository_items_list_section_description(): mixed
```

***

### sanitize_repository_core_display

```php
public sanitize_repository_core_display(mixed $value): string
```

**Parameters:**

| Parameter | Type      | Description        |
|-----------|-----------|--------------------|
| `$value`  | **mixed** | Raw setting value. |

***

### sanitize_repository_core_advanced_search

```php
public sanitize_repository_core_advanced_search(mixed $value): string
```

**Parameters:**

| Parameter | Type      | Description        |
|-----------|-----------|--------------------|
| `$value`  | **mixed** | Raw setting value. |

***

### gutenberg_blocks_section_description

```php
public gutenberg_blocks_section_description(): mixed
```

***

### sanitize_enabled_blocks

Sanitizes the enabled_blocks setting: ensures value is an array of strings and only allows known block slugs.

```php
public sanitize_enabled_blocks(mixed $input): array
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$input`  | **mixed** |             |

***

### print_section_info

```php
public print_section_info(): mixed
```

***

### tnc_option_recaptch_site_key

```php
public tnc_option_recaptch_site_key(): mixed
```

***

### tnc_option_recaptch_secret_key

```php
public tnc_option_recaptch_secret_key(): mixed
```

***

## Inherited methods

### get_available_admin_ui_options

Lists a translatable and grouped version of the available admin ui options

```php
public get_available_admin_ui_options(): array
```

**Return Value:**

of available admin ui options

***

### has_admin_ui_option

```php
public has_admin_ui_option(mixed $option): string
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$option` | **mixed** |             |

**Return Value:**

option value for the given setting

***

### get_svg_icon

```php
public get_svg_icon(mixed $icon_slug): string
```

**Parameters:**

| Parameter    | Type      | Description |
|--------------|-----------|-------------|
| `$icon_slug` | **mixed** |             |

**Return Value:**

icon_slug with that points to the icon file

***

### get_page_slug

This method must be implemented, providing a page_slug (page's ID or Slug), used to identify the page in the admin menu.

```php
protected get_page_slug(): string
```

* This method is **abstract**.
***

### __construct

```php
private __construct(): mixed
```

***

### init

init adds WordPress basic admin hooks

```php
public init(): void
```

Registers user meta, check admin menu collapse state and add links to the admin menu.

***

### load_page

load_page is called from the 'load-$page_suffix' action and should trigger the load of page's assets.

```php
public load_page(): void
```

In a child class, when registering a page with add_submenu_page, the $page_suffix is returned and can be
used to load the page's assets. This guarantees that the body class and the assets are only loaded when the
user visits the respective page.

***

### add_admin_menu

add_admin_menu is called from the 'admin_menu' action and should register whatever menu links the page has.

```php
public add_admin_menu(): void
```

If a page or group of pages is to be listed in the root level of the Tainacan admin, the parent should be
$this->tainacan_root_menu_slug. A child slug then should be defined so that child submenus are added to it
(see class-tainacan-admin for an example). If the page is to be listed in the "Others" menu collapse, the
parent should be $this->tainacan_other_links_slug.

***

### get_help_tabs

Returns the help tabs to be added to the current admin screen.

```php
protected get_help_tabs(): array
```

***

### get_help_sidebar

Returns the help sidebar content for the current admin screen.

```php
protected get_help_sidebar(): string
```

***

### add_help_tabs

Adds WordPress help tabs and sidebar to the current admin screen.

```php
protected add_help_tabs(): void
```

***

### admin_enqueue_css

admin_enqueue_css is called from the 'admin_enqueue_scripts' action only when the page is loaded and should
enqueue the page's CSS using wp_enqueue_script()

```php
public admin_enqueue_css(): void
```

***

### admin_enqueue_fonts

admin_enqueue_fonts is called from the 'admin_enqueue_scripts' action only when the page is loaded and should
enqueue the page's fonts using wp_enqueue_script(). This is a default implementation that enqueues the Roboto
as most pages will use this typography

```php
public admin_enqueue_fonts(): mixed
```

***

### admin_enqueue_js

admin_enqueue_js is called from the 'admin_enqueue_scripts' action only when the page is loaded and should
enqueue the page's JS using wp_enqueue_script()

```php
public admin_enqueue_js(): void
```

***

### admin_body_class

admin_body_class is called from the 'admin_body_class' filter and should add the page's class to the body.

```php
public admin_body_class(mixed $classes): void
```

By default, it adds the class 'tainacan-pages-container', responsible to style the default container for
the Tainacan admin pages. If overriden, this class should possibly be added to the returned string if
a sidemenu is desired.

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$classes` | **mixed** |             |

***

### get_admin_js_user_data

get_admin_js_user_data is used to build the user data object that is passed to the JS global object 'tainacan_user'.

```php
public get_admin_js_user_data(): mixed
```

The navigation script, which is enqueued to all admin pages, uses this object to check user capabilities and tweak
user prefs.

***

### get_admin_js_localization_params

get_admin_js_localization_params is used to build the JS tainacan_plugin global object that serves as a
bridge between PHP and JS. Not every page needs it but they can call it to add their own data to the object.

```php
public get_admin_js_localization_params(): array
```

**Return Value:**

Array of settings to be passed to the JS global object 'tainacan_plugin'.

***

### register_user_meta

register_user_meta is called from the 'init' action and defines the tainacan_prefs object as a user meta.

```php
public register_user_meta(): void
```

The tainacan_prefs holds several user defined options such as perpage and orderby preferences.
It is exposed on the users endpoint only in the edit context, so public view responses omit it.
Updates via POST /wp/v2/users/me still return the field.

***

### render_page_content

render_page_content defines the inner content of the page. It is called from the render_page method, aside the menu.

```php
public render_page_content(): void
```

* This method is **abstract**.
***

### render_page

render_page creates the canvas/container where the admin pages will be rendered, adding the navigation menu aside.

```php
public render_page(): void
```

Usually this function is to be passed as a callback to the add_submenu_page function, in each child class.

***

### render_navigation_menu

render_navigation_menu creates the aside navigation menu for the Tainacan admin pages.

```php
public render_navigation_menu(): void
```

Internally, it loops through the submenu global variable to render the menu items.
All submenu registered with the $tainacan_root_menu_slug are considered root links.
They may or may not contain links and submenu items of their slug are rendered as ul/li tags.

***

### render_breadcrumbs

render_breadcrumbs creates the breadrcumbs for the Tainacan admin pages.

```php
public render_breadcrumbs(): void
```

***

### render_navigation_menu_toggler_buttons

Renders buttons for minimizing and collapsing the menu.

```php
public render_navigation_menu_toggler_buttons(): mixed
```

***

### remove_admin_notices

remove_admin_notices removes all admin notices from the admin_notices and all_admin_notices hooks.

```php
public remove_admin_notices(): mixed
```

***

### admin_init_ui_options

admin_init_ui_options is a filter that sets the admin UI options for the current user,
based on his/her role.

```php
public admin_init_ui_options(): mixed
```

***

### admin_add_screen_options

Hooks into WordPress Admin Screen Options to add option
to insert fullscreen mode toggle button.

```php
public admin_add_screen_options(mixed $current, mixed $screen): mixed
```

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$current` | **mixed** |             |
| `$screen`  | **mixed** |             |

***

### register_pages_chunk_translations

Registers the lazy-loaded chunk for this page and sets up its translations.

```php
protected register_pages_chunk_translations(string $name): void
```

Call this from admin_enqueue_js() when the page uses tainacan-pages-common-scripts with a data-module.
The chunk path is ./{name}/js/{name}-main.js, so the built handle is tainacan-chunks-{name}-js-{name}-main.
Translation file resolution is handled by the load_script_translation_file filter in tainacan-utils.

**Parameters:**

| Parameter | Type       | Description                                                                                          |
|-----------|------------|------------------------------------------------------------------------------------------------------|
| `$name`   | **string** | The module name (e.g. 'roles', 'admin'), matching the data-module value and the folder under views/. |

***

### get_instance

```php
public static get_instance(): mixed
```

* This method is **static**.
***
