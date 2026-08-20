=== AIT Multilingual Translate ===
Contributors: itdesignsro
Donate link: https://wp-ai.itdesign.biz/support-development/
Tags: translation, ai, multilingual, ecommerce, localization
Requires at least: 6.0
Tested up to: 7.1
Stable tag: 0.4.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI multilingual translation with saved translations, SEO URLs, frontend editing, queues, and WooCommerce/Elementor compatibility.

== Description ==

AIT Multilingual Translate helps site owners translate WordPress content with AI and machine translation providers while saving translations locally for reuse.

The plugin is currently available as a Public Beta Build. Please make a backup before bulk translating production websites.

Language flag icons are bundled locally from the MIT-licensed lipis/flag-icons project. No external request is made to load flag images.

= Key features =

* Select source and target languages.
* Translate with OpenAI, Google Translate, DeepL, Gemini, Grok/xAI, Claude, Yandex Translate, YandexGPT, Mistral AI, DeepSeek, Qwen, or Baidu Qianfan.
* Choose a global Translation Mode / Tone of Voice for AI providers such as SEO Optimized, Marketing, eCommerce, Technical, Legal, Luxury Brand, Friendly, or Custom Prompt.
* Use AI Cost Optimization settings for Cheap, Balanced, or Premium model guidance, temperature control, request limits, token estimates, cache hits, and duplicate-skipped statistics.
* Store translations locally and reuse them until source text changes.
* Scan posts, pages, products, menus, widgets, taxonomy terms, SEO meta, and public custom fields.
* Process translation work in a queue so visitors do not wait for provider calls.
* Edit saved translations from the frontend as an administrator.
* Manage translations in a searchable Translation Matrix.
* Export and import translations as CSV, PO, or MO files.
* Add language switchers with shortcodes, widgets, Elementor, WordPress menus, header, or footer placement.
* Use directory URLs such as `/ka/about/` or query URLs such as `/about/?lang=ka`.
* Includes WooCommerce product and category URL compatibility helpers.
* Includes a debugger, route diagnostics, safe log export, and provider test tools.

= Public Beta =

AIT Multilingual Translate is still under active testing. Bulk translation can consume provider quota and should be tested on staging first. The plugin stores API keys in WordPress options unless you define keys in `wp-config.php`.

= Trademark notice =

WooCommerce and Elementor are trademarks of their respective owners. This plugin is not affiliated with, endorsed by, or sponsored by WooCommerce, Automattic, Elementor, or their parent companies.

= External services =

AIT Multilingual Translate can connect to external translation providers. No provider is contacted unless you configure a provider key and start a provider test, queue process, background queue run, or on-page translation request.

For all providers, the plugin may send source text strings, source language, target language, provider model/endpoint selection, and request metadata required by the provider. API keys are sent only to the selected provider endpoint and are not shown in the debugger or public output.

OpenAI:

* Sends selected strings and language instructions to OpenAI when OpenAI is the active provider.
* Terms: https://openai.com/policies/terms-of-use/
* Privacy: https://openai.com/policies/privacy-policy/

Google Translate:

* Google Translate is used to translate selected source strings when Google Translate is selected as the active provider and the site owner has configured a Google Cloud Translation API key.
* The plugin sends source text strings, source language and target language to Google Cloud Translation API only when the site owner starts a provider test, queue process, background queue run or on-page translation request.
* Terms: https://cloud.google.com/terms
* Privacy: https://policies.google.com/privacy

DeepL:

* Sends selected strings plus source and target language codes to DeepL when DeepL is the active provider.
* Terms: https://www.deepl.com/pro-license
* Privacy: https://www.deepl.com/privacy

Gemini:

* Sends selected strings and language instructions to the Gemini API when Gemini is the active provider.
* Terms: https://ai.google.dev/gemini-api/terms
* Privacy: https://policies.google.com/privacy

Grok/xAI:

* Sends selected strings and language instructions to xAI when Grok/xAI is the active provider.
* Terms: https://x.ai/legal/terms-of-service
* Privacy: https://x.ai/legal/privacy-policy

Claude / Anthropic:

* Sends selected strings, language instructions, and the selected model to the Anthropic Messages API when Claude is the active provider.
* Terms: https://www.anthropic.com/legal/commercial-terms
* Privacy: https://www.anthropic.com/legal/privacy

