<?php
/**
 * Quote access tokens.
 *
 * A quote is viewed without an account, because the person who asked for it
 * often has no reason to create one and the quote may be forwarded to a
 * colleague who signs it off.
 *
 * The token grants READ and the accept/decline decision on one quote. It is
 * deliberately not the same family as the artwork upload token: that one is
 * upload-only and must never become a read credential by accident.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Quotes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Issues and verifies quote access tokens.
 */
final class Quote_Token {

	/**
	 * Issue a token for a quote.
	 *
	 * No expiry is embedded. The quote carries its own validity date, which
	 * is the thing that actually governs whether it can still be accepted —
	 * an expired quote must remain *viewable* so the customer can read what
	 * they were offered and ask for a refresh.
	 *
	 * @param int $quote_id Quote post ID.
	 */
	public static function issue( int $quote_id ): string {
		return hash_hmac( 'sha256', 'quote:' . $quote_id, wp_salt( 'colourpix_quote_token' ) );
	}

	/**
	 * Does this token authorise this quote?
	 *
	 * @param int    $quote_id Quote post ID.
	 * @param string $token    Token from the request.
	 */
	public static function verify( int $quote_id, string $token ): bool {
		if ( '' === $token ) {
			return false;
		}

		return hash_equals( self::issue( $quote_id ), $token );
	}

	/**
	 * The customer-facing URL for a quote.
	 *
	 * @param int    $quote_id  Quote post ID.
	 * @param string $reference Quote reference.
	 */
	public static function url( int $quote_id, string $reference ): string {
		return add_query_arg(
			'k',
			self::issue( $quote_id ),
			home_url( '/quote/' . rawurlencode( $reference ) . '/' )
		);
	}

	/**
	 * May the current request see this quote?
	 *
	 * Either a valid token, or a signed-in user who owns it, or staff.
	 *
	 * @param int    $quote_id Quote post ID.
	 * @param string $token    Token from the request, if any.
	 */
	public static function can_view( int $quote_id, string $token ): bool {
		if ( self::verify( $quote_id, $token ) ) {
			return true;
		}

		if ( current_user_can( 'manage_woocommerce' ) ) {
			return true;
		}

		$owner = (int) get_post_meta( $quote_id, Quote::META_CUSTOMER_ID, true );

		return $owner > 0 && get_current_user_id() === $owner;
	}
}
