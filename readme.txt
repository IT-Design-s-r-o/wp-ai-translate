=== AIT Multilingual Translate ===
Contributors: itdesignsro
Donate link: https://wp-ai.itdesign.biz/support-development/
Tags: translation, ai, multilingual, ecommerce, localization
Requires at least: 6.0
Tested up to: 7.1
Stable tag: 0.4.8
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Translate pages, Elementor content and WooCommerce products with translation memory, a background queue and controls for provider usage.

== Description ==

Choose what to translate, review the queue and keep the results in WordPress. Start with one published page and one target language before translating the rest of the site.

= Choose what to translate =

Scan published pages and posts, individual Elementor widget fields, WooCommerce products and product categories. Include navigation labels, selected attributes or supported SEO metadata when needed. Scanner Preview shows the source object and field. Exclude a field or an entire object without deleting its saved translations.

= Manage provider usage =

Choose Google Cloud Translation or another provider. Review pending jobs and characters, set limits and run the queue manually or with WP-Cron. Pause and resume from the dashboard. Estimates do not account for all provider credits or charges.

= Review and publish =

Translation memory reuses a saved translation for matching source text and target language. Review machine translations in the Translation Matrix, edit them on the frontend as an administrator, or import and export CSV, PO and MO files. Visitors can switch language using a menu, shortcode, widget or Elementor switcher. Flag images are bundled locally.

This is a public beta. Test your theme, dynamic content and store on staging; machine translations may need human editing.

= Storefront and privacy =

Product and category descriptions are public content. Cart, Checkout and My Account are not scanner sources. For static interface labels, Classic and Blocks use installed language packs. In Scanner or Translations, search System translations to review a missing plain-text label by catalog, context and language. You can save a manual override or explicitly approve a provider job. Opening a private page does not authorize provider use or send billing fields for translation.

= Trademark notice =

WooCommerce and Elementor are trademarks of their respective owners. This plugin is not affiliated with, endorsed by, or sponsored by WooCommerce, Automattic, Elementor, or their parent companies.

= External services =

No keys are bundled. Provider tests, manual or enabled background runs, and optional on-page translation use the credentials you configure.

Requests to the selected provider include source strings, languages, credentials and any required model, region or routing metadata.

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

1. Back up the site. In Plugins > Add New > Upload Plugin, select the installation ZIP and activate AIT Multilingual Translate.
2. Open AI Translate > Setup Wizard. Choose the language of the original content and one target language.
3. To use machine translation, configure a provider key and set request and character limits. Also configure quotas in the provider account. A key is not required for manual translation.
4. Open Scanner, select sources and preview the strings. Review the estimate before starting Translate website. Enable background processing only when you are ready.
5. Review the results in Translations. Add a menu switcher or the [aitmt_language_switcher] shortcode and check the translated page as a visitor.
6. For a store, install official WordPress and WooCommerce translations for each target locale. On staging, use Settings > General > Site Language and Dashboard > Updates > Update Translations. Restore the intended site language afterward. AIT does not download language packs.

== Frequently Asked Questions ==

= Why are some checkout labels still in English? =

Check whether the correct locale has a WooCommerce language pack. Blocks use script-specific JSON files as well as PHP translations. Use System translations for supported singular labels. Account details, customer names and order data are intentionally not machine translated.

= Will a visitor trigger a paid request? =

Page-load translation is off by default. In the recommended workflow the queue prepares translations and visitors see the saved results. Enabling page-load translation or background processing can generate provider traffic.

= Do local limits guarantee free translation? =

No. Local limits apply to this installation, not other applications using the same account. Set provider-side quotas and billing alerts, start with a small batch, and check actual usage in your provider console.

= Can I work without a provider key? =

Yes. Scan the site and enter or import your own translations in the Translation Matrix. An API key is needed only for provider-assisted translation.

= What happens when I exclude an Elementor field or product? =

Scanner exclusions control future collection. They do not delete existing manual or published translation memory. Use Scanner Preview to include the field or object again.

= How do I check a translated page? =

