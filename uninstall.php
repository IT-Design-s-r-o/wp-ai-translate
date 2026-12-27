<?php
/** Preserve all data unless the site owner has explicitly requested removal. */
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}
if (!defined('AITMT_REMOVE_DATA_ON_UNINSTALL') || !AITMT_REMOVE_DATA_ON_UNINSTALL) {
    return;
}

global $wpdb;
wp_clear_scheduled_hook('aitmt_stats_weekly');
delete_option('aitmt_stats_consent');
delete_option('aitmt_stats_result');
foreach (array('aitmt_fallback_process_queue_event','aitmt_fallback_worker_event','aitmt_runtime_cache_cleanup_event') as $aitmt_hook) {
    wp_clear_scheduled_hook($aitmt_hook);
}

// Restrict removal to the current site's plugin options and explicitly owned families.
$aitmt_keys = array(
    'options','options_backup_pre_0_4_0','rewrite_needs_flush','rewrite_version','fallback_schema_version','fallback_table_ready',
    'cron_queue_result','debug_events','debug_file_enabled','debug_result','invalid_runtime_selectors','last_auto_scan',
    'last_error','last_public_survey','last_route_debug','matrix_save_result','migration_error','onboarding_completed',
    'onboarding_pending','provider_request_log','provider_stats','provider_usage','queue_lock','queue_result',
    'quota_repair_043','rejected_strings_log','runtime_diagnostics','runtime_release_version','runtime_safety_migration_version',
    'runtime_usage_schema_version','scan_result','scanner_maintenance_notice','scanner_sources_notice','worker_state',
    'coverage_report','front_discovery','worker_lease','quality_terms_020','google_http_handoffs','update_observation','mm_speed',
);
foreach ($aitmt_keys as $aitmt_suffix) {
    delete_option('aitmt_' . $aitmt_suffix);
}
foreach (array('aitmt_', '_transient_aitmt_', '_transient_timeout_aitmt_') as $aitmt_prefix) {
    $aitmt_cursor = 0;
    do {
        $aitmt_batch = $wpdb->get_results($wpdb->prepare(
            "SELECT option_id, option_name FROM {$wpdb->options} WHERE option_id > %d AND option_name LIKE %s ORDER BY option_id LIMIT 250",
            $aitmt_cursor, $wpdb->esc_like($aitmt_prefix) . '%'
        ));
        foreach ((array) $aitmt_batch as $aitmt_row) {
            $aitmt_cursor = (int) $aitmt_row->option_id;
            if (preg_match('/^aitmt_(sys_(ref_)?[0-9a-f]+|(?:connection|dispatch_v1|runtime_lock|runtime_count|page_ticket)_[a-z0-9_-]+)$/D', $aitmt_row->option_name)
                || preg_match('/^_transient_(timeout_)?aitmt_(local_quota_wake|(?:provider_cooldown|runtime_seen|review_notice|preview_cursor|stats_receipt|deep_046|audit|suggest|launch|maintenance_result)_[a-z0-9_-]+)$/D', $aitmt_row->option_name)) {
                delete_option($aitmt_row->option_name);
            }
        }
    } while (is_array($aitmt_batch) && count($aitmt_batch) === 250);
}
if (!is_multisite()) {
    delete_metadata('user', 0, 'aitmt_review_hidden', '', true);
    delete_metadata('user', 0, 'aitmt_maintenance_dry_run', '', true);
    $aitmt_meta = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT meta_key FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $wpdb->esc_like('aitmt_provider_pricing_notice_') . '%'));
    foreach ((array) $aitmt_meta as $aitmt_key) {
        delete_metadata('user', 0, $aitmt_key, '', true);
    }
}
foreach (array('aitmt_runtime_usage','aitmt_translations') as $aitmt_suffix) {
    $aitmt_table_name = $wpdb->prefix . $aitmt_suffix;
    if (preg_match('/^[A-Za-z0-9_]+$/D', $aitmt_table_name)) {
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Fixed suffix and validated site prefix.
        $wpdb->query("DROP TABLE IF EXISTS `{$aitmt_table_name}`");
    }
}
$aitmt_temp = realpath(sys_get_temp_dir());
if ($aitmt_temp) {
    $aitmt_dir = trailingslashit($aitmt_temp) . 'aitmt-' . hash_hmac('sha256', home_url('/'), wp_salt('auth'));
    if (is_dir($aitmt_dir) && !is_link($aitmt_dir)) {
        foreach ((array) scandir($aitmt_dir) as $aitmt_name) {
            if (preg_match('/^(debug|legacy-[a-f0-9-]{36})\.log$/D', $aitmt_name) && !is_link($aitmt_dir . '/' . $aitmt_name)) {
                wp_delete_file($aitmt_dir . '/' . $aitmt_name);
            }
        }
    }
}
