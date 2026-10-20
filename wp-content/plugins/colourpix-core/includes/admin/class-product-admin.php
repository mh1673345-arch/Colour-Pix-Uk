<?php
/**
 * Colourpix panel on the product editor.
 *
 * Everything the configurator, the pricing service and the checkout gate read
 * from a product had to be set by code or WP-CLI until now. This is where a
 * person sets it.
 *
 * One behaviour here is load-bearing and easy to miss: saving this panel
 * bumps the product's specification version. The version is part of the
 * configuration fingerprint a price token is bound to, so bumping it stops
 * every outstanding token for that product verifying. A customer holding a
 * price from before an edit cannot spend it — they are re-priced instead.
 * Without that, changing a tier table would leave yesterday's prices live in
 * open baskets.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Admin;

use Colourpix\Core\Dependencies;
use Colourpix\Core\Products\Product_Schema;
use Colourpix\Core\Products\Tier;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders and saves the product data panel.
 */
final class Product_Admin {

	private const TAB     = 'colourpix';
	private const NOTICES = 'colourpix_product_notices';

	/** Blank rows offered beneath any existing ones. */
	private const BLANK_ROWS = 3;

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_filter( 'woocommerce_product_data_tabs', array( self::class, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( self::class, 'panel' ) );
		add_action( 'woocommerce_process_product_meta', array( self::class, 'save' ) );
		add_action( 'admin_notices', array( self::class, 'notices' ) );
	}

	/**
	 * The tab.
	 *
	 * @param mixed $tabs Existing tabs.
	 * @return array<string,array<string,mixed>>
	 */
	public static function tab( $tabs ): array {
		$tabs = is_array( $tabs ) ? $tabs : array();

		$tabs[ self::TAB ] = array(
			'label'    => __( 'Colourpix', 'colourpix-core' ),
			'target'   => 'colourpix_product_data',
			'class'    => array(),
			'priority' => 25,
		);

		return $tabs;
	}

	/**
	 * The panel.
	 */
	public static function panel(): void {
		global $post;

		if ( ! $post instanceof \WP_Post ) {
			return;
		}

		$product_id = $post->ID;

		echo '<div id="colourpix_product_data" class="panel woocommerce_options_panel">';

		self::render_pricing_section( $product_id );
		self::render_artwork_section( $product_id );
		self::render_limits_section( $product_id );
		self::render_options_section( $product_id );
		self::render_stock_sizes_section( $product_id );
		self::render_tiers_section( $product_id );

		echo '</div>';
	}

	/**
	 * Tier, minimum and the U3 gate.
	 *
	 * @param int $product_id Product.
	 */
	private static function render_pricing_section( int $product_id ): void {
		$stored   = (string) get_post_meta( $product_id, Product_Schema::META_TIER, true );
		$resolved = Tier::for_product( $product_id );

		echo '<div class="options_group">';

		woocommerce_wp_select(
			array(
				'id'          => Product_Schema::META_TIER,
				'label'       => __( 'Pricing tier', 'colourpix-core' ),
				'value'       => $stored,
				'options'     => array(
					''                       => __( 'Use the category default', 'colourpix-core' ),
					Tier::Fixed->value       => __( 'A — fixed, published quantity tiers', 'colourpix-core' ),
					Tier::Calculated->value  => __( 'B — calculated from production rules', 'colourpix-core' ),
					Tier::Quote->value       => __( 'C — quote required, never in the basket', 'colourpix-core' ),
				),
				'desc_tip'    => true,
				'description' => __( 'An unset tier falls back to the category mapping, and to quote-only if the category has none. An unconfigured product is never purchasable.', 'colourpix-core' ),
			)
		);

		printf(
			'<p class="form-field"><label>%1$s</label><span>%2$s</span></p>',
			esc_html__( 'In force', 'colourpix-core' ),
			esc_html( $resolved->admin_label() )
		);

		woocommerce_wp_text_input(
			array(
				'id'                => Product_Schema::META_MOQ,
				'label'             => __( 'Minimum order quantity', 'colourpix-core' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'min'  => '0',
					'step' => '1',
				),
				'value'             => (string) get_post_meta( $product_id, Product_Schema::META_MOQ, true ),
				'desc_tip'          => true,
				'description'       => __( 'Units. Leave blank if there is no minimum.', 'colourpix-core' ),
			)
		);

		if ( ! Dependencies::is_resolved( 'U3' ) ) {
			printf(
				'<p class="form-field"><span class="cpx-admin-chip cpx-admin-chip--attention">%1$s</span> %2$s</p>',
				esc_html__( 'U3 unresolved', 'colourpix-core' ),
				esc_html__( 'Every price request returns "not priceable" until cost inputs are confirmed, whatever is set here. That is the gate working, not a fault.', 'colourpix-core' )
			);
		}

		echo '</div>';
	}

