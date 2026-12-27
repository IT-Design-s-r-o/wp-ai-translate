<?php
/**
 * Provider registry contract tests. No network requests are made.
 *
 * @package AIT_Multilingual_Translate
 */

function aitmt_test_provider_registry() {
	$required = array(
		'openai',
		'mymemory',
		'gemini',
		'grok',
		'google_translate',
		'deepl',
		'claude',
		'yandex_translate',
		'yandexgpt',
		'mistral',
		'deepseek',
		'qwen',
		'baidu',
	);

	aitmt_test_assert_same( $required, AITMT_Provider_Registry::ids(), 'Provider registry must retain existing providers and add every requested adapter.' );

	foreach ( AITMT_Provider_Registry::all() as $provider_id => $adapter ) {
		aitmt_test_assert( $adapter instanceof AITMT_Translation_Provider_Interface, 'Provider must implement the shared contract: ' . $provider_id );
		aitmt_test_assert_same( $provider_id, $adapter->get_id(), 'Provider ID must be stable.' );
		aitmt_test_assert( '' !== $adapter->get_name(), 'Provider name must be present.' );
		aitmt_test_assert( '' !== $adapter->get_default_model(), 'Provider default model must be present.' );
		aitmt_test_assert( ! empty( $adapter->get_available_models() ), 'Provider model list must not be empty.' );
		aitmt_test_assert( $adapter->get_timeout() >= 5, 'Provider timeout must be bounded.' );
		aitmt_test_assert( $adapter->get_retry_limit() >= 0, 'Provider retry limit must be available.' );
		aitmt_test_assert( $adapter->get_max_batch_size() >= 1, 'Provider batch limit must be available.' );
	}

	$fake = new AITMT_Function_Provider_Adapter(
		array(
			'id'            => 'fake',
			'name'          => 'Fake Provider',
			'default_model' => 'fake-model',
			'models'        => array( 'fake-model' ),
			'supports_tone' => true,
			'callback'      => static function ( $segments, $source_language, $target_language ) {
				aitmt_test_assert_same( 'en', $source_language, 'The source locale must reach the provider callback.' );
				aitmt_test_assert_same( 'de-CH', $target_language, 'The exact regional target locale must reach the provider callback.' );

				return array_map(
					static function ( $text ) {
						return 'translated:' . $text;
					},
					$segments
				);
			},
		)
	);
	$result = $fake->translate_batch( array( 'one' => 'Hello' ), 'en', 'de-CH' );
	aitmt_test_assert_same( array( 'one' => 'translated:Hello' ), $result, 'The adapter must return the callback batch result unchanged.' );

	$test_result = $fake->test_connection( 'en', 'de-CH' );
	aitmt_test_assert_same(
		array( 'aitmt-provider-test' => 'translated:Hello' ),
		$test_result,
		'Test connection must use the same provider contract without storing a translation.'
	);

	$unavailable = new AITMT_Function_Provider_Adapter(
		array(
			'id'            => 'unavailable',
			'name'          => 'Unavailable Provider',
			'default_model' => 'none',
			'models'        => array( 'none' ),
		)
	);
	aitmt_test_assert(
		$unavailable->translate_batch( array( 'one' => 'Hello' ), 'en', 'de' ) instanceof WP_Error,
		'An unavailable callback must fail safely.'
	);
}
