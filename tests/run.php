<?php
/**
 * Dependency-free unit test runner.
 *
 * Usage: php tests/run.php
 *
 * @package AIT_Multilingual_Translate
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/test-protected-content.php';
require_once __DIR__ . '/test-locales.php';
require_once __DIR__ . '/test-provider-registry.php';
require_once __DIR__ . '/test-storefront.php';

$tests = array(
	'protected content'  => 'aitmt_test_protected_content',
	'selector validation' => 'aitmt_test_selector_validation',
	'locales'            => 'aitmt_test_locales',
	'provider registry'  => 'aitmt_test_provider_registry',
	'storefront scopes'  => 'aitmt_test_storefront_routes',
	'registered static labels' => 'aitmt_test_registered_storefront_labels',
);
$failures = 0;

foreach ( $tests as $label => $test ) {
	try {
		call_user_func( $test );
		echo '[PASS] ' . $label . PHP_EOL;
	} catch ( Throwable $throwable ) {
		++$failures;
		echo '[FAIL] ' . $label . ': ' . $throwable->getMessage() . PHP_EOL;
	}
}

exit( $failures > 0 ? 1 : 0 );
