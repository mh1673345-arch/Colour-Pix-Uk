<?php
/**
 * Unresolved business dependencies, as a runtime gate.
 *
 * Phase 1 section 9 states that a technical placeholder may be designed, but
 * the corresponding live functionality or public claim cannot be approved
 * until the dependency is resolved. That rule is only reliable if it is
 * enforced by code rather than by editorial discipline, so every gated claim
 * asks this class before it renders.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registry of U1-U12.
 */
final class Dependencies {

	public const OPTION = 'colourpix_dependencies_resolved';

	/**
	 * What each dependency blocks, for the admin screen and for developers.
	 *
	 * @return array<string,string>
	 */
	public static function all(): array {
		return array(
			'U1'  => __( 'Production location, legal selling entity and fulfilment route. Blocks any origin or "made in" statement.', 'colourpix-core' ),
			'U2'  => __( 'Product specifications, materials, finishes, minimum quantities and product photography.', 'colourpix-core' ),
			'U3'  => __( 'Costs, tier tables, setup charges and calculation rules. Blocks every displayed price.', 'colourpix-core' ),
			'U4'  => __( 'Carriers, shipping charges and transit estimates. Blocks every delivery estimate.', 'colourpix-core' ),
			'U5'  => __( 'VAT, US sales tax, duties and customs wording.', 'colourpix-core' ),
			'U6'  => __( 'Payment gateway eligibility, GBP/USD settlement and refund handling.', 'colourpix-core' ),
			'U7'  => __( 'Accepted artwork formats, size limits, malware scanning, retention and preflight criteria.', 'colourpix-core' ),
			'U8'  => __( 'Returns, reprints and cancellations policy, and artwork approval liability.', 'colourpix-core' ),
			'U9'  => __( 'Hosting, staging, backups and transactional email delivery.', 'colourpix-core' ),
			'U10' => __( 'Brand assets, photography ownership, company registration details and customer permissions.', 'colourpix-core' ),
			'U11' => __( 'Privacy notice, cookie consent and analytics.', 'colourpix-core' ),
			'U12' => __( 'Order-to-production handoff, status updates and tracking.', 'colourpix-core' ),
		);
	}

	/**
	 * Is a dependency confirmed resolved by the business?
	 *
	 * Defaults to false. A dependency is never assumed resolved because data
	 * happens to be present — someone has to say so.
	 *
	 * @param string $ref Dependency reference, e.g. 'U3'.
	 */
	public static function is_resolved( string $ref ): bool {
		$resolved = get_option( self::OPTION, array() );

		return is_array( $resolved ) && ! empty( $resolved[ $ref ] );
	}

	/**
	 * Are all of the given dependencies resolved?
	 *
	 * @param string ...$refs Dependency references.
	 */
	public static function all_resolved( string ...$refs ): bool {
		foreach ( $refs as $ref ) {
			if ( ! self::is_resolved( $ref ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Record a resolution. Intended for an admin screen, not for code paths
	 * that would like a claim to be publishable.
	 *
	 * @param string $ref      Dependency reference.
	 * @param bool   $resolved Whether it is resolved.
	 */
	public static function set_resolved( string $ref, bool $resolved ): void {
		if ( ! array_key_exists( $ref, self::all() ) ) {
			return;
		}

		$current = get_option( self::OPTION, array() );
		$current = is_array( $current ) ? $current : array();

		$current[ $ref ] = $resolved;

		update_option( self::OPTION, $current );
	}

	/**
	 * Render a claim, or the withheld state.
	 *
	 * This is the mechanism behind the claim block in
	 * docs/phase-2/04-component-library.md section 9. A claim whose
	 * dependency is unresolved does not fall back to the raw value and does
	 * not disappear silently — it renders as a visible withheld marker, so an
	 * editor can see that the slot exists and why it is empty.
	 *
	 * @param string $value Verified claim text.
	 * @param string ...$refs Dependencies the claim rests on.
	 */
	public static function claim( string $value, string ...$refs ): string {
		if ( self::all_resolved( ...$refs ) ) {
			return sprintf(
				'<span class="cpx-claim" data-resolved="true"><span class="cpx-claim__value">%s</span></span>',
				esc_html( $value )
			);
		}

		return sprintf(
			'<span class="cpx-claim" data-resolved="false"><span class="cpx-chip cpx-chip--neutral cpx-claim__withheld">%s</span></span>',
			esc_html(
				sprintf(
					/* translators: %s: dependency references, e.g. "U1, U4" */
					__( 'Pending %s', 'colourpix-core' ),
					implode( ', ', $refs )
				)
			)
		);
	}
}
