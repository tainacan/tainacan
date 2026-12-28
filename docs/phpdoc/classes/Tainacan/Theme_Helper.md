# Theme_Helper

Theme helper class for Tainacan.

Provides theme integration functionality including template overrides,
view modes, template tags, and theme compatibility features.

***

* Full name: `\Tainacan\Theme_Helper`

## Class Diagram

```mermaid
classDiagram
    direction TB
    class Theme_Helper {
        +visiting_collection_cover : mixed
        +visiting_term_cover : mixed
        -registered_view_modes : mixed
        #default_placeholder_template : mixed
        -navigation_metadatum_memo : array
        -init()
        +is_post_type_a_collection(post_type)
        +is_post_an_item(post)
        +is_post_a_tainacan_taxonomy_postype(post)
        +is_taxonomy_a_tainacan_tax(tax_slug)
        +is_term_a_tainacan_term(term)
        +filter_archive_title(title)
        +override_item_single_template()
        +register_block_templates_for_item_single()
        +override_collection_items_archive_template()
        +register_block_templates_for_collection_items_archive()
        +override_taxonomy_term_items_archive_template()
        +override_repository_items_archive_template()
        +override_taxonomy_single_template()
        +permalink_filter(permalink, post, leavename)
        +tax_archive_pre_get_posts(wp_query)
        +collection_single_redirect()
        +term_archive_redirect()
        +item_template_hierarchy(templates)
        +collection_items_template_hierarchy(templates)
        +taxonomy_term_items_template_hierarchy(templates)
        +taxonomy_terms_template_hierarchy(templates)
        +header_image(image)
        -decode_html_entities(value)
        +sanitize_item_submission_attribute(key, value)
        +sanitize_item_submission_mount_html(html)
        +item_submission_shortcode(args)
        +get_tainacan_item_single_content()
        +search_shortcode(args)
        +get_tainacan_items_list(args, force_enqueue)
        +get_items_list_slug()
        +rewrite_rules(wp_rewrite)
        +rewrite_rules_query_vars(public_query_vars)
        +rewrite_rule_template_include(template)
        +archive_repository_pre_get_posts(wp_query)
        +register_view_mode(slug, args)
        +get_registered_view_modes()
        +get_view_mode(slug)
        +get_default_view_mode()
        +get_enabled_view_modes()
        +get_default_order()
        +get_default_orderby()
        +get_default_search_sentence()
        +get_enable_item_link_query_params()
        +tainacan_get_collection_id()
        +tainacan_get_collection(args)
        +tainacan_get_item(post_id)
        +add_social_meta()
        +get_adjacent_items()
        -read_adjacent_item(args, entity, start, step, query)
        -visitor_may_navigate_unfiltered(collection)
        -visitor_may_edit_collection_items(collection)
        -narrow_navigation_request(args, collection)
        -drop_rejected_metadata_orderby(args, rejected_key)
        -navigation_clauses_remain(clauses)
        -narrow_navigation_clauses(query, kind, collection)
        -navigation_metadatum_is_queryable(key, collection)
        -navigation_core_key_is_queryable(key, collection)
        -navigation_taxonomy_is_queryable(taxonomy)
        -get_adjacent_item_url(item, position, query)
        +items_carousel_shortcode(atts)
        +items_carousel_template_tag(args)
        +get_tainacan_items_carousel(args)
        +dynamic_items_list_shortcode(atts)
        +get_tainacan_dynamic_items_list(args)
        +get_tainacan_related_items_list(args)
        +get_tainacan_related_items_carousel(args)
        +get_tainacan_item_gallery(args)
        +get_tainacan_items_gallery(args)
        +get_tainacan_terms_carousel(args)
        +get_tainacan_item_metadata_template(args, collection_id)
        +get_tainacan_item_metadata_sections_template(args, collection_id)
        +get_metadata_section_template(metadata_section, args, section_index, collection_id)
        +get_tainacan_item_gallery_template(args)
        +get_taxonomies_query_args()
        -taxonomy_terms_int(value, fallback, minimum)
        +register_tainacan_oficial_view_modes()
        -sanitize_public_items_list_atts(atts)
        -decode_selected_items_argument(selected_items)
        -selected_items_contain_objects(items)
        -extract_selected_item_ids(items)
        -prepare_parent_items_for_markup(args, block_id)
        -render_parent_items_payload_script(block_id, items)
        -parse_id_list(ids)
        -convert_params_to_camel_case(params)
    }
    Theme_Helper ..> Theme_Helper
```

## Properties

### visiting_collection_cover

```php
public $visiting_collection_cover
```

***

### visiting_term_cover

```php
public $visiting_term_cover
```

***

### registered_view_modes

Stores view modes available to be used by the theme

```php
private $registered_view_modes
```

***

### default_placeholder_template

```php
protected $default_placeholder_template
```

***

### navigation_metadatum_memo

Per-request memo for navigation metadata checks, keyed by user and collection.

```php
private array<string,bool> $navigation_metadatum_memo
```

***

## Methods

### init

```php
private init(): mixed
```

***

### is_post_type_a_collection

```php
public is_post_type_a_collection(mixed $post_type): mixed
```

**Parameters:**

| Parameter    | Type      | Description |
|--------------|-----------|-------------|
| `$post_type` | **mixed** |             |

***

### is_post_an_item

```php
public is_post_an_item(?\WP_Post $post): mixed
```

**Parameters:**

| Parameter | Type          | Description |
|-----------|---------------|-------------|
| `$post`   | **?\WP_Post** |             |

***

### is_post_a_tainacan_taxonomy_postype

```php
public is_post_a_tainacan_taxonomy_postype(\WP_Post $post): mixed
```

**Parameters:**

| Parameter | Type         | Description |
|-----------|--------------|-------------|
| `$post`   | **\WP_Post** |             |

***

### is_taxonomy_a_tainacan_tax

```php
public is_taxonomy_a_tainacan_tax(mixed $tax_slug): mixed
```

**Parameters:**

| Parameter   | Type      | Description |
|-------------|-----------|-------------|
| `$tax_slug` | **mixed** |             |

***

### is_term_a_tainacan_term

```php
public is_term_a_tainacan_term(\WP_Term $term): mixed
```

**Parameters:**

| Parameter | Type         | Description |
|-----------|--------------|-------------|
| `$term`   | **\WP_Term** |             |

***

### filter_archive_title

```php
public filter_archive_title(mixed $title): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$title`  | **mixed** |             |

***

### override_item_single_template

Overrides the WordPress post single to display a Tainacan item
basic structure with Media Gallery, Metadata Sections and Attachments

```php
public override_item_single_template(): mixed
```

***

### register_block_templates_for_item_single

Uses register_block_template to define a default block-based template
for the item single page in FSE themes

```php
public register_block_templates_for_item_single(): mixed
```

