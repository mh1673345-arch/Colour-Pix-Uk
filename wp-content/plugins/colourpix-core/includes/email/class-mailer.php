<?php
/**
 * Transactional email.
 *
 * A thin, honest wrapper over wp_mail. Deliberately not built on WC_Email:
 * quotes are not orders, and half the mail here has no order to hang off, so
 * a single consistent sender is clearer than two systems that look alike.
 *
 * The one trap this class exists to avoid: `wp_mail_content_type` is a global
 * filter. Adding it and leaving it attached turns every other plugin's
 * plain-text mail into raw HTML in the recipient's client. It is attached
 * immediately before a send and removed immediately after, including when the
 * send throws.
 *
 * Delivery infrastructure is U9. This composes and hands off to wp_mail; what
 * carries it — SMTP, a relay, a provider — is not settled, and on a default
 * PHP mail() host a good proportion of this will land in spam.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Email;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Composes and sends.
 */
final class Mailer {

	public const OPTION_INTERNAL = 'colourpix_notification_email';

	/*
	 * Design tokens, as literals. Email clients do not support custom
	 * properties, so these mirror docs/phase-2/01-brand-direction.md by hand.
	 * If the palette changes there, it changes here too.
	 */
	private const PAPER    = '#FAF8F3';
	private const CARD     = '#FFFFFF';
	private const INK      = '#1A1917';
	private const INK_SOFT = '#46443F';
	private const MUTED    = '#6E6B63';
	private const LINE     = '#E4DFD4';
	private const ACCENT   = '#3F6B52';

	/**
	 * Where internal notifications go.
	 */
	public static function internal_recipient(): string {
		$configured = (string) get_option( self::OPTION_INTERNAL, '' );

		if ( '' !== $configured && is_email( $configured ) ) {
			return $configured;
		}

		return (string) get_option( 'admin_email' );
	}

	/**
	 * Send an HTML email.
	 *
	 * @param string              $to      Recipient.
	 * @param string              $subject Subject line.
	 * @param string              $body    Inner HTML, already escaped.
	 * @param array<string,mixed> $args    Optional 'preheader' and 'reply_to'.
	 */
	public static function send( string $to, string $subject, string $body, array $args = array() ): bool {
		if ( '' === $to || ! is_email( $to ) ) {
			return false;
		}

		/*
		 * Never send while installing or importing. A migration that fires a
		 * few hundred status-change emails is a bad afternoon for everyone.
		 */
		if ( wp_installing() || ( defined( 'WP_IMPORTING' ) && WP_IMPORTING ) ) {
			return false;
		}

		$headers = array();

		if ( ! empty( $args['reply_to'] ) && is_email( (string) $args['reply_to'] ) ) {
			$headers[] = 'Reply-To: ' . $args['reply_to'];
		}

		$html = self::wrap( $subject, $body, (string) ( $args['preheader'] ?? '' ) );

		$filter = static fn(): string => 'text/html';

		add_filter( 'wp_mail_content_type', $filter );

		try {
			$sent = wp_mail( $to, $subject, $html, $headers );
		} finally {
			// Always, including on an exception. A leaked content type is
			// somebody else's bug report.
			remove_filter( 'wp_mail_content_type', $filter );
		}

		return (bool) $sent;
	}