Yandex Translate:

* Sends selected strings, source and target language codes, and the configured folder ID to Yandex Cloud Translate when Yandex Translate is the active provider.
* Terms: https://yandex.com/legal/cloud_termsofuse/en/
* Privacy: https://yandex.com/legal/confidential/

YandexGPT:

* Sends selected strings, language instructions, the configured folder ID, and the selected model to YandexGPT when YandexGPT is the active provider.
* Terms: https://yandex.com/legal/cloud_termsofuse/en/
* Privacy: https://yandex.com/legal/confidential/

Mistral AI:

* Sends selected strings, language instructions, and the selected model to the Mistral API when Mistral AI is the active provider.
* Terms: https://legal.mistral.ai/terms
* Privacy: https://legal.mistral.ai/terms/privacy-policy

DeepSeek:

* Sends selected strings, language instructions, and the selected model to the DeepSeek API when DeepSeek is the active provider.
* Terms: https://cdn.deepseek.com/policies/en-US/deepseek-open-platform-terms-of-service.html
* Privacy: https://cdn.deepseek.com/policies/en-US/deepseek-privacy-policy.html

Qwen / Alibaba Cloud Model Studio:

* Sends selected strings, language instructions, the selected model, and the selected service region to Alibaba Cloud Model Studio when Qwen is the active provider.
* Terms: https://www.alibabacloud.com/help/en/legal/latest/alibaba-cloud-international-website-product-terms-of-service-v-3-8-0
* Privacy: https://www.alibabacloud.com/help/en/legal/latest/historic

Baidu Qianfan:

* Sends selected strings, language instructions, and the selected model to Baidu Qianfan when Baidu Qianfan is the active provider.
* Terms: https://intl.cloud.baidu.com/en/doc/qianfan/s/Cmn5zc5tn
* Privacy: https://intl.cloud.baidu.com/en/doc/Agreements/s/Plr0fi68q-intl-en

== Installation ==

1. Upload the `ait-multilingual-translate` folder to `/wp-content/plugins/` or install the ZIP through **Plugins > Add New > Upload Plugin**.
2. Activate **AIT Multilingual Translate**.
3. Open **AI Translate** in the WordPress admin menu.
4. Choose source and target languages.
5. Select a provider and add the provider API key.
6. Run the scanner to collect site strings.
7. Process the translation queue.
8. Add a language switcher using `[aitmt_language_switcher]`, a widget, Elementor, or a WordPress menu item.

== Frequently Asked Questions ==

= Does AIT Multilingual Translate translate pages on every visit? =

No. The recommended workflow is to scan strings, process them in the queue, save translations locally, and serve saved translations to visitors.

= Can I use the plugin without an AI provider? =

Yes. You can scan strings and manually edit translations in the Translation Matrix. Provider translation requires a provider API key.

= Does the plugin support WooCommerce? =

The Public Beta Build includes WooCommerce product and product-category URL compatibility helpers and scanner coverage for product content. Always test stores on staging before bulk translation.

= Where are translations stored? =

Translations are stored in a custom WordPress database table named with the site prefix, usually `wp_aitmt_translations`.

= Are API keys visible in logs? =

The debugger masks provider keys. Safe debug exports redact secrets and sensitive data before inclusion in reports.

= Can I define API keys in wp-config.php? =

Yes. Supported constants are `AITMT_OPENAI_API_KEY`, `AITMT_GEMINI_API_KEY`, `AITMT_GROK_API_KEY`, `AITMT_GOOGLE_TRANSLATE_API_KEY`, `AITMT_DEEPL_API_KEY`, `AITMT_CLAUDE_API_KEY`, `AITMT_YANDEX_TRANSLATE_API_KEY`, `AITMT_YANDEXGPT_API_KEY`, `AITMT_MISTRAL_API_KEY`, `AITMT_DEEPSEEK_API_KEY`, `AITMT_QWEN_API_KEY`, and `AITMT_BAIDU_API_KEY`.

== Screenshots ==

1. Dashboard with Public Beta notice and quick setup areas.
2. Setup Wizard for languages, providers, API keys, scanning, and frontend editor.
3. Translation Matrix with search, status filters, pagination, and bulk save.
4. Scanner and queue controls for collecting and translating strings in batches.
5. Frontend editor toolbar and modal for administrator translation corrections.
6. Elementor language switcher widget controls.
7. WordPress menu language switcher setup.
8. Debugger with provider test, route diagnostics, queue status, and safe log export.

