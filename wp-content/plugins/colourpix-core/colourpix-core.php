<?php
/**
 * Plugin Name:       Colourpix Core
 * Description:       Packaging configuration, pricing, artwork, quotes and market rules for Colourpix International. All business logic lives here, never in the theme.
 * Version:           0.1.0
 * Requires at least: 6.6
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            Colourpix
 * License:           GPL-2.0-or-later
 * Text Domain:       colourpix-core
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const VERSION     = '0.1.0';
const MIN_PHP     = '8.1';
const PLUGIN_FILE = __FILE__;

define( __NAMESPACE__ . '\PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( __NAMESPACE__ . '\PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Autoloader.
 *
 * Maps Colourpix\Core\Sub\Namespace\Class_Name to
 * includes/sub/namespace/class-class-name.php, following WordPress file
 * naming. Enums and interfaces use the same convention.
 *
 * @param string $class_name Fully qualified class name.
 */
function autoload( string $class_name ): void {
	$prefix = __NAMESPACE__ . '\\';

	if ( ! str_starts_with( $class_name, $prefix ) ) {
		return;
	}

	$relative = substr( $class_name, strlen( $prefix ) );
	$parts    = explode( '\\', $relative );
	$short    = array_pop( $parts );

	$directory = '';

	foreach ( $parts as $part ) {
		$directory .= strtolower( str_replace( '_', '-', $part ) ) . '/';
	}

	$slug = strtolower( str_replace( '_', '-', $short ) );
	$base = PLUGIN_DIR . 'includes/' . $directory;

	// WordPress file naming distinguishes classes, interfaces and traits.
	foreach ( array( 'class-', 'interface-', 'trait-' ) as $prefix ) {
		$path = $base . $prefix . $slug . '.php';

		if ( is_readable( $path ) ) {
			require_once $path;
			return;
		}
	}
}
spl_autoload_register( __NAMESPACE__ . '\autoload' );

/**
 * Declare where this plugin stands on WooCommerce's optional features.
 *
 * Registered at file scope rather than on plugins_loaded, because
 * `before_woocommerce_init` fires earlier than that.
 *
 * HPOS: compatible. All order-level data goes through the order CRUD, which
 * works under both storage engines.
 *
 * Cart and checkout blocks: NOT compatible, deliberately. The checkout gates
 * in Orders\Checkout hang off the classic hooks — woocommerce_checkout_process
 * for validation and woocommerce_review_order_before_submit for the artwork
 * approval field — and neither fires in the block-based checkout. Declaring
 * false makes WooCommerce serve the shortcode cart and checkout, so the gates
 * actually run.
 *
 * Saying "compatible" here would be the expensive lie: the blocks checkout
 * would render, the artwork gate would silently never fire, and orders would
 * be taken for products that cannot be produced. Block checkout support means
 * porting those gates to the Store API and is its own piece of work.
 */
add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			return;
		}

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			PLUGIN_FILE,
			true
		);

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'cart_checkout_blocks',
			PLUGIN_FILE,
			false
		);
	}
);

/**
 * Refuse to run on an unsupported PHP version rather than fataling later.
 */
function meets_requirements(): bool {
	return version_compare( PHP_VERSION, MIN_PHP, '>=' );
}

/**
 * Boot.
 *
 * Nothing here registers public-facing claims. Anything gated on an
 * unresolved business dependency is checked through Dependencies before it
 * renders — see Phase 1 section 9.
 */
function bootstrap(): void {
	if ( ! meets_requirements() ) {
		add_action(
			'admin_notices',
			static function (): void {
				printf(
					'<div class="notice notice-error"><p>%s</p></div>',
					esc_html(
						sprintf(
							/* translators: 1: required PHP version, 2: current PHP version */
							__( 'Colourpix Core requires PHP %1$s or later. This server runs %2$s.', 'colourpix-core' ),
							MIN_PHP,
							PHP_VERSION
						)
					)
				);
			}
		);
		return;
	}

	/*
	 * Content types register on `init`, not here.
	 *
	 * Their labels call __(), and requesting a translation before `init`
	 * makes WordPress 6.7+ emit _load_textdomain_just_in_time notices. It is
	 * also simply where post types, taxonomies and statuses belong. Hook
	 * registration below can stay on plugins_loaded, because those callbacks
	 * do not translate anything until they run.
	 */
	add_action( 'init', __NAMESPACE__ . '\register_content_types', 5 );

	Quotes\Quote_View::register();
	Quotes\Quote_Form::register();
	Orders\Market::register();
	Artwork\Upload_Page::register();
	Artwork\Delivery::register();
	Artwork\Staging::register();

	Account\Account::register();
	Content\Shortcodes::register();

	Email\Quote_Emails::register();
	Email\Artwork_Emails::register();
	Email\Reminders::register();

	/*
	 * Commerce wiring needs WooCommerce. Declaring it in the plugin header
	 * keeps WordPress from activating us without it, but a site can still
	 * deactivate WooCommerce underneath a running install, and a half-wired
	 * cart is worse than an unwired one.
	 */
	if ( class_exists( 'WooCommerce' ) ) {
		Products\Purchasability::register();
		Products\Configurator::register();
		Orders\Cart::register();
		Orders\Checkout::register();
		Orders\Order_Snapshot::register();
		Rest\Price_Controller::register();
	}

	/*
	 * Development fixtures. These supply invented tier B arithmetic so the
	 * configurator can be walked through before U3 exists, and they register
	 * only when someone has explicitly turned them on. Production installs
	 * never load them by default.
	 */
	Fixtures\Example_Rules::maybe_register();

	if ( is_admin() ) {
		Admin\Admin::register();
	}

	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		Cli\Commands::register();
		Cli\Migrate::register();
	}
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\bootstrap' );

/**
 * Post types, taxonomies and statuses.
 *
 * Priority 5, so they exist before anything else hooked to `init` — rewrite
 * endpoints and the reminder schedule among them — goes looking for them.
 */
function register_content_types(): void {
	Products\Product_Schema::register();
	Quotes\Quote_Status::register_post_status();
	Quotes\Quote::register();

	// Idempotent, and here as well as on activation so a plugin update that
	// never reactivates does not leave the site with no sweeps running.
	Email\Reminders::schedule();
	Artwork\Staging::schedule();
}

/**
 * Market-aware title suffix, consumed by the theme.
 *
 * The React project hardcoded "UK" into every page title (audit F10). A store
 * serving two markets resolves it at render time instead.
 */
function current_market_suffix(): string {
	if ( ! class_exists( Orders\Market::class ) ) {
		return '';
	}

	return Orders\Market::current()->title_suffix();
}

/**
 * Activation.
 *
 * Flushes rewrites so /packaging/ and /industries/ resolve immediately.
 */
function activate(): void {
	// Activation runs outside the normal request lifecycle, so the content
	// types have to be registered here too before rewrites can be flushed.
	register_content_types();
	Artwork\Upload_Page::add_rewrite();
	Quotes\Quote_View::add_rewrite();
	Account\Account::add_endpoints();

	// Create the protected artwork directory and its guards up front, rather
	// than discovering on the first upload that it cannot be written.
	Artwork\Storage::ensure();
	Email\Reminders::schedule();

	flush_rewrite_rules();
}
register_activation_hook( __FILE__, __NAMESPACE__ . '\activate' );

/**
 * Deactivation.
 */
function deactivate(): void {
	// Leave no orphaned cron entries behind firing into a deactivated plugin.
	Email\Reminders::unschedule();
	Artwork\Staging::unschedule();

	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, __NAMESPACE__ . '\deactivate' );