	/**
	 * Artwork requirement and timing.
	 *
	 * @param int $product_id Product.
	 */
	private static function render_artwork_section( int $product_id ): void {
		echo '<div class="options_group">';

		woocommerce_wp_checkbox(
			array(
				'id'          => Product_Schema::META_ARTWORK_REQUIRED,
				'label'       => __( 'Needs artwork', 'colourpix-core' ),
				'value'       => Product_Schema::artwork_required( $product_id ) ? 'yes' : 'no',
				'description' => __( 'The customer must supply a print-ready file.', 'colourpix-core' ),
			)
		);

		woocommerce_wp_select(
			array(
				'id'          => Product_Schema::META_ARTWORK_TIMING,
				'label'       => __( 'When artwork arrives', 'colourpix-core' ),
				'value'       => Product_Schema::artwork_timing( $product_id ),
				'options'     => array(
					Product_Schema::TIMING_EITHER => __( 'Customer chooses', 'colourpix-core' ),
					Product_Schema::TIMING_AFTER  => __( 'After ordering only', 'colourpix-core' ),
					Product_Schema::TIMING_BEFORE => __( 'Before ordering — blocks checkout without a file', 'colourpix-core' ),
				),
				'desc_tip'    => true,
				'description' => __( 'Demanding a file before ordering turns an abandoned upload into an abandoned sale. Only set it where the job genuinely cannot be taken without artwork.', 'colourpix-core' ),
			)
		);

		echo '</div>';
	}

	/**
	 * Dimension limits.
	 *
	 * @param int $product_id Product.
	 */
	private static function render_limits_section( int $product_id ): void {
		$limits = get_post_meta( $product_id, Product_Schema::META_DIMENSION_LIMITS, true );
		$limits = is_array( $limits ) ? $limits : array();

		echo '<div class="options_group">';

		printf(
			'<p class="form-field"><strong>%1$s</strong><br><span class="description">%2$s</span></p>',
			esc_html__( 'Dimension limits', 'colourpix-core' ),
			esc_html__( 'Millimetres, always — the storefront converts for display. A configuration outside these is refused by name rather than quietly clamped.', 'colourpix-core' )
		);

		foreach ( array(
			'width'  => __( 'Width', 'colourpix-core' ),
			'depth'  => __( 'Depth', 'colourpix-core' ),
			'height' => __( 'Height', 'colourpix-core' ),
		) as $axis => $label ) {
			foreach ( array( 'min_mm' => __( 'min', 'colourpix-core' ), 'max_mm' => __( 'max', 'colourpix-core' ) ) as $bound => $bound_label ) {
				woocommerce_wp_text_input(
					array(
						// Bracket-free id for the label's `for`; the bracketed
						// name is what PHP needs to rebuild the array on save.
						'id'                => sprintf( 'cpx_limits_%s_%s', $axis, $bound ),
						'name'              => sprintf( 'cpx_limits[%s][%s]', $axis, $bound ),
						'label'             => sprintf( '%1$s %2$s (mm)', $label, $bound_label ),
						'type'              => 'number',
						'custom_attributes' => array(
							'min'  => '0',
							'step' => 'any',
						),
						'value'             => isset( $limits[ $axis ][ $bound ] ) ? (string) $limits[ $axis ][ $bound ] : '',
					)
				);
			}
		}

		echo '</div>';
	}

