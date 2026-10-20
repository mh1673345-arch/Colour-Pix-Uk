<?php
/**
 * Example tier B calculation rules — A TEST FIXTURE, NOT A PRICE LIST.
 *
 * ============================================================
 * THE NUMBERS IN THIS FILE ARE INVENTED. THEY ARE NOT COSTS.
 * ============================================================
 *
 * Tier B pricing depends on U3 — real setup charges, material costs, run
 * rates, quantity breaks and target margins — which the business has not yet
 * supplied. Without an implementation of Calculation_Rules the configurator
 * correctly returns `not_priceable` for every request, which makes it
 * impossible to exercise the interaction end to end.
 *
 * So this exists purely so the pending state, the priced state, the itemised
 * basis and the unsupported path can be walked through on a development
 * install. The arithmetic is deliberately simple and deliberately wrong.
 *
 * It is NOT registered unless someone explicitly turns it on, via
 * `wp colourpix seed` or the `colourpix_fixture_rules_enabled` option. On a
 * production environment the CLI refuses without --force.
 *
 * Delete this file once real rules arrive from U3.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Fixtures;

use Colourpix\Core\Orders\Market;
use Colourpix\Core\Pricing\Calculation_Outcome;
use Colourpix\Core\Pricing\Calculation_Rules;
use Colourpix\Core\Pricing\Configuration;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Illustrative rules for development only.
 */
final class Example_Rules implements Calculation_Rules {

	public const OPTION = 'colourpix_fixture_rules_enabled';

	/** Invented. Not a real setup charge. */
	private const FIXTURE_SETUP = 95.00;

	/** Invented. Not a real board rate. */
	private const FIXTURE_RATE_PER_SQ_METRE = 1.10;

	/** Invented. Not a real exchange rate — see U6. */
	private const FIXTURE_USD_FACTOR = 1.31;

	/**
	 * Register on the pricing filter, but only when explicitly enabled.
	 */
	public static function maybe_register(): void {
		if ( ! get_option( self::OPTION, false ) ) {
			return;
		}

		add_filter(
			'colourpix_pricing_rules',
			static fn(): Calculation_Rules => new self(),
			10,
			0
		);
	}

	/**
	 * Price a configuration with invented arithmetic.
	 *
	 * Note what this does NOT do, because the real implementation must not do
	 * it either: it does not clamp a dimension to something producible, it
	 * does not substitute a nearby material, and it does not fall back to a
	 * default when it cannot cost something. It returns unsupported and names
	 * the constraint.
	 *
	 * @param Configuration $configuration Submitted configuration.
	 * @param Market        $market        Market being priced in.
	 */
	public function calculate( Configuration $configuration, Market $market ): Calculation_Outcome {
		if ( $configuration->quantity <= 0 ) {
			return Calculation_Outcome::unsupported(
				__( 'Choose a quantity.', 'colourpix-core' ),
				$this->version()
			);
		}

		/*
		 * Surface area of a very naive carton net, in square metres. A real
		 * rule set would work from the actual die-line, the sheet size and
		 * how many nets fit on it — which is exactly the kind of thing U2
		 * has to supply before any of this can be trusted.
		 */
		$area_sq_m = (
			2 * ( $configuration->width_mm * $configuration->height_mm )
			+ 2 * ( $configuration->depth_mm * $configuration->height_mm )
			+ 2 * ( $configuration->width_mm * $configuration->depth_mm )
		) / 1000000;

		if ( $area_sq_m <= 0.0 ) {
			return Calculation_Outcome::unsupported(
				__( 'Enter a width, depth and height.', 'colourpix-core' ),
				$this->version()
			);
		}

		$factor = Market::US === $market ? self::FIXTURE_USD_FACTOR : 1.0;

		$setup     = self::FIXTURE_SETUP * $factor;
		$materials = $area_sq_m * self::FIXTURE_RATE_PER_SQ_METRE * $configuration->quantity * $factor;
		$printing  = $materials * 0.45;
		$finishing = count( $configuration->finishes ) * 0.02 * $configuration->quantity * $factor;

		$total = $setup + $materials + $printing + $finishing;

		$basis = array(
			array(
				'label'  => __( 'Setup & plates', 'colourpix-core' ),
				'amount' => round( $setup, 2 ),
			),
			array(
				'label'  => __( 'Board & materials', 'colourpix-core' ),
				'amount' => round( $materials, 2 ),
			),
			array(
				'label'  => __( 'Printing', 'colourpix-core' ),
				'amount' => round( $printing, 2 ),
			),
		);

		if ( $finishing > 0.0 ) {
			$basis[] = array(
				'label'  => __( 'Finishing', 'colourpix-core' ),
				'amount' => round( $finishing, 2 ),
			);
		}

		return Calculation_Outcome::supported( round( $total, 2 ), $basis, $this->version() );
	}

	/**
	 * Version, marked so it is obvious in any order it ever touches.
	 */
	public function version(): string {
		return 'fixture-0.1.0-DO-NOT-SHIP';
	}
}
