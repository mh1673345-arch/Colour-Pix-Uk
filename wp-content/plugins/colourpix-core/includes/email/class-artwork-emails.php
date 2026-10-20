<?php
/**
 * Artwork status emails.
 *
 * Not every transition is worth an email. `received → in-preflight` is an
 * internal bookkeeping move; mailing a customer "we have opened your file"
 * trains them to ignore us, which is expensive the day we need them to read
 * one. Three transitions get mail:
 *
 *   → received           confirm arrival, and be clear it is not approval
 *   → changes-requested  the faults, which is the whole point
 *   → approved           production starts, and so does the lead time
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Email;

use Colourpix\Core\Artwork\Artwork_Record;
use Colourpix\Core\Artwork\Artwork_Status;
use Colourpix\Core\Artwork\Upload_Token;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends artwork-related mail.
 */
final class Artwork_Emails {

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'colourpix_artwork_status_changed', array( self::class, 'on_change' ), 10, 4 );
	}

	/**
	 * Route a status change to the right message, if any.
	 *
	 * @param mixed $item  Order item.
	 * @param mixed $to    New status.
	 * @param mixed $from  Previous status.
	 * @param mixed $actor Who made the change.
	 */
	public static function on_change( $item, $to, $from, $actor ): void {
		unset( $from );

		if ( ! $item instanceof \WC_Order_Item_Product || ! $to instanceof Artwork_Status ) {
			return;
		}

		switch ( $to ) {
			case Artwork_Status::Received:
				self::on_received( $item, (string) $actor );
				break;

			case Artwork_Status::Changes_Requested:
				self::on_changes_requested( $item );
				break;

			case Artwork_Status::Approved:
				self::on_approved( $item );
				break;

			default:
				// Internal states do not warrant a message.
				break;
		}
	}

	/**
	 * Artwork arrived.
	 *
	 * The subject line says "received, not yet checked" on purpose. Phase 1
	 * section 4.5 turns on a customer never mistaking receipt for approval,
	 * and the subject line is the part most people read.
	 *
	 * @param \WC_Order_Item_Product $item  Order item.
	 * @param string                 $actor Who triggered it.
	 */
	private static function on_received( \WC_Order_Item_Product $item, string $actor ): void {
		$order = $item->get_order();

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$file = Artwork_Record::current_file( $item );

		// To the customer.
		$body  = Mailer::heading( __( 'Received, not yet checked', 'colourpix-core' ) );
		$body .= Mailer::paragraph(
			__( 'Your file is stored safely. It has not been reviewed yet, and production has not started.', 'colourpix-core' )
		);

		$body .= Mailer::table(
			array(
				__( 'Order', 'colourpix-core' ) => '#' . $order->get_order_number(),
				__( 'Item', 'colourpix-core' )  => $item->get_name(),
				__( 'File', 'colourpix-core' )  => (string) ( $file['original_name'] ?? '' ),
			)
		);

		$body .= Mailer::paragraph( __( 'Next, we check:', 'colourpix-core' ) );
		$body .= Mailer::list_items(
			array(
				__( 'Bleed and trim against the die-line', 'colourpix-core' ),
				__( 'Image resolution at final size', 'colourpix-core' ),
				__( 'CMYK colour mode', 'colourpix-core' ),
				__( 'Fonts embedded or outlined', 'colourpix-core' ),
			)
		);

		$body .= Mailer::paragraph(
			__( 'If anything needs changing we will come back with exactly what and why. If it is good to go, we will ask you to approve it — and that is when production starts.', 'colourpix-core' )
		);

		Mailer::send(
			$order->get_billing_email(),
			sprintf(
				/* translators: %s: order number */
				__( 'Artwork received for order #%s — not yet checked', 'colourpix-core' ),
				$order->get_order_number()
			),
			$body,
			array(
				'preheader' => __( 'Stored safely. We have not reviewed it yet.', 'colourpix-core' ),
				'reply_to'  => Mailer::internal_recipient(),
			)
		);

		// And to us, so it does not sit unnoticed.
		if ( 'staff' !== $actor ) {
			$internal  = Mailer::heading( __( 'Artwork to check', 'colourpix-core' ) );
			$internal .= Mailer::table(
				array(
					__( 'Order', 'colourpix-core' )    => '#' . $order->get_order_number(),
					__( 'Customer', 'colourpix-core' ) => $order->get_formatted_billing_full_name(),
					__( 'Item', 'colourpix-core' )     => $item->get_name(),
					__( 'File', 'colourpix-core' )     => (string) ( $file['original_name'] ?? '' ),
					__( 'Scan', 'colourpix-core' )     => (string) ( $file['scan'] ?? 'not-performed' ),
				)
			);

			$internal .= Mailer::button(
				admin_url( 'admin.php?page=colourpix' ),
				__( 'Open the artwork queue', 'colourpix-core' )
			);

			Mailer::send(
				Mailer::internal_recipient(),
				sprintf(
					/* translators: %s: order number */
					__( '[Artwork] New file on order #%s', 'colourpix-core' ),
					$order->get_order_number()
				),
				$internal
			);
		}
	}

	/**
	 * Changes needed.
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 */
	private static function on_changes_requested( \WC_Order_Item_Product $item ): void {
		$order = $item->get_order();

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$faults = Artwork_Record::faults( $item );

		$body  = Mailer::heading( __( 'Your artwork needs a change', 'colourpix-core' ) );
		$body .= Mailer::paragraph(
			__( 'We checked your file and it is not quite ready to print. Here is exactly what needs fixing:', 'colourpix-core' )
		);

		$body .= Mailer::list_items( $faults );

		$body .= Mailer::paragraph(
			__( 'Send a corrected file using the same link and we will check it again. Nothing is lost — your order is waiting.', 'colourpix-core' )
		);

		$body .= Mailer::button(
			Upload_Token::url( $order->get_id(), $item->get_id() ),
			__( 'Send a corrected file', 'colourpix-core' )
		);

		$body .= Mailer::note(
			__( 'Not sure what one of these means? Reply to this email and we will explain — it is quicker than guessing.', 'colourpix-core' )
		);

		Mailer::send(
			$order->get_billing_email(),
			sprintf(
				/* translators: %s: order number */
				__( 'Action needed: artwork for order #%s', 'colourpix-core' ),
				$order->get_order_number()
			),
			$body,
			array(
				'preheader' => array() !== $faults ? (string) $faults[0] : __( 'A small change is needed before we can print.', 'colourpix-core' ),
				'reply_to'  => Mailer::internal_recipient(),
			)
		);
	}

	/**
	 * Approved.
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 */
	private static function on_approved( \WC_Order_Item_Product $item ): void {
		$order = $item->get_order();

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$body  = Mailer::heading( __( 'Artwork approved — production starts', 'colourpix-core' ) );
		$body .= Mailer::paragraph(
			__( 'Your artwork has been checked and signed off. We are putting it into production now.', 'colourpix-core' )
		);

		$body .= Mailer::table(
			array(
				__( 'Order', 'colourpix-core' ) => '#' . $order->get_order_number(),
				__( 'Item', 'colourpix-core' )  => $item->get_name(),
			)
		);

		/*
		 * No delivery date here. Lead times are U4, and the one thing worse
		 * than withholding a date is inventing one at the exact moment a
		 * customer starts counting.
		 */
		$body .= Mailer::paragraph(
			__( 'Your lead time runs from today, not from when you ordered — production could not start until this point.', 'colourpix-core' )
		);

		$body .= Mailer::note(
			__( 'We will email again when your order is dispatched.', 'colourpix-core' )
		);

		Mailer::send(
			$order->get_billing_email(),
			sprintf(
				/* translators: %s: order number */
				__( 'Artwork approved for order #%s', 'colourpix-core' ),
				$order->get_order_number()
			),
			$body,
			array(
				'preheader' => __( 'Checked, signed off, and into production.', 'colourpix-core' ),
				'reply_to'  => Mailer::internal_recipient(),
			)
		);
	}
}
