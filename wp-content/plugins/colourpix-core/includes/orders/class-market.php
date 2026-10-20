<?php
/**
 * UK and US market.
 *
 * One store, market-aware presentation — Phase 1 section 5. The market is
 * captured onto an order at the point of sale and never re-derived, so an
 * order's currency cannot drift when a customer later switches market.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Orders;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The markets Colourpix serves.
 */
enum Market: string {

	case UK = 'uk';
	case US = 'us';

	public const COOKIE        = 'colourpix_market';
	public const ORDER_META    = '_cpx_market';
	public const USER_META     = 'colourpix_market';
	public const COOKIE_MAX_AGE = YEAR_IN_SECONDS;

	/**
	 * ISO currency code.
	 */
	public function currency(): string {
		return match ( $this ) {
			self::UK => 'GBP',
			self::US => 'USD',
		};
	}

	/**
	 * Measurement unit shown first.
	 *
	 * Display only. Dimensions are stored in millimetres regardless of
	 * market — see Pricing\Configuration.
	 */
	public function unit(): string {
		return match ( $this ) {
			self::UK => 'mm',
			self::US => 'in',
		};
	}

	/**
	 * Locale used for copy variants.
	 */
	public function locale(): string {
		return match ( $this ) {
			self::UK => 'en_GB',
			self::US => 'en_US',
		};
	}

	/**
	 * Suffix appended to document titles.
	 *
	 * Replaces the hardcoded "UK" the React project baked into every route
	 * title (audit finding F10).
	 */
	public function title_suffix(): string {
		return match ( $this ) {
			self::UK => __( 'Colourpix UK', 'colourpix-core' ),
			self::US => __( 'Colourpix US', 'colourpix-core' ),
		};
	}

	/**
	 * Human label.
	 */
	public function label(): string {
		return match ( $this ) {
			self::UK => __( 'United Kingdom', 'colourpix-core' ),
			self::US => __( 'United States', 'colourpix-core' ),
		};
	}

	/**
	 * Default market.
	 *
	 * UK, because dispatch origin and the verified trading entity are both
	 * unresolved (U1) and UK is the stated operating assumption. This is a
	 * default, not a lock: the customer can always change it, and the choice
	 * is shown rather than inferred silently.
	 */
	public static function default(): self {
		return self::UK;
	}

	/**
	 * The market in force for this request.
	 *
	 * Precedence: an explicit stored choice, then the logged-in customer's
	 * saved preference, then the default. Geolocation is deliberately not
	 * consulted — guessing a market from an IP address and then pricing in
	 * that currency is how a buyer ends up surprised at checkout.
	 */
	public static function current(): self {
		if ( isset( $_COOKIE[ self::COOKIE ] ) ) {
			$from_cookie = self::tryFrom( sanitize_key( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) );

			if ( null !== $from_cookie ) {
				return $from_cookie;
			}
		}

		if ( is_user_logged_in() ) {
			$stored = get_user_meta( get_current_user_id(), self::USER_META, true );

			if ( is_string( $stored ) ) {
				$from_user = self::tryFrom( $stored );

				if ( null !== $from_user ) {
					return $from_user;
				}
			}
		}

		return self::default();
	}

