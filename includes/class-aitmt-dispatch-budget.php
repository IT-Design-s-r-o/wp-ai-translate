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

    /** Read-only preview. The atomic reservation still checks each actual dispatch. */
    public static function requests_today($provider) {
        $raw = self::read(self::key($provider));
        $day = gmdate('Ymd');
        if (null !== $raw) {
            $state = json_decode((string)$raw,true);
            return (int)($state['requests'][$day] ?? 0);
        }
        $count = 0;
        foreach (aitmt_fallback_provider_request_log_entries() as $row) {
            if (($row['provider'] ?? '') === $provider && 'blocked' !== ($row['status'] ?? '')
                && gmdate('Ymd',strtotime(($row['created_at'] ?? '') . ' UTC')) === $day) { $count++; }
        }
        return $count;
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

    // Advisory only. The compare-and-swap reservation below remains authoritative.
    public static function minute_wait($provider,$rpm) {
        if (!$rpm) { return 0; }
        $now = time();
        $state = json_decode((string)self::read(self::key($provider)),true);
        $buckets = (array)($state['seconds'] ?? array());
        krsort($buckets,SORT_NUMERIC);
        foreach ($buckets as $at=>$bucket) {
            if ($at <= $now-60) { break; }
            $rpm -= (int)$bucket[0];
            if ($rpm<=0) { return max(1,(int)$at+61-$now); }
        }
        return 0;
    }

    /** null means unrestricted. A zero balance is a real limit. */
    public static function spent($provider,$run) {
        $state=json_decode((string)self::read(self::key($provider)),true);
        return (int)($state['guided'][$run]??0);
    }
    public static function room($provider, $options) {
        $caps = array();
        $run_room=AITMT_Start::room();
        if (null!==$run_room) { $caps[]=$run_room; }
        $now = time();
        foreach (array('quota_daily_chars'=>'Ymd','quota_monthly_chars'=>'Ym') as $key=>$format) {
            if (!empty($options[$key])) {
                $caps[] = max(0, (int)$options[$key] - aitmt_fallback_provider_chars_used($provider,gmdate($format,$now)));
            }
        }
        if (!empty($options['max_chars_per_request'])) { $caps[] = absint($options['max_chars_per_request']); }
        if ('google_translate'===$provider && (float)($options['estimated_cost_limit']??0)>0) {
            $price=aitmt_fallback_google_translation_cost_estimate(1000000);
            if ($price>0) { $caps[]=(int)floor((float)$options['estimated_cost_limit']*1000000/$price); }
        }
        return $caps ? min($caps) : null;
    }

    public static function pack_rows($rows,$room) {
        if (null === $room || count($rows)<2) { return $rows; }
        $pack = array();
        foreach ($rows as $row) {
            $n = aitmt_fallback_provider_char_count(array($row['source_text']));
            if ($n <= $room) { $pack[]=$row; $room-=$n; }
        }
        return $pack ?: array(reset($rows));
    }

    public static function reserve($provider, $segments)
    {
        global $wpdb;
        $key = self::key($provider);
        $chars = aitmt_fallback_provider_char_count($segments);
        $tokens = aitmt_fallback_estimate_tokens_for_segments($segments);
        $limits = aitmt_fallback_options();
        $limits['quota_requests_per_minute'] = AITMT_Pace::rpm($provider,$limits);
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
            if ('google_translate' !== $provider && 'mymemory' !== $provider) {
                $checks['quota_tokens_per_minute'] = array(array_sum(array_column($state['seconds'], 1)) + $tokens, 'aitmt_tokens_per_minute');
            }
            foreach ($checks as $setting => $check) {
                if (!empty($limits[$setting]) && $check[0] > (int) $limits[$setting]) {
                    $data = array('status'=>429);
                    if ('quota_requests_per_minute' === $setting) {
                        // Wait for enough occupied slots to leave the rolling window.
                        $left = $check[0] - (int)$limits[$setting];
                        ksort($state['seconds'], SORT_NUMERIC);
                        foreach ($state['seconds'] as $at=>$bucket) {
                            $left -= (int)$bucket[0];
                            if ($left <= 0) { $data['retry_at'] = (int)$at + 61; break; }
                        }
                    }
                    $messages = array(
                        'quota_requests_per_day' => __('AIT daily request limit reached', 'ait-multilingual-translate'),
                        'quota_daily_chars' => __('The next request exceeds the AIT daily character limit', 'ait-multilingual-translate'),
                        'quota_monthly_chars' => __('The next request exceeds the AIT monthly character limit', 'ait-multilingual-translate'),
                    );
                    if (isset($messages[$setting])) {
                        $used = $check[0] - ('quota_requests_per_day' === $setting ? 1 : $chars);
                        return new WP_Error($check[1], $messages[$setting].' · '.$used.' / '.(int)$limits[$setting], $data);
                    }
                    /* translators: %s: name of the configured provider quota. */
                    return new WP_Error($check[1], sprintf(__('Translation paused at the configured limit (%s).', 'ait-multilingual-translate'), $setting), $data);
                }
            }
            $allowed=AITMT_Start::charge($state,$chars);
            if (is_wp_error($allowed)) { return $allowed; }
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
