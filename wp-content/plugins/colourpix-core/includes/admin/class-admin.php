<?php
/**
 * Admin bootstrap.
 *
 * Everything behind the counter: the artwork review queue and the quote
 * pricing screens. One capability gates the lot — `manage_woocommerce` —
 * because approving artwork for production and committing to a price are both
 * decisions with money attached.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Admin;

use Colourpix\Core\Artwork\Artwork_Status;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the admin surface.
 */
final class Admin {

	public const CAPABILITY = 'manage_woocommerce';
	public const MENU_SLUG  = 'colourpix';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_head', array( self::class, 'styles' ) );

		Artwork_Queue::register();
		Quote_Admin::register();

		// The product panel only makes sense where WooCommerce supplies the
		// product editor to hang it on.
		if ( class_exists( 'WooCommerce' ) ) {
			Product_Admin::register();
		}
	}

	/**
	 * Menu.
	 */
	public static function menu(): void {
		$pending = Artwork_Queue::pending_count();

		$label = __( 'Colourpix', 'colourpix-core' );

		if ( $pending > 0 ) {
			$label .= sprintf(
				' <span class="awaiting-mod"><span class="pending-count">%d</span></span>',
				$pending
			);
		}

		add_menu_page(
			__( 'Colourpix', 'colourpix-core' ),
			$label,
			self::CAPABILITY,
			self::MENU_SLUG,
			array( Artwork_Queue::class, 'render' ),
			'dashicons-archive',
			56
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Artwork', 'colourpix-core' ),
			__( 'Artwork', 'colourpix-core' ),
			self::CAPABILITY,
			self::MENU_SLUG,
			array( Artwork_Queue::class, 'render' )
		);
	}

	/**
	 * A little styling, inline.
	 *
	 * Not worth an asset file and a cache-busting dance for this much CSS.
	 */
	public static function styles(): void {
		$screen = get_current_screen();

		if ( ! $screen instanceof \WP_Screen ) {
			return;
		}

		$relevant = str_contains( $screen->id, self::MENU_SLUG )
			|| 'cpx_quote' === $screen->post_type
			|| 'product' === $screen->post_type;

		if ( ! $relevant ) {
			return;
		}

		?>
		<style>
			.cpx-admin-card { background: #fff; border: 1px solid #dcdcde; border-radius: 4px; padding: 16px; margin-bottom: 16px; }
			.cpx-admin-card h2 { margin-top: 0; }
			.cpx-admin-chip { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: 12px; font-weight: 600; border: 1px solid; }
			.cpx-admin-chip--ok { background: #edf7ed; color: #1e4620; border-color: #a7d7a9; }
			.cpx-admin-chip--info { background: #e9eff2; color: #2c4654; border-color: #a3bccb; }
			.cpx-admin-chip--attention { background: #fcf3e6; color: #6b4415; border-color: #e0bd8a; }
			.cpx-admin-chip--problem { background: #fbeae7; color: #71241a; border-color: #e3a79c; }
			.cpx-admin-chip--neutral { background: #f0f0f1; color: #3c434a; border-color: #c3c4c7; }
			.cpx-admin-meta { color: #646970; font-size: 12px; }
			.cpx-admin-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-top: 10px; }
			.cpx-admin-faults textarea { width: 100%; font-family: Consolas, Monaco, monospace; font-size: 12px; }
			.cpx-admin-warn { border-left: 4px solid #d63638; padding-left: 12px; }
			.cpx-lines th { text-align: left; }
			.cpx-lines input[type="text"] { width: 100%; }
			.cpx-lines input[type="number"] { width: 110px; }
		</style>
		<?php
	}

	/**
	 * Chip markup for an artwork status.
	 *
	 * @param Artwork_Status $status Status.
	 */
	public static function artwork_chip( Artwork_Status $status ): string {
		$variant = str_replace( 'cpx-chip--', '', $status->chip_class() );

		return sprintf(
			'<span class="cpx-admin-chip cpx-admin-chip--%1$s">%2$s</span>',
			esc_attr( $variant ),
			esc_html( $status->label() )
		);
	}

	/**
	 * Verify a nonce for an admin action, or stop.
	 *
	 * @param string $action Action name.
	 */
	public static function check( string $action ): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'colourpix-core' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( $action );
	}

	/**
	 * Redirect back with a message.
	 *
	 * @param string $url     Where to go.
	 * @param string $notice  Message key.
	 * @param string $detail  Optional detail to show.
	 */
	public static function redirect( string $url, string $notice, string $detail = '' ): void {
		$args = array( 'cpx_notice' => $notice );

		if ( '' !== $detail ) {
			$args['cpx_detail'] = rawurlencode( $detail );
		}

		wp_safe_redirect( add_query_arg( $args, $url ) );
		exit;
	}

	/**
	 * Print a notice carried through a redirect.
	 */
	public static function print_notice(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
		if ( ! isset( $_GET['cpx_notice'] ) ) {
			return;
		}

		$notice = sanitize_key( wp_unslash( $_GET['cpx_notice'] ) );
		$detail = isset( $_GET['cpx_detail'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['cpx_detail'] ) ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$messages = array(
			'preflight-started' => array( 'success', __( 'Marked as being checked.', 'colourpix-core' ) ),
			'changes-requested' => array( 'success', __( 'Changes requested. The customer can see the faults on their upload link.', 'colourpix-core' ) ),
			'approved'          => array( 'success', __( 'Approved for production. The lead time starts now.', 'colourpix-core' ) ),
			'priced'            => array( 'success', __( 'Prices saved. The quote is not issued until it is approved.', 'colourpix-core' ) ),
			'quote-approved'    => array( 'success', __( 'Quote approved. The customer can now accept it.', 'colourpix-core' ) ),
			'failed'            => array( 'error', __( 'That did not work.', 'colourpix-core' ) ),
		);

		if ( ! isset( $messages[ $notice ] ) ) {
			return;
		}

		list( $type, $text ) = $messages[ $notice ];

		if ( '' !== $detail ) {
			$text .= ' ' . $detail;
		}

		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $type ),
			esc_html( $text )
		);
	}
}
