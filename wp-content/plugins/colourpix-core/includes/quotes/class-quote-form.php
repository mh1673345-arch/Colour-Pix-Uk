<?php
/**
 * The public quote request form.
 *
 * Shortcode: [colourpix_quote_form]
 *
 * Handles its own submission on template_redirect, then redirects on success
 * so a refresh cannot raise a second quote. On failure it falls through to
 * the page render with errors and the customer's input intact — a form that
 * throws away what someone typed is how an enquiry gets abandoned.
 *
 * Pre-fills from the query string, which is how the configurator's
 * unsupported path hands a configuration over without losing it, and how
 * industry pages carry their context. Every pre-filled value goes through the
 * same allowlist as a typed one.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Quotes;

use Colourpix\Core\Artwork\Storage;
use Colourpix\Core\Products\Product_Schema;
use Colourpix\Core\Rest\Rate_Limit;

// Quote, Quote_Token and Quote_Validator share this namespace.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders and processes the quote request form.
 */
final class Quote_Form {

	private const ACTION = 'cpx_quote_request';
	private const NONCE  = 'cpx_quote_request';

	/** Submissions permitted per client per hour. */
	private const RATE_LIMIT = 5;

	/** Most files one submission may carry. */
	private const MAX_FILES = 5;

	/**
	 * Errors from a failed submission, held for the render that follows.
	 *
	 * @var array<string,string>
	 */
	private static array $errors = array();