	/**
	 * Materials, print methods and finishes.
	 *
	 * One slug per line. A textarea rather than a repeater because these are
	 * copied straight off the intake sheets in docs/phase-2/intake/, and
	 * pasting a list is faster than clicking "add row" nine times.
	 *
	 * @param int $product_id Product.
	 */
	private static function render_options_section( int $product_id ): void {
		echo '<div class="options_group">';

		printf(
			'<p class="form-field"><strong>%1$s</strong><br><span class="description">%2$s</span></p>',
			esc_html__( 'Options offered', 'colourpix-core' ),
			esc_html__( 'One slug per line, lowercase with hyphens. A submitted option that is not on these lists is rejected — an empty list means the product offers none, and nothing can be configured.', 'colourpix-core' )
		);

		$fields = array(
			Product_Schema::META_MATERIALS     => __( 'Materials', 'colourpix-core' ),
			Product_Schema::META_PRINT_METHODS => __( 'Print methods', 'colourpix-core' ),
			Product_Schema::META_FINISHES      => __( 'Finishes', 'colourpix-core' ),
		);

		foreach ( $fields as $key => $label ) {
			$stored = get_post_meta( $product_id, $key, true );
			$stored = is_array( $stored ) ? $stored : array();

			printf(
				'<p class="form-field"><label for="%1$s">%2$s</label>'
				. '<textarea id="%1$s" name="%1$s" rows="4" style="width:60%%" placeholder="%3$s">%4$s</textarea></p>',
				esc_attr( $key ),
				esc_html( $label ),
				esc_attr__( "sbs350\nkraft400", 'colourpix-core' ),
				esc_textarea( implode( "\n", array_map( 'strval', $stored ) ) )
			);
		}

		echo '</div>';
	}

	/**
	 * Stock sizes, for tier A.
	 *
	 * @param int $product_id Product.
	 */
	private static function render_stock_sizes_section( int $product_id ): void {
		$sizes = Product_Schema::stock_sizes( $product_id );
		$rows  = max( count( $sizes ) + self::BLANK_ROWS, self::BLANK_ROWS );

		echo '<div class="options_group">';

		printf(
			'<p class="form-field"><strong>%1$s</strong><br><span class="description">%2$s</span></p>',
			esc_html__( 'Stock sizes (tier A)', 'colourpix-core' ),
			esc_html__( 'Predefined sizes the customer picks from. Millimetres. Leave blank for tier B, where the customer enters their own.', 'colourpix-core' )
		);

		echo '<table class="widefat cpx-lines"><thead><tr>';

		foreach ( array(
			__( 'Slug', 'colourpix-core' ),
			__( 'Label', 'colourpix-core' ),
			__( 'Width', 'colourpix-core' ),
			__( 'Depth', 'colourpix-core' ),
			__( 'Height', 'colourpix-core' ),
		) as $heading ) {
			printf( '<th>%s</th>', esc_html( $heading ) );
		}

		echo '</tr></thead><tbody>';

		for ( $i = 0; $i < $rows; $i++ ) {
			$size = $sizes[ $i ] ?? array();

			printf(
				'<tr>'
				. '<td><input type="text" name="cpx_sizes[%1$d][slug]" value="%2$s"></td>'
				. '<td><input type="text" name="cpx_sizes[%1$d][label]" value="%3$s"></td>'
				. '<td><input type="number" step="any" min="0" name="cpx_sizes[%1$d][width_mm]" value="%4$s"></td>'
				. '<td><input type="number" step="any" min="0" name="cpx_sizes[%1$d][depth_mm]" value="%5$s"></td>'
				. '<td><input type="number" step="any" min="0" name="cpx_sizes[%1$d][height_mm]" value="%6$s"></td>'
				. '</tr>',
				$i,
				esc_attr( (string) ( $size['slug'] ?? '' ) ),
				esc_attr( (string) ( $size['label'] ?? '' ) ),
				esc_attr( (string) ( $size['width_mm'] ?? '' ) ),
				esc_attr( (string) ( $size['depth_mm'] ?? '' ) ),
				esc_attr( (string) ( $size['height_mm'] ?? '' ) )
			);
		}

		echo '</tbody></table></div>';
	}

