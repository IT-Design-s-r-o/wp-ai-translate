<?php
defined('ABSPATH') || exit;

final class AITMT_Live {
    public static function mount(){
        wp_enqueue_script('aitmt-live',AITMT_PLUGIN_URL.'assets/js/live-progress.js',array(),AITMT_VERSION,true);
        echo '<div id="aitmt-live" class="aitmt-work-area" data-nonce="'.esc_attr(wp_create_nonce('aitmt_live_status')).'" data-retry="'.esc_attr__('Progress unavailable. Retry refresh; no translation is started.','ait-multilingual-translate').'" data-busy="'.esc_attr__('Working on this scan step…','ait-multilingual-translate').'">';
        self::worker();
        echo '</div><p id="aitmt-live-message" role="status"></p>';
    }
    public static function status(){
        if(!current_user_can('manage_options')){wp_send_json_error(null,403);}
        check_ajax_referer('aitmt_live_status');
        ob_start();self::worker();$html=ob_get_clean();
        wp_send_json_success(array('html'=>$html));
    }
    private static function worker(){
        global $wpdb;
        $w=aitmt_fallback_worker_state();$p=aitmt_fallback_active_provider();$o=aitmt_fallback_options();
        $t=aitmt_fallback_translation_table_sql();$scope=aitmt_fallback_queue_language_sql();
        $rows=$t?$wpdb->get_results("SELECT status,target_language,SUM(CHAR_LENGTH(source_text)) AS chars FROM {$t} WHERE {$scope} AND status IN ('queued','processing') GROUP BY status,target_language",ARRAY_A):array();
        $chars=0;$current=array();
        foreach((array)$rows as $r){if($r['status']==='processing'){$current[]=$r['target_language'];}else{$chars+=(int)$r['chars'];}}
        $log=aitmt_fallback_provider_request_log_summary();
        $handoffs=$p==='google_translate'?AITMT_Dispatch_Budget::google_handoffs():array();
        $counts=array_map('absint',array_intersect_key($w,array_flip(array('processed','review','skipped','cached','failed'))));
        echo '<h3>'.esc_html__('Live translation progress','ait-multilingual-translate').'</h3><strong data-worker-status="'.esc_attr($w['status']).'">'.esc_html(aitmt_admin_worker_label($w['status'])).'</strong> <progress aria-label="'.esc_attr__('Queue progress','ait-multilingual-translate').'" max="100" value="'.absint(aitmt_admin_progress($w)).'"></progress>';
        /* translators: 1: handled, 2: translated, 3: cached, 4: skipped, 5: review, 6: failed, 7: remaining jobs. */
        echo '<p>'.esc_html(sprintf(__('Handled: %1$d; translated: %2$d; cached: %3$d; skipped: %4$d; needs review: %5$d; failed: %6$d; remaining: %7$d.','ait-multilingual-translate'),array_sum($counts),$counts['processed']??0,$counts['cached']??0,$counts['skipped']??0,$counts['review']??0,$counts['failed']??0,$w['remaining'])).'</p>';
        /* translators: 1: active languages, 2: last batch time, 3: current local time. */
        echo '<p>'.esc_html(sprintf(__('Processing language: %1$s. Last batch: %2$s. Status checked: %3$s.','ait-multilingual-translate'),implode(', ',$current)?:'—',$w['last_batch']?:'—',wp_date('H:i:s T'))).'</p>';
        $auto=0===strpos($w['status'],'waiting_for_');
        echo '<p>'.esc_html($w['last_message']).' '.esc_html($auto?__('A scheduled worker may continue after the limit clears.','ait-multilingual-translate'):__('If stopped, review settings and explicitly start or resume on Scanner.','ait-multilingual-translate')).'</p>';
        if(!empty($w['retry_at'])){echo '<p>'.esc_html(wp_date('Y-m-d H:i T',$w['retry_at'])).'</p>';}
        foreach(array('Ymd'=>array('today','quota_daily_chars','tomorrow UTC'),'Ym'=>array('month','quota_monthly_chars','first day of next month 00:00 UTC')) as $period=>$v){
            $used=aitmt_fallback_provider_chars_used($p,gmdate($period));$limit=absint($o[$v[1]]??0);
            /* translators: 1: period, 2: limit, 3: reserved, 4: logged, 5: remaining characters, 6: next reset. */
            echo '<p>'.esc_html(sprintf(__('%1$s: limit %2$s; reserved including dispatches %3$d; dispatched in retained log %4$d; remaining %5$s. Reset %6$s UTC.','ait-multilingual-translate'),$period==='Ym'?__('Month','ait-multilingual-translate'):__('Day','ait-multilingual-translate'),$limit?:__('Not set','ait-multilingual-translate'),$used,$log[$v[0]],$limit?max(0,$limit-$used):'—',gmdate('Y-m-d H:i',strtotime($v[2])))).'</p>';
            /* translators: %d: source characters submitted to the HTTP client. */
            if($p==='google_translate'){echo '<p>'.esc_html(sprintf(__('Google HTTP handoff characters for this period since upgrading: %d. Includes unsuccessful responses; not a billing receipt.','ait-multilingual-translate'),$handoffs[gmdate($period)]??0)).'</p>';}
        }
        /* translators: %d: pending source character count. */
        echo '<p>'.esc_html(sprintf(__('Remaining queued source characters before filtering: %d.','ait-multilingual-translate'),$chars)).' ';
        /* translators: %s: estimated amount in US dollars. */
        if($p==='google_translate'){echo esc_html(sprintf(__('Gross estimate before credits: US$%s. Your provider determines the actual charge.','ait-multilingual-translate'),number_format_i18n($chars*20/1000000,4)));}
        echo '</p>';
    }
    public static function diagnostics(){
        global $wpdb;$t=aitmt_fallback_translation_table_sql();
        if(!$t){return;}
        $rows=$wpdb->get_results("SELECT id,source_hash,source_language,target_language,batch_id,CHAR_LENGTH(source_text) AS source_length,failed_reason,attempt_count FROM {$t} WHERE status='failed' AND failed_reason LIKE 'review:%' ORDER BY id DESC LIMIT 30",ARRAY_A);
        if(!$rows){return;}
        echo '<details><summary>'.esc_html__('Language review: last 30 isolated jobs','ait-multilingual-translate').'</summary><p>'.esc_html__('Check the source and target in Translation Matrix. Correct manually; no automatic retry. Fields: row, hash, route, batch, source length, reason:stage:response length, attempts.','ait-multilingual-translate').'</p><ul>';
        foreach($rows as $r){if(preg_match('/^review:[a-z_]+:pre_restore:[0-9]+$/D',$r['failed_reason'])){echo '<li><code>'.esc_html(implode(' / ',$r)).'</code></li>';}}
        echo '</ul></details>';
    }
    private static function disabled_rows($lang,$lock=false){
        global $wpdb;$t=aitmt_fallback_translation_table_sql();
        if(!$t || !$lang || in_array(aitmt_fallback_normalize_language($lang),aitmt_fallback_enabled_languages(),true)){return array();}
        if($lock){return $wpdb->get_results($wpdb->prepare("SELECT id,status,updated_at FROM {$t} WHERE target_language=%s ORDER BY id LIMIT 250 FOR UPDATE",$lang),ARRAY_A);}
        return $wpdb->get_results($wpdb->prepare("SELECT id,status,updated_at FROM {$t} WHERE target_language=%s ORDER BY id LIMIT 250",$lang),ARRAY_A);
    }
    public static function maintenance(){
        global $wpdb;$t=aitmt_fallback_translation_table_sql();
        if(!$t){return;}
        $summary=$wpdb->get_results("SELECT target_language,status,COUNT(*) AS n FROM {$t} GROUP BY target_language,status ORDER BY target_language,status",ARRAY_A);
        $langs=array();foreach($summary as $r){$langs[$r['target_language']][]=$r['status'].': '.$r['n'];}
        echo '<details><summary>'.esc_html__('Delete records for a disabled language','ait-multilingual-translate').'</summary>';
        foreach($langs as $lang=>$counts){
            $rows=self::disabled_rows($lang);if(!$rows){continue;}
            $sig=hash('sha256',wp_json_encode($rows));echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><p><strong>'.esc_html($lang).'</strong> '.esc_html(implode('; ',$counts)).'</p>';
            wp_nonce_field('aitmt_drop_'.$lang.'_'.$sig);
            /* translators: %d: number of explicitly selected translations. */
            echo '<input type="hidden" name="action" value="aitmt_remove_language"><input type="hidden" name="lang" value="'.esc_attr($lang).'"><input type="hidden" name="snapshot" value="'.esc_attr($sig).'"><label><input required type="checkbox" name="confirm" value="1"> '.esc_html(sprintf(__('Permanently delete the next %d records, including saved translations, for this language only.','ait-multilingual-translate'),count($rows))).'</label> ';
            submit_button(__('Delete reviewed language records','ait-multilingual-translate'),'secondary','submit',false);echo '</form>';
        }echo '</details>';
    }
    public static function remove_language(){
        global $wpdb;
        if(!current_user_can('manage_options')){wp_die('', '',403);}
        $lang=sanitize_key(wp_unslash($_POST['lang']??''));$sig=sanitize_text_field(wp_unslash($_POST['snapshot']??''));
        check_admin_referer('aitmt_drop_'.$lang.'_'.$sig);
        if('1'!==($_POST['confirm']??'')){wp_die(esc_html__('Confirmation required.','ait-multilingual-translate'));}
        $lock=aitmt_fallback_acquire_queue_lock('disabled_language');
        if(is_wp_error($lock)){wp_die(esc_html__('Queue busy. Retry later.','ait-multilingual-translate'));}
        $ok=false;
        try{
            $t=aitmt_fallback_translation_table_sql();$wpdb->query('START TRANSACTION');
            $raw=$wpdb->get_var("SELECT option_value FROM {$wpdb->options} WHERE option_name='aitmt_options' FOR UPDATE");
            $fresh=maybe_unserialize($raw);
            $configured=array_merge((array)($fresh['enabled_languages']??array()),array($fresh['source_language']??'', $fresh['default_frontend_language']??''));
            $allowed=is_array($fresh) && !in_array($lang,array_map('aitmt_fallback_normalize_language',$configured),true);
            $rows=$allowed?self::disabled_rows($lang,true):array();
            if($rows && hash_equals(hash('sha256',wp_json_encode($rows)),$sig)){
                $ids=implode(',',array_map('absint',array_column($rows,'id')));
                $n=$wpdb->query($wpdb->prepare("DELETE FROM {$t} WHERE target_language=%s AND id IN ({$ids})",$lang));
                $ok=$n===count($rows);
            }
            if($ok){$ok=false!==$wpdb->query('COMMIT');}else{$wpdb->query('ROLLBACK');}
        }finally{aitmt_fallback_release_queue_lock($lock);}
        if(!$ok){wp_die(esc_html__('Language or records changed. Review the current counts again.','ait-multilingual-translate'));}
        wp_safe_redirect(admin_url('admin.php?page='.AITMT_PUBLIC_SLUG.'-database'));exit;
    }
}
