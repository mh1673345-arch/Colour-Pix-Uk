<?php
/**
 * Quote pricing and approval.
 *
 * Pricing and approving are separate acts on purpose. Whoever builds a quote
 * is not necessarily the person who may commit the business to it, and
 * approval authority is an open commercial question (U3). So the pricing
 * form saves numbers; a second, explicit action approves them.
 *
 * Approval is bound to the exact figures approved. Editing anything a
 * customer would be agreeing to voids it, and the screen says so rather than
 * letting someone discover it at acceptance.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Admin;

use Colourpix\Core\Artwork\Delivery;
use Colourpix\Core\Quotes\Quote;
use Colourpix\Core\Quotes\Quote_Status;
use Colourpix\Core\Quotes\Quote_Token;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin screens for quotes.
 */
final class Quote_Admin {

	private const ACTION_PRICE   = 'cpx_quote_price';
	private const ACTION_APPROVE = 'cpx_quote_approve';

	/** Blank rows offered alongside any existing lines. */
	private const BLANK_ROWS = 3;

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'add_meta_boxes', array( self::class, 'meta_boxes' ) );
		add_action( 'admin_post_' . self::ACTION_PRICE, array( self::class, 'handle_price' ) );
		add_action( 'admin_post_' . self::ACTION_APPROVE, array( self::class, 'handle_approve' ) );
		add_action( 'admin_notices', array( self::class, 'notices' ) );

		add_filter( 'manage_' . Quote::POST_TYPE . '_posts_columns', array( self::class, 'columns' ) );
		add_action( 'manage_' . Quote::POST_TYPE . '_posts_custom_column', array( self::class, 'column' ), 10, 2 );
	}

	/**
	 * Notices on the quote screens.
	 */
	public static function notices(): void {
		$screen = get_current_screen();

		if ( $screen instanceof \WP_Screen && Quote::POST_TYPE === $screen->post_type ) {
			Admin::print_notice();
		}
	}

	/**
	 * List table columns.
	 *
	 * @param mixed $columns Existing columns.
	 * @return array<string,string>
	 */
	public static function columns( $columns ): array {
		$columns = is_array( $columns ) ? $columns : array();

		unset( $columns['date'] );

		$columns['cpx_status']   = __( 'Status', 'colourpix-core' );
		$columns['cpx_customer'] = __( 'Customer', 'colourpix-core' );
		$columns['cpx_total']    = __( 'Total', 'colourpix-core' );
		$columns['cpx_valid']    = __( 'Valid until', 'colourpix-core' );
		$columns['date']         = __( 'Received', 'colourpix-core' );

		return $columns;
	}

	/**
	 * Column content.
	 *
	 * @param mixed $column  Column key.
	 * @param mixed $post_id Post ID.
	 */
	public static function column( $column, $post_id ): void {
		$post_id = (int) $post_id;

		switch ( (string) $column ) {
			case 'cpx_status':
				$status  = Quote::effective_status( $post_id );
				$variant = str_replace( 'cpx-chip--', '', $status->chip_class() );

				printf(
					'<span class="cpx-admin-chip cpx-admin-chip--%1$s">%2$s</span>',
					esc_attr( $variant ),
					esc_html( $status->label() )
				);

				if ( Quote_Status::Quoted === $status && ! Quote::is_approved( $post_id ) ) {
					printf(
						'<br><span class="cpx-admin-meta">%s</span>',
						esc_html__( 'Not approved', 'colourpix-core' )
					);
				}
				break;

			case 'cpx_customer':
				$contact = get_post_meta( $post_id, Quote::META_CONTACT, true );
				$contact = is_array( $contact ) ? $contact : array();

				printf(
					'%1$s<br><span class="cpx-admin-meta">%2$s</span>',
					esc_html( (string) ( $contact['name'] ?? '' ) ),
					esc_html( (string) ( $contact['company'] ?? $contact['email'] ?? '' ) )
				);
				break;

			case 'cpx_total':
				$total = Quote::total( $post_id );

				echo $total > 0.0
					? esc_html( wp_strip_all_tags( wc_price( $total, array( 'currency' => Quote::currency( $post_id ) ) ) ) )
					: '&mdash;';
				break;

			case 'cpx_valid':
				$valid = (int) get_post_meta( $post_id, Quote::META_VALID_UNTIL, true );

				echo $valid > 0
					? esc_html( wp_date( (string) get_option( 'date_format' ), $valid ) )
					: '&mdash;';
				break;
		}
	}

	/**
	 * Meta boxes on the quote editor.
	 */
	public static function meta_boxes(): void {
		add_meta_box(
			'cpx-quote-request',
			__( 'What was asked for', 'colourpix-core' ),
			array( self::class, 'render_request' ),
			Quote::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'cpx-quote-pricing',
			__( 'Pricing', 'colourpix-core' ),
			array( self::class, 'render_pricing' ),
			Quote::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'cpx-quote-status',
			__( 'Status', 'colourpix-core' ),
			array( self::class, 'render_status' ),
			Quote::POST_TYPE,
			'side',
			'high'
		);
	}

	/**
	 * The submission.
	 *
	 * @param \WP_Post $post Quote post.
	 */
	public static function render_request( \WP_Post $post ): void {
		$contact = get_post_meta( $post->ID, Quote::META_CONTACT, true );
		$spec    = get_post_meta( $post->ID, Quote::META_SPECIFICATION, true );
		$files   = get_post_meta( $post->ID, Quote::META_FILES, true );

		$contact = is_array( $contact ) ? $contact : array();
		$spec    = is_array( $spec ) ? $spec : array();
		$files   = is_array( $files ) ? $files : array();

		echo '<table class="widefat striped"><tbody>';

		self::row( __( 'Name', 'colourpix-core' ), (string) ( $contact['name'] ?? '' ) );
		self::row( __( 'Company', 'colourpix-core' ), (string) ( $contact['company'] ?? '' ) );
		self::row( __( 'Email', 'colourpix-core' ), (string) ( $contact['email'] ?? '' ) );
		self::row( __( 'Phone', 'colourpix-core' ), (string) ( $contact['phone'] ?? '' ) );
		self::row( __( 'Format', 'colourpix-core' ), (string) ( $spec['format'] ?? '' ) );
		self::row( __( 'Application', 'colourpix-core' ), (string) ( $spec['industry'] ?? '' ) );
		self::row( __( 'Quantity', 'colourpix-core' ), isset( $spec['quantity'] ) ? number_format_i18n( (int) $spec['quantity'] ) : '' );

		$dims = isset( $spec['dimensions'] ) && is_array( $spec['dimensions'] ) ? $spec['dimensions'] : array();

		if ( ! empty( $dims['width_mm'] ) ) {
			self::row(
				__( 'Dimensions', 'colourpix-core' ),
				sprintf(
					/* translators: 1: width, 2: depth, 3: height */
					__( '%1$s × %2$s × %3$smm', 'colourpix-core' ),
					$dims['width_mm'],
					$dims['depth_mm'] ?? 0,
					$dims['height_mm'] ?? 0
				)
			);
		}

		self::row( __( 'Details', 'colourpix-core' ), (string) ( $spec['notes'] ?? '' ) );

		echo '</tbody></table>';

		if ( array() !== $files ) {
			printf( '<p><strong>%s</strong></p><ul>', esc_html__( 'Attachments', 'colourpix-core' ) );

			foreach ( $files as $index => $file ) {
				printf(
					'<li><a href="%1$s">%2$s</a> <span class="cpx-admin-meta">%3$s%4$s</span></li>',
					esc_url( Delivery::quote_url( $post->ID, (int) $index ) ),
					esc_html( (string) ( $file['original_name'] ?? '' ) ),
					esc_html( size_format( (int) ( $file['size'] ?? 0 ) ) ),
					'not-performed' === ( $file['scan'] ?? '' )
						? esc_html__( ' · not malware-scanned', 'colourpix-core' )
						: ''
				);
			}

			echo '</ul>';
		}
	}

	/**
	 * The pricing editor.
	 *
	 * @param \WP_Post $post Quote post.
	 */
	public static function render_pricing( \WP_Post $post ): void {
		$lines    = Quote::lines( $post->ID );
		$currency = Quote::currency( $post->ID );
		$valid    = (int) get_post_meta( $post->ID, Quote::META_VALID_UNTIL, true );

		if ( Quote::is_approved( $post->ID ) ) {
			printf(
				'<div class="notice notice-warning inline"><p>%s</p></div>',
				esc_html__( 'This quote is approved. Changing any figure below will withdraw that approval, and it will need approving again before the customer can accept it.', 'colourpix-core' )
			);
		}

		printf( '<form method="post" action="%s">', esc_url( admin_url( 'admin-post.php' ) ) );
		wp_nonce_field( self::ACTION_PRICE );
		printf( '<input type="hidden" name="action" value="%s">', esc_attr( self::ACTION_PRICE ) );
		printf( '<input type="hidden" name="quote" value="%d">', (int) $post->ID );

		echo '<table class="widefat cpx-lines"><thead><tr>';
		printf( '<th>%s</th>', esc_html__( 'Description', 'colourpix-core' ) );
		printf( '<th>%s</th>', esc_html__( 'Units', 'colourpix-core' ) );
		printf( '<th>%s</th>', esc_html__( 'Total excluding tax', 'colourpix-core' ) );
		echo '</tr></thead><tbody>';

		$rows = max( count( $lines ) + self::BLANK_ROWS, self::BLANK_ROWS );

		for ( $i = 0; $i < $rows; $i++ ) {
			$line = $lines[ $i ] ?? array();

			printf(
				'<tr>'
				. '<td><input type="text" name="lines[%1$d][description]" value="%2$s"></td>'
				. '<td><input type="number" name="lines[%1$d][quantity]" min="0" step="1" value="%3$s"></td>'
				. '<td><input type="number" name="lines[%1$d][total]" min="0" step="0.01" value="%4$s"></td>'
				. '</tr>',
				$i,
				esc_attr( (string) ( $line['description'] ?? '' ) ),
				esc_attr( (string) ( $line['quantity'] ?? '' ) ),
				esc_attr( (string) ( $line['total'] ?? '' ) )
			);
		}

		echo '</tbody></table>';

		echo '<p>';
		printf( '<label for="cpx-currency">%s</label> ', esc_html__( 'Currency', 'colourpix-core' ) );
		echo '<select id="cpx-currency" name="currency">';

		foreach ( array( 'GBP', 'USD' ) as $code ) {
			printf(
				'<option value="%1$s"%2$s>%1$s</option>',
				esc_attr( $code ),
				selected( $currency, $code, false )
			);
		}

		echo '</select> ';

		printf( '<label for="cpx-valid">%s</label> ', esc_html__( 'Valid until', 'colourpix-core' ) );
		printf(
			'<input type="date" id="cpx-valid" name="valid_until" value="%s">',
			esc_attr( $valid > 0 ? gmdate( 'Y-m-d', $valid ) : gmdate( 'Y-m-d', time() + ( Quote::DEFAULT_VALIDITY_DAYS * DAY_IN_SECONDS ) ) )
		);
		echo '</p>';

		printf(
			'<p class="cpx-admin-meta">%s</p>',
			esc_html__( 'Saving prices does not issue the quote. It still needs approving before the customer can accept it.', 'colourpix-core' )
		);

		printf(
			'<p><button type="submit" class="button button-primary">%s</button></p>',
			esc_html__( 'Save prices', 'colourpix-core' )
		);

		echo '</form>';
	}

	/**
	 * Status, approval and the customer link.
	 *
	 * @param \WP_Post $post Quote post.
	 */
	public static function render_status( \WP_Post $post ): void {
		$status   = Quote::effective_status( $post->ID );
		$approved = Quote::is_approved( $post->ID );
		$variant  = str_replace( 'cpx-chip--', '', $status->chip_class() );

		printf(
			'<p><span class="cpx-admin-chip cpx-admin-chip--%1$s">%2$s</span></p>',
			esc_attr( $variant ),
			esc_html( $status->label() )
		);

		$order_id = (int) get_post_meta( $post->ID, Quote::META_ORDER_ID, true );

		if ( $order_id > 0 ) {
			$order = wc_get_order( $order_id );

			if ( $order instanceof \WC_Order ) {
				printf(
					'<p>%1$s <a href="%2$s">#%3$s</a></p>',
					esc_html__( 'Accepted — order', 'colourpix-core' ),
					esc_url( (string) $order->get_edit_order_url() ),
					esc_html( $order->get_order_number() )
				);
			}
		}

		if ( Quote_Status::Quoted === $status ) {
			if ( $approved ) {
				printf(
					'<p><span class="cpx-admin-chip cpx-admin-chip--ok">%s</span></p>',
					esc_html__( 'Approved for acceptance', 'colourpix-core' )
				);
			} else {
				printf(
					'<p><span class="cpx-admin-chip cpx-admin-chip--attention">%s</span></p>',
					esc_html__( 'Not approved — the customer cannot accept this yet', 'colourpix-core' )
				);

				printf( '<form method="post" action="%s">', esc_url( admin_url( 'admin-post.php' ) ) );
				wp_nonce_field( self::ACTION_APPROVE );
				printf( '<input type="hidden" name="action" value="%s">', esc_attr( self::ACTION_APPROVE ) );
				printf( '<input type="hidden" name="quote" value="%d">', (int) $post->ID );
				printf(
					'<p><button type="submit" class="button button-primary">%s</button></p>',
					esc_html__( 'Approve this quote', 'colourpix-core' )
				);
				echo '</form>';
			}
		}

		$reference = Quote::reference( $post->ID );

		if ( '' !== $reference ) {
			printf(
				'<p><strong>%1$s</strong><br><input type="text" readonly class="widefat" value="%2$s" onfocus="this.select()"></p>'
				. '<p class="cpx-admin-meta">%3$s</p>',
				esc_html__( 'Customer link', 'colourpix-core' ),
				esc_attr( Quote_Token::url( $post->ID, $reference ) ),
				esc_html__( 'Anyone with this link can view and accept the quote. Send it to the customer, not into a public channel.', 'colourpix-core' )
			);
		}

		$history = Quote::history( $post->ID );

		if ( array() !== $history ) {
			echo '<details><summary>' . esc_html__( 'History', 'colourpix-core' ) . '</summary><ul class="cpx-admin-meta">';

			foreach ( array_reverse( $history ) as $entry ) {
				printf(
					'<li>%1$s — %2$s</li>',
					esc_html( (string) ( $entry['at'] ?? '' ) ),
					esc_html( (string) ( $entry['event'] ?? '' ) )
				);
			}

			echo '</ul></details>';
		}
	}

	/* ---------------------------------------------------------------
	   Handlers
	   --------------------------------------------------------------- */

	/**
	 * Save prices.
	 */
	public static function handle_price(): void {
		Admin::check( self::ACTION_PRICE );

		$quote_id = self::quote_from_request();

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Admin::check() verified it.
		$raw = isset( $_POST['lines'] ) && is_array( $_POST['lines'] ) ? wp_unslash( $_POST['lines'] ) : array();

		$currency = isset( $_POST['currency'] ) ? sanitize_text_field( wp_unslash( $_POST['currency'] ) ) : 'GBP';
		$valid    = isset( $_POST['valid_until'] ) ? sanitize_text_field( wp_unslash( $_POST['valid_until'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$lines = array();

		foreach ( (array) $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$description = sanitize_text_field( (string) ( $row['description'] ?? '' ) );
			$total       = (float) ( $row['total'] ?? 0 );

			// A row with neither a description nor a price is a blank row.
			if ( '' === $description && $total <= 0.0 ) {
				continue;
			}

			$lines[] = array(
				'description' => $description,
				'quantity'    => (int) ( $row['quantity'] ?? 0 ),
				'total'       => round( $total, 2 ),
			);
		}

		$timestamp = '' !== $valid ? (int) strtotime( $valid . ' 23:59:59 UTC' ) : null;

		$result = Quote::set_lines( $quote_id, $lines, $currency, $timestamp );

		self::finish( $quote_id, $result, 'priced' );
	}

	/**
	 * Approve.
	 */
	public static function handle_approve(): void {
		Admin::check( self::ACTION_APPROVE );

		$quote_id = self::quote_from_request();

		$result = Quote::approve( $quote_id );

		self::finish( $quote_id, $result, 'quote-approved' );
	}

	/**
	 * The quote named by the request, or stop.
	 */
	private static function quote_from_request(): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Admin::check() verified it.
		$quote_id = isset( $_POST['quote'] ) ? absint( $_POST['quote'] ) : 0;

		$post = get_post( $quote_id );

		if ( ! $post instanceof \WP_Post || Quote::POST_TYPE !== $post->post_type ) {
			wp_die( esc_html__( 'That quote no longer exists.', 'colourpix-core' ), '', array( 'response' => 404 ) );
		}

		return $quote_id;
	}

	/**
	 * Redirect back to the quote.
	 *
	 * @param int            $quote_id Quote post ID.
	 * @param true|\WP_Error $result   Outcome.
	 * @param string         $success  Notice key.
	 */
	private static function finish( int $quote_id, $result, string $success ): void {
		$url = (string) get_edit_post_link( $quote_id, 'raw' );

		if ( is_wp_error( $result ) ) {
			Admin::redirect( $url, 'failed', $result->get_error_message() );
		}

		Admin::redirect( $url, $success );
	}

	/**
	 * A label/value row.
	 *
	 * @param string $label Label.
	 * @param string $value Value.
	 */
	private static function row( string $label, string $value ): void {
		if ( '' === $value ) {
			return;
		}

		printf(
			'<tr><th style="width:180px">%1$s</th><td>%2$s</td></tr>',
			esc_html( $label ),
			nl2br( esc_html( $value ) )
		);
	}
}
