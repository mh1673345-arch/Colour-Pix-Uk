<?php
/**
 * A packaging configuration.
 *
 * Immutable value object covering Phase 1 section 4.2. Dimensions are held in
 * one canonical unit — millimetres — and converted only for display.
 * Rule 4 of docs/phase-2/05-handoff-spec.md section 5: never round-trip a
 * stored value through imperial. The prototype demonstrates the drift that
 * causes (90mm becomes 3.5in becomes 89mm).
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Pricing;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Immutable configuration.
 */
final class Configuration {

	/**
	 * @param int                   $product_id    WooCommerce product ID.
	 * @param string                $spec_version  Product specification version in force.
	 * @param float                 $width_mm      Canonical width.
	 * @param float                 $depth_mm      Canonical depth.
	 * @param float                 $height_mm     Canonical height.
	 * @param string                $material      Material slug.
	 * @param string                $print         Print coverage slug.
	 * @param array<int,string>     $finishes      Finish slugs.
	 * @param int                   $quantity      Units.
	 * @param array<string,string>  $extras        Additional validated options.
	 */
	public function __construct(
		public readonly int $product_id,
		public readonly string $spec_version,
		public readonly float $width_mm,
		public readonly float $depth_mm,
		public readonly float $height_mm,
		public readonly string $material,
		public readonly string $print,
		public readonly array $finishes,
		public readonly int $quantity,
		public readonly array $extras = array()
	) {
	}

	/**
	 * Build from a submitted request.
	 *
	 * Accepts a display unit and normalises to millimetres once, here, at the
	 * boundary. Nothing downstream deals in inches.
	 *
	 * @param array<string,mixed> $input Raw, already-sanitised input.
	 * @param string              $unit  Unit the dimensions arrived in: 'mm' or 'in'.
	 */
	public static function from_input( array $input, string $unit = 'mm' ): self {
		$factor = 'in' === $unit ? 25.4 : 1.0;

		$finishes = isset( $input['finishes'] ) && is_array( $input['finishes'] )
			? array_values( array_map( 'strval', $input['finishes'] ) )
			: array();

		sort( $finishes );

		return new self(
			(int) ( $input['product_id'] ?? 0 ),
			(string) ( $input['spec_version'] ?? '' ),
			round( (float) ( $input['width'] ?? 0 ) * $factor, 2 ),
			round( (float) ( $input['depth'] ?? 0 ) * $factor, 2 ),
			round( (float) ( $input['height'] ?? 0 ) * $factor, 2 ),
			(string) ( $input['material'] ?? '' ),
			(string) ( $input['print'] ?? '' ),
			$finishes,
			(int) ( $input['quantity'] ?? 0 ),
			isset( $input['extras'] ) && is_array( $input['extras'] ) ? $input['extras'] : array()
		);
	}

	/**
	 * Rebuild from a stored snapshot.
	 *
	 * Used to rehydrate a cart line or an order line for re-validation. The
	 * stored values are already canonical millimetres, so no unit conversion
	 * happens here — converting again is exactly the round-trip that rule 4
	 * of the handoff spec forbids.
	 *
	 * @param array<string,mixed> $stored Output of to_array().
	 */
	public static function from_array( array $stored ): self {
		$finishes = isset( $stored['finishes'] ) && is_array( $stored['finishes'] )
			? array_values( array_map( 'strval', $stored['finishes'] ) )
			: array();

		sort( $finishes );

		return new self(
			(int) ( $stored['product_id'] ?? 0 ),
			(string) ( $stored['spec_version'] ?? '' ),
			(float) ( $stored['width_mm'] ?? 0 ),
			(float) ( $stored['depth_mm'] ?? 0 ),
			(float) ( $stored['height_mm'] ?? 0 ),
			(string) ( $stored['material'] ?? '' ),
			(string) ( $stored['print'] ?? '' ),
			$finishes,
			(int) ( $stored['quantity'] ?? 0 ),
			isset( $stored['extras'] ) && is_array( $stored['extras'] ) ? $stored['extras'] : array()
		);
	}

	/**
	 * Stable fingerprint of everything that affects price.
	 *
	 * Price tokens are bound to this, so any change to a priced attribute
	 * voids the held price. Finishes are sorted on construction so option
	 * ordering cannot produce two fingerprints for one configuration.
	 */
	public function fingerprint(): string {
		return hash(
			'sha256',
			(string) wp_json_encode(
				array(
					$this->product_id,
					$this->spec_version,
					$this->width_mm,
					$this->depth_mm,
					$this->height_mm,
					$this->material,
					$this->print,
					$this->finishes,
					$this->quantity,
					$this->extras,
				)
			)
		);
	}

	/**
	 * Dimensions for display in the requested unit.
	 *
	 * Display-only. The returned values are never stored or re-parsed.
	 *
	 * @param string $unit 'mm' or 'in'.
	 * @return array{width:float,depth:float,height:float,unit:string}
	 */
	public function for_display( string $unit = 'mm' ): array {
		if ( 'in' === $unit ) {
			return array(
				'width'  => round( $this->width_mm / 25.4, 1 ),
				'depth'  => round( $this->depth_mm / 25.4, 1 ),
				'height' => round( $this->height_mm / 25.4, 1 ),
				'unit'   => 'in',
			);
		}

		return array(
			'width'  => round( $this->width_mm, 1 ),
			'depth'  => round( $this->depth_mm, 1 ),
			'height' => round( $this->height_mm, 1 ),
			'unit'   => 'mm',
		);
	}

	/**
	 * Snapshot for persistence on an order line.
	 *
	 * Rule 9 of the handoff spec: the order keeps the configuration and the
	 * accepted price, so later catalogue edits cannot alter history.
	 *
	 * @return array<string,mixed>
	 */
	public function to_array(): array {
		return array(
			'product_id'   => $this->product_id,
			'spec_version' => $this->spec_version,
			'width_mm'     => $this->width_mm,
			'depth_mm'     => $this->depth_mm,
			'height_mm'    => $this->height_mm,
			'material'     => $this->material,
			'print'        => $this->print,
			'finishes'     => $this->finishes,
			'quantity'     => $this->quantity,
			'extras'       => $this->extras,
			'fingerprint'  => $this->fingerprint(),
		);
	}
}
