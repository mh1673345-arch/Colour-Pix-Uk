<?php
/**
 * The quote entity.
 *
 * Phase 1 section 4.6: a quote carries an enquiry ID, customer details,
 * product specifications, quantity, artwork references, status, timestamps
 * and internal notes.
 *
 * The React project persisted none of this — enquiries were emailed and then
 * discarded (audit finding F5), so a customer who asked "what did you quote
 * me?" had no answer available. This is new work, not a migration.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Quotes;

use Colourpix\Core\Orders\Market;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes quotes.
 */
final class Quote {

	public const POST_TYPE = 'cpx_quote';

	/* Identity. */
	public const META_REFERENCE   = '_cpx_reference';
	public const META_CUSTOMER_ID = '_cpx_customer_id';
	public const META_MARKET      = '_cpx_market';

	/* What was asked for. */
	public const META_CONTACT       = '_cpx_contact';
	public const META_SPECIFICATION = '_cpx_specification';
	public const META_FILES         = '_cpx_files';

	/* What was offered. */
	public const META_LINES        = '_cpx_lines';
	public const META_CURRENCY     = '_cpx_currency';
	public const META_VALID_UNTIL  = '_cpx_valid_until';
	public const META_QUOTED_AT    = '_cpx_quoted_at';

	/* Approval — see the acceptance guard. */
	public const META_APPROVED_BY          = '_cpx_approved_by';
	public const META_APPROVED_AT          = '_cpx_approved_at';
	public const META_APPROVED_FINGERPRINT = '_cpx_approved_fingerprint';

	/* Outcome. */
	public const META_ORDER_ID       = '_cpx_converted_order';
	public const META_DECLINE_REASON = '_cpx_decline_reason';
	public const META_HISTORY        = '_cpx_history';

	/** Default validity, in days, pending U3 confirming commercial policy. */
	public const DEFAULT_VALIDITY_DAYS = 30;

	/**
	 * Register the post type.
	 */
	public static function register(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'label'               => __( 'Quotes', 'colourpix-core' ),
				'labels'              => array(
					'name'          => __( 'Quotes', 'colourpix-core' ),
					'singular_name' => __( 'Quote', 'colourpix-core' ),
					'edit_item'     => __( 'Edit quote', 'colourpix-core' ),
					'search_items'  => __( 'Search quotes', 'colourpix-core' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'menu_icon'           => 'dashicons-media-spreadsheet',
				'supports'            => array( 'title', 'custom-fields' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			)
		);
	}

	/**
	 * Create a quote from a submitted enquiry.
	 *
	 * @param array<string,mixed> $contact       Name, email, phone, company.
	 * @param array<string,mixed> $specification Format, industry, dimensions, quantity, notes.
	 * @param array<int,array<string,mixed>> $files Stored file records, if any.
	 * @return int|\WP_Error Quote post ID.
	 */
	public static function create( array $contact, array $specification, array $files = array() ) {
		$reference = Quote_Reference::next();

		$quote_id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_title'  => $reference,
				'post_status' => Quote_Status::New_Request->value,
			),
			true
		);

		if ( is_wp_error( $quote_id ) ) {
			return $quote_id;
		}

		$quote_id = (int) $quote_id;

		update_post_meta( $quote_id, self::META_REFERENCE, $reference );
		update_post_meta( $quote_id, self::META_CONTACT, $contact );
		update_post_meta( $quote_id, self::META_SPECIFICATION, $specification );
		update_post_meta( $quote_id, self::META_FILES, $files );
		update_post_meta( $quote_id, self::META_MARKET, Market::current()->value );
		update_post_meta( $quote_id, self::META_CUSTOMER_ID, get_current_user_id() );

		self::log( $quote_id, 'created', 'customer' );

		/**
		 * Fires once a quote exists.
		 *
		 * @param int $quote_id Quote post ID.
		 */
		do_action( 'colourpix_quote_created', $quote_id );

