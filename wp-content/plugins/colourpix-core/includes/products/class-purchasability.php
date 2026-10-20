<?php
/**
 * Tier C never reaches the basket.
 *
 * "A buyer must never discover that a product cannot be bought only after
 * configuring it" — docs/phase-2/03-ux-flows.md section 1. So quote-only
 * products are non-purchasable at the WooCommerce level, their price is
 * replaced with a quote prompt, and their add-to-cart control becomes a link
 * to the quote form.
 *
 * The same rule is enforced again in Cart::validate_add_to_cart(), because a
 * display filter is presentation and a direct POST would otherwise bypass it.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Products;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Applies tier rules to WooCommerce purchasability and price display.
 */
final class Purchasability {

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_filter( 'woocommerce_is_purchasable', array( self::class, 'filter_is_purchasable' ), 10, 2 );
		add_filter( 'woocommerce_get_price_html', array( self::class, 'filter_price_html' ), 10, 2 );
		add_filter( 'woocommerce_loop_add_to_cart_link', array( self::class, 'filter_loop_button' ), 10, 2 );
		add_filter( 'woocommerce_structured_data_product', array( self::class, 'filter_structured_data' ), 10, 2 );
	}

	/**
	 * Keep a price we do not have out of structured data.
	 *
	 * A Colourpix product carries no WooCommerce price, so WooCommerce's
	 * Product schema would emit an offer priced at 0 or at nothing. Publishing
	 * a zero price to search engines is the same mistake as showing £0.00 on
	 * the page, except it is syndicated and cached — and a rich result
	 * advertising free packaging is a problem that arrives as phone calls.
	 *
	 * The offer is removed rather than the whole node: the product's name,
	 * description and images are all true and worth having indexed. Once U3
	 * lands and products carry real prices, this can narrow to tier C alone.
	 *
	 * @param mixed $markup  Structured data for the product.
	 * @param mixed $product Product.
	 * @return array<string,mixed>
	 */
	public static function filter_structured_data( $markup, $product ): array {
		$markup = is_array( $markup ) ? $markup : array();

		if ( ! $product instanceof \WC_Product ) {
			return $markup;
		}

		$tier = Tier::for_product( $product->get_id() );

		// A product WooCommerce can price itself is left alone.
		if ( ! $tier->requires_price_token() && '' !== (string) $product->get_price() ) {
			return $markup;
		}

		unset( $markup['offers'] );

		return $markup;
	}

	/**
	 * Tier C is not purchasable.
	 *
	 * @param mixed $purchasable Current value.
	 * @param mixed $product     Product.
	 */
	public static function filter_is_purchasable( $purchasable, $product ): bool {
		if ( ! $product instanceof \WC_Product ) {
			return (bool) $purchasable;
		}

		$tier = Tier::for_product( $product->get_id() );

		if ( ! $tier->is_purchasable() ) {
			return false;
		}

		/*
		 * Tier A and B are purchasable without a WooCommerce price.
		 *
		 * WC_Product::is_purchasable() returns false when a product has no
		 * price — reasonable for a catalogue, wrong for this one. A Colourpix
		 * product has no price by design: the configurator obtains one from
		 * the server for a specific configuration, and the catalogue cannot
		 * hold it because it depends on size, material, finish and quantity.
		 *
		 * Deferring to WooCommerce here made every configurable product
		 * unbuyable, so no add-to-cart form rendered and the configurator
		 * never got its hook — the entire purchase path was unreachable.
		 *
		 * Nothing is weakened by this. The real gate is the signed price
		 * token: Cart::validate_add_to_cart() refuses anything without one,
		 * and an unconfigured product cannot produce one.
		 */
		if ( $tier->requires_price_token() ) {
			return true;
		}

		return (bool) $purchasable;
	}

	/**
	 * Replace the price with a quote prompt for tier C.
	 *
	 * Also covers the case where a purchasable product has no configured
	 * price: showing WooCommerce's empty price markup would read as free.
	 *
	 * @param mixed $html    Current price HTML.
	 * @param mixed $product Product.
	 */
	public static function filter_price_html( $html, $product ): string {
		$html = (string) $html;

		if ( ! $product instanceof \WC_Product ) {
			return $html;
		}

		$tier = Tier::for_product( $product->get_id() );

		if ( ! $tier->is_purchasable() ) {
			return sprintf(
				'<span class="cpx-chip cpx-chip--info"><i class="cpx-chip__dot"></i>%s</span>',
				esc_html__( 'Quote required', 'colourpix-core' )
			);
		}

		if ( '' === trim( wp_strip_all_tags( $html ) ) ) {
			return sprintf(
				'<span class="cpx-chip cpx-chip--neutral">%s</span>',
				esc_html__( 'Price on configuration', 'colourpix-core' )
			);
		}

		return $html;
	}

	/**
	 * Swap the loop add-to-cart button for a quote link.
	 *
	 * Carries the product slug so the quote form arrives pre-filled, the same
	 * pattern the React project already used for industry pages.
	 *
	 * @param mixed $link    Current button HTML.
	 * @param mixed $product Product.
	 */
	public static function filter_loop_button( $link, $product ): string {
		$link = (string) $link;

		if ( ! $product instanceof \WC_Product ) {
			return $link;
		}

		$tier = Tier::for_product( $product->get_id() );

		/*
		 * A configurable product cannot be added from the shop loop. It has
		 * no price until someone has chosen a size, material, finish and
		 * quantity, so WooCommerce's ajax add-to-cart would post without a
		 * price token and come back with an error.
		 *
		 * This became reachable the moment these products were made
		 * purchasable; before that WooCommerce rendered no button at all.
		 * Send people to the configurator instead.
		 */
		if ( $tier->requires_price_token() ) {
			return sprintf(
				'<a href="%1$s" class="cpx-btn cpx-btn--secondary">%2$s</a>',
				esc_url( (string) get_permalink( $product->get_id() ) ),
				esc_html__( 'Configure', 'colourpix-core' )
			);
		}

		if ( $tier->is_purchasable() ) {
			return $link;
		}

		return sprintf(
			'<a href="%1$s" class="cpx-btn cpx-btn--secondary">%2$s</a>',
			esc_url( add_query_arg( 'product', $product->get_slug(), home_url( '/quote/' ) ) ),
			esc_html__( 'Request a quote', 'colourpix-core' )
		);
	}
}
