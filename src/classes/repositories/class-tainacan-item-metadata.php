<?php

namespace Tainacan\Repositories;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

use Tainacan\Entities;

/**
 * Repository for managing Tainacan item metadata.
 *
 * Handles all database operations for item metadata including creation,
 * updates, deletion, and querying with proper validation and logging.
 *
 * @since 1.0.0
 */
class Item_Metadata extends Repository {
	use \Tainacan\Traits\Singleton_Instance;

	public $entities_type = '\Tainacan\Entities\Item_Metadata_Entity';

	protected function init() { }

	/**
	 * @param Entities\Item_Metadata_Entity $item_metadata
	 *
	 * @return Entities\Entity|Entities\Item_Metadata_Entity
	 * @throws \Exception
	 */
	public function insert( $item_metadata ) {

		if ( ! $item_metadata->get_validated() ) {
			throw new \Exception( 'Entities must be validated before you can save them' );
			// TODO: Throw Warning saying you must validate object before insert()
		}
		
		do_action( 'tainacan-pre-insert', $item_metadata );
		do_action( 'tainacan-pre-insert-Item_Metadata_Entity', $item_metadata );
		
		$unique = ! $item_metadata->is_multiple();
		$cleared_child_value = false;

		$metadata_type = $item_metadata->get_metadatum()->get_metadata_type_object();

		if ( $metadata_type->get_core() ) {
			$this->save_core_metadatum_value( $item_metadata );
			// Core metadata are also stored as regular metadata (in the code following below)
			// This is useful to create queries via filters, advanced search or APIs
			// if you can search for title and content with meta_query as if they were regular metadata
		}

		if ( $metadata_type->get_primitive_type() == 'term' ) {
			$this->save_terms_metadatum_value( $item_metadata );
		} elseif ( $metadata_type->get_primitive_type() == 'compound' ) {
			// Create a post_metadata with value [] to compound metadata or return if it already exists 
			// to use as parent_meta_id for child metadata
			global $wpdb;
			$compounds = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $wpdb->postmeta WHERE post_id = %d AND meta_key = %s and meta_value = ''", $item_metadata->get_item()->get_id(), $item_metadata->get_metadatum()->get_id() ), ARRAY_A );
			if( is_array($compounds) && !empty($compounds) ) {
				$meta_id = $compounds[0]['meta_id'];
				$item_metadata->set_parent_meta_id((int)$meta_id);
			} else {
				$meta_id = add_post_meta( $item_metadata->get_item()->get_id(), $item_metadata->get_metadatum()->get_id(), '' );
				$item_metadata->set_parent_meta_id($meta_id);
			}
			return $item_metadata;
		} else {
			// A child saved without its meta id joins the compound row the item already has.
			// Copies in the other rows are removed only after this write succeeds.
			if ( $unique && (int) $item_metadata->get_metadatum()->get_parent() > 0 && is_null( $item_metadata->get_meta_id() ) ) {
				$this->join_unique_compound_value( $item_metadata );
			}

			$stored_unique_compound_child = false;

			if ( $unique ) {
				$item_metadata_value = $this->sanitize_item_metadata_value( $item_metadata, $item_metadata->get_value() );
				if ( !is_numeric($item_metadata->get_value()) && empty( $item_metadata->get_value() ) ) {
					if ( $item_metadata->get_metadatum()->get_parent() > 0 ) {
						$owned_meta = $this->get_item_post_meta(
							$item_metadata->get_meta_id(),
							$item_metadata->get_item()->get_id(),
							$item_metadata->get_metadatum()->get_id()
						);
						if ( $owned_meta ) {
							delete_metadata_by_mid( 'post', $owned_meta->meta_id );
						}
						$this->upclean_compound_value( $item_metadata);
						// The child row is gone. Remember that so the returned entity
						// does not fall back to another group's value for this metadatum.
						$cleared_child_value = true;
						// A parent id is set only when the row belongs to this item, so the
						// other copies of this child can be removed now that the clear is stored.
						$stored_unique_compound_child = (int) $item_metadata->get_parent_meta_id() > 0;
					}
					else
						delete_post_meta( $item_metadata->get_item()->get_id(), $item_metadata->get_metadatum()->get_id() );
				} elseif ( is_int( $item_metadata->get_meta_id() ) ) {
					$owned_meta = $this->get_item_post_meta(
						$item_metadata->get_meta_id(),
						$item_metadata->get_item()->get_id(),
						$item_metadata->get_metadatum()->get_id()
					);
					if ( $owned_meta ) {
						update_metadata_by_mid( 'post', $owned_meta->meta_id, $item_metadata_value );
						$stored_unique_compound_child = (int) $item_metadata->get_parent_meta_id() > 0;
					}
				} else {

					/**
					 * When we are adding a metadatum that is child of another, this means it is inside a compound metadatum
					 *
					 * In that case, if the Item_Metadata object is not set with a meta_id, it means we want to create a new one
					 * and not update an existing. This is the case of a multiple compound metadatum.
					 */
					if ( $item_metadata->get_metadatum()->get_parent() > 0 && is_null( $item_metadata->get_meta_id() ) ) {
						$added_meta_id  = add_post_meta( $item_metadata->get_item()->get_id(), $item_metadata->get_metadatum()->get_id(), wp_slash( $item_metadata_value ) );
						$added_compound = $this->add_compound_value( $item_metadata, $added_meta_id );
						if ( is_int( $added_compound ) ) {
							$item_metadata->set_parent_meta_id( $added_compound );
							$stored_unique_compound_child = true;
						}
					} else {
						update_post_meta( $item_metadata->get_item()->get_id(), $item_metadata->get_metadatum()->get_id(), wp_slash( $item_metadata_value ) );
					}

				}

			} else {
				delete_post_meta( $item_metadata->get_item()->get_id(), $item_metadata->get_metadatum()->get_id() );

				if ( is_array( $item_metadata->get_value() ) ) {
					$values = $item_metadata->get_value();
					// for relationship metadata do not allow the same item to be present more than once in the value.
					if ( $metadata_type->get_primitive_type() == 'item' ) {
						$values = array_unique($values);
					}
					foreach ( $values as $value ) {
						if ( !is_numeric($value) && empty($value) ) {
							continue;
						}
						$item_metadata_value = $this->sanitize_item_metadata_value( $item_metadata, $value );
						add_post_meta( $item_metadata->get_item()->get_id(), $item_metadata->get_metadatum()->get_id(), wp_slash( $item_metadata_value ) );
					}
				}
			}

			if ( $stored_unique_compound_child ) {
				$this->remove_child_from_other_compound_values( $item_metadata );
			}
		}
		
		do_action( 'tainacan-insert', $item_metadata );
		do_action( 'tainacan-insert-Item_Metadata_Entity', $item_metadata );

		$new_entity = new Entities\Item_Metadata_Entity( $item_metadata->get_item(), $item_metadata->get_metadatum(), $item_metadata->get_meta_id(), $item_metadata->get_parent_meta_id() );

		if ( isset( $added_compound ) && is_int( $added_compound ) ) {
			$new_entity->set_parent_meta_id( $added_compound );
		}

		if ( isset( $added_meta_id ) && is_int( $added_meta_id ) ) {
			$new_entity->set_meta_id( $added_meta_id );
		}

		if ( $cleared_child_value ) {
			$new_entity->set_value( '' );
		}

		return $new_entity;

	}

