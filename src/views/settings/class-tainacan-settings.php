<?php

namespace Tainacan;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

class Settings extends Pages {
	use \Tainacan\Traits\Singleton_Instance;

	/**
	 * Default years range of the datepickers, relative to the year being displayed.
	 */
	const DATEPICKERS_YEAR_MIN_DEFAULT = -200;
	const DATEPICKERS_YEAR_MAX_DEFAULT = 50;

	protected function get_page_slug() : string {
        return 'tainacan_settings';
    }

	public function init() {
		parent::init();
		add_action( 'admin_init', array( &$this, 'settings_init' ) );
	}

	public function add_admin_menu() {
		
		if ( !$this->has_admin_ui_option('hideNavigationOtherMenu') )
			add_submenu_page(
				$this->tainacan_root_menu_slug,
				__('Other', 'tainacan'),
				'<span class="icon" aria-hidden="true">' . $this->get_svg_icon( 'viewminiature' ) . '</span><span class="menu-text">' .__( 'Other', 'tainacan' ) . '</span>',
				'read',
				$this->tainacan_other_links_slug,
				'#'
			);

		if ( !$this->has_admin_ui_option('hideNavigationSettingsButton') ) { 
			$tainacan_page_suffix = add_submenu_page(
				!$this->has_admin_ui_option('hideNavigationOtherMenu') ? $this->tainacan_other_links_slug : $this->tainacan_root_menu_slug,
				__('Settings', 'tainacan'),
				'<span class="icon" aria-hidden="true">' . $this->get_svg_icon( 'settings' ) . '</span><span class="menu-text">' .__( 'Settings', 'tainacan' ) . '</span>',
				'manage_options',
				$this->get_page_slug(),
				array( &$this, 'render_page' )
			);
			add_action( 'load-' . $tainacan_page_suffix, array( &$this, 'load_page' ) );
		}
	}

	function admin_enqueue_css() {
		global $TAINACAN_BASE_URL;
		wp_enqueue_style( 'tainacan-settings-page', $TAINACAN_BASE_URL . '/assets/css/tainacan-settings.css', [], TAINACAN_VERSION );
	}

	function admin_enqueue_js() {
		global $TAINACAN_BASE_URL, $wp_settings_sections;
		wp_enqueue_script(
			'tainacan-settings',
			$TAINACAN_BASE_URL . '/assets/js/tainacan_settings.js',
			array(),
			TAINACAN_VERSION,
			true
		);

		$section_ids = array();
		if ( isset( $wp_settings_sections['tainacan_settings'] ) ) {
			foreach ( $wp_settings_sections['tainacan_settings'] as $section ) {
				if ( ! empty( $section['title'] ) )
					$section_ids[] = $section['id'];
			}
		}

		wp_localize_script( 'tainacan-settings', 'tainacan_settings', array(
			'ids' => $section_ids,
		) );
	}

	/**
	 * Returns help tabs for the settings page.
	 *
	 * @return array
	 */
	protected function get_help_tabs() {
		return array(
			array(
				'id'      => 'tainacan_settings_overview_help_tab',
				'title'   => __( 'Settings', 'tainacan' ),
				'content' => '<p>' . __( 'This page changes Tainacan for the whole site: search, media, the public templates and submission forms. It is separate from the settings of one collection.', 'tainacan' ) . '</p>',
			),
			array(
				'id'      => 'tainacan_settings_constants_help_tab',
				'title'   => __( 'Locked settings', 'tainacan' ),
				'content' => '<p>' . __( 'Some settings can be locked by constants defined in the WordPress configuration. When this happens, the current value is shown here but can only be changed in the server configuration.', 'tainacan' ) . '</p>',
			),
		);
	}

	/**
	 * Returns help sidebar content for the settings page.
	 *
	 * @return string
	 */
	protected function get_help_sidebar() {
		return
			'<p><strong>' . __( 'For more information:', 'tainacan' ) . '</strong></p>' .
			'<p><a href="' . esc_url( __( 'https://tainacan.github.io/tainacan-wiki/#/settings-page', 'tainacan' ) ) . '" target="_blank" rel="noopener noreferrer">' . __( 'Tainacan settings', 'tainacan' ) . '</a></p>';
	}

	public function render_page_content() {
		require_once('page.php');
	}