Add a language switcher, open a published page as a visitor and choose the target language. Check menus, product attributes and SEO text separately; not every string generated by a theme or third-party widget is a scanner source.

= Where are credentials and translations kept? =

Translations are stored in the WordPress database. Provider credentials can be configured in plugin settings or through supported wp-config.php constants. Review diagnostic exports before sharing them.

== Screenshots ==

1. Dashboard overview with translation progress and character budget.
2. Language settings for the original content and target languages.
3. Translation provider settings and account configuration.
4. Budget and automation settings for requests and background work.
5. Translation Matrix for reviewing saved translations by language.
6. Scanner queue estimate and budget confirmation before translation.
7. Tools & Support, including optional support for plugin development.
8. A translated Elementor page viewed as a visitor in Georgian.
9. Search installed system translations by source label, catalog and target language.
10. Georgian Classic Cart totals on a demonstration store.
11. Payment options and the order button on a Georgian Blocks checkout.

== Changelog ==

= 0.4.8 =
* Review installed system labels in Scanner or Translations. Apply a manual translation to a specific catalog and context or approve a missing label for the normal budget-controlled queue.
* Reuse approved plain-text labels in PHP and WooCommerce Blocks without collecting checkout fields or translating private document HTML.
* Separate saved storefront labels from private customer data and use native language packs on supported WooCommerce routes.
* Provide a Translation Matrix link for administrators on private pages. No translation or queue reset on upgrade.

= 0.4.7 =
* Isolate suspect Google queue results when response order is reliable. Retain accepted translations and the request's character reservation.
* Follow public discovery and confirmed additions without reloading. Monitor worker progress without starting a provider request.
* Review and explicitly remove records for a disabled language in Database Maintenance.

= 0.4.6 =
* Public HTML discovery requests the source language explicitly and checks a fresh, non-cacheable response.
* Verify the configured posts index and shop archive; continue discovery beyond the first catalog batch.

= 0.4.5 =
* Diagnostic build: show why anonymous HTML verification failed without recording the response or following redirects.
* Correct sentence punctuation filtering and idle queue progress. No automatic recovery or retranslation on upgrade.

= 0.4.4 =
* Separate anonymous runtime collection and queue processing from synchronous translation.
* Preview public HTML and confirm recovery of rediscovered skipped jobs without resetting Translation Memory.
* Distinguish queue progress from site coverage. Protect private commerce pages and redact credential-bearing diagnostics.

= 0.4.3 =
* Group queue jobs by enabled language route and resume authorized work after temporary limits.
* Restore optional donation links on the plugin dashboard, Tools & Support and Installed Plugins. Preserve saved donation URLs when unrelated settings are updated.
* Reserve provider budget before dispatch and recheck scanner-owned post fields before translation.
* Add a translation dashboard, a Google quota preset and a Tools & Support menu.
* Refresh language-specific LiteSpeed cache entries after publishing or editing translations. Translate supported SEO description and title metadata.
* Preserve the original PHP upload path for translation imports and use finalized attachment metadata for alt text and captions.

Earlier changes are listed in CHANGELOG.md in the plugin package.

== Upgrade Notice ==

= 0.4.8 =
Back up files and database, pause active work and replace the plugin without uninstalling. Existing translations and budget history are retained. Check store language packs before resuming work.

= 0.4.7 =
Existing translations and budget history are retained. A previously failed worker does not restart automatically. Review the remaining budget before explicitly restarting it.

= 0.4.6 =
Restart any open public HTML preview. Existing translations and provider budgets are retained.

= 0.4.5 =
Repeat the public HTML preview to collect verification reasons. Old previews contain no reason codes. This diagnostic build does not change provider limits or start translation.

= 0.4.4 =
Back up the database. On Scanner, preview public pages and review the estimate before confirming recovery. Updating does not requeue skipped translations automatically.

= 0.4.3 =
Back up the database and plugin. Test on staging and review target languages and quotas before resuming an older queue. Existing translations and custom donation URLs are preserved.
