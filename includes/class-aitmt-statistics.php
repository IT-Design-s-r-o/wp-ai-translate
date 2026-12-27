<?php
/** Optional pilot. The update observer, support mail and usage sharing are independent. */
defined('ABSPATH') || exit;

final class AITMT_Statistics
{
    const URL = 'https://stats.wp-ai.itdesign.biz/collect.php';
    const HOOK = 'aitmt_stats_weekly';
    const OPTION = 'aitmt_stats_consent';
    const NOTICE = 'aitmt_stats_result';
    const REVISION = 1;

    public static function boot()
    {
        add_action('admin_post_aitmt_stats', array(__CLASS__, 'submit'));
        add_action(self::HOOK, array(__CLASS__, 'tick'));
    }

    private static function configured()
    {
        return defined('AITMT_STATS_PILOT_KEY') && is_string(AITMT_STATS_PILOT_KEY)
            && preg_match('/^[a-f0-9]{64}$/D', AITMT_STATS_PILOT_KEY);
    }

    private static function binding()
    {
        // This value stays in WordPress. Copies on a new host need fresh consent.
        return wp_hash(home_url('/') . '|' . get_current_blog_id() . '|' . self::URL, 'auth');
    }

    private static function state()
    {
        $s = get_option(self::OPTION, array());
        return is_array($s) && ($s['binding'] ?? '') === self::binding()
            && preg_match('/^[a-f0-9]{64}$/D', (string) ($s['id'] ?? '')) ? $s : array();
    }

    private static function enabled($s)
    {
        return self::configured() && !empty($s['active']) && self::REVISION === ($s['revision'] ?? 0);
    }

    public static function stop()
    {
        $s = self::state();
        if ($s) {
            $s['active'] = false;
            update_option(self::OPTION, $s, false);
        } else {
            delete_option(self::OPTION);
        }
        wp_clear_scheduled_hook(self::HOOK);
    }

    private static function version($v)
    {
        return preg_match('/^([0-9]{1,3}\.[0-9]{1,3})/', (string) $v, $m) ? $m[1] : 'unknown';
    }

    public static function payload($report = false)
    {
        $provider = aitmt_fallback_active_provider();
        $count = aitmt_fallback_translation_count();
        $data = array(
            'schema' => self::REVISION,
            'kind' => $report ? 'report' : 'usage',
            'plugin' => AITMT_VERSION,
            'wp' => self::version(get_bloginfo('version')),
            'php' => self::version(PHP_VERSION),
            'woo' => defined('WC_VERSION'),
            'elementor' => defined('ELEMENTOR_VERSION'),
            'provider' => in_array($provider, AITMT_Provider_Registry::ids(), true) ? $provider : 'other',
            'languages' => min(999, count(aitmt_fallback_enabled_languages())),
            'translations' => !$count ? '0' : ($count < 100 ? '1-99' : ($count < 1000 ? '100-999' : ($count < 10000 ? '1000-9999' : '10000+'))),
        );
        if ($report) {
            $update = (array) get_option('aitmt_update_observation', array());
            $worker = aitmt_fallback_worker_state();
            $status = $worker['status'] ?? '';
            $data['worker'] = in_array($status, array('idle','paused','stopped','running','failed','completed','blocked'), true) ? $status : 'other';
            $data['background'] = '1' === aitmt_fallback_options()['cron_enabled'];
            $data['cron_disabled'] = defined('DISABLE_WP_CRON') && DISABLE_WP_CRON;
            $data['update_http'] = min(599, absint($update['http'] ?? 0));
            foreach (array('active','matched') as $flag) {
                $data['update_' . $flag] = isset($update[$flag]) ? (bool) $update[$flag] : null;
            }
            $data['errors'] = 0;
            foreach (array_slice((array) get_option('aitmt_debug_events', array()), 0, 80) as $event) {
                if ('error' === ($event['type'] ?? '')) {
                    ++$data['errors'];
                }
            }
        }
        return $data;
    }

