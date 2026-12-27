<?php
/**
 * WordPress integration checks for the protected DOM translation pipeline.
 *
 * Run with:
 * wp eval-file /path/to/tests/wp-dom-pipeline-tests.php --allow-root
 *
 * @package AIT_Multilingual_Translate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'DOMDocument' ) || ! class_exists( 'AITMT_Protected_Content' ) ) {
	throw new RuntimeException( 'DOMDocument or protected content pipeline is unavailable.' );
}

/**
 * Assert a DOM pipeline condition.
 *
 * @param bool   $condition Condition to test.
 * @param string $message   Failure message.
 * @return void
 */
function aitmt_wp_dom_test_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( (string) $message );
	}
}

$original_options = get_option( 'aitmt_options', array() );
$options          = is_array( $original_options ) ? $original_options : array();
$options          = array_merge(
	$options,
	array(
		'source_language'             => 'en',
		'default_frontend_language'   => 'en',
		'enabled_languages'           => array( 'en', 'de-CH' ),
		'url_mode'                   => 'query',
		'runtime_excluded_selectors' => ".skip-me\n[data-ai-private]",
	)
);

update_option( 'aitmt_options', $options, false );

try {
	$html = '<!doctype html><html><body>'
		. '<h1 title="Visible title" data-label="Technical label">Visible heading</h1>'
		. '<p>Hello {{ customer.name }}</p>'
		. '<div class="skip-me">Excluded custom selector</div>'
		. '<section translate="no"><span>Excluded translate attribute</span></section>'
		. '<div data-ai-private><span>Excluded private data</span></div>'
		. '<script>window.secret = "Do not translate";</script>'
		. '<template><p>Template content</p></template>'
		. '<button aria-label="View details">View itinerary</button>'
		. '<form class="elementor-form"><input type="text" placeholder="Your name" value="Visitor input"><button type="submit"><span>Request guide</span></button></form>'
		. '<form action="/checkout" data-url="/technical-endpoint"><button aria-label="Submit order">Checkout</button></form>'
		. '<a href="/about" data-href="/technical-about">About us</a>'
		. '</body></html>';

	$protected = AITMT_Protected_Content::protect( $html );
	aitmt_wp_dom_test_assert( ! empty( $protected['valid'] ), 'Protection state must be valid.' );

	$dom      = new DOMDocument( '1.0', 'UTF-8' );
	$previous = libxml_use_internal_errors( true );
	$loaded   = $dom->loadHTML( '<?xml encoding="utf-8" ?>' . $protected['html'] );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );
	aitmt_wp_dom_test_assert( (bool) $loaded, 'Protected HTML must load into DOMDocument.' );

	$text_nodes      = array();
	$attribute_nodes = array();
	aitmt_fallback_collect_translation_nodes( $dom, $text_nodes, $attribute_nodes );

	$texts = array_values( wp_list_pluck( $text_nodes, 'source' ) );
	$attrs = array_values( wp_list_pluck( $attribute_nodes, 'attribute' ) );
	$joined = implode( "\n", $texts );

	aitmt_wp_dom_test_assert( in_array( 'Visible heading', $texts, true ), 'Visible heading must be collected.' );
	aitmt_wp_dom_test_assert( in_array( 'View itinerary', $texts, true ), 'Visible public button text must be collected.' );
	aitmt_wp_dom_test_assert( ! in_array( 'Checkout', $texts, true ), 'The general collector must skip checkout forms.' );
	aitmt_wp_dom_test_assert( ! in_array( 'Request guide', $texts, true ), 'Form display labels have their own collector.' );
	aitmt_wp_dom_test_assert( ! in_array( 'Submit order', wp_list_pluck( $attribute_nodes, 'source' ), true ), 'The checkout form must stay private.' );
	$labels = AITMT_Quality::form_labels( $dom, '', '', $protected, true );
	foreach ( array( 'Your name', 'Request guide' ) as $label ) {
		aitmt_wp_dom_test_assert( isset( $labels[ aitmt_fallback_translation_hash( $label ) ] ), 'Missing public Elementor label.' );
	}
	aitmt_wp_dom_test_assert( 2 === count( $labels ) && ! isset( $labels[ aitmt_fallback_translation_hash( 'Visitor input' ) ] ), 'Only authored Elementor labels may be displayed.' );
	aitmt_wp_dom_test_assert( in_array( 'About us', $texts, true ), 'Visible link text must be collected.' );
	aitmt_wp_dom_test_assert( false === strpos( $joined, 'AITMTPROTECTED_' ), 'Request-local protected placeholders must never be collected or sent to a provider.' );
	aitmt_wp_dom_test_assert( false === strpos( $joined, 'Do not translate' ), 'Script text must never be collected.' );
	aitmt_wp_dom_test_assert( false === strpos( $joined, 'Template content' ), 'Template text must never be collected.' );
	aitmt_wp_dom_test_assert( false === strpos( $joined, 'Excluded custom selector' ), 'Custom selector exclusion must be recursive.' );
	aitmt_wp_dom_test_assert( false === strpos( $joined, 'Excluded translate attribute' ), 'translate=no exclusion must be recursive.' );
	aitmt_wp_dom_test_assert( false === strpos( $joined, 'Excluded private data' ), 'Data attribute exclusion must be recursive.' );
	aitmt_wp_dom_test_assert( in_array( 'title', $attrs, true ), 'Human-readable title attribute must be collected.' );
	aitmt_wp_dom_test_assert( in_array( 'aria-label', $attrs, true ), 'Human-readable aria-label attribute must be collected.' );
	aitmt_wp_dom_test_assert( ! in_array( 'data-label', $attrs, true ), 'data-* attributes must not be collected.' );
	aitmt_wp_dom_test_assert( ! in_array( 'action', $attrs, true ), 'Form actions must not be collected.' );

	aitmt_fallback_rewrite_dom_links( $dom, 'de-CH' );
	$form = $dom->getElementsByTagName( 'form' )->item( 1 );
	$link = $dom->getElementsByTagName( 'a' )->item( 0 );
	aitmt_wp_dom_test_assert( '/checkout' === $form->getAttribute( 'action' ), 'Form action must remain byte-identical.' );
	aitmt_wp_dom_test_assert( '/technical-endpoint' === $form->getAttribute( 'data-url' ), 'Form data URL must remain byte-identical.' );
	aitmt_wp_dom_test_assert( '/technical-about' === $link->getAttribute( 'data-href' ), 'Link data URL must remain byte-identical.' );
	aitmt_wp_dom_test_assert( '/about' !== $link->getAttribute( 'href' ), 'Ordinary href may receive the selected language.' );

	$restored = AITMT_Protected_Content::restore( $dom->saveHTML(), $protected );
	aitmt_wp_dom_test_assert( false !== strpos( $restored, 'window.secret = "Do not translate";' ), 'Protected script bytes must be restored.' );
	aitmt_wp_dom_test_assert( false !== strpos( $restored, '<template><p>Template content</p></template>' ), 'Protected template bytes must be restored.' );
} finally {
	update_option( 'aitmt_options', is_array( $original_options ) ? $original_options : array(), false );
}

echo "[PASS] protected DOM pipeline integration tests\n";
