<?php
/**
 * Product configurator.
 *
 * Renders the option controls inside WooCommerce's add-to-cart form, so the
 * fields post with it and `Orders\Cart` finds them where it expects.
 *
 * The markup is built from the product's own meta. A product with no
 * configured options renders as unconfigured rather than offering choices
 * that were never specified — the same direction as everywhere else in this
 * plugin: absence of configuration never widens what is possible.
 *
 * Behaviour lives in assets/js/configurator.js. The add-to-cart button starts
 * disabled and only enables once the server has returned a validated price,
 * which is the whole contract in docs/phase-2/03-ux-flows.md section 2.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Products;

use Colourpix\Core\Artwork\Storage;
use Colourpix\Core\Dependencies;
use Colourpix\Core\Orders\Market;
use Colourpix\Core\Rest\Price_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders and powers the on-page configurator.
 */
final class Configurator {

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'woocommerce_before_add_to_cart_button', array( self::class, 'render' ), 20 );
		add_action( 'woocommerce_single_product_summary', array( self::class, 'render_quote_panel' ), 30 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	/**
	 * Script and bootstrap data.
	 */
	public static function enqueue(): void {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		$product_id = get_queried_object_id();

		if ( ! Tier::for_product( $product_id )->requires_price_token() ) {
			return;
		}

		$path = \Colourpix\Core\PLUGIN_DIR . 'assets/js/configurator.js';

		wp_enqueue_script(
			'colourpix-configurator',
			\Colourpix\Core\PLUGIN_URL . 'assets/js/configurator.js',
			array(),
			is_readable( $path ) ? (string) filemtime( $path ) : \Colourpix\Core\VERSION,
			true
		);

		wp_localize_script(
			'colourpix-configurator',
			'colourpixConfig',
			array(
				'endpoint' => rest_url( Price_Controller::NAMESPACE_V1 . '/price' ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'market'   => Market::current()->value,
				'unit'     => Market::current()->unit(),
				'strings'  => array(
					'validating'   => __( 'Validating this configuration…', 'colourpix-core' ),
					'serverSays'   => __( 'The server checks the combination and returns the price. Nothing is calculated in the browser.', 'colourpix-core' ),
					'needsPrice'   => __( 'Choose your options to see a price.', 'colourpix-core' ),
					'held'         => __( 'Price held for %s. Editing the configuration voids it and re-validates.', 'colourpix-core' ),
					'expired'      => __( 'That price has expired. Re-checking…', 'colourpix-core' ),
					'unreachable'  => __( 'We could not reach the pricing service. Nothing you entered has been lost — try again in a moment.', 'colourpix-core' ),
					'rateLimited'  => __( 'Too many price checks. Wait a moment and try again.', 'colourpix-core' ),
					'quoteCta'     => __( 'Request a quote for this specification', 'colourpix-core' ),
					'reviewNeeded' => __( 'This combination needs a production review', 'colourpix-core' ),
					'quoteCarries' => __( 'Your dimensions, material, coverage and quantity carry over to the quote form.', 'colourpix-core' ),
					'perUnit'      => __( '%1$s per unit · %2$s units', 'colourpix-core' ),
					'minutes'      => __( '%d minutes', 'colourpix-core' ),
				),
				'quoteUrl' => home_url( '/quote/' ),
			)
		);
	}

	/**
	 * Render the controls.
	 */
	public static function render(): void {
		global $product;

		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$product_id = $product->get_id();
		$tier       = Tier::for_product( $product_id );

		if ( ! $tier->requires_price_token() ) {
			return;
		}

		$market = Market::current();
		$unit   = $market->unit();

		printf(
			'<div class="cpx-configurator" data-product="%1$s" data-tier="%2$s" data-display-unit="%3$s">',
			esc_attr( (string) $product_id ),
			esc_attr( $tier->value ),
			esc_attr( $unit )
		);

		if ( Tier::Fixed === $tier ) {
			self::render_stock_sizes( $product_id, $unit );
		} else {
			self::render_dimensions( $product_id, $unit );
			self::render_option_group( $product_id, Product_Schema::META_MATERIALS, 'material', __( 'Material', 'colourpix-core' ) );
			self::render_option_group( $product_id, Product_Schema::META_PRINT_METHODS, 'print', __( 'Print coverage', 'colourpix-core' ) );
		}

		self::render_finishes( $product_id );
		self::render_quantity( $product_id );
		self::render_artwork( $product_id );

		/*
		 * Dimensions always post as canonical millimetres, whatever the
		 * customer is looking at. The display unit is a presentation choice
		 * held on the wrapper; it never reaches the server, so the unit a
		 * customer happens to be working in cannot change what gets made.
		 */
		echo '<input type="hidden" name="cpx_configuration[unit]" class="cpx-configurator__unit" value="mm">';

		// Populated by the server response. Empty means no valid price is held.
		echo '<input type="hidden" name="cpx_price_token" class="cpx-configurator__token" value="">';

		self::render_price_panel();

		echo '</div>';
	}

	/**
	 * Tier A — predefined sizes.
	 *
	 * @param int    $product_id Product.
	 * @param string $unit       Display unit.
	 */
	private static function render_stock_sizes( int $product_id, string $unit ): void {
		$sizes = Product_Schema::stock_sizes( $product_id );

		echo '<div class="cpx-cfg-step"><h3 class="cpx-label">' . esc_html__( 'Size', 'colourpix-core' ) . '</h3>';

		if ( array() === $sizes ) {
			self::render_unconfigured( __( 'Sizes for this product have not been published yet.', 'colourpix-core' ) );
			echo '</div>';
			return;
		}

		echo '<div class="cpx-opts" role="group" aria-label="' . esc_attr__( 'Size', 'colourpix-core' ) . '">';

		foreach ( $sizes as $index => $size ) {
			$dimensions = 'in' === $unit
				? sprintf( '%s × %s × %sin', round( $size['width_mm'] / 25.4, 1 ), round( $size['depth_mm'] / 25.4, 1 ), round( $size['height_mm'] / 25.4, 1 ) )
				: sprintf( '%s × %s × %smm', $size['width_mm'], $size['depth_mm'], $size['height_mm'] );

			printf(
				'<button type="button" class="cpx-opt cpx-configurator__size" aria-pressed="%1$s" data-width="%2$s" data-depth="%3$s" data-height="%4$s"><b>%5$s</b><small>%6$s</small></button>',
				0 === $index ? 'true' : 'false',
				esc_attr( (string) $size['width_mm'] ),
				esc_attr( (string) $size['depth_mm'] ),
				esc_attr( (string) $size['height_mm'] ),
				esc_html( $dimensions ),
				esc_html( $size['label'] )
			);
		}

		echo '</div>';

		// Stock sizes post as canonical millimetres; the unit field stays mm for tier A.
		echo '<input type="hidden" name="cpx_configuration[width]" class="cpx-configurator__width" value="">';
		echo '<input type="hidden" name="cpx_configuration[depth]" class="cpx-configurator__depth" value="">';
		echo '<input type="hidden" name="cpx_configuration[height]" class="cpx-configurator__height" value="">';
		echo '</div>';
	}

	/**
	 * Tier B — numeric dimensions with a unit toggle.
	 *
	 * @param int    $product_id Product.
	 * @param string $unit       Display unit.
	 */
	private static function render_dimensions( int $product_id, string $unit ): void {
		$limits = get_post_meta( $product_id, Product_Schema::META_DIMENSION_LIMITS, true );
		$limits = is_array( $limits ) ? $limits : array();

		echo '<div class="cpx-cfg-step"><h3 class="cpx-label">' . esc_html__( 'Dimensions', 'colourpix-core' ) . '</h3>';
		echo '<div class="cpx-dims">';

		$axes = array(
			'width'  => __( 'Width', 'colourpix-core' ),
			'depth'  => __( 'Depth', 'colourpix-core' ),
			'height' => __( 'Height', 'colourpix-core' ),
		);

		foreach ( $axes as $axis => $label ) {
			$min = isset( $limits[ $axis ]['min_mm'] ) ? (float) $limits[ $axis ]['min_mm'] : 0.0;
			$max = isset( $limits[ $axis ]['max_mm'] ) ? (float) $limits[ $axis ]['max_mm'] : 0.0;

			if ( 'in' === $unit ) {
				$min = $min > 0.0 ? round( $min / 25.4, 1 ) : 0.0;
				$max = $max > 0.0 ? round( $max / 25.4, 1 ) : 0.0;
			}

			$min_mm = isset( $limits[ $axis ]['min_mm'] ) ? (float) $limits[ $axis ]['min_mm'] : 0.0;
			$max_mm = isset( $limits[ $axis ]['max_mm'] ) ? (float) $limits[ $axis ]['max_mm'] : 0.0;

			/*
			 * The visible field is display only — it carries no name and is
			 * never posted. The canonical millimetre value lives in the
			 * hidden field beside it, so switching units re-renders the
			 * display from canonical rather than converting the displayed
			 * number. Converting the display would drift: 90mm shown as
			 * 3.5in and converted back becomes 89mm.
			 */
			printf(
				'<div class="cpx-field"><label for="cpx-%1$s">%2$s</label>'
				. '<input type="number" id="cpx-%1$s" class="cpx-configurator__display-%1$s" inputmode="decimal" step="any" data-min-mm="%3$s" data-max-mm="%4$s" %5$s %6$s>'
				. '<input type="hidden" name="cpx_configuration[%1$s]" class="cpx-configurator__%1$s" value=""></div>',
				esc_attr( $axis ),
				esc_html( $label ),
				esc_attr( (string) $min_mm ),
				esc_attr( (string) $max_mm ),
				$min > 0.0 ? 'min="' . esc_attr( (string) $min ) . '"' : '',
				$max > 0.0 ? 'max="' . esc_attr( (string) $max ) . '"' : ''
			);
		}

		printf(
			'<div class="cpx-unit-toggle"><div class="cpx-opts" role="group" aria-label="%1$s">'
			. '<button type="button" class="cpx-opt cpx-configurator__unit-btn" data-unit="mm" aria-pressed="%2$s">mm</button>'
			. '<button type="button" class="cpx-opt cpx-configurator__unit-btn" data-unit="in" aria-pressed="%3$s">in</button>'
			. '</div></div>',
			esc_attr__( 'Unit', 'colourpix-core' ),
			'mm' === $unit ? 'true' : 'false',
			'in' === $unit ? 'true' : 'false'
		);

		echo '</div>';
		echo '<p class="cpx-field__hint cpx-configurator__hint"></p>';
		echo '</div>';
	}

	/**
	 * A single-select option group backed by product meta.
	 *
	 * @param int    $product_id Product.
	 * @param string $meta_key   Option meta key.
	 * @param string $field      Configuration field name.
	 * @param string $label      Group label.
	 */
	private static function render_option_group( int $product_id, string $meta_key, string $field, string $label ): void {
		$options = Option_Validator::allowed( $product_id, $meta_key );

		echo '<div class="cpx-cfg-step"><h3 class="cpx-label">' . esc_html( $label ) . '</h3>';

		if ( array() === $options ) {
			self::render_unconfigured(
				sprintf(
					/* translators: %s: option group name, lowercased */
					__( 'Options for %s have not been published yet.', 'colourpix-core' ),
					strtolower( $label )
				)
			);
			echo '</div>';
			return;
		}

		printf( '<div class="cpx-opts" role="group" aria-label="%s">', esc_attr( $label ) );

		foreach ( $options as $index => $slug ) {
			printf(
				'<button type="button" class="cpx-opt cpx-configurator__option" data-field="%1$s" data-value="%2$s" aria-pressed="%3$s"><b>%4$s</b></button>',
				esc_attr( $field ),
				esc_attr( $slug ),
				0 === $index ? 'true' : 'false',
				esc_html( self::humanise( $slug ) )
			);
		}

		echo '</div>';

		printf(
			'<input type="hidden" name="cpx_configuration[%1$s]" class="cpx-configurator__%1$s" value="%2$s">',
			esc_attr( $field ),
			esc_attr( $options[0] )
		);

		echo '</div>';
	}

	/**
	 * Finishes — multi-select.
	 *
	 * @param int $product_id Product.
	 */
	private static function render_finishes( int $product_id ): void {
		$finishes = Option_Validator::allowed( $product_id, Product_Schema::META_FINISHES );

		if ( array() === $finishes ) {
			return;
		}

		echo '<div class="cpx-cfg-step"><h3 class="cpx-label">' . esc_html__( 'Finish', 'colourpix-core' ) . '</h3>';
		printf( '<div class="cpx-opts" role="group" aria-label="%s">', esc_attr__( 'Finish', 'colourpix-core' ) );

		foreach ( $finishes as $slug ) {
			printf(
				'<label class="cpx-opt cpx-configurator__finish"><input type="checkbox" name="cpx_configuration[finishes][]" value="%1$s"> <b>%2$s</b></label>',
				esc_attr( $slug ),
				esc_html( self::humanise( $slug ) )
			);
		}

		echo '</div></div>';
	}

	/**
	 * Quantity.
	 *
	 * A published tier ladder renders as discrete choices, which is what
	 * Phase 1 section 4.3 means by quantity tiers. Without one, a numeric
	 * input bounded by the minimum order quantity — never a free text field,
	 * which is what the React project had (audit finding F3).
	 *
	 * @param int $product_id Product.
	 */
	private static function render_quantity( int $product_id ): void {
		$tiers   = Product_Schema::quantity_tiers( $product_id );
		$minimum = Product_Schema::minimum_order_quantity( $product_id );

		echo '<div class="cpx-cfg-step"><h3 class="cpx-label">' . esc_html__( 'Quantity', 'colourpix-core' ) . '</h3>';

		if ( array() !== $tiers ) {
			printf( '<div class="cpx-tiers" role="group" aria-label="%s">', esc_attr__( 'Quantity', 'colourpix-core' ) );

			foreach ( $tiers as $index => $tier_row ) {
				$quantity = (int) ( $tier_row['quantity'] ?? 0 );

				printf(
					'<button type="button" class="cpx-tier cpx-configurator__tier" data-quantity="%1$s" aria-pressed="%2$s">'
					. '<span class="cpx-tier__q">%3$s</span><span class="cpx-tier__unit"></span><span class="cpx-tier__total"></span></button>',
					esc_attr( (string) $quantity ),
					0 === $index ? 'true' : 'false',
					esc_html( number_format_i18n( $quantity ) )
				);
			}

			echo '</div>';

			printf(
				'<input type="hidden" name="cpx_configuration[quantity]" class="cpx-configurator__quantity" value="%s">',
				esc_attr( (string) ( $tiers[0]['quantity'] ?? 0 ) )
			);
		} else {
			printf(
				'<div class="cpx-field"><label for="cpx-quantity">%1$s</label>'
				. '<input type="number" id="cpx-quantity" class="cpx-configurator__quantity" name="cpx_configuration[quantity]" inputmode="numeric" step="1" min="%2$s" value="%2$s">'
				. '<span class="cpx-field__hint">%3$s</span></div>',
				esc_html__( 'Units', 'colourpix-core' ),
				esc_attr( (string) ( $minimum ?? 1 ) ),
				esc_html(
					null !== $minimum
						? sprintf(
							/* translators: %s: minimum order quantity */
							__( 'Minimum order is %s units.', 'colourpix-core' ),
							number_format_i18n( $minimum )
						)
						: __( 'Quantity breaks have not been published yet.', 'colourpix-core' )
				)
			);
		}

		echo '</div>';
	}

	/**
	 * Artwork — Workflow A, the pre-order upload.
	 *
	 * WooCommerce's add-to-cart form already carries multipart/form-data, so
	 * the file travels with the add-to-cart POST. No separate upload step, no
	 * progress UI to get wrong, and nothing staged that the customer did not
	 * then try to buy.
	 *
	 * Where the product permits either timing, the customer chooses. Forcing
	 * upload before ordering turns an abandoned upload into an abandoned
	 * sale, so only a product explicitly set to pre-order demands it.
	 *
	 * @param int $product_id Product.
	 */
	private static function render_artwork( int $product_id ): void {
		if ( ! Product_Schema::artwork_required( $product_id ) ) {
			return;
		}

		$offered  = Product_Schema::artwork_upload_offered( $product_id );
		$required = Product_Schema::artwork_required_before_order( $product_id );
		$accepted = array_keys( Storage::accepted_types() );

		echo '<div class="cpx-cfg-step">';

		printf(
			'<h3 class="cpx-label">%s</h3>',
			esc_html__( 'Artwork', 'colourpix-core' )
		);

		if ( ! $offered ) {
			printf(
				'<div class="cpx-notice cpx-notice--neutral"><div>%s</div></div>',
				esc_html__( 'We will email you a link to send your print-ready file once your order is placed.', 'colourpix-core' )
			);
			echo '</div>';
			return;
		}

		if ( ! $required ) {
			// Both routes are open; let the customer pick.
			echo '<div class="cpx-opts" role="radiogroup" aria-label="' . esc_attr__( 'When to send artwork', 'colourpix-core' ) . '">';

			printf(
				'<label class="cpx-opt cpx-configurator__timing"><input type="radio" name="cpx_artwork_timing" value="%1$s" checked> <b>%2$s</b></label>',
				esc_attr( Product_Schema::TIMING_AFTER ),
				esc_html__( 'Send it after ordering', 'colourpix-core' )
			);

			printf(
				'<label class="cpx-opt cpx-configurator__timing"><input type="radio" name="cpx_artwork_timing" value="%1$s"> <b>%2$s</b></label>',
				esc_attr( Product_Schema::TIMING_BEFORE ),
				esc_html__( 'Attach it now', 'colourpix-core' )
			);

			echo '</div>';
		} else {
			printf(
				'<input type="hidden" name="cpx_artwork_timing" value="%s">',
				esc_attr( Product_Schema::TIMING_BEFORE )
			);
		}

		printf(
			'<div class="cpx-field cpx-configurator__artwork"%1$s>'
			. '<label for="cpx-artwork">%2$s</label>'
			. '<input type="file" id="cpx-artwork" name="cpx_artwork" accept="%3$s"%4$s>'
			. '<span class="cpx-field__hint">%5$s</span>'
			. '</div>',
			$required ? '' : ' hidden',
			esc_html__( 'Print-ready file', 'colourpix-core' ),
			esc_attr( '.' . implode( ',.', $accepted ) ),
			$required ? ' required' : '',
			esc_html(
				sprintf(
					/* translators: 1: accepted formats, 2: maximum size */
					__( '%1$s, up to %2$s. We check it before anything is printed.', 'colourpix-core' ),
					strtoupper( implode( ', ', $accepted ) ),
					size_format( Storage::max_bytes() )
				)
			)
		);

		printf(
			'<p class="cpx-field__hint">%s</p>',
			esc_html__( 'Sending artwork does not start production. We check it first, then ask you to approve it — and the lead time runs from there.', 'colourpix-core' )
		);

		echo '</div>';
	}

	/**
	 * The price region and the add-to-cart gate.
	 *
	 * Starts in the "no price held" state with the button disabled and a
	 * reason beside it. A disabled control that does not say why reads as a
	 * bug — docs/phase-2/04-component-library.md section 2.
	 */
	private static function render_price_panel(): void {
		?>
		<div class="cpx-price-panel cpx-configurator__panel" role="status" aria-live="polite">
			<div class="cpx-price-panel__main">
				<span class="cpx-label"><?php esc_html_e( 'Total excluding tax', 'colourpix-core' ); ?></span>
				<span class="cpx-price-panel__total cpx-configurator__total">—</span>
				<span class="cpx-price-panel__unit cpx-configurator__unit-price"><?php esc_html_e( 'Choose your options to see a price.', 'colourpix-core' ); ?></span>
			</div>
			<div class="cpx-basis cpx-configurator__basis" hidden></div>
		</div>

		<div class="cpx-notice cpx-notice--attention cpx-configurator__constraint" hidden>
			<span aria-hidden="true">!</span>
			<div>
				<strong class="cpx-configurator__constraint-title"></strong>
				<span class="cpx-configurator__constraint-body"></span>
				<p><a class="cpx-btn cpx-btn--primary cpx-configurator__quote" href="#"></a></p>
			</div>
		</div>

		<p class="cpx-btn__reason cpx-configurator__reason" id="cpx-addtocart-reason">
			<?php esc_html_e( 'Add to basket becomes available once we have confirmed a price.', 'colourpix-core' ); ?>
		</p>

		<p class="cpx-field__hint">
			<?php esc_html_e( 'Production &amp; delivery:', 'colourpix-core' ); ?>
			<?php
			/*
			 * Runs through the dependency gate rather than being written out
			 * or left blank. Until U1 settles where production happens and U4
			 * settles carriers and transit, this renders a visible "Pending"
			 * marker — so the slot is obviously reserved rather than
			 * forgotten, and the real sentence cannot ship early by accident.
			 */
			echo wp_kses_post(
				Dependencies::claim(
					__( 'Dispatched within the published lead time from artwork approval.', 'colourpix-core' ),
					'U1',
					'U4'
				)
			);
			?>
		</p>
		<?php
	}

	/**
	 * A quote panel for tier C products, where a price panel would be.
	 */
	public static function render_quote_panel(): void {
		global $product;

		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		if ( Tier::for_product( $product->get_id() )->is_purchasable() ) {
			return;
		}

		printf(
			'<div class="cpx-notice cpx-notice--info"><span aria-hidden="true">i</span><div><strong>%1$s</strong>%2$s</div></div>'
			. '<p><a class="cpx-btn cpx-btn--primary" href="%3$s">%4$s</a></p>',
			esc_html__( 'Priced by our production team', 'colourpix-core' ),
			esc_html__( 'This specification is individually costed, so we would rather review it than publish a number we cannot hold.', 'colourpix-core' ),
			esc_url( add_query_arg( 'product', $product->get_slug(), home_url( '/quote/' ) ) ),
			esc_html__( 'Request a quote', 'colourpix-core' )
		);
	}

	/**
	 * The unconfigured state — a designed state, not a blank.
	 *
	 * @param string $message What is missing.
	 */
	private static function render_unconfigured( string $message ): void {
		printf(
			'<div class="cpx-notice cpx-notice--neutral"><div>%s</div></div>',
			esc_html( $message )
		);
	}

	/**
	 * Slug to label, until U2 supplies real labels.
	 *
	 * @param string $slug Option slug.
	 */
	private static function humanise( string $slug ): string {
		return ucfirst( str_replace( array( '-', '_' ), ' ', $slug ) );
	}
}
