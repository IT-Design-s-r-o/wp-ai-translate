# AIT Multilingual Translate

**0.4.30 · Public beta** · See [release notes](CHANGELOG.md).

![AIT Multilingual Translate](wordpress-org-assets/banner-772x250.png)

From **Overview**, choose a homepage or site content, target languages, translation provider and limits. Calculating saves your selections and pauses previous queued work. Check the totals before sending texts. The approved character count includes retries. Provider charges depend on your account.

Translate a single published page, select the text to send and preview the cost. Save drafts for review. For larger projects, collect public WordPress, Elementor and WooCommerce content, work through the queue and reuse previous translations. The dashboard separates the last public HTML check from the archive of collected strings. AIT includes English, Russian and Georgian admin text.

## Overview

Results shows verified matches in public HTML. Use the scope selector to estimate only Elementor popups, homepage gaps plus published popups, or eligible gaps across the checked pages. The homepage option uses the last check for the static homepage, and scans all eligible published popup templates, even conditional ones. Check the estimate under Translation before approving. Review individual matches under Languages. Archive counts all saved originals across all targets, including unused templates. Its empty cells are not a job list.

## Public pages and popups

In Overview, use **Check without translation** to compare enabled public pages, posts, products and product categories with each target language. Leave the tab open during the check. It uses signed anonymous same-site requests and does not contact translation providers. Page text counts per occurrence. Embedded Elementor dialogs count once per template, normalized source and language. All occurrences must match for a dialog text to count as verified. The page breakdown excludes dialogs. An unchanged automatic translation needs verification. Unavailable pages are reported separately. The result is a dated snapshot of server HTML. It cannot test JavaScript-only states, personalization, browser caches or translation quality.

Open **Pages and exclusions** to exclude or restore pages. This keeps content and existing translations. The public check runs again after a change. **Checked pages and embedded popups** matches missing public texts against enabled authored sources. **Elementor popups only** covers all eligible published Elementor dialogs, including conditional dialogs. Both actions prepare an estimate, using saved limits unless you explicitly select the Google profile for this run. Choose **Start translation** to approve. Unmatched theme strings, changed layouts, unpublished drafts, identical auto-translations and rejected responses can still require review. The percentage is not a quality score.

Use **Translate again** on an eligible published machine translation to request an alternative for one original after confirming the provider and size. This uses the site's provider and quota. AIT caches the suggestion for five minutes. Compare the result, insert it into the editor and save if desired.

For a new calculation, keep **All published Elementor popups** checked to include eligible authored text from published, non-password-protected popup templates, even those displayed conditionally. Review the estimate before starting. The popup summary counts saved translations separately. On HTTPS, later dialog content can retrieve saved translations for its template using text hashes through WordPress AJAX. Test any add-on widgets, dynamic content and the actual popup triggers on staging.

**Requires:** WordPress 6.0 or newer and PHP 7.4 or newer. **Local test environment** WordPress 6.5.5. **License:** [GPLv2 or later](LICENSE).

## Review a Georgian menu

In Translations, choose Georgian and search for the original text. Correct each flagged label and check the page while signed out. A writing-system check can catch unrelated alphabets. It cannot judge the meaning of a translation. Imported and manual entries take priority. Clear full-page caches after correcting the menu.

## MyMemory speed

With MyMemory selected, open Overview or Scanner and Queue. Keep the existing requests-per-minute setting or apply Gentle (5), Balanced (15) or Fast (30). These local ceilings apply to MyMemory requests across the site, including the page wizard. Select a profile before starting the wizard. Applying a profile does not start translation, change the saved global limit, clear usage or raise provider quotas.

The queue estimates time remaining from the limit and then from recent completed work. AIT displays local daily or monthly quota warnings when the remaining work may not fit. The actual finish time depends on WP-Cron, hosting and MyMemory. Keep the single-page wizard tab open while it saves drafts.

## First translation

New here? Follow [installation and safe upgrades](docs/installation.md), then the [step-by-step user guide](docs/user-guide.md). See [provider setup and billing](docs/providers.md), the [FAQ](docs/faq.md) and the [screen guide](docs/screenshots/README.md).

For a store, [install the official language packs](docs/store-language-packs.md) first. AIT uses native PHP and JavaScript catalogs on Classic and Blocks screens. Use [System translations](docs/static-system-labels.md) to review a missing label without scanning private checkout or order data.

Public discovery and confirmed queue additions can advance in the open Scanner tab. Viewing progress never authorizes translation. Questionable results in an ordered Google batch can stay unpublished while valid results are retained. Database Maintenance offers optional, confirmed cleanup of a disabled language.

