<?php

namespace Tainacan;

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

/**
 * Handles media functionality for Tainacan.
 *
 * Provides methods for managing images, attachments, and media-related features
 * including custom image sizes, attachment pages, and content indexing.
 *
 * @since 0.1.0
 */
class Media {
	use \Tainacan\Traits\Singleton_Instance;

	/**
	 * Current file name being processed.
	 *
	 * @since 0.1.0
	 *
	 * @var string|null
	 */
	private static $file_name = null;

	/**
	 * Base URL slug for attachment HTML pages.
	 *
	 * @since 0.1.0
	 *
	 * @var string
	 */
	private $attachment_html_url_base = 'tainacan_attachment_html';

	/**
	 * Meta key for document content indexing.
	 *
	 * @since 0.1.0
	 *
	 * @var string
	 */
	public static $content_index_meta = 'document_content_index';

	/**
	 * Meta key for document content last index metadata.
	 *
	 * @since 1.0.0
	 *
	 * @var string
	 */
	public static $content_index_last = 'document_content_last_index';

	/** Default maximum document content index length in characters. */
	public const DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS_DEFAULT = 200000;

	/** Maximum allowed document content index length setting in characters. */
	public const DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS_LIMIT = 2000000;

	/**
	 * Whether automatic PDF text extraction is enabled.
	 *
	 * @return bool
	 */
	public static function is_index_pdf_content_enabled() {
		if ( defined( 'TAINACAN_INDEX_PDF_CONTENT' ) ) {
			return true === TAINACAN_INDEX_PDF_CONTENT;
		}

		return (bool) get_option( 'tainacan_option_index_pdf_content', false );
	}

	/**
	 * Whether BlurHash placeholders are generated and decoded.
	 *
	 * Define TAINACAN_DISABLE_BLURHASH as true in wp-config.php to turn them off.
	 * That constant is a hard off: themes and plugins cannot re-enable BlurHash with
	 * the tainacan-enable-image-blurhash filter. The filter only applies when the
	 * constant is not set to true.
	 *
	 * @since 1.4
	 *
	 * @return bool
	 */
	public static function is_image_blurhash_enabled() {
		if ( defined( 'TAINACAN_DISABLE_BLURHASH' ) && true === TAINACAN_DISABLE_BLURHASH ) {
			return false;
		}

		/**
		 * Filters whether BlurHash placeholders are generated and decoded.
		 *
		 * Ignored when TAINACAN_DISABLE_BLURHASH is true.
		 *
		 * @since 1.4
		 *
		 * @param bool $enabled Whether BlurHash is enabled. Default true.
		 */
		return (bool) apply_filters( 'tainacan-enable-image-blurhash', true );
	}

	/**
	 * Configured maximum document content index length in characters.
	 *
	 * @return int
	 */
	public static function get_document_content_index_max_characters() {
		if ( defined( 'TAINACAN_DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS' ) ) {
			return min(
				max( 1, (int) TAINACAN_DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS ),
				self::DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS_LIMIT
			);
		}

		$value = (int) get_option(
			'tainacan_option_document_content_index_max_characters',
			self::DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS_DEFAULT
		);

		if ( $value <= 0 ) {
			return self::DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS_DEFAULT;
		}

		return min( $value, self::DOCUMENT_CONTENT_INDEX_MAX_CHARACTERS_LIMIT );
	}

	/**
	 * Truncates document content to the configured maximum length before storage.
	 *
	 * @param mixed $content Raw document content.
	 *
	 * @return array {
	 *     @type mixed  $content       Content ready for storage.
	 *     @type bool   $was_truncated Whether the content was cropped.
	 * }
	 */
	public static function prepare_document_content_index_for_storage( $content ) {
		if ( ! is_string( $content ) ) {
			return [
				'content'       => $content,
				'was_truncated' => false,
			];
		}

		$max_characters = self::get_document_content_index_max_characters();

		if ( mb_strlen( $content, 'UTF-8' ) <= $max_characters ) {
			return [
				'content'       => $content,
				'was_truncated' => false,
			];
		}

		return [
			'content'       => mb_substr( $content, 0, $max_characters, 'UTF-8' ),
			'was_truncated' => true,
		];
	}

