<?php

namespace Tainacan\Tests;

/**
 * Tests the search-as-you-type repository setting and its JS localization.
 */
class SettingsSearchAsYouType extends TAINACAN_UnitTestCase {

	/**
	 * The option is off by default and reaches tainacan_plugin when enabled.
	 */
	public function test_search_as_you_type_is_disabled_by_default_and_can_be_enabled() {
		$admin = \Tainacan\Admin::get_instance();

		try {
			delete_option( 'tainacan_option_enable_search_as_you_type' );

			$params = $admin->get_admin_js_localization_params();
			$this->assertFalse( $params['search_as_you_type_enabled'] );

			update_option( 'tainacan_option_enable_search_as_you_type', '1' );

			$params = $admin->get_admin_js_localization_params();
			$this->assertTrue( $params['search_as_you_type_enabled'] );
		} finally {
			delete_option( 'tainacan_option_enable_search_as_you_type' );
		}
	}
}