	/**
	 * @param Entities\Item_Metadata_Entity $item_metadata
	 *
	 * @throws \Exception
	 */
	public function save_core_metadatum_value( \Tainacan\Entities\Item_Metadata_Entity $item_metadata ) {
		$metadata_type = $item_metadata->get_metadatum()->get_metadata_type_object();

		if ( $metadata_type->get_core() ) {
			$item       = $item_metadata->get_item();
			$set_method = 'set_' . $metadata_type->get_related_mapped_prop();

			$value = $item_metadata->get_value();
			$item->$set_method( $this->sanitize_item_metadata_value( $item_metadata, is_array( $value ) ? $value[0] : $value ) );

			if ( $item->validate_core_metadata() ) {
				$Tainacan_Items = \Tainacan\Repositories\Items::get_instance();
				$Tainacan_Items->insert( $item );
			} else {
				throw new \Exception( 'Item metadata should be validated beforehand' );
			}
		}
	}

	protected function sanitize_item_metadata_value( Entities\Item_Metadata_Entity $item_metadata, $value ) {
		$metadata_type = $item_metadata->get_metadatum()->get_metadata_type_object();
		$keep_links = $metadata_type && $metadata_type->allows_links();

		return $this->sanitize_value( $value, ! $keep_links );
	}

	/**
	 * @param $item_metadata
	 *
	 * @throws \Exception
	 */
	public function save_terms_metadatum_value( $item_metadata ) {
		$metadata_type = $item_metadata->get_metadatum()->get_metadata_type_object();
		if ( $metadata_type->get_primitive_type() == 'term' ) {
			$new_terms = $item_metadata->get_value();
			$taxonomy  = new Entities\Taxonomy( $metadata_type->get_option( 'taxonomy_id' ) );

			if ( $taxonomy ) {

				// We cannot simply use wp_set_object_terms() because it uses term_exists() which is not reliable 
				// see https://core.trac.wordpress.org/ticket/45333 and https://core.trac.wordpress.org/ticket/47099
				// $success = wp_set_object_terms( $item_metadata->get_item()->get_id(), $new_terms, $taxonomy->get_db_identifier() );
				
				$insert = [];
				if ( !is_array($new_terms) ) {
					$new_terms = [ $new_terms ];
				}
				foreach ( $new_terms as $new_term ) {
					if ( \is_object($new_term) && $new_term instanceof Entities\Term ) {
						$exists = $new_term->WP_Term;
					} else {
						$exists = Terms::get_instance()->term_exists($new_term, $taxonomy, null, true);
					}
					
					if ( $exists ) {
						$insert[] = $exists->term_id;
					} else {
						$create_term = new Entities\Term();
						$new_term = $this->sanitize_value($new_term);
						$create_term->set_name($new_term);
						$create_term->set_taxonomy( $taxonomy->get_db_identifier() );
						if ($create_term->validate()) { // Item_Metadata Entity was validated before, so this should be fine
							$created_term = Terms::get_instance()->insert($create_term);
							$insert[] = $created_term->get_id();
						}
					}
				}
				
				$success = wp_set_object_terms( $item_metadata->get_item()->get_id(), $insert, $taxonomy->get_db_identifier() );
				
			}
		}
	}

