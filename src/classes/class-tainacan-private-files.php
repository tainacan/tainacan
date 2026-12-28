<?php
namespace Tainacan;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * Handles private file management for Tainacan.
 *
 * Provides methods for managing private file uploads, access control,
 * and file organization within Tainacan collections and items.
 *
 * @since 0.1.0
 */
class Private_Files {
	use \Tainacan\Traits\Singleton_Instance;

	/**
	 * Directory separator for file paths.
	 *
	 * @since 0.1.0
	 *
	 * @var string
	 */
	public $dir_separator;

	/**
	 * Upload destination fixed by the server, or null when there is none.
	 *
	 * Holds an item ID, or 0 for the default WordPress uploads folder.
	 *
	 * @var int|null
	 */
	private $fixed_upload_item_id = null;

	/**
	 * Initializes the private files functionality.
	 *
	 * Sets up WordPress hooks for file upload handling, access control,
	 * and template redirection for private files.
	 *
	 * @since 0.1.0
	 *
	 * @return void
	 */
	protected function init() {

		// Once upon a time I thought I had to worry about Windows and use DIRECTORY_SEPARATOR
		// but this only gave me frustration and bugs.
		$this->dir_separator = '/';

		add_filter('wp_handle_upload_prefilter', [$this, 'pre_upload']);
		add_filter('wp_handle_sideload_prefilter', [$this, 'pre_upload']);
		add_filter('wp_handle_upload', [$this, 'post_upload']);

		add_action('tainacan-pre-insert-attachment', [$this, 'pre_tainacan_upload'], 10, 3);
		add_action('tainacan-post-insert-attachment', [$this, 'post_tainacan_upload'], 10, 3);

		add_action('template_redirect', [$this, 'template_redirect']);
		add_filter('image_get_intermediate_size', [$this, 'image_get_intermediate_size'], 10, 3);
		add_filter('wp_get_attachment_url', [$this, 'wp_get_attachment_url'], 10, 2);

		add_action('tainacan-insert', [$this, 'rename_item_and_collection_folder_path']);
		add_action('tainacan-deleted', [$this, 'rename_item_and_collection_folder_path'], 10, 2);

		add_action('tainacan-bulk-edit-set-status', [$this, 'bulk_edit'], 10, 4);


	}

	/**
	 * Handles pre-upload processing for Tainacan attachments.
	 *
	 * @since 0.1.0
	 *
	 * @param mixed  $blob     The file data.
	 * @param string $filename The filename.
	 * @param int    $post_id  The post ID.
	 * @return void
	 */
	function pre_tainacan_upload($blob, $filename, $post_id) {
		if (is_numeric($post_id)) {
			global $TAINACAN_UPLOADING_ATTACHMENT_TO_POST;
			$TAINACAN_UPLOADING_ATTACHMENT_TO_POST = $post_id;
			add_filter('upload_dir', [$this, 'change_upload_dir']);
		}
	}

	/**
	 * Handles post-upload processing for Tainacan attachments.
	 *
	 * @since 0.1.0
	 *
	 * @param int   $attach_id  The attachment ID.
	 * @param array $attach_data The attachment data.
	 * @param int   $post_id    The post ID.
	 * @return void
	 */
	function post_tainacan_upload($attach_id, $attach_data, $post_id) {
		remove_filter('upload_dir', [$this, 'change_upload_dir']);
	}

	/**
	 * Adds a filter to the upload_dir hook when uploading a new file
	 *
	 */
	function pre_upload($file){
		add_filter('upload_dir', [$this, 'change_upload_dir']);
		return $file;
	}

	/**
	 * Removes a filter to the upload_dir hook after uploading a new file
	 *
	 */
	function post_upload($fileinfo){
		remove_filter('upload_dir', [$this, 'change_upload_dir']);
		return $fileinfo;
	}

	/**
	 * Gets the base directory inside the uploads folder where
	 * attachments and documents for items will be uploaded
	 *
	 * @return string The folder name
	 */
	function get_items_uploads_folder() {
		if (defined('TAINACAN_ITEMS_UPLOADS_DIR')) {
			return TAINACAN_ITEMS_UPLOADS_DIR;
		}
		return 'tainacan-items';
	}

