<template>
    <div 
            ref="items-page-container"
            :class="{ 
                'is-filters-menu-open': isFiltersModalActive && !openAdvancedSearch
            }"
            class="admin-items-list page-container">

        <tainacan-external-link
                v-if="isRepositoryLevel" 
                :link-label="$i18n.get('label_view_items_on_website')"
                :link-url="repositoryItemsURL" />
        <tainacan-external-link
                v-else
                :link-label="$i18n.get('label_view_collection_on_website')"
                :link-url="collection && collection.url ? collection.url : ''" />

        <!-- PAGE TITLE --------------------- -->
        <tainacan-title 
                v-if="!$adminOptions.hideItemsListPageTitle"
                :is-sticky="true">

            <h1>
                {{ $route.meta.title }} <span class="is-italic has-text-weight-semibold">{{ !isRepositoryLevel && collection && collection.name ? collection.name : '' }}</span>
            </h1>

            <!-- Item Creation Dropdown (or button, if few options are available) -->
            <div 
                    v-if="!$adminOptions.hideItemsListCreationDropdown &&
                        ( 
                            ( collection && collection.current_user_can_edit_items ) ||
                            isRepositoryLevel
                        )"
                    class="search-control-item">
                <router-link
                        v-if="$adminOptions.hideItemsListCreationDropdownBulkAdd && $adminOptions.hideItemsListCreationDropdownImport"
                        v-show="!isRepositoryLevel"
                        v-slot="{ navigate }"
                        :to="{ path: $routerHelper.getNewItemPath(collectionId) }"
                        custom>
                    <button
                            id="item-creation-options-dropdown"
                            type="button"
                            role="link"
                            class="button is-secondary"
                            @click="navigate()"
                            @keydown.enter="navigate()"
                            @keydown.space="navigate()">
                        <span class="is-hidden-touch">{{ $i18n.getFrom('items','add_new') }}</span>
                        <span class="is-hidden-desktop">{{ $i18n.get('add') }}</span>
                        <span class="icon">
                            <i class="tainacan-icon tainacan-icon-1-125em tainacan-icon-add" />
                        </span>
                    </button>
                </router-link>
                <b-dropdown
                        v-else
                        id="item-creation-options-dropdown"
                        ref="itemCreationOptionsDropdown"
                        v-a11y-dropdown
                        :trigger-tabindex="-1"
                        :mobile-modal="true"
                        trap-focus>
                    <template #trigger>
                        <button class="button is-secondary">
                            <span class="is-hidden-touch">{{ $i18n.getFrom('items','add_new') }}</span>
                            <span class="is-hidden-desktop">{{ $i18n.get('add') }}</span>
                            <span class="icon">
                                <i class="tainacan-icon tainacan-icon-1-25em tainacan-icon-arrowdown" />
                            </span>
                        </button>
                    </template>
                    <b-dropdown-item v-if="!isRepositoryLevel">
                        <router-link
                                v-slot="{ navigate }"
                                :to="{ path: $routerHelper.getNewItemPath(collectionId) }"
                                custom>
                            <div
                                    id="a-create-item"
                                    role="link"
                                    tabindex="0"
                                    @click="navigate()"
                                    @keydown.enter.prevent="navigate()"
                                    @keydown.space.prevent="navigate()">
                                {{ $i18n.get('add_one_item') }}
                            </div>
                        </router-link>
                    </b-dropdown-item>
                    <b-dropdown-item v-if="isRepositoryLevel">
                        <div
                                id="a-create-item"
                                role="button"
                                tabindex="0"
                                @click="onOpenCollectionsModal"
                                @keydown.enter.prevent="onOpenCollectionsModal"
                                @keydown.space.prevent="onOpenCollectionsModal">
                            {{ $i18n.get('add_one_item') }}
                        </div>
                    </b-dropdown-item>
                    <b-dropdown-item v-if="!isRepositoryLevel && !$adminOptions.hideItemsListCreationDropdownBulkAdd">
                        <router-link
                                v-slot="{ navigate }"
                                :to="{ path: $routerHelper.getNewItemBulkAddPath(collectionId) }"
                                custom>
                            <div
                                    id="a-item-add-bulk"
                                    role="link"
                                    tabindex="0"
                                    @click="navigate()"
                                    @keydown.enter.prevent="navigate()"
                                    @keydown.space.prevent="navigate()">
                                {{ $i18n.get('add_items_bulk') }}
                                <br> 
                                <small class="is-small">{{ $i18n.get('info_bulk_add_items') }}</small>
                            </div>
                        </router-link>
                    </b-dropdown-item>
                    <b-dropdown-item v-if="!$adminOptions.hideItemsListCreationDropdownImport && $userCaps.hasCapability('manage_tainacan')">
                        <div
                                id="a-import-items"
                                role="button"
                                tabindex="0"
                                @click="onOpenImportersModal"
                                @keydown.enter.prevent="onOpenImportersModal"
                                @keydown.space.prevent="onOpenImportersModal">
                            {{ $i18n.get('label_import_items') }}
                            <br>
                            <small class="is-small">{{ $i18n.get('info_import_items') }}</small>
                        </div>
                    </b-dropdown-item>
                </b-dropdown>
            </div>
        </tainacan-title>

        <!-- SEARCH CONTROL ------------------------- -->
        <div
                ref="search-control"
                aria-labelledby="search-control-landmark"
                role="region"
                class="search-control"  
                :style="isAdminIframeMode ? '--tainacan-container-padding: 6px; position: unset; top: unset;' : ''">
            <h2 
                    id="search-control-landmark"
                    class="sr-only">
                {{ $i18n.get('label_sort_visualization') }}
            </h2>

            <!-- Text simple search -->
            <div class="search-control-item search-control-item--search">
                <div class="search-area">
                    <!-- Search-as-you-type: plain input (no multi-word dropdown; matching UX lives in empty state). -->
                    <b-input
                            v-if="searchAsYouTypeEnabled"
                            size="is-small"
                            :placeholder="textualSearchPlaceholder"
                            type="search"
                            :aria-label="textualSearchPlaceholder"
                            :model-value="searchQuery"
                            :loading="isLoadingItems && !!(searchQuery || futureSearchQuery)"
                            icon="magnify"
                            :disabled="openAdvancedSearch"
                            @update:model-value="typeFutureSearch"
                            @keyup.enter="updateSearch()" />
                    <!-- Enter mode: dropdown explains matching, offers matching mode and advanced search. -->
                    <b-dropdown
                            v-else
                            ref="tainacan-textual-search-input"
                            v-a11y-dropdown
                            :trigger-tabindex="-1"
                            class="tainacan-textual-search-input"
                            :mobile-modal="false"
                            :disabled="openAdvancedSearch"
                            :triggers="hasSearchByMoreThanOneWord ? ['click','contextmenu','focus'] : []">
                        <template #trigger>
                            <b-input
                                    size="is-small"
                                    :placeholder="textualSearchPlaceholder"
                                    type="search"
                                    :aria-label="textualSearchPlaceholder"
                                    :model-value="searchQuery"
                                    icon-right="magnify"
                                    icon-right-clickable
                                    :disabled="openAdvancedSearch"
                                    @update:model-value="typeFutureSearch"
                                    @keyup.enter="updateSearch()"
                                    @icon-right-click="updateSearch()" />
                        </template>
                        <b-dropdown-item
                                custom
                                :focusable="false">
                            <p class="help">
                                {{ $i18n.get('label_search_matching_mode') }}
                            </p>
                            <b-radio
                                    :model-value="searchMatchMode"
                                    native-value="all"
                                    name="items-page-search-match-mode"
                                    @update:model-value="$eventBusSearch.setSearchMode($event)">
                                {{ $i18n.get('label_search_match_all_words') }}
                            </b-radio>
                            <b-radio
                                    :model-value="searchMatchMode"
                                    native-value="any"
                                    name="items-page-search-match-mode"
                                    @update:model-value="$eventBusSearch.setSearchMode($event)">
                                {{ $i18n.get('label_search_match_any_word') }}
                            </b-radio>
                            <b-radio
                                    :model-value="searchMatchMode"
                                    native-value="phrase"
                                    name="items-page-search-match-mode"
                                    @update:model-value="$eventBusSearch.setSearchMode($event)">
                                {{ $i18n.get('label_search_match_phrase') }}
                            </b-radio>
                            <small class="is-small help">{{ $i18n.get('info_use_search_separated_words') }}</small>
                        </b-dropdown-item>
                        <b-dropdown-item
                                v-if="!$adminOptions.hideItemsListAdvancedSearch"
                                :focusable="false"
                                @click="openAdvancedSearch = !openAdvancedSearch; $eventBusSearch.clearAllFilters();">
                            {{ $i18n.get('info_for_more_metadata_search_options_use') }}&nbsp; 
                            <a 
                                    role="button"
                                    tabindex="0"
                                    :aria-expanded="openAdvancedSearch"
                                    :aria-controls="openAdvancedSearch ? 'advanced-search-container' : undefined"
                                    :aria-label="openAdvancedSearch ? $i18n.get('label_close_advanced_search') : $i18n.get('label_open_advanced_search')"
                                    @click="openAdvancedSearch = !openAdvancedSearch; $eventBusSearch.clearAllFilters();"
                                    @keydown.enter.prevent="openAdvancedSearch = !openAdvancedSearch; $eventBusSearch.clearAllFilters();"
                                    @keydown.space.prevent="openAdvancedSearch = !openAdvancedSearch; $eventBusSearch.clearAllFilters();">
                                {{ $i18n.get('advanced_search') }}
                            </a>
                        </b-dropdown-item>
                    </b-dropdown>
                    <a
                            v-if="!$adminOptions.hideItemsListAdvancedSearch"
                            role="button"
                            tabindex="0"
                            class="advanced-search-toggle"
                            :class="openAdvancedSearch ? 'is-open' : 'is-closed'"
                            :aria-expanded="openAdvancedSearch"
                            :aria-controls="openAdvancedSearch ? 'advanced-search-container' : undefined"
                            :aria-label="openAdvancedSearch ? $i18n.get('label_close_advanced_search') : $i18n.get('label_open_advanced_search')"
                            @click="openAdvancedSearch = !openAdvancedSearch; $eventBusSearch.clearAllFilters();"
                            @keydown.enter.prevent="openAdvancedSearch = !openAdvancedSearch; $eventBusSearch.clearAllFilters();"
                            @keydown.space.prevent="openAdvancedSearch = !openAdvancedSearch; $eventBusSearch.clearAllFilters();">
                        {{ $i18n.get('advanced_search') }}
                        <span
                                class="icon"
                                aria-hidden="true">
                            <i class="tainacan-icon tainacan-icon-search" />
                        </span>
                    </a>
                </div>
            </div>

            <!-- Displayed Metadata Dropdown -->
            <div 
                    v-if="!$adminOptions.hideDisplayedMetadataDropdown"
                    class="search-control-item">
                <b-dropdown
                        ref="displayedMetadataDropdown" 
                        v-tooltip="{
                            delay: {
                                show: 500,
                                hide: 300,
                            },
                            content: (totalItems <= 0 || adminViewMode == 'grid'|| adminViewMode == 'cards' || adminViewMode == 'masonry' || adminViewMode == 'mosaic') ? (adminViewMode == 'grid'|| adminViewMode == 'cards' || adminViewMode == 'masonry' || adminViewMode == 'mosaic') ? $i18n.get('info_current_view_mode_metadata_not_allowed') : $i18n.get('info_cant_select_metadata_without_items') : $i18n.get('label_displayed_metadata'),
                            autoHide: false,
                            placement: 'auto-start',
                            popperClass: ['tainacan-tooltip', 'tooltip', isRepositoryLevel ? 'tainacan-repository-tooltip' : '']
                        }"
                        v-a11y-dropdown
                        :mobile-modal="true"
                        :disabled="totalItems <= 0 || adminViewMode == 'grid'|| adminViewMode == 'cards' || adminViewMode == 'masonry' || adminViewMode == 'mosaic'"
                        class="show metadata-options-dropdown"
                        trap-focus>
                    <template #trigger>
                        <button
                                :disabled="totalItems <= 0 || adminViewMode == 'grid'|| adminViewMode == 'cards' || adminViewMode == 'masonry' || adminViewMode == 'mosaic'"
                                :aria-label="$i18n.get('label_displayed_metadata')"
                                class="button is-white">
                            <span 
                                    aria-hidden="true"
                                    class="gray-icon is-small">
                                <i class="tainacan-icon tainacan-icon-1-25em tainacan-icon-metadata" />
                            </span>
                            &nbsp;&nbsp;
                            <span>{{ $i18n.get('metadata') }}</span>
                            <span class="icon">
                                <i class="tainacan-icon tainacan-icon-1-25em tainacan-icon-arrowdown" />
                            </span>
                        </button>
                    </template>
                    <div class="metadata-options-container">
                        <b-dropdown-item
                                v-for="(column, index) in localDisplayedMetadata"
                                :key="index"
                                class="control"
                                :class="{ 'is-active': column.display }"
                                custom>
                            <b-checkbox
                                    v-model="column.display"
                                    :native-value="column.display">
                                {{ column.name }}
                            </b-checkbox>
                        </b-dropdown-item>   
                    </div>
                    <div class="dropdown-item-apply">
                        <button 
                                aria-controls="items-list-results"
                                class="button is-success"
                                @click="onChangeDisplayedMetadata()">
                            {{ $i18n.get('label_apply_changes') }}
                        </button>
                    </div>  
                </b-dropdown>
            </div>
            
            <!-- New style for Order and OrderBy Dropdown -->
            <div class="search-control-item">
                <b-dropdown
                        ref="sortingDropdown" 
                        v-a11y-dropdown
                        :trigger-tabindex="-1"
                        :mobile-modal="true"
                        :multiple="false"
                        class="show sorting-options-dropdown"
                        trap-focus
                        :close-on-click="false"
                        @active-change="() => { newOrder = order; newOrderBy = orderBy; }">
                    <template #trigger>
                        <button
                                v-tooltip="{
                                    delay: {
                                        show: 500,
                                        hide: 300,
                                    },
                                    content: $i18n.getWithVariables('info_sorting_%s_by_%s', [order == 'ASC' ? $i18n.get('label_ascending') : $i18n.get('label_descending'), orderByName]),
                                    autoHide: false,
                                    html: true,
                                    placement: 'auto-start',
                                    popperClass: ['tainacan-tooltip', 'tooltip', isRepositoryLevel ? 'tainacan-repository-tooltip' : '']
                                }"
                                :aria-label="$i18n.get('label_sorting')"
                                class="button is-white">
                            <span 
                                    aria-hidden="true"
                                    class="is-small gray-icon">
                                <i 
                                        :class="order == 'DESC' ? 'tainacan-icon-sortdescending' : 'tainacan-icon-sortascending'"
                                        class="tainacan-icon" />
                            </span>
                            &nbsp;
                            <span class="is-hidden-touch is-hidden-desktop-only">{{ $i18n.get('label_sorting') }}</span>
                            <span class="is-hidden-widescreen">{{ $i18n.get('label_sort') }}</span>
                            <span class="icon">
                                <i class="tainacan-icon tainacan-icon-1-25em tainacan-icon-arrowdown" />
                            </span>
                        </button>
                    </template>
                    <div class="sorting-options-container">
                        <div class="sorting-options-container-direction">
                            <b-dropdown-item
                                    aria-controls="items-list-results"
                                    role="button"
                                    :class="{ 'is-active': newOrder == 'DESC' }"
                                    :value="'DESC'"
                                    @click="newOrder = 'DESC'">
                                <span 
                                        aria-hidden="true"
                                        class="icon gray-icon">
                                    <i class="tainacan-icon tainacan-icon-sortdescending" />
                                </span>
                                <span>{{ $i18n.get('label_descending') }}</span>
                            </b-dropdown-item>
                            <b-dropdown-item
                                    aria-controls="items-list-results"
                                    role="button"
                                    :class="{ 'is-active': newOrder == 'ASC' }"
                                    :value="'ASC'"
                                    @click="newOrder = 'ASC'">
                                <span 
                                        aria-hidden="true"
                                        class="icon gray-icon">
                                    <i class="tainacan-icon tainacan-icon-sortascending" />
                                </span>
                                <span>{{ $i18n.get('label_ascending') }}</span>
                            </b-dropdown-item>
                        </div>
                        <div class="sorting-options-container-orderby">
                            <template 
                                    v-for="metadatum of sortingOptions"
                                    :key="metadatum.slug">
                                <b-dropdown-item
                                        v-if="metadatum != undefined"
                                        aria-controls="items-list-results"
                                        role="button"
                                        :class="{ 'is-active': (newOrderBy != 'meta_value' && newOrderBy != 'meta_value_num' && (JSON.stringify(newOrderBy) == JSON.stringify($orderByHelper.getOrderByForMetadatum(metadatum)))) || ((newOrderBy == 'meta_value' || newOrderBy == 'meta_value_num') && metaKey == metadatum.id) }"
                                        :value="metadatum"
                                        @click="newOrderBy = $orderByHelper.getOrderByForMetadatum(metadatum);">
                                    {{ metadatum.name }}
                                </b-dropdown-item>
                            </template>
                        </div>
                    </div>
                    <div class="dropdown-item-apply">
                        <button 
                                aria-controls="items-list-results"
                                class="button is-success"
                                @click="onChangeOrderAndOrderBy(newOrder, newOrderBy)">
                            {{ $i18n.get('label_apply_changes') }}
                        </button>
                    </div>  
                </b-dropdown>
            </div>

            <div class="search-control-item search-control-item-visualization">
                <b-field>
                    <b-dropdown
                            v-a11y-dropdown
                            :mobile-modal="true"
                            position="is-bottom-left"
                            :aria-label="$i18n.get('label_view_mode')"
                            trap-focus
                            @change="onChangeAdminViewMode($event)">
                        <template #trigger>
                            <button
                                    v-tooltip="{
                                        content: adminViewMode != undefined ? $i18n.get('label_' + adminViewMode) : $i18n.get('label_table'),
                                        delay: {
                                            show: 500,
                                            hide: 300,
                                        },
                                        autoHide: false,
                                        placement: 'auto-start',
                                        popperClass: ['tainacan-tooltip', 'tooltip', isRepositoryLevel ? 'tainacan-repository-tooltip' : '']
                                    }"
                                    :aria-label="$i18n.get('label_view_mode')"
                                    class="button is-white">
                                <span 
                                        aria-hidden="true"
                                        class="view-mode-icon is-small gray-icon">
                                    <i 
                                            v-if="adminViewMode !== 'map'"
                                            :class="{
                                                'tainacan-icon-viewtable' : ( adminViewMode == 'table' || adminViewMode == undefined),
                                                'tainacan-icon-viewcards' : adminViewMode == 'cards',
                                                'tainacan-icon-viewminiature' : adminViewMode == 'grid',
                                                'tainacan-icon-viewrecords' : adminViewMode == 'records',
                                                'tainacan-icon-viewlist' : adminViewMode == 'list',
                                                'tainacan-icon-viewmasonry' : adminViewMode == 'masonry' || adminViewMode == 'mosaic',
                                                'tainacan-icon-rotate-90' : adminViewMode == 'mosaic'
                                            }"
                                            class="tainacan-icon tainacan-icon-1-25em" />
                                    <svg
                                            v-else
                                            xmlns="http://www.w3.org/2000/svg"
                                            viewBox="0 0 24 24"
                                            style="fill: var(--tainacan-info-color)">
                                        <path d="M15,19L9,16.89V5L15,7.11M20.5,3C20.44,3 20.39,3 20.34,3L15,5.1L9,3L3.36,4.9C3.15,4.97 3,5.15 3,5.38V20.5A0.5,0.5 0 0,0 3.5,21C3.55,21 3.61,21 3.66,20.97L9,18.9L15,21L20.64,19.1C20.85,19 21,18.85 21,18.62V3.5A0.5,0.5 0 0,0 20.5,3Z" />
                                    </svg>
                                </span>
                                &nbsp;&nbsp;
                                <span class="is-hidden-touch is-hidden-desktop-only">
                                    {{ $i18n.get('label_visualization') }}
                                </span>
                                <span class="is-hidden-widescreen">
                                    {{ $i18n.get('label_view_on') }}
                                </span>
                                <span class="icon">
                                    <i class="tainacan-icon tainacan-icon-1-25em tainacan-icon-arrowdown" />
                                </span>
                            </button>
                        </template>
                        <b-dropdown-item 
                                aria-controls="items-list-results"
                                role="button"
                                :class="{ 'is-active': adminViewMode == 'table' }"
                                :value="'table'">
                            <span 
                                    aria-hidden="true"
                                    class="icon gray-icon">
                                <i class="tainacan-icon tainacan-icon-viewtable" />
                            </span>
                            <span>{{ $i18n.get('label_table') }}</span>
                        </b-dropdown-item>
                        <b-dropdown-item 
                                aria-controls="items-list-results"
                                role="button"
                                :class="{ 'is-active': adminViewMode == 'cards' }"
                                :value="'cards'">
                            <span 
                                    aria-hidden="true"
                                    class="icon gray-icon">
                                <i class="tainacan-icon tainacan-icon-viewcards" />
                            </span>
                            <span>{{ $i18n.get('label_cards') }}</span>
                        </b-dropdown-item>
                        <b-dropdown-item 
                                v-if="!hidesItemsThumbnail"
                                aria-controls="items-list-results"
                                role="button"
                                :class="{ 'is-active': adminViewMode == 'mosaic' }"
                                :value="'mosaic'">
                            <span 
                                    aria-hidden="true"
                                    class="icon gray-icon">
                                <i class="tainacan-icon tainacan-icon-viewmasonry tainacan-icon-rotate-90" />
                            </span>
                            <span>{{ $i18n.get('label_mosaic') }}</span>
                        </b-dropdown-item>
                        <b-dropdown-item
                                v-if="!hidesItemsThumbnail" 
                                aria-controls="items-list-results"
                                role="button"
                                :class="{ 'is-active': adminViewMode == 'grid' }"
                                :value="'grid'">
                            <span 
                                    aria-hidden="true"
                                    class="icon gray-icon">
                                <i class="tainacan-icon tainacan-icon-viewminiature" />
                            </span>
                            <span>{{ $i18n.get('label_thumbnails') }}</span>
                        </b-dropdown-item>
                        <b-dropdown-item 
                                aria-controls="items-list-results"
                                role="button"
                                :class="{ 'is-active': adminViewMode == 'records' }"
                                :value="'records'">
                            <span 
                                    aria-hidden="true"
                                    class="icon gray-icon">
                                <i class="tainacan-icon tainacan-icon-viewrecords" />
                            </span>
                            <span>{{ $i18n.get('label_records') }}</span>
                        </b-dropdown-item>
                        <b-dropdown-item 
                                v-if="!hidesItemsThumbnail"
                                aria-controls="items-list-results"
                                role="button"
                                :class="{ 'is-active': adminViewMode == 'masonry' }"
                                :value="'masonry'">
                            <span 
                                    aria-hidden="true"
                                    class="icon gray-icon">
                                <i class="tainacan-icon tainacan-icon-viewmasonry" />
                            </span>
                            <span>{{ $i18n.get('label_masonry') }}</span>
                        </b-dropdown-item>
                        <b-dropdown-item 
                                aria-controls="items-list-results"
                                role="button"
                                :class="{ 'is-active': adminViewMode == 'list' }"
                                :value="'list'">
                            <span 
                                    aria-hidden="true"
                                    class="icon gray-icon">
                                <i class="tainacan-icon tainacan-icon-viewlist" />
                            </span>
                            <span>{{ $i18n.get('label_list') }}</span>
                        </b-dropdown-item>
                        <b-dropdown-item 
                                aria-controls="items-list-results"
                                role="button"
                                :class="{ 'is-active': adminViewMode == 'map' }"
                                :value="'map'">
                            <span 
                                    style="width: 2em; margin-left: -0.45em; padding-right: 6px;"
                                    aria-hidden="true"
                                    class="icon gray-icon">
                                <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 24 24"
                                        style="fill: var(--tainacan-info-color)">
                                    <path d="M15,19L9,16.89V5L15,7.11M20.5,3C20.44,3 20.39,3 20.34,3L15,5.1L9,3L3.36,4.9C3.15,4.97 3,5.15 3,5.38V20.5A0.5,0.5 0 0,0 3.5,21C3.55,21 3.61,21 3.66,20.97L9,18.9L15,21L20.64,19.1C20.85,19 21,18.85 21,18.62V3.5A0.5,0.5 0 0,0 20.5,3Z" />
                                </svg>
                            </span>
                            <span>{{ $i18n.get('label_map') }}</span>
                        </b-dropdown-item>
                    </b-dropdown>
                </b-field>
            </div>

            <!-- Exposers or alternative links modal button -->
            <div 
                    v-if="!$adminOptions.hideItemsListExposersButton"
                    class="search-control-item">
                <button 
                        class="button is-white"
                        :aria-label="$i18n.get('label_view_as')"
                        :disabled="totalItems == undefined || totalItems <= 0"
                        @click="openExposersModal()">
                    <span 
                            aria-hidden="true"
                            class="gray-icon">
                        <i class="tainacan-icon tainacan-icon-1-25em tainacan-icon-viewas" />
                    </span>
                    <span>{{ $i18n.get('label_view_as') }}</span>
                </button>
            </div>

        </div>

        <!-- Button for hiding filters -->
        <button 
                v-if="!openAdvancedSearch"
                id="filter-menu-compress-button"
                v-tooltip="{
                    delay: {
                        show: 500,
                        hide: 300,
                    },
                    content: !isFiltersModalActive ? $i18n.get('label_show_filters') : $i18n.get('label_hide_filters'),
                    autoHide: false,
                    placement: 'auto-start',
                    popperClass: ['tainacan-tooltip', 'tooltip', isRepositoryLevel ? 'tainacan-repository-tooltip' : '']
                }"
                aria-controls="filters-modal"
                :aria-expanded="isFiltersModalActive"
                :aria-label="!isFiltersModalActive ? $i18n.get('label_show_filters') : $i18n.get('label_hide_filters')"
                @click="toggleFiltersModal()">
            <span 
                    aria-hidden="true"
                    class="icon">
                <i 
                        :class="{ 'tainacan-icon-arrowleft' : isFiltersModalActive, 'tainacan-icon-arrowright' : !isFiltersModalActive }"
                        class="tainacan-icon tainacan-icon-1-25em tainacan-icon-is-rtl-mirrored" />
            </span>
            <span class="text is-hidden-tablet">{{ $i18n.get('filters') }}</span>
        </button>


        <!-- SIDEBAR WITH FILTERS -->
        <b-modal
                id="filters-modal"
                ref="filters-modal"
                v-model="isFiltersModalActive"
                :width="736"
                :tabindex="isMobileScreen ? -1 : 0"
                animation="slide-menu"
                :auto-focus="false"
                :trap-focus="isMobileScreen"
                :aria-modal="isMobileScreen"
                :role="isMobileScreen ? 'dialog' : ''"
                aria-labelledby="filters-label-landmark"
                custom-class="tainacan-modal tainacan-form filters-menu"
                :close-button-aria-label="$i18n.get('close')"
                @close="onFiltersModalClose()">
            <filters-items-list
                    id="filters-items-list"
                    :is-loading-items="isLoadingItems"
                    autofocus="true"
                    :collection-id="collectionId + ''"
                    :is-repository-level="isRepositoryLevel"
                    @update-is-loading-items-state="(state) => isLoadingItems = state" />
        </b-modal>

        <!-- ITEMS LIST AREA ------------------------- -->
        <div 
                id="items-list-area"
                class="items-list-area"
                @mousemove="handleMouseMoveOverList">

            <!-- ADVANCED SEARCH -->
            <transition name="filter-item">
                <div
                        v-if="openAdvancedSearch"
                        id="advanced-search-container"
                        role="search">
                    
                    <advanced-search
                            :collection-id="collectionId"
                            :is-repository-level="isRepositoryLevel"
                            @close="openAdvancedSearch = false" />
                </div>
            </transition>

            <!-- STATUS TABS, only on Admin -------- -->
            <items-status-tabs 
                    v-if="!$adminOptions.hideItemsListStatusTabs"
                    :is-repository-level="isRepositoryLevel" />

            <unmanaged-items-warning
                    v-if="!isRepositoryLevel" />

            <!-- FILTERS TAG LIST-->
            <template v-if="hasFiltered && !openAdvancedSearch">
                <filters-tags-list class="filter-tags-list" />
            </template>
            
            <!-- ITEMS LISTING RESULTS ------------------------- -->
            <div 
                    id="items-list-results"
                    :aria-busy="isLoadingItems"
                    aria-labelledby="items-list-landmark"
                    role="region"
                    class="above-search-control">

                <h2 
                        id="items-list-landmark"
                        class="sr-only">
                    {{ $i18n.get('label_items_list_results') }}
                </h2>

                <!-- Loading announcement for screen readers - always in DOM -->
                <div 
                        class="sr-only"
                        role="status"
                        aria-live="polite"
                        aria-atomic="true"
                        aria-relevant="text">
                    <span v-if="showLoading">
                        {{ $i18n.get('label_loading_items') }}
                    </span>
                </div>
                
                <div 
                        v-show="showLoading"
                        class="loading-container"
                        :aria-label="$i18n.get('label_loading_items')">

                    <!--  Default loading, to be used view modes without any skeleton-->
                    <b-loading 
                            :is-full-page="false"
                            :model-value="showLoading" />

                </div>  

                <!-- Alert if custom metada is being used for sorting -->
                <div 
                        v-if="hasAnOpenAlert &&
                            isSortingByCustomMetadata &&
                            !showLoading"
                        class="metadata-alert">
                    <p class="text">
                        {{ 
                            totalItems > 0 ? 
                                $i18n.getWithVariables('info_sorting_by_metadata_value_%s', [orderByName]) :
                                $i18n.getWithVariables('info_sorting_by_metadata_value_%s_empty_list', [orderByName])
                        }}
                    </p> 
                    <div>
                        <button
                                class="button"
                                @click="openMetatadaSortingWarningDialog({ offerCheckbox: false })">
                            {{ $i18n.get('label_view_more') }}
                        </button>
                        <button 
                                class="button icon"
                                @click="hasAnOpenAlert = false">
                            <i class="tainacan-icon tainacan-icon-close" />
                        </button>
                    </div>
                </div>

                <!-- Notice when an empty all-words search fell back to any-word -->
                <div
                        v-if="searchFallback && !showLoading && totalItems > 0"
                        class="metadata-alert search-fallback-alert"
                        role="status"
                        aria-live="polite">
                    <p class="text">
                        {{ $i18n.get('info_search_fallback_to_any') }}
                    </p>
                    <div>
                        <button
                                class="button"
                                @click="$eventBusSearch.disableSearchFallback()">
                            {{ $i18n.get('label_require_all_words') }}
                        </button>
                    </div>
                </div>

                <!-- Admin View Modes-->
                <items-list
                        v-if="!showLoading && totalItems > 0"
                        :collection-id="collectionId"
                        :displayed-metadata="displayedMetadata"
                        :items="items"
                        :total-items="totalItems"
                        :is-loading="showLoading"
                        :is-on-trash="status == 'trash'"
                        :view-mode="adminViewMode"
                        :is-repository-level="isRepositoryLevel"
                        @update-is-loading="(newIsLoadingState) => isLoadingItems = newIsLoadingState" />

                <!-- Empty Placeholder -->
                <section
                        v-if="!isLoadingItems && (totalItems == 0 || (totalItems == null && !pendingInitialLoad))"
                        class="section"
                        role="status"
                        aria-live="polite"
                        aria-atomic="true">
                    <div class="content has-text-dark has-text-centered">
                        <p>
                            <span
                                    class="icon is-large"
                                    aria-hidden="true">
                                <i class="tainacan-icon tainacan-icon-30px tainacan-icon-items" />
                            </span>
                        </p>
                        <p v-if="status == undefined || status == '' || status == $statusHelper.getManagedItemStatusesQuery()">
                            {{ (hasFiltered || openAdvancedSearch || searchQuery) ? $i18n.get('info_no_item_found_filter') : (isSortingByCustomMetadata ? $i18n.get('info_no_item_found') : ( ($route.name == 'CollectionMyItemsPage' || $route.name == 'RepositoryMyItemsPage') ? $i18n.get('info_no_item_found_by_you') : $i18n.get('info_no_item_created') )) }}
                        </p>
                        <p v-else>
                            {{ $i18n.getNoEntitiesMessageForStatus('items', status) }}
                        </p>

                        <router-link
                                v-if="!isRepositoryLevel && !isSortingByCustomMetadata && !hasFiltered && (status == undefined || status == '') && !$adminOptions.hideItemsListCreationDropdown"
                                v-slot="{ navigate }"
                                :to="{ path: $routerHelper.getNewItemPath(collectionId) }"
                                custom>
                            <button
                                    id="button-create-item"
                                    type="button"
                                    role="link"
                                    class="button is-secondary"
                                    @click="navigate()"
                                    @keydown.enter="navigate()"
                                    @keydown.space="navigate()">
                                {{ $i18n.getFrom('items', 'add_new') }}
                            </button>
                        </router-link> 
                        <button
                                v-else-if="isRepositoryLevel && !isSortingByCustomMetadata && !hasFiltered && (status == undefined || status == '') && !$adminOptions.hideItemsListCreationDropdown"
                                id="button-create-item"
                                class="button is-secondary"
                                @click="onOpenCollectionsModal">
                            {{ $i18n.get('add_one_item') }}
                        </button>

                        <p v-if="searchQuery">
                            <span>{{ $i18n.getWithVariables('info_you_searched_for_%s', [searchedTermsDisplay]) }}</span>.
                            <template
                                    v-for="(sentence, index) of searchTermsBreakdown"
                                    :key="index">
                                <br>
                                <span>{{ sentence }}</span>
                            </template>
                        </p>
                        <p v-if="searchQuery && hasExecutedSearchByMoreThanOneWord && !isExecutedSearchWrappedInQuotes">
                            <span class="help">{{ $i18n.get('label_search_matching_mode') }}</span>
                            <b-radio
                                    :model-value="searchMatchMode"
                                    native-value="all"
                                    name="items-page-empty-search-match-mode"
                                    @update:model-value="$eventBusSearch.setSearchMode($event)">
                                {{ $i18n.get('label_search_match_all_words') }}
                            </b-radio>
                            <b-radio
                                    :model-value="searchMatchMode"
                                    native-value="any"
                                    name="items-page-empty-search-match-mode"
                                    @update:model-value="$eventBusSearch.setSearchMode($event)">
                                {{ $i18n.get('label_search_match_any_word') }}
                            </b-radio>
                            <b-radio
                                    :model-value="searchMatchMode"
                                    native-value="phrase"
                                    name="items-page-empty-search-match-mode"
                                    @update:model-value="$eventBusSearch.setSearchMode($event)">
                                {{ $i18n.get('label_search_match_phrase') }}
                            </b-radio>
                            <small class="is-small help">{{ $i18n.get('info_use_search_separated_words') }}</small>
                        </p>
                    </div>
                </section>

                <!-- Pagination -->
                <div ref="items-pagination">
                    <items-pagination
                            v-if="totalItems > 0"
                            :hide-items-per-page-button="$adminOptions.hideItemsListItemsPerPageButton"
                            :hide-go-to-page-button="$adminOptions.hideItemsListGoToPageButton"
                            :is-sorting-by-custom-metadata="isSortingByCustomMetadata" />
                </div>
            </div>
        </div>

    </div>
