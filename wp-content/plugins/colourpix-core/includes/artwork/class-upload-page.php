<?php
/**
 * The tokenised upload page.
 *
 * /artwork/upload/<token>/
 *
 * Reached from the order confirmation email. No account required, because the
 * person holding the print-ready file is often a designer who is not the
 * account holder — requiring a login would simply stall the order.
 *
 * The token authorises uploading to one order line and nothing else. It never
 * grants read access to any file, including the one just uploaded.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Artwork;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rewrite rule, form handling and rendering for the upload page.
 */
final class Upload_Page {

	public const QUERY_VAR = 'cpx_artwork_token';
	private const NONCE    = 'cpx_artwork_upload';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'init', array( self::class, 'add_rewrite' ) );
		add_filter( 'query_vars', array( self::class, 'add_query_var' ) );
		add_action( 'template_redirect', array( self::class, 'maybe_render' ) );
	}

	/**
	 * /artwork/upload/<token>/
	 */
	public static function add_rewrite(): void {
		add_rewrite_rule(
			'^artwork/upload/([^/]+)/?$',
			'index.php?' . self::QUERY_VAR . '=$matches[1]',
			'top'
		);
	}

	/**
	 * @param array<int,string> $vars Query vars.
	 * @return array<int,string>
	 */
	public static function add_query_var( $vars ): array {
		$vars = is_array( $vars ) ? $vars : array();

		$vars[] = self::QUERY_VAR;

		return $vars;
	}

	/**
	 * Render the page, handling a submission first.
	 */
	public static function maybe_render(): void {
		$token = get_query_var( self::QUERY_VAR );

		if ( ! is_string( $token ) || '' === $token ) {
			return;
		}

		// Never let an upload link be cached or indexed.
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );

		$scope = Upload_Token::verify( $token );

		if ( null === $scope ) {
			self::render_page( null, null, new \WP_Error(
				'colourpix_link_invalid',
				__( 'This upload link has expired or is not valid. Ask us for a fresh one and we will send it straight over.', 'colourpix-core' )
			) );
			exit;
		}

		$item = Artwork_Record::item( $scope['line'] );

		if ( null === $item || (int) $item->get_order_id() !== $scope['order'] ) {
			self::render_page( null, null, new \WP_Error(
				'colourpix_link_invalid',
				__( 'This upload link no longer matches an order. Ask us for a fresh one.', 'colourpix-core' )
			) );
			exit;
		}

		$result = null;

		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			$result = self::handle_submission( $item, $token );
		}

		self::render_page( $item, $token, $result );
		exit;
	}

	/**
	 * Validate and store a submitted file.
	 *
	 * @param \WC_Order_Item_Product $item  Order item.
	 * @param string                 $token Token from the URL.
	 * @return \WP_Error|true
	 */
	private static function handle_submission( \WC_Order_Item_Product $item, string $token ) {
		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

		/*
		 * The token authorises the upload; the nonce is CSRF protection for
		 * this particular form. Both are required — a token pasted into a
		 * third-party page should not be able to post on the visitor's
		 * behalf.
		 */
		if ( ! wp_verify_nonce( $nonce, self::NONCE . '_' . $token ) ) {
			return new \WP_Error(
				'colourpix_stale_form',
				__( 'That form had gone stale. Please choose your file and try again.', 'colourpix-core' )
			);
		}

		if ( ! isset( $_FILES['artwork'] ) || ! is_array( $_FILES['artwork'] ) ) {
			return new \WP_Error( 'colourpix_no_file', __( 'Choose a file to upload.', 'colourpix-core' ) );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated field by field in Storage.
		$file  = wp_unslash( $_FILES['artwork'] );
		$order = (int) $item->get_order_id();

		$stored = Storage::store( $file, 'o' . $order );

		if ( is_wp_error( $stored ) ) {
			return $stored;
		}

		$recorded = Status_Service::record_upload( $item, $stored );

		if ( is_wp_error( $recorded ) ) {
			// Do not leave an orphan on disk if the state machine refused it.
			Storage::delete( (string) $stored['path'] );

			return $recorded;
		}

		return true;
	}

	/**
	 * Render.
	 *
	 * @param \WC_Order_Item_Product|null $item   Order item, if the link resolved.
	 * @param string|null                 $token  Token, for the form action.
	 * @param \WP_Error|true|null         $result Outcome of a submission.
	 */
	private static function render_page( ?\WC_Order_Item_Product $item, ?string $token, $result ): void {
		self::chrome( 'header' );

		echo '<main id="wp--skip-link--target" class="wp-block-group" style="max-width:720px;margin:0 auto;padding:48px 16px">';

		printf(
			'<h1 class="wp-block-heading">%s</h1>',
			esc_html__( 'Send us your artwork', 'colourpix-core' )
		);

		if ( is_wp_error( $result ) ) {
			printf(
				'<div class="cpx-notice cpx-notice--problem" role="alert"><span aria-hidden="true">!</span><div><strong>%s</strong>%s</div></div>',
				esc_html__( 'That did not work', 'colourpix-core' ),
				esc_html( $result->get_error_message() )
			);
		}

		if ( null === $item ) {
			echo '</main>';
			self::chrome( 'footer' );
			return;
		}

		$status = Artwork_Record::status( $item );

		if ( true === $result ) {
			printf(
				'<div class="cpx-notice cpx-notice--ok" role="status"><span aria-hidden="true">✓</span><div><strong>%s</strong>%s</div></div>',
				esc_html__( 'Received, not yet checked', 'colourpix-core' ),
				esc_html__( 'Your file is stored. It has not been reviewed yet, and production has not started. We will check resolution, bleed, colour mode and embedded fonts, then come back to you.', 'colourpix-core' )
			);
		}

		self::render_order_summary( $item );

		$faults = Artwork_Record::faults( $item );

		if ( array() !== $faults && Artwork_Status::Changes_Requested === $status ) {
			echo '<div class="cpx-notice cpx-notice--attention"><span aria-hidden="true">!</span><div>';
			printf( '<strong>%s</strong>', esc_html__( 'Changes needed before we can print', 'colourpix-core' ) );
			echo '<ul>';

			foreach ( $faults as $fault ) {
				printf( '<li>%s</li>', esc_html( $fault ) );
			}

			echo '</ul></div></div>';
		}

		if ( $status->awaits_customer() ) {
			self::render_form( $token, $status );
		} else {
			printf(
				'<div class="cpx-notice cpx-notice--info"><span aria-hidden="true">i</span><div><strong>%s</strong>%s</div></div>',
				esc_html( $status->label() ),
				esc_html( $status->description() )
			);
		}

		echo '</main>';

		self::chrome( 'footer' );
	}

	/**
	 * Site header or footer, whichever template system the theme uses.
	 *
	 * get_header() and get_footer() look for header.php and footer.php, which
	 * a block theme does not have — the page would render with no site chrome
	 * at all. Block template parts come first, with the classic functions as
	 * the fallback so the page still works under a classic theme.
	 *
	 * @param string $part 'header' or 'footer'.
	 */
	private static function chrome( string $part ): void {
		if ( wp_is_block_theme() && function_exists( 'block_template_part' ) ) {
			if ( 'header' === $part ) {
				echo '<!DOCTYPE html><html ' . get_language_attributes() . '><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><meta name="viewport" content="width=device-width, initial-scale=1">';
				wp_head();
				echo '</head><body ' . wp_kses_post( get_block_wrapper_attributes() ) . '>';
				wp_body_open();
				block_template_part( 'header' );
				return;
			}

			block_template_part( 'footer' );
			wp_footer();
			echo '</body></html>';
			return;
		}

		if ( 'header' === $part ) {
			get_header();
			return;
		}

		get_footer();
	}

	/**
	 * What the file is for, so the uploader knows they have the right order.
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 */
	private static function render_order_summary( \WC_Order_Item_Product $item ): void {
		$order = $item->get_order();

		echo '<div class="cpx-tablewrap"><table class="cpx-spec"><tbody>';

		if ( $order instanceof \WC_Order ) {
			printf(
				'<tr><th>%s</th><td>%s</td></tr>',
				esc_html__( 'Order', 'colourpix-core' ),
				esc_html( $order->get_order_number() )
			);
		}

		printf(
			'<tr><th>%s</th><td>%s</td></tr>',
			esc_html__( 'Item', 'colourpix-core' ),
			esc_html( $item->get_name() )
		);

		echo '</tbody></table></div>';
	}

	/**
	 * The upload form.
	 *
	 * @param string|null    $token  Token for the action URL.
	 * @param Artwork_Status $status Current status.
	 */
	private static function render_form( ?string $token, Artwork_Status $status ): void {
		$accepted = array_keys( Storage::accepted_types() );

		echo '<form method="post" enctype="multipart/form-data" class="cpx-dropzone" style="margin-top:24px">';

		wp_nonce_field( self::NONCE . '_' . (string) $token );

		printf(
			'<h2>%s</h2>',
			esc_html(
				Artwork_Status::Changes_Requested === $status
					? __( 'Upload a corrected file', 'colourpix-core' )
					: __( 'Upload your print-ready file', 'colourpix-core' )
			)
		);

		printf(
			'<p>%s</p>',
			esc_html(
				sprintf(
					/* translators: 1: accepted formats, 2: maximum size */
					__( '%1$s, up to %2$s.', 'colourpix-core' ),
					strtoupper( implode( ', ', $accepted ) ),
					size_format( Storage::max_bytes() )
				)
			)
		);

		printf(
			'<p><input type="file" name="artwork" required accept="%s"></p>',
			esc_attr( '.' . implode( ',.', $accepted ) )
		);

		printf(
			'<p><button type="submit" class="cpx-btn cpx-btn--primary">%s</button></p>',
			esc_html__( 'Send artwork', 'colourpix-core' )
		);

		printf(
			'<p class="cpx-field__hint">%s</p>',
			esc_html__( 'Production starts after we have checked your artwork and you have approved it — not when the file arrives.', 'colourpix-core' )
		);

		echo '</form>';
	}
}
