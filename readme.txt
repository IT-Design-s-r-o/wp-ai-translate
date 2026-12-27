=== AIT Multilingual Translate ===
Contributors: itdesignsro
Donate link: https://wp-ai.itdesign.biz/support-development/
Tags: translation, ai, multilingual, ecommerce, localization
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 0.4.30
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Translate your pages and WooCommerce products into other languages. Check the cost before you start and review drafts before publishing.

== Description ==

Start with a single page. Choose a target language, see the text AIT found and select the strings you want to translate. Review the estimated cost before you send anything. The page wizard saves drafts so you can check the wording before visitors see it.

= Translate one page or manage a site =

* Use New translation for a published page. Type translations yourself, try MyMemory without a key or configure another provider.
* Compare the original with each translation in the editor. Switch to the full matrix to review several languages at once.
* See how many collected strings are published, awaiting review or missing in each language. Coverage reflects discovered text, so an empty queue does not guarantee complete site coverage.
* Use the WordPress interface language or choose a personal AIT language. English, Russian and Georgian are included.

= Public pages and Elementor dialogs =

Check without translation compares public server HTML to published translations. Page totals exclude dialogs. Each distinct text in an embedded popup counts once per template and language. A mismatch in any copy remains visible. JavaScript-only content is outside this measurement.

Overview can exclude and restore pages, calculate eligible missing texts from checked pages, or calculate all published Elementor dialogs. A calculation requires a separate confirmation before translation. Translate again sends one original to the selected provider after confirmation and displays a suggestion for review. Save it explicitly to change the published version.

= Follow the queue =

MyMemory speed profiles let you set a local ceiling of 5, 15 or 30 requests per minute. Existing limits apply until you select a profile. Daily and monthly limits still apply. The queue estimates the finish time using recent progress and warns when the remaining work may exceed a local quota. Actual speed depends on WP-Cron, hosting and the provider.

= Choose what to translate =

Scan published pages and posts, individual Elementor widget fields, WooCommerce products and product categories. Include navigation labels, selected attributes or supported SEO metadata when needed. Scanner Preview shows the source object and field. Exclude a field or an entire object without deleting its saved translations.

= Manage provider usage =

Choose Google Cloud Translation or another provider. Review pending jobs and characters, set limits and run the queue manually or with WP-Cron. Pause and resume from the dashboard. Estimates do not account for all provider credits or charges.

Manual Scan Site places new jobs on hold until you confirm the estimate in Scanner. Previously approved work and separately enabled automatic collection keep their existing schedules. If the estimate changes, review it again. The trial profile applies limits without saving unrelated form changes.

= Review and publish =

Translation memory reuses a saved translation for matching source text and target language. Review machine translations in the Translation Matrix, edit them on the frontend as an administrator, or import and export CSV, PO and MO files. Visitors can switch language using a menu, shortcode, widget or Elementor switcher. Flag images are bundled locally.

This is a public beta. Test your theme, dynamic content and store on staging. Review machine translations before publishing.

= Check language quality =

Georgian machine output is checked for its writing system. This cannot check meaning or guarantee accuracy. Review short labels and names before publishing. If a saved machine translation is flagged, search for the source in Translations, correct it and clear the page cache. Manual entries and imports are trusted.

= Storefront and privacy =

Product and category descriptions are public content. Cart, Checkout and My Account are not scanner sources. For static interface labels, Classic and Blocks use installed language packs. In Scanner or Translations, search System translations to review a missing plain-text label by catalog, context and language. You can save a manual override or explicitly approve a provider job. Opening a private page does not authorize provider use or send billing fields for translation.

= Local diagnostics and support =

Debugger observes the regular WordPress plugin update check. It stores only the latest check time, HTTP status and flags for the installed file, activation and matching directory slug on this site. It makes no extra request. This does not confirm that an installation was counted.

Report Bug shows a technical summary before sending. Only after explicit consent does the form send the submitted fields and diagnostics by WordPress email to info@itdesign.biz. Event counts are optional. Raw logs, translations and provider credentials are not attached. Omit secrets and personal data from your description. Site mail headers can identify the sending site.

= Local dashboard =

The overview reads the local translation matrix. AIT does not upload usage statistics. Administrators can dismiss the review invitation. The review link opens WordPress.org only when clicked.

= Trademark notice =

WooCommerce and Elementor are trademarks of their respective owners. This plugin is not affiliated with, endorsed by, or sponsored by WooCommerce, Automattic, Elementor, or their parent companies.

= External services =