== Changelog ==

= 0.4.0 =

* Added protected-content placeholders that preserve scripts, styles, templates, code samples, shortcodes, comments, PHP fragments, and template syntax byte-for-byte.
* Added recursive no-translate exclusions and regional locale handling with exact-locale lookup plus base-language fallback.
* Added a separate default frontend language while keeping the original content language unchanged.
* Added Claude, Yandex Translate, YandexGPT, Mistral AI, DeepSeek, Qwen, and Baidu Qianfan provider adapters with unsaved connection testing.
* Added provider credential constants, model and region settings, configuration signatures, migration backup, and cache diagnostics.
* Added canonical and hreflang output for enabled language variants.
* Added dependency-free regression tests and mocked WordPress HTTP adapter tests that never contact provider services.
* Improved Google Translate key handling by sending the key in an HTTP header instead of the request URL.

= 0.3.40 =

* Added opt-in Database Maintenance with grouped statistics, dry runs, confirmation gates, and bounded cleanup batches.
* Added WP-CLI maintenance commands and a separate runtime cache usage table.
* Disabled page-load provider translation and runtime database storage by default.
* Added runtime request locks, page signatures, normalized hashing, legacy hash lookup, source type validation, and cache capacity controls.
* Limited runtime DOM processing to visible human-readable content and blocked private WooCommerce, AJAX, REST, preview, feed, XML, sitemap, script, style, hidden, and technical data.
* Changed legacy writes to atomic inserts that preserve published, manual, imported, and draft translations.
* Replaced unbounded page-load queue deletion with resumable batches.

= 0.3.39 =

* Added safe-by-default provider pricing notices, setup assistants, quota/budget guidance, and API cost estimator UI.
* Changed new-install defaults to conservative plugin-side character limits, smaller batches, and disabled background/page-load translation behavior.
* Improved target-language search so language codes such as `ru` match the correct language.
* Added free-quota recommendations and provider documentation shortcuts inside the provider configuration UI.
* Improved onboarding and setup wizard messaging for safer provider setup, staging-first testing, and small-batch translation.
* Improved frontend translation/editor guidance around saved translations, cache hits, and provider-assisted translation.
* Improved scanner, translation matrix, and documentation messaging around queue safety, cleanup, and cost-conscious workflows.
* Improved performance guidance by emphasizing Translation Memory, deduplication, conservative batches, and disabled expensive automation defaults for new installs.

= 0.3.38 =

* Clarified queue source reporting by separating queued characters from historical total characters.
* Added a guarded page-load queue cleanup action for sites where page-load collection was previously enabled.
* Added a production warning when page-load collection is enabled.

= 0.3.37 =

* Added a guarded cleanup action for technical/non-translatable queued rows such as data URIs, base64 payloads, URLs, hashes, IDs, JSON/settings data, asset paths, and code fragments.
* Added skipped-string diagnostics with top rejection reasons and technical samples.
* Blocked Translate All when queued rows contain unknown or technical/non-translatable items.
* Improved Translate All estimates with blocked technical rows/characters separated from billable unique source strings and target-language jobs.
* Added unsafe page-load guards for customizer, Elementor preview, WooCommerce cart/checkout/add-to-cart/remove-item, filter, sort, and preview requests.
* Prevented source_type=unknown rows from being created when source metadata cannot be determined.

= 0.3.36 =

* Blocked unsafe `source_type=unknown` queued rows from provider processing.
* Added a Queue Debug Report with top source types, object IDs, field keys, target-language counts, duplicate hashes, and longest queued strings.
* Added a guarded cleanup action for queued rows with missing/unknown source metadata.
* Improved Translate All estimates to separate total queued rows, unique source strings, target-language jobs, billable characters, and per-language character totals.
* Tightened scanner guards for technical strings, JSON/settings data, classes, URLs, hashes, short values, and oversized strings.

= 0.3.35 =

* Added queue lock and processing status safeguards for translation batches.
* Added retry limits and failed status for problematic queued translations.
* Added Translate All cost estimate and explicit confirmation before bulk processing.
* Added provider usage logging and source reporting for queued translations.
* Changed new-install defaults so page-load translation, background processing, and scan-on-save stay disabled until explicitly enabled.
* Narrowed Elementor scanning to visible human-readable fields.
* Added Google Cloud Translation API billing warning and safer local quota defaults.

