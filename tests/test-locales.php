<?php
/**
 * Locale normalization and fallback tests.
 *
 * @package AIT_Multilingual_Translate
 */

function aitmt_test_locales() {
	aitmt_test_assert_same( 'de-CH', AITMT_Locales::normalize( 'de_ch' ), 'Regional locale must be preserved.' );
	aitmt_test_assert_same( 'zh-Hant-TW', AITMT_Locales::normalize( 'ZH_hant_tw' ), 'Script and region subtags must be normalized.' );
	aitmt_test_assert_same( 'de', AITMT_Locales::base( 'de-AT' ), 'Base language must be available.' );
	aitmt_test_assert_same( array( 'de-CH', 'de' ), AITMT_Locales::fallbacks( 'de-CH' ), 'Locale fallback must prefer exact locale, then base language.' );
	aitmt_test_assert_same( array( 'de' ), AITMT_Locales::fallbacks( 'de' ), 'Base language fallback must not duplicate entries.' );
	aitmt_test_assert_same( '', AITMT_Locales::normalize( 'not_a_locale' ), 'Invalid locale must be rejected.' );

	$variants = AITMT_Locales::regional_variants();
	aitmt_test_assert_same( 'Deutsch (Österreich)', $variants['de-AT']['native_name'], 'Regional variants must preserve native spelling.' );
	aitmt_test_assert_same( 'Français (France)', $variants['fr-FR']['native_name'], 'French variants must preserve native spelling.' );
	foreach ( array( 'de-DE', 'de-AT', 'de-CH', 'fr-FR', 'fr-CH', 'fr-BE', 'fr-CA', 'it-IT', 'it-CH', 'en-GB', 'en-US', 'en-CA', 'en-AU' ) as $locale ) {
		aitmt_test_assert( isset( $variants[ $locale ] ), 'Required locale is missing: ' . $locale );
		aitmt_test_assert_same( $locale, $variants[ $locale ]['hreflang'], 'Hreflang must retain the exact locale.' );
	}
}
