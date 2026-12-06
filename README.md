# AIT Multilingual Translate

**0.4.8 Public Beta Build** · [Download the installable ZIP](https://github.com/IT-Design-s-r-o/wp-ai-translate/releases/download/v0.4.8/ait-multilingual-translate.zip) · [Release notes and verification](docs/releases/0.4.8/notes.md)

![AIT Multilingual Translate](wordpress-org-assets/banner-772x250.png)

Translate selected WordPress pages, posts, Elementor fields and WooCommerce catalog content. Review the queue before sending text to a provider and keep translations locally for reuse. Public HTML discovery in 0.4.6 requests the source language explicitly, verifies the configured blog and shop, and can continue beyond the first batch of objects. An empty queue does not imply complete site coverage. Final WordPress 7.2 compatibility is not claimed.

**Requires:** WordPress 6.0 or newer and PHP 7.4 or newer. **Tested up to:** WordPress 7.1. **License:** [GPLv2 or later](LICENSE).

## First translation

New here? Follow [installation and safe upgrades](docs/installation.md), then the [step-by-step user guide](docs/user-guide.md). See [provider setup and billing](docs/providers.md), the [FAQ](docs/faq.md) and the [screen guide](docs/screenshots/README.md).

For a store, [install the official language packs](docs/store-language-packs.md) first. Version 0.4.8 uses native PHP and JavaScript catalogs on Classic and Blocks screens. Use [System translations](docs/static-system-labels.md) to review a missing label without scanning private checkout or order data.

Public discovery and confirmed queue additions can advance in the open Scanner tab. Viewing progress never authorizes translation. Questionable results in an ordered Google batch can stay unpublished while valid results are retained. Database Maintenance offers optional, confirmed cleanup of a disabled language.

1. Install the plugin ZIP on staging and open **AI Translate > Setup Wizard**.
2. Select the original language, one target language and a small set of published sources.
3. For machine translation, add your own provider key. Set quotas both in the plugin and in the provider account. For manual translation, no key is needed.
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

[Dashboard](wordpress-org-assets/screenshot-1.png) · [Languages](wordpress-org-assets/screenshot-2.png) · [Provider](wordpress-org-assets/screenshot-3.png) · [Budget](wordpress-org-assets/screenshot-4.png) · [Translation Matrix](wordpress-org-assets/screenshot-5.png) · [Scanner](wordpress-org-assets/screenshot-6.png) · [Tools & Support](wordpress-org-assets/screenshot-7.png) · [Translated page](wordpress-org-assets/screenshot-8.png)

[User documentation](https://wp-ai.itdesign.biz/documentation/) · [Changelog](CHANGELOG.md) · [Maintenance guide](docs/RUNTIME-DATABASE-MAINTENANCE.md) · [Directory asset handoff](docs/directory-assets.md)

## Support Development

Help us improve AIT Multilingual Translate, develop new features and maintain compatibility with WordPress. Support is voluntary and does not unlock or restrict any plugin features.

[Support us via PayPal](https://paypal.me/wpaitranslate) or visit the [development support page](https://wp-ai.itdesign.biz/support-development/). Thank you for supporting independent plugin development.

## Development

See [CONTRIBUTING.md](CONTRIBUTING.md) before opening a pull request. Report security issues privately as described in [SECURITY.md](SECURITY.md).