= 0.3.34 =

* Updated DeepL Terms and Privacy Policy URLs in readme.txt for WordPress.org review.

= 0.3.33 =

* Renamed public plugin branding to AIT Multilingual Translate.
* Removed WordPress.org restricted/trademark-sensitive wording from the public plugin name.
* Reworked internal prefixing from wpait/WPAIT toward aitmt/AITMT naming.
* Removed custom updater / self-update override logic for WordPress.org compliance.
* Improved WordPress enqueue handling for JavaScript and CSS.
* Improved external services disclosure in readme.txt.
* Removed or corrected broken external service legal/privacy links.
* Improved plugin directory/path handling using WordPress helper functions.
* Improved output buffering lifecycle.
* Improved output escaping in frontend/admin rendering.
* Restored target language search in the dashboard and setup wizard after the public prefix cleanup.
* Restored frontend language switcher styling for shortcode, Elementor widget, automatic placement, and WordPress menu output.
* Restored frontend editor editable text detection and AJAX actions after the final `aitmt` prefix rename.
* Tested the updated package with Plugin Check.
* Prepared updated ZIP package for WordPress.org review.

= 0.3.32 =

* Renamed the final WordPress.org submission package to AIT Multilingual Translate.
* Updated the plugin slug, folder, ZIP name, and text domain to `ait-multilingual-translate`.
* Removed beta self-update/repair updater hooks for WordPress.org compliance.
* Updated external-services disclosure and generated log directory handling.
* Added explicit output-buffer shutdown handling for review safety.

= 0.3.31 =

* Renamed the public WordPress.org plugin name to AIT Multilingual Translate.
* Updated the submission slug and package root to `ait-multilingual-translate`.
* Updated the text domain and language template filename for WordPress.org language-pack readiness.
* Updated public-facing branding, readme text, and WordPress.org trademark wording.
* Kept internal prefixes, option names, database tables, shortcodes, translation engine, queue, scanner, routing, Elementor widget, frontend editor, and WooCommerce compatibility logic unchanged.

= 0.3.30 =

* Added AI Cost Optimization settings for quality mode, temperature, request character limits, estimated per-request cost limits, model guidance, and token/cost statistics.
* Added safe deduplication before provider requests and translation-memory cache-hit handling for frontend auto-translate.
* Added provider capability cards for active providers and planned architecture targets without enabling unfinished provider API integrations.
* Loaded the WordPress text domain for language-pack readiness and disabled the older internal dictionary fallback.
* Updated the public package slug to `ait-multilingual-translate`.
* Kept translation engine, queue architecture, scanner collection logic, routing, WooCommerce handling, translation matrix, and language switcher behavior unchanged.

= 0.3.29 =

* Finalized the Translation Style / Tone of Voice settings section for the Public Beta release.
* Added Translation Mode visibility to Scanner and Queue statistics.
* Documented that per content type modes are planned for a future release while the current build uses Global Translation Mode.
* Kept translation engine, queue architecture, scanner collection logic, routing, WooCommerce handling, translation matrix, and language switcher behavior unchanged.

= 0.3.28 =

* Added a Scanner and Queue "Translate All" action that processes queued translations in safe provider batches with quota/time-limit guidance.
* Finalized Global Translation Mode / Tone of Voice UI copy and server-side custom instruction length protection.
* Kept translation engine, queue architecture, scanner collection logic, routing, WooCommerce handling, translation matrix, and language switcher behavior unchanged.

= 0.3.27 =

* Fixed admin asset loading for all plugin subpages after the public slug change.
* Replaced the remaining public Elementor switcher label that used a previous public label.
* Updated the modular settings link to the new top-level admin page.
* Kept translation engine, queue, scanner, routing, WooCommerce handling, translation matrix, and language switcher behavior unchanged.

= 0.3.26 =

* Prepared the public WordPress.org package name, metadata, and build structure for AIT Multilingual Translate.
* Added Translation Mode / Tone of Voice settings for prompt-based AI providers.
* Switched default OpenAI model to `gpt-4o-mini` and Grok default to a lightweight model where available.
* Hardened custom-table SQL and local file handling for WordPress.org Plugin Check compatibility.
* Kept translation engine, queue, scanner, routing, WooCommerce handling, translation matrix, and language switcher behavior unchanged.

