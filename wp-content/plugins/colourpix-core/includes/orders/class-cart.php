<?php
/**
 * Cart integration.
 *
 * Enforces, at the WooCommerce layer, the rules the designs assume:
 *
 *  - Tier C never reaches the basket.
 *  - Nothing enters the cart without a server-issued price token that matches
 *    the configuration being submitted.
 *  - The line price is the token's total, never the catalogue price and never
 *    a number that arrived in the request.
 *  - A held price that has expired is re-validated at the cart, and any change
 *    is surfaced before checkout rather than after payment.
 *
 * Quantity convention
 * -------------------
 * A cart line is ONE configured production job, and its WooCommerce quantity
 * is always 1. The packaging quantity — 1,000 units, 2,500 units — lives in
 * the configuration, because WooCommerce multiplies line price by cart
 * quantity and would otherwise bill a thousand times the job total.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Orders;

use Colourpix\Core\Artwork\Artwork_Status;
use Colourpix\Core\Artwork\Staging;
use Colourpix\Core\Artwork\Storage;
use Colourpix\Core\Pricing\Configuration;
use Colourpix\Core\Pricing\Price_Token;
use Colourpix\Core\Pricing\Pricing_Service;
use Colourpix\Core\Products\Product_Schema;
use Colourpix\Core\Products\Tier;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires configuration, price tokens and artwork state into the cart.
 */
final class Cart {

	public const KEY_CONFIGURATION = 'cpx_configuration';
	public const KEY_TOKEN         = 'cpx_price_token';
	public const KEY_TOTAL         = 'cpx_total';
	public const KEY_CURRENCY      = 'cpx_currency';
	public const KEY_ARTWORK       = 'cpx_artwork_status';
	public const KEY_STAGED        = 'cpx_staged_artwork';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_filter( 'woocommerce_add_to_cart_validation', array( self::class, 'validate_add_to_cart' ), 10, 3 );
		add_filter( 'woocommerce_add_cart_item_data', array( self::class, 'add_cart_item_data' ), 10, 3 );
		add_filter( 'woocommerce_add_to_cart_quantity', array( self::class, 'force_single_job' ), 10, 2 );
		add_filter( 'woocommerce_get_item_data', array( self::class, 'display_item_data' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( self::class, 'apply_validated_price' ), 20 );
		add_action( 'woocommerce_check_cart_items', array( self::class, 'revalidate_cart' ) );
	}

	/**
	 * Refuse anything that is not a validly priced configuration.
	 *
	 * Parameters are deliberately untyped. This file declares strict_types,
	 * and WordPress hooks pass whatever the caller had — a product ID that
	 * arrives as the string "123" would be a TypeError, and a fatal on
	 * add-to-cart is a worse outcome than a cast. Values are normalised here
	 * instead.
	 *
	 * @param mixed $passed     Current validation state.
	 * @param mixed $product_id Product being added.
	 * @param mixed $quantity   Cart quantity (not the packaging quantity).
	 */
	public static function validate_add_to_cart( $passed, $product_id, $quantity ): bool {
		unset( $quantity );

		if ( ! $passed ) {
			return false;
		}

		$product_id = (int) $product_id;
		$tier       = Tier::for_product( $product_id );

		// Belt and braces: the display filter is presentation, this is the gate.
		if ( ! $tier->is_purchasable() ) {
			wc_add_notice(
				esc_html__( 'This product is priced by our production team. Request a quote and we will come back to you.', 'colourpix-core' ),
				'error'
			);
			return false;
		}

		if ( ! $tier->requires_price_token() ) {
			return true;
		}

		$submitted = self::read_submitted_configuration( $product_id );

		if ( null === $submitted ) {
			wc_add_notice(
				esc_html__( 'Choose your size, material, finish and quantity before adding this to your basket.', 'colourpix-core' ),
				'error'
			);
			return false;
		}

		$token = isset( $_POST[ self::KEY_TOKEN ] )
			? sanitize_text_field( wp_unslash( $_POST[ self::KEY_TOKEN ] ) )
			: '';

		if ( '' === $token ) {
			wc_add_notice(
				esc_html__( 'We could not confirm the price for that configuration. Please re-check it and try again.', 'colourpix-core' ),
				'error'
			);
			return false;
		}

		/*
		 * The token is bound to the configuration fingerprint, so a changed
		 * dimension, material, finish or quantity invalidates it. A browser
		 * cannot present a price the server did not issue for exactly this
		 * configuration.
		 */
		if ( null === Price_Token::verify( $token, $submitted ) ) {
			wc_add_notice(
				esc_html__( 'That price is no longer current. We have re-checked the configuration — please confirm the updated price.', 'colourpix-core' ),
				'error'
			);
			return false;
		}

		return self::validate_artwork( $product_id );
	}