    private static function send($data)
    {
        if (!self::configured()) {
            return false;
        }
        $response = wp_safe_remote_post(self::URL, array(
            'timeout' => 8, 'redirection' => 0, 'sslverify' => true, 'limit_response_size' => 1024,
            'user-agent' => 'AIT-Stats/1', 'cookies' => array(),
            'headers' => array('Content-Type' => 'application/json', 'X-AIT-Pilot' => AITMT_STATS_PILOT_KEY),
            'body' => wp_json_encode($data),
        ));
        if (is_wp_error($response) || 200 !== wp_remote_retrieve_response_code($response)) {
            return false;
        }
        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (true !== ($body['ok'] ?? false) || $data['kind'] !== ($body['kind'] ?? '')) {
            return false;
        }
        if ('report' === $data['kind']) {
            return is_string($body['receipt'] ?? null) && preg_match('/^[A-F0-9]{16}$/D', $body['receipt']) ? $body['receipt'] : false;
        }
        return true;
    }

    public static function tick()
    {
        $s = self::state();
        if (!self::enabled($s)) {
            self::stop();
            return;
        }
        $data = self::payload();
        if (self::state() !== $s) {
            return;
        }
        $ok = self::send($data + array('installation' => $s['id']));
        if (self::state() === $s) {
            update_option(self::NOTICE, array('ok' => $ok, 'at' => time(), 'binding' => self::binding()), false);
        }
    }

    public static function act($op, $consent, $proof)
    {
        if ('stop' === $op) {
            self::stop();
            return 'off';
        }
        if (!self::configured()) {
            return 'failed';
        }
        $s = self::state();
        if ('delete' === $op && $s && empty($s['active'])) {
            if (self::send(array('schema' => self::REVISION, 'kind' => 'delete', 'installation' => $s['id']))) {
                delete_option(self::OPTION);
                delete_option(self::NOTICE);
                return 'deleted';
            }
            return 'failed';
        }
        if (!$consent || !in_array($op, array('start', 'report'), true)) {
            return 'failed';
        }
        $preview = self::payload('report' === $op);
        if (!hash_equals(wp_hash(wp_json_encode($preview), 'nonce'), $proof)) {
            return 'changed';
        }
        if ('report' === $op) {
            $receipt = self::send($preview);
            if (!$receipt) {
                return 'failed';
            }
            set_transient('aitmt_stats_receipt_' . get_current_user_id(), $receipt, 10 * MINUTE_IN_SECONDS);
            return 'report';
        }
        if (self::enabled($s) && wp_next_scheduled(self::HOOK)) {
            return 'on';
        }
        self::stop();
        $s = array('id' => $s['id'] ?? bin2hex(random_bytes(32)), 'binding' => self::binding(),
            'revision' => self::REVISION, 'active' => true, 'since' => time());
        update_option(self::OPTION, $s, false);
        if ($s !== self::state() || !wp_schedule_event(time() + WEEK_IN_SECONDS, 'weekly', self::HOOK)) {
            self::stop();
            return 'failed';
        }
        self::tick();
        return 'on';
    }

