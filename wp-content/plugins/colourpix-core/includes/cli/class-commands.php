<?php
/**
 * WP-CLI commands.
 *
 * Development tooling. The seed command exists because nothing in the
 * configurator can be exercised until a product carries stock sizes, option
 * allowlists, quantity tiers and a minimum — and no such product exists until
 * U2 supplies one.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Cli;

use Colourpix\Core\Artwork\Storage;
use Colourpix\Core\Dependencies;
use Colourpix\Core\Email\Mailer;
use Colourpix\Core\Email\Reminders;
use Colourpix\Core\Fixtures\Example_Rules;
use Colourpix\Core\Products\Product_Schema;
use Colourpix\Core\Products\Tier;
use WP_CLI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `wp colourpix ...`
 */
final class Commands {

	/** Marks everything this command creates, so --remove can find it again. */
	private const FIXTURE_FLAG = '_cpx_is_fixture';

	/**
	 * Register the commands.
	 */
	public static function register(): void {
		WP_CLI::add_command( 'colourpix seed', array( self::class, 'seed' ) );
		WP_CLI::add_command( 'colourpix dependency', array( self::class, 'dependency' ) );
		WP_CLI::add_command( 'colourpix status', array( self::class, 'status' ) );
	}

	/**
	 * Create test products so the configurator can be exercised end to end.
	 *
	 * Creates one product per pricing tier, all clearly named as fixtures.
	 * Every specification and price in them is INVENTED — they exist to make
	 * the interaction walkable, not to describe anything Colourpix sells.
	 *
	 * ## OPTIONS
	 *
	 * [--remove]
	 * : Delete the fixture products and disable the fixture pricing rules.
	 *
	 * [--force]
	 * : Required on a production environment. Think twice.
	 *
	 * ## EXAMPLES
	 *
	 *     wp colourpix seed
	 *     wp colourpix seed --remove
	 *
	 * @param array<int,string>    $args       Positional args.
	 * @param array<string,string> $assoc_args Flags.
	 */
	public static function seed( array $args, array $assoc_args ): void {
		unset( $args );

		self::guard_environment( $assoc_args );

		if ( ! class_exists( 'WooCommerce' ) ) {
			WP_CLI::error( 'WooCommerce is not active, so there is nothing to attach products to.' );
		}

		if ( isset( $assoc_args['remove'] ) ) {
			self::remove_fixtures();
			return;
		}

		$category_ids = self::ensure_categories();

		$created = array(
			self::upsert_tier_a( $category_ids['folding-cartons'] ),
			self::upsert_tier_b( $category_ids['folding-cartons'] ),
			self::upsert_tier_c( $category_ids['rigid-boxes'] ),
		);

		update_option( Example_Rules::OPTION, true );

		WP_CLI::success( sprintf( 'Seeded %d fixture products.', count( $created ) ) );

		foreach ( $created as $product_id ) {
			WP_CLI::log( sprintf( '  %s  %s', Tier::for_product( $product_id )->admin_label(), get_permalink( $product_id ) ) );
		}

		WP_CLI::log( '' );
		WP_CLI::log( 'Fixture tier B pricing rules are now ENABLED. The arithmetic is invented.' );

		if ( ! Dependencies::is_resolved( 'U3' ) ) {
			WP_CLI::warning( 'U3 is unresolved, so every price still returns not_priceable — which is the gate working.' );
			WP_CLI::log( 'To exercise pricing on this install only:' );
			WP_CLI::log( '    wp colourpix dependency resolve U3' );
			WP_CLI::log( 'Never do that on production. It is what stops unverified prices being published.' );
		}
	}

