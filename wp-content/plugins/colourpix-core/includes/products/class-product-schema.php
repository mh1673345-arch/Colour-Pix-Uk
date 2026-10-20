<?php
/**
 * Product and industry data model.
 *
 * Implements the fields Phase 1 section 4.1 requires. The existing React
 * project supplied 4 of the 14 and none of the commercial ones (audit
 * finding, docs/phase-2/00-repo-audit-findings.md section A), so every
 * attribute below is originated here rather than migrated.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Products;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the industry post type, its grouping taxonomy and product meta.
 */
final class Product_Schema {

	public const POST_TYPE_INDUSTRY = 'cpx_industry';
	public const TAXONOMY_GROUP     = 'cpx_industry_group';

	/* Product meta — Phase 1 section 4.1. */
	public const META_TIER             = '_cpx_tier';
	public const META_DIMENSION_LIMITS = '_cpx_dimension_limits';
	public const META_STOCK_SIZES      = '_cpx_stock_sizes';
	public const META_MATERIALS        = '_cpx_materials';
	public const META_PRINT_METHODS    = '_cpx_print_methods';
	public const META_FINISHES         = '_cpx_finishes';
	public const META_MOQ              = '_cpx_minimum_order_quantity';
	public const META_QUANTITY_TIERS   = '_cpx_quantity_tiers';
	public const META_ARTWORK_REQUIRED = '_cpx_artwork_required';
	public const META_ARTWORK_TIMING   = '_cpx_artwork_timing';
	public const META_LEAD_TIME_RULE   = '_cpx_lead_time_rule';
	public const META_CARTON_DATA      = '_cpx_carton_data';
	public const META_SHIPPING_LIMITS  = '_cpx_shipping_limits';
	public const META_SPEC_VERSION     = '_cpx_spec_version';

	/**
	 * Industry groups, seeded from the existing dataset.
	 *
	 * These four terms and the 22 industry slugs are the one genuine content
	 * asset in the old project and transfer as-is.
	 *
	 * @return array<string,string>
	 */
	public static function industry_groups(): array {
		return array(
			'food-beverage'        => __( 'Food & Beverage', 'colourpix-core' ),
			'retail-beauty'        => __( 'Retail & Beauty', 'colourpix-core' ),
			'lifestyle-retail'     => __( 'Lifestyle & Retail', 'colourpix-core' ),
			'specialty-industrial' => __( 'Specialty & Industrial', 'colourpix-core' ),
		);
	}

	/**
	 * Register everything.
	 */
	public static function register(): void {
		self::register_industry_post_type();
		self::register_industry_group_taxonomy();
		self::register_product_meta();
	}

