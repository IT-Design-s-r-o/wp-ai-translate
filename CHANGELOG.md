# Changelog

All notable changes to AIT Multilingual Translate are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [0.4.30] - 2026-12-27

* Review unverified popup text by language and reason directly from the coverage report.
* Confirm an intentionally unchanged translation in the editor. The check only accepts an explicit decision for a specific text and language.
* Separate the last translation run from the site queue and distinguish unchanged text from drafts.
* Improve query preparation, translated limit labels and output escaping.

## [0.4.29] - Test build

* Make Basic and Advanced views distinct across Settings. Remember the view per user in the browser and warn about unsaved configuration only while a real change exists.
* Keep the scope selector above report details, group examples and show job counts by language. Return to the same focused selection when editing an estimate.
* Explain a daily character shortfall and offer a second Google preview for the same jobs with a temporary daily limit. No dispatch until confirmed. Preserve all other limits and the approved character ceiling.

## [0.4.28] - Test build

* Separate public results, translation settings, archive and queue controls. Show verifiable page, language and popup totals with reasons for unconfirmed occurrences. Remove the second archive percentage.
* Estimate static homepage gaps and eligible published Elementor popups together without adding unrelated page jobs. Keep separate popup and checked-page estimates and confirmation.
* On popup open, recheck previously missing labels against published translations for that template. Never send form values to the translation provider.

## [0.4.27] - Test build

* Count each distinct embedded popup text once per template and language. Report conflicting copies and show page results without dialogs.
* Exclude and restore pages from Overview. Estimate only missing eligible texts or only published Elementor dialogs before approving a run.
* Match additional form controls and popup wrappers, preserve submitted values and retry saved-text lookups after an interrupted dialog request.
* Request a fresh suggestion for a published machine translation. Keep the existing translation until the editor saves the change.

## [0.4.26] - Test build

* Show automatic public checks in progress, with separate page and language counts. Let the administrator stop or repeat the check.
* Restore the control after 30 seconds without a response to a single check step. Ignore late replies from interrupted checks.

## [0.4.25] - Test build

* Check public translations and discover linked Elementor widgets with individual scanner exclusions enabled. Keep private content, excluded units and unverified HTML out of the translation request.
* Separate the homepage breakdown, overall catalog, site queue and current estimate. Require a fresh estimate for unconfirmed plans carried over from earlier versions.
* Navigate the scanner by task, choose 10–100 rows per page and expand individual reports. Group budget settings without removing controls.

## [0.4.24] - Test build

* Check selected public pages and language versions without calling a translation provider. Compare each eligible HTML occurrence with its published translation and inspect unmatched examples. Historical totals are separate.
* Include published Elementor popups when estimating a homepage or site run. Reuse saved translations in embedded and dynamically inserted dialogs. Keep form submissions, field values and delivery settings out of translation.
* Display the approved run limits and distinguish exhausted volume from provider setup errors. Recalculate pending jobs separately before approving more work.

## [0.4.23] - Test build

* Choose content, languages, provider and limits in Overview. Preview the volume per language, then confirm to send texts. The advanced wizard and translation tools remain available.
* Restrict guided runs to eligible jobs found in that scan. Earlier work stays in the queue. Show progress for this run separately from the site's language totals.
* Count retries against the approved character total. Apply a temporary Google or custom limit profile only to the confirmed run. Saved site limits remain unchanged.
* Avoid starting the plugin UI during plugin uploads. Require a normal admin page visit for the setup redirect.

## [0.4.22] - Test build

* Translate a static homepage and menus with a separate estimate. For Elementor pages the scanner requests a signed anonymous copy from this site to identify linked widgets in enabled template sources. No form submissions are scanned.
* Read visible Elementor form labels and separate HTML text nodes. Use saved translations from the current site. No website translation pack is included.
* An open progress tab can help process an approved run between WP-Cron events. Pause and spending limits still apply.
* Prioritize menus, the configured front page and public page content before template libraries. Fit queued rows to the remaining daily, monthly and per-request character allowance without changing configured limits.
* Show review reasons for partial responses and identify mixed batches. A new scan can propose replacing invalid machine results on confirmation. Manual translations and imports take precedence.
* A reviewed rescan can propose a skipped row again when its public source becomes eligible. Approval is still required.

