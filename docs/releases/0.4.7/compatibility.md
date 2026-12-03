# Compatibility and known limitations

This is a Public Beta, not a certification of every host, provider, theme or language. WordPress minimum: 6.0; tested up to: 7.1; PHP minimum: 7.4. Final WordPress 7.2 compatibility is not claimed.

| Check on the accepted archive or its acceptance fixture | Result |
| --- | --- |
| Install accepted ZIP over 0.4.6 | Passed. On the disposable upgrade fixture all 245 rows, settings and historical usage fingerprints were unchanged. |
| EN source with KA or EN visitor default | Final cold and warm acceptance runs verified 43 of 43 public objects in each configuration. Earlier runs under load timed out on some objects. Slow sites can still report unverified pages. |
| Public discovery and confirmation | One browser confirmation added 147 eligible jobs across four objects in a tested review window. Blog and shop recovery tests did not dispatch again on repeat. |
| Mixed Google results, EN to KA/RU/UK | Mock: 242 of 243 jobs saved, one held for review. A second processing pass did not dispatch them again. This tests isolation, not linguistic accuracy. |
| Budget, queue and cache | Local limits, rate-limit responses, normal routes, private contexts and the fixture cache were exercised. Cron handlers were invoked explicitly; host scheduling is not guaranteed. |
| Administration | Twelve routes checked on acceptance fixture; scanner and worker browser interactions tested separately. |
| Plugin Check on installed ZIP | **0 errors, 373 warnings** (325 warnings on the previous control). Findings include direct database queries, caching and prepared SQL analysis. They remain open for review. |
| Live API and billing | Not run. Mock HTTP handoffs do not prove provider receipt, price, free credits or successful live authentication. |

## Known limitations

See the [full warning breakdown](plugin-check.md) for all 373 Plugin Check findings.

- A separate documentation installation reproduced an admin HTTP 500 when WordPress selected its FTP filesystem backend without a working FTP connection. The failure occurred while reading a local admin asset. The isolated demonstration used a working direct filesystem configuration. On a similarly configured host, test on staging and have the host verify filesystem ownership and access; do not broaden production permissions.
- A language heuristic can send a valid name or mixed-script translation to manual review. It does not establish fluency. The exact cause of a historical production batch failure could not be reconstructed.
- The dispatch log is bounded, and the handoff counter starts with this version. Historical balances cannot be reconstructed by subtracting these counters. Provider invoices are authoritative.
- Public discovery only proves what a bounded anonymous request actually observed. Client-side-only content, private pages, host-specific cache rules and slow responses can affect coverage.
- No unattended live-provider, cross-browser or WordPress 7.2 certification is implied. Recheck Plugin Check warnings, affected admin filesystem configurations and real integrations on a representative staging site before a directory release.