	/**
	 * Quantity tiers.
	 *
	 * @param int $product_id Product.
	 */
	private static function render_tiers_section( int $product_id ): void {
		$tiers = Product_Schema::quantity_tiers( $product_id );
		$rows  = max( count( $tiers ) + self::BLANK_ROWS, self::BLANK_ROWS );

		echo '<div class="options_group">';

		printf(
			'<p class="form-field"><strong>%1$s</strong><br><span class="description">%2$s</span></p>',
			esc_html__( 'Quantity tiers', 'colourpix-core' ),
			esc_html__( 'Tier A prices are read from here, never calculated. A quantity that is not on the ladder is refused rather than interpolated. Totals exclude tax.', 'colourpix-core' )
		);

		echo '<table class="widefat cpx-lines"><thead><tr>';

		foreach ( array(
			__( 'Quantity', 'colourpix-core' ),
			__( 'Total excluding tax', 'colourpix-core' ),
		) as $heading ) {
			printf( '<th>%s</th>', esc_html( $heading ) );
		}

		echo '</tr></thead><tbody>';

		for ( $i = 0; $i < $rows; $i++ ) {
			$tier = $tiers[ $i ] ?? array();

			printf(
				'<tr>'
				. '<td><input type="number" step="1" min="0" name="cpx_tiers[%1$d][quantity]" value="%2$s"></td>'
				. '<td><input type="number" step="0.01" min="0" name="cpx_tiers[%1$d][total]" value="%3$s"></td>'
				. '</tr>',
				$i,
				esc_attr( (string) ( $tier['quantity'] ?? '' ) ),
				esc_attr( (string) ( $tier['total'] ?? '' ) )
			);
		}

		echo '</tbody></table></div>';
	}

	/* ---------------------------------------------------------------
	   Saving
	   --------------------------------------------------------------- */

