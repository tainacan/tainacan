<?php

namespace Tainacan\Abilities;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * Registers the WordPress Abilities API categories used by Tainacan.
 *
 * Categories must be registered on the `wp_abilities_api_categories_init`
 * action, which fires before `wp_abilities_api_init`. An ability that
 * references an unregistered category is silently dropped: wp_register_ability()
 * returns null and only fires _doing_it_wrong(), which is invisible when
 * WP_DEBUG is off. Keeping every slug in one list is what makes that ordering
 * auditable and testable.
 *
 * @since 1.5.0
 */
class Abilities_Categories {

	use \Tainacan\Traits\Singleton_Instance;

	/**
	 * Nothing to hook here; the bootstrap owns the action registration.
	 *
	 * @return void
	 */
	protected function init() {
	}

	/**
	 * Category definitions, slug => label and description.
	 *
	 * Slugs must match [a-z0-9]+(?:-[a-z0-9]+)*.
	 *
	 * Labels and descriptions are translatable strings, so this is a method
	 * rather than a class constant: constants cannot contain __() calls.
	 *
	 * Categories with no abilities are deliberately not listed here:
	 * registering an empty category puts a dead entry in the abilities list.
	 * tainacan-admin and tainacan-assist are added back once abilities actually
	 * land under them.
	 *
	 * @return array<string, array{label: string, description: string}>
	 */
	public static function categories() {
		return [
			'tainacan' => [
				'label'       => __( 'Tainacan', 'tainacan' ),
				'description' => __( 'General-purpose abilities that do not fit a narrower category, such as the raw REST escape hatch.', 'tainacan' ),
			],
			'tainacan-content' => [
				'label'       => __( 'Tainacan content', 'tainacan' ),
				'description' => __( 'Collections, items and their metadata values.', 'tainacan' ),
			],
			'tainacan-structure' => [
				'label'       => __( 'Tainacan structure', 'tainacan' ),
				'description' => __( 'Metadata definitions, sections, taxonomies, terms, filters and facets.', 'tainacan' ),
			],
			'tainacan-media' => [
				'label'       => __( 'Tainacan media', 'tainacan' ),
				'description' => __( 'Attachments and item documents.', 'tainacan' ),
			],
			'tainacan-search' => [
				'label'       => __( 'Tainacan search', 'tainacan' ),
				'description' => __( 'Search, reports and read-only introspection.', 'tainacan' ),
			],
		];
	}

	/**
	 * Register every category.
	 *
	 * Must run on `wp_abilities_api_categories_init`.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}

		foreach ( self::categories() as $slug => $args ) {
			wp_register_ability_category( $slug, $args );
		}
	}

	/**
	 * Registered category slugs, as declared by this class.
	 *
	 * @return string[]
	 */
	public function get_slugs() {
		return array_keys( self::categories() );
	}
}
