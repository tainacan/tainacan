<?php

namespace Tainacan\Tests;

use Tainacan\Tests\Factories;

#[\AllowDynamicProperties]
class TAINACAN_UnitTestCase extends \WP_UnitTestCase {
	protected $tainacan_entity_factory;
	protected $tainacan_metadatum_factory;
	protected $tainacan_filter_factory;
	protected $tainacan_item_metadata_factory;
	protected $user_id;

	public function setUp(): void {
		parent::setUp();
		$this->tainacan_entity_factory = new Factories\Entity_Factory();
		$this->tainacan_metadatum_factory  = new Factories\Metadatum_Factory();
		$this->tainacan_filter_factory = new Factories\Filter_Factory();
		$this->tainacan_item_metadata_factory = new Factories\Item_Metadata_Factory();
		
		$new_admin_user = $this->factory()->user->create(array( 'role' => 'administrator' ));
		wp_set_current_user($new_admin_user);
		$this->user_id = $new_admin_user;
	}

	/**
	 * Stamp a leftover collection parent after writes were frozen.
	 *
	 * Collection parent/child is unsupported leftover storage. Tests that still
	 * cover ancestor reads write post_parent directly. By default the child's
	 * own core metadata is removed so the leftover collection inherits parent
	 * core fields the way old child collections did.
	 *
	 * @param \Tainacan\Entities\Collection $collection Child collection.
	 * @param int                           $parent_id  Parent collection ID.
	 * @param bool                          $keep_own_core Keep the child's own core metadata.
	 * @return \Tainacan\Entities\Collection
	 */
	protected function stamp_leftover_collection_parent( $collection, $parent_id, $keep_own_core = false ) {
		$collection_id = $collection->get_id();

		wp_update_post(
			array(
				'ID'          => $collection_id,
				'post_parent' => (int) $parent_id,
			)
		);
		clean_post_cache( $collection_id );

		if ( ! $keep_own_core ) {
			$own_core_ids = get_posts(
				array(
					'post_type'      => 'tainacan-metadatum',
					'post_status'    => 'any',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'meta_query'     => array(
						array(
							'key'   => 'collection_id',
							'value' => $collection_id,
						),
						array(
							'key'     => 'metadata_type',
							'value'   => array(
								'Tainacan\Metadata_Types\Core_Title',
								'Tainacan\Metadata_Types\Core_Description',
							),
							'compare' => 'IN',
						),
					),
				)
			);

			foreach ( $own_core_ids as $metadatum_id ) {
				update_post_meta( $metadatum_id, 'metadata_type', 'to_delete' );
				wp_delete_post( $metadatum_id, true );
			}
		}

		return \Tainacan\Repositories\Collections::get_instance()->fetch( $collection_id );
	}
}

/**
 * Test double used to detect accidental object instantiation via unserialize().
 */
class Tainacan_POI_Canary {
	public static $woke = false;

	public function __wakeup() {
		self::$woke = true;
	}

	public static function reset() {
		self::$woke = false;
	}
}