	/**
	 * The customer's input, so a failed submission does not lose it.
	 *
	 * @var array<string,mixed>
	 */
	private static array $old = array();

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_shortcode( 'colourpix_quote_form', array( self::class, 'render' ) );
		add_action( 'template_redirect', array( self::class, 'maybe_handle' ) );
	}

	/**
	 * Process a submission, if this request is one.
	 */
	public static function maybe_handle(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- presence check only; the nonce is verified immediately below.
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST[ self::ACTION ] ) ) {
			return;
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			self::$errors['form'] = __( 'That page had been open a while. Please check your details and send it again.', 'colourpix-core' );
			self::$old            = self::read_input();
			return;
		}

		if ( ! Rate_Limit::allow( 'quote-request', self::RATE_LIMIT, HOUR_IN_SECONDS ) ) {
			self::$errors['form'] = __( 'You have sent us several requests already. Give us a chance to reply to those first, or email us directly.', 'colourpix-core' );
			self::$old            = self::read_input();
			return;
		}

		$input  = self::read_input();
		$result = Quote_Validator::validate( $input );

		/*
		 * A honeypot hit gets the same confirmation a human would see, and
		 * nothing is stored. Telling a bot it was spotted only helps it try
		 * again differently.
		 */
		if ( $result['spam'] ) {
			self::redirect_to_thanks();
			return;
		}

		if ( ! $result['ok'] ) {
			self::$errors = $result['errors'];
			self::$old    = $input;
			return;
		}

		$files = self::store_attachments();

		if ( is_wp_error( $files ) ) {
			self::$errors['files'] = $files->get_error_message();
			self::$old             = $input;
			return;
		}

		$quote_id = Quote::create( $result['contact'], $result['specification'], $files );

		if ( is_wp_error( $quote_id ) ) {
			// Do not leave uploads orphaned on disk.
			foreach ( $files as $file ) {
				Storage::delete( (string) $file['path'] );
			}

			self::$errors['form'] = __( 'We could not save your request. Nothing you typed has been lost — please try again, or email hello@colourpix.com.', 'colourpix-core' );
			self::$old            = $input;
			return;
		}

		/*
		 * Straight to the quote's own page, which shows the reference the
		 * server issued. A confirmation with no reference is the tell-tale
		 * of a form that did not persist.
		 */
		wp_safe_redirect( Quote_Token::url( (int) $quote_id, Quote::reference( (int) $quote_id ) ) );
		exit;
	}

	/**
	 * Read the submitted fields.
	 *
	 * @return array<string,mixed>
	 */
	private static function read_input(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- caller verifies the nonce; this only reads.
		/*
		 * Every field here is a scalar. A request that posts an array where
		 * a string belongs is treated as empty rather than stringified into
		 * "Array" — nothing downstream should have to wonder.
		 */
		$get = static function ( string $key ): string {
			if ( ! isset( $_POST[ $key ] ) || ! is_scalar( $_POST[ $key ] ) ) {
				return '';
			}

			return (string) wp_unslash( $_POST[ $key ] );
		};

		$input = array(
			'name'     => $get( 'name' ),
			'email'    => $get( 'email' ),
			'phone'    => $get( 'phone' ),
			'company'  => $get( 'company' ),
			'format'   => $get( 'format' ),
			'industry' => $get( 'industry' ),
			'quantity' => $get( 'quantity' ),
			'width'    => $get( 'width' ),
			'depth'    => $get( 'depth' ),
			'height'   => $get( 'height' ),
			'unit'     => $get( 'unit' ),
			'notes'    => $get( 'notes' ),
			'_hp'      => $get( 'cpx_website' ),
		);
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		return $input;
	}

	/**
	 * Validate and store any attached files.
	 *
	 * @return array<int,array<string,mixed>>|\WP_Error
	 */
	private static function store_attachments() {
		if ( ! isset( $_FILES['files'] ) || ! is_array( $_FILES['files'] ) ) {
			return array();
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field validated in Storage.
		$raw = wp_unslash( $_FILES['files'] );

		if ( ! isset( $raw['name'] ) || ! is_array( $raw['name'] ) ) {
			return array();
		}

		$count = count( $raw['name'] );

		if ( $count > self::MAX_FILES ) {
			return new \WP_Error(
				'colourpix_too_many_files',
				sprintf(
					/* translators: %d: maximum number of files */
					__( 'Attach up to %d files. For anything bigger, send us a transfer link in the notes.', 'colourpix-core' ),
					self::MAX_FILES
				)
			);
		}

		$stored = array();

		for ( $i = 0; $i < $count; $i++ ) {
			$entry = array(
				'name'     => $raw['name'][ $i ] ?? '',
				'type'     => $raw['type'][ $i ] ?? '',
				'tmp_name' => $raw['tmp_name'][ $i ] ?? '',
				'error'    => $raw['error'][ $i ] ?? UPLOAD_ERR_NO_FILE,
				'size'     => $raw['size'][ $i ] ?? 0,
			);

			if ( UPLOAD_ERR_NO_FILE === (int) $entry['error'] ) {
				continue;
			}

			$result = Storage::store( $entry, 'q' );

			if ( is_wp_error( $result ) ) {
				// Roll back anything already written for this submission.
				foreach ( $stored as $done ) {
					Storage::delete( (string) $done['path'] );
				}

				return $result;
			}

			$stored[] = $result;
		}

		return $stored;
	}

	/**
	 * Send a honeypot submission somewhere harmless.
	 */
	private static function redirect_to_thanks(): void {
		wp_safe_redirect( add_query_arg( 'sent', '1', home_url( '/quote/' ) ) );
		exit;
	}

	/**
	 * Render the form.
	 *
	 * @return string
	 */
	public static function render(): string {
		ob_start();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only pre-fill, validated on submit.
		if ( isset( $_GET['sent'] ) ) {
			self::notice( 'ok', __( 'Thank you — that is with us', 'colourpix-core' ), __( 'We will come back to you shortly.', 'colourpix-core' ) );
		}

		if ( isset( self::$errors['form'] ) ) {
			self::notice( 'problem', __( 'We could not send that', 'colourpix-core' ), self::$errors['form'] );
		}

		$prefill = self::prefill();

		echo '<form method="post" enctype="multipart/form-data" class="cpx-quote-form" novalidate>';

		wp_nonce_field( self::NONCE );
		printf( '<input type="hidden" name="%s" value="1">', esc_attr( self::ACTION ) );

		/*
		 * Honeypot. Hidden from sight and from assistive technology, and
		 * named like something a bot would want to fill.
		 */
		echo '<div aria-hidden="true" style="position:absolute;left:-9999px" tabindex="-1">';
		echo '<label for="cpx-website">Website</label>';
		echo '<input type="text" id="cpx-website" name="cpx_website" tabindex="-1" autocomplete="off">';
		echo '</div>';

		self::fieldset_requirement( $prefill );
		self::fieldset_files();
		self::fieldset_contact( $prefill );

		printf(
			'<p><button type="submit" class="cpx-btn cpx-btn--primary">%s</button></p>',
			esc_html__( 'Request a quote', 'colourpix-core' )
		);

		printf(
			'<p class="cpx-field__hint">%s</p>',
			esc_html__( 'A person reads every one of these. No price is issued automatically.', 'colourpix-core' )
		);

		echo '</form>';

		return (string) ob_get_clean();
	}

	/**
	 * What they need made.
	 *
	 * @param array<string,string> $prefill Pre-filled values.
	 */
	private static function fieldset_requirement( array $prefill ): void {
		echo '<fieldset class="cpx-fieldset"><legend>' . esc_html__( 'What you need', 'colourpix-core' ) . '</legend>';

		// Format.
		echo '<div class="cpx-field">';
		printf( '<label for="cpx-format">%s</label>', esc_html__( 'Packaging format', 'colourpix-core' ) );
		echo '<select id="cpx-format" name="format">';
		printf( '<option value="">%s</option>', esc_html__( 'Not sure yet', 'colourpix-core' ) );

		foreach ( self::format_choices() as $slug => $label ) {
			printf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( $slug ),
				selected( $prefill['format'], $slug, false ),
				esc_html( $label )
			);
		}

		echo '</select>';
		self::field_error( 'format' );
		echo '</div>';

		// Industry.
		echo '<div class="cpx-field">';
		printf( '<label for="cpx-industry">%s</label>', esc_html__( 'What is it for?', 'colourpix-core' ) );
		echo '<select id="cpx-industry" name="industry">';
		printf( '<option value="">%s</option>', esc_html__( 'Choose an application', 'colourpix-core' ) );

		foreach ( self::industry_choices() as $slug => $label ) {
			printf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( $slug ),
				selected( $prefill['industry'], $slug, false ),
				esc_html( $label )
			);
		}

		printf(
			'<option value="other"%1$s>%2$s</option>',
			selected( $prefill['industry'], 'other', false ),
			esc_html__( 'Something else', 'colourpix-core' )
		);

		echo '</select>';
		self::field_error( 'industry' );
		echo '</div>';

		// Dimensions.
		printf( '<p class="cpx-label">%s</p>', esc_html__( 'Dimensions', 'colourpix-core' ) );
		echo '<div class="cpx-dims">';

		foreach ( array(
			'width'  => __( 'Width', 'colourpix-core' ),
			'depth'  => __( 'Depth', 'colourpix-core' ),
			'height' => __( 'Height', 'colourpix-core' ),
		) as $axis => $label ) {
			printf(
				'<div class="cpx-field"><label for="cpx-%1$s">%2$s</label>'
				. '<input type="number" id="cpx-%1$s" name="%1$s" inputmode="decimal" step="any" min="0" value="%3$s"></div>',
				esc_attr( $axis ),
				esc_html( $label ),
				esc_attr( $prefill[ $axis ] )
			);
		}

		echo '<div class="cpx-field"><label for="cpx-unit">' . esc_html__( 'Unit', 'colourpix-core' ) . '</label>';
		echo '<select id="cpx-unit" name="unit">';
		printf( '<option value="mm"%s>mm</option>', selected( $prefill['unit'], 'mm', false ) );
		printf( '<option value="in"%s>in</option>', selected( $prefill['unit'], 'in', false ) );
		echo '</select></div>';

		echo '</div>';
		self::field_error( 'dimensions' );

		printf(
			'<p class="cpx-field__hint">%s</p>',
			esc_html__( 'Internal dimensions. Leave blank if you are not sure yet and describe it below instead.', 'colourpix-core' )
		);

		// Quantity.
		echo '<div class="cpx-field">';
		printf( '<label for="cpx-quantity">%s</label>', esc_html__( 'Quantity', 'colourpix-core' ) );
		printf(
			'<input type="number" id="cpx-quantity" name="quantity" inputmode="numeric" step="1" min="1" value="%s">',
			esc_attr( $prefill['quantity'] )
		);
		printf(
			'<span class="cpx-field__hint">%s</span>',
			esc_html__( 'Units needed. An estimate is fine — we will quote break points around it.', 'colourpix-core' )
		);
		self::field_error( 'quantity' );
		echo '</div>';

		// Notes.
		echo '<div class="cpx-field">';
		printf( '<label for="cpx-notes">%s</label>', esc_html__( 'Specification details', 'colourpix-core' ) );
		printf(
			'<textarea id="cpx-notes" name="notes" rows="5" placeholder="%1$s">%2$s</textarea>',
			esc_attr__( 'Closure style, material, finishes, colour matching, inserts — anything you have already decided.', 'colourpix-core' ),
			esc_textarea( $prefill['notes'] )
		);
		self::field_error( 'notes' );
		echo '</div>';

		echo '</fieldset>';
	}

	/**
	 * Attachments.
	 */
	private static function fieldset_files(): void {
		$accepted = array_keys( Storage::accepted_types() );

		echo '<fieldset class="cpx-fieldset"><legend>' . esc_html__( 'Files (optional)', 'colourpix-core' ) . '</legend>';

		echo '<div class="cpx-field">';
		printf( '<label for="cpx-files">%s</label>', esc_html__( 'Artwork, die-lines or reference images', 'colourpix-core' ) );
		printf(
			'<input type="file" id="cpx-files" name="files[]" multiple accept="%s">',
			esc_attr( '.' . implode( ',.', $accepted ) )
		);
		printf(
			'<span class="cpx-field__hint">%s</span>',
			esc_html(
				sprintf(
					/* translators: 1: formats, 2: max files, 3: max size each */
					__( '%1$s. Up to %2$d files, %3$s each.', 'colourpix-core' ),
					strtoupper( implode( ', ', $accepted ) ),
					self::MAX_FILES,
					size_format( Storage::max_bytes() )
				)
			)
		);
		self::field_error( 'files' );
		echo '</div>';

		echo '</fieldset>';
	}

	/**
	 * Who they are.
	 *
	 * @param array<string,string> $prefill Pre-filled values.
	 */
	private static function fieldset_contact( array $prefill ): void {
		echo '<fieldset class="cpx-fieldset"><legend>' . esc_html__( 'You', 'colourpix-core' ) . '</legend>';

		$fields = array(
			'name'    => array( __( 'Full name', 'colourpix-core' ), 'text', 'name' ),
			'company' => array( __( 'Company', 'colourpix-core' ), 'text', 'organization' ),
			'email'   => array( __( 'Email', 'colourpix-core' ), 'email', 'email' ),
			'phone'   => array( __( 'Phone (optional)', 'colourpix-core' ), 'tel', 'tel' ),
		);

		foreach ( $fields as $key => list( $label, $type, $autocomplete ) ) {
			$has_error = isset( self::$errors[ $key ] );

			printf(
				'<div class="cpx-field%1$s"><label for="cpx-%2$s">%3$s</label>'
				. '<input type="%4$s" id="cpx-%2$s" name="%2$s" autocomplete="%5$s" value="%6$s"%7$s>',
				$has_error ? ' is-invalid' : '',
				esc_attr( $key ),
				esc_html( $label ),
				esc_attr( $type ),
				esc_attr( $autocomplete ),
				esc_attr( $prefill[ $key ] ),
				$has_error ? ' aria-describedby="cpx-' . esc_attr( $key ) . '-error"' : ''
			);

			self::field_error( $key );
			echo '</div>';
		}

		echo '</fieldset>';
	}

	/**
	 * Values to pre-fill, from a failed submission or the query string.
	 *
	 * @return array<string,string>
	 */
	private static function prefill(): array {
		$keys = array( 'name', 'email', 'phone', 'company', 'format', 'industry', 'quantity', 'width', 'depth', 'height', 'unit', 'notes' );

		$values = array();

		foreach ( $keys as $key ) {
			if ( isset( self::$old[ $key ] ) ) {
				$values[ $key ] = (string) self::$old[ $key ];
				continue;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only; re-validated on submit.
			$values[ $key ] = isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
		}

		/*
		 * The configurator sends ?product=<slug>; industry pages send
		 * ?industry=<slug>. Map the former onto the format field, and let
		 * the allowlist reject anything that is not real.
		 */
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only.
		if ( '' === $values['format'] && isset( $_GET['product'] ) ) {
			$values['format'] = sanitize_key( wp_unslash( $_GET['product'] ) );
		}

		$values = self::apply_requote( $values );

		if ( '' === $values['unit'] ) {
			$values['unit'] = 'mm';
		}

		return $values;
	}

	/**
	 * Carry a previous quote's specification into the form.
	 *
	 * Reached from the expired-quote page, which promises the specification
	 * is saved. It is — but only to someone holding the quote's token. The
	 * reference alone is not a credential: it gets printed on PDFs and
	 * forwarded around offices, so accepting it by itself would let anyone
	 * read a quantity, dimensions and project notes by guessing.
	 *
	 * Anything the customer has already typed wins over the stored values.
	 *
	 * @param array<string,string> $values Values gathered so far.
	 * @return array<string,string>
	 */
	private static function apply_requote( array $values ): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the token is the credential.
		if ( ! isset( $_GET['requote'], $_GET['k'] ) ) {
			return $values;
		}

		$reference = sanitize_text_field( rawurldecode( wp_unslash( $_GET['requote'] ) ) );
		$token     = sanitize_text_field( wp_unslash( $_GET['k'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$post = Quote::find_by_reference( $reference );

		if ( ! $post instanceof \WP_Post || ! Quote_Token::verify( $post->ID, $token ) ) {
			return $values;
		}

		$contact = get_post_meta( $post->ID, Quote::META_CONTACT, true );
		$spec    = get_post_meta( $post->ID, Quote::META_SPECIFICATION, true );

		$contact = is_array( $contact ) ? $contact : array();
		$spec    = is_array( $spec ) ? $spec : array();

		$dims = isset( $spec['dimensions'] ) && is_array( $spec['dimensions'] ) ? $spec['dimensions'] : array();

		$carried = array(
			'name'     => (string) ( $contact['name'] ?? '' ),
			'email'    => (string) ( $contact['email'] ?? '' ),
			'phone'    => (string) ( $contact['phone'] ?? '' ),
			'company'  => (string) ( $contact['company'] ?? '' ),
			'format'   => (string) ( $spec['format'] ?? '' ),
			'industry' => (string) ( $spec['industry'] ?? '' ),
			'quantity' => isset( $spec['quantity'] ) ? (string) (int) $spec['quantity'] : '',
			'notes'    => (string) ( $spec['notes'] ?? '' ),
			// Stored canonically in millimetres, so the form shows mm.
			'width'    => ! empty( $dims['width_mm'] ) ? (string) $dims['width_mm'] : '',
			'depth'    => ! empty( $dims['depth_mm'] ) ? (string) $dims['depth_mm'] : '',
			'height'   => ! empty( $dims['height_mm'] ) ? (string) $dims['height_mm'] : '',
			'unit'     => 'mm',
		);

		foreach ( $carried as $key => $value ) {
			if ( isset( $values[ $key ] ) && '' === $values[ $key ] && '' !== $value ) {
				$values[ $key ] = $value;
			}
		}

		return $values;
	}

	/**
	 * Format choices, label keyed by slug.
	 *
	 * @return array<string,string>
	 */
	private static function format_choices(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);

		$choices = array();

		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( $term instanceof \WP_Term ) {
					$choices[ $term->slug ] = $term->name;
				}
			}
		}

		return $choices;
	}

	/**
	 * Industry choices, label keyed by slug.
	 *
	 * @return array<string,string>
	 */
	private static function industry_choices(): array {
		$posts = get_posts(
			array(
				'post_type'      => Product_Schema::POST_TYPE_INDUSTRY,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		$choices = array();

		foreach ( $posts as $post ) {
			if ( $post instanceof \WP_Post ) {
				$choices[ $post->post_name ] = $post->post_title;
			}
		}

		return $choices;
	}

	/**
	 * Inline field error.
	 *
	 * @param string $key Field key.
	 */
	private static function field_error( string $key ): void {
		if ( ! isset( self::$errors[ $key ] ) ) {
			return;
		}

		printf(
			'<span class="cpx-field__error" id="cpx-%1$s-error"><span aria-hidden="true">✕</span><span>%2$s</span></span>',
			esc_attr( $key ),
			esc_html( self::$errors[ $key ] )
		);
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
			'<div class="cpx-notice cpx-notice--%1$s" role="status"><div><strong>%2$s</strong>%3$s</div></div>',
			esc_attr( $variant ),
			esc_html( $title ),
			esc_html( $body )
		);
	}
}
