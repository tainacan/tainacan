const { useBlockProps } = wp.blockEditor;

export default function ({ attributes }) {
    const {
        content, 
        blockId,
        collectionId,  
        searchURL,
        selectedItems,
        arrowsPosition,
        largeArrows,
        arrowsStyle,
        loadStrategy,
        maxItemsNumber,
        maxItemsPerScreen,
        spaceBetweenItems,
        spaceAroundCarousel,
        autoPlay,
        autoPlaySpeed,
        loopSlides,
        hideTitle,
        imageSize,
        showCollectionHeader,
        showCollectionLabel,
        collectionBackgroundColor,
        collectionTextColor,
        variableItemsWidth,
        order,
        orderBy,
        orderByMetaKey,
        randomOrder
    } = attributes;
    
    // Gets attributes such as style, that are automatically added by the editor hook
    const blockProps = useBlockProps.save();

    // The block no longer reads data-tainacan-api-root. It stays here because removing it from the
    // saved markup requires a new entry in deprecated.js. Drop it in the next save version.
    return <div 
                { ...blockProps }
                data-module="carousel-items-list"
                data-search-url={ searchURL }
                data-selected-items={ JSON.stringify(
                    loadStrategy === 'parent'
                        ? (selectedItems || []).map((item) => (item && typeof item === 'object' ? item.id : item))
                        : selectedItems
                ) }
                data-arrows-position={ arrowsPosition }
                data-load-strategy={ loadStrategy }
                data-collection-id={ collectionId }  
                data-auto-play={ '' + autoPlay }
                data-auto-play-speed={ autoPlaySpeed }
                data-loop-slides={ '' + loopSlides }
                data-hide-title={ '' + hideTitle }
                data-large-arrows={ '' + largeArrows }
                data-arrows-style={ arrowsStyle }
                data-image-size={ imageSize }
                data-show-collection-header={ '' + showCollectionHeader }
                data-show-collection-label={ '' + showCollectionLabel }
                data-collection-background-color={ collectionBackgroundColor }
                data-collection-text-color={ collectionTextColor }
                data-max-items-number={ maxItemsNumber }
                data-max-items-per-screen={ maxItemsPerScreen }
                data-space-between-items={ spaceBetweenItems }
                data-space-around-carousel={ spaceAroundCarousel }
                data-tainacan-api-root={ tainacan_blocks.root }
                data-variable-items-width={ '' + variableItemsWidth }
                data-order={ order }
                data-order-by={ orderBy }
                data-order-by-meta-key={ orderByMetaKey }
                data-random-order={ '' + randomOrder }
                id={ 'wp-block-tainacan-carousel-items-list_' + blockId }>
                    { content }
            </div>
};