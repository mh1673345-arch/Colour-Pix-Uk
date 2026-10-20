<?php
/**
 * Theme-facing shortcodes.
 *
 * The block templates in the theme reference these by name. An unregistered
 * shortcode does not degrade quietly — WordPress prints the raw
 * "[colourpix_whatever]" text — and two of these sit in the header and footer
 * template parts, so a missing registration is visible on every page of the
 * site.
 *
 * Each one renders real content or renders nothing. None of them invents a
 * relationship the catalogue does not hold.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Content;

use Colourpix\Core\Dependencies;
use Colourpix\Core\Orders\Market;
use Colourpix\Core\Products\Product_Schema;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the theme shortcodes.
 */
final class Shortcodes {

	/** Industry meta naming the formats it suits, when curated. */
	public const META_INDUSTRY_FORMATS = '_cpx_recommended_formats';

	/** Guide meta naming the formats it applies to, when curated. */
	public const META_GUIDE_FORMATS = '_cpx_applies_to_formats';

	/* Verified trading details. Null until U10 — see config discipline in
	   the React project's business.ts, which these mirror. */
	public const OPTION_COMPANY_NAME   = 'colourpix_company_name';
	public const OPTION_COMPANY_NUMBER = 'colourpix_company_number';
	public const OPTION_VAT_NUMBER     = 'colourpix_vat_number';
	public const OPTION_ADDRESS        = 'colourpix_registered_address';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_shortcode( 'colourpix_market_selector', array( self::class, 'market_selector' ) );
		add_shortcode( 'colourpix_trading_details', array( self::class, 'trading_details' ) );
		add_shortcode( 'colourpix_industry_formats', array( self::class, 'industry_formats' ) );
		add_shortcode( 'colourpix_related_industries', array( self::class, 'related_industries' ) );
		add_shortcode( 'colourpix_guide_applies_to', array( self::class, 'guide_applies_to' ) );
		add_shortcode( 'colourpix_claim', array( self::class, 'claim' ) );
	}

	/**
	 * Market switcher.
	 *
	 * Switching with a full basket asks first, because every price restates
	 * (docs/phase-2/03-ux-flows.md section 5). The confirmation is rendered
	 * inline here rather than as an interstitial page: it is one sentence and
	 * two links, and bouncing someone to a separate screen to answer it would
	 * lose their place.
	 *
	 * @return string
	 */
	public static function market_selector(): string {
		$current = Market::current();
		$pending = Market::pending_switch();

		if ( null !== $pending && $pending !== $current ) {
			return self::market_confirmation( $current, $pending );
		}

		$html = sprintf(
			'<span class="cpx-market" role="group" aria-label="%s">',
			esc_attr__( 'Market', 'colourpix-core' )
		);

		foreach ( Market::cases() as $market ) {
			if ( $market === $current ) {
				$html .= sprintf(
					'<span class="cpx-market__option is-current" aria-current="true">'
					. '<span class="cpx-market__flag">%1$s</span> %2$s · %3$s</span>',
					esc_html( strtoupper( $market->value ) ),
					esc_html( $market->currency() ),
					esc_html( $market->unit() )
				);
				continue;
			}

			$html .= sprintf(
				'<a class="cpx-market__option" href="%1$s" rel="nofollow"><span class="cpx-market__flag">%2$s</span> %3$s</a>',
				esc_url( Market::switch_url( $market ) ),
				esc_html( strtoupper( $market->value ) ),
				esc_html( $market->currency() )
			);
		}

		return $html . '</span>';
	}

	/**
	 * The confirmation shown when switching would restate a basket.
	 *
	 * @param Market $current Market in force.
	 * @param Market $pending Market being switched to.
	 */
	private static function market_confirmation( Market $current, Market $pending ): string {
		return sprintf(
			'<span class="cpx-market cpx-market--confirming">'
			. '<span class="cpx-market__warning">%1$s</span>'
			. '<a class="cpx-btn cpx-btn--primary cpx-btn--sm" href="%2$s" rel="nofollow">%3$s</a>'
			. '<a class="cpx-btn cpx-btn--secondary cpx-btn--sm" href="%4$s" rel="nofollow">%5$s</a>'
			. '</span>',
			esc_html(
				sprintf(
					/* translators: 1: target currency, 2: current currency */
					__( 'Switching to %1$s will restate your basket, currently priced in %2$s.', 'colourpix-core' ),
					$pending->currency(),
					$current->currency()
				)
			),
			esc_url( Market::switch_url( $pending, true ) ),
			esc_html(
				sprintf(
					/* translators: %s: target market label */
					__( 'Switch to %s', 'colourpix-core' ),
					$pending->label()
				)
			),
			esc_url( remove_query_arg( Market::ARG_PENDING ) ),
			esc_html__( 'Keep current prices', 'colourpix-core' )
		);
	}

	/**
	 * A claim that depends on an unresolved business dependency.
	 *
	 * Usage: [colourpix_claim depends="U1,U4"]10-14 working days[/colourpix_claim]
	 *
	 * Renders the text once the named dependencies are confirmed resolved,
	 * and a visible "Pending U1, U4" marker until then. This is the editorial
	 * half of Phase 1 section 9 — it lets someone write the real sentence now
	 * and have the system refuse to publish it until the evidence exists,
	 * rather than relying on everyone remembering.
	 *
	 * @param mixed  $atts    Shortcode attributes.
	 * @param string $content Enclosed claim text.
	 * @return string
	 */
	public static function claim( $atts, $content = '' ): string {
		$atts = shortcode_atts(
			array( 'depends' => '' ),
			is_array( $atts ) ? $atts : array(),
			'colourpix_claim'
		);

		$refs = array_values(
			array_filter(
				array_map( 'trim', explode( ',', (string) $atts['depends'] ) )
			)
		);

		if ( array() === $refs || '' === trim( (string) $content ) ) {
			return '';
		}

		return Dependencies::claim( wp_strip_all_tags( (string) $content ), ...$refs );
	}

	/**
	 * Registered company details, or nothing.
	 *
	 * Phase 1 section 5 and docs/phase-2/01-brand-direction.md section 7: an
	 * empty block ships, a plausible-looking placeholder does not. Until U10
	 * supplies verified details this renders an empty string, which is the
	 * designed state rather than an oversight.
	 *
	 * @return string
	 */
	public static function trading_details(): string {
		$name    = trim( (string) get_option( self::OPTION_COMPANY_NAME, '' ) );
		$number  = trim( (string) get_option( self::OPTION_COMPANY_NUMBER, '' ) );
		$vat     = trim( (string) get_option( self::OPTION_VAT_NUMBER, '' ) );
		$address = trim( (string) get_option( self::OPTION_ADDRESS, '' ) );

		if ( '' === $name ) {
			// Nothing verified yet. Say nothing.
			return '';
		}

		$parts = array( $name );

		if ( '' !== $address ) {
			$parts[] = $address;
		}

		if ( '' !== $number ) {
			$parts[] = sprintf(
				/* translators: %s: company registration number */
				__( 'Registered in England and Wales, no. %s', 'colourpix-core' ),
				$number
			);
		}

		if ( '' !== $vat ) {
			$parts[] = sprintf(
				/* translators: %s: VAT registration number */
				__( 'VAT no. %s', 'colourpix-core' ),
				$vat
			);
		}

		return sprintf(
			'<p class="cpx-trading-details">%s</p>',
			esc_html( implode( ' · ', $parts ) )
		);
	}

	/**
	 * Packaging formats, on an industry page.
	 *
	 * Uses a curated per-industry list where one has been set. Otherwise it
	 * lists the formats we actually make, under a heading that claims no more
	 * than that — rather than inventing a "recommended for this industry"
	 * relationship the catalogue does not hold.
	 *
	 * @return string
	 */
	public static function industry_formats(): string {
		$industry_id = get_the_ID();

		if ( ! $industry_id || Product_Schema::POST_TYPE_INDUSTRY !== get_post_type( $industry_id ) ) {
			return '';
		}

		$curated = get_post_meta( $industry_id, self::META_INDUSTRY_FORMATS, true );
		$curated = is_array( $curated ) ? array_filter( array_map( 'strval', $curated ) ) : array();

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'slug'       => array() !== $curated ? $curated : null,
			)
		);

		if ( ! is_array( $terms ) || array() === $terms ) {
			return '';
		}

		$heading = array() !== $curated
			? __( 'Recommended for this application', 'colourpix-core' )
			: __( 'Packaging formats we make', 'colourpix-core' );

		$industry_slug = (string) get_post_field( 'post_name', $industry_id );

		$html = sprintf( '<h2 class="wp-block-heading">%s</h2><ul class="cpx-format-list">', esc_html( $heading ) );

		foreach ( $terms as $term ) {
			if ( ! $term instanceof \WP_Term ) {
				continue;
			}

			/*
			 * Carry the industry through, so the configurator and quote form
			 * arrive pre-selected — the pattern the React project already
			 * used, extended to the whole purchase path.
			 */
			$url = add_query_arg( 'industry', $industry_slug, (string) get_term_link( $term ) );

			$html .= sprintf(
				'<li><a href="%1$s">%2$s</a></li>',
				esc_url( $url ),
				esc_html( $term->name )
			);
		}

		return $html . '</ul>';
	}

	/**
	 * Sibling industries in the same sector.
	 *
	 * @param mixed $atts Shortcode attributes.
	 * @return string
	 */
	public static function related_industries( $atts ): string {
		$atts = shortcode_atts(
			array( 'count' => 3 ),
			is_array( $atts ) ? $atts : array(),
			'colourpix_related_industries'
		);

		$industry_id = get_the_ID();

		if ( ! $industry_id || Product_Schema::POST_TYPE_INDUSTRY !== get_post_type( $industry_id ) ) {
			return '';
		}

		$groups = wp_get_object_terms( $industry_id, Product_Schema::TAXONOMY_GROUP, array( 'fields' => 'ids' ) );

		if ( is_wp_error( $groups ) || array() === $groups ) {
			return '';
		}

		$siblings = get_posts(
			array(
				'post_type'      => Product_Schema::POST_TYPE_INDUSTRY,
				'post_status'    => 'publish',
				'posts_per_page' => max( 1, (int) $atts['count'] ),
				'post__not_in'   => array( $industry_id ),
				'orderby'        => 'rand',
				'no_found_rows'  => true,
				'tax_query'      => array(
					array(
						'taxonomy' => Product_Schema::TAXONOMY_GROUP,
						'field'    => 'term_id',
						'terms'    => $groups,
					),
				),
			)
		);

		if ( array() === $siblings ) {
			return '';
		}

		$html = sprintf(
			'<h2 class="wp-block-heading">%s</h2><ul class="cpx-related-list">',
			esc_html__( 'Related applications', 'colourpix-core' )
		);

		foreach ( $siblings as $sibling ) {
			if ( ! $sibling instanceof \WP_Post ) {
				continue;
			}

			$html .= sprintf(
				'<li><a href="%1$s">%2$s</a></li>',
				esc_url( (string) get_permalink( $sibling ) ),
				esc_html( get_the_title( $sibling ) )
			);
		}

		return $html . '</ul>';
	}

	/**
	 * Formats a guide applies to.
	 *
	 * Rendered only where an editor has said which formats the guide covers.
	 * Guessing from the page content would put a guide about rigid-box foil
	 * stamping at the bottom of a pouch, which is worse than no links.
	 *
	 * @return string
	 */
	public static function guide_applies_to(): string {
		$page_id = get_the_ID();

		if ( ! $page_id ) {
			return '';
		}

		$slugs = get_post_meta( $page_id, self::META_GUIDE_FORMATS, true );
		$slugs = is_array( $slugs ) ? array_filter( array_map( 'strval', $slugs ) ) : array();

		if ( array() === $slugs ) {
			return '';
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'slug'       => $slugs,
			)
		);

		if ( ! is_array( $terms ) || array() === $terms ) {
			return '';
		}

		$html = sprintf(
			'<h2 class="wp-block-heading">%s</h2><ul class="cpx-format-list">',
			esc_html__( 'This applies to', 'colourpix-core' )
		);

		foreach ( $terms as $term ) {
			if ( ! $term instanceof \WP_Term ) {
				continue;
			}

			$html .= sprintf(
				'<li><a href="%1$s">%2$s</a></li>',
				esc_url( (string) get_term_link( $term ) ),
				esc_html( $term->name )
			);
		}

		return $html . '</ul>';
	}
}
