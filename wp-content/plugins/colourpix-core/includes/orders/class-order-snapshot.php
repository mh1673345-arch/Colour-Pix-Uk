<?php
/**
 * Order line snapshot.
 *
 * Rule 9 of docs/phase-2/05-handoff-spec.md section 5, and Phase 1 section
 * 3.2.4: the order keeps the configuration it was placed with and the price
 * that was accepted. Later catalogue edits — a changed tier table, a new
 * material, a withdrawn finish — must not silently rewrite history.
 *
 * Everything written here is a copy. Nothing on an order line is resolved by
 * looking the product up again.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Orders;

use Colourpix\Core\Artwork\Artwork_Record;
use Colourpix\Core\Artwork\Artwork_Status;
use Colourpix\Core\Artwork\Delivery;
use Colourpix\Core\Artwork\Upload_Token;
use Colourpix\Core\Pricing\Configuration;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Persists configuration, price and artwork state onto order line items.
 */
final class Order_Snapshot {

	public const META_CONFIGURATION = '_cpx_configuration';
	public const META_TOTAL         = '_cpx_accepted_total';
	public const META_CURRENCY      = '_cpx_accepted_currency';
	public const META_PRICED_AT     = '_cpx_priced_at';
	public const META_SPEC_VERSION  = '_cpx_spec_version';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'woocommerce_checkout_create_order_line_item', array( self::class, 'capture' ), 10, 3 );
		add_action( 'woocommerce_order_item_meta_end', array( self::class, 'render_configuration' ), 10, 3 );
	}

	/**
	 * Copy the cart line onto the order line.
	 *
	 * @param mixed $item          Order line item.
	 * @param mixed $cart_item_key Cart item key.
	 * @param mixed $values        Cart item.
	 */
	public static function capture( $item, $cart_item_key, $values ): void {
		unset( $cart_item_key );

		if ( ! $item instanceof \WC_Order_Item_Product || ! is_array( $values ) ) {
			return;
		}

		if ( ! isset( $values[ Cart::KEY_CONFIGURATION ] ) || ! is_array( $values[ Cart::KEY_CONFIGURATION ] ) ) {
			return;
		}

		$configuration = $values[ Cart::KEY_CONFIGURATION ];

		$item->add_meta_data( self::META_CONFIGURATION, $configuration, true );
		$item->add_meta_data( self::META_SPEC_VERSION, (string) ( $configuration['spec_version'] ?? '' ), true );
		$item->add_meta_data( self::META_TOTAL, (float) ( $values[ Cart::KEY_TOTAL ] ?? 0 ), true );
		$item->add_meta_data( self::META_CURRENCY, (string) ( $values[ Cart::KEY_CURRENCY ] ?? '' ), true );
		$item->add_meta_data( self::META_PRICED_AT, gmdate( 'c' ), true );

		$artwork = Artwork_Status::tryFrom( (string) ( $values[ Cart::KEY_ARTWORK ] ?? '' ) )
			?? Artwork_Status::Not_Required;

		$item->add_meta_data( Artwork_Status::META_KEY, $artwork->value, true );

		/*
		 * Workflow A: a file uploaded before the order existed now has an
		 * order line to belong to. The staged record is signature-checked
		 * first — it has been sitting in a cart session, which is not a
		 * trustworthy place for a filesystem path.
		 */
		if ( isset( $values[ Cart::KEY_STAGED ] ) ) {
			$staged = Staging::verify( $values[ Cart::KEY_STAGED ] );

			if ( null !== $staged ) {
				$item->save();
				Staging::promote( $item, $staged );
			} else {
				// Fall back to asking for it rather than claiming we have it.
				$item->update_meta_data( Artwork_Status::META_KEY, Artwork_Status::Awaiting_Upload->value );
			}
		}
	}

	/*
	 * A hide_internal_meta_keys() filter used to live here. It was dead:
	 * WC_Order_Item::get_formatted_meta_data() already excludes every key
	 * beginning with an underscore, and all of ours do. Worse, returning an
	 * empty display key is not how WooCommerce hides meta anyway — that is
	 * the woocommerce_hidden_order_itemmeta filter — so it would have shown
	 * an unlabelled value rather than nothing had the keys not been
	 * underscored. Removed along with its add_filter() call.
	 */

	/**
	 * Render the specification and artwork state under an order line.
	 *
	 * Dimensions display in the market the order was placed in, which is read
	 * from the order and never from the current visitor — so an old order
	 * does not change units or currency when someone switches market.
	 *
	 * @param mixed $item_id Order item ID.
	 * @param mixed $item    Order item.
	 * @param mixed $order   Order.
	 */
	public static function render_configuration( $item_id, $item, $order ): void {
		unset( $item_id );

		if ( ! $item instanceof \WC_Order_Item_Product ) {
			return;
		}

		$stored = $item->get_meta( self::META_CONFIGURATION, true );

		if ( ! is_array( $stored ) || array() === $stored ) {
			return;
		}

		$configuration = Configuration::from_array( $stored );
		$market        = $order instanceof \WC_Order ? Market::for_order( $order ) : Market::default();
		$dimensions    = $configuration->for_display( $market->unit() );

		$rows = array(
			__( 'Size', 'colourpix-core' )     => sprintf(
				'%1$s × %2$s × %3$s%4$s',
				$dimensions['width'],
				$dimensions['depth'],
				$dimensions['height'],
				$dimensions['unit']
			),
			__( 'Quantity', 'colourpix-core' ) => number_format_i18n( $configuration->quantity ) . ' ' . __( 'units', 'colourpix-core' ),
		);

		if ( '' !== $configuration->material ) {
			$rows[ __( 'Material', 'colourpix-core' ) ] = $configuration->material;
		}

		if ( array() !== $configuration->finishes ) {
			$rows[ __( 'Finish', 'colourpix-core' ) ] = implode( ', ', $configuration->finishes );
		}

		echo '<ul class="wc-item-meta cpx-order-configuration">';

		foreach ( $rows as $label => $value ) {
			printf(
				'<li><strong class="wc-item-meta-label">%1$s:</strong> <span>%2$s</span></li>',
				esc_html( (string) $label ),
				esc_html( (string) $value )
			);
		}

		$artwork = Artwork_Status::tryFrom( (string) $item->get_meta( Artwork_Status::META_KEY, true ) );

		if ( null !== $artwork ) {
			printf(
				'<li><strong class="wc-item-meta-label">%1$s:</strong> <span class="cpx-chip %2$s"><i class="cpx-chip__dot"></i>%3$s</span></li>',
				esc_html__( 'Artwork', 'colourpix-core' ),
				esc_attr( $artwork->chip_class() ),
				esc_html( $artwork->label() )
			);

			/*
			 * "Changes needed" on its own tells a customer nothing. The
			 * faults are the message, so they appear here as well as in the
			 * email and the account area — wherever someone meets the status,
			 * they can see what to do about it.
			 */
			$faults = Artwork_Record::faults( $item );

			if ( array() !== $faults && Artwork_Status::Changes_Requested === $artwork ) {
				printf(
					'<li><strong class="wc-item-meta-label">%s:</strong><ul>',
					esc_html__( 'What needs changing', 'colourpix-core' )
				);

				foreach ( $faults as $fault ) {
					printf( '<li>%s</li>', esc_html( $fault ) );
				}

				echo '</ul></li>';
			}

			/*
			 * Let the customer retrieve what they sent us. Delivery checks
			 * authorisation itself — staff, or the customer who placed the
			 * order — so the link only renders for someone who could use it.
			 */
			if ( null !== Artwork_Record::current_file( $item ) && Artwork_Record::user_can_read( $item ) ) {
				printf(
					'<li><a href="%1$s">%2$s</a></li>',
					esc_url( Delivery::url( $item->get_id() ) ),
					esc_html__( 'Download the file you sent', 'colourpix-core' )
				);
			}

			if ( $artwork->awaits_customer() && $order instanceof \WC_Order ) {
				printf(
					'<li><a href="%1$s">%2$s</a></li>',
					esc_url( Upload_Token::url( $order->get_id(), $item->get_id() ) ),
					esc_html( array() !== $faults
						? __( 'Send a corrected file', 'colourpix-core' )
						: __( 'Send your artwork', 'colourpix-core' ) )
				);
			}
		}

		echo '</ul>';
	}

	/**
	 * The configuration an order line was placed with.
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 */
	public static function configuration_for( \WC_Order_Item_Product $item ): ?Configuration {
		$stored = $item->get_meta( self::META_CONFIGURATION, true );

		if ( ! is_array( $stored ) || array() === $stored ) {
			return null;
		}

		return Configuration::from_array( $stored );
	}
}