## [0.4.19] - Test build

* Check Georgian machine translations for unexpected writing systems, including short menu labels. Keep questionable saved results editable and use the original text for visitors. Manual edits and imports take priority.
* Pause the worker on deactivation and preserve queued jobs for an explicit resume.
* Skip malformed CSV rows and rows with a different declared source or target language. Check the chosen language when importing files without language columns.
* Keep exact storefront label matching across database engines.

## [0.4.18] - Test build

* Check for missing PHP files and an already loaded copy before loading the engine.
* Distinguish local daily request limits from character limits, report the current provider batch size and show the email configuration without disclosing the address.
* Keep automatic limits unchanged. Expose the daily request cap in basic settings. Surface local waits in the log without replacing the last provider error.
* Replace stale delayed events on explicit resume. Handle scheduler and unsupported language errors using the existing logger.

## [0.4.17] - Public beta

* Upgrade directly from 0.4.8. Versions 0.4.9 through 0.4.16 below describe interim builds.
* Distinguish MyMemory transport, service, configuration and response errors. Retry temporary background failures with bounded waits. Keep malformed responses out of saved translations.
* Label previous queue actions separately from live status. Reopen the budget review after an invalid confirmation. Never approve changed work automatically.
* Preserve event timestamps in redacted logs and record a provider ID and error code for new queue failures. Update the Russian and Georgian interfaces.

## [0.4.16] - MyMemory speed and progress test build

* Added opt-in local MyMemory speed profiles and shorter queue delays within the existing batch and runtime settings.
* Shared rolling request availability between the page wizard and background work. Retry a local rate-limit wait without sending a duplicate translation request. Respect MyMemory quota pauses.
* Show an estimated duration for a page and a live queue estimate with the finish time in the site time zone. Flag insufficient local daily or monthly quotas.
* Added a dismissible review invitation on the AIT overview and a WordPress.org reviews link in the AIT footer. No automatic rating, tracking or external resource is used by this invitation.
* Existing translations, credentials, global quotas and publication preferences are retained.

## [0.4.15] - Language and queue test build

* Added an administrator-specific AIT language preference, automatic WordPress locale selection and discovery of installed AIT language packs.
* Added live queue counts, draft and failed-string filters, language homepage links and a rate-limit countdown in the page wizard.
* Isolate oversize, unchanged and wrong-script MyMemory responses for manual review without stopping the queue. Schedule the next local rate-limit retry from the rolling request window.
* No change to quotas, provider choice, draft mode or stored translations.

## [0.4.14] - MyMemory test build

* Add opt-in MyMemory public lookup, a keyless connection test and an optional contact address. Keep the active provider unchanged on upgrade.
* Enforce one plain-text line per request, reject warning payloads and show zero cost in the page wizard.
* Explain the Gemini region error and fix the stretched clear-key checkbox.

## [0.4.13] - Provider setup and usability test build

* Setup instructions and official documentation beside all 12 provider keys. Provider tests submit only relevant fields.
* Full-width admin layout, separate WordPress notices, guided setup, searchable request history and improved editor feedback.
* Support Yandex Translate service account keys with or without a folder ID. Reject incomplete responses. YandexGPT still requires a folder ID.

## [0.4.12] - Page wizard test build

* Select a public page and one language, preview detected strings and existing translations, then estimate selected work with editable rates.
* Confirm before provider requests or enter translations by hand. Review results as drafts in the existing editor. No database migration or telemetry.

## [0.4.11] - Admin interface test build

* New overview for collected HTML strings and direct links by language and review state.
* Switch between a focused editor and the complete matrix with the same unsaved edits.
* Keep the full settings form, debug filters, budget review, import and export, and maintenance.
* Pause external statistics and one-time pilot snapshots. Existing provider and language options are retained.

## [0.4.10] - Optional pilot statistics and diagnostics

* Add a private pilot for installations with AITMT_STATS_PILOT_KEY configured outside the plugin. No sharing on activation or upgrade.
* Add separate administrator consent for weekly usage and one-time diagnostics in Debugger. Usage can be stopped and its record deleted.
* Preserve the existing update observer, email feedback, translation memory and all provider settings.

## [0.4.9] - Translation review and diagnostics | Public Beta Build

