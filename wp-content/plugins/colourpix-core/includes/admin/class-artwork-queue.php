<?php
/**
 * The artwork review queue.
 *
 * Everything waiting on us, oldest first — because the thing that goes wrong
 * with artwork review is not difficulty, it is a file sitting unlooked-at
 * while the customer assumes it is in hand.
 *
 * The approve action is the one with consequences: it is the point at which
 * production may start, the lead time begins, and responsibility for the
 * artwork passes. It is deliberately not available on a file nobody has
 * opened — the status machine requires preflight first.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Admin;

use Colourpix\Core\Artwork\Artwork_Record;
use Colourpix\Core\Artwork\Artwork_Status;
use Colourpix\Core\Artwork\Delivery;
use Colourpix\Core\Artwork\Status_Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists and acts on artwork needing attention.
 */
final class Artwork_Queue {

	private const ACTION_PREFLIGHT = 'cpx_artwork_preflight';
	private const ACTION_CHANGES   = 'cpx_artwork_changes';
	private const ACTION_APPROVE   = 'cpx_artwork_approve';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'admin_post_' . self::ACTION_PREFLIGHT, array( self::class, 'handle_preflight' ) );
		add_action( 'admin_post_' . self::ACTION_CHANGES, array( self::class, 'handle_changes' ) );
		add_action( 'admin_post_' . self::ACTION_APPROVE, array( self::class, 'handle_approve' ) );
	}

	/**
	 * Statuses that mean the ball is in our court.
	 *
	 * Awaiting_Upload and Changes_Requested are waiting on the customer, so
	 * they are shown but do not count as our backlog.
	 *
	 * @return array<int,string>
	 */
	private static function our_court(): array {
		return array( Artwork_Status::Received->value, Artwork_Status::In_Preflight->value );
	}

	/**
	 * How many items are waiting on us.
	 *
	 * Counted in the database, not by fetching every row and counting in
	 * PHP — this runs on every admin page load to draw the menu badge.
	 */
	public static function pending_count(): int {
		global $wpdb;

		$statuses     = self::our_court();
		$placeholders = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );

		$sql = "SELECT COUNT(*)
			FROM {$wpdb->prefix}woocommerce_order_itemmeta
			WHERE meta_key = %s AND meta_value IN ( {$placeholders} )";

		$params = array_merge( array( Artwork_Status::META_KEY ), $statuses );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- placeholders built from a fixed-size array above.
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $params ) );
	}

	/**
	 * Find order items by artwork status.
	 *
	 * Order items live in their own tables under both classic and HPOS
	 * storage, so this query works either way.
	 *
	 * @param array<int,string> $statuses Status values.
	 * @return array<int,int> Order item IDs.
	 */
	private static function find( array $statuses ): array {
		global $wpdb;

		if ( array() === $statuses ) {
			return array();
		}

		$placeholders = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );

		$sql = "SELECT oi.order_item_id
			FROM {$wpdb->prefix}woocommerce_order_items AS oi
			INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta AS im
				ON im.order_item_id = oi.order_item_id
			WHERE im.meta_key = %s
				AND im.meta_value IN ( {$placeholders} )
			ORDER BY oi.order_item_id ASC";

		$params = array_merge( array( Artwork_Status::META_KEY ), $statuses );

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- placeholders built from a fixed-size array above.
		$ids = $wpdb->get_col( $wpdb->prepare( $sql, $params ) );

		return array_map( 'absint', (array) $ids );
	}

	/**
	 * Render the queue.
	 */
	public static function render(): void {
		if ( ! current_user_can( Admin::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to view this.', 'colourpix-core' ), '', array( 'response' => 403 ) );
		}

		$all = array(
			Artwork_Status::Received->value,
			Artwork_Status::In_Preflight->value,
			Artwork_Status::Changes_Requested->value,
			Artwork_Status::Awaiting_Upload->value,
		);

		$items = self::find( $all );

		echo '<div class="wrap">';
		printf( '<h1>%s</h1>', esc_html__( 'Artwork', 'colourpix-core' ) );

		Admin::print_notice();

		if ( array() === $items ) {
			printf(
				'<div class="cpx-admin-card"><p>%s</p></div>',
				esc_html__( 'Nothing waiting. Every order either needs no artwork or has been approved.', 'colourpix-core' )
			);
			echo '</div>';
			return;
		}

		foreach ( $items as $item_id ) {
			self::render_item( $item_id );
		}

		echo '</div>';
	}

	/**
	 * One queue entry.
	 *
	 * @param int $item_id Order item ID.
	 */
	private static function render_item( int $item_id ): void {
		$item = Artwork_Record::item( $item_id );

		if ( null === $item ) {
			return;
		}

		$status = Artwork_Record::status( $item );
		$file   = Artwork_Record::current_file( $item );
		$order  = $item->get_order();

		echo '<div class="cpx-admin-card">';

		printf(
			'<h2>%1$s %2$s</h2>',
			esc_html( $item->get_name() ),
			wp_kses_post( Admin::artwork_chip( $status ) )
		);

		if ( $order instanceof \WC_Order ) {
			printf(
				'<p class="cpx-admin-meta">%1$s · <a href="%2$s">%3$s</a> · %4$s</p>',
				esc_html( $order->get_formatted_billing_full_name() ),
				esc_url( (string) $order->get_edit_order_url() ),
				esc_html( sprintf( '#%s', $order->get_order_number() ) ),
				esc_html( $order->get_date_created() ? $order->get_date_created()->date_i18n( (string) get_option( 'date_format' ) ) : '' )
			);
		}

		if ( null === $file ) {
			printf(
				'<p>%s</p>',
				esc_html__( 'No file yet. The customer has an upload link.', 'colourpix-core' )
			);
			echo '</div>';
			return;
		}

		printf(
			'<p><strong>%1$s</strong> <span class="cpx-admin-meta">%2$s · %3$s</span></p>',
			esc_html( (string) ( $file['original_name'] ?? '' ) ),
			esc_html( size_format( (int) ( $file['size'] ?? 0 ) ) ),
			esc_html( (string) ( $file['uploaded_at'] ?? '' ) )
		);

		/*
		 * If no scanner is attached, say so here rather than letting an
		 * unscanned file look checked. Reviewers open these on their own
		 * machines.
		 */
		if ( 'not-performed' === ( $file['scan'] ?? '' ) ) {
			printf(
				'<p class="cpx-admin-warn">%s</p>',
				esc_html__( 'This file was not malware-scanned — no scanner is configured on this site. Treat it as untrusted (U7).', 'colourpix-core' )
			);
		}

		$faults = Artwork_Record::faults( $item );

		if ( array() !== $faults ) {
			echo '<p><strong>' . esc_html__( 'Outstanding faults', 'colourpix-core' ) . '</strong></p><ul>';

			foreach ( $faults as $fault ) {
				printf( '<li>%s</li>', esc_html( $fault ) );
			}

			echo '</ul>';
		}

		self::render_actions( $item_id, $status );
		self::render_history( $item );

		echo '</div>';
	}

	/**
	 * Available actions for a status.
	 *
	 * Only what the status machine will actually permit is offered. A button
	 * that produces an error is worse than no button.
	 *
	 * @param int            $item_id Order item ID.
	 * @param Artwork_Status $status  Current status.
	 */
	private static function render_actions( int $item_id, Artwork_Status $status ): void {
		echo '<div class="cpx-admin-actions">';

		printf(
			'<a class="button" href="%1$s">%2$s</a>',
			esc_url( Delivery::url( $item_id ) ),
			esc_html__( 'Download file', 'colourpix-core' )
		);

		if ( $status->can_transition_to( Artwork_Status::In_Preflight ) ) {
			self::action_button( self::ACTION_PREFLIGHT, $item_id, __( 'Start checking', 'colourpix-core' ), 'button' );
		}

		if ( $status->can_transition_to( Artwork_Status::Approved ) ) {
			self::action_button( self::ACTION_APPROVE, $item_id, __( 'Approve for production', 'colourpix-core' ), 'button button-primary' );
		}

		echo '</div>';

		if ( $status->can_transition_to( Artwork_Status::Changes_Requested ) ) {
			self::render_changes_form( $item_id );
		}
	}

	/**
	 * A single-button POST form.
	 *
	 * @param string $action  Action name.
	 * @param int    $item_id Order item ID.
	 * @param string $label   Button label.
	 * @param string $class   Button classes.
	 */
	private static function action_button( string $action, int $item_id, string $label, string $class ): void {
		printf( '<form method="post" action="%s" style="display:inline">', esc_url( admin_url( 'admin-post.php' ) ) );
		wp_nonce_field( $action );
		printf( '<input type="hidden" name="action" value="%s">', esc_attr( $action ) );
		printf( '<input type="hidden" name="item" value="%d">', (int) $item_id );
		printf( '<button type="submit" class="%1$s">%2$s</button>', esc_attr( $class ), esc_html( $label ) );
		echo '</form>';
	}

	/**
	 * The request-changes form.
	 *
	 * One fault per line. The faults are the message — "artwork rejected"
	 * tells a designer nothing actionable, so the form will not submit empty.
	 *
	 * @param int $item_id Order item ID.
	 */
	private static function render_changes_form( int $item_id ): void {
		printf( '<form method="post" action="%s" class="cpx-admin-faults" style="margin-top:12px">', esc_url( admin_url( 'admin-post.php' ) ) );
		wp_nonce_field( self::ACTION_CHANGES );
		printf( '<input type="hidden" name="action" value="%s">', esc_attr( self::ACTION_CHANGES ) );
		printf( '<input type="hidden" name="item" value="%d">', (int) $item_id );

		printf(
			'<p><label for="cpx-faults-%1$d"><strong>%2$s</strong></label><br>'
			. '<span class="cpx-admin-meta">%3$s</span></p>',
			(int) $item_id,
			esc_html__( 'Request changes', 'colourpix-core' ),
			esc_html__( 'One fault per line. Name the measured value and the required one — "Bleed is 1mm, we need 3mm on all four edges."', 'colourpix-core' )
		);

		printf(
			'<textarea id="cpx-faults-%1$d" name="faults" rows="4" required placeholder="%2$s"></textarea>',
			(int) $item_id,
			esc_attr__( "Bleed is 1mm; we need 3mm on all four edges.\nTwo images are 180dpi at final size.\n\"Verve Display\" font is not embedded.", 'colourpix-core' )
		);

		printf(
			'<p><button type="submit" class="button">%s</button></p>',
			esc_html__( 'Send back for changes', 'colourpix-core' )
		);

		echo '</form>';
	}

	/**
	 * The audit trail.
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 */
	private static function render_history( \WC_Order_Item_Product $item ): void {
		$history = Artwork_Record::history( $item );

		if ( array() === $history ) {
			return;
		}

		echo '<details style="margin-top:12px"><summary>' . esc_html__( 'History', 'colourpix-core' ) . '</summary><ul class="cpx-admin-meta">';

		foreach ( array_reverse( $history ) as $entry ) {
			$user = (int) ( $entry['user_id'] ?? 0 );
			$who  = $user > 0 ? get_userdata( $user ) : null;

			printf(
				'<li>%1$s — %2$s (%3$s)</li>',
				esc_html( (string) ( $entry['at'] ?? '' ) ),
				esc_html( (string) ( $entry['event'] ?? '' ) ),
				esc_html( $who instanceof \WP_User ? $who->display_name : (string) ( $entry['actor'] ?? '' ) )
			);
		}

		echo '</ul></details>';
	}

	/* ---------------------------------------------------------------
	   Handlers
	   --------------------------------------------------------------- */

	/**
	 * Move to preflight.
	 */
	public static function handle_preflight(): void {
		Admin::check( self::ACTION_PREFLIGHT );

		$item = self::item_from_request();

		$result = Status_Service::transition( $item, Artwork_Status::In_Preflight, 'staff' );

		self::finish( $result, 'preflight-started' );
	}

	/**
	 * Request changes.
	 */
	public static function handle_changes(): void {
		Admin::check( self::ACTION_CHANGES );

		$item = self::item_from_request();

		$raw    = isset( $_POST['faults'] ) ? sanitize_textarea_field( wp_unslash( $_POST['faults'] ) ) : '';
		$faults = array_values( array_filter( array_map( 'trim', explode( "\n", $raw ) ) ) );

		$result = Status_Service::request_changes( $item, $faults );

		self::finish( $result, 'changes-requested' );
	}

	/**
	 * Approve.
	 */
	public static function handle_approve(): void {
		Admin::check( self::ACTION_APPROVE );

		$item = self::item_from_request();

		$result = Status_Service::approve( $item );

		self::finish( $result, 'approved' );
	}

	/**
	 * The order item named by the request, or stop.
	 */
	private static function item_from_request(): \WC_Order_Item_Product {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Admin::check() verified it.
		$item_id = isset( $_POST['item'] ) ? absint( $_POST['item'] ) : 0;

		$item = Artwork_Record::item( $item_id );

		if ( null === $item ) {
			wp_die( esc_html__( 'That order line no longer exists.', 'colourpix-core' ), '', array( 'response' => 404 ) );
		}

		return $item;
	}

	/**
	 * Redirect back with the outcome.
	 *
	 * @param true|\WP_Error $result  Outcome.
	 * @param string         $success Notice key on success.
	 */
	private static function finish( $result, string $success ): void {
		$url = admin_url( 'admin.php?page=' . Admin::MENU_SLUG );

		if ( is_wp_error( $result ) ) {
			Admin::redirect( $url, 'failed', $result->get_error_message() );
		}

		Admin::redirect( $url, $success );
	}
}
