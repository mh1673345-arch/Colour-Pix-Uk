<?php
/**
 * Configurator pricing endpoint.
 *
 * POST /wp-json/colourpix/v1/price
 *
 * This is the only thing that issues price tokens, and therefore the only
 * route by which anything reaches the cart. The contract is the tier B screen
 * in docs/phase-2/prototype.html: send a configuration, get back either a
 * price with an itemised basis, or a named constraint and no price at all.
 *
 * The endpoint never returns a number it is unsure about. Phase 1 section 4.4
 * forbids implying an unsupported combination can be ordered, so the
 * unsupported and not-priceable responses carry a constraint and a null
 * total rather than a best guess.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Rest;

use Colourpix\Core\Orders\Market;
use Colourpix\Core\Pricing\Configuration;
use Colourpix\Core\Pricing\Price_Token;
use Colourpix\Core\Pricing\Pricing_Service;
use Colourpix\Core\Products\Option_Validator;
use Colourpix\Core\Products\Product_Schema;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST controller for configuration pricing.
 */
final class Price_Controller {

	public const NAMESPACE_V1 = 'colourpix/v1';

	/** Requests permitted per client per minute. */
	private const RATE_LIMIT = 60;

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'register_routes' ) );
	}

	/**
	 * Routes.
	 */
	public static function register_routes(): void {
		register_rest_route(
			self::NAMESPACE_V1,
			'/price',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'handle' ),
				/*
				 * Public by necessity: a shopper must see a price before they
				 * have an account. Abuse is bounded by the rate limiter
				 * rather than by authentication, and nothing here mutates
				 * state or reveals anything the product page does not.
				 */
				'permission_callback' => '__return_true',
				'args'                => self::args(),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/options/(?P<product_id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'handle_options' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'product_id' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Argument schema.
	 *
	 * Types and ranges are enforced by WordPress before the callback runs.
	 * Slug membership is not checked here — that is Option_Validator's job,
	 * because it depends on the product.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	private static function args(): array {
		return array(
			'product_id' => array(
				'required'          => true,
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'width'      => array(
				'required' => true,
				'type'     => 'number',
				'minimum'  => 0,
			),
			'depth'      => array(
				'required' => true,
				'type'     => 'number',
				'minimum'  => 0,
			),
			'height'     => array(
				'required' => true,
				'type'     => 'number',
				'minimum'  => 0,
			),
			'unit'       => array(
				'required' => false,
				'type'     => 'string',
				'enum'     => array( 'mm', 'in' ),
				'default'  => 'mm',
			),
			'material'   => array(
				'required'          => false,
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_key',
			),
			'print'      => array(
				'required'          => false,
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_key',
			),
			'finishes'   => array(
				'required' => false,
				'type'     => 'array',
				'default'  => array(),
				'items'    => array( 'type' => 'string' ),
			),
			'quantity'   => array(
				'required'          => true,
				'type'              => 'integer',
				'minimum'           => 1,
				'sanitize_callback' => 'absint',
			),
			'market'     => array(
				'required' => false,
				'type'     => 'string',
				'enum'     => array( 'uk', 'us' ),
			),
		);
	}

	/**
	 * Price a configuration.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function handle( \WP_REST_Request $request ) {
		if ( ! Rate_Limit::allow( 'price', self::RATE_LIMIT ) ) {
			return new \WP_Error(
				'colourpix_rate_limited',
				__( 'Too many price checks. Wait a moment and try again.', 'colourpix-core' ),
				array( 'status' => 429 )
			);
		}

		$product_id = (int) $request->get_param( 'product_id' );
		$product    = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;

		if ( ! $product instanceof \WC_Product || 'publish' !== get_post_status( $product_id ) ) {
			return new \WP_Error(
				'colourpix_unknown_product',
				__( 'That product does not exist.', 'colourpix-core' ),
				array( 'status' => 404 )
			);
		}

		$market = self::resolve_market( $request );

		$finishes = $request->get_param( 'finishes' );
		$finishes = is_array( $finishes ) ? array_map( 'sanitize_key', $finishes ) : array();

		$configuration = Configuration::from_input(
			array(
				'product_id'   => $product_id,
				'spec_version' => (string) get_post_meta( $product_id, Product_Schema::META_SPEC_VERSION, true ),
				'width'        => (float) $request->get_param( 'width' ),
				'depth'        => (float) $request->get_param( 'depth' ),
				'height'       => (float) $request->get_param( 'height' ),
				'material'     => (string) $request->get_param( 'material' ),
				'print'        => (string) $request->get_param( 'print' ),
				'finishes'     => $finishes,
				'quantity'     => (int) $request->get_param( 'quantity' ),
			),
			(string) $request->get_param( 'unit' )
		);

		$result = Pricing_Service::price( $configuration, $market );

		$response = $result->to_response();

		// Display helpers, so the configurator does not format money itself.
		$response['display'] = self::display_fields( $result, $configuration, $market, (string) $request->get_param( 'unit' ) );

		/*
		 * Echo the canonical configuration back. The browser sends whatever
		 * unit the customer is working in; this is what the server actually
		 * priced, and it is what must be submitted with the token.
		 */
		$response['configuration'] = $configuration->to_array();

		return new \WP_REST_Response( $response, 200 );
	}

	/**
	 * The options a product offers.
	 *
	 * Lets the configurator build its controls from the catalogue rather than
	 * from hardcoded lists, so a product with no configured options renders
	 * as unconfigured instead of offering choices that do not exist.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function handle_options( \WP_REST_Request $request ) {
		$product_id = (int) $request->get_param( 'product_id' );

		if ( 'product' !== get_post_type( $product_id ) || 'publish' !== get_post_status( $product_id ) ) {
			return new \WP_Error(
				'colourpix_unknown_product',
				__( 'That product does not exist.', 'colourpix-core' ),
				array( 'status' => 404 )
			);
		}

		$limits = get_post_meta( $product_id, Product_Schema::META_DIMENSION_LIMITS, true );

		return new \WP_REST_Response(
			array(
				'product_id'     => $product_id,
				'spec_version'   => (string) get_post_meta( $product_id, Product_Schema::META_SPEC_VERSION, true ),
				'materials'      => Option_Validator::allowed( $product_id, Product_Schema::META_MATERIALS ),
				'print_methods'  => Option_Validator::allowed( $product_id, Product_Schema::META_PRINT_METHODS ),
				'finishes'       => Option_Validator::allowed( $product_id, Product_Schema::META_FINISHES ),
				'quantity_tiers' => Product_Schema::quantity_tiers( $product_id ),
				'minimum'        => Product_Schema::minimum_order_quantity( $product_id ),
				'limits_mm'      => is_array( $limits ) ? $limits : array(),
				'market'         => Market::current()->value,
			),
			200
		);
	}

	/**
	 * Formatted values for display.
	 *
	 * @param \Colourpix\Core\Pricing\Price_Result $result        Pricing outcome.
	 * @param Configuration                        $configuration Priced configuration.
	 * @param Market                               $market        Market priced in.
	 * @param string                               $unit          Unit the customer is working in.
	 * @return array<string,mixed>
	 */
	private static function display_fields( $result, Configuration $configuration, Market $market, string $unit ): array {
		$dimensions = $configuration->for_display( 'in' === $unit ? 'in' : 'mm' );

		$display = array(
			'currency'   => $market->currency(),
			'unit'       => $dimensions['unit'],
			'dimensions' => sprintf(
				'%1$s × %2$s × %3$s%4$s',
				$dimensions['width'],
				$dimensions['depth'],
				$dimensions['height'],
				$dimensions['unit']
			),
			'quantity'   => number_format_i18n( $configuration->quantity ),
			'total'      => null,
			'unit_price' => null,
			'expires_at' => null,
		);

		if ( ! $result->is_purchasable() || null === $result->total ) {
			return $display;
		}

		$args = array( 'currency' => $result->currency );

		$display['total'] = wp_strip_all_tags( wc_price( $result->total, $args ) );

		if ( $configuration->quantity > 0 ) {
			$display['unit_price'] = wp_strip_all_tags(
				wc_price( $result->total / $configuration->quantity, $args )
			);
		}

		$display['expires_at'] = Price_Token::expires_at( $result->token );

		return $display;
	}

	/**
	 * Market for this request.
	 *
	 * An explicit parameter wins, so a configurator can price both markets
	 * without touching the visitor's stored preference. Otherwise the stored
	 * choice applies.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	private static function resolve_market( \WP_REST_Request $request ): Market {
		$requested = $request->get_param( 'market' );

		if ( is_string( $requested ) && '' !== $requested ) {
			$market = Market::tryFrom( $requested );

			if ( null !== $market ) {
				return $market;
			}
		}

		return Market::current();
	}
}
