# PRC Publication Listing (`@prc/publication-listing`)

This plugin sets the query rules for the publications page, archives, search and the main feed. It gives editors the controls that hide a post from listings or from search, and other plugins use its post type support flags and filters.

## Code map

- Bootstrap: `prc-publication-listing.php`, then `includes/class-bootstrap.php`, which sets all hook priorities.
- PHP: `includes/class-query.php` (listing arguments, `_post_visibility` taxonomy, ElasticPress filter) and `includes/class-archive-redirects.php` (year archives).
- JavaScript: `src/core-query/` (a variation of the `core/query` block) and `src/post-visibility/` (editor checkboxes).
- WP-CLI: `includes/cli/class-hidden-on-search-command.php` (`wp prc publication-listing migrate-hidden-on-search`). It is a dry run by default.
- Depends on: `prc-shared` (term data store functions).
- Used by: `prc-elasticpress` (requires this plugin), `prc-collections`, `prc-datasets`, `prc-email-builder`, `prc-staff-bylines`, `prc-quiz-builder`, `prc-interactive-features`, `prc-post-like-types`, `prc-page-like-types`, and templates in `themes/prc-design-system/templates/`.

## Rules: do not break

- Keep the `pre_get_posts` priorities in `includes/class-bootstrap.php`. The `isPubListingQuery` flag is set at 1 and the listing arguments at 11. `plugins/prc-elasticpress/includes/providers/class-elasticpress-middleware.php` reads the flag at 5, 9 and 12.
- The `_post_visibility` taxonomy is registered at `init` 10 for post types that already have the `prc-publication-listing` or `prc-post-visibility` support flag. Set the flag before that, or name `_post_visibility` in the `taxonomies` of the post type.
- Visibility is enforced twice in `includes/class-query.php`: in the `tax_query` from `get_filtered_query_args()` and in the Elasticsearch filter from `enforce_post_visibility_in_es()`. Both take their terms from `get_visibility_terms()`. Change that function, not one of the two paths, or hidden posts can show in one of them.
- Only the slugs `hidden-on-index` and `hidden-on-search` work. `get_supported_visibility_slugs()` drops other slugs that a filter returns. Add a new slug there first.
- A `core/query` block needs both the namespace `prc-block/pub-listing-query` and `isPubListingQuery` in its `query` attribute. Both are saved in theme templates, so do not rename them.
- `init_pub_listing__wp_query()` sets the flag on the main query only, and only on the `PRC_PRIMARY_SITE_ID` site. The archives of `prc_newsletter_list`, `areas-of-expertise` and `decoded-category` are left out on purpose.
- `apply_default_post_visibility_on_insert()` sets default terms on the first insert only. If you also run it on updates, a default that an editor cleared comes back.

## Test

- PHP: standalone scripts in `tests/prc-publication-listing/phpunit/`, with no PHPUnit config. Run one at a time: `php tests/prc-publication-listing/phpunit/test-visibility-terms.php`
- E2E (dev-env must run): `npx playwright test tests/prc-publication-listing/e2e`
- Build: `npx turbo build --filter=@prc/publication-listing`
- Add a changeset (`npx changeset`) when you change source files.

## Docs

- Developer docs: `docs/plugins/prc-publication-listing/`
- User guide: https://docs.pewresearch.org/plugins/prc-publication-listing/user-guide/ (`docs/plugins/prc-publication-listing/user-guide.md`)