	/**
	 * Meta key of the compound row a parent_meta_id must point at.
	 *
	 * Child metadata point at their parent metadatum. A compound metadatum
	 * points at its own id.
	 *
	 * @param Entities\Metadatum $metadatum
	 * @return int|string|null
	 */
	public function get_compound_parent_meta_key( Entities\Metadatum $metadatum ) {
		$type = $metadatum->get_metadata_type_object();
		if ( $type && $type->get_primitive_type() === 'compound' ) {
			return $metadatum->get_id();
		}
		$parent = (int) $metadatum->get_parent();
		if ( $parent > 0 ) {
			return $parent;
		}
		return null;
	}

	/**
	 * Load a postmeta row only when it belongs to the item.
	 *
	 * A null meta key matches any key on that item. Callers that write or
	 * delete a compound parent must pass the compound metadatum id.
	 *
	 * @param int $meta_id
	 * @param int $item_id
	 * @param int|string|null $meta_key
	 * @return object|null
	 */
	public function get_item_post_meta( $meta_id, $item_id, $meta_key = null ) {
		$meta_id = (int) $meta_id;
		$item_id = (int) $item_id;
		if ( $meta_id <= 0 || $item_id <= 0 ) {
			return null;
		}

		$meta = get_metadata_by_mid( 'post', $meta_id );
		if ( ! is_object( $meta ) || (int) $meta->post_id !== $item_id ) {
			return null;
		}
		if ( null !== $meta_key && (string) $meta->meta_key !== (string) $meta_key ) {
			return null;
		}

		return $meta;
	}

