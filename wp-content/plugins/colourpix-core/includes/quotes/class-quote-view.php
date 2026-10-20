<?php
/**
 * The customer-facing quote view.
 *
 * /quote/<reference>/?k=<token>
 *
 * Viewable without an account. An expired quote stays viewable — the customer
 * needs to read what they were offered in order to ask for a refresh — but
 * the accept control is gone, not merely disabled with a hopeful message.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Quotes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rewrite, submission handling and rendering for a quote.
 */
final class Quote_View {

	public const QUERY_VAR = 'cpx_quote_ref';
	private const NONCE    = 'cpx_quote_decision';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'init', array( self::class, 'add_rewrite' ) );
		add_filter( 'query_vars', array( self::class, 'add_query_var' ) );
		add_action( 'template_redirect', array( self::class, 'maybe_render' ) );
	}

	/**
	 * /quote/<reference>/
	 *
	 * Deliberately narrow, so it cannot swallow the /quote/ request form
	 * itself — the pattern requires the CPX-Q- prefix.
	 */
	public static function add_rewrite(): void {
		add_rewrite_rule(
			'^quote/(' . Quote_Reference::PREFIX . '[A-Za-z0-9-]+)/?$',
			'index.php?' . self::QUERY_VAR . '=$matches[1]',
			'top'
		);
	}

	/**
	 * @param mixed $vars Query vars.
	 * @return array<int,string>
	 */
	public static function add_query_var( $vars ): array {
		$vars = is_array( $vars ) ? $vars : array();

		$vars[] = self::QUERY_VAR;

		return $vars;
	}

	/**
	 * Render, handling a decision first.
	 */
	public static function maybe_render(): void {
		$reference = get_query_var( self::QUERY_VAR );

		if ( ! is_string( $reference ) || '' === $reference ) {
			return;
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );

		$post = Quote::find_by_reference( $reference );

		if ( ! $post instanceof \WP_Post ) {
			self::render( null, new \WP_Error(
				'colourpix_quote_missing',
				__( 'We could not find that quote. Check the link in your email, or get in touch and we will resend it.', 'colourpix-core' )
			) );
			exit;
		}

		$quote_id = $post->ID;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the token IS the credential here.
		$token = isset( $_GET['k'] ) ? sanitize_text_field( wp_unslash( $_GET['k'] ) ) : '';

		if ( ! Quote_Token::can_view( $quote_id, $token ) ) {
			/*
			 * Same message as "not found". Whether a given reference exists
			 * is not something an unauthenticated caller should be able to
			 * determine by trying references.
			 */
			self::render( null, new \WP_Error(
				'colourpix_quote_missing',
				__( 'We could not find that quote. Check the link in your email, or get in touch and we will resend it.', 'colourpix-core' )
			) );
			exit;
		}

		$result = null;

		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			$result = self::handle_decision( $quote_id );
		}

		self::render( $quote_id, $result );
		exit;
	}

	/**
	 * Handle accept or decline.
	 *
	 * @param int $quote_id Quote post ID.
	 * @return \WP_Error|array{accepted:bool,order_id:int}|true|null
	 */
	private static function handle_decision( int $quote_id ) {
		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE . '_' . $quote_id ) ) {
			return new \WP_Error(
				'colourpix_stale_form',
				__( 'That page had been open a while. We have reloaded it — please check the quote and try again.', 'colourpix-core' )
			);
		}

		$decision = isset( $_POST['cpx_decision'] ) ? sanitize_key( wp_unslash( $_POST['cpx_decision'] ) ) : '';

		if ( 'decline' === $decision ) {
			$reason = isset( $_POST['cpx_reason'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cpx_reason'] ) ) : '';

			return Acceptance_Guard::decline( $quote_id, $reason );
		}

		if ( 'accept' !== $decision ) {
			return null;
		}

		$order_id = Acceptance_Guard::accept( $quote_id );

		if ( is_wp_error( $order_id ) ) {
			return $order_id;
		}

		return array(
			'accepted' => true,
			'order_id' => (int) $order_id,
		);
	}

	/**
	 * Render the page.
	 *
	 * @param int|null $quote_id Quote post ID, or null when unavailable.
	 * @param mixed    $result   Outcome of a decision.
	 */
	private static function render( ?int $quote_id, $result ): void {
		self::chrome( 'header' );

		echo '<main id="wp--skip-link--target" class="wp-block-group" style="max-width:760px;margin:0 auto;padding:48px 16px">';

		if ( null === $quote_id ) {
			printf( '<h1 class="wp-block-heading">%s</h1>', esc_html__( 'Quote', 'colourpix-core' ) );

			if ( is_wp_error( $result ) ) {
				self::notice( 'problem', __( 'We could not open that quote', 'colourpix-core' ), $result->get_error_message() );
			}

			echo '</main>';
			self::chrome( 'footer' );
			return;
		}

		$reference = Quote::reference( $quote_id );
		$status    = Quote::effective_status( $quote_id );

		printf(
			'<p class="cpx-label">%s</p><h1 class="wp-block-heading">%s</h1>',
			esc_html__( 'Your quote', 'colourpix-core' ),
			esc_html( $reference )
		);

		printf(
			'<p><span class="cpx-chip %1$s"><i class="cpx-chip__dot"></i>%2$s</span></p>',
			esc_attr( $status->chip_class() ),
			esc_html( $status->label() )
		);

		if ( is_wp_error( $result ) ) {
			self::notice( 'problem', __( 'We could not do that', 'colourpix-core' ), $result->get_error_message() );
		}

		if ( is_array( $result ) && ! empty( $result['accepted'] ) ) {
			self::notice(
				'ok',
				__( 'Accepted — thank you', 'colourpix-core' ),
				__( 'We have raised an order against this quote at the price shown. We will be in touch about artwork and payment.', 'colourpix-core' )
			);
		}

		if ( true === $result ) {
			self::notice(
				'neutral',
				__( 'Declined', 'colourpix-core' ),
				__( 'Thank you for letting us know. If anything changes, the specification is on file and we can re-quote quickly.', 'colourpix-core' )
			);
		}

		self::render_lines( $quote_id );
		self::render_validity( $quote_id, $status );

		if ( Quote_Status::Quoted === $status && Quote::is_approved( $quote_id ) ) {
			self::render_decision_form( $quote_id );
		} elseif ( Quote_Status::Expired === $status ) {
			self::notice(
				'attention',
				__( 'This quote has expired', 'colourpix-core' ),
				__( 'Prices move with board and freight costs, so we will not hold you to a number we can no longer stand behind. Ask us for an updated price — your specification is saved.', 'colourpix-core' )
			);
			/*
			 * The token travels with the reference. The form uses it to load
			 * the stored specification, and without it anyone could pre-fill
			 * from someone else's quote by guessing a reference — which is
			 * exactly the leak the reference being non-secret implies.
			 */
			printf(
				'<p><a class="cpx-btn cpx-btn--primary" href="%1$s">%2$s</a></p>',
				esc_url(
					add_query_arg(
						array(
							'requote' => rawurlencode( $reference ),
							'k'       => Quote_Token::issue( $quote_id ),
						),
						home_url( '/quote/' )
					)
				),
				esc_html__( 'Request an updated price', 'colourpix-core' )
			);
		}

		echo '</main>';

		self::chrome( 'footer' );
	}

	/**
	 * The quoted lines.
	 *
	 * @param int $quote_id Quote post ID.
	 */
	private static function render_lines( int $quote_id ): void {
		$lines = Quote::lines( $quote_id );

		if ( array() === $lines ) {
			self::notice(
				'info',
				__( 'Not priced yet', 'colourpix-core' ),
				__( 'We are still working this one out. You will get an email the moment it is ready.', 'colourpix-core' )
			);
			return;
		}

		$currency = Quote::currency( $quote_id );
		$args     = array( 'currency' => $currency );

		echo '<div class="cpx-tablewrap"><table class="cpx-spec"><tbody>';

		foreach ( $lines as $line ) {
			printf(
				'<tr><th>%1$s</th><td>%2$s</td></tr>',
				esc_html( (string) ( $line['description'] ?? '' ) ),
				esc_html( wp_strip_all_tags( wc_price( (float) ( $line['total'] ?? 0 ), $args ) ) )
			);
		}

		printf(
			'<tr><th>%1$s</th><td><strong>%2$s</strong></td></tr>',
			esc_html__( 'Total excluding tax', 'colourpix-core' ),
			esc_html( wp_strip_all_tags( wc_price( Quote::total( $quote_id ), $args ) ) )
		);

		echo '</tbody></table></div>';

		self::notice(
			'neutral',
			__( 'What is not included', 'colourpix-core' ),
			__( 'Delivery and tax are confirmed separately and are not in the figure above.', 'colourpix-core' )
		);
	}

	/**
	 * Validity.
	 *
	 * @param int          $quote_id Quote post ID.
	 * @param Quote_Status $status   Effective status.
	 */
	private static function render_validity( int $quote_id, Quote_Status $status ): void {
		$valid_until = (int) get_post_meta( $quote_id, Quote::META_VALID_UNTIL, true );

		if ( $valid_until <= 0 ) {
			return;
		}

		printf(
			'<p class="cpx-field__hint">%s</p>',
			esc_html(
				sprintf(
					/* translators: %s: date */
					Quote_Status::Expired === $status
						? __( 'This quote was valid until %s.', 'colourpix-core' )
						: __( 'This quote is valid until %s.', 'colourpix-core' ),
					wp_date( (string) get_option( 'date_format' ), $valid_until )
				)
			)
		);
	}

	/**
	 * Accept or decline.
	 *
	 * @param int $quote_id Quote post ID.
	 */
	private static function render_decision_form( int $quote_id ): void {
		echo '<form method="post" style="margin-top:24px;display:flex;flex-direction:column;gap:16px">';

		wp_nonce_field( self::NONCE . '_' . $quote_id );

		printf(
			'<p><button type="submit" name="cpx_decision" value="accept" class="cpx-btn cpx-btn--primary">%s</button></p>',
			esc_html__( 'Accept this quote', 'colourpix-core' )
		);

		printf(
			'<p class="cpx-field__hint">%s</p>',
			esc_html__( 'Accepting raises an order at the price above. Nothing is charged yet — we will confirm artwork and payment before anything is produced.', 'colourpix-core' )
		);

		echo '<details><summary>' . esc_html__( 'Not going ahead?', 'colourpix-core' ) . '</summary>';
		echo '<div class="cpx-field" style="margin-top:12px">';

		printf(
			'<label for="cpx-reason">%s</label>',
			esc_html__( 'Anything you can tell us (optional)', 'colourpix-core' )
		);

		echo '<textarea id="cpx-reason" name="cpx_reason" rows="3"></textarea>';
		echo '</div>';

		printf(
			'<p><button type="submit" name="cpx_decision" value="decline" class="cpx-btn cpx-btn--secondary">%s</button></p>',
			esc_html__( 'Decline this quote', 'colourpix-core' )
		);

		echo '</details>';
		echo '</form>';
	}

	/**
	 * A notice.
	 *
	 * @param string $variant Notice variant.
	 * @param string $title   Bold line.
	 * @param string $body    Body text.
	 */
	private static function notice( string $variant, string $title, string $body ): void {
		printf(
			'<div class="cpx-notice cpx-notice--%1$s" role="status"><div><strong>%2$s</strong>%3$s</div></div>',
			esc_attr( $variant ),
			esc_html( $title ),
			esc_html( $body )
		);
	}

	/**
	 * Site chrome, block theme or classic.
	 *
	 * @param string $part 'header' or 'footer'.
	 */
	private static function chrome( string $part ): void {
		if ( wp_is_block_theme() && function_exists( 'block_template_part' ) ) {
			if ( 'header' === $part ) {
				echo '<!DOCTYPE html><html ' . get_language_attributes() . '><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><meta name="viewport" content="width=device-width, initial-scale=1">';
				wp_head();
				echo '</head><body>';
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
}
