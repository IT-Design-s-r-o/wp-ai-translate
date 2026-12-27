<?php
defined('ABSPATH') || exit;

final class AITMT_Live {
    public static function contact_status($o) {
        $email = trim((string)($o['mymemory_email'] ?? ''));
        if ('' === $email) { return __('MyMemory · no email saved. The anonymous limit is 5,000 characters per day.', 'ait-multilingual-translate'); }
        if (!is_email($email)) { return __('Check your MyMemory email address.', 'ait-multilingual-translate'); }
        return __('MyMemory · AIT includes your saved email in requests. The provider allows up to 50,000 characters per day with a valid email.', 'ait-multilingual-translate');
    }

    public static function debug_requests($provider) {
        $o = aitmt_fallback_options();
        $cap = absint($o['quota_requests_per_day'] ?? 0);
        $used = AITMT_Dispatch_Budget::requests_today($provider);
        aitmt_fallback_render_debug_value(__('AIT requests today', 'ait-multilingual-translate'), $used.' / '.($cap ?: '∞'), !$cap || $used < $cap);
        if ('mymemory' === $provider) {
            aitmt_fallback_render_debug_value('MyMemory', self::contact_status($o), null);
        }
    }

    public static function meters($p,$o,$requests) {
        $meters = array(
            array(__('AIT requests today', 'ait-multilingual-translate'),$requests,'quota_requests_per_day'),
            array(__('AIT characters today', 'ait-multilingual-translate'),aitmt_fallback_provider_chars_used($p,gmdate('Ymd')),'quota_daily_chars'),
            array(__('AIT characters this month', 'ait-multilingual-translate'),aitmt_fallback_provider_chars_used($p,gmdate('Ym')),'quota_monthly_chars')
        );
        echo '<div class="au-quotas aq-meters">';
        foreach ($meters as list($label,$used,$key)) {
            $cap = absint($o[$key] ?? 0);
            echo '<section class="'.($cap && $used >= $cap ? 'aq-full' : '').'"><b>'.esc_html($label).'</b><strong>'.esc_html(number_format_i18n($used).' / '.($cap ? number_format_i18n($cap) : '∞')).'</strong>';
            if ($cap) {
                echo '<progress aria-label="'.esc_attr($label).'" max="'.esc_attr($cap).'" value="'.esc_attr(min($cap,$used)).'"></progress>';
            }
            echo '</section>';
        }
        echo '</div>';
    }

    private static function quota_label($worker) {
        if ('waiting_for_monthly_quota' === $worker['status']) {
            return __('The next request exceeds the AIT monthly character limit', 'ait-multilingual-translate');
        }
        if ('waiting_for_daily_quota' !== $worker['status']) { return ''; }
        // Older workers kept the setting name only in their message.
        $code = $worker['last_error_code'] ?? '';
        $message = $worker['last_message'] ?? '';
        if ('aitmt_requests_per_day' === $code || false !== strpos($message,'quota_requests_per_day')) {
            return __('AIT daily request limit reached', 'ait-multilingual-translate');
        }
        if ('aitmt_daily_quota' === $code || false !== strpos($message,'quota_daily_chars')) {
            return __('The next request exceeds the AIT daily character limit', 'ait-multilingual-translate');
        }
        return aitmt_admin_worker_label($worker['status']);
    }