	/**
	 * Makes a child of a unique compound metadatum, saved without its meta ids, use the compound value
	 * that the item already has, and the child value already stored there.
	 *
	 * This happens, for example, when the item form saves two fields of the compound before the answer
	 * with the compound meta id arrives. Without it, each save adds another compound value, and only one
	 * of them is read back. See https://github.com/tainacan/tainacan/issues/711.
	 *
	 * @param Entities\Item_Metadata_Entity $item_metadata The child item metadata. Its parent and meta ids are set here.
	 *
	 * @return void
	 */
	private function join_unique_compound_value( Entities\Item_Metadata_Entity $item_metadata ) {
		$item      = $item_metadata->get_item();
		$metadatum = $item_metadata->get_metadatum();
		if ( ! $item || ! $metadatum ) {
			return;
		}

		$compound = Metadata::get_instance()->fetch( $metadatum->get_parent() );

		if ( ! $compound instanceof Entities\Metadatum || $compound->is_multiple() ) {
			return;
		}

		$item_id = (int) $item->get_id();

		if ( (int) $item_metadata->get_parent_meta_id() <= 0 ) {
			global $wpdb;
			// The last inserted compound row, if older versions left more than one.
			$parent_meta_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT meta_id FROM $wpdb->postmeta WHERE post_id = %d AND meta_key = %s ORDER BY meta_id DESC LIMIT 1",
					$item_id,
					$compound->get_id()
				)
			);

			if ( ! $parent_meta_id ) {
				return;
			}

