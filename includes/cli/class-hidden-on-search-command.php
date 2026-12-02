<?php
/**
 * WP-CLI command that moves `hidden-on-search` posts to ElasticPress's exclude meta.
 *
 * @package PRC\Platform\Publication_Listing\CLI
 */

declare(strict_types=1);

namespace PRC\Platform\Publication_Listing\CLI;

use PRC\Platform\Publication_Listing\Query;
use WP_CLI;

if ( ! class_exists( 'WPCOM_VIP_CLI_Command' ) ) {
	return;
}

/**
 * Migrate the legacy `hidden-on-search` visibility term.
 */
class Hidden_On_Search_Command extends \WPCOM_VIP_CLI_Command {

	public const TERM = 'hidden-on-search';

	public const EP_META_KEY = 'ep_exclude_from_search';

	/**
	 * Register the command.
	 */
	public static function register(): void {
		if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
			return;
		}
		WP_CLI::add_command( 'prc publication-listing migrate-hidden-on-search', array( new self(), 'migrate' ) );
	}

	/**
	 * Set `ep_exclude_from_search` on every post with the `hidden-on-search`
	 * term, then remove the term.
	 *
	 * Defaults to a dry run. Safe to re-run: migrated posts no longer match.
	 *
	 * ## OPTIONS
	 *
	 * [--dry-run=<bool>]
	 * : Report without writing. Default: true. Pass --dry-run=false to write.
	 *
	 * [--batch-size=<number>]
	 * : Posts per batch, at most 100.
	 * ---
	 * default: 100
	 * ---
	 *
	 * [--sleep=<seconds>]
	 * : Pause between batches.
	 * ---
	 * default: 2
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp prc publication-listing migrate-hidden-on-search
	 *     wp prc publication-listing migrate-hidden-on-search --dry-run=false
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Associative args.
	 */
	public function migrate( array $args, array $assoc_args ): void {
		$dry_run    = self::parse_dry_run( $assoc_args );
		$batch_size = max( 1, min( (int) ( $assoc_args['batch-size'] ?? 100 ), 100 ) );
		$sleep      = max( 0, (int) ( $assoc_args['sleep'] ?? 2 ) );
		$paged      = 1;
		$count      = 0;

		WP_CLI::line( $dry_run ? 'Dry run. No changes will be written.' : 'Live run.' );

		if ( ! $dry_run ) {
			$this->start_bulk_operation();
		}

		do {
			// A live run removes the term, so page 1 always holds the next batch.
			$post_ids = get_posts(
				array(
					'post_type'      => Query::get_visibility_enabled_post_types(),
					'post_status'    => 'any',
					'fields'         => 'ids',
					'posts_per_page' => $batch_size,
					'paged'          => $dry_run ? $paged : 1,
					'orderby'        => 'ID',
					'order'          => 'ASC',
					'no_found_rows'  => true,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					'tax_query'      => array(
						array(
							'taxonomy' => '_post_visibility',
							'field'    => 'slug',
							'terms'    => self::TERM,
						),
					),
				)
			);

			$migrated = 0;
			foreach ( $post_ids as $post_id ) {
				if ( $dry_run ) {
					WP_CLI::line( sprintf( 'Would migrate post %d.', $post_id ) );
					++$migrated;
					continue;
				}
				if ( self::migrate_post( (int) $post_id ) ) {
					++$migrated;
				} else {
					WP_CLI::warning( sprintf( 'Could not migrate post %d.', $post_id ) );
				}
			}
			$count   += $migrated;
			$has_more = count( $post_ids ) === $batch_size;

			if ( ! $dry_run && 0 === $migrated && ! empty( $post_ids ) ) {
				WP_CLI::warning( 'No post in this batch migrated. Stopping.' );
				break;
			}

			++$paged;
			$this->vip_inmemory_cleanup();
			if ( $has_more ) {
				sleep( $sleep );
			}
		} while ( $has_more );

		if ( ! $dry_run ) {
			$this->end_bulk_operation();
		}

		WP_CLI::success(
			sprintf(
				$dry_run ? '%d posts would be migrated.' : '%d posts migrated.',
				$count
			)
		);
	}

	/**
	 * Move one post from the term to the ElasticPress meta.
	 *
	 * @param int $post_id Post ID.
	 * @return bool Whether the term was removed.
	 */
	public static function migrate_post( int $post_id ): bool {
		update_post_meta( $post_id, self::EP_META_KEY, true );
		return true === wp_remove_object_terms( $post_id, self::TERM, '_post_visibility' );
	}

	/**
	 * WP-CLI passes flag values as strings, so `(bool) 'false'` would be true.
	 *
	 * @param array $assoc_args Associative args.
	 * @return bool
	 */
	public static function parse_dry_run( array $assoc_args ): bool {
		if ( ! isset( $assoc_args['dry-run'] ) ) {
			return true;
		}
		return ! in_array( strtolower( (string) $assoc_args['dry-run'] ), array( 'false', '0', 'no' ), true );
	}
}
