<?php
/**
 * Pricing tier.
 *
 * Three tiers are three different interfaces, not one interface with
 * different numbers — see docs/phase-2/03-ux-flows.md section 2.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Products;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How a product is priced.
 */
enum Tier: string {

	/** Predefined specification, published quantity tiers, fixed price. */
	case Fixed = 'a';

	/** Supported option set, price derived from approved production rules. */
	case Calculated = 'b';

	/** Requires production review. Never reaches the cart. */
	case Quote = 'c';

	/**
	 * Customer-facing label.
	 */
	public function label(): string {
		return match ( $this ) {
			self::Fixed      => __( 'Buy online', 'colourpix-core' ),
			self::Calculated => __( 'Buy online', 'colourpix-core' ),
			self::Quote      => __( 'Quote required', 'colourpix-core' ),
		};
	}

	/**
	 * Internal label, for admin and debugging.
	 */
	public function admin_label(): string {
		return match ( $this ) {
			self::Fixed      => __( 'Tier A — fixed', 'colourpix-core' ),
			self::Calculated => __( 'Tier B — calculated', 'colourpix-core' ),
			self::Quote      => __( 'Tier C — quote required', 'colourpix-core' ),
		};
	}

	/**
	 * Can a product in this tier be added to the cart at all?
	 *
	 * Tier C never reaches the basket, so a buyer cannot arrive at checkout
	 * holding something that cannot be priced.
	 */
	public function is_purchasable(): bool {
		return self::Quote !== $this;
	}

	/**
	 * Does this tier require a server-issued price token before add-to-cart?
	 */
	public function requires_price_token(): bool {
		return self::Quote !== $this;
	}

	/**
	 * Recommended default mapping for the six formats.
	 *
	 * IMPORTANT: this is the recommendation in
	 * docs/phase-2/02-information-architecture.md section 3, not a decision.
	 * Which products land in which tier depends entirely on U2 (real
	 * specifications) and U3 (real cost inputs). The business confirms or
	 * changes it on the tier assignment worksheet in docs/phase-2/intake/.
	 *
	 * Per-product meta always wins over this map. The map exists so a newly
	 * imported product has a defensible starting point, never so that an
	 * unconfigured product silently becomes purchasable.
	 *
	 * @return array<string,self>
	 */
	public static function recommended_for_categories(): array {
		return array(
			'folding-cartons'    => self::Calculated,
			'corrugated-mailers' => self::Calculated,
			'bags-pouches'       => self::Calculated,
			'rigid-boxes'        => self::Quote,
			'retail-displays'    => self::Quote,
			'inserts-trays'      => self::Quote,
		);
	}

	/**
	 * Resolve the tier for a product.
	 *
	 * Order of precedence: explicit product meta, then the recommended map
	 * for its primary category, then Quote. The fallback is deliberately the
	 * most restrictive tier: an unconfigured product is never purchasable.
	 *
	 * @param int $product_id WooCommerce product ID.
	 */
	public static function for_product( int $product_id ): self {
		$stored = get_post_meta( $product_id, Product_Schema::META_TIER, true );

		if ( is_string( $stored ) && '' !== $stored ) {
			$tier = self::tryFrom( $stored );

			if ( null !== $tier ) {
				return $tier;
			}
		}

		$terms = get_the_terms( $product_id, 'product_cat' );

		if ( is_array( $terms ) ) {
			$map = self::recommended_for_categories();

			foreach ( $terms as $term ) {
				if ( isset( $map[ $term->slug ] ) ) {
					return $map[ $term->slug ];
				}
			}
		}

		return self::Quote;
	}
}
