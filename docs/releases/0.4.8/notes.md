# AIT Multilingual Translate 0.4.8 | Public Beta Build

Translate the store interface without treating the customer's checkout as a page of translation material. Classic and Blocks storefronts use installed WordPress and WooCommerce language packs. In Scanner or Translations, **System translations** lets an administrator search a local catalog, save a scoped manual override or approve a missing plain-text label for the ordinary budget-controlled queue.

- Cart, Checkout and My Account keep customer input and order details outside text discovery. Supported cart interactions preserve the selected language.
- The frontend editor links to Translation Matrix on private pages. Extensions can declare a static theme label with its own identity and context.
- Live progress, one confirmation per reviewed scan window, partial acceptance of ordered provider batches and review isolation from 0.4.7 are retained. Upgrading does not clear saved translations, limits or usage history.

**Verification:** eight Classic/Blocks checkout scenarios in English, Georgian, Russian and Ukrainian completed on an isolated test store. No external payment or live Google API was used. Plugin Check for the accepted build reported 0 errors and 376 warnings. WordPress 7.2, every third-party gateway and arbitrary dynamic labels are not certified. Complex placeholders and plurals remain with native catalogs.

**Upgrade:** back up the database and files, pause the worker, and install the attached `ait-multilingual-translate.zip` over the existing plugin. Do not uninstall. Compare the ZIP with the attached SHA256SUMS.txt and verify your settings, translations and language routes on staging. [Language pack instructions](https://github.com/IT-Design-s-r-o/wp-ai-translate/blob/v0.4.8/docs/store-language-packs.md) · [Upgrade and rollback](https://github.com/IT-Design-s-r-o/wp-ai-translate/blob/v0.4.8/docs/installation.md).
