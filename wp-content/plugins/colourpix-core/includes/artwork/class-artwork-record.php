<?php
/**
 * Artwork record for one order line.
 *
 * An order line has one current artwork file and a history of what happened
 * to it. Revisions are kept rather than overwritten: when a customer replies
 * to "changes needed" with a new file, the previous one still explains why
 * the change was asked for.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Artwork;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes artwork state on an order line item.
 */
final class Artwork_Record {

	public const META_CURRENT  = '_cpx_artwork_file';
	public const META_REVISION = '_cpx_artwork_revisions';
	public const META_HISTORY  = '_cpx_artwork_history';
	public const META_FAULTS   = '_cpx_artwork_faults';

	/**
	 * The order item, or null when the id is not an order line.
	 *
	 * @param int $item_id Order item ID.
	 */
	public static function item( int $item_id ): ?\WC_Order_Item_Product {
		if ( ! function_exists( 'WC' ) ) {
			return null;
		}

		$item = \WC_Order_Factory::get_order_item( $item_id );

		return $item instanceof \WC_Order_Item_Product ? $item : null;
	}

	/**
	 * Current status for a line.
	 *
	 * Defaults to Not_Required rather than to anything that would let
	 * production start.
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 */
	public static function status( \WC_Order_Item_Product $item ): Artwork_Status {
		$stored = (string) $item->get_meta( Artwork_Status::META_KEY, true );

		return Artwork_Status::tryFrom( $stored ) ?? Artwork_Status::Not_Required;
	}

	/**
	 * The current file record, if any.
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 * @return array<string,mixed>|null
	 */
	public static function current_file( \WC_Order_Item_Product $item ): ?array {
		$file = $item->get_meta( self::META_CURRENT, true );

		return is_array( $file ) && isset( $file['path'] ) ? $file : null;
	}

	/**
	 * Attach a newly stored file.
	 *
	 * Any previous file is pushed into revisions, not deleted — the customer
	 * may need to see what was rejected, and we may need to show why.
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 * @param array<string,mixed>    $file Stored file record from Storage.
	 */
	public static function attach_file( \WC_Order_Item_Product $item, array $file ): void {
		$previous = self::current_file( $item );

		if ( null !== $previous ) {
			$revisions   = $item->get_meta( self::META_REVISION, true );
			$revisions   = is_array( $revisions ) ? $revisions : array();
			$revisions[] = $previous;

			$item->update_meta_data( self::META_REVISION, $revisions );
		}

		$item->update_meta_data( self::META_CURRENT, $file );

		// A new file supersedes any outstanding fault list.
		$item->delete_meta_data( self::META_FAULTS );

		$item->save();
	}

	/**
	 * Record the preflight faults that justify a changes-requested status.
	 *
	 * @param \WC_Order_Item_Product $item   Order item.
	 * @param array<int,string>      $faults Itemised faults.
	 */
	public static function set_faults( \WC_Order_Item_Product $item, array $faults ): void {
		$item->update_meta_data( self::META_FAULTS, array_values( array_map( 'strval', $faults ) ) );
		$item->save();
	}

	/**
	 * Outstanding faults.
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 * @return array<int,string>
	 */
	public static function faults( \WC_Order_Item_Product $item ): array {
		$faults = $item->get_meta( self::META_FAULTS, true );

		return is_array( $faults ) ? array_values( array_map( 'strval', $faults ) ) : array();
	}

	/**
	 * Append to the audit trail.
	 *
	 * Who did what and when, in order. When a dispute arises about whether
	 * artwork was approved before production, this is the answer.
	 *
	 * @param \WC_Order_Item_Product $item   Order item.
	 * @param string                 $event  What happened.
	 * @param string                 $actor  'customer', 'staff' or 'system'.
	 * @param array<string,mixed>    $detail Extra context.
	 */
	public static function log( \WC_Order_Item_Product $item, string $event, string $actor, array $detail = array() ): void {
		$history = $item->get_meta( self::META_HISTORY, true );
		$history = is_array( $history ) ? $history : array();

		$history[] = array(
			'event'   => $event,
			'actor'   => $actor,
			'user_id' => get_current_user_id(),
			'at'      => gmdate( 'c' ),
			'detail'  => $detail,
		);

		$item->update_meta_data( self::META_HISTORY, $history );
		$item->save();
	}

	/**
	 * The audit trail.
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 * @return array<int,array<string,mixed>>
	 */
	public static function history( \WC_Order_Item_Product $item ): array {
		$history = $item->get_meta( self::META_HISTORY, true );

		return is_array( $history ) ? $history : array();
	}

	/**
	 * May this user read this line's artwork?
	 *
	 * Staff, or the customer who placed the order. Upload tokens never grant
	 * read access — they are upload-only by design, because the person with
	 * the file is often not the account holder.
	 *
	 * @param \WC_Order_Item_Product $item    Order item.
	 * @param int                    $user_id User to test, 0 for current.
	 */
	public static function user_can_read( \WC_Order_Item_Product $item, int $user_id = 0 ): bool {
		$user_id = $user_id > 0 ? $user_id : get_current_user_id();

		if ( $user_id <= 0 ) {
			return false;
		}

		if ( user_can( $user_id, 'manage_woocommerce' ) ) {
			return true;
		}

		$order = $item->get_order();

		if ( ! $order instanceof \WC_Order ) {
			return false;
		}

		return (int) $order->get_customer_id() === $user_id;
	}
}
