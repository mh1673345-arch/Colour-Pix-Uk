<?php
/**
 * Quote submission validation.
 *
 * Carries over the discipline from `src/server/enquiryValidation.ts`, which
 * the audit singled out as worth preserving: strict length bounds, email
 * syntax, honeypot detection, and — the important one — slug allowlist
 * verification against the real datasets rather than mere sanitisation.
 *
 * Two deliberate departures from the original, both from audit finding F3:
 * quantity was `string` capped at 50 characters and dimensions were `string`
 * capped at 80. Free text cannot be priced, tiered, or validated against a
 * production limit, so both are structured here.
 *
 * Pure: no superglobals, no side effects. The form handler does the reading;
 * this does the deciding, which is what makes it testable.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Quotes;

use Colourpix\Core\Products\Product_Schema;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates and normalises a submitted quote enquiry.
 */
final class Quote_Validator {

	public const MAX_NAME     = 120;
	public const MAX_EMAIL    = 150;
	public const MAX_PHONE    = 30;
	public const MAX_COMPANY  = 120;
	public const MAX_NOTES    = 3000;
	public const MAX_QUANTITY = 10000000;

	/** Largest dimension we will accept in millimetres before refusing outright. */
	public const MAX_DIMENSION_MM = 5000.0;

	/**
	 * Validate a submission.
	 *
	 * @param array<string,mixed> $input Raw input, already unslashed.
	 * @return array{ok:bool,spam:bool,errors:array<string,string>,contact:array<string,mixed>,specification:array<string,mixed>}
	 */
	public static function validate( array $input ): array {
		$errors = array();

		/*
		 * Honeypot first. A bot that filled it gets a successful-looking
		 * response and nothing is stored — telling it that it was detected
		 * only helps it try again differently.
		 */
		$honeypot = isset( $input['_hp'] ) ? trim( (string) $input['_hp'] ) : '';

		if ( '' !== $honeypot ) {
			return self::result( false, true, array(), array(), array() );
		}

		// Name.
		$name = isset( $input['name'] ) ? trim( (string) $input['name'] ) : '';

		if ( '' === $name ) {
			$errors['name'] = __( 'Tell us your name so we know who we are quoting.', 'colourpix-core' );
		} elseif ( mb_strlen( $name ) < 2 ) {
			$errors['name'] = __( 'That name looks too short.', 'colourpix-core' );
		} elseif ( mb_strlen( $name ) > self::MAX_NAME ) {
			$errors['name'] = __( 'That name is longer than we can store.', 'colourpix-core' );
		}

		// Email.
		$email = isset( $input['email'] ) ? trim( (string) $input['email'] ) : '';

		if ( '' === $email ) {
			$errors['email'] = __( 'We need an email address to send the quote to.', 'colourpix-core' );
		} elseif ( mb_strlen( $email ) > self::MAX_EMAIL ) {
			$errors['email'] = __( 'That email address is longer than we can store.', 'colourpix-core' );
		} elseif ( ! is_email( $email ) ) {
			$errors['email'] = __( 'That does not look like a working email address.', 'colourpix-core' );
		}

		// Phone — optional, but if given it should be usable.
		$phone = isset( $input['phone'] ) ? trim( (string) $input['phone'] ) : '';

		if ( '' !== $phone ) {
			if ( mb_strlen( $phone ) > self::MAX_PHONE ) {
				$errors['phone'] = __( 'That phone number is longer than we can store.', 'colourpix-core' );
			} elseif ( preg_match_all( '/\d/', $phone ) < 7 ) {
				$errors['phone'] = __( 'Enter a full phone number, or leave this blank — we will reply by email.', 'colourpix-core' );
			}
		}

		// Company — optional.
		$company = isset( $input['company'] ) ? trim( (string) $input['company'] ) : '';

		if ( mb_strlen( $company ) > self::MAX_COMPANY ) {
			$errors['company'] = __( 'That company name is longer than we can store.', 'colourpix-core' );
		}

		/*
		 * Format and industry are checked against the real catalogue, not
		 * merely sanitised. Sanitising turns "<script>" into "script"; it
		 * does not stop a value that is then reflected into an internal
		 * notification email as though it were a product we make.
		 */
		$format = isset( $input['format'] ) ? sanitize_key( (string) $input['format'] ) : '';

		if ( '' !== $format && ! in_array( $format, self::allowed_formats(), true ) ) {
			$errors['format'] = __( 'Choose one of the packaging formats listed.', 'colourpix-core' );
		}

		$industry = isset( $input['industry'] ) ? sanitize_key( (string) $input['industry'] ) : '';

		if ( '' !== $industry && ! in_array( $industry, self::allowed_industries(), true ) ) {
			$errors['industry'] = __( 'Choose one of the applications listed.', 'colourpix-core' );
		}

		// Quantity — structured, replacing the old free-text field.
		$quantity_raw = $input['quantity'] ?? '';
		$quantity     = is_numeric( $quantity_raw ) ? (int) $quantity_raw : 0;

		if ( $quantity <= 0 ) {
			$errors['quantity'] = __( 'How many units do you need? An estimate is fine.', 'colourpix-core' );
		} elseif ( $quantity > self::MAX_QUANTITY ) {
			$errors['quantity'] = __( 'That is a larger run than we can quote online — tell us about it in the notes and we will come back to you.', 'colourpix-core' );
		}

		// Dimensions — structured, and stored canonically in millimetres.
		$unit   = isset( $input['unit'] ) && 'in' === $input['unit'] ? 'in' : 'mm';
		$factor = 'in' === $unit ? 25.4 : 1.0;

		$dimensions = array();
		$any_given  = false;

		foreach ( array( 'width', 'depth', 'height' ) as $axis ) {
			$raw = $input[ $axis ] ?? '';

			if ( '' === $raw || ! is_numeric( $raw ) ) {
				$dimensions[ $axis . '_mm' ] = 0.0;
				continue;
			}

			$any_given = true;
			$mm        = round( (float) $raw * $factor, 2 );

			if ( $mm <= 0.0 ) {
				$errors['dimensions'] = __( 'Dimensions need to be positive numbers.', 'colourpix-core' );
			} elseif ( $mm > self::MAX_DIMENSION_MM ) {
				$errors['dimensions'] = __( 'That is larger than anything we produce. Check the unit you selected.', 'colourpix-core' );
			}

			$dimensions[ $axis . '_mm' ] = $mm;
		}

		/*
		 * Partial dimensions are worse than none: a box with a width and a
		 * height but no depth cannot be costed, and guessing the missing one
		 * is exactly the kind of silent repair this project avoids.
		 */
		if ( $any_given ) {
			foreach ( array( 'width', 'depth', 'height' ) as $axis ) {
				if ( $dimensions[ $axis . '_mm' ] <= 0.0 ) {
					$errors['dimensions'] = __( 'Give all three dimensions, or leave them all blank and describe what you need in the notes.', 'colourpix-core' );
					break;
				}
			}
		}

		// Notes.
		$notes = isset( $input['notes'] ) ? trim( (string) $input['notes'] ) : '';

		if ( mb_strlen( $notes ) > self::MAX_NOTES ) {
			$errors['notes'] = sprintf(
				/* translators: %s: character limit */
				__( 'Please keep the details under %s characters.', 'colourpix-core' ),
				number_format_i18n( self::MAX_NOTES )
			);
		}

		// Something has to describe the job.
		if ( '' === $format && '' === $industry && '' === $notes && ! $any_given ) {
			$errors['notes'] = __( 'Tell us what you need made — pick a format, or describe it here.', 'colourpix-core' );
		}

		if ( array() !== $errors ) {
			return self::result( false, false, $errors, array(), array() );
		}

		return self::result(
			true,
			false,
			array(),
			array(
				'name'    => sanitize_text_field( $name ),
				'email'   => sanitize_email( $email ),
				'phone'   => sanitize_text_field( $phone ),
				'company' => sanitize_text_field( $company ),
			),
			array(
				'format'     => $format,
				'industry'   => $industry,
				'quantity'   => $quantity,
				'dimensions' => $dimensions,
				'unit_shown' => $unit,
				'notes'      => sanitize_textarea_field( $notes ),
			)
		);
	}

