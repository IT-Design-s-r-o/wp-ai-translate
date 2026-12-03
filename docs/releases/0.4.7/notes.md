# AIT Multilingual Translate 0.4.7 | Public Beta

A questionable Google Basic v2 queue result no longer has to discard valid results in a well-formed, ordered batch. The plugin isolates the questionable row for review; malformed batches and provider failures are not guessed around.

Scanner can advance public discovery and add confirmed jobs in bounded steps while the tab is open. The live panel separates handled, translated, cached, skipped, review and failed outcomes. Viewing it does not start a translation. Usage distinguishes local reservations, blocked attempts and Google HTTP handoffs; these are not billing receipts.

Database Maintenance can remove reviewed records for a disabled language after explicit confirmation. Updating alone does not delete them.

**Install:** download the attached `ait-multilingual-translate.zip`, not GitHub's automatically generated source archive. Back up your database and plugin files and test on staging first. Compare the downloaded archive with the attached SHA256SUMS.txt.

**Verification:** Plugin Check: 0 errors, 373 warnings. Google tests used a mock; no live provider or production site was used. See the [compatibility report and limitations](https://github.com/IT-Design-s-r-o/wp-ai-translate/blob/v0.4.7/docs/releases/0.4.7/compatibility.md) and [user guide](https://github.com/IT-Design-s-r-o/wp-ai-translate/blob/v0.4.7/docs/user-guide.md).
