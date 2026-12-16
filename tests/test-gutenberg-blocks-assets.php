<?php

namespace Tainacan\Tests;

/**
 * The blocks assets must carry the plugin version, so that browsers fetch the
 * new bundles (and the chunks they point to) after an update.
 *
 * @group gutenberg_blocks
 */
class Gutenberg_Blocks_Assets extends TAINACAN_UnitTestCase {

	/**
	 * Block types registered by a test, removed in tearDown().
	 *
	 * @var string[]
	 */
	private $registered_block_types = array();

	/**
	 * Removes the block types registered by the test and leaves the admin context.
	 */
	public function tearDown(): void {
		foreach ( $this->registered_block_types as $block_name ) {
			if ( \WP_Block_Type_Registry::get_instance()->is_registered( $block_name ) ) {
				unregister_block_type( $block_name );
			}
		}
		$this->registered_block_types = array();
		set_current_screen( 'front' );
		parent::tearDown();
	}

	/**
	 * Every registered tainacan* script and style carries the plugin version.
	 */
	public function test_blocks_assets_are_versioned_with_the_plugin_version() {
		$blocks = \Tainacan\Gutenberg_Blocks::get_instance();
		// The blocks themselves were registered on init, when the plugin loaded.
		$blocks->add_common_theme_scripts();
		$blocks->get_common_theme_styles();
		$blocks->get_common_editor_styles();

		$checked = 0;
		foreach ( array( wp_scripts(), wp_styles() ) as $dependencies ) {
			foreach ( $dependencies->registered as $handle => $asset ) {
				if ( 0 !== strpos( $handle, 'tainacan' ) || empty( $asset->src ) ) {
					continue;
				}
				$this->assertSame( TAINACAN_VERSION, $asset->ver, "Asset {$handle} is not versioned." );
				++$checked;
			}
		}

		$this->assertGreaterThan( 0, $checked );
		$this->assertArrayHasKey( 'tainacan-blocks-common-scripts', wp_scripts()->registered );
	}

	/**
	 * Block editor assets use the block slug as handle, and some assets are only
	 * registered in the admin. Each one is registered again here and checked by name.
	 */
	public function test_block_and_admin_assets_are_versioned_with_the_plugin_version() {
		$blocks = \Tainacan\Gutenberg_Blocks::get_instance();

		// The editor side is only registered when is_admin() is true.
		set_current_screen( 'edit-post' );
		$this->assertTrue( is_admin() );

		// One client-only block and one server-rendered block.
		$block_list = $blocks->get_blocks();
		foreach ( array( 'search-bar', 'item-metadata' ) as $block_slug ) {
			$block_name = 'tainacan/' . $block_slug;
			if ( \WP_Block_Type_Registry::get_instance()->is_registered( $block_name ) ) {
				unregister_block_type( $block_name );
			}
			wp_deregister_script( $block_slug );
			wp_deregister_style( $block_slug );

			$blocks->register_block( $block_slug, $block_list[ $block_slug ] );
			$this->registered_block_types[] = $block_name;
		}

		$admin_scripts = array(
			'tainacan-blocks-register-category-icon',
			'tainacan-blocks-query-variations',
			'tainacan-multiple-item-selection-modal',
			'tainacan-single-item-selection-modal',
			'tainacan-single-item-metadatum-selection-modal',
			'tainacan-single-item-metadata-section-selection-modal',
		);
		foreach ( $admin_scripts as $handle ) {
			wp_deregister_script( $handle );
		}
		$blocks->get_category_icon_script();
		$blocks->get_variations_script();
		$blocks->register_react_components();

		$expected = array(
			'script' => array_merge( array( 'search-bar', 'item-metadata' ), $admin_scripts ),
			'style'  => array( 'search-bar', 'item-metadata' ),
		);
		foreach ( $expected as $type => $handles ) {
			$dependencies = 'script' === $type ? wp_scripts() : wp_styles();
			foreach ( $handles as $handle ) {
				$this->assertArrayHasKey( $handle, $dependencies->registered, "The {$type} {$handle} was not registered." );
				$this->assertSame( TAINACAN_VERSION, $dependencies->registered[ $handle ]->ver, "The {$type} {$handle} is not versioned." );
			}
		}
	}
}