	/**
	 * Packaging format slugs we actually offer, plus an escape hatch.
	 *
	 * Read from the product categories under the shop, so the allowlist
	 * cannot drift away from the catalogue the way a hardcoded list would.
	 *
	 * @return array<int,string>
	 */
	public static function allowed_formats(): array {
		$slugs = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'fields'     => 'slugs',
			)
		);

		$slugs = is_array( $slugs ) ? array_map( 'strval', $slugs ) : array();

		$slugs[] = 'other';
		$slugs[] = 'not-sure';

		return array_values( array_unique( $slugs ) );
	}

	/**
	 * Industry slugs, from the migrated content.
	 *
	 * @return array<int,string>
	 */
	public static function allowed_industries(): array {
		$slugs = get_posts(
			array(
				'post_type'      => Product_Schema::POST_TYPE_INDUSTRY,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		$names = array();

		foreach ( $slugs as $id ) {
			$post = get_post( (int) $id );

			if ( $post instanceof \WP_Post ) {
				$names[] = $post->post_name;
			}
		}

		$names[] = 'other';

		return array_values( array_unique( $names ) );
	}

	/**
	 * Shape the result.
	 *
	 * @param bool                  $ok            Whether it validated.
	 * @param bool                  $spam          Whether the honeypot caught it.
	 * @param array<string,string>  $errors        Field errors.
	 * @param array<string,mixed>   $contact       Clean contact details.
	 * @param array<string,mixed>   $specification Clean specification.
	 * @return array{ok:bool,spam:bool,errors:array<string,string>,contact:array<string,mixed>,specification:array<string,mixed>}
	 */
	private static function result( bool $ok, bool $spam, array $errors, array $contact, array $specification ): array {
		return array(
			'ok'            => $ok,
			'spam'          => $spam,
			'errors'        => $errors,
			'contact'       => $contact,
			'specification' => $specification,
		);
	}
}
