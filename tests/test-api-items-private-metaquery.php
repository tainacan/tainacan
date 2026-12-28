<?php

namespace Tainacan\Tests;

/**
 * A metaquery or metakey that names metadata the current user cannot read must
 * not narrow or sort the items list. The list matches the same request without
 * that clause. A user who can read the metadatum still filters by it.
 *
 * @see https://github.com/tainacan/tainacan/issues/1372
 * @group api
 */
class TAINACAN_REST_Items_Private_Metaquery extends TAINACAN_UnitApiTestCase {

	/**
	 * @var \Tainacan\Entities\Collection
	 */
	private $shelf;

	/**
	 * @var \Tainacan\Entities\Item
	 */
	private $with_secret;

	/**
	 * @var \Tainacan\Entities\Item
	 */
	private $public_only;

	/**
	 * @var \Tainacan\Entities\Metadatum
	 */
	private $public_meta;

	/**
	 * @var \Tainacan\Entities\Metadatum
	 */
	private $marker_meta;

	/**
	 * @var \Tainacan\Entities\Metadatum
	 */
	private $private_meta;

	/**
	 * @var \Tainacan\Entities\Metadatum
	 */
	private $private_relationship;

	/**
	 * @var \Tainacan\Entities\Metadatum
	 */
	private $section_meta;

	/**
	 * @var \Tainacan\Entities\Metadatum
	 */
	private $compound_child;

	/**
	 * @var \Tainacan\Entities\Metadatum
	 */
	private $repository_meta;

	/**
	 * @var \Tainacan\Entities\Metadatum
	 */
	private $sort_meta;

	/**
	 * @var \Tainacan\Entities\Metadatum
	 */
	private $facet_meta;

	/**
	 * @var int Related item id stored in the private relationship.
	 */
	private $related_id;

