# Storefront system labels

In **Scanner** or **Translations**, expand **System translations**, choose a catalog and target language, and search for the English label. WordPress and WooCommerce catalogs are read locally, not downloaded. If a target pack is incomplete, an installed pack for another language can supply the original msgid. Narrow the search if the first 30 matches do not include the label. A script catalog is identified by the hash WordPress uses for that script, not by its translated text.

The installed target translation takes precedence. **Save manual override** applies an administrator's reviewed wording in that catalog and gettext context. **Approve queue** authorizes the normal worker for the displayed source and target route; the character count and cost are estimates, not an invoice. Duplicate approval does not duplicate the ordinary job. Only an approved, published result can fill a missing translation. Drafts and failures are not rendered. No checkout visit performs discovery, contacts a provider or enqueues work.

Theme authors may declare plain text from code during initialization:

```php
add_action( 'init', static function () {
    if ( class_exists( 'AITMT_System_Labels' ) ) {
        AITMT_System_Labels::declare_label( 'studio/footer-help', 'Footer link', 'Help center', 'en' );
    }
} );
```

At that specific output location, use `esc_html( AITMT_System_Labels::label( 'studio/footer-help' ) )` if the class is available; otherwise use your original label. Never register request data, customer names, addresses or order contents. Use a distinct ID for each semantic slot. This is not a global HTML replacement filter.

The review interface is for singular plain-text labels. Markup, interpolation and plural forms remain with native gettext/Jed. JavaScript uses the normal WordPress domain dictionary: give different meanings different gettext contexts. No catalog can prove that an arbitrary node injected into a private footer is static; such nodes intentionally remain untranslated.