</template>

<script>
    import { nextTick, defineAsyncComponent } from 'vue';
    import ItemsList from '../../components/lists/items-list.vue';
    import ItemsPagination from '../../components/search/items-pagination.vue'
    import AvailableImportersModal from '../../components/modals/available-importers-modal.vue';
    import ExposersModal from '../../components/modals/exposers-modal.vue';
    import CollectionsModal from '../../components/modals/collections-modal.vue';
    import CustomDialog from '../../components/other/custom-dialog.vue';
    import { mapActions, mapGetters } from 'vuex';
    import {
        isSearchAsYouTypeEnabled,
        shouldCommitSearchQuery,
        createSearchAsYouTypeDebounce
    } from '../../js/search-as-you-type.js';
    export default {
        name: 'ItemsPage',
        components: {
            ItemsList,
            FiltersTagsList: defineAsyncComponent(() => import('../../components/search/filters-tags-list.vue')),
            FiltersItemsList: defineAsyncComponent(() => import('../../components/search/filters-items-list.vue')),
            ItemsStatusTabs: defineAsyncComponent(() => import('../../components/other/items-status-tabs.vue')),
            UnmanagedItemsWarning: defineAsyncComponent(() => import('../../components/other/unmanaged-items-warning.vue')),
            ItemsPagination,
            AdvancedSearch: defineAsyncComponent(() => import('../../components/search/advanced-search.vue'))
        },
        props: {
            collectionId: [String, Number]
        },
        data() {
            return {
                isRepositoryLevel: false,
                displayedMetadata: [],
                prefDisplayedMetadata: [],
                isLoadingItems: false,
                isLoadingMetadata: false,
                hasFiltered: false,
                futureSearchQuery: null,
                localDisplayedMetadata: [],
                registeredViewModes: tainacan_plugin.registered_view_modes,
                openAdvancedSearch: false,
                sortingMetadata: [],
                isFiltersModalActive: false,
                hasAnOpenModal: false,
                hasAnOpenAlert: true,
                metadataSearchCancel: undefined,
                pendingInitialLoad: true,
                isMobileScreen: false,
                windowWidth: null,
                newOrder: 'DESC',
                newOrderBy: 'date',
                repositoryItemsURL: tainacan_plugin.theme_items_list_url,
                searchAsYouTypeEnabled: isSearchAsYouTypeEnabled(),
                debouncedUpdateSearch: null
            }
        },
        computed: {
            ...mapGetters('collection', {
                'items': 'getItems',
                'collection': 'getCollection'
            }),
            ...mapGetters('metadata', {
                'metadata': 'getMetadata'
            }),
            ...mapGetters('search', {
                'searchQuery': 'getSearchQuery',
                'searchMatchMode': 'getEffectiveSearchMode',
                'searchTerms': 'getSearchTerms',
                'searchFallback': 'getSearchFallback',
                'status': 'getStatus',
                'orderBy': 'getOrderBy',
                'order': 'getOrder',
                'totalItems': 'getTotalItems',
                'adminViewMode': 'getAdminViewMode',
                'metaKey': 'getMetaKey'
            }),
            isSortingByCustomMetadata() {
                return (this.orderBy != undefined && this.orderBy != '' && this.orderBy != 'title' && this.orderBy != 'date' && this.orderBy != 'modified' && this.orderBy != 'relevance');
            },
            sortingOptions() {
                if (!this.searchQuery || !this.$eventBusSearch.isSearchRelevanceEnabled())
                    return this.sortingMetadata;

                return [{
                    name: this.$i18n.get('label_relevance'),
                    slug: 'relevance'
                }].concat(this.sortingMetadata);
            },
            showLoading() {
                return this.isLoadingItems || this.isLoadingMetadata;
            },
            hidesItemsThumbnail() {
                if (this.isRepositoryLevel)
                    return tainacan_plugin.repository_hide_items_thumbnail == true;

                return !!(this.collection && this.collection.hide_items_thumbnail_on_lists == 'yes');
            },
            adminViewMode() {
                const currentAdminViewMode = this.getAdminViewMode();
                return ['table', 'cards', 'records', 'grid', 'masonry', 'list', 'map', 'mosaic'].indexOf(currentAdminViewMode) >= 0 ? currentAdminViewMode : 'table';
            },
            orderByName() {
                return this.$orderByHelper.getOrderByMetadatumName({
                    orderby: this.$route.query.orderby,
                    metakey: this.$route.query.metakey
                }, this.sortingMetadata);
            },
            hasSearchByMoreThanOneWord() {
                return this.futureSearchQuery && /\s/.test(this.futureSearchQuery.trim());
            },
            hasExecutedSearchByMoreThanOneWord() {
                if ( !this.searchQuery || !/\s/.test(String(this.searchQuery).trim()) )
                    return false;

                // The server reports how many words took part in the search, leaving stopwords out.
                // With a single word left, matching modes would not change the result.
                // Phrase mode always reports one term, so it keeps the choice available.
                if ( this.searchMatchMode !== 'phrase' && this.searchTerms && this.searchTerms.terms.length < 2 )
                    return false;

                return true;
            },
            /**
             * The words the search really used, as the server parsed them (stopwords and
             * exclusions left out), so the message does not suggest that every typed word
             * took part. Falls back to the typed query when the server did not report them.
             */
            searchedTermsDisplay() {
                if ( this.searchTerms && this.searchTerms.terms && this.searchTerms.terms.length ) {
                    const terms = this.searchTerms.terms.map( (term) => '"' + term + '"' );
                    const glue = this.searchMatchMode === 'any' ? this.$i18n.get('label_or') : this.$i18n.get('label_and');
                    return terms.join(' ' + glue + ' ');
                }
                return this.formatSearchQueryDisplay(this.searchQuery);
            },
            /**
             * Explains the typed words that did not take part in the search: the excluded
             * ones and the common words WordPress leaves out. Empty when nothing differs.
             */
            searchTermsBreakdown() {
                if ( !this.searchTerms )
                    return [];

                const excluded = this.searchTerms.excluded || [];
                const ignored = this.searchTerms.ignored || [];
                const formatWords = ( words ) => words.map( (word) => '"' + word + '"' ).join(', ');
                let sentences = [];

                if ( excluded.length )
                    sentences.push( this.$i18n.getWithVariables('info_search_excluded_words_%s', [ formatWords(excluded) ]) );
                if ( ignored.length )
                    sentences.push( this.$i18n.getWithVariables('info_search_ignored_words_%s', [ formatWords(ignored) ]) );

                return sentences;
            },
            isExecutedSearchWrappedInQuotes() {
                const query = String(this.searchQuery || '').trim();
                return query.length > 1 && query.startsWith('"') && query.endsWith('"');
            },
            isAdminIframeMode() {
                return this.$adminOptions.itemsSingleSelectionMode || this.$adminOptions.itemsMultipleSelectionMode || this.$adminOptions.itemsSearchSelectionMode;
            },
            textualSearchPlaceholder() {
                return this.searchAsYouTypeEnabled
                    ? this.$i18n.get('instruction_type_to_search')
                    : this.$i18n.get('instruction_search_and_press_enter');
            }
        },
        watch: {
            '$route': {
                handler(to, from) {
                    
                    // Should set Collection ID from URL only when in admin.
                    if (this.$route.name == 'CollectionItemsPage' || this.$route.name == 'CollectionMyItemsPage' || this.$route.name == 'RepositoryItemsPage' || this.$route.name == 'RepositoryMyItemsPage')
                        this.$eventBusSearch.setCollectionId( !this.$route.params.collectionId ? this.$route.params.collectionId : parseInt(this.$route.params.collectionId) );
                    
                    // Items Per Page
                    if (this.$route.query.perpage == undefined || to.params.collectionId != from.params.collectionId) {
                        let perPageKey = (this.collectionId != undefined ? 'items_per_page_' + this.collectionId : 'items_per_page');
                        let perPageValue = this.$userPrefs.get(perPageKey);

                        if (perPageValue)
                            this.$route.query.perpage = perPageValue;
                        else {
                            this.$route.query.perpage = 12;
                            this.$userPrefs.set(perPageKey, 12);
                        }
                    }    
                    
                    // Page
                    if (this.$route.query.paged == undefined || to.params.collectionId != from.params.collectionId)
                        this.$route.query.paged = 1;
                
                    // Order (ASC, DESC)
                    if (this.$route.query.order == undefined || to.params.collectionId != from.params.collectionId) {
                        let orderKey = (this.collectionId != undefined ? 'order_' + this.collectionId : 'order');
                        let orderValue = this.$userPrefs.get(orderKey) ? this.$userPrefs.get(orderKey) : this.defaultOrder;
                        
                        if (orderValue)
                            this.$route.query.order = orderValue;
                        else {
                            this.$route.query.order = 'DESC';
                            this.$userPrefs.set(orderKey, 'DESC');
                        }
                    }
                    
                    // Order By (required extra work to deal with custom metadata ordering)
                    const orderByWasMissing = this.$route.query.orderby == undefined;
                    if (orderByWasMissing || (to.params.collectionId != from.params.collectionId)) {
                        this.assignOrderByFromPreference();
                    } else if ( this.$route.query.orderby == 'creation_date' ) { // Fixes old usage of creation_date
                        this.$route.query.orderby = 'date'
                    } else if ( this.$route.query.orderby == 'modification_date' ) {
                        this.$route.query.orderby = 'modified'
                    }
                    
                    // Admin View Modes
                    if (this.$route.name != null && this.$route.name != undefined  && 
                        (this.$route.name == 'CollectionItemsPage' || this.$route.name == 'CollectionMyItemsPage' || this.$route.name == 'RepositoryMyItemsPage' || this.$route.name == 'RepositoryItemsPage') &&
                        (this.$route.query.admin_view_mode == undefined || to.params.collectionId != from.params.collectionId)
                    ) {
                        let adminViewModeKey = (this.collectionId != undefined ? 'admin_view_mode_' + this.collectionId : 'admin_view_mode');
                        let adminViewModeValue = this.$userPrefs.get(adminViewModeKey);

                        if (adminViewModeValue)
                            this.$route.query.admin_view_mode = adminViewModeValue;
                        else {
                            this.$route.query.admin_view_mode = 'table';
                            this.$userPrefs.set(adminViewModeKey, 'table');
                        }
                    }
                    
                    // Passes the current URL to store
                    this.$store.dispatch('search/setPostQuery', JSON.parse(JSON.stringify(this.$route.query)));
                    if (this.$eventBusSearch.syncRelevanceWithRoute(from && from.query, this.$route.query, orderByWasMissing))
                        this.$eventBusSearch.updateURLQueries();

                    // Advanced Search
                    if (this.$route.query && this.$route.query.advancedSearch)
                        this.$store.dispatch('search/setAdvancedQuery', JSON.parse(JSON.stringify(this.$route.query))); 

                    // Finally, loads items even before facets so they won't stuck them 
                    if (to.fullPath != from.fullPath) {
                        if (this.pendingInitialLoad)
                            this.tryLoadInitialItems();
                        else
                            this.$eventBusSearch.loadItems();
                    }

                    // Checks current metaqueries and taxqueries to alert filters that should reload
                    // For some reason, this process is not working accessing to.query, so we need to check the path string. 
                    const oldQueryString = from.fullPath.replace(from.path + '?', '');
                    const newQueryString = to.fullPath.replace(from.path + '?', '');
                    
                    const oldQueryArray = oldQueryString.split('&');
                    const newQueryArray = newQueryString.split('&');

                    const oldMetaQueryArray = oldQueryArray.filter(queryItem => queryItem.startsWith('metaquery'));
                    const newMetaQueryArray = newQueryArray.filter(queryItem => queryItem.startsWith('metaquery'));
                    const oldTaxQueryArray  = oldQueryArray.filter(queryItem => queryItem.startsWith('taxquery'));
                    const newTaxQueryArray  = newQueryArray.filter(queryItem => queryItem.startsWith('taxquery'));
                    const oldStatusArray    = oldQueryArray.filter(queryItem => queryItem.startsWith('status'));
                    const newStatusArray    = newQueryArray.filter(queryItem => queryItem.startsWith('status'));
                    const oldSearchQuery    = oldQueryArray.filter(queryItem => queryItem.startsWith('search'));
                    const newSearchQuery    = newQueryArray.filter(queryItem => queryItem.startsWith('search'));
                    
                    const searchIsActive = !!(this.$route.query.search || this.$route.query.s);
                    if (
                        !searchIsActive &&
                        (
                            JSON.stringify(oldMetaQueryArray) != JSON.stringify(newMetaQueryArray) ||
                            JSON.stringify(oldTaxQueryArray)  != JSON.stringify(newTaxQueryArray) ||
                            JSON.stringify(oldStatusArray)    != JSON.stringify(newStatusArray) ||
                            JSON.stringify(oldSearchQuery)    != JSON.stringify(newSearchQuery)
                        )
                    ) {
                        this.$eventBusSearchEmitter.emit('hasToReloadFacets', true);
                    }
                },
                deep: true
            },
            displayedMetadata: {
                handler() {
                    this.localDisplayedMetadata = JSON.parse(JSON.stringify(this.displayedMetadata));
                },
                deep: true
            },
            searchQuery() {
                // Drop a stale draft when the committed search changes elsewhere
                // (filter-tag clear, clear all, back button, or a finished SAYT commit).
                this.futureSearchQuery = null;
            },
            openAdvancedSearch(newValue) {
                if (newValue == false){
                    this.$eventBusSearchEmitter.emit('closeAdvancedSearch');
                    this.futureSearchQuery = null;
                    
                    if ( !this.isMobileScreen )
                        this.isFiltersModalActive = !this.startWithFiltersHidden;
                } else {
                    this.isFiltersModalActive = false;
                }
            },
            orderByName() {
                if (this.isSortingByCustomMetadata)
                    this.hasAnOpenAlert = true;
            },
            isFiltersModalActive() {
                if (this.isFiltersModalActive) {
                    setTimeout(() => {
                        if (this.$refs['filters-modal'] && this.$refs['filters-modal'].focus)
                            this.$refs['filters-modal'].focus({ preventScroll: true });
                    }, 800);
                }
            },
            totalItems(newValue, oldValue) {
                // The first total comes from the initial items load. The collection page
                // has just fetched the same collection basics, so only later changes
                // (items moved to trash, published, etc.) need a new request.
                if (oldValue === null || oldValue === undefined)
                    return;

                this.updateCollectionInfo();
            }
        },
        created() {
            this.isRepositoryLevel = (this.collectionId === undefined);
            this.debouncedUpdateSearch = createSearchAsYouTypeDebounce( ( query ) => {
                this.$eventBusSearch.setSearchQuery( query );
            } );

            this.$eventBusSearch.setTotalItems(null);
            this.$eventBusSearch.setCollectionId(this.collectionId);
            this.$eventBusSearch.updateStoreFromURL();

            let currentQuery = JSON.parse(JSON.stringify(this.$route.query));

            // The watcher compares the route just left with the route just entered, so it
            // does not run for the route that created this page. The first items fetch
            // reads the store before addFetchOnly's URL replace reaches that watcher.
            // A search link with no sort becomes relevance here. The saved sort is
            // written first so clearing the search can restore it.
            if (!currentQuery.orderby && this.$eventBusSearch.hasTextSearch(currentQuery)) {
                this.assignOrderByFromPreference();
                this.$eventBusSearch.updateStoreFromURL();
                if (this.$eventBusSearch.switchToSearchRelevance(true))
                    this.$eventBusSearch.updateURLQueries();
            }

            if (currentQuery && currentQuery.advancedSearch)
                this.openAdvancedSearch = !!currentQuery.advancedSearch;

            this.$emitter.on('openAdvancedSearch', this.onOpenAdvancedSearch);
            this.$eventBusSearchEmitter.on('isLoadingItems', this.onIsLoadingItems);
            this.$eventBusSearchEmitter.on('hasFiltered', this.onHasFiltered);

        },
        mounted() {  
            this.prepareMetadata();
            this.localDisplayedMetadata = JSON.parse(JSON.stringify(this.displayedMetadata));

            // Setting initial view mode
            let prefsAdminViewMode = !this.isRepositoryLevel ? 'admin_view_mode_' + this.collectionId : 'admin_view_mode';
            if (this.$userPrefs.get(prefsAdminViewMode) == undefined)
                this.$eventBusSearch.setInitialAdminViewMode('table');
            else {
                let existingViewMode = this.$userPrefs.get(prefsAdminViewMode);
                if (
                    this.hidesItemsThumbnail &&
                    (existingViewMode == 'grid' || existingViewMode == 'masonry' || existingViewMode == 'mosaic')
                )
                    this.$eventBusSearch.setInitialAdminViewMode('table');
                else if (existingViewMode == 'cards' || 
                    existingViewMode == 'table' || 
                    existingViewMode == 'records' || 
                    existingViewMode == 'list' || 
                    existingViewMode == 'grid' || 
                    existingViewMode == 'masonry'|| 
                    existingViewMode == 'mosaic'|| 
                    existingViewMode == 'map')
                        this.$eventBusSearch.setInitialAdminViewMode(this.$userPrefs.get(prefsAdminViewMode));
                else
                    this.$eventBusSearch.setInitialAdminViewMode('table');
            }

            // Gutenberg iframe selection hydrates selecteditems from initiallySelectedItems
            // on location.search. Clearing here would drop that before the list can show it.
            if (!this.$adminOptions.itemsSingleSelectionMode && !this.$adminOptions.itemsMultipleSelectionMode)
                this.$eventBusSearch.cleanSelectedItems();

            // Watches window resize to adjust filter's top position and compression on mobile 
            this.hideFiltersOnMobile();
            window.addEventListener('resize', this.hideFiltersOnMobile);
        },
        beforeUnmount() {
            this.removeEventListeners();

            if ( this.debouncedUpdateSearch && this.debouncedUpdateSearch.cancel )
                this.debouncedUpdateSearch.cancel();

            // Cancels previous Metadata Request
            if (this.metadataSearchCancel != undefined)
                this.metadataSearchCancel.cancel('Metadata search Canceled.');

            // Cancels previous Items Request
            if (this.$eventBusSearch.searchCancel != undefined)
                this.$eventBusSearch.searchCancel.cancel('Item search Canceled.');

        },
        methods: {
            onOpenAdvancedSearch(openAdvancedSearch) {
                this.openAdvancedSearch = openAdvancedSearch;
            },
            onIsLoadingItems(isLoadingItems) {
                if (isLoadingItems != this.isLoadingItems && this.$refs['items-page-container'] && this.$refs['search-control']) {

                    if ((this.$refs['search-control'].classList.contains('floating-search-control')))
                        this.$refs['search-control'].classList.remove('floating-search-control');
                    
                    this.$refs['items-page-container'].scrollTo({ top: 0, behavior: 'smooth'});
                }

                this.isLoadingItems = isLoadingItems;
            },
            onHasFiltered(hasFiltered) {
                this.hasFiltered = hasFiltered;
            },
            ...mapActions('collection', [
                'fetchCollectionBasics'
            ]),
            ...mapActions('metadata', [
                'fetchMetadata'
            ]),
            ...mapGetters('search', [
                'getAdminViewMode',
            ]),
            onOpenImportersModal() {
                const dropdownTrigger = this.$modalFocusA11y.getDropdownTrigger(this.$refs.itemCreationOptionsDropdown);
                const modalTrigger = this.$modalFocusA11y.captureTrigger(dropdownTrigger);
                this.$buefy.modal.open({
                    component: AvailableImportersModal,
                    hasModalCard: true,
                    props: { 
                        targetCollection: this.collectionId,
                        hideWhenManualCollection: true
                    },
                    trapFocus: true,
                    customClass: 'tainacan-modal',
                    canCancel: ['escape', 'outside'],
                    events: {
                        beforeClose: () => this.$modalFocusA11y.restoreFocus(modalTrigger, this)
                    }
                });
            },
            openExposersModal(selectedItems) {
                const modalTrigger = this.$modalFocusA11y.captureTrigger();
                this.$buefy.modal.open({
                    component: ExposersModal,
                    hasModalCard: true,
                    props: { 
                        collectionId: this.collectionId,
                        totalItems: this.totalItems,
                        selectedItems: selectedItems
                    },
                    trapFocus: true,
                    customClass: 'tainacan-modal',
                    canCancel: ['escape', 'outside'],
                    width: 786,
                    events: {
                        beforeClose: () => {
                            this.$modalFocusA11y.restoreFocus(modalTrigger, this);
                        }
                    }
                })
            },
            toggleFiltersModal() {
                if (!this.isFiltersModalActive)
                    this._filtersModalTrigger = this.$modalFocusA11y.captureTrigger();
                this.isFiltersModalActive = !this.isFiltersModalActive;
            },
            onFiltersModalClose() {
                this.$modalFocusA11y.restoreFocus(this._filtersModalTrigger, this);
            },
            onOpenCollectionsModal() {
                const dropdownTrigger = this.$modalFocusA11y.getDropdownTrigger(this.$refs.itemCreationOptionsDropdown);
                const modalTrigger = this.$modalFocusA11y.captureTrigger(dropdownTrigger);
                this.$buefy.modal.open({
                    component: CollectionsModal,
                    hasModalCard: true,
                    trapFocus: true,
                    customClass: 'tainacan-modal',
                    canCancel: ['escape', 'outside'],
                    events: {
                        beforeClose: () => {
                            this.$modalFocusA11y.restoreFocus(modalTrigger, this);
                        }
                    }
                });
            },
            updateSearch() {
                if ( this.debouncedUpdateSearch && this.debouncedUpdateSearch.cancel )
                    this.debouncedUpdateSearch.cancel();

                // null means the visitor has not typed yet — keep the committed URL/store query.
                // '' means they cleared the field and want an empty search.
                const query = this.futureSearchQuery != null ? this.futureSearchQuery : this.searchQuery;
                this.$eventBusSearch.setSearchQuery( query == null ? '' : String( query ) );
            },
            /**
             * Writes the saved orderby onto the route query when the URL did not carry one.
             * The route watcher and the first load of a search link both use this.
             */
            assignOrderByFromPreference() {
                let orderByKey = (this.collectionId != undefined ? 'order_by_' + this.collectionId : 'order_by');
                let orderBy = this.$userPrefs.get(orderByKey) ? this.$userPrefs.get(orderByKey) : this.defaultOrderBy;

                if (orderBy && orderBy != 'name') {

                    // Previously was stored as a metadata object, now it is a orderby object
                    if (orderBy.slug || typeof orderBy == 'string')
                        orderBy = this.$orderByHelper.getOrderByForMetadatum(orderBy);

                    if (orderBy.orderby)
                        Object.keys(orderBy).forEach((paramKey) => {
                            this.$route.query[paramKey] = orderBy[paramKey];
                        });
                    else if (typeof orderBy == 'string')
                        this.$route.query.orderby = orderBy;
                    else
                        this.$route.query.orderby = 'date'

                } else {
                    this.$route.query.orderby = 'date';
                    this.$userPrefs.set(orderByKey, {
                        slug: 'creation_date',
                        name: this.$i18n.get('label_creation_date')
                    }).catch(() => { });
                }
            },
            /**
             * First items fetch must wait for fetch_only (set by prepareMetadata / addFetchOnly).
             * Idempotent: only one successful initial load per page instance.
             */
            tryLoadInitialItems() {
                if (!this.pendingInitialLoad)
                    return;

                if (this.$store.getters['search/getPostQuery']['fetch_only'] == undefined)
                    return;

                this.pendingInitialLoad = false;
                this.$eventBusSearch.loadItems();
            },
            /**
             * Formats a per-word search query for display, e.g. `texto poesia` → `"texto" or "poesia"`.
             * Quoted groups are kept as a single term.
             */
            formatPerWordSearchQueryDisplay(query) {
                return this.formatSearchQueryDisplay(query, 'any');
            },
            formatSearchQueryDisplay(query, mode) {
                if (!query)
                    return '';

                const matchMode = mode || this.searchMatchMode;
                if ( matchMode === 'phrase' || ! /\s/.test(String(query).trim()) )
                    return '"' + String(query).trim() + '"';

                const tokens = String(query).match(/"[^"]*"|\S+/g) || [];
                const terms = tokens
                    .map((token) => token.replace(/^"+|"+$/g, '').trim())
                    .filter(Boolean)
                    .map((term) => '"' + term + '"');

                if (!terms.length)
                    return '"' + String(query).trim() + '"';

                const glue = matchMode === 'all' ? this.$i18n.get('label_and') : this.$i18n.get('label_or');
                return terms.join(' ' + glue + ' ');
            },
            onChangeOrderAndOrderBy(newOrder, newOrderBy) {
                this.$refs['sortingDropdown'].toggle();
                if (newOrder != this.order || newOrderBy != this.orderBy) {
                    this.$eventBusSearch.setOrderAndOrderBy(newOrder, newOrderBy);
                    this.showItemsHiddingDueSortingDialog();
                }
            },
            onChangeAdminViewMode(adminViewMode) {
                 // We need to load metadata again as fetch_only might change from view mode
                this.prepareMetadata();
                this.$eventBusSearch.setAdminViewMode(adminViewMode);
            },
            onChangeDisplayedMetadata() {
                let fetchOnlyMetadatumIds = [];

                for (let i = 0; i < this.localDisplayedMetadata.length; i++) {

                    this.displayedMetadata[i].display = this.localDisplayedMetadata[i].display;
                    if (this.displayedMetadata[i].id != undefined) {
                        if (this.displayedMetadata[i].display) {
                            fetchOnlyMetadatumIds.push(this.displayedMetadata[i].id);
                        }
                    }
                }
                let thumbnailMetadatum = this.localDisplayedMetadata.find(metadatum => metadatum.slug == 'thumbnail');
                let modificationDateMetadatum = this.localDisplayedMetadata.find(metadatum => metadatum.slug == 'modification_date');
                let creationDateMetadatum = this.localDisplayedMetadata.find(metadatum => metadatum.slug == 'creation_date');
                let authorNameMetadatum = this.localDisplayedMetadata.find(metadatum => metadatum.slug == 'author_name');
                
                let titleMetadatum = this.localDisplayedMetadata.find(metadatum => metadatum.metadata_type_object != undefined ? metadatum.metadata_type_object.related_mapped_prop == 'title' : false);
                let descriptionMetadatum = this.localDisplayedMetadata.find(metadatum => metadatum.metadata_type_object != undefined ? metadatum.metadata_type_object.related_mapped_prop == 'description' : false);

                // Updates Search
                let fetchOnlyArray = [
                    ((thumbnailMetadatum != undefined && thumbnailMetadatum.display) ? 'thumbnail' : null),
                    ((modificationDateMetadatum != undefined && modificationDateMetadatum.display) ? 'modification_date' : null),
                    ((creationDateMetadatum != undefined && creationDateMetadatum.display) ? 'creation_date' : null),
                    ((authorNameMetadatum != undefined && authorNameMetadatum.display) ? 'author_name': null),
                    (this.isRepositoryLevel && titleMetadatum && titleMetadatum.display ? 'title' : null),
                    (this.isRepositoryLevel && descriptionMetadatum && descriptionMetadatum.display ? 'description' : null)
                ];
                this.$eventBusSearch.addFetchOnly(fetchOnlyArray.filter((fetchOnly) => fetchOnly != null).toString() , false, fetchOnlyMetadatumIds.toString());

                // Closes dropdown
                this.$refs.displayedMetadataDropdown.toggle();
            },
            prepareMetadata() {
                // Cancels previous Request
                if (this.metadataSearchCancel != undefined)
                    this.metadataSearchCancel.cancel('Metadata search Canceled.');

                this.$eventBusSearch.cleanFetchOnly();
                this.isLoadingMetadata = true;
               
                // Processing is done inside a local variable
                let metadata = [];
                this.fetchMetadata({
                    collectionId: this.collectionId,
                    isRepositoryLevel: this.isRepositoryLevel,
                    isContextEdit: false,
                    includeControlMetadataTypes: true
                })
                    .then((resp) => {
                        resp.request
                            .then(() => {
                                this.sortingMetadata = [];

                                // Decides if custom meta will be loaded with item.
                                let shouldLoadMeta = this.adminViewMode == 'table' || this.adminViewMode == 'records' || this.adminViewMode == 'list' || this.adminViewMode == 'map' || this.adminViewMode == undefined;
                                
                                if (shouldLoadMeta) {
                                    
                                    // Loads user prefs object as we'll need to check if there's something configured by user 
                                    let prefsFetchOnly = !this.isRepositoryLevel ? `fetch_only_${this.collectionId}` : 'fetch_only';
                                    let prefsFetchOnlyMeta = !this.isRepositoryLevel ? `fetch_only_meta_${this.collectionId}` : 'fetch_only_meta';
                                    let prefsFetchOnlyObject = this.$userPrefs.get(prefsFetchOnly) ? (typeof this.$userPrefs.get(prefsFetchOnly) != 'string' ? this.$userPrefs.get(prefsFetchOnly) : this.$userPrefs.get(prefsFetchOnly).split(',')) : ['thumbnail'];
                                    let prefsFetchOnlyMetaObject = this.$userPrefs.get(prefsFetchOnlyMeta) ? this.$userPrefs.get(prefsFetchOnlyMeta).split(',') : [];

                                    let thumbnailMetadatumDisplay = this.hidesItemsThumbnail ? null : (prefsFetchOnlyObject && Array.isArray(prefsFetchOnlyObject) ? ((prefsFetchOnlyObject.indexOf('thumbnail') >= 0)) : true);

                                    if (!this.hidesItemsThumbnail) {
                                        metadata.push({
                                            name: this.$i18n.get('label_thumbnail'),
                                            metadatum: 'row_thumbnail',
                                            metadata_type: undefined,
                                            slug: 'thumbnail',
                                            id: undefined,
                                            display: thumbnailMetadatumDisplay
                                        });
                                    }
                                    let repositoryTitleDisplay = null;
                                    let repositoryDescriptionDisplay = null;

                                    if (this.isRepositoryLevel) {
                                        const repositoryTitleDisplaySetting = ['yes', 'no', 'never'].indexOf(tainacan_plugin.repository_core_title_display) >= 0 ? tainacan_plugin.repository_core_title_display : 'yes';
                                        const repositoryDescriptionDisplaySetting = ['yes', 'no', 'never'].indexOf(tainacan_plugin.repository_core_description_display) >= 0 ? tainacan_plugin.repository_core_description_display : 'yes';

                                        if (repositoryTitleDisplaySetting === 'yes')
                                            repositoryTitleDisplay = true;
                                        else if (repositoryTitleDisplaySetting === 'no')
                                            repositoryTitleDisplay = !!(prefsFetchOnlyObject && Array.isArray(prefsFetchOnlyObject) && prefsFetchOnlyObject.indexOf('title') >= 0);

                                        if (repositoryDescriptionDisplaySetting === 'yes')
                                            repositoryDescriptionDisplay = true;
                                        else if (repositoryDescriptionDisplaySetting === 'no')
                                            repositoryDescriptionDisplay = !!(prefsFetchOnlyObject && Array.isArray(prefsFetchOnlyObject) && prefsFetchOnlyObject.indexOf('description') >= 0);

                                        if (repositoryTitleDisplay !== null) {
                                            metadata.push({
                                                name: this.$i18n.get('label_title'),
                                                metadatum: 'row_title',
                                                metadata_type_object: {core: true, related_mapped_prop: 'title'},
                                                metadata_type: undefined,
                                                slug: 'title',
                                                id: undefined,
                                                display: repositoryTitleDisplay
                                            });
                                        }
                                        if (repositoryDescriptionDisplay !== null) {
                                            metadata.push({
                                                name: this.$i18n.get('label_description'),
                                                metadatum: 'row_description',
                                                metadata_type_object: {core: true, related_mapped_prop: 'description'},
                                                metadata_type: undefined,
                                                slug: 'description',
                                                id: undefined,
                                                display: repositoryDescriptionDisplay
                                            });
                                        }
                                    }

                                    let fetchOnlyMetadatumIds = [];

                                    for (let metadatum of this.metadata) {
                                        if (metadatum.display !== 'never' || metadatum.metadata_type == 'Tainacan\\Metadata_Types\\Control') {

                                            if (metadatum.metadata_type != 'Tainacan\\Metadata_Types\\Control') {
                                                let display;

                                                // Deciding display based on collection settings
                                                if (metadatum.display == 'no')
                                                    display = false;
                                                else if (metadatum.display == 'yes')
                                                    display = true;

                                                // Deciding display based on user prefs
                                                if (prefsFetchOnlyMetaObject.length && metadatum.display != 'yes') {
                                                    let index = prefsFetchOnlyMetaObject.findIndex(metadatumId => metadatumId == metadatum.id);

                                                    display = index >= 0;
                                                }

                                                metadata.push({
                                                        name: metadatum.name,
                                                        metadatum: metadatum.description,
                                                        slug: metadatum.slug,
                                                        metadata_type: metadatum.metadata_type,
                                                        metadata_type_object: metadatum.metadata_type_object,
                                                        metadata_type_options: metadatum.metadata_type_options,
                                                        id: metadatum.id,
                                                        display: display,
                                                        collection_id: metadatum.collection_id,
                                                        multiple: metadatum.multiple,
                                                });

                                                if (display)
                                                    fetchOnlyMetadatumIds.push(metadatum.id);
                                            }

                                            if ( metadatum.metadata_type_object.sortable )
                                                this.sortingMetadata.push(metadatum);
                                            
                                        }
                                    }
                                    
                                    let modificationDateMetadatumDisplay = (prefsFetchOnlyObject && Array.isArray(prefsFetchOnlyObject) ) ? (prefsFetchOnlyObject.indexOf('modification_date') >= 0) : true;
                                    let creationDateMetadatumDisplay = (prefsFetchOnlyObject && Array.isArray(prefsFetchOnlyObject) ) ? (prefsFetchOnlyObject.indexOf('creation_date') >= 0) : true;
                                    let authorNameMetadatumDisplay = (prefsFetchOnlyObject && Array.isArray(prefsFetchOnlyObject) ) ? (prefsFetchOnlyObject.indexOf('author_name') >= 0) : true;
           
                                    // Creation date and author name should appear only on admin.
                                    metadata.push({
                                        name: this.$i18n.get('label_modification_date'),
                                        metadatum: 'row_modification',
                                        metadata_type: undefined,
                                        slug: 'modification_date',
                                        id: undefined,
                                        display: modificationDateMetadatumDisplay
                                    });
                                    metadata.push({
                                        name: this.$i18n.get('label_creation_date'),
                                        metadatum: 'row_creation',
                                        metadata_type: undefined,
                                        slug: 'creation_date',
                                        id: undefined,
                                        display: creationDateMetadatumDisplay
                                    });
                                    metadata.push({
                                        name: this.$i18n.get('label_created_by'),
                                        metadatum: 'row_author',
                                        metadata_type: undefined,
                                        slug: 'author_name',
                                        id: undefined,
                                        display: authorNameMetadatumDisplay
                                    });
                                    
                                    let fetchOnlyArray = [
                                        (thumbnailMetadatumDisplay ? 'thumbnail' : null),
                                        (modificationDateMetadatumDisplay ? 'modification_date' : null),
                                        (creationDateMetadatumDisplay ? 'creation_date' : null),
                                        (authorNameMetadatumDisplay ? 'author_name' : null),
                                        (this.isRepositoryLevel && repositoryTitleDisplay ? 'title' : null),
                                        (this.isRepositoryLevel && repositoryDescriptionDisplay ? 'description' : null)
                                    ];
                                    this.$eventBusSearch.addFetchOnly(fetchOnlyArray.filter((fetchOnly) => fetchOnly != null).toString() , false, fetchOnlyMetadatumIds.toString());

                                    // Sorting metadata
                                    if (this.isRepositoryLevel) {
                                        this.sortingMetadata.push({
                                            name: this.$i18n.get('label_title'),
                                            metadatum: 'row_title',
                                            metadata_type_object: {core: true, related_mapped_prop: 'title'},
                                            metadata_type: undefined,
                                            slug: 'title',
                                            id: undefined,
                                            display: true
                                        });
                                    }
                                    this.sortingMetadata.push({
                                        name: this.$i18n.get('label_modification_date'),
                                        metadatum: 'row_modification',
                                        metadata_type: undefined,
                                        slug: 'modification_date',
                                        id: undefined,
                                        display: modificationDateMetadatumDisplay
                                    });
                                    this.sortingMetadata.push({
                                        name: this.$i18n.get('label_creation_date'),
                                        metadatum: 'row_creation',
                                        metadata_type: undefined,
                                        slug: 'creation_date',
                                        id: undefined,
                                        display: creationDateMetadatumDisplay
                                    });
                                    if (authorNameMetadatumDisplay) {
                                        this.sortingMetadata.push({
                                            name: this.$i18n.get('label_created_by'),
                                            metadatum: 'row_author',
                                            metadata_type: undefined,
                                            slug: 'author_name',
                                            id: undefined,
                                            display: authorNameMetadatumDisplay
                                        });
                                    }

                                // Loads only basic attributes necessary to view modes that do not allow custom meta
                                } else {

                                    const basicAttributes = this.hidesItemsThumbnail ? 'modification_date,creation_date,author_name,title,description' : 'thumbnail,modification_date,creation_date,author_name,title,description';
                                    this.$eventBusSearch.addFetchOnly(basicAttributes, true, '');

                                    if (this.isRepositoryLevel) {
                                        this.sortingMetadata.push({
                                            name: this.$i18n.get('label_title'),
                                            metadatum: 'row_title',
                                            metadata_type_object: {core: true, related_mapped_prop: 'title'},
                                            metadata_type: undefined,
                                            slug: 'title',
                                            id: undefined,
                                            display: true
                                        });
                                    }

                                    for (let metadatum of this.metadata) {
                                        if ( (metadatum.display !== 'never' || metadatum.metadata_type == 'Tainacan\\Metadata_Types\\Control') && metadatum.metadata_type_object.sortable )
                                            this.sortingMetadata.push(metadatum);
                                    }

                                    this.sortingMetadata.push({
                                        name: this.$i18n.get('label_modification_date'),
                                        metadatum: 'row_modification',
                                        metadata_type: undefined,
                                        slug: 'modification_date',
                                        id: undefined,
                                        display: true
                                    })

                                    this.sortingMetadata.push({
                                        name: this.$i18n.get('label_creation_date'),
                                        metadatum: 'row_creation',
                                        metadata_type: undefined,
                                        slug: 'creation_date',
                                        id: undefined,
                                        display: true
                                    })

                                }

                                // Prefer route-watcher load after addFetchOnly updates the URL; if
                                // replace does not change the route (or never lands fetch_only in the
                                // URL), still load once from the store while fetch_only is present.
                                this.tryLoadInitialItems();

                                this.isLoadingMetadata = false;
                                this.displayedMetadata = metadata;
                            })
                            .catch(() => {
                                this.isLoadingMetadata = false;
                            })

                        // Search Request Token for cancelling
                        this.metadataSearchCancel = resp.source;
                    })
                    .catch(() => this.isLoadingMetadata = false);     
            },
            updateCollectionInfo() {
                // Only needed for displaying totalItems on tabs.
                if (this.collectionId)
                    this.fetchCollectionBasics({ collectionId: this.collectionId, isContextEdit: true });
            },
            showItemsHiddingDueSortingDialog() {

                if (this.isSortingByCustomMetadata &&
                    this.$userPrefs.get('neverShowItemsHiddenDueSortingDialog') != true) {     

                    this.hasAnOpenModal = true;

                    this.openMetatadaSortingWarningDialog({ offerCheckbox: true });
                }
            },
            typeFutureSearch(value) {
                this.futureSearchQuery = value == null ? '' : String( value );

                // Enter mode only: open/close the multi-word helper dropdown while typing.
                if ( ! this.searchAsYouTypeEnabled ) {
                    if ( this.hasSearchByMoreThanOneWord && this.$refs['tainacan-textual-search-input'] && !this.$refs['tainacan-textual-search-input'].isActive && typeof this.$refs['tainacan-textual-search-input'].toggle === 'function' )
                        this.$refs['tainacan-textual-search-input'].toggle();

                    if ( !this.hasSearchByMoreThanOneWord && this.$refs['tainacan-textual-search-input'] && this.$refs['tainacan-textual-search-input'].isActive && typeof this.$refs['tainacan-textual-search-input'].toggle === 'function' )
                        this.$refs['tainacan-textual-search-input'].toggle();

                    return;
                }

                if ( this.futureSearchQuery === '' ) {
                    if ( this.debouncedUpdateSearch && this.debouncedUpdateSearch.cancel )
                        this.debouncedUpdateSearch.cancel();

                    this.$eventBusSearch.setSearchQuery( '' );
                    return;
                }

                if ( ! shouldCommitSearchQuery( this.futureSearchQuery ) ) {
                    if ( this.debouncedUpdateSearch && this.debouncedUpdateSearch.cancel )
                        this.debouncedUpdateSearch.cancel();

                    return;
                }

                this.debouncedUpdateSearch( this.futureSearchQuery );
            },
            openMetatadaSortingWarningDialog({ offerCheckbox }) {
                const modalTrigger = this.$modalFocusA11y.captureTrigger();
                this.$buefy.modal.open({
                        component: CustomDialog,
                        props: {
                            icon: 'alert',
                            title: this.$i18n.get('label_warning'),
                            message: this.$i18n.get('info_items_hidden_due_sorting'),
                            onConfirm: () => {
                                this.hasAnOpenModal = false;
                            },
                            hideCancel: true,
                            showNeverShowAgainOption: offerCheckbox && tainacan_user.caps != undefined && Object.keys(tainacan_user.caps).length != undefined && Object.keys(tainacan_user.caps).length > 0,
                            messageKeyForUserPrefs: 'ItemsHiddenDueSorting'
                        },
                        trapFocus: true,
                        customClass: 'tainacan-modal',
                        canCancel: ['escape', 'outside'],
                        events: {
                            beforeClose: () => this.$modalFocusA11y.restoreFocus(modalTrigger, this)
                        }
                    });
            },
            hideFiltersOnMobile: _.debounce( function() {
                nextTick(() => {
                    if (window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth) {
                        const previousMobileScreen = this.isMobileScreen;
                        const previousWindowWidth = this.windowWidth;

                        this.windowWidth = (window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth);
                        this.isMobileScreen = this.windowWidth <= 768;

                        // The window size didn't changed (the resize event is triggered by scrolls on mobile)
                        // Also if we're on advanced search we should not open the filters
                        if (previousWindowWidth == this.windowWidth || this.openAdvancedSearch)
                            return;

                        if (                                                    // We DO NOT want to open the filters due to this resize event IF:
                            !previousMobileScreen && this.isMobileScreen   // We're coming from a non-mobile screen to a mobile screen
                        ) {
                            this.isFiltersModalActive = false;
                        } else {
                            this.isFiltersModalActive = true;
                            document.documentElement.classList.remove('is-clipped');
                        }
                    }
                });
            }, 500),
            handleMouseMoveOverList: _.debounce( function($event) {

                if ( this.isAdminIframeMode )
                    return;

                // Handles search control bar
                if (this.$refs['search-control']) {
                    const bounding = this.$refs['search-control'].getBoundingClientRect();

                    const isHidden = !(bounding.top >= 0 && bounding.bottom <= ((window.innerHeight || document.documentElement.clientHeight) + 136));
                    
                    if (isHidden && ($event.screenY <= 286)) {
                        if (!(this.$refs['search-control'].classList.contains('floating-search-control')))
                            this.$refs['search-control'].classList.add('floating-search-control');                    
                    } else {
                        if ((this.$refs['search-control'].classList.contains('floating-search-control')))
                            this.$refs['search-control'].classList.remove('floating-search-control');
                    }
                }

                // Handles pagination bar
                if (this.$refs['items-pagination']) {
                    const bounding = this.$refs['items-pagination'].getBoundingClientRect();
                    const isHidden = !(bounding.top >= 0 && bounding.bottom <= (window.innerHeight || document.documentElement.clientHeight));
                      
                    if (isHidden && ($event.screenY + 100 >= window.screen.height)) {
                        if (!(this.$refs['items-pagination'].classList.contains('floating-pagination'))) {
                            this.$refs['items-pagination'].classList.add('floating-pagination');
                            if (this.$refs['items-pagination'].children[0]) {
                                this.$refs['items-pagination'].children[0].style.setProperty('width', 'calc(' + this.$refs['items-pagination'].clientWidth + 'px + 0.75em)');
                                this.$refs['items-pagination'].children[0].style.setProperty('margin-left', '0px');
                            }
                        }
                    } else {
                        this.$refs['items-pagination'].classList.remove('floating-pagination')
                        if (this.$refs['items-pagination'].children[0]) {
                            this.$refs['items-pagination'].children[0].style.removeProperty('width');
                            this.$refs['items-pagination'].children[0].style.removeProperty('margin');
                        }
                    }
                }
                
            }, 750),
            removeEventListeners() {
                // Window
                window.removeEventListener('resize', this.hideFiltersOnMobile);
                // $root
                this.$emitter.off('openAdvancedSearch', this.onOpenAdvancedSearch);
                // $eventBusSearch
                this.$eventBusSearchEmitter.off('isLoadingItems', this.onIsLoadingItems);
                this.$eventBusSearchEmitter.off('hasFiltered', this.onHasFiltered);
            }
        }
    }
