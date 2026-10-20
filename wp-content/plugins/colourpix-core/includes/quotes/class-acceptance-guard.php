<?php
/**
 * The acceptance guard.
 *
 * Phase 1 section 4.6: "Quote acceptance must not create an order at an
 * unapproved or stale price."
 *
 * Everything that could make an acceptance wrong is re-checked here, on the
 * server, at the moment of acceptance — not when the page was rendered. The
 * gap between those two moments is the whole problem: a quote page left open
 * overnight, a bookmarked link followed a month later, a forwarded email
 * opened after the price moved.
 *
 * The checks are deliberately ordered cheapest-first, and every one of them
 * refuses rather than repairs. Nothing here silently re-prices, extends a
 * validity date, or converts "close enough".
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
 * Decides whether a quote may become an order, and performs the conversion.
 */
final class Acceptance_Guard {

	/**
	 * May this quote be accepted right now?
	 *
	 * @param int $quote_id Quote post ID.
	 * @return true|\WP_Error
	 */
	public static function check( int $quote_id ) {
		$post = get_post( $quote_id );

		if ( ! $post instanceof \WP_Post || Quote::POST_TYPE !== $post->post_type ) {
			return new \WP_Error(
				'colourpix_quote_missing',
				__( 'We could not find that quote.', 'colourpix-core' )
			);
		}

		// 1. Already converted. Accepting twice must not raise two orders.
		$existing_order = (int) get_post_meta( $quote_id, Quote::META_ORDER_ID, true );

		if ( $existing_order > 0 ) {
			return new \WP_Error(
				'colourpix_already_accepted',
				__( 'This quote has already been accepted and an order raised against it.', 'colourpix-core' ),
				array( 'order_id' => $existing_order )
			);
		}

		// 2. Status, computed now rather than read from storage.
		$status = Quote::effective_status( $quote_id );

		if ( Quote_Status::Expired === $status ) {
			return new \WP_Error(
				'colourpix_quote_expired',
				__( 'This quote has expired. Prices move with board and freight costs, so we would rather re-check it than hold you to a number we can no longer stand behind. Ask for an updated price and we will keep your specification.', 'colourpix-core' )
			);
		}

		if ( ! $status->is_acceptable() ) {
			return new \WP_Error(
				'colourpix_quote_not_acceptable',
				sprintf(
					/* translators: %s: current quote status */
					__( 'This quote is %s, so it cannot be accepted yet.', 'colourpix-core' ),
					$status->label()
				)
			);
		}

		// 3. Approval, bound to the exact numbers on the quote.
		if ( ! Quote::is_approved( $quote_id ) ) {
			return new \WP_Error(
				'colourpix_quote_unapproved',
				__( 'This quote is not currently approved for acceptance. Please contact us and we will sort it out straight away.', 'colourpix-core' )
			);
		}

		// 4. There has to be something to buy.
		if ( array() === Quote::lines( $quote_id ) || Quote::total( $quote_id ) <= 0.0 ) {
			return new \WP_Error(
				'colourpix_quote_empty',
				__( 'This quote has no priced lines. Please contact us.', 'colourpix-core' )
			);
		}

		return true;
	}

	/**
	 * Accept a quote and raise the order.
	 *
	 * @param int $quote_id Quote post ID.
	 * @return int|\WP_Error Order ID.
	 */
	public static function accept( int $quote_id ) {
		if ( ! function_exists( 'wc_create_order' ) ) {
			return new \WP_Error(
				'colourpix_commerce_unavailable',
				__( 'Ordering is temporarily unavailable. Please contact us.', 'colourpix-core' )
			);
		}

		/*
		 * Take a lock before the checks. Two clicks half a second apart on a
		 * slow connection must not both pass the "already converted" check
		 * and raise two orders.
		 *
		 * add_option() rather than a get-then-set on a transient: it is a
		 * single INSERT against a unique index, so exactly one caller can
		 * win. A read followed by a write has a window between them, which is
		 * precisely the window a double-click lands in.
		 */
		$lock = 'cpx_quote_accept_' . $quote_id;

		if ( ! self::take_lock( $lock ) ) {
			return new \WP_Error(
				'colourpix_quote_in_progress',
				__( 'We are already processing this acceptance. Give it a moment and refresh.', 'colourpix-core' )
			);
		}

		$allowed = self::check( $quote_id );

		if ( is_wp_error( $allowed ) ) {
			self::release_lock( $lock );

			return $allowed;
		}

		// Snapshot the fingerprint that was accepted, before anything moves.
		$accepted_fingerprint = Quote::fingerprint( $quote_id );

		$order = self::build_order( $quote_id );

		if ( is_wp_error( $order ) ) {
			self::release_lock( $lock );

			return $order;
		}

		update_post_meta( $quote_id, Quote::META_ORDER_ID, $order->get_id() );

		wp_update_post(
			array(
				'ID'          => $quote_id,
				'post_status' => Quote_Status::Accepted->value,
			)
		);

		Quote::log(
			$quote_id,
			'accepted',
			is_user_logged_in() ? 'customer' : 'customer',
			array(
				'order_id'    => $order->get_id(),
				'fingerprint' => $accepted_fingerprint,
				'total'       => Quote::total( $quote_id ),
			)
		);

		self::release_lock( $lock );

		/**
		 * Fires after a quote converts to an order.
		 *
		 * @param int       $quote_id Quote post ID.
		 * @param \WC_Order $order    The new order.
		 */
		do_action( 'colourpix_quote_accepted', $quote_id, $order );

		return $order->get_id();
	}

