<?php

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

use \Tainacan\Entities;
use \Tainacan\Repositories;
/**
 * Tainacan Template Tags
 *
 * This file contains template tags that can be used in Tainacan theme templates.
 * It provides functions to retrieve and display metadata, documents, collections,
 * and other related information.
 *
 * @package Tainacan
 * @since 0.1.0
 */

/**
 * To be used inside The Loop
 *
 * Return the item metadata as a HTML string to be used as output.
 *
 * Each metadata is a label with the metadatum name and the value.
 *
 * If an ID, a slug or a Tainacan\Entities\Metadatum object is passed in 'metadata' parameter, it returns only one metadata, otherwise
 * it returns all metadata
 *
 * @param array|string $args {
	 *     Optional. Array or string of arguments.
	 *
	 * 	   @type mixed		 $metadata					Metadatum object, ID or slug to retrieve only one metadatum. empty returns all metadata
	 *     @type array		 $metadata__in				Array of metadata IDs or Slugs to be retrieved. Default none
	 *     @type array		 $metadata__not_in			Array of metadata IDs (slugs not accepted) to excluded. Default none
	 *     @type bool		 $exclude_title				Exclude the Core Title Metadata from result. Default false
	 *     @type bool		 $exclude_description		Exclude the Core Description Metadata from result. Default false
	 *     @type bool		 $exclude_core				Exclude Core Metadata (title and description) from result. Default false
	 *     @type bool        $hide_empty                Whether to hide or not metadata the item has no value to
	 *                                                  Default: true
	 *     @type string      $empty_value_message       Message string to display if $hide_empty is false and there is not metadata value. Default ''
	 *     @type string      $before                    String to be added before each metadata block
	 *                                                  Default '<div class="metadata-type-$type">' where $type is the metadata type slug
	 *     @type string      $after		                String to be added after each metadata block
	 *                                                  Default '</div>'
	 *     @type string      $before_title              String to be added before each metadata title
	 *                                                  Default '<h3>'
	 *     @type string      $after_title               String to be added after each metadata title
	 *                                                  Default '</h3>'
	 *     @type string      $before_value              String to be added before each metadata value
	 *                                                  Default '<div class="metadata-value">'
	 *     @type string      $after_value               String to be added after each metadata value
	 *                                                  Default '</div>'
	 * }
 * 
 * @param int|string $item_id       (Optional) The item ID to retrive the metadatum as a HTML string to be used as output. Default is the global $post
 * 
 * 
 * @return string The HTML output
 */
function tainacan_get_the_metadata($args = array(), $item_id = 0) {
	
	$item = tainacan_get_item( $item_id );

	if ( $item instanceof \Tainacan\Entities\Item ) {
		return $item->get_metadata_as_html($args);
	}

	return '';
}

/**
 * To be used inside The Loop
 *
 * Echo the item metadata as a HTML string to be used as output.
 *
 * @param array $args The arguments to pass to the tainacan_get_the_metadata function
 */
function tainacan_the_metadata($args = array()) {
	/**
	 * Note to code reviewers: This line doesn't need to be escaped.
	 * The output is escaped by the get_metadata_as_html function.
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo tainacan_get_the_metadata($args);
}

/**
 * To be used inside The Loop
 *
 * Return the item document as a HTML string to be used as output.
 *
 * @param int|string $item_id   (Optional) The item ID. Default is the global $post
 * @param string $img_size      (Optional) The image size, in case of an imagen document. Default is 'large'
 *
 * @return string        The HTML output
 */
function tainacan_get_the_document($item_id = 0, $img_size = 'large') {

	$item = tainacan_get_item($item_id);

	if ( ! $item instanceof \Tainacan\Entities\Item ) {
		return '';
	}

	return apply_filters('tainacan-get-the-document', $item->get_document_as_html($img_size), $item);
}

/**
 * To be used inside The Loop
 *
 * Return the item document in raw form (ID if an Attachment, textual content if URL or Text)
 *
 * @param int|string $item_id   (Optional) The item ID. Default is the global $post
 *
 * @return string The raw output
 */
function tainacan_get_the_document_raw($item_id = 0) {
	$item = tainacan_get_item($item_id);

	if ( ! $item instanceof \Tainacan\Entities\Item ) {
		return '';
	}

	return apply_filters('tainacan_get_the_document_raw', $item->get_document($item_id), $item);
}

/**
 * To be used inside The Loop
 *
 * Return the item document download URL.
 *
 * @param int|string $item_id (Optional) The item ID. Default is the global $post
 *
 * @return string The document download URL, or empty string if item is not found or has no document
 */
function tainacan_get_the_item_document_url($item_id = 0) {
	$item = tainacan_get_item($item_id);

	if ( ! $item instanceof \Tainacan\Entities\Item ) {
		return '';
	}

	return apply_filters('tainacan_get_the_item_document_url', $item->get_document_download_url(), $item);
}

/**
 * To be used inside The Loop
 *
 * Return the item document type (e.g., 'attachment', 'url', 'text').
 *
 * @param int|string $item_id (Optional) The item ID. Default is the global $post
 *
 * @return string The document type, or empty string if item is not found
 */
function tainacan_get_the_document_type($item_id = 0) {
	$item = tainacan_get_item($item_id);

	if ( ! $item instanceof \Tainacan\Entities\Item ) {
		return '';
	}

	return apply_filters('tainacan_get_the_document_type', $item->get_document_type(), $item);
}

/**
 * To be used inside The Loop
 *
 * Return the item document MIME type. For attachment documents this is the file MIME type
 * (e.g. 'image/jpeg', 'application/pdf'). For URL or text documents this is the document type itself.
 *
 * @param int|string $item_id (Optional) The item ID. Default is the global $post
 *
 * @return string The document MIME type or document type, or empty string if item is not found
 */
function tainacan_get_the_document_mimetype($item_id = 0) {
	$item = tainacan_get_item($item_id);

	if ( ! $item instanceof \Tainacan\Entities\Item ) {
		return '';
	}

	$mimetype = $item->get_document_mimetype();

	return apply_filters( 'tainacan_get_the_document_mimetype', $mimetype ? $mimetype : '', $item );
}

/**
 * To be used inside The Loop
 *
 * Return the item document download link as HTML.
 *
 * Only returns a link for attachment-type documents. Returns empty string for text or URL documents.
 * The HTML includes a `.tainacan-item-file-download` wrapper around the link so themes can style the control.
 *
 * @param int|string $item_id (Optional) The item ID. Default is the global $post
 *
 * @return string The HTML download link, or empty string if item is not found, has no document, or document is not downloadable
 */
function tainacan_get_the_item_document_download_link($item_id = 0) {
	$item = tainacan_get_item($item_id);

	if ( ! $item instanceof \Tainacan\Entities\Item ) {
		return '';
	}

	$link = $item->get_document_download_url();
	$html = '';

	if ( $link && $item->get_document_type() != 'text' && $item->get_document_type() != 'url' ) {
		$label = __( 'Download', 'tainacan' );
		$html = sprintf(
			'<span class="tainacan-item-file-download"><a download="%1$s" href="%1$s" target="_blank" aria-label="%2$s" title="%3$s"><span class="tainacan-item-file-download__label">%4$s</span></a></span>',
			esc_url( $link ),
			esc_attr( __( 'Download the item document', 'tainacan' ) ),
			esc_attr( $label ),
			esc_html( $label )
		);
	}

	/**
	 * Filters the item document download link HTML.
	 *
	 * @param string                  $html The HTML download link, or empty string.
	 * @param \Tainacan\Entities\Item $item The item object.
	 * @param string|false            $link The document download URL.
	 */
	return apply_filters( 'tainacan_get_the_item_document_download_link', $html, $item, $link );
}

/**
 * To be used inside The Loop
 *
 * Return the item document download link as HTML.
 *
 * Only returns a link for attachment-type documents. Returns empty string for text or URL documents.
 *
 * Unlike typical WordPress `the_*` helpers, this function returns the HTML instead of echoing it.
 * The original implementation returned a string and themes concatenate that value, so echoing
 * here would break existing templates. Prefer tainacan_get_the_item_document_download_link() in new code.
 *
 * @param int|string $item_id (Optional) The item ID. Default is the global $post
 *
 * @return string The HTML download link, or empty string if item is not found, has no document, or document is not downloadable
 */
function tainacan_the_item_document_download_link($item_id = 0) {
	return tainacan_get_the_item_document_download_link($item_id);
}


/**
 * Return the item attachment download link as HTML.
 * The HTML includes a `.tainacan-item-file-download` wrapper around the link so themes can style the control.
 *
 * @param int $attachment_id The attachment ID
 *
 * @return string The HTML download link, or empty string if attachment is not found or has no URL
 */
function tainacan_get_the_item_attachment_download_link($attachment_id) {

	if ( ! $attachment_id ) {
		return '';
	}

	$link = wp_get_attachment_url($attachment_id);
	$html = '';

	if ( $link ) {
		$label = __( 'Download', 'tainacan' );
		$html = sprintf(
			'<span class="tainacan-item-file-download"><a download="%1$s" href="%1$s" aria-label="%2$s" title="%3$s"><span class="tainacan-item-file-download__label">%4$s</span></a></span>',
			esc_url( $link ),
			esc_attr( __( 'Download the item attachment', 'tainacan' ) ),
			esc_attr( $label ),
			esc_html( $label )
		);
	}

	/**
	 * Filters the item attachment download link HTML.
	 *
	 * @param string     $html          The HTML download link, or empty string.
	 * @param int        $attachment_id The attachment ID.
	 * @param string|false $link        The attachment URL.
	 */
	return apply_filters( 'tainacan_get_the_item_attachment_download_link', $html, $attachment_id, $link );
}

/**
 * Return the item attachment download link as HTML.
 *
 * Unlike typical WordPress `the_*` helpers, this function returns the HTML instead of echoing it.
 * The original implementation returned a string and themes concatenate that value, so echoing
 * here would break existing templates. Prefer tainacan_get_the_item_attachment_download_link() in new code.
 *
 * @param int $attachment_id The attachment ID
 *
 * @return string The HTML download link, or empty string if attachment is not found or has no URL
 */
function tainacan_the_item_attachment_download_link($attachment_id) {
	return tainacan_get_the_item_attachment_download_link($attachment_id);
}

/**
 * Return the item gallery Expand control as HTML.
 *
 * Opens PhotoSwipe at the current slide. Markup matches the Download control: a
 * `.tainacan-media-item-expand` wrapper around a plain link so themes that style
 * `a` (and `.tainacan-item-file-download`) can restyle both the same way.
 *
 * @return string The HTML expand control.
 */
function tainacan_get_the_media_item_expand_control() {
	/* translators: Opens this media in the large gallery viewer. */
	$label = __( 'Expand', 'tainacan' );
	$html = sprintf(
		'<span class="tainacan-media-item-expand"><a href="#" title="%1$s"><span class="tainacan-media-item-expand__label">%2$s</span></a></span>',
		esc_attr( $label ),
		esc_html( $label )
	);

	/**
	 * Filters the item gallery Expand control HTML.
	 *
	 * @param string $html The HTML expand control.
	 */
	return apply_filters( 'tainacan_get_the_media_item_expand_control', $html );
}

/**
 * Return a slide actions wrapper around Expand, Download, and similar controls.
 *
 * @param array $args {
 *     Optional. Array of arguments.
 *     @type string $expand_html    Expand control HTML, or empty. Default ''.
 *     @type string $download_html  Download control HTML, or empty. Default ''.
 *     @type int    $item_id        The item ID this slide belongs to. Default 0.
 *     @type int    $attachment_id WP attachment ID when the slide is an attachment (item document or extra file). Default 0.
 *     @type string $media_source   'document' or 'attachment'. Default ''.
 *     @type string $media_type     MIME type or media type string. Default ''.
 * }
 * @return string The actions wrapper HTML, or empty string if there is nothing to show.
 */
function tainacan_get_the_media_item_actions( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'expand_html'    => '',
			'download_html'  => '',
			'item_id'        => 0,
			'attachment_id' => 0,
			'media_source'   => '',
			'media_type'     => '',
		)
	);

	$inner = '';
	if ( ! empty( $args['expand_html'] ) ) {
		$inner .= $args['expand_html'];
	}
	if ( ! empty( $args['download_html'] ) ) {
		$inner .= $args['download_html'];
	}

	/**
	 * Filters the HTML inside the slide actions row.
	 *
	 * Runs even when Expand and Download are empty, so extra controls can still
	 * create the row. The wrapper `.tainacan-media-item-actions` is added after
	 * this filter if the result is not empty.
	 *
	 * @param string $html The inner actions HTML, or empty.
	 * @param array  $args {
	 *     @type string $expand_html    Expand control HTML, or empty.
	 *     @type string $download_html  Download control HTML, or empty.
	 *     @type int    $item_id        The item ID this slide belongs to.
	 *     @type int    $attachment_id WP attachment ID, or 0.
	 *     @type string $media_source   'document' or 'attachment'.
	 *     @type string $media_type     MIME type or media type string.
	 * }
	 */
	$inner = apply_filters( 'tainacan_get_the_media_item_actions', $inner, $args );

	if ( $inner === '' ) {
		return '';
	}

	return '<div class="tainacan-media-item-actions">' . $inner . '</div>';
}

