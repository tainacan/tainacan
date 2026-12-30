<?php

namespace Tainacan\Mappers;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * A mapper built from a plain definition array instead of a PHP class.
 *
 * This is the "definitions as data" half of the mapper refactor: a standard can
 * be described with slug, name, metadata, prefixes and so on without writing a
 * class, so new mapping standards can be added through the interface rather than
 * through code development.
 *
 * @since 1.5.0
 */
class Generic_Mapper extends Mapper {

	/**
	 * Namespace prefixes used by get_url(), keyed by tag prefix.
	 *
	 * Declared here because the base class references it in get_url() but does
	 * not declare it.
	 *
	 * @var array<string, string>
	 */
	public $prefixes = [];

	/**
	 * @param array $definition Mapper definition; keys map onto Mapper properties.
	 */
	public function __construct( array $definition = [] ) {
		parent::__construct();

		foreach ( $definition as $key => $value ) {
			if ( property_exists( $this, $key ) ) {
				$this->{$key} = $value;
			}
		}
	}
}