* Save only changed matrix cells in batches of 25. Check for conflicts and require explicit publication for drafts. Search translated text and filter drafts or published rows.
* Hold new manual Scan Site jobs until an administrator approves a matching estimate. Limits presets preserve existing automation. Offer draft mode in setup.
* Read scanner previews in batches and remember recent page positions. Load admin assets once. Update Russian and Georgian language catalogs.
* Show local WordPress.org update-check diagnostics and preview the technical report before submitting a bug. No automatic usage reporting.
* Extend explicit uninstall cleanup for this site. Normal updates and default uninstall preserve plugin data.

## [0.4.8] - WooCommerce storefront localization | Public Beta Build

- Search local PHP and JavaScript language packs from Scanner and Translation Matrix. Missing plain-text labels can be budgeted and queued from the admin; opening a checkout never schedules translation.
- Apply reviewed translations at verified literal PHP calls and in script-specific Jed catalogs before Blocks render. Preserve installed translations unless a manual override is selected.
- Allow extensions to declare a static label by stable source ID, context and source language and render by ID without passing visitor text.

- Separate saved static component labels on private WooCommerce pages from runtime discovery and paid translation.
- Use native storefront locale selection and signed language continuity for selected WooCommerce cart requests.
- Direct administrators to the Translation Matrix instead of inspecting customer and order fields in a private page.
- Preserve translations, failed jobs, quotas and existing opt-in settings on upgrade.

## [0.4.7] - Translation reliability and live progress

- Preserve valid siblings in ordered Google Basic v2 queue responses. Isolate questionable translations for manual review; malformed batches and provider failures still stop safely.
- Show worker and budget updates without dispatching work. Allow one confirmation per reviewed Deep Scan window, bounded continuation, pause and manual fallback.
- Distinguish blocked requests from retained dispatch history and expose content-free row diagnostics.
- Add explicit, bounded cleanup for a selected disabled language; upgrading does not delete translations.

## [0.4.6] - Public HTML discovery

- Request the source language independently of visitor defaults and verify a fresh response even with a warm public cache.
- Recognize the configured posts index and shop archive without admitting arbitrary archives or private WooCommerce endpoints.
- Continue a bounded catalog traversal across review windows and distinguish checked, unverified, excluded and not-yet-enumerated objects.

## [0.4.5] - Diagnostic build

- Record a bounded failure reason for each unverified preview object. The Debugger summarizes the last completed preview. Do not store HTTP bodies, request URLs or header values.
- Distinguish sentence punctuation from CSS selectors and code terminators; retain technical field and private-context checks.
- Use the same session progress calculation on Scanner and Dashboard. Newly pending work is not a completed session.

## [0.4.4] - Staging

- Runtime collection and storage no longer require synchronous provider access for background translation.
- Scanner adds bounded anonymous HTML discovery, cost preview and confirmed recovery of eligible, rediscovered skipped jobs.
- Preserve published runtime memory during expiry cleanup, recheck local quota changes for authorized jobs, and distinguish worker progress from coverage.
- Exclude private WooCommerce contexts and technical field values; limit noisy diagnostics and mask credential-bearing URL parameters.

## [0.4.3] - Development

- Select an enabled language route before filling a batch. Calculate pending work from eligible database rows.
- Restore optional donation links on the plugin dashboard, Tools & Support and Installed Plugins. Preserve saved donation URLs when unrelated settings are updated.
- Reserve local character and request quotas independently of the diagnostic log. Temporary limits pause an authorized worker without charging a local rejection as a provider attempt.
- Skip outdated post fields and password-protected posts before dispatch. Preserve historical translations and disabled-language jobs.
- Add a translation dashboard, Tools & Support navigation and an optional Google quota preset.
- Show the remaining Google cost before credits, using the same estimate as the scanner. Local limits are not Google billing guarantees.
- Tag translated responses for targeted LiteSpeed invalidation, including pages still displaying source text. Vary cookie-selected content by language.
- Render supported SEO meta descriptions and social titles, and validate attached image text against the published parent.
- Move the plugin's old public uploads log to private storage on an administrator visit. Keep PHP's original upload path for CSV, PO and MO imports on Windows.
- Enforce the pre-dispatch budget on the optional legacy OpenAI path as well.