/**
 * To be used inside The Loop
 * 
 * echoes HTML display-ready version of the item document
 */
function tainacan_the_document() {
	/**
	 * Note to code reviewers: This line doesn't need to be escaped.
	 * The output is escaped by the get_the_document function.
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo tainacan_get_the_document();
}

/**
 * To be used inside The Loop
 * 
 * echoes HTML display-ready version of an attachment
 */
function tainacan_get_single_attachment_as_html($attachment_id, $item_id = 0, $img_size = 'large') {

	/**
	 * Note to code reviewers: This line doesn't need to be escaped.
	 * The output is escaped by the get_attachment_as_html function.
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo tainacan_get_attachment_as_html($attachment_id, $item_id, $img_size);
}

/**
 * Return HTML display-ready version of an attachment
 *
 * @param int        $attachment_id The attachment ID
 * @param int|string $item_id       (Optional) The item ID. Default is the global $post
 * @param string     $img_size      (Optional) The image size. Default is 'large'
 *
 * @return string The HTML output, or empty string if attachment ID is invalid or item is not found
 */
function tainacan_get_attachment_as_html($attachment_id, $item_id = 0, $img_size = 'large') {

	$item = tainacan_get_item($item_id);

	if ( ! $attachment_id ) {
		return '';
	}

	if ( ! $item instanceof \Tainacan\Entities\Item ) {
		return '';
	}

	return $item->get_attachment_as_html($attachment_id, $img_size);
}

/**
 * To be used inside The Loop
 *
 * Check whether the current item has a document or not
 *
 * @return bool True if item has document, false if it does not
 */
function tainacan_has_document() {

	$document = tainacan_get_the_document();

	return ! empty($document);

}

/**
 * When visiting a collection archive or single, returns the current collection id
 *
 * @uses get_post_type() WordPress function via Theme Helper, which looks for the global $wp_query variable
 *
 * @return int|false The collection ID, or false if not found
 */
function tainacan_get_collection_id() {
	return \Tainacan\Theme_Helper::get_instance()->tainacan_get_collection_id();
}

/**
 * When visiting a collection archive or single, returns the current collection object
 *
 * @uses tainacan_get_collection_id()
 * @return \Tainacan\Entities\Collection | false
 */
function tainacan_get_collection($args = []) {
	return \Tainacan\Theme_Helper::get_instance()->tainacan_get_collection($args);
}

/**
 * When visiting a collection archive or single, returns the collection name
 *
 * @return string
 */
function tainacan_get_the_collection_name() {
	$collection = tainacan_get_collection();
	if ( ! $collection instanceof \Tainacan\Entities\Collection ) {
		return apply_filters('tainacan-get-collection-name', '', $collection);
	}
	$name = $collection->get_name();
	return apply_filters('tainacan-get-collection-name', esc_html($name), $collection);
}					

/**
 * When visiting an item single page containing a search query, returns the previous and next items
 *
 * @return array containing next and previous items with basic url, title and thumbnail information
 */
function tainacan_get_adjacent_items() {
	if ( !is_single() ) {
		return false;
	}
	
	return \Tainacan\Theme_Helper::get_instance()->get_adjacent_items();
}


/**
 * When visiting a collection archive or single, prints the collection name
 *
 * @return void
 */
function tainacan_the_collection_name() {
	/**
	 * Note to code reviewers: This line doesn't need to be escaped.
	 * The output is escaped by the tainacan_get_the_collection_name function.
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo tainacan_get_the_collection_name();
}

/**
 * When visiting a collection archive or single, returns the collection description with clickable links
 *
 * @return string
 */
function tainacan_get_the_collection_description() {
	$collection = tainacan_get_collection();
	if ( ! $collection ) {
		return apply_filters('tainacan-get-collection-description', '', $collection);
	}
	/**
	 * Reuses the Trait Formatter_Text method that is used in the Textarea metadata type class
	 * to generate links. Might be a good idea to move this to a helper function in the future.
	 */
	$description = wpautop(\Tainacan\Metadata_Types\Textarea::make_clickable_links($collection->get_description()));
	return apply_filters('tainacan-get-collection-description', wp_kses_post( $description ), $collection);
}

/**
 * When visiting a collection archive or single, prints the collection description
 *
 * @return void
 */
function tainacan_the_collection_description() {
	/**
	 * Note to code reviewers: This function does not need to be escaped as it is already escaped in tainacan_get_the_collection_description()
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo tainacan_get_the_collection_description();
}

/**
 * Sanitize a thumbnails layout slug for the media gallery.
 *
 * Core layouts are 'carousel', 'grid' and 'list'. Other class-safe slugs are
 * kept so themes and plugins can add a layout, style
 * `.tainacan-media-thumbs--layout-{slug}`, and handle it in
 * tainacan_get_the_media_component(). Empty or invalid values fall back to
 * 'carousel'.
 *
 * @param mixed $layout Layout name.
 * @return string
 */
function tainacan_sanitize_media_thumbs_layout( $layout ) {
	if ( ! is_string( $layout ) || $layout === '' ) {
		return 'carousel';
	}

	$layout = sanitize_html_class( $layout );
	return $layout !== '' ? $layout : 'carousel';
}

/**
 * Tainacan Gallery component, used to render document, attachments and other files
 *
 * @param string       $media_id           ID to be added to the gallery div
 * @param array        $media_items_thumbs Array of media items for thumbnails carousel
 * @param array        $media_items_main   Array of media items for main carousel
 * @param array|string $args               Optional. Array of arguments. See tainacan_get_the_media_component() for details.
 * @return void
 */
function tainacan_the_media_component($media_id, $media_items_thumbs, $media_items_main, $args) {
	/**
	 * Note to code reviewers: This function outputs HTML that is already escaped
	 * in tainacan_get_the_media_component(). All HTML attributes, content, and
	 * user-provided data are properly escaped using esc_attr(), wp_kses_post(),
	 * and wp_kses(). JavaScript configuration is handled separately via
	 * wp_add_inline_script() with proper escaping (esc_js() and wp_json_encode()).
	 * 
	 * @see tainacan_get_the_media_component() for escaping implementation details
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo tainacan_get_the_media_component($media_id, $media_items_thumbs, $media_items_main, $args);
}


/**
 * Tainacan Media Gallery component, used to render document, attachments and other files
 * 
 * @param string       $media_id               ID to be added to the gallery div. If both main and thumbnail items are passed, each div ID will be posfixed with '-main' or '-thumbs'.
 * @param array        $media_items_thumbs     Array of media items to be rendered inside smaller the carousel. Default to empty array
 * @param array        $media_items_main       Array of media items to be rendered inside main, bigger the carousel. Default to empty array
 * @param array|string $args {
 *   Optional. Array of arguments.
 * 	   @type string      wrapper_attributes       		String containing attrs (style, class) for the wrapper div. If used, remember to pass class="tainacan-media-component"
 *     @type string      before_main_div          		String to be added before the main gallery div
 *     @type string      after_main_div           		String to be added after the main gallery div
 *     @type string      before_thumbs_div        		String to be added before the thumbs gallery div
 *     @type string      after_thumbs_div         		String to be added after the thumbs gallery div
 *     @type string      before_main_ul           		String to be added before the main gallery ul
 *     @type string      after_main_ul            		String to be added after the main gallery ul
 *     @type string      before_thumbs_ul         		String to be added before the thumbs gallery ul
 *     @type string      after_thumbs_ul          		String to be added after the thumbs gallery ul
 *     @type string      class_main_div           		Class to be added to the main gallery div
 *     @type string      class_main_ul	          		Class to be added to the main gallery ul
 *     @type string      class_main_li            		Class to be added to the main gallery li
 *     @type string      class_thumbs_div         		Class to be added to the thumbs gallery div
 *     @type string      class_thumbs_ul          		Class to be added to the thumbs gallery ul
 *     @type string      class_thumbs_li          		Class to be added to the thumbs gallery li
 *     @type array       swiper_main_options      		Object with SwiperJS options for the main gallery
 *     @type array       swiper_thumbs_options    		Object with SwiperJS options for the thumb gallery
 * 	   @type bool		 swiper_arrows_as_svg	  		Uses SVG icons insetead of Tainacan Icon font for navigation arrows
 *     @type string      swiper_arrow_next_custom_svg 	Custom SVG icon to render next navigation arrow
 *     @type string      swiper_arrow_prev_custom_svg 	Custom SVG icon to render previous navigation arrow
 *     @type bool 		 disable_main_carousel			Disable the main carousel, removing swiper classes and wrappers
 *     @type bool 		 disable_thumbs_carousel		Disable the thumbs carousel, removing swiper classes and wrappers
 *     @type string		 thumbs_layout					Thumbnails layout slug. Core values: 'carousel' (default), 'grid' or 'list'. Other slugs are passed through. Non-carousel layouts also disable the thumbs Swiper.
 *     @type bool 		 disable_lightbox				Do not open photoswipe layer on click
 *     @type bool        show_share_button        		Shows share button on lightbox
 *	   @type bool	 	 lightbox_has_light_background  Show a light background instead of dark in the lightbox 
 * }
 * @return string HTML output that is already escaped and safe to output directly.
 *               All HTML attributes, content, and user-provided data are properly escaped
 *               using esc_attr(), wp_kses_post(), and wp_kses(). JavaScript configuration
 *               is added via wp_add_inline_script() with proper escaping (esc_js() and
 *               wp_json_encode()) and does not appear in the returned HTML string.
 * @since 1.0.0
 */
	
function tainacan_get_the_media_component(
	$media_id = 'tainacan-media-component',
	$media_items_thumbs = array(),
	$media_items_main = array(),
	$args = array()
) {
	global $TAINACAN_BASE_URL;

	$args = array_merge(array(
		'wrapper_attributes' => 'class="tainacan-media-component"',
		'before_main_div' => '',
		'after_main_div' => '',
		'before_thumbs_div' => '',
		'after_thumbs_div' => '',
		'before_main_ul' => '',
		'after_main_ul' => '',
		'before_thumbs_ul' => '',
		'after_thumbs_ul' => '',
		'class_main_div' => '',
		'class_main_ul' => '',
		'class_main_li' => '',
		'class_thumbs_div' => '',
		'class_thumbs_ul' => '',
		'class_thumbs_li' => '',
		'swiper_main_options' => [],
		'swiper_thumbs_options' => [],
		'swiper_arrows_as_svg' => false,
		'swiper_arrow_next_custom_svg' => '',
		'swiper_arrow_prev_custom_svg' => '',
		'disable_main_carousel' => false,
		'disable_thumbs_carousel' => false,
		'thumbs_layout' => 'carousel',
		'disable_lightbox' => false,
		'show_share_button' => false,
		'lightbox_has_light_background' => false
	), $args);

	$args['has_media_main'] = $media_items_main && is_array($media_items_main) && count($media_items_main);
	$args['has_media_thumbs'] = $media_items_thumbs && is_array($media_items_thumbs) && count($media_items_thumbs);
	$args['media_main_id'] = $media_id . '-main';
	$args['media_thumbs_id'] = $media_id . '-thumbs';
	$args['media_id'] = $media_id;

	$args['thumbs_layout'] = tainacan_sanitize_media_thumbs_layout( $args['thumbs_layout'] );
	if ( $args['thumbs_layout'] !== 'carousel' ) {
		$args['disable_thumbs_carousel'] = true;
	}
	$args['class_thumbs_div'] = trim( $args['class_thumbs_div'] . ' tainacan-media-thumbs--layout-' . $args['thumbs_layout'] );

	$media_component_js_config = [
		'media_main_id' => $args['media_main_id'],
		'media_thumbs_id' => $args['media_thumbs_id'],
		'media_id' => $args['media_id'],
		'has_media_main' => $args['has_media_main'],
		'has_media_thumbs' => $args['has_media_thumbs'],
		'swiper_main_options' => $args['swiper_main_options'],
		'swiper_thumbs_options' => $args['swiper_thumbs_options'],
		'disable_main_carousel' => $args['disable_main_carousel'],
		'disable_thumbs_carousel' => $args['disable_thumbs_carousel'],
		'thumbs_layout' => $args['thumbs_layout'],
		'disable_lightbox' => $args['disable_lightbox'],
		'lightbox_has_light_background' => $args['lightbox_has_light_background'],
		'hide_media_name' => isset($args['hide_media_name']) ? (bool) $args['hide_media_name'] : false,
		'hide_media_caption' => isset($args['hide_media_caption']) ? (bool) $args['hide_media_caption'] : false,
		'hide_media_description' => isset($args['hide_media_description']) ? (bool) $args['hide_media_description'] : false,
		'show_share_button' => isset($args['show_share_button']) ? (bool) $args['show_share_button'] : false,
		'show_download_button' => isset($args['show_download_button']) ? (bool) $args['show_download_button'] : false,
	];

	$allowed_html = array(
		'svg' => array(
			'xmlns' => true,
			'fill' => true,
			'viewbox' => true,
			'role' => true,
			'aria-hidden' => true,
			'focusable' => true,
			'width' => true,
			'height' => true,
		),
		'path' => array(
			'd' => true,
			'fill' => true,
		)
	);
	$media_slide_allowed_html = wp_kses_allowed_html('tainacan_media_slide');
	add_filter( 'safe_style_css', 'tainacan_get_default_allowed_styles');

	ob_start();
	if ( $args['has_media_main'] || $args['has_media_thumbs'] ) :
	
		wp_enqueue_style( 'tainacan-media-component', $TAINACAN_BASE_URL . '/assets/css/tainacan-gutenberg-block-item-gallery.css', array(), TAINACAN_VERSION);
		
		if ( !isset($args['swiper_arrows_as_svg']) || !$args['swiper_arrows_as_svg'] )
			wp_enqueue_style( 'tainacan-fonts', $TAINACAN_BASE_URL . '/assets/fonts/tainacanicons.css', array(), TAINACAN_VERSION );

		?>

		<div
			id="<?php echo esc_attr($media_id) ?>"
			data-module="item-gallery"
			data-tainacan-media-component-config="<?php echo esc_attr( wp_json_encode($media_component_js_config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ); ?>"
			<?php echo wp_kses_post($args['wrapper_attributes']); ?>
		>
			<?php if ( $args['has_media_main'] ) : ?>
				
				<!-- Slider main container -->
				<?php echo wp_kses_post($args['before_main_div']) ?>
				<div id="<?php echo esc_attr($args['media_main_id']) ?>" class="tainacan-media-component__swiper-main <?php echo esc_attr($args['class_main_div']) ?> <?php echo !$args['disable_main_carousel'] ? 'swiper' : '' ?>">

					<!-- Additional required wrapper -->
					<?php echo wp_kses_post($args['before_main_ul']) ?>
					<?php if ( count($media_items_main) > 1 ) : ?>
						<ul class="tainacan-media-items <?php echo !$args['disable_main_carousel'] ? 'swiper-wrapper ' : '' ?> <?php echo esc_attr($args['class_main_ul']) ?>">
							<?php foreach($media_items_main as $media_item) { ?>
								<li class="tainacan-media-item <?php echo !$args['disable_main_carousel'] ? 'swiper-slide ' : '' ?> <?php echo esc_attr($args['class_main_li']) ?>">
									<?php 
										echo wp_kses($media_item, $media_slide_allowed_html);
									?>
								</li>
							<?php }; ?>
						</ul>
					<?php elseif ( count($media_items_main) === 1 ) : ?>
						<div class="tainacan-media-items <?php echo !$args['disable_main_carousel'] ? 'swiper-wrapper ' : '' ?> <?php echo esc_attr($args['class_main_ul']) ?>">
							<div class="tainacan-media-item <?php echo !$args['disable_main_carousel'] ? 'swiper-slide ' : '' ?> <?php echo esc_attr($args['class_main_li']) ?>">
								<?php echo wp_kses($media_items_main[0], $media_slide_allowed_html); ?>
							</div>
						</div>
					<?php endif; ?>
					<?php echo wp_kses_post($args['before_main_ul']) ?>

					<?php if ( $args['swiper_main_options'] && isset($args['swiper_main_options']['pagination']) && !$args['disable_main_carousel'] ) : ?>
						<!-- If we need pagination -->
						<div class="swiper-pagination swiper-pagination_<?php echo esc_attr($args['media_main_id']) ?>"></div>
					<?php endif; ?>

					<?php if ( $args['swiper_main_options'] && isset($args['swiper_main_options']['navigation']) && !$args['disable_main_carousel'] ) : ?>

						<!-- If we need navigation buttons -->
						<div class="swiper-button-prev swiper-navigation-prev_<?php echo esc_attr($args['media_main_id']) ?> <?php echo ($args['swiper_arrows_as_svg'] ? 'swiper-button-has-svg' : '' ) ?>">
							<?php if ( $args['swiper_arrows_as_svg'] ): ?>
								<?php if ( $args['swiper_arrow_prev_custom_svg'] ): ?>
									<?php echo wp_kses($args['swiper_arrow_prev_custom_svg'], $allowed_html); ?>
								<?php else: ?>
									<svg width="var(--swiper-navigation-size)" height="var(--swiper-navigation-size)" viewBox="0 0 24 24">
										<path d="M15.41 7.41L14 6l-6 6 6 6 1.41-1.41L10.83 12z"/>
										<path d="M0 0h24v24H0z" fill="none"/>
									</svg>
								<?php endif; ?>
							<?php endif; ?>
						</div>
						<div class="swiper-button-next swiper-navigation-next_<?php echo esc_attr($args['media_main_id']) ?> <?php echo ($args['swiper_arrows_as_svg'] ? 'swiper-button-has-svg' : '' ) ?>">
							<?php if ( $args['swiper_arrows_as_svg'] ): ?>	
								<?php if ( $args['swiper_arrow_next_custom_svg'] ): ?>
									<?php echo wp_kses($args['swiper_arrow_next_custom_svg'], $allowed_html); ?>
								<?php else: ?>
									<svg width="42" height="42" viewBox="0 0 24 24">
										<path d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/>
										<path d="M0 0h24v24H0z" fill="none"/>
									</svg>
								<?php endif; ?>
							<?php endif; ?>
						</div>

					<?php endif; ?>
				</div>
				<?php echo wp_kses_post($args['after_main_div']) ?>
			<?php endif; ?>

			<?php if ( $args['has_media_thumbs'] ) : ?>

				<!-- Slider thumbs container -->
				<?php echo wp_kses_post($args['before_thumbs_div']) ?>
				<div id="<?php echo esc_attr($args['media_thumbs_id']) ?>" class="tainacan-media-component__swiper-thumbs <?php echo esc_attr($args['class_thumbs_div']) ?> <?php echo !$args['disable_thumbs_carousel'] ? 'swiper' : '' ?>">

					<!-- Additional required wrapper -->
					<?php echo wp_kses_post($args['before_thumbs_ul']) ?>

					<?php if ( count($media_items_thumbs) > 1 ) : ?>
						<ul class="tainacan-media-items <?php echo !$args['disable_thumbs_carousel'] ? 'swiper-wrapper ' : '' ?> <?php echo esc_attr($args['class_thumbs_ul']) ?>">
							<?php foreach($media_items_thumbs as $media_item) { ?>
								<li class="tainacan-media-item <?php echo !$args['disable_thumbs_carousel'] ? 'swiper-slide ' : '' ?> <?php echo esc_attr($args['class_thumbs_li']) ?>">
									<?php echo wp_kses($media_item, $media_slide_allowed_html); ?>
								</li>
							<?php }; ?>
						</ul>
					<?php elseif ( count($media_items_thumbs) === 1 ) : ?>
						<div class="tainacan-media-items <?php echo !$args['disable_thumbs_carousel'] ? 'swiper-wrapper ' : '' ?> <?php echo esc_attr($args['class_thumbs_ul']) ?>">
							<div class="tainacan-media-item <?php echo !$args['disable_thumbs_carousel'] ? 'swiper-slide ' : '' ?> <?php echo esc_attr($args['class_thumbs_li']) ?>">
								<?php echo wp_kses($media_items_thumbs[0], $media_slide_allowed_html); ?>
							</div>
						</div>
					<?php endif; ?>
					<?php echo wp_kses_post($args['before_thumbs_ul']) ?>

					<?php if ( $args['swiper_thumbs_options'] && isset($args['swiper_thumbs_options']['pagination']) && !$args['disable_thumbs_carousel'] ) : ?>
						<!-- If we need pagination -->
						<div class="swiper-pagination swiper-pagination_<?php echo esc_attr($args['media_thumbs_id']) ?>"></div>
					<?php endif; ?>

					<?php if ( $args['swiper_thumbs_options'] && isset($args['swiper_thumbs_options']['navigation']) && !$args['disable_thumbs_carousel'] ) : ?>
						<!-- If we need navigation buttons -->

						<div class="swiper-button-prev swiper-navigation-prev_<?php echo esc_attr($args['media_thumbs_id']) ?> <?php echo ($args['swiper_arrows_as_svg'] ? 'swiper-button-has-svg' : '' ) ?>">
							<?php if ( $args['swiper_arrows_as_svg'] ): ?>
								<?php if ( $args['swiper_arrow_prev_custom_svg'] ): ?>
									<?php echo wp_kses($args['swiper_arrow_prev_custom_svg'], $allowed_html); ?>
									
								<?php else: ?>
									<svg width="var(--swiper-navigation-size)" height="var(--swiper-navigation-size)" viewBox="0 0 24 24">
										<path d="M15.41 7.41L14 6l-6 6 6 6 1.41-1.41L10.83 12z"/>
										<path d="M0 0h24v24H0z" fill="none"/>
									</svg>
								<?php endif; ?>
							<?php endif; ?>
						</div>
						<div class="swiper-button-next swiper-navigation-next_<?php echo esc_attr($args['media_thumbs_id']) ?> <?php echo ($args['swiper_arrows_as_svg'] ? 'swiper-button-has-svg' : '' ) ?>">
							<?php if ( $args['swiper_arrows_as_svg'] ): ?>	
								<?php if ( $args['swiper_arrow_next_custom_svg'] ): ?>
									<?php echo wp_kses($args['swiper_arrow_next_custom_svg'], $allowed_html); ?>
								<?php else: ?>
									<svg width="42" height="42" viewBox="0 0 24 24">
										<path d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/>
										<path d="M0 0h24v24H0z" fill="none"/>
									</svg>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<!-- These elements will create a gradient on the side of the carousel -->
					<?php if ( !$args['disable_thumbs_carousel'] ) : ?>
						<div class="swiper-start-border"></div>
						<div class="swiper-end-border"></div>
					<?php endif; ?>
				</div>
				<?php echo wp_kses_post($args['after_thumbs_div']) ?>
			<?php endif; ?>

		</div>
	<?php
	endif;  // <!-- End of if ($args['has_media_main'] || $args['has_media_thumbs'] ) --> 
	remove_filter( 'safe_style_css', 'tainacan_get_default_allowed_styles');
	$content = ob_get_contents();
	ob_end_clean();

	return $content;
}


/**
 * Tainacan Media Item for the Media Gallery component, used to render a single link displayed in the carousel
 * 
 * @param array|string $args {
 *   Optional. Array of arguments.
 *     @type string      before_slide_content    String to be added before the slide-content div or a tag
 *     @type string      after_slide_content     String to be added after the slide-content div or a tag
 *     @type string      class_slide_content     Class to be added to the slide-content div or a tag
 *     @type string      before_slide_metadata   String to be added before the slide-metadata div
 *     @type string      after_slide_metadata    String to be added after the slide-metadata div
 *     @type string      class_slide_metadata    Class to be added to the slide-metadata div
 *     @type string      media_content           The content of the slide itself, such as an image, audio, video or iframe tag. It may be wrapped by a link to the full content
 *     @type string      media_content_full      The media full content, either an image, an html
 *     @type string      media_title             The media title, if available
 *     @type string      media_description       The media description, if available
 *     @type string      media_caption           The media caption, if available
 *     @type string      media_type              The media type or mime_type, used to render an icon if media_content is empty. Also output as data-media-type on the slide content wrapper.
 *     @type string      media_source            The media source, either 'document' or 'attachment'. Also output as data-media-source on the slide content wrapper.
 * }
 * @return string
 */
	
function tainacan_get_the_media_component_slide( $args = array() ) {

	$args = array_merge(array(
		'before_slide_content' => '',
		'after_slide_content' => '',
		'class_slide_content' => '',
		'before_slide_metadata' => '',
		'after_slide_metadata' => '',
		'class_slide_metadata' => '',
		'media_content' => '',
		'media_content_full' => '',
		'media_title' => '',
		'media_description' => '',
		'media_caption' => '',
		'media_type' => '',
		'media_source' => ''
	), $args);

	$slide_content_classes = trim( 'tainacan-media-item-content swiper-slide-content ' . $args['class_slide_content'] );
	$slide_metadata_classes = trim( 'tainacan-media-item-metadata swiper-slide-metadata ' . ( ! empty( $args['media_title'] ) ? 'has-name ' : '' ) . ( ! empty( $args['media_caption'] ) ? 'has-caption ' : '' ) . ( ! empty( $args['media_description'] ) ? 'has-description ' : '' ) . $args['class_slide_metadata'] );

	ob_start();

?>
	<?php echo wp_kses_post($args['before_slide_content']) ?>

	<div class="<?php echo esc_attr($slide_content_classes) ?>"<?php
		echo ! empty( $args['media_type'] ) ? ' data-media-type="' . esc_attr( $args['media_type'] ) . '"' : '';
		echo ! empty( $args['media_source'] ) ? ' data-media-source="' . esc_attr( $args['media_source'] ) . '"' : '';
	?>>

		<?php if ( isset($args['media_content']) && !empty($args['media_content']) && $args['media_content'] !== false ) :?>
			<?php echo wp_kses($args['media_content'], wp_kses_allowed_html('tainacan_content')) ?>
		<?php else: ?>
			<img src="<?php echo esc_url(tainacan_get_the_mime_type_icon($args['media_type'])) ?>" alt="<?php echo esc_attr( !empty($args['media_title']) ? $args['media_title'] : __('File', 'tainacan') ) ?>" >
		<?php endif; ?>
		
		<?php echo wp_kses_post($args['before_slide_metadata']); ?>

		<?php if ( !empty($args['media_title']) || !empty($args['description']) || !empty($args['media_caption']) ) : ?>
			<div class="<?php echo esc_attr( $slide_metadata_classes ); ?>">
				<?php if ( !empty($args['media_caption']) ) :?>
					<span class="tainacan-media-item-metadata__caption swiper-slide-metadata__caption">
						<?php echo wp_kses_post($args['media_caption']); ?>
					</span>
				<?php endif; ?>	
				<?php if ( !empty($args['media_title']) ) :?>
					<span class="tainacan-media-item-metadata__name swiper-slide-metadata__name">
						<?php echo wp_kses_post($args['media_title']); ?>
					</span>
				<?php endif; ?>
				<?php if ( !empty($args['media_description']) ) :?>
					<span class="tainacan-media-item-metadata__description swiper-slide-metadata__description">
						<?php echo wp_kses_post($args['media_description']); ?>
					</span>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $args['after_slide_metadata'] ) ) : ?>
			<?php echo wp_kses( $args['after_slide_metadata'], wp_kses_allowed_html( 'tainacan_media_slide' ) ); ?>
		<?php endif; ?>

		<?php if ( !empty($args['media_content_full']) ) : ?>
			<div class="media-full-content" style="display: none; position: absolute; visibility: hidden;">
				<?php echo wp_kses($args['media_content_full'], wp_kses_allowed_html('tainacan_content')) ?>
			</div>
		<?php endif; ?>

	</div>

	<?php echo wp_kses_post($args['after_slide_content']) ?>

<?php

	$content = ob_get_contents();
	ob_end_clean();

	return $content;
}

/**
 * When visiting a collection archive or single, returns the collection url link
 *
 * @return string
 */
function tainacan_get_the_collection_url() {
	$collection = tainacan_get_collection();
	if ( ! $collection instanceof \Tainacan\Entities\Collection ) {
		return apply_filters('tainacan-get-collection-url', '', $collection);
	}
	$url = $collection->get_url();
	return apply_filters('tainacan-get-collection-url', esc_url($url), $collection);
}					


/**
 * When visiting a collection archive or single, prints the collection url link
 *
 * @return void
 */
function tainacan_the_collection_url() {
	echo esc_url(tainacan_get_the_collection_url());
}


/**
 * Get view modes already filtered by hooks, user preferences and collection settings
 *
 * @return array ['default_view_mode'=> '', '$enabled_view_modes'=> [], , '$registered_view_modes'=> [] ]
 */
function tainacan_get_the_view_modes() {
	$default_view_mode = \Tainacan\Theme_Helper::get_instance()->get_default_view_mode();
	$registered_view_modes = \Tainacan\Theme_Helper::get_instance()->get_registered_view_modes();
	$enabled_view_modes = \Tainacan\Theme_Helper::get_instance()->get_enabled_view_modes();

	// If in a collection page
	$collection = tainacan_get_collection();
	if ($collection) {
		$default_view_mode = $collection->get_default_view_mode();
		$enabled_view_modes = $collection->get_enabled_view_modes();
	}
	
	return [
		'default_view_mode' => $default_view_mode,
		'enabled_view_modes' => $enabled_view_modes,
		'registered_view_modes' => $registered_view_modes
	];
}

/** 
 * Checks whether a view mode is enabled in the current list instance
 *
 * @return boolean 
 */
function tainacan_is_view_mode_enabled($view_mode_slug) {
	$view_modes = tainacan_get_the_view_modes();
	
	if (is_array($view_modes['enabled_view_modes'])) {
		foreach($view_modes['enabled_view_modes'] as $view_mode) {
			if ($view_mode == $view_mode_slug)
				return true;
		}
	}
	return false;
}

/**
 * Outputs the div used by Vue to render the Items List with a powerful faceted search
 *
 * The items list bellong to a collection, to the whole repository or a taxonomy term, according to where
 * it is used on the loop, or to given params
 * 
 * The following params are all optional for customizing the rendered vue component
 *
 * @param array $args {
	 *     Optional. Array of arguments.
	 *     @type string $collection_id								Collection ID for a collection items list
	 *     @type string $term_id									Term ID for a taxonomy term items list
	 *     @type bool 	$hide_filters								Completely hide filter sidebar or modal
	 *     @type bool 	$hide_hide_filters_button					Hides the button resonsible for collpasing filters sidebar on desktop
	 *     @type bool 	$hide_search								Hides the complete search bar, including advanced search link
	 *     @type bool 	$hide_advanced_search						Hides only the advanced search link
	 *     @type bool	$hide_displayed_metadata_button			Hides the "Displayed metadata" dropdown even if the current view modes allows it	
	 *     @type bool	$hide_sorting_area							Completely hides all sorting controls	
	 *     @type bool 	$hide_sort_by_button						Hides the button where user can select the metadata to sort by items (keeps the sort direction)
	 *     @type bool 	$hide_items_thumbnail						Forces the thumbnail to be hiden on every listing. This setting also disables view modes that contain the 'requires-thumbnail' attr. By default is false or inherited from collection setting
	 *     @type bool	$hide_exposers_button						Hides the "View as..." button, a.k.a. Exposers modal
	 *     @type bool 	$hide_items_per_page_button					Hides the button for selecting amount of items loaded per page
	 *     @type bool 	$hide_go_to_page_button						Hides the button for skiping to a specific page
	 *     @type bool	$hide_pagination_area						Completely hides pagination controls
	 *     @type int	$default_items_per_page						Default number of items per page loaded
	 *     @type bool 	$show_filters_button_inside_search_control	Display the "hide filters" button inside of the search control instead of floating
	 *     @type bool 	$start_with_filters_hidden					Loads the filters list hidden from start
	 *     @type bool 	$filters_as_modal							Display the filters as a modal instead of a collapsible region on desktop
	 *     @type bool 	$show_inline_view_mode_options				Display view modes as inline icon buttons instead of the dropdown
	 *     @type bool 	$show_fullscreen_with_view_modes			Lists fullscreen viewmodes alongside with other view modes istead of separately
	 *     @type string $default_view_mode							The default view mode
	 *     @type bool	$is_forced_view_mode						Ignores user prefs to always render the choosen default view mode
	 *     @type string[] $enabled_view_modes						The list os enable view modes to display
 * @return string  The HTML div to be used for rendering the items list vue component
 */
function tainacan_the_faceted_search($args = array()) {
	$theme_helper = \Tainacan\Theme_Helper::get_instance();

	/**
	 * Note to code reviewers: This line doesn't need to be escaped.
	 * The output is escaped by the get_tainacan_items_list function.
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo $theme_helper->get_tainacan_items_list($args);
}

/**
 * When visiting a term archive, returns the current term object if it belongs to a Tainacan taxonomy
 *
 * @return false|\WP_Term
 */
function tainacan_get_term($args = []) {
	if ( isset( $args['term_id'] ) ) {
		$term = get_term($args['term_id']);

		if ( $term instanceof \WP_Error ) {
			return false;
		}
		return $term;
	}
	$theme_helper = \Tainacan\Theme_Helper::get_instance();
	if ( false !== $theme_helper->visiting_term_cover ) {
		return get_term( $theme_helper->visiting_term_cover );
	}
	if ( is_tax() ) {
		$term = get_queried_object();
		if ( isset($term->taxonomy) && $theme_helper->is_taxonomy_a_tainacan_tax($term->taxonomy) ) {
			return $term;
		}
	}
	return false;
}

/**
 * When visiting a taxonomy archive, returns the term name
 *
 * @return string
 */
function tainacan_get_the_term_name() {
	$term = tainacan_get_term();
	if ( ! $term instanceof \WP_Term ) {
		return apply_filters('tainacan-get-term-name', '', $term);
	}
	$name = $term->name;
	return apply_filters('tainacan-get-term-name', esc_html($name), $term);
}

/**
 * When visiting a taxonomy archive, prints the term name
 *
 * @return void
 */
function tainacan_the_term_name() {
	/**
	 * Note to code reviewers: This line doesn't need to be escaped.
	 * The output is escaped by the tainacan_get_the_term_name function.
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo tainacan_get_the_term_name();
}

/**
 * When visiting a taxonomy archive, returns the term description
 *
 * @return string
 */
function tainacan_get_the_term_description() {
	$term = tainacan_get_term();
	if ( ! $term instanceof \WP_Term ) {
		return apply_filters('tainacan-get-term-description', '', $term);
	}
	/**
	 * Reuses the Trait Formatter_Text method that is used in the Textarea metadata type class
	 * to generate links. Might be a good idea to move this to a helper function in the future.
	 */
	$description = wpautop(\Tainacan\Metadata_Types\Textarea::make_clickable_links($term->description));
	return apply_filters('tainacan-get-term-description', wp_kses_post( $description ), $term);
}

/**
 * When visiting a taxonomy archive, prints the term description
 *
 * @return void
 */
function tainacan_the_term_description() {
	/**
	 * Note to code reviewers: This function does not need to be escaped as it is already escaped in tainacan_get_the_term_description()'
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo tainacan_get_the_term_description();
}

/**
 * To be used inside The Loop
 *
 * Return the list of attachments of the current item (by default, excluding the document and the thumbnail)
 *
 * @param string|array IDs of attachments to be excluded (by default this function already excludes the document and the thumbnail)
 * @param int|string $item_id (Optional) The item ID to retrive attachments. Default is the global $post
 * @return array      Array of WP_Post objects. @see https://developer.wordpress.org/reference/functions/get_children/
 */
function tainacan_get_the_attachments($exclude = null, $item_id = 0) {
	$item = tainacan_get_item($item_id);

	if ( ! $item instanceof \Tainacan\Entities\Item ) {
		return [];
	}

	return apply_filters('tainacan-get-the-attachments', $item->get_attachments($exclude), $item);

}

/**
 * Get the HTML URL for an attachment
 *
 * @param int $attachment_id The attachment ID
 *
 * @return string The HTML URL for the attachment
 */
function tainacan_get_attachment_html_url($attachment_id) {
	return \Tainacan\Media::get_instance()->get_attachment_html_url($attachment_id);
}

/**
 * Register a view mode for items list
 *
 * @see \Tainacan\Theme_Helper->register_view_mode()
 *
 * @param string $slug The view mode slug
 * @param array  $args Optional. Array of arguments for the view mode
 *
 * @return void
 */
function tainacan_register_view_mode($slug, $args = []) {
	\Tainacan\Theme_Helper::get_instance()->register_view_mode($slug, $args);
}

/**
 * Gets the Tainacan Item Entity object
 *
 * If used inside the Loop of items, will get the Item object for the current post
 *
 * @param int|string $post_id (Optional) The post ID. Default is 0 (uses global $post)
 *
 * @return \Tainacan\Entities\Item|null The Item object, or null if not found or not a valid item
 */
function tainacan_get_item($post_id = 0) {
	return \Tainacan\Theme_Helper::get_instance()->tainacan_get_item($post_id);
}

/**
 * To be used inside The Loop of a faceted search view mode template.
 *
 * Returns true or false indicating whether a certain property or metadata is
 * selected to be displayed
 *
 * @param string|int  $property The property to be checked. If a string is passed, it will check against
 *                              one of the native property of the item, such as title, description and creation_date.
 *                              If an integer is passed, it will check against the IDs of the metadata.
 * @param int|string  $item_id  (Optional) The item ID. Default is the global $post
 *
 * @return bool
 */
function tainacan_current_view_displays($property, $item_id = 0) {
	global $view_mode_displayed_metadata;

	// Core metadata appear in fetch_only as metadata
	if ($property == 'title' || $property == 'description') {
		$item = tainacan_get_item($item_id);
		$core_getter_method = "get_core_{$property}_metadatum";
		$property = $item->get_collection()->$core_getter_method()->get_id();
	}

	if (is_string($property)) {
		return in_array($property, $view_mode_displayed_metadata);
	} elseif (is_integer($property) && array_key_exists('meta', $view_mode_displayed_metadata)) {
		return in_array($property, $view_mode_displayed_metadata['meta']);
	}
	return false;
}

/**
 *
 * Displays the link to the edit page of an item, if current user have permission
 *
 * Can be used outside The Lopp if an ID is provided.
 *
 * The same as edit_post_link() (@see https://developer.wordpress.org/reference/functions/edit_post_link/) but for
 * Tainacan Items
 *
 * @param string      $text   (optional) Anchor text. If null, default is 'Edit this item'.
 * @param string      $before (optional) Display before edit link
 * @param string      $after  (optional) Display after edit link
 * @param int|WP_Post $id     (optional) Post ID or post object. Default is the global $post.
 * @param string      $class  (optional) Add custom class to link
 *
 * @return void
 */
function tainacan_the_item_edit_link( $text = null, $before = '', $after = '', $id = 0, $class = 'post-edit-link' ) {
	if ( ! $item = tainacan_get_item( $id ) ) {
		return;
	}

	if ( ! $item->can_edit() || ! $url = $item->get_edit_url() ) {
		return;
	}

	if ( null === $text ) {
		$text = __( 'Edit this item', 'tainacan' );
	}

	$link = '<a class="' . esc_attr($class) . '" href="' . esc_url( $url ) . '">' . $text . '</a>';

	echo wp_kses_post($before . $link . $after);
}

/**
 * Gets the initials from a name.
 *
 * By default, returns 2 uppercase letters representing the name. The first letter from the first name and the first letter from the last.
 *
 * @param string $string The name to extract the initials from
 * @param bool $one whether to return only the first letter, instead of two
 *
 * @return string
 */
function tainacan_get_initials($string, $one = false) {

	if (empty($string)) {
		return '';
	}

	$string = remove_accents($string);

	if (strlen($string) == 1) {
		return strtoupper($string);
	}

	$first = strtoupper(substr($string,0,1));

	if ($one) {
		return $first;
	}

	$words=explode(" ",$string);

	if (sizeof($words) < 2) {
		$second = $string[1];
	} else {
		$second = $words[ sizeof($words) - 1 ][0];
	}

	$result = strtoupper($first . $second);
	return apply_filters('tainacan-get-initials', $result, $string, $one);
}

/**
 * Gets the icon mime type using our custom plugin thumbnails
 * 
 * @param string $mime_type The mime_type or type of the file
 * @param string $image_size The image size
 * 
 * @return string
 */
function tainacan_get_the_mime_type_icon($mime_type, $image_size = 'medium') {
	global $TAINACAN_BASE_URL;
	$images_path = $TAINACAN_BASE_URL . '/assets/images/';

	$icon_file = '';

	switch($image_size) {
		case 'full':
		case 'large':
		case 'tainacan-large-full':
			$image_size = '';
			break;
		case 'small':
		case 'tainacan-small':
		case 'thumbnail':
			$image_size = '_small';
			break;
		case '':
		case 'medium':
		case 'tainacan-medium':
		case 'tainacan-medium-full':
		case 'medium_large':
		default:
			$image_size = '_medium';
	}

	switch($mime_type) {
		case 'image':
		case 'image/png':
		case 'image/jpeg':
		case 'image/gif':
		case 'image/bmp':
		case 'image/webp':
		case 'image/svg+xml':
			$icon_file = 'placeholder_image';
			break;
		case 'audio':
		case 'audio/midi':
		case 'audio/mpeg':
		case 'audio/mp3':
		case 'audio/webm':
		case 'audio/ogg':
		case 'audio/wav':
			$icon_file = 'placeholder_audio';
			break;
		case 'text':
		case 'text/plain':
		case 'text/html':
		case 'text/css':
		case 'text/javascript':
		case 'text/csv':
			$icon_file = 'placeholder_text';
			break;
		case 'video':
		case 'video/webm':
		case 'video/ogg':
		case 'video/mpeg':
		case 'video/mp4':
			$icon_file = 'placeholder_video';
			break;
		case 'url':
			$icon_file = 'placeholder_url';
			break;
		case 'application/pdf':
			$icon_file = 'placeholder_pdf';
			break;
		case 'attachment':
			$icon_file = 'placeholder_attachment';
			break;
		case 'empty':
		default:
			$icon_file = 'placeholder_square';
	}
	
	/**
	 * Filter the image source for the empty thumbnail placeholder.
	 * 
	 * @param string src The image source for the empty thumbnail placeholder.
	 *               Default is 'placeholder_square'.
	 * @param string mime_type The document type of the item.
	 * @param string image_size The size of the image to be loaded.
	 */
	return apply_filters('tainacan-get-the-mime-type-icon', $images_path . $icon_file . $image_size . '.png', $mime_type, $image_size);
}

/**
 * Displays a carousel of items, the same of the gutenberg block
 *
 * @param array $args {
 	*     Optional. Array of arguments.
 	*     @type string  $collection_id					The Collection ID
 	*     @type string  $search_URL						A query string to fetch items from, if load strategy is 'search'
 	*     @type array   $selected_items					An array of item IDs to fetch items from, if load strategy is 'selection' and an array of items, if the load strategy is 'parent'
 	*     @type string  $load_strategy					Either 'search' or 'selection', to determine how items will be fetch
 	*     @type integer $max_items_number				Maximum number of items to be fetch
 	*     @type integer $max_tems_per_screen			Maximum columns of items to be displayed on a row of the carousel
 	*     @type string  $arrows_position				How the arrows will be positioned regarding the carousel ('around', 'left', 'right')
 	*     @type bool    $large_arrows					Should large arrows be displayed?
 	*     @type bool    $auto_play						Should the Caroulsel start automatically to slide?
 	*     @type integer $auto_play_speed				The time in s to translate to the next slide automatically 
 	*     @type bool    $loop_slides					Should slides loop when reached the end of the Carousel?
 	*     @type bool    $hide_title						Should the title of the items be displayed?
	*     @type bool	$variable_items_width			Should the carousel items be only as large as their natural width?
 	*     @type string  $image_size						Item image size. Defaults to 'tainacan-medium'
 	*     @type bool    $show_collection_header			Should it display a small version of the collection header?
 	*     @type bool    $show_collection_label			Should it displar a 'Collection' label before the collection name on the collection header?
 	*     @type string  $collection_background_color	Color of the collection header background
 	*     @type string  $collection_text_color			Color of the collection header text
 	*     @type string  $tainacan_base_url				Path of the Tainacan base URL (to make the links to the items)
 	*     @type string  $class_name						Extra class to add to the wrapper, besides the default wp-block-tainacan-carousel-items-list
 * @since 1.5.4 The `tainacan_api_root` argument was removed. Requests always use the API of the current site.
 *
 * @return void  The HTML div to be used for rendering the items carousel vue component
*/
function tainacan_the_items_carousel($args = []) {

	/**
	 * Note to code reviewers: This line doesn't need to be escaped.
	 * The output is escaped by the items_carousel_template_tag function.
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo \Tainacan\Theme_Helper::get_instance()->items_carousel_template_tag($args);
}

/**
 * Displays a carousel of terms, the same of the Gutenberg block
 *
 * @param array $args {
	 *     Optional. Array of arguments.
	 *     @type string  $taxonomy_id					The Taxonomy ID
	 *     @type array   $selected_terms				An array of term IDs to fetch terms from, if load strategy is 'selection' and an array of terms, if the load strategy is 'parent'
	 *     @type integer $max_terms_number				Maximum number of terms to be fetch
	 *     @type integer $max_terms_per_screen			Maximum columns of terms to be displayed on a row of the carousel
	 *     @type bool    $show_term_thumbnail			Show term thumbnail instead of a grid with items terms
	 *     @type string  $arrows_position				How the arrows will be positioned regarding the carousel ('around', 'left', 'right')
	 *     @type bool    $large_arrows					Should large arrows be displayed?
	 *     @type bool    $auto_play						Should the Caroulsel start automatically to slide?
	 *     @type integer $auto_play_speed				The time in s to translate to the next slide automatically 
	 *     @type integer $space_between_terms			The space in px between each term in the carousel 
	 *     @type integer $space_around_carousel			The space in px between around the carousel 
	 *     @type bool    $loop_slides					Should slides loop when reached the end of the Carousel?
	 *     @type bool    $hide_name						Should the name of the terms be displayed?
	 *     @type string  $image_size					term image size. Defaults to 'tainacan-medium'
	 *     @type bool	 $variable_terms_width			Should the carousel terms be only as large as their natural width?
	 *     @type string  $tainacan_base_url				Path of the Tainacan base URL (to make the links to the terms)
	 *     @type string  $class_name					Extra class to add to the wrapper, besides the default wp-block-tainacan-carousel-terms-list
 * @since 1.5.4 The `tainacan_api_root` argument was removed. Requests always use the API of the current site.
 *
 * @return string  The HTML div to be used for rendering the terms carousel vue component
 */
function tainacan_the_terms_carousel($args = []) {
	/**
	 * Note to code reviewers: This line doesn't need to be escaped.
	 * The output is escaped by the get_tainacan_terms_carousel function.
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo \Tainacan\Theme_Helper::get_instance()->get_tainacan_terms_carousel($args);
}

/**
 * Displays a group of related items lists
 * For each metatada, the collection name, the metadata name and a button linking
 * the items list filtered is presented
 *
 * @param array $args {
	 *     Optional. Array of arguments.
	 *     @type string  $item_id					The Item ID
 * @return void
 */
function tainacan_the_related_items($args = []) {
	/**
	 * Note to code reviewers: This line doesn't need to be escaped.
	 * All output is properly escaped in get_tainacan_related_items_list():
	 * - Database content (collection names, metadata names) escaped with wp_kses_post()
	 * - URLs and attributes escaped with esc_url(), esc_attr()
	 * - Link text escaped with esc_html()
	 * - Items list output escaped by get_tainacan_items_carousel(), get_tainacan_items_gallery(), or get_tainacan_dynamic_items_list()
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo \Tainacan\Theme_Helper::get_instance()->get_tainacan_related_items_list($args);
}

/**
 * Displays a group of related items carousels
 * This is a preset version of tainacan_the_related_items, to keep compatibility with previous versions
 *
 * @param array $args {
	 *     Optional. Array of arguments.
	 *     @type string  $item_id					The Item ID
 * @return void
 */
function tainacan_the_related_items_carousel($args = []) {
	/**
	 * Note to code reviewers: This line doesn't need to be escaped.
	 * This function calls get_tainacan_related_items_list() which properly escapes all output:
	 * - Database content (collection names, metadata names) escaped with wp_kses_post()
	 * - URLs and attributes escaped with esc_url(), esc_attr()
	 * - Link text escaped with esc_html()
	 * - Items list output escaped by get_tainacan_items_carousel(), get_tainacan_items_gallery(), or get_tainacan_dynamic_items_list()
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo \Tainacan\Theme_Helper::get_instance()->get_tainacan_related_items_carousel($args);
}


/**
 * Checks if the current item has or not related items
 *
 * @param int|string|false $item_id (Optional) The item ID. Default is false (uses current item from loop)
 *
 * @return bool True if item has related items, false otherwise
 */
function tainacan_has_related_items($item_id = false) {
	// Gets the current Item
	$item = $item_id ? \Tainacan\Theme_Helper::get_instance()->tainacan_get_item($item_id) : \Tainacan\Theme_Helper::get_instance()->tainacan_get_item();
	if ( ! $item instanceof \Tainacan\Entities\Item ) {
		return false;
	}
	
	// Then fetches related ones
	$related_items = $item->get_related_items();// TODO: handle this inside the item so we don't have to load things here.
	if ( ! $related_items || ! is_array($related_items) || ! count($related_items) ) {
		return false;
	}

	// If we have at least one total_items, there are related items
	foreach($related_items as $related_group) {
		if ( isset($related_group['total_items']) && (int)$related_group['total_items'] > 0 ) {
			return true;
		}
	}
	return false;
}


/**
 * Renders the content of the item gallery block
 * using Tainacan template functions that create
 * a Swiper.js carousel and slider, with a PhotoSwipe.js 
 * lightbox
 *
 * @param array $args {
	*     Optional. Array of arguments.
	*      @type string  $item_id						  The Item ID
	* 	   @type string	 $blockId 						  A unique identifier for the gallery, will be generated automatically if not provided,
	* 	   @type array 	 $layoutElements 				  Array of elements present in the gallery. Possible values are 'main' and 'carousel'
	* 	   @type array 	 $mediaSources 					  Array of sources for the gallery. Possible values are 'document' and 'attachments'
	* 	   @type bool 	 $hideFileNameMain 				  Hides the Main slider file name
	* 	   @type bool 	 $hideFileCaptionMain 			  Hides the Main slider file caption
	* 	   @type bool 	 $hideFileDescriptionMain		  Hides the Main slider file description
		* 	   @type bool 	 $hideFileNameThumbnails 		  Hides the Thumbnails carousel file name
		* 	   @type bool 	 $hideImageThumbnails 			  Hides the thumbnail image in list layout. Defaults to false.
		* 	   @type bool 	 $hideFileCaptionThumbnails 	  Hides the Thumbnails carousel file caption
	* 	   @type bool 	 $hideFileDescriptionThumbnails   Hides the Thumbnails carousel file description
	* 	   @type bool 	 $hideFileNameLightbox 			  Hides the Lightbox file name
	* 	   @type bool 	 $hideFileCaptionLightbox 		  Hides the Lightbox file caption
	* 	   @type bool 	 $hideFileDescriptionLightbox	  Hides the Lightbox file description
	* 	   @type bool 	 $openLightboxOnClick 			  Enables the behaviour of opening a lightbox with zoom when clicking on the media item
	*	   @type bool	 $showDownloadButtonMain		  Displays a download button below the Main slider
	*	   @type array	 $coverMimeTypesMain			  MIME types that should show a cover image in the Main slider instead of an embed. Defaults to empty (current embed behaviour).
	*	   @type bool	 $lightboxHasLightBackground      Show a light background instead of dark in the lightbox 
	*	   @type bool    $showArrowsAsSVG			      Decides if the swiper carousel arrows will be an SVG icon or font icon
	*	   @type string  $mainImagesSize				  Media size for the Main slider images. Defaults to 'large'
	*	   @type string  $thumbnailsSize				  Media size for the thumbnail images. Defaults to 'tainacan-medium'
	*	   @type bool  	 $thumbsHaveFixedHeight			  If thumbs should have a fixed height and auto widht. Defaults to false.
	*	   @type string  $thumbsLayout					  Thumbnails layout slug. Core values: 'carousel' (default), 'grid' or 'list'. Other slugs are passed through.
	* }		
	* @return void
 */
function tainacan_the_item_gallery($args = []) {
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML is escaped in get_tainacan_item_gallery() */
	echo \Tainacan\Theme_Helper::get_instance()->get_tainacan_item_gallery($args);
}


/**
 * Render the item metadata sections as a HTML string.
 *
 * Each metadata section is a label with the list of its metadata name and value.
 *
 * If an ID, a slug or a Tainacan\Entities\Metadata_Section object is passed in the 'metadata_section' argument, it returns only one metadata section, otherwise
 * it returns all metadata section
 *
 * @param array|string $args {
	*     Optional. Array or string of arguments.
	*
	* 	  @type mixed		 $metadata_section				Metadatum object, ID or slug to retrieve only one metadatum. empty returns all metadata_sections
	*
	*     @type array		 $metadata_sections__in			Array of metadata_sections IDs or Slugs to be retrieved. Default none
	*
	*     @type array		 $metadata_sections__not_in		Array of metadata_sections IDs (slugs not accepted) to excluded. Default none
	* 
	*     @type bool		 $hide_name						Do not display the Metadata Section name. Default false
	*
	*     @type bool		 $hide_description				Do not display the Metadata Section description. Default true
	*
	*     @type bool        $hide_empty                	Whether to hide or not metadata sections if there are no metadata list or they are empty
	*                                                  	Default: true
	*     @type string      $empty_metadata_list_message 	Message string to display if $hide_empty is false and there is not metadata section metadata list.
	*                                                  	Default: ''
	*     @type bool        $display_slug_as_class     	Show metadata slug as a class in the div before the metadata block
	*                                                  	Default: true
	*     @type string      $before                    	String to be added before each metadata section block
	*                                                  	Default '<section $id>'
	*     @type string      $after		                String to be added after each metadata section block
	*                                                  	Default '</section>'
	*     @type string      $before_name              	String to be added before each metadata section name
	*                                                  	Default '<h2>'
	*     @type string      $after_name               	String to be added after each metadata section name
	*                                                  	Default '</h2>'
	* 	  @type string      $before_description         String to be added before each metadata section description
	*                                                  	Default '<p>'
	*     @type string      $after_description          String to be added after each metadata section description
	*                                                  	Default '</p>'
	*     @type string      $before_metadata_list      	String to be added before each metadata section inner metadata list
	*                                                  	Default '<div class="metadata-section__metadata-list">'
	*     @type string      $after_metadata_list       	String to be added after each metadata section inner metadata list
	*                                                  	Default '</div>'
	*	  @type array		$metadata_list_args			Arguments to be passed to the get_metadata_as_html function when calling section metadata
	* }
	*
	* @return string        The HTML output
 */
function tainacan_get_the_metadata_sections($args = array(), $item_id = 0) {

	$item = tainacan_get_item( $item_id );
	
	if ($item instanceof \Tainacan\Entities\Item) {
		return $item->get_metadata_sections_as_html($args);
	}

	return '';

}

function tainacan_the_metadata_sections($args = array()) {
	/**
	 * Note to code reviewers: This line doesn't need to be escaped.
	 * Untrusted database content (names, descriptions) is escaped in get_metadata_sections_as_html().
	 * Filter output and $args values are trusted (for plugin/theme extensibility).
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo tainacan_get_the_metadata_sections($args);
}

/**
 * Render the taxonomy single template HTML string.
 *
 * This works as an archive of the taxonomy terms, and uses the CPT tainacan-taxonomy.
 * 
 * It should display the list of terms, and it is used in the the_content filter of the theme helper to override the cpt single.
 *
 * @param object $post			The original tainacan-taxonomy post object. It contains the $post->ID, which can be used to query the taxonomy of slug tnc_tax_<$post-id>
 * @param array|string $args {
	*     Optional. Array or string of arguments.
	*	  @type bool		$hide_hierarchy_header				Do not display the Term hiearachy header before the list. Default false

	*	  @type bool		$hide_term_thumbnail				Do not display the Term thumbnail. Default false
	*	  @type bool		$hide_term_thumbnail_placeholder 	Do not display the Term thumbnail placeholder (if no image is found). Default true
	*     @type bool		$hide_term_hierarchy_path			Do not display the Term hierarchy path. Default true
	*     @type bool		$hide_term_name						Do not display the Term name. Default false
	*     @type bool		$hide_term_description				Do not display the Term description. Default true
	*     @type bool		$hide_term_children_link			Do not display the Term children link. Default false
	*     @type bool		$hide_term_items_link				Do not display the Term items list link. Default false
	*	  @type bool		$hide_term_children_count			Do not display the Term children count. Default true
	*	  @type string		$term_children_count_position		Position of the term children count relative to the term 'children' label. Default 'after'
	*     @type bool		$hide_term_items_count				Do not display the Term items count. Default true
	*	  @type string		$term_items_count_position			Position of the term items count relative to the term 'items' label. Default 'after'
	*     @type bool		$hide_term_empty_name				Do not display the Term name area if it is empty. Default true
	*     @type bool		$hide_term_empty_hierarchy_path		Do not display the Term hierarchy path area if it is empty. Default true
	*     @type bool		$hide_term_empty_description		Do not display the Term description area if it is empty. Default true
	*     @type bool		$hide_term_empty_children_link		Do not display the Term children link area if it has no children. Default true
	*     @type bool		$hide_term_empty_items_link			Do not display the Term items list link area if it has no item. Default true
	*     @type string		$term_empty_name_message			Term name area if it is empty. Default 'Term without name'
	*	  @type string		$term_empty_hierarchy_path_message  Term hierarchy path area if the term is root-level. Default 'Root term'
	*     @type string		$term_empty_description_message		Term description area if it is empty. Default 'Term without description'
	*     @type string		$term_empty_children_link_message	Term children link area if it is empty. Default 'Term without children'
	*     @type string		$term_empty_items_link_message		Term items list link area if it is empty. Default 'Term without items'
	*	  @type integer		$trim_description_words				Amount of words to trim the term description by. Default -1, which means no trimming
	*     @type string      $before_terms_list_container 		String to be added before the taxonomy terms list container
	*                                                  			Default '<div class="wp-block-query tainacan-taxonomy-terms-list-container">'
	*     @type string      $after_terms_list_container 		String to be added after the taxonomy terms list container
	*                                                  			Default '</div>'
	*     @type string      $before_terms_list         			String to be added before the taxonomy terms list
	*                                                  			Default '<ul class="wp-block-post-template is-layout-flow tainacan-taxonomy-terms-list" style="list-style: none; padding: 0;">'
	*     @type string      $after_terms_list           		String to be added after the taxonomy terms list
	*                                                  			Default '</ul>'
	*     @type string      $before_term			    		String to be added before each term inside the loop
	*                                                  			Default '<li class="wp-block-post tainacan-term-single" id="term-id-$id">'
	*     @type string      $after_term			        		String to be added after each term inside the loop
	*                                                  			Default '</li>'	
	*     @type string      $before_term_thumbnail      		String to be added before each term thumbnail
	*                                                  			Default '<figure class="term-thumbnail wp-block-post-featured-image">'
	*     @type string      $after_term_thumbnail       		String to be added after each term thumbnail
	*                                                  			Default '</figure>'
	*     @type string      $before_term_information     		String to be added before each term information area (everything except thumbnail)
	*                                                  			Default ''
	*     @type string      $after_term_information	     		String to be added after each term information area (everything except thumbnail)
	*                                                  			Default ''	
	* 	  @type string      $before_term_hierarchy_path 		String to be added before each term hierarchy path
	*                                                  			Default '<span class="term-hierarchy-path"><em>'
	*     @type string      $after_term_hierarchy_path  		String to be added after each term hierarchy path
	*                                                  			Default '</em></span>'
	*     @type string      $before_term_name           		String to be added before each term name
	*                                                  			Default '<h2 class="term-name">'
	*     @type string      $after_term_name            		String to be added after each term name
	*                                                  			Default '</h2>'
	* 	  @type string      $before_term_description    		String to be added before each term description
	*                                                  			Default '<p class="term-description">'
	*     @type string      $after_term_description     		String to be added after each term description
	*                                                  			Default '</p>'
	*     @type string      $before_term_links		     		String to be added before each term links area
	*                                                  			Default ''
	*     @type string      $after_term_links		     		String to be added after each term links area
	*                                                  			Default ''
	* 	  @type string      $before_term_children_link  		String to be added before each term children link
	*                                                  			Default '<span class="term-children-link">'
	*     @type string      $after_term_children_link   		String to be added after each term children link
	*                                                  			Default '</span>'
	* 	  @type string      $before_term_items_link  			String to be added before each term items link
	*                                                  			Default '<span class="term-items-link">'
	*     @type string      $after_term_items_link   			String to be added after each term items link
	*                                                  			Default '</span>'
	*     @type string      $thumbnails_size 		  			String to be added after each term items link
	*                                                  			Default 'tainacan-large-full'
	* }
	*
	* @return string        The HTML output
 */
function tainacan_get_single_taxonomy_content($post, $args = []) {

	$args = array_merge(array(
		'hide_hierarchy_header' => false,
		'hide_term_thumbnail' => false,
		'hide_term_thumbnail_placeholder' => true,
		'hide_term_hierarchy_path' => true,
		'hide_term_name' => false,
		'hide_term_description' => true,
		'hide_term_children_link' => false,
		'hide_term_items_link' => false,
		'hide_term_children_count' => true,
		'term_children_count_position' => 'after',
		'hide_term_items_count' => true,
		'term_items_count_position' => 'after',
		'hide_term_empty_name' => true,
		'hide_term_empty_hierarchy_path' => true,
		'hide_term_empty_description' => true,
		'hide_term_empty_children_link' => true,
		'hide_term_empty_items_link' => true,
		'term_empty_name_message' => __( 'Term without name', 'tainacan' ),
		'term_empty_hierarchy_path_message' => __( 'Root term', 'tainacan' ),
		'term_empty_description_message' => __( 'Term without description', 'tainacan' ),
		'term_empty_children_link_message' => __( 'Term without children', 'tainacan' ),
		'term_empty_items_link_message' => __( 'Term without items', 'tainacan' ),
		'trim_description_words' => -1,
		'before_terms_list_container' => '<div class="wp-block-query tainacan-taxonomy-terms-list-container">',
		'after_terms_list_container' => '</div>',
		'before_terms_list' => '<ul class="wp-block-post-template is-layout-flow tainacan-taxonomy-terms-list" style="list-style: none; padding: 0;">',
		'after_terms_list' => '</ul>',
		'before_term' => '<li class="wp-block-post tainacan-term-single" id="term-id-$id">',
		'after_term' => '</li>',
		'before_term_thumbnail' => '<figure class="term-thumbnail wp-block-post-featured-image">',
		'after_term_thumbnail' => '</figure>',
		'before_term_information' => '',
		'after_term_information' => '',
		'before_term_hierarchy_path' => '<span class="term-hierarchy-path"><em>',
		'after_term_hierarchy_path' => '</em></span>',
		'before_term_name' => '<h2 class="term-name wp-block-post-title">',
		'after_term_name' => '</h2>',
		'before_term_description' => '<div class="term-description wp-block-post-excerpt"><div class="wp-block-post-excerpt__excerpt">',
		'after_term_description' => '</div></div>',
		'before_term_links' => '',
		'after_term_links' => '',
		'before_term_children_link' => '<span class="term-children-link">',
		'after_term_children_link' => '</span>',
		'before_term_items_link' => '<span class="term-items-link">',
		'after_term_items_link' => '</span>',
		'thumbnails_size' => 'tainacan-large-full'
	), $args);

	/* Gets query arguments to build fetch params */
	$current_args = \Tainacan\Theme_Helper::get_instance()->get_taxonomies_query_args();

	$terms_query_args = array(
		'taxonomy' => 'tnc_tax_' . $post->ID,
		'order' => $current_args['order'],
		'orderby' => $current_args['orderby'],
		'hide_empty' => false,
		'offset' => ($current_args['termspaged'] - 1) * $current_args['perpage'],
		'number' => $current_args['perpage'],
		'search' => $current_args['search'],
		'parent' => $current_args['termsparent']
	);
	$terms_query_args = apply_filters('tainacan_single_taxonomy_terms_query', $terms_query_args, $post);
	$terms = get_terms( $terms_query_args );

	unset( $terms_query_args['number'], $terms_query_args['offset'] ); // necessary so wp_count_terms can work
	$total_terms = wp_count_terms( $terms_query_args );
	
	$content = '';

	if ( !empty( $terms ) && !is_wp_error( $terms ) ) {

		$content = wp_kses_post( $args['before_terms_list_container'] ) . $content;

		$separator = wp_strip_all_tags(apply_filters('tainacan-terms-hierarchy-html-separator', '>'));

		if ( !$args['hide_hierarchy_header'] && isset($current_args['termsparent']) && $current_args['termsparent'] ) {
			$content .= '<div class="terms-hierarachy-header"><p>' . esc_html( __('Showing terms children of', 'tainacan') ) . '&nbsp;';
			
			$parent = get_term($current_args['termsparent']);
			$tainacan_parent_term = new Entities\Term( $parent );

			$content .= '<em>' . esc_html( $tainacan_parent_term->get_name() ) . '</em>.&nbsp;';

			if ( $tainacan_parent_term->get_parent() ) {
				$grandparent = get_term($tainacan_parent_term->get_parent());
				$tainacan_grandparent_term = new Entities\Term( $grandparent );
				
				$content .= '<a href="' . esc_url( add_query_arg( 'termsparent', $tainacan_parent_term->get_parent() ) ) . '">' . esc_html( __('Return to the list of terms children of ', 'tainacan') ) . '<em>' . esc_html( $tainacan_grandparent_term->get_name() ) . '</em>.</a>';
			} else {
				$content .= '<a href="' . esc_url( remove_query_arg( 'termsparent' ) ) . '">' . esc_html( __('Return to the terms list.', 'tainacan') ) . '</a>';
			}

			$content .= '</p></div>';
		}

		$content .= wp_kses_post( $args['before_terms_list'] );

		foreach ( $terms as $term ) {
			$tainacan_term = new Entities\Term( $term );

			ob_start();

			$before_term = $args['before_term'];
			$before_term = str_replace('$id', absint( $tainacan_term->get_id() ), $before_term);

			echo wp_kses_post( $before_term );
			
			// If the term children is hidden but not the items, we set the whole area as a link for the term items list.
			if ( !$args['hide_term_items_link'] && $args['hide_term_children_link'] ) {
				echo '<a href="' . esc_url( $tainacan_term->get_url() ) . '">';
			}

			if ( !$args['hide_term_thumbnail'] ) {
				$thumbnail = wp_get_attachment_image( $tainacan_term->get_header_image_id(), $args['thumbnails_size'], false );
				
				if ( !$thumbnail && !$args['hide_term_thumbnail_placeholder'] ) {
					echo wp_kses_post( $args['before_term_thumbnail'] ) . '<img src="' . esc_url(tainacan_get_the_mime_type_icon('empty', $args['thumbnails_size'])) . '">' . wp_kses_post( $args['after_term_thumbnail'] );
				} else {
					echo $thumbnail ? ( wp_kses_post( $args['before_term_thumbnail'] ) . wp_kses_post($thumbnail) . wp_kses_post( $args['after_term_thumbnail'] ) ) : '';
				}
			}

			echo wp_kses_post( $args['before_term_information'] );

			if ( !$args['hide_term_hierarchy_path'] ) {
				$term_hierarchy_path = get_term_parents_list($tainacan_term->get_id(), 'tnc_tax_' . $post->ID, [ 'format' => 'name', 'separator' => $separator, 'link' => false, 'inclusive' => false ]);

				if ( $tainacan_term->get_parent() ) {
					echo wp_kses_post( $args['before_term_hierarchy_path'] ) . esc_html( $term_hierarchy_path ) . wp_kses_post( $args['after_term_hierarchy_path'] );
				} else if ( !$tainacan_term->get_parent() && !$args['hide_term_empty_hierarchy_path'] ) {
					echo wp_kses_post( $args['before_term_hierarchy_path'] ) . esc_html( $args['term_empty_hierarchy_path_message'] ) . wp_kses_post( $args['after_term_hierarchy_path'] );
				}
			}

			if ( !$args['hide_term_name'] ) {
				$term_name = $tainacan_term->get_name();

				if ( !empty($term_name) ) {
					echo wp_kses_post( $args['before_term_name'] ) . esc_html( $tainacan_term->get_name() ) . wp_kses_post( $args['after_term_name'] );
				} else if ( empty($term_name) && !$args['hide_term_empty_name'] ) {
					echo wp_kses_post( $args['before_term_name'] ) . esc_html( $args['term_empty_name_message'] ) . wp_kses_post( $args['after_term_name'] );
				}
			}

			if ( !$args['hide_term_description'] ) {
				$term_description =	$tainacan_term->get_description();

				if ( !empty($term_description) ) {
					if ($args['trim_description_words'] > -1)
						$term_description = wp_trim_words( $term_description, $args['trim_description_words'], '[...]' );

					/**
					 * Reuses the Trait Formatter_Text method that is used in the Textarea metadata type class
					 * to generate links. Might be a good idea to move this to a helper function in the future.
					 */
					$term_description = \Tainacan\Metadata_Types\Textarea::make_clickable_links($term_description);

					echo wp_kses_post( $args['before_term_description'] ) . wp_kses_post( $term_description ) . wp_kses_post( $args['after_term_description'] );
				} else if ( empty($term_description) && !$args['hide_term_empty_description'] ) {
					echo wp_kses_post( $args['before_term_description'] ) . esc_html( $args['term_empty_description_message'] ) . wp_kses_post( $args['after_term_description'] );
				}
			}

			echo wp_kses_post( $args['before_term_links'] );

			if ( !$args['hide_term_children_link'] ) {
				$total_children = get_term_children( $tainacan_term->get_id(), 'tnc_tax_' . $post->ID );
				$total_children = is_array($total_children) && count($total_children) ? count($total_children) : 0;

				if ( $total_children ) {
					echo wp_kses_post( $args['before_term_children_link'] ) . '<a href="' . esc_url( add_query_arg( 'termsparent', $tainacan_term->get_id() ) ) . '">';
					
					if ( !$args['hide_term_children_count'] && $args['term_children_count_position'] === 'before' ) {
						echo '<span class="term-children-count">' . absint( $total_children ) . '</span>&nbsp;';
					}
					echo esc_html( ($total_children == 1 || $total_children == '1') ? __('Child', 'tainacan') : __('Children', 'tainacan') );
					if ( !$args['hide_term_children_count'] && $args['term_children_count_position'] !== 'before' ) {
						echo '&nbsp;<span class="term-children-count">(' . absint( $total_children ) . ')</span>';
					}
					
					echo '</a>' . wp_kses_post( $args['after_term_children_link'] ) . '&nbsp;&nbsp;';

				} else if ( !$total_children && !$args['hide_term_empty_children_link'] ) {
					echo wp_kses_post( $args['before_term_children_link'] ) . esc_html( $args['term_empty_children_link_message'] ) . wp_kses_post( $args['after_term_children_link'] ) . '&nbsp;&nbsp;';
				}
			}

			if ( !$args['hide_term_items_link'] && !$args['hide_term_children_link'] ) {

				if ( $term->count ) {
					echo wp_kses_post( $args['before_term_items_link'] ) . '<a href="' . esc_url( $tainacan_term->get_url() ) . '">';
					
					if ( !$args['hide_term_items_count'] && $args['term_items_count_position'] === 'before' ) {
						echo '<span class="term-items-count">' . absint( $term->count ) . '</span>&nbsp;';
					}
					echo esc_html( ($term->count == 1 || $term->count == '1') ? __('Item', 'tainacan') : __('Items', 'tainacan') );
					if ( !$args['hide_term_items_count'] && $args['term_items_count_position'] !== 'before' ) {
						echo '&nbsp;<span class="term-items-count">(' . absint( $term->count ) . ')</span>';
					}
					
					echo '</a>' . wp_kses_post( $args['after_term_items_link'] );
				
				} else if ( !$term->count && !$args['hide_term_empty_items_link'] ) {
					echo wp_kses_post( $args['before_term_items_link'] ) . esc_html( $args['term_empty_items_link_message'] ) . wp_kses_post( $args['after_term_items_link'] );
				}
			}

			echo wp_kses_post( $args['after_term_links'] );

			echo wp_kses_post( $args['after_term_information'] );

			if ( !$args['hide_term_items_link'] && $args['hide_term_children_link'] ) {
				echo '</a>';
			}
			
			echo wp_kses_post( $args['after_term'] );

			$html = ob_get_contents();
			ob_end_clean();
			
			$content .= $html;

		}

		$content .= wp_kses_post( $args['after_terms_list'] );

		$content .= wp_kses_post( $args['after_terms_list_container'] );

	} else {

		$content = wp_kses_post( $args['before_terms_list_container'] ) . $content;

		$content .= '<p>' . esc_html( __('No term was found.', 'tainacan') ) . '</p>';

		$content .= wp_kses_post( $args['after_terms_list_container'] );
	}

	return apply_filters('tainacan_get_single_taxonomy_content', ['content' => $content, 'total_terms' => $total_terms] , $post);
}

function tainacan_get_taxonomies_orderby($args = []) {

	$args = array_merge(array(
		'hide_orderby_label' => false,
		'hide_order_label' => false,
		'hide_orderby' => false,
		'hide_order' => false,
	), $args);

	$current_args = \Tainacan\Theme_Helper::get_instance()->get_taxonomies_query_args();

	ob_start();
	?>
	<form id="tainacan-taxonomy-sorting-field">
		<div	
				class="wp-block-group is-wrap is-layout-flex"
				style="display: flex; flex-wrap: wrap">
			<?php if ( !$args['hide_order'] ): ?>
				<?php if ( !$args['hide_order_label'] ): ?>
					<label for="tainacan-taxonomy-order-select">
						<?php esc_html_e( 'Sort', 'tainacan' ); ?>
					</label>
				<?php endif; ?>
				<select 
						id="tainacan-taxonomy-order-select"
						name="order"
						onchange="location = this.value;">
					<option value="<?php echo esc_url( add_query_arg( 'order', 'ASC' ) ); ?>" <?php selected( $current_args['order'], 'ASC' ); ?>>
						<?php esc_html_e( 'Ascending', 'tainacan' ); ?>
					</option>
					<option value="<?php echo esc_url( add_query_arg( 'order', 'DESC' ) ); ?>" <?php selected( $current_args['order'], 'DESC' ); ?>>
						<?php esc_html_e( 'Descending', 'tainacan' ); ?>
					</option>
				</select>
			<?php endif; ?>
			<?php if ( !$args['hide_orderby'] ): ?>
				<?php if ( !$args['hide_orderby_label'] ): ?>
					<label
							for="tainacan-taxonomy-orderby-select">
						<?php esc_html_e( 'by', 'tainacan' ); ?>
					</label>
				<?php endif; ?>
				<select
						id="tainacan-taxonomy-orderby-select"
						name="orderby"
						onchange="location = this.value;">
					<option value="<?php echo esc_url( add_query_arg( 'orderby', 'name' ) ); ?>" <?php selected( $current_args['orderby'], 'name' ); ?>>
						<?php esc_html_e( 'Name', 'tainacan' ); ?>
					</option>
					<option value="<?php echo esc_url( add_query_arg( 'orderby', 'count' ) ); ?>" <?php selected( $current_args['orderby'], 'count' ); ?>>
						<?php esc_html_e( 'Amount of items', 'tainacan' ); ?>
					</option>
				</select>
			<?php endif; ?>
		</div>
	</form>
	<?php

	$html = ob_get_contents();
	ob_end_clean();

	return apply_filters('tainacan_get_taxonomies_orderby', $html );
}

function tainacan_the_taxonomies_orderby($args = []) {
	/**
	 * Note to code reviewers: This line doesn't need to be escaped.
	 * The output is escaped by the tainacan_get_taxonomies_orderby function,
	 * which uses esc_url(), selected(), and esc_html_e() for all dynamic content.
	 * Filter implementers should ensure their output is properly escaped.
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo tainacan_get_taxonomies_orderby($args);
}

function tainacan_get_taxonomies_search($args = []) {

	$args = array_merge(array(
		'hide_label' => false,
	), $args);

	$current_args = \Tainacan\Theme_Helper::get_instance()->get_taxonomies_query_args();

	ob_start();
	?>
	<form
			id="tainacan-taxonomy-search-field"
			role="search"
			method="get"
			action=""
			class="wp-block-search__button-outside wp-block-search__text-button wp-block-search">
		<?php if ( !$args['hide_label'] ): ?>
			<label
					for="tainacan-taxonomy-search-field--input"
					class="wp-block-search__label">
				<?php esc_html_e( 'Search', 'tainacan' ); ?>
			</label>
		<?php endif; ?>
		<div class="wp-block-search__inside-wrapper">
			<input
					type="search"
					id="tainacan-taxonomy-search-field--input"
					class="wp-block-search__input wp-block-search__input"
					name="search"
					value="<?php echo esc_attr( $current_args['search'] ); ?>"
					placeholder="<?php echo esc_attr( __( 'Search by a term name', 'tainacan' ) ); ?>">
			<button 
					type="submit" 
					class="wp-block-search__button wp-element-button">
				<?php esc_html_e( 'Search', 'tainacan' ); ?>
			</button>
		</div>

		<?php
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is a GET form that preserves existing URL query parameters as hidden fields. Reading URL parameters for form preservation is a read-only operation and doesn't require nonce verification, similar to WordPress's own search and filter forms.
		foreach ($_GET as $key => $value) {
			if ($key !== 'search' && $key !== 'termspaged') {
				// Handle array values by converting to string
				if ( is_array( $value ) ) {
					$value = implode( ',', array_map( 'esc_attr', $value ) );
				}
				echo '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '"/>';
			}
		}
		?>
	</form>
	<?php

	$html = ob_get_contents();
	ob_end_clean();

	return apply_filters('tainacan_get_taxonomies_search', $html );
}

function tainacan_the_taxonomies_search($args = []) {
	/**
	 * Note to code reviewers: This line doesn't need to be escaped.
	 * The output is escaped by the tainacan_get_taxonomies_search function,
	 * which uses esc_attr() and esc_html_e() for all dynamic content.
	 * Filter implementers should ensure their output is properly escaped.
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo tainacan_get_taxonomies_search($args);
}

function tainacan_get_taxonomies_pagination($total_terms, $args = []) {

	$args = array_merge(array(
		'before_pagination' => '<p class="tainacan-taxonomies-pagination-links">',
		'after_pagination' => '</p>',
		'paginate_links_extra_args' => []
	), $args);
	
	$current_args = \Tainacan\Theme_Helper::get_instance()->get_taxonomies_query_args();

	if ( $total_terms <= $current_args['perpage'] )
		return '';
		
	$paginate_links_args = array_merge(array(
		'format' => '?termspaged=%#%',
		'total' => (int) ceil( $total_terms / $current_args['perpage'] ),
		'current' => $current_args['termspaged'],
		'add_args' => array(
			'order' => $current_args['order'],
			'orderby' => $current_args['orderby'],
			'perpage' => $current_args['perpage'],
			'search' => $current_args['search'],
			'termsparent' => $current_args['termsparent'],
		)
	), $args['paginate_links_extra_args']);

	$html = $args['before_pagination'] . paginate_links($paginate_links_args) . $args['after_pagination'];

	return apply_filters('tainacan_get_taxonomies_pagination', wp_kses_post( $html ) );
}

function tainacan_the_taxonomies_pagination($total_terms, $args = []) {
	/**
	 * Note to code reviewers: This line doesn't need to be escaped.
	 * The output is escaped by the tainacan_get_taxonomies_pagination function,
	 * which uses wp_kses_post() for all dynamic content.
	 */
	/* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */
	echo tainacan_get_taxonomies_pagination($total_terms, $args);
}