			$item_metadata->set_parent_meta_id( (int) $parent_meta_id );
		}

		$compound_value = $this->get_item_post_meta( $item_metadata->get_parent_meta_id(), $item_id, $compound->get_id() );

		if ( ! $compound_value || ! is_array( $compound_value->meta_value ) ) {
			return;
		}

		// A unique compound holds one value per child, so the one already there is updated.
		foreach ( array_reverse( wp_parse_id_list( $compound_value->meta_value ) ) as $child_meta_id ) {
			$child_meta = $this->get_item_post_meta( $child_meta_id, $item_id, $metadatum->get_id() );

			if ( $child_meta ) {
				$item_metadata->set_meta_id( (int) $child_meta->meta_id );
				return;
			}
		}
	}

	/**
	 * Removes copies of one child of a unique compound from the item's other compound rows.
	 *
	 * Called only after the new value is stored on a compound row of this item. Older versions
	 * could split a unique compound across several rows, and reading joins them, the last inserted
	 * copy of each child winning. Without this, clearing a child would show an older copy again.
	 * A multiple compound is left unchanged. See https://github.com/tainacan/tainacan/issues/711.
	 *
	 * @param Entities\Item_Metadata_Entity $item_metadata The child item metadata, already stored in the compound row it is saved in.
	 *
	 * @return void
	 */
	private function remove_child_from_other_compound_values( Entities\Item_Metadata_Entity $item_metadata ) {
		$item      = $item_metadata->get_item();
		$metadatum = $item_metadata->get_metadatum();
		if ( ! $item || ! $metadatum ) {
			return;
		}

		$compound = Metadata::get_instance()->fetch( $metadatum->get_parent() );

		if ( ! $compound instanceof Entities\Metadatum || $compound->is_multiple() ) {
			return;
		}

		$item_id = (int) $item->get_id();
		$parent  = $this->get_item_post_meta( $item_metadata->get_parent_meta_id(), $item_id, $compound->get_id() );

		// The row just written is the one to keep. Anything else is not a reason to delete copies.
		if ( ! $parent ) {
			return;
		}

		global $wpdb;
		$child_key = (string) $metadatum->get_id();

		$other_compound_meta_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT meta_id FROM $wpdb->postmeta WHERE post_id = %d AND meta_key = %s AND meta_id <> %d",
				$item_id,
				$compound->get_id(),
				$parent->meta_id
			)
		);

		foreach ( $other_compound_meta_ids as $compound_meta_id ) {
			$compound_value = $this->get_item_post_meta( $compound_meta_id, $item_id, $compound->get_id() );

			if ( ! $compound_value || ! is_array( $compound_value->meta_value ) ) {
				continue;
			}

			$children      = wp_parse_id_list( $compound_value->meta_value );
			$kept_children = array();

			foreach ( $children as $child_meta_id ) {
				$child_meta = $this->get_item_post_meta( $child_meta_id, $item_id, $child_key );

				if ( $child_meta ) {
					delete_metadata_by_mid( 'post', $child_meta->meta_id );
				} else {
					$kept_children[] = $child_meta_id;
				}
			}

			if ( count( $kept_children ) === count( $children ) ) {
				continue;
			}

			if ( empty( $kept_children ) ) {
				delete_metadata_by_mid( 'post', $compound_value->meta_id );
			} else {
				update_metadata_by_mid( 'post', $compound_value->meta_id, $kept_children );
			}
		}
	}

	/**
	 *
	 * @return null|int the meta id of the update compound metadata
	 */
	public function upclean_compound_value(Entities\Item_Metadata_Entity $item_metadata) {
		try {
			$item = $item_metadata->get_item();
			$parent_key = $item_metadata->get_metadatum() ? (int) $item_metadata->get_metadatum()->get_parent() : 0;
			if ( ! $item || $parent_key <= 0 || (int) $item_metadata->get_parent_meta_id() <= 0 ) {
				return null;
			}
			$parent = $this->get_item_post_meta(
				$item_metadata->get_parent_meta_id(),
				$item->get_id(),
				$parent_key
			);
			if ( ! $parent ) {
				return null;
			}
			$current_value = $parent->meta_value;
			if ( ! is_array( $current_value ) ) {
				return null;
			}

			global $wpdb;
			$meta_ids = wp_parse_id_list( $current_value );
			if ( empty( $meta_ids ) ) {
				return null;
			}
			$placeholders = implode( ',', array_fill( 0, count( $meta_ids ), '%d' ) );
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT meta_id FROM $wpdb->postmeta WHERE post_id = %d AND meta_ID IN ($placeholders)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $placeholders is a generated list of %d tokens.
					array_merge( array( $item->get_id() ), $meta_ids )
				),
				ARRAY_A
			);

			if ( is_array( $rows ) ) {
				$upclean_values = array_map(function($row) {
					return intval($row['meta_id']);
				}, $rows);
				update_metadata_by_mid( 'post', $parent->meta_id, $upclean_values );
			}
		} catch (\Exception $e) {
			error_log($e);
			return null;
		}
	}

	/**
	 *
	 * @return null|int the meta id of the created compound metadata
	 */
	public function add_compound_value( Entities\Item_Metadata_Entity $item_metadata, $meta_id ) {
		$item = $item_metadata->get_item();
		$metadatum = $item_metadata->get_metadatum();
		if ( ! $item || ! $metadatum ) {
			return null;
		}

		$child = $this->get_item_post_meta( $meta_id, $item->get_id(), $metadatum->get_id() );
		if ( ! $child ) {
			return null;
		}

		$parent_key = (int) $metadatum->get_parent();
		$parent_meta_id = (int) $item_metadata->get_parent_meta_id();
		if ( $parent_meta_id > 0 ) {
			$parent = $this->get_item_post_meta( $parent_meta_id, $item->get_id(), $parent_key );
			if ( ! $parent ) {
				return null;
			}
			$current_value = $parent->meta_value;
			if ( ! is_array( $current_value ) ) {
				$current_value = [];
			}
			if ( ! in_array( $child->meta_id, $current_value ) ) {
				$current_value[] = (int) $child->meta_id;
			}
			update_metadata_by_mid( 'post', $parent->meta_id, $current_value );
			return (int) $parent->meta_id;
		} elseif ( $parent_key > 0 ) {
			return add_post_meta( $item->get_id(), $parent_key, array( (int) $child->meta_id ) );
		}

		return null;
	}

	public function delete_metadata( \Tainacan\Entities\Item_Metadata_Entity $item_metadata) {
		do_action( 'tainacan-pre-delete', $item_metadata, true );
		do_action( 'tainacan-pre-delete-Item_Metadata_Entity', $item_metadata, true );

		$metadata_type = $item_metadata->get_metadatum()->get_metadata_type_object();
		if ( $metadata_type->get_primitive_type() == 'term' ) {
			$item_metadata->set_value([]);
			$this->save_terms_metadatum_value( $item_metadata );
		} elseif ( $metadata_type->get_primitive_type() == 'compound' ) {
			$this->remove_compound_value(
				$item_metadata->get_parent_meta_id(),
				$item_metadata->get_item()->get_id(),
				$item_metadata->get_metadatum()->get_id()
			);
		} else {
			delete_post_meta( $item_metadata->get_item()->get_id(), $item_metadata->get_metadatum()->get_id() );
		}

		if ( $item_metadata ) {
			do_action( 'tainacan-deleted', $item_metadata, true );
			do_action( 'tainacan-deleted-Item_Metadata_Entity', $item_metadata, true );
		}
		return $item_metadata;
	}

	/**
	 * Delete one compound group and the child rows it lists.
	 *
	 * The parent row is deleted only when it belongs to $item_id and its meta
	 * key is the compound metadatum. A child row is deleted only when it
	 * belongs to that same item and its metadatum is a child of the compound.
	 * Calling this with only a meta id does nothing and raises a doing-it-wrong
	 * notice.
	 *
	 * @param int $parent_meta_id
	 * @param int $item_id
	 * @param int|string|null $meta_key Compound metadatum id.
	 * @return array Child meta ids that were deleted.
	 */
	public function remove_compound_value( $parent_meta_id, $item_id = 0, $meta_key = null ) {
		$item_id = (int) $item_id;
		if ( $item_id <= 0 || null === $meta_key || '' === (string) $meta_key ) {
			_doing_it_wrong(
				__METHOD__,
				esc_html__( 'The item ID and the compound metadatum ID are required. A meta ID alone is not deleted.', 'tainacan' ),
				'1.5.2'
			);
			return [];
		}

		$parent = $this->get_item_post_meta( $parent_meta_id, $item_id, $meta_key );
		if ( ! $parent ) {
			return [];
		}

		$current_childrens = $parent->meta_value;
		if ( ! is_array( $current_childrens ) ) {
			$current_childrens = [];
		}

		$removed = [];
		foreach ( wp_parse_id_list( $current_childrens ) as $meta_children ) {
			$child = $this->get_item_post_meta( $meta_children, $item_id );
			if ( ! $this->is_compound_child_meta( $child, $meta_key ) ) {
				continue;
			}
			delete_metadata_by_mid( 'post', $child->meta_id );
			$removed[] = (int) $child->meta_id;
		}
		delete_metadata_by_mid( 'post', $parent->meta_id );
		return $removed;
	}

	/**
	 * Whether a postmeta row is a value of a child of this compound metadatum.
	 *
	 * @param object|null $meta
	 * @param int|string  $compound_metadatum_id
	 * @return bool
	 */
	private function is_compound_child_meta( $meta, $compound_metadatum_id ) {
		if ( ! is_object( $meta ) || ! is_numeric( $meta->meta_key ) ) {
			return false;
		}

		$metadatum = get_post( (int) $meta->meta_key );
		if ( ! $metadatum instanceof \WP_Post ) {
			return false;
		}
		if ( $metadatum->post_type !== Entities\Metadatum::get_post_type() ) {
			return false;
		}

		return (int) $metadatum->post_parent === (int) $compound_metadatum_id;
	}

	/**
	 * Fetch Item Metadatum objects related to an Item
	 *
	 * @param Entities\Item $object
	 *
	 * @return array
	 * @throws \Exception
	 */
	public function fetch( $object, $output = null, $args = [] ) {
		if ( $object instanceof Entities\Item ) {
			$Tainacan_Metadata = \Tainacan\Repositories\Metadata::get_instance();

			$collection = $object->get_collection();

			if ( ! $collection instanceof Entities\Collection ) {
				return [];
			}

			$meta_list = $Tainacan_Metadata->fetch_by_collection( $collection, $args );

			$return = [];

			if ( is_array( $meta_list ) ) {
				foreach ( $meta_list as $meta ) {
					$return[] = new Entities\Item_Metadata_Entity( $object, $meta );
				}
			}

			return $return;
		} else {
			return [];
		}
	}

	/**
	 * Get the value for a Item metadatum.
	 *
	 * @param Entities\Item_Metadata_Entity $item_metadata
	 *
	 * @return mixed
	 * @throws \Exception
	 */
	public function get_value( Entities\Item_Metadata_Entity $item_metadata ) {
		$unique = ! $item_metadata->is_multiple();

		$metadata_type = $item_metadata->get_metadatum()->get_metadata_type_object();
		if ( $metadata_type->get_core() ) {
			$item = $item_metadata->get_item();

			$get_method = 'get_' . $metadata_type->get_related_mapped_prop();

			return $item->$get_method();

		} elseif ( $metadata_type->get_primitive_type() == 'term' ) {

			if ( is_numeric( $metadata_type->get_option( 'taxonomy_id' ) ) ) {
				//$taxonomy = new Entities\Taxonomy( $metadata_type->get_option( 'taxonomy_id' ) );
				$taxonomy = Taxonomies::get_instance()->fetch( (int) $metadata_type->get_option( 'taxonomy_id' ) );
				if ( $taxonomy instanceof Entities\Taxonomy && $taxonomy->can_read() ) {
					$taxonomy_slug = $taxonomy->get_db_identifier();
				} else {
					return null;
				}
			} else {
				return null;
			}

			// Using get_the_terms instead of wp_get_object_terms to take advantage of WP caching
			$terms = get_the_terms( $item_metadata->get_item()->get_id(), $taxonomy_slug );

			if ( is_wp_error($terms) ) {
				return null;
			}
			
			// Normalize false return value to empty array for consistency
			if ( false === $terms ) {
				$terms = [];
			}
			
			if ( $unique ) {
				$terms = reset( $terms );

				if ( false !== $terms ) {
					$terms = new Entities\Term( $terms );
				}
			}

			if ( is_array( $terms ) ) {
				$terms_array = [];
				foreach ( $terms as $term ) {
					$terms_array[] = new Entities\Term( $term );
				}

				return $terms_array;
			}

			return $terms;

		} elseif ( $metadata_type->get_primitive_type() == 'compound' ) {

			global $wpdb;
			$rows = $wpdb->get_results(
				// Ordered by creation, so multiple compound values keep their order.
				$wpdb->prepare( "SELECT * FROM $wpdb->postmeta WHERE post_id = %d AND meta_key = %s ORDER BY meta_id ASC", $item_metadata->get_item()->get_id(), $item_metadata->get_metadatum()->get_id() ),
				ARRAY_A );

			$return_value = [];

			if ( is_array( $rows ) ) {
				foreach ( $rows as $row ) {
					if ( empty($row['meta_value']) )
						continue;
					$value = $this->extract_compound_value( maybe_unserialize( $row['meta_value'] ), $item_metadata->get_item(), $row['meta_id'] );
					if ( empty($value) )
						continue;
					if ( $unique ) {
						// Older versions could split a unique compound in several rows (#711). Every child
						// is read. The copy with the highest meta_id wins: that id is the last insert, and
						// an in-place update does not change it.
						foreach ( $value as $child_metadatum_id => $child_item_metadata ) {
							if ( ! isset( $return_value[ $child_metadatum_id ] ) || (int) $child_item_metadata->get_meta_id() > (int) $return_value[ $child_metadatum_id ]->get_meta_id() ) {
								$return_value[ $child_metadatum_id ] = $child_item_metadata;
							}
						}
					} else {
						$return_value[] = $value;
					}
				}

			}

			return $return_value;

		} else {
			if ( is_int( $item_metadata->get_meta_id() ) ) {
				$item = $item_metadata->get_item();
				$metadatum = $item_metadata->get_metadatum();
				$value = ( $item && $metadatum )
					? $this->get_item_post_meta( $item_metadata->get_meta_id(), $item->get_id(), $metadatum->get_id() )
					: null;
				if ( is_object( $value ) && isset( $value->meta_value ) ) {
					return $value->meta_value;
				}
				return "";
			} else {
				return get_post_meta( $item_metadata->get_item()->get_id(), $item_metadata->get_metadatum()->get_id(), $unique );
			}

		}

	}

	public function create_default_value_metadata(Entities\Item $item) {
		$items_metadata = $item->get_metadata();
		foreach ($items_metadata as $item_metadata) {
			if( in_array($item->get_status(), ['auto-draft'] ) && !metadata_exists('post', $item->get_id(), $item_metadata->get_metadatum()->get_id()) ) {
				$metadatum = $item_metadata->get_metadatum();
				if ( $metadatum->get_metadata_type() == 'Tainacan\Metadata_Types\User' ) {
					$options = $metadatum->get_metadata_type_options();
					if ( isset($options['default_author']) && $options['default_author'] == 'yes') {
						$value = $metadatum->is_multiple() ? [strval(get_current_user_id())] : strval(get_current_user_id());
						$item_metadata->set_value($value);
						if ( $item_metadata->validate() ) {
							if($item->can_edit()) {
								$this->insert($item_metadata);
							}
						} else {
							return false;
						}
					}
				}
			}
		}
		
	}

	/**
	 * Transforms the array saved as meta_value with the IDs of post_meta saved as a value for compound metadata
	 * and converts it into an array of Item Metadatada Entitites
	 *
	 * @param array $ids The array of post_meta ids
	 * @param Entities\Item $item The item this post_meta is related to
	 * @param $compound_meta_id
	 *
	 * @return array An array of Item_Metadata_Entity objects
	 * @throws \Exception
	 */
	private function extract_compound_value( array $ids, Entities\Item $item, $compound_meta_id ) {

		$return_value = [];

		if ( is_array( $ids ) ) {
			foreach ( $ids as $id ) {
				$post_meta_object = $this->get_item_post_meta( $id, $item->get_id() );
				if ( is_object( $post_meta_object ) && get_post($post_meta_object->meta_key) !== null && get_post_status($post_meta_object->meta_key) !== 'trash' ) {
					$metadatum                            = new Entities\Metadatum( $post_meta_object->meta_key );
					$return_value[ $metadatum->get_id() ] = new Entities\Item_Metadata_Entity( $item, $metadatum, $id, (int)$compound_meta_id );
				}

			}
		}

		return $return_value;

	}

	public function register_post_type() {
	}

	protected function _get_map() {
		return [];
	}

	public function get_default_properties( $map ) {
		return [];
	}

	/**
	 * @param $object
	 *
	 * @param null $new_values
	 *
	 * @return mixed
	 */
	public function update( $object, $new_values = null ) {
		return $this->insert( $object );
	}

	/**
	 * Suggest a value to be inserted as a item Metadatum value, return a pending log
	 *
	 * @param Entities\Item_Metadata_Entity $item_metadata
	 *
	 * @return Entities\Log
	 */
	public function suggest( $item_metadata ) {
		return Entities\Log::create( false, '', $item_metadata, null, 'pending' );
	}
}
