<?php
/**
 * Plugin Name: AIT Multilingual Translate
 * Description: AI-powered multilingual translation plugin compatible with WooCommerce and Elementor, with SEO-friendly URLs and frontend editing support.
 * Plugin URI: https://wp-ai.itdesign.biz
 * Version: 0.4.30
 * Author: sotter IT Design
 * Author URI: https://wp-ai.itdesign.biz
 * Text Domain: ait-multilingual-translate
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
    exit;
}

// Keep global functions in a separate file. PHP declares them before the
// first statement of a file, so an inline early return cannot prevent a collision.
(static function ($file) {
    // During a manual ZIP installation WordPress is replacing files. Do not run
    // migrations, register builders or redirect the installer to our setup screen.
    if (defined('WP_ADMIN') && WP_ADMIN && 'update.php' === ($GLOBALS['pagenow'] ?? '')
        && in_array($_GET['action'] ?? '',array('upload-plugin','upload-plugin-cancel-overwrite'),true)) {
        return;
    }
    $conflict = defined('AITMT_PLUGIN_FILE') || defined('AITMT_VERSION')
        || function_exists('aitmt_register_fallback_admin') || class_exists('AITMT_Dispatch_Budget', false);
    $required = array(
        'class-aitmt-dispatch-budget.php',
        'class-aitmt-protected-content.php',
        'class-aitmt-locales.php',
        'class-aitmt-interface-language.php',
        'class-aitmt-scanner.php',
        'class-aitmt-public-coverage.php',
        'class-aitmt-storefront.php',
        'class-aitmt-live.php',
        'class-aitmt-mymemory.php',
        'class-aitmt-pace.php',
        'class-aitmt-rating.php',
        'class-aitmt-provider-registry.php',
        'class-aitmt-runtime-maintenance.php',
        'class-aitmt-matrix.php',
        'class-aitmt-review.php',
        'class-aitmt-update-check.php',
        'class-aitmt-statistics.php',
        'class-aitmt-connect.php',
        'class-aitmt-workspace.php',
        'class-aitmt-page-wizard.php',
        'class-aitmt-system-labels.php',
        'class-aitmt-woo-literals.php',
        'class-aitmt-start.php',
        'class-aitmt-popups.php',
        'class-aitmt-coverage-report.php',
        'class-aitmt-quality.php',
        'class-aitmt-front-run.php',
        'engine.php'
    );
    if (defined('AITMT_USE_LEGACY_FULL_ENGINE') && AITMT_USE_LEGACY_FULL_ENGINE) {
        $required = array_merge($required, array(
        'class-aitmt-activator.php',
        'class-aitmt-languages.php',
        'class-aitmt-settings.php',
        'class-aitmt-translations.php',
        'class-aitmt-openai-provider.php',
        'class-aitmt-translator.php',
        'class-aitmt-router.php',
        'class-aitmt-switcher.php',
        'class-aitmt-frontend-editor.php',
        'class-aitmt-output-buffer.php',
        'class-aitmt-plugin.php',
        'class-aitmt-widget.php'
        ));
    }
    $missing = '';
    foreach ($required as $module) {
        if (!is_readable(__DIR__ . '/includes/' . $module)) {
            $missing = $module;
            break;
        }
    }

    if ($conflict || $missing) {
        $message = static function () use ($conflict, $missing) {
            return $conflict
                ? __('Another copy of AIT Multilingual Translate is loaded. Update the existing plugin in place. Only one copy can be active.', 'ait-multilingual-translate')
                /* translators: %s is the relative path of a required plugin file. */
                : sprintf(__('AIT Multilingual Translate is incomplete. Replace the plugin with the full ZIP. Missing or unreadable file: %s', 'ait-multilingual-translate'), 'includes/' . $missing);
        };
        $notice = static function () use ($message) {
            if (current_user_can('activate_plugins')) {
                echo '<div class="notice notice-error"><p>' . esc_html($message()) . '</p></div>';
            }
        };
        add_action('admin_notices', $notice);
        add_action('network_admin_notices', $notice);
        register_activation_hook($file, static function () use ($message) {
            wp_die(esc_html($message()), 'AIT Multilingual Translate', array('response'=>409, 'back_link'=>true));
        });
        return;
    }

    define('AITMT_PLUGIN_FILE', $file);
    require_once __DIR__ . '/includes/engine.php';
})(__FILE__);