## [0.4.2] - 2026-09-03

### Fixed
- Detect Elementor documents from metadata/document APIs and skip their flattened post_content when structured collection is enabled, while keeping page titles and excerpts.
- Preserve scanner unit ownership separately from deduplicated Translation Memory hashes. Elementor-only scanning no longer depends on the Pages switch.
- Block old flattened Elementor queue rows and excluded units before enqueue/processing without deleting historical translations.

### Added
- Persistent field and whole-page/object exclusions, Include again, and separately scoped Remove from queue actions.
- Bulk selection/actions and server-side Preview filters for inclusion, source type, object, translation status and search, with pagination across the entire manifest.
- Stable repeater identities and collision-resistant long field paths; active widget fields retain their own scanner identities.
- Regression and real-WordPress integration tests for six distinct Elementor services, normal pages, rebuilds, exclusions, locks and Translation Memory preservation.

## [0.4.1] - 2026-09-01

### Added

- Scanner Sources controls with Frontend, Shared Frontend, Template/Backend, Technical, and Metadata classifications, per-source counts, dynamic public post types, and conservative defaults.
- Scanner Preview with page, source type, widget/field context, character count, translation status, local filters, and per-unit include/exclude controls.
- Structured Elementor scanning that creates one translation unit per visible widget field, including nested repeaters, instead of aggregated JSON strings.
- Explicit WooCommerce Products scope for published titles, descriptions, and visible product attributes without technical product metadata.
- Persistent background Translate All worker with pause, resume, stop, progress, cooldown state, configurable Cron interval, batch count, and runtime budget.
- CSV, PO, and MO translation import/export in the Translation Matrix.
- Independent plugin interface language selector with Russian and Georgian PO/MO packs; website language and translation targets remain unchanged.
- Dashboard overview for provider state, queue/worker state, usage limits, Translation Memory hits, last translation, and next background event.
- Safe Free, Recommended, and Fast Bulk presets plus RPM, TPM, RPD, daily, monthly, per-request, and estimated-cost safeguards.
- Manual database maintenance for queued/failed jobs, source-specific queue jobs, stale runtime rows, orphaned rows, and obsolete scanner-derived translations.
- Regression coverage for locale/script validation, Elementor unit separation, interface locale isolation, and Translation Memory preservation.

### Changed

- Provider prompts now resolve source and target languages through one locale service and explicitly request the target locale/script.
- Georgian output is rejected before saving when it contains no Georgian script; Russian/Cyrillic output is no longer accepted for Georgian jobs.
- Published/manual/import translations are used on the frontend; drafts prevent repeat billing but are not displayed publicly.
- Translation Memory hits, skipped obsolete rows, and failed rows now advance worker progress without unnecessary provider calls.
- Manual worker continuation and recurring Cron use separate events while sharing the same TTL queue lock.
- Setup Wizard now includes scanner scope and cost-safety controls before the first scan or translation run.
- Updated POT and shipped Russian/Georgian interface language packs.

### Safety

- Upgrades never automatically delete published translations.
- Obsolete scanner cleanup requires a dry run, explicit confirmation, and bounded batches; manual/import/current Translation Memory entries are preserved.
- Unpublished, excluded, technical, unknown, and obsolete queue rows are skipped before provider calls.
- Import files require capability and nonce checks, a matching CSV/PO/MO extension, and a 10 MB size limit.

### Fixed

- Prevented recurring Cron from delaying a manually started Translate All worker.
- Fixed worker stalls when a batch is satisfied entirely from Translation Memory or consists only of skipped rows.
- Fixed worker recovery states so provider cooldown, local quota exhaustion, queue-lock contention, and fatal failures are handled separately.
- Fixed wrong-language provider wrapper arguments that could mix Russian and Georgian targets.
- Rejected short wrong-script provider responses, including Cyrillic text returned for Georgian and Georgian text returned for Russian.
- Fixed debug-log download buffering and response headers.
- Removed the unreachable 0.4.0 aggregated Elementor scanner path so future scans use only structured field extraction.
- Fixed template and frontend-editor source-type validation after Scanner Sources were introduced.

## [0.4.0] - 2026-08-20

### Added

