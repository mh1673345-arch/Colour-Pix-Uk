<?php
/**
 * Artwork delivery.
 *
 * The only way a stored file ever reaches anyone. Files live outside the web
 * root, or behind directory guards, so there is no URL that serves them —
 * this endpoint streams them after checking who is asking.
 *
 * Upload tokens are not accepted here. They authorise uploading to one order
 * line and nothing else; read access belongs to staff and to the customer who
 * placed the order.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Artwork;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Streams artwork to authorised users.
 */
final class Delivery {

	public const ACTION = 'colourpix_artwork';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'serve' ) );
		add_action( 'admin_post_nopriv_' . self::ACTION, array( self::class, 'deny' ) );
	}

	/**
	 * A download URL for an order line.
	 *
	 * Nonce-protected and per-user, so a URL copied out of one session does
	 * not work in someone else's.
	 *
	 * @param int    $item_id  Order item ID.
	 * @param string $revision Optional revision index.
	 */
	public static function url( int $item_id, string $revision = '' ): string {
		$args = array(
			'action'   => self::ACTION,
			'item'     => $item_id,
			'_wpnonce' => wp_create_nonce( self::ACTION . '_' . $item_id ),
		);

		if ( '' !== $revision ) {
			$args['revision'] = $revision;
		}

		return add_query_arg( $args, admin_url( 'admin-post.php' ) );
	}

	/**
	 * Logged-out requests get nothing and learn nothing.
	 */
	public static function deny(): void {
		self::refuse();
	}

	/**
	 * A download URL for a file attached to a quote.
	 *
	 * Quote attachments are not order lines, so they need their own route.
	 * Staff only: a quote's access token lets a customer view and accept it,
	 * and must not become a way to read files off the server.
	 *
	 * @param int $quote_id Quote post ID.
	 * @param int $index    Index into the quote's stored files.
	 */
	public static function quote_url( int $quote_id, int $index ): string {
		return add_query_arg(
			array(
				'action'   => self::ACTION,
				'quote'    => $quote_id,
				'index'    => $index,
				'_wpnonce' => wp_create_nonce( self::ACTION . '_q' . $quote_id ),
			),
			admin_url( 'admin-post.php' )
		);
	}

	/**
	 * Stream the file.
	 */
	public static function serve(): void {
		$quote_id = isset( $_GET['quote'] ) ? absint( $_GET['quote'] ) : 0;

		if ( $quote_id > 0 ) {
			self::serve_quote_file( $quote_id );
			return;
		}

		$item_id = isset( $_GET['item'] ) ? absint( $_GET['item'] ) : 0;
		$nonce   = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( $item_id <= 0 || ! wp_verify_nonce( $nonce, self::ACTION . '_' . $item_id ) ) {
			self::refuse();
		}

		$item = Artwork_Record::item( $item_id );

		if ( null === $item || ! Artwork_Record::user_can_read( $item ) ) {
			self::refuse();
		}

		$file = self::resolve_file( $item );

		if ( null === $file ) {
			self::refuse();
		}

		$path = Storage::absolute_path( (string) $file['path'] );

		if ( null === $path || ! is_readable( $path ) ) {
			self::refuse();
		}

		Artwork_Record::log( $item, 'downloaded', current_user_can( 'manage_woocommerce' ) ? 'staff' : 'customer' );

		self::stream( $path, (string) ( $file['original_name'] ?? 'artwork' ) );
	}

	/**
	 * Stream a file attached to a quote.
	 *
	 * Staff only, and no revision history — a quote attachment is whatever
	 * the customer sent with their enquiry.
	 *
	 * @param int $quote_id Quote post ID.
	 */
	private static function serve_quote_file( int $quote_id ): void {
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, self::ACTION . '_q' . $quote_id ) ) {
			self::refuse();
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			self::refuse();
		}

		$post = get_post( $quote_id );

		if ( ! $post instanceof \WP_Post || 'cpx_quote' !== $post->post_type ) {
			self::refuse();
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified above.
		$index = isset( $_GET['index'] ) ? absint( $_GET['index'] ) : 0;

		$files = get_post_meta( $quote_id, '_cpx_files', true );

		if ( ! is_array( $files ) || ! isset( $files[ $index ] ) || ! is_array( $files[ $index ] ) ) {
			self::refuse();
		}

		$file = $files[ $index ];
		$path = Storage::absolute_path( (string) ( $file['path'] ?? '' ) );

		if ( null === $path || ! is_readable( $path ) ) {
			self::refuse();
		}

		self::stream( $path, (string) ( $file['original_name'] ?? 'attachment' ) );
	}

	/**
	 * Which file was asked for — the current one, or a revision.
	 *
	 * @param \WC_Order_Item_Product $item Order item.
	 * @return array<string,mixed>|null
	 */
	private static function resolve_file( \WC_Order_Item_Product $item ): ?array {
		$revision = isset( $_GET['revision'] ) ? absint( $_GET['revision'] ) : -1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce verified by caller.

		if ( $revision < 0 ) {
			return Artwork_Record::current_file( $item );
		}

		$revisions = $item->get_meta( Artwork_Record::META_REVISION, true );

		if ( ! is_array( $revisions ) || ! isset( $revisions[ $revision ] ) || ! is_array( $revisions[ $revision ] ) ) {
			return null;
		}

		return $revisions[ $revision ];
	}

	/**
	 * Send the bytes.
	 *
	 * Always as an attachment with a generic content type. Serving a PDF or
	 * an image inline from the site's own origin invites the browser to
	 * render attacker-supplied content there; a download does not.
	 *
	 * @param string $path     Absolute path.
	 * @param string $filename Name to present to the browser.
	 */
	private static function stream( string $path, string $filename ): void {
		$size = (int) filesize( $path );

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		header( 'Content-Type: application/octet-stream' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		header( 'Content-Length: ' . $size );

		if ( function_exists( 'ob_get_level' ) ) {
			while ( ob_get_level() > 0 ) {
				ob_end_clean();
			}
		}

		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile

		exit;
	}

	/**
	 * One refusal for every failure mode.
	 *
	 * A missing file, a file belonging to someone else and a bad nonce are
	 * all answered identically, so the endpoint cannot be used to work out
	 * which orders exist or which have artwork.
	 */
	private static function refuse(): void {
		status_header( 404 );
		nocache_headers();

		wp_die(
			esc_html__( 'Not found.', 'colourpix-core' ),
			esc_html__( 'Not found', 'colourpix-core' ),
			array( 'response' => 404 )
		);
	}
}
