<?php

namespace Tainacan\Mappers;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * Maps metadata to Wikidata properties.
 *
 * The mapper carries no fixed field list: users pick Wikidata property IDs per
 * collection, which are stored as custom mappings in `exposer_mapping` and
 * folded in by {@see Mapper::get_metadata()}.
 *
 * @since 1.5.0
 */
class Wiki_Data extends Mapper {
	public $slug = 'wiki-data';
	public $name = 'WikiData';
	public $description = 'Maps metadata to Wikidata properties.';
	public $allow_extra_metadata = true;
	public $context_url = 'https://www.wikidata.org/wiki/Wikidata:List_of_properties';
	public $prefixes = [
		'wd' => 'http://www.wikidata.org/prop/direct/'
	];
	public $metadata = [];
	public $add_meta_form = '';

	public function __construct() {
		parent::__construct();
		$this->init_filters();
	}

	/**
	 * Point the metadata type UI at the WikiData input when a metadatum carries
	 * a wiki-data mapping.
	 *
	 * @return void
	 */
	public function init_filters() {
		add_filter( 'tainacan-metadatum-get-metadata-type-object', function ( $object_type, $metadatum ) {
			$exposer_mapping = $metadatum->get_exposer_mapping();

			if ( isset( $exposer_mapping[ $this->slug ] ) && ! empty( $exposer_mapping[ $this->slug ] ) ) {
				$object_type->set_component( 'tainacan-wiki-data' );
			}

			return $object_type;
		}, 10, 2 );
	}
}