- Added byte-safe protection for scripts, styles, templates, code samples, shortcodes, comments, PHP fragments, and common template syntax before DOM parsing or provider translation.
- Added recursive no-translate selectors and regional locale variants with exact-locale lookup and base-language fallback.
- Added a separate default frontend language without changing the original source language.
- Added Claude, Yandex Translate, YandexGPT, Mistral AI, DeepSeek, Qwen, and Baidu Qianfan adapters through a unified provider registry.
- Added unsaved provider connection testing, provider credential constants, model and region settings, migration backup, and configuration diagnostics.
- Added canonical and hreflang output for enabled language variants.
- Added dependency-free regression tests and mocked WordPress HTTP provider tests.

### Changed

- Updated the translation pipeline and prompt signatures so changed provider, model, locale, protection, and exclusion settings cannot reuse incompatible cache entries.
- Google Translate API keys are sent in the request header instead of the request URL.

### Fixed

- Prevented template placeholders and technical content from being modified by DOM link rewriting or provider translation.
- Added strict protected-content restoration with original-response fallback when a placeholder cannot be restored safely.

## [0.3.40] - 2026-07-30

### Added

- Added an opt-in Database Maintenance screen with grouped statistics, dry-run previews, confirmation gates, and bounded cleanup batches.
- Added WP-CLI maintenance commands for statistics, classification, dry runs, cleanup, index inspection, table analysis, optimization, and runtime self-tests.
- Added a separate runtime usage table for cache hit counts and last-used timestamps without altering the large translation table.
- Added configurable runtime cache TTL, per-language capacity, text length limits, excluded paths, selectors, and source types.

### Changed

- Page-load provider translation and page-load database storage are now independent, disabled-by-default runtime features.
- Runtime text is normalized consistently before hashing while existing legacy hashes remain readable.
- Runtime DOM translation is limited to visible human-readable text and selected accessibility attributes.
- Legacy translation writes now use atomic inserts and preserve published, manual, imported, and draft translations.

### Fixed

- Prevented empty or unknown source types from entering the translation queue.
- Prevented concurrent page requests from sending the same missing string to a provider.
- Prevented cart, checkout, account, AJAX, REST, preview, feed, XML, sitemap, script, style, hidden, and technical content from runtime collection.
- Replaced unbounded page-load queue deletion with resumable batches.

## [0.3.39] - 2026-07-03

### Added

- Added safe-by-default provider guidance with pricing notices for OpenAI, Gemini, Grok/xAI, Google Translate, and DeepL.
- Added provider setup assistants with quota, budget, model, and documentation links.
- Added an API cost estimator panel and a global safety warning when plugin-side limits or expensive automation settings are unsafe.
- Added free-quota recommendations and provider documentation shortcuts directly inside the provider configuration UI.
- Added clearer release documentation for onboarding, setup wizard flow, frontend translation editing, scanner safety, translation matrix review, and provider usage controls.

### Changed

- New installs now use conservative plugin-side character limits, smaller batches, and disabled background/page-load translation behavior by default.
- Provider cards now highlight free-tier, usage-based, or paid API expectations and emphasize Translation Memory reuse before provider calls.
- Improved onboarding UX by steering new users toward safer queue-based translation, local Translation Memory reuse, and small batches before large provider runs.
- Improved setup wizard messaging around provider keys, API cost expectations, and staging-first testing.
- Improved frontend translation and translation editor guidance so administrators understand when saved translations, cache hits, or provider calls are used.
- Improved scanner and translation matrix release notes to make cost, queue, and cleanup behavior easier to understand before bulk translation.

### Fixed

- Improved target-language search so language codes such as `ru` match the correct language.
- Fixed release documentation gaps around safe API defaults, provider warnings, and cost-conscious translation workflows.
- Improved performance guidance by emphasizing deduplication, Translation Memory, conservative batches, and disabled expensive automation defaults for new installs.

## [0.3.38] - 2026-07-03

### Added

- Added a guarded cleanup action for queued strings collected from page-load discovery.
- Added a Scanner warning when page-load collection is enabled on production sites.

### Changed

- Queue source reports now separate queued characters from historical total characters so old translated rows do not make current queue estimates look inflated.
- Legacy rows with missing source metadata are now displayed as `Legacy/missing source` instead of an empty source label.

