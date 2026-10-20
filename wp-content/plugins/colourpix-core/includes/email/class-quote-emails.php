<?php
/**
 * Quote emails.
 *
 * Three moments: the enquiry arrives, the quote is issued, and the customer
 * decides. Each one has a counterpart going the other way, so nobody is left
 * wondering whether the thing they sent landed.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Email;

use Colourpix\Core\Quotes\Quote;
use Colourpix\Core\Quotes\Quote_Token;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends quote-related mail.
 */
final class Quote_Emails {

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'colourpix_quote_created', array( self::class, 'on_created' ) );
		add_action( 'colourpix_quote_issued', array( self::class, 'on_issued' ) );
		add_action( 'colourpix_quote_accepted', array( self::class, 'on_accepted' ), 10, 2 );
	}

	/**
	 * A new enquiry arrived.
	 *
	 * @param int $quote_id Quote post ID.
	 */
	public static function on_created( int $quote_id ): void {
		self::confirm_to_customer( $quote_id );
		self::notify_internally( $quote_id );
	}

	/**
	 * Confirmation to the customer.
	 *
	 * Leads with the reference, because the reference is the proof the
	 * enquiry persisted — the thing the old implementation could not give.
	 *
	 * @param int $quote_id Quote post ID.
	 */
	private static function confirm_to_customer( int $quote_id ): void {
		$contact = self::contact( $quote_id );
		$email   = (string) ( $contact['email'] ?? '' );

		if ( '' === $email ) {
			return;
		}

		$reference = Quote::reference( $quote_id );
		$spec      = self::specification( $quote_id );

		$body  = Mailer::heading( __( 'We have your request', 'colourpix-core' ) );
		$body .= Mailer::paragraph(
			sprintf(
				/* translators: %s: customer first name */
				__( 'Thanks %s — this is confirmation that your request reached us and is on file.', 'colourpix-core' ),
				self::first_name( $contact )
			)
		);

		$body .= Mailer::table( self::summary_rows( $quote_id, $reference, $spec ) );

		$body .= Mailer::paragraph(
			__( 'Someone will cost this and come back to you. We do not issue prices automatically — a person works every one out.', 'colourpix-core' )
		);

		$body .= Mailer::button(
			Quote_Token::url( $quote_id, $reference ),
			__( 'View your request', 'colourpix-core' )
		);

		$body .= Mailer::note(
			__( 'Keep this link. It is where your quote will appear, and it is how you accept it.', 'colourpix-core' )
		);

		Mailer::send(
			$email,
			sprintf(
				/* translators: %s: quote reference */
				__( 'Your request — %s', 'colourpix-core' ),
				$reference
			),
			$body,
			array(
				'preheader' => sprintf(
					/* translators: %s: quote reference */
					__( 'Reference %s. We will come back to you with a price.', 'colourpix-core' ),
					$reference
				),
				'reply_to'  => Mailer::internal_recipient(),
			)
		);
	}

	/**
	 * Internal notification.
	 *
	 * @param int $quote_id Quote post ID.
	 */
	private static function notify_internally( int $quote_id ): void {
		$contact   = self::contact( $quote_id );
		$spec      = self::specification( $quote_id );
		$reference = Quote::reference( $quote_id );
		$files     = get_post_meta( $quote_id, Quote::META_FILES, true );
		$files     = is_array( $files ) ? $files : array();

		$body  = Mailer::heading( __( 'New quote request', 'colourpix-core' ) );
		$body .= Mailer::table(
			array_merge(
				array(
					__( 'Reference', 'colourpix-core' ) => $reference,
					__( 'Name', 'colourpix-core' )      => (string) ( $contact['name'] ?? '' ),
					__( 'Company', 'colourpix-core' )   => (string) ( $contact['company'] ?? '' ),
					__( 'Email', 'colourpix-core' )     => (string) ( $contact['email'] ?? '' ),
					__( 'Phone', 'colourpix-core' )     => (string) ( $contact['phone'] ?? '' ),
				),
				self::summary_rows( $quote_id, $reference, $spec, false )
			)
		);

		$notes = (string) ( $spec['notes'] ?? '' );

		if ( '' !== $notes ) {
			$body .= Mailer::paragraph( __( 'Details given:', 'colourpix-core' ) );
			$body .= Mailer::paragraph( $notes );
		}

		if ( array() !== $files ) {
			$body .= Mailer::paragraph(
				sprintf(
					/* translators: %d: number of attachments */
					_n( '%d file attached.', '%d files attached.', count( $files ), 'colourpix-core' ),
					count( $files )
				)
			);
		}

		$body .= Mailer::button(
			(string) get_edit_post_link( $quote_id, 'raw' ),
			__( 'Price this quote', 'colourpix-core' )
		);

		Mailer::send(
			Mailer::internal_recipient(),
			sprintf(
				/* translators: 1: quote reference, 2: customer or company name */
				__( '[Quote] %1$s — %2$s', 'colourpix-core' ),
				$reference,
				(string) ( $contact['company'] ?? $contact['name'] ?? '' )
			),
			$body,
			array( 'reply_to' => (string) ( $contact['email'] ?? '' ) )
		);
	}

	/**
	 * The quote has been priced and approved — tell the customer.
	 *
	 * Fired explicitly rather than off the status change, because a quote
	 * being priced is not the same as it being ready to send. Approval is
	 * what makes it sendable.
	 *
	 * @param int $quote_id Quote post ID.
	 */
	public static function on_issued( int $quote_id ): void {
		$contact = self::contact( $quote_id );
		$email   = (string) ( $contact['email'] ?? '' );

		if ( '' === $email ) {
			return;
		}

		$reference = Quote::reference( $quote_id );
		$total     = Quote::total( $quote_id );
		$currency  = Quote::currency( $quote_id );
		$valid     = (int) get_post_meta( $quote_id, Quote::META_VALID_UNTIL, true );

		$body  = Mailer::heading( __( 'Your quote is ready', 'colourpix-core' ) );
		$body .= Mailer::paragraph(
			sprintf(
				/* translators: %s: customer first name */
				__( 'Hello %s — we have costed your packaging. The figure below excludes delivery and tax, which we confirm separately.', 'colourpix-core' ),
				self::first_name( $contact )
			)
		);

		$rows = array(
			__( 'Reference', 'colourpix-core' ) => $reference,
			__( 'Total', 'colourpix-core' )     => wp_strip_all_tags( wc_price( $total, array( 'currency' => $currency ) ) ),
		);

		if ( $valid > 0 ) {
			$rows[ __( 'Valid until', 'colourpix-core' ) ] = wp_date( (string) get_option( 'date_format' ), $valid );
		}

		$body .= Mailer::table( $rows );

		$body .= Mailer::button(
			Quote_Token::url( $quote_id, $reference ),
			__( 'View and accept your quote', 'colourpix-core' )
		);

		if ( $valid > 0 ) {
			$body .= Mailer::paragraph(
				sprintf(
					/* translators: %s: date */
					__( 'Prices move with board and freight costs, so this one holds until %s. After that we would rather re-check it than hold you to a number we can no longer stand behind.', 'colourpix-core' ),
					wp_date( (string) get_option( 'date_format' ), $valid )
				)
			);
		}

		$body .= Mailer::note(
			__( 'Accepting raises an order. Nothing is charged at that point — we confirm artwork and payment before anything is produced.', 'colourpix-core' )
		);

		Mailer::send(
			$email,
			sprintf(
				/* translators: %s: quote reference */
				__( 'Your quote — %s', 'colourpix-core' ),
				$reference
			),
			$body,
			array(
				'preheader' => wp_strip_all_tags( wc_price( $total, array( 'currency' => $currency ) ) ),
				'reply_to'  => Mailer::internal_recipient(),
			)
		);
	}

	/**
	 * The customer accepted.
	 *
	 * @param int       $quote_id Quote post ID.
	 * @param \WC_Order $order    The order raised.
	 */
	public static function on_accepted( int $quote_id, $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$contact   = self::contact( $quote_id );
		$reference = Quote::reference( $quote_id );

		$body  = Mailer::heading( __( 'Quote accepted', 'colourpix-core' ) );
		$body .= Mailer::table(
			array(
				__( 'Reference', 'colourpix-core' ) => $reference,
				__( 'Order', 'colourpix-core' )     => '#' . $order->get_order_number(),
				__( 'Customer', 'colourpix-core' )  => (string) ( $contact['company'] ?? $contact['name'] ?? '' ),
				__( 'Total', 'colourpix-core' )     => wp_strip_all_tags( $order->get_formatted_order_total() ),
			)
		);

		$body .= Mailer::button(
			(string) $order->get_edit_order_url(),
			__( 'Open the order', 'colourpix-core' )
		);

		Mailer::send(
			Mailer::internal_recipient(),
			sprintf(
				/* translators: 1: quote reference, 2: order number */
				__( '[Accepted] %1$s — order #%2$s', 'colourpix-core' ),
				$reference,
				$order->get_order_number()
			),
			$body
		);
	}

	/**
	 * Summary rows shared by the customer and internal mail.
	 *
	 * @param int                 $quote_id       Quote post ID.
	 * @param string              $reference      Quote reference.
	 * @param array<string,mixed> $spec           Specification.
	 * @param bool                $with_reference Include the reference row.
	 * @return array<string,string>
	 */
	private static function summary_rows( int $quote_id, string $reference, array $spec, bool $with_reference = true ): array {
		unset( $quote_id );

		$rows = array();

		if ( $with_reference ) {
			$rows[ __( 'Reference', 'colourpix-core' ) ] = $reference;
		}

		if ( ! empty( $spec['format'] ) ) {
			$rows[ __( 'Format', 'colourpix-core' ) ] = (string) $spec['format'];
		}

		if ( ! empty( $spec['industry'] ) ) {
			$rows[ __( 'Application', 'colourpix-core' ) ] = (string) $spec['industry'];
		}

		if ( ! empty( $spec['quantity'] ) ) {
			$rows[ __( 'Quantity', 'colourpix-core' ) ] = number_format_i18n( (int) $spec['quantity'] ) . ' ' . __( 'units', 'colourpix-core' );
		}

		$dims = isset( $spec['dimensions'] ) && is_array( $spec['dimensions'] ) ? $spec['dimensions'] : array();

		if ( ! empty( $dims['width_mm'] ) ) {
			$rows[ __( 'Dimensions', 'colourpix-core' ) ] = sprintf(
				'%1$s × %2$s × %3$smm',
				$dims['width_mm'],
				$dims['depth_mm'] ?? 0,
				$dims['height_mm'] ?? 0
			);
		}

		return $rows;
	}

	/**
	 * Contact details.
	 *
	 * @param int $quote_id Quote post ID.
	 * @return array<string,mixed>
	 */
	private static function contact( int $quote_id ): array {
		$contact = get_post_meta( $quote_id, Quote::META_CONTACT, true );

		return is_array( $contact ) ? $contact : array();
	}

	/**
	 * Specification.
	 *
	 * @param int $quote_id Quote post ID.
	 * @return array<string,mixed>
	 */
	private static function specification( int $quote_id ): array {
		$spec = get_post_meta( $quote_id, Quote::META_SPECIFICATION, true );

		return is_array( $spec ) ? $spec : array();
	}

	/**
	 * First name, for a greeting that does not read like a mail merge.
	 *
	 * @param array<string,mixed> $contact Contact details.
	 */
	private static function first_name( array $contact ): string {
		$name = trim( (string) ( $contact['name'] ?? '' ) );

		if ( '' === $name ) {
			return __( 'there', 'colourpix-core' );
		}

		$parts = explode( ' ', $name );

		return $parts[0];
	}
}