	/**
	 * Gets the directory prefix to be added to folders holding
	 * attachments and documents for private items or collections
	 *
	 * @return string The folder prefix
	 */
	function get_private_folder_prefix() {
		if (defined('TAINACAN_PRIVATE_FOLDER_PREFIX')) {
			return TAINACAN_PRIVATE_FOLDER_PREFIX;
		}
		return '_x_';
	}

	/**
	 * Runs an upload with its destination fixed by the server.
	 *
	 * change_upload_dir() normally reads the item from the post_id or post
	 * request parameters. An endpoint open to anonymous users must not let the
	 * request choose the folder, because a file meant for a draft item could
	 * be stored in a public one.
	 *
	 * @param int      $item_id Item that owns the file, or 0 for the default WordPress uploads folder.
	 * @param callable $upload  Function that does the upload.
	 * @return mixed The return value of $upload.
	 */
	public function with_fixed_upload_item( $item_id, callable $upload ) {
		$previous = $this->fixed_upload_item_id;

		$this->fixed_upload_item_id = (int) $item_id;
		try {
			return $upload();
		} finally {
			$this->fixed_upload_item_id = $previous;
		}
	}

	/**
	 * Change the upload directory for items attachments and documents
	 *
	 * It replaces the default WordPress strucutre, which is YYYY/MM/file
	 * with a path containing the collection id and the item id inside the @see get_items_uploads_folder():
	 * ex: * tainacan-items/$collection_id/$item_id
	 *
	 * It also add a prefix in the folder name of private items or collections:
	 * tainacan-items/$collection_id/_x_$item_id ($item_id is a private item)
	 *
	 */
	function change_upload_dir($path) {
		if ( 0 === $this->fixed_upload_item_id ) {
			return $path;
		}

		// A destination fixed by the server wins over the request parameters below.
		$post_id = null !== $this->fixed_upload_item_id ? $this->fixed_upload_item_id : false;

		// Regular ajax uploads via Admin Panel will send post_id
		if ( false === $post_id && isset( $_REQUEST['post_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is a filter hook called by WordPress core after upload validation. WordPress core already handles nonce verification for uploads in wp_handle_upload() and wp_ajax_upload_attachment().
			$requested_post_id = sanitize_text_field( wp_unslash( $_REQUEST['post_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is a filter hook called by WordPress core after upload validation. WordPress core already handles nonce verification for uploads in wp_handle_upload() and wp_ajax_upload_attachment().
			if ( $requested_post_id ) {
				$post_id = $requested_post_id;
			}
		}

		// API requests to media endpoint will send post
		/* phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is a filter hook called by WordPress core after upload validation. REST API uploads use authentication tokens, not nonces. */
		if ( false === $post_id && isset($_REQUEST['post']) && is_numeric($_REQUEST['post']) ) {
			/* phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is a filter hook called by WordPress core after upload validation. REST API uploads use authentication tokens, not nonces. */
			$post_id = sanitize_text_field( wp_unslash( $_REQUEST['post'] ) );
		}

		// tainacan internals, scripts and tests, will set this global
		if (false === $post_id) {
			global $TAINACAN_UPLOADING_ATTACHMENT_TO_POST;
			if ( isset($TAINACAN_UPLOADING_ATTACHMENT_TO_POST) && is_numeric($TAINACAN_UPLOADING_ATTACHMENT_TO_POST) ) {
				$post_id = $TAINACAN_UPLOADING_ATTACHMENT_TO_POST;
			}
		}

		if (false === $post_id) {
			return $path;
		}

		$theme_helper = \Tainacan\Theme_Helper::get_instance();

		$post = get_post($post_id);

		if ( !$theme_helper->is_post_an_item($post) ) {
			return $path;
		}

		$item = \Tainacan\Repositories\Items::get_instance()->fetch( (int) $post_id );

		if ($item instanceof \Tainacan\Entities\Item) {

			$tainacan_basepath = $this->get_items_uploads_folder();
			$col_id_url = $item->get_collection_id();
			$col_id = $item->get_collection_id();
			$item_id_url = $item->get_id();
			$item_id = $item->get_id();

			$col_status = get_post_status_object($item->get_collection()->get_status());
			$item_status = get_post_status_object($item->get_status());

			if ( ! $col_status->public ) {
				$col_id = $this->get_private_folder_prefix() . $col_id;
			}
			if ( ! $item_status->public ) {
				$item_id = $this->get_private_folder_prefix() . $item_id;
			}

			$path['path'] = str_replace($path['subdir'], '', $path['path']); //remove default subdir (year/month)
			$path['url'] = str_replace($path['subdir'], '/' . $tainacan_basepath . '/' . $col_id_url . '/' . $item_id_url, $path['url']);
			$path['path'] .= $this->dir_separator . $tainacan_basepath . $this->dir_separator . $col_id . $this->dir_separator . $item_id;
			$path['subdir'] = $this->dir_separator . $tainacan_basepath . $this->dir_separator . $col_id . $this->dir_separator . $item_id;

		}

		return $path;

	}

	/**
	 * Handles 404 returns looking for attachments inside the tainacan items uploads folder
	 *
	 * When looking for a file that does not exists, it checks for relative prefixed folders.
	 * If it finds the file, it then checks to see if current user have permission to see this file, based on
	 * the permission he/she have to read the related item.
	 *
	 */
	/**
	 * Headers that describe a private file by its extension, never by its contents.
	 *
	 * A type sniffed from the contents would send a file holding HTML as
	 * text/html whatever its name. The type comes from the extension instead,
	 * the browser is told not to sniff, and only images (not SVG), audio,
	 * video and PDF are shown inline. Every other file is downloaded. Except
	 * for PDF, which browsers cannot display in a sandboxed document, the
	 * response is sandboxed so it cannot run scripts on the site's origin.
	 *
	 * @param string $file Path to the file being served.
	 * @return array Header values keyed by header name.
	 */
	public static function get_file_response_headers( $file ) {
		$filetype = wp_check_filetype( $file, wp_get_mime_types() );
		$type     = ! empty( $filetype['type'] ) ? $filetype['type'] : 'application/octet-stream';

		$headers = array(
			'Content-Type'           => $type,
			'X-Content-Type-Options' => 'nosniff',
		);

		$is_inline = ( 0 === strpos( $type, 'image/' ) && 'image/svg+xml' !== $type )
			|| 0 === strpos( $type, 'audio/' )
			|| 0 === strpos( $type, 'video/' )
			|| 'application/pdf' === $type;

		if ( ! $is_inline ) {
			$filename = str_replace( array( '"', '\\', "\r", "\n" ), '', basename( $file ) );

			$headers['Content-Disposition'] = 'attachment; filename="' . $filename . '"; filename*=UTF-8\'\'' . rawurlencode( basename( $file ) );
		}

		if ( 'application/pdf' !== $type ) {
			$headers['Content-Security-Policy'] = 'sandbox';
		}

		return $headers;
	}

	function template_redirect() {

		if (is_404()) {

			if ( ! isset( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] ) ) {
				return;
			}

			$upload_dir = wp_get_upload_dir();
			$base_upload_url = preg_replace('/^https?:\/\//', '', $upload_dir['baseurl']);

			$requested_uri = wp_unslash( $_SERVER['HTTP_HOST'] ) . wp_unslash( $_SERVER['REQUEST_URI'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Percent-encoded characters must reach urldecode() below. sanitize_text_field() would strip them.

			if ( strpos($requested_uri, $base_upload_url) === false ) {
				// Not uploads
				return;
			}

			$requested_uri = str_replace('/' . $this->get_private_folder_prefix(), '/', $requested_uri);

			$file_path = \str_replace( '/', $this->dir_separator, str_replace($base_upload_url, '', $requested_uri) );

			$file = urldecode($upload_dir['basedir'] . $file_path);
			$file = strtok($file, '?'); // clear request parameters, preventing files from not found

			$existing_file = false;

			$file_dirs = explode($this->dir_separator, $file);
			$file_dirs_size = sizeof($file_dirs);

			$item_id = $file_dirs[$file_dirs_size-2];
			$collection_id = $file_dirs[$file_dirs_size-3];

			// private item
			$prefixed_file = str_replace( $this->dir_separator . $item_id . $this->dir_separator, $this->dir_separator . $this->get_private_folder_prefix() . $item_id . $this->dir_separator, $file);

			if ( \file_exists( $prefixed_file ) ) {
				$existing_file = $prefixed_file;
			}
			// private collection
			$prefixed_collection = str_replace( $this->dir_separator . $collection_id . $this->dir_separator, $this->dir_separator . $this->get_private_folder_prefix() . $collection_id . $this->dir_separator, $file);
			if ( !$existing_file && \file_exists( $prefixed_collection ) ) {
				$existing_file = $prefixed_collection;
			}
			// private both
			$prefixed_both = str_replace( $this->dir_separator . $collection_id . $this->dir_separator, $this->dir_separator . $this->get_private_folder_prefix() . $collection_id . $this->dir_separator, $prefixed_file);
			if ( !$existing_file && \file_exists( $prefixed_both ) ) {
				$existing_file = $prefixed_both;
			}

			if ($existing_file) {

				$item = \Tainacan\Repositories\Items::get_instance()->fetch( (int) $item_id, (int) $collection_id );

				if ($item instanceof \Tainacan\Entities\Item && $item->can_read()) {
					$size = \filesize($existing_file);
					if ($size === false) {
						return;
					}
					$method = isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : 'GET';
					$status = 200;
					$start = 0;
					$end = $size - 1;
					$length = $size;
					$stream = false;

					// Unsupported or malformed ranges retain the ordinary full-file response.
					if ($method === 'GET' && isset($_SERVER['HTTP_RANGE']) && !isset($_SERVER['HTTP_IF_RANGE']) &&
						// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The anchored expression validates the complete byte-range syntax.
						preg_match('/^bytes=([0-9]*)-([0-9]*)$/i', trim(wp_unslash($_SERVER['HTTP_RANGE'])), $range) &&
						($range[1] !== '' || $range[2] !== '')) {
						// Compare decimal strings before conversion, including values larger than PHP_INT_MAX.
						$first = ltrim($range[1], '0');
						$last = ltrim($range[2], '0');
						$reversed = $range[1] !== '' && $range[2] !== '' &&
							(strlen($first) > strlen($last) || (strlen($first) === strlen($last) && strcmp($first, $last) > 0));
						if (!$reversed) {
							if ($range[1] === '') {
								$start = max(0, $size - (int) $range[2]);
							} else {
								$start = (int) $range[1];
								if ($range[2] !== '') {
									$end = min($end, (int) $range[2]);
								}
							}
							$status = $size === 0 || $start > $end ? 416 : 206;
							$length = $status === 416 ? 0 : $end - $start + 1;
						}
					}

					if ($status === 206) {
						// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Seek and stream a bounded portion without loading the whole file.
						$stream = \fopen($existing_file, 'rb');
						if ($stream === false) {
							return;
						}
						if (\fseek($stream, $start) !== 0) {
							// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the streaming handle.
							\fclose($stream);
							return;
						}
					}

					status_header($status);
					foreach ( self::get_file_response_headers( $existing_file ) as $header_name => $header_value ) {
						header( $header_name . ': ' . $header_value );
					}
					header('Accept-Ranges: bytes');
					header('Content-Length: ' . $length);
					if ($status === 206) {
						header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
					} elseif ($status === 416) {
						header('Content-Range: bytes */' . $size);
					}
					if (\ob_get_level() > 0) {
						\ob_clean();
					}
					\flush();
					if ($method === 'HEAD' || $status === 416) {
						die;
					}
					if ($status === 206) {
						while ($length > 0 && !\feof($stream) && !\connection_aborted()) {
							// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Read bounded chunks without loading the whole attachment.
							$chunk = \fread($stream, min(65536, $length));
							if ($chunk === false || $chunk === '') {
								break;
							}
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Raw attachment bytes must not be escaped.
							echo $chunk;
							$length -= strlen($chunk);
						}
						// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the streaming handle.
						\fclose($stream);
					} else {
						// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Stream the attachment to the response. WP_Filesystem::get_contents() would load the whole file into memory.
						\readfile($existing_file);
					}

					die;
				}

			}



		}

	}

	/**
	 * Filters the image_get_intermediate_size hook to strip out the
	 * private uploads folder prefix from the attachments URLs
	 */
	function image_get_intermediate_size($data, $post_id, $size) {
		if(isset($data['path']))
			$data['path'] = str_replace($this->dir_separator . $this->get_private_folder_prefix(), $this->dir_separator, $data['path']);
		if(isset($data['url']))
			$data['url'] = str_replace('/' . $this->get_private_folder_prefix(), '/', $data['url']);

		return $data;

	}

	/**
	 * Filters the wp_get_attachment_url hook to strip out the
	 * private uploads folder prefix from the attachments URLs
	 */
	function wp_get_attachment_url($url, $post_id) {
		$url = str_replace('/' . $this->get_private_folder_prefix(), '/', $url);
		return $url;
	}

	/**
	 * When an item or collection is saved, it checks if the status was changed and
	 * if the items upload directory must be renamed to add or remove the
	 * private folder prefix
	 * 
	 * TODO: when deleting an item or collection, the folder must be deleted. However this is challenging because 
	 * we need to build the path with information that may not be available after the deletion.
	 */
	function rename_item_and_collection_folder_path($obj, $permanent_delete = false) {

		if ( $permanent_delete ) {
			// The $obj won't have enough information to build the path
			return;
		}

		$folder = $this->dir_separator;
		$check_folder = $this->dir_separator;
		$check = false;

		if ( $obj instanceof \Tainacan\Entities\Collection ) {

			$status_obj = get_post_status_object($obj->get_status());

			$folder .= $status_obj->public ? $obj->get_id() : $this->get_private_folder_prefix() . $obj->get_id();
			$check_folder .= ! $status_obj->public ? $obj->get_id() : $this->get_private_folder_prefix() . $obj->get_id();

			$check = true;

		}

		if ( $obj instanceof \Tainacan\Entities\Item ) {
			$collection = $obj->get_collection();
			$col_status_object = get_post_status_object($collection->get_status());

			$folder 	  .= $col_status_object->public ? $collection->get_id() : $this->get_private_folder_prefix() . $collection->get_id() . $this->dir_separator;
			$check_folder .= $col_status_object->public ? $collection->get_id() : $this->get_private_folder_prefix() . $collection->get_id() . $this->dir_separator;

			$folder 	  .= $this->dir_separator;
			$check_folder .= $this->dir_separator;

			$status_obj = get_post_status_object($obj->get_status());

			$folder .= $status_obj->public ? $obj->get_id() : $this->get_private_folder_prefix() . $obj->get_id();
			$check_folder .= ! $status_obj->public ? $obj->get_id() : $this->get_private_folder_prefix() . $obj->get_id();

			$check = true;

		}

		if ( $check ) {

			$upload_dir = wp_get_upload_dir();
			$base_dir = $upload_dir['basedir'];
			$full_path = $base_dir . $this->dir_separator . $this->get_items_uploads_folder() . $folder;
			$full_path_check = $base_dir . $this->dir_separator . $this->get_items_uploads_folder() . $check_folder;

			if (\file_exists($full_path_check)) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Add or remove the private-folder prefix on the local uploads directory. WP_Filesystem::move() follows the configured transport, which may not be the disk path template_redirect() checks with file_exists().
				rename($full_path_check, $full_path);
				
				do_action('tainacan-upload-folder-renamed', $check_folder, $folder);

				$attachments_query = [
					'post_type'     	=> 'attachment',
					'posts_per_page' 	=> -1,
					'post_parent'   	=> $obj->get_id()
				];
		
				$attachments = get_posts( $attachments_query );
				foreach ($attachments as $attachment) {
					update_attached_file(
						$attachment->ID, 
						str_replace($full_path_check, $full_path, get_attached_file($attachment->ID))
					);
				}
			}

		}

	}

	/**
	 * Rename all folders from items after a bulk edit operation move their statuses
	 *
	 * TODO: In the upcoming bulk edit refactor this must be handled as there are performance issues
	 *
	 */
	function bulk_edit($status, $group, $select_query, $query) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $select_query is prepared in Bulk_Edit::_build_select().
		$ids = $wpdb->get_col( $select_query );

		$status_obj = get_post_status_object($status);
		$prefix = $status_obj->public ? $this->get_private_folder_prefix() : '';

		$upload_dir = wp_get_upload_dir();
		$base_dir = $upload_dir['basedir'];
		$full_path = $base_dir . $this->dir_separator . $this->get_items_uploads_folder() . $this->dir_separator . '*' . $this->dir_separator . $prefix;

		foreach ($ids as $id) {
			$folder = $full_path . $id;
			$found = glob($folder);

			if (sizeof($found) == 1 && isset($found[0])) {

				if ($status_obj->public) {
					$target = str_replace($this->dir_separator . $this->get_private_folder_prefix() . $id, $this->dir_separator . $id, $found[0]);
				} else {
					$target = str_replace($this->dir_separator . $id, $this->dir_separator . $this->get_private_folder_prefix() . $id, $found[0]);
				}

				// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Add or remove the private-folder prefix on the local uploads directory. WP_Filesystem::move() follows the configured transport, which may not be the disk path template_redirect() checks with file_exists().
				rename($found[0], $target);
				do_action('tainacan-upload-folder-renamed', $found[0], $target);

			}
			if (\file_exists($folder)) {

			}
		}
	}

	/**
	 * Function to add rules to [upload_dir]/tainacan/.htaccess
	 * 
	 * This function is used as callback for the register_activation_hook
	 */
	public static function add_htaccess_rules() {
		if ( ! function_exists( 'insert_with_markers' ) ) {
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}
		if ( function_exists('insert_with_markers') ) {
			$uploads_dir = wp_upload_dir(); // Uploads directory
			$htaccess_dir = trailingslashit($uploads_dir['basedir']) . 'tainacan'; // Path to the tainacan folder
			$htaccess_file = trailingslashit($htaccess_dir) . '.htaccess'; // Path to the .htaccess file

			// because self::get_items_uploads_folder() is not a static function
			$tainacan_basepath = (defined('TAINACAN_ITEMS_UPLOADS_DIR'))
				? TAINACAN_ITEMS_UPLOADS_DIR
				: 'tainacan-items';
			$private_dir = trailingslashit($uploads_dir['basedir']) . $tainacan_basepath;
			$private_htaccess_file = trailingslashit($private_dir) . '.htaccess';

			// If the folder doesn't exist, create it
			if (!file_exists($htaccess_dir)) {
				wp_mkdir_p($htaccess_dir);
			}

			if (!file_exists($private_dir)) {
				wp_mkdir_p($private_dir);
			}

			$marker = 'Tainacan wp_upload_dir/tainacan rules'; // Marker name for identification
			$rules = array(
				'# Prevent direct access to files',
				'Order deny,allow',
				'Deny from all'
			); // Rules to be added

			// Add rules to the .htaccess file
			insert_with_markers($htaccess_file, $marker, $rules);

			$marker = 'Tainacan Items Rules';
			$rules = array(
				'RewriteEngine On',
				'# Prevent private files access',
				'RewriteRule ^_x_\d+/.+$ - [R=404,NC,L]'
			); // Rules to be added

			$rules = array(
				'RewriteEngine On',
				'Options -MultiViews',
				'# 1. Prevent private files access _x_ID_NUMBER',
				'RewriteRule ^(.*/)?_x_\d+/.+$ - [F,L]',
				'# 2. All access files pass to WordPress',
				'RewriteCond %{REQUEST_FILENAME} !-f',
				'RewriteCond %{REQUEST_FILENAME} !-d',
				'RewriteRule ^ /index.php [L,QSA]',
				'# 3. Do not let browsers sniff item files as HTML',
				'<IfModule mod_headers.c>',
				'Header set X-Content-Type-Options "nosniff"',
				'</IfModule>'
			);

			insert_with_markers($private_htaccess_file, $marker, $rules);
		}
	}

}
