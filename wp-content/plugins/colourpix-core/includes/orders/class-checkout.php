<?php
/**
 * Checkout gates.
 *
 * Two conditions stand between a basket and an order, from
 * docs/phase-2/03-ux-flows.md section 6:
 *
 *   1. Every line's artwork requirement is satisfied.
 *   2. The artwork approval policy has been accepted.
 *
 * Neither existed before this class: Artwork_Status::satisfies_checkout() was
 * written and never called, and there were no checkout validation hooks at
 * all. A specified safety check with no caller is not a safety check.
 *
 * "Satisfied" means a file has been RECEIVED, not approved. Holding checkout
 * until preflight passes would block the customer on our own review queue,
 * which is why the order confirmation is explicit that production starts
 * after approval, and that the lead time starts there too.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Orders;

use Colourpix\Core\Artwork\Artwork_Record;
use Colourpix\Core\Artwork\Artwork_Status;
use Colourpix\Core\Artwork\Upload_Token;
use Colourpix\Core\Products\Product_Schema;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates checkout and explains what happens next.
 */
final class Checkout {

	public const FIELD_POLICY     = 'cpx_artwork_policy';
	public const META_POLICY      = '_cpx_artwork_policy_accepted';
	public const META_POLICY_TEXT = '_cpx_artwork_policy_text';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'woocommerce_review_order_before_submit', array( self::class, 'render_policy_field' ) );
		add_action( 'woocommerce_checkout_process', array( self::class, 'validate' ) );
		add_action( 'woocommerce_checkout_update_order_meta', array( self::class, 'record_policy' ) );
		add_action( 'woocommerce_thankyou', array( self::class, 'render_next_steps' ), 5 );
	}

	/**
	 * The artwork approval policy checkbox.
	 *
	 * Separate from the terms checkbox on purpose. This one governs reprint
	 * liability — we print what was approved — and burying it inside general
	 * terms is how that becomes contested later (U8).
	 */
	public static function render_policy_field(): void {
		if ( ! self::cart_needs_artwork() ) {
			return;
		}

		printf(
			'<p class="form-row validate-required cpx-policy"><label class="woocommerce-form__label checkbox">'
			. '<input type="checkbox" class="woocommerce-form__input-checkbox" name="%1$s" id="%1$s" value="1"> '
			. '<span>%2$s</span> <abbr class="required" title="%3$s">*</abbr>'
			. '</label></p>',
			esc_attr( self::FIELD_POLICY ),
			wp_kses_post( self::policy_text() ),
			esc_attr__( 'required', 'colourpix-core' )
		);
	}

	/**
	 * The policy wording, as shown and as stored.
	 */
	public static function policy_text(): string {
		return sprintf(
			/* translators: %s: URL of the artwork approval policy */
			__( 'I understand that Colourpix prints the artwork I approve, and that production starts — and the lead time begins — only once I have approved it. <a href="%s" target="_blank" rel="noopener">Artwork approval policy</a>', 'colourpix-core' ),
			esc_url( home_url( '/artwork-policy/' ) )
		);
	}

	/**
	 * Block checkout where the artwork contract is not met.
	 */
	public static function validate(): void {
		if ( ! function_exists( 'WC' ) ) {
			return;
		}

		$cart = WC()->cart;

		if ( ! $cart instanceof \WC_Cart ) {
			return;
		}

		$needs_artwork = false;

		foreach ( $cart->get_cart() as $cart_item ) {
			$product_id = (int) ( $cart_item['product_id'] ?? 0 );

			if ( $product_id <= 0 || ! Product_Schema::artwork_required( $product_id ) ) {
				continue;
			}

			$needs_artwork = true;

			$status = Artwork_Status::tryFrom( (string) ( $cart_item[ Cart::KEY_ARTWORK ] ?? '' ) )
				?? Artwork_Status::Awaiting_Upload;

			if ( $status->satisfies_checkout() ) {
				continue;
			}

			/*
			 * The only way to reach here is a product that demands artwork
			 * before ordering, on a line that has none — a line added before
			 * the product was switched to pre-order, or a cart restored from
			 * an older session.
			 */
			if ( Product_Schema::artwork_required_before_order( $product_id ) ) {
				$name = (string) ( $cart_item['data'] instanceof \WC_Product ? $cart_item['data']->get_name() : '' );

				wc_add_notice(
					sprintf(
						/* translators: %s: product name */
						esc_html__( '%s needs your print-ready file before it can be ordered. Remove it and add it again with the file attached, or get in touch.', 'colourpix-core' ),
						esc_html( $name )
					),
					'error'
				);
			}
		}

		if ( ! $needs_artwork ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the checkout nonce before this hook.
		if ( empty( $_POST[ self::FIELD_POLICY ] ) ) {
			wc_add_notice(
				esc_html__( 'Please confirm you understand the artwork approval policy before placing your order.', 'colourpix-core' ),
				'error'
			);
		}
	}

	/**
	 * Store the acceptance, and the words that were accepted.
	 *
	 * The wording is snapshotted alongside the flag. A policy that is later
	 * reworded must not retrospectively change what a customer agreed to —
	 * the same reasoning that snapshots the configuration and price.
	 *
	 * @param mixed $order_id Order ID.
	 */
	public static function record_policy( $order_id ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the checkout nonce.
		if ( empty( $_POST[ self::FIELD_POLICY ] ) ) {
			return;
		}

		/*
		 * Order CRUD, not post meta: under High-Performance Order Storage an
		 * order is not a post. Writing with update_post_meta() would put the
		 * record of what a customer agreed to into the postmeta table against
		 * an unrelated ID, and the read would come back empty — which for a
		 * liability record is the worst possible failure mode, because
		 * nothing reports it.
		 */
		$order = wc_get_order( (int) $order_id );

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$order->update_meta_data( self::META_POLICY, gmdate( 'c' ) );
		$order->update_meta_data( self::META_POLICY_TEXT, wp_strip_all_tags( self::policy_text() ) );
		$order->save();
	}

	/**
	 * What happens next, on the order confirmation.
	 *
	 * Ordered as it actually happens, and explicit that the clock starts at
	 * approval rather than at purchase — because that is the expectation that
	 * otherwise goes wrong, and it goes wrong on the day someone is counting.
	 *
	 * @param mixed $order_id Order ID.
	 */
	public static function render_next_steps( $order_id ): void {
		$order = wc_get_order( (int) $order_id );

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$waiting = array();

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}

			if ( Artwork_Record::status( $item )->awaits_customer() ) {
				$waiting[] = $item;
			}
		}

		echo '<section class="cpx-next-steps">';

		printf( '<h2>%s</h2>', esc_html__( 'What happens next', 'colourpix-core' ) );

		echo '<ol class="cpx-next-steps__list">';

		if ( array() !== $waiting ) {
			printf(
				'<li><strong>%1$s</strong> %2$s</li>',
				esc_html__( 'Send us your artwork.', 'colourpix-core' ),
				esc_html__( 'We cannot start without it. There is a link below, and one in your confirmation email.', 'colourpix-core' )
			);
		}

		printf(
			'<li><strong>%1$s</strong> %2$s</li>',
			esc_html__( 'We check it.', 'colourpix-core' ),
			esc_html__( 'Resolution, bleed, colour mode and embedded fonts. If anything needs changing we will tell you exactly what.', 'colourpix-core' )
		);

		printf(
			'<li><strong>%1$s</strong> %2$s</li>',
			esc_html__( 'You approve it.', 'colourpix-core' ),
			esc_html__( 'Production starts here — and your lead time starts here too, not when you ordered.', 'colourpix-core' )
		);

		printf(
			'<li><strong>%1$s</strong> %2$s</li>',
			esc_html__( 'We produce and dispatch.', 'colourpix-core' ),
			esc_html__( 'You will get an email when it is on its way.', 'colourpix-core' )
		);

		echo '</ol>';

		foreach ( $waiting as $item ) {
			printf(
				'<p><a class="cpx-btn cpx-btn--primary" href="%1$s">%2$s</a></p>',
				esc_url( Upload_Token::url( $order->get_id(), $item->get_id() ) ),
				esc_html(
					sprintf(
						/* translators: %s: item name */
						__( 'Send artwork for %s', 'colourpix-core' ),
						$item->get_name()
					)
				)
			);
		}

		echo '</section>';
	}

	/**
	 * Does anything in the basket involve artwork at all?
	 */
	private static function cart_needs_artwork(): bool {
		if ( ! function_exists( 'WC' ) ) {
			return false;
		}

		$cart = WC()->cart;

		if ( ! $cart instanceof \WC_Cart ) {
			return false;
		}

		foreach ( $cart->get_cart() as $cart_item ) {
			$product_id = (int) ( $cart_item['product_id'] ?? 0 );

			if ( $product_id > 0 && Product_Schema::artwork_required( $product_id ) ) {
				return true;
			}
		}

		return false;
	}
}
