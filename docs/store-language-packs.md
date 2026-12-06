# Localizing a WooCommerce store

The product name and description belong in the Scanner and Translation Matrix. A button such as *Place order* belongs to a software catalog. The same English words can mean something different in another text domain or context. Translating a page will not install a catalog.

**WordPress Admin:** on staging, note the original Site Language and set an explicit AIT source language matching the actual editorial content. In Settings > General select the target Site Language and save. In Dashboard > Updates choose **Update Translations**, if offered. Repeat for other installed targets, then restore the original Site Language. Changing this setting affects visitors; do not experiment on a busy store. This is a WordPress operation, not an AIT button.

**WP-CLI:** install a pack for the exact locale; installation does not require activating it as the site's default. For example:

```sh
wp language core install ka_GE
wp language plugin install woocommerce ka_GE
wp language core list
wp language plugin list woocommerce
```

For Russian use `ru_RU`; for Ukrainian use `uk`. Check availability for your installed software version. Incomplete official catalogs may still contain English labels.

**Without SSH:** download the matching official language-pack ZIP from WordPress.org for the installed core/plugin version and locale. Use the host's file manager or SFTP. Extract core files to `wp-content/languages/` and WooCommerce files to `wp-content/languages/plugins/` (or the equivalent custom language directory). Preserve filenames and JSON script hashes, without an extra enclosing ZIP folder. A lone PO or MO file is not a complete Blocks pack. See [WooCommerce localization](https://woocommerce.com/document/woocommerce-localization/).

**Verify:** open a product and category signed out, add a demo item to the cart, then view Classic or Blocks Checkout in the same language. Change quantity and refresh. Check My Account using a test account. Where a label is missing, follow the [system label workflow](static-system-labels.md). A reviewed override has priority for its exact scope; otherwise use the native translation before an explicitly approved published fallback. Do not use visitor names, addresses, payment fields or private order text as sources.
