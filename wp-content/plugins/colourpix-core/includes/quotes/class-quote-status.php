<?php
/**
 * Quote status.
 *
 * Phase 1 section 4.6 vocabulary, used verbatim as the customer-facing set.
 * The sales-pipeline states from the other Colourpix project (new, contacted,
 * quoted, proof_sent, won, lost) map onto it rather than competing with it.
 *
 * Note that proof_sent is not a quote state at all — it describes artwork, and
 * lives in Artwork\Artwork_Status. Keeping it here would have put one order in
 * two conflicting state machines.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Quotes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where a quote has got to.
 */
enum Quote_Status: string {

	case New_Request          = 'cpx-new';
	case Under_Review         = 'cpx-review';
	case Awaiting_Information = 'cpx-awaiting';
	case Quoted               = 'cpx-quoted';
	case Accepted             = 'cpx-accepted';
	case Declined             = 'cpx-declined';
	case Expired              = 'cpx-expired';

	/**
	 * Customer-facing label.
	 */
	public function label(): string {
		return match ( $this ) {
			self::New_Request          => __( 'New', 'colourpix-core' ),
			self::Under_Review         => __( 'Under review', 'colourpix-core' ),
			self::Awaiting_Information => __( 'Awaiting information', 'colourpix-core' ),
			self::Quoted               => __( 'Quoted', 'colourpix-core' ),
			self::Accepted             => __( 'Accepted', 'colourpix-core' ),
			self::Declined             => __( 'Declined', 'colourpix-core' ),
			self::Expired              => __( 'Expired', 'colourpix-core' ),
		};
	}

	/**
	 * Internal pipeline state this corresponds to.
	 *
	 * Lets the sales team keep their vocabulary without the customer seeing
	 * two different words for the same thing.
	 */
	public function pipeline_key(): string {
		return match ( $this ) {
			self::New_Request          => 'new',
			self::Under_Review         => 'contacted',
			self::Awaiting_Information => 'awaiting_reply',
			self::Quoted               => 'quoted',
			self::Accepted             => 'won',
			self::Declined             => 'lost',
			self::Expired              => 'lapsed',
		};
	}

	/**
	 * Design-system chip modifier.
	 */
	public function chip_class(): string {
		return match ( $this ) {
			self::New_Request, self::Under_Review => 'cpx-chip--info',
			self::Awaiting_Information            => 'cpx-chip--attention',
			self::Quoted                          => 'cpx-chip--info',
			self::Accepted                        => 'cpx-chip--ok',
			self::Declined, self::Expired         => 'cpx-chip--neutral',
		};
	}

	/**
	 * May this quote be converted into an order?
	 *
	 * Only a live Quoted quote. The acceptance guard in Phase 1 section 4.6
	 * requires this to be re-checked server-side at the moment of
	 * acceptance — an expired or unapproved quote must not be convertible by
	 * any client action, including a stale tab left open overnight.
	 */
	public function is_acceptable(): bool {
		return self::Quoted === $this;
	}

	/**
	 * Is this a closed state?
	 */
	public function is_closed(): bool {
		return in_array( $this, array( self::Accepted, self::Declined, self::Expired ), true );
	}

	/**
	 * Register as WordPress post statuses for the quote post type.
	 */
	public static function register_post_status(): void {
		foreach ( self::cases() as $status ) {
			register_post_status(
				$status->value,
				array(
					'label'    => $status->label(),
					'public'   => false,
					'internal' => false,
					/*
					 * MUST stay false.
					 *
					 * WP_Query resolves `post_status => 'any'` to "every
					 * status whose exclude_from_search is false". Setting it
					 * true here made 'any' match no quote at all, which
					 * silently emptied the customer quote view, the account
					 * Quotes tab and the reference-uniqueness check.
					 *
					 * Quotes are already kept out of site search by the post
					 * type itself (exclude_from_search and
					 * publicly_queryable are both set there), so this flag
					 * bought nothing and cost three features.
					 */
					'exclude_from_search'       => false,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					/* translators: %s: count */
					'label_count'               => _n_noop(
						$status->label() . ' <span class="count">(%s)</span>',
						$status->label() . ' <span class="count">(%s)</span>',
						'colourpix-core'
					),
				)
			);
		}
	}

	/**
	 * Every status value, for queries.
	 *
	 * Query with this rather than `post_status => 'any'`. 'any' depends on
	 * each status's exclude_from_search flag, which makes a query that looks
	 * explicit quietly dependent on registration details elsewhere.
	 *
	 * @return array<int,string>
	 */
	public static function all_values(): array {
		return array_map(
			static fn( self $status ): string => $status->value,
			self::cases()
		);
	}

	/**
	 * Customer-visible chain, excluding the terminal negative states.
	 *
	 * @return array<int,self>
	 */
	public static function chain(): array {
		return array(
			self::New_Request,
			self::Under_Review,
			self::Awaiting_Information,
			self::Quoted,
			self::Accepted,
		);
	}
}