	public function setUp(): void {
		parent::setUp();

		$this->shelf = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Shelf',
				'status' => 'publish',
			),
			true
		);

		$this->with_secret = $this->create_item( 'Holds the secret', '2020-02-01 00:00:00' );
		$this->public_only = $this->create_item( 'Public only', '2020-01-01 00:00:00' );

		$this->public_meta = $this->create_text_metadatum( 'Public note', array() );
		$this->set_text_value( $this->with_secret, $this->public_meta, 'shared-token' );
		$this->set_text_value( $this->public_only, $this->public_meta, 'shared-token' );

		$this->marker_meta = $this->create_text_metadatum( 'Public marker', array() );
		$this->set_text_value( $this->with_secret, $this->marker_meta, 'marked-token' );

		$this->private_meta = $this->create_text_metadatum( 'Private note', array( 'status' => 'private' ) );
		$this->set_text_value( $this->with_secret, $this->private_meta, 'secret-token' );

		$related = $this->create_item( 'Related item', '2020-03-01 00:00:00' );
		$this->related_id = (int) $related->get_id();
		$this->private_relationship = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'                  => 'Private relationship',
				'collection'            => $this->shelf,
				'metadata_type'         => 'Tainacan\Metadata_Types\Relationship',
				'status'                => 'private',
				'metadata_type_options' => array(
					'collection_id' => $this->shelf->get_id(),
				),
			),
			true
		);
		add_post_meta( $this->with_secret->get_id(), (string) $this->private_relationship->get_id(), (string) $this->related_id );

		$section = $this->tainacan_entity_factory->create_entity(
			'Metadata_Section',
			array(
				'name'       => 'Internal',
				'collection' => $this->shelf,
				'status'     => 'private',
			),
			true
		);
		$this->section_meta = $this->create_text_metadatum(
			'In private section',
			array( 'metadata_section_id' => $section->get_id() )
		);
		$this->set_text_value( $this->with_secret, $this->section_meta, 'section-token' );

		$compound = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Private compound',
				'collection'    => $this->shelf,
				'metadata_type' => 'Tainacan\Metadata_Types\Compound',
				'status'        => 'private',
			),
			true
		);
		$this->compound_child = $this->create_text_metadatum(
			'Child of private compound',
			array( 'parent' => $compound->get_id() )
		);
		add_post_meta( $this->with_secret->get_id(), (string) $this->compound_child->get_id(), 'compound-token' );

		$this->repository_meta = $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array(
				'name'          => 'Repository private',
				'collection_id' => \Tainacan\Repositories\Metadata::get_instance()->get_default_metadata_attribute(),
				'metadata_type' => 'Tainacan\Metadata_Types\Text',
				'status'        => 'private',
			),
			true
		);
		add_post_meta( $this->with_secret->get_id(), (string) $this->repository_meta->get_id(), 'repo-token' );

		$this->sort_meta = $this->create_text_metadatum( 'Private sort', array( 'status' => 'private' ) );
		$this->set_text_value( $this->with_secret, $this->sort_meta, 'aaa' );
		$this->set_text_value( $this->public_only, $this->sort_meta, 'zzz' );

		$this->facet_meta = $this->create_text_metadatum( 'Public facet', array() );
		$this->set_text_value( $this->with_secret, $this->facet_meta, 'facet-secret' );
		$this->set_text_value( $this->public_only, $this->facet_meta, 'facet-public' );

		add_post_meta( $this->with_secret->get_id(), 'internal_marker', 'only-the-secret-item' );
	}

	/**
	 * Logged-out visitors and logged-in users without the capability get the list
	 * the request would return if the private clause were absent.
	 */
	public function test_private_metadata_clauses_are_ignored_without_read_permission() {
		$both = array( 'Holds the secret', 'Public only' );

		foreach ( $this->users_without_permission() as $label => $user_id ) {
			$this->assertEqualsCanonicalizing( $both, $this->titles( array(), $user_id ), $label );

			$this->assertEqualsCanonicalizing(
				$both,
				$this->titles( $this->clause( $this->private_meta->get_id(), 'EXISTS' ), $user_id ),
				"EXISTS on a private metadatum leaked to $label"
			);
			$this->assertEqualsCanonicalizing(
				$both,
				$this->titles( $this->clause( $this->private_meta->get_id(), '=', 'secret-token' ), $user_id ),
				"Exact value of a private metadatum leaked to $label"
			);
			$this->assertEqualsCanonicalizing(
				$both,
				$this->titles( $this->clause( $this->private_meta->get_id(), 'LIKE', 'secret' ), $user_id ),
				"LIKE on a private metadatum leaked to $label"
			);
			$this->assertEqualsCanonicalizing(
				array( 'Holds the secret' ),
				$this->titles( $this->clause( $this->marker_meta->get_id(), '=', 'marked-token' ), $user_id ),
				"A public metadatum must still filter for $label"
			);
			$this->assertEqualsCanonicalizing(
				$both,
				$this->titles(
					array(
						'metaquery' => array(
							'relation' => 'AND',
							array(
								'key'   => $this->public_meta->get_id(),
								'value' => 'shared-token',
							),
							array(
								'key'   => $this->private_meta->get_id(),
								'value' => 'secret-token',
							),
						),
					),
					$user_id
				),
				"A private clause joined with a public one still narrowed the list for $label"
			);

			$this->assertEqualsCanonicalizing(
				$both,
				$this->titles( $this->clause( $this->private_relationship->get_id(), 'EXISTS' ), $user_id ),
				"EXISTS on a private relationship leaked to $label"
			);
			$this->assertEqualsCanonicalizing(
				$both,
				$this->titles( $this->clause( $this->private_relationship->get_id(), '=', (string) $this->related_id ), $user_id ),
				"Related item id of a private relationship leaked to $label"
			);
			$this->assertEqualsCanonicalizing(
				$both,
				$this->titles( $this->clause( $this->section_meta->get_id(), '=', 'section-token' ), $user_id ),
				"Value in a private section leaked to $label"
			);
			$this->assertEqualsCanonicalizing(
				$both,
				$this->titles( $this->clause( $this->compound_child->get_id(), '=', 'compound-token' ), $user_id ),
				"Value under a private compound leaked to $label"
			);
			$this->assertEqualsCanonicalizing(
				$both,
				$this->titles( $this->clause( $this->repository_meta->get_id(), '=', 'repo-token' ), $user_id ),
				"Value of a private repository metadatum leaked to $label"
			);

			$this->assertEqualsCanonicalizing(
				array( 'Holds the secret' ),
				$this->titles( $this->clause( 'internal_marker', '=', 'only-the-secret-item' ), $user_id ),
				"A meta key that is not a metadatum must still filter for $label"
			);
		}
	}

	/**
	 * A user who can read the metadata still filters by it.
	 */
	public function test_user_with_read_permission_still_filters_by_private_metadata() {
		$only_secret = array( 'Holds the secret' );

		$this->assertEqualsCanonicalizing(
			$only_secret,
			$this->titles( $this->clause( $this->private_meta->get_id(), '=', 'secret-token' ), $this->user_id )
		);
		$this->assertEqualsCanonicalizing(
			$only_secret,
			$this->titles( $this->clause( $this->private_meta->get_id(), 'LIKE', 'secret' ), $this->user_id )
		);
		$this->assertEqualsCanonicalizing(
			$only_secret,
			$this->titles( $this->clause( $this->private_relationship->get_id(), '=', (string) $this->related_id ), $this->user_id )
		);
		$this->assertEqualsCanonicalizing(
			$only_secret,
			$this->titles( $this->clause( $this->section_meta->get_id(), '=', 'section-token' ), $this->user_id )
		);
		$this->assertEqualsCanonicalizing(
			$only_secret,
			$this->titles( $this->clause( $this->compound_child->get_id(), '=', 'compound-token' ), $this->user_id )
		);
		$this->assertEqualsCanonicalizing(
			$only_secret,
			$this->titles( $this->clause( $this->repository_meta->get_id(), '=', 'repo-token' ), $this->user_id )
		);
		$this->assertEqualsCanonicalizing(
			$only_secret,
			$this->titles(
				array(
					'metaquery' => array(
						'relation' => 'AND',
						array(
							'key'   => $this->public_meta->get_id(),
							'value' => 'shared-token',
						),
						array(
							'key'   => $this->private_meta->get_id(),
							'value' => 'secret-token',
						),
					),
				),
				$this->user_id
			),
			'A user who can read the private metadatum still applies it next to a public clause'
		);

		$reader = $this->factory()->user->create( array( 'role' => 'subscriber' ) );
		$user   = new \WP_User( $reader );
		$user->add_cap( 'tnc_col_' . $this->shelf->get_id() . '_read_private_metadata' );

		$this->assertEqualsCanonicalizing(
			$only_secret,
			$this->titles( $this->clause( $this->private_meta->get_id(), '=', 'secret-token' ), $reader ),
			'A user granted the collection capability must still filter by the private metadatum'
		);
		$this->assertEqualsCanonicalizing(
			array( 'Holds the secret', 'Public only' ),
			$this->titles( $this->clause( $this->repository_meta->get_id(), '=', 'repo-token' ), $reader ),
			'The collection capability must not reveal a private repository metadatum'
		);
	}

	/**
	 * Sorting by a private key follows the private values only for someone who can read them.
	 */
	public function test_sort_by_private_metadata_is_ignored_without_read_permission() {
		$by_date = $this->titles(
			array(
				'orderby' => 'date',
				'order'   => 'ASC',
			),
			0
		);
		$by_private_key = array(
			'metakey' => $this->sort_meta->get_id(),
			'orderby' => 'meta_value',
			'order'   => 'ASC',
		);

		$this->assertSame( array( 'Public only', 'Holds the secret' ), $by_date );
		$this->assertSame( $by_date, $this->titles( $by_private_key, 0 ) );
		$this->assertSame(
			array( 'Holds the secret', 'Public only' ),
			$this->titles( $by_private_key, $this->user_id ),
			'A user who can read the metadatum still sorts by its value'
		);
	}

	/**
	 * A value with no key matches every meta field. Both request shapes are dropped.
	 * A clause that names a key, in the same query or on its own, is still applied.
	 */
	public function test_meta_value_without_a_key_does_not_match_private_metadata() {
		$both = array( 'Holds the secret', 'Public only' );

		$this->assertEqualsCanonicalizing(
			$both,
			$this->titles(
				array(
					'metaquery' => array(
						array(
							'value'   => 'secret-token',
							'compare' => 'LIKE',
						),
					),
				),
				0
			),
			'A metaquery clause with a value and no key leaked a private value'
		);
		$this->assertEqualsCanonicalizing(
			$both,
			$this->titles(
				array(
					'metaquery' => array(
						'value'   => 'secret-token',
						'compare' => 'LIKE',
					),
				),
				0
			),
			'A single metaquery clause with a value and no key leaked a private value'
		);
		$this->assertEqualsCanonicalizing(
			$both,
			$this->titles(
				array(
					'metavalue'   => 'secret-token',
					'metacompare' => 'LIKE',
				),
				0
			),
			'metavalue without metakey leaked a private value'
		);

		$this->assertEqualsCanonicalizing(
			array( 'Holds the secret' ),
			$this->titles(
				array(
					'metaquery' => array(
						'relation' => 'AND',
						array(
							'value'   => 'secret-token',
							'compare' => 'LIKE',
						),
						array(
							'key'   => $this->marker_meta->get_id(),
							'value' => 'marked-token',
						),
					),
				),
				0
			),
			'A keyed clause was dropped together with a keyless one'
		);
		$other = $this->tainacan_entity_factory->create_entity(
			'collection',
			array(
				'name'   => 'Other shelf',
				'status' => 'publish',
			),
			true
		);
		$this->assertEqualsCanonicalizing(
			array(),
			$this->titles( $this->clause( 'collection_id', '=', $other->get_id() ), 0 ),
			'A named key that is not a metadatum must still filter'
		);
	}

	/**
	 * orderby[meta_value] beside another column must not stay an array after the
	 * private key is removed: parse_fetch_args() passes orderby to array_key_exists().
	 *
	 * The items route rejects an associative orderby (its schema enum is a list of
	 * strings). Facets and bulk edit pass that array straight into prepare_filters(),
	 * which is the path that would raise the TypeError. meta_value DESC would list
	 * Public only first, so date DESC shows that the remaining column kept its direction.
	 */
	public function test_array_orderby_keeps_the_date_direction_when_the_private_key_is_removed() {
		wp_set_current_user( 0 );

		$args = ( new \Tainacan\API\EndPoints\REST_Items_Controller() )->process_request_filters(
			array(
				'collection_id' => $this->shelf->get_id(),
				'metakey'       => $this->sort_meta->get_id(),
				'orderby'       => array(
					'meta_value' => 'DESC',
					'date'       => 'DESC',
				),
			)
		);

		$this->assertIsString( $args['orderby'] );
		$this->assertSame( 'date', $args['orderby'] );
		$this->assertSame( 'DESC', $args['order'] );
		$this->assertArrayNotHasKey( 'meta_key', $args );

		$query = \Tainacan\Repositories\Items::get_instance()->fetch( $args, $this->shelf->get_id(), 'WP_Query' );
		$titles = array();
		foreach ( $query->posts as $post ) {
			if ( 'Related item' === $post->post_title ) {
				continue;
			}
			$titles[] = $post->post_title;
		}

		$this->assertSame( array( 'Holds the secret', 'Public only' ), $titles );
	}

	/**
	 * orderby=meta_value with only a metaquery has no metakey. Once that clause is
	 * removed, the sort must not follow the private values either.
	 */
	public function test_orderby_meta_value_without_metakey_does_not_sort_by_a_removed_clause() {
		$this->assertSame(
			array( 'Public only', 'Holds the secret' ),
			$this->titles(
				array(
					'orderby'   => 'meta_value',
					'order'     => 'ASC',
					'metaquery' => array(
						array(
							'key'   => $this->sort_meta->get_id(),
							'value' => 'aaa',
						),
					),
				),
				0
			)
		);

		$this->assertEqualsCanonicalizing(
			array( 'Holds the secret' ),
			$this->titles(
				array(
					'orderby'   => 'meta_value',
					'order'     => 'ASC',
					'metaquery' => array(
						array(
							'key'   => $this->marker_meta->get_id(),
							'value' => 'marked-token',
						),
					),
				),
				0
			),
			'A clause that names a key must still filter when the sort has no metakey'
		);
	}

	/**
	 * WP_Meta_Query trims the key, and the database collation treats full-width
	 * digits as the ASCII id. Neither spelling may skip the permission check.
	 */
	public function test_spaced_and_fullwidth_private_keys_do_not_filter() {
		$both = array( 'Holds the secret', 'Public only' );
		$id   = (string) $this->private_meta->get_id();

		$this->assertEqualsCanonicalizing(
			$both,
			$this->titles( $this->clause( $this->fullwidth_digits( $id ), '=', 'secret-token' ), 0 ),
			'A full-width private metadatum id still filtered the items list'
		);
		$this->assertEqualsCanonicalizing(
			$both,
			$this->titles(
				array(
					'metakey'   => $this->fullwidth_digits( $id ),
					'metavalue' => 'secret-token',
				),
				0
			),
			'A full-width metakey still filtered the items list'
		);
		$this->assertSame(
			array( 'Public only', 'Holds the secret' ),
			$this->titles(
				array(
					'metakey' => $this->fullwidth_digits( (string) $this->sort_meta->get_id() ),
					'orderby' => 'meta_value',
					'order'   => 'ASC',
				),
				0
			),
			'A full-width metakey still sorted by the private value'
		);

		wp_set_current_user( 0 );
		$request = new \WP_REST_Request( 'GET', $this->namespace . '/collection/' . $this->shelf->get_id() . '/facets/' . $this->facet_meta->get_id() );
		$request->set_query_params(
			array(
				'current_query' => array(
					'metaquery' => array(
						array(
							'key'   => ' ' . $id,
							'value' => 'secret-token',
						),
					),
				),
			)
		);
		$response = $this->server->dispatch( $request );
		$this->assertSame( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$this->assertEqualsCanonicalizing(
			array( 'facet-secret', 'facet-public' ),
			array_column( $response->get_data()['values'], 'value' ),
			'A private metadatum id with surrounding spaces still narrowed the facet'
		);
	}

	/**
	 * The single-clause form (metaquery[key]=) is the same leak as metaquery[0][key].
	 */
	public function test_single_clause_metaquery_on_private_metadata_is_ignored() {
		$this->assertEqualsCanonicalizing(
			array( 'Holds the secret', 'Public only' ),
			$this->titles(
				array(
					'metaquery' => array(
						'key'     => $this->private_meta->get_id(),
						'compare' => 'EXISTS',
					),
				),
				0
			)
		);
	}

	/**
	 * Users who must not see the private value, keyed by a label for assertion messages.
	 *
	 * @return array<string,int>
	 */
	private function users_without_permission() {
		return array(
			'an anonymous visitor' => 0,
			'a subscriber'         => $this->factory()->user->create( array( 'role' => 'subscriber' ) ),
		);
	}

	/**
	 * The same decimal id written with full-width digits.
	 *
	 * @param string $id Decimal id.
	 * @return string
	 */
	private function fullwidth_digits( $id ) {
		$fullwidth = '';
		foreach ( str_split( (string) $id ) as $digit ) {
			$fullwidth .= html_entity_decode( '&#' . ( 65296 + (int) $digit ) . ';', ENT_NOQUOTES, 'UTF-8' );
		}
		return $fullwidth;
	}

	/**
	 * One metaquery clause wrapped the way the items endpoint receives it.
	 *
	 * @param int|string $key     Meta key.
	 * @param string     $compare Comparison.
	 * @param string     $value   Value, omitted for EXISTS.
	 * @return array
	 */
	private function clause( $key, $compare, $value = null ) {
		$clause = array(
			'key'     => $key,
			'compare' => $compare,
		);
		if ( null !== $value ) {
			$clause['value'] = $value;
		}

		return array(
			'metaquery' => array( $clause ),
		);
	}

	/**
	 * Titles of the shelf items for one request.
	 *
	 * The related item is created in the same collection, so it is left out of
	 * comparisons that name the two items under test.
	 *
	 * @param array $query   Query parameters.
	 * @param int   $user_id User id, or 0 for a logged-out visitor.
	 * @return string[]
	 */
	private function titles( $query, $user_id ) {
		wp_set_current_user( $user_id );

		$request = new \WP_REST_Request( 'GET', $this->namespace . '/collection/' . $this->shelf->get_id() . '/items' );
		$request->set_query_params( $query );
		$response = $this->server->dispatch( $request );

		$this->assertSame( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );

		$titles = array();
		foreach ( $response->get_data()['items'] as $item ) {
			if ( 'Related item' === $item['title'] ) {
				continue;
			}
			$titles[] = $item['title'];
		}

		return $titles;
	}

	/**
	 * Publishes an item in the shelf and sets its creation date.
	 *
	 * @param string $title Item title.
	 * @param string $date  MySQL post date.
	 * @return \Tainacan\Entities\Item
	 */
	private function create_item( $title, $date ) {
		$item = $this->tainacan_entity_factory->create_entity(
			'item',
			array(
				'title'      => $title,
				'status'     => 'publish',
				'collection' => $this->shelf,
			),
			true
		);

		wp_update_post(
			array(
				'ID'            => $item->get_id(),
				'post_status'   => 'publish',
				'post_date'     => $date,
				'post_date_gmt' => $date,
			)
		);

		return $item;
	}

	/**
	 * Creates a text metadatum in the shelf.
	 *
	 * @param string $name Metadatum name.
	 * @param array  $args Other attributes.
	 * @return \Tainacan\Entities\Metadatum
	 */
	private function create_text_metadatum( $name, $args ) {
		return $this->tainacan_entity_factory->create_entity(
			'metadatum',
			array_merge(
				array(
					'name'          => $name,
					'collection'    => $this->shelf,
					'metadata_type' => 'Tainacan\Metadata_Types\Text',
					'status'        => 'publish',
				),
				$args
			),
			true
		);
	}

	/**
	 * Stores one text value and fails the test when it does not validate.
	 *
	 * @param \Tainacan\Entities\Item      $item      Item.
	 * @param \Tainacan\Entities\Metadatum $metadatum Text metadatum.
	 * @param string                       $value     Value.
	 */
	private function set_text_value( $item, $metadatum, $value ) {
		$stored = $this->tainacan_item_metadata_factory->create_item_metadata( $item, $metadatum, $value );
		$this->assertTrue( $stored->validate(), wp_json_encode( $stored->get_errors() ) );
	}
}