= 0.3.25 =

* Added secure frontend editor Auto Translate so administrators can request an AI/provider translation inside the edit modal, review it, and save manually.
* Improved frontend editor modal loading state, textarea auto-resize, mobile spacing, and provider error messaging.
* Kept translation engine, queue, scanner, routing, WooCommerce handling, translation matrix, and language switcher behavior unchanged.

= 0.3.24 =

* Replaced remaining `parse_url()` calls with WordPress `wp_parse_url()` for Plugin Check compatibility.
* Added translator comments and documented safe internal HTML output paths.
* Improved uninstall variable prefixing for WordPress Coding Standards.
* Kept translation engine, queue, scanner, routing, WooCommerce handling, and language switcher behavior unchanged.

= 0.3.23 =

* Public Beta Build prepared for WordPress.org submission.
* Added WordPress.org `readme.txt`.
* Added GPL license file and plugin header license metadata.
* Replaced earlier beta wording with "Public Beta Build".
* Hardened uninstall table-name handling.
* Preserved translation engine, queue processing, scanner, routing, provider logic, frontend editor, WooCommerce compatibility, Elementor widget logic, and language switcher core logic.

= 0.3.22 =

* Added menu language switcher anchor protection for themes that rewrite menu links.

= 0.3.21 =

* Prevented the frontend language URL rewriter from overwriting WordPress menu language switcher links.

= 0.3.20 =

* Improved menu language switcher behavior for current-language switcher items.

== Upgrade Notice ==

= 0.4.0 =
Adds protected-content restoration, regional locales, a separate frontend default language, and seven provider adapters. Back up settings and test provider credentials on staging before production use.

= 0.3.40 =
Adds disabled-by-default runtime storage, request locks, safer visible-text extraction, and opt-in batched database maintenance for large translation tables.

= 0.3.39 =
Adds safer API defaults and provider pricing guidance to help prevent unexpected translation costs.

= 0.3.38 =

Clarifies queue source reporting and adds a guarded page-load queue cleanup action for sites where page-load collection was previously enabled.

= 0.3.37 =

Adds queue safety guards and cleanup tools to prevent technical strings or unknown source rows from being sent to translation providers.

= 0.3.36 =

Blocks unknown queued rows from provider processing and adds diagnostics/cleanup for inflated queues. Open Scanner > Queue Debug Report before running Translate All on production.

= 0.3.35 =

Adds queue locks, retry limits, Translate All confirmation, usage logging, and safer new-install defaults to reduce unexpected provider usage. Review local quota settings before bulk translation.

= 0.3.34 =

Updates DeepL legal links in readme.txt for WordPress.org review.

= 0.3.33 =

Updates public branding to AIT Multilingual Translate, restores dashboard language search, language switcher styling, and frontend editor bindings after the final WordPress.org compliance cleanup.

= 0.3.32 =

This build uses the final `ait-multilingual-translate` slug/text domain and removes the beta self-update helper. Test on staging before replacing older beta builds.

= 0.3.31 =

Renames the public WordPress.org package to AIT Multilingual Translate and updates the slug/text domain. Test on staging before replacing an installed beta build.

= 0.3.30 =

Adds AI Cost Optimization, provider capability cards, language-pack readiness, and the final public package slug. Test on staging before bulk translation.

= 0.3.29 =

Final Tone of Voice polish and Scanner/Queue visibility for the selected global translation mode.

= 0.3.28 =

Adds a safe Scanner and Queue "Translate All" action plus final Tone of Voice UI polish. Test provider quota on staging before bulk translation.

= 0.3.27 =

Fixes admin styling on plugin subpages after the public slug change. No translation-engine or routing changes.

= 0.3.26 =

Public Beta Build package cleanup for WordPress.org, with Tone of Voice settings and Plugin Check hardening.

= 0.3.25 =

Adds frontend editor Auto Translate without changing queue, routing, WooCommerce, or switcher logic.

= 0.3.24 =

Controlled WordPress.org preparation cleanup. No translation-engine or routing changes.

= 0.3.23 =

Public Beta Build for WordPress.org preparation. Back up production websites before bulk translating and test provider quota settings on staging first.
