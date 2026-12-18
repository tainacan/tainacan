# Creating a Custom Filter Type

Filter types are the search controls attached to a metadata field. Examples are "Checkbox List", "Select", "Numeric" and "Date". Each filter type is a PHP class plus a web component rendered in the faceted search.

Developers can register further filter types from a plugin. This article follows the same path as [Creating a Metadata Type](creating-metadata-type.md):

- [Registering](#registering-your-filter-type) the filter type
- Creating the [PHP class](#creating-the-php-class)
- Creating the [Vue component](#creating-the-vue-component) for the faceted search
- Creating the [options form](#creating-the-options-form)
- [Listing values](#listing-values-in-one-request) and the batch facets request
- Building the component from a [`.vue` file](#building-from-a-vue-file)

## Registering your filter type

Register the class on `tainacan-register-filter-type`. The callback receives the filter type helper. For this article the plugin adds a numeric control named "Custom Filter Type". The main file `custom-filter-type.php` looks like this:

```php
<?php
/*
Plugin Name: Custom Filter Type
Description: A filter type that compares a numeric metadata value.
Author: Your Name Here
Version: 0.1
Text Domain: custom-filter-type
License: GPLv2 or later
*/
add_action( 'tainacan-register-filter-type', 'register_custom_filter_type' );
function register_custom_filter_type( $helper ) {
    require_once plugin_dir_path( __FILE__ ) . 'filter_type/class-custom-filter-type.php';

    $helper->register_filter_type(
        'custom-filter-type',
        'Custom_Filter_Type',
        plugin_dir_url( __FILE__ ) . 'filter_type/filter-type.js'
    );
}

add_action( 'tainacan-register-vuejs-component', 'register_custom_filter_type_form' );
function register_custom_filter_type_form( $helper ) {
    $helper->register_vuejs_component(
        'custom-filter-type-form',
        plugin_dir_url( __FILE__ ) . 'filter_type/filter-type-form.js'
    );
}
```

`register_filter_type` takes a unique script handle, the class name, and the URL of the search component. `register_vuejs_component` is the same helper used by metadata forms. It loads the options form.

The class name passed to `register_filter_type` is the name Tainacan instantiates. It does not need to live in the `Tainacan\Filter_Types` namespace.

## Creating the PHP class

The class extends `\Tainacan\Filter_Types\Filter_Type`. Do not call `parent::__construct()`. The base constructor is not part of the registration path. The helper already registers the class name.

```php
<?php
class Custom_Filter_Type extends \Tainacan\Filter_Types\Filter_Type {

    function __construct() {
        $this->set_name( __( 'Custom Filter Type', 'custom-filter-type' ) );
        $this->set_supported_types( [ 'float' ] );
        $this->set_component( 'tainacan-filter-custom' );
        $this->set_form_component( 'tainacan-filter-form-custom' );
        $this->set_use_max_options( false );
        $this->set_use_input_placeholder( false );
        $this->set_default_options( [
            'step' => 1,
        ] );
        $this->set_preview_template( '
            <div>
                <input type="number" value="1" class="input is-small">
            </div>
        ' );
    }
}
```

Methods used while setting the type up:

- **set_name( string $name )** — the label shown when the user picks a filter type. Translate it with the plugin text domain.
- **set_supported_types( array $types )** — metadata primitive types this filter can be attached to. The values in use are `string`, `long_string`, `date`, `float`, `item`, `term` and `control`. A filter whose supported types do not include the metadata primitive type is rejected when the filter is saved.
- **set_component( string $component_name )** — the Vue component rendered in the faceted search. Prefix it with `tainacan-filter-` so it does not collide with another plugin.
- **set_preview_template( string $template )** — HTML shown in the filter type tooltip. [Bulma](https://bulma.io ":ignore") classes match the admin. The preview is optional.
- **set_use_max_options( bool $enabled )** — whether the filter form offers "maximum options". Turn it off for a control that does not list values, such as a single number.
- **set_use_input_placeholder( bool $enabled )** — whether the filter form offers a placeholder. Turn it off when the control has no empty state to label.
- **set_facet_batch( bool $enabled )** — whether the first page of values joins the [batch facets request](#listing-values-in-one-request). The default is `false`. Leave it false for this numeric example.

### Filter type options

`set_form_component` and `set_default_options` add fields to the filter configuration screen, the same way a metadata type adds fields to the metadata form.

- **set_form_component( string $component_name )** — the Vue component rendered inside the filter form. Prefix it with `tainacan-filter-form-`.
- **set_default_options( array $options )** — the option slugs and their initial values.

Labels for those options come from `get_form_labels()`. The title is the field label. The description is the tooltip.

```php
public function get_form_labels() {
    return [
        'step' => [
            'title' => __( 'Step', 'custom-filter-type' ),
            'description' => __( 'Amount added or removed by the numeric control.', 'custom-filter-type' ),
        ],
    ];
}
```

`validate_options()` runs before the filter is saved. Return `true` when the options are valid. Return an array of option slug to error message when they are not. The parent method checks that the metadata primitive type is supported. Call it first.

```php
public function validate_options( \Tainacan\Entities\Filter $filter ) {
    $parent = parent::validate_options( $filter );
    if ( is_array( $parent ) ) {
        return $parent;
    }

    $step = $this->get_option( 'step' );
    if ( is_numeric( $step ) ) {
        return true;
    }

    return [
        'step' => __( 'Step must be a number.', 'custom-filter-type' ),
    ];
}
```

Read one option with `get_option( $key )`. It returns the saved value, then the default, then an empty string.

## Creating the Vue component

The search component is rendered by the faceted search for each filter of this type. Register it on `window.tainacan_extra_components` under the same name passed to `set_component`.

```javascript
window.tainacan_extra_components =
    typeof window.tainacan_extra_components != "undefined"
        ? window.tainacan_extra_components
        : {};

const TainacanFilterCustom = {
    name: "TainacanFilterCustom",
    props: {
        filter: Object,
        query: Object,
        isRepositoryLevel: Boolean,
        isUsingElasticSearch: Boolean,
        isLoadingItems: Boolean,
        currentCollectionId: [Number, String]
    },
    emits: ["input", "update-parent-collapse"],
    data: function () {
        return { value: null };
    },
    computed: {
        step: function () {
            var options = this.filter && this.filter.filter_type_options;
            return options && options.step ? options.step : 1;
        }
    },
    methods: {
        onChange: function (event) {
            this.value = event.target.value;
            this.$emit("input", {
                filter: "custom",
                compare: "=",
                metadatum_id: this.filter.metadatum.metadatum_id,
                collection_id: this.filter.collection_id,
                value: this.value,
                type: "NUMERIC"
            });
        }
    },
    template: `
        <input
            type="number"
            class="input is-small"
            :step="step"
            :value="value"
            @input="onChange">
    `
};

window.tainacan_extra_components["tainacan-filter-custom"] = TainacanFilterCustom;
```

> [!WARNING]
> Keep the `window.tainacan_extra_components` object. Assign one key. Replacing the object drops components registered by other plugins.

The parent passes these props:

- `filter` — the filter entity, including `metadatum`, `filter_type_options` and `filter_type_object`.
- `query` — the current search query.
- `isRepositoryLevel` — the control is on the repository items list.
- `isUsingElasticSearch` — facet values for this request come from the item search aggregations.
- `isLoadingItems` — the item list request is in flight.
- `currentCollectionId` — the collection being searched, including when the filter belongs to the repository level.

The component emits `input` with the clause to add to the search. A metadata clause needs `metadatum_id`, `collection_id`, `value` and usually `compare`. A taxonomy clause also needs `taxonomy` and `terms`. The search listens for that event and stores a meta query or a tax query. Emit `update-parent-collapse` with `true` or `false` when an empty value list should collapse the filter.

Props are read-only. Copy `value` into `data` when the control edits it locally.

## Creating the options form

The form component receives the current options as `value` and emits the next options object. It is not wrapped in a `<form>`. The filter edition form is the parent.

```javascript
window.tainacan_extra_components =
    typeof window.tainacan_extra_components != "undefined"
        ? window.tainacan_extra_components
        : {};

const TainacanFilterFormCustom = {
    name: "TainacanFilterFormCustom",
    props: {
        value: Object
    },
    emits: ["input"],
    data: function () {
        return { step: 1 };
    },
    created: function () {
        this.step = this.value && this.value.step ? this.value.step : 1;
    },
    methods: {
        onUpdateStep: function (event) {
            this.$emit("input", { step: event.target.value });
        }
    },
    template: `
        <div class="field">
            <label class="label">{{ $i18n.getHelperTitle('tainacan-filter-custom', 'step') }}</label>
            <input class="input" type="number" :value="step" @input="onUpdateStep">
        </div>
    `
};

window.tainacan_extra_components["tainacan-filter-form-custom"] = TainacanFilterFormCustom;
```

`$i18n.getHelperTitle` and `$i18n.getHelperMessage` read the strings returned by `get_form_labels()`. The key is the component name from `set_component`, not the form component name.

## Listing values in one request

Checkbox, select, taxonomy checkbox and taxonomy select show a page of metadata values. Their first page is loaded with the other filters of the same collection and the same query, in one request: `GET /collection/{id}/facets?metadatum_ids=…`. The response is an object keyed by metadatum id. Each entry has `values`, `last_term`, `total` and `pages`.

A filter type joins that request when its constructor calls `set_facet_batch( true )`. The default is `false`. Call it only when the search component loads that first page through one of these methods from the filter mixin:

- `getValuesPlainText` for a text, numeric or relationship value list
- `getValuesTaxonomy` for terms
- `getValuesRelationship` for related items

The core list components do this. A component registered from a plugin on `window.tainacan_extra_components` does not include that mixin. A request it makes itself to `/facets/{metadatum_id}` stays one request per filter. `set_facet_batch( true )` does not wrap that request. Leave the flag false unless the component calls one of the three methods.

These calls stay on `/facets/{metadatum_id}` even when the flag is true:

- a typed search inside the options
- the next page ("view more")
- the children of a taxonomy term

Under ElasticPress the first page normally comes from the item search. The component passes `useFacetsApi: true` only when that page must be read from the facets endpoint, for example because it needs the total and `last_term` for "view more". The mixin does not infer this from other arguments.

`tainacan-facet-batch-enabled` turns the client batch off for the whole site. Returning false from that filter keeps one request per filter. The per-facet endpoint remains.

```php
add_filter( 'tainacan-facet-batch-enabled', '__return_false' );
```

A control that does not list values, such as the numeric input in this article, does not call `set_facet_batch`. A script that paints its own tree and never calls the mixin, such as a sidebar that reads terms with `get_terms()`, does not either.

## Building from a `.vue` file

A single-file component, or a third-party Vue library, has to be bundled into the one script URL passed to `register_filter_type`. The steps are the same as [Advanced usage of Vue Components](creating-metadata-type.md#advanced-usage-of-vue-components): a `package.json`, a Webpack config, the `.vue` file, and a `.js` entry that assigns the component to `window.tainacan_extra_components`. Point `script_path` at the built file.

The bundle's output name is not the source file name. Update the URL in the plugin file after the output path is set.

## Wrapping up

A filter type is a class registered on `tainacan-register-filter-type`, a search component, and an optional options form. `set_supported_types` decides which metadata can use it. The search component emits `input` with the clause to apply. `set_facet_batch( true )` is for a list whose first page is loaded by `getValuesPlainText`, `getValuesTaxonomy` or `getValuesRelationship`.

The core types live under `src/views/admin/components/filter-types/`. Questions can go to the [repository](https://github.com/tainacan/tainacan ":ignore") or the [community forum](https://tainacan.discourse.group ":ignore").
