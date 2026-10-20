<?php
/**
 * Upload reminders.
 *
 * An order sitting in "artwork needed" is a customer who has paid attention
 * once and not come back. A reminder helps. Four reminders is harassment, and
 * a reminder that keeps arriving after someone has given up is worse than
 * none — it teaches them that our mail is noise.
 *
 * So: three reminders, at 3, 7 and 14 days after the order, and then we stop
 * and raise it internally instead. A human chasing once is worth more than a
 * cron job chasing forever.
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
 * Schedules and sends upload reminders.
 */
final class Reminders {

	public const HOOK = 'colourpix_artwork_reminders';

	public const META_SENT      = '_cpx_reminders_sent';
	public const META_LAST_SENT = '_cpx_reminder_last';
	public const META_ESCALATED = '_cpx_reminder_escalated';

	/** Days after the order at which each reminder is due. */
	private const SCHEDULE = array( 3, 7, 14 );

	/** How many items one run will touch, so a backlog cannot stall cron. */
	private const BATCH = 50;

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( self::HOOK, array( self::class, 'run' ) );
	}

	/**
	 * Schedule the daily sweep.
	 */
	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK );
		}
	}

	/**
	 * Clear it.
	 */
	public static function unschedule(): void {
		$timestamp = wp_next_scheduled( self::HOOK );

		if ( false !== $timestamp ) {
			wp_unschedule_event( $timestamp, self::HOOK );
		}
	}

	/**
	 * The daily sweep.
	 */
	public static function run(): void {
		foreach ( self::awaiting_upload() as $item_id ) {
			self::consider( $item_id );
		}
	}

	/**
	 * Order items still waiting for a file.
	 *
	 * @return array<int,int>
	 */
	private static function awaiting_upload(): array {
		global $wpdb;

		$sql = "SELECT oi.order_item_id
			FROM {$wpdb->prefix}woocommerce_order_items AS oi
			INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta AS im
				ON im.order_item_id = oi.order_item_id
			WHERE im.meta_key = %s AND im.meta_value = %s
			ORDER BY oi.order_item_id ASC
			LIMIT %d";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col(
			$wpdb->prepare( $sql, Artwork_Status::META_KEY, Artwork_Status::Awaiting_Upload->value, self::BATCH )
		);

		return array_map( 'absint', (array) $ids );
	}

	/**
	 * Decide whether this item is due a reminder.
	 *
	 * @param int $item_id Order item ID.
	 */
	private static function consider( int $item_id ): void {
		$item = Artwork_Record::item( $item_id );

		if ( null === $item ) {
			return;
		}

		// Re-check rather than trusting the query: status may have moved.
		if ( Artwork_Status::Awaiting_Upload !== Artwork_Record::status( $item ) ) {
			return;
		}

		$order = $item->get_order();

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$created = $order->get_date_created();

		if ( null === $created ) {
			return;
		}

		$days_waiting = (int) floor( ( time() - $created->getTimestamp() ) / DAY_IN_SECONDS );
		$sent         = (int) $item->get_meta( self::META_SENT, true );

		if ( $sent >= count( self::SCHEDULE ) ) {
			self::escalate( $item, $order, $days_waiting );
			return;
		}

		if ( $days_waiting < self::SCHEDULE[ $sent ] ) {
			return;
		}

		/*
		 * Belt and braces against a cron that fires twice, or a sweep that
		 * runs after a manual trigger: never two reminders in a day.
		 */
		$last = (int) $item->get_meta( self::META_LAST_SENT, true );

		if ( $last > 0 && ( time() - $last ) < DAY_IN_SECONDS ) {
			return;
		}

		self::send( $item, $order, $sent + 1, $days_waiting );
	}

	/**
	 * Send one reminder.
	 *
	 * @param \WC_Order_Item_Product $item         Order item.
	 * @param \WC_Order              $order        Order.
	 * @param int                    $number       Which reminder this is.
	 * @param int                    $days_waiting Days since the order.
	 */
	private static function send( \WC_Order_Item_Product $item, \WC_Order $order, int $number, int $days_waiting ): void {
		$is_last = $number >= count( self::SCHEDULE );

		$body  = Mailer::heading( __( 'We still need your artwork', 'colourpix-core' ) );
		$body .= Mailer::paragraph(
			sprintf(
				/* translators: %d: number of days */
				_n(
					'Your order has been with us for %d day and we cannot start it until your print-ready file arrives.',
					'Your order has been with us for %d days and we cannot start it until your print-ready file arrives.',
					$days_waiting,
					'colourpix-core'
				),
				$days_waiting
			)
		);

		$body .= Mailer::table(
			array(
				__( 'Order', 'colourpix-core' ) => '#' . $order->get_order_number(),
				__( 'Item', 'colourpix-core' )  => $item->get_name(),
			)
		);

		$body .= Mailer::button(
			Upload_Token::url( $order->get_id(), $item->get_id() ),
			__( 'Send your artwork', 'colourpix-core' )
		);

		if ( $is_last ) {
			/*
			 * Say plainly that this is the last automated message. Going
			 * quiet without warning reads as the order having been forgotten.
			 */
			$body .= Mailer::paragraph(
				__( 'This is the last automatic reminder we will send. Your order is not cancelled and nothing is lost — we will simply hold it until we hear from you, and one of us will follow up personally.', 'colourpix-core' )
			);
		}

		$body .= Mailer::note(
			__( 'Stuck on the file itself? Reply to this email and we will help — send what you have and we will tell you what is missing.', 'colourpix-core' )
		);

		$sent = Mailer::send(
			$order->get_billing_email(),
			sprintf(
				/* translators: %s: order number */
				__( 'Reminder: artwork needed for order #%s', 'colourpix-core' ),
				$order->get_order_number()
			),
			$body,
			array(
				'preheader' => __( 'We cannot start production until your file arrives.', 'colourpix-core' ),
				'reply_to'  => Mailer::internal_recipient(),
			)
		);

		if ( ! $sent ) {
			return;
		}

		$item->update_meta_data( self::META_SENT, $number );
		$item->update_meta_data( self::META_LAST_SENT, time() );
		$item->save();

		Artwork_Record::log(
			$item,
			sprintf( 'reminder %d sent', $number ),
			'system',
			array( 'days_waiting' => $days_waiting )
		);
	}

	/**
	 * Hand it to a person.
	 *
	 * Once, not daily — the escalation flag is what stops this becoming the
	 * same problem pointed at the inbox instead of the customer.
	 *
	 * @param \WC_Order_Item_Product $item         Order item.
	 * @param \WC_Order              $order        Order.
	 * @param int                    $days_waiting Days since the order.
	 */
	private static function escalate( \WC_Order_Item_Product $item, \WC_Order $order, int $days_waiting ): void {
		if ( $item->get_meta( self::META_ESCALATED, true ) ) {
			return;
		}

		$body  = Mailer::heading( __( 'Order stalled waiting for artwork', 'colourpix-core' ) );
		$body .= Mailer::paragraph(
			__( 'Three automatic reminders have gone unanswered. No more will be sent — this one needs a person.', 'colourpix-core' )
		);

		$body .= Mailer::table(
			array(
				__( 'Order', 'colourpix-core' )    => '#' . $order->get_order_number(),
				__( 'Customer', 'colourpix-core' ) => $order->get_formatted_billing_full_name(),
				__( 'Email', 'colourpix-core' )    => $order->get_billing_email(),
				__( 'Phone', 'colourpix-core' )    => $order->get_billing_phone(),
				__( 'Item', 'colourpix-core' )     => $item->get_name(),
				__( 'Waiting', 'colourpix-core' )  => sprintf(
					/* translators: %d: days */
					_n( '%d day', '%d days', $days_waiting, 'colourpix-core' ),
					$days_waiting
				),
			)
		);

		$body .= Mailer::button(
			(string) $order->get_edit_order_url(),
			__( 'Open the order', 'colourpix-core' )
		);

		Mailer::send(
			Mailer::internal_recipient(),
			sprintf(
				/* translators: 1: order number, 2: days waiting */
				__( '[Stalled] Order #%1$s — %2$d days without artwork', 'colourpix-core' ),
				$order->get_order_number(),
				$days_waiting
			),
			$body
		);

		$item->update_meta_data( self::META_ESCALATED, time() );
		$item->save();

		Artwork_Record::log( $item, 'escalated to staff', 'system', array( 'days_waiting' => $days_waiting ) );
	}
}