		return $quote_id;
	}

	/**
	 * Find a quote by its reference.
	 *
	 * @param string $reference Reference as the customer has it.
	 */
	public static function find_by_reference( string $reference ): ?\WP_Post {
		if ( ! Quote_Reference::is_well_formed( $reference ) ) {
			return null;
		}

		$found = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => Quote_Status::all_values(),
				'posts_per_page' => 1,
				'meta_key'       => self::META_REFERENCE,
				'meta_value'     => $reference,
				'no_found_rows'  => true,
			)
		);

		return array() !== $found && $found[0] instanceof \WP_Post ? $found[0] : null;
	}

	/**
	 * The status as stored.
	 *
	 * @param int $quote_id Quote post ID.
	 */
	public static function stored_status( int $quote_id ): Quote_Status {
		return Quote_Status::tryFrom( (string) get_post_status( $quote_id ) ) ?? Quote_Status::New_Request;
	}

	/**
	 * The status in force right now.
	 *
	 * A Quoted quote whose validity date has passed reads as Expired from
	 * this moment, without waiting for anything to run.
	 *
	 * This matters more than it looks. If expiry depended on a cron sweep,
	 * every quote would stay acceptable through the window between lapsing
	 * and the sweep firing — and on a quiet site WP-Cron can be hours late,
	 * or never fire at all. The guard asks this, not the stored value.
	 *
	 * @param int $quote_id Quote post ID.
	 */
	public static function effective_status( int $quote_id ): Quote_Status {
		$stored = self::stored_status( $quote_id );

		if ( Quote_Status::Quoted !== $stored ) {
			return $stored;
		}

		if ( self::has_lapsed( $quote_id ) ) {
			return Quote_Status::Expired;
		}

		return $stored;
	}

	/**
	 * Has the validity date passed?
	 *
	 * A quote with no validity date set has not been quoted yet, so it has
	 * not lapsed. A quote with one lapses the moment it passes.
	 *
	 * @param int $quote_id Quote post ID.
	 */
	public static function has_lapsed( int $quote_id ): bool {
		$valid_until = (int) get_post_meta( $quote_id, self::META_VALID_UNTIL, true );

		if ( $valid_until <= 0 ) {
			return false;
		}

		return time() > $valid_until;
	}

	/**
	 * Attach priced lines and move the quote to Quoted.
	 *
	 * Does not approve it. Pricing and approving are separate acts, because
	 * approval authority is a commercial question (U3) and whoever builds a
	 * quote is not necessarily the person who may commit to it.
	 *
	 * @param int                            $quote_id    Quote post ID.
	 * @param array<int,array<string,mixed>> $lines       Priced lines.
	 * @param string                         $currency    ISO currency.
	 * @param int|null                       $valid_until Timestamp, or null for the default.
	 * @return true|\WP_Error
	 */
	public static function set_lines( int $quote_id, array $lines, string $currency, ?int $valid_until = null ) {
		if ( array() === $lines ) {
			return new \WP_Error(
				'colourpix_quote_empty',
				__( 'A quote needs at least one priced line.', 'colourpix-core' )
			);
		}

		foreach ( $lines as $line ) {
			if ( ! isset( $line['description'], $line['total'] ) ) {
				return new \WP_Error(
					'colourpix_quote_line_incomplete',
					__( 'Every quoted line needs a description and a total.', 'colourpix-core' )
				);
			}
		}

		$valid_until = $valid_until ?? ( time() + ( self::DEFAULT_VALIDITY_DAYS * DAY_IN_SECONDS ) );

		update_post_meta( $quote_id, self::META_LINES, $lines );
		update_post_meta( $quote_id, self::META_CURRENCY, strtoupper( $currency ) );
		update_post_meta( $quote_id, self::META_VALID_UNTIL, $valid_until );
		update_post_meta( $quote_id, self::META_QUOTED_AT, time() );

		/*
		 * Editing the lines voids any approval that was given for the
		 * previous ones. Approval attaches to a specific set of numbers, not
		 * to the quote in the abstract.
		 */
		self::revoke_approval( $quote_id, 'lines changed' );

		wp_update_post(
			array(
				'ID'          => $quote_id,
				'post_status' => Quote_Status::Quoted->value,
			)
		);

		self::log( $quote_id, 'priced', 'staff', array( 'lines' => count( $lines ) ) );

		return true;
	}

	/**
	 * Approve a quote for issue.
	 *
	 * Records a fingerprint of exactly what was approved, so a later edit
	 * cannot ride on an earlier approval.
	 *
	 * @param int $quote_id Quote post ID.
	 * @return true|\WP_Error
	 */
	public static function approve( int $quote_id ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return new \WP_Error(
				'colourpix_not_authorised',
				__( 'You do not have authority to approve quotes.', 'colourpix-core' )
			);
		}

		$lines = self::lines( $quote_id );

		if ( array() === $lines ) {
			return new \WP_Error(
				'colourpix_nothing_to_approve',
				__( 'Price the quote before approving it.', 'colourpix-core' )
			);
		}

		update_post_meta( $quote_id, self::META_APPROVED_BY, get_current_user_id() );
		update_post_meta( $quote_id, self::META_APPROVED_AT, time() );
		update_post_meta( $quote_id, self::META_APPROVED_FINGERPRINT, self::fingerprint( $quote_id ) );

		self::log( $quote_id, 'approved', 'staff' );

		/**
		 * Fires when a quote becomes sendable.
		 *
		 * Approval, not pricing, is the moment the customer may be told —
		 * a priced quote nobody has signed off is not an offer.
		 *
		 * @param int $quote_id Quote post ID.
		 */
		do_action( 'colourpix_quote_issued', $quote_id );

		return true;
	}

	/**
	 * Withdraw approval.
	 *
	 * @param int    $quote_id Quote post ID.
	 * @param string $reason   Why.
	 */
	public static function revoke_approval( int $quote_id, string $reason = '' ): void {
		if ( ! get_post_meta( $quote_id, self::META_APPROVED_AT, true ) ) {
			return;
		}

		delete_post_meta( $quote_id, self::META_APPROVED_BY );
		delete_post_meta( $quote_id, self::META_APPROVED_AT );
		delete_post_meta( $quote_id, self::META_APPROVED_FINGERPRINT );

		self::log( $quote_id, 'approval revoked', 'system', array( 'reason' => $reason ) );
	}

	/**
	 * Is this quote currently approved for its current numbers?
	 *
	 * @param int $quote_id Quote post ID.
	 */
	public static function is_approved( int $quote_id ): bool {
		$approved_at = (int) get_post_meta( $quote_id, self::META_APPROVED_AT, true );

		if ( $approved_at <= 0 ) {
			return false;
		}

		$approved_fingerprint = (string) get_post_meta( $quote_id, self::META_APPROVED_FINGERPRINT, true );

		return '' !== $approved_fingerprint && hash_equals( $approved_fingerprint, self::fingerprint( $quote_id ) );
	}

	/**
	 * Fingerprint of everything a customer would be agreeing to.
	 *
	 * @param int $quote_id Quote post ID.
	 */
	public static function fingerprint( int $quote_id ): string {
		return hash(
			'sha256',
			(string) wp_json_encode(
				array(
					self::lines( $quote_id ),
					(string) get_post_meta( $quote_id, self::META_CURRENCY, true ),
					(int) get_post_meta( $quote_id, self::META_VALID_UNTIL, true ),
				)
			)
		);
	}

	/**
	 * Priced lines.
	 *
	 * @param int $quote_id Quote post ID.
	 * @return array<int,array<string,mixed>>
	 */
	public static function lines( int $quote_id ): array {
		$lines = get_post_meta( $quote_id, self::META_LINES, true );

		return is_array( $lines ) ? $lines : array();
	}

	/**
	 * Total of the quoted lines.
	 *
	 * @param int $quote_id Quote post ID.
	 */
	public static function total( int $quote_id ): float {
		$total = 0.0;

		foreach ( self::lines( $quote_id ) as $line ) {
			$total += (float) ( $line['total'] ?? 0 );
		}

		return round( $total, 2 );
	}

	/**
	 * Reference.
	 *
	 * @param int $quote_id Quote post ID.
	 */
	public static function reference( int $quote_id ): string {
		return (string) get_post_meta( $quote_id, self::META_REFERENCE, true );
	}

	/**
	 * Currency.
	 *
	 * @param int $quote_id Quote post ID.
	 */
	public static function currency( int $quote_id ): string {
		$currency = (string) get_post_meta( $quote_id, self::META_CURRENCY, true );

		return '' !== $currency ? $currency : self::market( $quote_id )->currency();
	}

	/**
	 * The market the quote was raised in.
	 *
	 * Fixed at creation, like an order's. A customer switching market later
	 * does not restate a quote they have already been given.
	 *
	 * @param int $quote_id Quote post ID.
	 */
	public static function market( int $quote_id ): Market {
		return Market::tryFrom( (string) get_post_meta( $quote_id, self::META_MARKET, true ) ) ?? Market::default();
	}

	/**
	 * Append to the audit trail.
	 *
	 * @param int                 $quote_id Quote post ID.
	 * @param string              $event    What happened.
	 * @param string              $actor    'customer', 'staff' or 'system'.
	 * @param array<string,mixed> $detail   Context.
	 */
	public static function log( int $quote_id, string $event, string $actor, array $detail = array() ): void {
		$history = get_post_meta( $quote_id, self::META_HISTORY, true );
		$history = is_array( $history ) ? $history : array();

		$history[] = array(
			'event'   => $event,
			'actor'   => $actor,
			'user_id' => get_current_user_id(),
			'at'      => gmdate( 'c' ),
			'detail'  => $detail,
		);

		update_post_meta( $quote_id, self::META_HISTORY, $history );
	}

	/**
	 * The audit trail.
	 *
	 * @param int $quote_id Quote post ID.
	 * @return array<int,array<string,mixed>>
	 */
	public static function history( int $quote_id ): array {
		$history = get_post_meta( $quote_id, self::META_HISTORY, true );

		return is_array( $history ) ? $history : array();
	}
}