	/**
	 * The shared template.
	 *
	 * Table-based and inline-styled, because email clients are email clients.
	 * Kept plain on purpose: no images, no web fonts, nothing that needs
	 * loading before the message makes sense.
	 *
	 * @param string $subject   Used as the visible heading context.
	 * @param string $body      Inner HTML.
	 * @param string $preheader Short line shown in inbox previews.
	 */
	private static function wrap( string $subject, string $body, string $preheader = '' ): string {
		$site = get_bloginfo( 'name' );

		$hidden_preheader = '' !== $preheader
			? sprintf(
				'<div style="display:none;max-height:0;overflow:hidden;opacity:0">%s</div>',
				esc_html( $preheader )
			)
			: '';

		return sprintf(
			'<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>%1$s</title></head>'
			. '<body style="margin:0;padding:0;background:%2$s;">'
			. '%3$s'
			. '<table role="presentation" width="100%%" cellpadding="0" cellspacing="0" style="background:%2$s;padding:32px 16px">'
			. '<tr><td align="center">'
			. '<table role="presentation" width="100%%" cellpadding="0" cellspacing="0" style="max-width:580px;background:%4$s;border:1px solid %5$s;border-radius:8px">'
			. '<tr><td style="padding:24px 28px;border-bottom:1px solid %5$s">'
			. '<span style="font-family:Georgia,serif;font-size:18px;font-weight:600;color:%6$s">%7$s</span>'
			. '</td></tr>'
			. '<tr><td style="padding:28px;font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.6;color:%8$s">'
			. '%9$s'
			. '</td></tr>'
			. '</table>'
			. '<p style="max-width:580px;margin:16px auto 0;font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:12px;color:%10$s;text-align:left">%11$s</p>'
			. '</td></tr></table></body></html>',
			esc_html( $subject ),
			self::PAPER,
			$hidden_preheader,
			self::CARD,
			self::LINE,
			self::INK,
			esc_html( $site ),
			self::INK_SOFT,
			$body,
			self::MUTED,
			esc_html( $site )
		);
	}

	/**
	 * A heading.
	 *
	 * @param string $text Heading text.
	 */
	public static function heading( string $text ): string {
		return sprintf(
			'<h1 style="margin:0 0 12px;font-family:Georgia,serif;font-size:22px;font-weight:600;color:%1$s">%2$s</h1>',
			self::INK,
			esc_html( $text )
		);
	}

	/**
	 * A paragraph.
	 *
	 * @param string $text Paragraph text.
	 */
	public static function paragraph( string $text ): string {
		return sprintf( '<p style="margin:0 0 14px">%s</p>', esc_html( $text ) );
	}

	/**
	 * A call to action.
	 *
	 * Always accompanied by the raw URL beneath it — plenty of corporate mail
	 * clients strip or rewrite links, and a customer who cannot click still
	 * needs to be able to get there.
	 *
	 * @param string $url   Destination.
	 * @param string $label Button label.
	 */
	public static function button( string $url, string $label ): string {
		return sprintf(
			'<p style="margin:0 0 8px"><a href="%1$s" style="display:inline-block;background:%2$s;color:%3$s;'
			. 'text-decoration:none;padding:12px 20px;border-radius:8px;font-weight:600">%4$s</a></p>'
			. '<p style="margin:0 0 18px;font-size:12px;color:%5$s;word-break:break-all">%1$s</p>',
			esc_url( $url ),
			self::ACCENT,
			self::PAPER,
			esc_html( $label ),
			self::MUTED
		);
	}

	/**
	 * A definition table.
	 *
	 * @param array<string,string> $rows Label to value.
	 */
	public static function table( array $rows ): string {
		if ( array() === $rows ) {
			return '';
		}

		$html = sprintf(
			'<table role="presentation" width="100%%" cellpadding="0" cellspacing="0" style="margin:0 0 18px;border:1px solid %s;border-radius:6px">',
			self::LINE
		);

		foreach ( $rows as $label => $value ) {
			$html .= sprintf(
				'<tr><td style="padding:9px 12px;border-bottom:1px solid %1$s;color:%2$s;width:40%%">%3$s</td>'
				. '<td style="padding:9px 12px;border-bottom:1px solid %1$s">%4$s</td></tr>',
				self::LINE,
				self::MUTED,
				esc_html( (string) $label ),
				esc_html( $value )
			);
		}

		return $html . '</table>';
	}

	/**
	 * A bulleted list.
	 *
	 * @param array<int,string> $items Items.
	 */
	public static function list_items( array $items ): string {
		if ( array() === $items ) {
			return '';
		}

		$html = '<ul style="margin:0 0 18px;padding-left:20px">';

		foreach ( $items as $item ) {
			$html .= sprintf( '<li style="margin-bottom:6px">%s</li>', esc_html( (string) $item ) );
		}

		return $html . '</ul>';
	}

	/**
	 * A quiet note.
	 *
	 * @param string $text Note text.
	 */
	public static function note( string $text ): string {
		return sprintf(
			'<p style="margin:18px 0 0;padding-top:14px;border-top:1px solid %1$s;font-size:13px;color:%2$s">%3$s</p>',
			self::LINE,
			self::MUTED,
			esc_html( $text )
		);
	}
}