No keys are bundled. Requests to providers that require credentials use your configured account. Manual editing and MyMemory work without API keys.

The selected provider receives source strings, language codes and any required credentials, model, region or routing details.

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

MyMemory (optional):

* When you test MyMemory, AIT sends a sample greeting. When selected and saved, MyMemory receives one plain text fragment (up to 500 UTF-8 bytes) and the language pair per HTTPS GET request, including enabled automated translation tasks. A contact email is sent only if entered in this provider's field. URL parameters may be logged. Use only public text.
* No API key or billing. Provider limits are 5,000 characters per day anonymously or 50,000 with a valid contact email. Local limits still apply. No contributions are sent to the archive.
* [Terms and privacy](https://mymemory.translated.net/terms-and-conditions) | [API limits](https://mymemory.translated.net/doc/usagelimits.php)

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
3. Choose MyMemory or configure another service in Settings > Translation Provider. Check local and provider limits before sending any text.
4. Open New translation and preview a page. Review the estimate, approve the selection and keep the tab open until the drafts are saved. For larger jobs use Scanner and Queue.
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

Yes. Type translations, import them or select MyMemory. MyMemory sends public text to an external service and is subject to quotas.

= Why did AIT ask me to confirm the estimate again? =

Another job, a changed selection or a settings update can make a previous estimate obsolete. Refresh Scanner and Queue and read the updated totals. Confirm only the work you still want. Earlier authorized work may still be running.

= MyMemory stopped. What should I check? =

Read Live translation progress first. The last manual action and last background run are separate historical records. If AIT is waiting, check the next eligible run and WP-Cron. If the worker has failed, test the connection, check pending and failed rows, then restart eligible jobs from Scanner and Queue. A restart does not reset failed rows or authorize jobs awaiting review.

= What happens when I exclude an Elementor field or product? =

Scanner exclusions control future collection. They do not delete existing manual or published translation memory. Use Scanner Preview to include the field or object again.

= How do I check a translated page? =

Add a language switcher, open a published page as a visitor and choose the target language. Check menus, product attributes and SEO text separately; not every string generated by a theme or third-party widget is a scanner source.

= Where are credentials and translations kept? =

Translations are stored in the WordPress database. Provider credentials can be configured in plugin settings or through supported wp-config.php constants. Review diagnostic exports before sharing them.

== Screenshots ==

1. Check live translation coverage for pages and embedded popups.
2. Inspect unverified popup text and open the translation editor.
3. Choose content, languages, a provider and spending limits.
4. Review translations side by side and keep a name unchanged when appropriate.
5. Configure the languages of your website.
6. Select a translation service and check its settings.

== Changelog ==

= 0.4.30 =
* Review unverified popup text by language and reason directly from the coverage report.
* Confirm an intentionally unchanged translation in the editor. The check only accepts an explicit decision for a specific text and language.
* Separate the last translation run from the site queue and distinguish unchanged text from drafts.
* Improve query preparation, translated limit labels and output escaping.

= 0.4.29 =
* Make Basic and Advanced views distinct across Settings. Remember the view per user in the browser and warn about unsaved configuration only while a real change exists.
* Keep the scope selector above report details, group examples and show job counts by language. Return to the same focused selection when editing an estimate.
* Explain a daily character shortfall and offer a second Google preview for the same jobs with a temporary daily limit. No dispatch until confirmed. Preserve all other limits and the approved character ceiling.

= 0.4.28 =
* Compact overview with a public HTML breakdown, a separate archive and estimates for homepage gaps plus published Elementor popups.

= 0.4.27 =
* Count each distinct embedded popup text once per template and language. Report conflicting copies and show page results without dialogs.
* Exclude and restore pages from Overview. Estimate only missing eligible texts or only published Elementor dialogs before approving a run.
* Match additional form controls and popup wrappers, preserve submitted values and retry saved-text lookups after an interrupted dialog request.
* Request a fresh suggestion for a published machine translation. Keep the existing translation until the editor saves the change.

= 0.4.26 =
* Show automatic public checks in progress, with separate page and language counts. Let the administrator stop or repeat the check.
* Restore the control after 30 seconds without a response to a single check step. Ignore late replies from interrupted checks.

= 0.4.25 =
* Check public translations and discover linked Elementor widgets with individual scanner exclusions enabled. Keep private content, excluded units and unverified HTML out of the translation request.
* Separate the homepage breakdown, overall catalog, site queue and current estimate. Require a fresh estimate for unconfirmed plans carried over from earlier versions.
* Navigate the scanner by task, choose 10–100 rows per page and expand individual reports. Group budget settings without removing controls.

= 0.4.24 =

* Check selected public pages and language versions without calling a translation provider. Compare each eligible HTML occurrence with its published translation and inspect unmatched examples. Historical totals are separate.
* Include published Elementor popups when estimating a homepage or site run. Reuse saved translations in embedded and dynamically inserted dialogs. Keep form submissions, field values and delivery settings out of translation.
* Display the approved run limits and distinguish exhausted volume from provider setup errors. Recalculate pending jobs separately before approving more work.

= 0.4.23 =

* Choose content, languages, provider and limits in Overview. Preview the volume per language, then confirm to send texts. The advanced wizard and translation tools remain available.
* Restrict guided runs to eligible jobs found in that scan. Earlier work stays in the queue. Show progress for this run separately from the site's language totals.
* Count retries against the approved character total. Apply a temporary Google or custom limit profile only to the confirmed run. Saved site limits remain unchanged.
* Avoid starting the plugin UI during plugin uploads. Require a normal admin page visit for the setup redirect.

= 0.4.22 =

* Translate a static homepage and menus with a separate estimate. For Elementor pages the scanner requests a signed anonymous copy from this site to identify linked widgets in enabled template sources. No form submissions are scanned.
* Read visible Elementor form labels and separate HTML text nodes. Use saved translations from the current site. No website translation pack is included.
* An open progress tab can help process an approved run between WP-Cron events. Pause and spending limits still apply.
* Prioritize menus, the configured front page and public page content before template libraries. Fit queued rows to the remaining daily, monthly and per-request character allowance without changing configured limits.
* Show review reasons for partial responses and identify mixed batches. A new scan can propose replacing invalid machine results on confirmation. Manual translations and imports take precedence.
* A reviewed rescan can propose a skipped row again when its public source becomes eligible. Approval is still required.

= 0.4.19 =

* Check Georgian machine translations for unexpected writing systems, including short menu labels. Keep questionable saved results editable and use the original text for visitors. Manual edits and imports take priority.
* Pause the worker on deactivation and preserve queued jobs for an explicit resume.
* Skip malformed CSV rows and rows with a different declared source or target language. Check the chosen language when importing files without language columns.
* Keep exact storefront label matching across database engines.

= 0.4.18 =

* Check for missing PHP files and an already loaded copy before loading the engine.
* Show separate AIT request and character limits in live progress and usage. Explain MyMemory contact status and distinguish quota waits from provider errors.
* Reschedule a resumed queue when an older delayed run exists. Keep all budgets unchanged.

= 0.4.17 =

* New since 0.4.8. Translate individual pages into drafts, compare translations in the editor and follow progress by language. Choose a personal interface language.
* Try MyMemory without a key. Choose a local speed profile and see the estimated time remaining. Provider setup guides and limits are available in Settings.
* Retry temporary MyMemory queue failures within the attempt limit. Separate service errors from rejected requests, label historical runs and keep event times in redacted log exports.
* A changed estimate requires a fresh review before approval. Existing translations, settings and saved credentials are retained.

= 0.4.8 =

* Added system translations and language pack support for Classic and Blocks storefronts.

Full history, including interim test builds, is available in CHANGELOG.md.

== Upgrade Notice ==

= 0.4.30 =
Recheck public pages and recalculate pending estimates. Review unchanged names in the editor before confirming them.

= 0.4.29 =
Recalculate pending estimates after updating. Review any temporary daily limit before starting.

= 0.4.28 =
Recalculate pending estimates. Check the public pages again to refresh the breakdown.

= 0.4.27 =
Back up the site and pause active runs. Recheck public coverage. Review a fresh estimate before translating missing texts or Elementor popups.

= 0.4.26 =
Public checks now show progress and can be stopped. Recalculate old unconfirmed estimates before starting translation.

= 0.4.25 =
Repeat the read-only check and review a fresh estimate. Existing translations and exclusions are preserved.

= 0.4.24 =

Back up the site and pause the queue. Recalculate to include published Elementor popups. A previously confirmed run keeps its original scope.

= 0.4.23 =

Back up your database, pause the queue and test on staging. No budget is increased automatically.

= 0.4.19 =

Back up and test on staging. Review flagged Georgian labels in Translations. Clear page caches after correcting menu items.

= 0.4.18 =

Test build. Back up first and update in place. Review Budget & Automation before resuming. No limits are increased automatically.

= 0.4.17 =

Back up the site and pause active jobs. Replace the plugin in place. Verify translations and quotas before resuming. No intermediate installation is needed.
