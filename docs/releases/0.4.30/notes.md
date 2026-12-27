# AIT Multilingual Translate 0.4.30

**Public beta · 27 December 2026**

Find out why a popup still shows a gap after its template has been translated. Open **Overview → Results → Review popup texts** to see the language, template, example and reason. Choose a text to open it in the editor.

If the original is correct for that language, such as a product name or an abbreviation, confirm it once and save. Run **Check without translation** again. This choice applies to that text everywhere in that target language. It does not send a new request to your translation service.

## Also in this release

- The last completed translation run has its own status. Other site jobs may still be queued.
- The coverage breakdown now separates unchanged machine output from drafts and other review items.
- Improved queue selection queries, output escaping and translatable limit labels.

## Upgrade

Back up the site and database. Install the versioned plugin ZIP over your existing copy. Recalculate pending estimates. AIT does not increase saved limits during this update. See [installation](../../installation.md).

## Scope

Server HTML checks cannot inspect every JavaScript-only form. Open conditional popups on the public site before signing off. The recorded example uses simulated content on a local WordPress site. External translation services can charge for usage.