    public static function submit()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Permission denied.', 'ait-multilingual-translate'));
        }
        check_admin_referer('aitmt_stats');
        $op = isset($_POST['operation']) && is_string($_POST['operation']) ? sanitize_key(wp_unslash($_POST['operation'])) : '';
        $proof = isset($_POST['proof']) && is_string($_POST['proof']) ? sanitize_text_field(wp_unslash($_POST['proof'])) : '';
        $result = self::act($op, '1' === ($_POST['consent'] ?? ''), $proof);
        wp_safe_redirect(add_query_arg('aitmt_stats', $result, admin_url('admin.php?page=ait-multilingual-translate-debugger')) . '#aitmt-stats');
        exit;
    }


    private static function form($op, $title, $consent = '')
    {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin:12px 0">';
        wp_nonce_field('aitmt_stats', '_wpnonce', false);
        echo '<input type="hidden" name="action" value="aitmt_stats"><input type="hidden" name="operation" value="' . esc_attr($op) . '">';
        if ($consent) {
            $data = self::payload('report' === $op);
            echo '<input type="hidden" name="proof" value="' . esc_attr(wp_hash(wp_json_encode($data), 'nonce')) . '">';
            echo '<details><summary>' . esc_html__('Preview fields', 'ait-multilingual-translate') . '</summary><pre>' . esc_html(wp_json_encode($data, JSON_PRETTY_PRINT)) . '</pre></details>';
            echo '<p><label><input required type="checkbox" name="consent" value="1"> ' . esc_html($consent) . '</label></p>';
        }
        submit_button($title, 'secondary', 'submit', false);
        echo '</form>';
    }

    public static function render()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $s = self::state();
        $active = self::enabled($s);
        $next = wp_next_scheduled(self::HOOK);
        echo '<div class="aitmt-wide-card" id="aitmt-stats"><h2>' . esc_html__('Optional statistics and diagnostics', 'ait-multilingual-translate') . '</h2>';
        if (!self::configured()) {
            echo '<p>' . esc_html__('Pilot disabled. No statistics or diagnostic snapshots are sent. The separate Report Bug form remains available.', 'ait-multilingual-translate') . '</p>';
            if (!empty($s['active'])) {
                self::form('stop', __('Stop sharing', 'ait-multilingual-translate'));
            }
            echo '</div>';
            return;
        }
        $messages = array(
            'off' => __('Sharing stopped. You can now delete the last usage record.', 'ait-multilingual-translate'),
            'deleted' => __('Usage record deleted.', 'ait-multilingual-translate'),
            'changed' => __('The preview changed. Review the new values and confirm again.', 'ait-multilingual-translate'),
            'failed' => __('Action not confirmed. Check consent, pilot configuration and connectivity.', 'ait-multilingual-translate'),
        );
        $result = isset($_GET['aitmt_stats']) && is_string($_GET['aitmt_stats']) ? sanitize_key(wp_unslash($_GET['aitmt_stats'])) : '';
        if (isset($messages[$result])) {
            echo '<p role="status"><strong>' . esc_html($messages[$result]) . '</strong></p>';
        }
        if ('report' === $result) {
            $receipt = get_transient('aitmt_stats_receipt_' . get_current_user_id());
            if ($receipt) {
                echo '<p role="status"><strong>' . esc_html__('Sent. Copy this reference into Report Bug within 14 days.', 'ait-multilingual-translate') . '</strong> <code>' . esc_html($receipt) . '</code></p>';
            }
        }
        echo '<p>' . esc_html__('Recipient: IT Design at stats.wp-ai.itdesign.biz. No site address, source text, translations, provider keys or raw logs are included. The host sees the connection IP. Both choices are optional.', 'ait-multilingual-translate') . '</p>';
        echo '<h3>' . esc_html__('Weekly statistics', 'ait-multilingual-translate') . '</h3>';
        echo '<p>' . esc_html__('The latest snapshot and a random installation identifier help count participating sites and plan compatibility. A record expires after 30 days without updates.', 'ait-multilingual-translate') . '</p>';
        if ($active && $next) {
            echo '<p>' . esc_html__('Sharing enabled. Next scheduled attempt', 'ait-multilingual-translate') . ' · ' . esc_html(wp_date('Y-m-d H:i T', $next)) . '</p>';
        } else {
            echo '<p>' . esc_html__('Weekly sharing is off.', 'ait-multilingual-translate') . '</p>';
        }
        $last = get_option(self::NOTICE, array());
        if ($s && !empty($last['at']) && ($last['binding'] ?? '') === self::binding()) {
            echo '<p>' . esc_html($last['ok'] ? __('Last delivery confirmed', 'ait-multilingual-translate') : __('Last delivery failed', 'ait-multilingual-translate')) . ' · ' . esc_html(wp_date('Y-m-d H:i T', $last['at'])) . '</p>';
        }
        if (!empty($s['active'])) {
            self::form('stop', __('Stop sharing', 'ait-multilingual-translate'));
        }
        if (!$active || !$next) {
            self::form('start', __('Start sharing', 'ait-multilingual-translate'), __('I agree to send usage data with a random ID now and weekly until I turn it off.', 'ait-multilingual-translate'));
        }
        if ($s && empty($s['active'])) {
            self::form('delete', __('Send ID to delete the usage record', 'ait-multilingual-translate'));
        }
        echo '<hr><h3>' . esc_html__('One-time diagnostics', 'ait-multilingual-translate') . '</h3>';
        self::form('report', __('Send diagnostic snapshot', 'ait-multilingual-translate'), __('I agree to send these diagnostics once for support. Stored for 14 days without the installation ID.', 'ait-multilingual-translate'));
        echo '</div>';
    }
}
