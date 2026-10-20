<?php
/**
 * Artwork status.
 *
 * One vocabulary across the account, transactional email and internal tools.
 *
 * The central requirement of Phase 1 section 4.5 is that a customer can never
 * mistake received for approved. The label on Received is therefore "Received,
 * not yet checked" and not "Thanks, we have your artwork" — the wording is the
 * design, not decoration on top of it.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Artwork;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where a line item's artwork has got to.
 */
enum Artwork_Status: string {

	case Not_Required      = 'not-required';
	case Awaiting_Upload   = 'awaiting-upload';
	case Received          = 'received';
	case In_Preflight      = 'in-preflight';
	case Changes_Requested = 'changes-requested';
	case Approved          = 'approved';

	public const META_KEY = '_cpx_artwork_status';

	/**
	 * Customer-facing label.
	 */
	public function label(): string {
		return match ( $this ) {
			self::Not_Required      => __( 'Not required', 'colourpix-core' ),
			self::Awaiting_Upload   => __( 'Artwork needed', 'colourpix-core' ),
			self::Received          => __( 'Received, not yet checked', 'colourpix-core' ),
			self::In_Preflight      => __( 'Being checked', 'colourpix-core' ),
			self::Changes_Requested => __( 'Changes needed', 'colourpix-core' ),
			self::Approved          => __( 'Approved for production', 'colourpix-core' ),
		};
	}

	/**
	 * One sentence of explanation, shown beside the label.
	 */
	public function description(): string {
		return match ( $this ) {
			self::Not_Required      => __( 'This product does not need artwork from you.', 'colourpix-core' ),
			self::Awaiting_Upload   => __( 'We need a print-ready file before production can start.', 'colourpix-core' ),
			self::Received          => __( 'Your file is stored. It has not been reviewed yet, and production has not started.', 'colourpix-core' ),
			self::In_Preflight      => __( 'We are checking resolution, bleed, colour mode and embedded fonts.', 'colourpix-core' ),
			self::Changes_Requested => __( 'The file needs changes before we can print it. The specific faults are listed below.', 'colourpix-core' ),
			self::Approved          => __( 'Checked and signed off. Production starts now, and your lead time starts from this point.', 'colourpix-core' ),
		};
	}

	/**
	 * Design-system chip modifier.
	 */
	public function chip_class(): string {
		return match ( $this ) {
			self::Not_Required      => 'cpx-chip--neutral',
			self::Awaiting_Upload   => 'cpx-chip--attention',
			self::Received          => 'cpx-chip--info',
			self::In_Preflight      => 'cpx-chip--info',
			self::Changes_Requested => 'cpx-chip--attention',
			self::Approved          => 'cpx-chip--ok',
		};
	}

	/**
	 * Is the customer the one who has to act?
	 *
	 * Drives the single "needs you" queue in the account area.
	 */
	public function awaits_customer(): bool {
		return in_array( $this, array( self::Awaiting_Upload, self::Changes_Requested ), true );
	}

	/**
	 * May production start?
	 *
	 * Only Approved. Received is explicitly not enough.
	 */
	public function allows_production(): bool {
		return self::Approved === $this;
	}

	/**
	 * Does this status satisfy the checkout gate?
	 *
	 * Checkout requires a file to exist, not to have been approved — holding
	 * the order until preflight passes would block the customer on our own
	 * queue. The order confirmation therefore states that production begins
	 * after approval. See docs/phase-2/03-ux-flows.md section 3.
	 */
	public function satisfies_checkout(): bool {
		return in_array(
			$this,
			array( self::Not_Required, self::Received, self::In_Preflight, self::Approved ),
			true
		);
	}

	/**
	 * Permitted transitions.
	 *
	 * Approved is terminal here. A change after approval is a new revision
	 * against the order, not a quiet reversal of a sign-off that someone has
	 * already relied on.
	 *
	 * @return array<int,self>
	 */
	public function allowed_transitions(): array {
		return match ( $this ) {
			self::Not_Required      => array( self::Awaiting_Upload ),
			self::Awaiting_Upload   => array( self::Received ),
			self::Received          => array( self::In_Preflight ),
			self::In_Preflight      => array( self::Changes_Requested, self::Approved ),
			self::Changes_Requested => array( self::Received ),
			self::Approved          => array(),
		};
	}

	/**
	 * @param self $to Target status.
	 */
	public function can_transition_to( self $to ): bool {
		return in_array( $to, $this->allowed_transitions(), true );
	}

	/**
	 * Display order, for the status chain component.
	 *
	 * @return array<int,self>
	 */
	public static function chain(): array {
		return array(
			self::Not_Required,
			self::Awaiting_Upload,
			self::Received,
			self::In_Preflight,
			self::Changes_Requested,
			self::Approved,
		);
	}
}
