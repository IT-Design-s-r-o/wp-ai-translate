<?php
/**
 * Locale metadata and normalization.
 *
 * @package AIT_Multilingual_Translate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Canonical locale helpers shared by routing, providers, and cache keys.
 */
final class AITMT_Locales {
	/**
	 * Normalize a locale without discarding script or region subtags.
	 *
	 * @param string $locale Locale or language code.
	 * @return string
	 */
	public static function normalize( $locale ) {
		$locale = str_replace( '_', '-', trim( (string) $locale ) );
		$parts  = array_values( array_filter( explode( '-', $locale ), 'strlen' ) );
		if ( empty( $parts ) || ! preg_match( '/^[A-Za-z]{2,3}$/', $parts[0] ) ) {
			return '';
		}

		$normalized = array( strtolower( $parts[0] ) );
		foreach ( array_slice( $parts, 1 ) as $part ) {
			if ( preg_match( '/^[A-Za-z]{4}$/', $part ) ) {
				$normalized[] = ucfirst( strtolower( $part ) );
			} elseif ( preg_match( '/^(?:[A-Za-z]{2}|[0-9]{3})$/', $part ) ) {
				$normalized[] = strtoupper( $part );
			} else {
				return '';
			}
		}

		return implode( '-', $normalized );
	}

	/**
	 * Get the base language.
	 *
	 * @param string $locale Locale.
	 * @return string
	 */
	public static function base( $locale ) {
		$locale = self::normalize( $locale );
		$parts  = explode( '-', $locale );

		return isset( $parts[0] ) ? $parts[0] : '';
	}

	/**
	 * Get explicitly supported regional variants.
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function regional_variants() {
		return array(
			'de-DE' => self::item( 'de-DE', 'German (Germany)', 'Deutsch (Deutschland)', 'de', 'DE' ),
			'de-AT' => self::item( 'de-AT', 'German (Austria)', 'Deutsch (Österreich)', 'de', 'AT' ),
			'de-CH' => self::item( 'de-CH', 'German (Switzerland)', 'Deutsch (Schweiz)', 'de', 'CH' ),
			'fr-FR' => self::item( 'fr-FR', 'French (France)', 'Français (France)', 'fr', 'FR' ),
			'fr-BE' => self::item( 'fr-BE', 'French (Belgium)', 'Français (Belgique)', 'fr', 'BE' ),
			'fr-CA' => self::item( 'fr-CA', 'French (Canada)', 'Français (Canada)', 'fr', 'CA' ),
			'fr-CH' => self::item( 'fr-CH', 'French (Switzerland)', 'Français (Suisse)', 'fr', 'CH' ),
			'it-IT' => self::item( 'it-IT', 'Italian (Italy)', 'Italiano (Italia)', 'it', 'IT' ),
			'it-CH' => self::item( 'it-CH', 'Italian (Switzerland)', 'Italiano (Svizzera)', 'it', 'CH' ),
			'en-US' => self::item( 'en-US', 'English (United States)', 'English (United States)', 'en', 'US' ),
			'en-GB' => self::item( 'en-GB', 'English (United Kingdom)', 'English (United Kingdom)', 'en', 'GB' ),
			'en-CA' => self::item( 'en-CA', 'English (Canada)', 'English (Canada)', 'en', 'CA' ),
			'en-AU' => self::item( 'en-AU', 'English (Australia)', 'English (Australia)', 'en', 'AU' ),
		);
	}

	/**
	 * Return exact-to-base fallback candidates.
	 *
	 * @param string $locale Locale.
	 * @return array<int,string>
	 */
	public static function fallbacks( $locale ) {
		$locale = self::normalize( $locale );
		$base   = self::base( $locale );

		return array_values( array_unique( array_filter( array( $locale, $base ) ) ) );
	}

	/**
	 * Build metadata item.
	 *
	 * @param string $locale Locale.
	 * @param string $english English name.
	 * @param string $native Native name.
	 * @param string $base Base language.
	 * @param string $region Region.
	 * @return array<string,string>
	 */
	private static function item( $locale, $english, $native, $base, $region ) {
		return array(
			'locale'       => $locale,
			'base'         => $base,
			'region'       => $region,
			'english_name' => $english,
			'native_name'  => $native,
			'slug'         => strtolower( $locale ),
			'hreflang'     => $locale,
			'fallback'     => $base,
			'enabled'      => '1',
		);
	}
}