***

### override_collection_items_archive_template

Overrides the WordPress blog-like archive to display collection
items list using the faceted search block.

```php
public override_collection_items_archive_template(): string
```

**Return Value:**

HTML containing the faceted search block for items

***

### register_block_templates_for_collection_items_archive

Uses register_block_template to define a default block-based template
for the collection items archive page in FSE themes

```php
public register_block_templates_for_collection_items_archive(): mixed
```

***

### override_taxonomy_term_items_archive_template

Overrides the WordPress blog-like archive to display taxonomy term
items list using the faceted search block.

```php
public override_taxonomy_term_items_archive_template(): string
```

**Return Value:**

HTML containing the faceted search block for items

***

### override_repository_items_archive_template

Overrides the WordPress blog-like archive to display repository-level
items lists using the faceted search block

```php
public override_repository_items_archive_template(): string
```

**Return Value:**

HTML containing the faceted search block for items

***

### override_taxonomy_single_template

Overrides the WordPress post single to display a Tainacan taxonomy
basic structure with a list of terms. Filters the post content to
create Tainacan default taxonomy single, which works as a "terms archive"

```php
public override_taxonomy_single_template(): mixed
```

***

### permalink_filter

Filters the permalink for posts to:

```php
public permalink_filter(mixed $permalink, mixed $post, mixed $leavename): string
```

* Replace Collection single permalink with the link to the post type archive for items of that collection

**Parameters:**

| Parameter    | Type      | Description |
|--------------|-----------|-------------|
| `$permalink` | **mixed** |             |
| `$post`      | **mixed** |             |
| `$leavename` | **mixed** |             |

**Return Value:**

new permalink

***

### tax_archive_pre_get_posts

```php
public tax_archive_pre_get_posts(mixed $wp_query): mixed
```

**Parameters:**

| Parameter   | Type      | Description |
|-------------|-----------|-------------|
| `$wp_query` | **mixed** |             |

***

### collection_single_redirect

```php
public collection_single_redirect(): mixed
```

***

### term_archive_redirect

```php
public term_archive_redirect(): mixed
```

***

### item_template_hierarchy

Allows themes to create a tainacan/single-items.php file which will
be used to represent all items single page.

```php
public item_template_hierarchy(mixed $templates): mixed
```

**Parameters:**

| Parameter    | Type      | Description |
|--------------|-----------|-------------|
| `$templates` | **mixed** |             |

***

### collection_items_template_hierarchy

Allows themes to create a tainacan/archive-items.php file which will
be used to represent all collection items archive page (the list of items
of a collection).

```php
public collection_items_template_hierarchy(mixed $templates): mixed
```

**Parameters:**

| Parameter    | Type      | Description |
|--------------|-----------|-------------|
| `$templates` | **mixed** |             |

***

### taxonomy_term_items_template_hierarchy

Allows themes to create a tainacan/taxonomy-items.php file which will
be used to represent all taxonomy term items archive page (the list of
items of a taxonomy term).

```php
public taxonomy_term_items_template_hierarchy(mixed $templates): mixed
```

**Parameters:**

| Parameter    | Type      | Description |
|--------------|-----------|-------------|
| `$templates` | **mixed** |             |

***

### taxonomy_terms_template_hierarchy

Allows themes to create a tainacan/archive-terms.php file which will
be used to represent all taxonomies single (the list or terms of a taxonomy)

```php
public taxonomy_terms_template_hierarchy(mixed $templates): mixed
```

**Parameters:**

| Parameter    | Type      | Description |
|--------------|-----------|-------------|
| `$templates` | **mixed** |             |

***

### header_image

```php
public header_image(mixed $image): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$image`  | **mixed** |             |

***

### decode_html_entities

Decode character references until the string stops changing.

```php
private decode_html_entities(string $value): string
```

`esc_attr()` does not encode an ampersand that is already an entity.
A shortcode value of `&lt;img onerror&gt;` is therefore still `&lt;img&gt;`
in the HTML source. The browser decodes that into a real tag when it
builds the attribute, and the form then inserts the attribute as HTML.
One pass is not enough: `&amp;lt;` becomes `&lt;` and would survive.

**Parameters:**

| Parameter | Type       | Description          |
|-----------|------------|----------------------|
| `$value`  | **string** | Raw attribute value. |

***

### sanitize_item_submission_attribute

Sanitize one item-submission shortcode or data attribute.

```php
public sanitize_item_submission_attribute(string $key, mixed $value): string
```

The terms message is the only value inserted as HTML. Labels, the
sent-form text, flags, the collection id, and the enabled-metadata
JSON are shown as text or parsed as data. esc_attr() keeps them
inside the attribute; stripping tags here would also remove a
literal "<" from a label.

**Parameters:**

| Parameter | Type       | Description                                       |
|-----------|------------|---------------------------------------------------|
| `$key`    | **string** | Attribute name, with or without a `data-` prefix. |
| `$value`  | **mixed**  | Attribute value.                                  |

***

### sanitize_item_submission_mount_html

Sanitize author-supplied data attributes on an item submission mount node.

```php
public sanitize_item_submission_mount_html(string $html): string
```

The shortcode has already escaped the values into the div. Parsing that
HTML applies the same cleanup to the string the browser will decode.

**Parameters:**

| Parameter | Type       | Description                               |
|-----------|------------|-------------------------------------------|
| `$html`   | **string** | Fragment that contains the mount element. |

***

### item_submission_shortcode

```php
public item_submission_shortcode(mixed $args): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$args`   | **mixed** |             |

***

### get_tainacan_item_single_content

A basic content for a Tainacan Single page content.

```php
public get_tainacan_item_single_content(): mixed
```

This may be used as an example for theme developers who
will implement their own tainacan/single-items.php template

***

### search_shortcode

Returns the div used by Vue to render the Items List with a powerful faceted search

```php
public search_shortcode(array $args): string
```

The items list bellong to a collection, to the whole repository or a taxonomy term, according to where
it is used on the loop, or to given params

The following params are all optional for customizing the rendered vue component

**Parameters:**