	public function settings_init() {

		/**
		 * Search and Performance -----------------------------------------------------
		 */
		add_settings_section(
			'tainacan_settings_search_and_performance', // ID
			__( 'Search and performance', 'tainacan' ), // Title
			array( $this, 'search_and_performance_section_description' ), // Callback
			'tainacan_settings'               		    // Page
		);
		
		$this->create_tainacan_setting( array(
			'id' => 'search_results_per_page',
			'title' => __( 'Search results per page', 'tainacan' ),
			'section' => 'tainacan_settings_search_and_performance',
			'type' => 'number',
			'input_type' => 'number',
			'input_attrs' => 'min=12 required="required"',
			'input_disabled' => defined('TAINACAN_API_MAX_ITEMS_PER_PAGE'),
			// translators: %s: The default number of items to show in search results.
			'description' => sprintf( __( 'Number of items to show in search results. The default is %s and larger numbers should be avoided as it impacts in your server load time.', 'tainacan' ), ( defined('TAINACAN_API_MAX_ITEMS_PER_PAGE') ? max(TAINACAN_API_MAX_ITEMS_PER_PAGE, 12) : 96 ) ),
			'sanitize_callback' => 'absint',
			'default' => defined('TAINACAN_API_MAX_ITEMS_PER_PAGE') ? max(TAINACAN_API_MAX_ITEMS_PER_PAGE, 12) : 96,
			'forced_value' => defined('TAINACAN_API_MAX_ITEMS_PER_PAGE') ? max(TAINACAN_API_MAX_ITEMS_PER_PAGE, 12) : null
		) );

		$this->create_tainacan_setting( array(
			'id' => 'enable_default_search_engine',
			'section' => 'tainacan_settings_search_and_performance',
			'title' => __( 'Fields for textual search', 'tainacan' ),
			'label' => __( 'Enable the search on every metadata and document content.', 'tainacan' ),
			'description' => __( 'Check this option to enable Tainacan\'s textual search in every metadata and stored document content of the collection. If disabled, only title and description will be considered, which may improve the search perfomance.', 'tainacan' ),	
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'input_disabled' => defined('TAINACAN_DISABLE_DEFAULT_SEARCH_ENGINE'),
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => defined('TAINACAN_DISABLE_DEFAULT_SEARCH_ENGINE') ? !TAINACAN_DISABLE_DEFAULT_SEARCH_ENGINE : true,
			'forced_value' => defined('TAINACAN_DISABLE_DEFAULT_SEARCH_ENGINE') ? !TAINACAN_DISABLE_DEFAULT_SEARCH_ENGINE : null
		) );

		$this->create_tainacan_setting( array(
			'id' => 'enable_search_relevance',
			'section' => 'tainacan_settings_search_and_performance',
			'title' => __( 'Search result order', 'tainacan' ),
			'label' => __( 'Order textual search results by relevance', 'tainacan' ),
			'description' => __( 'When enabled, a textual search sorts by relevance: title and description matches come first, and other matches keep the creation date order. The visitor can still choose another sort. Disabling it skips that extra ordering.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'sanitize_callback' => 'rest_sanitize_boolean',
			'input_disabled' => defined( 'TAINACAN_DISABLE_SEARCH_RELEVANCE' ),
			'default' => defined( 'TAINACAN_DISABLE_SEARCH_RELEVANCE' ) ? ! TAINACAN_DISABLE_SEARCH_RELEVANCE : true,
			'forced_value' => defined( 'TAINACAN_DISABLE_SEARCH_RELEVANCE' ) ? ! TAINACAN_DISABLE_SEARCH_RELEVANCE : null
		) );

		$this->create_tainacan_setting( array(
			'id' => 'enable_search_as_you_type',
			'section' => 'tainacan_settings_search_and_performance',
			'title' => __( 'Search as you type', 'tainacan' ),
			'label' => __( 'Update textual search results while typing', 'tainacan' ),
			'description' => __( 'When enabled, list searches run while the visitor types instead of waiting for Enter or a click on the search icon. Queries shorter than two characters are not sent automatically; press Enter to search for a single character. When disabled, the previous Enter and icon behavior is kept.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => false,
		) );

		// A constant or a filter decides the mode in use; show that one and lock the select.
		$search_mode_forced = \Tainacan\Search_Engine::get_search_mode_forced_by_constant();
		$search_mode_in_use = \Tainacan\Search_Engine::get_default_search_mode();
		if ( '' === $search_mode_forced && $search_mode_in_use !== \Tainacan\Search_Engine::get_configured_search_mode() ) {
			$search_mode_forced = $search_mode_in_use;
		}
		if ( '' === $search_mode_forced ) {
			$search_mode_forced = null;
		}

		$this->create_tainacan_setting( array(
			'id' => 'search_match_mode',
			'section' => 'tainacan_settings_search_and_performance',
			'title' => __( 'Search matching mode', 'tainacan' ),
			'description' => __( 'How a multi-word text search matches items. All words requires every word, in any searched field. Any word matches at least one word. Exact phrase requires the words together, in that order. Visitors can still switch mode for a search, and quotes keep a group of words together.', 'tainacan' ),
			'type' => 'string',
			'input_type' => 'select',
			'input_inner_html' => '<option value="all">' . esc_html__( 'All words', 'tainacan' ) . '</option><option value="any">' . esc_html__( 'Any word', 'tainacan' ) . '</option><option value="phrase">' . esc_html__( 'Exact phrase', 'tainacan' ) . '</option>',
			'input_disabled' => null !== $search_mode_forced,
			'sanitize_callback' => array( $this, 'sanitize_search_match_mode' ),
			'default' => null !== $search_mode_forced ? $search_mode_forced : \Tainacan\Search_Engine::get_configured_search_mode(),
			'forced_value' => $search_mode_forced
		) );

		$this->create_tainacan_setting( array(
			'id' => 'enable_search_fallback_to_any',
			'section' => 'tainacan_settings_search_and_performance',
			'title' => __( 'Search fallback', 'tainacan' ),
			'label' => __( 'When an all-words search finds nothing, show items that match any of the words', 'tainacan' ),
			'description' => __( 'Applies only to searches with two or more words. The visitor keeps the all-words mode, and a notice explains that the listed items match some of the words. Turn this off to keep empty all-words results empty.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'sanitize_callback' => 'rest_sanitize_boolean',
			'input_disabled' => defined( 'TAINACAN_DISABLE_SEARCH_FALLBACK_TO_ANY' ),
			'default' => defined( 'TAINACAN_DISABLE_SEARCH_FALLBACK_TO_ANY' ) ? ! TAINACAN_DISABLE_SEARCH_FALLBACK_TO_ANY : true,
			'forced_value' => defined( 'TAINACAN_DISABLE_SEARCH_FALLBACK_TO_ANY' ) ? ! TAINACAN_DISABLE_SEARCH_FALLBACK_TO_ANY : null
		) );

		$this->create_tainacan_setting( array(
			'id' => 'facets_enable_filter_items',
			'section' => 'tainacan_settings_search_and_performance',
			'title' => __( 'Filters dynamic values', 'tainacan' ),
			'label' => __( 'Narrows down filters options based on current search', 'tainacan' ),
			'description' => __( 'Check this option to have filter values being reloaded every time a new filter is applied for displaying only options that will result in some item count. If disabled, this can increase the search results speed well.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'input_disabled' => defined('TAINACAN_FACETS_DISABLE_FILTER_ITEMS'),
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => defined('TAINACAN_FACETS_DISABLE_FILTER_ITEMS') ? !TAINACAN_FACETS_DISABLE_FILTER_ITEMS : true,
			'forced_value' => defined('TAINACAN_FACETS_DISABLE_FILTER_ITEMS') ? !TAINACAN_FACETS_DISABLE_FILTER_ITEMS : null
		) );

		$this->create_tainacan_setting( array(
			'id' => 'facets_enable_count_items',
			'section' => 'tainacan_settings_search_and_performance',
			'title' => __( 'Facets count', 'tainacan' ),
			'label' => __( 'Calculate total items for each filter option', 'tainacan' ),
			'description' => __( 'Check this option to enable the numbers that appear alongside filter values. If disabled, this can increase the search results speed, as facets count are heavy to proccess.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'input_disabled' => defined('TAINACAN_FACETS_DISABLE_COUNT_ITEMS'),
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => defined('TAINACAN_FACETS_DISABLE_COUNT_ITEMS') ? !TAINACAN_FACETS_DISABLE_COUNT_ITEMS : true,
			'forced_value' => defined('TAINACAN_FACETS_DISABLE_COUNT_ITEMS') ? !TAINACAN_FACETS_DISABLE_COUNT_ITEMS : null
		) );

		$this->create_tainacan_setting( array(
			'id' => 'index_pdf_content',
			'section' => 'tainacan_settings_search_and_performance',
			'title' => __( 'PDF content extraction', 'tainacan' ),
			'label' => __( 'Automatically extract textual content from PDF files on upload', 'tainacan' ),
			'description' => __( 'Enable this option to extract and store PDF text when an item document is saved. This increases server load on upload.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'input_disabled' => defined('TAINACAN_INDEX_PDF_CONTENT'),
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => defined('TAINACAN_INDEX_PDF_CONTENT') ? TAINACAN_INDEX_PDF_CONTENT : false,
			'forced_value' => defined('TAINACAN_INDEX_PDF_CONTENT') ? TAINACAN_INDEX_PDF_CONTENT : null
		) );

		$this->create_tainacan_setting( array(
			'id' => 'document_content_index_max_characters',
			'section' => 'tainacan_settings_search_and_performance',
			'title' => __( 'Extracted content character limit', 'tainacan' ),
			'description' => sprintf(
				/* translators: 1: default character limit, 2: maximum allowed character limit */
				__( 'Maximum number of characters stored from extracted or edited document content for search.', 'tainacan' ),
				number_format_i18n( \Tainacan\Media::DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS_DEFAULT ),
				number_format_i18n( \Tainacan\Media::DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS_LIMIT )
			),
			'type' => 'integer',
			'input_type' => 'number',
			'input_attrs' => 'min=1000 max=' . \Tainacan\Media::DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS_LIMIT . ' step=1000 required="required"',
			'input_disabled' => defined( 'TAINACAN_DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS' ),
			'sanitize_callback' => array( $this, 'sanitize_document_content_index_max_characters' ),
			'default' => \Tainacan\Media::DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS_DEFAULT,
			'forced_value' => defined( 'TAINACAN_DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS' )
				? min(
					max( 1, (int) TAINACAN_DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS ),
					\Tainacan\Media::DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS_LIMIT
				)
				: null
		) );

		$this->create_tainacan_setting( array(
			'id' => 'enable_video_preload_none',
			'section' => 'tainacan_settings_search_and_performance',
			'title' => __( 'Video preload', 'tainacan' ),
			'label' => __( 'Prevent videos from preloading', 'tainacan' ),
			'description' => __( 'When enabled, Tainacan videos use the preload="none" attribute and load only after the visitor starts playback. Disable this option to let the browser use its default video preload behavior.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => false
		) );

		/**
		 * Input fields -----------------------------------------------------
		 */
		add_settings_section(
			'tainacan_settings_input_fields',
			__( 'Input fields', 'tainacan' ),
			array( $this, 'input_fields_section_description' ),
			'tainacan_settings'
		);

		$this->create_tainacan_setting( array(
			'id' => 'allow_rich_text_editor',
			'section' => 'tainacan_settings_input_fields',
			'title' => __( 'Formatted text', 'tainacan' ),
			'label' => __( 'Allow formatted text in text inputs', 'tainacan' ),
			'description' => __( 'Allows formatted text in supported Tainacan text inputs. You can then enable it individually for Textarea and Core Description metadata. HTML saved in these fields is included in textual search, so markup can split phrases and change which results match.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'input_disabled' => defined( 'TAINACAN_ALLOW_RICH_TEXT_EDITOR' ),
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => defined( 'TAINACAN_ALLOW_RICH_TEXT_EDITOR' ) ? TAINACAN_ALLOW_RICH_TEXT_EDITOR : false,
			'forced_value' => defined( 'TAINACAN_ALLOW_RICH_TEXT_EDITOR' ) ? TAINACAN_ALLOW_RICH_TEXT_EDITOR : null
		) );

		$this->create_tainacan_setting( array(
			'id' => 'datepickers_year_min',
			'section' => 'tainacan_settings_input_fields',
			'title' => __( 'Datepicker years before', 'tainacan' ),
			// translators: %s: The default number of years.
			'description' => sprintf( __( 'Sets how far back the datepicker year selector goes, counting from the year being displayed. Enter zero or a negative number (e.g. -500 lets you pick up to 500 years back). The default is %s. For historical collections, use a larger negative number.', 'tainacan' ), self::DATEPICKERS_YEAR_MIN_DEFAULT ),
			'type' => 'integer',
			'input_type' => 'number',
			'input_attrs' => 'max=0 step=1 required',
			'sanitize_callback' => array( $this, 'sanitize_datepickers_year_min' ),
			'default' => self::DATEPICKERS_YEAR_MIN_DEFAULT,
		) );

		$this->create_tainacan_setting( array(
			'id' => 'datepickers_year_max',
			'section' => 'tainacan_settings_input_fields',
			'title' => __( 'Datepicker years after', 'tainacan' ),
			// translators: %s: The default number of years.
			'description' => sprintf( __( 'Sets how far forward the datepicker year selector goes, counting from the year being displayed. Enter zero or a positive number (e.g. 50 lets you pick up to 50 years ahead). The default is %s.', 'tainacan' ), self::DATEPICKERS_YEAR_MAX_DEFAULT ),
			'type' => 'integer',
			'input_type' => 'number',
			'input_attrs' => 'min=0 step=1 required',
			'sanitize_callback' => array( $this, 'sanitize_datepickers_year_max' ),
			'default' => self::DATEPICKERS_YEAR_MAX_DEFAULT,
		) );

		/**
		 * Theme default templates -----------------------------------------------------
		 */
		add_settings_section(
			'tainacan_settings_theme_templates', // ID
			__( 'Theme default templates', 'tainacan' ), // Title
			array( $this, 'theme_templates_section_description' ), // Callback
			'tainacan_settings'               		    // Page
		);
		
		$this->create_tainacan_setting( array(
			'id' => 'override_item_single_template',
			'section' => 'tainacan_settings_theme_templates',
			'title' => __( 'Item page', 'tainacan' ),
			'label' => __( 'Replace WordPress post-like template with basic item information', 'tainacan' ),
			'description' => __( 'Enable this option to override the WordPress default post-like template and insert some basic item information at it, such as the item document within the media gallery, the custom metadata and the attachments.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'input_disabled' => defined( 'TAINACAN_DISABLE_ITEM_THE_CONTENT_FILTER' ),
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => defined( 'TAINACAN_DISABLE_ITEM_THE_CONTENT_FILTER' ) ? !TAINACAN_DISABLE_ITEM_THE_CONTENT_FILTER : true,
			'forced_value' => defined( 'TAINACAN_DISABLE_ITEM_THE_CONTENT_FILTER' ) ? !TAINACAN_DISABLE_ITEM_THE_CONTENT_FILTER : null
		) );

		$this->create_tainacan_setting( array(
			'id' => 'override_collection_items_archive_template',
			'section' => 'tainacan_settings_theme_templates',
			'title' => __( 'Collection items page', 'tainacan' ),
			'label' => __( 'Replace WordPress blog-like template with a faceted search', 'tainacan' ),
			'description' => __( 'Enable this option to override the WordPress default blog-list-like template and display the faceted search in the collection items page, incluiding filters and custom view modes.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'input_disabled' => defined( 'TAINACAN_ENABLE_COLLECTION_THE_CONTENT_FILTER' ),
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => defined( 'TAINACAN_ENABLE_COLLECTION_THE_CONTENT_FILTER' ) ? TAINACAN_ENABLE_COLLECTION_THE_CONTENT_FILTER : false,
			'forced_value' => defined( 'TAINACAN_ENABLE_COLLECTION_THE_CONTENT_FILTER' ) ? TAINACAN_ENABLE_COLLECTION_THE_CONTENT_FILTER : null
		) );

		$this->create_tainacan_setting( array(
			'id' => 'override_taxonomy_term_items_archive_template',
			'section' => 'tainacan_settings_theme_templates',
			'title' => __( 'Taxonomy term items page', 'tainacan' ),
			'label' => __( 'Replace WordPress blog-like template with a faceted search', 'tainacan' ),
			'description' => __( 'Enable this option to override the WordPress default blog-list-like template and display the faceted search in the taxonomy term items page, incluiding filters and custom view modes.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'input_disabled' => defined( 'TAINACAN_ENABLE_TAXONOMY_TERM_THE_CONTENT_FILTER' ),
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => defined( 'TAINACAN_ENABLE_TAXONOMY_TERM_THE_CONTENT_FILTER' ) ? TAINACAN_ENABLE_TAXONOMY_TERM_THE_CONTENT_FILTER : false,
			'forced_value' => defined( 'TAINACAN_ENABLE_TAXONOMY_TERM_THE_CONTENT_FILTER' ) ? TAINACAN_ENABLE_TAXONOMY_TERM_THE_CONTENT_FILTER : null
		) );

		$this->create_tainacan_setting( array(
			'id' => 'override_repository_items_archive_template',
			'section' => 'tainacan_settings_theme_templates',
			'title' => __( 'Repository items page', 'tainacan' ),
			'label' => __( 'Replace WordPress blog-like template with a faceted search', 'tainacan' ),
			'description' => __( 'Enable this option to override the WordPress default blog-list-like template and display the faceted search in the repository items page, incluiding filters and custom view modes.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'input_disabled' => defined( 'TAINACAN_ENABLE_REPOSITORY_THE_CONTENT_FILTER' ),
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => defined( 'TAINACAN_ENABLE_REPOSITORY_THE_CONTENT_FILTER' ) ? TAINACAN_ENABLE_REPOSITORY_THE_CONTENT_FILTER : false,
			'forced_value' => defined( 'TAINACAN_ENABLE_REPOSITORY_THE_CONTENT_FILTER' ) ? TAINACAN_ENABLE_REPOSITORY_THE_CONTENT_FILTER : null
		) );

		$this->create_tainacan_setting( array(
			'id' => 'override_taxonomy_single_template',
			'section' => 'tainacan_settings_theme_templates',
			'title' => __( 'Taxonomy terms page', 'tainacan' ),
			'label' => __( 'Replace WordPress post-like template with a basic terms list', 'tainacan' ),
			'description' => __( 'Enable this option to override the WordPress default post-like template and display taxonomy terms list with links to child terms and its items, besides having basic sorting an search options.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'input_disabled' => defined( 'TAINACAN_DISABLE_TAXONOMY_THE_CONTENT_FILTER' ),
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => defined( 'TAINACAN_DISABLE_TAXONOMY_THE_CONTENT_FILTER' ) ? !TAINACAN_DISABLE_TAXONOMY_THE_CONTENT_FILTER : true,
			'forced_value' => defined( 'TAINACAN_DISABLE_TAXONOMY_THE_CONTENT_FILTER' ) ? !TAINACAN_DISABLE_TAXONOMY_THE_CONTENT_FILTER : null
		) );

		/**
		 * Items list default options -----------------------------------------------------
		 */
		add_settings_section(
			'tainacan_settings_items_list_defaults', // ID
			__( 'Default theme items list options', 'tainacan' ), // Title
			array( $this, 'items_list_defaults_section_description' ), // Callback
			'tainacan_settings'               		    // Page
		);

		$view_modes = tainacan_get_the_view_modes();
		$enabled_view_modes = isset($view_modes['enabled_view_modes']) ? $view_modes['enabled_view_modes'] : [];
		$registered_view_modes = isset($view_modes['registered_view_modes']) ? $view_modes['registered_view_modes'] : [];

		if ( count($enabled_view_modes) > 1 ) {

			$enabled_view_modes_options = '';

			foreach( $enabled_view_modes as $view_mode_key ) {
				if ( isset($registered_view_modes[$view_mode_key]) &&  !$registered_view_modes[$view_mode_key]['full_screen'] )
					$enabled_view_modes_options .= '<option value="' . esc_attr( $view_mode_key ) . '">' . esc_html( $registered_view_modes[$view_mode_key]['label'] ) . '</option>';
			}

			$this->create_tainacan_setting( array(
				'id' => 'default_view_mode',
				'section' => 'tainacan_settings_items_list_defaults',
				'title' => __( 'View mode', 'tainacan' ),
				'type' => 'string',
				'input_type' => 'select',
				'input_inner_html' => $enabled_view_modes_options,
				'sanitize_callback' => 'sanitize_text_field',
				'default' => isset($view_modes['default_view_mode']) ? $view_modes['default_view_mode'] : 'masonry'
			) );
		}

		$registered_view_modes_labels = [];
		foreach( $registered_view_modes as $view_mode_key => $view_mode ) {
			$registered_view_modes_labels[$view_mode_key] = $registered_view_modes[$view_mode_key]['label'];
		}
		
		$this->create_tainacan_setting( array(
			'id' => 'enabled_view_modes',
			'section' => 'tainacan_settings_items_list_defaults',
			'title' => __( 'Enabled view modes', 'tainacan' ),
			'label' => $registered_view_modes_labels,
			'type' => 'array',
			'input_type' => 'checkbox',
			'sanitize_callback' => function( $input ) {
				return is_array( $input ) ? array_map( 'sanitize_text_field', $input ) : [];
			},
			'default' => $enabled_view_modes
		) );

		$orderby_options = array(
			'title' => __( 'Title', 'tainacan' ),
			'date' => __( 'Creation date', 'tainacan' ),
			'modified' => __( 'Modification date', 'tainacan' ),
		);
		$orderby_options_html = '';
		foreach( $orderby_options as $key => $label ) {
			$orderby_options_html .= '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
		}
		$this->create_tainacan_setting( array(
			'id' => 'default_orderby',
			'section' => 'tainacan_settings_items_list_defaults',
			'title' => __( 'Order by', 'tainacan' ),
			'type' => 'string',
			'input_type' => 'select',
			'input_inner_html' => $orderby_options_html,
			'sanitize_callback' => 'sanitize_text_field',
			'default' => isset($view_modes['default_orderby']) ? $view_modes['default_orderby'] : 'date'
		) );

		$order_options = array(
			/* translators: The sorting/order option 'asc'. A noun, not a verb */
			'ASC' => __( 'Ascending', 'tainacan' ),
			/* translators: The sorting/order option 'desc'. A noun, not a verb */
			'DESC' => __( 'Descending', 'tainacan' ),
		);
		$order_options_html = '';
		foreach( $order_options as $key => $label ) {
			$order_options_html .= '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
		}
		$this->create_tainacan_setting( array(
			'id' => 'default_order',
			'section' => 'tainacan_settings_items_list_defaults',
			'title' => __( 'Order', 'tainacan' ),
			'type' => 'string',
			'input_type' => 'select',
			'input_inner_html' => $order_options_html,
			'sanitize_callback' => 'sanitize_text_field',
			'default' => isset($view_modes['default_order']) ? $view_modes['default_order'] : 'DESC'
		) );

		$this->create_tainacan_setting( array(
			'id' => 'enable_item_link_query_params',
			'section' => 'tainacan_settings_items_list_defaults',
			'title' => __( 'Item link query parameters', 'tainacan' ),
			'label' => __( 'Include query parameters in item links from faceted search', 'tainacan' ),
			'description' => __( 'Enable this option to pass query parameters (filters, sorting, pagination) in item links. This allows navigation between items while preserving the search context. If disabled, item links will be cleaner but next/previous navigation won\'t.know about any filtering and will be sorted by the creation date.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => true
		) );

		/**
		 * Repository and term item lists ---------------------------------------
		 */
		add_settings_section(
			'tainacan_settings_repository_items_list',
			__( 'Repository and term item lists', 'tainacan' ),
			array( $this, 'repository_items_list_section_description' ),
			'tainacan_settings'
		);

		$core_metadata_advanced_search_disabled = defined( 'TAINACAN_DISABLE_CORE_METADATA_ON_ADVANCED_SEARCH' ) && true === TAINACAN_DISABLE_CORE_METADATA_ON_ADVANCED_SEARCH;

		$display_options_html = '<option value="yes">' . esc_html__( 'By default', 'tainacan' ) . '</option>'
			. '<option value="no">' . esc_html__( 'Optional', 'tainacan' ) . '</option>'
			. '<option value="never">' . esc_html__( 'Never', 'tainacan' ) . '</option>';

		$advanced_search_options_html = '<option value="default">' . esc_html__( 'By default', 'tainacan' ) . '</option>'
			. '<option value="yes">' . esc_html__( 'Optional', 'tainacan' ) . '</option>'
			. '<option value="no">' . esc_html__( 'Never', 'tainacan' ) . '</option>';

		$this->create_tainacan_setting( array(
			'id' => 'repository_core_title_display',
			'section' => 'tainacan_settings_repository_items_list',
			'title' => __( 'Core title display', 'tainacan' ),
			'description' => __( 'Display by default on listing, or do not display, or never display. Does not change the core title setting of each collection.', 'tainacan' ),
			'type' => 'string',
			'input_type' => 'select',
			'input_inner_html' => $display_options_html,
			'sanitize_callback' => array( $this, 'sanitize_repository_core_display' ),
			'default' => 'yes',
		) );

		$this->create_tainacan_setting( array(
			'id' => 'repository_core_title_allow_advanced_search',
			'section' => 'tainacan_settings_repository_items_list',
			'title' => __( 'Core title on advanced search', 'tainacan' ),
			'description' => __( 'Offer this field by default on advanced search, offer it but not by default, or never offer it. Does not change the core title setting of each collection.', 'tainacan' ),
			'type' => 'string',
			'input_type' => 'select',
			'input_inner_html' => $advanced_search_options_html,
			'input_disabled' => $core_metadata_advanced_search_disabled,
			'sanitize_callback' => array( $this, 'sanitize_repository_core_advanced_search' ),
			'default' => 'yes',
			'forced_value' => $core_metadata_advanced_search_disabled ? 'no' : null,
		) );

		$this->create_tainacan_setting( array(
			'id' => 'repository_core_description_display',
			'section' => 'tainacan_settings_repository_items_list',
			'title' => __( 'Core description display', 'tainacan' ),
			'description' => __( 'Display by default on listing, or do not display, or never display. Does not change the core description setting of each collection.', 'tainacan' ),
			'type' => 'string',
			'input_type' => 'select',
			'input_inner_html' => $display_options_html,
			'sanitize_callback' => array( $this, 'sanitize_repository_core_display' ),
			'default' => 'yes',
		) );

		$this->create_tainacan_setting( array(
			'id' => 'repository_core_description_allow_advanced_search',
			'section' => 'tainacan_settings_repository_items_list',
			'title' => __( 'Core description on advanced search', 'tainacan' ),
			'description' => __( 'Offer this field by default on advanced search, offer it but not by default, or never offer it. Does not change the core description setting of each collection.', 'tainacan' ),
			'type' => 'string',
			'input_type' => 'select',
			'input_inner_html' => $advanced_search_options_html,
			'input_disabled' => $core_metadata_advanced_search_disabled,
			'sanitize_callback' => array( $this, 'sanitize_repository_core_advanced_search' ),
			'default' => 'yes',
			'forced_value' => $core_metadata_advanced_search_disabled ? 'no' : null,
		) );

		$this->create_tainacan_setting( array(
			'id' => 'repository_hide_items_thumbnail',
			'section' => 'tainacan_settings_repository_items_list',
			'title' => __( 'Hide items thumbnail on lists', 'tainacan' ),
			'label' => __( 'Never display the item thumbnail on the repository items list and on taxonomy term items lists', 'tainacan' ),
			'description' => __( 'Enable this option to never display the item thumbnail on those lists, and to hide view modes that require a thumbnail. Does not change the thumbnail setting of each collection.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => false,
		) );

		/**
		 * Gutenberg blocks -----------------------------------------------------
		 */
		add_settings_section(
			'tainacan_settings_gutenberg_blocks',
			__( 'Gutenberg blocks', 'tainacan' ),
			array( $this, 'gutenberg_blocks_section_description' ),
			'tainacan_settings'
		);

		$gutenberg_blocks = \Tainacan\Gutenberg_Blocks::get_instance();
		$this->create_tainacan_setting( array(
			'id' => 'enabled_blocks',
			'section' => 'tainacan_settings_gutenberg_blocks',
			'title' => __( 'Enabled Tainacan blocks', 'tainacan' ),
			'label' => $gutenberg_blocks->get_block_labels(),
			'type' => 'array',
			'input_type' => 'checkbox',
			'default' => array_keys( $gutenberg_blocks->get_blocks() ),
			'sanitize_callback' => array( $this, 'sanitize_enabled_blocks' ),
		) );

		$this->create_tainacan_setting( array(
			'id' => 'enabled_variation_items',
			'section' => 'tainacan_settings_gutenberg_blocks',
			'title' => __( 'Query loop variations for collection items', 'tainacan' ),
			'label' => __( 'Show the Query loop block variations for each Tainacan collection items', 'tainacan' ),
			'description' => __( 'These variations will display a list of Tainacan items from each collection using the WordPress Core Query loop.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => true,
		) );

		$this->create_tainacan_setting( array(
			'id' => 'enabled_variation_collections',
			'section' => 'tainacan_settings_gutenberg_blocks',
			'title' => __( 'Query loop variation for collections', 'tainacan' ),
			'label' => __( 'Show the Query loop block variation for Tainacan collections', 'tainacan' ),
			'description' => __( 'This variation will display a list of Tainacan collections using the WordPress Core Query loop.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => true,
		) );

		$this->create_tainacan_setting( array(
			'id' => 'enabled_variation_taxonomies',
			'section' => 'tainacan_settings_gutenberg_blocks',
			'title' => __( 'Query loop variation for taxonomies', 'tainacan' ),
			'label' => __( 'Show the Query loop block variation for Tainacan taxonomies', 'tainacan' ),
			'description' => __( 'This variation will display a list of Tainacan taxonomies using the WordPress Core Query loop.', 'tainacan' ),
			'type' => 'boolean',
			'input_type' => 'checkbox',
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default' => true,
		) );

		/**
		 * Google reCAPTCHA -----------------------------------------------------
		 */
		add_settings_section(
			'tainacan_item_submission_recaptcha_id', 					// ID
			__( 'Item Submission Forms with reCAPTCHA', 'tainacan'), 	// Title
			array( $this, 'print_section_info' ),    					// Callback
			'tainacan_settings'               		 					// Page
		);

		add_settings_field(
			'tnc_option_recaptch_site_key',                  // ID
			__( 'Google reCAPTCHA Site Key', 'tainacan' ),   // Title
			array( $this, 'tnc_option_recaptch_site_key' ),  // Callback
			'tainacan_settings',                     		 // Page
			'tainacan_item_submission_recaptcha_id',         // Section
			array( 'label_for' => 'tnc_option_recaptch_site_key' ) 
		);
		register_setting(
			'tainacan_settings',
			'tnc_option_recaptch_site_key',
			'sanitize_text_field'
		);

		add_settings_field(
			'tnc_option_recaptch_secret_key',                  // ID
			__( 'Google reCAPTCHA Secret Key', 'tainacan' ),   // Title
			array( $this, 'tnc_option_recaptch_secret_key' ),  // Callback
			'tainacan_settings',                       		   // Page
			'tainacan_item_submission_recaptcha_id',           // Section,
			array( 'label_for' => 'tnc_option_recaptch_secret_key' ) 
		);
		register_setting(
			'tainacan_settings',
			'tnc_option_recaptch_secret_key',
			'sanitize_text_field'
		);

	}

	/**
	 * Creates a Tainacan setting.
	 *
	 * This function registers a new setting field and its associated options in the Tainacan settings page.
	 * It acts as a wrapper for WordPress functions add_settings_field and register_setting.
	 *
	 * @param array $args {
	 *     An array of arguments for creating the setting.
	 *
	 *     @type string   $id                The ID or 'slug' of the setting. Will be concatenated with 'tainacan_option_'.
	 *     @type string   $title             The title of the setting, that will appear on the left side of the form.
	 *     @type callable $callback          The callback function for rendering the setting field. Default is 'default_field_callback'.
	 *     @type string   $page              The settings page where the field will be displayed. Default is 'tainacan_settings'.
	 *     @type string   $section           The section of the settings page where the field will be displayed.
	 *     @type string   $class             The CSS class for the setting field. Will be added to the <tr> tag tha contains the field.
	 *     @type string   $type              The type of the setting. Valid values are 'string', 'boolean', 'integer', 'number', 'array', and 'object'. Default is 'string'.
	 *     @type string   $input_type        The input type for the setting field. Valid values are 'text', 'checkbox', 'radio', 'select', 'textarea', 'email', 'url', 'number', 'password', 'hidden', 'color', 'date', 'datetime-local', 'month', 'range', 'search', 'tel', 'time', 'week'. Default is 'text'.
	 *     @type string   $input_attrs       Additional attributes for the input field markup. May be used for passsing, for example, min and max values.
	 *     @type bool     $input_disabled    Whether the input field is disabled. Default is false.
	 *     @type string   $input_inner_html  Inner HTML content for the input field. May be used for setting select <option> elements.
	 *     @type string   $description       Description of the setting, used for help.
	 *     @type callable $sanitize_callback The callback function for sanitizing the setting value. Default is 'sanitize_text_field'.
	 *     @type mixed    $default           The default value of the setting. Will be passed to get_option() if the setting is not set.
	 *     @type string   $label             The label for the setting field.
	 *     @type mixed    $forced_value      A value that overrides the setting value.
	 * }
	 */
	public function create_tainacan_setting( $args ) {
		$defaults = array(
			'id' => '',
			'title' => '',
			'callback' => array( $this, 'default_field_callback' ),
			'page' => 'tainacan_settings',
			'section' => '',
			'class' => '',
			'type' => 'string',
			'input_type' => 'text',
			'input_attrs' => '',
			'input_disabled' => false,
			'input_inner_html' => '',
			'description' => '',
			'sanitize_callback' => 'sanitize_text_field',
			'default' => '',
			'label' => '',
			'forced_value' => null
		);

		$args = wp_parse_args( $args, $defaults );

		add_settings_field(
			'tainacan_option_' . $args['id'],
			$args['title'],
			array( $this, 'tainacan_settings_field_callback' ),
			$args['page'],
			$args['section'],
			array(
				'label_for' => isset($args['label']) && ( !empty($args['label']) || is_array($args['label']) ) ? null : 'tainacan_option_' . $args['id'],
				'label' => $args['label'],
				'class' => $args['class'],
				'callback' => $args['callback'],
				'id' => 'tainacan_option_' . $args['id'],
				'input_type' => $args['input_type'],
				'input_attrs' => $args['input_attrs'],
				'input_disabled' => $args['input_disabled'],
				'input_inner_html' => $args['input_inner_html'],
				'description' => $args['description'],
				'default' => $args['default'],
				'forced_value' => $args['forced_value'],
			) 
		);

		register_setting(
			'tainacan_settings',
			'tainacan_option_' . $args['id'],
			array(
				'type' => $args['type'],
				'label' => is_array($args['label']) ? implode(', ', $args['label']) : $args['label'],
				'description' => $args['description'],
				'sanitize_callback' => $args['sanitize_callback'],
				'show_in_rest' => $args['type'] !== 'array', // Array settings need a complicated schema, so they are not shown in the REST API.
				'default' => $args['default']
			)
		);
	}

	/**
	 * Callback wrapper to allow receiving args in the callback function.
	 */
	public function tainacan_settings_field_callback( $args ) {
		if ( is_callable( $args['callback'] ) ) {
			call_user_func( $args['callback'], $args );
		}
	}

	/**
	 * Generic field callback to be used in the create_tainacan_setting function.
	 * Renders a basic input field with a description.
	 */
	public function default_field_callback( $args ) {

		$option_name = $args['id'];
		$description = isset( $args['description'] ) ? $args['description'] : '';
		$default = isset( $args['default'] ) ? $args['default'] : '';
		$value = ( isset($args['forced_value']) && $args['forced_value'] !== null ) ? $args['forced_value'] : get_option( $option_name, $default );
		$input_type = $args['input_type'] ? $args['input_type'] : 'text';
		$label = $args['label'] ? $args['label'] : '';
		$disabled = isset( $args['input_disabled'] ) && $args['input_disabled'] ? 'disabled' : '';

		if ( $label && !is_array($label) ) : ?>
			<label for="<?php echo esc_attr( $option_name ); ?>">
		<?php endif; ?>

		<?php if ( $args['input_type'] === 'select' ) : ?>
		<select 
			id="<?php echo esc_attr( $option_name ); ?>" 
			name="<?php echo esc_attr( $option_name ); ?>"
			<?php echo ! empty( $args['input_attrs'] ) ? ' ' . esc_attr( $args['input_attrs'] ) . ' ' : ''; ?>
			<?php echo esc_attr( $disabled ); ?>>
			<?php
			// Add 'selected' attribute to the option matching the current value
			$options_html = str_replace( 'value="' . esc_attr( $value ) . '"', 'value="' . esc_attr( $value ) . '" selected', $args['input_inner_html'] );
			// Sanitize HTML output - allow option and optgroup tags with their common attributes
			$allowed_html = array(
				'option' => array(
					'value' => true,
					'selected' => true,
					'disabled' => true,
					'class' => true,
					'id' => true,
				),
				'optgroup' => array(
					'label' => true,
					'disabled' => true,
					'class' => true,
					'id' => true,
				),
			);
			echo wp_kses( $options_html, $allowed_html );
			?>
		</select>
		<?php elseif ( $args['input_type'] === 'checkbox' && is_array($args['label']) ) : ?>
			<div class="multiple-options">
			<?php
			foreach ( $label as $key => $option_label ) {
				$is_checked = is_array($value) && in_array( $key, $value );
				echo '<label>';
				echo '<input type="checkbox" name="' . esc_attr( $option_name ) . '[]" value="' . esc_attr( $key ) . '"';
				checked( $is_checked, true );
				echo ' />' . esc_html($option_label);
				echo '</label><br>';
			}
			?>
			<div>
		<?php else : ?>
			<input 
				id="<?php echo esc_attr( $option_name ); ?>" 
				name="<?php echo esc_attr( $option_name ); ?>"
				type="<?php echo esc_attr( $input_type ); ?>" 
				value="<?php echo esc_attr( $input_type === 'checkbox' ? '1' : $value ); ?>"
				<?php $input_type === 'checkbox' ? checked( $value, '1' ) : ''; ?>
				<?php echo ! empty( $args['input_attrs'] ) ? ' ' . esc_attr( $args['input_attrs'] ) . ' ' : ''; ?>
				<?php echo esc_attr( $disabled ); ?> />
		<?php endif; ?>

		<?php if ( $label && !is_array($label) ) : ?>
				<?php echo esc_html( $label ); ?>
			</label>
		<?php endif;

		if ( ! empty( $description ) ) : ?>
			<p class="description"><?php echo wp_kses_post( $description ); ?></p>
		<?php endif;
	}	


	/**
	 * Sanitizes the search matching mode setting.
	 *
	 * @param mixed $value Raw setting value.
	 * @return string
	 */
	public function sanitize_search_match_mode( $value ) {
		$mode = \Tainacan\Search_Engine::sanitize_search_mode( is_string( $value ) ? $value : '' );
		return '' !== $mode ? $mode : \Tainacan\Search_Engine::SEARCH_MODE_ALL;
	}

	/**
	 * Sanitizes the document content index maximum character length setting.
	 *
	 * @param mixed $value Raw setting value.
	 *
	 * @return int
	 */
	public function sanitize_document_content_index_max_characters( $value ) {
		$value = absint( $value );

		if ( $value <= 0 ) {
			return \Tainacan\Media::DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS_DEFAULT;
		}

		return min( $value, \Tainacan\Media::DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS_LIMIT );
	}

	/**
	 * Sanitizes the datepickers minimum year setting, which can not be positive.
	 *
	 * @param mixed $value Raw setting value.
	 *
	 * @return int
	 */
	public function sanitize_datepickers_year_min( $value ) {
		if ( ! is_numeric( $value ) ) {
			return self::DATEPICKERS_YEAR_MIN_DEFAULT;
		}

		return min( 0, intval( $value ) );
	}

	/**
	 * Sanitizes the datepickers maximum year setting, which can not be negative.
	 *
	 * @param mixed $value Raw setting value.
	 *
	 * @return int
	 */
	public function sanitize_datepickers_year_max( $value ) {
		if ( ! is_numeric( $value ) ) {
			return self::DATEPICKERS_YEAR_MAX_DEFAULT;
		}

		return max( 0, intval( $value ) );
	}

	public function search_and_performance_section_description() {
	?>
		<p class="settings-section-description">
			<?php esc_html_e('Options that may impact on your servers response. Some may be disabled by your server settings. Use with caution!', 'tainacan');?>
		</p>
	<?php
	}

	public function input_fields_section_description() {
	?>
		<p class="settings-section-description">
			<?php esc_html_e( 'Options for input fields in Tainacan, including formatted text and the year range offered by datepickers in date metadata and filters.', 'tainacan' ); ?>
		</p>
	<?php
	}

	public function theme_templates_section_description() {
	?>
		<p class="settings-section-description">
			<?php esc_html_e('Options related to theme compatibility. If your theme does not implements its own versions of Tainacan templates you can enable some options that will override WordPress default templates. Extra customization might required at least some knowledge of CSS.', 'tainacan');?>
		</p>
	<?php
	}

	public function items_list_defaults_section_description() {
	?>
		<p class="settings-section-description">
			<?php esc_html_e('Options that will be used as default for items list in the collection and repository public pages. They won\'t have effect on the admin items list. They might be overridden by collection settings or theme options.', 'tainacan');?>
		</p>
	<?php
	}

	public function repository_items_list_section_description() {
	?>
		<p class="settings-section-description">
			<?php esc_html_e( 'Core title, core description, and item thumbnails on the repository items list and on taxonomy term items lists, for both public and admin pages. Each collection keeps its own definitions and it is not affected by these settings.', 'tainacan' ); ?>
		</p>
	<?php
	}

	/**
	 * @param mixed $value Raw setting value.
	 * @return string
	 */
	public function sanitize_repository_core_display( $value ) {
		$value = sanitize_text_field( $value );

		return in_array( $value, array( 'yes', 'no', 'never' ), true ) ? $value : 'yes';
	}

	/**
	 * @param mixed $value Raw setting value.
	 * @return string
	 */
	public function sanitize_repository_core_advanced_search( $value ) {
		$value = sanitize_text_field( $value );

		return in_array( $value, array( 'default', 'yes', 'no' ), true ) ? $value : 'yes';
	}

	public function gutenberg_blocks_section_description() {
	?>
		<p class="settings-section-description">
			<?php esc_html_e( 'Disabling blocks or Query loop variations can make the block editor lighter and reduce the number of options in the inserter.', 'tainacan' ); ?>
		</p>
	<?php
	}

	/**
	 * Sanitizes the enabled_blocks setting: ensures value is an array of strings and only allows known block slugs.
	 *
	 * @param mixed $input
	 * @return array
	 */
	public function sanitize_enabled_blocks( $input ) {
		$allowed = array_keys( \Tainacan\Gutenberg_Blocks::get_instance()->get_blocks() );
		if ( ! is_array( $input ) ) {
			return [];
		}
		return array_values( array_intersect( array_map( 'sanitize_text_field', $input ), $allowed ) );
	}

	public function print_section_info() {
	?>
		<p class="settings-section-description">
			<?php
			echo wp_kses_post(
				sprintf(
					// translators: %s: Link to Google reCAPTCHA setup page.
					__( 'When using the Item\'s Submission block, you can enable Google reCAPTCHA for increasing security. For that you must configure your site and key settings <a href="%s" target="_blank" rel="noopener noreferrer">here</a>.', 'tainacan' ),
					esc_url( 'https://www.google.com/recaptcha/admin/create' )
				)
			);
			?>
		</p>
	<?php
	}

	public function tnc_option_recaptch_site_key() {
		printf(
			'<input type="text" id="tnc_option_recaptch_site_key" name="tnc_option_recaptch_site_key" value="%s" />',
			esc_attr( get_option('tnc_option_recaptch_site_key') )
		);
	}

	public function tnc_option_recaptch_secret_key() {
		printf(
			'<input type="text" id="tnc_option_recaptch_secret_key" name="tnc_option_recaptch_secret_key" value="%s" />',
			esc_attr( get_option('tnc_option_recaptch_secret_key') )
		);
	}

}