</script>

<style lang="scss" scoped>

    .advanced-search-form-submit {
        display: flex;
        justify-content: flex-end;
        padding-right: 0;
        padding-left: 0;
        margin-bottom: 1em;

        p { margin-left: 0.75em; }
    }

    .tnc-advanced-search-close {
        padding-top: var(--tainacan-container-padding);
        padding-right: var(--tainacan-one-column);
        padding-left: var(--tainacan-one-column);

        .column {
            padding: 0 0.3em 0.3em !important;
        }
    }

    .filters-menu {
        width: var(--tainacan-filter-menu-width-theme, 16.66667%);
        min-width: 180px;
        min-height: 100%;
        height: auto;
        max-height: calc(100% - 5.875em);
        float: inline-start;
        overflow-y: auto;
        overflow-x: hidden;
        visibility: visible;
        display: block;

        :deep(.filters-components-list) {
            margin-inline-start: 3px;
        }
       
        @media screen and (max-width: 768px) {
            width: 100%;
            padding: 0;
        }
        @media screen and (min-width: 769px) {
            top: calc(0.5rem + var(--tainacan-container-padding) + 1.25em + 0.5rem) !important;
            bottom: unset;
            position: relative;
            position: sticky;
            
            :deep(.modal-content) {
                padding-inline-start: 0 !important;
                padding-inline-end: 28px !important;
                overflow: visible;
            }
        }
    }
    #filter-menu-compress-button {
        position: absolute;
        z-index: 99;
        inset-inline-start: 0;
        max-width: 1.625em;
        height: 1.625em;
        width: 1.625em;
        border: none;
        background-color: var(--tainacan-primary);
        color: var(--tainacan-secondary);
        padding: 0;
        border-end-end-radius: var(--tainacan-button-border-radius);
        border-start-end-radius: var(--tainacan-button-border-radius);
        cursor: pointer;
        display: flex;
        align-items: center;
        transform: translateY(18px);
        transition: top 0.3s;

        &:focus:not(:focus-visible) {
            outline: none !important;
        }
        &:focus-visible {
            outline-width: 2px;
            outline-offset: -1px;
            outline-color: var(--tainacan-secondary);
            outline-color: color-mix(in srgb, var(--tainacan-secondary) 60%, var(--tainacan-background-color));
            outline-style: solid;
            box-shadow: none;
        }

        @media screen and (max-width: 768px) {
            max-width: 100%;
            width: auto;
            padding-inline-start: 3px;
            padding-inline-end: 6px;
            padding-block: 3px;
            height: 1.625em;
            transform: translateY(-18px);
        }
    }

    .search-control {
        min-height: 42px;
        margin-top: 0.25em;
        height: auto;
        position: relative;
        padding: 0.5em 0;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(144px, 1fr));
        justify-content: space-between;
        grid-template-rows: auto;
        justify-items: center;
        grid-gap: 0 1rem;
        transition: top 0.3s, opacity 0.3s, padding 0.3s, height 0.3s, position 0.3s;

        @supports (contain: inline-size) {
            container-type: inline-size;
            container-name: searchcontrol; 
        }

        &.floating-search-control {
            position: sticky;
            top: calc( var(--tainacan-container-padding) + var(--tainacan-button-min-height, 2.571em) );
            z-index: 99999999;
            background: var(--tainacan-background-color);
            animation: appear-from-top 0.2s;
            opacity: 0.85;
            border-bottom: 1px solid var(--tainacan-gray2);
            padding: 20px 0 2px 0;

            &:hover {
                opacity: 1;
            }

            .search-area .advanced-search-toggle {
                display: none;
            }
        }

        .search-control-item {
            max-width: 100%;
            display: inline-block;
            margin-bottom: 12px;

            &.search-control-item--search {
                grid-row: 1/5;
                justify-self: stretch;
            }
            @container searchcontrol (max-width: 768px) {
                margin-right: 0;
                padding-right: 0;

                &.search-control-item--search {
                    min-width: 100%;
                    grid-column: 1/-1;
                    grid-row: 1/1;

                    .search-area {
                        padding-right: 0;
                        margin-bottom: 24px;
                        max-width: 100% !important;
                    }
                }
                .label {
                    display: flex;
                    align-items: center;
                }
            }
            @supports not (contain: inline-size) {
                @media screen and (max-width: 768px) {            
                    margin-right: 0;
                    padding-right: 0;

                    &.search-control-item--search {
                        min-width: 100%;
                        grid-column: 1/-1;
                        grid-row: 1/1;

                        .search-area {
                            padding-right: 0;
                            margin-bottom: 24px;
                            max-width: 100% !important;
                        }
                    }
                    .label {
                        display: flex;
                        align-items: center;
                    }
                }
            }

            .label {
                color: var(--tainacan-label-color);
                font-size: 0.875em;
                line-height: calc(var(--tainacan-button-min-height, 2.571em) - 4px);
                font-weight: normal;
                margin-top: 2px;
                margin-bottom: 2px;
                cursor: default;
            }

            .button {
                display: flex;
                align-items: center;
            }
            .button.is-white {
                padding: 2px 10px !important;
            }
            
            .field {
                align-items: center;
            }

            .gray-icon, 
            .gray-icon .icon {
                color: var(--tainacan-info-color) !important;
                padding-inline-end: 10px;
            }
            .gray-icon .icon i::before, 
            .gray-icon i::before {
                font-size: 1.3125em !important;
                color: var(--tainacan-info-color) !important;
                max-width: 1.25em;
            }

            .dropdown-menu {
                display: block;

                div.dropdown-content {
                    padding: 0;

                    .sorting-options-container,
                    .metadata-options-container {
                        max-height: 288px;
                        overflow: auto;
                    }
                    .sorting-options-container-direction {
                        position: sticky;
                        top: 0;
                        display: flex;
                        background-color: var(--tainacan-background-color);
                        border-bottom: 1px solid var(--tainacan-input-border-color);
                        padding: 8px 12px;
                        z-index: 1;

                        & > .dropdown-item {
                            border: 1px solid var(--tainacan-primary);

                            &:first-child {
                                border-end-start-radius: var(--tainacan-button-border-radius);
                                border-start-start-radius: var(--tainacan-button-border-radius);
                            }
                            &:last-child {
                                border-end-end-radius: var(--tainacan-button-border-radius);
                                border-start-end-radius: var(--tainacan-button-border-radius);
                            }
                        }
                    }
                    .dropdown-item {
                        padding: 0.25em 1.25em 0.25em 1em;
                    }
                    .dropdown-item span{
                        vertical-align: middle;
                    }      
                    .dropdown-item-apply {
                        width: 100%;
                        border-top: 1px solid var(--tainacan-input-border-color);
                        padding: 8px;
                        text-align: right;
                    }
                    .dropdown-item-apply .button {
                        width: 100%;
                    }
                }
            }

            .search-area {
                position: relative;
                display: flex;
                align-items: center;
                width: 100%;
                min-width: 120px;
                padding-inline-end: 15px;

                .tainacan-textual-search-input {
                    width: 100%;
                    
                    :deep(.dropdown-trigger) {
                        width: 100%;
                    }
                    :deep(.dropdown-menu) {
                        .dropdown-item:last-child {
                            line-height: 2.25em;
                            background: var(--tainacan-item-hover-background-color);
                        }
                    }
                }

                .control {
                    width: 100%;
                    margin-bottom: 5px;
                }
                a.advanced-search-toggle {
                    margin-left: 12px;
                    white-space: nowrap; 
                    position: absolute;
                    font-size: 0.75em;
                    right: 15px;
                    left: unset;
                    top: 100%;
                    transition: font-size 0.2s ease, right 0.3s ease, left 0.3s ease, top 0.4s ease;
                    
                    .icon {
                        display: 0;
                        opacity: 0.0;
                        max-width: 0;
                        transition: opacity 0.2s ease, max-width 0.2s ease;                            
                    }

                    &.is-open {
                        font-size: 0;
                    }
                }
            }

        }

    }

    .above-search-control {
        margin-bottom: 0;
        margin-top: 0;
        height: calc(100% - 184px);
        min-height: 200px;

        .loading-container {
            position: relative;
            min-height: 50vh;
            height: auto;
        }
    }

    .tabs {
        padding-top: 6px;
        margin-bottom: 20px;
        padding-left: 0;
        padding-right: 0;

        li {
            cursor: pointer;
        }
    }

    .metadata-alert {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin: 6px var(--tainacan-one-column);
        border-radius: 3px;
        padding: 4px 12px;
        color: var(--tainacan-yellow2);
        background: var(--tainacan-yellow1);
        animation-name: appear;
        animation-duration: 0.5s;

        p {
            margin: 0 auto !important;
            font-size: 0.885em;
        }
        
        &>div {
            display: flex;
            
            .button,
            .button:hover,
            .button:active,
            .button:focus {
                background: none !important;
                color: var(--tainacan-yellow2) !important;
                font-weight: bold;
                border: none;
                cursor: pointer;
            }
        }
    }

    .items-list-area {
        margin-left: 0;
        overflow-y: auto;
        overflow-x: hidden;
        position: relative;
    }

    .table-container {
        padding-left: 6px;
        padding-right: 6px;
        min-height: 50vh;
    }

    .pagination-area {
        margin-left: 0;
        margin-right: 0;
    }

    .floating-pagination {
        min-height: 42px;

        .pagination-area {
            opacity: 0.85;
            background: var(--tainacan-background-color);
            position: fixed;
            z-index: 99999;
            padding-left: calc(var(--tainacan-one-column) + 0.75em);
            padding-right: calc(var(--tainacan-one-column) + 0.75em);
            padding-bottom: 6px;
            bottom: -12px;
            animation: appear-from-bottom 0.2s;
            transition: bottom 0.3s, opacity 0.3s, position 0.3s;

            &:hover {
                opacity: 1;
            }
        }
    }

</style>


