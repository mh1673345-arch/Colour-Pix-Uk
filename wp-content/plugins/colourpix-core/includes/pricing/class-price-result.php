<?php
/**
 * The outcome of a pricing attempt.
 *
 * There are exactly three outcomes, and "guess a number" is not one of them.
 * Phase 1 section 4.4 forbids implying an unsupported combination can be
 * ordered, so an unsupported result carries the constraint that failed and no
 * price at all. It never clamps the customer's input to something orderable.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Pricing;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Immutable pricing outcome.
 */
final class Price_Result {

	public const STATUS_PRICED        = 'priced';
	public const STATUS_UNSUPPORTED   = 'unsupported';
	public const STATUS_QUOTE_ONLY    = 'quote_only';
	public const STATUS_NOT_PRICEABLE = 'not_priceable';

	/**
	 * @param string                        $status     One of the STATUS_* constants.
	 * @param float|null                    $total      Total excluding tax, or null.
	 * @param string                        $currency   ISO currency code.
	 * @param array<int,array{label:string,amount:float}> $basis Itemised cost basis.
	 * @param string                        $constraint Human-readable failed constraint.
	 * @param string                        $token      Signed price token, when priced.
	 */
	private function __construct(
		public readonly string $status,
		public readonly ?float $total,
		public readonly string $currency,
		public readonly array $basis,
		public readonly string $constraint,
		public readonly string $token
	) {
	}

	/**
	 * A validated price.
	 *
	 * @param float                                       $total    Total excluding tax.
	 * @param string                                      $currency ISO currency code.
	 * @param array<int,array{label:string,amount:float}> $basis    Itemised basis.
	 * @param string                                      $token    Signed token.
	 */
	public static function priced( float $total, string $currency, array $basis, string $token ): self {
		return new self( self::STATUS_PRICED, $total, $currency, $basis, '', $token );
	}

	/**
	 * The combination cannot be produced, or cannot be priced automatically.
	 *
	 * @param string $constraint What failed, in the customer's terms. Name the
	 *                           limit and the value, e.g. "Maximum width for
	 *                           400gsm kraft is 400mm."
	 */
	public static function unsupported( string $constraint ): self {
		return new self( self::STATUS_UNSUPPORTED, null, '', array(), $constraint, '' );
	}

	/**
	 * The product is tier C and is priced by production review.
	 */
	public static function quote_only(): self {
		return new self(
			self::STATUS_QUOTE_ONLY,
			null,
			'',
			array(),
			__( 'This product is priced by our production team.', 'colourpix-core' ),
			''
		);
	}

	/**
	 * The product has no pricing data configured.
	 *
	 * Distinct from unsupported: the configuration may be perfectly
	 * producible, but U3 has not supplied the inputs needed to cost it. This
	 * must never surface to a customer as a price of zero.
	 */
	public static function not_priceable(): self {
		return new self(
			self::STATUS_NOT_PRICEABLE,
			null,
			'',
			array(),
			__( 'Pricing for this product has not been configured yet.', 'colourpix-core' ),
			''
		);
	}

	/**
	 * May this result be added to the cart?
	 */
	public function is_purchasable(): bool {
		return self::STATUS_PRICED === $this->status && '' !== $this->token;
	}

	/**
	 * Should the interface route this to the quote form?
	 */
	public function routes_to_quote(): bool {
		return in_array(
			$this->status,
			array( self::STATUS_UNSUPPORTED, self::STATUS_QUOTE_ONLY, self::STATUS_NOT_PRICEABLE ),
			true
		);
	}

	/**
	 * Response shape for the configurator endpoint.
	 *
	 * @return array<string,mixed>
	 */
	public function to_response(): array {
		return array(
			'status'      => $this->status,
			'total'       => $this->total,
			'currency'    => $this->currency,
			'basis'       => $this->basis,
			'constraint'  => $this->constraint,
			'token'       => $this->token,
			'purchasable' => $this->is_purchasable(),
			'quote'       => $this->routes_to_quote(),
		);
	}
}
