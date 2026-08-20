<?php
/**
 * Protected-content regression tests.
 *
 * @package AIT_Multilingual_Translate
 */

function aitmt_test_protected_content() {
	$fragments = array(
		'<script type="text/x-handlebars-template">{{#if description}}<a href="{{linkdownload}}">{{{crop_title}}}</a>{{else}}{{/if}}</script>',
		'<style>.download-card::after{content:"{{label}}"}</style>',
		'<template><span>{{title}}</span></template>',
		'<pre>{{raw_value}}</pre>',
		'<kbd>Ctrl+{{shortcut}}</kbd>',
		'<samp>HTTP {{status_code}}</samp>',
		'<!-- {{comment_value}} -->',
		'[gallery ids="1,2,3"]',
		'<?php echo $download; ?>',
	);
	$html      = '<main><h1>Downloads</h1>' . implode( '', $fragments ) . '<p>Visible description</p></main>';
	$state     = AITMT_Protected_Content::protect( $html );

	aitmt_test_assert( ! empty( $state['valid'] ), 'Protection state must be valid.' );
	aitmt_test_assert( AITMT_Protected_Content::count( $state ) >= count( $fragments ), 'Every technical fragment must be protected.' );
	aitmt_test_assert( false === strpos( $state['html'], '{{linkdownload}}' ), 'Template URLs must not reach the parser.' );

	$translated = str_replace( array( 'Downloads', 'Visible description' ), array( 'Downloads DE', 'Sichtbare Beschreibung' ), $state['html'] );
	$restored   = AITMT_Protected_Content::restore( $translated, $state );

	foreach ( $fragments as $fragment ) {
		aitmt_test_assert( false !== strpos( $restored, $fragment ), 'Protected bytes must be restored unchanged.' );
	}
	aitmt_test_assert( false !== strpos( $restored, 'Sichtbare Beschreibung' ), 'Visible text must remain translatable.' );

	$template_link = '<a href="{{linkdownload}}">Download</a>';
	$protected_link = AITMT_Protected_Content::protect( $template_link );
	aitmt_test_assert(
		AITMT_Protected_Content::is_placeholder( $protected_link['html'] ),
		'Template URL values must be identifiable before link rewriting.'
	);
	aitmt_test_assert_same(
		$template_link,
		AITMT_Protected_Content::restore( $protected_link['html'], $protected_link ),
		'Template URL values must restore byte-identically.'
	);

	$token   = array_key_first( $state['map'] );
	$damaged = str_replace( $token, '', $translated );
	aitmt_test_assert_same( $html, AITMT_Protected_Content::restore( $damaged, $state ), 'A missing token must return the original response.' );
}

function aitmt_test_selector_validation() {
	$result = AITMT_Protected_Content::validate_selectors(
		'.notranslate, #private-content, [translate="no"], [data-no-translate], section, div > script'
	);

	aitmt_test_assert_same(
		array( '.notranslate', '#private-content', '[translate="no"]', '[data-no-translate]', 'section' ),
		$result['valid'],
		'Supported recursive selectors must be retained.'
	);
	aitmt_test_assert_same( array( 'div > script' ), $result['invalid'], 'Unsupported selectors must be reported instead of executed.' );
}