	/**
	 * Save the panel.
	 *
	 * WooCommerce verifies its own nonce before this fires; the capability
	 * check is ours.
	 *
	 * @param mixed $product_id Product ID.
	 */
	public static function save( $product_id ): void {
		$product_id = (int) $product_id;

		if ( ! current_user_can( 'edit_post', $product_id ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verifies woocommerce_meta_nonce.
		$errors = array();

		self::save_scalars( $product_id );
		self::save_limits( $product_id, $errors );
		self::save_option_lists( $product_id );
		self::save_stock_sizes( $product_id, $errors );
		self::save_tiers( $product_id, $errors );
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		self::bump_spec_version( $product_id );

		if ( array() !== $errors ) {
			set_transient( self::NOTICES . '_' . get_current_user_id(), $errors, 60 );
		}
	}

	/**
	 * Tier, minimum, artwork.
	 *
	 * @param int $product_id Product.
	 */
	private static function save_scalars( int $product_id ): void {
		$tier = isset( $_POST[ Product_Schema::META_TIER ] )
			? sanitize_key( wp_unslash( $_POST[ Product_Schema::META_TIER ] ) )
			: '';

		if ( '' !== $tier && null !== Tier::tryFrom( $tier ) ) {
			update_post_meta( $product_id, Product_Schema::META_TIER, $tier );
		} else {
			delete_post_meta( $product_id, Product_Schema::META_TIER );
		}

		$moq = isset( $_POST[ Product_Schema::META_MOQ ] ) ? (int) $_POST[ Product_Schema::META_MOQ ] : 0;

		if ( $moq > 0 ) {
			update_post_meta( $product_id, Product_Schema::META_MOQ, $moq );
		} else {
			delete_post_meta( $product_id, Product_Schema::META_MOQ );
		}

		update_post_meta(
			$product_id,
			Product_Schema::META_ARTWORK_REQUIRED,
			isset( $_POST[ Product_Schema::META_ARTWORK_REQUIRED ] ) ? 1 : 0
		);

		$timing = isset( $_POST[ Product_Schema::META_ARTWORK_TIMING ] )
			? sanitize_key( wp_unslash( $_POST[ Product_Schema::META_ARTWORK_TIMING ] ) )
			: Product_Schema::TIMING_EITHER;

		$allowed = array( Product_Schema::TIMING_BEFORE, Product_Schema::TIMING_AFTER, Product_Schema::TIMING_EITHER );

		update_post_meta(
			$product_id,
			Product_Schema::META_ARTWORK_TIMING,
			in_array( $timing, $allowed, true ) ? $timing : Product_Schema::TIMING_EITHER
		);
	}

	/**
	 * Dimension limits.
	 *
	 * @param int                $product_id Product.
	 * @param array<int,string>  $errors     Collected errors, by reference.
	 */
	private static function save_limits( int $product_id, array &$errors ): void {
		$raw = isset( $_POST['cpx_limits'] ) && is_array( $_POST['cpx_limits'] )
			? wp_unslash( $_POST['cpx_limits'] )
			: array();

		$limits = array();

		foreach ( array( 'width', 'depth', 'height' ) as $axis ) {
			$min = isset( $raw[ $axis ]['min_mm'] ) && is_numeric( $raw[ $axis ]['min_mm'] ) ? (float) $raw[ $axis ]['min_mm'] : 0.0;
			$max = isset( $raw[ $axis ]['max_mm'] ) && is_numeric( $raw[ $axis ]['max_mm'] ) ? (float) $raw[ $axis ]['max_mm'] : 0.0;

			if ( $min > 0.0 && $max > 0.0 && $min > $max ) {
				$errors[] = sprintf(
					/* translators: %s: axis name */
					__( 'The %s minimum is larger than its maximum — the limits were not saved for that axis.', 'colourpix-core' ),
					$axis
				);
				continue;
			}

			if ( $min <= 0.0 && $max <= 0.0 ) {
				continue;
			}

			$limits[ $axis ] = array();

			if ( $min > 0.0 ) {
				$limits[ $axis ]['min_mm'] = $min;
			}

			if ( $max > 0.0 ) {
				$limits[ $axis ]['max_mm'] = $max;
			}
		}

		if ( array() === $limits ) {
			delete_post_meta( $product_id, Product_Schema::META_DIMENSION_LIMITS );
			return;
		}

		update_post_meta( $product_id, Product_Schema::META_DIMENSION_LIMITS, $limits );
	}

	/**
	 * Materials, print methods, finishes.
	 *
	 * @param int $product_id Product.
	 */
	private static function save_option_lists( int $product_id ): void {
		foreach ( array(
			Product_Schema::META_MATERIALS,
			Product_Schema::META_PRINT_METHODS,
			Product_Schema::META_FINISHES,
		) as $key ) {
			$raw = isset( $_POST[ $key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : '';

			$slugs = array_values(
				array_unique(
					array_filter(
						array_map(
							static fn( string $line ): string => sanitize_key( trim( $line ) ),
							explode( "\n", $raw )
						)
					)
				)
			);

			if ( array() === $slugs ) {
				delete_post_meta( $product_id, $key );
				continue;
			}

			update_post_meta( $product_id, $key, $slugs );
		}
	}

	/**
	 * Stock sizes.
	 *
	 * @param int               $product_id Product.
	 * @param array<int,string> $errors     Collected errors, by reference.
	 */
	private static function save_stock_sizes( int $product_id, array &$errors ): void {
		$raw = isset( $_POST['cpx_sizes'] ) && is_array( $_POST['cpx_sizes'] )
			? wp_unslash( $_POST['cpx_sizes'] )
			: array();

		$sizes = array();
		$seen  = array();

		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$slug = sanitize_key( (string) ( $row['slug'] ?? '' ) );

			if ( '' === $slug ) {
				continue;
			}

			if ( isset( $seen[ $slug ] ) ) {
				$errors[] = sprintf(
					/* translators: %s: size slug */
					__( 'Two stock sizes share the slug "%s" — only the first was kept.', 'colourpix-core' ),
					$slug
				);
				continue;
			}

			$seen[ $slug ] = true;

			$width  = (float) ( $row['width_mm'] ?? 0 );
			$depth  = (float) ( $row['depth_mm'] ?? 0 );
			$height = (float) ( $row['height_mm'] ?? 0 );

			if ( $width <= 0.0 || $depth <= 0.0 || $height <= 0.0 ) {
				$errors[] = sprintf(
					/* translators: %s: size slug */
					__( 'Stock size "%s" is missing a dimension and was not saved. A partial size cannot be ordered.', 'colourpix-core' ),
					$slug
				);
				continue;
			}

			$sizes[] = array(
				'slug'      => $slug,
				'label'     => sanitize_text_field( (string) ( $row['label'] ?? $slug ) ),
				'width_mm'  => $width,
				'depth_mm'  => $depth,
				'height_mm' => $height,
			);
		}

		if ( array() === $sizes ) {
			delete_post_meta( $product_id, Product_Schema::META_STOCK_SIZES );
			return;
		}

		update_post_meta( $product_id, Product_Schema::META_STOCK_SIZES, $sizes );
	}

	/**
	 * Quantity tiers.
	 *
	 * @param int               $product_id Product.
	 * @param array<int,string> $errors     Collected errors, by reference.
	 */
	private static function save_tiers( int $product_id, array &$errors ): void {
		$raw = isset( $_POST['cpx_tiers'] ) && is_array( $_POST['cpx_tiers'] )
			? wp_unslash( $_POST['cpx_tiers'] )
			: array();

		$tiers = array();
		$seen  = array();

		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$quantity = (int) ( $row['quantity'] ?? 0 );
			$total    = (float) ( $row['total'] ?? 0 );

			if ( $quantity <= 0 && $total <= 0.0 ) {
				continue;
			}

			if ( $quantity <= 0 || $total <= 0.0 ) {
				$errors[] = __( 'A quantity tier needs both a quantity and a total. One incomplete row was dropped.', 'colourpix-core' );
				continue;
			}

			if ( isset( $seen[ $quantity ] ) ) {
				$errors[] = sprintf(
					/* translators: %s: quantity */
					__( 'Two tiers both quote %s units — only the first was kept.', 'colourpix-core' ),
					number_format_i18n( $quantity )
				);
				continue;
			}

			$seen[ $quantity ] = true;

			$tiers[] = array(
				'quantity'   => $quantity,
				'total'      => round( $total, 2 ),
				'unit_price' => round( $total / $quantity, 4 ),
			);
		}

		usort( $tiers, static fn( array $a, array $b ): int => $a['quantity'] <=> $b['quantity'] );

		/*
		 * A ladder where a bigger run costs more per unit is almost always a
		 * typo, and it would be published as a price. Flagged, not blocked —
		 * there are real reasons for it, and refusing to save would lose the
		 * rest of someone's work.
		 */
		$previous = null;

		foreach ( $tiers as $tier ) {
			if ( null !== $previous && $tier['unit_price'] > $previous['unit_price'] ) {
				$errors[] = sprintf(
					/* translators: 1: larger quantity, 2: smaller quantity */
					__( 'Check the ladder: %1$s units works out dearer per unit than %2$s. Saved as entered.', 'colourpix-core' ),
					number_format_i18n( $tier['quantity'] ),
					number_format_i18n( $previous['quantity'] )
				);
			}

			$previous = $tier;
		}

		if ( array() === $tiers ) {
			delete_post_meta( $product_id, Product_Schema::META_QUANTITY_TIERS );
			return;
		}

		update_post_meta( $product_id, Product_Schema::META_QUANTITY_TIERS, $tiers );
	}

	/**
	 * Bump the specification version.
	 *
	 * This is the part that matters. Configuration::fingerprint() includes
	 * the specification version, and a price token is bound to that
	 * fingerprint — so changing the version invalidates every outstanding
	 * token for this product. Anyone holding a price from before the edit is
	 * re-priced at add-to-cart rather than spending it.
	 *
	 * @param int $product_id Product.
	 */
	private static function bump_spec_version( int $product_id ): void {
		update_post_meta(
			$product_id,
			Product_Schema::META_SPEC_VERSION,
			gmdate( 'YmdHis' ) . '-' . wp_generate_password( 6, false, false )
		);
	}

	/**
	 * Show anything the save had to complain about.
	 */
	public static function notices(): void {
		$key    = self::NOTICES . '_' . get_current_user_id();
		$errors = get_transient( $key );

		if ( ! is_array( $errors ) || array() === $errors ) {
			return;
		}

		delete_transient( $key );

		echo '<div class="notice notice-warning is-dismissible"><p><strong>';
		esc_html_e( 'Colourpix product data', 'colourpix-core' );
		echo '</strong></p><ul style="list-style:disc;margin-left:20px">';

		foreach ( array_unique( $errors ) as $error ) {
			printf( '<li>%s</li>', esc_html( (string) $error ) );
		}

		echo '</ul></div>';
	}
}
