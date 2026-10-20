<?php
/**
 * Pricing entry point.
 *
 * Every price the storefront shows comes through here. There is no other
 * route, and there is no client-side equivalent — rule 1 of
 * docs/phase-2/05-handoff-spec.md section 5.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Pricing;

use Colourpix\Core\Dependencies;
use Colourpix\Core\Orders\Market;
use Colourpix\Core\Products\Option_Validator;
use Colourpix\Core\Products\Product_Schema;
use Colourpix\Core\Products\Tier;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates a configuration and prices it, or explains why it cannot.
 */
final class Pricing_Service {

	/**
	 * Price a configuration.
	 *
	 * @param Configuration $configuration Submitted configuration.
	 * @param Market|null   $market        Market to price in. Defaults to current.
	 */
	public static function price( Configuration $configuration, ?Market $market = null ): Price_Result {
		$market = $market ?? Market::current();
		$tier   = Tier::for_product( $configuration->product_id );

		if ( Tier::Quote === $tier ) {
			return Price_Result::quote_only();
		}

		/*
		 * U3 gate. Until the business confirms cost inputs, no price is
		 * publishable. Returning not_priceable rather than zero is the whole
		 * point: a missing cost must look missing.
		 */
		if ( ! Dependencies::is_resolved( 'U3' ) ) {
			return Price_Result::not_priceable();
		}

		/*
		 * Option allowlists first, then physical constraints. Both run here
		 * rather than in the REST controller so the cart path is covered by
		 * the same checks — a price token can only exist if these passed.
		 */
		$invalid_option = Option_Validator::validate( $configuration );

		if ( null !== $invalid_option ) {
			return Price_Result::unsupported( $invalid_option );
		}

		$constraint = self::check_constraints( $configuration );

		if ( null !== $constraint ) {
			return Price_Result::unsupported( $constraint );
		}

		$priced = match ( $tier ) {
			Tier::Fixed      => self::price_fixed( $configuration, $market ),
			Tier::Calculated => self::price_calculated( $configuration, $market ),
			Tier::Quote      => Price_Result::quote_only(),
		};

		return $priced;
	}

	/**
	 * Hard production constraints.
	 *
	 * Returns a customer-facing sentence naming the limit and the value, or
	 * null when the configuration is within limits. The limits themselves
	 * come from product meta populated by U2 — this method contains no
	 * invented numbers.
	 *
	 * @param Configuration $configuration Submitted configuration.
	 */
	private static function check_constraints( Configuration $configuration ): ?string {
		$limits = get_post_meta( $configuration->product_id, Product_Schema::META_DIMENSION_LIMITS, true );

		if ( is_array( $limits ) ) {
			$axes = array(
				'width'  => $configuration->width_mm,
				'depth'  => $configuration->depth_mm,
				'height' => $configuration->height_mm,
			);

			foreach ( $axes as $axis => $value ) {
				$max = $limits[ $axis ]['max_mm'] ?? null;
				$min = $limits[ $axis ]['min_mm'] ?? null;

				if ( is_numeric( $max ) && $value > (float) $max ) {
					return sprintf(
						/* translators: 1: axis name, 2: maximum in mm */
						__( 'Maximum %1$s for this material is %2$smm.', 'colourpix-core' ),
						$axis,
						(string) $max
					);
				}

				if ( is_numeric( $min ) && $value > 0.0 && $value < (float) $min ) {
					return sprintf(
						/* translators: 1: axis name, 2: minimum in mm */
						__( 'Minimum %1$s for this material is %2$smm.', 'colourpix-core' ),
						$axis,
						(string) $min
					);
				}
			}
		}

		$moq = Product_Schema::minimum_order_quantity( $configuration->product_id );

		if ( null !== $moq && $configuration->quantity < $moq ) {
			return sprintf(
				/* translators: %s: minimum order quantity */
				__( 'The minimum for this product is %s units.', 'colourpix-core' ),
				number_format_i18n( $moq )
			);
		}

		return null;
	}

	/**
	 * Tier A — read the published tier table. No arithmetic on the fly.
	 *
	 * @param Configuration $configuration Submitted configuration.
	 * @param Market        $market        Market being priced in.
	 */
	private static function price_fixed( Configuration $configuration, Market $market ): Price_Result {
		$tiers = Product_Schema::quantity_tiers( $configuration->product_id );

		if ( array() === $tiers ) {
			return Price_Result::not_priceable();
		}

		foreach ( $tiers as $tier_row ) {
			if ( (int) ( $tier_row['quantity'] ?? 0 ) !== $configuration->quantity ) {
				continue;
			}

			$total = (float) ( $tier_row['total'] ?? 0 );

			if ( $total <= 0.0 ) {
				return Price_Result::not_priceable();
			}

			$basis = isset( $tier_row['basis'] ) && is_array( $tier_row['basis'] ) ? $tier_row['basis'] : array();

			return Price_Result::priced(
				$total,
				$market->currency(),
				$basis,
				Price_Token::issue( $configuration, $total, $market->currency() )
			);
		}

		/*
		 * Quantity is not one of the published tiers. Tier A is a discrete
		 * ladder by design (docs/phase-2/03-ux-flows.md section 2), so an
		 * off-ladder quantity is not interpolated.
		 */
		return Price_Result::unsupported(
			__( 'Choose one of the published quantities, or request a quote for a different volume.', 'colourpix-core' )
		);
	}

	/**
	 * Tier B — apply approved production rules.
	 *
	 * The rule set is supplied by U3 and stored as configuration, not written
	 * into this file. Until it exists, this returns not_priceable rather than
	 * a plausible number. That is deliberate: a wrong price that looks right
	 * is worse than no price.
	 *
	 * @param Configuration $configuration Submitted configuration.
	 * @param Market        $market        Market being priced in.
	 */
	private static function price_calculated( Configuration $configuration, Market $market ): Price_Result {
		$rules = apply_filters( 'colourpix_pricing_rules', null, $configuration, $market );

		if ( ! $rules instanceof Calculation_Rules ) {
			return Price_Result::not_priceable();
		}

		$outcome = $rules->calculate( $configuration, $market );

		if ( ! $outcome->is_supported() ) {
			return Price_Result::unsupported( $outcome->constraint() );
		}

		return Price_Result::priced(
			$outcome->total(),
			$market->currency(),
			$outcome->basis(),
			Price_Token::issue( $configuration, $outcome->total(), $market->currency() )
		);
	}

	/*
	 * A revalidate() helper used to live here. It had no callers: the cart
	 * re-validates by checking Price_Token::is_expired() and then calling
	 * price() directly, which returns a full result with its cost basis
	 * intact. The helper returned an empty basis, so had anything started
	 * using it, re-validation would have quietly stripped the itemisation a
	 * B2B buyer needs. Removed rather than fixed, since the path that exists
	 * is the correct one.
	 */
}
