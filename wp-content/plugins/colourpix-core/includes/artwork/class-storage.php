<?php
/**
 * Protected artwork storage.
 *
 * Phase 1 section 3.2.5: artwork is never reachable without authorisation.
 * These are customers' print-ready files — unreleased packaging designs,
 * which is commercially sensitive material for the people who sent them.
 *
 * Defence is layered, because any single layer can be missed on a given host:
 *
 *  1. Preferably stored OUTSIDE the web root. Define COLOURPIX_ARTWORK_DIR in
 *     wp-config.php and nothing below the document root exists to serve.
 *  2. Otherwise under uploads, with .htaccess and web.config denying access.
 *  3. Either way, a random per-order directory and a random stored filename,
 *     so a guessed or leaked path is not enough and directory listing yields
 *     nothing useful.
 *  4. Delivery only ever through an authenticated PHP endpoint.
 *
 * NGINX SERVES NO .htaccess. On nginx, layer 2 does nothing, and either
 * layer 1 or an explicit location block is required:
 *
 *     location ^~ /wp-content/uploads/colourpix-artwork/ { deny all; }
 *
 * `wp colourpix status` reports which layer is actually in force.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Artwork;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes artwork files.
 */
final class Storage {

	public const DIRECTORY = 'colourpix-artwork';

	/**
	 * Provisional limits pending U7.
	 *
	 * These are defaults chosen to be safe, not policy. U7 settles accepted
	 * formats, size limits, malware scanning and retention; until then the
	 * filters below let a site adjust without editing the plugin.
	 */
	private const DEFAULT_MAX_BYTES = 26214400; // 25MB.

	/**
	 * Extension to expected MIME types. A file must satisfy both.
	 *
	 * @return array<string,array<int,string>>
	 */
	public static function accepted_types(): array {
		return (array) apply_filters(
			'colourpix_artwork_accepted_types',
			array(
				'pdf' => array( 'application/pdf' ),
				'ai'  => array( 'application/pdf', 'application/postscript', 'application/illustrator' ),
				'eps' => array( 'application/postscript', 'image/x-eps', 'application/eps' ),
				'png' => array( 'image/png' ),
				'jpg' => array( 'image/jpeg' ),
				'jpeg' => array( 'image/jpeg' ),
				'tif' => array( 'image/tiff' ),
				'tiff' => array( 'image/tiff' ),
			)
		);
	}

	/**
	 * Maximum accepted size in bytes.
	 */
	public static function max_bytes(): int {
		return (int) apply_filters( 'colourpix_artwork_max_bytes', self::DEFAULT_MAX_BYTES );
	}

	/**
	 * Base directory for artwork.
	 */
	public static function base_dir(): string {
		if ( defined( 'COLOURPIX_ARTWORK_DIR' ) && is_string( COLOURPIX_ARTWORK_DIR ) && '' !== COLOURPIX_ARTWORK_DIR ) {
			return rtrim( COLOURPIX_ARTWORK_DIR, '/\\' );
		}

		$uploads = wp_upload_dir();

		return rtrim( $uploads['basedir'], '/\\' ) . '/' . self::DIRECTORY;
	}

	/**
	 * Is storage outside the web root?
	 *
	 * Reported by `wp colourpix status` so nobody has to guess which defence
	 * is actually carrying the weight on a given host.
	 */
	public static function is_outside_web_root(): bool {
		return defined( 'COLOURPIX_ARTWORK_DIR' ) && is_string( COLOURPIX_ARTWORK_DIR ) && '' !== COLOURPIX_ARTWORK_DIR;
	}

