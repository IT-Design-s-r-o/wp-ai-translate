<?php
defined('ABSPATH') || exit;

/** Atomic per-provider ledger. A committed reservation remains potentially billable after a crash. */
final class AITMT_Dispatch_Budget
{
    private static function key($provider)
    {
        return 'aitmt_dispatch_v1_' . sanitize_key($provider);
    }

    private static function read($key)
    {
        global $wpdb;
        return $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key));
    }

    public static function characters($provider, $period)
    {
        $state = json_decode((string) self::read(self::key($provider)), true);
        return (int) ($state['chars'][$period] ?? 0);
    }

    /** Local Google HTTP handoffs since upgrade. Never subtract these from the conservative ledger. */
    public static function google_handoffs(){
        return json_decode((string)self::read('aitmt_google_http_handoffs'),true)?:array();
    }
    public static function google_handoff($chars){
        global $wpdb;
        $key='aitmt_google_http_handoffs';
        for($i=0;$i<6;$i++){
            $raw=self::read($key);$now=time();
            $old=$raw===null?array():json_decode($raw,true);
            if(!is_array($old)){break;}
            $next=array('since'=>$old['since']??$now);
            foreach(array(gmdate('Ymd',$now),gmdate('Ym',$now)) as $k){$next[$k]=($old[$k]??0)+$chars;}
            if($raw===null){$ok=$wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,'no')",$key,wp_json_encode($next)));}
            else{$ok=$wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND option_value=%s",wp_json_encode($next),$key,$raw));}
            if($ok===1){return true;}if($ok===false){break;}
        }
        return new WP_Error('aitmt_budget_busy',__('Cannot record the request. No HTTP call was made.','ait-multilingual-translate'));
    }

    public static function reserve($provider, $segments)
    {
        global $wpdb;
        $key = self::key($provider);
        $chars = aitmt_fallback_provider_char_count($segments);
        $tokens = aitmt_fallback_estimate_tokens_for_segments($segments);
        $limits = aitmt_fallback_options();
        for ($try = 0; $try < 6; $try++) {
            $raw = self::read($key);
            if (null === $raw) {
                // Import available request history once. Legacy character counters stay intact.
                $seed = array('chars' => array(), 'requests' => array(), 'seconds' => array());
                $now = time();
                foreach (aitmt_fallback_provider_request_log_entries() as $entry) {
                    if (($entry['provider'] ?? '') !== $provider || ($entry['status'] ?? '') === 'blocked') {
                        continue;
                    }
                    $at = strtotime(($entry['created_at'] ?? '') . ' UTC');
                    if ($at && gmdate('Ymd', $at) === gmdate('Ymd', $now)) {
                        $day = gmdate('Ymd', $at);
                        $seed['requests'][$day] = 1 + ($seed['requests'][$day] ?? 0);
                    }
                    if ($at > $now - 60) {
                        $seed['seconds'][$at] = array(1 + ($seed['seconds'][$at][0] ?? 0), (int) ($entry['tokens'] ?? 0) + ($seed['seconds'][$at][1] ?? 0));
                    }
                }
                // add_option() can update on duplicate key, overwriting another client's reservation.
                $created = $wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $key, wp_json_encode($seed)));
                if (false === $created) {
                    break;
                }
                continue;
            }
            $state = json_decode($raw, true);
            if (!isset($state['chars'], $state['requests'], $state['seconds'])) {
                break;
            }
            $now = time();
            $day = gmdate('Ymd', $now);
            $month = gmdate('Ym', $now);
            $legacy = aitmt_fallback_provider_usage();
            $state['seconds'] = array_filter($state['seconds'], static function ($at) use ($now) {
                return $at > $now - 60;
            }, ARRAY_FILTER_USE_KEY);
            $checks = array(
                'quota_requests_per_minute' => array(array_sum(array_column($state['seconds'], 0)) + 1, 'aitmt_requests_per_minute'),
                'quota_requests_per_day' => array(($state['requests'][$day] ?? 0) + 1, 'aitmt_requests_per_day'),
                'quota_daily_chars' => array(($state['chars'][$day] ?? 0) + ($legacy[$provider . '_' . $day] ?? 0) + $chars, 'aitmt_daily_quota'),
                'quota_monthly_chars' => array(($state['chars'][$month] ?? 0) + ($legacy[$provider . '_' . $month] ?? 0) + $chars, 'aitmt_monthly_quota'),
                'max_chars_per_request' => array($chars, 'aitmt_request_char_limit'),
            );
            if ('google_translate' !== $provider) {
                $checks['quota_tokens_per_minute'] = array(array_sum(array_column($state['seconds'], 1)) + $tokens, 'aitmt_tokens_per_minute');
            }
            foreach ($checks as $setting => $check) {
                if (!empty($limits[$setting]) && $check[0] > (int) $limits[$setting]) {
                    /* translators: %s: name of the configured provider quota. */
                    return new WP_Error($check[1], sprintf(__('Translation paused at the configured limit (%s).', 'ait-multilingual-translate'), $setting), array('status' => 429));
                }
            }
            $state['seconds'][$now] = array(1 + ($state['seconds'][$now][0] ?? 0), $tokens + ($state['seconds'][$now][1] ?? 0));
            $state['requests'] = array($day => 1 + ($state['requests'][$day] ?? 0));
            foreach (array($day, $month) as $period) {
                $state['chars'][$period] = $chars + ($state['chars'][$period] ?? 0);
            }
            $changed = $wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", wp_json_encode($state), $key, $raw));
            if (1 === $changed) {
                return true;
            }
            if (false === $changed) {
                break;
            }
        }
        return new WP_Error('aitmt_budget_busy', __('Could not reserve translation budget. Retry later.', 'ait-multilingual-translate'), array('status' => 503));
    }
}