### Fixed

- Reduced confusion in Scanner and Usage reports where total historical characters could appear next to current queued counts.

## [0.3.37] - 2026-07-02

### Added

- Added a technical queue cleanup action for queued rows that contain data URIs, base64 payloads, URLs, hashes, IDs, JSON/settings data, asset paths, code fragments, and other non-translatable strings.
- Added skipped-string diagnostics with top rejection reasons and technical samples so admins can see why strings were blocked before provider calls.
- Added additional unsafe page-load guards for customizer, Elementor preview, WooCommerce cart/checkout/add-to-cart/remove-item, filter, sort, and preview requests.

### Changed

- Translate All is now blocked when queued rows contain unknown or technical/non-translatable items.
- Translate All estimates now show blocked technical rows/characters separately from billable unique source strings and target-language jobs.
- Page-load collection no longer queues missing strings by default on new installs.

### Fixed

- Prevented `source_type=unknown` rows from being created when source metadata cannot be determined.
- Prevented data URI, base64, CSS/JS, JSON settings, IDs, classes, hashes, URLs, emails, and low-letter-ratio strings from entering the translation queue.
- Reduced the risk of accidental Google Cloud Translation API spend from repeated technical queue items.

## [0.3.36] - 2026-07-02

### Added

- Added a queue debug report showing top queued source types, object IDs, field keys, target-language counts, duplicate hash groups, and the longest queued strings.
- Added a guarded cleanup action for queued rows whose source metadata is missing or marked as `unknown`.

### Changed

- Translate All estimates now separate total queued rows, unique source strings, target-language jobs, billable characters, per-language character totals, and unknown rows that are blocked from provider calls.
- Scanner guards now reject more technical/non-human strings such as JSON settings, classes, IDs, URLs, hashes, short values, pure numbers, and oversized strings before they can enter the queue.

### Fixed

- Blocked `source_type=unknown` queued rows from being sent to translation providers.
- Prevented unsafe queue items from inflating Google Cloud Translation API estimates or running through Translate All.
- Preserved source metadata for scan, page-load, menu, widget, taxonomy, post, meta, and Elementor queue items so queue reports can explain where rows came from.

## [0.3.35] - 2026-07-02

### Added

- Added a queue lock with TTL so manual Translate All, cron, and background queue processing cannot run in parallel.
- Added processing status handling, retry counters, last attempt timestamps, failed reasons, and stale processing recovery for queued translations.
- Added provider usage logging and an admin usage report for daily/monthly provider character totals.
- Added Translate All preflight estimates for strings, target languages, characters, and approximate Google Cloud Translation API cost.
- Added source reporting for queued translations so admins can see whether queue items come from products, pages, Elementor, menus, widgets, taxonomies, SEO/meta, or site strings.

### Changed

- New installs now keep page-load translation, background queue processing, and scan-on-save disabled until explicitly enabled.
- Draft translations are treated as existing translations and are not resent to providers by default.
- Elementor scanning now focuses on visible human-readable fields instead of technical settings, CSS, IDs, URLs, or metadata.

### Fixed

- Reduced the risk of duplicate provider requests from overlapping queue runs, repeated scans, failed jobs, and already translated strings.
- Added Google Cloud Translation API billing warnings and local quota checks before provider calls.

## [Unreleased]

### Planned

- Additional workflow demonstrations for the scanner, frontend editor, translation matrix, and queue.
- Expanded documentation for provider setup and production translation workflows.

## [0.3.34] - 2026-06-26

### Changed

- Updated DeepL Terms and Privacy Policy links for WordPress.org review.
- Confirmed the public plugin name as AIT Multilingual Translate.
- Prepared GitHub-facing documentation for the approved WordPress.org release.

## [0.3.33]

### Changed

- Renamed public plugin branding to AIT Multilingual Translate.
- Removed restricted or trademark-sensitive wording from the public plugin name.
- Updated public package metadata for the WordPress.org submission.
- Improved external services disclosure in `readme.txt`.
- Removed or corrected outdated external service legal and privacy links.

### Improved

- Improved WordPress enqueue handling for JavaScript and CSS.
- Improved plugin directory and path handling through WordPress helper functions.
- Improved output buffering lifecycle.
- Improved output escaping in frontend and admin rendering.
- Tested the updated package with Plugin Check.