	/**
	 * Claim an exclusive lock, atomically.
	 *
	 * A lock older than its lifetime is treated as abandoned — a request that
	 * fataled mid-acceptance must not block the quote forever.
	 *
	 * @param string $lock     Lock name.
	 * @param int    $lifetime Seconds before a held lock is considered stale.
	 */
	private static function take_lock( string $lock, int $lifetime = 30 ): bool {
		// Autoload 'no': this is transient state, not configuration.
		if ( add_option( $lock, time(), '', 'no' ) ) {
			return true;
		}

		$held = (int) get_option( $lock, 0 );

		if ( $held > 0 && ( time() - $held ) < $lifetime ) {
			return false;
		}

		// Stale. Clear it and make one more attempt.
		delete_option( $lock );

		return (bool) add_option( $lock, time(), '', 'no' );
	}

	/**
	 * Release a lock.
	 *
	 * @param string $lock Lock name.
	 */
	private static function release_lock( string $lock ): void {
		delete_option( $lock );
	}

	/**
	 * Decline a quote.
	 *
	 * @param int    $quote_id Quote post ID.
	 * @param string $reason   Optional reason, captured for the pipeline.
	 * @return true|\WP_Error
	 */
	public static function decline( int $quote_id, string $reason = '' ) {
		$status = Quote::effective_status( $quote_id );

		if ( $status->is_closed() ) {
			return new \WP_Error(
				'colourpix_quote_closed',
				__( 'This quote is already closed.', 'colourpix-core' )
			);
		}

		update_post_meta( $quote_id, Quote::META_DECLINE_REASON, $reason );

		wp_update_post(
			array(
				'ID'          => $quote_id,
				'post_status' => Quote_Status::Declined->value,
			)
		);

		Quote::log( $quote_id, 'declined', 'customer', array( 'reason' => $reason ) );

		return true;
	}

	/**
	 * Build the order from the quoted lines.
	 *
	 * The order is created from the quote's own stored numbers and its own
	 * market — never from the catalogue, and never from whatever market the
	 * visitor happens to be browsing in. A quote raised in GBP converts to a
	 * GBP order even if the customer has since switched to the US store.
	 *
	 * @param int $quote_id Quote post ID.
	 * @return \WC_Order|\WP_Error
	 */
	private static function build_order( int $quote_id ) {
		$order = wc_create_order();

		if ( is_wp_error( $order ) ) {
			return $order;
		}

		if ( ! $order instanceof \WC_Order ) {
			return new \WP_Error(
				'colourpix_order_failed',
				__( 'We could not raise the order. Please contact us.', 'colourpix-core' )
			);
		}

		$market   = Quote::market( $quote_id );
		$currency = Quote::currency( $quote_id );
		$contact  = get_post_meta( $quote_id, Quote::META_CONTACT, true );
		$contact  = is_array( $contact ) ? $contact : array();

		$order->set_currency( $currency );

		$customer_id = (int) get_post_meta( $quote_id, Quote::META_CUSTOMER_ID, true );

		if ( $customer_id > 0 ) {
			$order->set_customer_id( $customer_id );
		}

		if ( ! empty( $contact['email'] ) ) {
			$order->set_billing_email( (string) $contact['email'] );
		}

		if ( ! empty( $contact['name'] ) ) {
			$parts = explode( ' ', trim( (string) $contact['name'] ), 2 );
			$order->set_billing_first_name( $parts[0] );
			$order->set_billing_last_name( $parts[1] ?? '' );
		}

		if ( ! empty( $contact['company'] ) ) {
			$order->set_billing_company( (string) $contact['company'] );
		}

		if ( ! empty( $contact['phone'] ) ) {
			$order->set_billing_phone( (string) $contact['phone'] );
		}

		foreach ( Quote::lines( $quote_id ) as $line ) {
			$item = new \WC_Order_Item_Product();

			$item->set_name( (string) ( $line['description'] ?? __( 'Quoted item', 'colourpix-core' ) ) );
			$item->set_quantity( 1 );

			$total = (float) ( $line['total'] ?? 0 );

			$item->set_subtotal( (string) $total );
			$item->set_total( (string) $total );

			if ( ! empty( $line['product_id'] ) ) {
				$item->set_product_id( (int) $line['product_id'] );
			}

			if ( ! empty( $line['quantity'] ) ) {
				$item->add_meta_data( __( 'Units', 'colourpix-core' ), (string) $line['quantity'], true );
			}

			if ( ! empty( $line['specification'] ) ) {
				$item->add_meta_data( __( 'Specification', 'colourpix-core' ), (string) $line['specification'], true );
			}

			$order->add_item( $item );
		}

		$order->update_meta_data( Market::ORDER_META, $market->value );
		$order->update_meta_data( '_cpx_from_quote', Quote::reference( $quote_id ) );
		$order->update_meta_data( '_cpx_quote_id', $quote_id );

		$order->calculate_totals( false );

		$order->add_order_note(
			sprintf(
				/* translators: %s: quote reference */
				__( 'Raised from accepted quote %s.', 'colourpix-core' ),
				Quote::reference( $quote_id )
			)
		);

		/*
		 * Pending payment, not processing. The customer has agreed the price;
		 * they have not paid, and nothing is owed to production yet. Payment
		 * handling is U6.
		 */
		$order->set_status( 'pending' );
		$order->save();

		return $order;
	}
}
