<?php

namespace Tainacan;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * Opt-in, privacy-first telemetry.
 *
 * Nothing is collected or sent until the site opts in. The payload is an
 * explicit allowlist of non-sensitive environment facts, the endpoint is
 * supplied through a filter (so without one configured the collector is a
 * no-op), and the send is non-blocking. Consent, the payload shape and the
 * schedule all live in this one file so they can be reviewed together.
 *
 * @since 1.5.0
 */
class Telemetry {

	use \Tainacan\Traits\Singleton_Instance;

	const OPTION_ENABLED = 'tainacan_telemetry_enabled';
	const OPTION_SITE_ID = 'tainacan_telemetry_site_id';
	const HOOK           = 'tainacan_telemetry_weekly';
	const SCHEMA_VERSION = 1;

	/**
	 * Hook the scheduled send.
	 *
	 * @return void
	 */
	protected function init() {
		add_action( self::HOOK, [ $this, 'send' ] );
	}

	/**
	 * Whether the site opted in.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return (bool) get_option( self::OPTION_ENABLED, false );
	}

	/**
	 * Opt in: persist consent, mint the site id and schedule the weekly send.
	 *
	 * @return void
	 */
	public function enable() {
		update_option( self::OPTION_ENABLED, true, false );
		$this->ensure_site_id();
		$this->schedule();
		do_action( 'tainacan_telemetry_enabled' );
	}

	/**
	 * Opt out: revoke consent and clear the schedule.
	 *
	 * @return void
	 */
	public function disable() {
		update_option( self::OPTION_ENABLED, false, false );
		$this->unschedule();
		do_action( 'tainacan_telemetry_disabled' );
	}

	/**
	 * The anonymous site id, minted once at consent time.
	 *
	 * @return string
	 */
	public function get_site_id() {
		return $this->ensure_site_id();
	}

	/**
	 * Read or create the anonymous site id.
	 *
	 * @return string
	 */
	protected function ensure_site_id() {
		$id = get_option( self::OPTION_SITE_ID, '' );
		if ( '' === $id ) {
			$id = wp_generate_uuid4();
			update_option( self::OPTION_SITE_ID, $id, false );
		}
		return $id;
	}

	/**
	 * Schedule the weekly send when not already scheduled.
	 *
	 * @return void
	 */
	public function schedule() {
		if ( ! $this->is_enabled() ) {
			return;
		}
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + WEEK_IN_SECONDS, 'weekly', self::HOOK );
		}
	}

	/**
	 * Clear the weekly send.
	 *
	 * @return void
	 */
	public function unschedule() {
		$timestamp = wp_next_scheduled( self::HOOK );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::HOOK );
		}
	}

	/**
	 * Build the allowlisted payload.
	 *
	 * @return array
	 */
	public function build_payload() {
		global $wpdb;

		$counts = [];
		foreach ( [
			'collections' => 'tainacan-collection',
			'items'       => 'tainacan-item',
			'metadata'    => 'tainacan-metadatum',
			'taxonomies'  => 'tainacan-taxonomy',
		] as $key => $post_type ) {
			$counts[ $key ] = post_type_exists( $post_type )
				? (int) wp_count_posts( $post_type )->publish
				: 0;
		}

		$theme = wp_get_theme();

		return [
			'schema_version' => self::SCHEMA_VERSION,
			'site_id'        => $this->ensure_site_id(),
			'php_version'    => PHP_VERSION,
			'wp_version'     => get_bloginfo( 'version' ),
			'plugin_version' => defined( 'TAINACAN_VERSION' ) ? TAINACAN_VERSION : '',
			'db_version'     => $wpdb->db_version(),
			'is_mariadb'     => false !== stripos( $wpdb->db_version(), 'mariadb' ),
			'locale'         => get_locale(),
			'theme'          => $theme && $theme->exists() ? $theme->get_stylesheet() : '',
			'counts'         => $counts,
		];
	}

	/**
	 * Send the payload when consent and an endpoint exist.
	 *
	 * @return bool|array|\WP_Error False when disabled or unconfigured, otherwise the remote response.
	 */
	public function send() {
		if ( ! $this->is_enabled() ) {
			return false;
		}

		$endpoint = apply_filters( 'tainacan_telemetry_endpoint', '' );
		if ( '' === $endpoint ) {
			return false;
		}

		$payload = apply_filters( 'tainacan_telemetry_payload', $this->build_payload() );

		return wp_remote_post(
			$endpoint,
			[
				'timeout' => 10,
				'blocking' => false,
				'headers' => [ 'Content-Type' => 'application/json' ],
				'body'    => wp_json_encode( $payload ),
			]
		);
	}
}
