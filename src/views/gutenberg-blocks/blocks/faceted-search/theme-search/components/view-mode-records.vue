<template>
    <div class="table-container">
        <div
                ref="tableWrapper"
                class="table-wrapper">

            <!-- Empty result placeholder, rendered in the parent component -->
            <slot />

            <!-- SKELETON LOADING -->
            <div 
                    v-if="isLoading"
                    class="tainacan-records-container--skeleton">
                <div 
                        v-for="item in 12"
                        :key="item"
                        :style="{'min-height': randomHeightForRecordsItem() + 'px' }"
                        class="skeleton" />
            </div>
            
            <!-- RECORDS VIEW MODE -->
            <ul
                    v-if="!isLoading"
                    class="tainacan-records-container">
                <li
                        v-for="(item, index) of items"
                        :key="index"
                        :aria-setsize="totalItems"
                        :aria-posinset="getPosInSet(index)"
                        :data-tainacan-item-id="item.id"
                        :class="{ 'tainacan-records-grid-sizer': index == 0 }">
                    <a 
                            :href="getItemLink(item.url, index)"
                            class="tainacan-record">

                        <!-- JS-side hook for extra content -->
                        <div 
                                v-if="hasBeforeHook()"
                                class="faceted-search-hook faceted-search-hook-item-before"
                                v-html="getBeforeHook(item)" />
                            
                        <!-- Title -->
                        <div class="metadata-title">
                            <p 
                                    v-if="collectionId && titleItemMetadatum"
                                    v-tooltip="{
                                        delay: {
                                            show: 500,
                                            hide: 300,
                                        },
                                        content: item.metadata != undefined ? renderMetadata(item, titleItemMetadatum) : '',
                                        html: true,
                                        autoHide: false,
                                        placement: 'auto-start',
                                        popperClass: ['tainacan-tooltip', 'tooltip']
                                    }"
                                    v-html="item.metadata != undefined ? renderMetadata(item, titleItemMetadatum) : ''" />                 
                            <p 
                                    v-if="!collectionId && titleItemMetadatum"
                                    v-tooltip="{
                                        delay: {
                                            show: 500,
                                            hide: 300,
                                        },
                                        content: item.title != undefined ? item.title : (`<span class='has-text-grey is-italic'>` + $i18n.get('label_value_not_provided') + `</span>`),
                                        html: true,
                                        autoHide: false,
                                        placement: 'auto-start',
                                        popperClass: ['tainacan-tooltip', 'tooltip']
                                    }"
                                    v-html="item.title != undefined ? item.title : (`<span class='has-text-grey is-italic'>` + $i18n.get('label_value_not_provided') + `</span>`)" />               
                            <span 
                                    v-if="isSlideshowViewModeEnabled"
                                    v-tooltip="{
                                        delay: {
                                            show: 500,
                                            hide: 100,
                                        },
                                        content: $i18n.get('label_see_on_fullscreen'),
                                        placement: 'auto-start',
                                        popperClass: ['tainacan-tooltip', 'tooltip']
                                    }"
                                    role="button"
                                    tabindex="0"
                                    :aria-label="$i18n.get('label_see_on_fullscreen')"
                                    class="icon slideshow-icon"
                                    @click.prevent="starSlideshowFromHere(index)"
                                    @keydown.enter.prevent="starSlideshowFromHere(index)"
                                    @keydown.space.prevent="starSlideshowFromHere(index)">
                                <i
                                        class="tainacan-icon tainacan-icon-viewgallery tainacan-icon-1-125em"
                                        aria-hidden="true" />
                            </span> 
                        </div>

                        <!-- Remaining metadata -->  
                        <div class="media">
                            <div class="list-metadata media-body">
                                <div 
                                        v-if="item.thumbnail != undefined"
                                        class="tainacan-record-thumbnail">
                                    <tainacan-progressive-image
                                            v-if="item.thumbnail != undefined"
                                            class="tainacan-record-item-thumbnail"
                                            :width="$thumbHelper.getWidth(item['thumbnail'], 'tainacan-medium-full', 120)"
                                            :height="$thumbHelper.getHeight(item['thumbnail'], 'tainacan-medium-full', 120)"
                                            :hash="$thumbHelper.getBlurhashString(item['thumbnail'], 'tainacan-medium-full')"
                                            :src="$thumbHelper.getSrc(item['thumbnail'], 'tainacan-medium-full', item.document_mimetype)"
                                            :srcset="$thumbHelper.getSrcSet(item['thumbnail'], 'tainacan-medium-full', item.document_mimetype)"
                                            :alt="item.thumbnail_alt ? item.thumbnail_alt : ''"
                                            @click.left="onClickItem($event, item)"
                                        />
                                    <div 
                                            :style="{ 
                                                minHeight: getItemImageHeight(item['thumbnail']['tainacan-medium-full'] ? item['thumbnail']['tainacan-medium-full'][1] : (item['thumbnail'].medium_large ? item['thumbnail'].medium_large[1] : 120), item['thumbnail']['tainacan-medium-full'] ? item['thumbnail']['tainacan-medium-full'][2] : (item['thumbnail'].medium_large ? item['thumbnail'].medium_large[2] : 120)) + 'px',
                                                marginTop: '-' + getItemImageHeight(item['thumbnail']['tainacan-medium-full'] ? item['thumbnail']['tainacan-medium-full'][1] : (item['thumbnail'].medium_large ? item['thumbnail'].medium_large[1] : 120), item['thumbnail']['tainacan-medium-full'] ? item['thumbnail']['tainacan-medium-full'][2] : (item['thumbnail'].medium_large ? item['thumbnail'].medium_large[2] : 120)) + 'px'
                                            }" />
                                </div>
                                <template 
                                        v-for="(column, metadatumIndex) in displayedMetadata"
                                        :key="metadatumIndex">
                                    <span 
                                            v-if="renderMetadata(item, column) != '' && column.display && column.slug != 'thumbnail' && column.metadata_type_object != undefined && (column.metadata_type_object.related_mapped_prop != 'title')"
                                            :class="{ 'metadata-type-textarea': column.metadata_type_object.component === 'tainacan-textarea' }">
                                        <h3 class="metadata-label">{{ column.name }}</h3>
                                        <div      
                                                class="metadata-value"
                                                v-html="renderMetadata(item, column)" />
                                    </span>
                                </template>
                            </div>
                        </div>

                        <!-- JS-side hook for extra content -->
                        <div 
                                v-if="hasAfterHook()"
                                class="faceted-search-hook faceted-search-hook-item-after"
                                v-html="getAfterHook(item)" />
                    </a>
                </li>
            </ul>
        </div> 
    </div>
