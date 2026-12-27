<?php
/** Observe existing WordPress update traffic. No network requests or site identifiers. */
defined('ABSPATH') || exit;

final class AITMT_Update_Check
{
    public static function file()
    {
        return plugin_basename(AITMT_PLUGIN_DIR . 'ait-multilingual-translate.php');
    }

    public static function observe($response, $context, $transport, $args, $url)
    {
        if ('response' !== $context || 'api.wordpress.org' !== wp_parse_url($url, PHP_URL_HOST)
            || !preg_match('~^/plugins/update-check/[\d.]+/?$~D', (string) wp_parse_url($url, PHP_URL_PATH))) {
            return;
        }
        $raw = $args['body']['plugins'] ?? null;
        $payload = is_string($raw) ? json_decode($raw, true) : null;
        $file = self::file();
        $result = json_decode(wp_remote_retrieve_body($response), true);
        $match = $result['plugins'][$file] ?? $result['no_update'][$file] ?? array();
        update_option('aitmt_update_observation', array(
            'at' => time(),
            'http' => (int) wp_remote_retrieve_response_code($response),
            'installed' => is_array($payload['plugins'] ?? null) ? isset($payload['plugins'][$file]) : null,
            'active' => is_array($payload['active'] ?? null) ? in_array($file, $payload['active'], true) : null,
            'matched' => is_array($result) ? 'ait-multilingual-translate' === ($match['slug'] ?? '') : null,
        ), false);
    }

    public static function render()
    {
        $file = self::file();
        $record = (array) get_option('aitmt_update_observation', array());
        $yes = __('Yes', 'ait-multilingual-translate');
        $no = __('No', 'ait-multilingual-translate');
        $unknown = __('Unknown', 'ait-multilingual-translate');
        echo '<div class="aitmt-wide-card"><h2>' . esc_html__('WordPress.org update check', 'ait-multilingual-translate') . '</h2>';
        echo '<p>' . esc_html__('Local diagnostics only. This cannot confirm whether WordPress.org counted this site.', 'ait-multilingual-translate') . '</p>';
        $rows = array(
            __('Plugin file', 'ait-multilingual-translate') => $file,
            __('Standard plugin path', 'ait-multilingual-translate') => 'ait-multilingual-translate/ait-multilingual-translate.php' === $file ? $yes : $no,
            __('Active on this site', 'ait-multilingual-translate') => in_array($file, (array) get_option('active_plugins'), true) ? $yes : $no,
            __('Network activated', 'ait-multilingual-translate') => is_multisite() && is_plugin_active_for_network($file) ? $yes : $no,
        );
        if (!empty($record['at'])) {
            $rows[__('Last observed request', 'ait-multilingual-translate')] = wp_date('Y-m-d H:i:s T', $record['at']);
            $rows['HTTP'] = $record['http'] ? (string) $record['http'] : __('Connection error', 'ait-multilingual-translate');
            foreach (array(
                'installed' => __('Listed in the request', 'ait-multilingual-translate'),
                'active' => __('Marked active in the request', 'ait-multilingual-translate'),
                'matched' => __('Plugin slug matched in the response', 'ait-multilingual-translate'),
            ) as $key => $label) {
                $rows[$label] = isset($record[$key]) ? ($record[$key] ? $yes : $no) : $unknown;
            }
        } else {
            echo '<p>' . esc_html__('No update check observed yet. Open Dashboard → Updates and check again, or wait for WordPress.', 'ait-multilingual-translate') . '</p>';
        }
        echo '<table class="form-table aitmt-debug-table" role="presentation">';
        foreach ($rows as $label => $value) {
            aitmt_fallback_render_debug_value($label, $value);
        }
        echo '</table><p><a class="button" href="' . esc_url(admin_url('admin.php?page=ait-multilingual-translate-report-bug')) . '">' .
            esc_html__('Preview diagnostics and report a problem', 'ait-multilingual-translate') . '</a></p></div>';
    }
}
