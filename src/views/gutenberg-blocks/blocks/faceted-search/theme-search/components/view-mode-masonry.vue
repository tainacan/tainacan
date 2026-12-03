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
                    :class="{
                        'tainacan-masonry-container--legacy': shouldUseLegacyMasonyCols
                    }"
                    class="tainacan-masonry-container--skeleton">
                <div 
                        v-for="item in 12"
                        :key="item"
                        :style="{'min-height': randomHeightForMasonryItem() + 'px' }"
                        class="skeleton" />
            </div>

            <!-- MASONRY VIEW MODE -->
            <ul 
                    v-if="!isLoading"
                    :class="{
                        'tainacan-masonry-container--legacy': shouldUseLegacyMasonyCols
                    }"
                    class="tainacan-masonry-container">
                <li
                        v-for="(item, index) of items"
                        :key="index"
                        :data-tainacan-item-id="item.id"
                        :aria-setsize="totalItems"
                        :aria-posinset="getPosInSet(index)"
                        :class="{ 'tainacan-masonry-grid-sizer': index == 0 }">
                    <a 
                            
                            class="tainacan-masonry-item" 
                            :href="getItemLink(item.url, index)">

                        <!-- JS-side hook for extra content -->
                        <div 
                                v-if="hasBeforeHook()"
                                class="faceted-search-hook faceted-search-hook-item-before"
                                v-html="getBeforeHook(item)" />

                        <!-- Title -->
                        <div class="metadata-title">
                            <p v-html="item.title != undefined ? item.title : ''" />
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
                                    class="icon slideshow-icon"
                                    @click.prevent="starSlideshowFromHere(index)">
                                <i class="tainacan-icon tainacan-icon-viewgallery tainacan-icon-1-125em" />
                            </span>
                        </div>

                        <!-- Thumbnail -->
                        <tainacan-progressive-image
                                v-if="item.thumbnail != undefined"
                                class="tainacan-masonry-item-thumbnail"
                                :width="$thumbHelper.getWidth(item['thumbnail'], shouldUseLegacyMasonyCols ? 'tainacan-medium-full' : 'tainacan-large-full', 320)"
                                :height="$thumbHelper.getHeight(item['thumbnail'], shouldUseLegacyMasonyCols ? 'tainacan-medium-full' : 'tainacan-large-full', 320)"
                                :hash="$thumbHelper.getBlurhashString(item['thumbnail'], shouldUseLegacyMasonyCols ? 'tainacan-medium-full' : 'tainacan-large-full')"
                                :src="$thumbHelper.getSrc(item['thumbnail'], shouldUseLegacyMasonyCols ? 'tainacan-medium-full' : 'tainacan-large-full', item.document_mimetype)"
                                :srcset="$thumbHelper.getSrcSet(item['thumbnail'], shouldUseLegacyMasonyCols ? 'tainacan-medium-full' : 'tainacan-large-full', item.document_mimetype)"
                                :alt="item.thumbnail_alt ? item.thumbnail_alt : ''"
                            />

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
    name: 'ViewModeMasonry',
    mixins: [
        viewModesMixin
    ],
    data () {
        return {
            masonry: false,
            shouldUseLegacyMasonyCols: false,
            resizeObserver: null,
            masonryResizeRafId: null,
            masonryLastObservedWidth: undefined,
            masonryPreviousObservedWidth: undefined,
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
                        this.masonry = new Masonry( this.containerId ? ( '#' + this.containerId + ' .tainacan-masonry-container' ) : '.tainacan-masonry-container', {
                            itemSelector: '.tainacan-masonry-container>li',
                            columnWidth: '.tainacan-masonry-grid-sizer',
                            gutter: 25,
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
    created() {
        this.shouldUseLegacyMasonyCols = wp !== undefined && wp.hooks !== undefined && wp.hooks.hasFilter('tainacan_use_legacy_masonry_view_mode_cols') && wp.hooks.applyFilters('tainacan_use_legacy_masonry_view_mode_cols', false);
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
        randomHeightForMasonryItem() {
            let min = 120;
            let max = 380;

            return Math.floor(Math.random()*(max-min+1)+min);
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

    @use "../../../../../admin/scss/_view-mode-masonry.scss";

    .tainacan-masonry-container .tainacan-masonry-item .metadata-title {
        margin: 0px 3px;
    }
</style>