	/**
	 * Mark a business dependency resolved or unresolved.
	 *
	 * Resolving a dependency allows the interface to publish claims that rest
	 * on it. On a development install that is how you make the configurator
	 * return prices. On production it is a commercial decision, not a
	 * developer one.
	 *
	 * ## OPTIONS
	 *
	 * <action>
	 * : resolve, unresolve, or list.
	 *
	 * [<ref>]
	 * : Dependency reference, e.g. U3. Required for resolve and unresolve.
	 *
	 * [--force]
	 * : Required on a production environment.
	 *
	 * ## EXAMPLES
	 *
	 *     wp colourpix dependency list
	 *     wp colourpix dependency resolve U3
	 *     wp colourpix dependency unresolve U3
	 *
	 * @param array<int,string>    $args       Positional args.
	 * @param array<string,string> $assoc_args Flags.
	 */
	public static function dependency( array $args, array $assoc_args ): void {
		$action = $args[0] ?? 'list';

		if ( 'list' === $action ) {
			$rows = array();

			foreach ( Dependencies::all() as $ref => $blocks ) {
				$rows[] = array(
					'ref'    => $ref,
					'status' => Dependencies::is_resolved( $ref ) ? 'resolved' : 'open',
					'blocks' => $blocks,
				);
			}

			WP_CLI\Utils\format_items( 'table', $rows, array( 'ref', 'status', 'blocks' ) );
			return;
		}

		$ref = $args[1] ?? '';

		if ( '' === $ref || ! array_key_exists( $ref, Dependencies::all() ) ) {
			WP_CLI::error( 'Give a known dependency reference, e.g. U3. Run `wp colourpix dependency list`.' );
		}

		if ( 'resolve' === $action ) {
			self::guard_environment( $assoc_args );
			Dependencies::set_resolved( $ref, true );
			WP_CLI::success( sprintf( '%s marked resolved. Claims resting on it will now publish.', $ref ) );
			return;
		}

		if ( 'unresolve' === $action ) {
			Dependencies::set_resolved( $ref, false );
			WP_CLI::success( sprintf( '%s marked open again.', $ref ) );
			return;
		}

		WP_CLI::error( 'Unknown action. Use resolve, unresolve or list.' );
	}

	/**
	 * Show what is configured and what is still blocked.
	 *
	 * ## EXAMPLES
	 *
	 *     wp colourpix status
	 */
	public static function status(): void {
		$open = array();

		foreach ( array_keys( Dependencies::all() ) as $ref ) {
			if ( ! Dependencies::is_resolved( $ref ) ) {
				$open[] = $ref;
			}
		}

		WP_CLI::log( 'WooCommerce:    ' . ( class_exists( 'WooCommerce' ) ? 'active' : 'NOT ACTIVE' ) );
		WP_CLI::log( 'Fixture rules:  ' . ( get_option( Example_Rules::OPTION, false ) ? 'ENABLED (invented arithmetic)' : 'disabled' ) );
		WP_CLI::log( 'Open deps:      ' . ( array() === $open ? 'none' : implode( ', ', $open ) ) );

		$recipient = Mailer::internal_recipient();
		$explicit  = (string) get_option( Mailer::OPTION_INTERNAL, '' );

		WP_CLI::log(
			'Notifications: ' . $recipient
			. ( '' === $explicit ? ' (falling back to admin_email — set ' . Mailer::OPTION_INTERNAL . ')' : '' )
		);

		$next = wp_next_scheduled( Reminders::HOOK );

		WP_CLI::log(
			'Reminders:      ' . ( false === $next
				? 'NOT SCHEDULED — reactivate the plugin'
				: 'next run ' . gmdate( 'Y-m-d H:i', (int) $next ) . ' UTC' )
		);

		self::report_artwork_storage();

		if ( in_array( 'U3', $open, true ) ) {
			WP_CLI::log( '' );
			WP_CLI::log( 'U3 is open, so every configurator request returns not_priceable.' );
		}
	}

	/**
	 * Report which defence is actually protecting stored artwork.
	 *
	 * Worth stating plainly, because the answer differs by host and the weak
	 * case is silent: on nginx a .htaccess guard does nothing at all.
	 */
	private static function report_artwork_storage(): void {
		$base    = Storage::base_dir();
		$outside = Storage::is_outside_web_root();
		$exists  = is_dir( $base );

		WP_CLI::log( '' );
		WP_CLI::log( 'Artwork storage: ' . $base );
		WP_CLI::log( '  directory:    ' . ( $exists ? 'present' : 'NOT CREATED YET' ) );
		WP_CLI::log( '  writable:     ' . ( $exists && is_writable( $base ) ? 'yes' : 'NO' ) );

		if ( $outside ) {
			WP_CLI::log( '  protection:   outside the web root (COLOURPIX_ARTWORK_DIR) — strongest' );
			return;
		}

		WP_CLI::log( '  protection:   inside uploads, relying on directory guards' );

		if ( $exists && ! file_exists( $base . '/.htaccess' ) ) {
			WP_CLI::warning( '  .htaccess guard is missing. Run `wp colourpix seed` or reactivate the plugin.' );
		}

		WP_CLI::warning( '  On nginx, .htaccess does nothing. Add a deny rule, or set COLOURPIX_ARTWORK_DIR:' );
		WP_CLI::log( '      location ^~ /wp-content/uploads/' . Storage::DIRECTORY . '/ { deny all; }' );
	}

