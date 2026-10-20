<?php
/**
 * Signed price token.
 *
 * A validated price is held for a bounded window and bound to the exact
 * configuration it was issued for. Editing the configuration voids it.
 *
 * This implements rules 1-3 of docs/phase-2/05-handoff-spec.md section 5:
 * the price is a server response, never a client computation, and a browser
 * cannot present a price the server did not issue.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Pricing;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Issues and verifies HMAC-signed price tokens.
 */
final class Price_Token {

	/** Default validity, in seconds. Thirty minutes. */
	public const DEFAULT_TTL = 1800;

	/**
	 * Issue a token for a validated price.
	 *
	 * @param Configuration $configuration The configuration that was priced.
	 * @param float         $total         Total in minor-unit-safe float, excluding tax.
	 * @param string        $currency      ISO currency code the price is denominated in.
	 * @param int           $ttl           Validity in seconds.
	 */
	public static function issue( Configuration $configuration, float $total, string $currency, int $ttl = self::DEFAULT_TTL ): string {
		$payload = array(
			'fingerprint' => $configuration->fingerprint(),
			'total'       => round( $total, 2 ),
			'currency'    => strtoupper( $currency ),
			'issued_at'   => time(),
			'expires_at'  => time() + max( 60, $ttl ),
		);

		$encoded = self::base64url_encode( (string) wp_json_encode( $payload ) );

		return $encoded . '.' . self::sign( $encoded );
	}

	/**
	 * Verify a token against the configuration being submitted.
	 *
	 * Returns the decoded payload, or null when the token is absent,
	 * malformed, tampered with, expired, or issued for a different
	 * configuration. Callers must treat null as "no valid price" and refuse
	 * the operation — never as "price unchanged".
	 *
	 * @param string        $token         Token as issued.
	 * @param Configuration $configuration Configuration being submitted now.
	 * @return array{total:float,currency:string,issued_at:int,expires_at:int}|null
	 */
	public static function verify( string $token, Configuration $configuration ): ?array {
		$parts = explode( '.', $token );

		if ( 2 !== count( $parts ) ) {
			return null;
		}

		list( $encoded, $signature ) = $parts;

		if ( ! hash_equals( self::sign( $encoded ), $signature ) ) {
			return null;
		}

		$decoded = json_decode( self::base64url_decode( $encoded ), true );

		if ( ! is_array( $decoded ) ) {
			return null;
		}

		$required = array( 'fingerprint', 'total', 'currency', 'issued_at', 'expires_at' );

		foreach ( $required as $key ) {
			if ( ! array_key_exists( $key, $decoded ) ) {
				return null;
			}
		}

		// Expired.
		if ( time() > (int) $decoded['expires_at'] ) {
			return null;
		}

		// Issued for a different configuration.
		if ( ! hash_equals( (string) $decoded['fingerprint'], $configuration->fingerprint() ) ) {
			return null;
		}

		return array(
			'total'      => (float) $decoded['total'],
			'currency'   => (string) $decoded['currency'],
			'issued_at'  => (int) $decoded['issued_at'],
			'expires_at' => (int) $decoded['expires_at'],
		);
	}

	/**
	 * Has this token expired, regardless of configuration?
	 *
	 * Used by the cart to decide whether a line needs re-validation before
	 * checkout, so a price change is surfaced before payment rather than
	 * after it.
	 *
	 * @param string $token Token as issued.
	 */
	public static function is_expired( string $token ): bool {
		$parts = explode( '.', $token );

		if ( 2 !== count( $parts ) ) {
			return true;
		}

		$decoded = json_decode( self::base64url_decode( $parts[0] ), true );

		if ( ! is_array( $decoded ) || ! isset( $decoded['expires_at'] ) ) {
			return true;
		}

		return time() > (int) $decoded['expires_at'];
	}

	/**
	 * When a token expires, as a Unix timestamp.
	 *
	 * Lets the configurator tell the customer how long a price is held
	 * without decoding the token in the browser. Returns null for anything
	 * malformed. The signature is deliberately not checked here: this is a
	 * display aid, and nothing is authorised on the strength of it.
	 *
	 * @param string $token Token as issued.
	 */
	public static function expires_at( string $token ): ?int {
		$parts = explode( '.', $token );

		if ( 2 !== count( $parts ) ) {
			return null;
		}

		$decoded = json_decode( self::base64url_decode( $parts[0] ), true );

		if ( ! is_array( $decoded ) || ! isset( $decoded['expires_at'] ) ) {
			return null;
		}

		return (int) $decoded['expires_at'];
	}

	/**
	 * Sign a payload.
	 *
	 * Keyed on wp_salt(), so tokens do not survive a salt rotation. That is
	 * intended: a rotated salt invalidates outstanding prices, which is the
	 * safe direction to fail.
	 *
	 * @param string $encoded Base64url-encoded payload.
	 */
	private static function sign( string $encoded ): string {
		return hash_hmac( 'sha256', $encoded, wp_salt( 'colourpix_price_token' ) );
	}

	/**
	 * @param string $data Raw data.
	 */
	private static function base64url_encode( string $data ): string {
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
	}

	/**
	 * @param string $data Encoded data.
	 */
	private static function base64url_decode( string $data ): string {
		$padded = str_pad( strtr( $data, '-_', '+/' ), strlen( $data ) % 4 === 0 ? strlen( $data ) : strlen( $data ) + 4 - strlen( $data ) % 4, '=' );

		return (string) base64_decode( $padded, true );
	}
}
