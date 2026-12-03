# Installation

1. Back up your database and plugin files. Download the installable ZIP and SHA256SUMS.txt from the [0.4.7 release](https://github.com/IT-Design-s-r-o/wp-ai-translate/releases/tag/v0.4.7). Do not use the GitHub source-code ZIP.
2. In WordPress, open **Plugins > Add New > Upload Plugin**.
3. Upload the release ZIP.
4. Activate **AIT Multilingual Translate**.
5. Open the plugin admin menu in WordPress.
6. Choose the source language and target languages.
7. For machine translation, configure one provider and set local daily and monthly limits. A provider key is not needed for manual editing.
8. Run the Scanner on a small public page and review its proposals.
9. Authorize only the work you intend to send. Check the translated page as a visitor. See the [user guide](user-guide.md) for the complete workflow.

Always test on staging before production usage.

## Upgrade without deleting translations

Pause processing, wait for any active batch and record the current queue, counters, target languages and a known manual translation. Keep the previous plugin ZIP and a restorable database snapshot. On staging, upload the new ZIP over the existing plugin and choose **Replace current with uploaded**. Do not uninstall or run cleanup. Confirm the version, saved translation, settings, counters and visitor routes before resuming. Disabling a language does not require deleting its translations.

## Roll back

Pause new work. Replace only the plugin files with the previous known-good ZIP and check the site. A file rollback does not undo database writes made after upgrading. For a full rollback, restore the matching pre-upgrade database and files together on staging first. On a live store, plan recovery with the site owner so later orders and edits are not lost.
