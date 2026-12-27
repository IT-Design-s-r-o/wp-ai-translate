<?php
defined('ABSPATH') || exit;

define('AITMT_VERSION', '0.4.30');
require_once __DIR__ . '/class-aitmt-start.php';
require_once __DIR__ . '/class-aitmt-popups.php';
require_once __DIR__ . '/class-aitmt-coverage-report.php';
require_once __DIR__ . '/class-aitmt-quality.php';
require_once __DIR__ . '/class-aitmt-front-run.php';
require_once __DIR__ . '/class-aitmt-dispatch-budget.php';
define('AITMT_PUBLIC_NAME', 'AIT Multilingual Translate');
define('AITMT_PUBLIC_SLUG', 'ait-multilingual-translate');
define('AITMT_PIPELINE_VERSION', '4');
define('AITMT_PROMPT_VERSION', '2');

if (!defined('AITMT_EDITION')) {
    define('AITMT_EDITION', 'public_beta');
}

define('AITMT_PLUGIN_DIR', plugin_dir_path(AITMT_PLUGIN_FILE));
define('AITMT_PLUGIN_URL', plugin_dir_url(AITMT_PLUGIN_FILE));

require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-protected-content.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-locales.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-interface-language.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-scanner.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-public-coverage.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-storefront.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-live.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-mymemory.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-pace.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-rating.php';
add_action('admin_post_aitmt_pace',array('AITMT_Pace','save'));
add_action('admin_post_aitmt_hide_review',array('AITMT_Rating','hide'));
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-provider-registry.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-runtime-maintenance.php';
AITMT_Runtime_Maintenance::bootstrap();
AITMT_Interface_Language::bootstrap();

if (!defined('AITMT_USE_LEGACY_FULL_ENGINE') || !AITMT_USE_LEGACY_FULL_ENGINE) {
    register_activation_hook(AITMT_PLUGIN_FILE, 'aitmt_fallback_activate');
    register_deactivation_hook(AITMT_PLUGIN_FILE, 'aitmt_fallback_deactivate');
    aitmt_register_fallback_admin();

    return;
}

if (!file_exists(AITMT_PLUGIN_DIR . 'includes/class-aitmt-activator.php')) {
    aitmt_register_fallback_admin();

    return;
}

require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-activator.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-languages.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-settings.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-translations.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-openai-provider.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-translator.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-router.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-switcher.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-frontend-editor.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-output-buffer.php';
require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-plugin.php';

register_activation_hook(AITMT_PLUGIN_FILE, array('AITMT_Activator', 'activate'));
register_deactivation_hook(AITMT_PLUGIN_FILE, array('AITMT_Activator', 'deactivate'));

add_action('plugins_loaded', array('AITMT_Plugin', 'init'));

function aitmt_register_fallback_admin()
{
    add_action('wp_ajax_aitmt_coverage',array('AITMT_Coverage_Report','ajax'));
    add_action('wp_ajax_aitmt_popup_read',array('AITMT_Popups','ajax'));
    add_action('wp_ajax_nopriv_aitmt_popup_read',array('AITMT_Popups','ajax'));
    add_action('wp_enqueue_scripts',array('AITMT_Popups','assets'),50);
    add_action('admin_post_aitmt_coverage_scope',array('AITMT_Coverage_Report','change_scope'));
    add_action('admin_post_aitmt_plan',array('AITMT_Start','handle'));
    add_action('admin_post_aitmt_deep_scan', array('AITMT_Public_Coverage','handle'));
    add_action('wp_ajax_aitmt_deep_scan', array('AITMT_Public_Coverage','handle'));
    add_action('wp_ajax_aitmt_worker_tick','aitmt_fallback_assist_worker');
    add_action('wp_ajax_aitmt_live_status', array('AITMT_Live','status'));
    add_action('admin_post_aitmt_remove_language', array('AITMT_Live','remove_language'));
    add_action('template_redirect', array('AITMT_Public_Coverage','attest'), -100);
    AITMT_Storefront::register();
    add_action('update_option_aitmt_options', array('AITMT_Public_Coverage','quota_changed'), 20, 2);
    aitmt_fallback_prime_language_request();

    add_action('admin_menu', 'aitmt_fallback_admin_menu');
    add_action('admin_enqueue_scripts', 'aitmt_fallback_enqueue_admin_icon_assets');
    add_action('load-nav-menus.php', 'aitmt_fallback_add_nav_menu_metabox');
    add_action('admin_head-nav-menus.php', 'aitmt_fallback_add_nav_menu_metabox');
    add_action('admin_init', 'aitmt_fallback_maybe_redirect_onboarding');
    add_action('admin_enqueue_scripts', 'aitmt_fallback_enqueue_admin_assets');
    add_action('admin_init', 'aitmt_fallback_register_settings');
    add_action('admin_init', 'aitmt_fallback_maybe_create_translation_table');
    add_action('admin_init', 'aitmt_fallback_recover_local_quota_failures', 20);
    add_action('admin_init', 'aitmt_fallback_maybe_flush_rewrites');
    add_action('admin_notices', 'aitmt_fallback_invalid_selector_notice');
    add_action('admin_post_aitmt_save_settings', 'aitmt_fallback_save_settings_handler');
    add_action('admin_post_aitmt_apply_safe_defaults', 'aitmt_fallback_apply_safe_defaults_handler');
    add_action('admin_post_aitmt_debug_settings', 'aitmt_fallback_debug_settings_handler');
    add_action('admin_post_aitmt_debug_test', 'aitmt_fallback_debug_test_handler');
    add_action('admin_post_aitmt_debug_clear', 'aitmt_fallback_debug_clear_handler');
    add_action('admin_post_aitmt_debug_download', 'aitmt_fallback_debug_download_handler');
    add_action('admin_post_aitmt_clear_provider_cooldown', 'aitmt_fallback_clear_provider_cooldown_handler');
    add_action('admin_post_aitmt_submit_bug_report', 'aitmt_fallback_submit_bug_report_handler');
    add_action('admin_post_aitmt_submit_feedback', 'aitmt_fallback_submit_feedback_handler');
    add_action('admin_post_aitmt_onboarding_save', 'aitmt_fallback_onboarding_save_handler');
    add_action('admin_post_aitmt_onboarding_finish', 'aitmt_fallback_onboarding_finish_handler');
    add_action('admin_post_aitmt_scan_site', 'aitmt_fallback_scan_site_handler');
    add_action('admin_post_aitmt_save_scanner_sources', array('AITMT_Scanner', 'handle_save'));
    add_action('admin_post_aitmt_save_scanner_exclusions', array('AITMT_Scanner', 'handle_preview_exclusions'));
    add_action('admin_post_aitmt_manage_scanner_preview', array('AITMT_Scanner', 'handle_preview_management'));
    add_action('admin_post_aitmt_save_manual_translation', 'aitmt_fallback_save_manual_translation_handler');
    require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-matrix.php';
    require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-review.php';
    require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-update-check.php';
    require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-statistics.php';
    // Statistics pilot paused for this UI release. No submission or scheduled sender.
    require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-connect.php';
    require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-workspace.php';
    require_once AITMT_PLUGIN_DIR . 'includes/class-aitmt-page-wizard.php';
    add_action('admin_menu', array('AITMT_Page_Wizard', 'menu'), 12);
    add_action('wp_ajax_aitmt_page_wizard', array('AITMT_Page_Wizard', 'ajax'));
    add_filter('page_row_actions', array('AITMT_Page_Wizard', 'shortcut'), 10, 2);
    add_action('http_api_debug', array('AITMT_Update_Check', 'observe'), 10, 5);
    add_action('wp_ajax_aitmt_suggest_text',array('AITMT_Matrix','suggest_ajax'));
    add_action('wp_ajax_aitmt_save_translation_matrix', array('AITMT_Matrix', 'ajax'));
    add_action('admin_post_aitmt_save_translation_matrix', 'aitmt_fallback_save_translation_matrix_handler');
    add_action('admin_post_aitmt_export_translations', 'aitmt_fallback_export_translations_handler');
    add_action('admin_post_aitmt_import_translations', 'aitmt_fallback_import_translations_handler');
    add_action('admin_post_aitmt_process_queue', 'aitmt_fallback_process_queue_handler');
    add_action('admin_post_aitmt_translate_all_queue', 'aitmt_fallback_translate_all_queue_handler');
    add_action('admin_post_aitmt_worker_control', 'aitmt_fallback_worker_control_handler');
    add_action('admin_post_aitmt_save_background_settings', 'aitmt_fallback_save_background_settings_handler');
    add_action('admin_post_aitmt_clear_queue', 'aitmt_fallback_clear_queue_handler');
    add_action('admin_post_aitmt_clear_unknown_queue', 'aitmt_fallback_clear_unknown_queue_handler');
    add_action('admin_post_aitmt_clear_technical_queue', 'aitmt_fallback_clear_technical_queue_handler');
    add_action('admin_post_aitmt_clear_page_load_queue', 'aitmt_fallback_clear_page_load_queue_handler');
    add_action('wp_ajax_aitmt_save_translation', 'aitmt_fallback_ajax_save_translation');
    add_action('wp_ajax_aitmt_fallback_save_translation', 'aitmt_fallback_ajax_save_translation');
    add_action('wp_ajax_aitmt_auto_translate_frontend', 'aitmt_fallback_ajax_auto_translate_frontend');
    add_action('wp_ajax_aitmt_dismiss_provider_pricing_notice', 'aitmt_fallback_ajax_dismiss_provider_pricing_notice');
    add_action('wp_ajax_aitmt_test_provider_settings', 'aitmt_fallback_ajax_test_provider_settings');
    add_action('init', 'aitmt_fallback_register_rewrites');
    add_filter('request', 'aitmt_fallback_filter_language_request', 0);
    add_filter('query_vars', 'aitmt_fallback_query_vars');
    add_filter('redirect_canonical', 'aitmt_fallback_disable_language_canonical_redirect', 10, 2);
    add_filter('get_canonical_url', 'aitmt_fallback_filter_canonical_url', 20, 2);
    add_filter('wpseo_canonical', 'aitmt_fallback_filter_canonical_url', 20, 1);
    add_filter('rank_math/frontend/canonical', 'aitmt_fallback_filter_canonical_url', 20, 1);
    add_filter('seopress_titles_canonical', 'aitmt_fallback_filter_canonical_url', 20, 1);
    add_action('wp_head', 'aitmt_fallback_render_hreflang', 2);
    add_action('template_redirect', 'aitmt_fallback_capture_route_debug', -6);
    add_action('template_redirect', 'aitmt_fallback_redirect_conflicting_language_url', -4);
    add_action('template_redirect', 'aitmt_fallback_redirect_language_home', -1);
    add_action('template_redirect', 'aitmt_fallback_remember_language', -2);
    add_action('template_redirect', 'aitmt_fallback_start_translation', 0);
    add_filter('litespeed_vary_cookies', 'aitmt_cache_vary_cookies');
    add_filter('litespeed_vary_curr_cookies', 'aitmt_cache_vary_cookies');
    add_action('admin_init', 'aitmt_relocate_legacy_debug_log');
    add_action('send_headers', 'aitmt_cache_language_headers');
    add_action('wp_enqueue_scripts', 'aitmt_fallback_enqueue_frontend_editor');
    add_action('wp_body_open', 'aitmt_fallback_render_header_switcher');
    add_action('wp_footer', 'aitmt_fallback_render_footer_switcher');
    add_action('admin_bar_menu', 'aitmt_fallback_admin_bar_editor_node', 100);
    add_action('widgets_init', 'aitmt_fallback_register_widget');
    add_action('elementor/widgets/register', 'aitmt_fallback_register_elementor_widget');
    add_action('elementor/widgets/widgets_registered', 'aitmt_fallback_register_elementor_widget_legacy');
    add_action('save_post', 'aitmt_fallback_scan_saved_post', 20, 3);
    add_action('aitmt_fallback_process_queue_event', 'aitmt_fallback_cron_process_queue');
    add_action('aitmt_fallback_worker_event', 'aitmt_fallback_cron_process_queue');
    add_filter('cron_schedules', 'aitmt_fallback_cron_schedules');
    add_filter('wp_nav_menu_objects', 'aitmt_fallback_nav_menu_objects', 20, 2);
    add_filter('nav_menu_item_title', 'aitmt_fallback_nav_menu_item_title', 20, 4);
    add_filter('nav_menu_link_attributes', 'aitmt_fallback_nav_menu_link_attributes', 20, 4);
    add_shortcode('aitmt_language_switcher', 'aitmt_fallback_shortcode');
    add_filter('plugin_action_links_' . plugin_basename(AITMT_PLUGIN_FILE), 'aitmt_fallback_plugin_links');
}

function aitmt_fallback_prime_language_request()
{
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax()) || (defined('REST_REQUEST') && REST_REQUEST) || (defined('DOING_CRON') && DOING_CRON)) {
        return;
    }

    if (empty($_SERVER['REQUEST_URI'])) {
        return;
    }

    $request_uri = sanitize_text_field(wp_unslash((string) $_SERVER['REQUEST_URI']));
    $path = (string) wp_parse_url($request_uri, PHP_URL_PATH);

    if ('' === $path || aitmt_fallback_is_untranslated_system_path($path)) {
        return;
    }

    $home_path = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
    $relative = trim(aitmt_fallback_strip_home_path($path, $home_path), '/');

    if ('' === $relative) {
        return;
    }

    $segments = array_values(array_filter(explode('/', $relative), 'strlen'));
    $enabled = aitmt_fallback_enabled_languages();
    $path_languages = array();

    while (isset($segments[0])) {
        $language = aitmt_fallback_normalize_language(rawurldecode((string) $segments[0]));
        if (!$language || !in_array($language, $enabled, true)) {
            break;
        }

        $path_languages[] = $language;
        array_shift($segments);
        $segments = array_values($segments);
    }

    if (empty($path_languages)) {
        return;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public language switching is a read-only GET action.
    $requested_language = isset($_GET['lang']) ? aitmt_fallback_normalize_language(sanitize_key(wp_unslash((string) $_GET['lang']))) : '';
    $language = ($requested_language && in_array($requested_language, $enabled, true)) ? $requested_language : (string) $path_languages[0];
    $query = (string) wp_parse_url($request_uri, PHP_URL_QUERY);
    $stripped_relative = implode('/', $segments);
    $base_path = '/' === $home_path ? '' : '/' . trim($home_path, '/');
    $new_path = '' === $stripped_relative ? ($base_path ? $base_path . '/' : '/') : $base_path . '/' . $stripped_relative;

    if ('/' !== $path && '/' === substr($path, -1) && '/' !== substr($new_path, -1)) {
        $new_path .= '/';
    }

    $GLOBALS['aitmt_original_request_uri'] = $request_uri;
    $GLOBALS['aitmt_request_language'] = $language;
    $GLOBALS['aitmt_path_language'] = (string) $path_languages[0];
    $GLOBALS['aitmt_request_path_languages'] = $path_languages;
    $GLOBALS['aitmt_stripped_relative_path'] = $stripped_relative;
    $_SERVER['REQUEST_URI'] = $new_path . ('' !== $query ? '?' . $query : '');

    foreach (array('REDIRECT_URL', 'PATH_INFO') as $server_key) {
        if (empty($_SERVER[$server_key])) {
            continue;
        }

        $server_path = sanitize_text_field(wp_unslash((string) $_SERVER[$server_key]));
        $server_relative = trim(aitmt_fallback_strip_home_path($server_path, $home_path), '/');
        $server_segments = aitmt_fallback_strip_language_segment(array_values(array_filter(explode('/', $server_relative), 'strlen')));
        $server_new_path = empty($server_segments) ? ($base_path ? $base_path . '/' : '/') : $base_path . '/' . implode('/', $server_segments);

        if ('/' !== $server_path && '/' === substr($server_path, -1) && '/' !== substr($server_new_path, -1)) {
            $server_new_path .= '/';
        }

        $_SERVER[$server_key] = $server_new_path;
    }
}

function aitmt_fallback_request_uri($original = false)
{
    if ($original && !empty($GLOBALS['aitmt_original_request_uri'])) {
        return (string) $GLOBALS['aitmt_original_request_uri'];
    }

    return isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash((string) $_SERVER['REQUEST_URI'])) : '/';
}

function aitmt_fallback_is_untranslated_system_path($path)
{
    $home_path = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
    $relative = trim(aitmt_fallback_strip_home_path((string) $path, $home_path), '/');
    $segments = array_values(array_filter(explode('/', $relative), 'strlen'));

    if (empty($segments)) {
        return false;
    }

    $first = strtolower(rawurldecode((string) $segments[0]));

    return in_array($first, array('wp-admin', 'wp-login.php', 'wp-json', 'wp-content', 'wp-includes', 'xmlrpc.php'), true);
}

function aitmt_fallback_is_static_asset_path($path)
{
    $path = (string) wp_parse_url((string) $path, PHP_URL_PATH);

    return (bool) preg_match('/\.(css|js|mjs|json|map|png|jpg|jpeg|gif|webp|svg|ico|xml|txt|pdf|zip|woff|woff2|ttf|eot|mp4|mp3|webm)$/i', $path);
}

function aitmt_fallback_admin_menu()
{
    add_menu_page(
        __('AI Translate', 'ait-multilingual-translate'),
        __('AI Translate', 'ait-multilingual-translate'),
        'manage_options',
        AITMT_PUBLIC_SLUG,
        'aitmt_fallback_dashboard_043',
        aitmt_fallback_menu_icon_url(),
        58
    );

    add_submenu_page(
        AITMT_PUBLIC_SLUG,
        __('AIT Multilingual Translate', 'ait-multilingual-translate'),
        __('Dashboard', 'ait-multilingual-translate'),
        'manage_options',
        AITMT_PUBLIC_SLUG,
        'aitmt_fallback_dashboard_043'
    );

    add_submenu_page(
        AITMT_PUBLIC_SLUG,
        __('Translations', 'ait-multilingual-translate'),
        __('Translations', 'ait-multilingual-translate'),
        'manage_options',
        'ait-multilingual-translate-translations',
        'aitmt_fallback_translations_page'
    );

    add_submenu_page(
        AITMT_PUBLIC_SLUG,
        __('Scanner', 'ait-multilingual-translate'),
        __('Scanner', 'ait-multilingual-translate'),
        'manage_options',
        'ait-multilingual-translate-scanner',
        'aitmt_fallback_scanner_page'
    );

    add_submenu_page(AITMT_PUBLIC_SLUG, __('Settings', 'ait-multilingual-translate'), __('Settings', 'ait-multilingual-translate'), 'manage_options', AITMT_PUBLIC_SLUG . '-settings', 'aitmt_fallback_settings_page');
    add_submenu_page(AITMT_PUBLIC_SLUG, __('Tools & Support', 'ait-multilingual-translate'), __('Tools & Support', 'ait-multilingual-translate'), 'manage_options', AITMT_PUBLIC_SLUG . '-tools', 'aitmt_fallback_tools_043');

    add_submenu_page(
        AITMT_PUBLIC_SLUG,
        __('Usage', 'ait-multilingual-translate'),
        __('Usage', 'ait-multilingual-translate'),
        'manage_options',
        'ait-multilingual-translate-usage',
        'aitmt_fallback_usage_page'
    );

    add_submenu_page(
        AITMT_PUBLIC_SLUG,
        __('Report Bug', 'ait-multilingual-translate'),
        __('Report Bug', 'ait-multilingual-translate'),
        'manage_options',
        'ait-multilingual-translate-report-bug',
        'aitmt_fallback_report_bug_page'
    );

    add_submenu_page(
        AITMT_PUBLIC_SLUG,
        __('Feedback', 'ait-multilingual-translate'),
        __('Feedback', 'ait-multilingual-translate'),
        'manage_options',
        'ait-multilingual-translate-feedback',
        'aitmt_fallback_feedback_page'
    );

    add_submenu_page(
        AITMT_PUBLIC_SLUG,
        __('Setup Wizard', 'ait-multilingual-translate'),
        __('Setup Wizard', 'ait-multilingual-translate'),
        'manage_options',
        'ait-multilingual-translate-onboarding',
        'aitmt_fallback_onboarding_page'
    );

    add_submenu_page(
        AITMT_PUBLIC_SLUG,
        __('Support', 'ait-multilingual-translate'),
        __('Support', 'ait-multilingual-translate'),
        'manage_options',
        'ait-multilingual-translate-support',
        'aitmt_fallback_support_page'
    );

    add_submenu_page(
        AITMT_PUBLIC_SLUG,
        __('Debugger', 'ait-multilingual-translate'),
        __('Debugger', 'ait-multilingual-translate'),
        'manage_options',
        'ait-multilingual-translate-debugger',
        'aitmt_fallback_debugger_page'
    );
}

function aitmt_fallback_tools_043()
{
    if (!current_user_can('manage_options')) { return; }
    $groups = array(
        __('Translation Tools', 'ait-multilingual-translate') => array(
            array('scanner', __('Scanner', 'ait-multilingual-translate'), __('Choose the content to collect for translation.', 'ait-multilingual-translate')),
            array('scanner#aitmt-preview', __('Scanner Preview', 'ait-multilingual-translate'), __('Inspect individual fields and manage exclusions.', 'ait-multilingual-translate')),
            array('scanner#aitmt-worker', __('Queue Management', 'ait-multilingual-translate'), __('Review progress, pause work or resume a queue.', 'ait-multilingual-translate'))),
        __('Diagnostics & Maintenance', 'ait-multilingual-translate') => array(
            array('debugger', __('Debugger', 'ait-multilingual-translate'), __('Inspect provider responses, routes and diagnostic events.', 'ait-multilingual-translate')),
            array('database', __('Database Maintenance', 'ait-multilingual-translate'), __('Review stored records before cleanup or rebuilding.', 'ait-multilingual-translate'))),
        __('Setup & Support', 'ait-multilingual-translate') => array(
            array('onboarding', __('Setup Wizard', 'ait-multilingual-translate'), __('Set languages, credentials and spending limits.', 'ait-multilingual-translate')),
            array('support', __('Support', 'ait-multilingual-translate'), __('Find documentation and support contacts.', 'ait-multilingual-translate')),
            array('report-bug', __('Report Bug', 'ait-multilingual-translate'), __('Preview diagnostics and report a reproducible problem.', 'ait-multilingual-translate')),
            array('feedback', __('Feedback', 'ait-multilingual-translate'), __('Send a suggestion to the plugin team.', 'ait-multilingual-translate'))));
    aitmt_fallback_admin_page_start(__('Tools & Support', 'ait-multilingual-translate'));
    foreach ($groups as $heading => $items) {
        echo '<section class="aitmt-tool-group"><h2>' . esc_html($heading) . '</h2><dl>';
        foreach ($items as $item) {
            echo '<div><dt><a href="' . esc_url(admin_url('admin.php?page=' . AITMT_PUBLIC_SLUG . '-' . $item[0])) . '">' . esc_html($item[1]) . '</a></dt><dd>' . esc_html($item[2]) . '</dd></div>';
        }
        echo '</dl></section>';
    }
    aitmt_fallback_support_development_block();
    aitmt_fallback_admin_page_end();
}

function aitmt_admin_connection_signature($provider)
{
    $options = aitmt_fallback_options();
    $fields = aitmt_fallback_provider_fields_schema()[$provider]['fields'] ?? array();
    $values = array($provider, aitmt_fallback_provider_key($provider), aitmt_fallback_provider_model($provider));
    foreach (array_keys($fields) as $field) {
        $values[] = $options[$field] ?? '';
    }
    return hash_hmac('sha256', wp_json_encode($values), wp_salt('auth'));
}

function aitmt_admin_worker_label($status)
{
    if ('run_limit'===$status) { return AITMT_Start::t('Approved volume used','Исчерпан объём запуска','დამტკიცებული მოცულობა ამოიწურა'); }
    if ('preview'===$status) { return AITMT_Start::t('Awaiting confirmation','Ожидает подтверждения','დადასტურების მოლოდინში'); }
    $labels = array(
        'stopped' => __('Stopped', 'ait-multilingual-translate'), 'running' => __('Running', 'ait-multilingual-translate'),
        'paused' => __('Paused', 'ait-multilingual-translate'), 'completed' => __('Completed', 'ait-multilingual-translate'),
        'idle' => __('Ready to start', 'ait-multilingual-translate'), 'waiting_for_rate_limit' => __('Waiting for rate limit', 'ait-multilingual-translate'),
        'waiting_for_daily_quota' => __('Waiting for daily quota', 'ait-multilingual-translate'),
        'waiting_for_monthly_quota' => __('Waiting for monthly quota', 'ait-multilingual-translate'),
        'waiting_for_provider' => __('Waiting for provider', 'ait-multilingual-translate'), 'waiting_for_lock' => __('Waiting for another worker', 'ait-multilingual-translate'),
        'blocked_configuration' => __('Check provider configuration', 'ait-multilingual-translate'), 'blocked' => __('Blocked', 'ait-multilingual-translate'), 'failed' => __('Failed', 'ait-multilingual-translate'));
    return $labels[$status] ?? $status;
}

function aitmt_admin_progress($worker)
{
    if ('idle' === ($worker['status'] ?? '')) { return 0; }
    $handled = 0;
    foreach (array('processed', 'cached', 'skipped', 'failed', 'review') as $key) {
        $handled += absint($worker[$key] ?? 0);
    }
    $total = $handled + absint($worker['remaining']);
    return $total ? (int) floor(100 * $handled / $total) : 0;
}

function aitmt_fallback_dashboard_043()
{
    if (!current_user_can('manage_options')) { return; }
    $worker = aitmt_fallback_worker_state();
    $options = aitmt_fallback_options();
    $provider = aitmt_fallback_active_provider();
    $test = get_option('aitmt_connection_' . $provider, array());
    $connection = ('mymemory' === $provider || aitmt_fallback_provider_key($provider)) ? __('Not tested with current settings', 'ait-multilingual-translate') : __('API key missing', 'ait-multilingual-translate');
    if (($test['signature'] ?? '') === aitmt_admin_connection_signature($provider)) {
        $connection = ($test['ok'] ? __('Connection verified', 'ait-multilingual-translate') : __('Last test unsuccessful', 'ait-multilingual-translate')) . ' · ' . wp_date('Y-m-d H:i', $test['at']);
    }
    AITMT_Workspace::overview($connection, $worker);
    echo '<section class="aitmt-work-area" id="aitmt-advanced" data-ac-view>';
    echo '<details open class="as-extra"><summary>'.esc_html(AITMT_Start::t('Queue and advanced actions','Очередь и дополнительные действия','რიგი და სხვა მოქმედებები')).'</summary>';
    AITMT_Review::notice();
    aitmt_fallback_dashboard_workflow($worker);
    echo '</details>';
    echo '</section>';
    AITMT_Rating::card();
    echo wp_kses_post(aitmt_fallback_support_development_button('button button-secondary', __('Donate', 'ait-multilingual-translate')));
    aitmt_fallback_admin_page_end();
}

function aitmt_fallback_dashboard_workflow($worker)
{
    $events = array_filter(array(wp_next_scheduled('aitmt_fallback_worker_event'), wp_next_scheduled('aitmt_fallback_process_queue_event')));
    $next = $events ? min($events) : false;
    ?>
    <section class="aitmt-dashboard-overview">
    <?php AITMT_Front_Run::button(); ?>

    <?php if ($next) : ?><p><?php /* translators: %s: scheduled time in the site timezone. */
    echo esc_html(sprintf(__('Next scheduled execution: %s', 'ait-multilingual-translate'), wp_date('Y-m-d H:i T', $next))); ?></p><?php else : ?><p><?php esc_html_e('No background run scheduled.', 'ait-multilingual-translate'); ?></p><?php endif; ?>
    <?php if (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON) : ?><p><?php esc_html_e('WordPress traffic-triggered Cron is disabled. A system scheduler must run due events.', 'ait-multilingual-translate'); ?></p><?php endif; ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('aitmt_scan_site'); ?><input type="hidden" name="action" value="aitmt_scan_site"><input type="hidden" name="review_budget" value="1">
    <?php submit_button(__('Translate website', 'ait-multilingual-translate'), 'primary', 'submit', false); ?>
    </form><p><?php esc_html_e('Scan the selected content, then review the estimate and confirm translation.', 'ait-multilingual-translate'); ?></p>
    <?php if ('running' === $worker['status'] || 0 === strpos($worker['status'], 'waiting_for_') || 'paused' === $worker['status']) : ?>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('aitmt_worker_control'); ?><input type="hidden" name="action" value="aitmt_worker_control">
    <button class="button" name="operation" value="<?php echo 'paused' === $worker['status'] ? 'resume' : 'pause'; ?>"><?php echo 'paused' === $worker['status'] ? esc_html__('Resume', 'ait-multilingual-translate') : esc_html__('Pause', 'ait-multilingual-translate'); ?></button>
    </form><?php endif; ?></section>
    <?php
}

function aitmt_fallback_enqueue_admin_icon_assets()
{
    wp_register_style('aitmt-admin-icon', false, array(), AITMT_VERSION);
    wp_enqueue_style('aitmt-admin-icon');
    wp_add_inline_style('aitmt-admin-icon', '.toplevel_page_ait-multilingual-translate .wp-menu-image img{height:20px!important;object-fit:contain;padding-top:7px!important;width:20px!important}');
}

function aitmt_fallback_menu_icon_url()
{
    if (file_exists(AITMT_PLUGIN_DIR . 'assets/img/logo.png')) {
        return AITMT_PLUGIN_URL . 'assets/img/logo.png';
    }

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" aria-hidden="true"><path fill="#a7aaad" d="M3 2h13.5c.8 0 1.5.7 1.5 1.5V7h-4v11h-4V7H6v11H2V3c0-.6.4-1 1-1Zm3 7v5H4V9h2Zm9-5H4v1.5h11V4Z"/></svg>';

    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

function aitmt_fallback_logo_url()
{
    if (file_exists(AITMT_PLUGIN_DIR . 'assets/img/logo.png')) {
        return AITMT_PLUGIN_URL . 'assets/img/logo.png';
    }

    return aitmt_fallback_embedded_logo_url();
}

function aitmt_fallback_embedded_logo_url()
{
    return 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMDAgMTAwIj48cmVjdCB4PSIzIiB5PSIzIiB3aWR0aD0iODgiIGhlaWdodD0iOTQiIHJ4PSI3IiBmaWxsPSIjZmZjOTI4Ii8+PHBhdGggZmlsbD0iIzAwMCIgZD0iTTE2IDg3YzAtOSA3LTE2IDE2LTE2aDR2MjZIMTZWODdabTE4LTYzaDUyYzYgMCAxMCA0IDEwIDEwdjEySDc2djUxSDUyVjQ2SDM0Yy02IDAtMTAtNC0xMC0xMHYtMmMwLTYgNC0xMCAxMC0xMFoiLz48cGF0aCBmaWxsPSIjZmZmIiBkPSJNOTEgM2g2djM4aC02eiIvPjwvc3ZnPg==';
}

function aitmt_fallback_asset_contents($relative_path)
{
    $path = AITMT_PLUGIN_DIR . ltrim((string) $relative_path, '/');

    return aitmt_fallback_read_local_file($path);
}

function aitmt_fallback_filesystem()
{
    global $wp_filesystem;

    if (!function_exists('WP_Filesystem')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }

    if (!$wp_filesystem) {
        WP_Filesystem();
    }

    return $wp_filesystem;
}

function aitmt_fallback_read_local_file($path)
{
    $filesystem = aitmt_fallback_filesystem();
    $path = wp_normalize_path((string) $path);

    if (!$filesystem || !$filesystem->exists($path) || !$filesystem->is_readable($path)) {
        return '';
    }

    $contents = $filesystem->get_contents($path);

    return is_string($contents) ? $contents : '';
}

function aitmt_fallback_write_local_file($path, $contents)
{
    $filesystem = aitmt_fallback_filesystem();
    $path = wp_normalize_path((string) $path);

    if (!$filesystem) {
        return false;
    }

    return (bool) $filesystem->put_contents($path, (string) $contents, defined('FS_CHMOD_FILE') ? FS_CHMOD_FILE : 0644);
}

function aitmt_fallback_edition_label()
{
    return __('Public Beta Build', 'ait-multilingual-translate');
}

function aitmt_fallback_is_professional()
{
    return false;
}

function aitmt_is_pro()
{
    return (bool) apply_filters('aitmt_is_pro', aitmt_fallback_is_professional());
}

function aitmt_has_feature($feature)
{
    $feature = sanitize_key((string) $feature);
    $features = array(
        'unlimited_languages',
        'bulk_translate',
        'translation_memory',
        'advanced_woocommerce',
        'seo_translation',
        'slug_translation',
        'export_import',
        'priority_support',
    );

    return (bool) apply_filters('aitmt_has_feature', true, $feature, $features);
}

function aitmt_fallback_admin_page_slugs()
{
    return array(
        AITMT_PUBLIC_SLUG,
        'ait-multilingual-translate-translations',
        'ait-multilingual-translate-scanner',
        'ait-multilingual-translate-usage',
        'ait-multilingual-translate-report-bug',
        'ait-multilingual-translate-feedback',
        'ait-multilingual-translate-onboarding',
        'ait-multilingual-translate-support',
        'ait-multilingual-translate-debugger',
    );
}

function aitmt_fallback_is_plugin_admin_screen($hook = '')
{
    if ('nav-menus.php' === (string) $hook) {
        return true;
    }

    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    $screen_id = $screen && !empty($screen->id) ? (string) $screen->id : '';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin screen detection only reads the page slug.
    $page = isset($_GET['page']) ? sanitize_key(wp_unslash((string) $_GET['page'])) : '';

    foreach (aitmt_fallback_admin_page_slugs() as $slug) {
        if ($slug === $page || false !== strpos((string) $hook, $slug) || false !== strpos($screen_id, $slug)) {
            return true;
        }
    }

    return false;
}

function aitmt_fallback_enqueue_admin_assets($hook)
{
    if (!aitmt_fallback_is_plugin_admin_screen($hook)) {
        return;
    }

    wp_enqueue_style('aitmt-admin', AITMT_PLUGIN_URL . 'assets/css/admin.css', array(), AITMT_VERSION . '-ux1');
    wp_enqueue_script('aitmt-admin', AITMT_PLUGIN_URL . 'assets/js/admin.js', array(), AITMT_VERSION . '-ux1', true);
    wp_localize_script('aitmt-admin', 'AITMT_ADMIN', aitmt_fallback_admin_script_data());

    wp_add_inline_style('aitmt-admin', aitmt_fallback_admin_polish_css());
    if ('nav-menus.php' !== $hook) {
        if (in_array($_GET['page']??'',array(AITMT_PUBLIC_SLUG,AITMT_PUBLIC_SLUG.'-onboarding'),true)) {
            wp_enqueue_style('aitmt-start',AITMT_PLUGIN_URL.'assets/css/start.css',array('aitmt-workspace'),AITMT_VERSION);
            wp_enqueue_script('aitmt-start',AITMT_PLUGIN_URL.'assets/js/start.js',array('aitmt-workspace'),AITMT_VERSION,true);
        }
        wp_enqueue_style('aitmt-workspace', AITMT_PLUGIN_URL . 'assets/css/workspace.css', array('aitmt-admin', 'dashicons'), AITMT_VERSION);
        wp_enqueue_script('aitmt-workspace', AITMT_PLUGIN_URL . 'assets/js/workspace.js', array('aitmt-admin'), AITMT_VERSION, true);
        if (false !== strpos((string) $hook, AITMT_PUBLIC_SLUG . '-page')) {
            wp_enqueue_style('aitmt-page-wizard', AITMT_PLUGIN_URL . 'assets/css/page-wizard.css', array('aitmt-workspace'), AITMT_VERSION);
            wp_enqueue_script('aitmt-page-wizard', AITMT_PLUGIN_URL . 'assets/js/page-wizard.js', array('aitmt-workspace'), AITMT_VERSION, true);
        }
    }
    if (false !== strpos($hook, 'ait-multilingual-translate-translations')) {
        wp_enqueue_script('aitmt-matrix', AITMT_PLUGIN_URL . 'assets/js/matrix.js', array('aitmt-admin'), AITMT_VERSION, true);
    }
}

function aitmt_fallback_admin_script_data()
{
    $providers = array();
    foreach (AITMT_Provider_Registry::ids() as $provider) {
        $profile = aitmt_fallback_provider_pricing_profile($provider);
        $providers[$provider] = array(
            'label' => aitmt_fallback_provider_label($provider),
            'badge' => isset($profile['badge_text']) ? (string) $profile['badge_text'] : '',
            'summary' => $profile['summary'],
            'dismissed' => (bool) get_user_meta(get_current_user_id(), 'aitmt_provider_pricing_notice_' . $provider, true),
            'recommendations' => isset($profile['recommendations']) ? array_values((array) $profile['recommendations']) : array(),
        );
    }

    return array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('aitmt_provider_notice'),
        'providerTestNonce' => wp_create_nonce('aitmt_provider_test'),
        'providers' => $providers,
        'modalTitle' => __('Provider Pricing Notice', 'ait-multilingual-translate'),
        'modalBody' => __('This provider may require a paid API account. Before translating your website, configure a free tier if available, daily quota, monthly budget, and billing alerts. AIT Multilingual Translate minimizes API usage with Translation Memory, cache reuse, duplicate detection, and small batches.', 'ait-multilingual-translate'),
        'continueText' => __('Continue', 'ait-multilingual-translate'),
        'cancelText' => __('Cancel', 'ait-multilingual-translate'),
        'testText' => __('Test connection', 'ait-multilingual-translate'),
        'testingText' => __('Testing connection...', 'ait-multilingual-translate'),
        'testFailedText' => __('Provider test failed.', 'ait-multilingual-translate'),
    );
}

function aitmt_fallback_admin_inline_css()
{
    return '.aitmt-admin-title{align-items:center;display:flex;gap:14px;margin:18px 0 12px}.aitmt-admin-title img{background:transparent;border-radius:8px;box-shadow:none;object-fit:contain}.aitmt-admin-title.is-dashboard{align-items:flex-start}.aitmt-admin-title.is-dashboard img{height:150px;width:150px}.aitmt-admin-title h1{margin:0;padding:0}.aitmt-admin-title p{color:#646970;margin:3px 0 0}.aitmt-admin-title .aitmt-admin-meta{color:#1d2327;font-size:12px}.aitmt-admin-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0 16px;max-width:1180px}.aitmt-admin-tabs a{background:#fff;border:1px solid #c3c4c7;border-radius:4px;color:#1d2327;padding:7px 10px;text-decoration:none}.aitmt-admin-tabs a:hover{border-color:#2271b1;color:#2271b1}.aitmt-fallback-card,.aitmt-wide-card{background:#fff;border:1px solid #dcdcde;border-radius:6px;margin:16px 0;padding:8px 20px 18px;width:calc(100% - 40px)}.aitmt-fallback-card h2,.aitmt-wide-card h2{border-bottom:1px solid #f0f0f1;margin:0 -20px 12px;padding:14px 20px}.aitmt-fallback-language-grid,.aitmt-language-list{border:1px solid #dcdcde;border-radius:6px;display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));max-height:360px;overflow:auto;padding:8px}.aitmt-actions-row,.aitmt-matrix-actions,.aitmt-matrix-filters,.aitmt-matrix-pagination,.aitmt-debug-actions{align-items:center;display:flex;flex-wrap:wrap;gap:8px;margin:12px 0}.aitmt-matrix-actions form,.aitmt-matrix-pagination form,.aitmt-debug-actions form{align-items:center;display:inline-flex;gap:8px;margin:0}.aitmt-matrix-actions .submit,.aitmt-matrix-filters .submit,.aitmt-matrix-pagination .submit,.aitmt-debug-actions .submit,.aitmt-debug-settings .submit{margin:0;padding:0}.aitmt-matrix-filters,.aitmt-debug-settings,.aitmt-debug-actions{background:#f6f7f7;border:1px solid #dcdcde;border-radius:6px;padding:10px 12px}.aitmt-matrix-filters label{display:flex;flex-direction:column;gap:4px;margin:0}.aitmt-debug-table th{width:260px}.aitmt-debug-result{background:#f6f7f7;border-left:4px solid #72aee6;margin:12px 0;padding:10px 12px}.aitmt-debug-result.is-bad{background:#fcf0f1;border-left-color:#d63638}.aitmt-debug-result.is-good{background:#edfaef;border-left-color:#00a32a}.aitmt-log-table code{white-space:pre-wrap;word-break:break-word}.aitmt-matrix-table textarea,.aitmt-translations-table textarea{min-height:76px;width:100%}.aitmt-matrix-table .source-cell{max-width:460px}.aitmt-matrix-pagination .button[aria-disabled=true]{opacity:.55;pointer-events:none}.aitmt-matrix-pagination .aitmt-page-number.is-current{background:#1d2327;border-color:#1d2327;color:#fff}.aitmt-export-import{border:1px solid #dcdcde;border-radius:6px;margin:12px 0;padding:10px 12px}.aitmt-export-import summary{cursor:pointer;font-weight:600}.aitmt-export-import-grid{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));margin-top:12px}';
}

function aitmt_fallback_admin_polish_css()
{
    return '.aitmt-admin-title img{display:block;height:34px;width:34px}.aitmt-admin-title.is-dashboard img{height:150px;width:150px}.toplevel_page_ait-multilingual-translate .wp-menu-image img{height:20px!important;object-fit:contain;padding-top:7px!important;width:20px!important}.aitmt-section-heading{font-size:15px;margin:10px 0 4px}.aitmt-mode-basic .aitmt-advanced-only,.aitmt-fallback-language-grid label.is-hidden,.aitmt-language-option.is-hidden{display:none!important}.aitmt-matrix-filters input[type=search],.aitmt-matrix-filters select,.aitmt-matrix-filters .button{height:34px;margin:0}.aitmt-matrix-filters>.button,.aitmt-matrix-filters>input[type=submit]{align-self:flex-end}.aitmt-segmented{display:inline-flex}.aitmt-segmented input{position:absolute;opacity:0}.aitmt-segmented span{background:#fff;border:1px solid #c3c4c7;display:inline-block;min-width:78px;padding:7px 12px;text-align:center}.aitmt-segmented input:checked+span{background:#2271b1;border-color:#2271b1;color:#fff}.aitmt-form-grid,.aitmt-onboarding-steps{display:grid;gap:14px 18px;grid-template-columns:repeat(auto-fit,minmax(240px,1fr))}.aitmt-checkbox-row,.aitmt-notice-actions,.aitmt-support-buttons,.aitmt-finish-onboarding{align-items:center;display:flex;flex-wrap:wrap;gap:8px}';
}

function aitmt_fallback_admin_inline_script()
{
    return <<<'JS'
(function(){if(window.AITMT_ADMIN_READY){return;}window.AITMT_ADMIN_READY=true;function initLanguageSearch(){var searches=Array.prototype.slice.call(document.querySelectorAll('.aitmt-language-search, .aitmt-fallback-language-search'));searches.forEach(function(search){var scope=search.closest?search.closest('td, .aitmt-wide-card, .aitmt-fallback-card, .form-table'):document;var options=Array.prototype.slice.call((scope||document).querySelectorAll('.aitmt-language-option, .aitmt-fallback-language-grid label'));if(!options.length){options=Array.prototype.slice.call(document.querySelectorAll('.aitmt-language-option, .aitmt-fallback-language-grid label'));}search.addEventListener('input',function(){var needle=search.value.trim().toLowerCase();options.forEach(function(option){var text=option.textContent.toLowerCase();option.classList.toggle('is-hidden',!!needle&&text.indexOf(needle)===-1);});});});}function initAdminMode(){var wrap=document.querySelector('.aitmt-admin-page');var radios=Array.prototype.slice.call(document.querySelectorAll('input[name="aitmt_options[admin_mode]"]'));if(!wrap||!radios.length){return;}function applyMode(){var checked=radios.filter(function(radio){return radio.checked;})[0];var mode=checked&&checked.value==='advanced'?'advanced':'basic';wrap.classList.toggle('aitmt-mode-basic',mode==='basic');wrap.classList.toggle('aitmt-mode-advanced',mode==='advanced');}radios.forEach(function(radio){radio.addEventListener('change',applyMode);});applyMode();}function initAdmin(){initLanguageSearch();initAdminMode();}if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',initAdmin);}else{initAdmin();}})();
JS;
}

function aitmt_fallback_frontend_inline_css()
{
    return '.aitmt-fallback-switcher-wrap{box-sizing:border-box;padding:8px 16px;text-align:right;width:100%;z-index:99}.aitmt-fallback-switcher-header{clear:both}.aitmt-fallback-switcher-footer{clear:both;margin-top:10px}.aitmt-fallback-switcher,.aitmt-fallback-switcher-dropdown{font:inherit}.aitmt-fallback-switcher-dropdown{background:#fff;border:1px solid currentColor;border-radius:6px;min-height:36px;padding:4px 28px 4px 10px}.aitmt-fallback-switcher-list{align-items:center;display:inline-flex;flex-wrap:wrap;gap:6px;justify-content:flex-end}.aitmt-fallback-switcher-link{align-items:center;border:1px solid currentColor;border-radius:6px;display:inline-flex;gap:6px;line-height:1.2;min-height:32px;padding:5px 9px;text-decoration:none}.aitmt-fallback-switcher-link.is-current{font-weight:700;opacity:.75}.aitmt-fallback-language-code{font-size:.78em;opacity:.72}.aitmt-elementor-switcher .aitmt-fallback-switcher-wrap{display:inline-block;padding:0}.aitmt-inline-editor-toolbar{align-items:center;background:#1d2327;border-radius:6px;bottom:18px;box-shadow:0 8px 22px rgba(0,0,0,.22);box-sizing:border-box;color:#fff;display:flex;gap:8px;left:18px;max-width:calc(100vw - 36px);padding:8px;position:fixed;z-index:999999}.aitmt-inline-editor-brand{align-items:center;color:#fff;display:flex;gap:6px;font-size:12px;line-height:1.2;max-width:300px;text-decoration:none}.aitmt-inline-editor-brand:hover,.aitmt-inline-editor-brand:focus{color:#fff;text-decoration:underline}.aitmt-inline-editor-brand img{background:#fff;border-radius:4px;height:22px;width:22px}.aitmt-inline-editor-toolbar button{background:#2271b1;border:0;border-radius:4px;color:#fff;cursor:pointer;font:inherit;min-height:34px;padding:6px 10px}.aitmt-inline-editor-toolbar button.is-active{background:#00a32a}.aitmt-inline-editor-status{font-size:12px;max-width:340px}.aitmt-inline-editor-modal{align-items:center;background:rgba(0,0,0,.42);display:none;inset:0;justify-content:center;padding:20px;position:fixed;z-index:1000000}.aitmt-inline-editor-modal.is-open{display:flex}.aitmt-inline-editor-dialog{background:#fff;border-radius:8px;box-shadow:0 18px 50px rgba(0,0,0,.28);color:#1d2327;max-width:760px;padding:20px;width:min(760px,100%)}.aitmt-inline-editor-dialog h2{font-size:18px;line-height:1.3;margin:0 0 12px}.aitmt-inline-editor-textarea{border:1px solid #8c8f94;border-radius:6px;box-sizing:border-box;font:inherit;line-height:1.45;min-height:180px;padding:10px 12px;resize:vertical;width:100%}.aitmt-inline-editor-dialog-actions{display:flex;gap:8px;justify-content:flex-end;margin-top:14px}.aitmt-inline-editor-dialog-actions button{background:#2271b1;border:0;border-radius:4px;color:#fff;cursor:pointer;font:inherit;min-height:34px;padding:7px 13px}.aitmt-inline-editor-dialog-actions button.is-secondary{background:#f6f7f7;border:1px solid #c3c4c7;color:#1d2327}body.aitmt-editor-active .aitmt-editable{cursor:pointer;outline:2px dashed #2271b1;outline-offset:2px}body.aitmt-editor-active .aitmt-editable:hover{background:rgba(34,113,177,.14)}@media(max-width:640px){.aitmt-inline-editor-toolbar{align-items:flex-start;bottom:10px;flex-direction:column;left:10px;right:10px;max-width:none}}';
}

function aitmt_fallback_plugin_folder()
{
    return basename(dirname(AITMT_PLUGIN_FILE));
}

function aitmt_fallback_is_update_safe_folder()
{
    return AITMT_PUBLIC_SLUG === aitmt_fallback_plugin_folder();
}

function aitmt_fallback_register_settings()
{
    register_setting('aitmt_fallback_settings', 'aitmt_options', 'aitmt_fallback_sanitize');
    aitmt_fallback_sync_cron_schedule();
}

function aitmt_fallback_save_settings_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_save_settings');

    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The settings array is sanitized by aitmt_fallback_sanitize() below.
    $raw_input = isset($_POST['aitmt_options']) ? wp_unslash($_POST['aitmt_options']) : array();
    $input = is_array($raw_input) ? $raw_input : array();
    $old_options = aitmt_fallback_options();
    if (!isset($input['admin_mode'])) { $input['admin_mode']=$old_options['admin_mode']; }
    $preset = isset($_POST['aitmt_apply_preset']) ? sanitize_key(wp_unslash((string) $_POST['aitmt_apply_preset'])) : '';
    $presets = aitmt_fallback_safety_presets();
    if (isset($presets[$preset])) {
        // A limits button must not submit unrelated checkboxes or replace stored credentials.
        $options = array_replace((array) get_option('aitmt_options', array()), $presets[$preset]);
    } else {
        $options = array_replace((array) get_option('aitmt_options', array()), aitmt_fallback_sanitize($input));
    }

    update_option('aitmt_options', $options, false);
    aitmt_fallback_sync_cron_schedule();

    if (
        !isset($old_options['url_mode'], $options['url_mode'])
        || $old_options['url_mode'] !== $options['url_mode']
        || !isset($old_options['hide_default_language'], $options['hide_default_language'])
        || $old_options['hide_default_language'] !== $options['hide_default_language']
        || wp_json_encode($old_options['enabled_languages']) !== wp_json_encode($options['enabled_languages'])
        || $old_options['source_language'] !== $options['source_language']
    ) {
        aitmt_fallback_register_rewrites();
        flush_rewrite_rules(false);
        update_option('aitmt_rewrite_version', AITMT_VERSION, false);
    }

    $section = isset($_POST['aitmt_section']) ? sanitize_key(wp_unslash((string) $_POST['aitmt_section'])) : '';
    if (!in_array($section, array('languages','provider','budget','switcher','general'), true)) { $section = 'languages'; }
    wp_safe_redirect(AITMT_Workspace::url('settings', array('settings-updated' => 'true'), 'aitmt-' . $section));
    exit;
}

function aitmt_fallback_apply_safe_defaults_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_apply_safe_defaults');

    $options = aitmt_fallback_options();
    $options = array_merge($options, aitmt_fallback_safe_api_defaults());

    update_option('aitmt_options', $options, false);
    aitmt_fallback_sync_cron_schedule();

    wp_safe_redirect(add_query_arg('aitmt_safe_defaults', '1', admin_url('admin.php?page=' . AITMT_PUBLIC_SLUG . '-settings#aitmt-provider')));
    exit;
}

function aitmt_fallback_ajax_dismiss_provider_pricing_notice()
{
    check_ajax_referer('aitmt_provider_notice', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Permission denied.', 'ait-multilingual-translate')), 403);
    }

    $provider = isset($_POST['provider']) ? sanitize_key(wp_unslash((string) $_POST['provider'])) : '';
    if (!AITMT_Provider_Registry::get($provider)) {
        wp_send_json_error(array('message' => __('Invalid provider.', 'ait-multilingual-translate')), 400);
    }

    update_user_meta(get_current_user_id(), 'aitmt_provider_pricing_notice_' . $provider, '1');
    wp_send_json_success(array('provider' => $provider));
}

function aitmt_fallback_provider_test_options($raw_options, $provider)
{
    $raw_options = is_array($raw_options) ? $raw_options : array();
    $provider = sanitize_key((string) $provider);
    $stored = get_option('aitmt_options', array());
    $stored = is_array($stored) ? $stored : array();
    $schema = aitmt_fallback_provider_fields_schema();
    $test_options = array('provider' => $provider);

    if (!isset($schema[$provider])) {
        return $test_options;
    }

    foreach ($schema[$provider]['fields'] as $field => $config) {
        $type = isset($config['type']) ? sanitize_key((string) $config['type']) : 'text';
        if ('secret' === $type) {
            $test_options[$field] = aitmt_fallback_sanitize_secret($raw_options, $field, $stored);
            continue;
        }

        $value = isset($raw_options[$field]) ? sanitize_text_field((string) $raw_options[$field]) : '';
        if ('select' === $type && !empty($config['choices']) && !array_key_exists($value, $config['choices'])) {
            $value = isset($stored[$field]) ? sanitize_text_field((string) $stored[$field]) : '';
        }
        $test_options[$field] = $value;
    }

    if (isset($raw_options['translation_mode'])) {
        $mode = sanitize_key((string) $raw_options['translation_mode']);
        $test_options['translation_mode'] = array_key_exists($mode, aitmt_fallback_translation_mode_options()) ? $mode : 'neutral';
    }
    if (isset($raw_options['custom_translation_instruction'])) {
        $instruction = sanitize_textarea_field((string) $raw_options['custom_translation_instruction']);
        $test_options['custom_translation_instruction'] = function_exists('mb_substr') ? mb_substr($instruction, 0, 500, 'UTF-8') : substr($instruction, 0, 500);
    }

    return $test_options;
}

function aitmt_fallback_ajax_test_provider_settings()
{
    check_ajax_referer('aitmt_provider_test', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Permission denied.', 'ait-multilingual-translate')), 403);
    }

    $provider = isset($_POST['provider']) ? sanitize_key(wp_unslash((string) $_POST['provider'])) : '';
    $adapter = AITMT_Provider_Registry::get($provider);
    if (!$adapter) {
        wp_send_json_error(array('message' => __('Invalid provider.', 'ait-multilingual-translate')), 400);
    }

    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each allowlisted provider field is sanitized below.
    $raw_options = isset($_POST['aitmt_options']) && is_array($_POST['aitmt_options']) ? wp_unslash($_POST['aitmt_options']) : array();
    $temporary_options = aitmt_fallback_provider_test_options($raw_options, $provider);
    $source_language = isset($raw_options['source_language']) ? AITMT_Locales::normalize((string) $raw_options['source_language']) : '';
    $source_language = $source_language ? $source_language : aitmt_fallback_source_language();
    $target_language = isset($_POST['target_language']) ? AITMT_Locales::normalize(sanitize_text_field(wp_unslash((string) $_POST['target_language']))) : '';
    $sample = 'Hello';
    if ('mymemory' === $provider) {
        $target_language = $target_language ?: 'ru';
        $source_language = 'en' === AITMT_Locales::base($target_language) ? 'ru' : 'en';
        if ('ru' === $source_language) { $sample = 'Привет'; }
    } elseif (!$target_language || $target_language === $source_language) {
        $target_language = 'en' === AITMT_Locales::base($source_language) ? 'de' : 'en';
    }

    global $aitmt_provider_test_options;
    $aitmt_provider_test_options = $temporary_options;
    $tested_model = aitmt_fallback_provider_model($provider);
    $started = microtime(true);
    $result = aitmt_fallback_translate_with_provider(array('aitmt-provider-test' => $sample), $source_language, $target_language, array('connection_test' => true));
    $duration = round(microtime(true) - $started, 3);
    update_option('aitmt_connection_' . $provider, array('signature' => aitmt_admin_connection_signature($provider),
        'ok' => !is_wp_error($result) && !empty($result['aitmt-provider-test']), 'at' => time()), false);
    $aitmt_provider_test_options = null;

    if (is_wp_error($result)) {
        $data = $result->get_error_data();
        $hint = AITMT_Connect::hint($result,is_array($data) ? ($data['status'] ?? 0) : 0,$provider);
        wp_send_json_error(
            array(
                'message' => $hint ?: aitmt_fallback_redact_sensitive_text($result->get_error_message()),
                'provider' => $adapter->get_name(),
                'model' => $tested_model,
                'httpStatus' => is_array($data) && isset($data['status']) ? absint($data['status']) : 0,
                'duration' => $duration,
            ),
            400
        );
    }

    $translation = isset($result['aitmt-provider-test']) ? trim((string) $result['aitmt-provider-test']) : '';
    if ('' === $translation) {
        wp_send_json_error(array('message' => __('The provider returned no translation.', 'ait-multilingual-translate')), 502);
    }

    wp_send_json_success(
        array(
            'message' => __('Connection test succeeded. The settings were tested without being saved.', 'ait-multilingual-translate'),
            'provider' => $adapter->get_name(),
            'model' => $tested_model,
            'translation' => $translation,
            'duration' => $duration,
        )
    );
}

function aitmt_fallback_register_rewrites()
{
    $languages = array_values(array_unique(array_filter(array_map('aitmt_fallback_normalize_language', aitmt_fallback_enabled_languages()))));
    $language_pattern = !empty($languages) ? '(' . implode('|', array_map('preg_quote', $languages)) . ')' : '([a-z]{2,5})';

    add_rewrite_tag('%aitmt_lang%', $language_pattern);
    add_rewrite_tag('%aitmt_path%', '(.+)');
    add_rewrite_rule('^' . $language_pattern . '/?$', 'index.php?aitmt_lang=$matches[1]', 'top');
    add_rewrite_rule('^' . $language_pattern . '/(.+)/?$', 'index.php?aitmt_lang=$matches[1]&aitmt_path=$matches[2]', 'top');
}

function aitmt_fallback_activate()
{
    aitmt_fallback_maybe_create_translation_table();
    AITMT_Runtime_Maintenance::activate();
    aitmt_fallback_register_rewrites();
    flush_rewrite_rules(false);
    update_option('aitmt_rewrite_version', AITMT_VERSION, false);

    if (!get_option('aitmt_onboarding_completed')) {
        update_option('aitmt_onboarding_pending', '1', false);
    }
}

function aitmt_fallback_deactivate()
{
    AITMT_Statistics::stop();
    $worker = get_option('aitmt_worker_state', array());
    $status = is_array($worker) ? (string) ($worker['status'] ?? '') : '';
    if (in_array($status, array('running', 'cooldown', 'provider_cooldown'), true) || 0 === strpos($status, 'waiting_for_')) {
        $worker['status'] = 'paused';
        $worker['last_message'] = __('Queue paused on plugin deactivation. Resume when ready.', 'ait-multilingual-translate');
        unset($worker['retry_at'], $worker['mm_samples'], $worker['mm_outages'], $worker['last_error_code']);
        update_option('aitmt_worker_state', $worker, false);
        delete_transient('aitmt_local_quota_wake');
    }
    wp_clear_scheduled_hook('aitmt_fallback_process_queue_event');
    wp_clear_scheduled_hook('aitmt_fallback_worker_event');
    AITMT_Runtime_Maintenance::deactivate();
    flush_rewrite_rules(false);
}

function aitmt_fallback_maybe_flush_rewrites()
{
    if (get_option('aitmt_rewrite_version') === AITMT_VERSION) {
        return;
    }

    aitmt_fallback_register_rewrites();
    flush_rewrite_rules(false);
    update_option('aitmt_rewrite_version', AITMT_VERSION, false);
}

function aitmt_fallback_query_vars($vars)
{
    $vars[] = 'aitmt_lang';
    $vars[] = 'aitmt_path';

    return $vars;
}

function aitmt_fallback_filter_language_request($query_vars)
{
    $query_vars = is_array($query_vars) ? $query_vars : array();

    if (!empty($GLOBALS['aitmt_request_language']) && !empty($GLOBALS['aitmt_stripped_relative_path'])) {
        $resolved_query_vars = aitmt_fallback_resolve_path_query_vars((string) $GLOBALS['aitmt_stripped_relative_path']);

        if (!empty($resolved_query_vars)) {
            unset($query_vars['pagename'], $query_vars['attachment'], $query_vars['page'], $query_vars['aitmt_lang'], $query_vars['aitmt_path']);
            return array_merge($query_vars, aitmt_fallback_normalize_resolved_query_vars($resolved_query_vars));
        }
    }

    if (empty($query_vars['aitmt_lang'])) {
        return $query_vars;
    }

    $language = aitmt_fallback_normalize_language((string) $query_vars['aitmt_lang']);
    if (!in_array($language, aitmt_fallback_enabled_languages(), true)) {
        unset($query_vars['aitmt_lang'], $query_vars['aitmt_path']);
        return $query_vars;
    }

    $query_vars['aitmt_lang'] = $language;

    if (empty($query_vars['aitmt_path'])) {
        $front_page_id = 'page' === get_option('show_on_front') ? absint(get_option('page_on_front')) : 0;
        if ($front_page_id) {
            $query_vars['page_id'] = $front_page_id;
        }

        unset($query_vars['pagename'], $query_vars['name'], $query_vars['attachment']);
        return $query_vars;
    }

    $path = trim((string) $query_vars['aitmt_path'], '/');

    if ('' === $path) {
        return $query_vars;
    }

    $resolved_query_vars = aitmt_fallback_resolve_path_query_vars($path);
    if (!empty($resolved_query_vars)) {
        unset($query_vars['pagename'], $query_vars['attachment'], $query_vars['page']);
        return array_merge($query_vars, aitmt_fallback_normalize_resolved_query_vars($resolved_query_vars));
    }

    $query_vars['pagename'] = $path;

    return $query_vars;
}

function aitmt_fallback_resolve_path_query_vars($path)
{
    $path = trim(rawurldecode((string) $path), '/');
    $path_segments = aitmt_fallback_strip_language_segment(array_values(array_filter(explode('/', $path))));
    $path = implode('/', $path_segments);

    if ('' === $path) {
        return array();
    }

    $product_query_vars = aitmt_fallback_resolve_product_query_vars($path_segments);
    if (!empty($product_query_vars)) {
        return $product_query_vars;
    }

    $rewrite_query_vars = aitmt_fallback_resolve_rewrite_query_vars($path);
    if (!empty($rewrite_query_vars)) {
        return aitmt_fallback_normalize_resolved_query_vars($rewrite_query_vars);
    }

    $taxonomy_query_vars = aitmt_fallback_resolve_taxonomy_query_vars($path_segments);
    if (!empty($taxonomy_query_vars)) {
        return $taxonomy_query_vars;
    }

    $candidates = array(
        home_url(trailingslashit($path)),
        home_url($path),
    );

    foreach (array_unique($candidates) as $candidate) {
        $post_id = url_to_postid($candidate);
        if ($post_id) {
            return aitmt_fallback_post_query_vars($post_id);
        }
    }

    $public_post_types = get_post_types(array('public' => true), 'names');
    if (!empty($public_post_types)) {
        $post = get_page_by_path($path, OBJECT, $public_post_types);
        if ($post) {
            return aitmt_fallback_post_query_vars($post->ID);
        }
    }

    if (post_type_exists('product')) {
        $segments = array_values(array_filter(explode('/', $path)));
        $slug = end($segments);

        if ($slug) {
            $product = get_page_by_path($slug, OBJECT, 'product');
            if ($product) {
                return aitmt_fallback_post_query_vars($product->ID);
            }
        }
    }

    return array();
}

function aitmt_fallback_resolve_product_query_vars($segments)
{
    $segments = array_values((array) $segments);

    if (count($segments) < 2 || !post_type_exists('product')) {
        return array();
    }

    $first = sanitize_title((string) $segments[0]);
    $slug = sanitize_title((string) end($segments));

    if (!$first || !$slug || in_array($first, aitmt_fallback_taxonomy_url_bases(), true)) {
        return array();
    }

    $product = get_page_by_path($slug, OBJECT, 'product');

    return $product ? aitmt_fallback_post_query_vars($product->ID) : array();
}

function aitmt_fallback_normalize_resolved_query_vars($query_vars)
{
    $query_vars = is_array($query_vars) ? $query_vars : array();

    if (!empty($query_vars['product']) && post_type_exists('product')) {
        $product = get_page_by_path(sanitize_title((string) $query_vars['product']), OBJECT, 'product');

        if ($product) {
            return aitmt_fallback_post_query_vars($product->ID);
        }

        unset($query_vars['taxonomy'], $query_vars['term'], $query_vars['product_cat'], $query_vars['product_tag']);
    }

    if (!empty($query_vars['name']) && !empty($query_vars['post_type']) && 'product' === $query_vars['post_type'] && post_type_exists('product')) {
        $product = get_page_by_path(sanitize_title((string) $query_vars['name']), OBJECT, 'product');

        if ($product) {
            return aitmt_fallback_post_query_vars($product->ID);
        }
    }

    unset($query_vars['aitmt_lang'], $query_vars['aitmt_path']);

    return $query_vars;
}

function aitmt_fallback_taxonomy_url_bases()
{
    $woocommerce_permalinks = function_exists('wc_get_permalink_structure') ? wc_get_permalink_structure() : (array) get_option('woocommerce_permalinks', array());
    $bases = array('product-category', 'product-tag');

    if (!empty($woocommerce_permalinks['category_base'])) {
        $bases[] = trim((string) $woocommerce_permalinks['category_base'], '/');
    }

    if (!empty($woocommerce_permalinks['tag_base'])) {
        $bases[] = trim((string) $woocommerce_permalinks['tag_base'], '/');
    }

    return array_values(array_filter(array_unique(array_map('sanitize_title', $bases))));
}

function aitmt_fallback_resolve_rewrite_query_vars($path)
{
    global $wp_rewrite;

    $path = trim(rawurldecode((string) $path), '/');
    if ('' === $path || !$wp_rewrite || !method_exists($wp_rewrite, 'wp_rewrite_rules')) {
        return array();
    }

    $rewrite_rules = $wp_rewrite->wp_rewrite_rules();
    if (empty($rewrite_rules) || !is_array($rewrite_rules)) {
        return array();
    }

    $decoded_path = rawurldecode($path);
    $candidates = array_unique(array(
        $path,
        trailingslashit($path),
        $decoded_path,
        trailingslashit($decoded_path),
    ));

    foreach ($rewrite_rules as $match => $query) {
        if (false !== strpos((string) $query, 'aitmt_lang')) {
            continue;
        }

        foreach ($candidates as $candidate) {
            if (!preg_match('#^' . $match . '#', $candidate, $matches)) {
                continue;
            }

            $query = preg_replace('!^.+\?!', '', (string) $query);
            $query = preg_replace_callback(
                '!\$matches\[([0-9]+)\]!',
                function ($found) use ($matches) {
                    $index = isset($found[1]) ? absint($found[1]) : 0;
                    return isset($matches[$index]) ? rawurlencode($matches[$index]) : '';
                },
                $query
            );

            $query_vars = array();
            wp_parse_str($query, $query_vars);

            if (empty($query_vars) || !is_array($query_vars)) {
                continue;
            }

            unset($query_vars['aitmt_lang'], $query_vars['aitmt_path']);

            return $query_vars;
        }
    }

    return array();
}

function aitmt_fallback_resolve_taxonomy_query_vars($segments)
{
    $segments = array_values((array) $segments);
    if (count($segments) < 2) {
        return array();
    }

    $first = sanitize_title((string) $segments[0]);
    $last = sanitize_title((string) end($segments));
    if (!$first || !$last) {
        return array();
    }

    $woocommerce_permalinks = function_exists('wc_get_permalink_structure') ? wc_get_permalink_structure() : (array) get_option('woocommerce_permalinks', array());
    $category_bases = array('product-category');
    $tag_bases = array('product-tag');

    if (!empty($woocommerce_permalinks['category_base'])) {
        $category_bases[] = trim((string) $woocommerce_permalinks['category_base'], '/');
    }

    if (!empty($woocommerce_permalinks['tag_base'])) {
        $tag_bases[] = trim((string) $woocommerce_permalinks['tag_base'], '/');
    }

    $category_bases = array_filter(array_unique(array_map('sanitize_title', $category_bases)));
    $tag_bases = array_filter(array_unique(array_map('sanitize_title', $tag_bases)));

    if (taxonomy_exists('product_cat') && in_array($first, $category_bases, true)) {
        $term = get_term_by('slug', $last, 'product_cat');
        if ($term && !is_wp_error($term)) {
            return array(
                'taxonomy' => 'product_cat',
                'term' => $last,
                'product_cat' => $last,
            );
        }
    }

    if (taxonomy_exists('product_tag') && in_array($first, $tag_bases, true)) {
        $term = get_term_by('slug', $last, 'product_tag');
        if ($term && !is_wp_error($term)) {
            return array(
                'taxonomy' => 'product_tag',
                'term' => $last,
                'product_tag' => $last,
            );
        }
    }

    return array();
}

function aitmt_fallback_post_query_vars($post_id)
{
    $post = get_post(absint($post_id));
    if (!$post) {
        return array();
    }

    if ('page' === $post->post_type) {
        return array('page_id' => (int) $post->ID);
    }

    $query_vars = array(
        'post_type' => $post->post_type,
        'name' => $post->post_name,
    );

    $post_type_object = get_post_type_object($post->post_type);
    if ($post_type_object && !empty($post_type_object->query_var)) {
        $query_vars[(string) $post_type_object->query_var] = $post->post_name;
    }

    if ('post' === $post->post_type) {
        $query_vars['p'] = (int) $post->ID;
    }

    if ('product' === $post->post_type) {
        $query_vars['product'] = $post->post_name;
    }

    return $query_vars;
}

function aitmt_fallback_disable_language_canonical_redirect($redirect_url, $requested_url)
{
    $language = aitmt_fallback_language_from_path();

    if (!$language || !in_array($language, aitmt_fallback_enabled_languages(), true)) {
        return $redirect_url;
    }

    $path = (string) wp_parse_url(aitmt_fallback_request_uri(true), PHP_URL_PATH);
    $home_path = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
    $relative = trim(aitmt_fallback_strip_home_path($path, $home_path), '/');
    $segments = aitmt_fallback_strip_language_segment(array_values(array_filter(explode('/', $relative))));

    if (empty($segments)) {
        return $redirect_url;
    }

    return false;
}

function aitmt_fallback_redirect_conflicting_language_url()
{
    if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) {
        return;
    }

    $request_uri = aitmt_fallback_request_uri(true);
    $path = (string) wp_parse_url($request_uri, PHP_URL_PATH);
    $home_path = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
    $relative = trim(aitmt_fallback_strip_home_path($path, $home_path), '/');
    $segments = array_values(array_filter(explode('/', $relative)));
    $prefix_languages = aitmt_fallback_leading_language_segments($segments);
    $path_language = aitmt_fallback_language_from_path();
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public language switching is a read-only GET action.
    $target_language = isset($_GET['lang']) ? aitmt_fallback_normalize_language(sanitize_key(wp_unslash((string) $_GET['lang']))) : '';

    if ($target_language && in_array($target_language, aitmt_fallback_enabled_languages(), true) && $path_language && $path_language !== $target_language) {
        $clean_url = aitmt_fallback_clean_current_url_for_language($target_language, true);
        aitmt_fallback_redirect_if_url_changed($clean_url);
        return;
    }

    if (count($prefix_languages) > 1) {
        $clean_url = aitmt_fallback_clean_current_url_for_language((string) $prefix_languages[0], false);
        aitmt_fallback_redirect_if_url_changed($clean_url);
        return;
    }
}

function aitmt_fallback_redirect_if_url_changed($clean_url)
{
    if (!$clean_url) {
        return;
    }

    $current_url = aitmt_fallback_current_url();
    if ($current_url && untrailingslashit($current_url) === untrailingslashit($clean_url)) {
        return;
    }

    wp_safe_redirect($clean_url, 302);
    exit;
}

function aitmt_fallback_leading_language_segments($segments)
{
    $segments = array_values((array) $segments);
    $all_languages = aitmt_fallback_enabled_languages();
    $languages = array();

    foreach ($segments as $segment) {
        $language = aitmt_fallback_normalize_language((string) $segment);
        if (!$language || !in_array($language, $all_languages, true)) {
            break;
        }

        $languages[] = $language;
    }

    return $languages;
}

function aitmt_fallback_clean_current_url_for_language($language, $force_query_language = false)
{
    $language = aitmt_fallback_normalize_language($language);
    if (!$language || !in_array($language, aitmt_fallback_enabled_languages(), true)) {
        return '';
    }

    $request_uri = aitmt_fallback_request_uri(true);
    $path = (string) wp_parse_url($request_uri, PHP_URL_PATH);
    $query = (string) wp_parse_url($request_uri, PHP_URL_QUERY);
    $query_args = array();

    if ('' !== $query) {
        wp_parse_str($query, $query_args);
    }
    unset($query_args['lang']);

    $home_path = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
    $relative = trim(aitmt_fallback_strip_home_path($path, $home_path), '/');
    $segments = aitmt_fallback_strip_language_segment(array_values(array_filter(explode('/', $relative))));
    $options = aitmt_fallback_options();
    $default_language = aitmt_fallback_default_frontend_language();

    if ('directory' === $options['url_mode'] && !empty($segments) && ($language !== $default_language || '1' !== $options['hide_default_language'])) {
        array_unshift($segments, $language);
        $base_url = home_url(trailingslashit(implode('/', $segments)));
    } else {
        $base_url = home_url(empty($segments) ? '/' : trailingslashit(implode('/', $segments)));
        if ($force_query_language || $language !== $default_language || '1' !== $options['hide_default_language']) {
            $query_args['lang'] = $language;
        }
    }

    return add_query_arg($query_args, $base_url);
}

function aitmt_fallback_current_url()
{
    $scheme = is_ssl() ? 'https://' : 'http://';
    $host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash((string) $_SERVER['HTTP_HOST'])) : '';
    $request_uri = aitmt_fallback_request_uri(true);

    if (!$host || !$request_uri) {
        return '';
    }

    return $scheme . $host . $request_uri;
}

function aitmt_fallback_capture_route_debug()
{
    if (aitmt_fallback_is_woocommerce_private_request() || aitmt_fallback_is_unsafe_page_load_request()) {
        return;
    }
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax()) || !is_user_logged_in() || !current_user_can('manage_options')) {
        return;
    }

    $request_path = (string) wp_parse_url(aitmt_fallback_request_uri(true), PHP_URL_PATH);
    if (aitmt_fallback_is_untranslated_system_path($request_path) || aitmt_fallback_is_static_asset_path($request_path)) {
        return;
    }

    global $wp, $wp_query;

    $query_vars = array();
    $interesting_keys = array(
        'p',
        'page_id',
        'pagename',
        'name',
        'post_type',
        'product',
        'product_cat',
        'product_tag',
        'taxonomy',
        'term',
        'aitmt_lang',
        'aitmt_path',
    );

    foreach ($interesting_keys as $key) {
        if (isset($wp_query->query_vars[$key]) && '' !== (string) $wp_query->query_vars[$key]) {
            $query_vars[$key] = is_scalar($wp_query->query_vars[$key]) ? (string) $wp_query->query_vars[$key] : wp_json_encode($wp_query->query_vars[$key]);
        }
    }

    $private_route = aitmt_fallback_is_woocommerce_private_request();
    $route_debug = array(
        'created_at' => current_time('mysql'),
        'original_request_uri' => $private_route ? '[private route]' : aitmt_fallback_redact_sensitive_text(strtok(aitmt_fallback_request_uri(true), '?')),
        'routed_request_uri' => $private_route ? '[private route]' : aitmt_fallback_redact_sensitive_text(strtok(aitmt_fallback_request_uri(false), '?')),
        'path_language' => aitmt_fallback_language_from_path(),
        'requested_language' => aitmt_fallback_requested_language(),
        'current_language' => aitmt_fallback_current_language(),
        'matched_rule' => isset($wp->matched_rule) ? (string) $wp->matched_rule : '',
        'query_keys' => array_keys($query_vars),
        'queried_object_id' => $private_route ? 0 : get_queried_object_id(),
        'is_404' => is_404() ? 'yes' : 'no',
        'is_product' => function_exists('is_product') && is_product() ? 'yes' : 'no',
        'is_shop' => function_exists('is_shop') && is_shop() ? 'yes' : 'no',
        'is_product_category' => function_exists('is_product_category') && is_product_category() ? 'yes' : 'no',
    );

    update_option('aitmt_last_route_debug', $route_debug, false);
    aitmt_fallback_log_event('route', (string) $route_debug['original_request_uri'], $route_debug);
}

function aitmt_fallback_redirect_language_home()
{
    $language = get_query_var('aitmt_lang');

    if (!$language || get_query_var('aitmt_path') || is_front_page()) {
        return;
    }

    $language = aitmt_fallback_normalize_language((string) $language);
    $default_language = aitmt_fallback_default_frontend_language();

    if (!$language || $language === $default_language || !in_array($language, aitmt_fallback_enabled_languages(), true)) {
        return;
    }

    wp_safe_redirect(add_query_arg('lang', $language, home_url('/')), 302);
    exit;
}

function aitmt_fallback_plugin_links($links)
{
    $url = admin_url('admin.php?page=' . AITMT_PUBLIC_SLUG);
    array_unshift($links, '<a href="' . esc_url($url) . '">' . esc_html__('Settings', 'ait-multilingual-translate') . '</a>');
    $links[] = aitmt_fallback_support_development_button('', __('Donate', 'ait-multilingual-translate'));

    return $links;
}

function aitmt_fallback_admin_redirect_url_from_post($default_page = 'ait-multilingual-translate')
{
    $allowed_pages = array(
        'ait-multilingual-translate',
        'ait-multilingual-translate-translations',
        'ait-multilingual-translate-scanner',
        'ait-multilingual-translate-debugger',
        'ait-multilingual-translate-onboarding',
        'ait-multilingual-translate-report-bug',
        'ait-multilingual-translate-feedback',
        'ait-multilingual-translate-support',
    );
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- Redirect metadata is only consumed after the calling admin-post handler verifies its nonce.
    $page = isset($_POST['redirect_page']) ? sanitize_key(wp_unslash((string) $_POST['redirect_page'])) : $default_page;

    if (!in_array($page, $allowed_pages, true)) {
        $page = $default_page;
    }

    $args = array('page' => $page);

    if ('ait-multilingual-translate-translations' === $page) {
        $per_page = isset($_POST['per_page']) ? absint($_POST['per_page']) : 25;
        $args['per_page'] = in_array($per_page, array(25, 50, 100), true) ? $per_page : 25;
        $args['paged'] = isset($_POST['paged']) ? max(1, absint($_POST['paged'])) : 1;
        $matrix_search = isset($_POST['matrix_search']) ? sanitize_text_field(wp_unslash((string) $_POST['matrix_search'])) : '';
        $matrix_status = isset($_POST['matrix_status']) ? sanitize_key(wp_unslash((string) $_POST['matrix_status'])) : 'all';

        $language = isset($_POST['matrix_language']) ? sanitize_text_field(wp_unslash((string) $_POST['matrix_language'])) : '';
        if (in_array($language, aitmt_fallback_queue_targets(), true)) { $args['matrix_language'] = $language; }
        if ('' !== $matrix_search) {
            $args['matrix_search'] = $matrix_search;
        }

        if (in_array($matrix_status, array('translated', 'untranslated', 'published', 'draft', 'visible', 'attention'), true)) {
            $args['matrix_status'] = $matrix_status;
        }
    }
    // phpcs:enable WordPress.Security.NonceVerification.Missing

    return add_query_arg($args, admin_url('admin.php'));
}

function aitmt_fallback_maybe_redirect_onboarding()
{
    if (!current_user_can('manage_options') || !is_admin() || wp_doing_ajax()) {
        return;
    }

    if ('GET' !== ($_SERVER['REQUEST_METHOD']??'') || !in_array($GLOBALS['pagenow']??'',array('plugins.php','index.php'),true)
        || !empty($_GET['action']) || !empty($_GET['page'])) { return; }
    if ('1' !== get_option('aitmt_onboarding_pending', '0')) {
        return;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Onboarding redirect checks a read-only admin page slug.
    $page = isset($_GET['page']) ? sanitize_key(wp_unslash((string) $_GET['page'])) : '';
    if ('ait-multilingual-translate-onboarding' === $page) {
        return;
    }

    delete_option('aitmt_onboarding_pending');
    wp_safe_redirect(admin_url('admin.php?page=ait-multilingual-translate-onboarding'));
    exit;
}

function aitmt_fallback_admin_mode()
{
    $options = aitmt_fallback_options();

    return 'advanced' === (string) $options['admin_mode'] ? 'advanced' : 'basic';
}

function aitmt_fallback_support_development_url()
{
    $options = aitmt_fallback_options();
    $url = !empty($options['donation_paypal_url']) ? $options['donation_paypal_url'] : 'https://paypal.me/wpaitranslate';

    return esc_url_raw($url);
}

function aitmt_fallback_support_development_button($class = 'button', $label = '')
{
    return sprintf(
        '<a class="%1$s" href="%2$s" target="_blank" rel="noopener noreferrer">%3$s</a>',
        esc_attr($class),
        esc_url(aitmt_fallback_support_development_url()),
        esc_html('' === $label ? __('Support Development', 'ait-multilingual-translate') : $label)
    );
}

function aitmt_fallback_allowed_switcher_html()
{
    $allowed = wp_kses_allowed_html('post');
    $attrs = array(
        'aria-current' => true,
        'aria-hidden' => true,
        'aria-label' => true,
        'class' => true,
        'data-aitmt-language-switcher' => true,
        'data-aitmt-no-translate' => true,
        'decoding' => true,
        'href' => true,
        'hreflang' => true,
        'id' => true,
        'lang' => true,
        'loading' => true,
        'rel' => true,
        'role' => true,
        'src' => true,
        'target' => true,
        'translate' => true,
    );

    foreach (array('a', 'div', 'details', 'img', 'nav', 'span', 'summary') as $tag) {
        $allowed[$tag] = isset($allowed[$tag]) ? array_merge($allowed[$tag], $attrs) : $attrs;
    }

    return $allowed;
}

function aitmt_fallback_kses_switcher($html)
{
    return wp_kses((string) $html, aitmt_fallback_allowed_switcher_html());
}

function aitmt_fallback_support_development_block($compact = false)
{
    ?>
    <div class="aitmt-support-development-block <?php echo esc_attr($compact ? 'is-compact' : ''); ?>">
        <h3><?php esc_html_e('Support plugin development', 'ait-multilingual-translate'); ?></h3>
        <p><?php esc_html_e('Help us improve AIT Multilingual Translate, develop new features and maintain compatibility with WordPress.', 'ait-multilingual-translate'); ?></p>
        <p><?php esc_html_e('Your voluntary support helps us continue improving translation reliability, performance and usability.', 'ait-multilingual-translate'); ?></p>
        <p class="aitmt-support-buttons">
            <?php
            echo wp_kses_post(aitmt_fallback_support_development_button('button button-secondary', __('Support us via PayPal', 'ait-multilingual-translate')));
            ?>
            <a href="https://wp-ai.itdesign.biz/support-development/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('About supporting development', 'ait-multilingual-translate'); ?></a>
        </p>
        <p><?php esc_html_e('Thank you for supporting independent plugin development.', 'ait-multilingual-translate'); ?></p>
    </div>
    <?php
}

function aitmt_fallback_public_beta_notice()
{
    ?>
    <div class="notice notice-info inline aitmt-public-beta-notice">
        <p><?php esc_html_e('AIT Multilingual Translate is currently in Public Beta. Please make a backup before bulk translating production websites.', 'ait-multilingual-translate'); ?></p>
        <p class="aitmt-notice-actions">
            <a class="button button-primary" href="<?php echo esc_url(admin_url('admin.php?page=ait-multilingual-translate-report-bug')); ?>"><?php esc_html_e('Report Bug', 'ait-multilingual-translate'); ?></a>
            <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=ait-multilingual-translate-feedback')); ?>"><?php esc_html_e('Send Feedback', 'ait-multilingual-translate'); ?></a>
        </p>
    </div>
    <?php
}

function aitmt_fallback_redact_sensitive_text($text)
{
    $text = (string) $text;
    $text = preg_replace('~\b(?:Api-Key|DeepL-Auth-Key|Bearer)\s+[^\s,"\x27}]+~i', '[redacted]', $text);
    // Strip query values, including encoded query strings embedded in JSON or messages.
    $text = preg_replace('#\bauthorization["\x27\s:=]+(?:bearer|basic)\s+[^\s,"\x27}]+#i', '[redacted]', $text);
    $text = preg_replace('~(?:\?|%3f)[^\s"<>]*~i', '?[redacted]', $text);
    $text = preg_replace('~\b(?:[\w-]*(?:nonce|token|secret|password|api_key)|key|order_key|signature|authorization|security)["\x27\s:=]+[^\s&,"\x27}]+~i', '[redacted]', $text);
    $text = preg_replace('~\bwc_order_[a-z0-9]+~i', '[redacted]', $text);
    $patterns = array(
        '/authorization\s*:\s*bearer\s+[^,\s"\']+/i',
        '/sk-[A-Za-z0-9_\-]{8,}/i',
        '/xai-[A-Za-z0-9_\-]{8,}/i',
        '/AIzaSy[A-Za-z0-9_\-]{8,}/i',
        '/sk-ant-[A-Za-z0-9_\-]{8,}/i',
        '/(api[_\- ]?key|token|secret|password|passwd|cookie|authorization)(["\':=\s]+)([^,\s"\']+)/i',
        '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
        '/\+?\d[\d\s().\-]{7,}\d/',
        '/\b(billing|shipping|address|customer|first_name|last_name|phone|email)\b[^,\n\r]*/i',
    );

    return preg_replace($patterns, '[redacted]', $text);
}

function aitmt_fallback_technical_report($include_log = false)
{
    $options = aitmt_fallback_options();
    $wc_version = defined('WC_VERSION') ? WC_VERSION : 'not active';
    $route = get_option('aitmt_last_route_debug', array());
    $route = is_array($route) ? $route : array();

    $route = array_intersect_key($route, array_flip(array('is_404','is_product','is_shop','is_product_category')));
    $route = array_map('boolval', $route);
    $observed = (array) get_option('aitmt_update_observation', array());
    $report = array(
        'update_check' => array(
            'standard_path' => AITMT_Update_Check::file() === 'ait-multilingual-translate/ait-multilingual-translate.php',
            'http' => isset($observed['http']) ? absint($observed['http']) : null,
            'active' => isset($observed['active']) ? (bool) $observed['active'] : null,
            'matched' => isset($observed['matched']) ? (bool) $observed['matched'] : null,
        ),
        'plugin_version' => AITMT_VERSION,
        'plugin_edition' => aitmt_fallback_edition_label(),
        'wp_version' => get_bloginfo('version'),
        'php_version' => PHP_VERSION,
        'woocommerce_version' => $wc_version,
        'active_plugin_count' => count((array) get_option('active_plugins', array())),
        'enabled_languages' => aitmt_fallback_enabled_languages(),
        'source_language' => aitmt_fallback_source_language(),
        'current_language' => aitmt_fallback_current_language(),
        'selected_provider' => aitmt_fallback_provider_label($options['provider']),
        'queue_status' => array(
            'queued_strings' => aitmt_fallback_queued_count(),
            'saved_translations' => aitmt_fallback_translation_count(),
            'batch_size' => (int) $options['max_segments_per_request'],
            'background_queue' => '1' === $options['cron_enabled'] ? 'enabled' : 'disabled',
        ),
        'route_status' => array_intersect_key($route, array_flip(array('created_at', 'path_language', 'requested_language', 'current_language', 'is_404', 'is_product', 'is_shop', 'is_product_category'))),
    );

    if ($include_log) {
        $events = get_option('aitmt_debug_events', array());
        $report['event_counts'] = array();
        foreach ((array) $events as $event) {
            $type = $event['type'] ?? '';
            $key = in_array($type, array('error','route','settings','locale','cron','queue','provider','api','cache','scan'), true) ? $type : 'other';
            $report['event_counts'][$key] = ($report['event_counts'][$key] ?? 0) + 1;
        }
    }
    array_walk_recursive($report, static function (&$value) {
        if (is_string($value)) {
            $value = aitmt_fallback_redact_sensitive_text($value);
        }
    });
    return wp_json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}

function aitmt_fallback_mail_public_beta_message($subject, $fields, $include_log, $snapshot = null)
{
    $body = '';
    foreach ($fields as $label => $value) {
        $value = (string) $value;
        if ('Email' !== (string) $label) {
            $value = aitmt_fallback_redact_sensitive_text($value);
        }
        $body .= $label . ":\n" . $value . "\n\n";
    }

    $body .= "Technical report:\n" . ($snapshot ?? aitmt_fallback_technical_report($include_log)) . "\n";

    return wp_mail('info@itdesign.biz', $subject, $body, array('Content-Type: text/plain; charset=UTF-8'));
}

function aitmt_fallback_submit_bug_report_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_submit_bug_report');

    if (empty($_POST['aitmt_consent'])) {
        wp_safe_redirect(add_query_arg('aitmt_sent', 'consent', admin_url('admin.php?page=ait-multilingual-translate-report-bug')));
        exit;
    }

    $fields = array(
        'Name' => isset($_POST['name']) ? sanitize_text_field(wp_unslash((string) $_POST['name'])) : '',
        'Email' => isset($_POST['email']) ? sanitize_email(wp_unslash((string) $_POST['email'])) : '',
        'Website' => isset($_POST['website']) ? esc_url_raw(wp_unslash((string) $_POST['website'])) : '',
        'Problem type' => isset($_POST['problem_type']) ? sanitize_text_field(wp_unslash((string) $_POST['problem_type'])) : '',
        'Short description' => isset($_POST['short_description']) ? sanitize_textarea_field(wp_unslash((string) $_POST['short_description'])) : '',
        'Steps to reproduce' => isset($_POST['steps']) ? sanitize_textarea_field(wp_unslash((string) $_POST['steps'])) : '',
    );
    $include_log = !empty($_POST['attach_log']);
    $payload = isset($_POST['diagnostics']) && is_string($_POST['diagnostics']) ? str_replace("\r\n", "\n", wp_unslash($_POST['diagnostics'])) : '';
    $signature = isset($_POST['diagnostics_signature']) ? sanitize_text_field(wp_unslash($_POST['diagnostics_signature'])) : '';
    if (!hash_equals(wp_hash(get_current_user_id() . '|' . $payload, 'nonce'), $signature)) {
        wp_die(esc_html__('This form has expired. Reload the page before saving.', 'ait-multilingual-translate'));
    }
    $preview = json_decode($payload, true);
    if (!$include_log) {
        unset($preview['event_counts']);
    }
    $sent = aitmt_fallback_mail_public_beta_message('[AIT Multilingual Translate Public Beta] Bug report', $fields, $include_log, wp_json_encode($preview, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    wp_safe_redirect(add_query_arg('aitmt_sent', $sent ? '1' : '0', admin_url('admin.php?page=ait-multilingual-translate-report-bug')));
    exit;
}

function aitmt_fallback_submit_feedback_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_submit_feedback');

    if (empty($_POST['aitmt_consent'])) {
        wp_safe_redirect(add_query_arg('aitmt_sent', 'consent', admin_url('admin.php?page=ait-multilingual-translate-feedback')));
        exit;
    }

    $fields = array(
        'Name' => isset($_POST['name']) ? sanitize_text_field(wp_unslash((string) $_POST['name'])) : '',
        'Email' => isset($_POST['email']) ? sanitize_email(wp_unslash((string) $_POST['email'])) : '',
        'Type' => isset($_POST['feedback_type']) ? sanitize_text_field(wp_unslash((string) $_POST['feedback_type'])) : '',
        'Message' => isset($_POST['message']) ? sanitize_textarea_field(wp_unslash((string) $_POST['message'])) : '',
    );
    $sent = aitmt_fallback_mail_public_beta_message('[AIT Multilingual Translate Public Beta] Feedback', $fields, false);

    wp_safe_redirect(add_query_arg('aitmt_sent', $sent ? '1' : '0', admin_url('admin.php?page=ait-multilingual-translate-feedback')));
    exit;
}

function aitmt_fallback_onboarding_save_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_onboarding_save');

    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The settings array is sanitized by aitmt_fallback_sanitize() below.
    $raw_input = isset($_POST['aitmt_options']) ? wp_unslash($_POST['aitmt_options']) : array();
    $input = is_array($raw_input) ? $raw_input : array();
    $old_options = aitmt_fallback_options();
    $clean = aitmt_fallback_sanitize(wp_parse_args($input, $old_options));
    // Only fields in the setup form are editable here. Preserve the other settings verbatim.
    $keys = array('interface_language','source_language','default_frontend_language','enabled_languages',
        'provider','scanner_sources','max_segments_per_request','quota_daily_chars','quota_monthly_chars',
        'quota_requests_per_minute','quota_requests_per_day','draft_mode','cron_enabled','frontend_editor');
    foreach (aitmt_fallback_provider_fields_schema() as $schema) {
        foreach (array_keys($schema['fields']) as $field) { $keys[] = $field; }
    }
    $options = (array)get_option('aitmt_options',array());
    foreach ($keys as $key) {
        if (array_key_exists($key,$clean) && (array_key_exists($key,$input) || !empty($input['clear_'.$key]))) {
            $options[$key] = $clean[$key];
        }
    }
    update_option('aitmt_options', $options, false);
    aitmt_fallback_sync_cron_schedule();
    aitmt_fallback_register_rewrites();
    flush_rewrite_rules(false);
    update_option('aitmt_rewrite_version', AITMT_VERSION, false);

    wp_safe_redirect(add_query_arg('aitmt_saved', '1', admin_url('admin.php?page=ait-multilingual-translate-onboarding')));
    exit;
}

function aitmt_fallback_onboarding_finish_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_onboarding_finish');
    update_option('aitmt_onboarding_completed', current_time('mysql'), false);
    delete_option('aitmt_onboarding_pending');

    wp_safe_redirect(admin_url('admin.php?page=' . AITMT_PUBLIC_SLUG));
    exit;
}

function aitmt_fallback_sanitize_secret($input, $field, $stored_options)
{
    $field = sanitize_key((string) $field);

    if (!empty($input['clear_' . $field])) {
        return '';
    }

    if (!array_key_exists($field, $input)) {
        return isset($stored_options[$field]) ? (string) $stored_options[$field] : '';
    }

    $value = sanitize_text_field((string) $input[$field]);

    return '' === trim($value) && isset($stored_options[$field])
        ? (string) $stored_options[$field]
        : $value;
}

function aitmt_fallback_sanitize($input)
{
    $input = is_array($input) ? $input : array();
    $stored_options = get_option('aitmt_options', array());
    $stored_options = is_array($stored_options) ? $stored_options : array();
    $languages = array();

    if (!empty($input['enabled_languages'])) {
        $raw_languages = is_array($input['enabled_languages'])
            ? $input['enabled_languages']
            : explode(',', (string) $input['enabled_languages']);

        foreach ($raw_languages as $language) {
            $language = AITMT_Locales::normalize((string) $language);

            if ($language) {
                $languages[] = $language;
            }
        }
    }

    $source_language = empty($input['source_language']) ? '' : AITMT_Locales::normalize((string) $input['source_language']);
    $source_language = 'auto' === strtolower((string) ($input['source_language'] ?? '')) ? '' : $source_language;
    $default_frontend_language = empty($input['default_frontend_language']) ? '' : AITMT_Locales::normalize((string) $input['default_frontend_language']);
    $url_mode = isset($input['url_mode']) && 'query' === $input['url_mode'] ? 'query' : 'directory';
    $admin_mode = isset($input['admin_mode']) && 'advanced' === sanitize_key((string) $input['admin_mode']) ? 'advanced' : 'basic';
    $interface_language = AITMT_Interface_Language::sanitize($input['interface_language'] ?? 'auto');
    $allowed_providers = AITMT_Provider_Registry::ids();
    $provider = isset($input['provider']) ? sanitize_key((string) $input['provider']) : 'openai';
    $provider = in_array($provider, $allowed_providers, true) ? $provider : 'openai';
    $selector_style = isset($input['selector_style']) && 'list' === $input['selector_style'] ? 'list' : 'dropdown';
    $max_segments = isset($input['max_segments_per_request']) ? absint($input['max_segments_per_request']) : 5;
    $max_segments = min(100, max(1, $max_segments));
    $queue_lock_ttl = isset($input['queue_lock_ttl']) ? absint($input['queue_lock_ttl']) : 600;
    $queue_lock_ttl = min(DAY_IN_SECONDS, max(60, $queue_lock_ttl));
    $processing_ttl = isset($input['processing_ttl']) ? absint($input['processing_ttl']) : 900;
    $processing_ttl = min(DAY_IN_SECONDS, max(120, $processing_ttl));
    $retry_limit = isset($input['retry_limit']) ? absint($input['retry_limit']) : 3;
    $retry_limit = min(10, max(1, $retry_limit));
    $cron_interval = isset($input['cron_interval']) ? absint($input['cron_interval']) : 300;
    $cron_interval = in_array($cron_interval, array(60, 120, 300, 600, 900, 1800, 3600), true) ? $cron_interval : 300;
    $cron_max_batches = isset($input['cron_max_batches']) ? absint($input['cron_max_batches']) : 2;
    $cron_max_batches = min(10, max(1, $cron_max_batches));
    $cron_max_runtime = isset($input['cron_max_runtime']) ? absint($input['cron_max_runtime']) : 20;
    $cron_max_runtime = min(120, max(5, $cron_max_runtime));
    $daily_limit = isset($input['quota_daily_chars']) ? absint($input['quota_daily_chars']) : 5000;
    $monthly_limit = isset($input['quota_monthly_chars']) ? absint($input['quota_monthly_chars']) : 50000;
    $requests_per_minute = max(0, min(1000, absint($input['quota_requests_per_minute'] ?? 5)));
    $tokens_per_minute = max(0, min(10000000, absint($input['quota_tokens_per_minute'] ?? 10000)));
    $requests_per_day = max(0, min(1000000, absint($input['quota_requests_per_day'] ?? 100)));
    $max_chars_per_request = isset($input['max_chars_per_request']) ? absint($input['max_chars_per_request']) : 2000;
    $estimated_cost_limit = isset($input['estimated_cost_limit']) ? (float) str_replace(',', '.', sanitize_text_field((string) $input['estimated_cost_limit'])) : 0.02;
    $estimated_cost_limit = max(0, $estimated_cost_limit);
    $translation_temperature = isset($input['translation_temperature']) ? (float) str_replace(',', '.', sanitize_text_field((string) $input['translation_temperature'])) : 0.1;
    $translation_temperature = max(0, min(1, $translation_temperature));
    $quality_mode = isset($input['quality_mode']) ? sanitize_key((string) $input['quality_mode']) : 'cheap';
    $quality_mode = array_key_exists($quality_mode, aitmt_fallback_quality_mode_options()) ? $quality_mode : 'cheap';
    $deepl_plan = isset($input['deepl_plan']) && 'pro' === $input['deepl_plan'] ? 'pro' : 'free';
    $translation_mode = isset($input['translation_mode']) ? sanitize_key((string) $input['translation_mode']) : 'neutral';
    $translation_mode = array_key_exists($translation_mode, aitmt_fallback_translation_mode_options()) ? $translation_mode : 'neutral';
    $custom_instruction = empty($input['custom_translation_instruction']) ? '' : sanitize_textarea_field((string) $input['custom_translation_instruction']);
    $custom_instruction = function_exists('mb_substr') ? mb_substr($custom_instruction, 0, 500, 'UTF-8') : substr($custom_instruction, 0, 500);
    $runtime_ttl_days = isset($input['runtime_cache_ttl_days']) ? absint($input['runtime_cache_ttl_days']) : 30;
    $runtime_ttl_days = min(365, max(1, $runtime_ttl_days));
    $runtime_max_rows = isset($input['runtime_max_rows_per_language']) ? absint($input['runtime_max_rows_per_language']) : 5000;
    $runtime_max_rows = min(100000, max(100, $runtime_max_rows));
    $runtime_min_length = isset($input['runtime_min_text_length']) ? absint($input['runtime_min_text_length']) : 3;
    $runtime_min_length = min(100, max(2, $runtime_min_length));
    $runtime_max_length = isset($input['runtime_max_text_length']) ? absint($input['runtime_max_text_length']) : 800;
    $runtime_max_length = min(5000, max(100, $runtime_max_length));
    $runtime_excluded_paths = empty($input['runtime_excluded_paths']) ? '' : sanitize_textarea_field((string) $input['runtime_excluded_paths']);
    $runtime_excluded_paths = function_exists('mb_substr') ? mb_substr($runtime_excluded_paths, 0, 4000, 'UTF-8') : substr($runtime_excluded_paths, 0, 4000);
    $runtime_excluded_selectors = empty($input['runtime_excluded_selectors']) ? '' : sanitize_textarea_field((string) $input['runtime_excluded_selectors']);
    $runtime_excluded_selectors = function_exists('mb_substr') ? mb_substr($runtime_excluded_selectors, 0, 2000, 'UTF-8') : substr($runtime_excluded_selectors, 0, 2000);
    $selector_validation = AITMT_Protected_Content::validate_selectors($runtime_excluded_selectors);
    $runtime_excluded_selectors = implode(', ', $selector_validation['valid']);
    update_option('aitmt_invalid_runtime_selectors', $selector_validation['invalid'], false);
    $runtime_excluded_source_types = empty($input['runtime_excluded_source_types']) ? '' : sanitize_textarea_field((string) $input['runtime_excluded_source_types']);
    $runtime_excluded_source_types = function_exists('mb_substr') ? mb_substr($runtime_excluded_source_types, 0, 1000, 'UTF-8') : substr($runtime_excluded_source_types, 0, 1000);

    return array(
        'source_language' => $source_language,
        'default_frontend_language' => $default_frontend_language,
        'enabled_languages' => array_values(array_unique($languages)),
        'admin_mode' => $admin_mode,
        'interface_language' => $interface_language,
        'provider' => $provider,
        'openai_api_key' => aitmt_fallback_sanitize_secret($input, 'openai_api_key', $stored_options),
        'openai_model' => empty($input['openai_model']) ? 'gpt-4o-mini' : sanitize_text_field((string) $input['openai_model']),
        'mymemory_email' => isset($input['mymemory_email']) && is_string($input['mymemory_email']) ? trim(sanitize_text_field($input['mymemory_email'])) : ($stored_options['mymemory_email'] ?? ''),
        'gemini_api_key' => aitmt_fallback_sanitize_secret($input, 'gemini_api_key', $stored_options),
        'gemini_model' => empty($input['gemini_model']) ? 'gemini-2.5-flash' : sanitize_text_field((string) $input['gemini_model']),
        'grok_api_key' => aitmt_fallback_sanitize_secret($input, 'grok_api_key', $stored_options),
        'grok_model' => empty($input['grok_model']) ? 'grok-3-mini' : sanitize_text_field((string) $input['grok_model']),
        'google_translate_api_key' => aitmt_fallback_sanitize_secret($input, 'google_translate_api_key', $stored_options),
        'deepl_api_key' => aitmt_fallback_sanitize_secret($input, 'deepl_api_key', $stored_options),
        'deepl_plan' => $deepl_plan,
        'claude_api_key' => aitmt_fallback_sanitize_secret($input, 'claude_api_key', $stored_options),
        'claude_model' => empty($input['claude_model']) ? 'claude-haiku-4-5-20251001' : sanitize_text_field((string) $input['claude_model']),
        'yandex_translate_api_key' => aitmt_fallback_sanitize_secret($input, 'yandex_translate_api_key', $stored_options),
        'yandex_translate_folder_id' => empty($input['yandex_translate_folder_id']) ? '' : sanitize_text_field((string) $input['yandex_translate_folder_id']),
        'yandexgpt_api_key' => aitmt_fallback_sanitize_secret($input, 'yandexgpt_api_key', $stored_options),
        'yandexgpt_folder_id' => empty($input['yandexgpt_folder_id']) ? '' : sanitize_text_field((string) $input['yandexgpt_folder_id']),
        'yandexgpt_model' => empty($input['yandexgpt_model']) ? 'yandexgpt-lite/latest' : sanitize_text_field((string) $input['yandexgpt_model']),
        'mistral_api_key' => aitmt_fallback_sanitize_secret($input, 'mistral_api_key', $stored_options),
        'mistral_model' => empty($input['mistral_model']) ? 'mistral-small-latest' : sanitize_text_field((string) $input['mistral_model']),
        'deepseek_api_key' => aitmt_fallback_sanitize_secret($input, 'deepseek_api_key', $stored_options),
        'deepseek_model' => empty($input['deepseek_model']) ? 'deepseek-v4-flash' : sanitize_text_field((string) $input['deepseek_model']),
        'qwen_api_key' => aitmt_fallback_sanitize_secret($input, 'qwen_api_key', $stored_options),
        'qwen_model' => empty($input['qwen_model']) ? 'qwen3.7-plus' : sanitize_text_field((string) $input['qwen_model']),
        'qwen_region' => isset($input['qwen_region']) && in_array(sanitize_key((string) $input['qwen_region']), array('us', 'singapore', 'china'), true) ? sanitize_key((string) $input['qwen_region']) : 'us',
        'baidu_api_key' => aitmt_fallback_sanitize_secret($input, 'baidu_api_key', $stored_options),
        'baidu_model' => empty($input['baidu_model']) ? 'ernie-5.0' : sanitize_text_field((string) $input['baidu_model']),
        'quota_daily_chars' => $daily_limit,
        'quota_monthly_chars' => $monthly_limit,
        'quota_requests_per_minute' => $requests_per_minute,
        'quota_tokens_per_minute' => $tokens_per_minute,
        'quota_requests_per_day' => $requests_per_day,
        'max_chars_per_request' => $max_chars_per_request,
        'estimated_cost_limit' => $estimated_cost_limit,
        'translation_temperature' => $translation_temperature,
        'quality_mode' => $quality_mode,
        'translation_mode' => $translation_mode,
        'custom_translation_instruction' => $custom_instruction,
        'url_mode' => $url_mode,
        'hide_default_language' => empty($input['hide_default_language']) ? '0' : '1',
        'auto_translate' => empty($input['auto_translate']) ? '0' : '1',
        'translate_on_page_load' => empty($input['translate_on_page_load']) ? '0' : '1',
        'queue_missing' => empty($input['queue_missing']) ? '0' : '1',
        'runtime_page_translation' => empty($input['runtime_page_translation']) ? '0' : '1',
        'runtime_db_storage' => empty($input['runtime_db_storage']) ? '0' : '1',
        'runtime_auto_cleanup' => empty($input['runtime_auto_cleanup']) ? '0' : '1',
        'runtime_cache_ttl_days' => $runtime_ttl_days,
        'runtime_max_rows_per_language' => $runtime_max_rows,
        'runtime_min_text_length' => $runtime_min_length,
        'runtime_max_text_length' => $runtime_max_length,
        'runtime_excluded_paths' => $runtime_excluded_paths,
        'runtime_excluded_selectors' => $runtime_excluded_selectors,
        'runtime_excluded_source_types' => $runtime_excluded_source_types,
        'runtime_translate_woocommerce_private' => empty($input['runtime_translate_woocommerce_private']) ? '0' : '1',
        'scanner_sources' => AITMT_Scanner::sanitize(isset($input['scanner_sources']) && is_array($input['scanner_sources']) ? $input['scanner_sources'] : (isset($stored_options['scanner_sources']) && is_array($stored_options['scanner_sources']) ? $stored_options['scanner_sources'] : array())),
        'scanner_exclusions' => AITMT_Scanner::sanitize_exclusions($input['scanner_exclusions'] ?? $stored_options['scanner_exclusions'] ?? array()),
        'scanner_object_exclusions' => AITMT_Scanner::sanitize_exclusions($input['scanner_object_exclusions'] ?? $stored_options['scanner_object_exclusions'] ?? array(), true),
        'scan_on_save' => empty($input['scan_on_save']) ? '0' : '1',
        'cron_enabled' => empty($input['cron_enabled']) ? '0' : '1',
        'cron_interval' => $cron_interval,
        'cron_max_batches' => $cron_max_batches,
        'cron_max_runtime' => $cron_max_runtime,
        'draft_mode' => empty($input['draft_mode']) ? '0' : '1',
        'translate_attributes' => empty($input['translate_attributes']) ? '0' : '1',
        'max_segments_per_request' => $max_segments,
        'selector_style' => $selector_style,
        'selector_show_flags' => empty($input['selector_show_flags']) ? '0' : '1',
        'selector_show_names' => empty($input['selector_show_names']) ? '0' : '1',
        'selector_show_codes' => empty($input['selector_show_codes']) ? '0' : '1',
        'selector_custom_css' => empty($input['selector_custom_css']) ? '' : substr(wp_strip_all_tags((string) $input['selector_custom_css']), 0, 5000),
        'selector_header' => empty($input['selector_header']) ? '0' : '1',
        'selector_footer' => empty($input['selector_footer']) ? '0' : '1',
        'frontend_editor' => empty($input['frontend_editor']) ? '0' : '1',
        'donation_coffee_url' => esc_url_raw((string) ($input['donation_coffee_url'] ?? $stored_options['donation_coffee_url'] ?? ''), array('http', 'https')),
        'donation_paypal_url' => esc_url_raw((string) ($input['donation_paypal_url'] ?? $stored_options['donation_paypal_url'] ?? 'https://paypal.me/wpaitranslate'), array('http', 'https')),
        'queue_lock_ttl' => $queue_lock_ttl,
        'processing_ttl' => $processing_ttl,
        'retry_limit' => $retry_limit,
    );
}

function aitmt_fallback_languages()
{
    $languages = array(
        'af' => 'Afrikaans',
        'sq' => 'Albanian',
        'am' => 'Amharic',
        'ar' => 'Arabic',
        'hy' => 'Armenian',
        'az' => 'Azerbaijani',
        'eu' => 'Basque',
        'be' => 'Belarusian',
        'bn' => 'Bengali',
        'bs' => 'Bosnian',
        'bg' => 'Bulgarian',
        'ca' => 'Catalan',
        'ceb' => 'Cebuano',
        'zh' => 'Chinese',
        'co' => 'Corsican',
        'hr' => 'Croatian',
        'cs' => 'Czech',
        'da' => 'Danish',
        'nl' => 'Dutch',
        'en' => 'English',
        'eo' => 'Esperanto',
        'et' => 'Estonian',
        'fi' => 'Finnish',
        'fr' => 'French',
        'fy' => 'Frisian',
        'gl' => 'Galician',
        'ka' => 'Georgian',
        'de' => 'German',
        'el' => 'Greek',
        'gu' => 'Gujarati',
        'ht' => 'Haitian Creole',
        'ha' => 'Hausa',
        'haw' => 'Hawaiian',
        'he' => 'Hebrew',
        'hi' => 'Hindi',
        'hmn' => 'Hmong',
        'hu' => 'Hungarian',
        'is' => 'Icelandic',
        'ig' => 'Igbo',
        'id' => 'Indonesian',
        'ga' => 'Irish',
        'it' => 'Italian',
        'ja' => 'Japanese',
        'jv' => 'Javanese',
        'kn' => 'Kannada',
        'kk' => 'Kazakh',
        'km' => 'Khmer',
        'ko' => 'Korean',
        'ku' => 'Kurdish',
        'ky' => 'Kyrgyz',
        'lo' => 'Lao',
        'la' => 'Latin',
        'lv' => 'Latvian',
        'lt' => 'Lithuanian',
        'lb' => 'Luxembourgish',
        'mk' => 'Macedonian',
        'mg' => 'Malagasy',
        'ms' => 'Malay',
        'ml' => 'Malayalam',
        'mt' => 'Maltese',
        'mi' => 'Maori',
        'mr' => 'Marathi',
        'mn' => 'Mongolian',
        'my' => 'Myanmar',
        'ne' => 'Nepali',
        'no' => 'Norwegian',
        'ny' => 'Nyanja',
        'ps' => 'Pashto',
        'fa' => 'Persian',
        'pl' => 'Polish',
        'pt' => 'Portuguese',
        'pa' => 'Punjabi',
        'ro' => 'Romanian',
        'ru' => 'Russian',
        'sm' => 'Samoan',
        'gd' => 'Scottish Gaelic',
        'sr' => 'Serbian',
        'st' => 'Sesotho',
        'sn' => 'Shona',
        'sd' => 'Sindhi',
        'si' => 'Sinhala',
        'sk' => 'Slovak',
        'sl' => 'Slovenian',
        'so' => 'Somali',
        'es' => 'Spanish',
        'su' => 'Sundanese',
        'sw' => 'Swahili',
        'sv' => 'Swedish',
        'tl' => 'Tagalog',
        'tg' => 'Tajik',
        'ta' => 'Tamil',
        'te' => 'Telugu',
        'th' => 'Thai',
        'tr' => 'Turkish',
        'uk' => 'Ukrainian',
        'ur' => 'Urdu',
        'ug' => 'Uyghur',
        'uz' => 'Uzbek',
        'vi' => 'Vietnamese',
        'cy' => 'Welsh',
        'xh' => 'Xhosa',
        'yi' => 'Yiddish',
        'yo' => 'Yoruba',
        'zu' => 'Zulu',
    );

    foreach (AITMT_Locales::regional_variants() as $locale => $metadata) {
        $languages[$locale] = $metadata['english_name'];
    }

    return $languages;
}

/**
 * Keep canonical URLs on the active language without changing the underlying
 * WordPress object URL.
 *
 * @param string       $canonical Canonical URL.
 * @param WP_Post|null $post      Optional post object from core.
 * @return string
 */
function aitmt_fallback_filter_canonical_url($canonical, $post = null)
{
    unset($post);

    if (!is_string($canonical) || '' === $canonical || is_admin()) {
        return $canonical;
    }

    $language = aitmt_fallback_current_language();
    if (!$language || !in_array($language, aitmt_fallback_enabled_languages(), true)) {
        return $canonical;
    }

    return aitmt_fallback_apply_language_to_url($canonical, $language);
}

/**
 * Render exact locale alternates and a default-language fallback.
 */
function aitmt_fallback_render_hreflang()
{
    if (is_admin() || is_feed() || is_robots() || is_trackback() || aitmt_fallback_is_unsafe_page_load_request()) {
        return;
    }

    $seen = array();
    foreach (aitmt_fallback_enabled_languages() as $language) {
        $language = aitmt_fallback_normalize_language($language);
        if (!$language || isset($seen[$language])) {
            continue;
        }

        $seen[$language] = true;
        printf(
            "<link rel=\"alternate\" hreflang=\"%1\$s\" href=\"%2\$s\" />\n",
            esc_attr($language),
            esc_url(aitmt_fallback_language_url($language))
        );
    }

    printf(
        "<link rel=\"alternate\" hreflang=\"x-default\" href=\"%s\" />\n",
        esc_url(aitmt_fallback_language_url(aitmt_fallback_default_frontend_language()))
    );
}

function aitmt_fallback_default_options()
{
    return array(
        'source_language' => '',
        'default_frontend_language' => '',
        'enabled_languages' => array(),
        'admin_mode' => 'basic',
        'interface_language' => 'auto',
        'provider' => 'openai',
        'openai_api_key' => '',
        'openai_model' => 'gpt-4o-mini',
        'mymemory_email' => '',
        'gemini_api_key' => '',
        'gemini_model' => 'gemini-2.5-flash',
        'grok_api_key' => '',
        'grok_model' => 'grok-3-mini',
        'google_translate_api_key' => '',
        'deepl_api_key' => '',
        'deepl_plan' => 'free',
        'claude_api_key' => '',
        'claude_model' => 'claude-haiku-4-5-20251001',
        'yandex_translate_api_key' => '',
        'yandex_translate_folder_id' => '',
        'yandexgpt_api_key' => '',
        'yandexgpt_folder_id' => '',
        'yandexgpt_model' => 'yandexgpt-lite/latest',
        'mistral_api_key' => '',
        'mistral_model' => 'mistral-small-latest',
        'deepseek_api_key' => '',
        'deepseek_model' => 'deepseek-v4-flash',
        'qwen_api_key' => '',
        'qwen_model' => 'qwen3.7-plus',
        'qwen_region' => 'us',
        'baidu_api_key' => '',
        'baidu_model' => 'ernie-5.0',
        'quota_daily_chars' => 5000,
        'quota_monthly_chars' => 50000,
        'quota_requests_per_minute' => 5,
        'quota_tokens_per_minute' => 10000,
        'quota_requests_per_day' => 100,
        'max_chars_per_request' => 2000,
        'estimated_cost_limit' => 0.02,
        'translation_temperature' => 0.1,
        'quality_mode' => 'cheap',
        'translation_mode' => 'neutral',
        'custom_translation_instruction' => '',
        'url_mode' => 'directory',
        'hide_default_language' => '1',
        'auto_translate' => '1',
        'translate_on_page_load' => '0',
        'queue_missing' => '0',
        'runtime_page_translation' => '0',
        'runtime_db_storage' => '0',
        'runtime_auto_cleanup' => '0',
        'runtime_cache_ttl_days' => 30,
        'runtime_max_rows_per_language' => 5000,
        'runtime_min_text_length' => 3,
        'runtime_max_text_length' => 800,
        'runtime_excluded_paths' => "/wp-json/\n/feed/",
        'runtime_excluded_selectors' => '.notranslate, [translate="no"], [data-aitmt-no-translate], [data-no-translate], [data-ai-translate-ignore]',
        'runtime_excluded_source_types' => '',
        'runtime_translate_woocommerce_private' => '0',
        'scanner_sources' => AITMT_Scanner::defaults(),
        'scanner_exclusions' => array(),
        'scanner_object_exclusions' => array(),
        'scan_on_save' => '0',
        'cron_enabled' => '0',
        'cron_interval' => 300,
        'cron_max_batches' => 2,
        'cron_max_runtime' => 20,
        'draft_mode' => '0',
        'translate_attributes' => '1',
        'max_segments_per_request' => 5,
        'selector_style' => 'dropdown',
        'selector_show_flags' => '0',
        'selector_show_names' => '1',
        'selector_show_codes' => '0',
        'selector_custom_css' => '',
        'selector_header' => '0',
        'selector_footer' => '0',
        'frontend_editor' => '1',
        'donation_coffee_url' => '',
        'donation_paypal_url' => 'https://paypal.me/wpaitranslate',
        'queue_lock_ttl' => 600,
        'processing_ttl' => 900,
        'retry_limit' => 3,
    );
}

function aitmt_fallback_safe_api_defaults()
{
    return array(
        'quality_mode' => 'cheap',
        'translation_temperature' => 0.1,
        'quota_daily_chars' => 5000,
        'quota_monthly_chars' => 50000,
        'max_chars_per_request' => 2000,
        'estimated_cost_limit' => 0.02,
        'max_segments_per_request' => 5,
        'queue_missing' => '0',
        'runtime_page_translation' => '0',
        'runtime_db_storage' => '0',
        'runtime_auto_cleanup' => '0',
        'scan_on_save' => '0',
        'cron_enabled' => '0',
        'translate_on_page_load' => '0',
        'draft_mode' => '0',
        'translate_attributes' => '1',
    );
}

function aitmt_fallback_safety_presets()
{
    return array(
        'google_free' => array(
            'quota_daily_chars' => 100000, 'quota_monthly_chars' => 100000,'estimated_cost_limit'=>0.10,
            'quota_requests_per_minute' => 30, 'quota_requests_per_day' => 1000, 'quota_tokens_per_minute' => 0,
            'max_chars_per_request' => 5000, 'max_segments_per_request' => 20,
        ),
        'safe_free' => array(
            'quota_daily_chars' => 5000,
            'quota_monthly_chars' => 50000,
            'quota_requests_per_minute' => 5,
            'quota_tokens_per_minute' => 10000,
            'quota_requests_per_day' => 100,
            'max_chars_per_request' => 2000,
            'estimated_cost_limit' => 0.02,
            'max_segments_per_request' => 5,
        ),
        'recommended' => array(
            'quota_daily_chars' => 25000,
            'quota_monthly_chars' => 250000,
            'quota_requests_per_minute' => 10,
            'quota_tokens_per_minute' => 30000,
            'quota_requests_per_day' => 500,
            'max_chars_per_request' => 4000,
            'estimated_cost_limit' => 0.10,
            'max_segments_per_request' => 10,
        ),
        'fast_bulk' => array(
            'quota_daily_chars' => 250000,
            'quota_monthly_chars' => 2000000,
            'quota_requests_per_minute' => 30,
            'quota_tokens_per_minute' => 120000,
            'quota_requests_per_day' => 5000,
            'max_chars_per_request' => 10000,
            'estimated_cost_limit' => 1.00,
            'max_segments_per_request' => 50,
        ),
    );
}

function aitmt_fallback_options()
{
    global $aitmt_provider_test_options;

    $options = get_option('aitmt_options', array());
    if (!is_array($options)) {
        $options = array();
    }

    $options = wp_parse_args($options, aitmt_fallback_default_options());
    if (AITMT_Start::$limits) { $options = array_replace($options,AITMT_Start::$limits); }

    if (is_array($aitmt_provider_test_options) && !empty($aitmt_provider_test_options)) {
        $options = array_merge($options, $aitmt_provider_test_options);
    }

    if (!is_array($options['enabled_languages'])) {
        $options['enabled_languages'] = array_filter(array_map('trim', explode(',', (string) $options['enabled_languages'])));
    }

    return $options;
}

function aitmt_fallback_active_provider()
{
    $options = aitmt_fallback_options();
    $provider = isset($options['provider']) ? sanitize_key((string) $options['provider']) : 'openai';

    return AITMT_Provider_Registry::get($provider) ? $provider : 'openai';
}

function aitmt_fallback_provider_label($provider = '')
{
    $provider = $provider ? sanitize_key($provider) : aitmt_fallback_active_provider();
    $adapter = AITMT_Provider_Registry::get($provider);

    return $adapter ? $adapter->get_name() : 'OpenAI';
}

function aitmt_fallback_provider_catalog()
{
    $catalog = array();

    foreach (AITMT_Provider_Registry::all() as $provider_id => $adapter) {
        $catalog[$provider_id] = array(
            'label' => $adapter->get_name(),
            'status' => 'active',
            'badges' => $adapter->get_badges(),
        );
    }

    return $catalog;
}

function aitmt_fallback_provider_fields_schema()
{
    return array(
        'openai' => array(
            'fields' => array(
                'openai_api_key' => array('type' => 'secret', 'label' => __('API key', 'ait-multilingual-translate')),
                'openai_model' => array('type' => 'model', 'label' => __('Model', 'ait-multilingual-translate')),
            ),
        ),
        'mymemory' => array(
            'fields' => array('mymemory_email' => array('type'=>'contact', 'label'=>__('Contact email (optional)', 'ait-multilingual-translate'))),
        ),
        'gemini' => array(
            'fields' => array(
                'gemini_api_key' => array('type' => 'secret', 'label' => __('API key', 'ait-multilingual-translate')),
                'gemini_model' => array('type' => 'model', 'label' => __('Model', 'ait-multilingual-translate')),
            ),
        ),
        'grok' => array(
            'fields' => array(
                'grok_api_key' => array('type' => 'secret', 'label' => __('API key', 'ait-multilingual-translate')),
                'grok_model' => array('type' => 'model', 'label' => __('Model', 'ait-multilingual-translate')),
            ),
        ),
        'google_translate' => array(
            'fields' => array(
                'google_translate_api_key' => array('type' => 'secret', 'label' => __('API key', 'ait-multilingual-translate')),
            ),
        ),
        'deepl' => array(
            'fields' => array(
                'deepl_api_key' => array('type' => 'secret', 'label' => __('API key', 'ait-multilingual-translate')),
                'deepl_plan' => array(
                    'type' => 'select',
                    'label' => __('Endpoint plan', 'ait-multilingual-translate'),
                    'choices' => array(
                        'free' => __('DeepL API Free', 'ait-multilingual-translate'),
                        'pro' => __('DeepL API Pro', 'ait-multilingual-translate'),
                    ),
                ),
            ),
        ),
        'claude' => array(
            'fields' => array(
                'claude_api_key' => array('type' => 'secret', 'label' => __('API key', 'ait-multilingual-translate')),
                'claude_model' => array('type' => 'model', 'label' => __('Model', 'ait-multilingual-translate')),
            ),
        ),
        'yandex_translate' => array(
            'fields' => array(
                'yandex_translate_api_key' => array('type' => 'secret', 'label' => __('API key', 'ait-multilingual-translate')),
                'yandex_translate_folder_id' => array('type' => 'text', 'label' => __('Folder ID (optional)', 'ait-multilingual-translate')),
            ),
        ),
        'yandexgpt' => array(
            'fields' => array(
                'yandexgpt_api_key' => array('type' => 'secret', 'label' => __('API key', 'ait-multilingual-translate')),
                'yandexgpt_folder_id' => array('type' => 'text', 'label' => __('Folder ID', 'ait-multilingual-translate')),
                'yandexgpt_model' => array('type' => 'model', 'label' => __('Model', 'ait-multilingual-translate')),
            ),
        ),
        'mistral' => array(
            'fields' => array(
                'mistral_api_key' => array('type' => 'secret', 'label' => __('API key', 'ait-multilingual-translate')),
                'mistral_model' => array('type' => 'model', 'label' => __('Model', 'ait-multilingual-translate')),
            ),
        ),
        'deepseek' => array(
            'fields' => array(
                'deepseek_api_key' => array('type' => 'secret', 'label' => __('API key', 'ait-multilingual-translate')),
                'deepseek_model' => array('type' => 'model', 'label' => __('Model', 'ait-multilingual-translate')),
            ),
        ),
        'qwen' => array(
            'fields' => array(
                'qwen_api_key' => array('type' => 'secret', 'label' => __('API key', 'ait-multilingual-translate')),
                'qwen_region' => array(
                    'type' => 'select',
                    'label' => __('API region', 'ait-multilingual-translate'),
                    'choices' => array(
                        'us' => __('United States', 'ait-multilingual-translate'),
                        'singapore' => __('Singapore / international', 'ait-multilingual-translate'),
                        'china' => __('China', 'ait-multilingual-translate'),
                    ),
                ),
                'qwen_model' => array('type' => 'model', 'label' => __('Model', 'ait-multilingual-translate')),
            ),
        ),
        'baidu' => array(
            'fields' => array(
                'baidu_api_key' => array('type' => 'secret', 'label' => __('API key', 'ait-multilingual-translate')),
                'baidu_model' => array('type' => 'model', 'label' => __('Model', 'ait-multilingual-translate')),
            ),
        ),
    );
}

function aitmt_fallback_provider_field_provider($field)
{
    foreach (aitmt_fallback_provider_fields_schema() as $provider => $schema) {
        if (isset($schema['fields'][$field])) {
            return $provider;
        }
    }

    return '';
}

function aitmt_fallback_render_provider_fields($options, $compact = false)
{
    $options = is_array($options) ? $options : aitmt_fallback_options();
    $stored_options = get_option('aitmt_options', array());
    $stored_options = is_array($stored_options) ? $stored_options : array();
    $target_languages = aitmt_fallback_enabled_languages();
    $source_language = aitmt_fallback_source_language();
    $target_language = '';

    foreach ($target_languages as $candidate) {
        if (AITMT_Locales::normalize($candidate) !== $source_language) {
            $target_language = AITMT_Locales::normalize($candidate);
            break;
        }
    }
    if (!$target_language) {
        $target_language = 'en' === AITMT_Locales::base($source_language) ? 'de' : 'en';
    }
    ?>
    <div class="aitmt-provider-settings <?php echo $compact ? 'is-compact' : ''; ?>">
        <?php if (!$compact) : ?>
        <label class="ac-all aitmt-advanced-only" hidden><input type="checkbox" data-ac-all> <?php echo esc_html(__('Show other provider settings', 'ait-multilingual-translate')); ?></label>
        <?php endif; ?>
        <?php foreach (aitmt_fallback_provider_fields_schema() as $provider => $schema) : ?>
            <?php
            $adapter = AITMT_Provider_Registry::get($provider);
            if (!$adapter) {
                continue;
            }
            $models = $adapter->get_available_models();
            ?>
            <details class="aitmt-provider-settings-panel" data-aitmt-provider-panel="<?php echo esc_attr($provider); ?>" <?php echo $provider === $options['provider'] ? 'open' : ''; ?>>
                <summary><?php echo esc_html($adapter->get_name()); ?></summary>
                <?php AITMT_Connect::guide($provider); ?>
                <div class="aitmt-provider-settings-fields">
                    <?php foreach ($schema['fields'] as $field => $config) : ?>
                        <?php
                        $type = isset($config['type']) ? sanitize_key((string) $config['type']) : 'text';
                        $value = isset($options[$field]) ? (string) $options[$field] : '';
                        $input_id = 'aitmt-provider-field-' . sanitize_html_class($field);
                        ?>
                        <div class="ac-field">
                            <label for="<?php echo esc_attr($input_id); ?>"><?php echo esc_html($config['label']); ?></label>
                            <?php if ('select' === $type) : ?>
                                <select id="<?php echo esc_attr($input_id); ?>" name="aitmt_options[<?php echo esc_attr($field); ?>]">
                                    <?php foreach ((array) $config['choices'] as $choice => $choice_label) : ?>
                                        <option value="<?php echo esc_attr($choice); ?>" <?php selected($value, $choice); ?>><?php echo esc_html($choice_label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php elseif ('contact' === $type) : ?>
                                <input id="<?php echo esc_attr($input_id); ?>" type="text" inputmode="email" autocomplete="off" maxlength="254" name="aitmt_options[mymemory_email]" value="<?php echo esc_attr($value); ?>">
                            <?php elseif ('secret' === $type) : ?>
                                <input id="<?php echo esc_attr($input_id); ?>" type="password" autocomplete="new-password" name="aitmt_options[<?php echo esc_attr($field); ?>]" value="" placeholder="<?php echo esc_attr(aitmt_fallback_provider_key($provider) ? __('Key saved · enter to replace', 'ait-multilingual-translate') : __('Not configured', 'ait-multilingual-translate')); ?>">
                                <?php if (!empty($stored_options[$field])) : ?>
                                    <label class="aitmt-provider-clear-secret"><input type="checkbox" name="aitmt_options[clear_<?php echo esc_attr($field); ?>]" value="1"> <?php esc_html_e('Clear saved key', 'ait-multilingual-translate'); ?></label>
                                <?php endif; ?>
                            <?php else : ?>
                                <input id="<?php echo esc_attr($input_id); ?>" type="text" name="aitmt_options[<?php echo esc_attr($field); ?>]" value="<?php echo esc_attr($value); ?>" <?php echo 'model' === $type && $models ? 'list="' . esc_attr($input_id . '-models') . '"' : ''; ?>>
                                <?php if ('model' === $type && $models) : ?>
                                    <datalist id="<?php echo esc_attr($input_id . '-models'); ?>">
                                        <?php foreach ($models as $model) : ?>
                                            <option value="<?php echo esc_attr($model); ?>"></option>
                                        <?php endforeach; ?>
                                    </datalist>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="ac-test-note"><?php echo esc_html('mymemory' === $provider ? __('Test connection sends a greeting from your server. Save only if you want MyMemory to translate site content.', 'ait-multilingual-translate') : __('This test sends a short sample to the provider and may use paid quota.', 'ait-multilingual-translate')); ?></p>
                <div class="aitmt-provider-test-row">
                    <label>
                        <span><?php esc_html_e('Test target language', 'ait-multilingual-translate'); ?></span>
                        <select data-aitmt-provider-test-language>
                            <?php foreach (aitmt_fallback_languages() as $language_code => $language_label) : ?>
                                <option value="<?php echo esc_attr($language_code); ?>" <?php selected($target_language, $language_code); ?>><?php echo esc_html($language_label . ' (' . strtoupper($language_code) . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button class="button" type="button" data-aitmt-provider-test="<?php echo esc_attr($provider); ?>"><?php esc_html_e('Test connection', 'ait-multilingual-translate'); ?></button>
                    <span class="aitmt-provider-test-result" role="status" aria-live="polite"></span>
                </div>
            </details>
        <?php endforeach; ?>
        <p class="description"><?php esc_html_e('Keys are never printed back into the page. Leave a key field empty to keep the saved value, or use Clear saved key to remove it.', 'ait-multilingual-translate'); ?></p>
    </div>
    <?php
}

function aitmt_fallback_provider_pricing_profiles()
{
    return array(
        'openai' => array(
            'badge' => 'usage',
            'badge_text' => __('Usage Based', 'ait-multilingual-translate'),
            'summary' => __('OpenAI API usage is billed by your OpenAI account. Start with a small budget and the cheapest recommended translation model.', 'ait-multilingual-translate'),
            'recommendations' => array(
                __('Monthly budget: $5 while testing', 'ait-multilingual-translate'),
                __('Soft alert: $3, hard limit: $5 where available', 'ait-multilingual-translate'),
                __('Use gpt-4o-mini with temperature 0.1', 'ait-multilingual-translate'),
                __('Keep Translation Memory, duplicate detection, and queue mode enabled', 'ait-multilingual-translate'),
                __('Use small batches of 3-5 strings until quota is confirmed', 'ait-multilingual-translate'),
            ),
            'links' => array(
                'docs' => array('label' => __('Documentation', 'ait-multilingual-translate'), 'url' => 'https://platform.openai.com/docs/'),
                'pricing' => array('label' => __('Pricing', 'ait-multilingual-translate'), 'url' => 'https://openai.com/api/pricing/'),
                'quota' => array('label' => __('Quota settings', 'ait-multilingual-translate'), 'url' => 'https://platform.openai.com/settings/organization/limits'),
                'budget' => array('label' => __('Budget settings', 'ait-multilingual-translate'), 'url' => 'https://platform.openai.com/settings/organization/billing/overview'),
            ),
        ),
        'mymemory' => array(
            'badge' => 'free',
            'badge_text' => __('No API key required', 'ait-multilingual-translate'),
            'summary' => __('Free test without an API key or payment card', 'ait-multilingual-translate'),
            'recommendations' => array(
                __('Leave email blank for 5,000 characters per day. A valid contact email raises the provider limit to 50,000. AIT limits still apply.', 'ait-multilingual-translate'),
                __('MyMemory receives the text, language pair and any email you enter in the request URL. Use public text only.', 'ait-multilingual-translate'),
                AITMT_MyMemory::limit_message(),
            ),
            'links' => array('docs'=>array('label'=>__('Usage limits', 'ait-multilingual-translate'),'url'=>'https://mymemory.translated.net/doc/usagelimits.php')),
        ),
        'gemini' => array(
            'badge' => 'free',
            'badge_text' => __('Free Tier Available', 'ait-multilingual-translate'),
            'summary' => __('Gemini may offer a free tier, but rate limits can be low and paid billing may apply depending on your Google AI/GCP configuration.', 'ait-multilingual-translate'),
            'recommendations' => array(
                __('Use the free tier where available', 'ait-multilingual-translate'),
                __('Use a Flash model for testing', 'ait-multilingual-translate'),
                __('Enable quota limits and billing alerts in Google tools', 'ait-multilingual-translate'),
                __('Keep batches small and process the queue manually first', 'ait-multilingual-translate'),
            ),
            'links' => array(
                'docs' => array('label' => __('Documentation', 'ait-multilingual-translate'), 'url' => 'https://ai.google.dev/gemini-api/docs'),
                'pricing' => array('label' => __('Pricing', 'ait-multilingual-translate'), 'url' => 'https://ai.google.dev/gemini-api/docs/pricing'),
                'quota' => array('label' => __('Quota settings', 'ait-multilingual-translate'), 'url' => 'https://ai.google.dev/gemini-api/docs/rate-limits'),
                'budget' => array('label' => __('Budget settings', 'ait-multilingual-translate'), 'url' => 'https://cloud.google.com/billing/docs/how-to/budgets'),
            ),
        ),
        'grok' => array(
            'badge' => 'paid',
            'badge_text' => __('Paid API', 'ait-multilingual-translate'),
            'summary' => __('xAI API access usually requires an active paid account or credits. Use the lowest-cost model available to your account.', 'ait-multilingual-translate'),
            'recommendations' => array(
                __('Confirm account credits before testing', 'ait-multilingual-translate'),
                __('Use the lowest-cost mini/lightweight model where available', 'ait-multilingual-translate'),
                __('Set usage alerts in xAI Console if available', 'ait-multilingual-translate'),
                __('Run one small manual queue batch before Translate All', 'ait-multilingual-translate'),
            ),
            'links' => array(
                'docs' => array('label' => __('Documentation', 'ait-multilingual-translate'), 'url' => 'https://docs.x.ai/docs'),
                'pricing' => array('label' => __('Pricing', 'ait-multilingual-translate'), 'url' => 'https://x.ai/api'),
                'quota' => array('label' => __('Quota settings', 'ait-multilingual-translate'), 'url' => 'https://console.x.ai/'),
                'budget' => array('label' => __('Budget settings', 'ait-multilingual-translate'), 'url' => 'https://console.x.ai/'),
            ),
        ),
        'google_translate' => array(
            'badge' => 'usage',
            'badge_text' => __('Usage Based', 'ait-multilingual-translate'),
            'summary' => __('Google Cloud Translation API is billed by characters. Set Google Cloud quotas and billing alerts before bulk translation.', 'ait-multilingual-translate'),
            'recommendations' => array(
                __('Enable Cloud Translation API only for the intended project', 'ait-multilingual-translate'),
                __('Set daily quota and request limits', 'ait-multilingual-translate'),
                __('Create billing alerts and budgets in Google Cloud Billing', 'ait-multilingual-translate'),
                __('Keep plugin monthly and per-request character limits enabled', 'ait-multilingual-translate'),
            ),
            'links' => array(
                'docs' => array('label' => __('Documentation', 'ait-multilingual-translate'), 'url' => 'https://cloud.google.com/translate/docs'),
                'pricing' => array('label' => __('Pricing', 'ait-multilingual-translate'), 'url' => 'https://cloud.google.com/translate/pricing'),
                'quota' => array('label' => __('Quota settings', 'ait-multilingual-translate'), 'url' => 'https://cloud.google.com/translate/quotas'),
                'budget' => array('label' => __('Budget settings', 'ait-multilingual-translate'), 'url' => 'https://cloud.google.com/billing/docs/how-to/budgets'),
            ),
        ),
        'deepl' => array(
            'badge' => 'free',
            'badge_text' => __('Free Tier Available', 'ait-multilingual-translate'),
            'summary' => __('DeepL API can be used with a free endpoint when your key supports it. Monitor monthly character usage in your DeepL account.', 'ait-multilingual-translate'),
            'recommendations' => array(
                __('Use DeepL Free endpoint when possible', 'ait-multilingual-translate'),
                __('Monitor monthly character usage in DeepL account', 'ait-multilingual-translate'),
                __('Use plugin character limits as an extra safety stop', 'ait-multilingual-translate'),
                __('Run small manual batches before translating the full queue', 'ait-multilingual-translate'),
            ),
            'links' => array(
                'docs' => array('label' => __('Documentation', 'ait-multilingual-translate'), 'url' => 'https://developers.deepl.com/docs'),
                'pricing' => array('label' => __('Pricing', 'ait-multilingual-translate'), 'url' => 'https://www.deepl.com/pro-api'),
                'quota' => array('label' => __('Quota settings', 'ait-multilingual-translate'), 'url' => 'https://www.deepl.com/account/usage'),
                'budget' => array('label' => __('Budget settings', 'ait-multilingual-translate'), 'url' => 'https://www.deepl.com/account/usage'),
            ),
        ),
        'claude' => array(
            'badge' => 'usage',
            'badge_text' => __('Usage Based', 'ait-multilingual-translate'),
            'summary' => __('Anthropic API usage is billed by your Anthropic account. Start with a Haiku model and a small workspace spending limit.', 'ait-multilingual-translate'),
            'recommendations' => array(
                __('Use the configured Haiku model for initial tests', 'ait-multilingual-translate'),
                __('Set a workspace spending limit before bulk translation', 'ait-multilingual-translate'),
                __('Keep batches small until provider limits are confirmed', 'ait-multilingual-translate'),
            ),
            'links' => array(
                'docs' => array('label' => __('Documentation', 'ait-multilingual-translate'), 'url' => 'https://platform.claude.com/docs/en/api/overview'),
                'pricing' => array('label' => __('Pricing', 'ait-multilingual-translate'), 'url' => 'https://www.anthropic.com/pricing#api'),
                'quota' => array('label' => __('Quota settings', 'ait-multilingual-translate'), 'url' => 'https://platform.claude.com/settings/limits'),
                'budget' => array('label' => __('Budget settings', 'ait-multilingual-translate'), 'url' => 'https://platform.claude.com/settings/limits'),
            ),
        ),
        'yandex_translate' => array(
            'badge' => 'usage',
            'badge_text' => __('Usage Based', 'ait-multilingual-translate'),
            'summary' => __('Yandex Cloud Translate usage depends on your Yandex Cloud billing account and quotas.', 'ait-multilingual-translate'),
            'recommendations' => array(
                __('Use a dedicated service account and folder', 'ait-multilingual-translate'),
                __('Set provider-side quotas before processing a large queue', 'ait-multilingual-translate'),
                __('Test with one small manual batch first', 'ait-multilingual-translate'),
            ),
            'links' => array(
                'docs' => array('label' => __('Documentation', 'ait-multilingual-translate'), 'url' => 'https://yandex.cloud/en/docs/translate/'),
                'pricing' => array('label' => __('Pricing', 'ait-multilingual-translate'), 'url' => 'https://yandex.cloud/en/docs/translate/pricing'),
                'quota' => array('label' => __('Quota settings', 'ait-multilingual-translate'), 'url' => 'https://yandex.cloud/en/docs/translate/concepts/limits'),
                'budget' => array('label' => __('Budget settings', 'ait-multilingual-translate'), 'url' => 'https://yandex.cloud/en/docs/billing/'),
            ),
        ),
        'yandexgpt' => array(
            'badge' => 'usage',
            'badge_text' => __('Usage Based', 'ait-multilingual-translate'),
            'summary' => __('YandexGPT usage depends on your Yandex Cloud Foundation Models billing account and quotas.', 'ait-multilingual-translate'),
            'recommendations' => array(
                __('Use the lite model while testing', 'ait-multilingual-translate'),
                __('Set provider-side quotas and billing notifications', 'ait-multilingual-translate'),
                __('Use Translation Memory and small queue batches', 'ait-multilingual-translate'),
            ),
            'links' => array(
                'docs' => array('label' => __('Documentation', 'ait-multilingual-translate'), 'url' => 'https://yandex.cloud/en/docs/foundation-models/'),
                'pricing' => array('label' => __('Pricing', 'ait-multilingual-translate'), 'url' => 'https://yandex.cloud/en/docs/foundation-models/pricing'),
                'quota' => array('label' => __('Quota settings', 'ait-multilingual-translate'), 'url' => 'https://yandex.cloud/en/docs/foundation-models/concepts/limits'),
                'budget' => array('label' => __('Budget settings', 'ait-multilingual-translate'), 'url' => 'https://yandex.cloud/en/docs/billing/'),
            ),
        ),
        'mistral' => array(
            'badge' => 'usage',
            'badge_text' => __('Usage Based', 'ait-multilingual-translate'),
            'summary' => __('Mistral API usage is billed according to the model and account plan selected in La Plateforme.', 'ait-multilingual-translate'),
            'recommendations' => array(
                __('Use mistral-small-latest for initial translation tests', 'ait-multilingual-translate'),
                __('Configure provider-side usage controls before bulk translation', 'ait-multilingual-translate'),
                __('Keep queue batches small until limits are confirmed', 'ait-multilingual-translate'),
            ),
            'links' => array(
                'docs' => array('label' => __('Documentation', 'ait-multilingual-translate'), 'url' => 'https://docs.mistral.ai/api/'),
                'pricing' => array('label' => __('Pricing', 'ait-multilingual-translate'), 'url' => 'https://mistral.ai/pricing'),
                'quota' => array('label' => __('Quota settings', 'ait-multilingual-translate'), 'url' => 'https://console.mistral.ai/'),
                'budget' => array('label' => __('Budget settings', 'ait-multilingual-translate'), 'url' => 'https://console.mistral.ai/'),
            ),
        ),
        'deepseek' => array(
            'badge' => 'usage',
            'badge_text' => __('Usage Based', 'ait-multilingual-translate'),
            'summary' => __('DeepSeek API usage is charged to your DeepSeek platform balance according to the selected model.', 'ait-multilingual-translate'),
            'recommendations' => array(
                __('Use the Flash model for initial tests', 'ait-multilingual-translate'),
                __('Add only a small prepaid balance while testing', 'ait-multilingual-translate'),
                __('Process a small manual queue batch before Translate All', 'ait-multilingual-translate'),
            ),
            'links' => array(
                'docs' => array('label' => __('Documentation', 'ait-multilingual-translate'), 'url' => 'https://api-docs.deepseek.com/api/deepseek-api/'),
                'pricing' => array('label' => __('Pricing', 'ait-multilingual-translate'), 'url' => 'https://api-docs.deepseek.com/quick_start/pricing'),
                'quota' => array('label' => __('Quota settings', 'ait-multilingual-translate'), 'url' => 'https://platform.deepseek.com/'),
                'budget' => array('label' => __('Budget settings', 'ait-multilingual-translate'), 'url' => 'https://platform.deepseek.com/usage'),
            ),
        ),
        'qwen' => array(
            'badge' => 'usage',
            'badge_text' => __('Usage Based', 'ait-multilingual-translate'),
            'summary' => __('Alibaba Cloud Model Studio usage and availability depend on the selected region, model, and account plan.', 'ait-multilingual-translate'),
            'recommendations' => array(
                __('Choose the correct Model Studio region before creating a key', 'ait-multilingual-translate'),
                __('Use the Flash model for initial tests where available', 'ait-multilingual-translate'),
                __('Configure billing alerts in Alibaba Cloud before bulk translation', 'ait-multilingual-translate'),
            ),
            'links' => array(
                'docs' => array('label' => __('Documentation', 'ait-multilingual-translate'), 'url' => 'https://www.alibabacloud.com/help/en/model-studio/qwen-api-reference'),
                'pricing' => array('label' => __('Pricing', 'ait-multilingual-translate'), 'url' => 'https://www.alibabacloud.com/help/en/model-studio/model-pricing'),
                'quota' => array('label' => __('Quota settings', 'ait-multilingual-translate'), 'url' => 'https://modelstudio.console.alibabacloud.com/'),
                'budget' => array('label' => __('Budget settings', 'ait-multilingual-translate'), 'url' => 'https://billing-cost.console.aliyun.com/'),
            ),
        ),
        'baidu' => array(
            'badge' => 'usage',
            'badge_text' => __('Usage Based', 'ait-multilingual-translate'),
            'summary' => __('Baidu AI Cloud Qianfan usage depends on the selected ERNIE model and your cloud account billing configuration.', 'ait-multilingual-translate'),
            'recommendations' => array(
                __('Confirm Qianfan access and regional availability first', 'ait-multilingual-translate'),
                __('Configure cloud account quotas or alerts before bulk translation', 'ait-multilingual-translate'),
                __('Run a single provider test before queue processing', 'ait-multilingual-translate'),
            ),
            'links' => array(
                'docs' => array('label' => __('Documentation', 'ait-multilingual-translate'), 'url' => 'https://intl.cloud.baidu.com/en/doc/qianfan/s/3m7of64lb-intl-en'),
                'pricing' => array('label' => __('Pricing', 'ait-multilingual-translate'), 'url' => 'https://intl.cloud.baidu.com/product/wenxinworkshop'),
                'quota' => array('label' => __('Quota settings', 'ait-multilingual-translate'), 'url' => 'https://console.bce.baidu.com/qianfan/'),
                'budget' => array('label' => __('Budget settings', 'ait-multilingual-translate'), 'url' => 'https://console.bce.baidu.com/finance/'),
            ),
        ),
    );
}

function aitmt_fallback_provider_pricing_profile($provider)
{
    $provider = sanitize_key((string) $provider);
    $profiles = aitmt_fallback_provider_pricing_profiles();

    return isset($profiles[$provider]) ? $profiles[$provider] : array(
        'badge' => 'usage',
        'badge_text' => __('Usage Based', 'ait-multilingual-translate'),
        'summary' => __('Provider pricing depends on your provider account plan.', 'ait-multilingual-translate'),
        'recommendations' => array(),
        'links' => array(),
    );
}

function aitmt_fallback_cost_safety_issues($options = array())
{
    $options = $options ? wp_parse_args($options, aitmt_fallback_default_options()) : aitmt_fallback_options();
    $issues = array();

    if (empty($options['quota_daily_chars'])) {
        $issues[] = __('No plugin-side daily character limit is configured.', 'ait-multilingual-translate');
    }

    if (empty($options['quota_monthly_chars'])) {
        $issues[] = __('No plugin-side monthly character limit is configured.', 'ait-multilingual-translate');
    }

    if (empty($options['max_chars_per_request'])) {
        $issues[] = __('No plugin-side per-request character limit is configured.', 'ait-multilingual-translate');
    }

    if ((int) $options['max_segments_per_request'] > 5) {
        $issues[] = __('Batch size is higher than the safest free-tier recommendation of 3-5 strings.', 'ait-multilingual-translate');
    }

    if ('1' === (string) $options['cron_enabled']) {
        $issues[] = __('Background queue processing is enabled. Use it only after confirming provider quotas.', 'ait-multilingual-translate');
    }

    if ('1' === (string) $options['translate_on_page_load']) {
        $issues[] = __('Page-load translation is enabled. This can create API usage while visitors browse.', 'ait-multilingual-translate');
    }

    if ('1' === (string) $options['scan_on_save']) {
        $issues[] = __('Auto scan on save is enabled. Disable it during imports or large WooCommerce edits.', 'ait-multilingual-translate');
    }

    return $issues;
}

function aitmt_fallback_provider_monthly_cost_estimate($provider, $characters)
{
    $provider = sanitize_key((string) $provider);
    $characters = max(0, absint($characters));

    if ($characters < 1) {
        return __('Unknown (depends on your provider plan)', 'ait-multilingual-translate');
    }

    if ('google_translate' === $provider) {
        return '$' . number_format(($characters / 1000000) * 20, 2);
    }

    if (in_array($provider, array('openai', 'gemini', 'grok'), true)) {
        $tokens = (int) ceil($characters / 4);
        return '$' . number_format(aitmt_fallback_estimate_provider_cost($provider, aitmt_fallback_provider_model($provider), $tokens, $tokens), 4);
    }

    return __('Unknown (depends on your provider plan)', 'ait-multilingual-translate');
}

function aitmt_fallback_render_provider_safety_assistant($provider)
{
    $provider = sanitize_key((string) $provider);
    $profile = aitmt_fallback_provider_pricing_profile($provider);
    ?>
    <details class="aitmt-provider-safety">
        <?php /* translators: %s: Provider name. */ ?>
        <summary><?php echo esc_html(sprintf(__('How to configure %s safely', 'ait-multilingual-translate'), aitmt_fallback_provider_label($provider))); ?></summary>
        <p><?php echo esc_html((string) $profile['summary']); ?></p>
        <?php if (!empty($profile['recommendations'])) : ?>
            <ul>
                <?php foreach ((array) $profile['recommendations'] as $recommendation) : ?>
                    <li><?php echo esc_html($recommendation); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php if (!empty($profile['links'])) : ?>
            <p class="aitmt-provider-doc-links">
                <?php foreach ((array) $profile['links'] as $link) : ?>
                    <a class="button button-small" href="<?php echo esc_url($link['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($link['label']); ?></a>
                <?php endforeach; ?>
            </p>
        <?php endif; ?>
    </details>
    <?php
}

function aitmt_fallback_render_cost_estimator_panel($options = array())
{
    $options = $options ? wp_parse_args($options, aitmt_fallback_default_options()) : aitmt_fallback_options();
    $provider = isset($options['provider']) ? sanitize_key((string) $options['provider']) : aitmt_fallback_active_provider();
    $batch_size = max(1, absint($options['max_segments_per_request']));
    $request_chars = absint($options['max_chars_per_request']);
    $daily_chars = absint($options['quota_daily_chars']);
    $monthly_chars = absint($options['quota_monthly_chars']);
    $chars_for_request = $request_chars > 0 ? $request_chars : 2000;
    $estimated_tokens = (int) ceil($chars_for_request / 4);
    $estimated_requests = $monthly_chars > 0 ? (int) ceil($monthly_chars / max(1, $chars_for_request)) : 0;
    /* translators: %s: Number of characters. */
    $monthly_usage = $monthly_chars > 0 ? sprintf(_n('%s character', '%s characters', $monthly_chars, 'ait-multilingual-translate'), number_format_i18n($monthly_chars)) : __('Unlimited in plugin settings', 'ait-multilingual-translate');
    /* translators: %s: Number of characters. */
    $daily_usage = $daily_chars > 0 ? sprintf(_n('%s character', '%s characters', $daily_chars, 'ait-multilingual-translate'), number_format_i18n($daily_chars)) : __('Unlimited in plugin settings', 'ait-multilingual-translate');
    $monthly_cost = 'mymemory' === $provider ? '$0.00' : (($monthly_chars > 0) ? aitmt_fallback_provider_monthly_cost_estimate($provider, $monthly_chars) : __('Unknown (depends on your provider plan)', 'ait-multilingual-translate'));
    ?>
    <div class="aitmt-cost-estimator">
        <h4><?php esc_html_e('Safe cost estimator', 'ait-multilingual-translate'); ?></h4>
        <p><?php esc_html_e('These are plugin-side safety estimates only. Provider billing dashboards and quotas remain authoritative.', 'ait-multilingual-translate'); ?></p>
        <div class="aitmt-cost-estimator-grid">
            <span><strong><?php esc_html_e('Provider', 'ait-multilingual-translate'); ?></strong><?php echo esc_html(aitmt_fallback_provider_label($provider)); ?></span>
            <span><strong><?php esc_html_e('Characters per request', 'ait-multilingual-translate'); ?></strong><?php echo esc_html(number_format_i18n($chars_for_request)); ?></span>
            <span data-aitmt-tokens <?php if ('google_translate' === $provider) { echo 'hidden'; } ?>><strong><?php esc_html_e('Estimated tokens', 'ait-multilingual-translate'); ?></strong><?php echo esc_html(number_format_i18n($estimated_tokens)); ?></span>
            <span><strong><?php esc_html_e('Estimated monthly requests', 'ait-multilingual-translate'); ?></strong><?php echo esc_html($estimated_requests > 0 ? number_format_i18n($estimated_requests) : __('Unknown', 'ait-multilingual-translate')); ?></span>
            <span><strong><?php esc_html_e('Estimated daily usage', 'ait-multilingual-translate'); ?></strong><?php echo esc_html($daily_usage); ?></span>
            <span><strong><?php esc_html_e('Estimated monthly usage', 'ait-multilingual-translate'); ?></strong><?php echo esc_html($monthly_usage); ?></span>
            <span><strong><?php esc_html_e('Estimated monthly cost', 'ait-multilingual-translate'); ?></strong><?php echo esc_html($monthly_cost); ?></span>
            <span><strong><?php esc_html_e('Batch size', 'ait-multilingual-translate'); ?></strong><?php echo esc_html(number_format_i18n($batch_size)); ?></span>
        </div>
    </div>
    <?php
}

function aitmt_fallback_provider_supports_tone($provider = '')
{
    $provider = $provider ? sanitize_key($provider) : aitmt_fallback_active_provider();
    $adapter = AITMT_Provider_Registry::get($provider);

    return $adapter ? $adapter->supports_tone() : false;
}

function aitmt_fallback_provider_key($provider = '')
{
    $options = aitmt_fallback_options();
    $provider = $provider ? sanitize_key($provider) : aitmt_fallback_active_provider();
    $map = array(
        'openai' => array('AITMT_OPENAI_API_KEY', 'openai_api_key'),
        'gemini' => array('AITMT_GEMINI_API_KEY', 'gemini_api_key'),
        'grok' => array('AITMT_GROK_API_KEY', 'grok_api_key'),
        'google_translate' => array('AITMT_GOOGLE_TRANSLATE_API_KEY', 'google_translate_api_key'),
        'deepl' => array('AITMT_DEEPL_API_KEY', 'deepl_api_key'),
        'claude' => array('AITMT_CLAUDE_API_KEY', 'claude_api_key'),
        'yandex_translate' => array('AITMT_YANDEX_TRANSLATE_API_KEY', 'yandex_translate_api_key'),
        'yandexgpt' => array('AITMT_YANDEXGPT_API_KEY', 'yandexgpt_api_key'),
        'mistral' => array('AITMT_MISTRAL_API_KEY', 'mistral_api_key'),
        'deepseek' => array('AITMT_DEEPSEEK_API_KEY', 'deepseek_api_key'),
        'qwen' => array('AITMT_QWEN_API_KEY', 'qwen_api_key'),
        'baidu' => array('AITMT_BAIDU_API_KEY', 'baidu_api_key'),
    );

    if (!isset($map[$provider])) {
        return '';
    }

    list($constant, $option_key) = $map[$provider];
    if (defined($constant) && constant($constant)) {
        return (string) constant($constant);
    }

    $environment = getenv($constant);
    if (false !== $environment && '' !== trim((string) $environment)) {
        return sanitize_text_field((string) $environment);
    }

    return isset($options[$option_key]) ? (string) $options[$option_key] : '';
}

function aitmt_fallback_provider_key_source($provider = '')
{
    $provider = $provider ? sanitize_key($provider) : aitmt_fallback_active_provider();
    $constant = 'AITMT_' . strtoupper($provider) . '_API_KEY';
    $constant = 'GOOGLE_TRANSLATE' === strtoupper($provider) ? 'AITMT_GOOGLE_TRANSLATE_API_KEY' : $constant;

    if (defined($constant) && constant($constant)) {
        return 'wp-config.php constant';
    }

    $environment = getenv($constant);

    return false !== $environment && '' !== trim((string) $environment) ? 'environment variable' : 'plugin settings';
}

function aitmt_fallback_provider_setting($provider, $setting, $default = '')
{
    $provider = sanitize_key((string) $provider);
    $setting = sanitize_key((string) $setting);
    $options = aitmt_fallback_options();
    $key = $provider . '_' . $setting;
    $constant = 'AITMT_' . strtoupper($provider . '_' . $setting);

    if (defined($constant) && '' !== trim((string) constant($constant))) {
        return (string) constant($constant);
    }

    $environment = getenv($constant);
    if (false !== $environment && '' !== trim((string) $environment)) {
        return sanitize_text_field((string) $environment);
    }

    return isset($options[$key]) && '' !== trim((string) $options[$key]) ? (string) $options[$key] : $default;
}

function aitmt_fallback_provider_model($provider = '')
{
    $options = aitmt_fallback_options();
    $provider = $provider ? sanitize_key($provider) : aitmt_fallback_active_provider();

    if ('google_translate' === $provider) {
        return 'Cloud Translation Basic v2';
    }

    if ('deepl' === $provider) {
        return 'DeepL API ' . ('pro' === $options['deepl_plan'] ? 'api.deepl.com' : 'api-free.deepl.com');
    }

    $adapter = AITMT_Provider_Registry::get($provider);
    $default = $adapter ? $adapter->get_default_model() : 'gpt-4o-mini';
    $model_key = $provider . '_model';

    return empty($options[$model_key]) ? $default : sanitize_text_field((string) $options[$model_key]);
}

function aitmt_fallback_provider_timeout($provider = '', $default = 60)
{
    $provider = $provider ? sanitize_key((string) $provider) : aitmt_fallback_active_provider();
    $adapter = AITMT_Provider_Registry::get($provider);

    return $adapter ? $adapter->get_timeout() : max(5, absint($default));
}

function aitmt_fallback_provider_batch_limit($provider = '', $configured_limit = 40)
{
    $provider = $provider ? sanitize_key((string) $provider) : aitmt_fallback_active_provider();
    $adapter = AITMT_Provider_Registry::get($provider);
    $configured_limit = max(1, min(100, absint($configured_limit)));

    return $adapter ? min($configured_limit, $adapter->get_max_batch_size()) : $configured_limit;
}

function aitmt_fallback_quality_mode_options()
{
    return array(
        'cheap' => __('Cheap', 'ait-multilingual-translate'),
        'balanced' => __('Balanced', 'ait-multilingual-translate'),
        'premium' => __('Premium', 'ait-multilingual-translate'),
    );
}

function aitmt_fallback_quality_mode_label($mode = '')
{
    $options = aitmt_fallback_options();
    $mode = $mode ? sanitize_key($mode) : sanitize_key((string) $options['quality_mode']);
    $modes = aitmt_fallback_quality_mode_options();

    return isset($modes[$mode]) ? $modes[$mode] : $modes['cheap'];
}

function aitmt_fallback_recommended_provider_model($provider, $quality = '')
{
    $provider = sanitize_key((string) $provider);
    $quality = $quality ? sanitize_key((string) $quality) : sanitize_key((string) aitmt_fallback_options()['quality_mode']);

    $models = array(
        'openai' => array(
            'cheap' => 'gpt-4o-mini',
            'balanced' => 'gpt-4o-mini',
            'premium' => 'gpt-4o',
        ),
        'gemini' => array(
            'cheap' => 'gemini-2.5-flash',
            'balanced' => 'gemini-2.5-flash',
            'premium' => 'gemini-2.5-pro',
        ),
        'grok' => array(
            'cheap' => 'grok-3-mini',
            'balanced' => 'grok-3-mini',
            'premium' => 'grok-4',
        ),
        'claude' => array(
            'cheap' => 'claude-haiku-4-5-20251001',
            'balanced' => 'claude-haiku-4-5-20251001',
            'premium' => 'claude-haiku-4-5-20251001',
        ),
        'mistral' => array(
            'cheap' => 'mistral-small-latest',
            'balanced' => 'mistral-small-latest',
            'premium' => 'mistral-small-latest',
        ),
        'deepseek' => array(
            'cheap' => 'deepseek-v4-flash',
            'balanced' => 'deepseek-v4-flash',
            'premium' => 'deepseek-v4-pro',
        ),
        'qwen' => array(
            'cheap' => 'qwen3.6-flash',
            'balanced' => 'qwen3.7-plus',
            'premium' => 'qwen3.7-max',
        ),
        'baidu' => array(
            'cheap' => 'ernie-5.0',
            'balanced' => 'ernie-5.0',
            'premium' => 'ernie-5.0',
        ),
        'yandexgpt' => array(
            'cheap' => 'yandexgpt-lite/latest',
            'balanced' => 'yandexgpt/latest',
            'premium' => 'yandexgpt/latest',
        ),
    );

    return isset($models[$provider][$quality]) ? $models[$provider][$quality] : '';
}

function aitmt_fallback_translation_temperature()
{
    $options = aitmt_fallback_options();
    $temperature = isset($options['translation_temperature']) ? (float) $options['translation_temperature'] : 0.1;

    return max(0, min(1, $temperature));
}

function aitmt_fallback_translation_mode_options()
{
    return array(
        'neutral' => array(
            'label' => __('Neutral / Accurate', 'ait-multilingual-translate'),
            'instruction' => 'Translate accurately and preserve the original meaning, formatting and tone.',
        ),
        'seo' => array(
            'label' => __('SEO Optimized', 'ait-multilingual-translate'),
            'instruction' => 'Translate and adapt the text for SEO in the target language. Keep it natural, search-friendly and relevant. Do not add unrelated keywords.',
        ),
        'marketing' => array(
            'label' => __('Marketing', 'ait-multilingual-translate'),
            'instruction' => 'Translate the text in a persuasive marketing style. Keep the message natural, clear and conversion-oriented.',
        ),
        'ecommerce' => array(
            'label' => __('eCommerce', 'ait-multilingual-translate'),
            'instruction' => 'Translate the text for an eCommerce website. Keep product names, attributes, benefits and call-to-action phrases natural and commercially effective.',
        ),
        'formal' => array(
            'label' => __('Formal', 'ait-multilingual-translate'),
            'instruction' => 'Translate using a formal and professional tone.',
        ),
        'casual' => array(
            'label' => __('Casual', 'ait-multilingual-translate'),
            'instruction' => 'Translate using a natural and casual tone.',
        ),
        'technical' => array(
            'label' => __('Technical', 'ait-multilingual-translate'),
            'instruction' => 'Translate using precise technical language. Preserve technical terms and product names.',
        ),
        'legal' => array(
            'label' => __('Legal', 'ait-multilingual-translate'),
            'instruction' => 'Translate using a formal legal style. Preserve meaning carefully and avoid creative rewriting.',
        ),
        'luxury' => array(
            'label' => __('Luxury Brand', 'ait-multilingual-translate'),
            'instruction' => 'Translate using an elegant premium brand tone. Keep the language refined, polished and natural.',
        ),
        'friendly' => array(
            'label' => __('Friendly', 'ait-multilingual-translate'),
            'instruction' => 'Translate using a warm, friendly and approachable tone.',
        ),
        'custom' => array(
            'label' => __('Custom Prompt', 'ait-multilingual-translate'),
            'instruction' => '',
        ),
    );
}

function aitmt_fallback_translation_mode_label($mode = '')
{
    $options = aitmt_fallback_options();
    $mode = $mode ? sanitize_key($mode) : sanitize_key((string) $options['translation_mode']);
    $modes = aitmt_fallback_translation_mode_options();

    return isset($modes[$mode]) ? $modes[$mode]['label'] : $modes['neutral']['label'];
}

function aitmt_fallback_translation_instruction()
{
    $options = aitmt_fallback_options();
    $mode = sanitize_key((string) $options['translation_mode']);
    $modes = aitmt_fallback_translation_mode_options();

    if ('custom' === $mode && !empty($options['custom_translation_instruction'])) {
        $instruction = sanitize_textarea_field((string) $options['custom_translation_instruction']);

        return function_exists('mb_substr') ? mb_substr($instruction, 0, 500, 'UTF-8') : substr($instruction, 0, 500);
    }

    return isset($modes[$mode]) && !empty($modes[$mode]['instruction'])
        ? $modes[$mode]['instruction']
        : $modes['neutral']['instruction'];
}

function aitmt_fallback_translate_with_provider($segments, $source_language, $target_language, $context = array())
{
    if (isset($_SERVER['HTTP_X_AITMT_SCAN'])) { return new WP_Error('aitmt_scan_read_only', __('Provider requests are disabled during discovery.','ait-multilingual-translate')); }
    $target_info = AITMT_Locales::resolve($target_language, aitmt_fallback_languages());
    if ('1' !== ($target_info['known'] ?? '0')) {
        aitmt_fallback_log_event('locale', 'Blocked provider request for an unknown target locale.', array(
            'target_language' => sanitize_text_field((string) $target_language),
        ));
        return new WP_Error('aitmt_unknown_target_language', __('The target language is not recognized. Select a supported language before translating.', 'ait-multilingual-translate'));
    }

    $provider = aitmt_fallback_active_provider();
    $deduped = aitmt_fallback_dedupe_segments((array) $segments);
    $segments_for_provider = $deduped['segments'];
    $source_type = isset($context['source_type']) ? aitmt_fallback_normalize_source_type((string) $context['source_type']) : 'provider';
    $source_type = 'mixed' === ($context['source_type'] ?? '') ? 'mixed' : ('' === $source_type ? 'provider' : $source_type);
    $batch_id = isset($context['batch_id']) ? sanitize_key((string) $context['batch_id']) : '';
    $cooldown = aitmt_fallback_provider_cooldown_remaining($provider);
    if (empty($context['connection_test']) && !in_array($target_language, aitmt_fallback_queue_targets(), true)) {
        return new WP_Error('aitmt_disabled_target', __('Target language is disabled.', 'ait-multilingual-translate'));
    }

    if (empty($segments_for_provider)) {
        return array();
    }

    if ($cooldown > 0) {
        $error = new WP_Error(
            'aitmt_provider_cooldown',
            sprintf('Provider cooldown is active for %d more second(s) after a quota or rate-limit error.', $cooldown),
            array('status' => 429)
        );
        aitmt_fallback_provider_request_log($provider, $source_language, $target_language, $segments_for_provider, 'blocked', $error->get_error_message(), $batch_id, $source_type);

        return $error;
    }

    $adapter = AITMT_Provider_Registry::get($provider);
    if (!$adapter) {
        return new WP_Error('aitmt_provider_unavailable', __('The selected translation provider is not available.', 'ait-multilingual-translate'));
    }
    if (in_array('api_key', $adapter->get_credential_fields(), true) && '' === trim(aitmt_fallback_provider_key($provider))) {
        return new WP_Error('aitmt_missing_provider_key', __('Configure the provider API key before translating.', 'ait-multilingual-translate'));
    }
    if ('mymemory' === $provider && (count($segments_for_provider) !== 1 || !AITMT_MyMemory::accepts(reset($segments_for_provider)))) {
        return new WP_Error('aitmt_mm_size', AITMT_MyMemory::limit_message());
    }
    $quota_check = aitmt_fallback_provider_quota_check($provider, $segments_for_provider);
    if (!is_wp_error($quota_check)) {
        $quota_check = AITMT_Dispatch_Budget::reserve($provider, $segments_for_provider);
    }
    if (is_wp_error($quota_check)) {
        aitmt_fallback_provider_request_log($provider, $source_language, $target_language, $segments_for_provider, 'blocked', $quota_check->get_error_message(), $batch_id, $source_type);

        return $quota_check;
    }
    if (!empty($context['before_dispatch'])) {
        $claimed = call_user_func($context['before_dispatch']);
        if (is_wp_error($claimed)) {
            return $claimed;
        }
    }
    $result = $adapter->translate_batch($segments_for_provider, $source_language, $target_language);

    $rejected = array();
    if (!is_wp_error($result)) {
        foreach ((array) $result as $source_hash => $translated_text) {
            $reason = AITMT_Locales::review_reason($segments_for_provider[$source_hash] ?? '', $translated_text, $target_language);
            if ($reason !== '') {
                if (isset($context['on_review'])) {
                    $rejected[$source_hash] = array($reason, aitmt_fallback_text_length($translated_text));
                    unset($result[$source_hash]);
                    continue;
                }
                $result = new WP_Error(
                    'aitmt_wrong_target_language',
                    sprintf(
                        /* translators: %s: requested target locale. */
                        __('The provider response does not appear to use the requested target language (%s). The translation was not saved.', 'ait-multilingual-translate'),
                        $target_info['api_locale']
                    )
                );
                break;
            }
        }
    }

    if (!is_wp_error($result)) {
        foreach (aitmt_fallback_restore_deduped_translations($rejected, $deduped['map']) as $hash => $detail) {
            $context['on_review']($hash, $detail);
        }
        $result = aitmt_fallback_restore_deduped_translations((array) $result, $deduped['map']);
        aitmt_fallback_provider_request_log($provider, $source_language, $target_language, $segments_for_provider, $rejected ? 'partial' : 'success',
            $rejected ? sprintf('Accepted %d, review %d · %s', count($result), count($rejected), implode(', ',array_unique(array_column($rejected,0)))) : '',
            $batch_id, $source_type);
        aitmt_fallback_provider_stats_record(
            $provider,
            array(
                'requests' => 1,
                'input_tokens' => aitmt_fallback_estimate_tokens_for_segments($segments_for_provider),
                'output_tokens' => aitmt_fallback_estimate_tokens_for_segments($result),
                'duplicate_skipped' => $deduped['duplicate_skipped'],
                'model' => aitmt_fallback_provider_model($provider),
            )
        );
    } else {
        aitmt_fallback_provider_request_log($provider, $source_language, $target_language, $segments_for_provider, 'error', $result->get_error_message(), $batch_id, $source_type);
        aitmt_fallback_provider_stats_record(
            $provider,
            array(
                'requests' => 1,
                'input_tokens' => aitmt_fallback_estimate_tokens_for_segments($segments_for_provider),
                'output_tokens' => 0,
                'duplicate_skipped' => $deduped['duplicate_skipped'],
                'model' => aitmt_fallback_provider_model($provider),
            )
        );
    }

    return $result;
}

function aitmt_fallback_dedupe_segments($segments)
{
    $unique = array();
    $lookup = array();
    $map = array();
    $duplicate_skipped = 0;

    foreach ((array) $segments as $hash => $text) {
        $hash = (string) $hash;
        $text = (string) $text;
        $dedupe_key = md5($text);

        if (isset($lookup[$dedupe_key])) {
            $map[$hash] = $lookup[$dedupe_key];
            $duplicate_skipped++;
            continue;
        }

        $lookup[$dedupe_key] = $hash;
        $unique[$hash] = $text;
    }

    return array(
        'segments' => $unique,
        'map' => $map,
        'duplicate_skipped' => $duplicate_skipped,
    );
}

function aitmt_fallback_restore_deduped_translations($translations, $map)
{
    foreach ((array) $map as $hash => $source_hash) {
        if (isset($translations[$source_hash])) {
            $translations[$hash] = $translations[$source_hash];
        }
    }

    return $translations;
}

function aitmt_fallback_provider_char_count($segments)
{
    $total = 0;

    foreach ((array) $segments as $text) {
        $text = (string) $text;
        $total += function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen(preg_replace('/[\x80-\xBF]/', '', $text));
    }

    return $total;
}

function aitmt_fallback_provider_usage()
{
    $usage = get_option('aitmt_provider_usage', array());

    return is_array($usage) ? $usage : array();
}

function aitmt_fallback_provider_stats()
{
    $stats = get_option('aitmt_provider_stats', array());

    return is_array($stats) ? $stats : array();
}

function aitmt_fallback_provider_stats_for($provider = '')
{
    $provider = $provider ? sanitize_key($provider) : aitmt_fallback_active_provider();
    $stats = aitmt_fallback_provider_stats();

    return isset($stats[$provider]) && is_array($stats[$provider]) ? $stats[$provider] : array();
}

function aitmt_fallback_provider_stats_record($provider, $data)
{
    $provider = sanitize_key((string) $provider);
    if ('' === $provider) {
        return;
    }

    $stats = aitmt_fallback_provider_stats();
    $current = isset($stats[$provider]) && is_array($stats[$provider]) ? $stats[$provider] : array();
    $input_tokens = isset($data['input_tokens']) ? absint($data['input_tokens']) : 0;
    $output_tokens = isset($data['output_tokens']) ? absint($data['output_tokens']) : 0;
    $estimated_cost = aitmt_fallback_estimate_provider_cost($provider, isset($data['model']) ? (string) $data['model'] : '', $input_tokens, $output_tokens);

    $stats[$provider] = array(
        'requests' => absint($current['requests'] ?? 0) + absint($data['requests'] ?? 0),
        'input_tokens' => absint($current['input_tokens'] ?? 0) + $input_tokens,
        'output_tokens' => absint($current['output_tokens'] ?? 0) + $output_tokens,
        'estimated_cost' => (float) ($current['estimated_cost'] ?? 0) + $estimated_cost,
        'cache_hits' => absint($current['cache_hits'] ?? 0) + absint($data['cache_hits'] ?? 0),
        'duplicate_skipped' => absint($current['duplicate_skipped'] ?? 0) + absint($data['duplicate_skipped'] ?? 0),
        'last_provider' => $provider,
        'last_model' => isset($data['model']) ? sanitize_text_field((string) $data['model']) : (string) ($current['last_model'] ?? ''),
        'updated_at' => current_time('mysql'),
    );

    update_option('aitmt_provider_stats', $stats, false);
}

function aitmt_fallback_provider_stats_record_cache_hits($provider, $count)
{
    $count = absint($count);
    if ($count < 1) {
        return;
    }

    aitmt_fallback_provider_stats_record(
        $provider,
        array(
            'requests' => 0,
            'input_tokens' => 0,
            'output_tokens' => 0,
            'cache_hits' => $count,
            'duplicate_skipped' => 0,
            'model' => aitmt_fallback_provider_model($provider),
        )
    );
}

function aitmt_fallback_estimate_tokens_for_segments($segments)
{
    $chars = aitmt_fallback_provider_char_count((array) $segments);

    return (int) ceil($chars / 4);
}

function aitmt_fallback_estimate_provider_cost($provider, $model, $input_tokens, $output_tokens)
{
    $provider = sanitize_key((string) $provider);
    $model = strtolower((string) $model);
    $rates = array(
        'openai' => array('input' => 0.15, 'output' => 0.60),
        'gemini' => array('input' => 0.10, 'output' => 0.40),
        'grok' => array('input' => 0.30, 'output' => 0.50),
    );

    if ('openai' === $provider && false !== strpos($model, 'gpt-4o') && false === strpos($model, 'mini')) {
        $rates[$provider] = array('input' => 2.50, 'output' => 10.00);
    }

    if (!isset($rates[$provider])) {
        return 0.0;
    }

    return (($input_tokens / 1000000) * $rates[$provider]['input']) + (($output_tokens / 1000000) * $rates[$provider]['output']);
}

function aitmt_fallback_provider_usage_key($provider, $period)
{
    return sanitize_key($provider) . '_' . $period;
}

function aitmt_fallback_provider_chars_used($provider, $period)
{
    $usage = aitmt_fallback_provider_usage();
    $key = aitmt_fallback_provider_usage_key($provider, $period);

    return absint($usage[$key] ?? 0) + AITMT_Dispatch_Budget::characters($provider, $period);
}

function aitmt_fallback_provider_quota_check($provider, $segments)
{
    $options = aitmt_fallback_options();
    $chars = aitmt_fallback_provider_char_count($segments);
    $cost_limit = isset($options['estimated_cost_limit']) ? (float) $options['estimated_cost_limit'] : 0.0;
    if ($cost_limit > 0) {
        $estimated_tokens = aitmt_fallback_estimate_tokens_for_segments($segments);
        $estimated_cost = 'google_translate' === $provider ? aitmt_fallback_google_translation_cost_estimate($chars)
            : aitmt_fallback_estimate_provider_cost($provider, aitmt_fallback_provider_model($provider), $estimated_tokens, $estimated_tokens);
        if ($estimated_cost > $cost_limit) {
            return new WP_Error(
                'aitmt_estimated_cost_limit',
                sprintf('Estimated cost limit reached for %s. Estimated request cost is %.6f and the configured limit is %.6f.', aitmt_fallback_provider_label($provider), $estimated_cost, $cost_limit),
                array('status' => 429)
            );
        }
    }

    return true;
}


function aitmt_fallback_provider_request_log($provider, $source_language, $target_language, $segments, $status, $error = '', $batch_id = '', $source_type = 'provider')
{
    $entry = array(
        'created_at' => current_time('mysql', true),
        'provider' => sanitize_key((string) $provider),
        'source_type' => sanitize_key((string) $source_type),
        'source_language' => aitmt_fallback_normalize_language($source_language),
        'target_language' => aitmt_fallback_normalize_language($target_language),
        'characters' => aitmt_fallback_provider_char_count((array) $segments),
        'tokens' => aitmt_fallback_estimate_tokens_for_segments((array) $segments),
        'batch_id' => sanitize_key((string) $batch_id),
        'status' => sanitize_key((string) $status),
        'error' => '' === $error ? '' : substr(aitmt_fallback_redact_sensitive_text(wp_strip_all_tags((string) $error)), 0, 300),
    );

    $entries = get_option('aitmt_provider_request_log', array());
    $entries = is_array($entries) ? $entries : array();
    array_unshift($entries, $entry);
    $entries = array_slice($entries, 0, 500);
    update_option('aitmt_provider_request_log', $entries, false);
}

function aitmt_fallback_provider_request_log_entries()
{
    $entries = get_option('aitmt_provider_request_log', array());

    return is_array($entries) ? $entries : array();
}

function aitmt_fallback_provider_request_log_summary()
{
    $summary = array(
        'today' => 0,
        'month' => 0,
        'success' => 0,
        'partial' => 0,
        'blocked' => 0,
        'error' => 0,
    );
    $today = gmdate('Y-m-d');
    $month = gmdate('Y-m');

    $provider = aitmt_fallback_active_provider();
    foreach (aitmt_fallback_provider_request_log_entries() as $entry) {
        $created_at = isset($entry['created_at']) ? (string) $entry['created_at'] : '';
        $characters = isset($entry['characters']) ? absint($entry['characters']) : 0;
        $status = isset($entry['status']) ? sanitize_key((string) $entry['status']) : '';

        if (($entry['provider'] ?? '') !== $provider) { continue; }
        if ('blocked' !== $status && 0 === strpos($created_at, $today)) {
            $summary['today'] += $characters;
        }

        if ('blocked' !== $status && 0 === strpos($created_at, $month)) {
            $summary['month'] += $characters;
        }

        if (isset($summary[$status])) {
            $summary[$status]++;
        }
    }

    return $summary;
}
function aitmt_fallback_provider_cooldown_key($provider)
{
    return 'aitmt_provider_cooldown_' . sanitize_key($provider);
}

function aitmt_fallback_provider_cooldown_remaining($provider = '')
{
    $provider = $provider ? sanitize_key($provider) : aitmt_fallback_active_provider();
    $until = (int) get_transient(aitmt_fallback_provider_cooldown_key($provider));

    return max(0, $until - time());
}

function aitmt_fallback_set_provider_cooldown($provider, $seconds)
{
    $provider = $provider ? sanitize_key($provider) : aitmt_fallback_active_provider();
    $seconds = max(60, min(DAY_IN_SECONDS, absint($seconds)));
    set_transient(aitmt_fallback_provider_cooldown_key($provider), time() + $seconds, $seconds);
}

function aitmt_fallback_normalize_language($language)
{
    return AITMT_Locales::normalize($language);
}

/**
 * Explain rejected exclusion selectors without allowing them to affect pages.
 */
function aitmt_fallback_invalid_selector_notice()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $invalid = get_option('aitmt_invalid_runtime_selectors', array());
    if (empty($invalid) || !is_array($invalid)) {
        return;
    }

    $items = implode(', ', array_map('sanitize_text_field', $invalid));
    ?>
    <div class="notice notice-error">
        <p>
            <?php
            echo esc_html(
                sprintf(
                    /* translators: %s: rejected CSS selectors. */
                    __('These exclusion selectors are invalid and were not saved: %s', 'ait-multilingual-translate'),
                    $items
                )
            );
            ?>
        </p>
    </div>
    <?php
}

function aitmt_fallback_source_language()
{
    $options = aitmt_fallback_options();

    if (!empty($options['source_language'])) {
        return aitmt_fallback_normalize_language($options['source_language']);
    }

    $locale = (string) get_option('WPLANG', '');

    if ('' === $locale) {
        $locale = 'en_US';
    }

    return aitmt_fallback_normalize_language($locale);
}

function aitmt_fallback_default_frontend_language()
{
    $options = aitmt_fallback_options();
    $language = empty($options['default_frontend_language'])
        ? aitmt_fallback_source_language()
        : aitmt_fallback_normalize_language((string) $options['default_frontend_language']);

    return $language ?: aitmt_fallback_source_language();
}

function aitmt_fallback_enabled_languages()
{
    $options = aitmt_fallback_options();
    $languages = array_merge(
        array(aitmt_fallback_source_language(), aitmt_fallback_default_frontend_language()),
        (array) $options['enabled_languages']
    );
    $languages = array_map('aitmt_fallback_normalize_language', $languages);

    return array_values(array_unique(array_filter($languages)));
}

function aitmt_fallback_current_language()
{
    if (AITMT_Storefront::cart_language() !== '') { return AITMT_Storefront::cart_language(); }
    $enabled = aitmt_fallback_enabled_languages();
    $default_language = aitmt_fallback_default_frontend_language();

    $requested_language = aitmt_fallback_requested_language();
    if ($requested_language && in_array($requested_language, $enabled, true)) {
        return $requested_language;
    }

    if (!empty($_COOKIE['aitmt_language'])) {
        $cookie_language = aitmt_fallback_normalize_language(sanitize_key(wp_unslash((string) $_COOKIE['aitmt_language'])));
        if ($cookie_language && in_array($cookie_language, $enabled, true)) {
            return $cookie_language;
        }
    }

    return $default_language;
}

function aitmt_fallback_requested_language()
{
    $enabled = aitmt_fallback_enabled_languages();

    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Public language switching is a read-only GET action.
    if (isset($_GET['lang'])) {
        $language = aitmt_fallback_normalize_language(sanitize_key(wp_unslash((string) $_GET['lang'])));
        if (in_array($language, $enabled, true)) {
            return $language;
        }
    }
    // phpcs:enable WordPress.Security.NonceVerification.Recommended

    if (!empty($GLOBALS['aitmt_request_language'])) {
        $language = aitmt_fallback_normalize_language((string) $GLOBALS['aitmt_request_language']);
        if (in_array($language, $enabled, true)) {
            return $language;
        }
    }

    $rewrite_language = get_query_var('aitmt_lang');
    if ($rewrite_language) {
        $language = aitmt_fallback_normalize_language((string) $rewrite_language);
        if (in_array($language, $enabled, true)) {
            return $language;
        }
    }

    $path_language = aitmt_fallback_language_from_path();
    if ($path_language && in_array($path_language, $enabled, true)) {
        return $path_language;
    }

    return '';
}

function aitmt_fallback_remember_language()
{
    if (isset($_SERVER['HTTP_X_AITMT_SCAN'])) { return; }
    if (is_admin() || wp_doing_ajax()) {
        return;
    }

    $language = aitmt_fallback_requested_language();
    if (!$language || !in_array($language, aitmt_fallback_enabled_languages(), true)) {
        return;
    }

    $path = defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/';
    $domain = defined('COOKIE_DOMAIN') ? COOKIE_DOMAIN : '';
    setcookie('aitmt_language', $language, time() + MONTH_IN_SECONDS, $path, $domain, is_ssl(), true);
    $_COOKIE['aitmt_language'] = $language;
}

function aitmt_fallback_language_from_path()
{
    if (!empty($GLOBALS['aitmt_path_language'])) {
        return aitmt_fallback_normalize_language((string) $GLOBALS['aitmt_path_language']);
    }

    $request_uri = aitmt_fallback_request_uri(true);
    $path = (string) wp_parse_url($request_uri, PHP_URL_PATH);
    $home_path = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
    $relative = aitmt_fallback_strip_home_path($path, $home_path);
    $segments = array_values(array_filter(explode('/', trim($relative, '/'))));
    $language = isset($segments[0]) ? aitmt_fallback_normalize_language($segments[0]) : '';

    return $language && in_array($language, aitmt_fallback_enabled_languages(), true) ? $language : '';
}

function aitmt_fallback_language_url($language)
{
    if (AITMT_Storefront::sensitive_url(aitmt_fallback_request_uri(true))) {
        // Never clone an order credential or a nonce into alternate language links.
        return aitmt_fallback_apply_language_to_url(home_url('/'), $language);
    }
    $language = aitmt_fallback_normalize_language($language);
    $options = aitmt_fallback_options();
    $default_language = aitmt_fallback_default_frontend_language();
    $current = aitmt_fallback_current_language();
    $request_uri = aitmt_fallback_request_uri(true);
    $path = (string) wp_parse_url($request_uri, PHP_URL_PATH);
    $query = (string) wp_parse_url($request_uri, PHP_URL_QUERY);
    $query_args = array();

    if ('' !== $query) {
        wp_parse_str($query, $query_args);
    }

    unset($query_args['lang']);

    if ('query' === $options['url_mode'] || !file_exists(AITMT_PLUGIN_DIR . 'includes/class-aitmt-activator.php')) {
        $relative = trim(aitmt_fallback_strip_home_path($path, (string) wp_parse_url(home_url('/'), PHP_URL_PATH)), '/');
        $segments = aitmt_fallback_strip_language_segment(array_values(array_filter(explode('/', $relative))));
        $base_url = home_url(empty($segments) ? '/' : trailingslashit(implode('/', $segments)));
        if ($language !== $default_language || '1' !== $options['hide_default_language'] || $current !== $default_language) {
            $query_args['lang'] = $language;
        }

        return add_query_arg($query_args, $base_url);
    }

    $home_path = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
    $relative = trim(aitmt_fallback_strip_home_path($path, $home_path), '/');
    $segments = aitmt_fallback_strip_language_segment(array_values(array_filter(explode('/', $relative))));

    if (empty($segments)) {
        if ($language !== $default_language || '1' !== $options['hide_default_language'] || $current !== $default_language) {
            $query_args['lang'] = $language;
        }

        return add_query_arg($query_args, home_url('/'));
    }

    if ($language !== $default_language || '1' !== $options['hide_default_language']) {
        array_unshift($segments, $language);
    } elseif ($current !== $default_language) {
        $query_args['lang'] = $language;
    }

    $new_path = implode('/', $segments);
    $url = home_url($new_path ? trailingslashit($new_path) : '/');

    return add_query_arg($query_args, $url);
}

function aitmt_fallback_strip_language_segment($segments)
{
    $segments = array_values((array) $segments);
    $all_languages = aitmt_fallback_enabled_languages();

    while (isset($segments[0]) && in_array(aitmt_fallback_normalize_language($segments[0]), $all_languages, true)) {
        array_shift($segments);
        $segments = array_values($segments);
    }

    return array_values($segments);
}

function aitmt_fallback_apply_language_to_url($url, $language)
{
    if (AITMT_Storefront::sensitive_url($url)) { return $url; }
    $url = trim(html_entity_decode((string) $url, ENT_QUOTES, 'UTF-8'));

    if ('' === $url || '#' === $url || 0 === strpos($url, '#')) {
        return $url;
    }

    if (preg_match('/^(mailto|tel|sms|javascript|data):/i', $url)) {
        return $url;
    }

    $language = aitmt_fallback_normalize_language($language);
    if (!$language || !in_array($language, aitmt_fallback_enabled_languages(), true)) {
        return $url;
    }

    $parts = wp_parse_url($url);
    if (false === $parts) {
        return $url;
    }

    $home_parts = wp_parse_url(home_url('/'));
    $home_host = isset($home_parts['host']) ? strtolower($home_parts['host']) : '';
    $url_host = isset($parts['host']) ? strtolower($parts['host']) : '';

    if ($url_host && $home_host && $url_host !== $home_host) {
        return $url;
    }

    $path = isset($parts['path']) ? $parts['path'] : '/';
    if (isset($url[0]) && '?' === $url[0]) {
        $path = (string) wp_parse_url(aitmt_fallback_request_uri(true), PHP_URL_PATH);
    }
    if ('' === $path) {
        $path = '/';
    }

    if (isset($parts['scheme']) && !in_array(strtolower($parts['scheme']), array('http', 'https'), true)) {
        return $url;
    }

    $home_path = isset($home_parts['path']) ? $home_parts['path'] : '/';
    $relative = trim(aitmt_fallback_strip_home_path($path, $home_path), '/');

    if (preg_match('/\.(jpg|jpeg|png|gif|webp|svg|css|js|json|xml|pdf|zip|rar|7z|mp4|mp3|woff|woff2|ttf|eot)$/i', $relative)) {
        return $url;
    }

    if (0 === strpos($relative, 'wp-admin') || 0 === strpos($relative, 'wp-login.php') || 0 === strpos($relative, 'wp-content') || 0 === strpos($relative, 'wp-includes')) {
        return $url;
    }

    $query_args = array();
    if (!empty($parts['query'])) {
        wp_parse_str($parts['query'], $query_args);
    }
    unset($query_args['lang']);

    $fragment = empty($parts['fragment']) ? '' : '#' . $parts['fragment'];
    $options = aitmt_fallback_options();
    $default_language = aitmt_fallback_default_frontend_language();
    $segments = aitmt_fallback_strip_language_segment(array_values(array_filter(explode('/', $relative))));

    if ('query' === $options['url_mode'] || empty($segments)) {
        $base_url = home_url(empty($segments) ? '/' : trailingslashit(implode('/', $segments)));
        if ($language !== $default_language || '1' !== $options['hide_default_language']) {
            $query_args['lang'] = $language;
        }

        return add_query_arg($query_args, $base_url) . $fragment;
    }

    if ($language !== $default_language || '1' !== $options['hide_default_language']) {
        array_unshift($segments, $language);
    }

    $translated_url = home_url(trailingslashit(implode('/', $segments)));

    return add_query_arg($query_args, $translated_url) . $fragment;
}

function aitmt_fallback_strip_home_path($path, $home_path)
{
    $home_path = '/' . trim((string) $home_path, '/');

    if ('/' === $home_path) {
        return '/' . ltrim((string) $path, '/');
    }

    if (0 === strpos((string) $path, $home_path)) {
        return '/' . ltrim(substr((string) $path, strlen($home_path)), '/');
    }

    return '/' . ltrim((string) $path, '/');
}

function aitmt_fallback_shortcode($atts = array())
{
    $options = aitmt_fallback_options();
    $atts = shortcode_atts(
        array(
            'style' => $options['selector_style'],
        ),
        is_array($atts) ? $atts : array(),
        'aitmt_language_switcher'
    );

    return aitmt_fallback_render_switcher((string) $atts['style']);
}

function aitmt_fallback_render_header_switcher()
{
    $options = aitmt_fallback_options();
    if ('1' !== $options['selector_header']) {
        return;
    }

    echo '<div class="aitmt-fallback-switcher-wrap aitmt-fallback-switcher-header notranslate" data-aitmt-no-translate="1" translate="no">';
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Switcher HTML is generated internally with escaped URLs, labels, and attributes.
    echo wp_kses(aitmt_fallback_render_switcher($options['selector_style']), aitmt_fallback_allowed_switcher_html());
    echo '</div>';
}

function aitmt_fallback_render_footer_switcher()
{
    $options = aitmt_fallback_options();
    if ('1' !== $options['selector_footer']) {
        return;
    }

    echo '<div class="aitmt-fallback-switcher-wrap aitmt-fallback-switcher-footer notranslate" data-aitmt-no-translate="1" translate="no">';
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Switcher HTML is generated internally with escaped URLs, labels, and attributes.
    echo wp_kses(aitmt_fallback_render_switcher($options['selector_style']), aitmt_fallback_allowed_switcher_html());
    echo '</div>';
}

function aitmt_fallback_boolish($value, $default = false)
{
    if (null === $value) {
        return (bool) $default;
    }

    if (is_bool($value)) {
        return $value;
    }

    $value = strtolower(trim((string) $value));
    if (in_array($value, array('1', 'true', 'yes', 'on'), true)) {
        return true;
    }

    if (in_array($value, array('0', 'false', 'no', 'off'), true)) {
        return false;
    }

    return (bool) $default;
}

function aitmt_fallback_switcher_default_display_args()
{
    $options = aitmt_fallback_options();

    return array(
        'show_flags' => '1' === (string) $options['selector_show_flags'],
        'show_names' => '1' === (string) $options['selector_show_names'],
        'show_codes' => '1' === (string) $options['selector_show_codes'],
        'show_current' => true,
        'hide_current' => false,
        'orientation' => 'horizontal',
        'open_current_page' => true,
    );
}

function aitmt_fallback_normalize_switcher_display_args($args = array())
{
    $args = is_array($args) ? $args : array();
    $display = wp_parse_args($args, aitmt_fallback_switcher_default_display_args());

    $display['show_flags'] = aitmt_fallback_boolish($display['show_flags']);
    $display['show_names'] = aitmt_fallback_boolish($display['show_names']);
    $display['show_codes'] = aitmt_fallback_boolish($display['show_codes']);
    $display['show_current'] = aitmt_fallback_boolish($display['show_current'], true);
    $display['hide_current'] = aitmt_fallback_boolish($display['hide_current']);
    $display['open_current_page'] = aitmt_fallback_boolish($display['open_current_page'], true);
    $display['orientation'] = in_array((string) $display['orientation'], array('horizontal', 'vertical'), true) ? (string) $display['orientation'] : 'horizontal';

    if (!$display['show_flags'] && !$display['show_names'] && !$display['show_codes']) {
        $display['show_codes'] = true;
    }

    return $display;
}

function aitmt_fallback_switcher_display_for_layout($layout, $display)
{
    $display = aitmt_fallback_normalize_switcher_display_args($display);

    if ('flags_only' === $layout) {
        $display['show_flags'] = true;
        $display['show_names'] = false;
        $display['show_codes'] = false;
    } elseif ('flags_name' === $layout) {
        $display['show_flags'] = true;
        $display['show_names'] = true;
    } elseif ('name_only' === $layout) {
        $display['show_flags'] = false;
        $display['show_names'] = true;
        $display['show_codes'] = false;
    }

    return $display;
}

function aitmt_fallback_render_switcher($style = '', $display_args = array())
{
    $languages = aitmt_fallback_enabled_languages();
    if (count($languages) < 2) {
        return '';
    }

    $options = aitmt_fallback_options();
    $style = sanitize_key($style ? $style : $options['selector_style']);
    $style = in_array($style, array('dropdown', 'list', 'buttons', 'flags_only', 'flags_name', 'name_only'), true) ? $style : 'dropdown';
    $display_args = aitmt_fallback_switcher_display_for_layout($style, $display_args);
    $current = aitmt_fallback_current_language();
    $visible_languages = array();

    foreach ($languages as $language) {
        if ($language === $current && ($display_args['hide_current'] || !$display_args['show_current'])) {
            continue;
        }

        $visible_languages[] = $language;
    }

    if (empty($visible_languages) && in_array($current, $languages, true)) {
        $visible_languages[] = $current;
    }

    if ('dropdown' !== $style) {
        $classes = array(
            'aitmt-fallback-switcher',
            'aitmt-fallback-switcher-list',
            'aitmt-switcher-layout-' . $style,
            'aitmt-switcher-orientation-' . $display_args['orientation'],
        );
        $classes[] = 'notranslate';
        $output = '<nav class="' . esc_attr(implode(' ', $classes)) . '" aria-label="' . esc_attr__('Language switcher', 'ait-multilingual-translate') . '" data-aitmt-no-translate="1" translate="no">';
        foreach ($visible_languages as $language) {
            $classes = array('aitmt-fallback-switcher-link');
            if ($language === $current) {
                $classes[] = 'is-current';
            }

            $output .= sprintf(
                '<a class="%1$s" href="%2$s" hreflang="%3$s" lang="%3$s" data-aitmt-no-translate="1" translate="no" %4$s aria-label="%5$s">%6$s</a>',
                esc_attr(implode(' ', $classes)),
                esc_url(aitmt_fallback_language_url($language)),
                esc_attr($language),
                $language === $current ? 'aria-current="true"' : '',
                esc_attr(aitmt_fallback_language_accessible_label($language)),
                aitmt_fallback_language_html_for_display($language, $display_args)
            );
        }
        $output .= '</nav>';

        return $output;
    }

    $id = 'aitmt-fallback-switcher-' . wp_rand(1000, 999999);
    $output = '<details class="aitmt-fallback-switcher aitmt-fallback-switcher-dropdown aitmt-switcher-layout-dropdown aitmt-custom-dropdown notranslate" data-aitmt-no-translate="1" translate="no">';
    $output .= '<summary class="aitmt-fallback-switcher-dropdown-control" aria-label="' . esc_attr__('Select language', 'ait-multilingual-translate') . '">';
    $output .= aitmt_fallback_language_html_for_display($current, $display_args);
    $output .= '</summary>';
    $output .= '<div id="' . esc_attr($id) . '" class="aitmt-fallback-switcher-dropdown-menu" role="listbox">';

    foreach ($visible_languages as $language) {
        $classes = array('aitmt-fallback-switcher-dropdown-link');
        if ($language === $current) {
            $classes[] = 'is-current';
        }

        $output .= sprintf(
            '<a class="%1$s" href="%2$s" hreflang="%3$s" lang="%3$s" data-aitmt-no-translate="1" translate="no" %4$s aria-label="%5$s">%6$s</a>',
            esc_attr(implode(' ', $classes)),
            esc_url(aitmt_fallback_language_url($language)),
            esc_attr($language),
            $language === $current ? 'aria-current="true"' : '',
            esc_attr(aitmt_fallback_language_accessible_label($language)),
            aitmt_fallback_language_html_for_display($language, $display_args)
        );
    }

    $output .= '</div></details>';

    return $output;
}

function aitmt_fallback_register_widget()
{
    if (class_exists('WP_Widget') && class_exists('AITMT_Fallback_Switcher_Widget')) {
        register_widget('AITMT_Fallback_Switcher_Widget');
    }
}

if (class_exists('WP_Widget') && !class_exists('AITMT_Fallback_Switcher_Widget')) {
    class AITMT_Fallback_Switcher_Widget extends WP_Widget
    {
        public function __construct()
        {
            parent::__construct(
                'aitmt_fallback_switcher',
                __('AIT Multilingual Translate Switcher', 'ait-multilingual-translate'),
                array('description' => __('Display the AIT Multilingual Translate language switcher.', 'ait-multilingual-translate'))
            );
        }

        public function widget($args, $instance)
        {
            $style = isset($instance['style']) && 'list' === $instance['style'] ? 'list' : 'dropdown';
            $switcher = aitmt_fallback_render_switcher($style);

            if ('' === $switcher) {
                return;
            }

            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget wrapper is provided by WordPress/theme sidebars.
            echo isset($args['before_widget']) ? wp_kses_post($args['before_widget']) : '';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Switcher HTML is generated internally with escaped URLs, labels, and attributes.
            echo $switcher;
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Widget wrapper is provided by WordPress/theme sidebars.
            echo isset($args['after_widget']) ? wp_kses_post($args['after_widget']) : '';
        }

        public function form($instance)
        {
            $style = isset($instance['style']) && 'list' === $instance['style'] ? 'list' : 'dropdown';
            ?>
            <p>
                <label for="<?php echo esc_attr($this->get_field_id('style')); ?>"><?php esc_html_e('Style', 'ait-multilingual-translate'); ?></label>
                <select class="widefat" id="<?php echo esc_attr($this->get_field_id('style')); ?>" name="<?php echo esc_attr($this->get_field_name('style')); ?>">
                    <option value="dropdown" <?php selected($style, 'dropdown'); ?>><?php esc_html_e('Dropdown', 'ait-multilingual-translate'); ?></option>
                    <option value="list" <?php selected($style, 'list'); ?>><?php esc_html_e('List', 'ait-multilingual-translate'); ?></option>
                </select>
            </p>
            <?php
        }

        public function update($new_instance, $old_instance)
        {
            return array(
                'style' => isset($new_instance['style']) && 'list' === $new_instance['style'] ? 'list' : 'dropdown',
            );
        }
    }
}

function aitmt_fallback_register_elementor_widget_legacy()
{
    if (!did_action('elementor/widgets/register') && class_exists('\Elementor\Plugin')) {
        aitmt_fallback_register_elementor_widget(\Elementor\Plugin::instance()->widgets_manager);
    }
}

function aitmt_fallback_register_elementor_widget($widgets_manager)
{
    if (!$widgets_manager || !class_exists('\Elementor\Widget_Base') || !class_exists('\Elementor\Controls_Manager')) {
        return;
    }

    if (!class_exists('AITMT_Fallback_Elementor_Switcher_Widget')) {
        class AITMT_Fallback_Elementor_Switcher_Widget extends \Elementor\Widget_Base
        {
            public function get_name()
            {
                return 'aitmt_language_switcher';
            }

            public function get_title()
            {
                return __('AI Translate Language Switcher', 'ait-multilingual-translate');
            }

            public function get_icon()
            {
                return 'eicon-globe';
            }

            public function get_categories()
            {
                return array('general');
            }

            public function get_keywords()
            {
                return array('language', 'translate', 'translation', 'ai', 'wp ai');
            }

            protected function register_controls()
            {
                $this->start_controls_section(
                    'aitmt_content',
                    array('label' => __('Language Switcher', 'ait-multilingual-translate'))
                );

                $this->add_control(
                    'layout_type',
                    array(
                        'label' => __('Layout type', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::SELECT,
                        'default' => 'dropdown',
                        'options' => array(
                            'list' => __('List', 'ait-multilingual-translate'),
                            'dropdown' => __('Dropdown', 'ait-multilingual-translate'),
                            'buttons' => __('Buttons', 'ait-multilingual-translate'),
                            'flags_only' => __('Flags only', 'ait-multilingual-translate'),
                            'flags_name' => __('Flags + language name', 'ait-multilingual-translate'),
                            'name_only' => __('Language name only', 'ait-multilingual-translate'),
                        ),
                    )
                );

                $this->add_control(
                    'show_flags',
                    array(
                        'label' => __('Show flags', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::SWITCHER,
                        'label_on' => __('Yes', 'ait-multilingual-translate'),
                        'label_off' => __('No', 'ait-multilingual-translate'),
                        'return_value' => 'yes',
                        'default' => '',
                    )
                );

                $this->add_control(
                    'show_language_name',
                    array(
                        'label' => __('Show language name', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::SWITCHER,
                        'label_on' => __('Yes', 'ait-multilingual-translate'),
                        'label_off' => __('No', 'ait-multilingual-translate'),
                        'return_value' => 'yes',
                        'default' => 'yes',
                    )
                );

                $this->add_control(
                    'show_language_code',
                    array(
                        'label' => __('Show language code', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::SWITCHER,
                        'label_on' => __('Yes', 'ait-multilingual-translate'),
                        'label_off' => __('No', 'ait-multilingual-translate'),
                        'return_value' => 'yes',
                        'default' => '',
                    )
                );

                $this->add_control(
                    'show_current_language',
                    array(
                        'label' => __('Show current language', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::SWITCHER,
                        'label_on' => __('Yes', 'ait-multilingual-translate'),
                        'label_off' => __('No', 'ait-multilingual-translate'),
                        'return_value' => 'yes',
                        'default' => 'yes',
                    )
                );

                $this->add_control(
                    'hide_current_language',
                    array(
                        'label' => __('Hide current language', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::SWITCHER,
                        'label_on' => __('Yes', 'ait-multilingual-translate'),
                        'label_off' => __('No', 'ait-multilingual-translate'),
                        'return_value' => 'yes',
                        'default' => '',
                    )
                );

                $this->add_control(
                    'open_current_page',
                    array(
                        'label' => __('Open links in current page', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::SWITCHER,
                        'label_on' => __('Yes', 'ait-multilingual-translate'),
                        'label_off' => __('No', 'ait-multilingual-translate'),
                        'return_value' => 'yes',
                        'default' => 'yes',
                    )
                );

                $this->add_control(
                    'orientation',
                    array(
                        'label' => __('Orientation', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::SELECT,
                        'default' => 'horizontal',
                        'options' => array(
                            'horizontal' => __('Horizontal', 'ait-multilingual-translate'),
                            'vertical' => __('Vertical', 'ait-multilingual-translate'),
                        ),
                    )
                );

                $this->add_responsive_control(
                    'align',
                    array(
                        'label' => __('Alignment', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::CHOOSE,
                        'default' => 'left',
                        'options' => array(
                            'left' => array('title' => __('Left', 'ait-multilingual-translate'), 'icon' => 'eicon-text-align-left'),
                            'center' => array('title' => __('Center', 'ait-multilingual-translate'), 'icon' => 'eicon-text-align-center'),
                            'right' => array('title' => __('Right', 'ait-multilingual-translate'), 'icon' => 'eicon-text-align-right'),
                        ),
                        'selectors' => array(
                            '{{WRAPPER}} .aitmt-elementor-switcher' => 'text-align: {{VALUE}};',
                        ),
                    )
                );

                $this->end_controls_section();

                $this->start_controls_section(
                    'aitmt_style',
                    array(
                        'label' => __('Switcher Style', 'ait-multilingual-translate'),
                        'tab' => \Elementor\Controls_Manager::TAB_STYLE,
                    )
                );

                if (class_exists('\Elementor\Group_Control_Typography')) {
                    $this->add_group_control(
                        \Elementor\Group_Control_Typography::get_type(),
                        array(
                            'name' => 'typography',
                            'selector' => '{{WRAPPER}} .aitmt-fallback-switcher, {{WRAPPER}} .aitmt-fallback-switcher-link',
                        )
                    );
                }

                $this->add_control(
                    'text_color',
                    array(
                        'label' => __('Text color', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => array(
                            '{{WRAPPER}} .aitmt-fallback-switcher, {{WRAPPER}} .aitmt-fallback-switcher-link' => 'color: {{VALUE}};',
                        ),
                    )
                );

                $this->add_control(
                    'hover_color',
                    array(
                        'label' => __('Hover color', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => array(
                            '{{WRAPPER}} .aitmt-fallback-switcher-link:hover, {{WRAPPER}} .aitmt-fallback-switcher-link:focus, {{WRAPPER}} .aitmt-fallback-switcher-dropdown:hover, {{WRAPPER}} .aitmt-fallback-switcher-dropdown:focus' => 'color: {{VALUE}};',
                        ),
                    )
                );

                $this->add_control(
                    'active_language_color',
                    array(
                        'label' => __('Active language color', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => array(
                            '{{WRAPPER}} .aitmt-fallback-switcher-link.is-current' => 'color: {{VALUE}};',
                        ),
                    )
                );

                $this->add_control(
                    'background_color',
                    array(
                        'label' => __('Background color', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => array(
                            '{{WRAPPER}} .aitmt-fallback-switcher-dropdown, {{WRAPPER}} .aitmt-fallback-switcher-link' => 'background-color: {{VALUE}};',
                        ),
                    )
                );

                $this->add_control(
                    'border_color',
                    array(
                        'label' => __('Border color', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => array(
                            '{{WRAPPER}} .aitmt-fallback-switcher-dropdown, {{WRAPPER}} .aitmt-fallback-switcher-link' => 'border-color: {{VALUE}};',
                        ),
                    )
                );

                $this->add_control(
                    'dropdown_background',
                    array(
                        'label' => __('Dropdown background', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::COLOR,
                        'selectors' => array(
                            '{{WRAPPER}} .aitmt-fallback-switcher-dropdown' => 'background-color: {{VALUE}};',
                        ),
                    )
                );

                $this->add_responsive_control(
                    'border_radius',
                    array(
                        'label' => __('Border radius', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::SLIDER,
                        'size_units' => array('px', '%'),
                        'range' => array(
                            'px' => array('min' => 0, 'max' => 40),
                            '%' => array('min' => 0, 'max' => 50),
                        ),
                        'selectors' => array(
                            '{{WRAPPER}} .aitmt-fallback-switcher-dropdown, {{WRAPPER}} .aitmt-fallback-switcher-link' => 'border-radius: {{SIZE}}{{UNIT}};',
                        ),
                    )
                );

                $this->add_responsive_control(
                    'padding',
                    array(
                        'label' => __('Padding', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::DIMENSIONS,
                        'size_units' => array('px', 'em', '%'),
                        'selectors' => array(
                            '{{WRAPPER}} .aitmt-fallback-switcher-dropdown, {{WRAPPER}} .aitmt-fallback-switcher-link' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                        ),
                    )
                );

                $this->add_responsive_control(
                    'gap',
                    array(
                        'label' => __('Gap between items', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::SLIDER,
                        'size_units' => array('px'),
                        'range' => array('px' => array('min' => 0, 'max' => 40)),
                        'selectors' => array(
                            '{{WRAPPER}} .aitmt-fallback-switcher-list' => 'gap: {{SIZE}}{{UNIT}};',
                        ),
                    )
                );

                $this->add_responsive_control(
                    'dropdown_width',
                    array(
                        'label' => __('Dropdown width', 'ait-multilingual-translate'),
                        'type' => \Elementor\Controls_Manager::SLIDER,
                        'size_units' => array('px', '%', 'em'),
                        'range' => array(
                            'px' => array('min' => 80, 'max' => 520),
                            '%' => array('min' => 10, 'max' => 100),
                            'em' => array('min' => 4, 'max' => 40),
                        ),
                        'selectors' => array(
                            '{{WRAPPER}} .aitmt-fallback-switcher-dropdown' => 'width: {{SIZE}}{{UNIT}};',
                        ),
                    )
                );

                if (class_exists('\Elementor\Group_Control_Box_Shadow')) {
                    $this->add_group_control(
                        \Elementor\Group_Control_Box_Shadow::get_type(),
                        array(
                            'name' => 'dropdown_shadow',
                            'label' => __('Dropdown shadow', 'ait-multilingual-translate'),
                            'selector' => '{{WRAPPER}} .aitmt-fallback-switcher-dropdown',
                        )
                    );
                }

                $this->end_controls_section();
            }

            protected function render()
            {
                $settings = $this->get_settings_for_display();
                $layout = isset($settings['layout_type']) ? sanitize_key((string) $settings['layout_type']) : (isset($settings['style']) ? sanitize_key((string) $settings['style']) : 'dropdown');
                $orientation = isset($settings['orientation']) && 'vertical' === $settings['orientation'] ? 'vertical' : 'horizontal';
                $align = isset($settings['align']) ? sanitize_key((string) $settings['align']) : 'left';

                $display = array(
                    'show_flags' => isset($settings['show_flags']) && 'yes' === $settings['show_flags'],
                    'show_names' => !isset($settings['show_language_name']) || 'yes' === $settings['show_language_name'],
                    'show_codes' => isset($settings['show_language_code']) && 'yes' === $settings['show_language_code'],
                    'show_current' => !isset($settings['show_current_language']) || 'yes' === $settings['show_current_language'],
                    'hide_current' => isset($settings['hide_current_language']) && 'yes' === $settings['hide_current_language'],
                    'open_current_page' => !isset($settings['open_current_page']) || 'yes' === $settings['open_current_page'],
                    'orientation' => $orientation,
                );

                echo '<div class="aitmt-elementor-switcher aitmt-elementor-align-' . esc_attr($align) . ' notranslate" data-aitmt-no-translate="1" translate="no">';
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Switcher HTML is generated internally with escaped URLs, labels, and attributes.
                echo wp_kses(aitmt_fallback_render_switcher($layout, $display), aitmt_fallback_allowed_switcher_html());
                echo '</div>';
            }
        }
    }

    if (method_exists($widgets_manager, 'register')) {
        $widgets_manager->register(new AITMT_Fallback_Elementor_Switcher_Widget());
    } elseif (method_exists($widgets_manager, 'register_widget_type')) {
        $widgets_manager->register_widget_type(new AITMT_Fallback_Elementor_Switcher_Widget());
    }
}

function aitmt_fallback_add_nav_menu_metabox()
{
    static $added = false;

    if ($added || !current_user_can('edit_theme_options')) {
        return;
    }

    $added = true;

    add_meta_box(
        'aitmt-language-switcher-menu',
        __('Language Switcher', 'ait-multilingual-translate'),
        'aitmt_fallback_nav_menu_metabox',
        'nav-menus',
        'side',
        'high'
    );
}

function aitmt_fallback_nav_menu_metabox()
{
    $languages = aitmt_fallback_languages();
    $enabled = aitmt_fallback_enabled_languages();
    ?>
    <div id="aitmt-language-switcher-menu-content" class="posttypediv aitmt-menu-metabox">
        <p class="description"><?php esc_html_e('Add the language switcher to a WordPress menu.', 'ait-multilingual-translate'); ?></p>
        <div class="aitmt-menu-metabox-options">
            <label><input type="checkbox" data-aitmt-menu-option="show-flag"> <?php esc_html_e('Show flag', 'ait-multilingual-translate'); ?></label>
            <label><input type="checkbox" data-aitmt-menu-option="show-name" checked> <?php esc_html_e('Show language name', 'ait-multilingual-translate'); ?></label>
            <label><input type="checkbox" data-aitmt-menu-option="show-code"> <?php esc_html_e('Show language code', 'ait-multilingual-translate'); ?></label>
            <label><input type="checkbox" data-aitmt-menu-option="hide-current"> <?php esc_html_e('Hide current language', 'ait-multilingual-translate'); ?></label>
            <fieldset>
                <legend class="screen-reader-text"><?php esc_html_e('Menu display mode', 'ait-multilingual-translate'); ?></legend>
                <label><input type="radio" name="aitmt_menu_display_mode" data-aitmt-menu-display value="list" checked> <?php esc_html_e('List mode', 'ait-multilingual-translate'); ?></label>
                <label><input type="radio" name="aitmt_menu_display_mode" data-aitmt-menu-display value="dropdown"> <?php esc_html_e('Dropdown mode', 'ait-multilingual-translate'); ?></label>
            </fieldset>
        </div>
        <div id="tabs-panel-aitmt-language-switcher" class="tabs-panel tabs-panel-active">
            <ul id="aitmt-language-switcher-checklist" class="categorychecklist form-no-clear">
                <?php aitmt_fallback_nav_menu_metabox_item(-91001, 'aitmt-current', __('Current language switcher', 'ait-multilingual-translate'), 'aitmt-menu-mode-current'); ?>
                <?php aitmt_fallback_nav_menu_metabox_item(-91002, 'aitmt-all', __('All enabled languages', 'ait-multilingual-translate'), 'aitmt-menu-mode-all'); ?>
                <?php foreach ($enabled as $index => $language) : ?>
                    <?php
                    $label = isset($languages[$language]) ? $languages[$language] : strtoupper($language);
                    /* translators: %s: Language name. */
                    aitmt_fallback_nav_menu_metabox_item(-91100 - (int) $index, 'aitmt-language-' . $language, sprintf(__('Specific language: %s', 'ait-multilingual-translate'), $label), 'aitmt-menu-mode-specific aitmt-menu-language-' . sanitize_html_class($language));
                    ?>
                <?php endforeach; ?>
            </ul>
        </div>
        <p class="button-controls wp-clearfix">
            <span class="add-to-menu">
                <input type="submit" class="button-secondary submit-add-to-menu right" value="<?php esc_attr_e('Add to Menu', 'ait-multilingual-translate'); ?>" name="add-aitmt-language-switcher-menu-item" id="submit-aitmt-language-switcher-menu">
                <span class="spinner"></span>
            </span>
        </p>
    </div>
    <?php
}

function aitmt_fallback_nav_menu_metabox_item($id, $object_id, $title, $mode_class)
{
    $classes = 'aitmt-menu-switcher ' . $mode_class . ' aitmt-menu-display-list aitmt-menu-show-name';
    ?>
    <li>
        <label class="menu-item-title">
            <input type="checkbox" class="menu-item-checkbox" name="menu-item[<?php echo esc_attr((string) $id); ?>][menu-item-object-id]" value="<?php echo esc_attr($object_id); ?>">
            <?php echo esc_html($title); ?>
        </label>
        <input type="hidden" name="menu-item[<?php echo esc_attr((string) $id); ?>][menu-item-db-id]" value="0">
        <input type="hidden" name="menu-item[<?php echo esc_attr((string) $id); ?>][menu-item-object]" value="custom">
        <input type="hidden" name="menu-item[<?php echo esc_attr((string) $id); ?>][menu-item-parent-id]" value="0">
        <input type="hidden" name="menu-item[<?php echo esc_attr((string) $id); ?>][menu-item-type]" value="custom">
        <input type="hidden" name="menu-item[<?php echo esc_attr((string) $id); ?>][menu-item-status]" value="publish">
        <input type="hidden" name="menu-item[<?php echo esc_attr((string) $id); ?>][menu-item-title]" value="<?php echo esc_attr($title); ?>">
        <input type="hidden" name="menu-item[<?php echo esc_attr((string) $id); ?>][menu-item-url]" value="#aitmt-language-switcher">
        <input type="hidden" class="aitmt-menu-item-classes" data-aitmt-base-classes="<?php echo esc_attr('aitmt-menu-switcher ' . $mode_class); ?>" name="menu-item[<?php echo esc_attr((string) $id); ?>][menu-item-classes]" value="<?php echo esc_attr($classes); ?>">
    </li>
    <?php
}

function aitmt_fallback_nav_menu_objects($items, $args)
{
    $items = is_array($items) ? $items : array();
    $expanded = array();
    $current = aitmt_fallback_current_language();
    $enabled = aitmt_fallback_enabled_languages();
    $sequence = 1;

    foreach ($items as $item) {
        $classes = array_filter(array_map('strval', (array) $item->classes));

        if (!in_array('aitmt-menu-switcher', $classes, true)) {
            $expanded[] = $item;
            continue;
        }

        $display = aitmt_fallback_nav_menu_display_from_classes($classes);
        $mode = aitmt_fallback_nav_menu_mode_from_classes($classes);
        $languages = array();

        if ('current' === $mode) {
            $languages = $enabled;
            $mode = 'all';
        } elseif ('specific' === $mode) {
            $specific = aitmt_fallback_nav_menu_language_from_classes($classes);
            $languages = $specific && in_array($specific, $enabled, true) ? array($specific) : array();
        } else {
            $languages = $enabled;
        }

        if (empty($languages)) {
            continue;
        }

        if ('all' === $mode && 'dropdown' === $display['menu_display']) {
            $parent = clone $item;
            $parent->title = aitmt_fallback_language_text_for_display($current, $display);
            $parent->url = '#';
            $parent->classes = array_values(array_unique(array_merge($classes, array('menu-item-has-children', 'aitmt-menu-switcher-dropdown-toggle'))));
            $expanded[] = $parent;

            foreach ($languages as $language) {
                if ($language === $current && $display['hide_current']) {
                    continue;
                }

                $expanded[] = aitmt_fallback_nav_menu_language_item($item, $language, $display, $sequence, (int) $parent->ID);
                $sequence++;
            }

            continue;
        }

        foreach ($languages as $language) {
            if ($language === $current && $display['hide_current'] && 'current' !== $mode) {
                continue;
            }

            $expanded[] = aitmt_fallback_nav_menu_language_item($item, $language, $display, $sequence, (int) $item->menu_item_parent);
            $sequence++;
        }
    }

    return $expanded;
}

function aitmt_fallback_nav_menu_display_from_classes($classes)
{
    $display = array(
        'show_flags' => in_array('aitmt-menu-show-flag', $classes, true),
        'show_names' => in_array('aitmt-menu-show-name', $classes, true),
        'show_codes' => in_array('aitmt-menu-show-code', $classes, true),
        'hide_current' => in_array('aitmt-menu-hide-current', $classes, true),
        'show_current' => !in_array('aitmt-menu-hide-current', $classes, true),
        'orientation' => 'horizontal',
        'open_current_page' => true,
        'menu_display' => in_array('aitmt-menu-display-dropdown', $classes, true) ? 'dropdown' : 'list',
    );

    if (!$display['show_flags'] && !$display['show_names'] && !$display['show_codes']) {
        $display['show_names'] = true;
    }

    return $display;
}

function aitmt_fallback_nav_menu_mode_from_classes($classes)
{
    if (in_array('aitmt-menu-mode-current', $classes, true)) {
        return 'current';
    }

    if (in_array('aitmt-menu-mode-specific', $classes, true)) {
        return 'specific';
    }

    return 'all';
}

function aitmt_fallback_nav_menu_language_from_classes($classes)
{
    foreach ($classes as $class) {
        if ('aitmt-menu-language-item' === (string) $class) {
            continue;
        }

        if (0 === strpos((string) $class, 'aitmt-menu-language-')) {
            return aitmt_fallback_normalize_language(substr((string) $class, strlen('aitmt-menu-language-')));
        }
    }

    return '';
}

function aitmt_fallback_nav_menu_language_item($source_item, $language, $display, $sequence, $parent_id)
{
    $item = clone $source_item;
    $current = aitmt_fallback_current_language();
    $classes = array_diff(array_map('strval', (array) $source_item->classes), array('aitmt-menu-switcher', 'aitmt-menu-mode-current', 'aitmt-menu-mode-all', 'aitmt-menu-mode-specific', 'aitmt-menu-display-list', 'aitmt-menu-display-dropdown'));

    $item->ID = (int) $source_item->ID + 900000 + (int) $sequence;
    $item->db_id = 0;
    $item->object_id = 0;
    $item->menu_item_parent = (int) $parent_id;
    $item->title = aitmt_fallback_language_text_for_display($language, $display);
    $item->url = aitmt_fallback_language_url($language);
    $item->target = '';
    $item->attr_title = '';
    $item->description = '';
    $item->classes = array_values(array_unique(array_merge($classes, array('aitmt-menu-language-item', 'aitmt-menu-language-' . sanitize_html_class($language)))));

    if ($language === $current) {
        $item->classes[] = 'aitmt-menu-current-language';
        $item->classes[] = 'current-menu-item';
    }

    return $item;
}

function aitmt_fallback_nav_menu_item_title($title, $item, $args = null, $depth = 0)
{
    if (!is_object($item)) {
        return $title;
    }

    $classes = array_filter(array_map('strval', isset($item->classes) ? (array) $item->classes : array()));
    $is_language_item = in_array('aitmt-menu-language-item', $classes, true);
    $is_dropdown_toggle = in_array('aitmt-menu-switcher-dropdown-toggle', $classes, true);

    if (!$is_language_item && !$is_dropdown_toggle) {
        return $title;
    }

    $display = aitmt_fallback_nav_menu_display_from_classes($classes);
    $language = $is_dropdown_toggle ? aitmt_fallback_current_language() : aitmt_fallback_nav_menu_language_from_classes($classes);

    if (!$language) {
        return $title;
    }

    return aitmt_fallback_language_html_for_display($language, $display);
}

function aitmt_fallback_nav_menu_link_attributes($atts, $item, $args = null, $depth = 0)
{
    if (!is_object($item)) {
        return $atts;
    }

    $classes = array_filter(array_map('strval', isset($item->classes) ? (array) $item->classes : array()));
    $is_language_item = in_array('aitmt-menu-language-item', $classes, true);
    $is_dropdown_toggle = in_array('aitmt-menu-switcher-dropdown-toggle', $classes, true);

    if (!$is_language_item && !$is_dropdown_toggle) {
        return $atts;
    }

    $existing_classes = isset($atts['class']) ? preg_split('/\s+/', trim((string) $atts['class'])) : array();
    $existing_classes = is_array($existing_classes) ? array_filter($existing_classes) : array();
    $existing_classes[] = $is_language_item ? 'aitmt-menu-language-link' : 'aitmt-menu-language-toggle';

    $atts['class'] = implode(' ', array_values(array_unique($existing_classes)));
    $atts['data-aitmt-language-switcher'] = 'menu';
    $atts['data-aitmt-no-translate'] = '1';
    $atts['translate'] = 'no';

    if ($is_language_item) {
        $language = aitmt_fallback_nav_menu_language_from_classes($classes);
        if ($language) {
            $atts['data-aitmt-language'] = $language;
            $atts['aria-label'] = aitmt_fallback_language_accessible_label($language);
        }
    } elseif ($is_dropdown_toggle) {
        $atts['aria-label'] = aitmt_fallback_language_accessible_label(aitmt_fallback_current_language());
        $atts['aria-haspopup'] = 'true';
    }

    return $atts;
}

function aitmt_fallback_language_text($language)
{
    return aitmt_fallback_language_text_for_display($language);
}

function aitmt_fallback_language_text_for_display($language, $display_args = array())
{
    $display_args = aitmt_fallback_normalize_switcher_display_args($display_args);
    $parts = array();

    if ($display_args['show_flags']) {
        $parts[] = aitmt_fallback_flag($language);
    }

    if ($display_args['show_names']) {
        $languages = aitmt_fallback_languages();
        $parts[] = isset($languages[$language]) ? $languages[$language] : strtoupper($language);
    }

    if ($display_args['show_codes']) {
        $parts[] = strtoupper($language);
    }

    if (empty($parts)) {
        $parts[] = strtoupper($language);
    }

    return trim(implode(' ', $parts));
}

function aitmt_fallback_language_html($language)
{
    return aitmt_fallback_language_html_for_display($language);
}

function aitmt_fallback_language_html_for_display($language, $display_args = array())
{
    $display_args = aitmt_fallback_normalize_switcher_display_args($display_args);
    $parts = array();

    if ($display_args['show_flags']) {
        $parts[] = aitmt_fallback_flag_html($language);
    }

    if ($display_args['show_names']) {
        $languages = aitmt_fallback_languages();
        $label = isset($languages[$language]) ? $languages[$language] : strtoupper($language);
        $parts[] = '<span class="aitmt-fallback-language-name">' . esc_html($label) . '</span>';
    }

    if ($display_args['show_codes']) {
        $parts[] = '<span class="aitmt-fallback-language-code">' . esc_html(strtoupper($language)) . '</span>';
    }

    if (empty($parts)) {
        $parts[] = '<span class="aitmt-fallback-language-code">' . esc_html(strtoupper($language)) . '</span>';
    }

    return implode(' ', $parts);
}

function aitmt_fallback_language_accessible_label($language)
{
    $language = aitmt_fallback_normalize_language($language);
    $languages = aitmt_fallback_languages();
    $label = isset($languages[$language]) ? $languages[$language] : strtoupper($language);

    return $label . ' (' . strtoupper($language) . ')';
}

function aitmt_fallback_flag_html($language)
{
    $url = aitmt_fallback_flag_url($language);

    if (!$url) {
        return '<span class="aitmt-fallback-flag aitmt-flag" aria-hidden="true"></span>';
    }

    return '<img class="aitmt-fallback-flag aitmt-flag" src="' . esc_url($url) . '" alt="" aria-hidden="true" loading="lazy" decoding="async">';
}

function aitmt_fallback_flag_url($language)
{
    $country = strtolower(aitmt_fallback_flag_country($language));
    $relative = 'assets/flags/flag-icons/4x3/' . sanitize_file_name($country) . '.svg';

    if (!file_exists(AITMT_PLUGIN_DIR . $relative)) {
        return '';
    }

    return AITMT_PLUGIN_URL . $relative;
}

function aitmt_fallback_flag($language)
{
    $country = aitmt_fallback_flag_country($language);
    $entity = '';

    foreach (str_split(strtoupper($country)) as $letter) {
        $entity .= '&#' . (127397 + ord($letter)) . ';';
    }

    return html_entity_decode($entity, ENT_QUOTES, 'UTF-8');
}

function aitmt_fallback_flag_country($language)
{
    $language = aitmt_fallback_normalize_language($language);
    $map = array(
        'af' => 'ZA',
        'am' => 'ET',
        'en' => 'US',
        'ka' => 'GE',
        'ru' => 'RU',
        'de' => 'DE',
        'fr' => 'FR',
        'es' => 'ES',
        'it' => 'IT',
        'pt' => 'PT',
        'zh' => 'CN',
        'ja' => 'JP',
        'ko' => 'KR',
        'uk' => 'UA',
        'tr' => 'TR',
        'ar' => 'SA',
        'he' => 'IL',
        'sq' => 'AL',
        'hy' => 'AM',
        'az' => 'AZ',
        'eu' => 'ES',
        'be' => 'BY',
        'bn' => 'BD',
        'bs' => 'BA',
        'bg' => 'BG',
        'ca' => 'ES',
        'ceb' => 'PH',
        'co' => 'FR',
        'hr' => 'HR',
        'cs' => 'CZ',
        'da' => 'DK',
        'nl' => 'NL',
        'eo' => 'UN',
        'et' => 'EE',
        'fi' => 'FI',
        'fy' => 'NL',
        'gl' => 'ES',
        'el' => 'GR',
        'gu' => 'IN',
        'ht' => 'HT',
        'ha' => 'NG',
        'haw' => 'US',
        'hi' => 'IN',
        'hmn' => 'CN',
        'hu' => 'HU',
        'is' => 'IS',
        'ig' => 'NG',
        'id' => 'ID',
        'ga' => 'IE',
        'jv' => 'ID',
        'kn' => 'IN',
        'kk' => 'KZ',
        'km' => 'KH',
        'ku' => 'IQ',
        'ky' => 'KG',
        'lo' => 'LA',
        'la' => 'VA',
        'lv' => 'LV',
        'lt' => 'LT',
        'lb' => 'LU',
        'mk' => 'MK',
        'mg' => 'MG',
        'ms' => 'MY',
        'ml' => 'IN',
        'mt' => 'MT',
        'mi' => 'NZ',
        'mr' => 'IN',
        'mn' => 'MN',
        'my' => 'MM',
        'ne' => 'NP',
        'no' => 'NO',
        'ny' => 'MW',
        'ps' => 'AF',
        'fa' => 'IR',
        'pa' => 'IN',
        'ro' => 'RO',
        'sm' => 'WS',
        'gd' => 'GB-SCT',
        'sr' => 'RS',
        'st' => 'LS',
        'sn' => 'ZW',
        'sd' => 'PK',
        'si' => 'LK',
        'sk' => 'SK',
        'sl' => 'SI',
        'so' => 'SO',
        'su' => 'ID',
        'sw' => 'TZ',
        'sv' => 'SE',
        'tl' => 'PH',
        'tg' => 'TJ',
        'ta' => 'IN',
        'te' => 'IN',
        'th' => 'TH',
        'ur' => 'PK',
        'ug' => 'CN',
        'uz' => 'UZ',
        'vi' => 'VN',
        'cy' => 'GB-WLS',
        'xh' => 'ZA',
        'yi' => 'IL',
        'yo' => 'NG',
        'zu' => 'ZA',
    );

    return isset($map[$language]) ? $map[$language] : strtoupper(substr($language, 0, 2));
}

function aitmt_fallback_inline_styles()
{
    // Kept for backward compatibility with older builds. Assets are enqueued through wp_enqueue_scripts.
}

function aitmt_fallback_start_translation()
{
    if (!aitmt_fallback_should_translate_request()) {
        return;
    }

    if (!empty($GLOBALS['aitmt_fallback_translation_buffer_level'])) {
        return;
    }

    $GLOBALS['aitmt_fallback_translation_buffer_level'] = ob_get_level() + 1;
    ob_start('aitmt_fallback_translate_html');
    add_action('shutdown', 'aitmt_fallback_flush_translation_buffer', 0);
}

function aitmt_fallback_flush_translation_buffer()
{
    $level = isset($GLOBALS['aitmt_fallback_translation_buffer_level']) ? (int) $GLOBALS['aitmt_fallback_translation_buffer_level'] : 0;
    if ($level <= 0) {
        return;
    }

    while (ob_get_level() >= $level) {
        ob_end_flush();
    }

    unset($GLOBALS['aitmt_fallback_translation_buffer_level']);
}

function aitmt_fallback_should_translate_request()
{
    $options = aitmt_fallback_options();

    if (is_admin() || wp_doing_ajax() || is_feed() || is_robots() || is_trackback()) {
        return false;
    }
    if (aitmt_fallback_is_woocommerce_private_request() || is_preview() || (is_singular() && '' !== (string) get_post_field('post_password', get_queried_object_id()))) {
        return false;
    }

    if (defined('REST_REQUEST') && REST_REQUEST) {
        return false;
    }

    if (
        is_user_logged_in()
        && current_user_can('edit_posts')
        && !aitmt_fallback_frontend_editor_enabled()
    ) {
        return false;
    }

    if (aitmt_fallback_is_unsafe_page_load_request()) {
        return false;
    }

    if ('1' !== $options['auto_translate'] && !aitmt_fallback_frontend_editor_enabled()) {
        return false;
    }

    return aitmt_fallback_current_language() !== aitmt_fallback_source_language();
}

function aitmt_fallback_is_unsafe_page_load_request()
{
    if (defined('DOING_CRON') && DOING_CRON) {
        return true;
    }

    $request_method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_text_field(wp_unslash((string) $_SERVER['REQUEST_METHOD']))) : 'GET';
    if (!in_array($request_method, array('GET', 'HEAD'), true)) {
        return true;
    }

    if (function_exists('is_customize_preview') && is_customize_preview()) {
        return true;
    }

    $options = aitmt_fallback_options();
    if (
        aitmt_fallback_is_woocommerce_private_request()
        && '1' !== (string) ($options['runtime_translate_woocommerce_private'] ?? '0')
    ) {
        return true;
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash((string) $_SERVER['REQUEST_URI'])) : '';
    $query_string = isset($_SERVER['QUERY_STRING']) ? sanitize_text_field(wp_unslash((string) $_SERVER['QUERY_STRING'])) : '';
    $uri = strtolower($request_uri . '&' . $query_string);

    $blocked_needles = array(
        'customize_',
        'customize_changeset_uuid',
        'customize_theme',
        'elementor-preview',
        'elementor_library',
        'preview=true',
        'preview_id=',
        'preview_nonce=',
        'nonce=',
        '_wpnonce=',
        'security=',
        'add-to-cart=',
        'remove_item=',
        'removed_item=',
        'wc-ajax=',
        'rest_route=',
        'doing_wp_cron=',
        'orderby=',
        'filter_',
        'min_price=',
        'max_price=',
        'rating_filter=',
        '/wp-json',
        '/feed',
        '/sitemap',
        'sitemap.xml',
        '.xml',
        '/xmlrpc.php',
        '/wp-login.php',
    );

    foreach ($blocked_needles as $needle) {
        if (false !== strpos($uri, $needle)) {
            AITMT_Runtime_Maintenance::increment_counter('unsafe_request_skipped');
            return true;
        }
    }

    $excluded_paths = preg_split('/\r\n|\r|\n/', (string) ($options['runtime_excluded_paths'] ?? ''));
    $request_path = strtolower((string) wp_parse_url($request_uri, PHP_URL_PATH));
    foreach ((array) $excluded_paths as $excluded_path) {
        $excluded_path = strtolower(trim((string) $excluded_path));
        if ('' !== $excluded_path && false !== strpos($request_path, $excluded_path)) {
            AITMT_Runtime_Maintenance::increment_counter('excluded_path_skipped');
            return true;
        }
    }

    return false;
}

/**
 * Identify WooCommerce pages that can expose cart, order, or account data.
 */
function aitmt_fallback_is_woocommerce_private_request()
{
    if ((function_exists('is_wc_endpoint_url') && is_wc_endpoint_url())
        || (function_exists('is_order_received_page') && is_order_received_page())
        || (is_singular() && AITMT_Public_Coverage::private_post(get_queried_object()))
        || array_intersect(array('key','order_key','order-pay','pay_for_order','wc-ajax'), array_keys($_GET))) {
        return true;
    }
    if (
        (function_exists('is_cart') && is_cart())
        || (function_exists('is_checkout') && is_checkout())
        || (function_exists('is_account_page') && is_account_page())
    ) {
        return true;
    }

    if (function_exists('is_wc_endpoint_url')) {
        foreach (array(
            'order-pay',
            'order-received',
            'view-order',
            'downloads',
            'edit-account',
            'edit-address',
            'payment-methods',
            'lost-password',
            'customer-logout',
        ) as $endpoint) {
            if (is_wc_endpoint_url($endpoint)) {
                return true;
            }
        }
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? strtolower(sanitize_text_field(wp_unslash((string) $_SERVER['REQUEST_URI']))) : '';

    return false !== strpos($request_uri, '/cart')
        || false !== strpos($request_uri, '/checkout')
        || false !== strpos($request_uri, '/my-account')
        || false !== strpos($request_uri, 'wc-ajax=')
        || false !== strpos($request_uri, 'add-to-cart=')
        || false !== strpos($request_uri, 'remove_item=')
        || false !== strpos($request_uri, 'removed_item=');
}

function aitmt_cache_vary_cookies($cookies)
{
    $cookies[] = 'aitmt_language';
    return array_unique($cookies);
}

function aitmt_cache_language_headers()
{
    if (!headers_sent() && !is_admin() && !aitmt_fallback_requested_language()) {
        // A cache may receive the default URL before the first visitor sets a language cookie.
        header('Vary: Cookie', false);
    }
}

function aitmt_cache_text_tag($language, $hash)
{
    return 'aitmt_' . sanitize_key($language) . '_' . substr($hash, 0, 20);
}

function aitmt_cache_purge_translation_id($id)
{
    if (!has_action('litespeed_purge')) { return; }
    global $wpdb;
    $table = aitmt_fallback_translation_table_sql();
    if (!$table) { return; }
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Validated internal table.
    $row = $wpdb->get_row($wpdb->prepare("SELECT target_language, source_hash FROM {$table} WHERE id = %d", $id));
    if ($row) { do_action('litespeed_purge', aitmt_cache_text_tag($row->target_language, $row->source_hash)); }
}

function aitmt_fallback_translate_html($html)
{
    if ('' === trim((string) $html) || !class_exists('DOMDocument')) {
        return $html;
    }

    $protected = AITMT_Protected_Content::protect($html);
    if (empty($protected['valid'])) {
        return $html;
    }

    $protected_count = AITMT_Protected_Content::count($protected);
    if ($protected_count > 0) {
        AITMT_Runtime_Maintenance::increment_counter('protected_elements', $protected_count);
    }

    $protected_html = (string) $protected['html'];

    $target_language = aitmt_fallback_current_language();
    $source_language = aitmt_fallback_source_language();

    if ($target_language === $source_language) {
        return $html;
    }

    $dom = new DOMDocument('1.0', 'UTF-8');
    $loaded = @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $protected_html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

    if (!$loaded) {
        return $html;
    }

    foreach ($dom->childNodes as $child) {
        if (XML_PI_NODE === $child->nodeType) {
            $dom->removeChild($child);
            break;
        }
    }

    $text_nodes = array();
    $attribute_nodes = array();
    $pending_labels=AITMT_Quality::form_labels($dom,$source_language,$target_language,$protected);
    $has_dialog=false;
    if (class_exists('DOMXPath')) {
        $popup_xpath=new DOMXPath($dom);
        foreach ($popup_xpath->query(AITMT_Popups::XPATH) as $popup) {
            if (!aitmt_fallback_runtime_node_excluded($popup)) { $has_dialog=true; $popup->removeAttribute('data-aitmt-pending'); $popup->setAttribute('data-aitmt-rendered',$target_language); }
        }
    }
    if ($has_dialog && $pending_labels) { AITMT_Popups::pending($pending_labels); }
    aitmt_fallback_collect_translation_nodes($dom, $text_nodes, $attribute_nodes);

    $segments = array();
    foreach ($text_nodes as $item) {
        $segments[$item['hash']] = $item['source'];
    }

    $options = aitmt_fallback_options();
    if ('1' === $options['translate_attributes']) {
        foreach ($attribute_nodes as $item) {
            $segments[$item['hash']] = $item['source'];
        }
    }

    if (empty($segments)) {
        aitmt_fallback_rewrite_dom_links($dom, $target_language);
        return AITMT_Protected_Content::restore($dom->saveHTML(), $protected);
    }

    if (has_action('litespeed_tag_add')) {
        // Tag missing translations too: the first publication must invalidate the source fallback.
        if (count($segments) > 96) {
            do_action('litespeed_control_set_nocache', 'AITMT translation dependency limit');
        } else {
            foreach (array_keys($segments) as $hash) {
                do_action('litespeed_tag_add', aitmt_cache_text_tag($target_language, $hash));
            }
        }
    }
    $translations = aitmt_fallback_translate_segments($segments, $source_language, $target_language);
    if ($has_dialog) {
        AITMT_Popups::pending($text_nodes,$translations);
        if ('1'===$options['translate_attributes']) { AITMT_Popups::pending($attribute_nodes,$translations); }
    }
    $editor_mode = aitmt_fallback_frontend_editor_enabled();
    if (empty($translations) && !$editor_mode) {
        aitmt_fallback_rewrite_dom_links($dom, $target_language);
        return AITMT_Protected_Content::restore($dom->saveHTML(), $protected);
    }

    foreach ($text_nodes as $item) {
        if (!$item['node']->parentNode) {
            continue;
        }

        if (!isset($translations[$item['hash']]) && !$editor_mode) {
            continue;
        }

        $replacement = isset($translations[$item['hash']]) ? $translations[$item['hash']] : $item['source'];
        aitmt_fallback_replace_text_node(
            $dom,
            $item['node'],
            $item['original'],
            $item['source'],
            $replacement,
            $item['hash']
        );
    }

    if ('1' === $options['translate_attributes']) {
        foreach ($attribute_nodes as $item) {
            if (!isset($translations[$item['hash']])) {
                continue;
            }

            $item['node']->setAttribute($item['attribute'], $translations[$item['hash']]);
        }
    }

    aitmt_fallback_rewrite_dom_links($dom, $target_language);

    return AITMT_Protected_Content::restore($dom->saveHTML(), $protected);
}

function aitmt_fallback_rewrite_dom_links($dom, $target_language)
{
    if (!$dom instanceof DOMDocument) {
        return;
    }

    $target_language = aitmt_fallback_normalize_language($target_language);
    if (!$target_language || $target_language === aitmt_fallback_source_language()) {
        return;
    }

    // Keep form actions and data-* attributes byte-for-byte intact. Language
    // navigation belongs only on ordinary links; technical URLs are often
    // consumed by JavaScript, checkout flows, or page-builder runtimes.
    $url_attributes = array('href');

    foreach ($dom->getElementsByTagName('*') as $element) {
        if (!$element instanceof DOMElement) {
            continue;
        }

        $class = ' ' . $element->getAttribute('class') . ' ';
        if (
            $element->hasAttribute('data-aitmt-no-translate') ||
            $element->hasAttribute('data-aitmt-language-switcher') ||
            false !== strpos($class, ' aitmt-fallback-switcher-link ')
            || false !== strpos($class, ' aitmt-fallback-switcher-dropdown-link ')
            || false !== strpos($class, ' aitmt-switcher-dropdown-link ')
            || false !== strpos($class, ' aitmt-switcher-link ')
            || false !== strpos($class, ' aitmt-editor-toolbar ')
            || false !== strpos($class, ' notranslate ')
            || aitmt_fallback_dom_has_class_in_ancestry($element, array('aitmt-menu-language-item', 'aitmt-menu-current-language', 'aitmt-menu-switcher-dropdown-toggle'))
        ) {
            continue;
        }

        foreach ($url_attributes as $attribute) {
            if (!$element->hasAttribute($attribute)) {
                continue;
            }

            $url = $element->getAttribute($attribute);
            if (class_exists('AITMT_Protected_Content') && AITMT_Protected_Content::is_placeholder($url)) {
                continue;
            }

            $translated_url = aitmt_fallback_apply_language_to_url($url, $target_language);

            if ($translated_url !== $url) {
                $element->setAttribute($attribute, $translated_url);
            }
        }
    }
}

function aitmt_fallback_dom_has_class_in_ancestry($element, $classes)
{
    if (!$element instanceof DOMElement) {
        return false;
    }

    $classes = array_filter(array_map('strval', (array) $classes));
    if (empty($classes)) {
        return false;
    }

    $node = $element;
    while ($node instanceof DOMElement) {
        $node_classes = ' ' . $node->getAttribute('class') . ' ';
        foreach ($classes as $class) {
            if (false !== strpos($node_classes, ' ' . $class . ' ')) {
                return true;
            }
        }

        $node = $node->parentNode;
    }

    return false;
}

function aitmt_fallback_replace_text_node($dom, $node, $original, $source, $translation, $hash)
{
    if (!$node->parentNode) {
        return;
    }

    $translation = aitmt_fallback_apply_original_spacing($original, $translation);

    if (aitmt_fallback_frontend_editor_enabled() && aitmt_fallback_can_wrap_for_editor($node)) {
        $span = $dom->createElement('span');
        $span->setAttribute('class', 'aitmt-editable');
        $span->setAttribute('data-aitmt-source-hash', $hash);
        $span->setAttribute('data-aitmt-source', base64_encode($source));
        $span->appendChild($dom->createTextNode($translation));
        $node->parentNode->replaceChild($span, $node);

        return;
    }

    $node->nodeValue = $translation;
}

function aitmt_fallback_frontend_editor_enabled()
{
    $options = aitmt_fallback_options();

    return '1' === $options['frontend_editor']
        && current_user_can('manage_options')
        && '' !== aitmt_fallback_frontend_editor_target_language();
}

function aitmt_fallback_frontend_editor_target_language()
{
    $source_language = aitmt_fallback_source_language();
    $current_language = aitmt_fallback_current_language();

    if ($current_language && $current_language !== $source_language) {
        return $current_language;
    }

    return '';
}

function aitmt_fallback_can_wrap_for_editor($node)
{
    $current = $node->parentNode;

    while ($current instanceof DOMElement) {
        $tag = strtolower($current->tagName);

        if (in_array($tag, array('head', 'title', 'option', 'select', 'script', 'style'), true)) {
            return false;
        }

        $class = ' ' . $current->getAttribute('class') . ' ';
        if (false !== strpos($class, ' aitmt-editable ') || false !== strpos($class, ' aitmt-editor-toolbar ')) {
            return false;
        }

        $current = $current->parentNode;
    }

    return true;
}

function aitmt_fallback_enqueue_frontend_editor()
{
    wp_enqueue_style('aitmt-frontend', AITMT_PLUGIN_URL . 'assets/css/frontend.css', array(), AITMT_VERSION);
    $frontend_css = aitmt_fallback_asset_contents('assets/css/frontend.css');
    wp_add_inline_style('aitmt-frontend', $frontend_css ? $frontend_css : aitmt_fallback_frontend_inline_css());

    $options = aitmt_fallback_options();
    if (!empty($options['selector_custom_css'])) {
        wp_add_inline_style('aitmt-frontend', wp_strip_all_tags((string) $options['selector_custom_css']));
    }

    if (!aitmt_fallback_frontend_editor_enabled() || aitmt_fallback_is_woocommerce_private_request()) {
        return;
    }

    wp_enqueue_script('aitmt-frontend-editor', AITMT_PLUGIN_URL . 'assets/js/frontend-editor.js', array(), AITMT_VERSION, true);
    wp_localize_script('aitmt-frontend-editor', 'AITMT_EDITOR', aitmt_fallback_frontend_editor_config());
    $frontend_editor_js = aitmt_fallback_asset_contents('assets/js/frontend-editor.js');
    wp_add_inline_script('aitmt-frontend-editor', $frontend_editor_js ? $frontend_editor_js : aitmt_fallback_frontend_editor_inline_script(), 'after');
}

function aitmt_fallback_admin_bar_editor_node($wp_admin_bar)
{
    if (!aitmt_fallback_frontend_editor_enabled() || !is_admin_bar_showing()) {
        return;
    }

    if (!is_admin() && aitmt_fallback_is_woocommerce_private_request()) {
        $wp_admin_bar->add_node(array(
            'id' => 'aitmt-frontend-editor',
            'title' => __('Edit static labels in Translation Matrix', 'ait-multilingual-translate'),
            'href' => admin_url('admin.php?page=ait-multilingual-translate-translations'),
            'meta' => array('title' => __('Customer and order details cannot be edited or collected.', 'ait-multilingual-translate')),
        ));
        return;
    }
    $wp_admin_bar->add_node(array(
        'id' => 'aitmt-frontend-editor',
        'title' => __('AI Translate Edit', 'ait-multilingual-translate'),
        'href' => '#',
        'meta' => array(
            'class' => 'aitmt-adminbar-editor',
            'onclick' => 'window.AITMT_INLINE_TOGGLE && window.AITMT_INLINE_TOGGLE(); return false;',
        ),
    ));
}

function aitmt_fallback_render_frontend_editor_inline()
{
    // Deprecated. Frontend editor data is localized into assets/js/frontend-editor.js.
}

function aitmt_fallback_frontend_editor_config()
{
    $target_language = aitmt_fallback_frontend_editor_target_language();

    return array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('aitmt_frontend_editor'),
        'sourceLanguage' => aitmt_fallback_source_language(),
        'targetLanguage' => $target_language,
        'editLabel' => __('AI Translate edit', 'ait-multilingual-translate'),
        'activeLabel' => __('Editing on', 'ait-multilingual-translate'),
        'providerName' => aitmt_fallback_provider_label(),
        'sourceLabel' => __('Original text', 'ait-multilingual-translate'),
        'translationLabel' => __('Translation', 'ait-multilingual-translate'),
        'paidLabel' => __('Automatic translation may use paid quota. Manual editing remains available.', 'ait-multilingual-translate'),
        'providerSettings' => AITMT_Workspace::url('settings',array(),'aitmt-provider'),
        'providerLabel' => __('Translation Provider', 'ait-multilingual-translate'),
        'promptLabel' => __('Edit translation', 'ait-multilingual-translate'),
        'saveLabel' => __('Save', 'ait-multilingual-translate'),
        'cancelLabel' => __('Cancel', 'ait-multilingual-translate'),
        'autoTranslateLabel' => __('Auto Translate', 'ait-multilingual-translate'),
        'translatingLabel' => __('AI translating...', 'ait-multilingual-translate'),
        'translationReadyLabel' => __('AI Translation Ready', 'ait-multilingual-translate'),
        'translateFailedLabel' => __('Translation failed. Please try again.', 'ait-multilingual-translate'),
        'savingLabel' => __('Saving...', 'ait-multilingual-translate'),
        'savedLabel' => __('Saved', 'ait-multilingual-translate'),
        'errorLabel' => __('Could not save translation', 'ait-multilingual-translate'),
        'emptyLabel' => __('No editable translation text found yet. Scan/process the queue, or click source text that is highlighted for admins.', 'ait-multilingual-translate'),
        /* translators: %s: Target language code. */
        'targetNotice' => $target_language ? sprintf(__('Target: %s', 'ait-multilingual-translate'), strtoupper($target_language)) : '',
        'logoUrl' => aitmt_fallback_logo_url(),
        'brandLabel' => 'AIT Multilingual Translate · '.AITMT_VERSION,
        'siteUrl' => 'https://wp-ai.itdesign.biz',
    );
}

function aitmt_fallback_frontend_editor_inline_script()
{
    return <<<'JS'
(function(){if(!window.AITMT_EDITOR||window.AITMT_INLINE_EDITOR_READY){return;}window.AITMT_INLINE_EDITOR_READY=true;var c=window.AITMT_EDITOR||{},active=false,current=null,toolbar=document.createElement('div'),brand=document.createElement('a'),img=document.createElement('img'),brandText=document.createElement('span'),button=document.createElement('button'),status=document.createElement('span'),modal=document.createElement('div'),dialog=document.createElement('div'),title=document.createElement('h2'),textarea=document.createElement('textarea'),actions=document.createElement('div'),save=document.createElement('button'),cancel=document.createElement('button');toolbar.className='aitmt-inline-editor-toolbar';toolbar.setAttribute('data-aitmt-no-translate','1');brand.className='aitmt-inline-editor-brand';brand.href=c.siteUrl||'#';brand.target='_blank';brand.rel='noopener noreferrer';if(c.logoUrl){img.src=c.logoUrl;img.alt='';brand.appendChild(img);}brandText.textContent=c.brandLabel||'AI Translate';brand.appendChild(brandText);button.type='button';button.textContent=c.editLabel||'AI Translate edit';status.className='aitmt-inline-editor-status';status.textContent=c.targetNotice||'';toolbar.appendChild(brand);toolbar.appendChild(button);toolbar.appendChild(status);modal.className='aitmt-inline-editor-modal';modal.setAttribute('data-aitmt-no-translate','1');modal.setAttribute('aria-hidden','true');dialog.className='aitmt-inline-editor-dialog';dialog.setAttribute('role','dialog');dialog.setAttribute('aria-modal','true');title.textContent=c.promptLabel||'Edit translation';textarea.className='aitmt-inline-editor-textarea';actions.className='aitmt-inline-editor-dialog-actions';save.type='button';save.textContent=c.saveLabel||'Save';cancel.type='button';cancel.textContent=c.cancelLabel||'Cancel';cancel.className='is-secondary';actions.appendChild(cancel);actions.appendChild(save);dialog.appendChild(title);dialog.appendChild(textarea);dialog.appendChild(actions);modal.appendChild(dialog);function mount(){if(document.body&&!document.querySelector('.aitmt-inline-editor-toolbar')){document.body.appendChild(toolbar);document.body.appendChild(modal);}}function setActive(next){active=typeof next==='boolean'?next:!active;document.body.classList.toggle('aitmt-editor-active',active);button.classList.toggle('is-active',active);status.textContent=active?(c.activeLabel||'Editing on'):(c.targetNotice||'');if(active&&!document.querySelector('.aitmt-editable')){status.textContent=c.emptyLabel||'No editable text found yet.';}}window.AITMT_INLINE_TOGGLE=function(){setActive();};button.addEventListener('click',function(){setActive();});document.addEventListener('click',function(e){var target=e.target.closest?e.target.closest('.aitmt-editable'):null;if(!active||!target){return;}e.preventDefault();e.stopPropagation();current=target;textarea.value=target.textContent;modal.classList.add('is-open');modal.setAttribute('aria-hidden','false');setTimeout(function(){textarea.focus();textarea.select();},20);},true);function close(){modal.classList.remove('is-open');modal.setAttribute('aria-hidden','true');current=null;textarea.value='';save.disabled=false;}modal.addEventListener('click',function(e){if(e.target===modal){close();}});cancel.addEventListener('click',close);document.addEventListener('keydown',function(e){if(e.key==='Escape'&&modal.classList.contains('is-open')){close();}});function decode(v){try{var b=window.atob(v),out='',i;for(i=0;i<b.length;i++){out+='%'+('00'+b.charCodeAt(i).toString(16)).slice(-2);}return decodeURIComponent(out);}catch(e){return '';}}save.addEventListener('click',function(){if(!current){close();return;}var next=textarea.value;if(next===current.textContent){close();return;}var body=new URLSearchParams();body.set('action','aitmt_save_translation');body.set('nonce',c.nonce||'');body.set('sourceLanguage',c.sourceLanguage||'');body.set('targetLanguage',c.targetLanguage||'');body.set('sourceText',decode(current.getAttribute('data-aitmt-source')||''));body.set('translatedText',next);status.textContent='...';save.disabled=true;fetch(c.ajaxUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:body.toString()}).then(function(r){if(!r.ok){throw new Error('Save failed');}return r.json();}).then(function(p){if(!p||!p.success){throw new Error('Save failed');}current.textContent=next;close();status.textContent=c.savedLabel||'Saved';setTimeout(function(){if(active){status.textContent=c.activeLabel||'Editing on';}},1600);}).catch(function(){status.textContent=c.errorLabel||'Error';save.disabled=false;});});if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',mount);}else{mount();}})();
JS;
}

function aitmt_fallback_collect_translation_nodes($node, &$text_nodes, &$attribute_nodes, $audit_target=false)
{
    if ($node instanceof DOMElement) {
        $tag = strtolower($node->tagName);
        $skip_tags = array('script', 'style', 'noscript', 'code', 'pre', 'kbd', 'samp', 'textarea', 'svg', 'canvas', 'iframe', 'object', 'template');
        if (in_array($tag,array('input','form','select','option'),true) || 'sku' === strtolower($node->getAttribute('itemprop')) || preg_match('/(?:^|\s)(?:sku|wp-block-woocommerce-product-sku|woocommerce-customer-details|woocommerce-order-details|wc-block-mini-cart)(?:\s|$)/i',$node->getAttribute('class'))) { return; }

        if (in_array($tag, $skip_tags, true) || aitmt_fallback_runtime_node_excluded($node)) {
            return;
        }

        $class = ' ' . $node->getAttribute('class') . ' ';
        if (
            'wpadminbar' === $node->getAttribute('id')
            || false !== strpos($class, ' aitmt-fallback-switcher')
            || false !== strpos($class, ' aitmt-switcher')
            || false !== strpos($class, ' aitmt-menu-language-item')
            || false !== strpos($class, ' aitmt-menu-current-language')
            || false !== strpos($class, ' aitmt-menu-switcher-dropdown-toggle')
            || false !== strpos($class, ' aitmt-editor-toolbar')
            || false !== strpos($class, ' aitmt-editable')
            || false !== strpos($class, ' notranslate ')
        ) {
            return;
        }

        if ($node->hasAttribute('data-aitmt-no-translate') || $node->hasAttribute('data-no-translate') || $node->hasAttribute('data-ai-translate-ignore') || $node->hasAttribute('data-aitmt-language-switcher') || ($node->hasAttribute('translate') && 'no' === strtolower($node->getAttribute('translate')))) {
            return;
        }

        aitmt_fallback_collect_translation_attributes($node, $attribute_nodes,$audit_target);
    }

    if (XML_TEXT_NODE === $node->nodeType) {
        $original = isset($node->nodeValue) ? $node->nodeValue : '';
        $source = aitmt_fallback_normalize_text((string) $original);

        if (($audit_target && ''!==$source) || aitmt_fallback_is_translatable_text($source, true, array('source_type' => 'page_load', 'field_key' => 'dom_text'))) {
            $text_nodes[] = array(
                'node' => $node,
                'original' => (string) $original,
                'source' => $source,
                'hash' => aitmt_fallback_translation_hash($source),
            );
        }
    }

    if (!$node->hasChildNodes()) {
        return;
    }

    foreach (iterator_to_array($node->childNodes) as $child) {
        aitmt_fallback_collect_translation_nodes($child, $text_nodes, $attribute_nodes,$audit_target);
    }
}

function aitmt_fallback_collect_translation_attributes($node, &$attribute_nodes,$audit_target=false)
{
    $attributes = array('alt', 'title', 'placeholder', 'aria-label');
    if ('meta' === strtolower($node->tagName)) {
        $key = strtolower($node->getAttribute('name') ?: $node->getAttribute('property'));
        if (in_array($key, array('description', 'og:title', 'og:description', 'twitter:title', 'twitter:description'), true)) {
            $attributes[] = 'content';
        }
    }

    foreach (array_unique($attributes) as $attribute) {
        if (!$node->hasAttribute($attribute)) {
            continue;
        }

        $source = aitmt_fallback_normalize_text($node->getAttribute($attribute));
        if (!$audit_target && !aitmt_fallback_is_translatable_text($source, true, array('source_type' => 'page_load', 'field_key' => 'dom_attribute_' . $attribute))) {
            continue;
        }

        $attribute_nodes[] = array(
            'node' => $node,
            'attribute' => $attribute,
            'source' => $source,
            'hash' => aitmt_fallback_translation_hash($source),
        );
    }
}

function aitmt_fallback_runtime_node_excluded($node, $form_label = false)
{
    if (!$node instanceof DOMElement) {
        return false;
    }

    $options = aitmt_fallback_options();
    $configured = preg_split('/\r\n|\r|\n|,/', (string) ($options['runtime_excluded_selectors'] ?? ''));
    $excluded_classes = array(
        'screen-reader-text',
        'elementor-screen-only',
        'woocommerce-notices-wrapper',
        'woocommerce-message',
        'woocommerce-error',
        'woocommerce-info',
        'cart_totals',
        'mini_cart_item',
        'widget_shopping_cart',
    );

    $current = $node;
    while ($current instanceof DOMElement) {
        $tag = strtolower($current->tagName);
        $id = (string) $current->getAttribute('id');
        $class = ' ' . preg_replace('/\s+/', ' ', (string) $current->getAttribute('class')) . ' ';
        $style = strtolower((string) $current->getAttribute('style'));

        // Elementor keeps dialogs hidden until a trigger. Only the popup wrapper
        // is exempt from visibility flags. Explicit exclusions always apply.
        $popup=AITMT_Popups::wrapper($current);
        if (
            (!$popup && $current->hasAttribute('hidden'))
            || (!$popup && $current->hasAttribute('inert'))
            || $current->hasAttribute('data-no-translate')
            || $current->hasAttribute('data-ai-translate-ignore')
            || $current->hasAttribute('data-aitmt-no-translate')
            || ('no' === strtolower((string) $current->getAttribute('translate')))
            || (!$popup && 'true' === strtolower((string) $current->getAttribute('aria-hidden')))
            || ('input' === $tag && 'hidden' === strtolower((string) $current->getAttribute('type')))
            || (!$popup && (false !== strpos($style, 'display:none')
            || false !== strpos($style, 'display: none')
            || false !== strpos($style, 'visibility:hidden')
            || false !== strpos($style, 'visibility: hidden')))
        ) {
            AITMT_Runtime_Maintenance::increment_counter('hidden_node_skipped');
            return true;
        }

        foreach ($excluded_classes as $excluded_class) {
            if ($form_label && 'label' === $tag && 'elementor-screen-only' === $excluded_class) { continue; }
            if (false !== strpos($class, ' ' . $excluded_class . ' ')) {
                AITMT_Runtime_Maintenance::increment_counter('dynamic_node_skipped');
                return true;
            }
        }

        foreach ((array) $configured as $selector) {
            $selector = trim((string) $selector);
            if ('' === $selector) {
                continue;
            }
            if ('.' === substr($selector, 0, 1) && false !== strpos($class, ' ' . substr($selector, 1) . ' ')) {
                return true;
            }
            if ('#' === substr($selector, 0, 1) && $id === substr($selector, 1)) {
                return true;
            }
            if (preg_match('/^\[([a-z0-9_-]+)\]$/i', $selector, $matches) && $current->hasAttribute($matches[1])) {
                return true;
            }
            if (preg_match('/^\[([a-z0-9_:.-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')\]$/i', $selector, $matches)) {
                $expected = isset($matches[2]) && '' !== $matches[2] ? $matches[2] : (isset($matches[3]) ? $matches[3] : '');
                if ($current->hasAttribute($matches[1]) && $expected === $current->getAttribute($matches[1])) {
                    return true;
                }
            }
            if (preg_match('/^[a-z][a-z0-9_-]*$/i', $selector) && $tag === strtolower($selector)) {
                return true;
            }
        }

        $current = $current->parentNode;
    }

    return false;
}

function aitmt_fallback_runtime_lock_segments($segments, $source_language, $target_language)
{
    $locked = array();
    $tokens = array();
    $ttl = max(30, min(300, aitmt_fallback_queue_lock_ttl()));

    foreach ($segments as $hash => $text) {
        $token = 'aitmt_runtime_lock_' . md5($hash . '|' . $source_language . '|' . $target_language . '|html');
        $created_at = (int) get_option($token, 0);
        if ($created_at > 0 && (time() - $created_at) > $ttl) {
            delete_option($token);
        }

        if (add_option($token, time(), '', false)) {
            $locked[$hash] = $text;
            $tokens[] = $token;
        } else {
            AITMT_Runtime_Maintenance::increment_counter('runtime_lock_skipped');
        }
    }

    return array($locked, $tokens);
}

function aitmt_fallback_runtime_unlock_segments($tokens)
{
    foreach ((array) $tokens as $token) {
        delete_option(sanitize_key((string) $token));
    }
}

function aitmt_fallback_cache_configuration_signature($target_language = '')
{
    $options = aitmt_fallback_options();
    $provider = aitmt_fallback_active_provider();
    $target_language = '' !== (string) $target_language
        ? AITMT_Locales::normalize((string) $target_language)
        : AITMT_Locales::normalize(aitmt_fallback_default_frontend_language());
    $signature = array(
        'source_locale' => AITMT_Locales::normalize(aitmt_fallback_source_language()),
        'target_locale' => $target_language,
        'provider' => $provider,
        'model' => aitmt_fallback_provider_model($provider),
        'translation_mode' => sanitize_key((string) ($options['translation_mode'] ?? 'neutral')),
        'pipeline_version' => AITMT_PIPELINE_VERSION,
        'prompt_version' => AITMT_PROMPT_VERSION,
        'protected_content_version' => AITMT_Protected_Content::VERSION,
        'excluded_selectors' => (string) ($options['runtime_excluded_selectors'] ?? ''),
        'excluded_paths' => (string) ($options['runtime_excluded_paths'] ?? ''),
    );

    return hash('sha256', (string) wp_json_encode($signature));
}

function aitmt_fallback_runtime_content_signature($segments, $target_language)
{
    $request_uri = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash((string) $_SERVER['REQUEST_URI'])) : '';
    $path = (string) wp_parse_url($request_uri, PHP_URL_PATH);
    $target_language = AITMT_Locales::normalize((string) $target_language);
    $content_hashes = array();

    foreach ((array) $segments as $hash => $text) {
        $content_hashes[] = (string) $hash . ':' . hash('sha256', (string) $text);
    }
    sort($content_hashes, SORT_STRING);

    $signature = array(
        'path' => $path,
        'configuration_signature' => aitmt_fallback_cache_configuration_signature($target_language),
        'content_hashes' => $content_hashes,
    );

    return 'aitmt_runtime_seen_' . md5(wp_json_encode($signature));
}

function aitmt_fallback_translate_segments($segments, $source_language, $target_language)
{
    $clean_segments = array();
    foreach ($segments as $text) {
        $text = aitmt_fallback_normalize_text((string) $text);
        if (AITMT_Storefront::already_rendered($text)) { continue; }
        if (aitmt_fallback_is_translatable_text($text, true, array('source_type' => 'page_load', 'field_key' => 'segment'))) {
            $clean_segments[aitmt_fallback_translation_hash($text)] = $text;
        }
    }

    if (empty($clean_segments)) {
        return array();
    }

    $existing = aitmt_fallback_get_existing_translations($clean_segments, $source_language, $target_language, true, false);
    $known = aitmt_fallback_get_existing_translations($clean_segments, $source_language, $target_language, true, true);
    if (!empty($known)) {
        aitmt_fallback_provider_stats_record_cache_hits(aitmt_fallback_active_provider(), count($known));
    }
    $missing = array_diff_key($clean_segments, $known);

    if (empty($missing) || isset($_SERVER['HTTP_X_AITMT_SCAN'])) {
        return $existing;
    }

    AITMT_Runtime_Maintenance::increment_counter('translation_cache_misses', count($missing));

    $options = aitmt_fallback_options();
    $private_woocommerce_request = aitmt_fallback_is_woocommerce_private_request();
    $limit = isset($options['max_segments_per_request']) ? absint($options['max_segments_per_request']) : 40;
    $limit = aitmt_fallback_provider_batch_limit('', $limit);
    $origin = AITMT_Public_Coverage::current_origin($options);

    if (
        '1' === $options['queue_missing']
        && '1' === (string) ($options['runtime_db_storage'] ?? '0')
        && !$private_woocommerce_request
        && $origin
        && !aitmt_fallback_is_unsafe_page_load_request()
    ) {
        $collection = array_slice($missing, 0, 160, true);
        $signature = aitmt_fallback_runtime_content_signature($collection, $target_language);
        if (false === get_transient($signature)) {
            aitmt_fallback_enqueue_translation_batch($collection, $source_language, $target_language, 'page_load', $origin[0], $origin[1]);
            set_transient($signature, 1, 15 * MINUTE_IN_SECONDS);
        } else {
            AITMT_Runtime_Maintenance::increment_counter('unchanged_page_skipped');
        }
    }

    if (
        '1' !== $options['translate_on_page_load']
        || '1' !== (string) ($options['runtime_page_translation'] ?? '0')
        || '1' !== (string) ($options['runtime_db_storage'] ?? '0')
        || $private_woocommerce_request
        || !$origin || aitmt_fallback_is_unsafe_page_load_request()
    ) {
        return $existing;
    }

    list($locked_missing, $lock_tokens) = aitmt_fallback_runtime_lock_segments(array_slice($missing, 0, $limit, true), $source_language, $target_language);
    if (empty($locked_missing)) {
        return $existing;
    }

    try {
        // Do not bypass manual review through optional synchronous page translation.
        $locked_missing = AITMT_Review::without_pending($locked_missing, $source_language, $target_language);
        if (!$locked_missing) {
            return $existing;
        }
        $after_lock = aitmt_fallback_get_existing_translations($locked_missing, $source_language, $target_language, true, false);
        $after_lock_known = aitmt_fallback_get_existing_translations($locked_missing, $source_language, $target_language, true, true);
        if (!empty($after_lock_known)) {
            $existing = array_merge($existing, $after_lock);
            $locked_missing = array_diff_key($locked_missing, $after_lock_known);
        }

        if (empty($locked_missing)) {
            return $existing;
        }

        $translated = aitmt_fallback_translate_with_provider(
            $locked_missing,
            $source_language,
            $target_language,
            array(
                'source_type' => 'page_load',
                'batch_id' => aitmt_fallback_queue_batch_id('page'),
            )
        );

        if (!is_wp_error($translated) && is_array($translated)) {
            $status = '1' === $options['draft_mode'] ? 'draft' : 'published';
            aitmt_fallback_save_translation_batch($locked_missing, $translated, $source_language, $target_language, $status, 'page_load');

            if ('draft' !== $status || current_user_can('manage_options')) {
                $existing = array_merge($existing, $translated);
            }
        } elseif (is_wp_error($translated)) {
            aitmt_fallback_log($translated->get_error_message());
        }
    } finally {
        aitmt_fallback_runtime_unlock_segments($lock_tokens);
    }

    return $existing;
}

function aitmt_fallback_openai_translate_batch($segments, $source_language, $target_language)
{
    $api_key = aitmt_fallback_provider_key('openai');

    if (empty($api_key)) {
        return new WP_Error('aitmt_missing_openai_key', 'OpenAI API key is missing.');
    }

    $languages = aitmt_fallback_languages();
    $source_name = isset($languages[$source_language]) ? $languages[$source_language] : strtoupper($source_language);
    $target_name = isset($languages[$target_language]) ? $languages[$target_language] : strtoupper($target_language);
    $translation_instruction = aitmt_fallback_translation_instruction();
    $items = array();

    foreach ($segments as $hash => $text) {
        $items[] = array(
            'id' => $hash,
            'text' => $text,
        );
    }

    $schema = array(
        'type' => 'object',
        'additionalProperties' => false,
        'properties' => array(
            'translations' => array(
                'type' => 'array',
                'items' => array(
                    'type' => 'object',
                    'additionalProperties' => false,
                    'properties' => array(
                        'id' => array('type' => 'string'),
                        'text' => array('type' => 'string'),
                    ),
                    'required' => array('id', 'text'),
                ),
            ),
        ),
        'required' => array('translations'),
    );

    $body = array(
        'model' => aitmt_fallback_provider_model('openai'),
        'temperature' => aitmt_fallback_translation_temperature(),
        'instructions' => sprintf(
            '%s Preserve formatting. Return only translated text for each segment. %s Preserve placeholders, numbers, emails, URLs, shortcodes, HTML entities, and brand names. Return only valid JSON that matches the schema.',
            AITMT_Locales::translation_instruction($source_language, $target_language, $languages),
            $translation_instruction
        ),
        'input' => wp_json_encode(array('segments' => $items), JSON_UNESCAPED_UNICODE),
        'text' => array(
            'format' => array(
                'type' => 'json_schema',
                'name' => 'aitmt_fallback_translate_batch',
                'schema' => $schema,
                'strict' => true,
            ),
        ),
    );

    $response = wp_remote_post(
        'https://api.openai.com/v1/responses',
        array(
            'timeout' => aitmt_fallback_provider_timeout('openai', 60),
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode($body),
        )
    );

    if (is_wp_error($response)) {
        return $response;
    }

    $status = (int) wp_remote_retrieve_response_code($response);
    $raw_body = (string) wp_remote_retrieve_body($response);
    $data = json_decode($raw_body, true);

    if ($status < 200 || $status >= 300) {
        $message = isset($data['error']['message']) ? $data['error']['message'] : 'OpenAI request failed.';
        if (429 === $status) {
            aitmt_fallback_set_provider_cooldown('openai', HOUR_IN_SECONDS);
        }

        return new WP_Error('aitmt_openai_error', $message, array('status' => $status));
    }

    $output_text = aitmt_fallback_extract_openai_output_text(is_array($data) ? $data : array());
    $decoded = json_decode($output_text, true);

    if (!is_array($decoded)) {
        $decoded = json_decode(aitmt_fallback_strip_json_fence($output_text), true);
    }

    if (!is_array($decoded) || empty($decoded['translations']) || !is_array($decoded['translations'])) {
        return new WP_Error('aitmt_openai_parse_error', 'OpenAI returned an unexpected translation payload.');
    }

    $translations = array();
    foreach ($decoded['translations'] as $item) {
        if (empty($item['id']) || !array_key_exists('text', $item)) {
            continue;
        }

        $translations[(string) $item['id']] = (string) $item['text'];
    }

    return $translations;
}

function aitmt_fallback_extract_openai_output_text($data)
{
    if (isset($data['output_text']) && is_string($data['output_text'])) {
        return $data['output_text'];
    }

    if (empty($data['output']) || !is_array($data['output'])) {
        return '';
    }

    foreach ($data['output'] as $output) {
        if (!isset($output['content']) || !is_array($output['content'])) {
            continue;
        }

        foreach ($output['content'] as $content) {
            if (isset($content['text']) && is_string($content['text'])) {
                return $content['text'];
            }
        }
    }

    return '';
}

function aitmt_fallback_strip_json_fence($text)
{
    $text = trim((string) $text);
    $text = preg_replace('/^```(?:json)?\s*/i', '', $text);
    $text = preg_replace('/\s*```$/', '', (string) $text);

    return trim((string) $text);
}

function aitmt_fallback_extract_error_message($data, $fallback)
{
    if (isset($data['error']['message']) && is_string($data['error']['message'])) {
        return $data['error']['message'];
    }

    if (isset($data['message']) && is_string($data['message'])) {
        return $data['message'];
    }

    if (isset($data['error']) && is_string($data['error'])) {
        return $data['error'];
    }

    return $fallback;
}

function aitmt_fallback_gemini_translate_batch($segments, $source_language, $target_language)
{
    $api_key = aitmt_fallback_provider_key('gemini');

    if (empty($api_key)) {
        return new WP_Error('aitmt_missing_gemini_key', 'Gemini API key is missing.');
    }

    $languages = aitmt_fallback_languages();
    $source_name = isset($languages[$source_language]) ? $languages[$source_language] : strtoupper($source_language);
    $target_name = isset($languages[$target_language]) ? $languages[$target_language] : strtoupper($target_language);
    $translation_instruction = aitmt_fallback_translation_instruction();
    $items = array();

    foreach ($segments as $hash => $text) {
        $items[] = array(
            'id' => $hash,
            'text' => $text,
        );
    }

    $prompt = sprintf(
        "%s Preserve formatting. Return only translated text for each segment.\n%s\nPreserve placeholders, numbers, emails, URLs, shortcodes, HTML entities, and brand names.\nReturn only JSON in this exact shape: {\"translations\":[{\"id\":\"same id\",\"text\":\"translated text\"}]}.\n\nSegments:\n%s",
        AITMT_Locales::translation_instruction($source_language, $target_language, $languages),
        $translation_instruction,
        wp_json_encode($items, JSON_UNESCAPED_UNICODE)
    );

    $body = array(
        'contents' => array(
            array(
                'role' => 'user',
                'parts' => array(
                    array('text' => $prompt),
                ),
            ),
        ),
        'generationConfig' => array(
            'temperature' => aitmt_fallback_translation_temperature(),
            'responseMimeType' => 'application/json',
        ),
    );

    $model = aitmt_fallback_provider_model('gemini');
    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
    $response = wp_remote_post(
        $endpoint,
        array(
            'timeout' => aitmt_fallback_provider_timeout('gemini', 60),
            'headers' => array(
                'x-goog-api-key' => $api_key,
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode($body),
        )
    );

    if (is_wp_error($response)) {
        return $response;
    }

    $status = (int) wp_remote_retrieve_response_code($response);
    $raw_body = (string) wp_remote_retrieve_body($response);
    $data = json_decode($raw_body, true);

    if ($status < 200 || $status >= 300) {
        $message = isset($data['error']['message']) ? $data['error']['message'] : 'Gemini request failed.';
        if (429 === $status) {
            aitmt_fallback_set_provider_cooldown('gemini', HOUR_IN_SECONDS);
        }

        return new WP_Error('aitmt_gemini_error', $message, array('status' => $status));
    }

    $output_text = aitmt_fallback_extract_gemini_output_text(is_array($data) ? $data : array());
    $decoded = json_decode($output_text, true);

    if (!is_array($decoded)) {
        $decoded = json_decode(aitmt_fallback_strip_json_fence($output_text), true);
    }

    if (!is_array($decoded) || empty($decoded['translations']) || !is_array($decoded['translations'])) {
        return new WP_Error('aitmt_gemini_parse_error', 'Gemini returned an unexpected translation payload.');
    }

    $translations = array();
    foreach ($decoded['translations'] as $item) {
        if (empty($item['id']) || !array_key_exists('text', $item)) {
            continue;
        }

        $translations[(string) $item['id']] = (string) $item['text'];
    }

    return $translations;
}

function aitmt_fallback_extract_gemini_output_text($data)
{
    if (empty($data['candidates']) || !is_array($data['candidates'])) {
        return '';
    }

    foreach ($data['candidates'] as $candidate) {
        if (empty($candidate['content']['parts']) || !is_array($candidate['content']['parts'])) {
            continue;
        }

        foreach ($candidate['content']['parts'] as $part) {
            if (isset($part['text']) && is_string($part['text'])) {
                return $part['text'];
            }
        }
    }

    return '';
}

function aitmt_fallback_google_translate_batch($segments, $source_language, $target_language)
{
    $api_key = aitmt_fallback_provider_key('google_translate');

    if (empty($api_key)) {
        return new WP_Error('aitmt_missing_google_translate_key', 'Google Translate API key is missing.');
    }

    $hashes = array_keys($segments);
    $texts = array_values($segments);
    $endpoint = 'https://translation.googleapis.com/language/translate/v2';
    $meter=AITMT_Dispatch_Budget::google_handoff(aitmt_fallback_provider_char_count($texts));
    if(is_wp_error($meter)){return $meter;}
    $response = wp_remote_post(
        $endpoint,
        array(
            'timeout' => aitmt_fallback_provider_timeout('google_translate', 45),
            'headers' => array(
                'Content-Type' => 'application/json',
                'X-Goog-Api-Key' => $api_key,
                'Referer' => home_url('/'),
            ),
            'body' => wp_json_encode(array(
                'q' => $texts,
                'source' => AITMT_Locales::provider_code($source_language, 'google_translate', true),
                'target' => AITMT_Locales::provider_code($target_language, 'google_translate'),
                'format' => 'text',
            )),
        )
    );

    if (is_wp_error($response)) {
        return $response;
    }

    $status = (int) wp_remote_retrieve_response_code($response);
    $raw_body = (string) wp_remote_retrieve_body($response);
    if ($status < 200 || $status >= 300) {
        $data = json_decode($raw_body, true);
        $message = aitmt_fallback_extract_error_message(is_array($data) ? $data : array(), 'Google Translate request failed.');
        $reason = strtolower((string) ($data['error']['errors'][0]['reason'] ?? '') . ' ' . $message);
        $daily = 403 === $status && preg_match('/daily.?limit/i', $reason);
        if ($daily || 429 === $status || (403 === $status && preg_match('/rate.?limit/i', $reason)) || $status >= 500) {
            $pacific = new DateTimeImmutable('now', new DateTimeZone('America/Los_Angeles'));
            $delay = $daily ? $pacific->modify('tomorrow midnight')->getTimestamp() - time() : 60;
            $retry = trim((string) wp_remote_retrieve_header($response, 'retry-after'));
            $delay = max($delay, ctype_digit($retry) ? (int) $retry : (int) strtotime($retry) - time());
            aitmt_fallback_set_provider_cooldown('google_translate', $delay);
            return new WP_Error('aitmt_remote_limit', $message, array('status' => $status));
        }

        return new WP_Error('aitmt_google_translate_error', $message, array('status' => $status));
    }

    // Associative decoding alone cannot distinguish a JSON list from an object with numeric keys.
    $payload=json_decode($raw_body);
    if (empty($payload->data->translations) || !is_array($payload->data->translations)) {
        return new WP_Error('aitmt_google_translate_parse_error', 'Google Translate returned an unexpected translation payload.');
    }

    $translations = array();
    if (count($payload->data->translations) !== count($hashes)) {
        return new WP_Error('aitmt_google_translate_parse_error', 'Google translation count or ordering did not match the request.');
    }
    foreach ($payload->data->translations as $index => $item) {
        if (!isset($item->translatedText) || !is_string($item->translatedText)) {
            return new WP_Error('aitmt_google_translate_parse_error', 'A Google translation item was malformed.');
        }

        $translations[$hashes[$index]] = html_entity_decode($item->translatedText, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    return $translations;
}

function aitmt_fallback_deepl_translate_batch($segments, $source_language, $target_language)
{
    $api_key = aitmt_fallback_provider_key('deepl');

    if (empty($api_key)) {
        return new WP_Error('aitmt_missing_deepl_key', 'DeepL API key is missing.');
    }

    $options = aitmt_fallback_options();
    $hashes = array_keys($segments);
    $texts = array_values($segments);
    $endpoint = ('pro' === $options['deepl_plan'] ? 'https://api.deepl.com' : 'https://api-free.deepl.com') . '/v2/translate';
    $body_parts = array();
    foreach ($texts as $text) {
        $body_parts[] = 'text=' . rawurlencode((string) $text);
    }
    $body_parts[] = 'target_lang=' . rawurlencode(aitmt_fallback_deepl_language_code($target_language, false));
    $source_code = aitmt_fallback_deepl_language_code($source_language, true);

    if ($source_code) {
        $body_parts[] = 'source_lang=' . rawurlencode($source_code);
    }

    $response = wp_remote_post(
        $endpoint,
        array(
            'timeout' => aitmt_fallback_provider_timeout('deepl', 45),
            'headers' => array(
                'Authorization' => 'DeepL-Auth-Key ' . $api_key,
                'Content-Type' => 'application/x-www-form-urlencoded',
            ),
            'body' => implode('&', $body_parts),
        )
    );

    if (is_wp_error($response)) {
        return $response;
    }

    $status = (int) wp_remote_retrieve_response_code($response);
    $raw_body = (string) wp_remote_retrieve_body($response);
    $data = json_decode($raw_body, true);

    if ($status < 200 || $status >= 300) {
        $message = aitmt_fallback_extract_error_message(is_array($data) ? $data : array(), 'DeepL request failed.');
        if (429 === $status || 456 === $status) {
            aitmt_fallback_set_provider_cooldown('deepl', HOUR_IN_SECONDS);
        }

        return new WP_Error('aitmt_deepl_error', $message, array('status' => $status));
    }

    if (empty($data['translations']) || !is_array($data['translations'])) {
        return new WP_Error('aitmt_deepl_parse_error', 'DeepL returned an unexpected translation payload.');
    }

    $translations = array();
    foreach ($data['translations'] as $index => $item) {
        if (!isset($hashes[$index]) || !isset($item['text'])) {
            continue;
        }

        $translations[$hashes[$index]] = (string) $item['text'];
    }

    return $translations;
}

function aitmt_fallback_deepl_language_code($language, $is_source = false)
{
    return AITMT_Locales::provider_code($language, 'deepl', $is_source);
}

function aitmt_fallback_grok_translate_batch($segments, $source_language, $target_language)
{
    return aitmt_fallback_openai_compatible_translate_batch('grok', 'https://api.x.ai/v1/chat/completions', $segments, $source_language, $target_language);
}

function aitmt_fallback_provider_prompt_items($segments)
{
    $items = array();

    foreach ((array) $segments as $hash => $text) {
        $items[] = array(
            'id' => (string) $hash,
            'text' => (string) $text,
        );
    }

    return $items;
}

function aitmt_fallback_provider_prompt($segments, $source_language, $target_language)
{
    $instruction = aitmt_fallback_translation_instruction();
    $locale_instruction = AITMT_Locales::translation_instruction($source_language, $target_language, aitmt_fallback_languages());

    return sprintf(
        '%1$s Preserve formatting and placeholders. %2$s Return only JSON in this exact shape: {"translations":[{"id":"same id","text":"translated text"}]}. Segments: %3$s',
        $locale_instruction,
        $instruction,
        wp_json_encode(aitmt_fallback_provider_prompt_items($segments), JSON_UNESCAPED_UNICODE)
    );
}

function aitmt_fallback_parse_provider_translations($text, $segments, $provider)
{
    $decoded = json_decode((string) $text, true);

    if (!is_array($decoded)) {
        $decoded = json_decode(aitmt_fallback_strip_json_fence((string) $text), true);
    }

    if (!is_array($decoded) || empty($decoded['translations']) || !is_array($decoded['translations'])) {
        return new WP_Error(
            'aitmt_' . sanitize_key((string) $provider) . '_parse_error',
            sprintf(
                /* translators: %s: translation provider name. */
                __('%s returned an unexpected translation payload.', 'ait-multilingual-translate'),
                aitmt_fallback_provider_label($provider)
            )
        );
    }

    $translations = array();
    foreach ($decoded['translations'] as $item) {
        $hash = isset($item['id']) ? (string) $item['id'] : '';
        if ('' === $hash || !array_key_exists($hash, $segments) || !array_key_exists('text', $item)) {
            continue;
        }

        $translations[$hash] = (string) $item['text'];
    }

    return $translations;
}

function aitmt_fallback_openai_compatible_translate_batch($provider, $endpoint, $segments, $source_language, $target_language)
{
    $provider = sanitize_key((string) $provider);
    $api_key = aitmt_fallback_provider_key($provider);

    if (empty($api_key)) {
        return new WP_Error(
            'aitmt_missing_' . $provider . '_key',
            sprintf(
                /* translators: %s: translation provider name. */
                __('%s API key is missing.', 'ait-multilingual-translate'),
                aitmt_fallback_provider_label($provider)
            )
        );
    }

    $body = array(
        'model' => aitmt_fallback_provider_model($provider),
        'temperature' => aitmt_fallback_translation_temperature(),
        'messages' => array(
            array(
                'role' => 'user',
                'content' => aitmt_fallback_provider_prompt($segments, $source_language, $target_language),
            ),
        ),
    );
    $response = wp_remote_post(
        esc_url_raw($endpoint),
        array(
            'timeout' => aitmt_fallback_provider_timeout($provider, 60),
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode($body),
        )
    );

    if (is_wp_error($response)) {
        return $response;
    }

    $status = (int) wp_remote_retrieve_response_code($response);
    $data = json_decode((string) wp_remote_retrieve_body($response), true);
    if ($status < 200 || $status >= 300) {
        $message = aitmt_fallback_extract_error_message(
            is_array($data) ? $data : array(),
            sprintf(
                /* translators: %s: translation provider name. */
                __('%s request failed.', 'ait-multilingual-translate'),
                aitmt_fallback_provider_label($provider)
            )
        );
        if (429 === $status) {
            aitmt_fallback_set_provider_cooldown($provider, HOUR_IN_SECONDS);
        }

        return new WP_Error('aitmt_' . $provider . '_error', $message, array('status' => $status));
    }

    $content = isset($data['choices'][0]['message']['content']) ? (string) $data['choices'][0]['message']['content'] : '';

    return aitmt_fallback_parse_provider_translations($content, $segments, $provider);
}

function aitmt_fallback_mistral_translate_batch($segments, $source_language, $target_language)
{
    return aitmt_fallback_openai_compatible_translate_batch('mistral', 'https://api.mistral.ai/v1/chat/completions', $segments, $source_language, $target_language);
}

function aitmt_fallback_deepseek_translate_batch($segments, $source_language, $target_language)
{
    return aitmt_fallback_openai_compatible_translate_batch('deepseek', 'https://api.deepseek.com/chat/completions', $segments, $source_language, $target_language);
}

function aitmt_fallback_qwen_translate_batch($segments, $source_language, $target_language)
{
    $region = aitmt_fallback_provider_setting('qwen', 'region', 'us');
    $endpoints = array(
        'us' => 'https://dashscope-us.aliyuncs.com/compatible-mode/v1/chat/completions',
        'singapore' => 'https://dashscope-intl.aliyuncs.com/compatible-mode/v1/chat/completions',
        'china' => 'https://dashscope.aliyuncs.com/compatible-mode/v1/chat/completions',
    );
    $endpoint = isset($endpoints[$region]) ? $endpoints[$region] : $endpoints['us'];

    return aitmt_fallback_openai_compatible_translate_batch('qwen', $endpoint, $segments, $source_language, $target_language);
}

function aitmt_fallback_baidu_translate_batch($segments, $source_language, $target_language)
{
    return aitmt_fallback_openai_compatible_translate_batch('baidu', 'https://api.baiduqianfan.ai/v1/chat/completions', $segments, $source_language, $target_language);
}

function aitmt_fallback_claude_translate_batch($segments, $source_language, $target_language)
{
    $api_key = aitmt_fallback_provider_key('claude');
    if (empty($api_key)) {
        return new WP_Error('aitmt_missing_claude_key', __('Claude API key is missing.', 'ait-multilingual-translate'));
    }

    $response = wp_remote_post(
        'https://api.anthropic.com/v1/messages',
        array(
            'timeout' => aitmt_fallback_provider_timeout('claude', 60),
            'headers' => array(
                'x-api-key' => $api_key,
                'anthropic-version' => '2023-06-01',
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode(
                array(
                    'model' => aitmt_fallback_provider_model('claude'),
                    'max_tokens' => 4096,
                    'temperature' => aitmt_fallback_translation_temperature(),
                    'messages' => array(
                        array(
                            'role' => 'user',
                            'content' => aitmt_fallback_provider_prompt($segments, $source_language, $target_language),
                        ),
                    ),
                )
            ),
        )
    );
    if (is_wp_error($response)) {
        return $response;
    }

    $status = (int) wp_remote_retrieve_response_code($response);
    $data = json_decode((string) wp_remote_retrieve_body($response), true);
    if ($status < 200 || $status >= 300) {
        $message = aitmt_fallback_extract_error_message(is_array($data) ? $data : array(), __('Claude request failed.', 'ait-multilingual-translate'));
        if (429 === $status) {
            aitmt_fallback_set_provider_cooldown('claude', HOUR_IN_SECONDS);
        }

        return new WP_Error('aitmt_claude_error', $message, array('status' => $status));
    }

    $content = isset($data['content'][0]['text']) ? (string) $data['content'][0]['text'] : '';

    return aitmt_fallback_parse_provider_translations($content, $segments, 'claude');
}

function aitmt_fallback_yandex_translate_batch($segments, $source_language, $target_language)
{
    $api_key = aitmt_fallback_provider_key('yandex_translate');
    $folder_id = aitmt_fallback_provider_setting('yandex_translate', 'folder_id');
    if ('' === trim($api_key)) {
        return new WP_Error('aitmt_missing_yandex_translate_credentials',__('Enter a Yandex Translate API key.', 'ait-multilingual-translate'));
    }

    $hashes = array_keys($segments);
    $response = wp_remote_post(
        'https://translate.api.cloud.yandex.net/translate/v2/translate',
        array(
            'timeout' => aitmt_fallback_provider_timeout('yandex_translate', 45),
            'headers' => array(
                'Authorization' => 'Api-Key ' . $api_key,
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode(
                ( '' !== trim($folder_id) ? array('folderId'=>$folder_id) : array() ) + array(
                    'sourceLanguageCode' => AITMT_Locales::provider_code($source_language, 'yandex_translate', true),
                    'targetLanguageCode' => AITMT_Locales::provider_code($target_language, 'yandex_translate'),
                    'format' => 'PLAIN_TEXT',
                    'texts' => array_values($segments),
                )
            ),
        )
    );
    if (is_wp_error($response)) {
        return $response;
    }

    $status = (int) wp_remote_retrieve_response_code($response);
    $data = json_decode((string) wp_remote_retrieve_body($response), true);
    if ($status < 200 || $status >= 300) {
        $message = aitmt_fallback_extract_error_message(is_array($data) ? $data : array(), __('Yandex Translate request failed.', 'ait-multilingual-translate'));
        if (429 === $status) {
            aitmt_fallback_set_provider_cooldown('yandex_translate', HOUR_IN_SECONDS);
        }

        return new WP_Error('aitmt_yandex_translate_error', $message, array('status' => $status));
    }

    $translations = array();
    $payload = json_decode((string) wp_remote_retrieve_body($response));
    if (isset($payload->translations) && is_array($payload->translations) && count($payload->translations) === count($hashes)) {
        foreach ($payload->translations as $index => $item) {
            if (!isset($item->text) || !is_string($item->text) || '' === trim($item->text)) {
                $translations = array();
                break;
            }
            $translations[$hashes[$index]] = $item->text;
        }
    }

    if (empty($translations)) {
        return new WP_Error(
            'aitmt_yandex_translate_parse_error',
            __('Yandex Translate returned an unexpected translation payload.', 'ait-multilingual-translate')
        );
    }

    return $translations;
}

function aitmt_fallback_yandexgpt_translate_batch($segments, $source_language, $target_language)
{
    $api_key = aitmt_fallback_provider_key('yandexgpt');
    $folder_id = aitmt_fallback_provider_setting('yandexgpt', 'folder_id');
    if (empty($api_key) || empty($folder_id)) {
        return new WP_Error('aitmt_missing_yandexgpt_credentials', __('YandexGPT API key and folder ID are required.', 'ait-multilingual-translate'));
    }

    $response = wp_remote_post(
        'https://llm.api.cloud.yandex.net/foundationModels/v1/completion',
        array(
            'timeout' => aitmt_fallback_provider_timeout('yandexgpt', 60),
            'headers' => array(
                'Authorization' => 'Api-Key ' . $api_key,
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode(
                array(
                    'modelUri' => 'gpt://' . $folder_id . '/' . aitmt_fallback_provider_model('yandexgpt'),
                    'completionOptions' => array(
                        'stream' => false,
                        'temperature' => aitmt_fallback_translation_temperature(),
                        'maxTokens' => '4096',
                    ),
                    'messages' => array(
                        array(
                            'role' => 'user',
                            'text' => aitmt_fallback_provider_prompt($segments, $source_language, $target_language),
                        ),
                    ),
                )
            ),
        )
    );
    if (is_wp_error($response)) {
        return $response;
    }

    $status = (int) wp_remote_retrieve_response_code($response);
    $data = json_decode((string) wp_remote_retrieve_body($response), true);
    if ($status < 200 || $status >= 300) {
        $message = aitmt_fallback_extract_error_message(is_array($data) ? $data : array(), __('YandexGPT request failed.', 'ait-multilingual-translate'));
        if (429 === $status) {
            aitmt_fallback_set_provider_cooldown('yandexgpt', HOUR_IN_SECONDS);
        }

        return new WP_Error('aitmt_yandexgpt_error', $message, array('status' => $status));
    }

    $content = isset($data['result']['alternatives'][0]['message']['text']) ? (string) $data['result']['alternatives'][0]['message']['text'] : '';

    return aitmt_fallback_parse_provider_translations($content, $segments, 'yandexgpt');
}

function aitmt_fallback_translation_table()
{
    global $wpdb;

    return $wpdb->prefix . 'aitmt_translations';
}

function aitmt_fallback_translation_table_sql()
{
    $table = aitmt_fallback_translation_table();

    if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
        return '';
    }

    return esc_sql($table);
}

function aitmt_fallback_maybe_create_translation_table()
{
    static $ready=array();
    $blog=get_current_blog_id();
    if (isset($ready[$blog])) { return; }
    $schema_version = 5;

    if ((int) get_option('aitmt_fallback_schema_version', 0) >= $schema_version && get_option('aitmt_fallback_table_ready') && aitmt_fallback_translation_table_exists()) {
        $ready[$blog]=true;
        return;
    }

    global $wpdb;

    $table = aitmt_fallback_translation_table_sql();
    if ('' === $table) {
        return;
    }

    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE {$table} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        source_hash char(64) NOT NULL,
        source_language varchar(16) NOT NULL,
        target_language varchar(16) NOT NULL,
        context varchar(80) NOT NULL DEFAULT 'html',
        source_text longtext NOT NULL,
        translated_text longtext NOT NULL,
        status varchar(20) NOT NULL DEFAULT 'published',
        provider varchar(40) NOT NULL DEFAULT 'openai',
        attempt_count int(10) unsigned NOT NULL DEFAULT 0,
        last_attempt_at datetime DEFAULT NULL,
        failed_reason text NOT NULL,
        batch_id varchar(64) NOT NULL DEFAULT '',
        source_type varchar(80) NOT NULL DEFAULT 'string',
        object_id bigint(20) unsigned NOT NULL DEFAULT 0,
        field_key varchar(120) NOT NULL DEFAULT '',
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY aitmt_lookup (source_hash, source_language, target_language, context),
        KEY target_language (target_language),
        KEY status (status),
        KEY status_updated (status, updated_at),
        KEY batch_id (batch_id),
        KEY source_type (source_type),
        KEY object_id (object_id),
        KEY field_key (field_key)
    ) {$charset_collate};";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
    if (!aitmt_fallback_translation_table_exists()) { return; }
    $ready[$blog]=true;
    update_option('aitmt_fallback_table_ready', 1, false);
    update_option('aitmt_fallback_schema_version', $schema_version, false);
}

function aitmt_fallback_get_existing_translations($segments, $source_language, $target_language, $allow_locale_fallback = true, $include_drafts = true, $record=true)
{
    global $wpdb;

    if (empty($segments)) {
        return array();
    }

    aitmt_fallback_maybe_create_translation_table();

    $hashes = array_keys($segments);
    foreach ($segments as $source_text) {
        $legacy_hash = aitmt_fallback_legacy_translation_hash($source_text);
        if (!in_array($legacy_hash, $hashes, true)) {
            $hashes[] = $legacy_hash;
        }
    }
    $placeholders = implode(',', array_fill(0, count($hashes), '%s'));
    $args = array_merge($hashes, array($source_language, $target_language, 'html'));
    $table = aitmt_fallback_translation_table_sql();
    if ('' === $table) {
        return array();
    }

    // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Dynamic IN placeholders and table name are controlled above; all values are prepared.
    $prepared = $wpdb->prepare(
        "SELECT id, source_hash, source_text, translated_text, target_language, context, source_type, provider, status FROM {$table} WHERE source_hash IN ({$placeholders}) AND source_language = %s AND target_language = %s AND context = %s AND status IN ('published', 'manual', 'import', 'draft')",
        ...$args
    );
    // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
    $rows = $wpdb->get_results($prepared, ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared immediately above.
    $map = array();

    foreach ((array) $rows as $row) {
        if ((!$include_drafts && 'draft' === (string) ($row['status'] ?? '')) || AITMT_Quality::reason($row)) {
            continue;
        }
        $current_hash = aitmt_fallback_translation_hash((string) ($row['source_text'] ?? ''));
        if (isset($segments[$current_hash])) {
            $map[$current_hash] = (string) $row['translated_text'];
        } elseif (isset($segments[$row['source_hash']])) {
            $map[$row['source_hash']] = (string) $row['translated_text'];
        }

        if ($record && in_array((string) ($row['source_type'] ?? ''), array('page_load', 'legacy_runtime'), true)) {
            AITMT_Runtime_Maintenance::record_usage($row);
        }
    }

    if ($allow_locale_fallback) {
        $base_language = AITMT_Locales::base($target_language);
        $target_language = AITMT_Locales::normalize($target_language);

        if ($base_language && $base_language !== $target_language) {
            $missing_segments = array_diff_key($segments, $map);
            if (!empty($missing_segments)) {
                $base_translations = aitmt_fallback_get_existing_translations(
                    $missing_segments,
                    $source_language,
                    $base_language,
                    false,
                    $include_drafts, $record
                );
                $map = array_replace($base_translations, $map);
            }
        }
    }

    return $map;
}

function aitmt_fallback_save_translation_batch($source_segments, $translated_segments, $source_language, $target_language, $status, $source_type = 'string', $object_id = 0, $field_key = '')
{
    foreach ($translated_segments as $hash => $translation) {
        if (!isset($source_segments[$hash])) {
            continue;
        }

        aitmt_fallback_save_translation(
            $source_segments[$hash],
            (string) $translation,
            $source_language,
            $target_language,
            $status,
            $source_type,
            $object_id,
            $field_key
        );
    }
}

function aitmt_fallback_save_translation($source_text, $translated_text, $source_language, $target_language, $status, $source_type = 'manual', $object_id = 0, $field_key = '')
{
    global $wpdb;

    aitmt_fallback_maybe_create_translation_table();

    $source_text = aitmt_fallback_normalize_text($source_text);
    $translated_text = trim((string) $translated_text);

    if ('' === $source_text || '' === $translated_text) {
        return false;
    }

    $table = aitmt_fallback_translation_table_sql();
    if ('' === $table) {
        return false;
    }

    $source_type = aitmt_fallback_normalize_source_type($source_type);
    if ('' === $source_type) {
        return false;
    }

    $status = sanitize_key($status);
    if (!in_array($status, array('queued', 'processing', 'published', 'draft', 'manual', 'import', 'failed'), true)) {
        $status = 'draft';
    }

    $now = current_time('mysql');
    $query = $wpdb->prepare(
        "INSERT INTO {$table}
            (source_hash, source_language, target_language, context, source_text, translated_text, status, provider, source_type, object_id, field_key, created_at, updated_at)
        VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %d, %s, %s, %s)
        ON DUPLICATE KEY UPDATE
            translated_text = CASE
                WHEN VALUES(status) IN ('manual', 'import') THEN VALUES(translated_text)
                WHEN status IN ('published', 'manual', 'import', 'draft') AND translated_text <> '' THEN translated_text
                ELSE VALUES(translated_text)
            END,
            status = CASE
                WHEN VALUES(status) IN ('manual', 'import') THEN VALUES(status)
                WHEN status IN ('published', 'manual', 'import', 'draft') AND translated_text <> '' THEN status
                ELSE VALUES(status)
            END,
            provider = CASE
                WHEN VALUES(status) IN ('manual', 'import') THEN VALUES(provider)
                WHEN status IN ('published', 'manual', 'import', 'draft') AND translated_text <> '' THEN provider
                ELSE VALUES(provider)
            END,
            source_type = CASE
                WHEN source_type = '' OR source_type = 'unknown' THEN VALUES(source_type)
                ELSE source_type
            END,
            object_id = CASE WHEN object_id = 0 THEN VALUES(object_id) ELSE object_id END,
            field_key = CASE WHEN field_key = '' THEN VALUES(field_key) ELSE field_key END,
            updated_at = VALUES(updated_at)",
        aitmt_fallback_translation_hash($source_text),
        aitmt_fallback_normalize_language($source_language),
        aitmt_fallback_normalize_language($target_language),
        'html',
        $source_text,
        $translated_text,
        $status,
        aitmt_fallback_active_provider(),
        $source_type,
        absint($object_id),
        aitmt_fallback_normalize_field_key($field_key),
        $now,
        $now
    );

    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Query and values are prepared above; the table name is validated.
    $result = $wpdb->query($query);

    if ($result > 0 && in_array($status, array('published', 'manual', 'import'), true)) {
        do_action('litespeed_purge', aitmt_cache_text_tag($target_language, aitmt_fallback_translation_hash($source_text)));
    }
    return false !== $result;
}

function aitmt_fallback_enqueue_translation_batch($source_segments, $source_language, $target_language, $source_type = 'scan', $object_id = 0, $field_key = '')
{
    foreach ($source_segments as $hash => $source_text) {
        aitmt_fallback_enqueue_translation($source_text, $source_language, $target_language, $source_type, $object_id, $field_key);
    }
}

function aitmt_fallback_enqueue_translation($source_text, $source_language, $target_language, $source_type = 'scan', $object_id = 0, $field_key = '', $review = false)
{
    global $wpdb;

    aitmt_fallback_maybe_create_translation_table();

    $source_type = aitmt_fallback_normalize_source_type($source_type);
    if ('' === $source_type) {
        aitmt_fallback_record_rejected_string('unknown_source_type', $source_text, array(
            'source_type' => '',
            'object_id' => absint($object_id),
            'field_key' => $field_key,
        ));
        return false;
    }

    $source_text = aitmt_fallback_normalize_text($source_text);
    if (!aitmt_fallback_is_translatable_text($source_text, true, array(
        'source_type' => $source_type,
        'object_id' => absint($object_id),
        'field_key' => $field_key,
    ))) {
        return false;
    }

    if ('page_load' === $source_type) {
        $options = aitmt_fallback_options();
        if ('1' !== (string) ($options['runtime_db_storage'] ?? '0')) {
            AITMT_Runtime_Maintenance::increment_counter('runtime_storage_disabled');
            return false;
        }
        if (!AITMT_Runtime_Maintenance::runtime_capacity_available($target_language)) {
            AITMT_Runtime_Maintenance::increment_counter('runtime_capacity_reached');
            return false;
        }
    }

    $now = current_time('mysql');
    $table = aitmt_fallback_translation_table_sql();
    if ('' === $table) {
        return false;
    }
    if (aitmt_fallback_source_type_is_excluded($source_type)) {
        aitmt_fallback_record_rejected_string('excluded_source_type', $source_text, array(
            'source_type' => $source_type,
            'object_id' => absint($object_id),
            'field_key' => $field_key,
        ));
        return false;
    }
    $hash = aitmt_fallback_translation_hash($source_text);

    $scanner_options = aitmt_fallback_options();
    if (AITMT_Scanner::is_excluded($source_type, absint($object_id), $field_key, $scanner_options)
        || AITMT_Scanner::is_flattened_elementor_row(array('source_type' => $source_type, 'object_id' => $object_id, 'field_key' => $field_key), $scanner_options)) {
        return false;
    }

    $legacy_hash = aitmt_fallback_legacy_translation_hash($source_text);
    if ($legacy_hash !== $hash) {
        $legacy_id = $wpdb->get_var( // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is validated and values are prepared.
            $wpdb->prepare(
                "SELECT id FROM {$table} WHERE source_hash = %s AND source_language = %s AND target_language = %s AND context = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Controlled table name.
                $legacy_hash,
                aitmt_fallback_normalize_language($source_language),
                aitmt_fallback_normalize_language($target_language),
                'html'
            )
        );
        if ($legacy_id) {
            return false;
        }
    }

    $query = $wpdb->prepare(
        "INSERT IGNORE INTO {$table}
            (source_hash, source_language, target_language, context, source_text, translated_text, status, provider, source_type, object_id, field_key, created_at, updated_at)
        VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %d, %s, %s, %s)",
        $hash,
        aitmt_fallback_normalize_language($source_language),
        aitmt_fallback_normalize_language($target_language),
        'html',
        $source_text,
        '',
        $review ? 'awaiting_review' : 'queued',
        aitmt_fallback_active_provider(),
        $source_type,
        absint($object_id),
        aitmt_fallback_normalize_field_key($field_key),
        $now,
        $now
    );
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Query and values are prepared above; the table name is validated.
    $result = $wpdb->query($query);

    if (0 === $result && $review && !in_array($source_type,array('page_load','system_catalog'),true)) {
        return AITMT_Quality::reconcile($table,array(
            'source_type'=>$source_type,'object_id'=>absint($object_id),'field_key'=>aitmt_fallback_normalize_field_key($field_key),
            'source_hash'=>$hash,'source_text'=>$source_text,'source_language'=>$source_language,'target_language'=>$target_language
        ),$scanner_options);
    }

    // Shared text has one job. A new included owner may replace an excluded legacy owner, never saved memory.
    if (0 === $result && !$review) {
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT id, source_type, object_id, field_key, source_text, source_language, target_language FROM {$table} WHERE source_hash = %s AND source_language = %s AND target_language = %s AND context = 'html' AND status = 'queued' AND translated_text = '' AND provider NOT IN ('manual', 'import') LIMIT 1",
            $hash, aitmt_fallback_normalize_language($source_language), aitmt_fallback_normalize_language($target_language)
        ), ARRAY_A);
        if ($existing && !AITMT_Scanner::queue_row_enabled($existing, $scanner_options)) {
            $wpdb->update($table, array('source_type' => $source_type, 'object_id' => absint($object_id), 'field_key' => aitmt_fallback_normalize_field_key($field_key)),
                array('id' => absint($existing['id']), 'status' => 'queued', 'translated_text' => ''), array('%s', '%d', '%s'), array('%d', '%s', '%s'));
        }
    }

    if (1 === (int) $result && 'page_load' === $source_type) {
        AITMT_Runtime_Maintenance::increment_runtime_count($target_language);
    }

    return 1 === (int) $result;
}

function aitmt_fallback_recover_local_quota_failures()
{
    global $wpdb;
    if (get_option('aitmt_quota_repair_043') || !current_user_can('manage_options')) {
        return;
    }
    $table = aitmt_fallback_translation_table_sql();
    if (!$table || !aitmt_fallback_translation_table_exists()) {
        return;
    }
    $patterns = array('Local requests-per-minute limit reached for ', 'Local tokens-per-minute limit reached for ',
        'Local requests-per-day limit reached for ', 'Local daily character quota reached for ', 'Local monthly character quota reached for ');
    $where = implode(' OR ', array_fill(0, count($patterns), 'failed_reason LIKE %s'));
    $patterns = array_map(static function ($prefix) use ($wpdb) { return $wpdb->esc_like($prefix) . '%'; }, $patterns);
    // The saved error proves one local rejection. Preserve earlier attempts.
    $result = $wpdb->query($wpdb->prepare("UPDATE {$table} SET status = 'queued', attempt_count = CASE WHEN attempt_count > 0 THEN attempt_count - 1 ELSE 0 END, batch_id = '' WHERE status = 'failed' AND translated_text = '' AND ($where)", ...$patterns));
    if (false !== $result) {
        add_option('aitmt_quota_repair_043', '1', '', false);
    }
}

function aitmt_fallback_queue_targets()
{
    return array_values(array_diff(aitmt_fallback_enabled_languages(), array(aitmt_fallback_source_language())));
}

function aitmt_fallback_queue_language_sql()
{
    global $wpdb;
    $targets = aitmt_fallback_queue_targets();
    if (!$targets) {
        return '1 = 0';
    }
    $slots = implode(',', array_fill(0, count($targets), '%s'));
    return $wpdb->prepare("source_language = %s AND target_language IN ($slots)", aitmt_fallback_source_language(), ...$targets);
}

function aitmt_fallback_queued_count($include_processing = false,$front=0)
{
    global $wpdb;

    if (!aitmt_fallback_translation_table_exists()) {
        return 0;
    }

    $table = aitmt_fallback_translation_table_sql();
    if ('' === $table) {
        return 0;
    }

    return (int) $wpdb->get_var( // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is validated by aitmt_fallback_translation_table_sql(); value is prepared below.
        $wpdb->prepare(
            'SELECT COUNT(*) FROM ' . $table . ' WHERE ' . aitmt_fallback_queue_language_sql() . AITMT_Front_Run::condition($front) . ' AND status IN (%s,%s)', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Validated plugin table and internally prepared language predicate; no raw request SQL.
            'queued', $include_processing ? 'processing' : 'queued'
        )
    );
}

function aitmt_fallback_queue_lock_ttl()
{
    $options = aitmt_fallback_options();

    return max(60, absint($options['queue_lock_ttl'] ?? 600));
}

function aitmt_fallback_processing_ttl()
{
    $options = aitmt_fallback_options();

    return max(120, absint($options['processing_ttl'] ?? 900));
}

function aitmt_fallback_retry_limit()
{
    $options = aitmt_fallback_options();
    $limit = max(1, absint($options['retry_limit'] ?? 3));
    $adapter = AITMT_Provider_Registry::get(aitmt_fallback_active_provider());

    return $adapter ? max(1, min($limit, $adapter->get_retry_limit())) : $limit;
}

function aitmt_fallback_normalize_source_type($source_type)
{
    $source_type = sanitize_key((string) $source_type);

    if ('' === $source_type || 'unknown' === $source_type) {
        return '';
    }

    $allowed = array(
        'post',
        'page',
        'product',
        'product_variation',
        'taxonomy',
        'menu',
        'widget',
        'elementor',
        'elementor_library',
        'elementor_popup',
        'sectionbuilder',
        'litho-mega-menu',
        'page_meta',
        'wpfd_file',
        'page_load',
        'string',
        'system_catalog',
        'scan',
        'seo',
        'manual',
        'import',
        'provider',
        'frontend_editor',
        'shortcode',
        'runtime',
        'legacy_runtime',
    );

    if (in_array($source_type, $allowed, true)) {
        return $source_type;
    }

    if (function_exists('get_post_type_object')) {
        $post_type_object = get_post_type_object($source_type);
        if ($post_type_object && !empty($post_type_object->public)) {
            return substr($source_type, 0, 80);
        }
    }

    if (preg_match('/^(post|page|product|product_variation|taxonomy|menu|widget|elementor|seo)_meta$/', $source_type)) {
        return substr($source_type, 0, 80);
    }

    if (preg_match('/^([a-z0-9_]+)_meta$/', $source_type, $matches) && function_exists('get_post_type_object')) {
        $post_type_object = get_post_type_object($matches[1]);
        if ($post_type_object && !empty($post_type_object->public)) {
            return substr($source_type, 0, 80);
        }
    }

    return '';
}

function aitmt_fallback_runtime_excluded_source_types()
{
    $options = aitmt_fallback_options();
    $raw = preg_split('/[\s,]+/', strtolower((string) ($options['runtime_excluded_source_types'] ?? '')));
    $types = array();

    foreach ((array) $raw as $source_type) {
        $source_type = sanitize_key($source_type);
        if ('' !== $source_type) {
            $types[] = $source_type;
        }
    }

    return array_values(array_unique($types));
}

function aitmt_fallback_source_type_is_excluded($source_type)
{
    $source_type = aitmt_fallback_normalize_source_type($source_type);

    return '' !== $source_type && in_array($source_type, aitmt_fallback_runtime_excluded_source_types(), true);
}

function aitmt_fallback_normalize_field_key($field_key)
{
    $field_key = preg_replace('/[^a-z0-9_.:\-]/', '', strtolower((string) $field_key));
    return strlen($field_key) <= 120 ? $field_key : substr($field_key, 0, 79) . ':' . sha1($field_key);
}

function aitmt_fallback_is_valid_queue_source_type($source_type)
{
    return '' !== aitmt_fallback_normalize_source_type($source_type);
}

function aitmt_fallback_queue_batch_id($prefix = 'batch')
{
    $prefix = sanitize_key((string) $prefix);
    $suffix = function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : uniqid('', true);

    return substr($prefix . '-' . preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $suffix), 0, 64);
}

function aitmt_fallback_acquire_queue_lock($owner = 'queue')
{
    $owner = sanitize_key((string) $owner);
    $token = aitmt_fallback_queue_batch_id($owner);
    $now = time();
    $ttl = aitmt_fallback_queue_lock_ttl();
    $lock = get_option('aitmt_queue_lock', array());

    if (is_array($lock) && !empty($lock['expires']) && (int) $lock['expires'] > $now) {
        return new WP_Error(
            'aitmt_queue_locked',
            sprintf('Translation queue is already running. Try again in %d second(s).', max(1, (int) $lock['expires'] - $now)),
            array('status' => 423)
        );
    }

    if (!empty($lock)) {
        delete_option('aitmt_queue_lock');
    }

    $next_lock = array(
        'token' => $token,
        'owner' => $owner,
        'created_at' => current_time('mysql'),
        'expires' => $now + $ttl,
    );

    if (add_option('aitmt_queue_lock', $next_lock, '', false)) {
        return $token;
    }

    return new WP_Error('aitmt_queue_locked', 'Translation queue is already running.', array('status' => 423));
}

function aitmt_fallback_release_queue_lock($token)
{
    $lock = get_option('aitmt_queue_lock', array());

    if (is_array($lock) && isset($lock['token']) && hash_equals((string) $lock['token'], (string) $token)) {
        delete_option('aitmt_queue_lock');
    }
}

function aitmt_fallback_queue_lock_status()
{
    $lock = get_option('aitmt_queue_lock', array());

    if (!is_array($lock) || empty($lock['expires']) || (int) $lock['expires'] <= time()) {
        return array('active' => false, 'remaining' => 0, 'owner' => '');
    }

    return array(
        'active' => true,
        'remaining' => max(1, (int) $lock['expires'] - time()),
        'owner' => isset($lock['owner']) ? sanitize_key((string) $lock['owner']) : '',
    );
}

function aitmt_fallback_datetime_minus($seconds)
{
    return gmdate('Y-m-d H:i:s', time() - max(0, absint($seconds)));
}

function aitmt_fallback_reset_stale_processing_rows()
{
    global $wpdb;

    $table = aitmt_fallback_translation_table_sql();
    if ('' === $table || !aitmt_fallback_translation_table_exists()) {
        return array('requeued' => 0, 'failed' => 0);
    }

    $cutoff = aitmt_fallback_datetime_minus(aitmt_fallback_processing_ttl());
    $retry_limit = aitmt_fallback_retry_limit();
    $now = current_time('mysql');

    $failed = (int) $wpdb->query(
        $wpdb->prepare(
            "UPDATE {$table} SET status = %s, failed_reason = %s, batch_id = %s, updated_at = %s WHERE status = %s AND last_attempt_at IS NOT NULL AND last_attempt_at < %s AND attempt_count >= %d",
            'failed',
            'Processing timed out after retry limit.',
            '',
            $now,
            'processing',
            $cutoff,
            $retry_limit
        )
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is validated by aitmt_fallback_translation_table_sql(); values are prepared above.

    $requeued = (int) $wpdb->query(
        $wpdb->prepare(
            "UPDATE {$table} SET status = %s, failed_reason = %s, batch_id = %s, updated_at = %s WHERE status = %s AND last_attempt_at IS NOT NULL AND last_attempt_at < %s AND attempt_count < %d",
            'queued',
            'Previous processing attempt timed out and was returned to queue.',
            '',
            $now,
            'processing',
            $cutoff,
            $retry_limit
        )
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is validated by aitmt_fallback_translation_table_sql(); values are prepared above.

    return array('requeued' => max(0, $requeued), 'failed' => max(0, $failed));
}

function aitmt_fallback_mark_exhausted_queued_rows()
{
    global $wpdb;

    $table = aitmt_fallback_translation_table_sql();
    if ('' === $table || !aitmt_fallback_translation_table_exists()) {
        return 0;
    }

    $retry_limit = aitmt_fallback_retry_limit();
    $now = current_time('mysql');

    return (int) $wpdb->query(
        $wpdb->prepare(
            "UPDATE {$table} SET status = %s, failed_reason = %s, updated_at = %s WHERE status = %s AND attempt_count >= %d",
            'failed',
            'Retry limit reached before queue processing.',
            $now,
            'queued',
            $retry_limit
        )
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is validated by aitmt_fallback_translation_table_sql(); values are prepared above.
}

function aitmt_fallback_claim_queue_rows($table, $rows, $batch_id)
{
    global $wpdb;

    $ids = array();
    foreach ((array) $rows as $row) {
        $ids[] = absint($row['id'] ?? 0);
    }
    $ids = array_values(array_filter(array_unique($ids)));

    if (empty($ids)) {
        return array();
    }

    $now = current_time('mysql');
    $placeholders = implode(',', array_fill(0, count($ids), '%d'));
    $update_args = array_merge(array('processing', $now, $batch_id, '', $now, 'queued'), $ids);

    $wpdb->query(
        $wpdb->prepare(
            "UPDATE {$table} SET status = %s, last_attempt_at = %s, batch_id = %s, failed_reason = %s, updated_at = %s WHERE status = %s AND id IN ({$placeholders})",
            ...$update_args
        )
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name and placeholders are controlled; values are prepared above.

    $select_args = array_merge(array($batch_id, 'processing'), $ids);

    return $wpdb->get_results(
        $wpdb->prepare(
            "SELECT id, source_hash, source_text, source_language, target_language, attempt_count, source_type, object_id, field_key FROM {$table} WHERE batch_id = %s AND status = %s AND id IN ({$placeholders}) ORDER BY id ASC",
            ...$select_args
        ),
        ARRAY_A
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name and placeholders are controlled; values are prepared above.
}

function aitmt_fallback_mark_processing_rows_failed($table, $rows, $reason)
{
    global $wpdb;

    $ids = array();
    foreach ((array) $rows as $row) {
        $id = absint($row['id'] ?? 0);
        if ($id) {
            $ids[] = $id;
        }
    }

    $ids = array_values(array_filter(array_unique($ids)));
    if (empty($ids)) {
        return 0;
    }

    $reason = function_exists('mb_substr') ? mb_substr((string) $reason, 0, 500, 'UTF-8') : substr((string) $reason, 0, 500);
    $now = current_time('mysql');
    $placeholders = implode(',', array_fill(0, count($ids), '%d'));
    $args = array_merge(array('failed', $reason, '', $now, 'processing'), $ids);

    return (int) $wpdb->query(
        $wpdb->prepare(
            "UPDATE {$table} SET status = %s, failed_reason = %s, batch_id = %s, updated_at = %s WHERE status = %s AND id IN ({$placeholders})",
            ...$args
        )
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name and placeholders are controlled; values are prepared above.
}

function aitmt_fallback_mark_processing_rows_skipped($table, $rows, $reason)
{
    global $wpdb;

    $ids = array();
    foreach ((array) $rows as $row) {
        $id = absint($row['id'] ?? 0);
        if ($id) {
            $ids[] = $id;
        }
    }
    $ids = array_values(array_filter(array_unique($ids)));
    if (empty($ids)) {
        return 0;
    }

    $reason = function_exists('mb_substr') ? mb_substr(wp_strip_all_tags((string) $reason), 0, 500, 'UTF-8') : substr(wp_strip_all_tags((string) $reason), 0, 500);
    $now = current_time('mysql');
    $placeholders = implode(',', array_fill(0, count($ids), '%d'));
    $args = array_merge(array('skipped', $reason, '', $now, 'processing'), $ids);

    return (int) $wpdb->query(
        $wpdb->prepare(
            "UPDATE {$table} SET status = %s, failed_reason = %s, batch_id = %s, updated_at = %s WHERE status = %s AND id IN ({$placeholders})",
            ...$args
        )
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name and placeholders are controlled; values are prepared above.
}

function aitmt_fallback_mark_processing_rows_after_failure($table, $rows, $reason)
{
    global $wpdb;

    $retry_limit = aitmt_fallback_retry_limit();
    $retry_ids = array();
    $failed_ids = array();

    foreach ((array) $rows as $row) {
        $id = absint($row['id'] ?? 0);
        if (!$id) {
            continue;
        }

        if (absint($row['attempt_count'] ?? 0) >= $retry_limit) {
            $failed_ids[] = $id;
        } else {
            $retry_ids[] = $id;
        }
    }

    $now = current_time('mysql');
    $reason = substr(wp_strip_all_tags((string) $reason), 0, 500);

    if (!empty($failed_ids)) {
        $placeholders = implode(',', array_fill(0, count($failed_ids), '%d'));
        $args = array_merge(array('failed', $reason, '', $now, 'processing'), $failed_ids);
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table} SET status = %s, failed_reason = %s, batch_id = %s, updated_at = %s WHERE status = %s AND id IN ({$placeholders})",
                ...$args
            )
        ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name and placeholders are controlled; values are prepared above.
    }

    if (!empty($retry_ids)) {
        $placeholders = implode(',', array_fill(0, count($retry_ids), '%d'));
        $args = array_merge(array('queued', $reason, '', $now, 'processing'), $retry_ids);
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table} SET status = %s, failed_reason = %s, batch_id = %s, updated_at = %s WHERE status = %s AND id IN ({$placeholders})",
                ...$args
            )
        ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name and placeholders are controlled; values are prepared above.
    }

    return array(
        'failed' => count($failed_ids),
        'requeued' => count($retry_ids),
    );
}

function aitmt_fallback_queue_estimate($include_held = false,$front=0)
{
    global $wpdb;

    aitmt_fallback_maybe_create_translation_table();

    $estimate = array(
        'queued' => 0,
        'unknown_queued' => 0,
        'technical_queued' => 0,
        'blocked_characters' => 0,
        'billable_jobs' => 0,
        'unique_sources' => 0,
        'target_languages' => 0,
        'characters' => 0,
        'chars_by_language' => array(),
        'google_cost' => 0.0,
    );
    $table = aitmt_fallback_translation_table_sql();
    if ('' === $table || !aitmt_fallback_translation_table_exists()) {
        return $estimate;
    }

    $scope = aitmt_fallback_queue_language_sql() . AITMT_Front_Run::condition($front);
    $pending = $include_held ? "status IN (%s,'awaiting_review')" : 'status = %s';
    $total_row = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT COUNT(*) AS queued, SUM(CASE WHEN source_type = %s OR source_type = %s THEN 1 ELSE 0 END) AS unknown_queued FROM {$table} WHERE {$scope} AND {$pending}",
            '',
            'unknown',
            'queued'
        ),
        ARRAY_A
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is validated; values are prepared above.

    if (is_array($total_row)) {
        $estimate['queued'] = absint($total_row['queued'] ?? 0);
        $estimate['unknown_queued'] = absint($total_row['unknown_queued'] ?? 0);
    }

    $technical_stats = aitmt_fallback_technical_queue_stats(true, $include_held,$front);
    if ($include_held && $wpdb->last_error) {
        return $estimate;
    }
    $estimate['technical_queued'] = absint($technical_stats['rows'] ?? 0);
    $estimate['blocked_characters'] = absint($technical_stats['characters'] ?? 0);

    $row = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT COUNT(*) AS billable_jobs, COUNT(DISTINCT source_hash) AS unique_sources, COUNT(DISTINCT target_language) AS target_languages, COALESCE(SUM(characters), 0) AS characters FROM (SELECT source_hash, target_language, MAX(CHAR_LENGTH(source_text)) AS characters FROM {$table} WHERE {$scope} AND {$pending} AND source_type <> %s AND source_type <> %s AND CHAR_LENGTH(source_text) BETWEEN 3 AND 1200 AND source_text NOT LIKE %s AND source_text NOT LIKE %s GROUP BY source_hash, target_language) aitmt_jobs",
            'queued',
            '',
            'unknown',
            'data:%',
            '%;base64,%'
        ),
        ARRAY_A
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is validated; values are prepared above.

    if ($include_held && ($wpdb->last_error || !is_array($row))) {
        return $estimate;
    }
    if (is_array($row)) {
        $estimate['billable_jobs'] = absint($row['billable_jobs'] ?? 0);
        $estimate['unique_sources'] = absint($row['unique_sources'] ?? 0);
        $estimate['target_languages'] = absint($row['target_languages'] ?? 0);
        $estimate['characters'] = absint($row['characters'] ?? 0);
        $estimate['google_cost'] = aitmt_fallback_google_translation_cost_estimate($estimate['characters']);
    }

    $language_rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT target_language, COUNT(*) AS jobs, COALESCE(SUM(characters), 0) AS characters FROM (SELECT target_language, source_hash, MAX(CHAR_LENGTH(source_text)) AS characters FROM {$table} WHERE {$scope} AND {$pending} AND source_type <> %s AND source_type <> %s AND CHAR_LENGTH(source_text) BETWEEN 3 AND 1200 AND source_text NOT LIKE %s AND source_text NOT LIKE %s GROUP BY target_language, source_hash) aitmt_language_jobs GROUP BY target_language ORDER BY characters DESC",
            'queued',
            '',
            'unknown',
            'data:%',
            '%;base64,%'
        ),
        ARRAY_A
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is validated; values are prepared above.

    if ($include_held && ($wpdb->last_error || !is_array($language_rows))) {
        $estimate['billable_jobs'] = 0;
        return $estimate;
    }
    foreach ((array) $language_rows as $language_row) {
        $language = aitmt_fallback_normalize_language($language_row['target_language'] ?? '');
        if ('' === $language) {
            continue;
        }

        $estimate['chars_by_language'][$language] = array(
            'jobs' => absint($language_row['jobs'] ?? 0),
            'characters' => absint($language_row['characters'] ?? 0),
        );
    }

    return $estimate;
}

function aitmt_fallback_google_translation_cost_estimate($characters)
{
    $usd_per_million = (float) apply_filters('aitmt_google_translate_usd_per_million_chars', 20.0);

    return (max(0, absint($characters)) / 1000000) * $usd_per_million;
}

function aitmt_fallback_technical_queue_where_sql()
{
    return "status = %s AND (
        source_type = %s
        OR source_type = %s
        OR CHAR_LENGTH(source_text) < %d
        OR CHAR_LENGTH(source_text) > %d
        OR source_text LIKE %s
        OR source_text LIKE %s
        OR source_text REGEXP %s
        OR source_text REGEXP %s
        OR source_text REGEXP %s
        OR source_text REGEXP %s
        OR source_text REGEXP %s
        OR source_text REGEXP %s
        OR source_text REGEXP %s
    )";
}

function aitmt_fallback_technical_queue_where_args($status = 'queued')
{
    return array(
        sanitize_key((string) $status),
        '',
        'unknown',
        3,
        1200,
        'data:%',
        '%;base64,%',
        '^[[:space:]]*[\\{\\[]',
        '^(https?:)?//',
        '^[^[:space:]@]+@[^[:space:]@]+\\.[^[:space:]@]+$',
        '^[0-9a-fA-F]{16,}$',
        '^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$',
        '\\.(jpg|jpeg|png|gif|webp|svg|css|js|json|xml|pdf|zip|woff2?|ttf|eot)(\\?.*)?$',
        '^(elementor|wp|wc|woocommerce|css|js|data|aria|class|id|style|href|src|url|uuid|guid|nonce|token|key|settings?|layout|template|widget|container|section|column|heading|button|image|icon)([-_:.][-_:.a-zA-Z0-9]*)?$',
    );
}

function aitmt_fallback_technical_queue_stats($eligible_only = false, $include_held = false,$front=0)
{
    global $wpdb;

    $stats = array('rows' => 0, 'characters' => 0);
    $table = aitmt_fallback_translation_table_sql();
    if ('' === $table || !aitmt_fallback_translation_table_exists()) {
        return $stats;
    }

    $where = aitmt_fallback_technical_queue_where_sql();
    if ($include_held) {
        $where = str_replace('status = %s', "status IN (%s,'awaiting_review')", $where);
    }
    if ($eligible_only) {
        $where = "(" . $where . ") AND " . aitmt_fallback_queue_language_sql() . AITMT_Front_Run::condition($front);
    }
    $args = aitmt_fallback_technical_queue_where_args('queued');
    $row = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT COUNT(*) AS rows_count, COALESCE(SUM(CHAR_LENGTH(source_text)), 0) AS characters FROM {$table} WHERE {$where}",
            ...$args
        ),
        ARRAY_A
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is validated; values are prepared above.

    if (is_array($row)) {
        $stats['rows'] = absint($row['rows_count'] ?? 0);
        $stats['characters'] = absint($row['characters'] ?? 0);
    }

    return $stats;
}

function aitmt_fallback_queue_source_stats()
{
    global $wpdb;

    aitmt_fallback_maybe_create_translation_table();

    $stats = array();
    $table = aitmt_fallback_translation_table_sql();
    if ('' === $table || !aitmt_fallback_translation_table_exists()) {
        return $stats;
    }

    $rows = $wpdb->get_results(
        "SELECT source_type, status, COUNT(*) AS total, COALESCE(SUM(CHAR_LENGTH(source_text)), 0) AS characters FROM {$table} GROUP BY source_type, status",
        ARRAY_A
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Reporting query has no user input; table name is validated by aitmt_fallback_translation_table_sql().

    foreach ((array) $rows as $row) {
        $source_type = sanitize_key((string) ($row['source_type'] ?? 'unknown'));
        $status = sanitize_key((string) ($row['status'] ?? 'unknown'));
        if (!isset($stats[$source_type])) {
            $stats[$source_type] = array(
                'queued' => 0,
                'processing' => 0,
                'failed' => 0,
                'published' => 0,
                'draft' => 0,
                'manual' => 0,
                'import' => 0,
                'queued_characters' => 0,
                'processing_characters' => 0,
                'failed_characters' => 0,
                'total_characters' => 0,
                'characters' => 0,
            );
        }
        if (!isset($stats[$source_type][$status])) {
            $stats[$source_type][$status] = 0;
        }
        if (!isset($stats[$source_type][$status . '_characters'])) {
            $stats[$source_type][$status . '_characters'] = 0;
        }
        $characters = absint($row['characters'] ?? 0);
        $stats[$source_type][$status] += absint($row['total'] ?? 0);
        $stats[$source_type][$status . '_characters'] += $characters;
        $stats[$source_type]['total_characters'] += $characters;
        $stats[$source_type]['characters'] = $stats[$source_type]['queued_characters'];
    }

    return $stats;
}

function aitmt_fallback_queue_source_type_label($source_type)
{
    $source_type = sanitize_key((string) $source_type);
    if ('elementor_popup'===$source_type) { return AITMT_Start::t('Elementor popup','Окно Elementor','Elementor ფანჯარა'); }
    if ('mixed' === $source_type) { return 'mixed'; }
    if ('' === $source_type) {
        return __('Legacy/missing source', 'ait-multilingual-translate');
    }

    if ('unknown' === $source_type) {
        return __('Unknown source', 'ait-multilingual-translate');
    }

    return $source_type;
}

function aitmt_fallback_queue_debug_report()
{
    global $wpdb;

    aitmt_fallback_maybe_create_translation_table();

    $report = array(
        'longest' => array(),
        'source_types' => array(),
        'object_ids' => array(),
        'field_keys' => array(),
        'duplicate_hashes' => array('groups' => 0, 'rows' => 0),
        'target_languages' => array(),
        'skipped_reasons' => array(),
        'rejected_samples' => array(),
    );
    $table = aitmt_fallback_translation_table_sql();
    if ('' === $table || !aitmt_fallback_translation_table_exists()) {
        return $report;
    }

    $report['longest'] = (array) $wpdb->get_results(
        $wpdb->prepare(
            "SELECT source_hash, target_language, source_type, object_id, field_key, CHAR_LENGTH(source_text) AS characters, LEFT(source_text, 180) AS sample FROM {$table} WHERE status = %s AND source_type <> %s AND source_type <> %s AND CHAR_LENGTH(source_text) BETWEEN 3 AND 1200 AND source_text NOT LIKE %s AND source_text NOT LIKE %s ORDER BY CHAR_LENGTH(source_text) DESC LIMIT %d",
            'queued',
            '',
            'unknown',
            'data:%',
            '%;base64,%',
            50
        ),
        ARRAY_A
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Diagnostic query has prepared values and a validated table name.

    $report['source_types'] = (array) $wpdb->get_results(
        $wpdb->prepare(
            "SELECT source_type, COUNT(*) AS rows_count, COUNT(DISTINCT source_hash) AS unique_sources, COALESCE(SUM(CHAR_LENGTH(source_text)), 0) AS characters FROM {$table} WHERE status = %s GROUP BY source_type ORDER BY rows_count DESC, characters DESC LIMIT %d",
            'queued',
            50
        ),
        ARRAY_A
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Diagnostic query has prepared values and a validated table name.

    $report['object_ids'] = (array) $wpdb->get_results(
        $wpdb->prepare(
            "SELECT object_id, COUNT(*) AS rows_count, COUNT(DISTINCT source_hash) AS unique_sources, COALESCE(SUM(CHAR_LENGTH(source_text)), 0) AS characters FROM {$table} WHERE status = %s GROUP BY object_id ORDER BY rows_count DESC, characters DESC LIMIT %d",
            'queued',
            50
        ),
        ARRAY_A
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Diagnostic query has prepared values and a validated table name.

    $report['field_keys'] = (array) $wpdb->get_results(
        $wpdb->prepare(
            "SELECT field_key, COUNT(*) AS rows_count, COUNT(DISTINCT source_hash) AS unique_sources, COALESCE(SUM(CHAR_LENGTH(source_text)), 0) AS characters FROM {$table} WHERE status = %s GROUP BY field_key ORDER BY rows_count DESC, characters DESC LIMIT %d",
            'queued',
            50
        ),
        ARRAY_A
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Diagnostic query has prepared values and a validated table name.

    $duplicate_row = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT COUNT(*) AS groups_count, COALESCE(SUM(rows_count), 0) AS rows_count FROM (SELECT source_hash, target_language, COUNT(*) AS rows_count FROM {$table} WHERE status = %s GROUP BY source_hash, target_language) aitmt_duplicates WHERE rows_count > 1",
            'queued'
        ),
        ARRAY_A
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Diagnostic query has prepared values and a validated table name.

    if (is_array($duplicate_row)) {
        $report['duplicate_hashes'] = array(
            'groups' => absint($duplicate_row['groups_count'] ?? 0),
            'rows' => absint($duplicate_row['rows_count'] ?? 0),
        );
    }

    $report['target_languages'] = (array) $wpdb->get_results(
        $wpdb->prepare(
            "SELECT target_language, COUNT(*) AS rows_count, COUNT(DISTINCT source_hash) AS unique_sources, COALESCE(SUM(CHAR_LENGTH(source_text)), 0) AS characters FROM {$table} WHERE status = %s GROUP BY target_language ORDER BY rows_count DESC, characters DESC",
            'queued'
        ),
        ARRAY_A
    ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Diagnostic query has prepared values and a validated table name.

    $rejected_log = aitmt_fallback_rejected_strings_log();
    $report['skipped_reasons'] = isset($rejected_log['reasons']) && is_array($rejected_log['reasons']) ? $rejected_log['reasons'] : array();
    $report['rejected_samples'] = isset($rejected_log['samples']) && is_array($rejected_log['samples']) ? array_slice($rejected_log['samples'], 0, 50) : array();

    return $report;
}

function aitmt_fallback_process_queue($limit = 25, $external_lock = '',$front=0)
{
    global $wpdb;

    aitmt_fallback_maybe_create_translation_table();

    $lock = (string) $external_lock;
    $release_lock = false;

    if ('' === $lock) {
        $lock = aitmt_fallback_acquire_queue_lock('process_queue');
        if (is_wp_error($lock)) {
            return array(
                'ok' => false,
                'message' => $lock->get_error_message(),
                'processed' => 0,
                'locked' => true,
                'error_code' => $lock->get_error_code(),
                'error_status' => absint($lock->get_error_data('status')),
            );
        }
        $release_lock = true;
    }

    try {
        $limit = aitmt_fallback_provider_batch_limit('', $limit);
        $table = aitmt_fallback_translation_table_sql();
        if ('' === $table) {
            return array(
                'ok' => false,
                'message' => 'Translation table is not available.',
                'processed' => 0,
            );
        }

        $stale = aitmt_fallback_reset_stale_processing_rows();
        aitmt_fallback_mark_exhausted_queued_rows();

        $scope = aitmt_fallback_queue_language_sql() . AITMT_Front_Run::condition($front);
        if ($front && $front!==AITMT_Front_Run::front()) {
            return array('ok'=>false,'processed'=>0,'error_code'=>'aitmt_front_changed','message'=>'Homepage changed. Scan again.');
        }
        // Choose an affordable route before claiming rows. reserve() remains the authority.
        $options = aitmt_fallback_options();
        $home_id = absint(get_option('page_on_front'));
        $priority = "attempt_count ASC, CASE WHEN source_type IN ('menu','litho-mega-menu') THEN 0
            WHEN object_id = {$home_id} AND {$home_id} > 0 AND source_type IN ('page','elementor','page_meta','page_load') THEN 1
            WHEN source_type='elementor_popup' THEN 1
            WHEN source_type IN ('page','elementor','page_load') THEN 2
            WHEN source_type IN ('elementor_library','sectionbuilder') THEN 4 ELSE 3 END, updated_at, id";
        $room = AITMT_Dispatch_Budget::room(aitmt_fallback_active_provider(), $options);
        $fit = null === $room ? '' : ' AND CHAR_LENGTH(source_text) <= ' . absint($room);
        $route = $wpdb->get_var($wpdb->prepare(
            "SELECT target_language FROM {$table} WHERE {$scope} AND status='queued' AND attempt_count < %d
            AND source_type NOT IN ('','unknown') AND (%d = 1 OR CHAR_LENGTH(source_text) <= %d)
            ORDER BY {$priority} LIMIT 1", aitmt_fallback_retry_limit(), (int) is_null($room), absint($room)
        ));
        if (!$route && $fit && !$wpdb->last_error) {
            // No row fits. Let one row go through the usual cache, skip and quota handling.
            $fit = '';
            $limit = 1;
            $route = $wpdb->get_var($wpdb->prepare(
                "SELECT target_language FROM {$table} WHERE {$scope} AND status='queued' AND attempt_count < %d
                AND source_type NOT IN ('','unknown') ORDER BY {$priority} LIMIT 1", aitmt_fallback_retry_limit()
            ));
        }
        if ($wpdb->last_error) {
            return array('ok'=>false, 'processed'=>0, 'error_code'=>'aitmt_queue_read', 'message'=>'Unable to select a translation route.');
        }
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, source_hash, source_text, source_language, target_language, source_type, object_id, field_key FROM {$table} WHERE {$scope} AND target_language = %s AND status = %s AND attempt_count < %d AND source_type <> %s AND source_type <> %s {$fit} ORDER BY {$priority} LIMIT %d",
                (string) $route,
                'queued',
                aitmt_fallback_retry_limit(),
                '',
                'unknown',
                $limit
            ),
            ARRAY_A
        ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is validated by aitmt_fallback_translation_table_sql(); values are prepared above.

        if ($wpdb->last_error || !is_array($rows)) {
            return array('ok'=>false, 'processed'=>0, 'error_code'=>'aitmt_queue_read', 'message'=>'Unable to read the translation queue.');
        }
        if (empty($rows)) {
            $estimate = aitmt_fallback_queue_estimate();
            $message = (!empty($estimate['unknown_queued']) || !empty($estimate['technical_queued']))
                ? sprintf('No safe billable queue items are ready. %1$d unknown and %2$d technical/non-translatable queued item(s) are blocked and will not be sent to the provider.', absint($estimate['unknown_queued']), absint($estimate['technical_queued']))
                : 'Queue is empty.';

            return array(
                'ok' => true,
                'message' => $message,
                'processed' => 0,
                'stale_requeued' => absint($stale['requeued'] ?? 0),
                'stale_failed' => absint($stale['failed'] ?? 0),
            );
        }

        $groups = array();
        foreach ($rows as $row) {
            $key = $row['source_language'] . '|' . $row['target_language'];

            if (!isset($groups[$key])) {
                $groups[$key] = array(
                    'source_language' => $row['source_language'],
                    'target_language' => $row['target_language'],
                    'rows' => array(),
                );
            }

            $groups[$key]['rows'][] = $row;
        }

        $options = aitmt_fallback_options();
        $processed = 0;
        $skipped = 0;
        $cached = 0;
        $failed = 0;
        $routes = array();
        $review_count = 0;
        $now = current_time('mysql');
        $status = '1' === $options['draft_mode'] ? 'draft' : 'published';

        foreach ($groups as $group) {
            $group['rows'] = AITMT_Dispatch_Budget::pack_rows($group['rows'], $room);
            $batch_id = aitmt_fallback_queue_batch_id('queue');
            $claimed_rows = aitmt_fallback_claim_queue_rows($table, $group['rows'], $batch_id);
            if (empty($claimed_rows)) {
                continue;
            }

            $source_language = $group['source_language'];
            $target_language = $group['target_language'];
            $routes[] = $source_language . ' -> ' . $target_language;
            $segments = array();
            $source_type = 'queue';
            $invalid_rows = array();
            $valid_claimed_rows = array();
            $current_units = array();

            foreach ($claimed_rows as $row) {
                if (!aitmt_fallback_is_valid_queue_source_type($row['source_type'] ?? '')) {
                    aitmt_fallback_record_rejected_string('unknown_source_type', $row['source_text'] ?? '', array(
                        'source_type' => isset($row['source_type']) ? $row['source_type'] : '',
                        'object_id' => isset($row['object_id']) ? absint($row['object_id']) : 0,
                        'field_key' => isset($row['field_key']) ? $row['field_key'] : '',
                    ));
                    $invalid_rows['unknown_source_type'][] = $row;
                    continue;
                }

                if (!AITMT_Scanner::queue_row_enabled($row, $options)) {
                    aitmt_fallback_record_rejected_string('disabled_or_unpublished_source', $row['source_text'] ?? '', array(
                        'source_type' => $row['source_type'] ?? '',
                        'object_id' => isset($row['object_id']) ? absint($row['object_id']) : 0,
                        'field_key' => isset($row['field_key']) ? $row['field_key'] : '',
                    ));
                    $why = 'page_load' === ($row['source_type'] ?? '') ? AITMT_Public_Coverage::row_reason($row,$options) : 'disabled_or_unpublished_source';
                    $invalid_rows[$why][] = $row;
                    continue;
                }

                if (!AITMT_Scanner::matches_current_post_unit($row, $options, $current_units)) {
                    $invalid_rows['source_changed_or_missing'][] = $row;
                    continue;
                }

                if (!aitmt_fallback_is_translatable_text($row['source_text'] ?? '', true, array(
                    'source_type' => $row['source_type'] ?? '',
                    'object_id' => isset($row['object_id']) ? absint($row['object_id']) : 0,
                    'field_key' => isset($row['field_key']) ? $row['field_key'] : '',
                ))) {
                    $invalid_rows['non_translatable_text'][] = $row;
                    continue;
                }

                $valid_claimed_rows[] = $row;
                $segments[$row['source_hash']] = $row['source_text'];
                if (!empty($row['source_type']) && 'unknown' !== $row['source_type']) {
                    $source_type = sanitize_key((string) $row['source_type']);
                }
            }

            foreach ($invalid_rows as $reason => $rejected) {
                $skipped += aitmt_fallback_mark_processing_rows_skipped($table, $rejected, $reason);
            }

            $published_existing = aitmt_fallback_get_existing_translations($segments, $source_language, $target_language, true, false);
            $known_existing = aitmt_fallback_get_existing_translations($segments, $source_language, $target_language, true, true);
            $cached_hashes = array_intersect_key($segments, $known_existing);
            $segments = array_diff_key($segments, $known_existing);

            if (!empty($cached_hashes)) {
                foreach ($valid_claimed_rows as $row) {
                    $hash = (string) $row['source_hash'];
                    if (!isset($cached_hashes[$hash], $known_existing[$hash])) {
                        continue;
                    }
                    $cached_status = isset($published_existing[$hash]) ? 'published' : 'draft';
                    $updated = $wpdb->update(
                        $table,
                        array(
                            'translated_text' => (string) $known_existing[$hash],
                            'status' => $cached_status,
                            'provider' => 'translation_memory',
                            'failed_reason' => '',
                            'batch_id' => '',
                            'updated_at' => $now,
                        ),
                        array('id' => (int) $row['id'], 'status' => 'processing', 'batch_id' => $batch_id),
                        array('%s', '%s', '%s', '%s', '%s', '%s'),
                        array('%d', '%s', '%s')
                    ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is validated by aitmt_fallback_translation_table_sql().
                    if (false !== $updated) {
                        $cached++;
                        if ($updated > 0 && 'published' === $cached_status) { do_action('litespeed_purge', aitmt_cache_text_tag($target_language, $hash)); }
                    }
                }
            }

            if (empty($segments)) {
                continue;
            }

            $review_items = array();
            $dispatch_sources = array_unique(array_column(array_filter($valid_claimed_rows, static function ($r) use ($segments) {
                return isset($segments[$r['source_hash']]);
            }), 'source_type'));
            $translated = aitmt_fallback_translate_with_provider($segments, $source_language, $target_language, array(
                'on_review' => static function ($hash, $detail) use (&$review_items) { $review_items[$hash] = $detail; },
                'source_type' => count($dispatch_sources) > 1 ? 'mixed' : (reset($dispatch_sources) ?: $source_type),
                'batch_id' => $batch_id,
                'before_dispatch' => static function () use ($wpdb, $table, $batch_id, $segments, &$valid_claimed_rows) {
                    $changed = $wpdb->query($wpdb->prepare(
                        "UPDATE {$table} SET attempt_count = attempt_count + 1 WHERE status = 'processing' AND batch_id = %s",
                        $batch_id
                    ));
                    if ($changed !== count($segments)) {
                        return new WP_Error('aitmt_queue_locked', 'Queue ownership changed before dispatch.');
                    }
                    foreach ($valid_claimed_rows as &$row) {
                        $row['attempt_count']++;
                    }
                    return true;
                },
            ));

            if (is_wp_error($translated)) {
                $event_context = array(
                    'provider'=>aitmt_fallback_active_provider(),
                    'error_code'=>sanitize_key($translated->get_error_code()),
                    'status'=>absint($translated->get_error_data()['status'] ?? 0),
                );
                if (in_array($translated->get_error_code(), array('aitmt_run_limit','aitmt_requests_per_day','aitmt_daily_quota','aitmt_monthly_quota','aitmt_requests_per_minute','aitmt_tokens_per_minute'),true)) {
                    aitmt_fallback_log_event('local_limit',$translated->get_error_message(),$event_context);
                } else {
                    aitmt_fallback_log($translated->get_error_message(),$event_context);
                }
                $mm_review = array('aitmt_mm_markup'=>'mm_markup','aitmt_mm_size'=>'mm_size','aitmt_mm_unchanged'=>'mm_unchanged','aitmt_wrong_target_language'=>'target_script_uncertain');
                if ('mymemory' === aitmt_fallback_active_provider() && isset($mm_review[$translated->get_error_code()]) && 1 === count($segments)) {
                    foreach ($valid_claimed_rows as $row) {
                        $review_count += (int)$wpdb->update($table,
                            array('status'=>'failed','provider'=>aitmt_fallback_active_provider(),'failed_reason'=>'review:'.$mm_review[$translated->get_error_code()].':pre_restore:0','updated_at'=>$now),
                            array('id'=>(int)$row['id'],'status'=>'processing','batch_id'=>$batch_id));
                    }
                    continue;
                }
                if ('aitmt_request_char_limit' === $translated->get_error_code() && 1 === count($segments)) {
                    $failed += aitmt_fallback_mark_processing_rows_failed($table, $valid_claimed_rows, $translated->get_error_message());
                    continue;
                }
                $failure_counts = aitmt_fallback_mark_processing_rows_after_failure($table, $valid_claimed_rows, $translated->get_error_message());

                return array(
                    'ok' => false,
                    'message' => $translated->get_error_message(),
                    'processed' => $processed,
                    'source_language' => $source_language,
                    'target_language' => $target_language,
                    'routes' => implode(', ', $routes),
                    'batch_id' => $batch_id,
                    'skipped' => $skipped,
                    'cached' => $cached,
                    'failed' => $failed + absint($failure_counts['failed'] ?? 0),
                    'requeued' => absint($failure_counts['requeued'] ?? 0),
                    'review' => $review_count,
                    'error_code' => $translated->get_error_code(),
                    'error_status' => absint($translated->get_error_data()['status'] ?? 0),
                    'retry_at' => absint($translated->get_error_data()['retry_at'] ?? 0),
                );
            }

            foreach ($valid_claimed_rows as $row) {
                if (!isset($segments[$row['source_hash']])) {
                    continue;
                }

                if (isset($review_items[$row['source_hash']])) {
                    list($reason,$length) = $review_items[$row['source_hash']];
                    // Keep the batch and immutable row metadata; never store the rejected response.
                    $review_count += (int)$wpdb->update($table, array('status'=>'failed','provider'=>aitmt_fallback_active_provider(),'failed_reason'=>'review:'.$reason.':pre_restore:'.$length,'updated_at'=>$now),
                        array('id'=>(int)$row['id'],'status'=>'processing','batch_id'=>$batch_id));
                    continue;
                }
                if (!isset($translated[$row['source_hash']])) {
                    aitmt_fallback_mark_processing_rows_after_failure($table, array($row), 'Provider did not return a translation for this string.');
                    $failed++;
                    continue;
                }

                $updated = $wpdb->update(
                    $table,
                    array(
                        'translated_text' => (string) $translated[$row['source_hash']],
                        'status' => $status,
                        'provider' => aitmt_fallback_active_provider(),
                        'failed_reason' => '',
                        'batch_id' => '',
                        'updated_at' => $now,
                    ),
                    array('id' => (int) $row['id'], 'status' => 'processing', 'batch_id' => $batch_id),
                    array('%s', '%s', '%s', '%s', '%s', '%s'),
                    array('%d', '%s', '%s')
                ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is validated by aitmt_fallback_translation_table_sql().

                if ($updated > 0) {
                    $processed++;
                    if ('published' === $status) { do_action('litespeed_purge', aitmt_cache_text_tag($target_language, $row['source_hash'])); }
                    do_action('aitmt_translation_updated', (int) $row['object_id'], $target_language, $status);
                }
            }
        }

        return array(
            'ok' => true,
            'message' => sprintf(/* translators: 1: number of translated strings, 2: language pair count. */ __('Translated %1$d strings across %2$d language pairs.', 'ait-multilingual-translate'), $processed, count($groups)),
            'processed' => $processed,
            'skipped' => $skipped,
            'cached' => $cached,
            'failed' => $failed,
            'routes' => implode(', ', $routes),
            'review' => $review_count,
            'stale_requeued' => absint($stale['requeued'] ?? 0),
            'stale_failed' => absint($stale['failed'] ?? 0),
        );
    } finally {
        if ($release_lock) {
            aitmt_fallback_release_queue_lock($lock);
        }
    }
}
function aitmt_fallback_enqueue_post_strings($post_id)
{
    $post_id = absint($post_id);
    $post = get_post($post_id);
    if (!$post || 'publish' !== $post->post_status) {
        return array('strings' => 0, 'queued' => 0);
    }

    $options = aitmt_fallback_options();
    $source_buckets = AITMT_Scanner::collect_post($post_id, $options);
    if (empty($source_buckets)) {
        return array('strings' => 0, 'queued' => 0);
    }

    $source_language = aitmt_fallback_source_language();
    $target_languages = array_values(array_diff(aitmt_fallback_enabled_languages(), array($source_language)));
    $unique = array();
    $queued = 0;
    foreach ($source_buckets as $source_type => $items) {
        foreach ((array) $items as $hash => $item) {
            $text = is_array($item) ? (string) ($item['text'] ?? '') : (string) $item;
            $object_id = is_array($item) ? absint($item['object_id'] ?? $post_id) : $post_id;
            $field_key = is_array($item) ? aitmt_fallback_normalize_field_key($item['field_key'] ?? '') : '';
            if ('' === $text) {
                continue;
            }
            $unique[aitmt_fallback_translation_hash($text)] = true;
            foreach ($target_languages as $target_language) {
                if (aitmt_fallback_enqueue_translation($text, $source_language, $target_language, $source_type, $object_id, $field_key)) {
                    $queued++;
                }
            }
        }
    }

    return array(
        'strings' => count($unique),
        'queued' => $queued,
    );
}

function aitmt_fallback_scan_saved_post($post_id, $post, $update)
{
    $options = aitmt_fallback_options();

    if ('1' !== $options['scan_on_save']) {
        return;
    }

    if (defined('WP_IMPORTING') && WP_IMPORTING) {
        return;
    }

    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
        return;
    }

    if (!$post || 'publish' !== $post->post_status) {
        return;
    }

    $post_type = get_post_type($post_id);
    $post_types = get_post_types(array('public' => true), 'names');

    if (!in_array($post_type, $post_types, true) || 'attachment' === $post_type) {
        return;
    }

    $result = aitmt_fallback_enqueue_post_strings($post_id);
    update_option('aitmt_last_auto_scan', array(
        'post_id' => absint($post_id),
        'post_type' => $post_type,
        'strings' => (int) $result['strings'],
        'queued' => (int) $result['queued'],
        'created_at' => current_time('mysql'),
    ), false);
}

function aitmt_fallback_worker_state()
{
    $state = get_option('aitmt_worker_state', array());
    $state = wp_parse_args(is_array($state) ? $state : array(), array(
        'status' => 'stopped',
        'started_at' => '',
        'completed_at' => '',
        'initial' => 0,
        'processed' => 0,
        'remaining' => 0,
        'failed' => 0,
        'skipped' => 0,
        'cached' => 0,
        'last_batch' => '',
        'last_message' => '',
    ));
    $state['remaining'] = AITMT_Start::remaining($state);
    if (in_array($state['status'],array('blocked_configuration','run_limit'),true) && 'aitmt_run_limit'===($state['last_error_code']??'')) {
        $state['status']='run_limit';
        $state['last_message']=AITMT_Start::t('The next request exceeds the approved volume. Recalculate remaining texts before sending more.',
            'Следующий запрос превысит подтверждённый объём. Пересчитайте остаток перед продолжением.',
            'შემდეგი მოთხოვნა ლიმიტს გადააჭარბებს. დარჩენილი ტექსტები ხელახლა გამოთვალეთ.');
    }
    if ('quota_reached' === $state['status']) {
        $state['status'] = 'paused';
        $state['last_message'] = __('The previous version stopped at a limit. Review your budget before resuming.', 'ait-multilingual-translate');
    } elseif (in_array($state['status'], array('cooldown', 'provider_cooldown'), true)) {
        $state['status'] = 'waiting_for_provider';
    } elseif ('completed' === $state['status'] && $state['remaining'] > 0) {
        $state['status'] = 'idle';
        $state['last_message'] = __('Eligible jobs are waiting to start.', 'ait-multilingual-translate');
    }
    return $state;
}

function aitmt_fallback_worker_error_status($error_code, $error_status = 0, $locked = false)
{
    $error_code = sanitize_key((string) $error_code);
    if ($locked || 'aitmt_queue_locked' === $error_code) {
        return 'waiting_for_lock';
    }

    $quota_codes = array(
        'aitmt_requests_per_minute',
        'aitmt_tokens_per_minute',
        'aitmt_requests_per_day',
        'aitmt_request_char_limit',
        'aitmt_estimated_cost_limit',
        'aitmt_daily_quota',
        'aitmt_monthly_quota',
    );
    if (in_array($error_code, $quota_codes, true)) {
        $states = array('aitmt_requests_per_minute' => 'waiting_for_rate_limit', 'aitmt_tokens_per_minute' => 'waiting_for_rate_limit',
            'aitmt_requests_per_day' => 'waiting_for_daily_quota', 'aitmt_daily_quota' => 'waiting_for_daily_quota',
            'aitmt_monthly_quota' => 'waiting_for_monthly_quota');
        return $states[$error_code] ?? 'blocked_configuration';
    }
    if ('aitmt_run_limit' === $error_code) { return 'run_limit'; }
    if ('aitmt_budget_busy' === $error_code) {
        return 'waiting_for_lock';
    }
    if (in_array($error_code, array('aitmt_provider_cooldown', 'aitmt_remote_limit', 'http_request_failed'), true) || 429 === absint($error_status) || $error_status >= 500) {
        return 'waiting_for_provider';
    }
    if (in_array($error_status, array(400, 401, 403), true) || strpos($error_code, 'missing_') !== false) {
        return 'blocked_configuration';
    }

    return 'failed';
}

function aitmt_fallback_schedule_worker_now(&$state)
{
    $hook = 'aitmt_fallback_worker_event';
    $next = wp_next_scheduled($hook);
    $due = time() + 1;
    if ($next && $next <= $due) { return; }
    if ($next) { wp_clear_scheduled_hook($hook); }
    $scheduled = wp_schedule_single_event($due, $hook, array(), true);
    if (is_wp_error($scheduled) && !wp_next_scheduled($hook)) {
        $state['status'] = 'paused';
        $state['last_message'] = __('Could not schedule the queue. Check WP-Cron and resume.', 'ait-multilingual-translate');
        aitmt_fallback_log($state['last_message'], array('code'=>$scheduled->get_error_code()));
        update_option('aitmt_worker_state', $state, false);
    }
}

function aitmt_fallback_start_worker($front=0,$approved=false,$plan=array())
{
    $queued = aitmt_fallback_queued_count(true,$front);
    $estimate = aitmt_fallback_queue_estimate(false,$front);
    if (!empty($estimate['unknown_queued']) || !empty($estimate['technical_queued'])) {
        $state = aitmt_fallback_worker_state();
        $state['status'] = 'blocked';
        $state['remaining'] = $queued;
        $state['last_message'] = __('Background translation is blocked until unknown and technical queue rows are reviewed or cleared.', 'ait-multilingual-translate');
        update_option('aitmt_worker_state', $state, false);
        return $state;
    }
    $state = array(
        'front_run' => absint($front),
        'approved_run' => (bool)$approved,
        'plan'=>$plan,
        'run_id' => wp_generate_uuid4(),
        'status' => $queued > 0 ? 'running' : 'completed',
        'started_at' => current_time('mysql'),
        'completed_at' => $queued > 0 ? '' : current_time('mysql'),
        'initial' => $queued,
        'processed' => 0,
        'remaining' => $queued,
        'failed' => 0,
        'skipped' => 0,
        'cached' => 0,
        'last_batch' => '',
        'last_message' => $queued > 0 ? __('Background translation worker started.', 'ait-multilingual-translate') : __('Queue is empty.', 'ait-multilingual-translate'),
    );
    update_option('aitmt_worker_state', $state, false);
    if ($queued > 0) { aitmt_fallback_schedule_worker_now($state); }
    return $state;
}

function aitmt_fallback_worker_control_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }
    check_admin_referer('aitmt_worker_control');
    $operation = isset($_POST['operation']) ? sanitize_key(wp_unslash((string) $_POST['operation'])) : '';
    $state = aitmt_fallback_worker_state();

    if ('preview'===($state['status']??'') && in_array($operation,array('run','resume'),true)) {
        wp_safe_redirect(AITMT_Workspace::url());
        exit;
    }
    if ('pause' === $operation) {
        $state['status'] = 'paused';
        $state['last_message'] = __('Worker paused by an administrator.', 'ait-multilingual-translate');
    } elseif ('resume' === $operation) {
        $state['status'] = 'running';
        unset($state['mm_samples'],$state['retry_at'],$state['mm_outages']);
        $state['last_message'] = __('Worker resumed.', 'ait-multilingual-translate');
        unset($state['last_error_code']);
        update_option('aitmt_worker_state', $state, false);
        aitmt_fallback_schedule_worker_now($state);
        wp_safe_redirect(!empty($_POST['guided']) ? AITMT_Workspace::url('',array(),'aitmt-start') : admin_url('admin.php?page=ait-multilingual-translate-scanner#aitmt-worker'));
        exit;
    } elseif ('stop' === $operation) {
        $state['status'] = 'stopped';
        $state['last_message'] = __('Worker stopped by an administrator. Queued rows were preserved.', 'ait-multilingual-translate');
        wp_clear_scheduled_hook('aitmt_fallback_worker_event');
    } elseif ('run' === $operation) {
        if (!empty($state['plan'])) {
            wp_safe_redirect(AITMT_Workspace::url());
            exit;
        }
        $state = aitmt_fallback_start_worker(absint($state['front_run']??0));
    } elseif ('reschedule' === $operation) {
        wp_clear_scheduled_hook('aitmt_fallback_process_queue_event');
        aitmt_fallback_sync_cron_schedule();
        $state['last_message'] = __('Background schedule was rebuilt.', 'ait-multilingual-translate');
    } elseif ('clear_lock' === $operation) {
        $lock = aitmt_fallback_queue_lock_status();
        if (empty($lock['active'])) {
            delete_option('aitmt_queue_lock');
            $state['last_message'] = __('Stale queue lock cleared.', 'ait-multilingual-translate');
        } else {
            $state['last_message'] = __('The queue lock is active and was not cleared.', 'ait-multilingual-translate');
        }
    }
    update_option('aitmt_worker_state', $state, false);
    wp_safe_redirect(!empty($_POST['guided']) ? AITMT_Workspace::url('',array(),'aitmt-start') : admin_url('admin.php?page=ait-multilingual-translate-scanner'));
    exit;
}

function aitmt_fallback_save_background_settings_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }
    check_admin_referer('aitmt_save_background_settings');
    $options = get_option('aitmt_options', array());
    $options = is_array($options) ? $options : array();
    $interval = isset($_POST['cron_interval']) ? absint($_POST['cron_interval']) : 300;
    $options['cron_enabled'] = empty($_POST['cron_enabled']) ? '0' : '1';
    $options['cron_interval'] = in_array($interval, array(60, 120, 300, 600, 900, 1800, 3600), true) ? $interval : 300;
    $options['cron_max_batches'] = max(1, min(10, absint($_POST['cron_max_batches'] ?? 2)));
    $options['cron_max_runtime'] = max(5, min(120, absint($_POST['cron_max_runtime'] ?? 20)));
    $options['max_segments_per_request'] = max(1, min(100, absint($_POST['max_segments_per_request'] ?? 5)));
    update_option('aitmt_options', $options, false);
    wp_clear_scheduled_hook('aitmt_fallback_process_queue_event');
    aitmt_fallback_sync_cron_schedule();
    if ('1' === $options['cron_enabled'] && aitmt_fallback_queued_count() > 0 && empty(aitmt_fallback_worker_state()['front_run']) && empty(aitmt_fallback_worker_state()['plan'])) {
        aitmt_fallback_start_worker();
    }
    wp_safe_redirect(admin_url('admin.php?page=ait-multilingual-translate-scanner'));
    exit;
}

function aitmt_fallback_cron_schedules($schedules)
{
    $intervals = array(
        60 => __('Every 1 minute', 'ait-multilingual-translate'),
        120 => __('Every 2 minutes', 'ait-multilingual-translate'),
        300 => __('Every 5 minutes', 'ait-multilingual-translate'),
        600 => __('Every 10 minutes', 'ait-multilingual-translate'),
        900 => __('Every 15 minutes', 'ait-multilingual-translate'),
        1800 => __('Every 30 minutes', 'ait-multilingual-translate'),
        3600 => __('Hourly', 'ait-multilingual-translate'),
    );
    foreach ($intervals as $seconds => $display) {
        $schedules['aitmt_' . $seconds] = array(
            'interval' => $seconds,
            'display' => $display,
        );
    }
    return $schedules;
}

function aitmt_fallback_sync_cron_schedule()
{
    $options = aitmt_fallback_options();
    $hook = 'aitmt_fallback_process_queue_event';
    $scheduled = wp_next_scheduled($hook);
    $interval = absint($options['cron_interval'] ?? 300);
    $schedule = 'aitmt_' . $interval;
    $event = function_exists('wp_get_scheduled_event') ? wp_get_scheduled_event($hook) : false;

    if ('1' === $options['cron_enabled']) {
        if ($event && isset($event->schedule) && $schedule !== $event->schedule) {
            wp_clear_scheduled_hook($hook);
            $scheduled = false;
        }
        if (!$scheduled) {
            $result = wp_schedule_event(time() + min(60, $interval), $schedule, $hook, array(), true);
            if (is_wp_error($result)) {
                aitmt_fallback_log($result->get_error_message(), array('code'=>$result->get_error_code(), 'source'=>'cron'));
            }
        }

        return;
    }

    if ($scheduled) {
        wp_clear_scheduled_hook($hook);
    }
}

/** Serialize browser and WP-Cron ticks, including the worker counters and rescheduling.
 * A stale lease can be reclaimed only if its stored value has not changed.
 */
function aitmt_fallback_cron_process_queue($assisted=false)
{
    global $wpdb;
    $key='aitmt_worker_lease';
    $now=time();
    $token=($now+max(300,aitmt_fallback_queue_lock_ttl())).':'.wp_generate_uuid4();
    $got=$wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,'no')",$key,$token));
    if (0===$got) {
        $held=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$key));
        if ($held && (int)$held<=$now) {
            $got=$wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND option_value=%s",$token,$key,$held));
        }
    }
    if (1!==$got) {
        if (true!==$assisted && !wp_next_scheduled('aitmt_fallback_worker_event')) { wp_schedule_single_event(time()+30,'aitmt_fallback_worker_event'); }
        return;
    }
    try {
        if (true===$assisted) {
            $current=get_option('aitmt_worker_state',array());
            $next=wp_next_scheduled('aitmt_fallback_worker_event');
            if (empty($current['approved_run']) || empty($current['remaining'])
                || ('running'!==$current['status'] && 0!==strpos($current['status'],'waiting_for_'))
                || ($current['retry_at']??0)>$now || ($next && $next>$now+1)) { return; }
            if ($next) { wp_unschedule_event($next,'aitmt_fallback_worker_event'); }
        }
        $run=get_option('aitmt_worker_state',array());
        if (!empty($run['plan']) && ('running'===($run['status']??'') || 0===strpos($run['status']??'','waiting_for_'))) {
            if (!AITMT_Start::valid($run['plan'])) {
                $run['status']='paused';
                $run['last_message']=AITMT_Start::t('Settings changed. Recalculate before continuing.','Настройки изменились. Пересчитайте объём перед запуском.','პარამეტრები შეიცვალა. ხელახლა გამოთვალეთ მოცულობა.');
                update_option('aitmt_worker_state',$run,false);
                return;
            }
            AITMT_Start::enter($run['plan']);
        }
        try { aitmt_fallback_run_worker_tick(); }
        finally { AITMT_Start::leave(); }
    } finally {
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name=%s AND option_value=%s",$key,$token));
    }
}

function aitmt_fallback_assist_worker()
{
    if (!current_user_can('manage_options')) { wp_send_json_error(null,403); }
    check_ajax_referer('aitmt_worker_tick');
    aitmt_fallback_cron_process_queue(true);
    AITMT_Live::respond();
}

function aitmt_fallback_run_worker_tick()
{
    $options = aitmt_fallback_options();
    $worker = aitmt_fallback_worker_state();
    if (!empty($worker['plan']) && !in_array($worker['status'],array('running'),true) && 0!==strpos($worker['status'],'waiting_for_')) { return; }

    $local_wake = !empty($worker['started_at']) && in_array($worker['status'], array('waiting_for_daily_quota','waiting_for_monthly_quota'), true)
        && get_transient('aitmt_local_quota_wake') === array($worker['started_at'],$worker['status'],$worker['retry_at']??0)
        && !aitmt_fallback_provider_cooldown_remaining();
    if ($local_wake) { delete_transient('aitmt_local_quota_wake'); }
    if (!$local_wake && strpos((string) $worker['status'], 'waiting_for_') === 0 && ($worker['retry_at'] ?? 0) > time()) {
        if (!wp_next_scheduled('aitmt_fallback_worker_event')) {
            wp_schedule_single_event($worker['retry_at'], 'aitmt_fallback_worker_event');
        }
        return;
    }
    if ('waiting_for_provider' === (string) $worker['status']) {
        $cooldown = aitmt_fallback_provider_cooldown_remaining();
        if ($cooldown > 0) {
            if (!wp_next_scheduled('aitmt_fallback_worker_event')) {
                wp_schedule_single_event(time() + $cooldown + 1, 'aitmt_fallback_worker_event');
            }
            return;
        }
        $worker['status'] = 'running';
        update_option('aitmt_worker_state', $worker, false);
    } elseif (strpos((string) $worker['status'], 'waiting_for_') === 0) {
        $worker['status'] = 'running';
        update_option('aitmt_worker_state', $worker, false);
    }

    if ('1' === $options['cron_enabled'] && empty($worker['front_run']) && ('idle' === $worker['status'] || !get_option('aitmt_worker_state')) && aitmt_fallback_queued_count() > 0) {
        $worker = aitmt_fallback_start_worker();
    }
    if ('running' !== $worker['status']) {
        return;
    }
    $limit = max(1, min(100, absint($options['max_segments_per_request'] ?? 5)));
    $front=absint($worker['front_run']??0);
    $mm = 'mymemory' === aitmt_fallback_active_provider();
    $rpm = AITMT_Pace::rpm(aitmt_fallback_active_provider(),$options);
    $max_batches = max(1, min(10, absint($options['cron_max_batches'] ?? 2)));
    if (!empty($worker['plan']) && 'google_translate'===aitmt_fallback_active_provider()) { $max_batches=max(4,$max_batches); }
    $deadline = time() + max(5, min(120, absint($options['cron_max_runtime'] ?? 20)));
    $processed = 0;
    $skipped = 0;
    $cached = 0;
    $failed = 0;
    $batches = 0;
    $review = 0;
    $last = array('ok' => true, 'message' => __('Queue is empty.', 'ait-multilingual-translate'), 'processed' => 0);
    while ($batches < $max_batches && time() < $deadline && aitmt_fallback_queued_count(true,$front) > 0) {
        $control = get_option('aitmt_worker_state', array());
        if (in_array($control['status'] ?? '', array('paused', 'stopped'), true)) {
            return;
        }
        // Avoid claiming and requeueing another row when the rolling minute is full.
        if ($rpm && ($wait = AITMT_Dispatch_Budget::minute_wait(aitmt_fallback_active_provider(),$rpm))) {
            $last = array('ok'=>false,'error_code'=>'aitmt_requests_per_minute','retry_at'=>time()+$wait,
                'message'=>__('Waiting for a free request slot.', 'ait-multilingual-translate'));
            break;
        }
        if (absint($control['front_run']??0)!==$front || ($control['run_id']??'')!==($worker['run_id']??'') || ($control['started_at']??'')!==$worker['started_at']) { return; }
        $last = aitmt_fallback_process_queue($limit,'',$front);
        $processed += absint($last['processed'] ?? 0);
        $skipped += absint($last['skipped'] ?? 0);
        $cached += absint($last['cached'] ?? 0);
        $failed += absint($last['failed'] ?? 0);
        $review += absint($last['review'] ?? 0);
        $handled = absint($last['processed'] ?? 0) + absint($last['skipped'] ?? 0) + absint($last['cached'] ?? 0) + absint($last['failed'] ?? 0) + absint($last['review'] ?? 0);
        $batches++;
        if (empty($last['ok']) || $handled < 1) {
            break;
        }
    }
    $remaining = aitmt_fallback_queued_count(true,$front);
    $result = array_merge($last, array(
        'processed' => $processed,
        'skipped' => $skipped,
        'cached' => $cached,
        'failed' => $failed,
        'batches' => $batches,
        'review' => $review,
        'remaining' => $remaining,
        'created_at' => current_time('mysql'),
    ));
    update_option('aitmt_cron_queue_result', $result, false);

    $control = get_option('aitmt_worker_state', array());
    if (in_array($control['status'] ?? '', array('paused', 'stopped'), true)) {
        return;
    }
    if (absint($control['front_run']??0)!==$front || ($control['run_id']??'')!==($worker['run_id']??'') || ($control['started_at']??'')!==$worker['started_at']) { return; }
    if ('running' === $worker['status']) {
        $worker['processed'] = absint($worker['processed'] ?? 0) + $processed;
        $worker['skipped'] = absint($worker['skipped'] ?? 0) + $skipped;
        $worker['cached'] = absint($worker['cached'] ?? 0) + $cached;
        $worker['failed'] = absint($worker['failed'] ?? 0) + $failed;
        $worker['review'] = absint($worker['review'] ?? 0) + $review;
        if ($mm) {
            AITMT_Pace::sample($worker,$processed+$cached+$review+$skipped+$failed,time(),$rpm);
        } else { unset($worker['mm_samples'],$worker['mm_rate']); }
        unset($worker['retry_at']);
        $worker['last_error_code'] = sanitize_key($last['error_code'] ?? '');
        $worker['last_route'] = (string) ($last['routes'] ?? '');
        $worker['remaining'] = $remaining;
        $worker['last_batch'] = current_time('mysql');
        $worker['last_message'] = (string) ($last['message'] ?? '');
        // A service-wide outage must not work its way through every string in the queue.
        $temporary = $mm && in_array($last['error_code'] ?? '',array('aitmt_mm_transport','aitmt_mm_response','aitmt_mm_service'),true);
        if (!$mm || $processed || !empty($last['ok'])) { unset($worker['mm_outages']); }
        if (empty($last['ok'])) {
            $worker['status'] = aitmt_fallback_worker_error_status(
                (string) ($last['error_code'] ?? ''),
                absint($last['error_status'] ?? 0),
                !empty($last['locked'])
            );
            if ($temporary) {
                $worker['mm_outages'] = absint($worker['mm_outages'] ?? 0) + 1;
                $can_retry = $remaining && !empty($last['requeued']) && $worker['mm_outages'] < aitmt_fallback_retry_limit();
                $worker['status'] = $can_retry ? 'waiting_for_provider' : 'failed';
                if (!$can_retry) {
                    $worker['last_message'] .= ' ' . __('Automatic retries stopped. Test the connection and check pending and failed rows before restarting.', 'ait-multilingual-translate');
                }
            } elseif (in_array($last['error_code'] ?? '', array('aitmt_mm_config','aitmt_mm_pair','aitmt_mm_email'),true)) {
                $worker['status'] = 'blocked_configuration';
            }
            if (strpos($worker['status'], 'waiting_for_') === 0) {
                $times = array('waiting_for_lock' => time() + 10, 'waiting_for_rate_limit' => time() + 61,
                    'waiting_for_daily_quota' => strtotime('tomorrow 00:00 UTC'), 'waiting_for_monthly_quota' => strtotime('first day of next month 00:00 UTC'),
                    'waiting_for_provider' => time() + max(60, aitmt_fallback_provider_cooldown_remaining() + 1));
                $worker['retry_at'] = $times[$worker['status']];
                if ($temporary) {
                    $worker['retry_at'] = max($worker['retry_at'], time() + 60 * $worker['mm_outages']);
                }
                if ('aitmt_requests_per_minute' === ($last['error_code'] ?? '') && !empty($last['retry_at'])) {
                    $worker['retry_at'] = max(time()+1, (int)$last['retry_at']);
                }
                if (!wp_next_scheduled('aitmt_fallback_worker_event')) {
                    wp_schedule_single_event($worker['retry_at'], 'aitmt_fallback_worker_event');
                }
            }
        } elseif ($remaining < 1) {
            $worker['status'] = 'completed';
            $worker['completed_at'] = current_time('mysql');
        } else {
            if (!wp_next_scheduled('aitmt_fallback_worker_event')) {
                $delay = !empty($worker['plan']) ? 2 : 10;
                if ($mm) {
                    $wait = AITMT_Dispatch_Budget::minute_wait('mymemory',$rpm);
                    $delay = $wait ?: ($rpm ? max(1,min(10,(int)floor(60/$rpm))) : 2);
                    if ($wait) {
                        $worker['status'] = 'waiting_for_rate_limit';
                        $worker['retry_at'] = time()+$wait;
                        $worker['last_message'] = __('Waiting for a free request slot.', 'ait-multilingual-translate');
                    }
                }
                wp_schedule_single_event(time() + $delay, 'aitmt_fallback_worker_event');
            }
        }
        update_option('aitmt_worker_state', $worker, false);
    }
}

function aitmt_fallback_legacy_normalize_text($text)
{
    $text = html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', trim($text));

    return null === $text ? '' : $text;
}

function aitmt_fallback_normalize_text($text)
{
    $text = html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = str_replace(array("\r\n", "\r", "\xc2\xa0", "\xe2\x80\xaf"), array("\n", "\n", ' ', ' '), $text);
    $text = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{FEFF}]/u', '', $text);

    if (class_exists('Normalizer')) {
        $normalized = Normalizer::normalize($text, Normalizer::FORM_C);
        if (false !== $normalized) {
            $text = $normalized;
        }
    }

    $text = preg_replace('/[\p{Z}\s]+/u', ' ', trim($text));

    return null === $text ? '' : $text;
}

function aitmt_fallback_translation_hash($text)
{
    return hash('sha256', aitmt_fallback_normalize_text($text));
}

function aitmt_fallback_legacy_translation_hash($text)
{
    return hash('sha256', aitmt_fallback_legacy_normalize_text($text));
}

function aitmt_fallback_text_length($text)
{
    return function_exists('mb_strlen') ? mb_strlen((string) $text, 'UTF-8') : strlen((string) $text);
}

function aitmt_fallback_non_translatable_reason($text, $field_key = '')
{
    $text = trim((string) $text);
    $field_key = sanitize_key((string) $field_key);
    $length = aitmt_fallback_text_length($text);

    // Request-local protected tokens must never reach a provider or the
    // translation table. Their random component would create unstable hashes,
    // and a provider could alter the token before byte-safe restoration.
    if (class_exists('AITMT_Protected_Content') && AITMT_Protected_Content::is_placeholder($text)) {
        return 'protected_placeholder';
    }

    if ($length < 3) {
        return 'too_short';
    }

    if ($length > 1200) {
        return 'too_long';
    }

    if ('' !== $field_key && preg_match('/(^|_)(id|ids|uuid|guid|nonce|token|key|hash|class|classes|css|style|styles|script|scripts|url|href|src|srcset|icon|image|media|attachment|settings?|controls?|responsive|breakpoint|layout|template|widget_type|eltype|isinner)$/i', $field_key)) {
        return 'technical_field_key';
    }

    if (preg_match('/^data:(?:image|text|application|font|video|audio)\//i', $text) || false !== stripos($text, ';base64,')) {
        return 'data_uri';
    }

    if (preg_match('/^[A-Za-z0-9+\/]{160,}={0,2}$/', $text)) {
        return 'base64';
    }

    if (function_exists('is_serialized') && is_serialized($text)) {
        return 'serialized_php';
    }

    if (preg_match('/^[aObisC]:\d+:/', $text)) {
        return 'serialized_php';
    }

    if ((preg_match('/^\{.*\}$/s', $text) || preg_match('/^\[.*\]$/s', $text)) && null !== json_decode($text, true)) {
        return 'json';
    }

    if (preg_match('/^\{.*\}$/s', $text) || preg_match('/^\[.*\]$/s', $text)) {
        return 'settings_block';
    }

    if (preg_match('/^(https?:)?\/\//i', $text) || preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]+$/', $text)) {
        return 'url_or_email';
    }

    if (preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i', $text)) {
        return 'uuid';
    }

    if (preg_match('/^[a-f0-9]{16,}$/i', $text) || preg_match('/^[a-z0-9_-]{24,}$/i', $text)) {
        return 'hash_or_token';
    }

    if (preg_match('/^#[a-f0-9]{3,8}$/i', $text)) {
        return 'color_value';
    }

    if (preg_match('/^[\d\s[:punct:]]+$/u', $text) || preg_match('/^[\d\s.,:;+\-\/\\\\%€$£¥₾]+$/u', $text)) {
        return 'number_or_punctuation';
    }

    if (preg_match('/^(data-|aria-|class|id|style|href|src|srcset|alt|title|role|rel|target|width|height|sizes)[\w-]*\s*=/i', $text)) {
        return 'html_attribute';
    }

    // Sentence punctuation alone is not a selector or statement. Keep technical syntax checks.
    $sentence_end = preg_match("/^\p{Lu}\p{Ll}+(?:[ ,]+\p{L}+(?:['\x{2019}]\p{L}+)*)+[.;]$/uD", $text)
        && !preg_match('/^(?:select|delete|insert|update|return|throw|import|export|set|alter|drop)\b/i', $text);
    if (preg_match('/<\s*(script|style|svg|path|iframe|canvas)\b/i', $text) || preg_match('/\b(function|var|let|const|jQuery|console)\b|\b(?:document|window)\s*(?:\.|\[)|=>/', $text) || (!$sentence_end && preg_match('/;\s*$/',$text))) {
        return 'js_css_code';
    }

    if (preg_match('/^[MmZzLlHhVvCcSsQqTtAa][\d\s,.\-]+$/', $text)) {
        return 'svg_path_data';
    }

    if (preg_match('/^(elementor|wp|wc|woocommerce|css|js|data|aria|class|id|style|href|src|url|uuid|guid|nonce|token|key|settings?|layout|template|widget|container|section|column|heading|button|image|icon)(?:[-_:.][-_:.a-z0-9]*)?$/i', $text)) {
        return 'technical_keyword';
    }

    // A hyphen inside a human label is common. Continue rejecting selectors and slug lists.
    $hyphenated_label = preg_match('/^(?:[\p{L}]+[ -]){1,10}\p{L}+$/uD',$text)
        && 1 === substr_count($text,'-') && (false!==strpos($text,' ') || preg_match('/^\p{Lu}/u',$text));
    $single_word_sentence = preg_match('/^\p{L}{2,}\.$/uD', $text);
    if (!$single_word_sentence && !$sentence_end && !$hyphenated_label && preg_match('/^[.#]?[a-z][a-z0-9_.:-]{2,}(?:\s+[.#]?[a-z][a-z0-9_.:-]{2,}){0,8}$/i', $text) && preg_match('/[_.:#-]/', $text) && !preg_match('/[^\x00-\x7F]/', $text) && !preg_match('/\s(?:and|or|the|for|with|to|from|in|on|of|a|an)\s/i', ' ' . $text . ' ')) {
        return 'class_or_id';
    }

    if (preg_match('/\.(jpg|jpeg|png|gif|webp|svg|css|js|json|xml|pdf|zip|woff2?|ttf|eot)(?:\?.*)?$/i', $text)) {
        return 'asset_or_file';
    }

    if ('[' === substr($text, 0, 1) && '' === trim(strip_shortcodes($text))) {
        return 'shortcode_without_text';
    }

    $letters = preg_match_all('/\p{L}/u', $text, $matches);
    $visible = preg_match_all('/[^\s]/u', $text, $visible_matches);
    if ($visible > 0 && ($letters / $visible) < 0.4) {
        return 'low_letter_ratio';
    }

    return '';
}

function aitmt_fallback_is_translatable_text($text, $record_rejection = false, $context = array())
{
    $context = is_array($context) ? $context : array();
    $source_type = isset($context['source_type']) ? aitmt_fallback_normalize_source_type($context['source_type']) : '';
    if ('page_load' === $source_type) {
        if (preg_match('/(?:^|[_:.-])(?:sku|value|nonce|token|class|id|href|src)(?:$|[_:.-])/i',(string)($context['field_key']??''))) {return false;}
        if (preg_match('~(?:https?://|[\w.+-]+@[\w.-]+\.\w+|\bwc_order_|\b(?:nonce|access_token|order_key)\s*[:=]|\+?\d[\d ()-]{6,}\d)~iu',(string)$text)) {return false;}
        $normalized = aitmt_fallback_normalize_text($text);
        if ('' === trim($normalized) || !preg_match('/[^\s\p{Z}]/u', $normalized)) { return false; }
        $options = aitmt_fallback_options();
        $length = aitmt_fallback_text_length($normalized);
        $minimum = max(3, absint($options['runtime_min_text_length'] ?? 3));
        if (in_array(strtolower($normalized), array('day','mon','sun','today','faq','sku','description','read more','add to cart','related products','checkout'), true)
            && preg_match('/^(dom_text|segment|public_(post|term)(:|$)|dom_attribute_(alt|title|placeholder|aria-label))/', (string) ($context['field_key'] ?? ''))) { $minimum = 3; }
        $maximum = max($minimum, min(5000, absint($options['runtime_max_text_length'] ?? 800)));
        if ($length < $minimum) {
            if ($record_rejection) {
                aitmt_fallback_record_rejected_string('runtime_too_short', $text, $context);
            }
            return false;
        }
        if ($length > $maximum) {
            if ($record_rejection) {
                aitmt_fallback_record_rejected_string('runtime_too_long', $text, $context);
            }
            return false;
        }
    }

    $reason = aitmt_fallback_non_translatable_reason($text, isset($context['field_key']) ? $context['field_key'] : '');

    if ('' !== $reason) {
        if ($record_rejection) {
            aitmt_fallback_record_rejected_string($reason, $text, $context);
        }

        return false;
    }

    return true;
}

function aitmt_fallback_record_rejected_string($reason, $text, $context = array())
{
    if (AITMT_Coverage_Report::$reading || (class_exists('AITMT_Page_Wizard', false) && AITMT_Page_Wizard::reading())) { return; }
    static $buffer = array();
    static $registered = false;

    $reason = sanitize_key((string) $reason);
    if ('' === $reason) {
        $reason = 'rejected';
    }

    $text = aitmt_fallback_normalize_text($text);
    $context = is_array($context) ? $context : array();
    if ('' === $text || count($buffer) >= 50) { return; }
    $buffer[] = array(
        'reason' => $reason,
        'source_type' => isset($context['source_type']) ? sanitize_key((string) $context['source_type']) : '',
        'object_id' => isset($context['object_id']) ? absint($context['object_id']) : 0,
        'field_key' => isset($context['field_key']) ? aitmt_fallback_normalize_field_key($context['field_key']) : '',
        'characters' => aitmt_fallback_text_length($text),
        'sample' => 'page_load' === ($context['source_type'] ?? '') ? '[runtime sample omitted]' : aitmt_fallback_redact_sensitive_text(function_exists('mb_substr') ? mb_substr($text, 0, 220, 'UTF-8') : substr($text, 0, 220)),
    );

    if (!$registered) {
        $registered = true;
        add_action('shutdown', function () use (&$buffer) {
            aitmt_fallback_flush_rejected_string_log($buffer);
            $buffer = array();
        }, 1);
    }
}

function aitmt_fallback_flush_rejected_string_log($entries)
{
    if (empty($entries)) {
        return;
    }

    $log = get_option('aitmt_rejected_strings_log', array());
    $log = is_array($log) ? $log : array();
    $log['reasons'] = isset($log['reasons']) && is_array($log['reasons']) ? $log['reasons'] : array();
    $log['samples'] = isset($log['samples']) && is_array($log['samples']) ? $log['samples'] : array();

    foreach ((array) $entries as $entry) {
        $reason = sanitize_key((string) ($entry['reason'] ?? 'rejected'));
        if (!isset($log['reasons'][$reason])) {
            $log['reasons'][$reason] = array('count' => 0, 'characters' => 0);
        }
        $log['reasons'][$reason]['count']++;
        $log['reasons'][$reason]['characters'] += absint($entry['characters'] ?? 0);
        array_unshift($log['samples'], array_merge($entry, array('created_at' => current_time('mysql'))));
    }

    $log['samples'] = array_slice($log['samples'], 0, 50);
    update_option('aitmt_rejected_strings_log', $log, false);
}

function aitmt_fallback_rejected_strings_log()
{
    $log = get_option('aitmt_rejected_strings_log', array());

    return is_array($log) ? $log : array();
}

function aitmt_fallback_is_translatable_text_legacy($text)
{
    $text = trim((string) $text);
    $length = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);

    if ($length < 3) {
        return false;
    }

    if ($length > 1200) {
        return false;
    }

    if (preg_match('/^[\d\s[:punct:]]+$/u', $text)) {
        return false;
    }

    if (preg_match('/^[\d\s.,:;+\-\/\\\\%€$£¥₾]+$/u', $text)) {
        return false;
    }

    if (preg_match('/^\{.*\}$/s', $text) || preg_match('/^\[.*\]$/s', $text)) {
        return false;
    }

    if (preg_match('/^(https?:)?\/\//i', $text) || preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]+$/', $text)) {
        return false;
    }

    if (preg_match('/^[a-f0-9]{16,}$/i', $text) || preg_match('/^[a-z0-9_-]{20,}$/i', $text)) {
        return false;
    }

    if (preg_match('/^#[a-f0-9]{3,8}$/i', $text)) {
        return false;
    }

    if (preg_match('/^(elementor|wp|wc|woocommerce|css|js|data|aria|class|id|style|href|src|url|uuid|guid|nonce|token|key|settings?|layout|template|widget|container|section|column|heading|button|image|icon)(?:[-_:.][-_:.a-z0-9]*)?$/i', $text)) {
        return false;
    }

    if (preg_match('/^[.#]?[a-z][a-z0-9_.:-]{2,}(?:\s+[.#]?[a-z][a-z0-9_.:-]{2,}){0,8}$/i', $text) && preg_match('/[_.:#-]/', $text) && !preg_match('/[^\x00-\x7F]/', $text) && !preg_match('/\s(?:and|or|the|for|with|to|from|in|on|of|a|an)\s/i', ' ' . $text . ' ')) {
        return false;
    }

    if (preg_match('/\.(jpg|jpeg|png|gif|webp|svg|css|js|json|xml|pdf|zip|woff2?|ttf|eot)$/i', $text)) {
        return false;
    }

    return true;
}

function aitmt_fallback_apply_original_spacing($original, $translation)
{
    preg_match('/^\s*/u', (string) $original, $leading);
    preg_match('/\s*$/u', (string) $original, $trailing);

    return (isset($leading[0]) ? $leading[0] : '') . trim((string) $translation) . (isset($trailing[0]) ? $trailing[0] : '');
}

function aitmt_fallback_log($message, $context = array())
{
    update_option('aitmt_last_error', current_time('mysql') . ' - ' . aitmt_fallback_redact_sensitive_text($message), false);
    aitmt_fallback_log_event('error', (string) $message, $context);

    do_action('aitmt_logged_error', (string) $message);
}

function aitmt_fallback_log_event($type, $message, $context = array())
{
    $extended = aitmt_fallback_debug_file_enabled();
    $events = get_option('aitmt_debug_events', array());
    $events = is_array($events) ? $events : array();
    $context = is_array($context) ? $context : array();
    $event = array(
        'created_at' => current_time('mysql'),
        'type' => sanitize_key((string) $type),
        'message' => aitmt_fallback_mask_log_text(sanitize_text_field((string) $message)),
        'context' => aitmt_fallback_shrink_log_context($context),
    );

    if ($extended || in_array($event['type'],array('error','local_limit'),true)) {
        array_unshift($events, $event);
        $events = array_slice($events, 0, 80);
        update_option('aitmt_debug_events', $events, false);
    }

    if ($extended) {
        aitmt_fallback_write_debug_log_file($event);
    }
}

function aitmt_fallback_shrink_log_context($context)
{
    $clean = array();

    foreach ((array) $context as $key => $value) {
        $key = sanitize_key(aitmt_fallback_mask_log_text((string) $key));
        if (preg_match('/(?:nonce|token|secret|password|cookie|authorization|signature|key$)/i', $key)) { $clean[$key] = '[redacted]'; continue; }
        if (is_array($value)) { $clean[$key] = aitmt_fallback_shrink_log_context($value); continue; }

        if (is_array($value)) {
            $value = wp_json_encode($value);
        } elseif (is_bool($value)) {
            $value = $value ? 'true' : 'false';
        } elseif (is_scalar($value)) {
            $value = (string) $value;
        } else {
            continue;
        }

        $value = aitmt_fallback_mask_log_text((string) $value);
        $clean[$key] = function_exists('mb_substr') ? mb_substr($value, 0, 900, 'UTF-8') : substr($value, 0, 900);
    }

    return $clean;
}

function aitmt_fallback_debug_file_enabled()
{
    return '1' === get_option('aitmt_debug_file_enabled', '0');
}

function aitmt_fallback_debug_log_dir()
{
    $base = realpath(sys_get_temp_dir());
    if (!$base) {
        return '';
    }
    $document_root = isset($_SERVER['DOCUMENT_ROOT']) ? sanitize_text_field(wp_unslash($_SERVER['DOCUMENT_ROOT'])) : '';
    foreach (array(ABSPATH, WP_CONTENT_DIR, $document_root) as $public) {
        if ($public && realpath($public) && 0 === stripos(trailingslashit(wp_normalize_path($base)), trailingslashit(wp_normalize_path(realpath($public))))) {
            return '';
        }
    }
    return trailingslashit($base) . 'aitmt-' . hash_hmac('sha256', home_url('/'), wp_salt('auth'));
}

function aitmt_fallback_debug_log_path()
{
    $dir = aitmt_fallback_debug_log_dir();
    $path = $dir ? trailingslashit($dir) . 'debug.log' : '';
    return $path && !is_link($dir) && !is_link($path) ? $path : '';
}

function aitmt_relocate_legacy_debug_log()
{
    if (!current_user_can('manage_options') || wp_doing_ajax()) { return; }
    $uploads = wp_get_upload_dir();
    if (!empty($uploads['error']) || empty($uploads['basedir'])) { return; }
    $dir = trailingslashit($uploads['basedir']) . AITMT_PUBLIC_SLUG;
    $old = $dir . '/debug.log';
    if (!file_exists($old)) { return; }
    if (!is_link($dir) && !is_link($old) && is_file($old) && aitmt_fallback_ensure_debug_log_dir()) {
        $private = aitmt_fallback_debug_log_dir() . '/legacy-' . wp_generate_uuid4() . '.log';
        // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Move only this plugin's old log outside the served tree.
        if (rename($old, $private)) { return; }
    }
    add_action('admin_notices', static function () {
        echo '<div class="notice notice-error"><p>' . esc_html__('An old AIT debug log remains in uploads. Move it outside the public web root before enabling diagnostics.', 'ait-multilingual-translate') . '</p></div>';
    });
}

function aitmt_fallback_ensure_debug_log_dir()
{
    $dir = aitmt_fallback_debug_log_dir();

    if ('' === $dir || is_link($dir)) {
        return false;
    }
    if (!is_dir($dir)) {
        // Create private permissions atomically rather than inheriting a shared temp directory's mode.
        if (!mkdir($dir, 0700) && !is_dir($dir)) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- wp_mkdir_p() inherits the parent's mode; the log must be private from creation.
            return false;
        }
    }

    $index = trailingslashit($dir) . 'index.php';
    if (!file_exists($index)) {
        aitmt_fallback_write_local_file($index, "<?php\n// Silence is golden.\n");
    }

    $htaccess = trailingslashit($dir) . '.htaccess';
    if (!file_exists($htaccess)) {
        aitmt_fallback_write_local_file($htaccess, "Deny from all\n");
    }

    return true;
}

function aitmt_fallback_write_debug_log_file($event)
{
    if (!aitmt_fallback_ensure_debug_log_dir()) {
        return false;
    }

    $line = wp_json_encode($event);
    if (!$line) {
        return false;
    }

    $path = aitmt_fallback_debug_log_path();
    if (!$path) { return false; }
    $existing = aitmt_fallback_read_local_file($path);
    if (strlen($existing) > 1048576) {
        $existing = substr($existing, -524288);
    }

    return aitmt_fallback_write_local_file($path, $existing . $line . PHP_EOL);
}

// Redact values before encoding so phone-number masking never eats the event clock.
function aitmt_export_debug_lines($contents)
{
    $out = '';
    foreach (explode("\n", (string)$contents) as $line) {
        $row = json_decode($line,true);
        if (!is_array($row) || !is_string($row['created_at'] ?? null)
            || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D',$row['created_at'])
            || !is_string($row['message'] ?? null) || !is_string($row['type'] ?? null)) {
            continue; // A size-limited log can start with a partial record.
        }
        $context = is_array($row['context'] ?? null) ? $row['context'] : array();
        unset($context['created_at']);
        $safe = aitmt_fallback_shrink_log_context($context);
        $out .= wp_json_encode(array('created_at'=>$row['created_at'],
            'type'=>aitmt_fallback_mask_log_text($row['type']),
            'message'=>aitmt_fallback_mask_log_text($row['message']),'context'=>$safe)) . "\n";
    }
    return $out;
}

function aitmt_fallback_mask_log_text($text)
{
    $text = aitmt_fallback_redact_sensitive_text((string) $text);
    $patterns = array(
        '/sk-[A-Za-z0-9_\-]{12,}/',
        '/xai-[A-Za-z0-9_\-]{12,}/',
        '/AIzaSy[A-Za-z0-9_\-]{12,}/',
        '/sk-ant-[A-Za-z0-9_\-]{12,}/',
    );

    return preg_replace($patterns, '[masked-api-key]', $text);
}

function aitmt_fallback_ajax_save_translation()
{
    check_ajax_referer('aitmt_frontend_editor', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Permission denied.', 'ait-multilingual-translate')), 403);
    }

    $source_text = isset($_POST['sourceText']) ? sanitize_textarea_field(wp_unslash((string) $_POST['sourceText'])) : '';
    $translated_text = isset($_POST['translatedText']) ? sanitize_textarea_field(wp_unslash((string) $_POST['translatedText'])) : '';
    $source_language = isset($_POST['sourceLanguage']) ? aitmt_fallback_normalize_language(sanitize_key(wp_unslash((string) $_POST['sourceLanguage']))) : aitmt_fallback_source_language();
    $target_language = isset($_POST['targetLanguage']) ? aitmt_fallback_normalize_language(sanitize_key(wp_unslash((string) $_POST['targetLanguage']))) : aitmt_fallback_current_language();

    if ('' === $source_text || '' === $translated_text || '' === $target_language) {
        wp_send_json_error(array('message' => __('Missing translation data.', 'ait-multilingual-translate')), 400);
    }

    $saved = aitmt_fallback_save_translation($source_text, $translated_text, $source_language, $target_language, 'manual');

    if (!$saved) {
        wp_send_json_error(array('message' => __('Translation was not saved.', 'ait-multilingual-translate')), 500);
    }

    wp_send_json_success(array('message' => __('Translation saved.', 'ait-multilingual-translate')));
}

function aitmt_fallback_ajax_auto_translate_frontend()
{
    check_ajax_referer('aitmt_frontend_editor', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => __('Permission denied.', 'ait-multilingual-translate')), 403);
    }

    $source_text = isset($_POST['sourceText']) ? sanitize_textarea_field(wp_unslash((string) $_POST['sourceText'])) : '';
    $source_language = isset($_POST['sourceLanguage']) ? aitmt_fallback_normalize_language(sanitize_key(wp_unslash((string) $_POST['sourceLanguage']))) : aitmt_fallback_source_language();
    $target_language = isset($_POST['targetLanguage']) ? aitmt_fallback_normalize_language(sanitize_key(wp_unslash((string) $_POST['targetLanguage']))) : aitmt_fallback_current_language();

    if ('' === $source_text || '' === $target_language) {
        wp_send_json_error(array('message' => __('Missing translation data.', 'ait-multilingual-translate')), 400);
    }

    if ($source_language === $target_language) {
        wp_send_json_error(array('message' => __('Source and target languages are the same.', 'ait-multilingual-translate')), 400);
    }

    if (!aitmt_fallback_is_translatable_text($source_text, true, array('source_type' => 'frontend_editor', 'field_key' => 'auto_translate'))) {
        wp_send_json_error(array('message' => __('This text looks technical or non-translatable and was not sent to the provider.', 'ait-multilingual-translate')), 400);
    }

    $provider = aitmt_fallback_active_provider();
    $hash = aitmt_fallback_translation_hash($source_text);
    $memory = aitmt_fallback_get_existing_translations(array($hash => $source_text), $source_language, $target_language, true, false);
    if (!empty($memory[$hash])) {
        aitmt_fallback_provider_stats_record_cache_hits($provider, 1);
        wp_send_json_success(
            array(
                'translation' => (string) $memory[$hash],
                'message' => __('Translation memory hit', 'ait-multilingual-translate'),
                'provider' => aitmt_fallback_provider_label($provider),
            )
        );
    }

    if ('mymemory' !== $provider && '' === aitmt_fallback_provider_key($provider)) {
        wp_send_json_error(array('message' => __('No translation provider configured.', 'ait-multilingual-translate')), 400);
    }

    $translated = aitmt_fallback_translate_with_provider(array($hash => $source_text), $source_language, $target_language, array('source_type' => 'frontend_editor', 'batch_id' => aitmt_fallback_queue_batch_id('front')));

    if (is_wp_error($translated)) {
        $error_data = $translated->get_error_data();
        $status = is_array($error_data) && !empty($error_data['status']) ? absint($error_data['status']) : 500;
        $message = aitmt_fallback_provider_error_message_for_editor($translated, $status);
        aitmt_fallback_log($translated->get_error_message());

        wp_send_json_error(array('message' => $message), $status);
    }

    if (!is_array($translated) || !array_key_exists($hash, $translated) || '' === trim((string) $translated[$hash])) {
        wp_send_json_error(array('message' => __('Translation failed. Please try again.', 'ait-multilingual-translate')), 500);
    }

    wp_send_json_success(
        array(
            'translation' => (string) $translated[$hash],
            /* translators: %s: Active translation provider label. */
            'message' => sprintf(__('Translated via %s', 'ait-multilingual-translate'), aitmt_fallback_provider_label($provider)),
            'provider' => aitmt_fallback_provider_label($provider),
        )
    );
}

function aitmt_fallback_provider_error_message_for_editor($error, $status = 500)
{
    if (!$error instanceof WP_Error) {
        return __('Translation failed. Please try again.', 'ait-multilingual-translate');
    }

    $hint = AITMT_Connect::hint($error,$status,aitmt_fallback_active_provider());
    if ($hint) { return $hint; }
    $code = $error->get_error_code();
    $message = strtolower($error->get_error_message());

    if (false !== strpos($code, 'missing') || false !== strpos($message, 'api key is missing')) {
        return __('No translation provider configured.', 'ait-multilingual-translate');
    }

    if (429 === (int) $status || false !== strpos($code, 'quota') || false !== strpos($code, 'cooldown') || false !== strpos($message, 'rate limit') || false !== strpos($message, 'quota')) {
        return __('Provider rate limit reached.', 'ait-multilingual-translate');
    }

    return __('Translation failed. Please try again.', 'ait-multilingual-translate');
}

function aitmt_fallback_add_scan_source_text(&$source_buckets, $source_type, $text, $object_id = 0, $field_key = '')
{
    $source_type = aitmt_fallback_normalize_source_type($source_type);
    if ('' === $source_type) {
        aitmt_fallback_record_rejected_string('unknown_source_type', $text, array(
            'source_type' => '',
            'object_id' => absint($object_id),
            'field_key' => $field_key,
        ));
        return;
    }

    $text = aitmt_fallback_normalize_text($text);

    if (!aitmt_fallback_is_translatable_text($text, true, array(
        'source_type' => $source_type,
        'object_id' => absint($object_id),
        'field_key' => $field_key,
    ))) {
        return;
    }

    if (!isset($source_buckets[$source_type])) {
        $source_buckets[$source_type] = array();
    }

    $unit_key = aitmt_fallback_translation_hash($text) . '|' . AITMT_Scanner::context_key($source_type, $object_id, $field_key);
    $source_buckets[$source_type][$unit_key] = array(
        'text' => $text,
        'object_id' => absint($object_id),
        'field_key' => aitmt_fallback_normalize_field_key($field_key),
    );
}

function aitmt_fallback_add_scan_source_html(&$source_buckets, $source_type, $html, $object_id = 0, $field_key = '')
{
    $strings = 'post_content' === $field_key && class_exists('DOMDocument')
        ? AITMT_Page_Wizard::body_strings($html,$object_id,$source_type) : aitmt_fallback_extract_strings_from_html($html);
    foreach (array_values($strings) as $index => $text) {
        aitmt_fallback_add_scan_source_text($source_buckets, $source_type, $text, $object_id, $field_key . '.text:' . $index);
    }
}

function aitmt_fallback_scan_site_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_scan_site');

    $front=absint($_POST['front_run'] ?? 0);
    if (isset($_POST['front_run']) && (!$front || AITMT_Front_Run::front()!==$front)) { wp_die('Homepage changed. Refresh and try again.'); }
    $result = aitmt_fallback_scan_site($front);
    update_option('aitmt_scan_result', array_merge($result, array('created_at' => current_time('mysql'))), false);

    if ($front) {
        wp_safe_redirect(AITMT_Workspace::url('scanner',array('front_run'=>$front),'aitmt-confirm-budget'));
        exit;
    }
    if (!empty($_POST['review_budget'])) {
        wp_safe_redirect(admin_url('admin.php?page=ait-multilingual-translate-scanner#aitmt-confirm-budget'));
        exit;
    }
    wp_safe_redirect(aitmt_fallback_admin_redirect_url_from_post('ait-multilingual-translate-scanner'));
    exit;
}

function aitmt_fallback_scan_site($front=0,&$seen=null)
{
    $source_language = aitmt_fallback_source_language();
    $target_languages = array_values(array_diff(aitmt_fallback_enabled_languages(), array($source_language)));

    if (empty($target_languages)) {
        return array(
            'ok' => false,
            'message' => 'No target languages are selected.',
            'strings' => 0,
            'queued' => 0,
        );
    }

    global $wpdb;
    $unique_strings = array();
    $queued = 0;
    foreach (AITMT_Front_Run::buckets($front,aitmt_fallback_options()) as $source_buckets) {
        foreach ($source_buckets as $source_type => $strings) {
            foreach ($strings as $hash => $item) {
                $text = is_array($item) ? (string) ($item['text'] ?? '') : (string) $item;
                $object_id = is_array($item) ? absint($item['object_id'] ?? 0) : 0;
                $field_key = is_array($item) ? aitmt_fallback_normalize_field_key($item['field_key'] ?? '') : '';
                if ('' === $text) {
                    continue;
                }

                $unit_hash=aitmt_fallback_translation_hash($text);
                if (is_array($seen)) {
                    $seen[$unit_hash]=true;
                    $identity=$unit_hash.'|'.$source_type.'|'.$object_id;
                    if (isset($scanned[$identity])) { continue; }
                    $scanned[$identity]=true;
                }
                $unique_strings[$unit_hash] = true;
                foreach ($target_languages as $target_language) {
                    if (aitmt_fallback_enqueue_translation($text, $source_language, $target_language, $source_type, $object_id, $field_key, true)) {
                        $queued++;
                    }
                    if (is_array($seen) && $wpdb->last_error) { return array('ok'=>false,'db_error'=>true); }
                }
            }
        }
    }

    return array(
        'ok' => true,
        'message' => sprintf(/* translators: 1: unique strings, 2: jobs awaiting approval. */ __('Scan finished. Unique strings: %1$d. Awaiting approval: %2$d.', 'ait-multilingual-translate'), count($unique_strings), $queued),
        'strings' => count($unique_strings),
        'queued' => $queued,
        'targets' => implode(', ', $target_languages),
    );
}

/**
 * Collect the current scanner manifest without changing the translation table.
 *
 * Maintenance uses the same collector as a normal scan so that a still-valid
 * Translation Memory entry is never classified as obsolete merely because two
 * different scanner implementations disagreed.
 *
 * @return array<string,array<string,array<string,mixed>>>
 */
function aitmt_fallback_collect_site_scan_sources()
{
    return AITMT_Scanner::collect(aitmt_fallback_options());
}

/**
 * Return hashes and source types represented by the current scanner output.
 *
 * @return array{hashes:array<string,bool>,source_types:array<int,string>,strings:int}
 */
function aitmt_fallback_current_scanner_manifest()
{
    $buckets = aitmt_fallback_collect_site_scan_sources();
    $hashes = array();
    $types = array();

    foreach ($buckets as $source_type => $items) {
        $source_type = aitmt_fallback_normalize_source_type($source_type);
        if ('' !== $source_type) {
            $types[$source_type] = true;
        }
        foreach ((array) $items as $hash => $item) {
            $text = is_array($item) ? (string) ($item['text'] ?? '') : (string) $item;
            if ('' === $text) {
                continue;
            }
            $hashes[aitmt_fallback_translation_hash($text)] = true;
        }
    }

    return array(
        'hashes' => $hashes,
        'source_types' => array_keys($types),
        'strings' => count($hashes),
    );
}

function aitmt_fallback_scan_widget_options()
{
    global $wpdb;

    $strings = array();
    $options_table = esc_sql($wpdb->options);
    $rows = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT option_value FROM {$options_table} WHERE option_name LIKE %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Core options table name is controlled by WordPress.
            $wpdb->esc_like('widget_') . '%'
        )
    );

    foreach ((array) $rows as $raw_value) {
        $value = maybe_unserialize($raw_value);
        aitmt_fallback_collect_scalar_scan_strings($strings, $value);
    }

    return array_values($strings);
}

function aitmt_fallback_collect_scalar_scan_strings(&$strings, $value, $depth = 0, $current_key = '')
{
    if ($depth > 5 || null === $value || is_bool($value)) {
        return;
    }

    if (is_array($value) || is_object($value)) {
        foreach ((array) $value as $key => $child) {
            aitmt_fallback_collect_scalar_scan_strings($strings, $child, $depth + 1, (string) $key);
        }

        return;
    }

    if (!is_scalar($value)) {
        return;
    }

    $technical_key = sanitize_key((string) $current_key);
    if ('' !== $technical_key && preg_match('/(^|_)(id|ids|uuid|guid|hash|token|nonce|secret|password|key|class|classes|css|style|styles|color|icon|image|url|href|src|width|height|size|order|sort|type|taxonomy|term|object|instance|encoded|cache|transient)(_|$)/', $technical_key)) {
        return;
    }

    foreach (aitmt_fallback_extract_strings_from_html((string) $value) as $text) {
        $strings[aitmt_fallback_translation_hash($text)] = $text;
    }
}

function aitmt_fallback_extract_strings_from_html($html)
{
    $html = (string) $html;
    $html = strip_shortcodes($html);
    $html = preg_replace('/<!--.*?-->/s', ' ', $html);
    $html = preg_replace('/<(script|style|noscript)[^>]*>.*?<\/\1>/is', ' ', (string) $html);
    $html = preg_replace('/<\/(p|div|li|h[1-6]|td|th|blockquote|figcaption|button|a)>/i', "</$1>\n", (string) $html);
    $text = wp_strip_all_tags((string) $html, true);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $lines = preg_split('/[\r\n]+/', (string) $text);
    $strings = array();

    foreach ((array) $lines as $line) {
        $line = aitmt_fallback_normalize_text($line);

        if ('' === $line) {
            continue;
        }

        $length = function_exists('mb_strlen') ? mb_strlen($line, 'UTF-8') : strlen($line);
        $parts = $length > 320 ? preg_split('/(?<=[.!?;:])\s+/u', $line) : array($line);

        foreach ((array) $parts as $part) {
            aitmt_fallback_add_scan_text($strings, $part);
        }
    }

    return array_values($strings);
}

function aitmt_fallback_add_scan_text(&$strings, $text)
{
    $text = aitmt_fallback_normalize_text($text);

    if (!aitmt_fallback_is_translatable_text($text, true, array('source_type' => 'scan', 'field_key' => 'html_text'))) {
        return;
    }

    if (preg_match('/^(https?:)?\/\//i', $text) || false !== strpos($text, '@')) {
        return;
    }

    $length = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    if ($length > 1200) {
        return;
    }

    $strings[aitmt_fallback_translation_hash($text)] = $text;
}

function aitmt_fallback_save_manual_translation_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_save_manual_translation');

    $id = isset($_POST['translation_id']) ? absint($_POST['translation_id']) : 0;
    $translated_text = isset($_POST['translated_text']) ? sanitize_textarea_field(wp_unslash((string) $_POST['translated_text'])) : '';
    $source_text = isset($_POST['source_text']) ? sanitize_textarea_field(wp_unslash((string) $_POST['source_text'])) : '';
    $source_language = isset($_POST['source_language']) ? aitmt_fallback_normalize_language(sanitize_key(wp_unslash((string) $_POST['source_language']))) : aitmt_fallback_source_language();
    $target_language = isset($_POST['target_language']) ? aitmt_fallback_normalize_language(sanitize_key(wp_unslash((string) $_POST['target_language']))) : '';

    if ($id && '' !== trim($translated_text) && aitmt_fallback_translation_table_exists()) {
        global $wpdb;
        $updated = $wpdb->update(
            aitmt_fallback_translation_table(),
            array(
                'translated_text' => trim($translated_text),
                'status' => 'manual',
                'provider' => 'manual',
                'updated_at' => current_time('mysql'),
            ),
            array('id' => $id),
            array('%s', '%s', '%s', '%s'),
            array('%d')
        );
        if ($updated > 0) { aitmt_cache_purge_translation_id($id); }
    } elseif ('' !== trim($source_text) && '' !== trim($translated_text) && '' !== $target_language) {
        aitmt_fallback_save_translation($source_text, $translated_text, $source_language, $target_language, 'manual');
    }

    wp_safe_redirect(aitmt_fallback_admin_redirect_url_from_post('ait-multilingual-translate-translations'));
    exit;
}

function aitmt_fallback_save_translation_matrix_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_save_translation_matrix');

    // Never replay a full form from an old tab after an upgrade.
    wp_die(esc_html__('This form has expired. Reload the page before saving.', 'ait-multilingual-translate'));
}

function aitmt_fallback_export_translations_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_export_translations');

    $language = isset($_POST['target_language']) ? aitmt_fallback_normalize_language(sanitize_key(wp_unslash((string) $_POST['target_language']))) : '';
    $format = isset($_POST['export_format']) ? sanitize_key(wp_unslash((string) $_POST['export_format'])) : 'csv';
    $format = in_array($format, array('csv', 'po', 'mo'), true) ? $format : 'csv';

    if (!$language || !in_array($language, aitmt_fallback_enabled_languages(), true)) {
        wp_die(esc_html__('Invalid target language.', 'ait-multilingual-translate'));
    }

    $entries = aitmt_fallback_export_entries($language);
    $filename = 'ait-multilingual-translate-' . aitmt_fallback_source_language() . '-' . $language . '.' . $format;
    nocache_headers();

    if ('csv' === $format) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo aitmt_fallback_csv_line(array('source_language', 'target_language', 'source_hash', 'source_text', 'translated_text', 'status', 'provider')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Export endpoint intentionally streams CSV after nonce/capability checks.
        foreach ($entries as $entry) {
            echo aitmt_fallback_csv_line(array( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Export endpoint intentionally streams CSV after nonce/capability checks.
                $entry['source_language'],
                $entry['target_language'],
                $entry['source_hash'],
                $entry['source_text'],
                $entry['translated_text'],
                $entry['status'],
                $entry['provider'],
            ));
        }
        exit;
    }

    if ('mo' === $format) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Export endpoint intentionally streams binary MO file content after nonce/capability checks.
        echo aitmt_fallback_build_mo($entries, $language);
        exit;
    }

    header('Content-Type: text/x-gettext-translation; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Export endpoint intentionally streams PO file content after nonce/capability checks.
    echo aitmt_fallback_build_po($entries, $language);
    exit;
}

function aitmt_fallback_import_translations_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_import_translations');

    // PHP supplies the temporary path, not the client. WordPress does not slash $_FILES.
    $uploaded_tmp_name = isset($_FILES['translation_file']['tmp_name']) && is_string($_FILES['translation_file']['tmp_name']) ? $_FILES['translation_file']['tmp_name'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- is_uploaded_file() validates the exact PHP-owned path below.
    $uploaded_name = isset($_FILES['translation_file']['name']) ? sanitize_file_name(wp_unslash((string) $_FILES['translation_file']['name'])) : '';
    $uploaded_size = isset($_FILES['translation_file']['size']) ? absint($_FILES['translation_file']['size']) : 0;
    $uploaded_error = isset($_FILES['translation_file']['error']) ? absint($_FILES['translation_file']['error']) : UPLOAD_ERR_NO_FILE;
    if (UPLOAD_ERR_OK !== $uploaded_error || '' === $uploaded_tmp_name || !is_uploaded_file($uploaded_tmp_name)) {
        wp_die(esc_html__('No valid import file was uploaded.', 'ait-multilingual-translate'));
    }
    if ($uploaded_size < 1 || $uploaded_size > 10 * MB_IN_BYTES) {
        wp_die(esc_html__('Import file must be smaller than 10 MB.', 'ait-multilingual-translate'));
    }

    $language = isset($_POST['target_language']) ? aitmt_fallback_normalize_language(sanitize_key(wp_unslash((string) $_POST['target_language']))) : '';
    $format = isset($_POST['import_format']) ? sanitize_key(wp_unslash((string) $_POST['import_format'])) : 'csv';
    $format = in_array($format, array('csv', 'po', 'mo'), true) ? $format : 'csv';
    $uploaded_extension = strtolower((string) pathinfo($uploaded_name, PATHINFO_EXTENSION));
    if ($uploaded_extension !== $format) {
        wp_die(esc_html__('The uploaded file extension must match the selected import format.', 'ait-multilingual-translate'));
    }

    if (!$language || !in_array($language, aitmt_fallback_enabled_languages(), true)) {
        wp_die(esc_html__('Invalid target language.', 'ait-multilingual-translate'));
    }

    $path = $uploaded_tmp_name;
    $source_language = aitmt_fallback_source_language();

    if ('csv' === $format) {
        $entries = aitmt_fallback_parse_csv_import($path, $source_language, $language);
    } elseif ('mo' === $format) {
        $entries = aitmt_fallback_parse_mo(aitmt_fallback_read_local_file($path), $source_language, $language);
    } else {
        $entries = aitmt_fallback_parse_po(aitmt_fallback_read_local_file($path), $source_language, $language);
    }

    $saved = 0;
    foreach ($entries as $entry) {
        if (empty($entry['source_text']) || !array_key_exists('translated_text', $entry) || '' === trim((string) $entry['translated_text'])) {
            continue;
        }

        if (aitmt_fallback_save_translation($entry['source_text'], $entry['translated_text'], $source_language, $language, 'import')) {
            $saved++;
        }
    }

    update_option('aitmt_matrix_save_result', array(
        'saved' => $saved,
        'created_at' => current_time('mysql'),
    ), false);

    wp_safe_redirect(admin_url('admin.php?page=ait-multilingual-translate-translations'));
    exit;
}

function aitmt_fallback_export_entries($target_language)
{
    global $wpdb;

    if (!aitmt_fallback_translation_table_exists()) {
        return array();
    }

    $table = aitmt_fallback_translation_table_sql();
    if ('' === $table) {
        return array();
    }

    return (array) $wpdb->get_results( // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is validated by aitmt_fallback_translation_table_sql(); values are prepared below.
        $wpdb->prepare(
            'SELECT source_hash, source_language, target_language, source_text, translated_text, status, provider FROM ' . $table . ' WHERE source_language = %s AND target_language = %s ORDER BY source_text ASC', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is controlled by aitmt_fallback_translation_table_sql().
            aitmt_fallback_source_language(),
            $target_language
        ),
        ARRAY_A
    );
}

function aitmt_fallback_csv_line($fields)
{
    $escaped = array();

    foreach ((array) $fields as $field) {
        $escaped[] = '"' . str_replace('"', '""', (string) $field) . '"';
    }

    return implode(',', $escaped) . "\r\n";
}

function aitmt_fallback_plural_forms($target_language)
{
    $base = AITMT_Locales::base($target_language);
    $forms = array(
        'ar' => 'nplurals=6; plural=(n==0 ? 0 : n==1 ? 1 : n==2 ? 2 : n%100>=3 && n%100<=10 ? 3 : n%100>=11 && n%100<=99 ? 4 : 5);',
        'cs' => 'nplurals=3; plural=(n==1) ? 0 : (n>=2 && n<=4) ? 1 : 2;',
        'fr' => 'nplurals=2; plural=(n > 1);',
        'ja' => 'nplurals=1; plural=0;',
        'ka' => 'nplurals=1; plural=0;',
        'ko' => 'nplurals=1; plural=0;',
        'pl' => 'nplurals=3; plural=(n==1 ? 0 : (n%10>=2 && n%10<=4 && (n%100<12 || n%100>14)) ? 1 : 2);',
        'ru' => 'nplurals=3; plural=(n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 && (n%100<12 || n%100>14) ? 1 : 2);',
        'sk' => 'nplurals=3; plural=(n==1) ? 0 : (n>=2 && n<=4) ? 1 : 2;',
        'uk' => 'nplurals=3; plural=(n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 && (n%100<12 || n%100>14) ? 1 : 2);',
        'zh' => 'nplurals=1; plural=0;',
    );

    return $forms[$base] ?? 'nplurals=2; plural=(n != 1);';
}

function aitmt_fallback_build_po($entries, $target_language)
{
    $lines = array(
        'msgid ""',
        'msgstr ""',
        '"Project-Id-Version: AIT Multilingual Translate ' . AITMT_VERSION . '\n"',
        '"Language: ' . $target_language . '\n"',
        '"MIME-Version: 1.0\n"',
        '"Content-Type: text/plain; charset=UTF-8\n"',
        '"Content-Transfer-Encoding: 8bit\n"',
        '"Plural-Forms: ' . aitmt_fallback_plural_forms($target_language) . '\n"',
        '"X-Generator: AIT Multilingual Translate ' . AITMT_VERSION . '\n"',
        '',
    );

    foreach ($entries as $entry) {
        $lines[] = '#. source_hash: ' . $entry['source_hash'];
        $lines[] = '#. status: ' . $entry['status'] . ', provider: ' . $entry['provider'];
        $lines[] = 'msgid ' . aitmt_fallback_po_quote($entry['source_text']);
        $lines[] = 'msgstr ' . aitmt_fallback_po_quote($entry['translated_text']);
        $lines[] = '';
    }

    return implode("\n", $lines);
}

function aitmt_fallback_po_quote($text)
{
    $text = str_replace(array('\\', '"', "\t", "\r", "\n"), array('\\\\', '\"', '\t', '', '\n'), (string) $text);

    return '"' . $text . '"';
}

function aitmt_fallback_build_mo($entries, $target_language)
{
    $pairs = array('' => "Project-Id-Version: AIT Multilingual Translate " . AITMT_VERSION . "\nLanguage: " . $target_language . "\nMIME-Version: 1.0\nContent-Type: text/plain; charset=UTF-8\nContent-Transfer-Encoding: 8bit\nPlural-Forms: " . aitmt_fallback_plural_forms($target_language) . "\nX-Generator: AIT Multilingual Translate " . AITMT_VERSION . "\n");

    foreach ($entries as $entry) {
        $pairs[(string) $entry['source_text']] = (string) $entry['translated_text'];
    }

    ksort($pairs, SORT_STRING);
    $count = count($pairs);
    $header_size = 28;
    $original_table_offset = $header_size;
    $translation_table_offset = $original_table_offset + ($count * 8);
    $string_offset = $translation_table_offset + ($count * 8);
    $original_table = '';
    $translation_table = '';
    $strings = '';

    foreach ($pairs as $original => $translation) {
        $original_table .= pack('VV', strlen($original), $string_offset + strlen($strings));
        $strings .= $original . "\0";
    }

    foreach ($pairs as $original => $translation) {
        $translation_table .= pack('VV', strlen($translation), $string_offset + strlen($strings));
        $strings .= $translation . "\0";
    }

    return pack('V*', 0x950412de, 0, $count, $original_table_offset, $translation_table_offset, 0, 0) . $original_table . $translation_table . $strings;
}

function aitmt_fallback_parse_csv_import($path, $source_language, $target_language)
{
    $entries = array();
    $content = aitmt_fallback_read_local_file($path);

    if ('' === $content) {
        return $entries;
    }

    $lines = preg_split('/\r\n|\r|\n/', $content);
    if (empty($lines)) {
        return $entries;
    }

    $headers = str_getcsv((string) array_shift($lines), ',', '"', '');
    if (empty($headers)) {
        return $entries;
    }

    $headers = array_map('sanitize_key', $headers);
    foreach ($lines as $line) {
        if ('' === trim((string) $line)) {
            continue;
        }

        $row = str_getcsv((string) $line, ',', '"', '');
        if (count($headers) !== count($row)) {
            continue;
        }
        $item = array_combine($headers, $row);
        if (!$item || (!empty($item['target_language']) && aitmt_fallback_normalize_language($item['target_language']) !== $target_language)
            || (!empty($item['source_language']) && aitmt_fallback_normalize_language($item['source_language']) !== $source_language)) {
            continue;
        }

        $entries[] = array(
            'source_language' => isset($item['source_language']) ? aitmt_fallback_normalize_language($item['source_language']) : $source_language,
            'target_language' => $target_language,
            'source_text' => isset($item['source_text']) ? (string) $item['source_text'] : '',
            'translated_text' => isset($item['translated_text']) ? (string) $item['translated_text'] : '',
        );
    }

    return $entries;
}

function aitmt_fallback_parse_po($content, $source_language, $target_language)
{
    $entries = array();
    $lines = preg_split('/\r\n|\r|\n/', (string) $content);
    $current = array('msgid' => '', 'msgstr' => '');
    $field = '';

    foreach ($lines as $line) {
        $trimmed = trim($line);

        if ('' === $trimmed) {
            if ('' !== $current['msgid'] && '' !== $current['msgstr']) {
                $entries[] = array(
                    'source_language' => $source_language,
                    'target_language' => $target_language,
                    'source_text' => $current['msgid'],
                    'translated_text' => $current['msgstr'],
                );
            }
            $current = array('msgid' => '', 'msgstr' => '');
            $field = '';
            continue;
        }

        if (0 === strpos($trimmed, 'msgid ')) {
            $field = 'msgid';
            $current[$field] = aitmt_fallback_po_unquote(substr($trimmed, 6));
            continue;
        }

        if (0 === strpos($trimmed, 'msgstr ')) {
            $field = 'msgstr';
            $current[$field] = aitmt_fallback_po_unquote(substr($trimmed, 7));
            continue;
        }

        if ($field && isset($trimmed[0]) && '"' === $trimmed[0]) {
            $current[$field] .= aitmt_fallback_po_unquote($trimmed);
        }
    }

    if ('' !== $current['msgid'] && '' !== $current['msgstr']) {
        $entries[] = array(
            'source_language' => $source_language,
            'target_language' => $target_language,
            'source_text' => $current['msgid'],
            'translated_text' => $current['msgstr'],
        );
    }

    return $entries;
}

function aitmt_fallback_po_unquote($text)
{
    $text = trim((string) $text);
    if (strlen($text) >= 2 && '"' === $text[0] && '"' === substr($text, -1)) {
        $text = substr($text, 1, -1);
    }

    return stripcslashes($text);
}

function aitmt_fallback_parse_mo($content, $source_language, $target_language)
{
    $entries = array();
    $content = (string) $content;

    if (strlen($content) < 28) {
        return $entries;
    }

    $magic = unpack('V', substr($content, 0, 4));
    $little_endian = isset($magic[1]) && 0x950412de === $magic[1];
    $big_endian = isset($magic[1]) && 0xde120495 === $magic[1];

    if (!$little_endian && !$big_endian) {
        return $entries;
    }

    $read = function ($offset) use ($content, $little_endian) {
        $value = unpack($little_endian ? 'V' : 'N', substr($content, $offset, 4));
        return isset($value[1]) ? (int) $value[1] : 0;
    };
    $count = $read(8);
    $original_table_offset = $read(12);
    $translation_table_offset = $read(16);

    for ($i = 0; $i < $count; $i++) {
        $original_length = $read($original_table_offset + ($i * 8));
        $original_offset = $read($original_table_offset + ($i * 8) + 4);
        $translation_length = $read($translation_table_offset + ($i * 8));
        $translation_offset = $read($translation_table_offset + ($i * 8) + 4);
        $source = substr($content, $original_offset, $original_length);
        $translation = substr($content, $translation_offset, $translation_length);

        if ('' === $source || '' === $translation) {
            continue;
        }

        $entries[] = array(
            'source_language' => $source_language,
            'target_language' => $target_language,
            'source_text' => $source,
            'translated_text' => $translation,
        );
    }

    return $entries;
}

function aitmt_fallback_recent_translations($limit = 20)
{
    global $wpdb;

    if (!aitmt_fallback_translation_table_exists()) {
        return array();
    }

    $limit = max(1, min(100, absint($limit)));
    $table = aitmt_fallback_translation_table_sql();
    if ('' === $table) {
        return array();
    }

    return (array) $wpdb->get_results( // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is validated by aitmt_fallback_translation_table_sql(); value is prepared below.
        $wpdb->prepare(
            'SELECT id, source_language, target_language, source_text, translated_text, status, provider, updated_at FROM ' . $table . ' ORDER BY updated_at DESC, id DESC LIMIT %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is controlled by aitmt_fallback_translation_table_sql().
            $limit
        ),
        ARRAY_A
    );
}

function aitmt_fallback_translation_matrix($limit = 60, $offset = 0, $search = '', $status_filter = 'all', $language = '')
{
    global $wpdb;

    if (!aitmt_fallback_translation_table_exists()) {
        return array();
    }

    $source_language = aitmt_fallback_source_language();
    $targets = array_values(array_diff(aitmt_fallback_enabled_languages(), array($source_language)));
    if (in_array($language, $targets, true)) { $targets = array($language); }
    $table = aitmt_fallback_translation_table_sql();

    if (empty($targets) || '' === $table) {
        return array();
    }

    $limit = max(1, min(100, absint($limit)));
    $offset = max(0, absint($offset));
    $search = trim((string) $search);
    $status_filter = in_array($status_filter, array('all', 'translated', 'untranslated', 'published', 'draft', 'visible', 'attention'), true) ? $status_filter : 'all';
    $where = "source_language = %s AND context = 'html'";
    $args = array($source_language);

    if ('' !== $search) {
        $like = '%' . $wpdb->esc_like($search) . '%';
        $where .= " AND (source_text LIKE %s OR source_hash LIKE %s OR source_hash IN
            (SELECT source_hash FROM {$table} WHERE source_language = %s AND context = 'html' AND translated_text LIKE %s
             AND target_language IN (" . implode(',', array_fill(0, count($targets), '%s')) . ')))';
        $args = array_merge($args, array($like, $like, $source_language, $like), $targets);
    }

    $having = '';
    $aggregate = '';
    if ('all' !== $status_filter) {
        $target_placeholders = implode(',', array_fill(0, count($targets), '%s'));
        $statuses = 'draft' === $status_filter ? "'draft'" : ("'published','manual','import'" . (in_array($status_filter, array('published','visible'), true) ? '' : ",'draft'"));
        $complete_expression = "COUNT(DISTINCT CASE WHEN target_language IN ({$target_placeholders}) AND translated_text <> '' AND status IN ({$statuses}) THEN target_language END)";
        if ('attention' === $status_filter) {
            $complete_expression = "COUNT(DISTINCT CASE WHEN target_language IN ({$target_placeholders}) AND status = 'failed' THEN target_language END)";
        }
        $aggregate = ', ' . $complete_expression . ' AS language_count';
        $having = ' WHERE language_count' . ('untranslated' === $status_filter ? ' < %d' : ' >= %d');
        $args = array_merge($targets, $args, array(in_array($status_filter, array('draft','visible','attention'), true) ? 1 : count($targets)));
    }

    $args = array_merge($args, array($limit, $offset));
    // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Table name is validated; dynamic WHERE/HAVING fragments only contain fixed clauses with placeholders.
    $prepared = $wpdb->prepare(
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is validated by aitmt_fallback_translation_table_sql(); WHERE/HAVING fragments use fixed clauses and prepared placeholders.
        "SELECT source_hash, source_language, source_text, updated_at FROM (SELECT source_hash, source_language, MIN(source_text) AS source_text, MAX(updated_at) AS updated_at{$aggregate} FROM {$table} WHERE {$where} GROUP BY source_hash, source_language) aitmt_sources{$having} ORDER BY updated_at DESC, source_hash LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is validated and values are prepared.
        ...$args
    );
    // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
    $source_rows = (array) $wpdb->get_results( // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared immediately above.
        $prepared, // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared immediately above.
        ARRAY_A
    );
    $matrix = array();
    $hashes = array();

    foreach ($source_rows as $row) {
        $key = $row['source_language'] . '|' . $row['source_hash'];
        $hashes[] = $row['source_hash'];
        $matrix[$key] = array(
            'source_hash' => $row['source_hash'],
            'source_language' => $row['source_language'],
            'source_text' => $row['source_text'],
            'updated_at' => $row['updated_at'],
            'targets' => array(),
        );
    }

    if (empty($hashes)) {
        return array();
    }

    $hash_placeholders = implode(',', array_fill(0, count($hashes), '%s'));
    $target_placeholders = implode(',', array_fill(0, count($targets), '%s'));
    $args = array_merge($hashes, array($source_language), $targets);
    // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Dynamic IN placeholders and table name are controlled above; all values are prepared.
    $prepared = $wpdb->prepare(
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name and placeholder fragments are controlled; all values are prepared.
        'SELECT id, source_hash, source_language, target_language, source_text, translated_text, status, provider, updated_at, source_type, field_key, object_id, failed_reason FROM ' . $table . " WHERE source_hash IN ({$hash_placeholders}) AND source_language = %s AND context = 'html' AND target_language IN ({$target_placeholders})", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name and IN placeholders are controlled and values are prepared.
        ...$args
    );
    // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
    $rows = (array) $wpdb->get_results( // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared immediately above.
        $prepared, // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Prepared immediately above.
        ARRAY_A
    );

    foreach ($rows as $row) {
        $key = $row['source_language'] . '|' . $row['source_hash'];
        if (isset($matrix[$key])) {
            $matrix[$key]['targets'][$row['target_language']] = $row;
        }
    }

    return array_values($matrix);
}

function aitmt_fallback_translation_matrix_total($search = '', $status_filter = 'all', $language = '')
{
    global $wpdb;

    if (!aitmt_fallback_translation_table_exists()) {
        return 0;
    }

    $source_language = aitmt_fallback_source_language();
    $targets = array_values(array_diff(aitmt_fallback_enabled_languages(), array($source_language)));
    if (in_array($language, $targets, true)) { $targets = array($language); }
    $table = aitmt_fallback_translation_table_sql();

    if (empty($targets) || '' === $table) {
        return 0;
    }

    $search = trim((string) $search);
    $status_filter = in_array($status_filter, array('all', 'translated', 'untranslated', 'published', 'draft', 'visible', 'attention'), true) ? $status_filter : 'all';
    $where = "source_language = %s AND context = 'html'";
    $args = array($source_language);

    if ('' !== $search) {
        $like = '%' . $wpdb->esc_like($search) . '%';
        $where .= " AND (source_text LIKE %s OR source_hash LIKE %s OR source_hash IN
            (SELECT source_hash FROM {$table} WHERE source_language = %s AND context = 'html' AND translated_text LIKE %s
             AND target_language IN (" . implode(',', array_fill(0, count($targets), '%s')) . ')))';
        $args = array_merge($args, array($like, $like, $source_language, $like), $targets);
    }

    $having = '';
    $aggregate = '';
    if ('all' !== $status_filter) {
        $target_placeholders = implode(',', array_fill(0, count($targets), '%s'));
        $statuses = 'draft' === $status_filter ? "'draft'" : ("'published','manual','import'" . (in_array($status_filter, array('published','visible'), true) ? '' : ",'draft'"));
        $complete_expression = "COUNT(DISTINCT CASE WHEN target_language IN ({$target_placeholders}) AND translated_text <> '' AND status IN ({$statuses}) THEN target_language END)";
        if ('attention' === $status_filter) {
            $complete_expression = "COUNT(DISTINCT CASE WHEN target_language IN ({$target_placeholders}) AND status = 'failed' THEN target_language END)";
        }
        $aggregate = ', ' . $complete_expression . ' AS language_count';
        $having = ' WHERE language_count' . ('untranslated' === $status_filter ? ' < %d' : ' >= %d');
        $args = array_merge($targets, $args, array(in_array($status_filter, array('draft','visible','attention'), true) ? 1 : count($targets)));
    }

    // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Dynamic HAVING placeholders are built from a controlled target language list.
    $prepared = $wpdb->prepare(
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is validated by aitmt_fallback_translation_table_sql(); WHERE/HAVING fragments use fixed clauses and prepared placeholders.
        "SELECT COUNT(*) FROM (SELECT source_hash{$aggregate} FROM {$table} WHERE {$where} GROUP BY source_hash, source_language) aitmt_sources{$having}", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is validated and values are prepared.
        ...$args
    );
    // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare

    return (int) $wpdb->get_var($prepared); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared immediately above.
}

function aitmt_fallback_language_stats()
{
    global $wpdb;

    $stats = array();
    $source_language = aitmt_fallback_source_language();
    $targets = array_values(array_diff(aitmt_fallback_enabled_languages(), array($source_language)));

    foreach ($targets as $target) {
        $stats[$target] = array(
            'queued' => 0,
            'published' => 0,
            'manual' => 0,
            'import' => 0,
            'draft' => 0,
        );
    }

    $table = aitmt_fallback_translation_table_sql();

    if (!aitmt_fallback_translation_table_exists() || empty($targets) || '' === $table) {
        return $stats;
    }

    $placeholders = implode(',', array_fill(0, count($targets), '%s'));
    $args = array_merge(array($source_language), $targets);
    // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Dynamic IN placeholders and table name are controlled above; all values are prepared.
    $prepared = $wpdb->prepare(
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name and placeholder fragments are controlled; all values are prepared.
        'SELECT target_language, status, COUNT(*) AS total FROM ' . $table . " WHERE source_language = %s AND target_language IN ({$placeholders}) GROUP BY target_language, status", // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name and IN placeholders are controlled and values are prepared.
        ...$args
    );
    // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
    $rows = $wpdb->get_results($prepared, ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared immediately above.

    foreach ((array) $rows as $row) {
        $target = $row['target_language'];
        $status = $row['status'];

        if (!isset($stats[$target])) {
            $stats[$target] = array();
        }

        $stats[$target][$status] = (int) $row['total'];
    }

    return $stats;
}

function aitmt_fallback_admin_page_start($title, $description = '')
{
    AITMT_Workspace::header($title, $description);
}

function aitmt_fallback_admin_page_end()
{
    echo '<footer class="au-footer">AIT Multilingual Translate ' . esc_html(AITMT_VERSION) . ' · ' . esc_html(aitmt_fallback_edition_label()) . ' · <a href="https://wp-ai.itdesign.biz" target="_blank" rel="noopener noreferrer">sotter IT Design</a> · info@itdesign.biz · <a href="' . esc_url(AITMT_Rating::URL) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Rate AIT on WordPress.org', 'ait-multilingual-translate') . '</a></footer></div>';
}

function aitmt_fallback_sent_notice($success_message)
{
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin notice status is read-only and sanitized.
    $status = isset($_GET['aitmt_sent']) ? sanitize_key(wp_unslash((string) $_GET['aitmt_sent'])) : '';

    if ('' === $status) {
        return;
    }

    $class = 'notice-success';
    $message = $success_message;

    if ('0' === $status) {
        $class = 'notice-error';
        $message = __('The message could not be sent. Please check WordPress email delivery on this site.', 'ait-multilingual-translate');
    } elseif ('consent' === $status) {
        $class = 'notice-warning';
        $message = __('Please confirm consent before sending diagnostic information.', 'ait-multilingual-translate');
    }

    echo '<div class="notice ' . esc_attr($class) . ' inline"><p>' . esc_html($message) . '</p></div>';
}

function aitmt_fallback_report_bug_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    aitmt_fallback_admin_page_start(
        __('AI Translate - Report Bug', 'ait-multilingual-translate'),
        __('Send a safe technical report for Public Beta troubleshooting.', 'ait-multilingual-translate')
    );
    aitmt_fallback_sent_notice(__('Bug report sent. Thank you for helping test AIT Multilingual Translate.', 'ait-multilingual-translate'));
    aitmt_fallback_public_beta_notice();
    ?>
    <div class="aitmt-wide-card">
        <h2><?php esc_html_e('Report Bug', 'ait-multilingual-translate'); ?></h2>
        <p><?php esc_html_e('The technical report includes WordPress, WooCommerce, PHP, plugin, language, provider, queue, and route status. Sensitive values are redacted before sending.', 'ait-multilingual-translate'); ?></p>
        <form class="aitmt-public-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('aitmt_submit_bug_report'); ?>
            <input type="hidden" name="action" value="aitmt_submit_bug_report">
            <div class="aitmt-form-grid">
                <label>
                    <span><?php esc_html_e('Name', 'ait-multilingual-translate'); ?></span>
                    <input type="text" name="name" class="regular-text" autocomplete="name">
                </label>
                <label>
                    <span><?php esc_html_e('Email', 'ait-multilingual-translate'); ?></span>
                    <input type="email" name="email" class="regular-text" autocomplete="email">
                </label>
                <label>
                    <span><?php esc_html_e('Website', 'ait-multilingual-translate'); ?></span>
                    <input type="url" name="website" class="regular-text">
                </label>
                <label>
                    <span><?php esc_html_e('Problem type', 'ait-multilingual-translate'); ?></span>
                    <select name="problem_type">
                        <option value="translation"><?php esc_html_e('Translation issue', 'ait-multilingual-translate'); ?></option>
                        <option value="woocommerce"><?php esc_html_e('WooCommerce issue', 'ait-multilingual-translate'); ?></option>
                        <option value="elementor"><?php esc_html_e('Elementor issue', 'ait-multilingual-translate'); ?></option>
                        <option value="frontend-editor"><?php esc_html_e('Frontend editor issue', 'ait-multilingual-translate'); ?></option>
                        <option value="provider"><?php esc_html_e('Provider / API issue', 'ait-multilingual-translate'); ?></option>
                        <option value="update"><?php esc_html_e('Install / update issue', 'ait-multilingual-translate'); ?></option>
                        <option value="other"><?php esc_html_e('Other', 'ait-multilingual-translate'); ?></option>
                    </select>
                </label>
            </div>
            <label class="aitmt-field-block">
                <span><?php esc_html_e('Short description', 'ait-multilingual-translate'); ?></span>
                <textarea name="short_description" rows="4" class="large-text" required></textarea>
            </label>
            <label class="aitmt-field-block">
                <span><?php esc_html_e('Steps to reproduce', 'ait-multilingual-translate'); ?></span>
                <textarea name="steps" rows="7" class="large-text" placeholder="<?php esc_attr_e('1. Open page...\n2. Switch language...\n3. Expected...\n4. Actual...', 'ait-multilingual-translate'); ?>"></textarea>
            </label>
            <label class="aitmt-checkbox-row">
                <input type="checkbox" name="attach_log" value="1">
                <span><?php esc_html_e('Include diagnostic event counts (no raw logs)', 'ait-multilingual-translate'); ?></span>
            </label>
            <details><summary><?php esc_html_e('Preview diagnostics', 'ait-multilingual-translate'); ?></summary>
                <?php
                $payload = aitmt_fallback_technical_report(true);
                $preview = json_decode($payload, true);
                $counts = $preview['event_counts'];
                unset($preview['event_counts']);
                ?>
                <input type="hidden" name="diagnostics" value="<?php echo esc_attr($payload); ?>">
                <input type="hidden" name="diagnostics_signature" value="<?php echo esc_attr(wp_hash(get_current_user_id() . '|' . $payload, 'nonce')); ?>">
                <pre><?php echo esc_html(wp_json_encode($preview, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); ?></pre>
                <p><?php esc_html_e('Optional event counts, included only when selected:', 'ait-multilingual-translate'); ?></p>
                <pre><?php echo esc_html(wp_json_encode($counts, JSON_PRETTY_PRINT)); ?></pre>
            </details>
            <label class="aitmt-checkbox-row">
                <input type="checkbox" name="aitmt_consent" value="1" required>
                <span><?php esc_html_e('I agree to send this report and redacted technical diagnostics to info@itdesign.biz.', 'ait-multilingual-translate'); ?></span>
            </label>
            <?php submit_button(__('Send bug report', 'ait-multilingual-translate')); ?>
        </form>
    </div>
    <?php
    aitmt_fallback_admin_page_end();
}

function aitmt_fallback_feedback_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    aitmt_fallback_admin_page_start(
        __('AI Translate - Feedback', 'ait-multilingual-translate'),
        __('Share Public Beta feedback, feature requests, and translation notes.', 'ait-multilingual-translate')
    );
    aitmt_fallback_sent_notice(__('Feedback sent. Thank you for shaping AIT Multilingual Translate.', 'ait-multilingual-translate'));
    aitmt_fallback_public_beta_notice();
    ?>
    <div class="aitmt-wide-card">
        <h2><?php esc_html_e('Feedback / Feature Request', 'ait-multilingual-translate'); ?></h2>
        <form class="aitmt-public-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('aitmt_submit_feedback'); ?>
            <input type="hidden" name="action" value="aitmt_submit_feedback">
            <div class="aitmt-form-grid">
                <label>
                    <span><?php esc_html_e('Name', 'ait-multilingual-translate'); ?></span>
                    <input type="text" name="name" class="regular-text" autocomplete="name">
                </label>
                <label>
                    <span><?php esc_html_e('Email', 'ait-multilingual-translate'); ?></span>
                    <input type="email" name="email" class="regular-text" autocomplete="email">
                </label>
                <label>
                    <span><?php esc_html_e('Type', 'ait-multilingual-translate'); ?></span>
                    <select name="feedback_type">
                        <option value="bug"><?php esc_html_e('Bug', 'ait-multilingual-translate'); ?></option>
                        <option value="feature-request"><?php esc_html_e('Feature request', 'ait-multilingual-translate'); ?></option>
                        <option value="translation-issue"><?php esc_html_e('Translation issue', 'ait-multilingual-translate'); ?></option>
                        <option value="woocommerce-issue"><?php esc_html_e('WooCommerce issue', 'ait-multilingual-translate'); ?></option>
                        <option value="elementor-issue"><?php esc_html_e('Elementor issue', 'ait-multilingual-translate'); ?></option>
                        <option value="other"><?php esc_html_e('Other', 'ait-multilingual-translate'); ?></option>
                    </select>
                </label>
            </div>
            <label class="aitmt-field-block">
                <span><?php esc_html_e('Message', 'ait-multilingual-translate'); ?></span>
                <textarea name="message" rows="8" class="large-text" required></textarea>
            </label>
            <label class="aitmt-checkbox-row">
                <input type="checkbox" name="aitmt_consent" value="1" required>
                <span><?php esc_html_e('I agree to send this feedback and the displayed diagnostics to info@itdesign.biz.', 'ait-multilingual-translate'); ?></span>
            </label>
            <details><summary><?php esc_html_e('Preview diagnostics', 'ait-multilingual-translate'); ?></summary>
                <pre><?php echo esc_html(aitmt_fallback_technical_report(false)); ?></pre>
            </details>
            <?php submit_button(__('Send feedback', 'ait-multilingual-translate')); ?>
        </form>
    </div>
    <?php
    aitmt_fallback_admin_page_end();
}

function aitmt_fallback_support_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    aitmt_fallback_admin_page_start(
        __('AI Translate - Support', 'ait-multilingual-translate'),
        __('Support the free Public Beta and help prioritize the roadmap.', 'ait-multilingual-translate')
    );
    aitmt_fallback_public_beta_notice();
    ?>
    <div class="aitmt-wide-card">
        <h2><?php esc_html_e('Support AIT Multilingual Translate', 'ait-multilingual-translate'); ?></h2>
        <div class="aitmt-support-page-grid">
            <section class="aitmt-support-page-card">
                <?php aitmt_fallback_support_development_block(); ?>
            </section>
            <section class="aitmt-support-page-card">
                <h3><?php esc_html_e('Need help?', 'ait-multilingual-translate'); ?></h3>
                <p class="aitmt-support-buttons">
                    <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=ait-multilingual-translate-report-bug')); ?>"><?php esc_html_e('Report Bug', 'ait-multilingual-translate'); ?></a>
                    <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=ait-multilingual-translate-feedback')); ?>"><?php esc_html_e('Send Feedback', 'ait-multilingual-translate'); ?></a>
                    <a class="button" href="https://wp-ai.itdesign.biz/documentation/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Documentation', 'ait-multilingual-translate'); ?></a>
                    <a class="button" href="https://wp-ai.itdesign.biz" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Plugin Website', 'ait-multilingual-translate'); ?></a>
                </p>
            </section>
            <section class="aitmt-support-page-card">
                <h3><?php esc_html_e('Public Beta Notice', 'ait-multilingual-translate'); ?></h3>
                <p><?php esc_html_e('This Public Beta includes temporary unrestricted access for testing and feedback purposes. Commercial licensing and additional editions may be introduced in future releases.', 'ait-multilingual-translate'); ?></p>
            </section>
            <section class="aitmt-support-page-card">
                <h3><?php esc_html_e('Support contact', 'ait-multilingual-translate'); ?></h3>
                <p><a href="mailto:info@itdesign.biz">info@itdesign.biz</a></p>
                <p><a href="https://wp-ai.itdesign.biz" target="_blank" rel="noopener noreferrer">https://wp-ai.itdesign.biz</a></p>
            </section>
        </div>
    </div>
    <?php
    aitmt_fallback_admin_page_end();
}

function aitmt_fallback_onboarding_page()
{
    if (empty($_GET['advanced']) && empty($_GET['aitmt_saved'])) {
        if (current_user_can('manage_options')) {
            aitmt_fallback_admin_page_start(__('Setup Wizard','ait-multilingual-translate'),'');
            AITMT_Start::render(aitmt_fallback_worker_state());
            aitmt_fallback_admin_page_end();
        }
        return;
    }
    if (!current_user_can('manage_options')) {
        return;
    }

    $options = aitmt_fallback_options();
    $languages = aitmt_fallback_languages();
    $source_language = (string) $options['source_language'];
    $default_frontend_language = (string) $options['default_frontend_language'];
    $scan_result = get_option('aitmt_scan_result', array());
    $scan_result = is_array($scan_result) ? $scan_result : array();
    $queue_result = get_option('aitmt_queue_result', array());
    $queue_result = is_array($queue_result) ? $queue_result : array();
    $scanner_selected = AITMT_Scanner::selection($options);
    $scanner_catalog = AITMT_Scanner::catalog();

    aitmt_fallback_admin_page_start(
        __('Setup Wizard', 'ait-multilingual-translate'),
        __('Set up languages, provider keys, scanning, queue translation, and frontend editing.', 'ait-multilingual-translate')
    );
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin saved notice flag is read-only.
    if (!empty($_GET['aitmt_saved'])) {
        echo '<div class="notice notice-success inline"><p>' . esc_html__('Onboarding settings saved.', 'ait-multilingual-translate') . '</p></div>';
    }

    ?>
    <div class="aitmt-wide-card ac-start">
        <nav class="ac-steps" hidden>
            <?php foreach (array(__('Languages', 'ait-multilingual-translate'),__('Provider and key', 'ait-multilingual-translate'),__('Scanner Sources', 'ait-multilingual-translate'),__('Limits and editor', 'ait-multilingual-translate')) as $n=>$name) : ?>
            <button type="button" data-ac-step="<?php echo (int)$n; ?>"><b><?php echo (int)$n+1; ?></b><?php echo esc_html($name); ?></button>
            <?php endforeach; ?>
        </nav>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('aitmt_onboarding_save'); ?>
            <input type="hidden" name="action" value="aitmt_onboarding_save">
            <div class="aitmt-onboarding-steps">
                <section class="aitmt-onboarding-step ac-language" data-ac-pane="0">
                    <h3><?php esc_html_e('Languages', 'ait-multilingual-translate'); ?></h3>
                    <label>
                        <span><?php esc_html_e('Plugin Interface Language', 'ait-multilingual-translate'); ?></span>
                        <select name="aitmt_options[interface_language]">
                            <?php foreach (AITMT_Interface_Language::choices() as $locale => $label) : ?>
                                <option value="<?php echo esc_attr($locale); ?>" <?php selected($options['interface_language'], $locale); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <p class="description"><?php esc_html_e('Changes only this plugin interface; website languages and translation targets stay unchanged.', 'ait-multilingual-translate'); ?></p>
                    <label>
                        <span><?php esc_html_e('Source language', 'ait-multilingual-translate'); ?></span>
                        <select name="aitmt_options[source_language]">
                            <option value=""><?php esc_html_e('Auto: WordPress site language', 'ait-multilingual-translate'); ?></option>
                            <?php foreach ($languages as $code => $label) : ?>
                                <option value="<?php echo esc_attr($code); ?>" <?php selected($source_language, $code); ?>><?php echo esc_html($label . ' (' . strtoupper($code) . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        <span><?php esc_html_e('Default frontend language', 'ait-multilingual-translate'); ?></span>
                        <select name="aitmt_options[default_frontend_language]">
                            <option value=""><?php esc_html_e('Same as source language', 'ait-multilingual-translate'); ?></option>
                            <?php foreach ($languages as $code => $label) : ?>
                                <option value="<?php echo esc_attr($code); ?>" <?php selected($default_frontend_language, $code); ?>><?php echo esc_html($label . ' (' . strtoupper($code) . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <p class="description"><?php esc_html_e('The root URL displays this language. It can differ from the language of the original content.', 'ait-multilingual-translate'); ?></p>
                    <input type="search" class="aitmt-fallback-language-search" placeholder="<?php esc_attr_e('Search languages...', 'ait-multilingual-translate'); ?>">
                    <div class="aitmt-fallback-language-grid">
                        <?php foreach ($languages as $code => $label) : ?>
                            <label>
                                <input type="checkbox" name="aitmt_options[enabled_languages][]" value="<?php echo esc_attr($code); ?>" <?php checked(in_array($code, $options['enabled_languages'], true)); ?>>
                                <span><?php echo esc_html($label); ?></span>
                                <code><?php echo esc_html(strtoupper($code)); ?></code>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>
                <section class="aitmt-onboarding-step" data-ac-pane="1">
                    <h3><?php esc_html_e('Provider', 'ait-multilingual-translate'); ?></h3>
                    <select name="aitmt_options[provider]">
                        <?php foreach (AITMT_Provider_Registry::all() as $provider_id => $provider_adapter) : ?>
                            <option value="<?php echo esc_attr($provider_id); ?>" <?php selected($options['provider'], $provider_id); ?>><?php echo esc_html($provider_adapter->get_name()); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description"><?php echo esc_html(__('AIT reuses saved translations. Only missing strings go to the selected provider.', 'ait-multilingual-translate')); ?></p>
                    <?php foreach (AITMT_Provider_Registry::all() as $service=>$unused) : ?>
                        <div data-ac-safety="<?php echo esc_attr($service); ?>"><?php aitmt_fallback_render_provider_safety_assistant($service); ?></div>
                    <?php endforeach; ?>
                </section>
                <section class="aitmt-onboarding-step" data-ac-pane="1">
                    <h3><?php esc_html_e('API Keys', 'ait-multilingual-translate'); ?></h3>
                    <?php aitmt_fallback_render_provider_fields($options, true); ?>
                </section>
                <section class="aitmt-onboarding-step aitmt-onboarding-step-wide" data-ac-pane="2">
                    <h3><?php esc_html_e('Scanner Sources', 'ait-multilingual-translate'); ?></h3>
                    <p class="description"><?php esc_html_e('Select only published, visitor-facing sources that should create translation jobs. Technical content is off by default.', 'ait-multilingual-translate'); ?></p>
                    <div class="aitmt-onboarding-source-grid">
                        <?php foreach ($scanner_catalog as $scanner_item) : ?>
                            <label class="aitmt-checkbox-row">
                                <input type="checkbox" name="aitmt_options[scanner_sources][<?php echo esc_attr($scanner_item['key']); ?>]" value="1" <?php checked('1', $scanner_selected[$scanner_item['key']] ?? '0'); ?>>
                                <span>
                                    <strong><?php echo esc_html($scanner_item['label']); ?></strong>
                                    <small><?php echo esc_html(AITMT_Scanner::classification_label($scanner_item['classification']) . ' | ' . number_format_i18n($scanner_item['count'])); ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>
                <section class="aitmt-onboarding-step aitmt-onboarding-step-wide" data-ac-pane="3">
                    <h3><?php esc_html_e('Cost Safety', 'ait-multilingual-translate'); ?></h3>
                    <p class="description"><?php esc_html_e('Plugin limits are checked before provider calls. Also configure hard budgets and quotas in the provider account.', 'ait-multilingual-translate'); ?></p>
                    <div class="aitmt-onboarding-limit-grid">
                        <label><span><?php esc_html_e('Batch size', 'ait-multilingual-translate'); ?></span><input type="number" min="1" max="100" name="aitmt_options[max_segments_per_request]" value="<?php echo esc_attr((string) $options['max_segments_per_request']); ?>"></label>
                        <label><span><?php esc_html_e('Daily character limit', 'ait-multilingual-translate'); ?></span><input type="number" min="0" name="aitmt_options[quota_daily_chars]" value="<?php echo esc_attr((string) $options['quota_daily_chars']); ?>"></label>
                        <label><span><?php esc_html_e('Monthly character limit', 'ait-multilingual-translate'); ?></span><input type="number" min="0" name="aitmt_options[quota_monthly_chars]" value="<?php echo esc_attr((string) $options['quota_monthly_chars']); ?>"></label>
                        <label><span><?php esc_html_e('Requests per minute', 'ait-multilingual-translate'); ?></span><input type="number" min="0" name="aitmt_options[quota_requests_per_minute]" value="<?php echo esc_attr((string) $options['quota_requests_per_minute']); ?>"></label>
                        <label><span><?php esc_html_e('Requests per day', 'ait-multilingual-translate'); ?></span><input type="number" min="0" name="aitmt_options[quota_requests_per_day]" value="<?php echo esc_attr((string) $options['quota_requests_per_day']); ?>"></label>
                    </div>
                    <input type="hidden" name="aitmt_options[draft_mode]" value="0">
                    <label class="aitmt-checkbox-row">
                        <input type="checkbox" name="aitmt_options[draft_mode]" value="1" <?php checked(!isset(get_option('aitmt_options', array())['draft_mode']) || '1' === $options['draft_mode']); ?>>
                        <span><?php esc_html_e('Save new AI translations as drafts', 'ait-multilingual-translate'); ?></span>
                    </label>
                    <input type="hidden" name="aitmt_options[cron_enabled]" value="0">
                    <label class="aitmt-checkbox-row">
                        <input type="checkbox" name="aitmt_options[cron_enabled]" value="1" <?php checked($options['cron_enabled'], '1'); ?>>
                        <span><?php esc_html_e('Enable background queue processing after setup', 'ait-multilingual-translate'); ?></span>
                    </label>
                </section>
                <section class="aitmt-onboarding-step" data-ac-pane="3">
                    <h3><?php esc_html_e('Frontend editor', 'ait-multilingual-translate'); ?></h3>
                    <input type="hidden" name="aitmt_options[frontend_editor]" value="0">
                    <label class="aitmt-checkbox-row">
                        <input type="checkbox" name="aitmt_options[frontend_editor]" value="1" <?php checked($options['frontend_editor'], '1'); ?>>
                        <span><?php esc_html_e('Allow administrators to edit translations from the frontend', 'ait-multilingual-translate'); ?></span>
                    </label>
                </section>
            </div>
            <div class="ac-controls">
                <button type="button" class="button" data-ac-back hidden>← <?php echo esc_html(__('Previous', 'ait-multilingual-translate')); ?></button>
                <button type="button" class="button" data-ac-forward hidden><?php echo esc_html(__('Next', 'ait-multilingual-translate')); ?> →</button>
                <?php submit_button(__('Save setup', 'ait-multilingual-translate'),'primary','submit',false,array('id'=>'ac-save')); ?>
            </div>
        </form>
    </div>

    <div class="aitmt-wide-card ac-scan">
        <h2><?php esc_html_e('Scan and Translate', 'ait-multilingual-translate'); ?></h2>
        <p class="ac-safe"><?php echo esc_html(__('Save your setup first. These actions use the saved configuration. Back up before bulk translation.', 'ait-multilingual-translate')); ?> <a href="<?php echo esc_url(AITMT_Workspace::url('page')); ?>"><?php echo esc_html(__('Translate a page', 'ait-multilingual-translate')); ?> →</a></p>
        <div class="aitmt-onboarding-actions">
            <section>
                <h3><?php esc_html_e('Scan', 'ait-multilingual-translate'); ?></h3>
                <p><?php esc_html_e('Collect site strings into the saved translation queue.', 'ait-multilingual-translate'); ?></p>
                <?php if (!empty($scan_result['message'])) : ?>
                    <p><code><?php echo esc_html((string) $scan_result['message']); ?></code></p>
                <?php endif; ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('aitmt_scan_site'); ?>
                    <input type="hidden" name="action" value="aitmt_scan_site">
                    <input type="hidden" name="redirect_page" value="ait-multilingual-translate-onboarding">
                    <?php submit_button(__('Scan site strings', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
                </form>
            </section>
            <section>
                <h3><?php esc_html_e('Translate', 'ait-multilingual-translate'); ?></h3>
                <p><?php esc_html_e('Start one translation queue batch. Repeat or enable background processing later in Advanced mode.', 'ait-multilingual-translate'); ?></p>
                <?php if (!empty($queue_result['message'])) : ?>
                    <p><code><?php echo esc_html((string) $queue_result['message']); ?></code></p>
                <?php endif; ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('aitmt_process_queue'); ?>
                    <input type="hidden" name="action" value="aitmt_process_queue">
                    <input type="hidden" name="redirect_page" value="ait-multilingual-translate-onboarding">
                    <?php submit_button(__('Start translation queue', 'ait-multilingual-translate'), 'primary', 'submit', false); ?>
                </form>
            </section>
        </div>
        <form class="aitmt-finish-onboarding" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('aitmt_onboarding_finish'); ?>
            <input type="hidden" name="action" value="aitmt_onboarding_finish">
            <?php submit_button(__('Finish setup', 'ait-multilingual-translate'), 'primary', 'submit', false); ?>
            <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=' . AITMT_PUBLIC_SLUG)); ?>"><?php esc_html_e('Open dashboard', 'ait-multilingual-translate'); ?></a>
        </form>
    </div>
    <?php
    aitmt_fallback_public_beta_notice();
    aitmt_fallback_admin_page_end();
}

function aitmt_fallback_render_matrix_pagination($total, $paged, $total_pages, $per_page, $include_save = false, $filters = array())
{
    $total = max(0, (int) $total);
    $paged = max(1, (int) $paged);
    $total_pages = max(1, (int) $total_pages);
    $per_page = in_array((int) $per_page, array(25, 50, 100), true) ? (int) $per_page : 25;
    $base_args = array('page' => 'ait-multilingual-translate-translations', 'per_page' => $per_page);

    if (!empty($filters['matrix_language'])) {
        $base_args['matrix_language'] = $filters['matrix_language'];
    }
    if (isset($filters['matrix_search']) && '' !== $filters['matrix_search']) {
        $base_args['matrix_search'] = (string) $filters['matrix_search'];
    }

    if (!empty($filters['matrix_status']) && 'all' !== $filters['matrix_status']) {
        $base_args['matrix_status'] = (string) $filters['matrix_status'];
    }

    $first_url = add_query_arg(array_merge($base_args, array('paged' => 1)), admin_url('admin.php'));
    $prev_url = add_query_arg(array_merge($base_args, array('paged' => max(1, $paged - 1))), admin_url('admin.php'));
    $next_url = add_query_arg(array_merge($base_args, array('paged' => min($total_pages, $paged + 1))), admin_url('admin.php'));
    $last_url = add_query_arg(array_merge($base_args, array('paged' => $total_pages)), admin_url('admin.php'));
    $window_start = max(1, min($paged - 4, max(1, $total_pages - 8)));
    $window_end = min($total_pages, $window_start + 8);
    ?>
    <div class="aitmt-matrix-pagination">
        <?php if ($include_save) : ?>
            <button type="submit" disabled class="button button-primary"><?php esc_html_e('Save changes', 'ait-multilingual-translate'); ?></button>
            <span role="status" data-save-status></span>
        <?php endif; ?>
        <span><?php echo esc_html(sprintf(/* translators: 1: item count, 2: current page, 3: total pages. */ __('%1$d item(s), page %2$d of %3$d', 'ait-multilingual-translate'), $total, $paged, $total_pages)); ?></span>
        <?php if ($total_pages > 1) : ?>
        <a class="button" href="<?php echo esc_url($first_url); ?>" aria-disabled="<?php echo 1 === $paged ? 'true' : 'false'; ?>"><?php esc_html_e('First', 'ait-multilingual-translate'); ?></a>
        <a class="button" href="<?php echo esc_url($prev_url); ?>" aria-disabled="<?php echo 1 === $paged ? 'true' : 'false'; ?>"><?php esc_html_e('Previous', 'ait-multilingual-translate'); ?></a>
        <?php if ($window_start > 1) : ?>
            <a class="button aitmt-page-number" href="<?php echo esc_url($first_url); ?>">1</a>
            <?php if ($window_start > 2) : ?>
                <span class="aitmt-pagination-dots">...</span>
            <?php endif; ?>
        <?php endif; ?>
        <?php for ($page = $window_start; $page <= $window_end; $page++) : ?>
            <?php $page_url = add_query_arg(array_merge($base_args, array('paged' => $page)), admin_url('admin.php')); ?>
            <?php if ($page === $paged) : ?>
                <span class="button aitmt-page-number is-current" aria-current="page"><?php echo esc_html((string) $page); ?></span>
            <?php else : ?>
                <a class="button aitmt-page-number" href="<?php echo esc_url($page_url); ?>"><?php echo esc_html((string) $page); ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($window_end < $total_pages) : ?>
            <?php if ($window_end < $total_pages - 1) : ?>
                <span class="aitmt-pagination-dots">...</span>
            <?php endif; ?>
            <a class="button aitmt-page-number" href="<?php echo esc_url($last_url); ?>"><?php echo esc_html((string) $total_pages); ?></a>
        <?php endif; ?>
        <a class="button" href="<?php echo esc_url($next_url); ?>" aria-disabled="<?php echo $paged >= $total_pages ? 'true' : 'false'; ?>"><?php esc_html_e('Next', 'ait-multilingual-translate'); ?></a>
        <a class="button" href="<?php echo esc_url($last_url); ?>" aria-disabled="<?php echo $paged >= $total_pages ? 'true' : 'false'; ?>"><?php esc_html_e('Last', 'ait-multilingual-translate'); ?></a>
        <?php endif; ?>
    </div>
    <?php
}

function aitmt_fallback_translations_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $languages = aitmt_fallback_languages();
    $source_language = aitmt_fallback_source_language();
    $targets = array_values(array_diff(aitmt_fallback_enabled_languages(), array($source_language)));
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Translation matrix filters and pagination are read-only GET parameters.
    $per_page = isset($_GET['per_page']) ? absint($_GET['per_page']) : 25;
    $per_page = in_array($per_page, array(25, 50, 100), true) ? $per_page : 25;
    $matrix_search = isset($_GET['matrix_search']) ? sanitize_text_field(wp_unslash((string) $_GET['matrix_search'])) : '';
    $matrix_status = isset($_GET['matrix_status']) ? sanitize_key(wp_unslash((string) $_GET['matrix_status'])) : 'all';
    $matrix_status = in_array($matrix_status, array('all', 'translated', 'untranslated', 'published', 'draft', 'visible', 'attention'), true) ? $matrix_status : 'all';
    $all_targets = $targets;
    $language = isset($_GET['matrix_language']) && is_string($_GET['matrix_language']) ? sanitize_text_field(wp_unslash($_GET['matrix_language'])) : '';
    if (!in_array($language, $targets, true)) { $language = ''; }
    $matrix_filters = array(
        'matrix_language' => $language,
        'matrix_search' => $matrix_search,
        'matrix_status' => $matrix_status,
    );
    $paged = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
    // phpcs:enable WordPress.Security.NonceVerification.Recommended
    $total = aitmt_fallback_translation_matrix_total($matrix_search, $matrix_status, $language);
    $total_pages = max(1, (int) ceil($total / $per_page));
    $paged = min($paged, $total_pages);
    $offset = ($paged - 1) * $per_page;
    $matrix = aitmt_fallback_translation_matrix($per_page, $offset, $matrix_search, $matrix_status, $language);
    $save_result = get_option('aitmt_matrix_save_result', array());
    $save_result = is_array($save_result) ? $save_result : array();

    aitmt_fallback_admin_page_start(
        __('Translations', 'ait-multilingual-translate')
    );
    ?>
    <div class="aitmt-wide-card">
        <div class="au-editor-head">
        <div class="au-views" hidden>
            <button type="button" data-view="focus"><?php esc_html_e('Editor', 'ait-multilingual-translate'); ?></button>
            <button type="button" data-view="grid"><?php esc_html_e('Translations Matrix', 'ait-multilingual-translate'); ?></button>
        </div>
        <?php if ($targets) : ?><a href="#aitmt-transfer"><?php esc_html_e('Export / Import', 'ait-multilingual-translate'); ?> ↓</a><?php endif; ?>
        <a href="<?php echo esc_url(AITMT_Workspace::url('scanner',array(),'aitmt-confirm-budget')); ?>"><?php esc_html_e('Review translation budget', 'ait-multilingual-translate'); ?> →</a>
        </div>
        <?php AITMT_Review::notice(); ?>
        <form class="aitmt-matrix-filters" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
            <input type="hidden" name="page" value="ait-multilingual-translate-translations">
            <input type="hidden" name="per_page" value="<?php echo esc_attr((string) $per_page); ?>">
            <label>
                <?php esc_html_e('Search', 'ait-multilingual-translate'); ?>
                <input type="search" name="matrix_search" value="<?php echo esc_attr($matrix_search); ?>" placeholder="<?php esc_attr_e('Original, translation or hash...', 'ait-multilingual-translate'); ?>">
            </label>
            <label>
                <?php esc_html_e('Status', 'ait-multilingual-translate'); ?>
                <select name="matrix_status">
                    <option value="visible" <?php selected($matrix_status, 'visible'); ?>><?php esc_html_e('Published in any selected language', 'ait-multilingual-translate'); ?></option>
                    <option value="all" <?php selected($matrix_status, 'all'); ?>><?php esc_html_e('All strings', 'ait-multilingual-translate'); ?></option>
                    <option value="untranslated" <?php selected($matrix_status, 'untranslated'); ?>><?php esc_html_e('Needs translation', 'ait-multilingual-translate'); ?></option>
                    <option value="attention" <?php selected($matrix_status, 'attention'); ?>><?php esc_html_e('Needs attention', 'ait-multilingual-translate'); ?></option>
                    <option value="draft" <?php selected($matrix_status, 'draft'); ?>><?php esc_html_e('Has drafts', 'ait-multilingual-translate'); ?></option>
                    <option value="published" <?php selected($matrix_status, 'published'); ?>><?php esc_html_e('Published in all languages', 'ait-multilingual-translate'); ?></option>
                    <option value="translated" <?php selected($matrix_status, 'translated'); ?>><?php esc_html_e('Translated', 'ait-multilingual-translate'); ?></option>
                </select>
            </label>
            <label><?php esc_html_e('Language', 'ait-multilingual-translate'); ?>
                <select name="matrix_language">
                    <option value=""><?php esc_html_e('All languages', 'ait-multilingual-translate'); ?></option>
                    <?php foreach ($all_targets as $code) : ?>
                        <option value="<?php echo esc_attr($code); ?>" <?php selected($language,$code); ?>><?php echo esc_html($languages[$code] ?? $code); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php submit_button(__('Filter', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
            <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=ait-multilingual-translate-translations&per_page=' . (int) $per_page)); ?>"><?php esc_html_e('Reset', 'ait-multilingual-translate'); ?></a>
        </form>
        <?php if (!empty($save_result)) : ?>
            <div class="aitmt-debug-result is-good">
                <p><strong><?php esc_html_e('Last import or previous bulk save:', 'ait-multilingual-translate'); ?></strong> <?php echo esc_html(isset($save_result['created_at']) ? $save_result['created_at'] : ''); ?></p>
                <p><?php echo esc_html(sprintf('Saved %d translation(s).', isset($save_result['saved']) ? (int) $save_result['saved'] : 0)); ?></p>
            </div>
        <?php endif; ?>
        <?php if ($language) { $targets = array($language); } ?>
        <?php if (empty($targets)) : ?>
            <p><?php esc_html_e('Select target languages first.', 'ait-multilingual-translate'); ?></p>
        <?php elseif (empty($matrix) && ('' !== $matrix_search || 'all' !== $matrix_status)) : ?>
            <p><?php esc_html_e('No matches. Try another language or reset the filters.', 'ait-multilingual-translate'); ?></p>
        <?php elseif (empty($matrix)) : ?>
            <p><?php esc_html_e('No strings collected yet. Run the scanner or open translated pages once to collect frontend strings.', 'ait-multilingual-translate'); ?></p>
        <?php else : ?>

            <p><?php esc_html_e('Only changed fields are saved. New translations stay in draft until you select Publish. Edits to public translations go live when saved.', 'ait-multilingual-translate'); ?></p>
            <noscript><?php esc_html_e('Enable JavaScript to save changes.', 'ait-multilingual-translate'); ?></noscript>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-aitmt-matrix
                data-draft-label="<?php esc_attr_e('In review', 'ait-multilingual-translate'); ?>"
                data-live-label="<?php esc_attr_e('Published', 'ait-multilingual-translate'); ?>"
                data-missing-label="<?php esc_attr_e('Needs translation', 'ait-multilingual-translate'); ?>"
                data-saved="<?php esc_attr_e('Saved', 'ait-multilingual-translate'); ?>"
                data-empty="<?php esc_attr_e('A translation cannot be blank.', 'ait-multilingual-translate'); ?>"
                data-unchanged="<?php esc_attr_e('No changes.', 'ait-multilingual-translate'); ?>"
                data-conflict="<?php esc_attr_e('Some fields changed elsewhere or could not be saved. Copy marked edits before reloading.', 'ait-multilingual-translate'); ?>"
                data-network="<?php esc_attr_e('Save interrupted. Copy unsaved edits and check the page before retrying.', 'ait-multilingual-translate'); ?>">
                <?php wp_nonce_field('aitmt_save_translation_matrix'); ?>
                <input type="hidden" name="action" value="aitmt_save_translation_matrix">
                <input type="hidden" name="per_page" value="<?php echo esc_attr((string) $per_page); ?>">
                <input type="hidden" name="paged" value="<?php echo esc_attr((string) $paged); ?>">
                <input type="hidden" name="matrix_search" value="<?php echo esc_attr($matrix_search); ?>">
                <input type="hidden" name="matrix_language" value="<?php echo esc_attr($language); ?>">
                <input type="hidden" name="matrix_status" value="<?php echo esc_attr($matrix_status); ?>">
                <?php aitmt_fallback_render_matrix_pagination($total, $paged, $total_pages, $per_page, true, $matrix_filters); ?>
            <div class="au-edit-layout">
            <div class="au-list" hidden role="group" aria-label="<?php esc_attr_e('Collected strings', 'ait-multilingual-translate'); ?>"></div>
            <div class="au-table-scroll">
            <table class="widefat striped aitmt-matrix-table">
                <thead>
                    <tr>
                        <th class="source-cell"><?php esc_html_e('Original', 'ait-multilingual-translate'); ?> <code><?php echo esc_html(strtoupper($source_language)); ?></code></th>
                        <?php foreach ($targets as $target) : ?>
                            <th><span data-au-language="<?php echo esc_attr($target); ?>"><?php echo esc_html(isset($languages[$target]) ? $languages[$target] : strtoupper($target)); ?></span> <code><?php echo esc_html(strtoupper($target)); ?></code></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php $field_index = 0; ?>
                    <?php foreach ($matrix as $item) : ?>
                        <tr>
                            <td class="source-cell">
                                <span class="au-caption"><?php esc_html_e('Original', 'ait-multilingual-translate'); ?> · <?php echo esc_html(strtoupper($source_language)); ?></span>
                                <span class="au-original" dir="auto"><?php echo esc_html($item['source_text']); ?></span>
                                <details class="au-context"><summary><?php esc_html_e('String details', 'ait-multilingual-translate'); ?></summary><code><?php echo esc_html($item['source_hash']); ?></code>
                                <?php foreach ($item['targets'] as $lc => $origin) : ?>
                                    <div><?php echo esc_html(implode(' · ', array_filter(array(strtoupper($lc), $origin['source_type'] ?? '', $origin['field_key'] ?? '', !empty($origin['object_id']) ? '#' . absint($origin['object_id']) : '')))); ?></div>
                                <?php endforeach; ?></details>
                            </td>
                            <?php foreach ($targets as $target) : ?>
                                <?php $row = isset($item['targets'][$target]) ? $item['targets'][$target] : array(); ?>
                                <td data-snapshot="<?php echo esc_attr(AITMT_Matrix::snapshot($item, $row, $target)); ?>">
                                    <span class="au-caption"><span data-au-language="<?php echo esc_attr($target); ?>"><?php echo esc_html($languages[$target] ?? $target); ?></span> · <?php echo esc_html(strtoupper($target)); ?></span>
                                    <textarea dir="auto" aria-label="<?php echo esc_attr(strtoupper($target) . ' · ' . wp_trim_words($item['source_text'], 8)); ?>"><?php echo esc_textarea($row['translated_text'] ?? ''); ?></textarea>
                                    <?php if (!in_array($row['status'] ?? '', array('published', 'manual', 'import'), true)) : ?>
                                        <label><input type="checkbox" data-publish> <?php esc_html_e('Publish', 'ait-multilingual-translate'); ?></label>
                                    <?php endif; ?>
                                    <?php if (AITMT_Matrix::can_keep($row,$target)) : ?>
                                        <label><input type="checkbox" data-keep-original> <?php echo esc_html(AITMT_Start::t('Keep this original everywhere in this language','Оставить оригинал на всём сайте для этого языка','ამ ენაზე ყველგან დატოვეთ ორიგინალი')); ?></label>
                                    <?php endif; ?>
                                    <?php AITMT_Matrix::suggest_button($row,$target); ?>
                                    <?php if (AITMT_Quality::reason($row) || ('failed' === ($row['status'] ?? '') && 0 === strpos((string) ($row['failed_reason'] ?? ''), 'review:target_script_uncertain:'))) : ?><small class="aq-warning"><?php esc_html_e('Check the target language. Visitors see the original until you correct this translation.', 'ait-multilingual-translate'); ?></small><?php endif; ?>
                                    <?php if ('failed' === ($row['status'] ?? '') && 'review:mm_unchanged:pre_restore:0' === ($row['failed_reason'] ?? '')) : ?><small class="aq-warning"><?php esc_html_e('MyMemory returned the original text. Check this string manually.', 'ait-multilingual-translate'); ?></small><?php endif; ?>
                                    <?php if ('failed' === ($row['status'] ?? '') && 'review:mm_size:pre_restore:0' === ($row['failed_reason'] ?? '')) : ?><small class="aq-warning"><?php echo esc_html(AITMT_MyMemory::limit_message()); ?></small><?php endif; ?>
                                    <p class="description"><?php esc_html_e('Status:', 'ait-multilingual-translate'); ?>
                                        <code data-status><?php echo esc_html(($row['status'] ?? 'missing') . (!empty($row['provider']) ? ' / ' . $row['provider'] : '')); ?></code>
                                    </p>
                                </td>
                                <?php $field_index++; ?>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div></div>
                <?php aitmt_fallback_render_matrix_pagination($total, $paged, $total_pages, $per_page, true, $matrix_filters); ?>
            </form>
        <?php endif; ?>
        <div id="aitmt-more-editor">
        <?php AITMT_System_Labels::panel('ait-multilingual-translate-translations'); ?>
        <?php $targets = $all_targets; ?>
        <details class="au-bulk"><summary><?php esc_html_e('Scanner and Queue', 'ait-multilingual-translate'); ?></summary>
        <div class="aitmt-matrix-actions">
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('aitmt_scan_site'); ?>
                <input type="hidden" name="action" value="aitmt_scan_site">
                <input type="hidden" name="redirect_page" value="ait-multilingual-translate-translations">
                <input type="hidden" name="per_page" value="<?php echo esc_attr((string) $per_page); ?>">
                <input type="hidden" name="paged" value="<?php echo esc_attr((string) $paged); ?>">
                <input type="hidden" name="matrix_search" value="<?php echo esc_attr($matrix_search); ?>">
                <input type="hidden" name="matrix_language" value="<?php echo esc_attr($language); ?>">
                <input type="hidden" name="matrix_status" value="<?php echo esc_attr($matrix_status); ?>">
                <?php submit_button(__('Scan new strings', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
            </form>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('aitmt_process_queue'); ?>
                <input type="hidden" name="action" value="aitmt_process_queue">
                <input type="hidden" name="redirect_page" value="ait-multilingual-translate-translations">
                <input type="hidden" name="per_page" value="<?php echo esc_attr((string) $per_page); ?>">
                <input type="hidden" name="paged" value="<?php echo esc_attr((string) $paged); ?>">
                <input type="hidden" name="matrix_search" value="<?php echo esc_attr($matrix_search); ?>">
                <input type="hidden" name="matrix_language" value="<?php echo esc_attr($language); ?>">
                <input type="hidden" name="matrix_status" value="<?php echo esc_attr($matrix_status); ?>">
                <?php submit_button(__('Process queue', 'ait-multilingual-translate'), 'primary', 'submit', false); ?>
            </form>
            <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
                <input type="hidden" name="page" value="ait-multilingual-translate-translations">
                <input type="hidden" name="matrix_search" value="<?php echo esc_attr($matrix_search); ?>">
                <input type="hidden" name="matrix_language" value="<?php echo esc_attr($language); ?>">
                <input type="hidden" name="matrix_status" value="<?php echo esc_attr($matrix_status); ?>">
                <label>
                    <?php esc_html_e('Per page', 'ait-multilingual-translate'); ?>
                    <select name="per_page" onchange="this.form.submit()">
                        <option value="25" <?php selected($per_page, 25); ?>>25</option>
                        <option value="50" <?php selected($per_page, 50); ?>>50</option>
                        <option value="100" <?php selected($per_page, 100); ?>>100</option>
                    </select>
                </label>
            </form>
        </div>
        </details>
        <?php if (!empty($targets)) : ?>
            <details class="aitmt-export-import" id="aitmt-transfer">
                <summary><?php esc_html_e('Export / Import', 'ait-multilingual-translate'); ?></summary>
                <div class="aitmt-export-import-grid">
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <?php wp_nonce_field('aitmt_export_translations'); ?>
                        <input type="hidden" name="action" value="aitmt_export_translations">
                        <h3><?php esc_html_e('Export translations', 'ait-multilingual-translate'); ?></h3>
                        <label>
                            <?php esc_html_e('Export language', 'ait-multilingual-translate'); ?>
                            <select name="target_language">
                                <?php foreach ($targets as $target) : ?>
                                    <option value="<?php echo esc_attr($target); ?>"><?php echo esc_html(isset($languages[$target]) ? $languages[$target] : strtoupper($target)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <?php esc_html_e('Format', 'ait-multilingual-translate'); ?>
                            <select name="export_format">
                                <option value="csv">CSV</option>
                                <option value="po">PO</option>
                                <option value="mo">MO</option>
                            </select>
                        </label>
                        <?php submit_button(__('Export translations', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
                    </form>
                    <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <?php wp_nonce_field('aitmt_import_translations'); ?>
                        <input type="hidden" name="action" value="aitmt_import_translations">
                        <h3><?php esc_html_e('Import translations', 'ait-multilingual-translate'); ?></h3>
                        <label>
                            <?php esc_html_e('Import language', 'ait-multilingual-translate'); ?>
                            <select name="target_language">
                                <?php foreach ($targets as $target) : ?>
                                    <option value="<?php echo esc_attr($target); ?>"><?php echo esc_html(isset($languages[$target]) ? $languages[$target] : strtoupper($target)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>
                            <?php esc_html_e('Format', 'ait-multilingual-translate'); ?>
                            <select name="import_format">
                                <option value="csv">CSV</option>
                                <option value="po">PO</option>
                                <option value="mo">MO</option>
                            </select>
                        </label>
                        <input type="file" name="translation_file" accept=".csv,.po,.mo">
                        <?php submit_button(__('Import translations', 'ait-multilingual-translate'), 'primary', 'submit', false); ?>
                        <p class="description"><?php esc_html_e('CSV columns: source_text and translated_text. PO/MO import uses msgid as the original string and msgstr as the saved translation.', 'ait-multilingual-translate'); ?></p>
                    </form>
                </div>
            </details>
        <?php endif; ?>
        </div>
    </div>
    <?php
    aitmt_fallback_admin_page_end();
}

function aitmt_fallback_scanner_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $scan_result = get_option('aitmt_scan_result', array());
    $scan_result = is_array($scan_result) ? $scan_result : array();
    $queue_result = get_option('aitmt_queue_result', array());
    $queue_result = is_array($queue_result) ? $queue_result : array();
    $cron_result = get_option('aitmt_cron_queue_result', array());
    $cron_result = is_array($cron_result) ? $cron_result : array();
    $auto_scan_result = get_option('aitmt_last_auto_scan', array());
    $auto_scan_result = is_array($auto_scan_result) ? $auto_scan_result : array();
    $stats = aitmt_fallback_language_stats();
    $options = aitmt_fallback_options();
    $provider_stats = aitmt_fallback_provider_stats_for(aitmt_fallback_active_provider());
    $front = absint($_GET['front_run']??0);
    if (isset($_GET['front_run']) && (!$front || AITMT_Front_Run::front()!==$front)) { wp_die('Homepage changed. Refresh and scan again.'); }
    $queue_estimate = AITMT_Review::estimate(false,$front);
    $source_stats = aitmt_fallback_queue_source_stats();
    $queue_debug = aitmt_fallback_queue_debug_report();
    $lock_status = aitmt_fallback_queue_lock_status();
    $page_load_queued = absint($source_stats['page_load']['queued'] ?? 0);
    $page_load_queued_characters = absint($source_stats['page_load']['queued_characters'] ?? 0);
    $worker_state = aitmt_fallback_worker_state();
    $worker_processed = max(0, absint($worker_state['processed'] ?? 0));
    $worker_progress = aitmt_admin_progress($worker_state);
    $next_worker_event = wp_next_scheduled('aitmt_fallback_worker_event');
    $next_cron_event = wp_next_scheduled('aitmt_fallback_process_queue_event');
    $next_queue_event = $next_worker_event && $next_cron_event
        ? min($next_worker_event, $next_cron_event)
        : ($next_worker_event ?: $next_cron_event);

    aitmt_fallback_admin_page_start(
        __('AI Translate - Scanner', 'ait-multilingual-translate'),
        __('Collect site strings into the queue, then translate queued strings in controlled batches.', 'ait-multilingual-translate')
    );
    ?>
    <div class="aitmt-wide-card" id="aitmt-compact-scanner">
        <nav class="au-flow">
            <a href="#aitmt-worker"><?php echo esc_html(AITMT_Start::t('Queue','Очередь','რიგი')); ?></a>
            <a href="#aitmt-scanner-sources"><?php echo esc_html(AITMT_Start::t('Sources','Источники','წყაროები')); ?></a>
            <a href="#aitmt-preview"><?php echo esc_html(AITMT_Start::t('Texts and exclusions','Тексты и исключения','ტექსტები და გამონაკლისები')); ?></a>
            <a href="#aitmt-confirm-budget"><?php echo esc_html(AITMT_Start::t('Review budget','Расчёт','ბიუჯეტი')); ?></a>
            <a href="#aitmt-deep"><?php echo esc_html(AITMT_Start::t('Public pages','Публичные страницы','საჯარო გვერდები')); ?></a>
            <a href="#aitmt-advanced-scan"><?php echo esc_html(AITMT_Start::t('Automation and diagnostics','Автоматизация и диагностика','ავტომატიზაცია და დიაგნოსტიკა')); ?></a>
        </nav>
        <?php AITMT_Scanner::render_ui($options); ?>
        <div id="aitmt-public-tab">
        <?php AITMT_System_Labels::panel('ait-multilingual-translate-scanner'); ?>
        <?php AITMT_Public_Coverage::panel(); ?>
        <?php AITMT_Live::diagnostics(); ?>
        </div>
        <section id="aitmt-worker" class="aitmt-worker-box" data-status="<?php echo esc_attr($worker_state['status']); ?>">
            <?php AITMT_Live::mount(); ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
                <input type="hidden" name="action" value="aitmt_worker_control">
                <?php wp_nonce_field('aitmt_worker_control'); ?>
                <?php if ('running' === $worker_state['status'] || 0 === strpos($worker_state['status'], 'waiting_for_')) : ?>
                    <button class="button" name="operation" value="pause"><?php esc_html_e('Pause', 'ait-multilingual-translate'); ?></button>
                <?php elseif ('paused' === $worker_state['status']) : ?>
                    <button class="button" name="operation" value="resume"><?php esc_html_e('Resume', 'ait-multilingual-translate'); ?></button>
                <?php endif; ?>
                <details><summary><?php esc_html_e('Advanced worker controls', 'ait-multilingual-translate'); ?></summary>
                <button class="button" name="operation" value="run"><?php esc_html_e('Start / Restart', 'ait-multilingual-translate'); ?></button>
                <button class="button" name="operation" value="stop"><?php esc_html_e('Stop worker', 'ait-multilingual-translate'); ?></button>
                <button class="button" name="operation" value="reschedule"><?php esc_html_e('Rebuild schedule', 'ait-multilingual-translate'); ?></button>
                <?php if (empty($lock_status['active'])) : ?>
                    <button class="button" name="operation" value="clear_lock"><?php esc_html_e('Clear stale lock', 'ait-multilingual-translate'); ?></button>
                <?php endif; ?>
                </details>
            </form>
        </section>
        <?php $review_error = get_transient('aitmt_review_notice_' . get_current_user_id());
        if ($review_error) {
            delete_transient('aitmt_review_notice_' . get_current_user_id());
        } ?>
        <section id="aitmt-confirm-budget" class="aitmt-budget-review">
            <?php if ($front) { echo '<h2>'.esc_html(AITMT_Front_Run::title()).'</h2><p>'.esc_html(AITMT_Front_Run::note()).'</p><p>'.esc_html(AITMT_Front_Run::discovery_note($front)).'</p>'; } ?>
            <?php if (!empty($queue_estimate['replacements'])) {
                echo '<p class="aq-warning">'.esc_html(AITMT_Front_Run::localized('Machine results that failed validation will be replaced upon confirmation','После подтверждения будут заменены не прошедшие проверку машинные переводы','დადასტურების შემდეგ შეიცვლება შემოწმებაგაუვლელი მანქანური თარგმანები')).' · '.absint($queue_estimate['replacements']).'</p>';
            } ?>
            <?php if ($review_error) : ?>
                <p class="aq-warning" role="alert"><?php echo esc_html($review_error); ?></p>
            <?php endif; ?>
            <h3><?php esc_html_e('Review translation budget', 'ait-multilingual-translate'); ?></h3>
        <div class="aitmt-debug-result <?php echo !empty($lock_status['active']) ? 'is-bad' : 'is-good'; ?>">
            <p><strong><?php esc_html_e('Queue lock:', 'ait-multilingual-translate'); ?></strong>
                <?php echo !empty($lock_status['active']) ? esc_html(sprintf('active, owner %1$s, %2$d second(s) remaining', $lock_status['owner'], $lock_status['remaining'])) : esc_html__('inactive', 'ait-multilingual-translate'); ?>
            </p>
            <p>
                <?php echo esc_html($front ? AITMT_Front_Run::title() : __('Translate All estimate:', 'ait-multilingual-translate')); ?>
                <code><?php /* translators: 1: queue rows, 2: unique texts, 3: language jobs, 4: characters. */
                echo esc_html(sprintf(__('%1$d queued rows, %2$d unique texts, %3$d language jobs, %4$d estimated characters.', 'ait-multilingual-translate'), $queue_estimate['queued'], $queue_estimate['unique_sources'], $queue_estimate['billable_jobs'], $queue_estimate['characters'])); ?></code>
                <?php if ('google_translate' === aitmt_fallback_active_provider()) : ?>
                    <?php /* translators: %s: US dollar estimate before any billing credits. */
                    echo esc_html(sprintf(__('Estimated Google cost before credits: $%s. This is not a charge.', 'ait-multilingual-translate'), number_format_i18n($queue_estimate['google_cost'], 4))); ?>
                <?php endif; ?>
            </p>
            <?php if ('mymemory' === aitmt_fallback_active_provider() && !empty($options['quota_requests_per_day'])) :
                $available = max(0, (int)$options['quota_requests_per_day'] - AITMT_Dispatch_Budget::requests_today('mymemory'));
                if ($queue_estimate['billable_jobs'] > $available) : ?>
                    <p class="aq-warning"><?php 
                    /* translators: 1: Estimated requests. 2: Remaining daily requests. */
                    echo esc_html(sprintf(__('Estimated requests for this queue · %1$d. Available today · %2$d.', 'ait-multilingual-translate'), $queue_estimate['billable_jobs'], $available)); ?></p>
                <?php endif; endif; ?>
            <?php foreach (array('quota_daily_chars' => 'Ymd', 'quota_monthly_chars' => 'Ym') as $limit_name => $format) :
                $cap = absint($options[$limit_name] ?? 0);
                $left = max(0, $cap - aitmt_fallback_provider_chars_used(aitmt_fallback_active_provider(), gmdate($format)));
                if ($cap && $queue_estimate['characters'] > $left) : ?>
                <p class="notice notice-warning inline"><?php echo 'Ymd' === $format
                    ? esc_html__('This queue exceeds the remaining daily character budget.', 'ait-multilingual-translate')
                    : esc_html__('This queue exceeds the remaining monthly character budget.', 'ait-multilingual-translate'); ?></p>
                <?php endif; endforeach; ?>
            <p>
                <?php esc_html_e('Blocked before provider:', 'ait-multilingual-translate'); ?>
                <code><?php echo esc_html(sprintf('%d technical/unknown row(s), %d blocked character(s)', absint($queue_estimate['technical_queued'] ?? 0), absint($queue_estimate['blocked_characters'] ?? 0))); ?></code>
            </p>
            <?php if (!empty($queue_estimate['unknown_queued'])) : ?>
                <p class="notice notice-warning inline aitmt-inline-warning">
                    <?php echo esc_html(sprintf('%d unknown queued item(s) are blocked and will not be sent to the provider. Review the queue debug report, then use Clear unknown queue items if these rows are old or unsafe.', absint($queue_estimate['unknown_queued']))); ?>
                </p>
            <?php endif; ?>
            <?php if (!empty($queue_estimate['technical_queued'])) : ?>
                <p class="notice notice-warning inline aitmt-inline-warning">
                    <?php echo esc_html(sprintf('%d technical or non-translatable queued item(s) are blocked. Translate All is disabled until these rows are cleared.', absint($queue_estimate['technical_queued']))); ?>
                </p>
            <?php endif; ?>
            <?php if (!empty($queue_estimate['chars_by_language'])) : ?>
                <p>
                    <?php esc_html_e('Billable by language:', 'ait-multilingual-translate'); ?>
                    <?php foreach ($queue_estimate['chars_by_language'] as $language => $language_row) : ?>
                        <code><?php echo esc_html(strtoupper($language) . ': ' . absint($language_row['jobs'] ?? 0) . ' jobs / ' . absint($language_row['characters'] ?? 0) . ' chars'); ?></code>
                    <?php endforeach; ?>
                </p>
            <?php endif; ?>
        </div>
        <?php if (!$front) { AITMT_Review::notice(); } ?>
        <?php if (empty($queue_estimate['queued'])) : ?>
            <p><?php esc_html_e('Queue is empty.', 'ait-multilingual-translate'); ?></p>
        <?php elseif (!empty($queue_estimate['snapshot']) && empty($queue_estimate['unknown_queued']) && empty($queue_estimate['technical_queued'])) : ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;margin-right:8px;vertical-align:top">
                <?php wp_nonce_field('aitmt_translate_all_queue'); ?>
                <input type="hidden" name="action" value="aitmt_translate_all_queue">
                <input type="hidden" name="front_run" value="<?php echo absint($front); ?>">
                <input type="hidden" name="review_snapshot" value="<?php echo esc_attr($queue_estimate['snapshot']); ?>">
                <label class="aitmt-checkbox-row" style="margin:0 0 8px">
                    <input type="checkbox" name="aitmt_confirm_translate_all" value="1" required>
                    <span><?php /* translators: 1: estimated characters, 2: target-language jobs. */
                    echo esc_html(sprintf(__('I understand this may send about %1$d billable characters across %2$d target-language jobs to the active provider.', 'ait-multilingual-translate'), absint($queue_estimate['characters']), absint($queue_estimate['billable_jobs']))); ?></span>
                </label>
                <?php submit_button($front ? AITMT_Front_Run::title() : __('Translate All', 'ait-multilingual-translate'), 'primary', 'submit', false); ?>
            </form>
        <?php else : ?>
            <button type="button" class="button button-primary" disabled><?php esc_html_e('Translate All blocked', 'ait-multilingual-translate'); ?></button>
        <?php endif; ?>

        </section>
        <div id="aitmt-advanced-scan">
        <details class="aitmt-export-import"><summary><?php esc_html_e('Automation and queue diagnostics', 'ait-multilingual-translate'); ?></summary>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;margin-right:8px">
            <?php wp_nonce_field('aitmt_scan_site'); ?>
            <input type="hidden" name="action" value="aitmt_scan_site">
            <?php submit_button(__('Scan site strings', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
        </form>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;margin-right:8px">
            <?php wp_nonce_field('aitmt_process_queue'); ?>
            <input type="hidden" name="action" value="aitmt_process_queue">
            <?php submit_button(__('Process translation queue', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
        </form>
        <p>
            <?php esc_html_e('Auto scan on save:', 'ait-multilingual-translate'); ?>
            <code><?php echo esc_html('1' === $options['scan_on_save'] ? 'enabled' : 'disabled'); ?></code>
            <?php esc_html_e('Background processing:', 'ait-multilingual-translate'); ?>
            <code><?php echo esc_html('1' === $options['cron_enabled'] ? 'enabled' : 'disabled'); ?></code>
            <?php esc_html_e('Page-load collection:', 'ait-multilingual-translate'); ?>
            <code><?php echo esc_html('1' === $options['queue_missing'] ? 'enabled' : 'disabled'); ?></code>
            <?php esc_html_e('Translation Mode:', 'ait-multilingual-translate'); ?>
            <code><?php echo esc_html(aitmt_fallback_translation_mode_label()); ?></code>
            <?php esc_html_e('Quality:', 'ait-multilingual-translate'); ?>
            <code><?php echo esc_html(aitmt_fallback_quality_mode_label()); ?></code>
        </p>
        <?php if ('1' === $options['queue_missing']) : ?>
            <p class="notice notice-warning inline aitmt-inline-warning">
                <?php esc_html_e('Page-load collection is enabled. It can add new queue rows while admins or visitors browse pages. Keep it disabled on production unless you intentionally collect missing strings from page views.', 'ait-multilingual-translate'); ?>
            </p>
        <?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="aitmt_save_background_settings">
                <?php wp_nonce_field('aitmt_save_background_settings'); ?>
                <table class="form-table"><tbody>
                    <tr><th><?php esc_html_e('Recurring background queue', 'ait-multilingual-translate'); ?></th><td><label><input type="checkbox" name="cron_enabled" value="1" <?php checked('1', $options['cron_enabled']); ?>> <?php esc_html_e('Enable recurring WP-Cron processing', 'ait-multilingual-translate'); ?></label></td></tr>
                    <tr><th><label for="aitmt-cron-interval"><?php esc_html_e('Interval', 'ait-multilingual-translate'); ?></label></th><td><select id="aitmt-cron-interval" name="cron_interval">
                        <?php foreach (array(60 => __('Every 1 minute', 'ait-multilingual-translate'), 120 => __('Every 2 minutes', 'ait-multilingual-translate'), 300 => __('Every 5 minutes', 'ait-multilingual-translate'), 600 => __('Every 10 minutes', 'ait-multilingual-translate'), 900 => __('Every 15 minutes', 'ait-multilingual-translate'), 1800 => __('Every 30 minutes', 'ait-multilingual-translate'), 3600 => __('Hourly', 'ait-multilingual-translate')) as $seconds => $label) : ?>
                            <option value="<?php echo esc_attr((string) $seconds); ?>" <?php selected(absint($options['cron_interval'] ?? 300), $seconds); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select></td></tr>
                    <tr><th><label for="aitmt-cron-batches"><?php esc_html_e('Batches per event', 'ait-multilingual-translate'); ?></label></th><td><input id="aitmt-cron-batches" type="number" min="1" max="10" name="cron_max_batches" value="<?php echo esc_attr((string) absint($options['cron_max_batches'] ?? 2)); ?>"></td></tr>
                    <tr><th><label for="aitmt-cron-runtime"><?php esc_html_e('Runtime per event (seconds)', 'ait-multilingual-translate'); ?></label></th><td><input id="aitmt-cron-runtime" type="number" min="5" max="120" name="cron_max_runtime" value="<?php echo esc_attr((string) absint($options['cron_max_runtime'] ?? 20)); ?>"></td></tr>
                    <tr><th><label for="aitmt-cron-batch-size"><?php esc_html_e('Rows per provider batch', 'ait-multilingual-translate'); ?></label></th><td><input id="aitmt-cron-batch-size" type="number" min="1" max="100" name="max_segments_per_request" value="<?php echo esc_attr((string) absint($options['max_segments_per_request'] ?? 5)); ?>"><p class="description"><?php esc_html_e('Use 3-5 for free/test quotas. Increase only after confirming provider limits.', 'ait-multilingual-translate'); ?></p></td></tr>
                </tbody></table>
                <?php submit_button(__('Save background settings', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
            </form>

        <p class="description">
            <?php esc_html_e('Cost optimization:', 'ait-multilingual-translate'); ?>
            <code><?php echo esc_html(sprintf('requests %d / input tokens %d / output tokens %d / cost %.6f / cache hits %d / duplicates skipped %d', absint($provider_stats['requests'] ?? 0), absint($provider_stats['input_tokens'] ?? 0), absint($provider_stats['output_tokens'] ?? 0), (float) ($provider_stats['estimated_cost'] ?? 0), absint($provider_stats['cache_hits'] ?? 0), absint($provider_stats['duplicate_skipped'] ?? 0))); ?></code>
        </p>
        <div class="aitmt-mini-stats">
            <?php foreach ($stats as $target => $row) : ?>
                <div class="aitmt-mini-stat">
                    <span><?php echo esc_html(strtoupper($target)); ?></span>
                    <strong><?php echo esc_html((string) ((int) $row['published'] + (int) $row['manual'] + (int) $row['import'])); ?></strong>
                    <small><?php echo esc_html(sprintf('queued %d / draft %d', (int) $row['queued'], (int) $row['draft'])); ?></small>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (!empty($source_stats)) : ?>
            <div class="aitmt-debug-result">
                <p><strong><?php esc_html_e('Queue source report:', 'ait-multilingual-translate'); ?></strong></p>
                <div class="aitmt-mini-stats">
                    <?php foreach ($source_stats as $source_type => $source_row) : ?>
                        <div class="aitmt-mini-stat">
                            <span><?php echo esc_html(aitmt_fallback_queue_source_type_label($source_type)); ?></span>
                            <strong><?php echo esc_html((string) absint($source_row['queued'] ?? 0)); ?></strong>
                            <small><?php echo esc_html(sprintf('processing %d / failed %d / queued chars %d / total chars %d', absint($source_row['processing'] ?? 0), absint($source_row['failed'] ?? 0), absint($source_row['queued_characters'] ?? 0), absint($source_row['total_characters'] ?? 0))); ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <details class="aitmt-debug-result">
            <summary><strong><?php esc_html_e('Queue debug report', 'ait-multilingual-translate'); ?></strong></summary>
            <p>
                <?php esc_html_e('Duplicate hash groups:', 'ait-multilingual-translate'); ?>
                <code><?php echo esc_html((string) absint($queue_debug['duplicate_hashes']['groups'] ?? 0)); ?></code>
                <?php esc_html_e('duplicate rows:', 'ait-multilingual-translate'); ?>
                <code><?php echo esc_html((string) absint($queue_debug['duplicate_hashes']['rows'] ?? 0)); ?></code>
            </p>

            <details class="ax-fold"><summary><?php esc_html_e('Top skipped reasons', 'ait-multilingual-translate'); ?></summary><div class="ax-table"><table class="widefat striped">
                <thead><tr><th><?php esc_html_e('Reason', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Skipped strings', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Characters', 'ait-multilingual-translate'); ?></th></tr></thead>
                <tbody>
                    <?php foreach ((array) ($queue_debug['skipped_reasons'] ?? array()) as $reason => $row) : ?>
                        <tr>
                            <td><code><?php echo esc_html((string) $reason); ?></code></td>
                            <td><?php echo esc_html((string) absint($row['count'] ?? 0)); ?></td>
                            <td><?php echo esc_html((string) absint($row['characters'] ?? 0)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($queue_debug['skipped_reasons'])) : ?>
                        <tr><td colspan="3"><?php esc_html_e('No rejected technical strings recorded yet.', 'ait-multilingual-translate'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table></div></details>

            <details class="ax-fold"><summary><?php esc_html_e('Top source types', 'ait-multilingual-translate'); ?></summary><div class="ax-table"><table class="widefat striped">
                <thead><tr><th><?php esc_html_e('Source type', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Rows', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Unique sources', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Characters', 'ait-multilingual-translate'); ?></th></tr></thead>
                <tbody>
                    <?php foreach ((array) ($queue_debug['source_types'] ?? array()) as $row) : ?>
                        <tr>
                            <td><code><?php echo esc_html((string) ($row['source_type'] ?? '')); ?></code></td>
                            <td><?php echo esc_html((string) absint($row['rows_count'] ?? 0)); ?></td>
                            <td><?php echo esc_html((string) absint($row['unique_sources'] ?? 0)); ?></td>
                            <td><?php echo esc_html((string) absint($row['characters'] ?? 0)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div></details>

            <details class="ax-fold"><summary><?php esc_html_e('Rows by target language', 'ait-multilingual-translate'); ?></summary><div class="ax-table"><table class="widefat striped">
                <thead><tr><th><?php esc_html_e('Language', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Rows', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Unique sources', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Characters', 'ait-multilingual-translate'); ?></th></tr></thead>
                <tbody>
                    <?php foreach ((array) ($queue_debug['target_languages'] ?? array()) as $row) : ?>
                        <tr>
                            <td><code><?php echo esc_html(strtoupper((string) ($row['target_language'] ?? ''))); ?></code></td>
                            <td><?php echo esc_html((string) absint($row['rows_count'] ?? 0)); ?></td>
                            <td><?php echo esc_html((string) absint($row['unique_sources'] ?? 0)); ?></td>
                            <td><?php echo esc_html((string) absint($row['characters'] ?? 0)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div></details>

            <details class="ax-fold"><summary><?php esc_html_e('Top object IDs', 'ait-multilingual-translate'); ?></summary><div class="ax-table"><table class="widefat striped">
                <thead><tr><th><?php esc_html_e('Object ID', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Rows', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Unique sources', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Characters', 'ait-multilingual-translate'); ?></th></tr></thead>
                <tbody>
                    <?php foreach ((array) ($queue_debug['object_ids'] ?? array()) as $row) : ?>
                        <tr>
                            <td><code><?php echo esc_html((string) absint($row['object_id'] ?? 0)); ?></code></td>
                            <td><?php echo esc_html((string) absint($row['rows_count'] ?? 0)); ?></td>
                            <td><?php echo esc_html((string) absint($row['unique_sources'] ?? 0)); ?></td>
                            <td><?php echo esc_html((string) absint($row['characters'] ?? 0)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div></details>

            <details class="ax-fold"><summary><?php esc_html_e('Top field keys', 'ait-multilingual-translate'); ?></summary><div class="ax-table"><table class="widefat striped">
                <thead><tr><th><?php esc_html_e('Field key', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Rows', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Unique sources', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Characters', 'ait-multilingual-translate'); ?></th></tr></thead>
                <tbody>
                    <?php foreach ((array) ($queue_debug['field_keys'] ?? array()) as $row) : ?>
                        <tr>
                            <td><code><?php echo esc_html((string) ($row['field_key'] ?? '')); ?></code></td>
                            <td><?php echo esc_html((string) absint($row['rows_count'] ?? 0)); ?></td>
                            <td><?php echo esc_html((string) absint($row['unique_sources'] ?? 0)); ?></td>
                            <td><?php echo esc_html((string) absint($row['characters'] ?? 0)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div></details>

            <details class="ax-fold"><summary><?php esc_html_e('Top 50 longest queued strings', 'ait-multilingual-translate'); ?></summary><div class="ax-table"><table class="widefat striped">
                <thead><tr><th><?php esc_html_e('Chars', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Language', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Source type', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Object', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Field', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Sample', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Hash', 'ait-multilingual-translate'); ?></th></tr></thead>
                <tbody>
                    <?php foreach ((array) ($queue_debug['longest'] ?? array()) as $row) : ?>
                        <tr>
                            <td><?php echo esc_html((string) absint($row['characters'] ?? 0)); ?></td>
                            <td><code><?php echo esc_html(strtoupper((string) ($row['target_language'] ?? ''))); ?></code></td>
                            <td><code><?php echo esc_html((string) ($row['source_type'] ?? '')); ?></code></td>
                            <td><code><?php echo esc_html((string) absint($row['object_id'] ?? 0)); ?></code></td>
                            <td><code><?php echo esc_html((string) ($row['field_key'] ?? '')); ?></code></td>
                            <td><?php echo esc_html((string) ($row['sample'] ?? '')); ?></td>
                            <td><code><?php echo esc_html((string) ($row['source_hash'] ?? '')); ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table></div></details>

            <details class="ax-fold"><summary><?php esc_html_e('Top 50 rejected technical strings', 'ait-multilingual-translate'); ?></summary><div class="ax-table"><table class="widefat striped">
                <thead><tr><th><?php esc_html_e('Time', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Reason', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Source type', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Object', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Field', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Chars', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Sample', 'ait-multilingual-translate'); ?></th></tr></thead>
                <tbody>
                    <?php foreach ((array) ($queue_debug['rejected_samples'] ?? array()) as $row) : ?>
                        <tr>
                            <td><?php echo esc_html((string) ($row['created_at'] ?? '')); ?></td>
                            <td><code><?php echo esc_html((string) ($row['reason'] ?? '')); ?></code></td>
                            <td><code><?php echo esc_html((string) ($row['source_type'] ?? '')); ?></code></td>
                            <td><code><?php echo esc_html((string) absint($row['object_id'] ?? 0)); ?></code></td>
                            <td><code><?php echo esc_html((string) ($row['field_key'] ?? '')); ?></code></td>
                            <td><?php echo esc_html((string) absint($row['characters'] ?? 0)); ?></td>
                            <td><?php echo esc_html((string) ($row['sample'] ?? '')); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($queue_debug['rejected_samples'])) : ?>
                        <tr><td colspan="7"><?php esc_html_e('No rejected technical string samples recorded yet.', 'ait-multilingual-translate'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table></div></details>
        </details>

        <?php if (!empty($scan_result)) : ?>
            <div class="aitmt-debug-result <?php echo !empty($scan_result['ok']) ? 'is-good' : 'is-bad'; ?>">
                <p><strong><?php esc_html_e('Last scan:', 'ait-multilingual-translate'); ?></strong> <?php echo esc_html(isset($scan_result['created_at']) ? $scan_result['created_at'] : ''); ?></p>
                <p><?php echo esc_html(isset($scan_result['message']) ? $scan_result['message'] : ''); ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($auto_scan_result)) : ?>
            <div class="aitmt-debug-result is-good">
                <p><strong><?php esc_html_e('Last automatic scan:', 'ait-multilingual-translate'); ?></strong> <?php echo esc_html(isset($auto_scan_result['created_at']) ? $auto_scan_result['created_at'] : ''); ?></p>
                <p><?php echo esc_html(sprintf('Post #%d: found %d string(s), queued %d new item(s).', isset($auto_scan_result['post_id']) ? (int) $auto_scan_result['post_id'] : 0, isset($auto_scan_result['strings']) ? (int) $auto_scan_result['strings'] : 0, isset($auto_scan_result['queued']) ? (int) $auto_scan_result['queued'] : 0)); ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($queue_result)) : ?>
            <div class="aitmt-debug-result <?php echo !empty($queue_result['ok']) ? 'is-good' : 'is-bad'; ?>">
                <p><strong><?php esc_html_e('History · Last manual queue action:', 'ait-multilingual-translate'); ?></strong> <?php echo esc_html(isset($queue_result['created_at']) ? $queue_result['created_at'] : ''); ?></p>
                <p><?php echo esc_html(isset($queue_result['message']) ? $queue_result['message'] : ''); ?></p>
                <?php if (!empty($queue_result['routes'])) : ?>
                    <p><?php esc_html_e('Routes:', 'ait-multilingual-translate'); ?> <code><?php echo esc_html($queue_result['routes']); ?></code></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($cron_result)) : ?>
            <div class="aitmt-debug-result <?php echo !empty($cron_result['ok']) ? 'is-good' : 'is-bad'; ?>">
                <p><strong><?php esc_html_e('History · Last background run:', 'ait-multilingual-translate'); ?></strong> <?php echo esc_html(isset($cron_result['created_at']) ? $cron_result['created_at'] : ''); ?></p>
                <p><?php echo esc_html(isset($cron_result['message']) ? $cron_result['message'] : ''); ?></p>
            </div>
        <?php endif; ?>

        </details>
        <details class="aitmt-export-import aitmt-danger-zone"><summary><?php esc_html_e('Cleanup and removal', 'ait-multilingual-translate'); ?></summary>
        <?php if (!empty($queue_estimate['unknown_queued'])) : ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;margin-right:8px;vertical-align:top">
                <?php wp_nonce_field('aitmt_clear_unknown_queue'); ?>
                <input type="hidden" name="action" value="aitmt_clear_unknown_queue">
                <label class="aitmt-checkbox-row" style="margin:0 0 8px">
                    <input type="checkbox" name="aitmt_confirm_clear_unknown" value="1" required>
                    <span><?php echo esc_html(sprintf('I understand this will delete %d queued item(s) with unknown source type.', absint($queue_estimate['unknown_queued']))); ?></span>
                </label>
                <?php submit_button(__('Clear unknown queue items', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
            </form>
        <?php endif; ?>
        <?php if (!empty($queue_estimate['technical_queued'])) : ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;margin-right:8px;vertical-align:top">
                <?php wp_nonce_field('aitmt_clear_technical_queue'); ?>
                <input type="hidden" name="action" value="aitmt_clear_technical_queue">
                <label class="aitmt-checkbox-row" style="margin:0 0 8px">
                    <input type="checkbox" name="aitmt_confirm_clear_technical" value="1" required>
                    <span><?php echo esc_html(sprintf('I understand this will delete %d technical/non-translatable queued item(s), about %d character(s).', absint($queue_estimate['technical_queued']), absint($queue_estimate['blocked_characters']))); ?></span>
                </label>
                <?php submit_button(__('Clear technical queue items', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
            </form>
        <?php endif; ?>
        <?php if (!empty($page_load_queued)) : ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;margin-right:8px;vertical-align:top">
                <?php wp_nonce_field('aitmt_clear_page_load_queue'); ?>
                <input type="hidden" name="action" value="aitmt_clear_page_load_queue">
                <label class="aitmt-checkbox-row" style="margin:0 0 8px">
                    <input type="checkbox" name="aitmt_confirm_clear_page_load" value="1" required>
                    <span><?php echo esc_html(sprintf('I understand this will delete %1$d queued page-load item(s), about %2$d queued character(s).', $page_load_queued, $page_load_queued_characters)); ?></span>
                </label>
                <?php submit_button(__('Clear page-load queue items', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
            </form>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block">
            <?php wp_nonce_field('aitmt_clear_queue'); ?>
            <input type="hidden" name="action" value="aitmt_clear_queue">
            <?php submit_button(__('Clear queued strings', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
        </form>
        <p class="description">
            <?php esc_html_e('Translate All uses the active provider and can consume API quota quickly. It runs in safe batches and may stop if provider quota, cooldown, or server time limits are reached.', 'ait-multilingual-translate'); ?>
        </p>
        </details>
        </div>
    </div>
    <?php
    aitmt_fallback_admin_page_end();
}

function aitmt_fallback_usage_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $summary = aitmt_fallback_provider_request_log_summary();
    $entries = aitmt_fallback_provider_request_log_entries();
    $source_stats = aitmt_fallback_queue_source_stats();

    aitmt_fallback_admin_page_start(
        __('AI Translate - Usage', 'ait-multilingual-translate'),
        __('Review provider request usage, character counts, queue sources and blocked requests.', 'ait-multilingual-translate')
    );
    ?>
    <div class="aitmt-wide-card">
        <?php $provider = aitmt_fallback_active_provider(); $limits = aitmt_fallback_options(); ?>
        <div class="au-editor-head"><strong><?php echo esc_html(aitmt_fallback_provider_label($provider)); ?></strong>
        <a href="<?php echo esc_url(AITMT_Workspace::url('settings',array(),'aitmt-budget')); ?>"><?php esc_html_e('Budget & Automation', 'ait-multilingual-translate'); ?> →</a></div>
        <?php AITMT_Live::meters($provider,$limits,AITMT_Dispatch_Budget::requests_today($provider)); ?>
        <p><?php esc_html_e('AIT counts requests and characters separately. Daily limits reset at 00:00 UTC. Provider limits apply independently.', 'ait-multilingual-translate'); ?></p>
        <details class="au-diagnostic"><summary><?php esc_html_e('Safe cost estimator', 'ait-multilingual-translate'); ?></summary><?php aitmt_fallback_render_cost_estimator_panel(); ?></details>
        <p><?php esc_html_e('Character totals below cover dispatched requests for the active provider in the retained 500-entry log, including rejected responses. Local blocks are excluded. The quota ledger is not limited to this log.', 'ait-multilingual-translate'); ?></p>
        <div class="aitmt-mini-stats">
            <div class="aitmt-mini-stat"><span><?php esc_html_e('Today', 'ait-multilingual-translate'); ?></span><strong><?php echo esc_html((string) absint($summary['today'] ?? 0)); ?></strong><small><?php esc_html_e('characters', 'ait-multilingual-translate'); ?></small></div>
            <div class="aitmt-mini-stat"><span><?php esc_html_e('This month', 'ait-multilingual-translate'); ?></span><strong><?php echo esc_html((string) absint($summary['month'] ?? 0)); ?></strong><small><?php esc_html_e('characters', 'ait-multilingual-translate'); ?></small></div>
            <div class="aitmt-mini-stat"><span><?php esc_html_e('Successful', 'ait-multilingual-translate'); ?></span><strong><?php echo esc_html((string) absint($summary['success'] ?? 0)); ?></strong><small><?php esc_html_e('requests', 'ait-multilingual-translate'); ?></small></div>
            <div class="aitmt-mini-stat"><span><?php esc_html_e('Blocked', 'ait-multilingual-translate'); ?></span><strong><?php echo esc_html((string) absint($summary['blocked'] ?? 0)); ?></strong><small><?php esc_html_e('before API or by provider', 'ait-multilingual-translate'); ?></small></div>
            <div class="aitmt-mini-stat"><span><?php echo esc_html(__('Partial responses', 'ait-multilingual-translate')); ?></span><strong><?php echo (int)($summary['partial'] ?? 0); ?></strong><small><?php esc_html_e('requests', 'ait-multilingual-translate'); ?></small></div>
            <div class="aitmt-mini-stat"><span><?php esc_html_e('Errors', 'ait-multilingual-translate'); ?></span><strong><?php echo esc_html((string) absint($summary['error'] ?? 0)); ?></strong><small><?php esc_html_e('requests', 'ait-multilingual-translate'); ?></small></div>
        </div>

        <?php if (!empty($source_stats)) : ?>
            <h3><?php esc_html_e('Queue Sources', 'ait-multilingual-translate'); ?></h3>
            <table class="widefat striped">
                <thead><tr><th><?php esc_html_e('Source type', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Queued', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Processing', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Failed', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Queued chars', 'ait-multilingual-translate'); ?></th><th><?php esc_html_e('Total chars', 'ait-multilingual-translate'); ?></th></tr></thead>
                <tbody>
                    <?php foreach ($source_stats as $source_type => $row) : ?>
                        <tr>
                            <td><code><?php echo esc_html(aitmt_fallback_queue_source_type_label($source_type)); ?></code></td>
                            <td><?php echo esc_html((string) absint($row['queued'] ?? 0)); ?></td>
                            <td><?php echo esc_html((string) absint($row['processing'] ?? 0)); ?></td>
                            <td><?php echo esc_html((string) absint($row['failed'] ?? 0)); ?></td>
                            <td><?php echo esc_html((string) absint($row['queued_characters'] ?? 0)); ?></td>
                            <td><?php echo esc_html((string) absint($row['total_characters'] ?? 0)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <h3><?php echo esc_html(__('Request history · all providers', 'ait-multilingual-translate')); ?></h3>
        <?php if ($entries) { AITMT_Connect::toolbar(); } ?>
        <div class="ac-log"><table class="widefat striped">
            <thead>
                <tr>
                    <th><?php esc_html_e('Time', 'ait-multilingual-translate'); ?> · UTC</th>
                    <th><?php esc_html_e('Provider', 'ait-multilingual-translate'); ?></th>
                    <th><?php esc_html_e('Source', 'ait-multilingual-translate'); ?></th>
                    <th><?php esc_html_e('Target', 'ait-multilingual-translate'); ?></th>
                    <th><?php esc_html_e('Characters', 'ait-multilingual-translate'); ?></th>
                    <th><?php esc_html_e('Batch', 'ait-multilingual-translate'); ?></th>
                    <th><?php esc_html_e('Status', 'ait-multilingual-translate'); ?></th>
                    <th><?php esc_html_e('Error', 'ait-multilingual-translate'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_slice($entries, 0, 500) as $entry) : ?>
                    <tr data-ac-status="<?php echo esc_attr($entry['status'] ?? ''); ?>">
                        <td><?php echo esc_html((string) ($entry['created_at'] ?? '')); ?></td>
                        <td><code><?php echo esc_html(isset($entry['provider']) && AITMT_Provider_Registry::get($entry['provider']) ? aitmt_fallback_provider_label($entry['provider']) : ($entry['provider'] ?? '')); ?></code></td>
                        <td><code><?php echo esc_html(aitmt_fallback_queue_source_type_label($entry['source_type'] ?? '')); ?></code></td>
                        <td><?php echo esc_html((string) ($entry['source_language'] ?? '') . ' -> ' . (string) ($entry['target_language'] ?? '')); ?></td>
                        <td><?php echo esc_html((string) absint($entry['characters'] ?? 0)); ?></td>
                        <td><code><?php echo esc_html((string) ($entry['batch_id'] ?? '')); ?></code></td>
                        <td><code><?php echo esc_html(AITMT_Connect::status($entry['status'] ?? '')); ?></code></td>
                        <td><?php echo esc_html(aitmt_fallback_redact_sensitive_text((string) ($entry['error'] ?? ''))); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($entries)) : ?>
                    <tr><td colspan="8"><?php esc_html_e('No provider requests logged yet.', 'ait-multilingual-translate'); ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table></div>
    </div>
    <?php
    aitmt_fallback_admin_page_end();
}
function aitmt_fallback_debugger_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $last_error = get_option('aitmt_last_error', '');
    $debug_result = get_option('aitmt_debug_result', array());
    $debug_result = is_array($debug_result) ? $debug_result : array();
    $route_debug = get_option('aitmt_last_route_debug', array());
    $route_debug = is_array($route_debug) ? $route_debug : array();
    $debug_events = get_option('aitmt_debug_events', array());
    $debug_events = is_array($debug_events) ? array_slice($debug_events, 0, 20) : array();
    $debug_file_enabled = aitmt_fallback_debug_file_enabled();
    $debug_log_path = aitmt_fallback_debug_log_path();
    $debug_log_size = file_exists($debug_log_path) ? size_format((int) filesize($debug_log_path)) : '0 B';
    $provider = aitmt_fallback_active_provider();
    $api_key = aitmt_fallback_provider_key($provider);

    aitmt_fallback_admin_page_start(
        __('AI Translate - Debugger', 'ait-multilingual-translate'),
        __('Check provider access, current route, translation table, and the latest API error.', 'ait-multilingual-translate')
    );
    ?>
    <div class="aitmt-wide-card">
        <nav class="au-flow">
            <a href="#aitmt-logs"><?php esc_html_e('Debug log', 'ait-multilingual-translate'); ?></a>
            <a href="#aitmt-actions"><?php esc_html_e('Test provider translation', 'ait-multilingual-translate'); ?></a>
            <a href="<?php echo esc_url(AITMT_Workspace::url('report-bug')); ?>"><?php esc_html_e('Report Bug', 'ait-multilingual-translate'); ?> →</a>
        </nav>
        <details class="au-diagnostic"><summary><?php esc_html_e('WordPress.org update check', 'ait-multilingual-translate'); ?></summary><?php AITMT_Update_Check::render(); ?></details>
        <div class="au-diagnostic-tools" hidden>
            <label><?php esc_html_e('Search', 'ait-multilingual-translate'); ?> <input type="search" data-find-check></label>
            <label><input type="checkbox" data-failed-only> <?php esc_html_e('Only items needing attention', 'ait-multilingual-translate'); ?></label>
            <span role="status" data-check-count></span>
        </div>
        <div class="au-diagnostics">
        <details class="au-diagnostic" open><summary><?php esc_html_e('Plugin and server', 'ait-multilingual-translate'); ?></summary>
        <table class="form-table aitmt-debug-table" role="presentation">
            <?php
            aitmt_fallback_render_debug_value(__('Plugin version', 'ait-multilingual-translate'), AITMT_VERSION, true);
            $survey = get_option('aitmt_last_public_survey', array());
            if (!empty($survey['at'])) {
                $summary = array();
                foreach (array_count_values($survey['reasons'] ?? array()) as $reason => $count) { $summary[] = $reason . ': ' . $count; }
                aitmt_fallback_render_debug_value(__('Public HTML scan (last completed preview)', 'ait-multilingual-translate'), wp_date('Y-m-d H:i', $survey['at']) . ' / ' . ($summary ? implode(', ', $summary) : (isset($survey['reasons']) ? __('No verification failures recorded', 'ait-multilingual-translate') : __('Repeat preview for diagnostics', 'ait-multilingual-translate'))), empty($summary));
            }
            aitmt_fallback_render_debug_value(__('Build status', 'ait-multilingual-translate'), aitmt_fallback_edition_label(), true);
            aitmt_fallback_render_debug_value(__('Plugin mode', 'ait-multilingual-translate'), 'queued engine', true);
            aitmt_fallback_render_debug_value(__('Plugin folder', 'ait-multilingual-translate'), aitmt_fallback_plugin_folder(), aitmt_fallback_is_update_safe_folder());
            aitmt_fallback_render_debug_value(__('Upload update safe', 'ait-multilingual-translate'), aitmt_fallback_is_update_safe_folder() ? 'yes' : 'no - install once into ait-multilingual-translate folder', aitmt_fallback_is_update_safe_folder());
            aitmt_fallback_render_debug_value(__('PHP version', 'ait-multilingual-translate'), PHP_VERSION, version_compare(PHP_VERSION, '7.0', '>='));
            aitmt_fallback_render_debug_value(__('DOMDocument', 'ait-multilingual-translate'), class_exists('DOMDocument') ? 'available' : 'missing', class_exists('DOMDocument'));
            aitmt_fallback_render_debug_value(__('WP HTTP API', 'ait-multilingual-translate'), function_exists('wp_remote_post') ? 'available' : 'missing', function_exists('wp_remote_post'));
            ?>
        </table></details>
        <details class="au-diagnostic"><summary><?php esc_html_e('Languages and provider', 'ait-multilingual-translate'); ?></summary>
        <table class="form-table aitmt-debug-table" role="presentation">
            <?php
            aitmt_fallback_render_debug_value(__('Source language', 'ait-multilingual-translate'), aitmt_fallback_source_language(), !empty(aitmt_fallback_source_language()));
            aitmt_fallback_render_debug_value(__('Enabled languages', 'ait-multilingual-translate'), implode(', ', aitmt_fallback_enabled_languages()), count(aitmt_fallback_enabled_languages()) > 1);
            aitmt_fallback_render_debug_value(__('Current language', 'ait-multilingual-translate'), aitmt_fallback_current_language(), true);
            aitmt_fallback_render_debug_value(__('Provider', 'ait-multilingual-translate'), aitmt_fallback_provider_label($provider), true);
            aitmt_fallback_render_debug_value(__('Provider key', 'ait-multilingual-translate'), 'mymemory' === $provider ? __('No API key required', 'ait-multilingual-translate') : aitmt_fallback_mask_secret($api_key) . ' (' . aitmt_fallback_provider_key_source($provider) . ')', 'mymemory' === $provider || !empty($api_key));
            aitmt_fallback_render_debug_value(__('Provider model', 'ait-multilingual-translate'), aitmt_fallback_provider_model($provider), true);
            aitmt_fallback_render_debug_value(__('Translation Mode', 'ait-multilingual-translate'), aitmt_fallback_translation_mode_label(), true);
            aitmt_fallback_render_debug_value(__('Quality mode', 'ait-multilingual-translate'), aitmt_fallback_quality_mode_label(), true);
            aitmt_fallback_render_debug_value(__('Parser pipeline version', 'ait-multilingual-translate'), AITMT_PIPELINE_VERSION, true);
            aitmt_fallback_render_debug_value(__('Prompt version', 'ait-multilingual-translate'), AITMT_PROMPT_VERSION, true);
            aitmt_fallback_render_debug_value(__('Protected content version', 'ait-multilingual-translate'), AITMT_Protected_Content::VERSION, true);
            aitmt_fallback_render_debug_value(__('Cache configuration signature', 'ait-multilingual-translate'), aitmt_fallback_cache_configuration_signature(), true);
            ?>
        </table></details>
        <details class="au-diagnostic"><summary><?php esc_html_e('Usage & costs', 'ait-multilingual-translate'); ?></summary>
        <table class="form-table aitmt-debug-table" role="presentation">
            <?php
            aitmt_fallback_render_debug_value(__('Provider cooldown', 'ait-multilingual-translate'), aitmt_fallback_provider_cooldown_remaining($provider) ? aitmt_fallback_provider_cooldown_remaining($provider) . ' seconds' : 'none', !aitmt_fallback_provider_cooldown_remaining($provider));
            aitmt_fallback_render_debug_value(__('Provider daily characters', 'ait-multilingual-translate'), (string) aitmt_fallback_provider_chars_used($provider, gmdate('Ymd')), true);
            aitmt_fallback_render_debug_value(__('Provider monthly characters', 'ait-multilingual-translate'), (string) aitmt_fallback_provider_chars_used($provider, gmdate('Ym')), true);
            $provider_stats = aitmt_fallback_provider_stats_for($provider);
            AITMT_Live::debug_requests($provider);
            aitmt_fallback_render_debug_value(__('Total API requests recorded', 'ait-multilingual-translate'), (string) absint($provider_stats['requests'] ?? 0), true);
            aitmt_fallback_render_debug_value(__('Estimated input tokens', 'ait-multilingual-translate'), (string) absint($provider_stats['input_tokens'] ?? 0), true);
            aitmt_fallback_render_debug_value(__('Estimated output tokens', 'ait-multilingual-translate'), (string) absint($provider_stats['output_tokens'] ?? 0), true);
            aitmt_fallback_render_debug_value(__('Estimated cost', 'ait-multilingual-translate'), number_format((float) ($provider_stats['estimated_cost'] ?? 0), 6), true);
            aitmt_fallback_render_debug_value(__('Translation memory cache hits', 'ait-multilingual-translate'), (string) absint($provider_stats['cache_hits'] ?? 0), true);
            aitmt_fallback_render_debug_value(__('Duplicate strings skipped', 'ait-multilingual-translate'), (string) absint($provider_stats['duplicate_skipped'] ?? 0), true);
            ?>
        </table></details>
        <details class="au-diagnostic"><summary><?php esc_html_e('Database and queue', 'ait-multilingual-translate'); ?></summary>
        <table class="form-table aitmt-debug-table" role="presentation">
            <?php
            aitmt_fallback_render_debug_value(__('Translation table', 'ait-multilingual-translate'), aitmt_fallback_translation_table_exists() ? aitmt_fallback_translation_table() : 'missing', aitmt_fallback_translation_table_exists());
            aitmt_fallback_render_debug_value(__('Queued strings', 'ait-multilingual-translate'), (string) aitmt_fallback_queued_count(), true);
            $queue_lock = aitmt_fallback_queue_lock_status();
            aitmt_fallback_render_debug_value(__('Queue lock', 'ait-multilingual-translate'), !empty($queue_lock['active']) ? sprintf('active (%s, %d seconds)', $queue_lock['owner'], $queue_lock['remaining']) : 'inactive', empty($queue_lock['active']));
            aitmt_fallback_render_debug_value(__('Queue lock TTL', 'ait-multilingual-translate'), (string) aitmt_fallback_queue_lock_ttl(), true);
            aitmt_fallback_render_debug_value(__('Processing TTL', 'ait-multilingual-translate'), (string) aitmt_fallback_processing_ttl(), true);
            aitmt_fallback_render_debug_value(__('Retry limit', 'ait-multilingual-translate'), (string) aitmt_fallback_retry_limit(), true);
            $request_log_summary = aitmt_fallback_provider_request_log_summary();
            aitmt_fallback_render_debug_value(__('Logged provider chars today', 'ait-multilingual-translate'), (string) absint($request_log_summary['today'] ?? 0), true);
            aitmt_fallback_render_debug_value(__('Logged provider chars this month', 'ait-multilingual-translate'), (string) absint($request_log_summary['month'] ?? 0), true);
            aitmt_fallback_render_debug_value(__('Saved translations', 'ait-multilingual-translate'), (string) aitmt_fallback_translation_count(), true);
            $runtime_diagnostics = AITMT_Runtime_Maintenance::diagnostics_today();
            aitmt_fallback_render_debug_value(__('Protected fragments today', 'ait-multilingual-translate'), (string) absint($runtime_diagnostics['protected_elements'] ?? 0), true);
            aitmt_fallback_render_debug_value(__('Protection restore failures today', 'ait-multilingual-translate'), (string) absint($runtime_diagnostics['protected_restore_failed'] ?? 0), empty($runtime_diagnostics['protected_restore_failed']));
            aitmt_fallback_render_debug_value(__('Runtime cache misses today', 'ait-multilingual-translate'), (string) absint($runtime_diagnostics['translation_cache_misses'] ?? 0), true);
            aitmt_fallback_render_debug_value(__('Migration version', 'ait-multilingual-translate'), (string) get_option('aitmt_runtime_safety_migration_version', 0), !get_option('aitmt_migration_error', ''));
            aitmt_fallback_render_debug_value(__('Pre-migration settings backup', 'ait-multilingual-translate'), false !== get_option('aitmt_options_backup_pre_0_4_0', false) ? 'available' : 'missing', false !== get_option('aitmt_options_backup_pre_0_4_0', false));
            ?>
        </table></details>
        <details class="au-diagnostic"><summary><?php esc_html_e('Errors and logging', 'ait-multilingual-translate'); ?></summary>
        <table class="form-table aitmt-debug-table" role="presentation">
            <?php
            aitmt_fallback_render_debug_value(__('Last error', 'ait-multilingual-translate'), $last_error ? $last_error : 'none', !$last_error);
            aitmt_fallback_render_debug_value(__('Extended file logging', 'ait-multilingual-translate'), $debug_file_enabled ? 'enabled' : 'disabled', !$debug_file_enabled ? null : true);
            aitmt_fallback_render_debug_value(__('Debug log file', 'ait-multilingual-translate'), $debug_log_path . ' (' . $debug_log_size . ')', $debug_file_enabled ? file_exists(dirname($debug_log_path)) : null);
            ?>
        </table></details></div>

        <form id="aitmt-logs" class="aitmt-debug-settings" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('aitmt_debug_settings'); ?>
            <input type="hidden" name="action" value="aitmt_debug_settings">
            <label>
                <input type="checkbox" name="aitmt_debug_file_enabled" value="1" <?php checked($debug_file_enabled); ?>>
                <?php esc_html_e('Write extended debug log to a separate file', 'ait-multilingual-translate'); ?>
            </label>
            <?php submit_button(__('Save debug settings', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
            <p class="description"><?php esc_html_e('Use this only while testing. The file stores route/API events as JSON lines and is cleared by Clear debug log.', 'ait-multilingual-translate'); ?></p>
        </form>

        <?php if (!empty($route_debug)) : ?>
            <div class="aitmt-debug-result">
                <p><strong><?php esc_html_e('Last frontend route:', 'ait-multilingual-translate'); ?></strong> <?php echo esc_html(isset($route_debug['created_at']) ? $route_debug['created_at'] : ''); ?></p>
                <table class="form-table aitmt-debug-table" role="presentation">
                    <?php
                    aitmt_fallback_render_debug_value(__('Original request URI', 'ait-multilingual-translate'), isset($route_debug['original_request_uri']) ? $route_debug['original_request_uri'] : '', true);
                    aitmt_fallback_render_debug_value(__('Routed request URI', 'ait-multilingual-translate'), isset($route_debug['routed_request_uri']) ? $route_debug['routed_request_uri'] : '', true);
                    aitmt_fallback_render_debug_value(__('Path language', 'ait-multilingual-translate'), isset($route_debug['path_language']) ? $route_debug['path_language'] : '', true);
                    aitmt_fallback_render_debug_value(__('Requested language', 'ait-multilingual-translate'), isset($route_debug['requested_language']) ? $route_debug['requested_language'] : '', true);
                    aitmt_fallback_render_debug_value(__('Current language', 'ait-multilingual-translate'), isset($route_debug['current_language']) ? $route_debug['current_language'] : '', true);
                    aitmt_fallback_render_debug_value(__('Matched rule', 'ait-multilingual-translate'), isset($route_debug['matched_rule']) ? $route_debug['matched_rule'] : '', null);
                    aitmt_fallback_render_debug_value(__('Matched query', 'ait-multilingual-translate'), isset($route_debug['matched_query']) ? $route_debug['matched_query'] : '', null);
                    aitmt_fallback_render_debug_value(__('Query vars', 'ait-multilingual-translate'), !empty($route_debug['query_vars']) ? wp_json_encode($route_debug['query_vars']) : 'none', null);
                    aitmt_fallback_render_debug_value(__('Queried object ID', 'ait-multilingual-translate'), isset($route_debug['queried_object_id']) ? (string) $route_debug['queried_object_id'] : '0', null);
                    aitmt_fallback_render_debug_value('is_404', isset($route_debug['is_404']) ? $route_debug['is_404'] : 'no', empty($route_debug['is_404']) || 'no' === $route_debug['is_404']);
                    aitmt_fallback_render_debug_value('is_product', isset($route_debug['is_product']) ? $route_debug['is_product'] : 'no', null);
                    aitmt_fallback_render_debug_value('is_shop', isset($route_debug['is_shop']) ? $route_debug['is_shop'] : 'no', null);
                    aitmt_fallback_render_debug_value('is_product_category', isset($route_debug['is_product_category']) ? $route_debug['is_product_category'] : 'no', null);
                    ?>
                </table>
            </div>
        <?php endif; ?>

        <?php if (!empty($debug_result)) : ?>
            <div class="aitmt-debug-result <?php echo !empty($debug_result['ok']) ? 'is-good' : 'is-bad'; ?>">
                <p><strong><?php esc_html_e('Provider test history', 'ait-multilingual-translate'); ?></strong> <?php echo esc_html(isset($debug_result['created_at']) ? $debug_result['created_at'] : ''); ?></p>
                <p><?php echo esc_html(isset($debug_result['message']) ? $debug_result['message'] : ''); ?></p>
                <?php if (!empty($debug_result['http_status'])) : ?>
                    <p><?php esc_html_e('HTTP status:', 'ait-multilingual-translate'); ?> <code><?php echo esc_html((string) $debug_result['http_status']); ?></code></p>
                <?php endif; ?>
                <?php if (!empty($debug_result['source_language']) || !empty($debug_result['target_language'])) : ?>
                    <p><?php esc_html_e('Route:', 'ait-multilingual-translate'); ?> <code><?php echo esc_html((isset($debug_result['source_language']) ? $debug_result['source_language'] : '') . ' -> ' . (isset($debug_result['target_language']) ? $debug_result['target_language'] : '')); ?></code></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($debug_events)) : ?>
            <div class="aitmt-debug-result">
                <p><strong><?php esc_html_e('Debug log', 'ait-multilingual-translate'); ?></strong> <?php esc_html_e('Latest 20 events', 'ait-multilingual-translate'); ?></p>
                <table class="widefat striped aitmt-log-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Time', 'ait-multilingual-translate'); ?></th>
                            <th><?php esc_html_e('Type', 'ait-multilingual-translate'); ?></th>
                            <th><?php esc_html_e('Message', 'ait-multilingual-translate'); ?></th>
                            <th><?php esc_html_e('Context', 'ait-multilingual-translate'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($debug_events as $event) : ?>
                            <tr>
                                <td><?php echo esc_html(isset($event['created_at']) ? $event['created_at'] : ''); ?></td>
                                <td><code><?php echo esc_html(isset($event['type']) ? $event['type'] : ''); ?></code></td>
                                <td><?php echo esc_html(isset($event['message']) ? $event['message'] : ''); ?></td>
                                <td><code><?php echo esc_html(!empty($event['context']) ? wp_json_encode($event['context']) : ''); ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div id="aitmt-actions" class="aitmt-debug-actions">
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('aitmt_debug_test'); ?>
                <input type="hidden" name="action" value="aitmt_debug_test">
                <select name="target_language">
                    <?php foreach (array_diff(aitmt_fallback_enabled_languages(), array(aitmt_fallback_source_language())) as $language) : ?>
                        <option value="<?php echo esc_attr($language); ?>"><?php echo esc_html(strtoupper($language)); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php submit_button(__('Test provider translation', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
            </form>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('aitmt_debug_download'); ?>
                <input type="hidden" name="action" value="aitmt_debug_download">
                <?php submit_button(__('Download log file', 'ait-multilingual-translate'), 'secondary', 'submit', false, file_exists($debug_log_path) ? array() : array('disabled' => 'disabled')); ?>
            </form>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('aitmt_debug_clear'); ?>
                <input type="hidden" name="action" value="aitmt_debug_clear">
                <?php submit_button(__('Clear debug log', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
            </form>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('aitmt_clear_provider_cooldown'); ?>
                <input type="hidden" name="action" value="aitmt_clear_provider_cooldown">
                <?php submit_button(__('Clear provider cooldown', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
            </form>
        </div>
    </div>
    <?php
    aitmt_fallback_admin_page_end();
}

function aitmt_fallback_debug_test_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_debug_test');

    $result = aitmt_fallback_run_openai_debug_test();
    update_option('aitmt_debug_result', $result, false);

    if (!empty($result['ok'])) {
        update_option('aitmt_last_error', '', false);
    } elseif (!empty($result['message'])) {
        update_option('aitmt_last_error', current_time('mysql') . ' - ' . $result['message'], false);
    }

    wp_safe_redirect(admin_url('admin.php?page=ait-multilingual-translate-debugger'));
    exit;
}

function aitmt_fallback_debug_settings_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_debug_settings');

    $enabled = empty($_POST['aitmt_debug_file_enabled']) ? '0' : '1';
    update_option('aitmt_debug_file_enabled', $enabled, false);

    if ('1' === $enabled) {
        aitmt_fallback_ensure_debug_log_dir();
        aitmt_fallback_log_event('settings', 'Extended file logging enabled.', array(
            'path' => aitmt_fallback_debug_log_path(),
        ));
    } else {
        aitmt_fallback_log_event('settings', 'Extended file logging disabled.');
    }

    wp_safe_redirect(admin_url('admin.php?page=ait-multilingual-translate-debugger'));
    exit;
}

function aitmt_fallback_debug_clear_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_debug_clear');
    delete_option('aitmt_debug_result');
    delete_option('aitmt_last_error');
    delete_option('aitmt_last_route_debug');
    delete_option('aitmt_rejected_strings_log');
    delete_option('aitmt_debug_events');
    $log_path = aitmt_fallback_debug_log_path();
    if (file_exists($log_path)) {
        aitmt_fallback_write_local_file($log_path, '');
    }

    wp_safe_redirect(admin_url('admin.php?page=ait-multilingual-translate-debugger'));
    exit;
}

function aitmt_fallback_debug_download_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_debug_download');

    $log_path = aitmt_fallback_debug_log_path();
    if (!file_exists($log_path) || !is_readable($log_path)) {
        wp_die(esc_html__('Debug log file was not found.', 'ait-multilingual-translate'));
    }

    while (ob_get_level()) {
        ob_end_clean();
    }

    nocache_headers();
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: attachment; filename="ait-multilingual-translate-debug-' . gmdate('Ymd-His') . '.log"');
    $contents = aitmt_fallback_read_local_file($log_path);
    $download = aitmt_export_debug_lines($contents);
    header('Content-Length: ' . (string) strlen($download));
    echo $download; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain-text log download is sanitized/redacted above after nonce/capability checks.
    exit;
}

function aitmt_fallback_clear_provider_cooldown_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_clear_provider_cooldown');
    $provider = aitmt_fallback_active_provider();
    delete_transient(aitmt_fallback_provider_cooldown_key($provider));
    update_option('aitmt_debug_result', array(
        'ok' => true,
        'message' => sprintf('Provider cooldown cleared for %s.', aitmt_fallback_provider_label($provider)),
        'provider' => aitmt_fallback_provider_label($provider),
        'model' => aitmt_fallback_provider_model($provider),
        'created_at' => current_time('mysql'),
    ), false);

    wp_safe_redirect(admin_url('admin.php?page=ait-multilingual-translate-debugger'));
    exit;
}

function aitmt_fallback_process_queue_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_process_queue');
    $options = aitmt_fallback_options();
    $limit = isset($options['max_segments_per_request']) ? absint($options['max_segments_per_request']) : 40;
    $result = aitmt_fallback_process_queue($limit,'',absint(aitmt_fallback_worker_state()['front_run']??0));
    update_option('aitmt_queue_result', array_merge($result, array('created_at' => current_time('mysql'))), false);

    if (empty($result['ok']) && !empty($result['message'])) {
        update_option('aitmt_last_error', current_time('mysql') . ' - ' . $result['message'], false);
    }

    wp_safe_redirect(aitmt_fallback_admin_redirect_url_from_post('ait-multilingual-translate-scanner'));
    exit;
}

function aitmt_fallback_translate_all_queue_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }
    check_admin_referer('aitmt_translate_all_queue');
    $confirmed = !empty($_POST['aitmt_confirm_translate_all']) && '1' === sanitize_text_field(wp_unslash((string) $_POST['aitmt_confirm_translate_all']));
    $snapshot = isset($_POST['review_snapshot']) ? sanitize_text_field(wp_unslash($_POST['review_snapshot'])) : '';
    $front=absint($_POST['front_run']??0);
    $state = $confirmed ? AITMT_Review::approve($snapshot,$front) : new WP_Error('consent', __('Confirm the estimate before starting.', 'ait-multilingual-translate'));
    $message = is_wp_error($state) ? $state->get_error_message() : (string) $state['last_message'];
    if (is_wp_error($state)) {
        set_transient('aitmt_review_notice_' . get_current_user_id(), $message, 120);
    }
    update_option('aitmt_queue_result', array(
        'ok' => !is_wp_error($state) && 'running' === ($state['status'] ?? ''),
        'message' => $message,
        'processed' => 0,
        'background' => true,
        'created_at' => current_time('mysql'),
    ), false);
    wp_safe_redirect(is_wp_error($state) ? AITMT_Workspace::url('scanner',$front ? array('front_run'=>$front) : array(),'aitmt-confirm-budget') : AITMT_Workspace::url('scanner',array(),'aitmt-worker'));
    exit;
}

function aitmt_fallback_clear_queue_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_clear_queue');

    $result = aitmt_fallback_delete_queue_batch("status IN (%s, 'awaiting_review')", array('queued'));
    update_option('aitmt_queue_result', array(
        'ok' => true,
        'message' => sprintf('Cleared %d queued item(s) in this bounded batch. Repeat to continue.', absint($result['rows'] ?? 0)),
        'processed' => 0,
        'created_at' => current_time('mysql'),
    ), false);

    wp_safe_redirect(admin_url('admin.php?page=ait-multilingual-translate-scanner'));
    exit;
}

function aitmt_fallback_delete_queue_batch($where, $args, $limit = 1000)
{
    global $wpdb;

    $table = aitmt_fallback_translation_table_sql();
    if ('' === $table || !aitmt_fallback_translation_table_exists()) {
        return array('rows' => 0, 'characters' => 0);
    }

    $where = '(' . $where . ") AND translated_text = '' AND provider NOT IN ('manual','import')";
    $args = array_values((array) $args);
    $args[] = max(1, min(5000, absint($limit)));
    $select = $wpdb->prepare(
        "SELECT id, CHAR_LENGTH(source_text) AS characters FROM {$table} WHERE {$where} ORDER BY id ASC LIMIT %d",
        ...$args
    );
    $rows = $wpdb->get_results($select, ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Where clause is selected by internal callers and all values are prepared.
    $ids = array_map('absint', wp_list_pluck((array) $rows, 'id'));
    if (empty($ids)) {
        return array('rows' => 0, 'characters' => 0);
    }

    $placeholders = implode(',', array_fill(0, count($ids), '%d'));
    array_pop($args);
    $delete = $wpdb->prepare("DELETE FROM {$table} WHERE id IN ({$placeholders}) AND {$where}", array_merge($ids, $args));
    $deleted = (int) $wpdb->query($delete); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- IDs are prepared and table name is validated.

    return array(
        'rows' => $deleted,
        'characters' => array_sum(array_map('absint', wp_list_pluck((array) $rows, 'characters'))),
    );
}

function aitmt_fallback_clear_unknown_queue_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_clear_unknown_queue');

    $confirmed = !empty($_POST['aitmt_confirm_clear_unknown']) && '1' === sanitize_text_field(wp_unslash((string) $_POST['aitmt_confirm_clear_unknown']));
    if (!$confirmed) {
        update_option('aitmt_queue_result', array(
            'ok' => false,
            'message' => __('Unknown queue items were not cleared because the confirmation checkbox was not selected.', 'ait-multilingual-translate'),
            'processed' => 0,
            'created_at' => current_time('mysql'),
        ), false);
        wp_safe_redirect(aitmt_fallback_admin_redirect_url_from_post('ait-multilingual-translate-scanner'));
        exit;
    }

    $result = aitmt_fallback_delete_queue_batch(
        "status IN (%s, 'awaiting_review') AND (source_type = %s OR source_type = %s)",
        array('queued', '', 'unknown')
    );

    update_option('aitmt_queue_result', array(
        'ok' => true,
        'message' => sprintf('Cleared %d unknown queued item(s) in this bounded batch. Repeat to continue.', absint($result['rows'] ?? 0)),
        'processed' => 0,
        'created_at' => current_time('mysql'),
    ), false);

    wp_safe_redirect(aitmt_fallback_admin_redirect_url_from_post('ait-multilingual-translate-scanner'));
    exit;
}

function aitmt_fallback_clear_technical_queue_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_clear_technical_queue');

    $confirmed = !empty($_POST['aitmt_confirm_clear_technical']) && '1' === sanitize_text_field(wp_unslash((string) $_POST['aitmt_confirm_clear_technical']));
    if (!$confirmed) {
        update_option('aitmt_queue_result', array(
            'ok' => false,
            'message' => __('Technical queue items were not cleared because the confirmation checkbox was not selected.', 'ait-multilingual-translate'),
            'processed' => 0,
            'created_at' => current_time('mysql'),
        ), false);
        wp_safe_redirect(aitmt_fallback_admin_redirect_url_from_post('ait-multilingual-translate-scanner'));
        exit;
    }

    $result = aitmt_fallback_delete_queue_batch(
        str_replace('status = %s', "status IN (%s,'awaiting_review')", aitmt_fallback_technical_queue_where_sql()),
        aitmt_fallback_technical_queue_where_args('queued')
    );

    update_option('aitmt_queue_result', array(
        'ok' => true,
        'message' => sprintf(
            'Cleared %1$d technical/non-translatable queued item(s), about %2$d character(s), in this bounded batch. Repeat to continue.',
            absint($result['rows'] ?? 0),
            absint($result['characters'] ?? 0)
        ),
        'processed' => 0,
        'created_at' => current_time('mysql'),
    ), false);

    wp_safe_redirect(aitmt_fallback_admin_redirect_url_from_post('ait-multilingual-translate-scanner'));
    exit;
}

function aitmt_fallback_clear_page_load_queue_handler()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
    }

    check_admin_referer('aitmt_clear_page_load_queue');

    $confirmed = !empty($_POST['aitmt_confirm_clear_page_load']) && '1' === sanitize_text_field(wp_unslash((string) $_POST['aitmt_confirm_clear_page_load']));
    if (!$confirmed) {
        update_option('aitmt_queue_result', array(
            'ok' => false,
            'message' => __('Page-load queue items were not cleared because the confirmation checkbox was not selected.', 'ait-multilingual-translate'),
            'processed' => 0,
            'created_at' => current_time('mysql'),
        ), false);
        wp_safe_redirect(aitmt_fallback_admin_redirect_url_from_post('ait-multilingual-translate-scanner'));
        exit;
    }

    $result = aitmt_fallback_delete_queue_batch(
        'status = %s AND source_type = %s',
        array('queued', 'page_load')
    );

    update_option('aitmt_queue_result', array(
        'ok' => true,
        'message' => sprintf(
            'Cleared %1$d page-load queued item(s), about %2$d queued character(s), in this bounded batch. Repeat to continue.',
            absint($result['rows'] ?? 0),
            absint($result['characters'] ?? 0)
        ),
        'processed' => 0,
        'created_at' => current_time('mysql'),
    ), false);

    wp_safe_redirect(aitmt_fallback_admin_redirect_url_from_post('ait-multilingual-translate-scanner'));
    exit;
}

function aitmt_fallback_run_openai_debug_test()
{
    $started = microtime(true);
    $provider = aitmt_fallback_active_provider();
    $api_key = aitmt_fallback_provider_key($provider);
    $provider_label = aitmt_fallback_provider_label($provider);
    $model = aitmt_fallback_provider_model($provider);
    $source_language = aitmt_fallback_source_language();
    $enabled = aitmt_fallback_enabled_languages();
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The debug handler verifies aitmt_debug_test before calling this helper.
    $target_language = isset($_POST['target_language']) ? aitmt_fallback_normalize_language(sanitize_key(wp_unslash((string) $_POST['target_language']))) : '';

    if ($target_language === $source_language || !in_array($target_language, $enabled, true)) {
        $target_language = '';
    }

    foreach ($enabled as $language) {
        if ('' === $target_language && $language !== $source_language) {
            $target_language = $language;
            break;
        }
    }

    if ('mymemory' !== $provider && empty($api_key)) {
        return array(
            'ok' => false,
            'message' => $provider_label . ' API key is missing.',
            'provider' => $provider_label,
            'created_at' => current_time('mysql'),
        );
    }

    if (empty($target_language)) {
        return array(
            'ok' => false,
            'message' => 'No target language is selected.',
            'created_at' => current_time('mysql'),
        );
    }

    $sample = 'Sample website text for translation.';
    $hash = aitmt_fallback_translation_hash($sample);
    $translations = aitmt_fallback_translate_with_provider(array($hash => $sample), $source_language, $target_language);
    $duration = round(microtime(true) - $started, 3);

    if (is_wp_error($translations)) {
        $data = $translations->get_error_data();

        return array(
            'ok' => false,
            'message' => $translations->get_error_message(),
            'code' => $translations->get_error_code(),
            'http_status' => is_array($data) && isset($data['status']) ? (int) $data['status'] : '',
            'provider' => $provider_label,
            'model' => $model,
            'source_language' => $source_language,
            'target_language' => $target_language,
            'duration' => $duration,
            'created_at' => current_time('mysql'),
        );
    }

    return array(
        'ok' => true,
        'message' => $provider_label . ' test translation succeeded.',
        'provider' => $provider_label,
        'model' => $model,
        'source_language' => $source_language,
        'target_language' => $target_language,
        'sample_source' => $sample,
        'sample_translation' => isset($translations[$hash]) ? $translations[$hash] : '',
        'duration' => $duration,
        'created_at' => current_time('mysql'),
    );
}

function aitmt_fallback_translation_table_exists()
{
    global $wpdb;

    $table = aitmt_fallback_translation_table();
    $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));

    return $found === $table;
}

function aitmt_fallback_translation_count()
{
    global $wpdb;

    if (!aitmt_fallback_translation_table_exists()) {
        return 0;
    }

    $table = aitmt_fallback_translation_table_sql();
    if ('' === $table) {
        return 0;
    }

    return (int) $wpdb->get_var( // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name is validated by aitmt_fallback_translation_table_sql(); values are prepared below.
        $wpdb->prepare(
            'SELECT COUNT(*) FROM ' . $table . ' WHERE status IN (%s, %s)', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name is controlled by aitmt_fallback_translation_table_sql().
            'published',
            'manual'
        )
    );
}

function aitmt_fallback_mask_secret($secret)
{
    $secret = (string) $secret;
    if ('' === $secret) {
        return 'missing';
    }

    if (strlen($secret) <= 10) {
        return 'saved';
    }

    return substr($secret, 0, 6) . '...' . substr($secret, -4);
}

function aitmt_fallback_render_debug_value($label, $value, $good = null)
{
    $class = '';
    if (true === $good) {
        $class = ' is-good';
    } elseif (false === $good) {
        $class = ' is-bad';
    }

    echo '<tr class="' . esc_attr($class) . '"><th scope="row">' . esc_html($label) . '</th><td><code>' . esc_html((string) $value) . '</code></td></tr>';
}

function aitmt_fallback_settings_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $options = get_option('aitmt_options', array());
    if (!is_array($options)) {
        $options = array();
    }

    $defaults = aitmt_fallback_default_options();
    $options = wp_parse_args($options, $defaults);

    if (!is_array($options['enabled_languages'])) {
        $options['enabled_languages'] = array_filter(array_map('trim', explode(',', (string) $options['enabled_languages'])));
    }

    $languages = aitmt_fallback_languages();
    $source_language = (string) $options['source_language'];
    $default_frontend_language = (string) $options['default_frontend_language'];
    $admin_mode = 'advanced' === (string) $options['admin_mode'] ? 'advanced' : 'basic';
    $last_error = get_option('aitmt_last_error', '');
    $debug_result = get_option('aitmt_debug_result', array());
    $debug_result = is_array($debug_result) ? $debug_result : array();
    $queue_result = get_option('aitmt_queue_result', array());
    $queue_result = is_array($queue_result) ? $queue_result : array();
    $cron_result = get_option('aitmt_cron_queue_result', array());
    $cron_result = is_array($cron_result) ? $cron_result : array();
    $auto_scan_result = get_option('aitmt_last_auto_scan', array());
    $auto_scan_result = is_array($auto_scan_result) ? $auto_scan_result : array();
    $scan_result = get_option('aitmt_scan_result', array());
    $scan_result = is_array($scan_result) ? $scan_result : array();
    $recent_translations = aitmt_fallback_recent_translations(20);
    $active_provider = aitmt_fallback_active_provider();
    $api_key = aitmt_fallback_provider_key($active_provider);
    $api_key_source = aitmt_fallback_provider_key_source($active_provider);
    $cost_safety_issues = aitmt_fallback_cost_safety_issues($options);
    aitmt_fallback_admin_page_start(__('Settings', 'ait-multilingual-translate'));
    ?>
        <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WordPress settings API notice flag is read-only. ?>
        <?php if (!empty($_GET['settings-updated'])) : ?>
            <div class="notice notice-success inline">
                <p><?php esc_html_e('Settings saved.', 'ait-multilingual-translate'); ?></p>
            </div>
        <?php endif; ?>
        <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Safe defaults notice flag is read-only. ?>
        <?php if (!empty($_GET['aitmt_safe_defaults'])) : ?>
            <div class="notice notice-success inline">
                <p><?php esc_html_e('Safe API defaults were applied. Background processing, page-load translation, and auto scan on save are off; small batches and conservative character limits are enabled.', 'ait-multilingual-translate'); ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($cost_safety_issues)) : ?>
            <div data-aitmt-pane="budget" class="notice notice-warning inline aitmt-cost-warning">
                <p><strong><?php esc_html_e('API spending protection needs attention.', 'ait-multilingual-translate'); ?></strong></p>
                <p><?php esc_html_e('Before translating a large site, configure provider-side budgets/quotas and plugin-side character limits. Translation Memory and duplicate detection reduce usage, but external providers may still charge by characters or tokens.', 'ait-multilingual-translate'); ?></p>
                <ul>
                    <?php foreach ($cost_safety_issues as $issue) : ?>
                        <li><?php echo esc_html($issue); ?></li>
                    <?php endforeach; ?>
                </ul>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('aitmt_apply_safe_defaults'); ?>
                    <input type="hidden" name="action" value="aitmt_apply_safe_defaults">
                    <?php submit_button(__('Apply safe API defaults', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
                </form>
            </div>
        <?php endif; ?>

        <?php AITMT_Connect::history($last_error); ?>

        <nav class="nav-tab-wrapper aitmt-settings-tabs" aria-label="<?php esc_attr_e('Settings sections', 'ait-multilingual-translate'); ?>">
            <a class="nav-tab" data-aitmt-tab="languages" href="#aitmt-languages"><?php esc_html_e('Languages', 'ait-multilingual-translate'); ?></a>
            <a class="nav-tab" data-aitmt-tab="provider" href="#aitmt-provider"><?php esc_html_e('Translation Provider', 'ait-multilingual-translate'); ?></a>
            <a class="nav-tab" data-aitmt-tab="budget" href="#aitmt-budget"><?php esc_html_e('Budget & Automation', 'ait-multilingual-translate'); ?></a>
            <a class="nav-tab" data-aitmt-tab="switcher" href="#aitmt-switcher"><?php esc_html_e('Language Switcher', 'ait-multilingual-translate'); ?></a>
            <a class="nav-tab" data-aitmt-tab="advanced" href="#aitmt-general"><?php echo esc_html(__('General and advanced', 'ait-multilingual-translate')); ?></a>
        </nav>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('aitmt_save_settings'); ?>
            <input type="hidden" name="action" value="aitmt_save_settings">

            <input type="hidden" name="aitmt_section" value="languages">
            <div class="au-modes" id="aitmt-mode"><table class="form-table" role="presentation">                    <tr>
                        <th scope="row"><?php esc_html_e('Interface mode', 'ait-multilingual-translate'); ?></th>
                        <td>
                            <fieldset class="aitmt-segmented">
                                <label><input type="radio" name="aitmt_options[admin_mode]" value="basic" <?php checked($admin_mode, 'basic'); ?>> <span><?php esc_html_e('Basic', 'ait-multilingual-translate'); ?></span></label>
                                <label><input type="radio" name="aitmt_options[admin_mode]" value="advanced" <?php checked($admin_mode, 'advanced'); ?>> <span><?php esc_html_e('Advanced', 'ait-multilingual-translate'); ?></span></label>
                            </fieldset>
                            <div class="au-mode-hint">
                                <span aria-live="polite" data-mode-help></span>
                                <small data-view-info hidden><?php echo esc_html(AITMT_Start::t('View saved in this browser. Site settings stay unchanged.','Выбор вида сохраняется в этом браузере. Настройки сайта не меняются.','ხედი ინახება ამ ბრაუზერში. საიტის პარამეტრები უცვლელია.')); ?></small>
                                <small data-view-temp hidden><?php echo esc_html(AITMT_Start::t('View for this page only.','Вид выбран только для этой страницы.','ხედი მხოლოდ ამ გვერდზე იცვლება.')); ?></small>
                            </div>
                        </td>
                    </tr>
</table></div>
            <div class="aitmt-fallback-card" data-aitmt-pane="advanced" id="aitmt-general">
                <h2><?php esc_html_e('General', 'ait-multilingual-translate'); ?></h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="aitmt-interface-language"><?php esc_html_e('Plugin Interface Language', 'ait-multilingual-translate'); ?></label></th>
                        <td>
                            <select id="aitmt-interface-language" name="aitmt_options[interface_language]">
                                <?php foreach (AITMT_Interface_Language::choices() as $locale => $label) : ?>
                                    <option value="<?php echo esc_attr($locale); ?>" <?php selected($options['interface_language'], $locale); ?>><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description"><?php esc_html_e('This changes only the AIT Multilingual Translate interface. It does not change the WordPress site language, website source language, default frontend language, or translation targets.', 'ait-multilingual-translate'); ?></p>
                        </td>
                    </tr>
                    <tr class="aitmt-advanced-only">
                        <th scope="row"><?php esc_html_e('Build status', 'ait-multilingual-translate'); ?></th>
                        <td>
                            <p><strong><?php echo esc_html(aitmt_fallback_edition_label()); ?></strong> <?php esc_html_e('Public Beta preparation build.', 'ait-multilingual-translate'); ?></p>
                            <p class="description"><?php esc_html_e('Feature flag helpers are prepared for future package variants. All current beta features remain enabled.', 'ait-multilingual-translate'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="aitmt-fallback-card" data-aitmt-pane="languages" id="aitmt-languages">
                <h2><?php esc_html_e('Languages & Locales', 'ait-multilingual-translate'); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">
                        <label for="aitmt-source-language"><?php esc_html_e('Source language', 'ait-multilingual-translate'); ?></label>
                    </th>
                    <td>
                        <select id="aitmt-source-language" name="aitmt_options[source_language]">
                            <option value=""><?php esc_html_e('Auto: WordPress site language', 'ait-multilingual-translate'); ?></option>
                            <?php foreach ($languages as $code => $label) : ?>
                                <option value="<?php echo esc_attr($code); ?>" <?php selected($source_language, $code); ?>>
                                    <?php echo esc_html($label . ' (' . strtoupper($code) . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e('This is the language your original site content is written in. Auto uses the WordPress site language.', 'ait-multilingual-translate'); ?></p>
                    </td>
                </tr>
                <tr class="aitmt-advanced-only">
                    <th scope="row">
                        <label for="aitmt-default-frontend-language"><?php esc_html_e('Default frontend language', 'ait-multilingual-translate'); ?></label>
                    </th>
                    <td>
                        <select id="aitmt-default-frontend-language" name="aitmt_options[default_frontend_language]">
                            <option value=""><?php esc_html_e('Same as source language', 'ait-multilingual-translate'); ?></option>
                            <?php foreach ($languages as $code => $label) : ?>
                                <option value="<?php echo esc_attr($code); ?>" <?php selected($default_frontend_language, $code); ?>>
                                    <?php echo esc_html($label . ' (' . strtoupper($code) . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e('The root URL displays this language without a prefix when default-language hiding is enabled. The original content language remains unchanged.', 'ait-multilingual-translate'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="aitmt-enabled-languages"><?php esc_html_e('Target languages', 'ait-multilingual-translate'); ?></label>
                    </th>
                    <td>
                        <input type="search" class="aitmt-fallback-language-search" placeholder="<?php esc_attr_e('Search languages...', 'ait-multilingual-translate'); ?>">
                        <div class="aitmt-fallback-language-grid" id="aitmt-enabled-languages">
                            <?php foreach ($languages as $code => $label) : ?>
                                <label>
                                    <input type="checkbox" name="aitmt_options[enabled_languages][]" value="<?php echo esc_attr($code); ?>" <?php checked(in_array($code, $options['enabled_languages'], true)); ?>>
                                    <span><?php echo esc_html($label); ?></span>
                                    <code><?php echo esc_html(strtoupper($code)); ?></code>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="description"><?php esc_html_e('Select only the languages you want visitors to use. Every selected target language creates its own saved translation rows.', 'ait-multilingual-translate'); ?></p>
                    </td>
                </tr>
            </table>
            </div>

            <div class="aitmt-fallback-card" data-aitmt-pane="provider" id="aitmt-provider">
                <h2><?php esc_html_e('Translation Providers', 'ait-multilingual-translate'); ?></h2>
                <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('Provider', 'ait-multilingual-translate'); ?></th>
                    <td>
                        <select name="aitmt_options[provider]">
                            <?php foreach (AITMT_Provider_Registry::all() as $provider_id => $provider_adapter) : ?>
                                <option value="<?php echo esc_attr($provider_id); ?>" <?php selected($options['provider'], $provider_id); ?>><?php echo esc_html($provider_adapter->get_name()); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php echo esc_html(__('AIT reuses saved translations. Only missing strings go to the selected provider.', 'ait-multilingual-translate')); ?></p>
                        <details class="aitmt-advanced-only"><summary><?php esc_html_e('Compare providers and pricing', 'ait-multilingual-translate'); ?></summary><div class="aitmt-provider-cards" aria-label="<?php esc_attr_e('Provider capabilities', 'ait-multilingual-translate'); ?>">
                            <?php foreach (aitmt_fallback_provider_catalog() as $provider_id => $provider_data) : ?>
                                <?php $pricing = aitmt_fallback_provider_pricing_profile($provider_id); ?>
                                <div class="aitmt-provider-card is-<?php echo esc_attr($provider_data['status']); ?> <?php echo esc_attr($provider_id === $options['provider'] ? 'is-selected' : ''); ?>">
                                    <div class="aitmt-provider-card-head">
                                        <strong><?php echo esc_html($provider_data['label']); ?></strong>
                                        <span><?php echo 'active' === $provider_data['status'] ? esc_html__('Active', 'ait-multilingual-translate') : esc_html__('Planned', 'ait-multilingual-translate'); ?></span>
                                    </div>
                                    <?php if ('active' === $provider_data['status']) : ?>
                                        <span class="aitmt-provider-cost-badge is-<?php echo esc_attr($pricing['badge']); ?>">
                                            <?php echo esc_html($pricing['badge_text']); ?>
                                        </span>
                                        <?php if ('free' === $pricing['badge']) : ?>
                                            <p class="aitmt-provider-free-note"><?php esc_html_e('Free quota available', 'ait-multilingual-translate'); ?></p>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <div class="aitmt-provider-badges">
                                        <?php foreach ($provider_data['badges'] as $badge) : ?>
                                            <code><?php echo esc_html($badge); ?></code>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php if ('active' === $provider_data['status']) : ?>
                                        <?php aitmt_fallback_render_provider_safety_assistant($provider_id); ?>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        </details>

                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Provider settings', 'ait-multilingual-translate'); ?></th>
                    <td><?php aitmt_fallback_render_provider_fields($options); ?></td>
                </tr>
                <tr data-aitmt-tone class="aitmt-advanced-only">
                    <th colspan="2" scope="row">
                        <h3 class="aitmt-section-heading"><?php esc_html_e('Translation Style / Tone of Voice', 'ait-multilingual-translate'); ?></h3>
                        <p class="description"><?php esc_html_e('Set the global translation style for prompt-based AI providers. Per content type modes for pages, posts, WooCommerce products, SEO meta, buttons, and short strings are planned for a future version.', 'ait-multilingual-translate'); ?></p>
                    </th>
                </tr>
                <tr data-aitmt-tone class="aitmt-advanced-only">
                    <th scope="row">
                        <label for="aitmt-translation-mode"><?php esc_html_e('Global Translation Mode', 'ait-multilingual-translate'); ?></label>
                    </th>
                    <td>
                        <select id="aitmt-translation-mode" name="aitmt_options[translation_mode]">
                            <?php foreach (aitmt_fallback_translation_mode_options() as $mode_key => $mode_data) : ?>
                                <option value="<?php echo esc_attr($mode_key); ?>" <?php selected($options['translation_mode'], $mode_key); ?>><?php echo esc_html($mode_data['label']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e('Tone of Voice affects AI-based translations only. Use Neutral mode for accurate translation, SEO mode for search-oriented content, and eCommerce mode for product pages.', 'ait-multilingual-translate'); ?></p>
                        <p class="description"><?php esc_html_e('Tone of Voice is applied to prompt-based AI providers: OpenAI, Gemini, Grok/xAI, Claude, YandexGPT, Mistral, DeepSeek, Qwen, and Baidu Qianfan. Google Translate, DeepL, and Yandex Translate ignore this setting.', 'ait-multilingual-translate'); ?></p>
                    </td>
                </tr>
                <tr data-aitmt-tone class="aitmt-advanced-only">
                    <th scope="row">
                        <label for="aitmt-custom-translation-instruction"><?php esc_html_e('Custom translation instruction', 'ait-multilingual-translate'); ?></label>
                    </th>
                    <td>
                        <textarea id="aitmt-custom-translation-instruction" class="large-text" rows="3" maxlength="500" name="aitmt_options[custom_translation_instruction]" placeholder="<?php esc_attr_e('Example: Translate naturally for Georgian customers, keep product names unchanged, use friendly but professional tone.', 'ait-multilingual-translate'); ?>"><?php echo esc_textarea($options['custom_translation_instruction']); ?></textarea>
                        <p class="description"><?php esc_html_e('Used only when Translation Mode is Custom Prompt. Maximum 500 characters.', 'ait-multilingual-translate'); ?></p>
                    </td>
                </tr>
                </table>
            </div>
            <div class="aitmt-fallback-card" id="aitmt-budget" data-aitmt-pane="budget">
                <h2><?php esc_html_e('Budget & Automation', 'ait-multilingual-translate'); ?></h2>
                <p class="description"><?php echo esc_html(AITMT_Start::t('Saved defaults. A one-time profile applies only to its confirmed run.','Сохранённые лимиты по умолчанию. Разовый профиль действует только для подтверждённого запуска.','ერთჯერადი პროფილი მოქმედებს მხოლოდ დადასტურებულ გაშვებაზე.')); ?></p><table class="form-table" role="presentation">
<tr>
                    <th scope="row"><?php esc_html_e('Quota control', 'ait-multilingual-translate'); ?></th>
                    <td>
                        <?php if ('mymemory' === $active_provider) : ?>
                        <p><a href="<?php echo esc_url(AITMT_Workspace::url('',array(),'aitmt-pace')); ?>"><?php esc_html_e('MyMemory speed', 'ait-multilingual-translate'); ?> · <?php echo esc_html(AITMT_Pace::labels()[AITMT_Pace::profile()]); ?> →</a></p>
                        <?php endif; ?>
                        <?php if ('mymemory' === $active_provider) : ?>
                        <p class="au-hint"><?php echo esc_html(AITMT_Live::contact_status($options)); ?> <?php esc_html_e('Each MyMemory request translates one string into one language. Increasing speed does not raise daily limits. These settings also apply if you switch providers.', 'ait-multilingual-translate'); ?></p>
                        <?php endif; ?>
                        <div class="ax-grid">
<div><label for="aitmt-quota-rpd"><?php esc_html_e('Requests per day', 'ait-multilingual-translate'); ?></label><br>
                        <input id="aitmt-quota-rpd" type="number" min="0" step="1" max="1000000" name="aitmt_options[quota_requests_per_day]" value="<?php echo esc_attr((string) $options['quota_requests_per_day']); ?>">
                        <p class="description"><?php esc_html_e('Optional local daily request ceiling. 0 disables only this local check.', 'ait-multilingual-translate'); ?></p></div>
<div><label for="aitmt-quota-daily"><?php esc_html_e('Daily character limit', 'ait-multilingual-translate'); ?></label><br>
                        <input id="aitmt-quota-daily" type="number" min="0" step="1" name="aitmt_options[quota_daily_chars]" value="<?php echo esc_attr((string) $options['quota_daily_chars']); ?>">
                        <p class="description"><?php esc_html_e('Local safety limit for the active provider. 0 means no plugin-side daily stop.', 'ait-multilingual-translate'); ?></p></div>
<div><label for="aitmt-quota-monthly"><?php esc_html_e('Monthly character limit', 'ait-multilingual-translate'); ?></label><br>
                        <input id="aitmt-quota-monthly" type="number" min="0" step="1" name="aitmt_options[quota_monthly_chars]" value="<?php echo esc_attr((string) $options['quota_monthly_chars']); ?>">
                        <p class="description"><?php esc_html_e('Local safety limit for the active provider. Provider billing limits still need to be configured in OpenAI/Google/DeepL/xAI accounts.', 'ait-multilingual-translate'); ?></p></div>
</div></td>
                </tr>
</table>
                <details class="ax-fold"><summary><?php echo esc_html(AITMT_Start::t('Limit profiles and cost estimate','Профили лимитов и оценка расходов','ლიმიტები და ხარჯები')); ?></summary>
<table class="form-table" role="presentation">
<tr>
                    <th colspan="2" scope="row">
                        <h3 class="aitmt-section-heading"><?php esc_html_e('AI Cost Optimization', 'ait-multilingual-translate'); ?></h3>
                        <p class="description"><?php esc_html_e('Use cheap models by default, deduplicate strings before provider calls, reuse translation memory, and keep safety limits enabled while testing provider quota.', 'ait-multilingual-translate'); ?></p>
                        <div class="aitmt-safety-presets">
                            <p><strong><?php esc_html_e('Safety presets', 'ait-multilingual-translate'); ?></strong></p>
                            <p class="description"><?php esc_html_e('Profiles change local limits only. Configure automation separately. Provider charges may apply.', 'ait-multilingual-translate'); ?></p>
                            <p><?php esc_html_e('Trial limits: 5,000 characters per day, 50,000 per month, 5 requests per minute and 100 per day. Other form edits are not saved.', 'ait-multilingual-translate'); ?></p>
                            <button type="submit" class="button button-primary" name="aitmt_apply_preset" value="safe_free"><?php esc_html_e('Apply trial limits', 'ait-multilingual-translate'); ?></button>
                            <?php if ('google_translate' === aitmt_fallback_active_provider()) : ?>
                                <button type="submit" class="button" name="aitmt_apply_preset" value="google_free"><?php echo esc_html(AITMT_Start::t('Google · 100,000 characters per day and month','Google · 100 000 символов в сутки и месяц','Google · 100 000 სიმბოლო დღეში და თვეში')); ?></button>
                                <p class="description"><?php esc_html_e('Google credits can be shared across sites and projects. Local limits cannot guarantee zero charges.', 'ait-multilingual-translate'); ?></p>
                            <?php endif; ?>
                            <button type="submit" class="button" name="aitmt_apply_preset" value="recommended"><?php esc_html_e('Apply Recommended', 'ait-multilingual-translate'); ?></button>
                            <button type="submit" class="button" name="aitmt_apply_preset" value="fast_bulk" onclick="return confirm('<?php echo esc_js(__('Fast Bulk can consume substantial paid API quota. Continue only after setting provider billing limits.', 'ait-multilingual-translate')); ?>');"><?php esc_html_e('Apply Fast Bulk Translation', 'ait-multilingual-translate'); ?></button>
                        </div>
                        <?php aitmt_fallback_render_cost_estimator_panel($options); ?>
                    </th>
                </tr>
</table>
                </details>
                <details class="ax-fold aitmt-advanced-only"><summary><?php echo esc_html(AITMT_Start::t('Speed, retries and batch size','Скорость, повторы и размер пакета','სიჩქარე და გამეორებები')); ?></summary>
<div class="ax-grid">
<div><label for="aitmt-quota-rpm"><?php esc_html_e('Requests per minute', 'ait-multilingual-translate'); ?></label><br>
                        <input id="aitmt-quota-rpm" type="number" min="0" step="1" name="aitmt_options[quota_requests_per_minute]" value="<?php echo esc_attr((string) $options['quota_requests_per_minute']); ?>">
                        <p class="description"><?php esc_html_e('Local request-rate ceiling checked before contacting the provider. Recommended: 5 for free/test plans.', 'ait-multilingual-translate'); ?></p></div>
<div data-aitmt-tokens><label for="aitmt-quota-tpm"><?php esc_html_e('Estimated tokens per minute', 'ait-multilingual-translate'); ?></label><br>
                        <input id="aitmt-quota-tpm" type="number" min="0" step="1000" name="aitmt_options[quota_tokens_per_minute]" value="<?php echo esc_attr((string) $options['quota_tokens_per_minute']); ?>">
                        <p class="description"><?php esc_html_e('Conservative local estimate based on source characters. Provider token accounting remains authoritative.', 'ait-multilingual-translate'); ?></p></div>
<div><label for="aitmt-max-chars-per-request"><?php esc_html_e('Max characters per request', 'ait-multilingual-translate'); ?></label><br>
                        <input id="aitmt-max-chars-per-request" type="number" min="0" step="500" name="aitmt_options[max_chars_per_request]" value="<?php echo esc_attr((string) $options['max_chars_per_request']); ?>">
                        <p class="description"><?php esc_html_e('0 means no plugin-side per-request character stop. Set a limit to avoid accidentally sending very large batches.', 'ait-multilingual-translate'); ?></p></div>
<div><label for="aitmt-estimated-cost-limit"><?php esc_html_e('Estimated cost limit per request', 'ait-multilingual-translate'); ?></label><br>
                        <input id="aitmt-estimated-cost-limit" type="number" min="0" step="0.0001" name="aitmt_options[estimated_cost_limit]" value="<?php echo esc_attr((string) $options['estimated_cost_limit']); ?>">
                        <p class="description"><?php esc_html_e('0 means no estimated-cost stop. Estimates are approximate and provider billing remains authoritative.', 'ait-multilingual-translate'); ?></p></div>
<div><label for="aitmt-queue-lock-ttl"><?php esc_html_e('Queue lock TTL', 'ait-multilingual-translate'); ?></label><br>
                        <input id="aitmt-queue-lock-ttl" type="number" min="60" max="86400" step="60" name="aitmt_options[queue_lock_ttl]" value="<?php echo esc_attr((string) $options['queue_lock_ttl']); ?>">
                        <p class="description"><?php esc_html_e('Prevents cron, Translate All and manual queue processing from running at the same time. Expired locks are released automatically.', 'ait-multilingual-translate'); ?></p></div>
<div><label for="aitmt-processing-ttl"><?php esc_html_e('Processing TTL', 'ait-multilingual-translate'); ?></label><br>
                        <input id="aitmt-processing-ttl" type="number" min="120" max="86400" step="60" name="aitmt_options[processing_ttl]" value="<?php echo esc_attr((string) $options['processing_ttl']); ?>">
                        <p class="description"><?php esc_html_e('If a processing row is abandoned for longer than this, it can be returned to the queue or marked failed depending on retry count.', 'ait-multilingual-translate'); ?></p></div>
<div><label for="aitmt-retry-limit"><?php esc_html_e('Retry limit', 'ait-multilingual-translate'); ?></label><br>
                        <input id="aitmt-retry-limit" type="number" min="1" max="10" step="1" name="aitmt_options[retry_limit]" value="<?php echo esc_attr((string) $options['retry_limit']); ?>">
                        <p class="description"><?php esc_html_e('Failed rows stop retrying after this many attempts and are marked as failed.', 'ait-multilingual-translate'); ?></p></div>
</div><table class="form-table" role="presentation">
<tr class="aitmt-advanced-only">
                    <th scope="row">
                        <label for="aitmt-max-segments"><?php esc_html_e('Batch size', 'ait-multilingual-translate'); ?></label>
                    </th>
                    <td>
                        <input id="aitmt-max-segments" type="number" min="1" max="100" name="aitmt_options[max_segments_per_request]" value="<?php echo esc_attr($options['max_segments_per_request']); ?>">
                        <p class="description"><?php esc_html_e('How many strings are sent in one API request. Use 3-5 for free/test keys, 10-25 for normal paid keys, higher only when quota is confirmed.', 'ait-multilingual-translate'); ?></p>
                    </td>
                </tr>
</table>
                </details>
                <details class="ax-fold aitmt-advanced-only"><summary><?php echo esc_html(AITMT_Start::t('Automation and publishing','Автоматизация и публикация','ავტომატიზაცია')); ?></summary>
<table class="form-table" role="presentation">
<tr class="aitmt-advanced-only">
                    <th scope="row"><?php esc_html_e('Translation behavior', 'ait-multilingual-translate'); ?></th>
                    <td>
                        <label><input type="checkbox" name="aitmt_options[auto_translate]" value="1" <?php checked($options['auto_translate'], '1'); ?>> <?php esc_html_e('Enable frontend translation output', 'ait-multilingual-translate'); ?></label><br>
                        <label><input type="checkbox" name="aitmt_options[queue_missing]" value="1" <?php checked($options['queue_missing'], '1'); ?>> <?php esc_html_e('Collect missing strings into the translation queue', 'ait-multilingual-translate'); ?></label><br>
                        <label><input type="checkbox" name="aitmt_options[scan_on_save]" value="1" <?php checked($options['scan_on_save'], '1'); ?>> <?php esc_html_e('Automatically scan saved/updated content for new strings', 'ait-multilingual-translate'); ?></label><br>
                        <label><input type="checkbox" name="aitmt_options[cron_enabled]" value="1" <?php checked($options['cron_enabled'], '1'); ?>> <?php esc_html_e('Automatically process the translation queue in the background', 'ait-multilingual-translate'); ?></label><br>
                        <label><input type="checkbox" name="aitmt_options[translate_on_page_load]" value="1" <?php checked($options['translate_on_page_load'], '1'); ?>> <?php esc_html_e('Translate missing strings during page load (slower, use only for testing)', 'ait-multilingual-translate'); ?></label><br>
                        <label><input type="checkbox" name="aitmt_options[draft_mode]" value="1" <?php checked($options['draft_mode'], '1'); ?>> <?php esc_html_e('Save new AI translations as drafts', 'ait-multilingual-translate'); ?></label><br>
                        <label><input type="checkbox" name="aitmt_options[translate_attributes]" value="1" <?php checked($options['translate_attributes'], '1'); ?>> <?php esc_html_e('Translate alt, title, placeholder, aria-label, and SEO meta attributes', 'ait-multilingual-translate'); ?></label>
                        <p class="description"><?php esc_html_e('Recommended production mode: frontend output on, queue missing strings on, scan on save off during imports, page-load translation off. Turn background processing on only when your API quota/billing is ready.', 'ait-multilingual-translate'); ?></p>
                        <?php if ('1' === $options['draft_mode'] && '1' === $options['translate_on_page_load']) : ?>
                            <p class="notice notice-warning inline aitmt-inline-warning"><?php esc_html_e('Warning: draft mode plus page-load translation can create many draft rows while visitors browse. Use queue processing instead for production sites.', 'ait-multilingual-translate'); ?></p>
                        <?php endif; ?>
                    </td>
                </tr>
</table>
                </details>
                <details class="ax-fold aitmt-advanced-only"><summary><?php echo esc_html(AITMT_Start::t('Cache and exclusions','Кеш и исключения','ქეში და გამონაკლისები')); ?></summary>
<table class="form-table" role="presentation">
<tr class="aitmt-advanced-only">
                    <th scope="row"><?php esc_html_e('Runtime translation cache', 'ait-multilingual-translate'); ?></th>
                    <td>
                        <label><input type="checkbox" name="aitmt_options[runtime_page_translation]" value="1" <?php checked($options['runtime_page_translation'], '1'); ?>> <?php esc_html_e('Allow direct provider translation during a public page request', 'ait-multilingual-translate'); ?></label><br>
                        <label><input type="checkbox" name="aitmt_options[runtime_db_storage]" value="1" <?php checked($options['runtime_db_storage'], '1'); ?>> <?php esc_html_e('Allow page-load strings and translations to be stored in the database', 'ait-multilingual-translate'); ?></label><br>
                        <label><input type="checkbox" name="aitmt_options[runtime_auto_cleanup]" value="1" <?php checked($options['runtime_auto_cleanup'], '1'); ?>> <?php esc_html_e('Automatically remove a small daily batch of expired page-load cache rows', 'ait-multilingual-translate'); ?></label>
                        <br><label><input type="checkbox" name="aitmt_options[runtime_translate_woocommerce_private]" value="1" <?php checked($options['runtime_translate_woocommerce_private'], '1'); ?>> <?php esc_html_e('Render existing saved translations on cart, checkout, and account pages', 'ait-multilingual-translate'); ?></label>
                        <p class="description"><?php esc_html_e('This option never collects, stores, or sends private WooCommerce page text to a provider. It only permits rendering translations that already exist.', 'ait-multilingual-translate'); ?></p>
                        <p class="description"><?php esc_html_e('All three options are disabled by default. Normal scanner, queue, translation matrix, menu, widget, and saved translation output continue to work without runtime database storage.', 'ait-multilingual-translate'); ?></p>

                        <label for="aitmt-runtime-cache-ttl"><?php esc_html_e('Runtime cache TTL (days)', 'ait-multilingual-translate'); ?></label><br>
                        <input id="aitmt-runtime-cache-ttl" type="number" min="1" max="3650" name="aitmt_options[runtime_cache_ttl_days]" value="<?php echo esc_attr((string) $options['runtime_cache_ttl_days']); ?>"><br>
                        <label for="aitmt-runtime-max-rows"><?php esc_html_e('Maximum page-load rows per target language', 'ait-multilingual-translate'); ?></label><br>
                        <input id="aitmt-runtime-max-rows" type="number" min="100" max="100000" step="100" name="aitmt_options[runtime_max_rows_per_language]" value="<?php echo esc_attr((string) $options['runtime_max_rows_per_language']); ?>"><br>
                        <label for="aitmt-runtime-min-length"><?php esc_html_e('Minimum runtime text length', 'ait-multilingual-translate'); ?></label><br>
                        <input id="aitmt-runtime-min-length" type="number" min="3" max="100" name="aitmt_options[runtime_min_text_length]" value="<?php echo esc_attr((string) $options['runtime_min_text_length']); ?>"><br>
                        <label for="aitmt-runtime-max-length"><?php esc_html_e('Maximum runtime text length', 'ait-multilingual-translate'); ?></label><br>
                        <input id="aitmt-runtime-max-length" type="number" min="50" max="5000" step="50" name="aitmt_options[runtime_max_text_length]" value="<?php echo esc_attr((string) $options['runtime_max_text_length']); ?>">

                        <div id="aitmt-exclusions">
                        <p><label for="aitmt-runtime-excluded-paths"><?php esc_html_e('Excluded URL paths (one per line)', 'ait-multilingual-translate'); ?></label></p>
                        <textarea id="aitmt-runtime-excluded-paths" class="large-text code" rows="5" name="aitmt_options[runtime_excluded_paths]"><?php echo esc_textarea($options['runtime_excluded_paths']); ?></textarea>
                        <p><label for="aitmt-runtime-excluded-selectors"><?php esc_html_e('Excluded selectors (class, ID, tag, or [attribute])', 'ait-multilingual-translate'); ?></label></p>
                        <textarea id="aitmt-runtime-excluded-selectors" class="large-text code" rows="4" name="aitmt_options[runtime_excluded_selectors]"><?php echo esc_textarea($options['runtime_excluded_selectors']); ?></textarea>
                        <p><label for="aitmt-runtime-excluded-source-types"><?php esc_html_e('Excluded source types (comma or line separated)', 'ait-multilingual-translate'); ?></label></p>
                        <textarea id="aitmt-runtime-excluded-source-types" class="large-text code" rows="3" name="aitmt_options[runtime_excluded_source_types]"><?php echo esc_textarea($options['runtime_excluded_source_types']); ?></textarea>
                        </div>
                        <p class="description"><?php esc_html_e('Runtime requests use per-string locks, a page-content signature, translation memory, and a separate usage table. Cart, checkout, account, AJAX, REST, previews, filters, hidden nodes, scripts, styles, and technical values are excluded.', 'ait-multilingual-translate'); ?></p>
                        <p><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=ait-multilingual-translate-database')); ?>"><?php esc_html_e('Review or clear runtime cache safely', 'ait-multilingual-translate'); ?></a></p>
                    </td>
                </tr>
</table>
                </details>
                <details class="ax-fold aitmt-advanced-only"><summary><?php echo esc_html(AITMT_Start::t('Translation quality and models','Качество перевода и модели','ხარისხი და მოდელები')); ?></summary>
<table class="form-table" role="presentation">
<tr>
                    <th scope="row">
                        <label for="aitmt-quality-mode"><?php echo esc_html(AITMT_Start::t('Translation quality mode','Качество перевода','თარგმნის ხარისხი')); ?></label>
                    </th>
                    <td>
                        <select id="aitmt-quality-mode" name="aitmt_options[quality_mode]">
                            <?php foreach (aitmt_fallback_quality_mode_options() as $quality_key => $quality_label) : ?>
                                <option value="<?php echo esc_attr($quality_key); ?>" <?php selected($options['quality_mode'], $quality_key); ?>><?php echo esc_html($quality_label); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e('Cheap is recommended for Public Beta testing. Balanced and Premium are guidance modes for choosing provider models; custom model fields still remain under your control.', 'ait-multilingual-translate'); ?></p>
                    </td>
                </tr>
<tr class="aitmt-advanced-only" id="aitmt-cache">
                    <th scope="row"><?php esc_html_e('Recommended default models', 'ait-multilingual-translate'); ?></th>
                    <td>
                        <div class="aitmt-model-recommendations">
                            <code><?php esc_html_e('OpenAI Cheap: gpt-4o-mini', 'ait-multilingual-translate'); ?></code>
                            <code><?php esc_html_e('OpenAI Premium: gpt-4o', 'ait-multilingual-translate'); ?></code>
                            <code><?php esc_html_e('Gemini Cheap: Flash model', 'ait-multilingual-translate'); ?></code>
                            <code><?php esc_html_e('Gemini Premium: Pro model', 'ait-multilingual-translate'); ?></code>
                            <code><?php esc_html_e('Grok Cheap: lightweight/mini model where available', 'ait-multilingual-translate'); ?></code>
                            <code><?php esc_html_e('Claude Cheap: Haiku model where available', 'ait-multilingual-translate'); ?></code>
                            <code><?php esc_html_e('Mistral Cheap: small/fast model', 'ait-multilingual-translate'); ?></code>
                            <code><?php esc_html_e('DeepSeek Cheap: chat/standard model', 'ait-multilingual-translate'); ?></code>
                        </div>
                        <p class="description"><?php esc_html_e('The active Public Beta providers keep using the model field you set above. Planned provider model names are shown as release-planning guidance only.', 'ait-multilingual-translate'); ?></p>
                    </td>
                </tr>
<tr class="aitmt-advanced-only">
                    <th scope="row">
                        <label for="aitmt-translation-temperature"><?php esc_html_e('Temperature', 'ait-multilingual-translate'); ?></label>
                    </th>
                    <td>
                        <input id="aitmt-translation-temperature" type="number" min="0" max="1" step="0.1" name="aitmt_options[translation_temperature]" value="<?php echo esc_attr((string) $options['translation_temperature']); ?>">
                        <p class="description"><?php esc_html_e('Default 0.1 keeps translations stable and predictable for AI providers.', 'ait-multilingual-translate'); ?></p>
                    </td>
                </tr>
</table>
                </details>
            </div>

            <div class="aitmt-fallback-card aitmt-advanced-only" data-aitmt-pane="advanced" id="aitmt-urls">
                <h2><?php esc_html_e('URLs and SEO', 'ait-multilingual-translate'); ?></h2>
                <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('URL mode', 'ait-multilingual-translate'); ?></th>
                    <td>
                        <label>
                            <input type="radio" name="aitmt_options[url_mode]" value="directory" <?php checked($options['url_mode'], 'directory'); ?>>
                            <?php esc_html_e('Directory URLs: /ka/about/', 'ait-multilingual-translate'); ?>
                        </label>
                        <br>
                        <label>
                            <input type="radio" name="aitmt_options[url_mode]" value="query" <?php checked($options['url_mode'], 'query'); ?>>
                            <?php esc_html_e('Query URLs: /about/?lang=ka', 'ait-multilingual-translate'); ?>
                        </label>
                        <p class="description"><?php esc_html_e('Directory URLs are better for SEO, but require WordPress permalinks and rewrite rules. Query URLs are simpler and useful while testing.', 'ait-multilingual-translate'); ?></p>
                        <br><br>
                        <label><input type="checkbox" name="aitmt_options[hide_default_language]" value="1" <?php checked($options['hide_default_language'], '1'); ?>> <?php esc_html_e('Keep the source language without a language prefix', 'ait-multilingual-translate'); ?></label>
                        <p class="description"><?php esc_html_e('When enabled, the original language stays on normal URLs while only translated languages use a language code.', 'ait-multilingual-translate'); ?></p>
                    </td>
                </tr>
            </table>
            </div>

            <div class="aitmt-fallback-card" data-aitmt-pane="switcher" id="aitmt-switcher">
                <h2><?php esc_html_e('Language Switcher', 'ait-multilingual-translate'); ?></h2>
                <div class="aitmt-fallback-shortcodes">
                    <p><?php esc_html_e('Shortcode:', 'ait-multilingual-translate'); ?></p>
                    <code>[aitmt_language_switcher]</code>
                </div>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php esc_html_e('Style', 'ait-multilingual-translate'); ?></th>
                        <td>
                            <select name="aitmt_options[selector_style]">
                                <option value="dropdown" <?php selected($options['selector_style'], 'dropdown'); ?>><?php esc_html_e('Dropdown', 'ait-multilingual-translate'); ?></option>
                                <option value="list" <?php selected($options['selector_style'], 'list'); ?>><?php esc_html_e('List', 'ait-multilingual-translate'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('Dropdown is compact for headers. List is useful in footers, sidebars, and menu-like layouts.', 'ait-multilingual-translate'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Display parts', 'ait-multilingual-translate'); ?></th>
                        <td>
                            <label><input type="checkbox" name="aitmt_options[selector_show_flags]" value="1" <?php checked($options['selector_show_flags'], '1'); ?>> <?php esc_html_e('Flags', 'ait-multilingual-translate'); ?></label><br>
                            <label><input type="checkbox" name="aitmt_options[selector_show_names]" value="1" <?php checked($options['selector_show_names'], '1'); ?>> <?php esc_html_e('Language names', 'ait-multilingual-translate'); ?></label><br>
                            <label><input type="checkbox" name="aitmt_options[selector_show_codes]" value="1" <?php checked($options['selector_show_codes'], '1'); ?>> <?php esc_html_e('Language codes', 'ait-multilingual-translate'); ?></label>
                            <p class="description"><?php esc_html_e('Choose what visitors see inside the selector, for example Georgian, KA, or both.', 'ait-multilingual-translate'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Automatic placement', 'ait-multilingual-translate'); ?></th>
                        <td>
                            <label><input type="checkbox" name="aitmt_options[selector_header]" value="1" <?php checked($options['selector_header'], '1'); ?>> <?php esc_html_e('Try to show in header', 'ait-multilingual-translate'); ?></label><br>
                            <label><input type="checkbox" name="aitmt_options[selector_footer]" value="1" <?php checked($options['selector_footer'], '1'); ?>> <?php esc_html_e('Show in footer', 'ait-multilingual-translate'); ?></label>
                            <p class="description"><?php esc_html_e('Automatic placement is optional. You can also place the selector with a shortcode, widget, or theme/menu area.', 'ait-multilingual-translate'); ?></p>
                        </td>
                    </tr>
                    <tr class="aitmt-advanced-only">
                        <th scope="row">
                            <label for="aitmt-selector-custom-css"><?php esc_html_e('Selector custom CSS', 'ait-multilingual-translate'); ?></label>
                        </th>
                        <td>
                            <textarea id="aitmt-selector-custom-css" class="large-text code" rows="8" name="aitmt_options[selector_custom_css]" placeholder=".aitmt-fallback-switcher-dropdown { border-radius: 4px; }"><?php echo esc_textarea($options['selector_custom_css']); ?></textarea>
                            <p class="description"><?php esc_html_e('Optional CSS loaded on the frontend only for styling the language selector.', 'ait-multilingual-translate'); ?></p>
                            <p class="description">
                                <?php esc_html_e('Useful classes:', 'ait-multilingual-translate'); ?>
                                <code>.aitmt-fallback-switcher-wrap</code>
                                <code>.aitmt-fallback-switcher-dropdown</code>
                                <code>.aitmt-fallback-switcher-list</code>
                                <code>.aitmt-fallback-switcher-link</code>
                                <code>.is-current</code>
                            </p>
                        </td>
                    </tr>
                    <tr class="aitmt-advanced-only">
                        <th scope="row"><?php esc_html_e('Frontend editor', 'ait-multilingual-translate'); ?></th>
                        <td>
                            <label><input type="checkbox" name="aitmt_options[frontend_editor]" value="1" <?php checked($options['frontend_editor'], '1'); ?>> <?php esc_html_e('Allow administrators to edit translations from the frontend', 'ait-multilingual-translate'); ?></label>
                            <p class="description"><?php esc_html_e('When enabled, logged-in administrators see the AI Translate button in the admin bar on translated pages and can save manual corrections.', 'ait-multilingual-translate'); ?></p>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="aitmt-fallback-card aitmt-advanced-only" data-aitmt-pane="advanced" id="aitmt-support">
                <h2><?php esc_html_e('Support', 'ait-multilingual-translate'); ?></h2>
                <div class="aitmt-support-grid">
                    <div>
                        <?php aitmt_fallback_support_development_block(); ?>
                        <p class="aitmt-support-buttons">
                            <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=ait-multilingual-translate-feedback')); ?>"><?php esc_html_e('Send Feedback', 'ait-multilingual-translate'); ?></a>
                            <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=ait-multilingual-translate-report-bug')); ?>"><?php esc_html_e('Report Bug', 'ait-multilingual-translate'); ?></a>
                        </p>
                    </div>
                    <table class="form-table aitmt-advanced-only" role="presentation">
                        <tr>
                            <th scope="row"><label for="aitmt-donation-coffee-url"><?php esc_html_e('Buy Me a Coffee URL', 'ait-multilingual-translate'); ?></label></th>
                            <td><input id="aitmt-donation-coffee-url" class="regular-text" type="url" name="aitmt_options[donation_coffee_url]" value="<?php echo esc_attr($options['donation_coffee_url']); ?>"></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="aitmt-donation-paypal-url"><?php esc_html_e('PayPal donation URL', 'ait-multilingual-translate'); ?></label></th>
                            <td><input id="aitmt-donation-paypal-url" class="regular-text" type="url" name="aitmt_options[donation_paypal_url]" value="<?php echo esc_attr($options['donation_paypal_url']); ?>"></td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="au-save"><span data-dirty data-preset-warning="<?php esc_attr_e('Applying this preset discards other unsaved edits. Continue?', 'ait-multilingual-translate'); ?>" hidden><?php esc_html_e('Unsaved changes', 'ait-multilingual-translate'); ?></span><?php submit_button(__('Save settings', 'ait-multilingual-translate'), 'primary', 'submit', false); ?></div>
        </form>

        <div class="aitmt-fallback-card aitmt-advanced-only" data-aitmt-pane="advanced" id="aitmt-scan">
            <h2><?php esc_html_e('String Scanner', 'ait-multilingual-translate'); ?></h2>
            <p><?php esc_html_e('Scan posts, pages, products, menus, widgets, taxonomy terms, SEO meta, and public custom fields. New strings are added to the queue once and are translated from there.', 'ait-multilingual-translate'); ?></p>

            <?php if (!empty($scan_result)) : ?>
                <div class="aitmt-debug-result <?php echo !empty($scan_result['ok']) ? 'is-good' : 'is-bad'; ?>">
                    <p><strong><?php esc_html_e('Last scan:', 'ait-multilingual-translate'); ?></strong> <?php echo esc_html(isset($scan_result['created_at']) ? $scan_result['created_at'] : ''); ?></p>
                    <p><?php echo esc_html(isset($scan_result['message']) ? $scan_result['message'] : ''); ?></p>
                    <?php if (!empty($scan_result['targets'])) : ?>
                        <p><?php esc_html_e('Targets:', 'ait-multilingual-translate'); ?> <code><?php echo esc_html($scan_result['targets']); ?></code></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="aitmt-mini-stats">
                <div class="aitmt-mini-stat">
                    <span><?php esc_html_e('Queued strings', 'ait-multilingual-translate'); ?></span>
                    <strong><?php echo esc_html((string) aitmt_fallback_queued_count()); ?></strong>
                </div>
                <div class="aitmt-mini-stat">
                    <span><?php esc_html_e('Saved translations', 'ait-multilingual-translate'); ?></span>
                    <strong><?php echo esc_html((string) aitmt_fallback_translation_count()); ?></strong>
                </div>
            </div>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('aitmt_scan_site'); ?>
                <input type="hidden" name="action" value="aitmt_scan_site">
                <?php submit_button(__('Scan site strings', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
            </form>
        </div>

        <div class="aitmt-fallback-card aitmt-advanced-only" data-aitmt-pane="advanced" id="aitmt-queue">
            <h2><?php esc_html_e('Translation Queue', 'ait-multilingual-translate'); ?></h2>
            <p><?php esc_html_e('Frontend pages now use saved translations only. New strings are collected here and translated in batches, so visitors do not wait for the AI provider.', 'ait-multilingual-translate'); ?></p>
            <table class="form-table aitmt-debug-table aitmt-advanced-only" role="presentation">
                <?php
                aitmt_fallback_render_debug_value('Queued strings', (string) aitmt_fallback_queued_count(), true);
            $queue_lock = aitmt_fallback_queue_lock_status();
            aitmt_fallback_render_debug_value('Queue lock', !empty($queue_lock['active']) ? sprintf('active (%s, %d seconds)', $queue_lock['owner'], $queue_lock['remaining']) : 'inactive', empty($queue_lock['active']));
            aitmt_fallback_render_debug_value('Queue lock TTL', (string) aitmt_fallback_queue_lock_ttl(), true);
            aitmt_fallback_render_debug_value('Processing TTL', (string) aitmt_fallback_processing_ttl(), true);
            aitmt_fallback_render_debug_value('Retry limit', (string) aitmt_fallback_retry_limit(), true);
            $request_log_summary = aitmt_fallback_provider_request_log_summary();
            aitmt_fallback_render_debug_value('Logged provider chars today', (string) absint($request_log_summary['today'] ?? 0), true);
            aitmt_fallback_render_debug_value('Logged provider chars this month', (string) absint($request_log_summary['month'] ?? 0), true);
                aitmt_fallback_render_debug_value('Saved translations', (string) aitmt_fallback_translation_count(), true);
                aitmt_fallback_render_debug_value(__('Strings per request for this provider', 'ait-multilingual-translate'), (string) aitmt_fallback_provider_batch_limit('', $options['max_segments_per_request']), true);
                aitmt_fallback_render_debug_value('Auto scan on save', '1' === $options['scan_on_save'] ? 'enabled' : 'disabled', '1' === $options['scan_on_save']);
                aitmt_fallback_render_debug_value(__('Queue status', 'ait-multilingual-translate'), AITMT_Live::label(aitmt_fallback_worker_state()), null);
                aitmt_fallback_render_debug_value(__('Recurring queue schedule', 'ait-multilingual-translate'), '1' === $options['cron_enabled'] ? 'enabled' : 'disabled', null);
                ?>
            </table>

            <?php if (!empty($auto_scan_result)) : ?>
                <div class="aitmt-debug-result is-good">
                    <p><strong><?php esc_html_e('Last automatic scan:', 'ait-multilingual-translate'); ?></strong> <?php echo esc_html(isset($auto_scan_result['created_at']) ? $auto_scan_result['created_at'] : ''); ?></p>
                    <p><?php echo esc_html(sprintf('Post #%d: found %d string(s), queued %d new item(s).', isset($auto_scan_result['post_id']) ? (int) $auto_scan_result['post_id'] : 0, isset($auto_scan_result['strings']) ? (int) $auto_scan_result['strings'] : 0, isset($auto_scan_result['queued']) ? (int) $auto_scan_result['queued'] : 0)); ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($queue_result)) : ?>
                <div class="aitmt-debug-result <?php echo !empty($queue_result['ok']) ? 'is-good' : 'is-bad'; ?>">
                    <p><strong><?php esc_html_e('History · Last manual queue action:', 'ait-multilingual-translate'); ?></strong> <?php echo esc_html(isset($queue_result['created_at']) ? $queue_result['created_at'] : ''); ?></p>
                    <p><?php echo esc_html(isset($queue_result['message']) ? $queue_result['message'] : ''); ?></p>
                    <?php if (!empty($queue_result['routes'])) : ?>
                        <p><?php esc_html_e('Routes:', 'ait-multilingual-translate'); ?> <code><?php echo esc_html($queue_result['routes']); ?></code></p>
                    <?php elseif (!empty($queue_result['source_language']) || !empty($queue_result['target_language'])) : ?>
                        <p><?php esc_html_e('Route:', 'ait-multilingual-translate'); ?> <code><?php echo esc_html((isset($queue_result['source_language']) ? $queue_result['source_language'] : '') . ' -> ' . (isset($queue_result['target_language']) ? $queue_result['target_language'] : '')); ?></code></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($cron_result)) : ?>
                <div class="aitmt-debug-result <?php echo !empty($cron_result['ok']) ? 'is-good' : 'is-bad'; ?>">
                    <p><strong><?php esc_html_e('History · Last background run:', 'ait-multilingual-translate'); ?></strong> <?php echo esc_html(isset($cron_result['created_at']) ? $cron_result['created_at'] : ''); ?></p>
                    <p><?php echo esc_html(isset($cron_result['message']) ? $cron_result['message'] : ''); ?></p>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;margin-right:8px">
                <?php wp_nonce_field('aitmt_process_queue'); ?>
                <input type="hidden" name="action" value="aitmt_process_queue">
                <?php submit_button(__('Process translation queue', 'ait-multilingual-translate'), 'primary', 'submit', false); ?>
            </form>
            <form class="aitmt-advanced-only" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block">
                <?php wp_nonce_field('aitmt_clear_queue'); ?>
                <input type="hidden" name="action" value="aitmt_clear_queue">
                <?php submit_button(__('Clear queued strings', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
            </form>
        </div>

        <div class="aitmt-fallback-card aitmt-advanced-only" data-aitmt-pane="advanced" id="aitmt-debug">
            <?php AITMT_Update_Check::render(); ?>
        <h2><?php esc_html_e('Debugger', 'ait-multilingual-translate'); ?></h2>
            <table class="form-table aitmt-debug-table" role="presentation">
                <?php
                aitmt_fallback_render_debug_value('Plugin mode', 'queued engine', true);
                aitmt_fallback_render_debug_value('Plugin folder', aitmt_fallback_plugin_folder(), aitmt_fallback_is_update_safe_folder());
                aitmt_fallback_render_debug_value('Upload update safe', aitmt_fallback_is_update_safe_folder() ? 'yes' : 'no - install once into ait-multilingual-translate folder', aitmt_fallback_is_update_safe_folder());
                aitmt_fallback_render_debug_value('Legacy includes folder', AITMT_PLUGIN_DIR . 'includes', file_exists(AITMT_PLUGIN_DIR . 'includes/class-aitmt-activator.php') ? true : null);
                aitmt_fallback_render_debug_value('PHP version', PHP_VERSION, version_compare(PHP_VERSION, '7.0', '>='));
                aitmt_fallback_render_debug_value('DOMDocument', class_exists('DOMDocument') ? 'available' : 'missing', class_exists('DOMDocument'));
                aitmt_fallback_render_debug_value('WP HTTP API', function_exists('wp_remote_post') ? 'available' : 'missing', function_exists('wp_remote_post'));
                aitmt_fallback_render_debug_value('Source language', aitmt_fallback_source_language(), !empty(aitmt_fallback_source_language()));
                aitmt_fallback_render_debug_value('Enabled languages', implode(', ', aitmt_fallback_enabled_languages()), count(aitmt_fallback_enabled_languages()) > 1);
                aitmt_fallback_render_debug_value('Current language', aitmt_fallback_current_language(), true);
                aitmt_fallback_render_debug_value('Provider', aitmt_fallback_provider_label($active_provider), true);
                aitmt_fallback_render_debug_value('Provider key', 'mymemory' === $active_provider ? __('No API key required', 'ait-multilingual-translate') : aitmt_fallback_mask_secret($api_key) . ' (' . $api_key_source . ')', 'mymemory' === $active_provider || !empty($api_key));
                aitmt_fallback_render_debug_value('Provider model', aitmt_fallback_provider_model($active_provider), true);
                aitmt_fallback_render_debug_value('Translation Mode', aitmt_fallback_translation_mode_label(), true);
                aitmt_fallback_render_debug_value('Quality mode', aitmt_fallback_quality_mode_label(), true);
                aitmt_fallback_render_debug_value('Parser pipeline version', AITMT_PIPELINE_VERSION, true);
                aitmt_fallback_render_debug_value('Prompt version', AITMT_PROMPT_VERSION, true);
                aitmt_fallback_render_debug_value('Protected content version', AITMT_Protected_Content::VERSION, true);
                aitmt_fallback_render_debug_value('Cache configuration signature', aitmt_fallback_cache_configuration_signature(), true);
                aitmt_fallback_render_debug_value('Provider cooldown', aitmt_fallback_provider_cooldown_remaining($active_provider) ? aitmt_fallback_provider_cooldown_remaining($active_provider) . ' seconds' : 'none', !aitmt_fallback_provider_cooldown_remaining($active_provider));
                aitmt_fallback_render_debug_value('Provider daily characters', (string) aitmt_fallback_provider_chars_used($active_provider, gmdate('Ymd')), true);
                aitmt_fallback_render_debug_value('Provider monthly characters', (string) aitmt_fallback_provider_chars_used($active_provider, gmdate('Ym')), true);
                $provider_stats = aitmt_fallback_provider_stats_for($active_provider);
                AITMT_Live::debug_requests($active_provider);
                aitmt_fallback_render_debug_value(__('Total API requests recorded', 'ait-multilingual-translate'), (string) absint($provider_stats['requests'] ?? 0), true);
                aitmt_fallback_render_debug_value('Estimated input tokens', (string) absint($provider_stats['input_tokens'] ?? 0), true);
                aitmt_fallback_render_debug_value('Estimated output tokens', (string) absint($provider_stats['output_tokens'] ?? 0), true);
                aitmt_fallback_render_debug_value('Estimated cost', number_format((float) ($provider_stats['estimated_cost'] ?? 0), 6), true);
                aitmt_fallback_render_debug_value('Translation memory cache hits', (string) absint($provider_stats['cache_hits'] ?? 0), true);
                aitmt_fallback_render_debug_value('Duplicate strings skipped', (string) absint($provider_stats['duplicate_skipped'] ?? 0), true);
                aitmt_fallback_render_debug_value('Translation table', aitmt_fallback_translation_table_exists() ? aitmt_fallback_translation_table() : 'missing', aitmt_fallback_translation_table_exists());
                aitmt_fallback_render_debug_value('Queued strings', (string) aitmt_fallback_queued_count(), true);
            $queue_lock = aitmt_fallback_queue_lock_status();
            aitmt_fallback_render_debug_value('Queue lock', !empty($queue_lock['active']) ? sprintf('active (%s, %d seconds)', $queue_lock['owner'], $queue_lock['remaining']) : 'inactive', empty($queue_lock['active']));
            aitmt_fallback_render_debug_value('Queue lock TTL', (string) aitmt_fallback_queue_lock_ttl(), true);
            aitmt_fallback_render_debug_value('Processing TTL', (string) aitmt_fallback_processing_ttl(), true);
            aitmt_fallback_render_debug_value('Retry limit', (string) aitmt_fallback_retry_limit(), true);
            $request_log_summary = aitmt_fallback_provider_request_log_summary();
            aitmt_fallback_render_debug_value('Logged provider chars today', (string) absint($request_log_summary['today'] ?? 0), true);
                aitmt_fallback_render_debug_value('Logged provider chars this month', (string) absint($request_log_summary['month'] ?? 0), true);
                aitmt_fallback_render_debug_value('Saved translations', (string) aitmt_fallback_translation_count(), true);
                $runtime_diagnostics = AITMT_Runtime_Maintenance::diagnostics_today();
                aitmt_fallback_render_debug_value('Protected fragments today', (string) absint($runtime_diagnostics['protected_elements'] ?? 0), true);
                aitmt_fallback_render_debug_value('Protection restore failures today', (string) absint($runtime_diagnostics['protected_restore_failed'] ?? 0), empty($runtime_diagnostics['protected_restore_failed']));
                aitmt_fallback_render_debug_value('Runtime cache misses today', (string) absint($runtime_diagnostics['translation_cache_misses'] ?? 0), true);
                aitmt_fallback_render_debug_value('Migration version', (string) get_option('aitmt_runtime_safety_migration_version', 0), !get_option('aitmt_migration_error', ''));
                aitmt_fallback_render_debug_value('Pre-migration settings backup', false !== get_option('aitmt_options_backup_pre_0_4_0', false) ? 'available' : 'missing', false !== get_option('aitmt_options_backup_pre_0_4_0', false));
                aitmt_fallback_render_debug_value('Last error', $last_error ? $last_error : 'none', !$last_error);
                ?>
            </table>

            <?php if (!empty($debug_result)) : ?>
                <div class="aitmt-debug-result <?php echo !empty($debug_result['ok']) ? 'is-good' : 'is-bad'; ?>">
                    <p><strong><?php esc_html_e('Provider test history', 'ait-multilingual-translate'); ?></strong> <?php echo esc_html(isset($debug_result['created_at']) ? $debug_result['created_at'] : ''); ?></p>
                    <p><?php echo esc_html(isset($debug_result['message']) ? $debug_result['message'] : ''); ?></p>
                    <?php if (!empty($debug_result['provider']) || !empty($debug_result['model'])) : ?>
                        <p><?php esc_html_e('Provider:', 'ait-multilingual-translate'); ?> <code><?php echo esc_html((isset($debug_result['provider']) ? $debug_result['provider'] : '') . ' / ' . (isset($debug_result['model']) ? $debug_result['model'] : '')); ?></code></p>
                    <?php endif; ?>
                    <?php if (!empty($debug_result['http_status'])) : ?>
                        <p><?php esc_html_e('HTTP status:', 'ait-multilingual-translate'); ?> <code><?php echo esc_html((string) $debug_result['http_status']); ?></code></p>
                    <?php endif; ?>
                    <?php if (!empty($debug_result['sample_source']) || !empty($debug_result['sample_translation'])) : ?>
                        <p><?php esc_html_e('Sample:', 'ait-multilingual-translate'); ?> <code><?php echo esc_html(isset($debug_result['sample_source']) ? $debug_result['sample_source'] : ''); ?></code> &rarr; <code><?php echo esc_html(isset($debug_result['sample_translation']) ? $debug_result['sample_translation'] : ''); ?></code></p>
                    <?php endif; ?>
                    <?php if (!empty($debug_result['source_language']) || !empty($debug_result['target_language'])) : ?>
                        <p><?php esc_html_e('Route:', 'ait-multilingual-translate'); ?> <code><?php echo esc_html((isset($debug_result['source_language']) ? $debug_result['source_language'] : '') . ' -> ' . (isset($debug_result['target_language']) ? $debug_result['target_language'] : '')); ?></code></p>
                    <?php endif; ?>
                    <?php if (!empty($debug_result['duration'])) : ?>
                        <p><?php esc_html_e('Duration:', 'ait-multilingual-translate'); ?> <code><?php echo esc_html((string) $debug_result['duration']); ?>s</code></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="aitmt-debug-actions">
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('aitmt_debug_test'); ?>
                    <input type="hidden" name="action" value="aitmt_debug_test">
                    <?php submit_button(__('Test provider translation', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('aitmt_debug_download'); ?>
                    <input type="hidden" name="action" value="aitmt_debug_download">
                    <?php submit_button(__('Download log file', 'ait-multilingual-translate'), 'secondary', 'submit', false, file_exists(aitmt_fallback_debug_log_path()) ? array() : array('disabled' => 'disabled')); ?>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('aitmt_debug_clear'); ?>
                    <input type="hidden" name="action" value="aitmt_debug_clear">
                    <?php submit_button(__('Clear debug log', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('aitmt_clear_provider_cooldown'); ?>
                    <input type="hidden" name="action" value="aitmt_clear_provider_cooldown">
                    <?php submit_button(__('Clear provider cooldown', 'ait-multilingual-translate'), 'secondary', 'submit', false); ?>
                </form>
            </div>
        </div>

    <?php
    aitmt_fallback_admin_page_end();
}