	/**
	 * Create the base directory and its guards.
	 *
	 * Safe to call repeatedly; runs on activation and before the first write.
	 */
	public static function ensure(): bool {
		$base = self::base_dir();

		if ( ! wp_mkdir_p( $base ) ) {
			return false;
		}

		if ( self::is_outside_web_root() ) {
			return true;
		}

		$guards = array(
			'.htaccess'  => "# Colourpix artwork. Never served directly.\nRequire all denied\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n",
			'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration>\n  <system.webServer>\n    <authorization>\n      <deny users=\"*\" />\n    </authorization>\n  </system.webServer>\n</configuration>\n",
			'index.php'  => "<?php\n// Silence is golden.\n",
		);

		foreach ( $guards as $filename => $contents ) {
			$path = $base . '/' . $filename;

			if ( ! file_exists( $path ) ) {
				file_put_contents( $path, $contents ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			}
		}

		return true;
	}

	/**
	 * Validate and store an uploaded file.
	 *
	 * @param array<string,mixed> $file  One entry from $_FILES.
	 * @param string              $scope Short label for the owning record,
	 *                                   e.g. 'o1044' for an order or 'q' for
	 *                                   a quote that does not exist yet. Used
	 *                                   only to make directories legible; the
	 *                                   randomness after it does the work.
	 * @return array<string,mixed>|\WP_Error Stored file record, or an error.
	 */
	public static function store( array $file, string $scope ) {
		$error = self::validate( $file );

		if ( is_wp_error( $error ) ) {
			return $error;
		}

		if ( ! self::ensure() ) {
			return new \WP_Error(
				'colourpix_storage_unavailable',
				__( 'We could not store your file. Please try again, or email us.', 'colourpix-core' )
			);
		}

		$original = sanitize_file_name( (string) ( $file['name'] ?? 'artwork' ) );
		$ext      = strtolower( (string) pathinfo( $original, PATHINFO_EXTENSION ) );

		/*
		 * The stored name is generated. The customer's filename is kept only
		 * as a display label, never as a path component — it is attacker
		 * controlled, and path traversal lives in exactly that gap.
		 */
		$stored_name = wp_generate_password( 32, false, false ) . '.' . $ext;
		$sub         = sanitize_key( $scope ) . '-' . wp_generate_password( 12, false, false );
		$directory   = self::base_dir() . '/' . $sub;

		if ( ! wp_mkdir_p( $directory ) ) {
			return new \WP_Error(
				'colourpix_storage_unavailable',
				__( 'We could not store your file. Please try again, or email us.', 'colourpix-core' )
			);
		}

		$destination = $directory . '/' . $stored_name;
		$tmp         = (string) ( $file['tmp_name'] ?? '' );

		$moved = is_uploaded_file( $tmp )
			? move_uploaded_file( $tmp, $destination )
			: false;

		if ( ! $moved ) {
			return new \WP_Error(
				'colourpix_storage_failed',
				__( 'The upload did not complete. Nothing has been saved — please try again.', 'colourpix-core' )
			);
		}

		// Not world-readable where the filesystem honours it.
		@chmod( $destination, 0640 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

		$scan = self::scan( $destination );

		if ( 'infected' === $scan ) {
			wp_delete_file( $destination );

			return new \WP_Error(
				'colourpix_artwork_rejected',
				__( 'We could not accept that file. Please check it and try again, or email us.', 'colourpix-core' )
			);
		}

		return array(
			'path'          => $sub . '/' . $stored_name,
			'original_name' => $original,
			'size'          => (int) ( $file['size'] ?? 0 ),
			'extension'     => $ext,
			'uploaded_at'   => gmdate( 'c' ),
			'scan'          => $scan,
		);
	}

	/**
	 * Validate before anything is written.
	 *
	 * @param array<string,mixed> $file One entry from $_FILES.
	 * @return true|\WP_Error
	 */
	public static function validate( array $file ) {
		$code = (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE );

		if ( UPLOAD_ERR_NO_FILE === $code ) {
			return new \WP_Error( 'colourpix_no_file', __( 'Choose a file to upload.', 'colourpix-core' ) );
		}

		if ( UPLOAD_ERR_INI_SIZE === $code || UPLOAD_ERR_FORM_SIZE === $code ) {
			return new \WP_Error(
				'colourpix_too_large',
				sprintf(
					/* translators: %s: formatted maximum size */
					__( 'That file is larger than the %s limit. Send us a transfer link instead and we will pick it up.', 'colourpix-core' ),
					size_format( self::max_bytes() )
				)
			);
		}

		if ( UPLOAD_ERR_OK !== $code ) {
			return new \WP_Error(
				'colourpix_upload_incomplete',
				__( 'The upload did not complete. Nothing has been saved — please try again.', 'colourpix-core' )
			);
		}

		$size = (int) ( $file['size'] ?? 0 );

		if ( $size <= 0 ) {
			return new \WP_Error( 'colourpix_empty_file', __( 'That file is empty.', 'colourpix-core' ) );
		}

		if ( $size > self::max_bytes() ) {
			return new \WP_Error(
				'colourpix_too_large',
				sprintf(
					/* translators: %s: formatted maximum size */
					__( 'That file is larger than the %s limit. Send us a transfer link instead and we will pick it up.', 'colourpix-core' ),
					size_format( self::max_bytes() )
				)
			);
		}

		$original = sanitize_file_name( (string) ( $file['name'] ?? '' ) );
		$ext      = strtolower( (string) pathinfo( $original, PATHINFO_EXTENSION ) );
		$accepted = self::accepted_types();

		if ( '' === $ext || ! isset( $accepted[ $ext ] ) ) {
			return new \WP_Error(
				'colourpix_wrong_type',
				sprintf(
					/* translators: %s: comma-separated list of accepted extensions */
					__( 'We accept %s. Please export your artwork in one of those formats.', 'colourpix-core' ),
					strtoupper( implode( ', ', array_keys( $accepted ) ) )
				)
			);
		}

		/*
		 * The extension is a claim; the bytes are the evidence. A .pdf that
		 * sniffs as something else is rejected rather than trusted.
		 */
		$tmp = (string) ( $file['tmp_name'] ?? '' );

		if ( '' !== $tmp && function_exists( 'finfo_open' ) && is_readable( $tmp ) ) {
			$finfo = finfo_open( FILEINFO_MIME_TYPE );

			if ( false !== $finfo ) {
				$detected = (string) finfo_file( $finfo, $tmp );
				finfo_close( $finfo );

				if ( '' !== $detected && ! in_array( $detected, $accepted[ $ext ], true ) ) {
					return new \WP_Error(
						'colourpix_type_mismatch',
						__( 'That file does not look like the format its name claims. Please re-export it.', 'colourpix-core' )
					);
				}
			}
		}

		return true;
	}

	/**
	 * Malware scan.
	 *
	 * U7 has not settled what scanner is used, and this plugin does not ship
	 * one. A site attaches its own on `colourpix_artwork_scan`, returning
	 * 'clean' or 'infected'.
	 *
	 * With nothing attached the result is 'not-performed' — NOT 'clean'. The
	 * file is stored and the order proceeds to artwork review, but nothing
	 * anywhere claims it was scanned, and the admin can see that it was not.
	 * Recording an unscanned file as clean is how that fiction ends up in an
	 * audit.
	 *
	 * @param string $path Absolute path to the stored file.
	 */
	private static function scan( string $path ): string {
		$result = apply_filters( 'colourpix_artwork_scan', null, $path );

		if ( 'clean' === $result || 'infected' === $result ) {
			return (string) $result;
		}

		return 'not-performed';
	}

	/**
	 * Absolute path for a stored relative path.
	 *
	 * Resolves and confirms containment, so a crafted stored value cannot
	 * walk out of the artwork directory.
	 *
	 * @param string $relative Relative path as recorded.
	 */
	public static function absolute_path( string $relative ): ?string {
		if ( '' === $relative || str_contains( $relative, '..' ) || str_contains( $relative, "\0" ) ) {
			return null;
		}

		$base = self::base_dir();
		$path = $base . '/' . ltrim( $relative, '/\\' );

		$real_base = realpath( $base );
		$real_path = realpath( $path );

		if ( false === $real_base || false === $real_path ) {
			return null;
		}

		if ( ! str_starts_with( $real_path, $real_base . DIRECTORY_SEPARATOR ) ) {
			return null;
		}

		return $real_path;
	}

	/**
	 * Delete a stored file.
	 *
	 * @param string $relative Relative path as recorded.
	 */
	public static function delete( string $relative ): bool {
		$path = self::absolute_path( $relative );

		if ( null === $path ) {
			return false;
		}

		wp_delete_file( $path );

		return true;
	}
}
