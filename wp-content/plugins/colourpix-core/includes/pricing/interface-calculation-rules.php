<?php
/**
 * Tier B calculation contract.
 *
 * Phase 1 section 4.3 allows calculated pricing only where a supported option
 * set can be priced reliably using approved production rules. Those rules
 * depend on U3 and are therefore not written into this plugin. This interface
 * is the seam they attach to.
 *
 * Implementations are registered on the `colourpix_pricing_rules` filter. With
 * no implementation registered, Pricing_Service returns not_priceable, which
 * is the correct behaviour until real cost inputs exist.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Pricing;

use Colourpix\Core\Orders\Market;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A set of approved production pricing rules.
 */
interface Calculation_Rules {

	/**
	 * Price a configuration, or explain why it cannot be priced.
	 *
	 * Implementations must not clamp, round up to the nearest producible
	 * size, or substitute a similar option. If the combination cannot be
	 * produced, say so and name the constraint.
	 *
	 * @param Configuration $configuration Submitted configuration.
	 * @param Market        $market        Market being priced in.
	 */
	public function calculate( Configuration $configuration, Market $market ): Calculation_Outcome;

	/**
	 * Version of the rule set, recorded against any order it prices.
	 *
	 * Lets a historical order state which rules produced its price, which
	 * matters when costs change and a customer queries an old invoice.
	 */
	public function version(): string;
}