	/**
	 * Refuse to scribble fixtures over a production site by accident.
	 *
	 * @param array<string,string> $assoc_args Flags.
	 */
	private static function guard_environment( array $assoc_args ): void {
		if ( isset( $assoc_args['force'] ) ) {
			return;
		}

		if ( function_exists( 'wp_get_environment_type' ) && 'production' === wp_get_environment_type() ) {
			WP_CLI::error( 'This is a production environment. Re-run with --force if you genuinely mean it.' );
		}
	}

	/**
	 * Product categories matching the IA.
	 *
	 * @return array<string,int>
	 */
	private static function ensure_categories(): array {
		$wanted = array(
			'folding-cartons' => 'Folding Cartons',
			'rigid-boxes'     => 'Rigid Boxes',
		);

		$ids = array();

		foreach ( $wanted as $slug => $name ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );

			if ( $term instanceof \WP_Term ) {
				$ids[ $slug ] = $term->term_id;
				continue;
			}

			$created = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );

			$ids[ $slug ] = is_wp_error( $created ) ? 0 : (int) $created['term_id'];
		}

		return $ids;
	}

	/**
	 * Create or update a fixture product.
	 *
	 * @param string            $slug        Product slug.
	 * @param string            $name        Product name.
	 * @param string            $description Short description.
	 * @param int               $category_id Product category term ID.
	 * @param array<string,mixed> $meta      Colourpix meta to attach.
	 */
	private static function upsert( string $slug, string $name, string $description, int $category_id, array $meta ): int {
		$existing = get_page_by_path( $slug, OBJECT, 'product' );
		$postarr  = array(
			'post_title'   => $name,
			'post_name'    => $slug,
			'post_excerpt' => $description,
			'post_status'  => 'publish',
			'post_type'    => 'product',
		);

		if ( $existing instanceof \WP_Post ) {
			$postarr['ID'] = $existing->ID;
			$product_id    = (int) wp_update_post( $postarr );
		} else {
			$product_id = (int) wp_insert_post( $postarr );
		}

		if ( $product_id <= 0 ) {
			WP_CLI::error( sprintf( 'Could not create the %s fixture.', $slug ) );
		}

		if ( $category_id > 0 ) {
			wp_set_object_terms( $product_id, array( $category_id ), 'product_cat' );
		}

		update_post_meta( $product_id, self::FIXTURE_FLAG, '1' );
		update_post_meta( $product_id, Product_Schema::META_SPEC_VERSION, 'fixture-1' );

		foreach ( $meta as $key => $value ) {
			update_post_meta( $product_id, $key, $value );
		}

		return $product_id;
	}

	/**
	 * Tier A — stock sizes and a published quantity ladder.
	 *
	 * @param int $category_id Category term ID.
	 */
	private static function upsert_tier_a( int $category_id ): int {
		return self::upsert(
			'cpx-fixture-tuck-carton',
			'[FIXTURE] Tuck-end carton',
			'Test fixture. Every dimension and price in this product is invented.',
			$category_id,
			array(
				Product_Schema::META_TIER             => Tier::Fixed->value,
				Product_Schema::META_ARTWORK_REQUIRED => true,
				// Forces the pre-order upload, so the checkout gate and
				// Workflow A are both walkable from the fixtures.
				Product_Schema::META_ARTWORK_TIMING   => Product_Schema::TIMING_BEFORE,
				Product_Schema::META_MOQ              => 500,
				Product_Schema::META_FINISHES         => array( 'matte', 'gloss', 'soft-touch' ),
				Product_Schema::META_STOCK_SIZES      => array(
					array(
						'slug'      => 'small',
						'label'     => 'Small',
						'width_mm'  => 60,
						'depth_mm'  => 40,
						'height_mm' => 110,
					),
					array(
						'slug'      => 'medium',
						'label'     => 'Medium',
						'width_mm'  => 90,
						'depth_mm'  => 60,
						'height_mm' => 140,
					),
					array(
						'slug'      => 'large',
						'label'     => 'Large',
						'width_mm'  => 120,
						'depth_mm'  => 80,
						'height_mm' => 180,
					),
				),
				Product_Schema::META_QUANTITY_TIERS   => array(
					self::tier_row( 500, 289.00 ),
					self::tier_row( 1000, 420.00 ),
					self::tier_row( 2500, 875.00 ),
					self::tier_row( 5000, 1450.00 ),
				),
			)
		);
	}

	/**
	 * One invented tier row, with an itemised basis so the panel has
	 * something to render.
	 *
	 * @param int   $quantity Units.
	 * @param float $total    Invented total.
	 * @return array<string,mixed>
	 */
	private static function tier_row( int $quantity, float $total ): array {
		/*
		 * Setup is fixed, and the remainder is split proportionally. Deriving
		 * every line from the total independently let the last one go
		 * negative at low volumes — the 500 tier produced a die-cutting
		 * charge of minus eleven pounds, which renders as a broken basis.
		 * A real rule set builds the total up from its lines; this fixture
		 * has to work backwards, so it splits what is left.
		 */
		$setup     = 95.00;
		$remainder = max( 0.0, $total - $setup );

		$materials = round( $remainder * 0.50, 2 );
		$printing  = round( $remainder * 0.38, 2 );
		$die       = round( $remainder - $materials - $printing, 2 );

		return array(
			'quantity'   => $quantity,
			'unit_price' => round( $total / $quantity, 4 ),
			'total'      => $total,
			'basis'      => array(
				array(
					'label'  => 'Setup & plates',
					'amount' => $setup,
				),
				array(
					'label'  => 'Board & materials',
					'amount' => $materials,
				),
				array(
					'label'  => 'Printing & finishing',
					'amount' => $printing,
				),
				array(
					'label'  => 'Die-cutting & gluing',
					'amount' => $die,
				),
			),
		);
	}

	/**
	 * Tier B — dimension limits and option allowlists.
	 *
	 * The 400mm kraft limit is here on purpose: it is the constraint the
	 * prototype demonstrates, so the unsupported path can be walked.
	 *
	 * @param int $category_id Category term ID.
	 */
	private static function upsert_tier_b( int $category_id ): int {
		return self::upsert(
			'cpx-fixture-custom-carton',
			'[FIXTURE] Custom-size carton',
			'Test fixture. Set width above 400mm to see the unsupported path.',
			$category_id,
			array(
				Product_Schema::META_TIER             => Tier::Calculated->value,
				Product_Schema::META_ARTWORK_REQUIRED => true,
				// Customer's choice, so the other branch is walkable too.
				Product_Schema::META_ARTWORK_TIMING   => Product_Schema::TIMING_EITHER,
				Product_Schema::META_MOQ              => 1000,
				Product_Schema::META_MATERIALS        => array( 'sbs350', 'kraft400' ),
				Product_Schema::META_PRINT_METHODS    => array( 'one-colour', 'cmyk', 'cmyk-spot' ),
				Product_Schema::META_FINISHES         => array( 'matte', 'gloss' ),
				Product_Schema::META_QUANTITY_TIERS   => array(
					array( 'quantity' => 1000 ),
					array( 'quantity' => 2500 ),
					array( 'quantity' => 5000 ),
					array( 'quantity' => 10000 ),
				),
				Product_Schema::META_DIMENSION_LIMITS => array(
					'width'  => array(
						'min_mm' => 30,
						'max_mm' => 400,
					),
					'depth'  => array(
						'min_mm' => 20,
						'max_mm' => 400,
					),
					'height' => array(
						'min_mm' => 20,
						'max_mm' => 600,
					),
				),
			)
		);
	}

	/**
	 * Tier C — quote only, so the non-purchasable path can be checked.
	 *
	 * @param int $category_id Category term ID.
	 */
	private static function upsert_tier_c( int $category_id ): int {
		return self::upsert(
			'cpx-fixture-rigid-box',
			'[FIXTURE] Rigid box',
			'Test fixture. Quote-only: this must never reach the basket.',
			$category_id,
			array(
				Product_Schema::META_TIER             => Tier::Quote->value,
				Product_Schema::META_ARTWORK_REQUIRED => true,
			)
		);
	}

	/**
	 * Delete everything the seed created.
	 */
	private static function remove_fixtures(): void {
		$ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => self::FIXTURE_FLAG,
				'meta_value'     => '1',
			)
		);

		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}

		delete_option( Example_Rules::OPTION );

		WP_CLI::success( sprintf( 'Removed %d fixture products and disabled the fixture pricing rules.', count( $ids ) ) );
	}
}
