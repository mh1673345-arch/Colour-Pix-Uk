<?php
/**
 * Staged artwork — Workflow A.
 *
 * Pre-order upload has an awkward shape: the file arrives before the order
 * exists, so it has nowhere permanent to belong. It is held in the artwork
 * store under a staging scope, referenced from the cart line, and promoted
 * onto the order line once the order is created.
 *
 * Two consequences follow, and both are handled here rather than left:
 *
 *  - Abandoned baskets leave files with no order. They are purged on a
 *    schedule, which closes the orphan gap flagged in
 *    docs/phase-2/03-ux-flows.md section 3.
 *  - A cart reference to a staged file is attacker-controllable input, so it
 *    is signed. Without that, editing the cart session would let someone
 *    attach any staged path to their own order.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Artwork;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds artwork between upload and order.
 */
final class Staging {

	public const HOOK_PURGE = 'colourpix_purge_staged_artwork';

	/** How long a staged file survives without becoming an order. */
	private const TTL = 7 * DAY_IN_SECONDS;

	/** Files examined per purge run. */
	private const BATCH = 200;

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( self::HOOK_PURGE, array( self::class, 'purge' ) );
	}

	/**
	 * Schedule the purge.
	 */
	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::HOOK_PURGE ) ) {
			wp_schedule_event( time() + ( 2 * HOUR_IN_SECONDS ), 'daily', self::HOOK_PURGE );
		}
	}

	/**
	 * Clear it.
	 */
	public static function unschedule(): void {
		$timestamp = wp_next_scheduled( self::HOOK_PURGE );

		if ( false !== $timestamp ) {
			wp_unschedule_event( $timestamp, self::HOOK_PURGE );
		}
	}

	/**
	 * Store a file against no order yet.
	 *
	 * @param array<string,mixed> $file One entry from $_FILES.
	 * @return array<string,mixed>|\WP_Error Staged record, or an error.
	 */
	public static function stage( array $file ) {
		$stored = Storage::store( $file, 'staged' );

		if ( is_wp_error( $stored ) ) {
			return $stored;
		}

		// Sign the path so a tampered cart session cannot claim another file.
		$stored['signature'] = self::sign( (string) $stored['path'] );

		return $stored;
	}

	/**
	 * Verify a staged record from the cart before trusting it.
	 *
	 * @param mixed $staged Record as held on the cart line.
	 * @return array<string,mixed>|null
	 */
	public static function verify( $staged ): ?array {
		if ( ! is_array( $staged ) || empty( $staged['path'] ) || empty( $staged['signature'] ) ) {
			return null;
		}

		if ( ! hash_equals( self::sign( (string) $staged['path'] ), (string) $staged['signature'] ) ) {
			return null;
		}

		if ( null === Storage::absolute_path( (string) $staged['path'] ) ) {
			return null;
		}

		return $staged;
	}

	/**
	 * Attach a staged file to an order line.
	 *
	 * The file does not move on disk — only its ownership changes, from
	 * "staged, nobody's" to "this order line's". Moving it would mean a
	 * filesystem operation that can half-fail during checkout, and there is
	 * nothing to gain: the path is random either way.
	 *
	 * @param \WC_Order_Item_Product $item   Order line.
	 * @param array<string,mixed>    $staged Verified staged record.
	 */
	public static function promote( \WC_Order_Item_Product $item, array $staged ): void {
		unset( $staged['signature'] );

		$staged['staged']   = true;
		$staged['promoted'] = gmdate( 'c' );

		Artwork_Record::attach_file( $item, $staged );

		$item->update_meta_data( Artwork_Status::META_KEY, Artwork_Status::Received->value );
		$item->save();

		Artwork_Record::log(
			$item,
			'uploaded before ordering',
			'customer',
			array(
				'file' => $staged['original_name'] ?? '',
				'scan' => $staged['scan'] ?? 'not-performed',
			)
		);
	}

	/**
	 * Delete staged files that never became orders.
	 *
	 * A staged directory is named `staged-<random>`; once promoted, the file
	 * is referenced by an order line, so the sweep checks for that reference
	 * before deleting anything.
	 */
	public static function purge(): void {
		$base = Storage::base_dir();

		if ( ! is_dir( $base ) ) {
			return;
		}

		$cutoff  = time() - self::TTL;
		$handled = 0;

		foreach ( (array) glob( $base . '/staged-*', GLOB_ONLYDIR ) as $directory ) {
			if ( $handled >= self::BATCH ) {
				return;
			}

			++$handled;

			if ( ! is_string( $directory ) ) {
				continue;
			}

			$modified = (int) filemtime( $directory );

			if ( $modified > $cutoff ) {
				continue;
			}

			$relative = basename( $directory );

			if ( self::is_referenced( $relative ) ) {
				continue;
			}

			self::delete_directory( $directory );
		}
	}

	/**
	 * Is anything on an order still pointing at this staged directory?
	 *
	 * @param string $relative Staged directory name.
	 */
	private static function is_referenced( string $relative ): bool {
		global $wpdb;

		$sql = "SELECT COUNT(*)
			FROM {$wpdb->prefix}woocommerce_order_itemmeta
			WHERE meta_key = %s AND meta_value LIKE %s";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				$sql,
				Artwork_Record::META_CURRENT,
				'%' . $wpdb->esc_like( $relative ) . '%'
			)
		);

		return $count > 0;
	}

	/**
	 * Remove a staged directory and its contents.
	 *
	 * Containment is re-checked here even though the path came from glob on
	 * our own base — a recursive delete is not somewhere to assume.
	 *
	 * @param string $directory Absolute path.
	 */
	private static function delete_directory( string $directory ): void {
		$base = realpath( Storage::base_dir() );
		$real = realpath( $directory );

		if ( false === $base || false === $real || ! str_starts_with( $real, $base . DIRECTORY_SEPARATOR ) ) {
			return;
		}

		foreach ( (array) glob( $real . '/*' ) as $file ) {
			if ( is_string( $file ) && is_file( $file ) ) {
				wp_delete_file( $file );
			}
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		@rmdir( $real ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}

	/**
	 * Sign a staged path.
	 *
	 * @param string $path Relative stored path.
	 */
	private static function sign( string $path ): string {
		return hash_hmac( 'sha256', 'staged:' . $path, wp_salt( 'colourpix_staged_artwork' ) );
	}
}
