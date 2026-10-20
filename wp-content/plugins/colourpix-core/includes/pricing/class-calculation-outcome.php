<?php
/**
 * The result of applying tier B calculation rules.
 *
 * Separate from Price_Result because a rule set answers a narrower question:
 * can this be produced, and at what cost. Issuing the price token and
 * deciding what the storefront shows is the Pricing_Service's job.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Pricing;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Immutable calculation outcome.
 */
final class Calculation_Outcome {

	/**
	 * @param bool                                        $supported  Whether the combination can be produced and costed.
	 * @param float                                       $total      Total excluding tax.
	 * @param array<int,array{label:string,amount:float}> $basis      Itemised cost basis.
	 * @param string                                      $constraint Failed constraint, when unsupported.
	 * @param string                                      $rules_version Version of the rule set used.
	 */
	private function __construct(
		private readonly bool $supported,
		private readonly float $total,
		private readonly array $basis,
		private readonly string $constraint,
		private readonly string $rules_version
	) {
	}

	/**
	 * A costed configuration.
	 *
	 * The basis is not optional. A B2B buyer comparing suppliers needs to see
	 * what moved — setup, materials, printing, finishing, tooling — so a rule
	 * set that cannot itemise its own total is not finished.
	 *
	 * @param float                                       $total         Total excluding tax.
	 * @param array<int,array{label:string,amount:float}> $basis         Itemised basis.
	 * @param string                                      $rules_version Rule set version.
	 */
	public static function supported( float $total, array $basis, string $rules_version ): self {
		return new self( true, $total, $basis, '', $rules_version );
	}

	/**
	 * The combination cannot be produced or cannot be costed.
	 *
	 * @param string $constraint    Customer-facing sentence naming the limit and the value.
	 * @param string $rules_version Rule set version.
	 */
	public static function unsupported( string $constraint, string $rules_version = '' ): self {
		return new self( false, 0.0, array(), $constraint, $rules_version );
	}

	public function is_supported(): bool {
		return $this->supported;
	}

	public function total(): float {
		return $this->total;
	}

	/**
	 * @return array<int,array{label:string,amount:float}>
	 */
	public function basis(): array {
		return $this->basis;
	}

	public function constraint(): string {
		return $this->constraint;
	}

	public function rules_version(): string {
		return $this->rules_version;
	}
}
