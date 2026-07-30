# Runtime Translation Database Maintenance

AIT Multilingual Translate 0.3.40 separates normal saved translations from
optional page-load runtime cache data. Existing translation rows are preserved
during activation and updates. No cleanup operation runs automatically unless
an administrator explicitly enables the small daily runtime cleanup.

## What caused uncontrolled growth

Older runtime paths could collect changing frontend fragments during a page
request. Dynamic values such as cart state, session-dependent labels, generated
identifiers, query-string variants, and technical attributes changed the source
hash and therefore looked like new text. A legacy storage path could also save
rows without `source_type`, making those rows hard to classify.

The unique database key prevented byte-for-byte duplicates. It could not prevent
new rows when the dynamic source text itself changed. Parallel page requests
could also reach the provider before either request saved its result.

## Safety changes in 0.3.40

- Direct provider translation during page loads is disabled by default.
- Page-load database storage is disabled by default.
- Runtime requests use per-string locks and a page-content signature.
- Text is normalized before hashing and legacy hashes remain readable.
- Empty and `unknown` source types are rejected.
- Scripts, styles, hidden nodes, technical values, previews, REST, AJAX, feeds,
  XML/sitemaps, cart, checkout, account, and WooCommerce action URLs are skipped.
- A separate small usage table tracks cache hits without adding columns to the
  large translation table.
- Runtime cache capacity and optional expiry are configurable.

## Before maintenance

1. Create a full database backup.
2. Test the same operation on staging.
3. Keep page-load runtime translation and runtime database storage disabled.
4. Run a dry run and record the row count.
5. Apply one bounded batch, inspect the site, and repeat only if the result is
   correct.

## WordPress admin

Open **AI Translate > Database Maintenance**. The page reports table size,
source types, statuses, and target languages. Every destructive action requires
a dry run, a confirmation checkbox, a valid nonce, and `manage_options`.

Available actions include:

- classify high-confidence legacy rows;
- delete stale page-load cache rows;
- delete confirmed legacy runtime rows;
- delete all runtime cache rows;
- delete old failed rows;
- delete unclassified runtime candidates;
- delete rows linked to missing posts;
- analyze or optimize the table manually.

Rows are processed in bounded batches of 50 to 5,000.

## WP-CLI

```bash
wp aitmt maintenance stats
wp aitmt maintenance self-test
wp aitmt maintenance dry-run --operation=stale-page-load --age-days=30
wp aitmt maintenance classify --batch-size=1000 --yes
wp aitmt maintenance cleanup --operation=stale-page-load --age-days=30 --batch-size=1000 --yes
wp aitmt maintenance cleanup --operation=legacy-runtime --age-days=30 --batch-size=1000 --yes
wp aitmt maintenance cleanup --operation=all-runtime --batch-size=1000 --yes
wp aitmt maintenance index --dry-run
wp aitmt maintenance analyze --yes
wp aitmt maintenance optimize --yes
```

`cleanup` and table maintenance commands require `--yes`. Use the dry-run
command first. `OPTIMIZE TABLE` can lock or rebuild a large table, so schedule
it during a maintenance window and only after a backup.

## Rollback

The plugin update itself only adds the small
`{$wpdb->prefix}aitmt_runtime_usage` table and safe option defaults. It does not
rewrite or delete the existing translation table. If application rollback is
needed, deactivate the new build and reinstall the prior plugin ZIP. Leave the
translation tables in place.

Cleanup operations delete confirmed rows and cannot be reversed without a
database backup. Restore the database backup if a cleanup batch removed data
that must be recovered.

## Production deployment

1. Back up files and database.
2. Deploy and activate 0.3.40 on staging.
3. Run `wp aitmt maintenance self-test`.
4. Confirm saved translations, language routing, menus, WooCommerce products,
   cart/checkout/account behavior, and the frontend editor.
5. Deploy to production with runtime storage disabled.
6. Review Database Maintenance statistics.
7. Classify legacy rows in small batches.
8. Dry-run cleanup and delete only confirmed runtime rows.
9. Monitor database size and runtime diagnostic counters.