	/**
	 * Persist a market choice.
	 *
	 * Callers are responsible for confirming the switch with the customer
	 * when the basket is not empty, because every price restates — see
	 * docs/phase-2/03-ux-flows.md section 5.
	 */
	public function remember(): void {
		if ( ! headers_sent() ) {
			setcookie(
				self::COOKIE,
				$this->value,
				array(
					'expires'  => time() + self::COOKIE_MAX_AGE,
					'path'     => COOKIEPATH ? COOKIEPATH : '/',
					'domain'   => COOKIE_DOMAIN,
					'secure'   => is_ssl(),
					'httponly' => false,
					'samesite' => 'Lax',
				)
			);
		}

		if ( is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), self::USER_META, $this->value );
		}
	}

	/**
	 * The market an order was placed in.
	 *
	 * Falls back to the default only when an order predates market capture.
	 * It never falls back to the visitor's current market, which would make
	 * a historical order appear to change currency.
	 *
	 * @param \WC_Order|int $order Order or order ID.
	 */
	public static function for_order( $order ): self {
		/*
		 * Order CRUD, not post meta. Under High-Performance Order Storage an
		 * order is not a post, so get_post_meta() would read the postmeta
		 * table against an ID belonging to something else entirely and return
		 * nothing — silently, making every order look like the default
		 * market. HPOS has been the default for new WooCommerce installs
		 * since 8.2.
		 */
		$order = $order instanceof \WC_Order ? $order : wc_get_order( (int) $order );

		if ( ! $order instanceof \WC_Order ) {
			return self::default();
		}

		$stored = $order->get_meta( self::ORDER_META, true );

		if ( is_string( $stored ) ) {
			$market = self::tryFrom( $stored );

			if ( null !== $market ) {
				return $market;
			}
		}

		return self::default();
	}

	/**
	 * Capture the market onto an order at checkout.
	 *
	 * Untyped for the same reason as the cart callbacks: this is a WordPress
	 * hook, and strict_types would turn a loosely-typed order ID into a fatal
	 * at checkout.
	 *
	 * @param mixed $order_id Order ID.
	 */
	public static function capture_on_order( $order_id ): void {
		$order = wc_get_order( (int) $order_id );

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$order->update_meta_data( self::ORDER_META, self::current()->value );
		$order->save();
	}

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'woocommerce_checkout_update_order_meta', array( self::class, 'capture_on_order' ) );
		add_action( 'template_redirect', array( self::class, 'maybe_switch' ) );
	}

	/** Query arg carrying a requested switch. */
	public const ARG_SWITCH = 'cpx_market';

	/** Query arg marking a switch the customer has confirmed. */
	public const ARG_CONFIRM = 'cpx_market_confirm';

	/** Query arg asking the interface to show the confirmation prompt. */
	public const ARG_PENDING = 'cpx_market_pending';

	private const NONCE = 'cpx_market_switch';

	/**
	 * A URL that switches market.
	 *
	 * @param self $to        Target market.
	 * @param bool $confirmed Whether the customer has accepted that prices restate.
	 */
	public static function switch_url( self $to, bool $confirmed = false ): string {
		$args = array(
			self::ARG_SWITCH => $to->value,
			'_wpnonce'       => wp_create_nonce( self::NONCE ),
		);

		if ( $confirmed ) {
			$args[ self::ARG_CONFIRM ] = '1';
		}

		return add_query_arg( $args, self::current_url() );
	}

	/**
	 * The market whose switch is awaiting confirmation, if any.
	 */
	public static function pending_switch(): ?self {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only; the switch itself is nonce-checked.
		if ( ! isset( $_GET[ self::ARG_PENDING ] ) ) {
			return null;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return self::tryFrom( sanitize_key( wp_unslash( $_GET[ self::ARG_PENDING ] ) ) );
	}

	/**
	 * Handle a requested market switch.
	 *
	 * Runs on template_redirect: late enough that the cart is loaded, early
	 * enough to set a cookie and redirect before any output.
	 *
	 * Switching with items in the basket asks first. Every price restates on
	 * a market change (docs/phase-2/03-ux-flows.md section 5), and a basket
	 * that silently changes currency and totals between one page and the next
	 * is how a customer stops trusting the number at checkout.
	 */
	public static function maybe_switch(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified immediately below.
		if ( ! isset( $_GET[ self::ARG_SWITCH ] ) ) {
			return;
		}

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified above.
		$requested = self::tryFrom( sanitize_key( wp_unslash( $_GET[ self::ARG_SWITCH ] ) ) );

		if ( null === $requested ) {
			return;
		}

		$clean = remove_query_arg(
			array( self::ARG_SWITCH, self::ARG_CONFIRM, self::ARG_PENDING, '_wpnonce' ),
			self::current_url()
		);

		if ( $requested === self::current() ) {
			wp_safe_redirect( $clean );
			exit;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified above.
		$confirmed = isset( $_GET[ self::ARG_CONFIRM ] );

		if ( ! $confirmed && self::cart_has_items() ) {
			wp_safe_redirect( add_query_arg( self::ARG_PENDING, $requested->value, $clean ) );
			exit;
		}

		$requested->remember();

		wp_safe_redirect( $clean );
		exit;
	}

	/**
	 * Is there anything in the basket to reprice?
	 */
	public static function cart_has_items(): bool {
		if ( ! function_exists( 'WC' ) ) {
			return false;
		}

		$cart = WC()->cart;

		return $cart instanceof \WC_Cart && ! $cart->is_empty();
	}

	/**
	 * The current request's URL, for building switch links against.
	 */
	private static function current_url(): string {
		$requested = isset( $_SERVER['REQUEST_URI'] )
			? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) )
			: '/';

		return home_url( $requested );
	}
}
