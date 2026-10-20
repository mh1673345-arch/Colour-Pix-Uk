<?php
/**
 * Colourpix theme bootstrap.
 *
 * Presentation only. Packaging configuration, pricing, artwork and quote
 * behaviour belong to the colourpix-core plugin — see Phase 1 section 3.1 and
 * docs/phase-2/05-handoff-spec.md section 4.
 *
 * @package Colourpix
 */

declare( strict_types = 1 );

namespace Colourpix\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const VERSION = '0.1.0';

/**
 * Theme supports.
 */
function setup(): void {
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );

	// WooCommerce. The theme renders the storefront; it does not price it.
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	add_editor_style( 'assets/css/design-system.css' );

	load_theme_textdomain( 'colourpix', get_template_directory() . '/languages' );
}
add_action( 'after_setup_theme', __NAMESPACE__ . '\setup' );

/**
 * Front-end styles.
 *
 * style.css carries the header and reset; design-system.css carries components.
 * Both are versioned by file modification time so caches break on deploy.
 */
function enqueue_assets(): void {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();

	wp_enqueue_style(
		'colourpix-base',
		$uri . '/style.css',
		array(),
		(string) filemtime( $dir . '/style.css' )
	);

	wp_enqueue_style(
		'colourpix-design-system',
		$uri . '/assets/css/design-system.css',
		array( 'colourpix-base' ),
		(string) filemtime( $dir . '/assets/css/design-system.css' )
	);
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_assets' );

/**
 * Pattern categories.
 */
function register_pattern_categories(): void {
	register_block_pattern_category(
		'colourpix',
		array( 'label' => __( 'Colourpix', 'colourpix' ) )
	);
}
add_action( 'init', __NAMESPACE__ . '\register_pattern_categories' );

/**
 * Remote pattern directory is noise for a bespoke storefront.
 */
add_filter( 'should_load_remote_block_patterns', '__return_false' );

/**
 * Skip link.
 *
 * WordPress injects its own skip link for block themes, but only when it can
 * find a suitable target. The theme marks its own so the behaviour is explicit
 * and testable rather than inferred.
 */
function skip_link(): void {
	printf(
		'<a class="skip-link screen-reader-text" href="#wp--skip-link--target">%s</a>',
		esc_html__( 'Skip to main content', 'colourpix' )
	);
}
add_action( 'wp_body_open', __NAMESPACE__ . '\skip_link', 1 );

/**
 * Per-route document titles.
 *
 * The React project hardcoded "UK" into every page title (audit finding F10),
 * which a store serving two markets cannot do. Market-dependent copy is
 * resolved by colourpix-core; the theme only asks for it. When the plugin is
 * inactive the site title is left untouched.
 *
 * @param array<string,string> $parts Title parts.
 * @return array<string,string>
 */
function market_aware_title( array $parts ): array {
	if ( ! function_exists( '\Colourpix\Core\current_market_suffix' ) ) {
		return $parts;
	}

	$suffix = \Colourpix\Core\current_market_suffix();

	if ( '' !== $suffix ) {
		$parts['site'] = $suffix;
	}

	return $parts;
}
add_filter( 'document_title_parts', __NAMESPACE__ . '\market_aware_title' );
