<?php
/**
 * Content migration.
 *
 * The 22 industry records are the one genuine content asset in the React
 * project (docs/phase-2/00-repo-audit-findings.md section B), so they
 * transfer rather than being rewritten. Slugs are preserved exactly: they are
 * the only SEO continuity available, since the old site used HashRouter and
 * has no indexable URLs to redirect.
 *
 * Two things this deliberately does NOT do:
 *
 *  - It does not publish. Twelve of the 22 records assert turnaround times,
 *    food-contact certification, recyclability or regulatory compliance, none
 *    of it evidenced. Phase 1 section 5 forbids publishing unverified claims,
 *    so everything lands as a draft with its claims listed.
 *  - It does not import the imagery. Every image is third-party stock showing
 *    other companies' packaging (audit finding F2). The URLs are recorded as
 *    placeholders so the photography brief is not lost, but nothing is pulled
 *    into the media library and no featured image is set.
 *
 * @package Colourpix\Core
 */

declare( strict_types = 1 );

namespace Colourpix\Core\Cli;

use Colourpix\Core\Products\Product_Schema;
use WP_CLI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `wp colourpix migrate ...`
 */
final class Migrate {

	public const META_PLACEHOLDER_HERO    = '_cpx_placeholder_hero';
	public const META_PLACEHOLDER_GALLERY = '_cpx_placeholder_gallery';
	public const META_UNVERIFIED_CLAIMS   = '_cpx_unverified_claims';
	public const META_SOURCE              = '_cpx_migrated_from';

	/**
	 * Register.
	 */
	public static function register(): void {
		WP_CLI::add_command( 'colourpix migrate industries', array( self::class, 'industries' ) );
	}

	/**
	 * Import the 22 industry pages and their 4 group terms.
	 *
	 * Idempotent: re-running updates the existing posts by slug rather than
	 * creating duplicates. Editorial changes made in WordPress WILL be
	 * overwritten by a re-run, so once editors start work, stop running this.
	 *
	 * ## OPTIONS
	 *
	 * [--publish]
	 * : Publish rather than draft. Only once the claims in each record have
	 * : been verified against docs/phase-2/intake/09-claims-verification-checklist.md.
	 *
	 * [--dry-run]
	 * : Report what would happen and change nothing.
	 *
	 * ## EXAMPLES
	 *
	 *     wp colourpix migrate industries --dry-run
	 *     wp colourpix migrate industries
	 *
	 * @param array<int,string>    $args       Positional args.
	 * @param array<string,string> $assoc_args Flags.
	 */
	public static function industries( array $args, array $assoc_args ): void {
		unset( $args );

		$dry_run = isset( $assoc_args['dry-run'] );
		$publish = isset( $assoc_args['publish'] );

		$data = self::read_dataset();

		if ( $publish ) {
			WP_CLI::warning( 'Publishing directly. Every claim in these records should already be evidenced.' );
		}

		$terms = self::ensure_groups( $data['groups'], $dry_run );

		$created = 0;
		$updated = 0;
		$claimed = array();
		$rows    = array();

		foreach ( $data['industries'] as $record ) {
			$existing = get_page_by_path( $record['slug'], OBJECT, Product_Schema::POST_TYPE_INDUSTRY );
			$action   = $existing instanceof \WP_Post ? 'update' : 'create';

			if ( 'create' === $action ) {
				++$created;
			} else {
				++$updated;
			}

			$claim_count = count( $record['claims'] );

			if ( $claim_count > 0 ) {
				$claimed[] = $record['slug'];
			}

			$rows[] = array(
				'slug'   => $record['slug'],
				'group'  => $record['group'],
				'action' => $dry_run ? $action . ' (dry run)' : $action,
				'claims' => $claim_count,
			);

			if ( $dry_run ) {
				continue;
			}

			self::upsert( $record, $terms, $publish );
		}

		WP_CLI\Utils\format_items( 'table', $rows, array( 'slug', 'group', 'action', 'claims' ) );

		WP_CLI::success(
			sprintf(
				'%d industries: %d created, %d updated, in %d groups.',
				count( $data['industries'] ),
				$created,
				$updated,
				count( $data['groups'] )
			)
		);

		if ( ! $publish ) {
			WP_CLI::log( '' );
			WP_CLI::log( 'Imported as DRAFTS. Nothing is publicly visible yet.' );
		}

		if ( array() !== $claimed ) {
			WP_CLI::log( '' );
			WP_CLI::warning(
				sprintf(
					'%d records contain claims needing evidence before publication:',
					count( $claimed )
				)
			);
			WP_CLI::log( '  ' . implode( ', ', $claimed ) );
			WP_CLI::log( '  Cross-reference docs/phase-2/intake/09-claims-verification-checklist.md' );
		}

		WP_CLI::log( '' );
		WP_CLI::log( 'No imagery was imported: the source images are third-party stock. Each record' );
		WP_CLI::log( 'keeps its original URLs in meta so the photography brief survives (U2, U10).' );
	}

	/**
	 * Read and sanity-check the generated dataset.
	 *
	 * @return array{groups:array<int,string>,industries:array<int,array<string,mixed>>}
	 */
	private static function read_dataset(): array {
		$path = \Colourpix\Core\PLUGIN_DIR . 'migrations/industries.json';

		if ( ! is_readable( $path ) ) {
			WP_CLI::error( 'migrations/industries.json is missing. Generate it with: node tools/extract-industries.mjs' );
		}

		$decoded = json_decode( (string) file_get_contents( $path ), true );

		if ( ! is_array( $decoded ) || empty( $decoded['industries'] ) || ! is_array( $decoded['industries'] ) ) {
			WP_CLI::error( 'migrations/industries.json is not readable as expected. Re-generate it.' );
		}

		$groups = isset( $decoded['groups'] ) && is_array( $decoded['groups'] ) ? $decoded['groups'] : array();

		return array(
			'groups'     => array_values( array_map( 'strval', $groups ) ),
			'industries' => $decoded['industries'],
		);
	}

