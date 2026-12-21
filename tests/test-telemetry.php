<?php

namespace Tainacan\Tests;

/**
 * Covers the opt-in telemetry collector: nothing by default, a scheduled send
 * only after opt-in, an allowlisted payload, and a clean opt-out.
 *
 * @group telemetry
 */
class Test_Telemetry extends TAINACAN_UnitTestCase {

	public function test_disabled_by_default_and_send_is_a_noop() {
		$telemetry = \Tainacan\Telemetry::get_instance();

		$this->assertFalse( $telemetry->is_enabled() );
		$this->assertFalse( $telemetry->send() );
	}

	public function test_enable_schedules_and_builds_allowlisted_payload() {
		$telemetry = \Tainacan\Telemetry::get_instance();

		$telemetry->enable();

		$this->assertTrue( $telemetry->is_enabled() );
		$this->assertNotFalse( wp_next_scheduled( \Tainacan\Telemetry::HOOK ) );

		$payload = $telemetry->build_payload();

		$this->assertArrayHasKey( 'site_id', $payload );
		$this->assertNotEmpty( $payload['site_id'] );
		$this->assertArrayHasKey( 'php_version', $payload );
		$this->assertArrayHasKey( 'wp_version', $payload );
		$this->assertArrayHasKey( 'db_version', $payload );
		$this->assertArrayHasKey( 'locale', $payload );
		$this->assertArrayHasKey( 'counts', $payload );
		$this->assertArrayHasKey( 'collections', $payload['counts'] );
		$this->assertArrayHasKey( 'items', $payload['counts'] );
	}

	public function test_disable_clears_the_schedule() {
		$telemetry = \Tainacan\Telemetry::get_instance();

		$telemetry->enable();
		$telemetry->disable();

		$this->assertFalse( $telemetry->is_enabled() );
		$this->assertFalse( wp_next_scheduled( \Tainacan\Telemetry::HOOK ) );
	}
}
