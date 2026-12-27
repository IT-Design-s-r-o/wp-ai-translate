<?php
/**
 * WordPress integration tests for provider HTTP adapters.
 *
 * Run with:
 * wp eval-file /path/to/tests/wp-provider-http-tests.php --allow-root
 *
 * All requests are intercepted by pre_http_request. No provider is contacted.
 *
 * @package AIT_Multilingual_Translate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AITMT_Provider_Registry' ) ) {
	throw new RuntimeException( 'AITMT provider registry is not loaded.' );
}

/**
 * Assert a provider integration condition.
 *
 * @param bool   $condition Condition to test.
 * @param string $message   Failure message.
 * @return void
 */
function aitmt_wp_http_test_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( (string) $message );
	}
}

/**
 * Build a WordPress HTTP response.
 *
 * @param int          $status Status code.
 * @param string|array $body   Response body.
 * @return array
 */
function aitmt_wp_http_test_response( $status, $body ) {
	return array(
		'headers'  => array(),
		'body'     => is_array( $body ) ? wp_json_encode( $body ) : (string) $body,
		'response' => array(
			'code'    => (int) $status,
			'message' => 200 === (int) $status ? 'OK' : 'Error',
		),
		'cookies'  => array(),
		'filename' => null,
	);
}

/**
 * Build a provider-specific successful response.
 *
 * @param string $provider Provider ID.
 * @param string $scenario Scenario ID.
 * @return array|string
 */
function aitmt_wp_http_test_success_body( $provider, $scenario ) {
	$translations = array(
		array(
			'id'   => 'one',
			'text' => 'Hallo',
		),
		array(
			'id'   => 'two',
			'text' => 'Welt',
		),
	);

	if ( 'partial' === $scenario ) {
		$translations = array_slice( $translations, 0, 1 );
	}

	if ( 'empty' === $scenario ) {
		$translations = array();
	}

	if ( 'yandex_translate' === $provider ) {
		$items = array();
		foreach ( $translations as $translation ) {
			$items[] = array( 'text' => $translation['text'] );
		}

		return array( 'translations' => $items );
	}

	$payload = wp_json_encode( array( 'translations' => $translations ) );
	if ( 'claude' === $provider ) {
		return array( 'content' => array( array( 'text' => $payload ) ) );
	}
	if ( 'yandexgpt' === $provider ) {
		return array(
			'result' => array(
				'alternatives' => array(
					array( 'message' => array( 'text' => $payload ) ),
				),
			),
		);
	}

	return array(
		'choices' => array(
			array( 'message' => array( 'content' => $payload ) ),
		),
	);
}

$providers = array(
	'claude'           => array(
		'claude_api_key' => 'test-secret',
		'claude_model'   => 'claude-haiku-4-5-20251001',
	),
	'yandex_translate' => array(
		'yandex_translate_api_key'   => 'test-secret',
		'yandex_translate_folder_id' => 'test-folder',
	),
	'yandexgpt'        => array(
		'yandexgpt_api_key'   => 'test-secret',
		'yandexgpt_folder_id' => 'test-folder',
		'yandexgpt_model'     => 'yandexgpt-lite/latest',
	),
	'mistral'          => array(
		'mistral_api_key' => 'test-secret',
		'mistral_model'   => 'mistral-small-latest',
	),
	'deepseek'         => array(
		'deepseek_api_key' => 'test-secret',
		'deepseek_model'   => 'deepseek-v4-flash',
	),
	'qwen'             => array(
		'qwen_api_key' => 'test-secret',
		'qwen_model'   => 'qwen3.7-plus',
		'qwen_region'  => 'us',
	),
	'baidu'            => array(
		'baidu_api_key' => 'test-secret',
		'baidu_model'   => 'ernie-5.0',
	),
);

$original_options = get_option( 'aitmt_options', array() );
$scenario         = 'success';
$active_provider  = '';
$request_count    = 0;

$http_filter = static function ( $preempt, $args, $url ) use ( &$scenario, &$active_provider, &$request_count ) {
	unset( $preempt, $args, $url );
	++$request_count;

	if ( 'timeout' === $scenario ) {
		return new WP_Error( 'http_request_failed', 'Connection timed out.' );
	}

	if ( 'invalid_key' === $scenario ) {
		return aitmt_wp_http_test_response( 401, array( 'error' => array( 'message' => 'Invalid API key.' ) ) );
	}

	if ( 'rate_limit' === $scenario ) {
		return aitmt_wp_http_test_response( 429, array( 'error' => array( 'message' => 'Rate limit exceeded.' ) ) );
	}

	if ( 'invalid_model' === $scenario ) {
		return aitmt_wp_http_test_response( 400, array( 'error' => array( 'message' => 'Model not found.' ) ) );
	}

	if ( 'invalid_json' === $scenario ) {
		return aitmt_wp_http_test_response( 200, '{invalid-json' );
	}

	return aitmt_wp_http_test_response( 200, aitmt_wp_http_test_success_body( $active_provider, $scenario ) );
};

add_filter( 'pre_http_request', $http_filter, 10, 3 );

try {
	foreach ( $providers as $provider_id => $provider_options ) {
		$active_provider = $provider_id;
		$options         = is_array( $original_options ) ? $original_options : array();
		$options         = array_merge( $options, $provider_options, array( 'provider' => $provider_id ) );
		update_option( 'aitmt_options', $options, false );

		$adapter = AITMT_Provider_Registry::get( $provider_id );
		aitmt_wp_http_test_assert( $adapter instanceof AITMT_Translation_Provider_Interface, 'Missing provider adapter: ' . $provider_id );

		foreach ( array( 'success', 'invalid_key', 'timeout', 'rate_limit', 'invalid_model', 'invalid_json', 'empty', 'partial' ) as $case ) {
			$scenario      = $case;
			$request_count = 0;
			delete_transient( 'aitmt_provider_cooldown_' . $provider_id );
			$result = $adapter->translate_batch(
				array(
					'one' => 'Hello',
					'two' => 'World',
				),
				'en',
				'de-CH'
			);

			aitmt_wp_http_test_assert( 1 === $request_count, $provider_id . ' / ' . $case . ' must make exactly one mocked request.' );
			if ( 'success' === $case ) {
				aitmt_wp_http_test_assert( is_array( $result ) && 2 === count( $result ), $provider_id . ' success response was not parsed.' );
			} elseif ( 'partial' === $case && 'yandex_translate' === $provider_id ) {
				// The positional API does not identify which response was omitted.
				aitmt_wp_http_test_assert( is_wp_error( $result ) && 'aitmt_yandex_translate_parse_error' === $result->get_error_code(), 'Reject incomplete Yandex positional results.' );
			} elseif ( 'partial' === $case ) {
				aitmt_wp_http_test_assert( is_array( $result ) && 1 === count( $result ) && isset( $result['one'] ), $provider_id . ' partial batch was not preserved.' );
			} else {
				aitmt_wp_http_test_assert( is_wp_error( $result ), $provider_id . ' / ' . $case . ' must fail safely.' );
			}
		}
	}
} finally {
	remove_filter( 'pre_http_request', $http_filter, 10 );
	update_option( 'aitmt_options', is_array( $original_options ) ? $original_options : array(), false );
}

echo "[PASS] provider mocked HTTP integration tests\n";