	/**
	 * Create the four sector terms.
	 *
	 * @param array<int,string> $groups  Group names.
	 * @param bool              $dry_run Whether to change anything.
	 * @return array<string,int> Group name to term ID.
	 */
	private static function ensure_groups( array $groups, bool $dry_run ): array {
		$ids = array();

		foreach ( $groups as $group ) {
			$existing = get_term_by( 'name', $group, Product_Schema::TAXONOMY_GROUP );

			if ( $existing instanceof \WP_Term ) {
				$ids[ $group ] = $existing->term_id;
				continue;
			}

			if ( $dry_run ) {
				$ids[ $group ] = 0;
				continue;
			}

			$created = wp_insert_term( $group, Product_Schema::TAXONOMY_GROUP );

			if ( is_wp_error( $created ) ) {
				WP_CLI::warning( sprintf( 'Could not create group "%s": %s', $group, $created->get_error_message() ) );
				$ids[ $group ] = 0;
				continue;
			}

			$ids[ $group ] = (int) $created['term_id'];
		}

		return $ids;
	}

	/**
	 * Create or update one industry.
	 *
	 * @param array<string,mixed> $record  Industry record.
	 * @param array<string,int>   $terms   Group name to term ID.
	 * @param bool                $publish Whether to publish.
	 */
	private static function upsert( array $record, array $terms, bool $publish ): void {
		$slug     = (string) $record['slug'];
		$existing = get_page_by_path( $slug, OBJECT, Product_Schema::POST_TYPE_INDUSTRY );

		$postarr = array(
			'post_type'    => Product_Schema::POST_TYPE_INDUSTRY,
			'post_name'    => $slug,
			'post_title'   => (string) $record['name'],
			'post_excerpt' => (string) $record['tagline'],
			'post_content' => self::build_content( $record ),
			'post_status'  => $publish ? 'publish' : 'draft',
		);

		if ( $existing instanceof \WP_Post ) {
			$postarr['ID'] = $existing->ID;
			$post_id       = (int) wp_update_post( $postarr, true );
		} else {
			$post_id = (int) wp_insert_post( $postarr, true );
		}

		if ( $post_id <= 0 ) {
			WP_CLI::warning( sprintf( 'Could not save %s.', $slug ) );
			return;
		}

		$group = (string) $record['group'];

		if ( ! empty( $terms[ $group ] ) ) {
			wp_set_object_terms( $post_id, array( (int) $terms[ $group ] ), Product_Schema::TAXONOMY_GROUP );
		}

		$images = isset( $record['placeholder_images'] ) && is_array( $record['placeholder_images'] )
			? $record['placeholder_images']
			: array();

		update_post_meta( $post_id, self::META_PLACEHOLDER_HERO, (string) ( $images['hero'] ?? '' ) );
		update_post_meta( $post_id, self::META_PLACEHOLDER_GALLERY, isset( $images['gallery'] ) && is_array( $images['gallery'] ) ? $images['gallery'] : array() );
		update_post_meta( $post_id, self::META_UNVERIFIED_CLAIMS, is_array( $record['claims'] ) ? $record['claims'] : array() );
		update_post_meta( $post_id, self::META_SOURCE, 'src/data/industries.ts' );
	}

	/**
	 * Build block content from a record.
	 *
	 * @param array<string,mixed> $record Industry record.
	 */
	private static function build_content( array $record ): string {
		$blocks = array();

		$blocks[] = sprintf(
			"<!-- wp:paragraph {\"fontSize\":\"body-l\"} -->\n<p class=\"has-body-l-font-size\">%s</p>\n<!-- /wp:paragraph -->",
			esc_html( (string) $record['description'] )
		);

		$features = isset( $record['features'] ) && is_array( $record['features'] ) ? $record['features'] : array();

		if ( array() !== $features ) {
			$blocks[] = sprintf(
				"<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">%s</h2>\n<!-- /wp:heading -->",
				esc_html__( 'What matters for this application', 'colourpix-core' )
			);

			foreach ( $features as $feature ) {
				if ( ! is_array( $feature ) ) {
					continue;
				}

				$blocks[] = sprintf(
					"<!-- wp:heading {\"level\":3,\"fontSize\":\"title-m\"} -->\n<h3 class=\"wp-block-heading has-title-m-font-size\">%s</h3>\n<!-- /wp:heading -->",
					esc_html( (string) ( $feature['title'] ?? '' ) )
				);

				$blocks[] = sprintf(
					"<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->",
					esc_html( (string) ( $feature['desc'] ?? '' ) )
				);
			}
		}

		$specs = isset( $record['specs'] ) && is_array( $record['specs'] ) ? $record['specs'] : array();

		if ( array() !== $specs ) {
			$blocks[] = sprintf(
				"<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">%s</h2>\n<!-- /wp:heading -->",
				esc_html__( 'Materials and options', 'colourpix-core' )
			);

			$items = '';

			foreach ( $specs as $spec ) {
				$items .= sprintf(
					"<!-- wp:list-item -->\n<li>%s</li>\n<!-- /wp:list-item -->\n",
					esc_html( (string) $spec )
				);
			}

			$blocks[] = sprintf(
				"<!-- wp:list -->\n<ul class=\"wp-block-list\">\n%s</ul>\n<!-- /wp:list -->",
				$items
			);
		}

		return implode( "\n\n", $blocks );
	}
}
