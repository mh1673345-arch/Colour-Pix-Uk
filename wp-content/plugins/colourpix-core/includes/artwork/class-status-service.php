<?php
/**
 * Artwork status transitions.
 *
 * Every status change goes through here. The enum knows which transitions are
 * legal; this applies them, records who did it, and fires the events other
 * code hangs off.
 *
 * The rule that matters: production may start only on Approved. Received is
 * explicitly not enough, and the transition machine will not let an
 * integration quietly treat it as though it were.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Artwork;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Applies and validates artwork status changes.
 */
final class Status_Service {

	/**
	 * Move a line's artwork to a new status.
	 *
	 * @param \WC_Order_Item_Product $item   Order item.
	 * @param Artwork_Status         $to     Target status.
	 * @param string                 $actor  'customer', 'staff' or 'system'.
	 * @param array<string,mixed>    $detail Context for the audit trail.
	 * @return true|\WP_Error
	 */
	public static function transition( \WC_Order_Item_Product $item, Artwork_Status $to, string $actor = 'system', array $detail = array() ) {
		$from = Artwork_Record::status( $item );

		if ( $from === $to ) {
			return true;
		}

		if ( ! $from->can_transition_to( $to ) ) {
			return new \WP_Error(
				'colourpix_illegal_transition',
				sprintf(
					/* translators: 1: current status, 2: attempted status */
					__( 'Artwork cannot go from %1$s to %2$s.', 'colourpix-core' ),
					$from->label(),
					$to->label()
				),
				array(
					'from' => $from->value,
					'to'   => $to->value,
				)
			);
		}

		$item->update_meta_data( Artwork_Status::META_KEY, $to->value );
		$item->save();

		Artwork_Record::log(
			$item,
			sprintf( '%s → %s', $from->value, $to->value ),
			$actor,
			$detail
		);

		/**
		 * Fires after an artwork status change.
		 *
		 * Notifications, production handoff (U12) and admin alerts hang off
		 * this rather than off the places that happen to call transition().
		 *
		 * @param \WC_Order_Item_Product $item  Order item.
		 * @param Artwork_Status         $to    New status.
		 * @param Artwork_Status         $from  Previous status.
		 * @param string                 $actor Who made the change.
		 */
		do_action( 'colourpix_artwork_status_changed', $item, $to, $from, $actor );

		return true;
	}

	/**
	 * Record a received upload.
	 *
	 * Called after Storage has written the file. Handles the two legal entry
	 * points — a first upload against Awaiting_Upload, and a replacement
	 * against Changes_Requested.
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 * @param array<string,mixed>    $file Stored file record.
	 * @return true|\WP_Error
	 */
	public static function record_upload( \WC_Order_Item_Product $item, array $file ) {
		$from = Artwork_Record::status( $item );

		if ( ! in_array( $from, array( Artwork_Status::Awaiting_Upload, Artwork_Status::Changes_Requested ), true ) ) {
			return new \WP_Error(
				'colourpix_upload_not_expected',
				__( 'This order is not waiting for artwork at the moment.', 'colourpix-core' )
			);
		}

		Artwork_Record::attach_file( $item, $file );

		$result = self::transition(
			$item,
			Artwork_Status::Received,
			'customer',
			array(
				'file' => $file['original_name'] ?? '',
				'size' => $file['size'] ?? 0,
				'scan' => $file['scan'] ?? 'not-performed',
			)
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return true;
	}

	/**
	 * Reject a file with itemised faults.
	 *
	 * The faults are the message. "Artwork rejected" tells a designer
	 * nothing; "bleed is 1mm, we need 3mm on all four edges" is actionable.
	 *
	 * @param \WC_Order_Item_Product $item   Order item.
	 * @param array<int,string>      $faults What is wrong, specifically.
	 * @return true|\WP_Error
	 */
	public static function request_changes( \WC_Order_Item_Product $item, array $faults ) {
		if ( array() === $faults ) {
			return new \WP_Error(
				'colourpix_no_faults',
				__( 'List what needs changing before asking the customer to change it.', 'colourpix-core' )
			);
		}

		Artwork_Record::set_faults( $item, $faults );

		return self::transition(
			$item,
			Artwork_Status::Changes_Requested,
			'staff',
			array( 'faults' => $faults )
		);
	}

	/**
	 * Approve for production.
	 *
	 * This is the point at which the lead time starts, and the point at which
	 * responsibility for the artwork passes. It cannot be reached without
	 * passing through preflight.
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 * @return true|\WP_Error
	 */
	public static function approve( \WC_Order_Item_Product $item ) {
		if ( null === Artwork_Record::current_file( $item ) ) {
			return new \WP_Error(
				'colourpix_nothing_to_approve',
				__( 'There is no artwork on this line to approve.', 'colourpix-core' )
			);
		}

		return self::transition( $item, Artwork_Status::Approved, 'staff' );
	}

	/**
	 * Is every line on an order cleared for production?
	 *
	 * Approved or Not_Required. Nothing else counts, which is the whole
	 * point of distinguishing Received from Approved.
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function order_cleared_for_production( \WC_Order $order ): bool {
		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}

			if ( ! Artwork_Record::status( $item )->allows_production() ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Lines across an order that are waiting on the customer.
	 *
	 * Drives the single "needs you" queue in the account area.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<int,\WC_Order_Item_Product>
	 */
	public static function awaiting_customer( \WC_Order $order ): array {
		$waiting = array();

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}

			if ( Artwork_Record::status( $item )->awaits_customer() ) {
				$waiting[] = $item;
			}
		}

		return $waiting;
	}
}
