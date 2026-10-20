<?php
/**
 * Quote reference generation.
 *
 * CPX-Q-#####. The reference is the thing a customer quotes back on the
 * phone, so it has to be short, unambiguous when read aloud, and unique.
 *
 * It is NOT a secret. Access to a quote is controlled by Quote_Token, never
 * by the reference being hard to guess — a reference printed on a PDF and
 * forwarded around an office cannot carry security.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Quotes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Issues sequential quote references.
 */
final class Quote_Reference {

	public const PREFIX     = 'CPX-Q-';
	public const OPTION_SEQ = 'colourpix_quote_sequence';

	/** Start high enough that the first reference does not advertise it. */
	private const SEQUENCE_START = 1000;

	/**
	 * Issue the next reference.
	 *
	 * Uses an atomic-ish increment: add_option with autoload off as the
	 * initialiser, then a guarded read-modify-write with a short retry. Two
	 * simultaneous submissions must never receive the same reference, and the
	 * uniqueness check against existing posts is the backstop that makes a
	 * lost race harmless rather than silent.
	 */
	public static function next(): string {
		for ( $attempt = 0; $attempt < 5; $attempt++ ) {
			$current = (int) get_option( self::OPTION_SEQ, self::SEQUENCE_START );
			$next    = $current + 1;

			// update_option returns false when the value did not change,
			// which here means another request got there first.
			if ( update_option( self::OPTION_SEQ, $next, false ) ) {
				$reference = self::format( $next );

				if ( ! self::exists( $reference ) ) {
					return $reference;
				}
			}

			usleep( 1000 * ( $attempt + 1 ) );
		}

		/*
		 * Five collisions means something is wrong with the option store.
		 * Fall back to a reference that cannot collide rather than failing
		 * the customer's submission — losing an enquiry is worse than an
		 * ugly reference.
		 */
		return self::format( (int) ( microtime( true ) * 100 ) % 1000000 ) . '-' . strtoupper( wp_generate_password( 4, false, false ) );
	}

	/**
	 * Format a sequence number.
	 *
	 * @param int $sequence Sequence number.
	 */
	public static function format( int $sequence ): string {
		return self::PREFIX . str_pad( (string) $sequence, 5, '0', STR_PAD_LEFT );
	}

	/**
	 * Is this reference already in use?
	 *
	 * @param string $reference Reference to check.
	 */
	public static function exists( string $reference ): bool {
		$found = get_posts(
			array(
				'post_type'        => Quote::POST_TYPE,
				'post_status'      => Quote_Status::all_values(),
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'meta_key'         => Quote::META_REFERENCE,
				'meta_value'       => $reference,
				'suppress_filters' => false,
				'no_found_rows'    => true,
			)
		);

		return array() !== $found;
	}

	/**
	 * Does this look like one of our references?
	 *
	 * Used to reject obvious nonsense before hitting the database.
	 *
	 * @param string $reference Candidate.
	 */
	public static function is_well_formed( string $reference ): bool {
		return 1 === preg_match( '/^' . preg_quote( self::PREFIX, '/' ) . '[0-9]{5,}(-[A-Z0-9]{4})?$/', $reference );
	}
}
