# Translate your first page

Start with one short, public page and one target language on staging. Opening Dashboard, reading progress or reviewing a public scan does not authorize paid translation.

1. **Choose languages.** Source language is the language the author wrote. Default frontend language is what visitors should see first. For an English site that should open in Georgian, keep English as the source, enable Georgian and choose Georgian as the visitor default. Do not relabel the original English as Georgian. Add other targets only after verifying the first route; each target can create another billable job.
2. **Choose sources.** In Scanner, enable only the content you want. Start with Pages and structured Elementor content where appropriate. Inspect the object and field in Scanner Preview. Exclude means future scans should omit that field or object. Removing pending work is not a permanent exclusion.
3. **Check public coverage.** Public HTML Scan reads eligible published objects in the source language. Leave Scanner open to see bounded steps advance. Checked, unverified, excluded and not yet checked mean different things. A zero-length queue does not prove that every public object was checked.
4. **Confirm additions.** Review the proposed jobs, recoverable jobs and character estimate. Confirm one review window. The plugin rechecks the proposal and adds still-eligible jobs in steps. A legacy skipped item can be recovered only if its source is still publicly visible and passes current checks. Do not reset every failed or skipped job. Return to Scanner after a network interruption and check the saved state before continuing.
5. **Authorize translation separately.** Configure a provider and limits first. Review the number of target-language jobs and characters, then start Translate website on Dashboard or the queue action on Scanner. Viewing the status is not a second start. WordPress must run scheduled events for unattended progress; low-traffic sites may need a host-managed scheduler.
6. **Read the progress.** Handled includes cached, skipped, failed and review outcomes; it is not the number published. Pause before further batches; it cannot recall an HTTP request already sent. Resume continues eligible work. Stop ends automatic processing for the current run, not the saved translations. If a quota is reached, read the reason and retry time. Do not keep pressing Resume to work around a limit.
7. **Review the result.** In Translation Matrix, check the original and the correct target column. Isolated results are not published or automatically retried. Correct them manually. A short brand name or legitimate mixed-script phrase can require review. Check the actual visitor URL in a signed-out window, not just the database status.

## On a real site

- **Elementor:** use widget fields and inspect the published page. A preview/editor URL is not evidence of visitor coverage. Dynamic text injected after the page loads may need separate handling.
- **WooCommerce:** check one product, category and the configured shop archive. Do not use cart, checkout, customer or order pages as discovery fixtures.
- **LiteSpeed or another page cache:** check the source and two target URLs both cold and warm as a visitor. If the wrong language appears, inspect language-aware cache keys, redirects and the affected cached URL before purging; do not purge the whole site for every string.
- **Disabled languages:** disabling a language is not deletion. Database Maintenance previews records for a disabled language. Explicitly confirming deletes up to 250 selected records, including saved translations, for that language. Back up first; the translation memory cannot recover an entry you have deleted.

On a normal public page an administrator can enable the frontend editor, select a highlighted source string, check the target language and save a correction. Revisit signed out. On a private commerce page use the Translation Matrix link instead; choosing a customer field is not supported. For interface text use [System translations](static-system-labels.md).

See [installation and rollback](installation.md), [provider budgets](providers.md), [store language packs](store-language-packs.md), [FAQ](faq.md) and [release verification](releases/0.4.8/notes.md).
