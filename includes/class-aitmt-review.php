<?php
/** Manually scanned rows remain inert until a matching estimate is approved. */
defined('ABSPATH') || exit;

final class AITMT_Review
{
    public static function without_pending($texts, $source, $target)
    {
        global $wpdb;
        $table = aitmt_fallback_translation_table_sql();
        if (!$texts || !$table) {
            return array();
        }
        $slots = implode(',', array_fill(0, count($texts), '%s'));
        $held = $wpdb->get_col($wpdb->prepare(
            "SELECT source_hash FROM {$table} WHERE source_language = %s AND target_language = %s
             AND context = 'html' AND status = 'awaiting_review' AND source_hash IN ($slots)",
            array_merge(array($source, $target), array_keys($texts))
        ));
        return $wpdb->last_error ? array() : array_diff_key($texts, array_fill_keys($held, true));
    }

    public static function estimate($locking = false,$front=0)
    {
        global $wpdb;
        $table = aitmt_fallback_translation_table_sql();
        $scope = aitmt_fallback_queue_language_sql().AITMT_Front_Run::condition($front);
        $provider = aitmt_fallback_active_provider();
        $estimate = aitmt_fallback_queue_estimate(true,$front);
        $estimate['held'] = 0;
        $estimate['last_id'] = 0;
        $estimate['snapshot'] = '';
        if (!$table || !$estimate['queued'] || $wpdb->last_error) {
            return $estimate;
        }
        $digest = hash_init('sha256');
        hash_update($digest, wp_json_encode(array(
            get_current_user_id(), get_current_blog_id(), $front, aitmt_admin_connection_signature($provider),
            aitmt_fallback_source_language(), aitmt_fallback_queue_targets(),
            $estimate['characters'], $estimate['google_cost'], $estimate['billable_jobs'],
            array_intersect_key(aitmt_fallback_options(), array_flip(array('draft_mode','quota_daily_chars',
                'max_segments_per_request','max_chars_per_request','quota_tokens_per_minute','quota_monthly_chars','quota_requests_per_minute','quota_requests_per_day','estimated_cost_limit',
                'scanner_sources','scanner_exclusions','scanner_object_exclusions'))),
        )));
        $lock_sql = $locking && false === stripos(get_class($wpdb), 'sqlite') ? ' FOR UPDATE' : '';
        $count = 0;
        do {
            $page = $wpdb->get_results($wpdb->prepare(
                "SELECT id,source_hash,source_language,target_language,source_text,status,source_type,object_id,field_key,translated_text,provider,attempt_count
                 FROM {$table} WHERE {$scope} AND status IN ('queued','awaiting_review') AND id > %d ORDER BY id LIMIT 500{$lock_sql}",
                $estimate['last_id']
            ), ARRAY_A);
            if ($wpdb->last_error || !is_array($page)) {
                return $estimate;
            }
            foreach ($page as $row) {
                ++$count;
                $estimate['last_id'] = (int) $row['id'];
                if ('awaiting_review' === $row['status']) {
                    if (in_array($row['provider'],array('manual','import'),true)) { return $estimate; }
                    if (''!==$row['translated_text']) {
                        $check=$row; $check['status']='published';
                        if (!AITMT_Quality::reason($check)) { return $estimate; }
                        $estimate['replacements']=1+($estimate['replacements']??0);
                        if (!$locking && $estimate['replacements']<=10) {
                            $estimate['replacement_examples'][]=array('hash'=>$row['source_hash'],'lang'=>$row['target_language'],
                                'sample'=>wp_html_excerpt(aitmt_fallback_redact_sensitive_text(wp_strip_all_tags($row['source_text'])),75,'…'));
                        }
                    }
                    ++$estimate['held'];
                }
                hash_update($digest, wp_json_encode($row) . "\n");
            }
        } while (500 === count($page) && $count <= $estimate['queued']);
        if ($count === $estimate['queued'] && $count === $estimate['billable_jobs']) {
            $estimate['snapshot'] = wp_hash(hash_final($digest), 'nonce');
        }
        return $estimate;
    }

    public static function approve($snapshot,$front=0,$plan=array())
    {
        global $wpdb;
        $retry = __('The queue or estimate changed. This action did not start translation. Check the updated totals below and confirm again if needed.', 'ait-multilingual-translate');
        $busy = __('Could not verify the queue. Refresh this page and check the database if this happens again.', 'ait-multilingual-translate');
        if ('' === $snapshot || ($front && $front!==AITMT_Front_Run::front())) {
            return new WP_Error('aitmt_review_again', $retry);
        }
        $lock = aitmt_fallback_acquire_queue_lock('review');
        if (is_wp_error($lock)) {
            return $lock;
        }
        $transaction = false;
        try {
            $table = aitmt_fallback_translation_table_sql();
            $scope = aitmt_fallback_queue_language_sql().AITMT_Front_Run::condition($front);
            $transaction = false !== $wpdb->query('START TRANSACTION');
            if (!$transaction || !$table) {
                return new WP_Error('aitmt_review_busy', $busy);
            }
            $estimate = self::estimate(true,$front);
            if (!hash_equals($estimate['snapshot'], $snapshot) || $estimate['unknown_queued'] || $estimate['technical_queued']) {
                return new WP_Error('aitmt_review_again', $retry);
            }
            if ($estimate['held']) {
                $n = $wpdb->query($wpdb->prepare(
                    "UPDATE {$table} SET status = 'queued',translated_text='' WHERE {$scope} AND id <= %d
                     AND status = 'awaiting_review' AND provider NOT IN ('manual','import')",
                    $estimate['last_id']
                ));
                if ($n !== $estimate['held']) {
                    return new WP_Error('aitmt_review_conflict', $busy);
                }
            }
            if (false === $wpdb->query('COMMIT')) {
                return new WP_Error('aitmt_review_conflict', $busy);
            }
            $transaction = false;
            return aitmt_fallback_start_worker($front,true,$plan);
        } finally {
            if ($transaction) {
                $wpdb->query('ROLLBACK');
            }
            aitmt_fallback_release_queue_lock($lock);
        }
    }

    public static function notice()
    {
        global $wpdb;
        $table = aitmt_fallback_translation_table_sql();
        if (!$table || !aitmt_fallback_translation_table_exists()) {
            return;
        }
        $scope = aitmt_fallback_queue_language_sql();
        $n = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE {$scope} AND status='awaiting_review'");
        if ($n) {
            echo '<p class="notice notice-info inline"><a href="' . esc_url(admin_url('admin.php?page=ait-multilingual-translate-scanner#aitmt-confirm-budget')) . '">';
            /* translators: %d: count of rows pending budget approval. */
            echo esc_html(sprintf(__('Review budget for %d pending jobs. Background processing cannot start these jobs until approved.', 'ait-multilingual-translate'), $n));
            echo '</a></p>';
        }
    }
}