### Fixed

- Removed custom updater and self-update override logic for WordPress.org compliance.
- Restored target language search in the dashboard and setup wizard after the public prefix cleanup.
- Restored frontend language switcher styling for shortcode, Elementor widget, automatic placement, and WordPress menu output.
- Restored frontend editor editable text detection and AJAX actions after the final public rename.
- Prepared the updated ZIP package for WordPress.org review.

## [0.3.32]

### Changed

- Updated the final plugin slug, folder, ZIP name, and text domain to `ait-multilingual-translate`.
- Removed previous public-facing naming from the installable package.

### Fixed

- Removed beta self-update and repair updater hooks for WordPress.org compliance.
- Replaced remaining direct admin inline script and style output with WordPress enqueue APIs.
- Updated generated log storage to use `wp_upload_dir()`.
- Clarified Google Translate disclosure.
- Added explicit output-buffer shutdown handling for review safety.

## [0.3.31]

### Changed

- Updated the public WordPress.org plugin name to AIT Multilingual Translate.
- Updated submission slug, text domain, package structure, language template filename, and public-facing branding for WordPress.org guidelines.

### Fixed

- Improved WordPress.org naming compliance.
- Reduced generic and trademark review risk with a distinct public brand.

## [0.3.30]

### Added

- Public Beta release metadata and package slug.
- Translation Mode and Tone of Voice foundation for prompt-based AI providers.
- AI Cost Optimization settings for quality mode, temperature, request character limits, estimated per-request cost limits, and model recommendations.
- Provider statistics for API requests, estimated tokens, estimated cost, cache hits, duplicates skipped, provider, and model.
- Provider capability cards for active providers and planned architecture targets.
- External services disclosure in `readme.txt`.

### Improved

- AI provider handling and provider diagnostics.
- Translation memory and deduplication before provider requests.
- Scanner and queue workflow visibility.
- Frontend editor UX, loading states, and manual-save flow.
- Language switcher UI and local flag handling.
- Elementor widget display options.
- Setup wizard and dashboard organization.
- WordPress text-domain loading for language-pack readiness.

### Fixed

- Plugin Check errors for WordPress.org preparation.
- SQL prepared statement issues in reviewer-sensitive areas.
- Sanitization, escaping, and nonce handling in admin and frontend actions.
- ZIP package structure for the public plugin slug.
- Public Beta wording and older commercial-facing text.
- Developer-only support notes excluded from the installable ZIP.

## [0.3.29]

### Added

- Translation Style and Tone of Voice settings section for the Public Beta release.
- Translation Mode visibility in scanner and queue statistics.

### Changed

- Documented that per-content-type modes are planned for a future release while the current build uses Global Translation Mode.

## [0.3.28]

### Added

- Scanner and Queue "Translate All" action for processing queued translations in safe provider batches.
- Global Translation Mode and Tone of Voice UI copy.
- Server-side custom instruction length protection.

## [0.3.27]

### Fixed

- Admin asset loading for plugin subpages after the public slug change.
- Remaining public Elementor switcher label using outdated branding.
- Modular settings link to the top-level admin page.

## [0.3.26]

### Added

- Public WordPress.org package name and metadata.
- Translation Mode and Tone of Voice settings for prompt-based AI providers.
- `languages/` folder required by the plugin header.

### Changed

- Default OpenAI model changed to `gpt-4o-mini`.
- Default xAI / Grok model changed to a lightweight default where available.

### Fixed

- Hardened custom-table SQL and local file handling for Plugin Check compatibility.

## [0.3.25]

### Added

- Secure frontend editor Auto Translate workflow.

### Improved

- Frontend editor modal states, textarea resizing, and provider error messaging.
- Manual save flow so AI translation is previewed and edited before saving.

## [0.3.24]

### Improved

- WordPress.org preparation cleanup.
- URL parsing through WordPress helper APIs.
- Uninstall variable prefixing and translator comments.

## [0.3.23]

### Added

- Public Beta Build prepared for WordPress.org review.
- WordPress.org `readme.txt`.
- GPL metadata.
- External service disclosures.

### Changed

- Replaced earlier beta wording with Public Beta Build wording.