</template>

<script>
import { nextTick } from 'vue';
import { viewModesMixin } from '../js/view-modes-mixin.js';
import Masonry from 'masonry-layout';

export default {
    name: 'ViewModeRecords',
    mixins: [
        viewModesMixin
    ],
    data () {
        return {
            masonry: false,
            resizeObserver: null,
            masonryResizeRafId: null,
            masonryLastObservedWidth: undefined,
            masonryPreviousObservedWidth: undefined,
        }
    },
    computed: {
        amountOfDisplayedMetadata() {
            return this.displayedMetadata.filter((metadata) => metadata.display).length;
        }
    },
    watch: {
        isLoading: { 
            handler() {
                if (this.items && this.items.length > 0 && !this.isLoading) {
                    nextTick(() => {
                        if (this.masonry !== false)
                            this.masonry.destroy();
                        
                        // Disable Outlayer's window resize; ResizeObserver handles
                        // container width changes (including window resizes).
                        this.masonry = new Masonry( this.containerId ? ( '#' + this.containerId + ' .tainacan-records-container' ) : '.tainacan-records-container', {
                            itemSelector: '.tainacan-records-container>li',
                            columnWidth: '.tainacan-records-grid-sizer',
                            gutter: 30,
                            percentPosition: true,
                            transitionDuration: '0.2s',
                            resize: false
                        });
                    });
                }
            },
            immediate: true
        }
    },
    mounted() {
        this.bindMasonryResizeObserver();
    },
    beforeUnmount() {
        this.unbindMasonryResizeObserver();
        if (this.masonry !== false)
            this.masonry.destroy();
    },
    methods: {
        randomHeightForRecordsItem() {
            let min = (70*this.amountOfDisplayedMetadata)*0.8;
            let max = (70*this.amountOfDisplayedMetadata)*1.2;
            return Math.floor(Math.random()*(max-min+1)+min);
        },
        getItemImageHeight(imageWidth, imageHeight) {  
            let itemWidth = 120;
            return (imageHeight*itemWidth)/imageWidth;
        },
        // Outlayer only listens to window resize; container queries change item
        // widths when the list area resizes without a window event (#1405).
        bindMasonryResizeObserver() {
            const target = this.$refs.tableWrapper || this.$el;
            if (!target)
                return;

            this.unbindMasonryResizeObserver();
            this.masonryLastObservedWidth = undefined;
            this.masonryPreviousObservedWidth = undefined;
            this.resizeObserver = new ResizeObserver((entries) => {
                const width = Math.round(entries[0].contentRect.width);
                const previousWidth = this.masonryLastObservedWidth;

                if (previousWidth === width)
                    return;

                // Skip scrollbar-threshold bounce: layout grows/shrinks the box
                // by a few pixels and the next observation only reverses that.
                if (
                    previousWidth !== undefined &&
                    this.masonryPreviousObservedWidth !== undefined
                ) {
                    const previousDelta = previousWidth - this.masonryPreviousObservedWidth;
                    const currentDelta = width - previousWidth;
                    const scrollbarBouncePx = 20;

                    if (
                        previousDelta !== 0 &&
                        currentDelta !== 0 &&
                        Math.sign(previousDelta) !== Math.sign(currentDelta) &&
                        Math.abs(previousDelta) <= scrollbarBouncePx &&
                        Math.abs(currentDelta) <= scrollbarBouncePx
                    ) {
                        this.masonryPreviousObservedWidth = previousWidth;
                        this.masonryLastObservedWidth = width;
                        return;
                    }
                }

                this.masonryPreviousObservedWidth = previousWidth;
                this.masonryLastObservedWidth = width;

                // No instance yet: the constructor measures the current width.
                // Once it exists, lay out on this change, including the first one.
                if (this.masonry === false)
                    return;

                if (this.masonryResizeRafId !== null)
                    cancelAnimationFrame(this.masonryResizeRafId);

                this.masonryResizeRafId = requestAnimationFrame(() => {
                    this.masonryResizeRafId = null;
                    if (this.masonry !== false)
                        this.masonry.layout();
                });
            });
            this.resizeObserver.observe(target);
        },
        unbindMasonryResizeObserver() {
            if (this.masonryResizeRafId !== null) {
                cancelAnimationFrame(this.masonryResizeRafId);
                this.masonryResizeRafId = null;
            }
            if (this.resizeObserver) {
                this.resizeObserver.disconnect();
                this.resizeObserver = null;
            }
        }
    }
}
</script>

<style lang="scss" scoped>

    @use "../../../../../admin/scss/_view-mode-records.scss";

    .tainacan-records-container .tainacan-record .metadata-title {
        padding: 0.6em 0.875em;
    }
</style>

