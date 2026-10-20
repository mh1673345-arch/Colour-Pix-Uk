<?php
/**
 * Option allowlist validation.
 *
 * Rule 5 of docs/phase-2/05-handoff-spec.md section 5, carried over from
 * `src/server/enquiryValidation.ts` in the React project: a submitted slug is
 * checked against the real set of options the product offers, not merely
 * sanitised. Sanitising turns "<script>" into "script"; it does not stop
 * someone pricing a material we do not stock.
 *
 * An unconfigured product rejects every option rather than accepting any.
 * That keeps the same safety direction as Tier::for_product(), which falls
 * back to quote-only: absence of configuration never widens what is possible.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Products;

use Colourpix\Core\Pricing\Configuration;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks a configuration's options against the product's own allowlists.
 */
final class Option_Validator {

	/**
	 * Validate every option on a configuration.
	 *
	 * Returns a customer-facing sentence naming what was wrong, or null when
	 * the configuration's options are all offered by the product.
	 *
	 * @param Configuration $configuration Submitted configuration.
	 */
	public static function validate( Configuration $configuration ): ?string {
		$product_id = $configuration->product_id;

		if ( $product_id <= 0 || 'product' !== get_post_type( $product_id ) ) {
			return __( 'That product does not exist.', 'colourpix-core' );
		}

		$checks = array(
			array(
				'value'   => $configuration->material,
				'allowed' => self::allowed( $product_id, Product_Schema::META_MATERIALS ),
				'message' => __( 'That material is not available for this product.', 'colourpix-core' ),
				'missing' => __( 'Materials have not been configured for this product yet.', 'colourpix-core' ),
			),
			array(
				'value'   => $configuration->print,
				'allowed' => self::allowed( $product_id, Product_Schema::META_PRINT_METHODS ),
				'message' => __( 'That print option is not available for this product.', 'colourpix-core' ),
				'missing' => __( 'Print options have not been configured for this product yet.', 'colourpix-core' ),
			),
		);

		foreach ( $checks as $check ) {
			if ( '' === $check['value'] ) {
				continue;
			}

			if ( array() === $check['allowed'] ) {
				return $check['missing'];
			}

			if ( ! in_array( $check['value'], $check['allowed'], true ) ) {
				return $check['message'];
			}
		}

		if ( array() !== $configuration->finishes ) {
			$allowed_finishes = self::allowed( $product_id, Product_Schema::META_FINISHES );

			if ( array() === $allowed_finishes ) {
				return __( 'Finishes have not been configured for this product yet.', 'colourpix-core' );
			}

			foreach ( $configuration->finishes as $finish ) {
				if ( ! in_array( $finish, $allowed_finishes, true ) ) {
					return __( 'One of those finishes is not available for this product.', 'colourpix-core' );
				}
			}
		}

		if ( $configuration->quantity <= 0 ) {
			return __( 'Choose a quantity.', 'colourpix-core' );
		}

		foreach ( array( 'width_mm', 'depth_mm', 'height_mm' ) as $axis ) {
			if ( $configuration->{$axis} <= 0.0 ) {
				return __( 'Enter a width, depth and height.', 'colourpix-core' );
			}
		}

		return null;
	}

	/**
	 * The slugs a product offers for a given option set.
	 *
	 * Accepts both shapes the catalogue may store: a flat list of slugs, or a
	 * list of records carrying a slug and a label. U2 will settle which, and
	 * handling both now costs less than a migration later.
	 *
	 * @param int    $product_id Product.
	 * @param string $meta_key   One of the Product_Schema option meta keys.
	 * @return array<int,string>
	 */
	public static function allowed( int $product_id, string $meta_key ): array {
		$stored = get_post_meta( $product_id, $meta_key, true );

		if ( ! is_array( $stored ) || array() === $stored ) {
			return array();
		}

		$slugs = array();

		foreach ( $stored as $entry ) {
			if ( is_string( $entry ) && '' !== $entry ) {
				$slugs[] = $entry;
				continue;
			}

			if ( is_array( $entry ) && isset( $entry['slug'] ) && is_string( $entry['slug'] ) ) {
				$slugs[] = $entry['slug'];
			}
		}

		return array_values( array_unique( $slugs ) );
	}
}