| Parameter | Type      | Description                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                 |
|-----------|-----------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `$args`   | **array** | {
Optional. Array of arguments.
@type string $collection_id								Collection ID for a collection items list
@type string $term_id									Term ID for a taxonomy term items list
@type bool 	$hide_filters								Completely hide filter sidebar or modal
@type bool 	$hide_hide_filters_button					Hides the button resonsible for collpasing filters sidebar on desktop
@type bool 	$hide_search								Hides the complete search bar, including advanced search link
@type bool 	$hide_advanced_search						Hides only the advanced search link
@type bool	$hide_displayed_metadata_button			Hides the "Displayed metadata" dropdown even if the current view modes allows it
@type bool	$hide_sorting_area							Completely hides all sorting controls
@type bool 	$hide_sort_by_button						Hides the button where user can select the metadata to sort by items (keeps the sort direction)
@type bool 	$hide_items_thumbnail						Forces the thumbnail to be hiden on every listing. This setting also disables view modes that contain the 'requires-thumbnail' attr. By default is false or inherited from collection setting
@type bool	$hide_exposers_button						Hides the "View as..." button, a.k.a. Exposers modal
@type bool 	$hide_items_per_page_button					Hides the button for selecting amount of items loaded per page
@type bool 	$hide_go_to_page_button						Hides the button for skiping to a specific page
@type bool	$hide_pagination_area						Completely hides pagination controls
@type int	$default_items_per_page						Default number of items per page loaded
@type bool 	$show_filters_button_inside_search_control	Display the "hide filters" button inside of the search control instead of floating
@type bool 	$start_with_filters_hidden					Loads the filters list hidden from start
@type bool 	$filters_as_modal							Display the filters as a modal instead of a collapsible region on desktop
@type bool 	$show_inline_view_mode_options				Display view modes as inline icon buttons instead of the dropdown
@type bool 	$show_fullscreen_with_view_modes			Lists fullscreen viewmodes alongside with other view modes istead of separately
@type string $default_view_mode							The default view mode
@type bool	$is_forced_view_mode						Ignores user prefs to always render the choosen default view mode
@type string[] $enabled_view_modes						The list os enable view modes to display
@type bool 	$should_not_hide_filters_on_mobile			Disables the default behavior of automatically collapsing the filters inside a modal when in small screen sizes
@type bool 	$display_filters_horizontally				Display the filters in an horizontal panel above search control instead of a sidebar
@type bool 	$hide_filter_collapses			Hides the button that collapses all filters inside the filters panel |

**Return Value:**

The HTML div to be used for rendering the items list vue component

***

### get_tainacan_items_list

```php
public get_tainacan_items_list(mixed $args, mixed $force_enqueue = false): mixed
```

**Parameters:**

| Parameter        | Type      | Description |
|------------------|-----------|-------------|
| `$args`          | **mixed** |             |
| `$force_enqueue` | **mixed** |             |

***

### get_items_list_slug

```php
public get_items_list_slug(): mixed
```

***

### rewrite_rules

```php
public rewrite_rules(mixed& $wp_rewrite): mixed
```

**Parameters:**

| Parameter     | Type      | Description |
|---------------|-----------|-------------|
| `$wp_rewrite` | **mixed** |             |

***

### rewrite_rules_query_vars

```php
public rewrite_rules_query_vars(mixed $public_query_vars): mixed
```

**Parameters:**

| Parameter            | Type      | Description |
|----------------------|-----------|-------------|
| `$public_query_vars` | **mixed** |             |

***

### rewrite_rule_template_include

```php
public rewrite_rule_template_include(mixed $template): mixed
```

**Parameters:**

| Parameter   | Type      | Description |
|-------------|-----------|-------------|
| `$template` | **mixed** |             |

***

### archive_repository_pre_get_posts

```php
public archive_repository_pre_get_posts(mixed $wp_query): mixed
```

**Parameters:**

| Parameter   | Type      | Description |
|-------------|-----------|-------------|
| `$wp_query` | **mixed** |             |

***

### register_view_mode

Register a new View Mode

```php
public register_view_mode(string $slug, array|string $args = []): void
```

View Modes are used to display items in the faceted search when browsing a collection using
the current active theme. It can be a php/html template or a web component.

Collection managers can choose from registered view modes which will be the default mode and what others modes will be available
for the visitors to choose from for each collection

**Parameters:**

| Parameter | Type              | Description                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
|-----------|-------------------|-----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `$slug`   | **string**        | a unique slug for the view mode                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |
| `$args`   | **array\|string** | {
		Optional. Array of arguments

		@type string 	$label				 	Label, visible to users. Default to $slug
		@type string	$description		 	Description, visible only to editors in the admin. Default none.
		@type string	$type 				 	Type. Accepted values are 'template' or 'component'. Default 'template'
		@type string	$template			 	Full path  to the template file to be used. Required if $type is set to template.
											 	Default: theme-path/tainacan/view-mode-{$slug}.php
		@type string	$component			 	Component tag name. The web component js must be included and must accept two props:
													 	*													 	* items - the list of items to be rendered
													 	*													 	* displayed-metadata - list of metadata to be displayed
													 Default view-mode-{$slug}
		@type string	$thumbnail			 	Full URL to an thumbnail that represents the view mode. Displayed in admin.
		@type string	$icon 				 	HTML that outputs an icon that represents the view mode. Displayed in front end.
		@type bool		$show_pagination	 	Whether to display or not pagination controls. Default true.
		@type bool		$full_screen		 	Whether the view mode will display full screen or not. Default false.
		@type bool		$dynamic_metadata	 	Whether to display or not (and use or not) the "displayed metadata" selector. Default false.
		@type bool		$implements_skeleton 	Whether the view mode has its own strategy for disaplying loading state.
		@type string	$skeleton_template	 	If the view mode is a template, this is the html of its loading state.
		@type string	$placeholder_template 	The placeholder template is rendered in Gutenberg blocks to demo the view mode appearance.
		@type bool		$required_thumbnail		Whether the view mode considers essential that the item thumbnail is available, even if it is a placeholder.
} |

***

### get_registered_view_modes

Get a list of all registered view modes

```php
public get_registered_view_modes(): array
```

**Return Value:**

The list of registered view modes

***

### get_view_mode

Get one specific view mode by its slug

```php
public get_view_mode(string $slug): array|false
```

**Parameters:**

| Parameter | Type       | Description        |
|-----------|------------|--------------------|
| `$slug`   | **string** | The view mode slug |

**Return Value:**

The view mode definition or false if it is not found

***

### get_default_view_mode

Get the default view mode which can be tweaked in the settings page.

```php
public get_default_view_mode(): string
```

**Return Value:**

The default view mode slug

***

### get_enabled_view_modes

Get the enabled view modes which can be tweaked in the settings page.

```php
public get_enabled_view_modes(): string[]
```

**Return Value:**

The list of enabled view mode slugs

***

### get_default_order

Get the default order for items lists, which can be tweaked in the settings page.

```php
public get_default_order(): string
```

**Return Value:**

The default order slug

***

### get_default_orderby

Get the default order by for items lists, which can be tweaked in the settings page.

```php
public get_default_orderby(): string
```

**Return Value:**

The default orderby slug

***

### get_default_search_sentence

Get the default value for the sentence search parameter.

```php
public get_default_search_sentence(): bool
```

When true, search matches the full phrase. When false, each word is matched separately.

***

### get_enable_item_link_query_params

Get whether query parameters should be included in item links from faceted search.

```php
public get_enable_item_link_query_params(): bool
```

This can be tweaked in the settings page.

**Return Value:**

Whether to include query parameters in item links

***

### tainacan_get_collection_id

When visiting a collection archive or single, returns the current collection id

```php
public tainacan_get_collection_id(): mixed
```

***

### tainacan_get_collection

When visiting a collection archive or single, returns the current collection object

```php
public tainacan_get_collection(mixed $args = []): \Tainacan\Entities\Collection|false
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$args`   | **mixed** |             |

***

### tainacan_get_item

Gets the Tainacan Item Entity object

```php
public tainacan_get_item(mixed $post_id = 0): mixed
```

If used inside the Loop of items, will get the Item object for the current post

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$post_id` | **mixed** |             |

***

### add_social_meta

Adds meta tags to the header to improve social sharing

```php
public add_social_meta(): mixed
```

***

### get_adjacent_items

Get previous and next item according to current search query.

```php
public get_adjacent_items(): array{next: array|null, previous: array|null}
```

The query string is the list the visitor came from. Unless they may edit
other people's items in that collection (or manage Tainacan), filters on
a status, an author, or a metadatum or taxonomy they cannot read are
removed before the query runs. A filter on the item's collection stays,
since that is not a private field. An unreadable row is skipped, and the
neighbor is the next item they can read, at that item's own index. The
neighbor URL is built from that same narrowed query, so a dropped status
or metakey is not forwarded either.

***

### read_adjacent_item

Nearest item in one direction that the visitor may read.

```php
private read_adjacent_item(array $args, \Tainacan\Entities\Collection|array $entity, int $start, int $step, array $query): array|null
```

One unreadable row must not end the walk. With status=draft kept for
someone who can edit the collection, a single collection does not run
Items::_filter_where(), so the page still contains every draft. The
next row can be another author's draft, and the one after it this
author's. can_read() hides the title, then the scan continues.

A posts_where of public statuses OR post_author = current user would
also skip that row. With status=any the author half includes that
user's trash and auto-drafts. can_read() does not.

The scan stops after one REST page of rows. pos is an index in this
same list, including the rows that were skipped, so the next request
starts from the item the link opened.

**Parameters:**

| Parameter | Type                                     | Description                                        |
|-----------|------------------------------------------|----------------------------------------------------|
| `$args`   | **array**                                | Mapped fetch arguments.                            |
| `$entity` | **\Tainacan\Entities\Collection\|array** | Collection the list belongs to, or an empty array. |
| `$start`  | **int**                                  | Zero-based index of the first candidate.           |
| `$step`   | **int**                                  | 1 toward the next item, -1 toward the previous.    |
| `$query`  | **array**                                | List query that may be forwarded to the URL.       |

***

### visitor_may_navigate_unfiltered

Whether this visitor may navigate the list with every filter they sent.

```php
private visitor_may_navigate_unfiltered(\Tainacan\Entities\Collection|null $collection): bool
```

Managers may. So may someone who edits other people's items in the
collection the list comes from. A term or repository list spans
collections, so only a manager passes there. An anonymous visitor never does.

**Parameters:**

| Parameter     | Type                                    | Description                                       |
|---------------|-----------------------------------------|---------------------------------------------------|
| `$collection` | **\Tainacan\Entities\Collection\|null** | List collection, when the list is one collection. |

***

### visitor_may_edit_collection_items

Whether this visitor may edit items of the list collection, including their own drafts.

```php
private visitor_may_edit_collection_items(\Tainacan\Entities\Collection|null $collection): bool
```

**Parameters:**

| Parameter     | Type                                    | Description      |
|---------------|-----------------------------------------|------------------|
| `$collection` | **\Tainacan\Entities\Collection\|null** | List collection. |

***

### narrow_navigation_request

List arguments a visitor who does not see the whole list may keep.

```php
private narrow_navigation_request(array $args, \Tainacan\Entities\Collection|null $collection): array
```

Status and author stay only for someone who edits this collection, so an
author can keep walking their own drafts. can_read() still skips a draft
they do not own. A metavalue left behind after its key is removed matches
every meta field, so the value and the compare go with the key. A sort
that names that key goes too, including orderby sent as an array.

**Parameters:**

| Parameter     | Type                                    | Description         |
|---------------|-----------------------------------------|---------------------|
| `$args`       | **array**                               | Raw list arguments. |
| `$collection` | **\Tainacan\Entities\Collection\|null** | List collection.    |

***

### drop_rejected_metadata_orderby

Remove a sort that still names metadata this visitor may not query.

```php
private drop_rejected_metadata_orderby(array $args, mixed $rejected_key): array
```

The faceted search sends orderby as the string meta_value or
meta_value_num. orderby[meta_value_num]=ASC arrives as an array, and a
string comparison leaves it in place. parse_fetch_args() passes that
array to array_key_exists(), which throws on PHP 8, and the same array
would be copied onto the next URL. The key is already gone, so this
does not filter by the private field. It must not sort by it either.

One column left over is written back as a string. Items::fetch() reads
the direction from `order`, and parse_fetch_args() cannot map an array.
Several columns are left untouched: that is the same array orderby this
helper already forwarded for a key the visitor may read.

**Parameters:**

| Parameter       | Type      | Description                                         |
|-----------------|-----------|-----------------------------------------------------|
| `$args`         | **array** | List arguments, after the rejected key was removed. |
| `$rejected_key` | **mixed** | Metakey that was removed, or an empty string.       |

***

### navigation_clauses_remain

Whether a clause group still contains a clause.

```php
private navigation_clauses_remain(mixed $clauses): bool
```

**Parameters:**

| Parameter  | Type      | Description |
|------------|-----------|-------------|
| `$clauses` | **mixed** | Clauses.    |

***

### narrow_navigation_clauses

Meta or taxonomy clauses limited to fields the visitor may read.

```php
private narrow_navigation_clauses(mixed $query, string $kind, \Tainacan\Entities\Collection|null $collection): array
```

Rebuilt from the known fields, so compare_key never gets through, and a
meta clause with no key is dropped.

**Parameters:**

| Parameter     | Type                                    | Description            |
|---------------|-----------------------------------------|------------------------|
| `$query`      | **mixed**                               | metaquery or taxquery. |
| `$kind`       | **string**                              | 'meta' or 'tax'.       |
| `$collection` | **\Tainacan\Entities\Collection\|null** | List collection.       |

***

### navigation_metadatum_is_queryable

Whether the visitor may filter or sort by this metadata key.

```php
private navigation_metadatum_is_queryable(mixed $key, \Tainacan\Entities\Collection|null $collection): bool
```

collection_id is the one key that is not a metadatum. It is the item's
own collection, which the permalink of any item the visitor can read
already names, and a term link limited to some collections sends it.
Items::fetch() leaves out the collections the visitor cannot read, so
this clause can only narrow the list. No other post meta key passes.

**Parameters:**

| Parameter     | Type                                    | Description      |
|---------------|-----------------------------------------|------------------|
| `$key`        | **mixed**                               | Meta key.        |
| `$collection` | **\Tainacan\Entities\Collection\|null** | List collection. |

***

### navigation_core_key_is_queryable

Whether tainacan_core_title or tainacan_core_description stands for metadata the visitor may read.

```php
private navigation_core_key_is_queryable(string $key, \Tainacan\Entities\Collection|null $collection): bool
```

Items::fetch() rewrites the alias afterwards, one collection at a time.

**Parameters:**

| Parameter     | Type                                    | Description                                                |
|---------------|-----------------------------------------|------------------------------------------------------------|
| `$key`        | **string**                              | Core alias.                                                |
| `$collection` | **\Tainacan\Entities\Collection\|null** | List collection. Every collection, when the list has none. |

***

### navigation_taxonomy_is_queryable

Whether the visitor may filter by this taxonomy.

```php
private navigation_taxonomy_is_queryable(mixed $taxonomy): bool
```

**Parameters:**

| Parameter   | Type      | Description    |
|-------------|-----------|----------------|
| `$taxonomy` | **mixed** | Taxonomy slug. |

***

### get_adjacent_item_url

URL of a neighboring item, with the list arguments added as their own parameters.

```php
private get_adjacent_item_url(\Tainacan\Entities\Item $item, int $position, array $query): string
```

The neighbor permalink already names that item. Query vars that name the
current item (plain permalinks) or a draft (`p`, `post_type`) are removed
first, along with vars that name the page hosting the list (`page_id`,
`tainacan_repository_archive`). `name` is kept: it is the public title
filter, and WordPress only copies a permalink into the internal `name`
query var inside parse_request, never into $_GET. add_query_arg() then
joins the list arguments with "?" or "&", so the URL keeps a single query
string. Values are encoded up front because add_query_arg() does not
encode the arguments it is given, including the nested metaquery arrays
the lists send. $query is the list query already narrowed for this visitor.

**Parameters:**

| Parameter   | Type                        | Description                                   |
|-------------|-----------------------------|-----------------------------------------------|
| `$item`     | **\Tainacan\Entities\Item** | Neighbor item.                                |
| `$position` | **int**                     | Zero-based position of that item in the list. |
| `$query`    | **array**                   | List arguments to carry on the URL.           |

***

### items_carousel_shortcode

Public shortcode for the items carousel.

```php
public items_carousel_shortcode(array|string $atts): string
```

Author-supplied attributes cannot use the parent strategy or raw item
objects. Internal callers keep using get_tainacan_items_carousel().

**Parameters:**

| Parameter | Type              | Description           |
|-----------|-------------------|-----------------------|
| `$atts`   | **array\|string** | Shortcode attributes. |

***

### items_carousel_template_tag

Public template tag for the items carousel.

```php
public items_carousel_template_tag(array $args): string
```

Theme arguments cannot use the parent strategy or raw item objects.
Related items keep using get_tainacan_items_carousel().

**Parameters:**

| Parameter | Type      | Description             |
|-----------|-----------|-------------------------|
| `$args`   | **array** | Template tag arguments. |

***

### get_tainacan_items_carousel

Returns the div used by Vue to render the Carousel of Related Items

```php
public get_tainacan_items_carousel(array $args = []): string
```

**Parameters:**

| Parameter | Type      | Description                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
|-----------|-----------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `$args`   | **array** | {
Optional. Array of arguments.
@type string  $collection_id					The Collection ID
@type string  $search_URL					A query string to fetch items from, if load strategy is 'search'
@type array   $selected_items				An array of item IDs to fetch items from, if load strategy is 'selection' and an array of items, if the load strategy is 'parent'
@type string  $load_strategy					Either 'search' or 'selection', to determine how items will be fetch
@type integer $max_items_number				Maximum number of items to be fetch
@type integer $max_tems_per_screen			Maximum columns of items to be displayed on a row of the carousel
@type string  $arrows_position				How the arrows will be positioned regarding the carousel ('around', 'left', 'right')
@type bool    $large_arrows					Should large arrows be displayed?
@type bool    $auto_play						Should the Caroulsel start automatically to slide?
@type integer $auto_play_speed				The time in s to translate to the next slide automatically
@type bool    $loop_slides					Should slides loop when reached the end of the Carousel?
@type bool    $hide_title					Should the title of the items be displayed?
@type string  $image_size					Item image size. Defaults to 'tainacan-medium'
@type bool	 $variable_items_width			Should the carousel items be only as large as their natural width?
@type bool    $show_collection_header		Should it display a small version of the collection header?
@type bool    $show_collection_label			Should it displar a 'Collection' label before the collection name on the collection header?
@type string  $collection_background_color	Color of the collection header background
@type string  $collection_text_color			Color of the collection header text
@type string  $class_name					Extra class to add to the wrapper, besides the default wp-block-tainacan-carousel-items-list |

**Return Value:**

The HTML div to be used for rendering the items carousel vue component

***

### dynamic_items_list_shortcode

Public shortcode for the dynamic items list.

```php
public dynamic_items_list_shortcode(array|string $atts): string
```

Author-supplied attributes cannot use the parent strategy or raw item
objects. Internal callers keep using get_tainacan_dynamic_items_list().

**Parameters:**

| Parameter | Type              | Description           |
|-----------|-------------------|-----------------------|
| `$atts`   | **array\|string** | Shortcode attributes. |

***

### get_tainacan_dynamic_items_list

Returns the div used by Vue to render the Dynamic List of Related Items

```php
public get_tainacan_dynamic_items_list(array $args = []): string
```

**Parameters:**

| Parameter | Type      | Description                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      |
|-----------|-----------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `$args`   | **array** | {
Optional. Array of arguments.
@type string  $collection_id					The Collection ID
@type string  $search_URL					A query string to fetch items from, if load strategy is 'search'
@type array   $selected_items				An array of item IDs to fetch items from, if load strategy is 'selection' and an array of items, if the load strategy is 'parent'
@type string  $load_strategy					Either 'search' or 'selection', to determine how items will be fetch
@type integer $max_items_number				Maximum number of items to be fetch
@type integer $max_columns_count				Maximum columns cound (used by grid and list layouts)
@type integer $grid_margin					Margin around items in every layout
@type string  $show_name						Show the item title
@type string  $show_image					Show the item thumbnail
@type string  $layout						Either 'grid', 'list' or 'mosaic'
@type string  $image_size					Item image size. Defaults to 'tainacan-medium'
@type bool    $show_collection_header		Should it display a small version of the collection header?
@type bool    $show_collection_label			Should it displar a 'Collection' label before the collection name on the collection header?
@type string  $collection_background_color	Color of the collection header background
@type string  $collection_text_color			Color of the collection header text
@type string  $class_name					Extra class to add to the wrapper, besides the default wp-block-tainacan-carousel-items-list
@type string  $mosaic_height					Height of the panel in the 'mosaic' layout
@type string  $mosaic_density
@type string  $mosaic_grid_rows
@type string  $mosaic_grid_columns
@type string  $mosaic_item_focal_point_x
@type string  $mosaic_item_focal_point_y |

**Return Value:**

The HTML div to be used for rendering the items list vue component

***

### get_tainacan_related_items_list

Returns a group of related items list
For each metatada, the collection name, the metadata name and a button linking
the items list filtered is presented

```php
public get_tainacan_related_items_list(array $args = []): string
```

**Parameters:**

| Parameter | Type      | Description                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  |
|-----------|-----------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `$args`   | **array** | {
 Optional. Array of arguments.
 @type string  $itemId                            The Item ID
 @type array   $relatedCollectionIds              Collection IDs to include. Empty lists every related collection.
 @type string  $itemsListLayout                   The type of list to be rendered. Accepts 'grid', 'list', 'mosaic', 'carousel', 'gallery' and 'tainacan-view-mode. Defaults to 'grid'.
 @type string  $order                             Sorting direction to the related items query. Either 'desc' or 'asc'.
 @type string  $orderby                           Sortby metadata. By now we're accepting only 'title' and 'date'.
 @type string  $className                         Extra class to add to the wrapper, besides the default wp-block-tainacan-carousel-related-items
 @type string  $collectionHeadingClassName        Extra class to add to the collection name wrapper. Defaults to ''
 @type string  $collectionHeadingTag              Tag to be used as wrapper of the collection name. Defaults to h2
 @type boolean $hideCollectionHeading             Whether to hide the collection name or not. Defaults to false
 @type string  $metadataLabelClassName            Extra class to add to the metadata label wrapper. Defaults to ''
 @type string  $metadataLabelTag                  Tag to be used as wrapper of the metadata label. Defaults to p
 @type boolean $hideMetadataLabel                 Whether to hide the metadata label or not. Defaults to false
 @type array   $carouselArgs                      Array of arguments to be passed to the get_tainacan_items_carousel function if $itemsListLayout == carousel
 @type array   $dynamicItemsArgs                  Array of arguments to be passed to the get_tainacan_dynamic_items function if $itemsListLayout != carousel && layout != gallery
 @type array   $itemsGalleryArgs                  Array of arguments to be passed to the get_tainacan_items_gallery function if $itemsListLayout == gallery
 @type string  $viewMoreLinkStyle                 Appearance of the "View all %s related items" link. Either 'button' or 'link'. Defaults to 'button'
 @type string  $viewMoreLinkPosition              Placement of the "View all %s related items" link. Either 'top-right', 'bottom-left' or 'bottom-right'. Defaults to 'bottom-left'
@type string  $viewMoreLinkText                  Inner text content of the "View all %s related items" link. Defaults to 'View all %s related items'. |

**Return Value:**

The HTML div to be used for rendering the related items vue component

***

### get_tainacan_related_items_carousel

Returns a group of related items list carousel
This is just a pre-set version of the get_tainacan_related_items function kept for
compatibility with previous versions.

```php
public get_tainacan_related_items_carousel(mixed $args = []): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$args`   | **mixed** |             |

***

### get_tainacan_item_gallery

Returns an item gallery, containing document,
attachments and other information in a slider, carousel and lightbox

```php
public get_tainacan_item_gallery(array $args = []): string
```

**Parameters:**

| Parameter | Type      | Description                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              |
|-----------|-----------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `$args`   | **array** | {
    Optional. Array of arguments.
     @type string  $item_id						  The Item ID
	   @type string	 $blockId 						  A unique identifier for the gallery, will be generated automatically if not provided,
   @type bool    $isBlock						  An identifier if we're comming from a block renderer, to avois using functions not available outside of the gutenberg scope;
	   @type array 	 $layoutElements 				  Array of elements present in the gallery. Possible values are 'main' and 'carousel'
	   @type array 	 $mediaSources 					  Array of sources for the gallery. Possible values are 'document' and 'attachments'
	   @type bool 	 $hideFileNameMain 				  Hides the Main slider file name
	   @type bool 	 $hideFileCaptionMain 			  Hides the Main slider file caption
	   @type bool 	 $hideFileDescriptionMain		  Hides the Main slider file description
	   @type bool 	 $hideFileNameThumbnails 		  Hides the Thumbnails carousel file name
	   @type bool 	 $hideImageThumbnails 			  Hides the thumbnail image in list layout. Defaults to false.
	   @type bool 	 $hideFileCaptionThumbnails 	  Hides the Thumbnails carousel file caption
	   @type bool 	 $hideFileDescriptionThumbnails   Hides the Thumbnails carousel file description
	   @type bool 	 $hideFileNameLightbox 			  Hides the Lightbox file name
	   @type bool 	 $hideFileCaptionLightbox 		  Hides the Lightbox file caption
	   @type bool 	 $hideFileDescriptionLightbox	  Hides the Lightbox file description
	   @type bool 	 $openLightboxOnClick 			  Enables the behaviour of opening a lightbox with zoom when clicking on the media item
   @type bool	 $showDownloadButtonMain		  Displays a download button below the Main slider
   @type array	 $coverMimeTypesMain			  MIME types that should show a cover image in the Main slider instead of an embed. Defaults to empty (current embed behaviour).
   @type bool	 $lightboxHasLightBackground      Show a light background instead of dark in the lightbox
   @type bool    $showArrowsAsSVG				  Decides if the swiper carousel arrows will be an SVG icon or font icon
   @type string  $mainImagesSize				  Media size for the Main slider images. Defaults to 'large'
   @type string  $thumbnailsSize				  Media size for the thumbnail images. Defaults to 'tainacan-medium'
   @type bool  	 $thumbsHaveFixedHeight			  If thumbs should have a fixed height and auto widht. Defaults to false.
   @type string  $thumbsLayout					  Thumbnails layout slug. Core values: 'carousel' (default), 'grid' or 'list'. Other slugs are passed through.
} |

**Return Value:**

The HTML div to be used for rendering the item galery component

***

### get_tainacan_items_gallery

Returns an items gallery, displaying a list of items in a slider, carousel and lightbox

```php
public get_tainacan_items_gallery(array $args = []): string
```

**Parameters:**

| Parameter | Type      | Description                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     |
|-----------|-----------|---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `$args`   | **array** | {
    Optional. Array of arguments.
  @type string   $collectionId					  The Collection ID
  @type string   $searchURL						  A query string to fetch items from, if load strategy is 'search'
  @type array    $searchParams					  An array of query params to fetch items from, if load strategy is 'search'
  @type array    $selectedItems					  An array of item IDs to fetch items from, if load strategy is 'selection' and an array of items, if the load strategy is 'parent'
  @type string   $loadStrategy					  Either 'search' or 'selection', to determine how items will be fetch
  @type integer  $maxItemsNumber				  Maximum number of items to be fetch
  @type string	 $blockId 						  A unique identifier for the gallery, will be generated automatically if not provided,
  @type bool     $isBlock						  An identifier if we're comming from a block renderer, to avois using functions not available outside of the gutenberg scope;
	  @type array 	 $layoutElements 				  Array of elements present in the gallery. Possible values are 'main' and 'carousel'
	  @type bool 	 $hideItemTitleMain 			  Hides the Main slider item title
	  @type bool 	 $hideItemLinkMain 			  	  Hides the Main slider item link
	  @type bool 	 $hideItemDescriptionMain		  Hides the Main slider item description
	  @type bool 	 $hideItemTitleThumbnails 		  Hides the Thumbnails carousel item title
	  @type bool 	 $hideImageThumbnails 			  Hides the thumbnail image in list layout. Defaults to false.
	  @type bool 	 $hideItemTitleLightbox 		  Hides the Lightbox item title
	  @type bool 	 $hideItemLinkLightbox 		  	  Hides the Lightbox item link
	  @type bool 	 $hideItemDescriptionLightbox	  Hides the Lightbox file description
	  @type bool 	 $openLightboxOnClick 			  Enables the behaviour of opening a lightbox with zoom when clicking on the media item
  @type array	 $coverMimeTypesMain			  MIME types that should show a cover image in the Main slider instead of an embed. Defaults to empty (current embed behaviour).
  @type bool	 $lightboxHasLightBackground      Show a light background instead of dark in the lightbox
  @type bool     $showArrowsAsSVG				  Decides if the swiper carousel arrows will be an SVG icon or font icon
  @type string   $mainImagesSize				  Media size for the Main slider images. Defaults to 'large'
  @type string   $thumbnailsSize				  Media size for the thumbnail images. Defaults to 'tainacan-medium'
  @type bool  	 $thumbsHaveFixedHeight			  If thumbs should have a fixed height and auto widht. Defaults to false.
  @type string   $thumbsLayout					  Thumbnails layout slug. Core values: 'carousel' (default), 'grid' or 'list'. Other slugs are passed through.
} |

**Return Value:**

The HTML div to be used for rendering the items galery component

***

### get_tainacan_terms_carousel

Returns the div used by Vue to render the Carousel of Terms

```php
public get_tainacan_terms_carousel(array $args = []): string
```

**Parameters:**

| Parameter | Type      | Description                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      |
|-----------|-----------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `$args`   | **array** | {
Optional. Array of arguments.
@type string  $taxonomy_id					The Taxonomy ID
@type array   $selected_terms				An array of term IDs to fetch terms from, if load strategy is 'selection' and an array of terms, if the load strategy is 'parent'
@type integer $max_terms_number				Maximum number of terms to be fetch
@type integer $max_terms_per_screen			Maximum columns of terms to be displayed on a row of the carousel
@type bool    $show_term_thumbnail			Show term thumbnail instead of a grid with items terms
@type string  $arrows_position				How the arrows will be positioned regarding the carousel ('around', 'left', 'right')
@type bool    $large_arrows					Should large arrows be displayed?
@type bool    $auto_play						Should the Caroulsel start automatically to slide?
@type integer $auto_play_speed				The time in s to translate to the next slide automatically
@type integer $space_between_terms			The space in px between each term in the carousel
@type integer $space_around_carousel			The space in px between around the carousel
@type bool    $loop_slides					Should slides loop when reached the end of the Carousel?
@type bool    $hide_name						Should the name of the terms be displayed?
@type string  $image_size					term image size. Defaults to 'tainacan-medium'
@type bool	 $variable_terms_width			Should the carousel terms be only as large as their natural width?
@type string  $tainacan_base_url				Path of the Tainacan base URL (to make the links to the terms)
@type string  $class_name					Extra class to add to the wrapper, besides the default wp-block-tainacan-carousel-terms-list |

**Return Value:**

The HTML div to be used for rendering the terms carousel vue component

***

### get_tainacan_item_metadata_template

To be used inside Gutenberg editor side preview of template blocks

```php
public get_tainacan_item_metadata_template(array|string $args = array(), mixed $collection_id = 0): string
```

Return the metadata with placeholder item metadata values as a HTML string to be used as output.

Each metadata is a label with the metadatum name and the placeholder value.

If an ID, a slug or a Tainacan\Entities\Metadatum object is passed in 'metadata' parameter, it returns only one metadata, otherwise
it returns all metadata

**Parameters:**

| Parameter        | Type              | Description                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      |
|------------------|-------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `$args`          | **array\|string** | {
    Optional. Array or string of arguments.

	   @type mixed		 $metadata					Metadatum object, ID or slug to retrieve only one metadatum. empty returns all metadata
    @type array		 $metadata__in				Array of metadata IDs or Slugs to be retrieved. Default none
    @type array		 $metadata__not_in			Array of metadata IDs (slugs not accepted) to excluded. Default none
    @type bool		 $exclude_title				Exclude the Core Title Metadata from result. Default false
    @type bool		 $exclude_description		Exclude the Core Description Metadata from result. Default false
    @type bool		 $exclude_core				Exclude Core Metadata (title and description) from result. Default false
    @type bool        $hide_empty                Whether to hide or not metadata the item has no value to
                                                 Default: true
    @type string      $empty_value_message       Message string to display if $hide_empty is false and there is not metadata value. Default ''
    @type string      $before                    String to be added before each metadata block
                                                 Default '<div class="metadata-type-$type">' where $type is the metadata type slug
    @type string      $after		                String to be added after each metadata block
                                                 Default '</div>'
    @type string      $before_title              String to be added before each metadata title
                                                 Default '<h3>'
    @type string      $after_title               String to be added after each metadata title
                                                 Default '</h3>'
    @type string      $before_value              String to be added before each metadata value
                                                 Default '<div class="metadata-value">'
    @type string      $after_value               String to be added after each metadata value
                                                 Default '</div>'
} |
| `$collection_id` | **mixed**         |                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  |

**Return Value:**

The HTML output

***

### get_tainacan_item_metadata_sections_template

```php
public get_tainacan_item_metadata_sections_template(mixed $args = array(), mixed $collection_id = 0): mixed
```

**Parameters:**

| Parameter        | Type      | Description |
|------------------|-----------|-------------|
| `$args`          | **mixed** |             |
| `$collection_id` | **mixed** |             |

***

### get_metadata_section_template

```php
public get_metadata_section_template(mixed $metadata_section, mixed $args = array(), mixed $section_index = null, mixed $collection_id = 0): mixed
```

**Parameters:**

| Parameter           | Type      | Description |
|---------------------|-----------|-------------|
| `$metadata_section` | **mixed** |             |
| `$args`             | **mixed** |             |
| `$section_index`    | **mixed** |             |
| `$collection_id`    | **mixed** |             |

***

### get_tainacan_item_gallery_template

Returns a placeholder for the item gallery, to be
used in the block editor.

```php
public get_tainacan_item_gallery_template(array $args = []): string
```

**Parameters:**

| Parameter | Type      | Description                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     |
|-----------|-----------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| `$args`   | **array** | {
 Optional. Array of arguments.
  @type string  $item_id						  The Item ID
 @type string	 $blockId 						  A unique identifier for the gallery, will be generated automatically if not provided,
@type bool    $isBlock						  An identifier if we're comming from a block renderer, to avois using functions not available outside of the gutenberg scope;
 @type array 	 $layoutElements 				  Array of elements present in the gallery. Possible values are 'main' and 'carousel'
 @type array 	 $mediaSources 					  Array of sources for the gallery. Possible values are 'document' and 'attachments'
 @type bool 	 $hideFileNameMain 				  Hides the Main slider file name
 @type bool 	 $hideFileCaptionMain 			  Hides the Main slider file caption
 @type bool 	 $hideFileDescriptionMain		  Hides the Main slider file description
 @type bool 	 $hideFileNameThumbnails 		  Hides the Thumbnails carousel file name
 @type bool 	 $hideImageThumbnails 			  Hides the thumbnail image in list layout. Defaults to false.
 @type bool 	 $hideFileCaptionThumbnails 	  Hides the Thumbnails carousel file caption
 @type bool 	 $hideFileDescriptionThumbnails   Hides the Thumbnails carousel file description
 @type bool 	 $hideFileNameLightbox 			  Hides the Lightbox file name
 @type bool 	 $hideFileCaptionLightbox 		  Hides the Lightbox file caption
 @type bool 	 $hideFileDescriptionLightbox	  Hides the Lightbox file description
 @type bool 	 $openLightboxOnClick 			  Enables the behaviour of opening a lightbox with zoom when clicking on the media item
@type bool	 $showDownloadButtonMain		  Displays a download button below the Main slider
@type array	 $coverMimeTypesMain			  MIME types that should show a cover image in the Main slider instead of an embed. Defaults to empty (current embed behaviour).
@type bool	 $lightboxHasLightBackground      Show a light background instead of dark in the lightbox
@type bool    $showArrowsAsSVG				  Decides if the swiper carousel arrows will be an SVG icon or font icon
@type string  $mainImagesSize				  Media size for the Main slider images. Defaults to 'large'
@type string  $thumbnailsSize	 		      Media size for the thumbnail images. Defaults to 'tainacan-medium'
@type bool  	 $thumbsHaveFixedHeight			  If thumbs should have a fixed height and auto widht. Defaults to false.
@type string  $thumbsLayout					  Thumbnails layout slug. Core values: 'carousel' (default), 'grid' or 'list'. Other slugs are passed through. |

**Return Value:**

The HTML div to be used for rendering the item galery component

***

### get_taxonomies_query_args

Query arguments for the taxonomy terms list.

```php
public get_taxonomies_query_args(): array
```

termspaged and termsparent are public query vars. A non-numeric
termspaged reaches subtraction in the terms template and throws a
TypeError on PHP 8. perpage is not a public query var; a value below 1
still reaches the pagination division, so it falls back to the default.
An array, as in ?termspaged[]=2, is the same fallback: absint() would
warn on PHP 8 because intval() casts that array to a string.

***

### taxonomy_terms_int

An integer query value, or the fallback when it cannot be used.

```php
private taxonomy_terms_int(mixed $value, int $fallback, int $minimum): int
```

**Parameters:**

| Parameter   | Type      | Description                                             |
|-------------|-----------|---------------------------------------------------------|
| `$value`    | **mixed** | Raw query var or filter value.                          |
| `$fallback` | **int**   | Value used for a non-scalar or a number below $minimum. |
| `$minimum`  | **int**   | Smallest accepted integer. The parent allows 0.         |

***

### register_tainacan_oficial_view_modes

Registers Tainacan official View Modes and their placeholders

```php
public register_tainacan_oficial_view_modes(): mixed
```

***

### sanitize_public_items_list_atts

Restrict public shortcode attributes for item lists.

```php
private sanitize_public_items_list_atts(array $atts): array
```

**Parameters:**

| Parameter | Type      | Description                                  |
|-----------|-----------|----------------------------------------------|
| `$atts`   | **array** | Shortcode attributes after shortcode_atts(). |

***

### decode_selected_items_argument

Decode selected_items from an array, a JSON string, or a comma-separated list.

```php
private decode_selected_items_argument(mixed $selected_items): array
```

**Parameters:**

| Parameter         | Type      | Description |
|-------------------|-----------|-------------|
| `$selected_items` | **mixed** |             |

***

### selected_items_contain_objects

Whether a selected_items list contains item objects rather than IDs.

```php
private selected_items_contain_objects(array $items): bool
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$items`  | **array** |             |

***

### extract_selected_item_ids

Extract positive item IDs from a list of IDs or item objects.

```php
private extract_selected_item_ids(array $items): int[]
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$items`  | **array** |             |

***

### prepare_parent_items_for_markup

Keep parent item objects out of data attributes.

```php
private prepare_parent_items_for_markup(array& $args, string $block_id): string
```

The mount node receives only IDs. Full objects, when an internal caller
already fetched them, are printed in a JSON script that post authors
cannot write.

**Parameters:**

| Parameter   | Type       | Description                         |
|-------------|------------|-------------------------------------|
| `$args`     | **array**  | Render arguments, updated in place. |
| `$block_id` | **string** | Mount node ID.                      |

**Return Value:**

Script markup, or an empty string.

***

### render_parent_items_payload_script

Print parent item objects in a JSON script keyed by the mount node ID.

```php
private render_parent_items_payload_script(string $block_id, array $items): string
```

**Parameters:**

| Parameter   | Type       | Description                                 |
|-------------|------------|---------------------------------------------|
| `$block_id` | **string** | Mount node ID.                              |
| `$items`    | **array**  | Item objects already fetched by the caller. |

***

### parse_id_list

Parses a list of IDs from an array or a JSON string.

```php
private parse_id_list(mixed $ids): int[]
```

Non-numeric values and IDs below 1 are dropped.

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$ids`    | **mixed** |             |

***

### convert_params_to_camel_case

Converts snake_case keys to camelCase

```php
private convert_params_to_camel_case(mixed $params): mixed
```

**Parameters:**

| Parameter | Type      | Description |
|-----------|-----------|-------------|
| `$params` | **mixed** |             |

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
