<?php
/**
 * Minimal WordPress-compatible bootstrap for dependency-free unit tests.
 *
 * @package AIT_Multilingual_Translate
 */

define( 'ABSPATH', dirname( __DIR__ ) . DIRECTORY_SEPARATOR );

if ( ! function_exists( 'wp_rand' ) ) {
	function wp_rand() {
		return random_int( 1, PHP_INT_MAX );
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
	}
}

if ( ! function_exists( 'absint' ) ) {
	function absint( $value ) {
		return abs( (int) $value );
	}
}

if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url ) {
		return filter_var( (string) $url, FILTER_SANITIZE_URL );
	}
}

if ( ! function_exists( '__' ) ) {
	function __( $text ) {
		return (string) $text;
	}
}

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private $code;
		private $message;

		public function __construct( $code = '', $message = '' ) {
			$this->code    = (string) $code;
			$this->message = (string) $message;
		}

		public function get_error_code() {
			return $this->code;
		}

		public function get_error_message() {
			return $this->message;
		}
	}
}

function aitmt_test_assert( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( (string) $message );
	}
}

function aitmt_test_assert_same( $expected, $actual, $message ) {
	if ( $expected !== $actual ) {
		throw new RuntimeException(
			(string) $message . "\nExpected: " . var_export( $expected, true ) . "\nActual: " . var_export( $actual, true )
		);
	}
}

require_once dirname( __DIR__ ) . '/includes/class-aitmt-locales.php';
require_once dirname( __DIR__ ) . '/includes/class-aitmt-protected-content.php';
require_once dirname( __DIR__ ) . '/includes/class-aitmt-provider-registry.php';
