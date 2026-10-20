<?php
/**
 * Sliding-window rate limit for public endpoints.
 *
 * The configurator endpoint is open to anonymous visitors by necessity — a
 * shopper has to see a price before they have an account. That makes it both
 * a compute cost and a pricing-scrape vector, so it is bounded per client.
 *
 * Uses the object cache where one exists and transients otherwise, so a site
 * without persistent object caching still gets limiting rather than silently
 * getting none.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Rest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Counts requests per client per window.
 */
final class Rate_Limit {

	private const GROUP = 'colourpix_rate_limit';

	/**
	 * Record a hit and report whether the caller is still within budget.
	 *
	 * @param string $bucket  Logical bucket, e.g. 'price'.
	 * @param int    $max     Requests permitted per window.
	 * @param int    $window  Window length in seconds.
	 */
	public static function allow( string $bucket, int $max = 60, int $window = MINUTE_IN_SECONDS ): bool {
		$key = self::key( $bucket );

		if ( wp_using_ext_object_cache() ) {
			/*
			 * add-then-increment, never get-then-set. wp_cache_add() fails if
			 * the key exists, so exactly one caller starts the window; a read
			 * followed by a write lets concurrent requests all see "no key"
			 * and all reset the counter, which is how a rate limiter ends up
			 * limiting nothing under the load it exists for.
			 */
			if ( wp_cache_add( $key, 1, self::GROUP, $window ) ) {
				return true;
			}

			$count = wp_cache_incr( $key, 1, self::GROUP );

			if ( false === $count ) {
				// Expired between the add and the incr. Start a new window.
				wp_cache_add( $key, 1, self::GROUP, $window );
				return true;
			}

			return (int) $count <= $max;
		}

		$count = get_transient( $key );

		if ( false === $count ) {
			set_transient( $key, 1, $window );
			return true;
		}

		if ( (int) $count >= $max ) {
			return false;
		}

		set_transient( $key, (int) $count + 1, $window );
		return true;
	}

	/**
	 * Per-client key.
	 *
	 * Hashed with a salt so the stored key is not a readable IP address, and
	 * scoped to the logged-in user when there is one — a shared office NAT
	 * should not rate-limit colleagues against each other.
	 *
	 * @param string $bucket Logical bucket.
	 */
	private static function key( string $bucket ): string {
		$user_id = get_current_user_id();

		if ( $user_id > 0 ) {
			$identity = 'u' . $user_id;
		} else {
			$identity = 'i' . self::client_ip();
		}

		return 'cpx_rl_' . $bucket . '_' . substr( hash_hmac( 'sha256', $identity, wp_salt( 'colourpix_rate_limit' ) ), 0, 32 );
	}

	/**
	 * Best-effort client IP.
	 *
	 * REMOTE_ADDR only. Forwarded headers are trivially spoofed, and trusting
	 * them would let a caller mint a fresh bucket per request — which is
	 * worse than having no limit, because it looks like one.
	 */
	private static function client_ip(): string {
		$remote = isset( $_SERVER['REMOTE_ADDR'] )
			? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
			: '';

		return '' !== $remote ? $remote : 'unknown';
	}
}