1. Install the plugin ZIP on staging and open **AI Translate > Setup Wizard**.
2. Select the original language, one target language and a small set of published sources.
3. Select MyMemory without a key or enter the credentials for another provider. Set quotas both in the plugin and in the provider account. For manual translation, no key is needed.
4. Use **Scanner Preview** to check individual fields. Review estimated characters and jobs before confirming the translation. Background processing through WP-Cron is optional.
5. Check saved translations in the **Translation Matrix**. Add a menu switcher or `[aitmt_language_switcher]` and verify the result as a visitor.

## What it covers

- WordPress pages, posts, menus and selected taxonomy and SEO fields; structured Elementor content; WooCommerce products, categories and selected attributes.
- Source selection and persistent field or object exclusions. Saved manual translations are separate from queued work.
- Translation memory, manual review, frontend editing for administrators and CSV, PO and MO import/export.
- Per-language queue processing, pause/resume, usage reporting and local request and character limits.
- Google Cloud Translation, DeepL and other administrator-configured providers. See the [provider disclosures](readme.txt) for the full list and data sent.

Provider prices, credits and free-tier rules depend on the account. An estimate is not a bill or a guarantee of zero charges. Review machine output, especially for product names and specialist terms.

## Screenshots and documentation

[Coverage](wordpress-org-assets/screenshot-1.png) · [Popup review](wordpress-org-assets/screenshot-2.png) · [Translation setup](wordpress-org-assets/screenshot-3.png) · [Editor](wordpress-org-assets/screenshot-4.png) · [Languages](wordpress-org-assets/screenshot-5.png) · [Providers](wordpress-org-assets/screenshot-6.png)

### Connecting a provider

Open Settings → Translation Provider or Setup Wizard → Provider and key. Select a service, open the API guide, check the account and set spending limits. Test connection uses a short sample and can be billable. Save settings separately. Empty key fields keep existing credentials. Server configuration takes precedence.

For Yandex Translate the [service guide](https://yandex.cloud/ru/docs/translate/operations/translate) shows a folder ID, while the [REST reference](https://yandex.cloud/ru/docs/translate/api-ref/Translation/translate) specifies omitting it for service accounts. AIT sends a nonempty folder ID exactly once, or omits the parameter if blank. Existing values are retained. YandexGPT has a separate key and requires its folder ID for the model URI.

### Single-page translation

Open **New translation** or use the action on a published WordPress page. Only supported page fields from the configured scanner are included. Global templates, runtime text and arbitrary custom fields are outside this preview. Each unique string counts once. Existing translations are protected, and matching empty queue entries require explicit selection. Other site automations continue independently. Drafts enter the shared translation editor. Publishing later can affect matching text elsewhere.

Review the editable USD prices per million before confirming. Reference prices come from [Basic NMT](https://cloud.google.com/translate/pricing), [GPT-4o mini](https://developers.openai.com/api/docs/models/gpt-4o-mini), [GPT-4o](https://developers.openai.com/api/docs/models/gpt-4o) and [GPT-4.1 mini](https://developers.openai.com/api/docs/models/gpt-4.1-mini). Token estimates use UTF-8 bytes / 3, estimated identifiers and prompt overhead, with similar output length. Prices exclude credits, minimum charges, subscriptions, reasoning, taxes and any custom terms. Adjusting a rate affects this preview only. Usage and provider invoices may differ.

Confirmation covers the displayed selection. It expires after 30 minutes or a new quote by the same administrator. MyMemory can extend the time window to accommodate slower profiles. Keep the tab open. Stopping allows an in-flight batch to finish. After an interruption, check drafts and provider usage before repeating any request.

[User documentation](https://wp-ai.itdesign.biz/documentation/) · [Changelog](CHANGELOG.md) · [Maintenance guide](docs/RUNTIME-DATABASE-MAINTENANCE.md) · [Directory asset handoff](docs/directory-assets.md)

## Support Development

Help us improve AIT Multilingual Translate, develop new features and maintain compatibility with WordPress. Support is voluntary and does not unlock or restrict any plugin features.

[Support us via PayPal](https://paypal.me/wpaitranslate) or visit the [development support page](https://wp-ai.itdesign.biz/support-development/). Thank you for supporting independent plugin development.

## Development

See [CONTRIBUTING.md](CONTRIBUTING.md) before opening a pull request. Report security issues privately as described in [SECURITY.md](SECURITY.md).

