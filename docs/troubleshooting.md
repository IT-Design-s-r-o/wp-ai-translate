# Troubleshooting

## A cart button is translated in Classic but not Blocks

Use the same target-language URL for both tests. Verify that the WooCommerce pack includes script-specific JSON, not just a PHP catalog. Search the exact source label and context under System translations. An extension with untranslated dynamic text may require a fix from its author. Do not rescan checkout or send customer details to a provider. See [store language packs](store-language-packs.md).

## Translation queue does not process

Check:

- API key
- provider quota
- WP-Cron
- PHP errors
- hosting timeout limits

## URLs do not switch language

Check:

- WordPress permalinks
- URL mode
- cache plugin settings

## API error 429

Provider quota or rate limit was reached.