	/**
	 * Cleans extracted document content before it is returned or stored.
	 *
	 * Intended for automatic extraction only; manual edits should not pass through this.
	 *
	 * @param string $content Raw extracted text.
	 *
	 * @return string
	 */
	public static function sanitize_document_content_index_text( $content ) {
		if ( ! is_string( $content ) || $content === '' ) {
			return $content;
		}

		$content = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $content ) ?? $content;
		$content = str_replace( [ "\r\n", "\r" ], "\n", $content );
		$content = preg_replace( '/[ \t]+/u', ' ', $content ) ?? $content;
		$content = preg_replace( "/\n{3,}/", "\n\n", $content ) ?? $content;
		$content = trim( $content );

		/**
		 * Filters sanitized document content index text after automatic extraction cleanup.
		 *
		 * @param string $content Sanitized content.
		 */
		return (string) apply_filters( 'tainacan_sanitize_document_content_index', $content );
	}

	/**
	 * Human-readable warning when document content was truncated.
	 *
	 * @return string
	 */
	public static function get_document_content_index_truncation_warning_message() {
		return sprintf(
			/* translators: %s: maximum document content length in characters, formatted with thousands separators */
			__( 'The document content exceeded the maximum size (%s characters) and was truncated.', 'tainacan' ),
			number_format_i18n( self::get_document_content_index_max_characters() )
		);
	}

	/**
	 * Initializes the media functionality.
	 *
	 * Sets up rewrite rules, query vars, and image sizes for Tainacan media handling.
	 *
	 * @since 0.1.0
	 *
	 * @return void
	 */
	protected function init() {
		add_action( 'init', [$this, 'add_attachment_page_rewrite_rule'] );

		add_filter( 'query_vars', [$this, 'attachment_page_add_var'] );
		add_action( 'template_redirect', [$this, 'attachment_page'] );

		add_action( 'after_setup_theme', [$this, 'add_image_sizes'] );
		add_filter( 'image_size_names_choose', [$this, 'add_image_sizes_to_admin'] );
	}

	/**
	 * Registers custom image sizes for Tainacan.
	 *
	 * @since 0.1.0
	 *
	 * @return void
	 */
	public function add_image_sizes() {
        add_image_size( 'tainacan-small', 40, 40, true );
        add_image_size( 'tainacan-medium', 275, 275, true );
        add_image_size( 'tainacan-medium-full', 205, 1500 );
        add_image_size( 'tainacan-large-full', 480, 860 );
    }

	/**
	 * Adds custom image sizes to the admin interface.
	 *
	 * @since 0.1.0
	 *
	 * @param array $sizes Existing image size options.
	 * @return array Modified image size options.
	 */
    public function add_image_sizes_to_admin( $sizes ) {
        return array_merge( $sizes, array(
            'tainacan-small'       => __( 'Tainacan small (40x40 - cropped)', 'tainacan' ),
            'tainacan-medium'      => __( 'Tainacan medium (275x275 - cropped)', 'tainacan' ),
            'tainacan-medium-full' => __( 'Tainacan medium full (205x1500 - not cropped)', 'tainacan' ),
            'tainacan-large-full'  => __( 'Tainacan large full (480x860 - not cropped)', 'tainacan' )
        ) );
    }

	/**
	 * Adds rewrite rule for attachment HTML pages.
	 *
	 * @since 0.1.0
	 *
	 * @return void
	 */
	public function add_attachment_page_rewrite_rule() {
		add_rewrite_rule(
			'^' . $this->attachment_html_url_base . '/([0-9]+)/?',
			'index.php?tainacan_attachment_page=$matches[1]',
			'top'
		);
	}

	/**
	 * Gets the CSS styles for media attachment pages.
	 *
	 * @since 1.0.0
	 *
	 * @return string CSS content for media attachment pages.
	 */
	private static function get_media_page_css() {
		return 'body:not([class]){ 
			margin: auto; 
			display: flex;
			flex-direction: column; 
			align-items: center; 
			justify-content: center; 
			width: 100%;
			height: 100%;
		}
		body:not([class]) > img {
			width: auto;
		}
		body:not([class]) > iframe {
			width: 100%;
			height: 100%;
			min-height: 80vh;
			border: none;
		}
		body:not([class]) > video {
			width: 100%;
			height: auto;
			min-height: 54px;
			max-height: 100%;
		}
		body:not([class]) > audio {
			width: 100%;
			height: auto;
			min-height: 38px;
			max-height: 100%;
		}
		body:not([class]) > a,
		body:not([class]) > p {
			z-index: 99;
			padding: 1rem 4.33337vw;
			background: white;
			border-radius: 3px;
			word-wrap: break-word;
		}';
	}

	/**
	 * Adds inline CSS for media attachment pages. (Too small to be a separate file)
	 *
	 * @since 0.1.0
	 *
	 * @return void
	 */
	public function add_css() {
		// Register a minimal style handle and add inline CSS
		wp_register_style( 'tainacan-media-page', false, array(), TAINACAN_VERSION );
		wp_enqueue_style( 'tainacan-media-page' );
		wp_add_inline_style( 'tainacan-media-page', self::get_media_page_css() );
	}

	public function attachment_page_add_var($vars) {
		$vars[] = 'tainacan_attachment_page';
		return $vars;
	}

	private function flush_buffers(){
		if( ob_get_level() > 0 ) {
			ob_flush();
		}
		// flush();
	}

	private function get_file_name_from_url($url) {
		$response = wp_remote_head($url);
		if (!is_wp_error($response)) {
			$headers = wp_remote_retrieve_headers($response);
			if (isset($headers['content-disposition'])) {
				if (preg_match('/filename="([^"]+)"/', $headers['content-disposition'], $matches)) {
					return $matches[1];
				}
			}
		}
		return $this->get_file_name_from_url_path($url);
	}

	/**
	 * File name from the path of a URL, without its query string or fragment.
	 *
	 * @param string $url
	 * @return string The last path segment, or 'file' when the path has none.
	 */
	private function get_file_name_from_url_path($url) {
		$name = rawurldecode( wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );
		return '' === $name ? 'file' : $name;
	}

	/**
	 * Insert an attachment from an URL address.
	 *
	 * @param  String $url
	 * @param  Int    $post_id (optional) the post this attachement should be attached to. empty for none
	 * @return Int|false    Attachment ID. False on failure
	 */
	public function insert_attachment_from_url($url, $post_id = null) {
		try {
			$filename = $this->save_remote_file($url);

			if( !file_exists($filename) ) {
				return false;
			}
			$this->flush_buffers();
			$file = file_get_contents($filename);

			if (false === $file) {
				return false;
			}

			return $this->insert_attachment_from_blob($file, $this->get_file_name_from_url($url), $post_id);
		} catch (\Exception $e) {
			error_log($e);
			return false;
		}

	}

	/**
	 * Insert an attachment from a local file.
	 *
	 * @param  String $filename The path to the file
	 * @param  Int    $post_id (optional) the post this attachement should be attached to. empty for none
	 * @return Int|false    Attachment ID. False on failure
	 */
	public function insert_attachment_from_file($filename, $post_id = null) {

		if( !file_exists($filename) || !is_file($filename) ) {
			return false;
		}
		$this->flush_buffers();
		return $this->insert_attachment_from_blob(file_get_contents($filename), basename($filename), $post_id);

	}

	/**
	 * Avoid memory overflow problems with large files (Exceeded maximum memory limit of PHP)
	 *
	 * @param $url
	 * @return string the file path
	 */
	public function save_remote_file($url) {
		// Include file.php
		require_once( ABSPATH . 'wp-admin/includes/file.php' );

		$filename = \download_url($url, 900);
		if( is_wp_error($filename) ) {
			throw new \Exception( "[save_remote_file]:" . esc_html( implode( "\n", $filename->get_error_messages() ) ) );
		}
		return $filename;
	}


	/**
	 * Whether fileinfo cannot tell what a file is.
	 *
	 * wp_check_filetype_and_ext() accepts content that fileinfo reports as
	 * application/octet-stream under any application/*, video/* or audio/*
	 * extension. A file that starts with an HTML tag and ends in binary bytes
	 * passes it as .3gp, .mp4 or .pdf, and a browser that gets it without a
	 * Content-Type can render it as HTML on the site's origin. A file that
	 * fileinfo does identify starts with its format's signature, so a browser
	 * does not sniff it as HTML.
	 *
	 * Without fileinfo, wp_check_filetype_and_ext() does not check the contents
	 * of non-image files at all, so only images, confirmed from their own
	 * header, count as identified.
	 *
	 * @param string $path    File path.
	 * @param string $type    MIME type the file will be stored as, from its extension.
	 * @param string $context Where the file comes from: 'submission' or 'blob'.
	 * @return bool True when the file must be rejected.
	 */
	public function is_unidentified_content( $path, $type, $context ) {
		if ( 'application/octet-stream' === $type ) {
			return false;
		}

		$real_mime = false;
		if ( extension_loaded( 'fileinfo' ) ) {
			$finfo     = finfo_open( FILEINFO_MIME_TYPE );
			$real_mime = $finfo ? finfo_file( $finfo, $path ) : false;
		}
		if ( ! $real_mime && 0 === strpos( $type, 'image/' ) ) {
			$real_mime = wp_get_image_mime( $path );
		}

		if ( $real_mime && 'application/octet-stream' !== $real_mime ) {
			return false;
		}

		/**
		 * Filters whether to store a file whose contents fileinfo does not recognize.
		 *
		 * Allowing it lets a file with HTML content be stored under a media or
		 * document extension. Enable it only for formats the server's libmagic
		 * does not know, and only when the uploads are served with
		 * X-Content-Type-Options: nosniff.
		 *
		 * @param bool   $allow   Whether to store the file. Default false.
		 * @param string $path    File path.
		 * @param string $type    MIME type from the file's extension.
		 * @param string $context Where the file comes from: 'submission' or 'blob'.
		 */
		return ! apply_filters( 'tainacan-allow-unidentified-file-contents', false, $path, $type, $context );
	}

	/**
	 * Extension for a file whose name has none that is allowed, taken from its contents.
	 *
	 * Only images (not SVG), audio, video and PDF get one, so the result can
	 * never name an HTML, SVG or script file. Contents that fileinfo cannot
	 * identify get none.
	 *
	 * @param string $path File path.
	 * @return string|false Extension allowed for the current user, or false.
	 */
	private function get_extension_from_contents( $path ) {
		$mime = false;
		if ( extension_loaded( 'fileinfo' ) ) {
			$finfo = finfo_open( FILEINFO_MIME_TYPE );
			$mime  = $finfo ? finfo_file( $finfo, $path ) : false;
		}
		if ( ! $mime || 'application/octet-stream' === $mime ) {
			$mime = wp_get_image_mime( $path );
		}

		if ( ! $mime || 'image/svg+xml' === $mime || ! preg_match( '~^(image|audio|video)/|^application/pdf$~', $mime ) ) {
			return false;
		}

		foreach ( get_allowed_mime_types() as $extensions => $type ) {
			if ( $type === $mime ) {
				return strtok( $extensions, '|' );
			}
		}

		return false;
	}

	/**
	 * Check blob contents against the file name before writing to uploads.
	 *
	 * @param string|resource $blob     File contents.
	 * @param string          $filename File name, including extension.
	 * @return string|false Sanitized file name on success, false when the contents do not match an allowed type.
	 */
	private function validate_attachment_blob_contents( $blob, $filename ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';

		$filename = sanitize_file_name( $filename );
		if ( '' === $filename ) {
			return false;
		}

		$tmp_file = wp_tempnam( $filename );
		if ( ! $tmp_file ) {
			return false;
		}

		if ( is_resource( $blob ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Copy the blob stream into a local temp file for the type check.
			$tmp_handle = fopen( $tmp_file, 'wb' );
			if ( false === $tmp_handle ) {
				wp_delete_file( $tmp_file );
				return false;
			}
			stream_copy_to_stream( $blob, $tmp_handle );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the temp file written above.
			fclose( $tmp_handle );
			if ( stream_get_meta_data( $blob )['seekable'] ) {
				rewind( $blob );
			}
		} elseif ( is_string( $blob ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Write a local temp file so the type check can read the blob from disk.
			if ( false === file_put_contents( $tmp_file, $blob ) ) {
				wp_delete_file( $tmp_file );
				return false;
			}
		} else {
			wp_delete_file( $tmp_file );
			return false;
		}

		$checked = wp_check_filetype_and_ext( $tmp_file, $filename );
		if ( empty( $checked['ext'] ) ) {
			$extension = $this->get_extension_from_contents( $tmp_file );
			if ( $extension ) {
				// Sanitizing again turns a middle extension that is not allowed, such as .php, into .php_.
				$filename = sanitize_file_name( $filename . '.' . $extension );
				$checked  = wp_check_filetype_and_ext( $tmp_file, $filename );
			}
		}
		$unidentified = ! empty( $checked['type'] ) && $this->is_unidentified_content( $tmp_file, $checked['type'], 'blob' );
		wp_delete_file( $tmp_file );

		if ( empty( $checked['ext'] ) || empty( $checked['type'] ) || $unidentified ) {
			return false;
		}

		if ( ! empty( $checked['proper_filename'] ) ) {
			return sanitize_file_name( $checked['proper_filename'] );
		}

		return $filename;
	}

	/**
	 * Insert an attachment from an URL address.
	 *
	 * @param  blob $blob bitstream of the attachment
	 * @param  String $filename The filename that will be created
	 * @param  Int    $post_id (optional) the post this attachement should be attached to. empty for none
	 * @return Int|false    Attachment ID. False on failure
	 */
	public function insert_attachment_from_blob($blob, $filename, $post_id = null) {

		// get_pdf_cover() and the tainacan-extract-pdf-cover filter may return an image object, not bytes.
		if ( $blob instanceof \Imagick ) {
			$blob = $blob->getImageBlob();
		} elseif ( is_object( $blob ) && method_exists( $blob, '__toString' ) ) {
			$blob = (string) $blob;
		}

		$validated_filename = $this->validate_attachment_blob_contents( $blob, $filename );
		if ( false === $validated_filename ) {
			return false;
		}
		$filename = $validated_filename;

		do_action('tainacan-pre-insert-attachment', $blob, $filename, $post_id);

		$upload = wp_upload_bits( $filename, null, $blob );
		if( !empty( $upload['error'] ) ) {
			return false;
		}

		if( @filesize($upload['file']) == 0 && is_resource($blob) ){
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Copy an open stream into the empty uploaded file. WP_Filesystem::put_contents() cannot take that stream.
			$file_wordpress_stream = fopen( $upload['file'], 'r+');
			stream_copy_to_stream($blob, $file_wordpress_stream);

			if( file_exists(self::$file_name) ) {
				wp_delete_file(self::$file_name);
			}
		}

		$file_path = $upload['file'];
		$file_name = basename( $file_path );
		$file_type = wp_check_filetype( $file_name, null );
		$attachment_title = sanitize_file_name( pathinfo( $file_name, PATHINFO_FILENAME ) );
		$wp_upload_dir = wp_upload_dir();

		$guid = \str_replace($wp_upload_dir['basedir'], '', $file_path);
		$guid = $wp_upload_dir['baseurl'] .  $guid;

		$post_info = array(
			'guid'				=> $guid,
			'post_mime_type'	=> $file_type['type'],
			'post_title'		=> $attachment_title,
			'post_content'		=> '',
			'post_status'		=> 'inherit',
		);

		// Create the attachment
		$attach_id = wp_insert_attachment( $post_info, $file_path, $post_id );

		// Include image.php
		require_once( ABSPATH . 'wp-admin/includes/image.php' );
		require_once( ABSPATH . 'wp-admin/includes/media.php' );

		// Define attachment metadata
		$attach_data = wp_generate_attachment_metadata( $attach_id, $file_path );

		// Assign metadata to attachment
		wp_update_attachment_metadata( $attach_id,  $attach_data );

		do_action('tainacan-post-insert-attachment', $attach_id,  $attach_data, $post_id);

		return $attach_id;
	}

	/**
	 * Add support to get mime type content even when mime_content_type function is not available
	 * @param  string $filename The file name to check the mime type
	 * @return string mime type           @see \mime_content_type()
	 */
	function get_mime_content_type( $filename ){
		if (function_exists( 'mime_content_type' )) {
			return mime_content_type($filename);
		} else if( function_exists( 'finfo_open' ) ) {
			$finfo = finfo_open( FILEINFO_MIME_TYPE );
			$mime_type = finfo_file( $finfo, $filename );
			finfo_close( $finfo );
			return $mime_type;
		}
		$filetypes = \wp_check_filetype($filename);
		return isset($filetypes['type']) && $filetypes['type'] != false ? $filetypes['type'] : '';
	}

	/**
	 * Normalizes a list of MIME types.
	 *
	 * @param mixed $mime_types Array of MIME types.
	 * @return array
	 */
	public function normalize_mime_types( $mime_types ) {
		if ( ! is_array( $mime_types ) ) {
			return array();
		}

		$normalized = array();
		foreach ( $mime_types as $mime_type ) {
			if ( ! is_string( $mime_type ) ) {
				continue;
			}

			$mime_type = sanitize_mime_type( strtolower( trim( $mime_type ) ) );
			if ( $mime_type !== '' ) {
				$normalized[] = $mime_type;
			}
		}

		return array_values( array_unique( $normalized ) );
	}

	/**
	 * Extract an image from the first page of a pdf file
	 *
	 * @param  string $filepath The pdf filepath in the server
	 * @return blob           bitstream of the image in jpg format
	 */
	public function get_pdf_cover($filepath) {
		$blob = apply_filters('tainacan-extract-pdf-cover', null, $filepath);
		if ($blob) {
			return $blob;
		}

		if (!class_exists('\Imagick')) {
			return null;
		}

		if ( $this->get_mime_content_type($filepath) != 'application/pdf') {
			return null;
		}

		if ( !is_readable( realpath($filepath) ) ) {
			return null;
		}

		try {
			register_shutdown_function(array($this, 'shutdown_function'));
			$this->THROW_EXCPTION_ON_FATAL_ERROR = true;
			$imagick = new \Imagick();
			$imagick->setResolution(72,72);
			$imagick->readImage($filepath . '[0]');
			$imagick->setImageFormat('jpg');
			$imagick->getImageBlob();
			$imagick = $imagick->mergeImageLayers(\Imagick::LAYERMETHOD_FLATTEN);
			return $imagick;
		} catch(\Exception $e) {
			return null;
		} catch (\Error $ex) {
			return null;
		} finally {
			// A caught failure is not fatal, so shutdown_function() must not throw because of it.
			$this->THROW_EXCPTION_ON_FATAL_ERROR = false;
		}
	}

	/**
	 * Returns HTML for an attachment cover image.
	 *
	 * Cascade: attachment featured image → WordPress generated image → empty string.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $size          Image size. Default 'large'.
	 * @param bool   $wrap_in_link  Whether to wrap the image in a link to the attachment file.
	 * @return string
	 */
	public function get_attachment_cover_html( $attachment_id, $size = 'large', $wrap_in_link = false ) {
		$attachment_id = absint( $attachment_id );
		if ( ! $attachment_id ) {
			return '';
		}

		$cover = get_the_post_thumbnail( $attachment_id, $size );
		if ( empty( $cover ) ) {
			$cover = wp_get_attachment_image( $attachment_id, $size, false );
		}

		if ( empty( $cover ) ) {
			return '';
		}

		if ( ! $wrap_in_link ) {
			return $cover;
		}

		$url = wp_get_attachment_url( $attachment_id );
		if ( ! $url ) {
			return $cover;
		}

		return sprintf( '<a class="tainacan-media-cover" href="%s" target="blank">%s</a>', esc_url( $url ), $cover );
	}

	/**
	 * Returns HTML for an item document cover image.
	 *
	 * Cascade: item featured image → attachment cover → empty string.
	 *
	 * @param int    $item_id      Item ID.
	 * @param string $size         Image size. Default 'large'.
	 * @param bool   $wrap_in_link Whether to wrap the image in a link to the document file.
	 * @return string
	 */
	public function get_item_document_cover_html( $item_id, $size = 'large', $wrap_in_link = false ) {
		$item_id = absint( $item_id );
		if ( ! $item_id ) {
			return '';
		}

		$cover = get_the_post_thumbnail( $item_id, $size );
		if ( empty( $cover ) ) {
			$document_id = tainacan_get_the_document_raw( $item_id );
			return is_numeric( $document_id ) ? $this->get_attachment_cover_html( (int) $document_id, $size, $wrap_in_link ) : '';
		}

		if ( ! $wrap_in_link ) {
			return $cover;
		}

		$document_id = tainacan_get_the_document_raw( $item_id );
		$url = is_numeric( $document_id ) ? wp_get_attachment_url( (int) $document_id ) : '';
		if ( ! $url ) {
			return $cover;
		}

		return sprintf( '<a class="tainacan-media-cover" href="%s" target="blank">%s</a>', esc_url( $url ), $cover );
	}

	private $THROW_EXCPTION_ON_FATAL_ERROR = false;
	public function shutdown_function() {
		if( $this->THROW_EXCPTION_ON_FATAL_ERROR )
			throw new \Exception("fatal error");
	}

	/**
	 * Extract textual content from a PDF file
	 *
	 * @param string   $file    Absolute path to the PDF file.
	 * @param int|null $item_id Optional item ID for filters.
	 *
	 * @return string|bool|null Extracted text, false on failure, null when not a PDF, or a boolean when a filter handles extraction.
	 */
	public function extract_pdf_content( $file, $item_id = null ) {

		if ( ! $file || ! \file_exists( $file ) ) {
			return false;
		}

		if ( $this->get_mime_content_type( $file ) != 'application/pdf' ) {
			return null;
		}

		$alternate = apply_filters( 'tainacan-index-pdf', null, $file, $item_id );
		if ( ! \is_null( $alternate ) ) {
			return self::normalize_extracted_pdf_content( $alternate );
		}

		try {
			$parser = new \Smalot\PdfParser\Parser();
			$content = $parser->parseFile( $file )->getText();

			$wp_charset = get_bloginfo( 'charset' );
			$content_charset = mb_detect_encoding( $content, [ 'UTF-8', 'ISO-8859-1', 'Windows-1252' ], true );
			if ( $content_charset ) {
				$content = mb_convert_encoding( $content, $wp_charset, $content_charset );
			}

			return self::normalize_extracted_pdf_content( $content );
		} catch ( \Exception $e ) {
			error_log( 'Caught exception: ' . $e->getMessage() . "\n" );
			return false;
		}
	}

	/**
	 * Validates and sanitizes extracted PDF text before it is returned or stored.
	 *
	 * @param mixed $content Raw extraction result.
	 *
	 * @return string|bool|null|false
	 */
	private static function normalize_extracted_pdf_content( $content ) {
		if ( $content === false || $content === null ) {
			return $content;
		}

		if ( ! is_string( $content ) ) {
			return $content;
		}

		if ( ! Pdf_Extracted_Text_Quality::is_usable( $content ) ) {
			return false;
		}

		return self::sanitize_document_content_index_text( $content );
	}

	/**
	 * Clears stored document content index metadata for an item.
	 *
	 * @param int $item_id The item ID.
	 *
	 * @return bool
	 */
	public function clear_document_content_index( $item_id ) {
		delete_post_meta( $item_id, SELF::$content_index_meta );
		delete_post_meta( $item_id, SELF::$content_index_last );
		return true;
	}

	/**
	 * Stores document content index metadata, cropping when above the configured limit.
	 *
	 * @param string $content Document content.
	 * @param int    $item_id Item ID.
	 *
	 * @return bool Whether the content was truncated.
	 */
	private function store_document_content_index( $content, $item_id ) {
		$prepared = self::prepare_document_content_index_for_storage( $content );

		update_post_meta( $item_id, self::$content_index_meta, $prepared['content'] );
		delete_post_meta( $item_id, self::$content_index_last );

		return $prepared['was_truncated'];
	}

	/**
	 * Stores text document content in the document content index for search.
	 *
	 * @param string $content The text document content.
	 * @param int    $item_id The item ID.
	 *
	 * @return bool
	 */
	public function index_text_document_content( $content, $item_id ) {
		if ( $content === null || $content === '' ) {
			return $this->clear_document_content_index( $item_id );
		}

		$this->store_document_content_index( $content, $item_id );

		return true;
	}

	public function index_pdf_content($file, $item_id) {

		if ($file == null) {
			return $this->clear_document_content_index( $item_id );
		}

		if ( ! self::is_index_pdf_content_enabled() ) {
			return;
		}

		if ( ! \file_exists($file) ) {
			return false;
		}

		if ( $this->get_mime_content_type($file) != 'application/pdf') {
			return null;
		}

		// Check if file has changed since last indexing
		$stored_file_info = get_post_meta($item_id, SELF::$content_index_last, true);
		
		// Get current file information with error handling
		$current_file_name = basename($file);
		$current_file_size = filesize($file);
		$current_mod_time = filemtime($file);
		
		// Validate file information
		if ($current_mod_time === false || $current_file_size === false) {
			// If we can't get file info, proceed with indexing to be safe
			error_log("Tainacan: Could not get file metadata for {$file} to make sure it has changed, proceeding with indexing anyways.");
		} else {
			// If file hasn't changed, skip re-indexing
			if (is_array($stored_file_info) && 
				isset($stored_file_info['file_name']) && 
				isset($stored_file_info['mod_time']) &&
				isset($stored_file_info['file_size']) &&
				$stored_file_info['file_name'] === $current_file_name && 
				$stored_file_info['mod_time'] === $current_mod_time &&
				$stored_file_info['file_size'] === $current_file_size) {
				return true;
			}
		}

		$content = $this->extract_pdf_content( $file, $item_id );

		if ( $content === false || $content === null ) {
			if ( $content === false ) {
				$this->clear_document_content_index( $item_id );
			}
			return $content;
		}

		if ( ! is_string( $content ) ) {
			return $content;
		}

		$this->store_document_content_index( $content, $item_id );

		// Store file metadata for future change detection (only if we have valid data)
		if ($current_mod_time !== false && $current_file_size !== false) {
			$file_info = array(
				'file_name' => $current_file_name,
				'mod_time' => $current_mod_time,
				'file_size' => $current_file_size
			);
			update_post_meta( $item_id, SELF::$content_index_last, $file_info );
		}

		return true;
	}

	/**
	 * Returns the URL of the viewer used to display an attachment (for example, in the gallery lightbox).
	 *
	 * Integrations may replace the URL with the `tainacan-get-attachment-html-url` filter.
	 * The value is printed inside HTML attributes (src="..."), so it is escaped with esc_url().
	 * If the filter returns something that is not a string, or that esc_url() rejects
	 * (for example, a javascript: URL), the default Tainacan viewer URL is used.
	 *
	 * A replacement URL must not expose a file the current user cannot read.
	 * Core does not re-validate replacement URLs.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string Escaped viewer URL.
	 */
	public function get_attachment_html_url($attachment_id) {
		$attachment_id = (int) $attachment_id;
		$default_url   = site_url( $this->attachment_html_url_base . '/' . $attachment_id );

		/**
		 * Filters the attachment viewer URL used by the media gallery lightbox.
		 *
		 * The returned URL must not expose a file the current user cannot read.
		 * Core does not re-validate it.
		 *
		 * @param string $url           Default Tainacan attachment viewer URL.
		 * @param int    $attachment_id Attachment ID.
		 */
		$url = apply_filters( 'tainacan-get-attachment-html-url', $default_url, $attachment_id );

		$escaped_url = is_string( $url ) ? esc_url( $url ) : '';

		if ( $escaped_url === '' ) {
			return esc_url( $default_url );
		}

		return $escaped_url;
	}

	public function attachment_page() {
		$att_id = get_query_var('tainacan_attachment_page');
		
		if ( ! $att_id ) {
			return; // continue normal execution
		}
		
		$attachment = get_post($att_id);

		if ( $attachment instanceof \WP_Post && $attachment->post_type == 'attachment' ) {
			$parent = $attachment->post_parent;

			$item = \Tainacan\Repositories\Items::get_instance()->fetch( (int) $parent );

			if ( $item instanceof \Tainacan\Entities\Item ) {

				if ( ! $item->can_read() ) {

					http_response_code(401);
					die;

				}

			} else {
				http_response_code(404);
				die;
			}

		} else {
			http_response_code(404);
			die;
		}

		$output = '';

		if ( wp_attachment_is_image($att_id) ) {

			$img = wp_get_attachment_image($attachment->ID, 'large');
			$output .= $img;

		} else {
			$this->add_css();
			wp_print_styles('tainacan-media-page');

			$url = wp_get_attachment_url($att_id);

			$tainacan_embed = \Tainacan\Embed::get_instance();
			$embed = $tainacan_embed->embed( $url );

			if ( esc_url($embed) == esc_url($url) ) {
				$output .= sprintf("<a href='%s' target='blank'>%s</a>", $url, $url);
			} else {
				$output .= $embed;
			}

		}

		echo wp_kses( $output, wp_kses_allowed_html('tainacan_content') );

		exit();

	}

	public function get_default_image_blurhash() {
		return apply_filters('tainacan-default-image-blurhash', "V4P?:h00Rj~qM{of%MRjWBRjD%%MRjayofj[%M-;RjRj");
	}

	public function get_image_blurhash($file_path, $width, $height) {
		if ( ! self::is_image_blurhash_enabled() ) {
			return $this->get_default_image_blurhash();
		}

		try {
			if (
				!function_exists('imagecreatefromstring') ||
				!(version_compare(PHP_VERSION, '7.2.0') >= 0) ||
				!$image = @imagecreatefromstring(file_get_contents($file_path))
			) {
				return $this->get_default_image_blurhash();
			}
			if($image == false) {
				return $this->get_default_image_blurhash();
			}

			$max_width = 90;
			if( $width > $max_width ) {
				$image = imagescale($image, $max_width);
				$width = imagesx($image);
				$height = imagesy($image);
			}
			
			$pixels = [];
			for ($y = 0; $y < $height; ++$y) {
				$row = [];
				for ($x = 0; $x < $width; ++$x) {
					$index = imagecolorat($image, $x, $y);
					$colors = imagecolorsforindex($image, $index);
					$row[] = [$colors['red'], $colors['green'], $colors['blue']];
				}
				$pixels[] = $row;
			}
			$components_x = 5;
			$components_y = 4;
			$blurhash = \kornrunner\Blurhash\Blurhash::encode($pixels, $components_x, $components_y);
			return $blurhash;
		} catch (\Throwable $e) {
			return $this->get_default_image_blurhash();
		}
	}

}