	/**
	 * Check any attached artwork before the line is created.
	 *
	 * Validation happens here rather than at staging time so a bad file
	 * produces a reason the customer can act on, instead of a line that
	 * quietly arrives without the artwork they thought they had sent.
	 *
	 * @param int $product_id Product being added.
	 */
	private static function validate_artwork( int $product_id ): bool {
		if ( ! self::wants_pre_order_upload( $product_id ) ) {
			return true;
		}

		$has_file = isset( $_FILES['cpx_artwork'] )
			&& is_array( $_FILES['cpx_artwork'] )
			&& UPLOAD_ERR_NO_FILE !== (int) ( $_FILES['cpx_artwork']['error'] ?? UPLOAD_ERR_NO_FILE );

		if ( ! $has_file ) {
			if ( Product_Schema::artwork_required_before_order( $product_id ) ) {
				wc_add_notice(
					esc_html__( 'This product needs your print-ready file before it can be ordered. Attach it, or get in touch if you would rather send it another way.', 'colourpix-core' ),
					'error'
				);
				return false;
			}

			// They chose to attach now and then did not. Say so.
			wc_add_notice(
				esc_html__( 'Choose a file to attach, or switch to sending your artwork after ordering.', 'colourpix-core' ),
				'error'
			);
			return false;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated field by field in Storage.
		$valid = Storage::validate( wp_unslash( $_FILES['cpx_artwork'] ) );

		if ( is_wp_error( $valid ) ) {
			wc_add_notice( esc_html( $valid->get_error_message() ), 'error' );
			return false;
		}

		return true;
	}

	/**
	 * A line is one job.
	 *
	 * @param mixed $quantity   Requested cart quantity.
	 * @param mixed $product_id Product being added.
	 */
	public static function force_single_job( $quantity, $product_id ): int {
		return Tier::for_product( (int) $product_id )->requires_price_token() ? 1 : (int) $quantity;
	}

	/**
	 * Attach the configuration and its validated price to the cart line.
	 *
	 * The configuration also makes the cart item key unique, so two different
	 * configurations of the same product are two lines rather than one line
	 * of quantity two.
	 *
	 * @param mixed $cart_item_data Existing data.
	 * @param mixed $product_id     Product being added.
	 * @param mixed $variation_id   Variation, if any.
	 * @return array<string,mixed>
	 */
	public static function add_cart_item_data( $cart_item_data, $product_id, $variation_id ): array {
		unset( $variation_id );

		$cart_item_data = is_array( $cart_item_data ) ? $cart_item_data : array();
		$product_id     = (int) $product_id;

		$configuration = self::read_submitted_configuration( $product_id );

		if ( null === $configuration ) {
			return $cart_item_data;
		}

		$token = isset( $_POST[ self::KEY_TOKEN ] )
			? sanitize_text_field( wp_unslash( $_POST[ self::KEY_TOKEN ] ) )
			: '';

		$verified = Price_Token::verify( $token, $configuration );

		if ( null === $verified ) {
			return $cart_item_data;
		}

		$cart_item_data[ self::KEY_CONFIGURATION ] = $configuration->to_array();
		$cart_item_data[ self::KEY_TOKEN ]         = $token;
		$cart_item_data[ self::KEY_TOTAL ]         = $verified['total'];
		$cart_item_data[ self::KEY_CURRENCY ]      = $verified['currency'];

		$staged = self::stage_artwork( $product_id );

		if ( null !== $staged ) {
			$cart_item_data[ self::KEY_STAGED ]  = $staged;
			$cart_item_data[ self::KEY_ARTWORK ] = Artwork_Status::Received->value;
		} else {
			$cart_item_data[ self::KEY_ARTWORK ] = self::initial_artwork_status( $product_id )->value;
		}

		return $cart_item_data;
	}

	/**
	 * Stage a file attached to the add-to-cart request.
	 *
	 * Workflow A. The file posts with the add-to-cart form, which WooCommerce
	 * already serves as multipart/form-data, and is held in staging until an
	 * order exists to own it.
	 *
	 * Returns null when no usable file was attached. Validation failures are
	 * caught earlier, in validate_add_to_cart, so that the customer gets the
	 * reason rather than a line silently missing its artwork.
	 *
	 * @param int $product_id Product being added.
	 * @return array<string,mixed>|null
	 */
	private static function stage_artwork( int $product_id ): ?array {
		if ( ! Product_Schema::artwork_upload_offered( $product_id ) ) {
			return null;
		}

		if ( ! self::wants_pre_order_upload( $product_id ) ) {
			return null;
		}

		if ( ! isset( $_FILES['cpx_artwork'] ) || ! is_array( $_FILES['cpx_artwork'] ) ) {
			return null;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated field by field in Storage.
		$file = wp_unslash( $_FILES['cpx_artwork'] );

		if ( UPLOAD_ERR_NO_FILE === (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
			return null;
		}

		$staged = Staging::stage( $file );

		return is_wp_error( $staged ) ? null : $staged;
	}

	/**
	 * Did this request ask to attach artwork now?
	 *
	 * @param int $product_id Product being added.
	 */
	private static function wants_pre_order_upload( int $product_id ): bool {
		if ( Product_Schema::artwork_required_before_order( $product_id ) ) {
			return true;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce owns this request; the value only selects a branch.
		$timing = isset( $_POST['cpx_artwork_timing'] ) ? sanitize_key( wp_unslash( $_POST['cpx_artwork_timing'] ) ) : '';

		return Product_Schema::TIMING_BEFORE === $timing;
	}

	/**
	 * The line price is the validated total.
	 *
	 * Runs late (priority 20) so nothing else resets it afterwards.
	 *
	 * There is deliberately no "run once" guard here. The usual guard exists
	 * for snippets that multiply or discount an existing price, where running
	 * twice compounds. This assigns an absolute value, so it is idempotent —
	 * and a guard would leave the line showing a stale price when totals are
	 * recalculated after revalidate_cart() has updated it.
	 *
	 * @param mixed $cart Cart.
	 */
	public static function apply_validated_price( $cart ): void {
		if ( ! $cart instanceof \WC_Cart ) {
			return;
		}

		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		foreach ( $cart->get_cart() as $cart_item ) {
			if ( ! isset( $cart_item[ self::KEY_TOTAL ], $cart_item['data'] ) ) {
				continue;
			}

			$cart_item['data']->set_price( (string) $cart_item[ self::KEY_TOTAL ] );
		}
	}

	/**
	 * Show the configuration on the cart line.
	 *
	 * @param mixed $item_data Existing rows.
	 * @param mixed $cart_item Cart item.
	 * @return array<int,array{key:string,value:string}>
	 */
	public static function display_item_data( $item_data, $cart_item ): array {
		$item_data = is_array( $item_data ) ? $item_data : array();
		$cart_item = is_array( $cart_item ) ? $cart_item : array();

		if ( ! isset( $cart_item[ self::KEY_CONFIGURATION ] ) || ! is_array( $cart_item[ self::KEY_CONFIGURATION ] ) ) {
			return $item_data;
		}

		$configuration = Configuration::from_array( $cart_item[ self::KEY_CONFIGURATION ] );
		$market        = Market::current();
		$dimensions    = $configuration->for_display( $market->unit() );

		$item_data[] = array(
			'key'   => __( 'Size', 'colourpix-core' ),
			'value' => sprintf(
				'%1$s × %2$s × %3$s%4$s',
				$dimensions['width'],
				$dimensions['depth'],
				$dimensions['height'],
				$dimensions['unit']
			),
		);

		$item_data[] = array(
			'key'   => __( 'Quantity', 'colourpix-core' ),
			'value' => number_format_i18n( $configuration->quantity ) . ' ' . __( 'units', 'colourpix-core' ),
		);

		if ( '' !== $configuration->material ) {
			$item_data[] = array(
				'key'   => __( 'Material', 'colourpix-core' ),
				'value' => $configuration->material,
			);
		}

		if ( array() !== $configuration->finishes ) {
			$item_data[] = array(
				'key'   => __( 'Finish', 'colourpix-core' ),
				'value' => implode( ', ', $configuration->finishes ),
			);
		}

		$artwork = Artwork_Status::tryFrom( (string) ( $cart_item[ self::KEY_ARTWORK ] ?? '' ) );

		if ( null !== $artwork ) {
			$item_data[] = array(
				'key'   => __( 'Artwork', 'colourpix-core' ),
				'value' => $artwork->label(),
			);
		}

		return $item_data;
	}

	/**
	 * Re-validate held prices before checkout.
	 *
	 * Runs on the cart and again at checkout. A price that has moved is
	 * surfaced here, with both figures, so the customer sees it before
	 * paying — docs/phase-2/03-ux-flows.md section 6.
	 */
	public static function revalidate_cart(): void {
		$cart = WC()->cart;

		if ( ! $cart instanceof \WC_Cart ) {
			return;
		}

		$changed = false;

		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			if ( ! isset( $cart_item[ self::KEY_CONFIGURATION ], $cart_item[ self::KEY_TOKEN ] ) ) {
				continue;
			}

			$token = (string) $cart_item[ self::KEY_TOKEN ];

			if ( ! Price_Token::is_expired( $token ) ) {
				continue;
			}

			$changed  = true;
			$currency = (string) ( $cart_item[ self::KEY_CURRENCY ] ?? get_woocommerce_currency() );

			$configuration = Configuration::from_array( (array) $cart_item[ self::KEY_CONFIGURATION ] );
			$result        = Pricing_Service::price( $configuration );

			if ( ! $result->is_purchasable() ) {
				$cart->remove_cart_item( $cart_item_key );

				wc_add_notice(
					sprintf(
						/* translators: %s: reason the configuration can no longer be priced */
						esc_html__( 'One item is no longer available as configured and has been removed: %s', 'colourpix-core' ),
						esc_html( $result->constraint )
					),
					'error'
				);
				continue;
			}

			$was = (float) ( $cart_item[ self::KEY_TOTAL ] ?? 0 );
			$now = (float) $result->total;

			$cart->cart_contents[ $cart_item_key ][ self::KEY_TOKEN ] = $result->token;
			$cart->cart_contents[ $cart_item_key ][ self::KEY_TOTAL ] = $now;

			if ( abs( $was - $now ) >= 0.01 ) {
				/*
				 * Formatted in the currency the line was priced in, not the
				 * visitor's current one. A line priced in GBP must not be
				 * reported back with a dollar sign because the customer has
				 * since switched market.
				 */
				$args = array( 'currency' => $currency );

				wc_add_notice(
					sprintf(
						/* translators: 1: previous price, 2: current price */
						esc_html__( 'Costs have changed since you configured one of these items. It was %1$s and is now %2$s. Shown here, before checkout.', 'colourpix-core' ),
						wp_strip_all_tags( wc_price( $was, $args ) ),
						wp_strip_all_tags( wc_price( $now, $args ) )
					),
					'notice'
				);
			}
		}

		/*
		 * cart_contents was mutated directly, so the session needs writing
		 * back or the refreshed token and total are lost on the next request
		 * and the customer sees the expiry notice again.
		 */
		if ( $changed ) {
			$cart->set_session();
		}
	}

	/**
	 * Build a Configuration from the submitted request.
	 *
	 * Returns null when the request carries no configuration at all, which is
	 * how a bare add-to-cart is distinguished from a malformed one.
	 *
	 * Nonce verification is WooCommerce's responsibility on this request; the
	 * values here are sanitised individually and the price is never taken
	 * from the request, only the configuration that the token is checked
	 * against.
	 *
	 * @param int $product_id Product being configured.
	 */
	private static function read_submitted_configuration( int $product_id ): ?Configuration {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( ! isset( $_POST[ self::KEY_CONFIGURATION ] ) || ! is_array( $_POST[ self::KEY_CONFIGURATION ] ) ) {
			return null;
		}

		$raw = wp_unslash( $_POST[ self::KEY_CONFIGURATION ] );
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$finishes = array();

		if ( isset( $raw['finishes'] ) && is_array( $raw['finishes'] ) ) {
			$finishes = array_map( 'sanitize_key', $raw['finishes'] );
		}

		$unit = isset( $raw['unit'] ) && 'in' === $raw['unit'] ? 'in' : 'mm';

		return Configuration::from_input(
			array(
				'product_id'   => $product_id,
				'spec_version' => (string) get_post_meta( $product_id, Product_Schema::META_SPEC_VERSION, true ),
				'width'        => (float) ( $raw['width'] ?? 0 ),
				'depth'        => (float) ( $raw['depth'] ?? 0 ),
				'height'       => (float) ( $raw['height'] ?? 0 ),
				'material'     => sanitize_key( (string) ( $raw['material'] ?? '' ) ),
				'print'        => sanitize_key( (string) ( $raw['print'] ?? '' ) ),
				'finishes'     => $finishes,
				'quantity'     => (int) ( $raw['quantity'] ?? 0 ),
			),
			$unit
		);
	}

	/**
	 * Artwork state a new line starts in.
	 *
	 * Pre-order upload (Workflow A) is not built yet, so every line starts
	 * either Not_Required or Awaiting_Upload. When Workflow A lands it will
	 * set Received here instead.
	 *
	 * @param int $product_id Product.
	 */
	private static function initial_artwork_status( int $product_id ): Artwork_Status {
		$required = get_post_meta( $product_id, Product_Schema::META_ARTWORK_REQUIRED, true );

		return $required ? Artwork_Status::Awaiting_Upload : Artwork_Status::Not_Required;
	}
}