    public static function label($worker) {
        $reason = self::quota_label($worker);
        if ($reason) { return $reason; }
        if ('completed' === $worker['status']) {
            return (!empty($worker['review']) || !empty($worker['failed']))
                ? AITMT_Start::t('Last run finished with items to review','Последний запуск завершён, есть строки для проверки','ბოლო გაშვება დასრულდა, შეამოწმეთ ტექსტები')
                : AITMT_Start::t('Last run finished','Последний запуск завершён','ბოლო გაშვება დასრულდა');
        }
        return aitmt_admin_worker_label($worker['status']);
    }
    public static function mount(){
        wp_enqueue_script('aitmt-live',AITMT_PLUGIN_URL.'assets/js/live-progress.js',array(),AITMT_VERSION,true);
        echo '<div id="aitmt-live" class="aitmt-work-area" data-nonce="'.esc_attr(wp_create_nonce('aitmt_live_status')).'" data-retry="'.esc_attr__('Progress unavailable. Retry refresh; no translation is started.','ait-multilingual-translate').'" data-busy="'.esc_attr__('Working on this scan step…','ait-multilingual-translate').'">';
        self::worker();
        echo '</div><p id="aitmt-live-message" role="status"></p>';
        AITMT_Pace::picker();
    }
    public static function status(){
        if(!current_user_can('manage_options')){wp_send_json_error(null,403);}
        check_ajax_referer('aitmt_live_status');
        self::respond();
    }
    public static function respond(){
        ob_start();self::worker();$html=ob_get_clean();
        wp_send_json_success(array('html'=>$html));
    }
    private static function worker(){
        global $wpdb;
        $w=aitmt_fallback_worker_state();$p=aitmt_fallback_active_provider();$o=aitmt_fallback_options();
        $t=aitmt_fallback_translation_table_sql();$scope=aitmt_fallback_queue_language_sql();
        $plan=$w['plan']??array();
        $pending_scope=$scope.($plan?AITMT_Start::condition($plan):AITMT_Front_Run::condition($w['front_run']??0));
        if ($plan && ($plan['provider']??'')===$p) {
            $o=array_replace($o,$plan['limits']);
        }
        $rows=$t?$wpdb->get_results("SELECT status,target_language,SUM(CHAR_LENGTH(source_text)) AS chars FROM {$t} WHERE {$pending_scope} AND status IN ('queued','processing') GROUP BY status,target_language",ARRAY_A):array();
        $chars=0;$current=array();
        foreach((array)$rows as $r){if($r['status']==='processing'){$current[]=$r['target_language'];}else{$chars+=(int)$r['chars'];}}
        $local = self::quota_label($w);
        $handoffs=$p==='google_translate'?AITMT_Dispatch_Budget::google_handoffs():array();
        $counts=array_map('absint',array_intersect_key($w,array_flip(array('processed','review','skipped','cached','failed'))));
        $saved = $t ? $wpdb->get_row("SELECT
            SUM(CASE WHEN status='draft' AND translated_text<>'' THEN 1 ELSE 0 END) AS drafts,
            SUM(CASE WHEN status IN ('published','manual','import') AND translated_text<>'' THEN 1 ELSE 0 END) AS live,
            SUM(CASE WHEN status='failed' THEN 1 ELSE 0 END) AS errors,
            SUM(CASE WHEN status='awaiting_review' THEN 1 ELSE 0 END) AS held
            FROM {$t} WHERE {$scope} AND context='html'",ARRAY_A) : array();
        $drafts = absint($saved['drafts'] ?? 0);
        $visible = absint($saved['live'] ?? 0);
        $errors = absint($saved['errors'] ?? 0);
        $held = absint($saved['held'] ?? 0);
        $rpm = AITMT_Pace::rpm($p,$o);
        $used_requests = AITMT_Dispatch_Budget::requests_today($p);
        $waiting = 0 === strpos($w['status'],'waiting_for_');
        if ($plan) { $errors=$w['failed']+($w['review']??0); }
        $attention = $errors || in_array($w['status'], array('failed','blocked','blocked_configuration','run_limit'),true);
        $hint = '1' === $o['draft_mode']
            ? __('The queue saves drafts. Review the text, select Publish and save changes.', 'ait-multilingual-translate')
            : __('New queue translations go live automatically. The page wizard always creates drafts.', 'ait-multilingual-translate');
        ?>
        <section class="aq-panel" data-tick="<?php echo !empty($w['approved_run']) && $w['remaining'] && ('running'===$w['status'] || 0===strpos($w['status'],'waiting_for_')) && ($w['retry_at']??0)<=time() ? esc_attr(wp_create_nonce('aitmt_worker_tick')) : ''; ?>" data-progress-id="<?php echo esc_attr(implode('-',array($w['status'],$w['remaining'],$drafts,$visible,$errors,$held))); ?>">
            <?php if ($plan) { AITMT_Start::progress($w); } ?>
            <?php if (!empty($w['front_run'])) { echo '<p><strong>'.esc_html(AITMT_Front_Run::title()).'</strong> · '.esc_html(!empty($plan['popups'])?AITMT_Start::t('Includes published Elementor popups','Включены опубликованные окна Elementor','Elementor ფანჯრების ჩათვლით'):AITMT_Front_Run::note()).'</p>'; } ?>
            <?php if (!empty($w['approved_run']) && 'running'===$w['status']) {
                echo '<p>'.esc_html(AITMT_Front_Run::localized('This tab helps process the approved queue while open. WP-Cron continues in the background.',
                    'Пока эта вкладка открыта, она помогает обрабатывать подтверждённую очередь. После закрытия запуск зависит от WP-Cron.',
                    'ამ ჩანართში დამტკიცებული რიგი მუშავდება. დახურვის შემდეგ გაგრძელება WP-Cron-ზეა დამოკიდებული.')).'</p>';
            } ?>
            <div class="aq-heading">
                <h3><?php esc_html_e('Live translation progress','ait-multilingual-translate'); ?></h3>
                <strong class="<?php echo $attention ? 'aq-check' : ''; ?>" data-worker-status="<?php echo esc_attr($w['status']); ?>"><?php echo esc_html(self::label($w)); ?></strong>
                <span><?php echo esc_html(aitmt_fallback_provider_label($p)); ?> · <?php echo esc_html(wp_date('H:i:s')); ?></span>
            </div>
            <progress aria-label="<?php esc_attr_e('Queue progress','ait-multilingual-translate'); ?>" max="100" value="<?php echo absint(aitmt_admin_progress($w)); ?>"></progress>
            <?php if ($local) :
                $event = wp_next_scheduled('aitmt_fallback_worker_event');
                $wake = get_transient('aitmt_local_quota_wake') === array($w['started_at'],$w['status'],$w['retry_at'] ?? 0);
                $date = (int)($w['retry_at'] ?? 0); ?>
                <div class="aq-warning aq-reason">
                    <span><?php
                        if ($wake && $event) {
                            esc_html_e('Limits changed. The next WP-Cron run will check the queue.', 'ait-multilingual-translate');
                        } elseif ($date > time()) {
                            /* translators: %s is the local date and time of the next reset. */
                            echo esc_html(sprintf(__('AIT resets this limit on %s. The queue is saved.', 'ait-multilingual-translate'),wp_date('d.m.Y H:i T',$date)));
                        } else {
                            esc_html_e('The queue is waiting for WP-Cron to check the limit again.', 'ait-multilingual-translate');
                        }
                        if ((!$event && !wp_next_scheduled('aitmt_fallback_process_queue_event')) || ($event && $event < time()-180)) {
                            echo ' '.esc_html__('No recent progress. Check WP-Cron.', 'ait-multilingual-translate');
                        }
                    ?></span>
                    <a href="<?php echo esc_url(AITMT_Workspace::url('settings',array(),'aitmt-budget')); ?>"><?php esc_html_e('Review AIT limits', 'ait-multilingual-translate'); ?> →</a>
                </div>
            <?php elseif ('mymemory' === $p) : AITMT_Pace::render($w,$chars,$o,$used_requests); endif; ?>
            <?php if (!$plan) : ?><div class="aq-numbers">
            <?php foreach (array(
                array(__('Pending jobs', 'ait-multilingual-translate'),$w['remaining'],AITMT_Workspace::url('scanner',array(),'aitmt-worker')),
                array(__('Published', 'ait-multilingual-translate'),$visible,AITMT_Workspace::editor('','visible')),
                array(__('Drafts', 'ait-multilingual-translate'),$drafts,AITMT_Workspace::editor('','draft')),
                array(__('Needs attention', 'ait-multilingual-translate'),$errors,AITMT_Workspace::editor('','attention')),
            ) as $stat) : ?>
                <a href="<?php echo esc_url($stat[2]); ?>"><b><?php echo esc_html(number_format_i18n($stat[1])); ?></b><?php echo esc_html($stat[0]); ?> →</a>
            <?php endforeach; ?>
            </div>
            <?php if ($held) : ?><p class="aq-warning"><a href="<?php echo esc_url(AITMT_Workspace::url('scanner',array(),'aitmt-confirm-budget')); ?>"><?php echo esc_html(sprintf(/* translators: %d: pending job count. */ __('Waiting for your approval · %d jobs', 'ait-multilingual-translate'),$held)); ?> →</a></p><?php endif; ?>
            <?php endif;
            if ($plan && ($plan['provider']??'')===$p && !empty($plan['limits'])) { echo '<p>'.esc_html(AITMT_Start::t('Site usage against the limits of this run','Расход сайта с учётом лимитов этого запуска','საიტის ხარჯი ამ გაშვების ლიმიტებით')).'</p>'; }
            self::meters($p,$o,$used_requests);
            $day = absint($o['quota_daily_chars'] ?? 0);
            $month = absint($o['quota_monthly_chars'] ?? 0);
            $today = $day ? max(0,$day-aitmt_fallback_provider_chars_used($p,gmdate('Ymd'))) : null;
            $left = $month ? max(0,$month-aitmt_fallback_provider_chars_used($p,gmdate('Ym'))) : null;
            $ru = 'ru_RU' === AITMT_Interface_Language::filter_locale(determine_locale(),AITMT_Interface_Language::DOMAIN);
            if (!$plan) {
            if ($ru) { echo '<p>Сохранённые публикации включают скрытые строки. На обзоре они исключены из числа готовых переводов. '; }
            else { echo '<p>Stored totals include hidden translations. Overview excludes these from coverage. '; }
            echo '<a href="'.esc_url(AITMT_Workspace::url('scanner',array(),'aitmt-confirm-budget')).'">'.esc_html($ru ? 'Проверить очередь' : 'Review queue').'</a></p>';
            }
            if ($chars && $day && 'run_limit'!==$w['status']) {
                $windows = (int)ceil(max(0,$chars-$today)/$day);
                echo '<p>'.esc_html($ru ? "В очереди до фильтрации — {$chars} симв. Сегодня осталось {$today}. Дополнительных суточных лимитов при таком объёме — {$windows}." :
                    "Queued before filtering — {$chars} characters. Remaining today — {$today}. Additional daily budgets for this volume — {$windows}.");
                if (null !== $left && $chars>$left) { echo esc_html($ru ? " Остаток за месяц — {$left}." : " Remaining this month — {$left}."); }
                echo ' '.esc_html($ru ? 'Расчёт по символам без учёта повторов, пропусков и лимитов запросов.' : 'Character estimate excludes retries, skips and request limits.').'</p>';
            }
            ?>
            <?php if (!$local && ($waiting || $attention)) : ?>
                <p class="aq-warning"><?php if ($waiting && !empty($w['retry_at'])) {echo esc_html(__('Next eligible run', 'ait-multilingual-translate').' · '.wp_date('Y-m-d H:i:s T',$w['retry_at']));} ?>
                <?php if ($waiting || in_array($w['status'],array('failed','blocked','blocked_configuration','run_limit'),true)) {echo esc_html(' '.$w['last_message']);} ?>
                <?php if ($errors) : ?><a href="<?php echo esc_url(AITMT_Workspace::editor('','attention')); ?>"><?php esc_html_e('Review failed strings', 'ait-multilingual-translate'); ?> →</a><?php endif; ?></p>
            <?php endif; ?>
            <details class="aq-details"><summary><?php esc_html_e('Session details and limits', 'ait-multilingual-translate'); ?></summary>
            <p><?php esc_html_e('Handled jobs include skips and failures. Completion does not measure how much of the website is translated.', 'ait-multilingual-translate'); ?></p>
            <?php if ('mymemory' === $p) : ?><p><?php echo esc_html(self::contact_status($o)); ?></p><?php endif; ?>
            <p><?php echo esc_html($hint); ?>
            <?php if ($drafts) : ?><a href="<?php echo esc_url(AITMT_Workspace::editor('','draft')); ?>"><?php esc_html_e('Review drafts','ait-multilingual-translate'); ?> →</a><?php endif; ?></p>
            <?php if ($visible && !$w['remaining']) : ?><p><?php esc_html_e('Still seeing the original? Open the translated page in a private window and check your page cache.', 'ait-multilingual-translate'); ?></p><?php endif; ?>
            <p class="aq-speed">
            <?php if ('mymemory' === $p) {echo esc_html(__('MyMemory translates one string per request.', 'ait-multilingual-translate')).' ';} ?>
            <?php if ($rpm) {echo esc_html(sprintf(/* translators: %d: maximum requests per minute. */ __('AIT allows up to %d requests per minute.', 'ait-multilingual-translate'),$rpm)).' ';} ?>
            <a href="<?php echo esc_url(AITMT_Workspace::url('settings',array(),'aitmt-budget')); ?>"><?php esc_html_e('Budget & Automation', 'ait-multilingual-translate'); ?> →</a></p>
        <?php
        /* translators: 1: handled, 2: translated, 3: cached, 4: skipped, 5: review, 6: failed, 7: remaining jobs. */
        echo '<p>'.esc_html(sprintf(__('Handled: %1$d; translated: %2$d; cached: %3$d; skipped: %4$d; needs review: %5$d; failed: %6$d; remaining: %7$d.','ait-multilingual-translate'),array_sum($counts),$counts['processed']??0,$counts['cached']??0,$counts['skipped']??0,$counts['review']??0,$counts['failed']??0,$w['remaining'])).'</p>';
        /* translators: 1: active languages, 2: last batch time, 3: current local time. */
        echo '<p>'.esc_html(sprintf(__('Processing language: %1$s. Last batch: %2$s. Status checked: %3$s.','ait-multilingual-translate'),implode(', ',$current)?:'—',$w['last_batch']?:'—',wp_date('H:i:s T'))).'</p>';
        if (!$local && !$waiting && !empty($w['last_message'])) { echo '<p>'.esc_html($w['last_message']).'</p>'; }
        if ('google_translate' === $p) { foreach (array('Ymd','Ym') as $period) {
            /* translators: %d: source characters submitted to the HTTP client. */
            echo '<p>'.esc_html(sprintf(__('Google HTTP handoff characters for this period since upgrading: %d. Includes unsuccessful responses; not a billing receipt.','ait-multilingual-translate'),$handoffs[gmdate($period)]??0)).'</p>';}
        }
        /* translators: %d: pending source character count. */
        echo '<p>'.esc_html(sprintf(__('Remaining queued source characters before filtering: %d.','ait-multilingual-translate'),$chars)).' ';
        /* translators: %s: estimated amount in US dollars. */
        if($p==='google_translate'){echo esc_html(sprintf(__('Gross estimate before credits: US$%s. Your provider determines the actual charge.','ait-multilingual-translate'),number_format_i18n($chars*20/1000000,4)));}
        echo '</p></details></section>';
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