	/**
	 * Industries are editorial pages with their own template, gallery and
	 * feature blocks — a custom post type, not a product category. Modelling
	 * them as product categories would force WooCommerce archive behaviour
	 * onto content pages. See docs/phase-2/02-information-architecture.md
	 * section 2.
	 */
	private static function register_industry_post_type(): void {
		register_post_type(
			self::POST_TYPE_INDUSTRY,
			array(
				'label'           => __( 'Industries', 'colourpix-core' ),
				'labels'          => array(
					'name'          => __( 'Industries', 'colourpix-core' ),
					'singular_name' => __( 'Industry', 'colourpix-core' ),
					'add_new_item'  => __( 'Add industry', 'colourpix-core' ),
					'edit_item'     => __( 'Edit industry', 'colourpix-core' ),
				),
				'public'          => true,
				'show_in_rest'    => true,
				'has_archive'     => 'industries',
				'rewrite'         => array(
					'slug'       => 'industries',
					'with_front' => false,
				),
				'menu_icon'       => 'dashicons-portfolio',
				'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' ),
				'capability_type' => 'post',
			)
		);
	}

	/**
	 * The four sector groups, reused as the shop's secondary navigation axis.
	 */
	private static function register_industry_group_taxonomy(): void {
		register_taxonomy(
			self::TAXONOMY_GROUP,
			self::POST_TYPE_INDUSTRY,
			array(
				'label'             => __( 'Industry groups', 'colourpix-core' ),
				'public'            => true,
				'show_in_rest'      => true,
				'hierarchical'      => true,
				'show_admin_column' => true,
				'rewrite'           => array(
					'slug'       => 'industries/group',
					'with_front' => false,
				),
			)
		);
	}

	/**
	 * Product meta.
	 *
	 * Registered with explicit types and auth callbacks so REST access is
	 * deliberate. Nothing here carries a default value: an unconfigured
	 * product must look unconfigured, not look cheap.
	 */
	private static function register_product_meta(): void {
		$object_meta = array(
			self::META_DIMENSION_LIMITS => 'object',
			self::META_STOCK_SIZES      => 'array',
			self::META_QUANTITY_TIERS   => 'array',
			self::META_MATERIALS        => 'array',
			self::META_PRINT_METHODS    => 'array',
			self::META_FINISHES         => 'array',
			self::META_CARTON_DATA      => 'object',
			self::META_SHIPPING_LIMITS  => 'object',
			self::META_LEAD_TIME_RULE   => 'object',
		);

		foreach ( $object_meta as $key => $type ) {
			register_post_meta(
				'product',
				$key,
				array(
					'type'          => $type,
					'single'        => true,
					'show_in_rest'  => false,
					'auth_callback' => static fn(): bool => current_user_can( 'manage_woocommerce' ),
				)
			);
		}

		$scalar_meta = array(
			self::META_TIER             => 'string',
			self::META_ARTWORK_TIMING   => 'string',
			self::META_SPEC_VERSION     => 'string',
			self::META_MOQ              => 'integer',
			self::META_ARTWORK_REQUIRED => 'boolean',
		);

		foreach ( $scalar_meta as $key => $type ) {
			register_post_meta(
				'product',
				$key,
				array(
					'type'          => $type,
					'single'        => true,
					'show_in_rest'  => false,
					'auth_callback' => static fn(): bool => current_user_can( 'manage_woocommerce' ),
				)
			);
		}
	}

	/**
	 * Quantity tiers for a product, ascending.
	 *
	 * Returns an empty array until U3 supplies real tier tables. Callers must
	 * treat empty as "not priceable", never as "free" or "any quantity".
	 *
	 * @param int $product_id WooCommerce product ID.
	 * @return array<int,array{quantity:int,unit_price:float,total:float}>
	 */
	public static function quantity_tiers( int $product_id ): array {
		$tiers = get_post_meta( $product_id, self::META_QUANTITY_TIERS, true );

		if ( ! is_array( $tiers ) || array() === $tiers ) {
			return array();
		}

		usort(
			$tiers,
			static fn( array $a, array $b ): int => ( $a['quantity'] ?? 0 ) <=> ( $b['quantity'] ?? 0 )
		);

		return $tiers;
	}

	/* Artwork timing — docs/phase-2/03-ux-flows.md section 3. */
	public const TIMING_BEFORE = 'pre-order';
	public const TIMING_AFTER  = 'post-order';
	public const TIMING_EITHER = 'either';

	/**
	 * Does this product need artwork from the customer at all?
	 *
	 * @param int $product_id WooCommerce product ID.
	 */
	public static function artwork_required( int $product_id ): bool {
		return (bool) get_post_meta( $product_id, self::META_ARTWORK_REQUIRED, true );
	}

	/**
	 * When artwork must arrive.
	 *
	 * Defaults to `either`, which lets the customer choose — the behaviour
	 * the prototype's PDP shows. A product only forces pre-order upload when
	 * somebody has decided it should, because forcing it turns an abandoned
	 * upload into an abandoned sale.
	 *
	 * @param int $product_id WooCommerce product ID.
	 */
	public static function artwork_timing( int $product_id ): string {
		$stored = (string) get_post_meta( $product_id, self::META_ARTWORK_TIMING, true );

		return in_array( $stored, array( self::TIMING_BEFORE, self::TIMING_AFTER, self::TIMING_EITHER ), true )
			? $stored
			: self::TIMING_EITHER;
	}

	/**
	 * Must artwork be supplied before this line can be ordered?
	 *
	 * @param int $product_id WooCommerce product ID.
	 */
	public static function artwork_required_before_order( int $product_id ): bool {
		return self::artwork_required( $product_id )
			&& self::TIMING_BEFORE === self::artwork_timing( $product_id );
	}

	/**
	 * May the customer choose to upload before ordering?
	 *
	 * @param int $product_id WooCommerce product ID.
	 */
	public static function artwork_upload_offered( int $product_id ): bool {
		return self::artwork_required( $product_id )
			&& self::TIMING_AFTER !== self::artwork_timing( $product_id );
	}

	/**
	 * Predefined sizes for a tier A product.
	 *
	 * Each entry carries a slug, a label and canonical millimetre dimensions.
	 * Empty until U2 supplies them, and an empty list means the product has
	 * no orderable size — the configurator renders as unconfigured rather
	 * than offering a size that was never specified.
	 *
	 * @param int $product_id WooCommerce product ID.
	 * @return array<int,array{slug:string,label:string,width_mm:float,depth_mm:float,height_mm:float}>
	 */
	public static function stock_sizes( int $product_id ): array {
		$sizes = get_post_meta( $product_id, self::META_STOCK_SIZES, true );

		if ( ! is_array( $sizes ) ) {
			return array();
		}

		$clean = array();

		foreach ( $sizes as $size ) {
			if ( ! is_array( $size ) || empty( $size['slug'] ) ) {
				continue;
			}

			$clean[] = array(
				'slug'      => (string) $size['slug'],
				'label'     => (string) ( $size['label'] ?? $size['slug'] ),
				'width_mm'  => (float) ( $size['width_mm'] ?? 0 ),
				'depth_mm'  => (float) ( $size['depth_mm'] ?? 0 ),
				'height_mm' => (float) ( $size['height_mm'] ?? 0 ),
			);
		}

		return $clean;
	}

	/**
	 * Minimum order quantity, or null when unset.
	 *
	 * @param int $product_id WooCommerce product ID.
	 */
	public static function minimum_order_quantity( int $product_id ): ?int {
		$moq = get_post_meta( $product_id, self::META_MOQ, true );

		return is_numeric( $moq ) && (int) $moq > 0 ? (int) $moq : null;
	}
}
