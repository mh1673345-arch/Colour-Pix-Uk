<?php
/**
 * Tokenised artwork upload link.
 *
 * Workflow B exists because the person holding the print-ready file is often
 * a designer who is not the account holder. Requiring a login would stall
 * orders, so the link carries its own authority.
 *
 * The token is scoped to a single order line, expires, and grants upload
 * only. It never grants read access to any file, including the one it was
 * used to upload — Phase 1 section 3.2.5.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Artwork;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Issues and verifies upload tokens.
 */
final class Upload_Token {

	/** Default validity. Long enough for a designer to get to it. */
	public const DEFAULT_TTL = 30 * DAY_IN_SECONDS;

	/**
	 * Issue an upload token for one order line.
	 *
	 * @param int $order_id    Order ID.
	 * @param int $line_item_id Order line item ID.
	 * @param int $ttl         Validity in seconds.
	 */
	public static function issue( int $order_id, int $line_item_id, int $ttl = self::DEFAULT_TTL ): string {
		$payload = array(
			'order'   => $order_id,
			'line'    => $line_item_id,
			'scope'   => 'upload',
			'expires' => time() + max( HOUR_IN_SECONDS, $ttl ),
		);

		$encoded = rtrim( strtr( base64_encode( (string) wp_json_encode( $payload ) ), '+/', '-_' ), '=' );

		return $encoded . '.' . self::sign( $encoded );
	}

	/**
	 * Verify a token.
	 *
	 * Returns the order and line it authorises, or null. Callers must treat
	 * null as "no authority" and refuse — never as "fall back to the current
	 * user", which would let any logged-in customer upload against any order.
	 *
	 * @param string $token Token from the URL.
	 * @return array{order:int,line:int}|null
	 */
	public static function verify( string $token ): ?array {
		$parts = explode( '.', $token );

		if ( 2 !== count( $parts ) ) {
			return null;
		}

		list( $encoded, $signature ) = $parts;

		if ( ! hash_equals( self::sign( $encoded ), $signature ) ) {
			return null;
		}

		$padded  = str_pad( strtr( $encoded, '-_', '+/' ), (int) ( ceil( strlen( $encoded ) / 4 ) * 4 ), '=' );
		$decoded = json_decode( (string) base64_decode( $padded, true ), true );

		if ( ! is_array( $decoded ) ) {
			return null;
		}

		if ( ( $decoded['scope'] ?? '' ) !== 'upload' ) {
			return null;
		}

		if ( ! isset( $decoded['expires'] ) || time() > (int) $decoded['expires'] ) {
			return null;
		}

		if ( empty( $decoded['order'] ) || empty( $decoded['line'] ) ) {
			return null;
		}

		return array(
			'order' => (int) $decoded['order'],
			'line'  => (int) $decoded['line'],
		);
	}

	/**
	 * The upload URL for an order line.
	 *
	 * @param int $order_id     Order ID.
	 * @param int $line_item_id Order line item ID.
	 */
	public static function url( int $order_id, int $line_item_id ): string {
		return home_url( '/artwork/upload/' . self::issue( $order_id, $line_item_id ) . '/' );
	}

	/**
	 * Sign a payload.
	 *
	 * Keyed separately from the price token so that rotating one does not
	 * silently invalidate the other.
	 *
	 * @param string $encoded Encoded payload.
	 */
	private static function sign( string $encoded ): string {
		return hash_hmac( 'sha256', $encoded, wp_salt( 'colourpix_upload_token' ) );
	}
}
