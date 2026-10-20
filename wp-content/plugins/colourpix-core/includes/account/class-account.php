<?php
/**
 * Customer account area.
 *
 * Two additions to My Account:
 *
 *   /my-account/artwork/  everything waiting on the customer, in one place
 *   /my-account/quotes/   their quotes and where each one stands
 *
 * The artwork tab exists because artwork obligations are spread across
 * orders, and a customer should never have to open six orders to discover
 * which one is holding up production. It carries a count in the menu for the
 * same reason.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Account;

use Colourpix\Core\Artwork\Artwork_Record;
use Colourpix\Core\Artwork\Upload_Token;
use Colourpix\Core\Quotes\Quote;
use Colourpix\Core\Quotes\Quote_Status;
use Colourpix\Core\Quotes\Quote_Token;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the account endpoints.
 */
final class Account {

	public const ENDPOINT_ARTWORK = 'artwork';
	public const ENDPOINT_QUOTES  = 'quotes';

	/** Orders scanned when building the artwork list. */
	private const ORDER_LIMIT = 50;

	/**
	 * Per-request memo.
	 *
	 * The menu badge, the artwork tab and the "with us" table all want the
	 * same orders. Without this they would each fetch them, on every account
	 * page, including ones that show none of it.
	 *
	 * @var array<int,\WC_Order>|null
	 */
	private static ?array $orders = null;

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'init', array( self::class, 'add_endpoints' ) );

		add_filter( 'woocommerce_account_menu_items', array( self::class, 'menu_items' ) );
		add_filter( 'woocommerce_get_query_vars', array( self::class, 'query_vars' ) );

		add_action( 'woocommerce_account_' . self::ENDPOINT_ARTWORK . '_endpoint', array( self::class, 'render_artwork' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT_QUOTES . '_endpoint', array( self::class, 'render_quotes' ) );
	}

	/**
	 * Endpoints.
	 */
	public static function add_endpoints(): void {
		add_rewrite_endpoint( self::ENDPOINT_ARTWORK, EP_ROOT | EP_PAGES );
		add_rewrite_endpoint( self::ENDPOINT_QUOTES, EP_ROOT | EP_PAGES );
	}

	/**
	 * Tell WooCommerce about them.
	 *
	 * @param mixed $vars Query vars.
	 * @return array<string,string>
	 */
	public static function query_vars( $vars ): array {
		$vars = is_array( $vars ) ? $vars : array();

		$vars[ self::ENDPOINT_ARTWORK ] = self::ENDPOINT_ARTWORK;
		$vars[ self::ENDPOINT_QUOTES ]  = self::ENDPOINT_QUOTES;

		return $vars;
	}

	/**
	 * Menu items, inserted before Account details and Logout.
	 *
	 * @param mixed $items Existing items.
	 * @return array<string,string>
	 */
	public static function menu_items( $items ): array {
		$items = is_array( $items ) ? $items : array();

		$pending = count( self::items_awaiting_customer() );

		$artwork_label = __( 'Artwork', 'colourpix-core' );

		if ( $pending > 0 ) {
			$artwork_label .= sprintf( ' (%d)', $pending );
		}

		$ours = array(
			self::ENDPOINT_ARTWORK => $artwork_label,
			self::ENDPOINT_QUOTES  => __( 'Quotes', 'colourpix-core' ),
		);

		// Keep Logout last, and sit above Account details.
		$tail = array();

		foreach ( array( 'edit-account', 'customer-logout' ) as $key ) {
			if ( isset( $items[ $key ] ) ) {
				$tail[ $key ] = $items[ $key ];
				unset( $items[ $key ] );
			}
		}

		return array_merge( $items, $ours, $tail );
	}

	/* ---------------------------------------------------------------
	   Artwork
	   --------------------------------------------------------------- */

	/**
	 * This customer's recent orders, fetched once per request.
	 *
	 * @return array<int,\WC_Order>
	 */
	private static function orders(): array {
		if ( null !== self::$orders ) {
			return self::$orders;
		}

		$user_id = get_current_user_id();

		if ( $user_id <= 0 || ! function_exists( 'wc_get_orders' ) ) {
			self::$orders = array();

			return self::$orders;
		}

		$found = wc_get_orders(
			array(
				'customer_id' => $user_id,
				'limit'       => self::ORDER_LIMIT,
				'orderby'     => 'date',
				'order'       => 'DESC',
			)
		);

		self::$orders = array_values(
			array_filter(
				is_array( $found ) ? $found : array(),
				static fn( $order ): bool => $order instanceof \WC_Order
			)
		);

		return self::$orders;
	}

	/**
	 * Order lines across this customer's orders that need them to act.
	 *
	 * @return array<int,\WC_Order_Item_Product>
	 */
	private static function items_awaiting_customer(): array {
		$waiting = array();

		foreach ( self::orders() as $order ) {
			foreach ( $order->get_items() as $item ) {
				if ( ! $item instanceof \WC_Order_Item_Product ) {
					continue;
				}

				if ( Artwork_Record::status( $item )->awaits_customer() ) {
					$waiting[] = $item;
				}
			}
		}

		return $waiting;
	}

	/**
	 * The artwork tab.
	 */
	public static function render_artwork(): void {
		$waiting = self::items_awaiting_customer();

		if ( array() === $waiting ) {
			self::notice(
				'ok',
				__( 'Nothing waiting on you', 'colourpix-core' ),
				__( 'Every order either needs no artwork or has what we need. We will email if that changes.', 'colourpix-core' )
			);

			self::render_in_progress();
			return;
		}

		printf(
			'<p>%s</p>',
			esc_html(
				_n(
					'One item needs artwork from you before we can produce it.',
					'These items need artwork from you before we can produce them.',
					count( $waiting ),
					'colourpix-core'
				)
			)
		);

		foreach ( $waiting as $item ) {
			self::render_artwork_card( $item );
		}

		self::render_in_progress();
	}

	/**
	 * One actionable artwork card.
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 */
	private static function render_artwork_card( \WC_Order_Item_Product $item ): void {
		$order  = $item->get_order();
		$status = Artwork_Record::status( $item );
		$faults = Artwork_Record::faults( $item );

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		echo '<div class="cpx-notice cpx-notice--attention" style="display:block;margin-bottom:16px">';

		printf(
			'<p style="margin:0 0 6px"><strong>%1$s</strong> <span class="cpx-chip %2$s"><i class="cpx-chip__dot"></i>%3$s</span></p>',
			esc_html( $item->get_name() ),
			esc_attr( $status->chip_class() ),
			esc_html( $status->label() )
		);

		printf(
			'<p class="cpx-field__hint" style="margin:0 0 10px"><a href="%1$s">%2$s</a> · %3$s</p>',
			esc_url( $order->get_view_order_url() ),
			esc_html( sprintf( /* translators: %s: order number */ __( 'Order #%s', 'colourpix-core' ), $order->get_order_number() ) ),
			esc_html( $order->get_date_created() ? $order->get_date_created()->date_i18n( (string) get_option( 'date_format' ) ) : '' )
		);

		if ( array() !== $faults ) {
			printf( '<p style="margin:0 0 4px"><strong>%s</strong></p><ul>', esc_html__( 'What needs changing', 'colourpix-core' ) );

			foreach ( $faults as $fault ) {
				printf( '<li>%s</li>', esc_html( $fault ) );
			}

			echo '</ul>';
		}

		printf(
			'<p style="margin:10px 0 0"><a class="cpx-btn cpx-btn--primary" href="%1$s">%2$s</a></p>',
			esc_url( Upload_Token::url( $order->get_id(), $item->get_id() ) ),
			esc_html(
				array() !== $faults
					? __( 'Send a corrected file', 'colourpix-core' )
					: __( 'Send your artwork', 'colourpix-core' )
			)
		);

		echo '</div>';
	}

	/**
	 * What is with us, so the page does not read as "nothing is happening".
	 */
	private static function render_in_progress(): void {
		$ours = array();

		foreach ( self::orders() as $order ) {
			foreach ( $order->get_items() as $item ) {
				if ( ! $item instanceof \WC_Order_Item_Product ) {
					continue;
				}

				$status = Artwork_Record::status( $item );

				if ( ! $status->awaits_customer() && ! $status->allows_production() && Artwork_Record::current_file( $item ) ) {
					$ours[] = array( $order, $item, $status );
				}
			}
		}

		if ( array() === $ours ) {
			return;
		}

		printf( '<h3>%s</h3>', esc_html__( 'With us', 'colourpix-core' ) );

		echo '<table class="woocommerce-orders-table shop_table"><tbody>';

		foreach ( $ours as $row ) {
			list( $order, $item, $status ) = $row;

			printf(
				'<tr><td><a href="%1$s">#%2$s</a></td><td>%3$s</td><td><span class="cpx-chip %4$s"><i class="cpx-chip__dot"></i>%5$s</span></td></tr>',
				esc_url( $order->get_view_order_url() ),
				esc_html( $order->get_order_number() ),
				esc_html( $item->get_name() ),
				esc_attr( $status->chip_class() ),
				esc_html( $status->label() )
			);
		}

		echo '</tbody></table>';
	}

	/* ---------------------------------------------------------------
	   Quotes
	   --------------------------------------------------------------- */

	/**
	 * The quotes tab.
	 */
	public static function render_quotes(): void {
		$quotes = self::customer_quotes();

		if ( array() === $quotes ) {
			self::notice(
				'neutral',
				__( 'No quotes here yet', 'colourpix-core' ),
				__( 'Quotes you request while signed in appear here.', 'colourpix-core' )
			);

			/*
			 * Quotes requested without signing in are deliberately not
			 * matched by email address. Showing them to whoever later
			 * registers that address would make account creation a way to
			 * read someone else's pricing.
			 */
			printf(
				'<p class="cpx-field__hint">%s</p>',
				esc_html__( 'Requested a quote without signing in? It is reachable from the link in your confirmation email.', 'colourpix-core' )
			);

			printf(
				'<p><a class="cpx-btn cpx-btn--primary" href="%1$s">%2$s</a></p>',
				esc_url( home_url( '/quote/' ) ),
				esc_html__( 'Request a quote', 'colourpix-core' )
			);

			return;
		}

		echo '<table class="woocommerce-orders-table shop_table"><thead><tr>';
		printf( '<th>%s</th>', esc_html__( 'Reference', 'colourpix-core' ) );
		printf( '<th>%s</th>', esc_html__( 'Status', 'colourpix-core' ) );
		printf( '<th>%s</th>', esc_html__( 'Total', 'colourpix-core' ) );
		printf( '<th>%s</th>', esc_html__( 'Valid until', 'colourpix-core' ) );
		echo '<th></th></tr></thead><tbody>';

		foreach ( $quotes as $post ) {
			self::render_quote_row( $post );
		}

		echo '</tbody></table>';
	}

	/**
	 * One quote row.
	 *
	 * @param \WP_Post $post Quote post.
	 */
	private static function render_quote_row( \WP_Post $post ): void {
		$quote_id  = $post->ID;
		$status    = Quote::effective_status( $quote_id );
		$reference = Quote::reference( $quote_id );
		$total     = Quote::total( $quote_id );
		$valid     = (int) get_post_meta( $quote_id, Quote::META_VALID_UNTIL, true );

		echo '<tr>';

		printf( '<td>%s</td>', esc_html( $reference ) );

		printf(
			'<td><span class="cpx-chip %1$s"><i class="cpx-chip__dot"></i>%2$s</span></td>',
			esc_attr( $status->chip_class() ),
			esc_html( $status->label() )
		);

		printf(
			'<td>%s</td>',
			$total > 0.0
				? esc_html( wp_strip_all_tags( wc_price( $total, array( 'currency' => Quote::currency( $quote_id ) ) ) ) )
				: '&mdash;'
		);

		printf(
			'<td>%s</td>',
			$valid > 0 ? esc_html( wp_date( (string) get_option( 'date_format' ), $valid ) ) : '&mdash;'
		);

		/*
		 * Only offer "accept" where it would actually work. The guard would
		 * refuse otherwise, and a button that fails is worse than no button.
		 */
		$can_accept = Quote_Status::Quoted === $status && Quote::is_approved( $quote_id );

		printf(
			'<td><a class="cpx-btn %1$s cpx-btn--sm" href="%2$s">%3$s</a></td>',
			$can_accept ? 'cpx-btn--primary' : 'cpx-btn--secondary',
			esc_url( Quote_Token::url( $quote_id, $reference ) ),
			esc_html( $can_accept ? __( 'View and accept', 'colourpix-core' ) : __( 'View', 'colourpix-core' ) )
		);

		echo '</tr>';
	}

	/**
	 * This customer's quotes.
	 *
	 * Matched on the stored customer ID only. See render_quotes() for why
	 * email is deliberately not used.
	 *
	 * @return array<int,\WP_Post>
	 */
	private static function customer_quotes(): array {
		$user_id = get_current_user_id();

		if ( $user_id <= 0 ) {
			return array();
		}

		$posts = get_posts(
			array(
				'post_type'      => Quote::POST_TYPE,
				'post_status'    => Quote_Status::all_values(),
				'posts_per_page' => 50,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
				'meta_key'       => Quote::META_CUSTOMER_ID,
				'meta_value'     => (string) $user_id,
			)
		);

		return array_values( array_filter( $posts, static fn( $p ): bool => $p instanceof \WP_Post ) );
	}

	/**
	 * A notice.
	 *
	 * @param string $variant Variant.
	 * @param string $title   Title.
	 * @param string $body    Body.
	 */
	private static function notice( string $variant, string $title, string $body ): void {
		printf(
			'<div class="cpx-notice cpx-notice--%1$s"><div><strong>%2$s</strong>%3$s</div></div>',
			esc_attr( $variant ),
			esc_html( $title ),
			esc_html( $body )
		);
	}
}
