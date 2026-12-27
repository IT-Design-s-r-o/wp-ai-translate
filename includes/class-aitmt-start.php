<?php
/** Two-step guided translation. No external translation on setup or preview. */
defined('ABSPATH') || exit;

final class AITMT_Start {
    public static $limits=array();
    private static $scanning=false;
    public static function guided_scan() { return self::$scanning; }
    private static $linked=null;
    public static function linked($type,$options) {
        if (null!==self::$linked) { return self::$linked; }
        return !empty(AITMT_Scanner::selection($options)[$type]);
    }
    private static $active=array();

    public static function t($en,$ru,$ka='') {
        return AITMT_Front_Run::localized($en,$ru,$ka?:$en);
    }
    private static function key() { return 'aitmt_launch_'.get_current_user_id(); }
    private static function error($en,$ru) { return new WP_Error('aitmt_plan',self::t($en,$ru)); }

    /** IDs come only from the local translation table. Empty selections must never expand to all rows. */
    public static function condition($plan=null) {
        $plan=$plan??self::$active;
        if (!$plan) { return ''; }
        $ids=array_filter(array_map('absint',(array)($plan['ids']??array())));
        return $ids ? " AND context='html' AND id IN (".implode(',',$ids).')' : ' AND 1=0';
    }
    public static function enter($plan) {
        self::$active=$plan;
        AITMT_Popups::$enabled=!empty($plan['popups']);
        self::$linked=$plan['linked']??null;
        self::$limits=$plan['limits']??array();
    }
    public static function leave() { AITMT_Popups::$enabled=false; self::$scanning=false; self::$linked=null; self::$active=array(); self::$limits=array(); }
    public static function remaining($state) {
        $old=self::$active;
        if (!empty($state['plan'])) { self::enter($state['plan']); }
        try { return aitmt_fallback_queued_count(true,absint($state['front_run']??0)); }
        finally { self::enter($old); }
    }
    private static function signature() {
        $p=aitmt_fallback_active_provider();
        $o=aitmt_fallback_options();
        $keys=array('scanner_sources','scanner_exclusions','scanner_object_exclusions','draft_mode','auto_translate',
            'quota_daily_chars','quota_monthly_chars','quota_requests_per_day','quota_requests_per_minute','quota_tokens_per_minute',
            'max_segments_per_request','max_chars_per_request','estimated_cost_limit','translation_mode','custom_translation_instruction');
        return wp_hash(wp_json_encode(array(get_current_blog_id(),aitmt_admin_connection_signature($p),
            aitmt_fallback_source_language(),aitmt_fallback_queue_targets(),array_intersect_key($o,array_flip($keys)))));
    }
    public static function valid($plan) {
        return !empty($plan['ids']) && !empty($plan['signature']) && hash_equals($plan['signature'],self::signature())
            && (empty($plan['checked_home']) || $plan['checked_home']===AITMT_Front_Run::front())
            && (!$plan['front'] || AITMT_Front_Run::front()===$plan['front']);
    }

    /** Apply this cap in the same atomic write as the provider reservation, including retries. */
    public static function charge(&$state,$chars) {
        $plan=self::$active;
        if (empty($plan['run'])) { return true; }
        $usage=$state['guided']??array();
        $spent=(int)($usage[$plan['run']]??0);
        if ($spent+$chars>$plan['cap']) {
            return new WP_Error('aitmt_run_limit',self::t('Run limit reached. Review remaining work.','Достигнут лимит запуска. Пересчитайте остаток.','ლიმიტი ამოიწურა. გადაამოწმეთ ნაშთი.'));
        }
        $usage[$plan['run']]=$spent+$chars;
        $state['guided']=array_slice($usage,-10,null,true);
        return true;
    }
    public static function room() {
        if (empty(self::$active['run'])) { return null; }
        $plan=self::$active;
        return max(0,$plan['cap']-AITMT_Dispatch_Budget::spent($plan['provider'],$plan['run']));
    }

    /** Build a new quote using only authored fields. Audit samples and visitor HTML
     * are never submitted as sources. Restrict each hash to its missing languages. */
    private static function focused($mode,$report,$o,&$seen,&$routes,&$popup_count) {
        $all_dialogs='dialogs'===$mode;
        $needs=$report['needs']??array();
        $to=aitmt_fallback_queue_targets();
        $src=aitmt_fallback_source_language();
        $owners=$all_dialogs?array_map(static function($id){return 'popup:'.$id;},AITMT_Popups::ids()):array_keys($needs);
        $menus=array();
        $popup_count=0;
        global $wpdb;
        $collect=static function($buckets,$mask) use(&$seen,&$routes,$src,$to,$wpdb) {
            foreach ($buckets as $type=>$items) {
                if (aitmt_fallback_source_type_is_excluded($type)) { continue; }
                foreach ($items as $item) {
                    $hash=aitmt_fallback_translation_hash($item['text']);
                    $langs=null===$mask?$to:array_intersect($to,array_keys($mask[$hash]??array()));
                    foreach ($langs as $lang) {
                        if (isset($routes[$hash][$lang])) { continue; }
                        $seen[$hash]=true; $routes[$hash][$lang]=true;
                        aitmt_fallback_enqueue_translation($item['text'],$src,$lang,$type,$item['object_id'],$item['field_key'],true);
                        if ($wpdb->last_error) { return false; }
                    }
                }
            }
            return true;
        };
        foreach ($owners as $owner) {
            list($kind,$id)=explode(':',$owner);
            $id=absint($id);
            $mask=($all_dialogs || ('home_dialogs'===$mode && 'popup'===$kind))?null:$needs[$owner];
            $b=array();
            if ('popup'===$kind) {
                if (!AITMT_Popups::allowed($id,$o)) { continue; }
                ++$popup_count;
                $b['elementor_popup']=AITMT_Popups::units($id,$o);
            } else {
                if (!isset($report['rows'][$owner]) || !AITMT_Public_Coverage::identity($id,$kind,$o,true)) { continue; }
                if ('post'===$kind) {
                    if ($id!==$report['front']) {
                        $b=AITMT_Scanner::collect_post($id,$o);
                    } else {
                        foreach (AITMT_Front_Run::buckets($id,$o) as $batch) {
                            foreach (array('page','elementor','page_meta','menu') as $type) {
                                if (isset($batch[$type])) { $b[$type]=($b[$type]??array())+$batch[$type]; }
                            }
                        }
                    }
                } elseif ('term'===$kind) {
                    $term=get_term($id,'product_cat');
                    if (!$term || is_wp_error($term)) { continue; }
                    aitmt_fallback_add_scan_source_text($b,'taxonomy',$term->name,$id,'term_name');
                    aitmt_fallback_add_scan_source_html($b,'taxonomy',$term->description,$id,'term_description');
                }
                if (!empty(AITMT_Scanner::selection($o)['menus'])) {
                    foreach ($mask as $h=>$langs) { $menus[$h]=($menus[$h]??array())+$langs; }
                }
            }
            if (!$collect($b,$mask)) { return false; }
        }
        if ($menus && !$collect(array('menu'=>AITMT_Scanner::menu_items($o)),$menus)) { return false; }
        return true;
    }

    private static function eligible($seen,$front,$routes=null) {
        global $wpdb;
        $t=esc_sql(aitmt_fallback_translation_table_sql());
        if (!$t || !aitmt_fallback_translation_table_exists()) { return false; }
        $targets=array_values(aitmt_fallback_queue_targets());
        if (!$targets) { return array(); }
        $slots=implode(',',array_fill(0,count($targets),'%s'));
        $params=array_merge(array(aitmt_fallback_source_language()),$targets,
            array(absint($front),(int) AITMT_Popups::$enabled,absint($front)));
        $active_ids=array_fill_keys(array_map('absint',self::$active['ids']??array()),true);
        $ids=array(); $after=0; $options=aitmt_fallback_options();
        do {
            $rows=$wpdb->get_results($wpdb->prepare("SELECT id,source_hash,source_type,source_text,object_id,field_key,target_language
                FROM {$t} WHERE source_language=%s AND target_language IN ($slots)
                AND context='html' AND status IN ('queued','awaiting_review')
                AND (%d=0 OR (%d=1 AND source_type='elementor_popup') OR source_type='menu'
                     OR (object_id=%d AND source_type IN ('page','elementor','page_meta')))
                AND id>%d ORDER BY id LIMIT 400",array_merge($params,array($after))),ARRAY_A);
            if (!is_array($rows)||$wpdb->last_error) { return false; }
            $manifest=array();
            foreach ($rows as $row) {
                $after=(int)$row['id'];
                if (self::$active && !isset($active_ids[$after])) { continue; }
                if (isset($seen[$row['source_hash']]) && (null===$routes || isset($routes[$row['source_hash']][$row['target_language']]))
                    && AITMT_Scanner::queue_row_enabled($row,$options)
                    && AITMT_Scanner::matches_current_post_unit($row,$options,$manifest)) { $ids[]=$after; }
            }
        } while(count($rows)===400);
        return $ids;
    }
    private static function language_list() {
        $langs=aitmt_fallback_languages();
        foreach (aitmt_fallback_enabled_languages() as $code) {
            if (!isset($langs[$code])) { $langs[$code]=$langs[AITMT_Locales::base($code)]??$code; }
        }
        return $langs;
    }
    public static function prepare($input) {
        $o=aitmt_fallback_options();
        $focus=in_array($input['op']??'',array('gaps','home_dialogs','dialogs'),true)?$input['op']:'';
        $report=array();
        if ($focus) {
            if ('dialogs'!==$focus) {
                $report=get_option(AITMT_Coverage_Report::KEY,array());
                if (empty($report['done']) || ('gaps'===$focus && empty($report['needs'])) || !isset($report['stamp']) || $report['stamp']!==($input['stamp']??'')
                    || $report['sig']!==AITMT_Coverage_Report::signature($o)) {
                    return self::error('Repeat the public check.','Повторите проверку публичных страниц.');
                }
            }
            if ('home_dialogs'===$focus) {
                $home=AITMT_Front_Run::front();
                $key='post:'.$home;
                if (!$home || $home!==$report['front'] || empty($report['rows'][$key])) {
                    return self::error('Recheck the static homepage.','Повторите проверку главной страницы.');
                }
                // Preserve the per-language audit mask for the homepage. Popup units are
                // independently re-read from eligible published templates, including conditional ones.
                $report['needs']=array_intersect_key($report['needs']??array(),array($key=>true));
                foreach (AITMT_Popups::ids() as $id) { $report['needs']['popup:'.$id]=array(); }
            }
            $input=array('scope'=>'site','provider'=>aitmt_fallback_active_provider(),'source'=>aitmt_fallback_source_language(),
                'to'=>aitmt_fallback_queue_targets(),'budget'=>$input['budget']??'saved','draft'=>'1'===$o['draft_mode'],'popups'=>1);
        }
        $p=$input['provider']??'';
        $src=$input['source']??'';
        $langs=self::language_list();
        $to=array();
        foreach ((array)($input['to']??array()) as $code) {
            if (is_string($code) && isset($langs[$code]) && $code!==$src) { $to[$code]=$code; }
        }
        if (!is_string($src)||!isset($langs[$src])||!$to) {
            return self::error('Choose the original and at least one different language.','Выберите оригинал и хотя бы один другой язык.');
        }
        if (!is_string($p)||!isset(aitmt_fallback_provider_catalog()[$p])) { return self::error('Select a provider.','Выберите сервис перевода.'); }
        foreach ($to as $code) {
            if (in_array($p,array('google_translate','mymemory','yandex_translate'),true) && AITMT_Locales::base($code)===AITMT_Locales::base($src)) {
                return self::error('This provider needs two different base languages.','Сервису нужны разные языки, а не региональные варианты одного языка.');
            }
        }
        $schema=aitmt_fallback_provider_fields_schema()[$p]['fields'];
        $fields=$input['credentials'][$p]??array();
        foreach ($schema as $k=>$spec) {
            if (!isset($fields[$k]) || !is_string($fields[$k])) { continue; }
            $value=sanitize_text_field($fields[$k]);
            if ('secret'===$spec['type'] && ''===$value) { continue; }
            if ('select'===$spec['type'] && !isset($spec['choices'][$value])) { continue; }
            if ('contact'===$spec['type'] && $value && !is_email($value)) { return self::error('Check your email.','Проверьте адрес электронной почты.'); }
            $o[$k]=$value;
        }
        if ('mymemory'!==$p && empty($o[$p.'_api_key']) && !aitmt_fallback_provider_key($p)) {
            return self::error('Enter the API key for this provider.','Введите API-ключ выбранного сервиса.');
        }
        if ('yandexgpt'===$p && empty($o['yandexgpt_folder_id'])) { return self::error('Enter Folder ID.','Введите Folder ID.'); }
        $front='front'===($input['scope']??'') ? AITMT_Front_Run::front() : 0;
        if (!$front && 'site'!==($input['scope']??'')) { return self::error('Refresh the homepage selection.','Обновите выбор главной страницы.'); }
        $mode=$input['budget']??'saved';
        $limits=array();
        if ('google'===$mode && 'google_translate'===$p) {
            $limits=aitmt_fallback_safety_presets()['google_free'];
        } elseif ('custom'===$mode) {
            foreach (array('quota_daily_chars'=>100000000,'quota_monthly_chars'=>100000000,'quota_requests_per_day'=>1000000,
                'quota_requests_per_minute'=>1000,'max_segments_per_request'=>100,'max_chars_per_request'=>30000) as $k=>$max) {
                $v=$input['limits'][$k]??'';
                if (!is_scalar($v) || !preg_match('/^[1-9][0-9]{0,8}$/D',(string)$v) || (int)$v>$max) {
                    return self::error('Enter positive limits within the indicated ranges.','Проверьте лимиты. Нужны положительные числа в указанном диапазоне.');
                }
                $limits[$k]=(int)$v;
            }
            if ('google_translate'===$p) { $limits['estimated_cost_limit']=round(aitmt_fallback_google_translation_cost_estimate($limits['max_chars_per_request']),6); }
        } elseif ('saved'!==$mode) { return self::error('Check the selected limit profile.','Проверьте профиль лимитов.'); }
        if (!$front && isset($input['sources_set'])) {
            $o['scanner_sources']=AITMT_Scanner::sanitize((array)($input['sources']??array()));
            if (empty($input['popups']) && !array_filter($o['scanner_sources'])) { return self::error('Select content to scan.','Укажите, что сканировать.'); }
        }
        $o['provider']=$p;
        if ('custom'===$mode && 'mymemory'===$p) { $limits['max_segments_per_request']=1; }
        $o['source_language']=$src;
        $o['enabled_languages']=array_merge(array($src),array_values($to));
        if (!in_array($o['default_frontend_language'],$o['enabled_languages'],true)) { $o['default_frontend_language']=''; }
        $o['draft_mode']=empty($input['draft'])?'0':'1';
        $lock=aitmt_fallback_acquire_queue_lock('guided_scan');
        if (is_wp_error($lock)) { return $lock; }
        try {
            $w=aitmt_fallback_worker_state();
            if ('running'===$w['status'] || ($focus && 0===strpos($w['status'],'waiting_for_'))) { return self::error('Pause the active translation before a new scan.','Сначала приостановите текущий перевод.'); }
            $w['status']='preview'; $w['approved_run']=false;
            unset($w['plan'],$w['front_run'],$w['retry_at']);
            $w['run_id']=wp_generate_uuid4(); $w['last_message']=self::t('Review the estimate.','Проверьте расчёт.');
            update_option('aitmt_worker_state',$w,false);
            wp_clear_scheduled_hook('aitmt_fallback_worker_event');
            delete_transient('aitmt_local_quota_wake');
            $changed=$src!==aitmt_fallback_source_language() || array_diff($to,aitmt_fallback_queue_targets()) || array_diff(aitmt_fallback_queue_targets(),$to);
            if (!$focus) { update_option('aitmt_options',$o,false); }
            $saved=aitmt_fallback_options();
            if ($p!==aitmt_fallback_active_provider() || $src!==aitmt_fallback_source_language() || array_diff($to,aitmt_fallback_queue_targets()) || array_diff(aitmt_fallback_queue_targets(),$to)
                || ('mymemory'!==$p && !aitmt_fallback_provider_key($p)) || $o['draft_mode']!==$saved['draft_mode']) {
                return self::error('Check the saved settings.','Не удалось сохранить настройки. Проверьте языки и ключ.');
            }
            if ($changed) { aitmt_fallback_register_rewrites(); flush_rewrite_rules(false); }
            delete_option('aitmt_onboarding_pending');
            update_option('aitmt_onboarding_completed','1',false);
            $linked=$front && isset($input['has_linked']) ? !empty($input['linked']) : null;
            self::$linked=$linked;
            self::$scanning=true;
            AITMT_Popups::$enabled=!empty($input['popups']);
            $seen=array(); $routes=null;
            if ($focus) {
                $routes=array();
                $popup_count=0;
                AITMT_Popups::$enabled=false;
                self::$linked=true;
                $result=array('ok'=>self::focused($focus,$report,$saved,$seen,$routes,$popup_count));
                AITMT_Popups::$enabled=$popup_count>0;
                $linked=true;
            } else {
                $popup_count=AITMT_Popups::$enabled?count(array_filter(AITMT_Popups::ids(),static function($id) use($saved){return AITMT_Popups::allowed($id,$saved);})):0;
                $result=aitmt_fallback_scan_site($front,$seen);
            }
            $ids=self::eligible($seen,$front,$routes);
            if (false===$ids || empty($result['ok']) || !empty($result['db_error'])) {
                return self::error('Scan incomplete. Check database diagnostics.','Сканирование не завершено. Проверьте диагностику базы данных.');
            }
            $plan=array('checked_home'=>'home_dialogs'===$focus?$home:0,'quote_version'=>AITMT_VERSION,'popups'=>AITMT_Popups::$enabled,'popup_count'=>$popup_count,'focus'=>$focus,'linked'=>$linked,'ticket'=>$w['run_id'],'draft'=>$o['draft_mode'],'run'=>wp_generate_uuid4(),'ids'=>$ids,'front'=>$front,'provider'=>$p,'mode'=>$mode,
                'limits'=>$limits,'signature'=>self::signature(),'found'=>count($seen),'languages'=>array_values($to));
            self::enter($plan);
            $q=AITMT_Review::estimate(false,$front);
            if (count($ids)!==$q['queued']) { return self::error('Queue changed. Recalculate.','Очередь изменилась. Повторите расчёт.'); }
            if ('gaps'===$focus) {
                $wanted=array();
                foreach ($report['needs'] as $group) {
                    foreach ($group as $hash=>$langs) { $wanted[$hash]=($wanted[$hash]??array())+$langs; }
                }
                $plan['unmatched']=max(0,array_sum(array_map('count',$wanted))-$q['queued']);
            }
            $plan['snapshot']=$q['snapshot'];
            $plan['cap']=$q['characters'];
            $plan['estimate']=$q;
            return $plan;
        } finally { self::leave(); aitmt_fallback_release_queue_lock($lock); }
    }

    private static function preview_error($plan,$run) {
        if (!$plan || ($plan['quote_version']??'')!==AITMT_VERSION || !is_string($run) || !hash_equals($plan['run'],$run) || !self::valid($plan) || empty($plan['snapshot'])
            || ($plan['ticket']??'')!==(get_option('aitmt_worker_state',array())['run_id']??'') || 'preview'!==(get_option('aitmt_worker_state',array())['status']??'')) {
            return self::error('Recalculate the estimate.','Расчёт устарел. Повторите сканирование.');
        }
        return null;
    }

    /** Only reprice an unchanged Google selection. No provider, queue edits or approval. */
    public static function fit_daily($plan,$run) {
        $lock=aitmt_fallback_acquire_queue_lock('guided_daily_preview');
        if (is_wp_error($lock)) { return $lock; }
        try {
            $error=self::preview_error($plan,$run);
            if ($error) { return $error; }
            $fail=self::error('Estimate changed. Check the current limits and jobs.','Расчёт изменился. Проверьте лимиты и задания ещё раз.');
            if ($plan['provider']!=='google_translate' || $plan['mode']!=='saved' || !empty($plan['limits'])) { return $fail; }
            self::enter($plan);
            $q=AITMT_Review::estimate(false,$plan['front']);
            if (!hash_equals($plan['snapshot'],$q['snapshot']) || $q['characters']!==$plan['cap'] ||
                $q['queued']!==count($plan['ids']) || $q['unknown_queued'] || $q['technical_queued']) { return $fail; }
            $o=aitmt_fallback_options();
            $day=aitmt_fallback_provider_chars_used($plan['provider'],gmdate('Ymd'))+$q['characters'];
            $month=aitmt_fallback_provider_chars_used($plan['provider'],gmdate('Ym'))+$q['characters'];
            if (!$o['quota_daily_chars'] || $day<=$o['quota_daily_chars'] || $day>100000000 ||
                ($o['quota_monthly_chars'] && $month>$o['quota_monthly_chars']) ||
                ($o['quota_requests_per_day'] && AITMT_Dispatch_Budget::requests_today($plan['provider'])+self::minimum_requests($q,$o,$plan['provider'])>$o['quota_requests_per_day'])) {
                return $fail;
            }
            $plan['limits']=array('quota_daily_chars'=>$day);
            $plan['fit_daily']=true;
            $plan['run']=wp_generate_uuid4();
            self::enter($plan);
            $updated=AITMT_Review::estimate(false,$plan['front']);
            if (empty($updated['snapshot']) || $updated['unknown_queued'] || $updated['technical_queued']
                || $updated['characters']!==$plan['cap'] || $updated['queued']!==$q['queued'] || $updated['held']!==$q['held']) { return $fail; }
            $plan['estimate']=$updated;
            $plan['snapshot']=$updated['snapshot'];
            return $plan;
        } finally { self::leave(); aitmt_fallback_release_queue_lock($lock); }
    }

    public static function launch($plan,$run) {
        $error=self::preview_error($plan,$run);
        if ($error) { return $error; }
        self::enter($plan);
        try {
            $sig=$plan['snapshot'];
            unset($plan['snapshot'],$plan['estimate']);
            return AITMT_Review::approve($sig,$plan['front'],$plan);
        } finally { self::leave(); }
    }
    /** A second approval covers only the still-queued IDs from the stopped plan. */
    public static function requote($run) {
        global $wpdb;
        $lock=aitmt_fallback_acquire_queue_lock('guided_requote');
        if (is_wp_error($lock)) { return $lock; }
        try {
            $w=aitmt_fallback_worker_state();
            $plan=$w['plan']??array();
            $retry=self::error('Selection changed. Scan again.','Состав очереди изменился. Повторите сканирование.');
            if ($w['status']!=='run_limit' || !is_string($run) || empty($plan['run'])
                || !hash_equals($plan['run'],$run) || !self::valid($plan)) { return $retry; }
            self::enter($plan);
            $t=esc_sql(aitmt_fallback_translation_table_sql());
            $where=aitmt_fallback_queue_language_sql().AITMT_Front_Run::condition($plan['front']);
            if (!$t) { return $retry; }
            $rows=$wpdb->get_results("SELECT id,source_hash,source_type,object_id,field_key,source_text,target_language
                FROM {$t} WHERE {$where} AND status='queued' ORDER BY id",ARRAY_A);
            if (!$rows || $wpdb->last_error) { return $retry; }
            $o=aitmt_fallback_options();$manifest=array();
            foreach ($rows as $row) {
                if (!AITMT_Scanner::queue_row_enabled($row,$o) || !AITMT_Scanner::matches_current_post_unit($row,$o,$manifest)) { return $retry; }
            }
            $plan['ids']=array_map('intval',array_column($rows,'id'));
            $plan['found']=count(array_unique(array_column($rows,'source_hash')));
            $plan['remainder']=true;
            $plan['quote_version']=AITMT_VERSION;
            $plan['run']=wp_generate_uuid4();
            $plan['ticket']=wp_generate_uuid4();
            self::enter($plan);
            $q=AITMT_Review::estimate(false,$plan['front']);
            if (empty($q['snapshot']) || $q['queued']!==count($rows)) { return $retry; }
            $plan['snapshot']=$q['snapshot'];
            $plan['cap']=$q['characters'];
            $plan['estimate']=$q;
            $w['status']='preview'; $w['approved_run']=false;$w['run_id']=$plan['ticket'];
            $w['last_error_code']=''; $w['last_message']=self::t('Review the estimate.','Проверьте расчёт.');
            unset($w['plan'],$w['front_run'],$w['retry_at']);
            if (!update_option('aitmt_worker_state',$w,false)) { return $retry; }
            wp_clear_scheduled_hook('aitmt_fallback_worker_event');
            return $plan;
        } finally { self::leave();aitmt_fallback_release_queue_lock($lock); }
    }
    public static function handle() {
        if (!current_user_can('manage_options')) { wp_die('', '',array('response'=>403)); }
        check_admin_referer('aitmt_plan');
        $input=wp_unslash($_POST);
        $key=self::key();
        $page=array();
        $op=$input['op']??'';
        if (in_array($op,array('scan','remainder','dialogs','gaps','home_dialogs'),true)) {
            delete_transient($key);
            $result=$op==='remainder'?self::requote($input['run']??''):self::prepare($input);
            if (!is_wp_error($result)) {
                if (set_transient($key,$result,1800)) { $page['estimate']=$result['run']; }
                else { $result=self::error('Cannot save estimate.','Не удалось сохранить расчёт.'); }
            }
        } elseif ($op==='fit_daily' || $op==='start') {
            $plan=get_transient($key);
            $run=$input['run']??'';
            if ($op==='fit_daily') {
                $result=self::fit_daily($plan,$run);
                if (!is_wp_error($result)) {
                    if (set_transient($key,$result,1800)) { $page['estimate']=$result['run']; }
                    else { $result=self::error('Cannot save estimate.','Не удалось сохранить расчёт.'); }
                }
            } else {
                $result=self::launch($plan,$run);
                if (!is_wp_error($result)) { delete_transient($key); }
            }
        } else { wp_die('', '',array('response'=>400)); }
        if (is_wp_error($result)) { set_transient($key.'_error',$result->get_error_message(),120); }
        wp_safe_redirect(AITMT_Workspace::url('',$page,'aitmt-start'));
        exit;
    }

    private static function form($op) {
        echo '<form class="as-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        // Each form uses the same nonce action. Avoid duplicate DOM IDs.
        echo '<input type="hidden" name="_wpnonce" value="'.esc_attr(wp_create_nonce('aitmt_plan')).'">';
        echo '<input type="hidden" name="action" value="aitmt_plan"><input type="hidden" name="op" value="'.esc_attr($op).'">';
    }
    private static function metric($label,$value) {
        echo '<div><strong>'.esc_html($value).'</strong><span>'.esc_html($label).'</span></div>';
    }
    private static function actions($w) {
        $pause='running'===$w['status'] || 0===strpos($w['status'],'waiting_for_');
        if (!$pause && 'paused'!==$w['status']) { return; }
        echo '<form class="as-control" action="'.esc_url(admin_url('admin-post.php')).'" method="post">';
        wp_nonce_field('aitmt_worker_control');
        echo '<input type="hidden" name="action" value="aitmt_worker_control"><input type="hidden" name="guided" value="1">';
        if ($pause || (!empty($w['plan']) && self::valid($w['plan']))) {
            echo '<button class="button" name="operation" value="'.($pause?'pause':'resume').'">'.esc_html($pause?__('Pause','ait-multilingual-translate'):__('Resume','ait-multilingual-translate')).'</button>';
        }
        echo '</form>';
    }
    public static function progress($w) {
        $plan=$w['plan'];
        $spent=AITMT_Dispatch_Budget::spent($plan['provider'],$plan['run']);
        echo '<div class="as-metrics">';
        self::metric(self::t('Translated','Переведено','თარგმნილია'),$w['processed']);
        self::metric(self::t('Remaining','Осталось','დარჩენილია'),$w['remaining']);
        self::metric(self::t('Skipped','Пропущено','გამოტოვებულია'),$w['skipped']);
        self::metric(self::t('Check','Проверить','შესამოწმებელი'),$w['failed']+($w['review']??0));
        self::metric(self::t('Run characters','Символы запуска','სიმბოლოები'),number_format_i18n($spent).' / '.number_format_i18n($plan['cap']));
        echo '</div>';
        if ('run_limit'===$w['status'] && $w['remaining']) {
            echo '<form class="as-requote" method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
            wp_nonce_field('aitmt_plan','_wpnonce',false);
            echo '<input type="hidden" name="action" value="aitmt_plan"><input type="hidden" name="op" value="remainder">';
            echo '<input type="hidden" name="run" value="'.esc_attr($plan['run']).'"><button class="button button-primary" type="submit">'.esc_html(self::t('Review remaining texts','Пересчитать остаток','ნაშთის გამოთვლა')).' →</button></form>';
        }
        if ('completed'===$w['status']) {
            if ($w['skipped'] || $w['failed'] || !empty($w['review'])) {
                echo '<p class="aq-warning">'.esc_html(self::t('Some jobs were skipped or need review.','Часть строк пропущена или требует проверки.','ზოგი ტექსტი შესამოწმებელია.')).' <a href="'.esc_url(AITMT_Workspace::url('scanner')).'">'.esc_html__('Scanner and Queue','ait-multilingual-translate').' →</a></p>';
            }
            if ('1'===($plan['draft']??'0')) {
                echo '<a href="'.esc_url(AITMT_Workspace::editor('','draft')).'">'.esc_html__('Review drafts','ait-multilingual-translate').' →</a>';
            } else {
                foreach ($plan['languages'] as $lang) {
                    echo '<a class="button" href="'.esc_url(aitmt_fallback_apply_language_to_url(home_url('/'),$lang)).'" target="_blank" rel="noopener noreferrer">'.esc_html(strtoupper($lang)).' ↗</a> ';
                }
            }
        }
        if ('paused'===$w['status']) { echo '<p>'.esc_html($w['last_message']).'</p>'; }
    }

    public static function render($worker) {
        $key=self::key();
        $err=get_transient($key.'_error');
        $plan=get_transient($key);
        $open=$err || isset($_GET['edit']) || ('preview'===$worker['status'] && $plan) || in_array($worker['status'],array('running','run_limit','paused'),true) || 0===strpos($worker['status'],'waiting_for_') || !aitmt_fallback_queue_targets();
        echo '<div id="aitmt-start" data-ac-view data-open="'.(int)$open.'">';
        if ($err) { echo '<p role="alert" class="as-warning">'.esc_html($err).'</p>'; delete_transient($key.'_error'); }
        if ('preview'===$worker['status'] && $plan && ($plan['quote_version']??'')!==AITMT_VERSION) {
            if (!empty($plan['focus']) && !isset($_GET['edit'])) {
                echo '<p class="as-warning">'.esc_html(self::t('Update complete. Recalculate the selected texts before starting.',
                    'После обновления повторите расчёт выбранных текстов. Перевод ещё не запущен.',
                    'განახლების შემდეგ ხელახლა გამოთვალეთ შერჩეული ტექსტები.')).' <a href="'.esc_url(AITMT_Workspace::url('',array(),'aitmt-coverage')).'">'.esc_html(self::t('Back to selection','Вернуться к выбору','არჩევა')).' →</a></p>';
                echo '<a href="'.esc_url(AITMT_Workspace::url('',array('edit'=>1),'aitmt-start')).'">'.esc_html(self::t('New translation','Новый перевод','ახალი თარგმანი')).'</a></div>';
                return;
            }
            echo '<p role="alert" class="as-warning">'.esc_html(self::t('Recalculate after the update. No translation has started.','После обновления повторите расчёт. Перевод не запущен.','განახლების შემდეგ ხელახლა გამოთვალეთ.')).'</p>';
            $plan=false;
        }
        if ('preview'===$worker['status'] && $plan && !isset($_GET['edit']) && ($plan['ticket']??null)===$worker['run_id']) {
            self::quote($plan);
        } else {
            $busy='running'===$worker['status'];
            if (!empty($worker['plan']) || $busy || 0===strpos($worker['status'],'waiting_for_')) {
                $legacy_wait=!$busy && empty($worker['plan']);
                if ($legacy_wait) {
                    echo '<details><summary>'.esc_html(self::t('Previous queue on hold','Предыдущая очередь ожидает продолжения','წინა რიგი შეჩერებულია')).'</summary>';
                }
                AITMT_Live::mount();
                self::actions($worker);
                if ($legacy_wait) { echo '</details>'; }
            }
            if (!$busy) { self::setup($worker); }
            else { echo '<a class="as-return" href="'.esc_url(AITMT_Workspace::url()).'">'.esc_html(self::t('Refresh or start another translation','Обновить и перейти к следующему переводу','განახლება')).' →</a>'; }
        }
        echo '</div>';
    }
    private static function minimum_requests($q,$o,$p) {
        $batch=aitmt_fallback_provider_batch_limit($p,$o['max_segments_per_request']);
        $min_requests=0;
        foreach ($q['chars_by_language'] as $route) {
            $min_requests+=(int)max(ceil($route['jobs']/max(1,$batch)),
                empty($o['max_chars_per_request'])?0:ceil($route['characters']/$o['max_chars_per_request']));
        }
        return $min_requests;
    }
    private static function quote($plan) {
        $q=$plan['estimate']; $o=array_replace(aitmt_fallback_options(),$plan['limits']);
        $p=$plan['provider']; $f=$plan['front']; $n=$q['characters'];
        $langs=self::language_list();
        $edit=AITMT_Workspace::url('',array('edit'=>1),'aitmt-start');
        $focus=$plan['focus']??'';
        if ($focus) { $edit=AITMT_Workspace::url('',array(),'aitmt-coverage'); }
        $name='dialogs'===$focus?self::t('Elementor popups only','Только окна Elementor','მხოლოდ Elementor ფანჯრები'):
            ('gaps'===$focus?self::t('Missing public texts','Пропуски на проверенных страницах и в окнах','გამოტოვებული ტექსტები'):'');
        if ('home_dialogs'===$focus) { $name=self::t('Homepage gaps and published Elementor popups','Пропуски на главной и опубликованные окна Elementor','მთავარი გვერდის გამოტოვებები და Elementor-ის ფანჯრები'); }
        $ready=!empty($q['snapshot']) && !$q['unknown_queued'] && !$q['technical_queued'] && self::valid($plan);
        ?>
        <section class="as-card">
        <div class="as-top"><h2><?php echo esc_html(self::t('Check and start','Проверить и запустить','შემოწმება და დაწყება')); ?></h2>
        <a href="<?php echo esc_url($edit); ?>">← <?php echo esc_html(self::t('Change selection','Изменить выбор','შეცვლა')); ?></a></div>
        <p><?php echo esc_html(aitmt_fallback_provider_label($p).' · '.($name?:($f?self::t('Homepage and menus','Главная и меню','მთავარი და მენიუები'):self::t('Selected site content','Выбранные материалы сайта','არჩეული მასალები'))).' · '.('1'===$o['draft_mode']?self::t('Drafts','Черновики','მონახაზები'):self::t('Auto-publish','Автопубликация','ავტოგამოქვეყნება'))); ?></p>
        <div class="as-metrics"><?php
        self::metric(self::t('Texts found','Найдено текстов','ნაპოვნი ტექსტები'),number_format_i18n($plan['found']));
        self::metric(self::t('Jobs in this run','Заданий в этом запуске','დავალებები ამ გაშვებაში'),number_format_i18n($q['queued']));
        self::metric(self::t('All target languages, characters','Символов на все языки','სიმბოლოები ყველა ენაზე'),number_format_i18n($n));
        if ('google_translate'===$p) { self::metric(self::t('Before Google credits','До вычета кредита Google','Google-ის კრედიტამდე'),'US$ '.number_format_i18n($q['google_cost'],4)); }
        ?></div>
        <?php if ($q['queued'] && $ready) {
            $held=absint($q['held']);
            echo '<p class="as-note">'.esc_html(self::t('Selected from queue','Из очереди','რიგიდან').' · '.number_format_i18n($q['queued']-$held)
                .' · '.self::t('Pending approval','Ждут подтверждения','დასადასტურებელი').' · '.number_format_i18n($held)
                .'. '.self::t('Only these jobs are included.','В запуск войдут только эти задания.','გაშვება მოიცავს მხოლოდ ამ დავალებებს.')).'</p>';
        }
        if ($f && AITMT_Front_Run::discovery_note($f)) { echo '<p class="as-note">'.esc_html(AITMT_Front_Run::discovery_note($f)).'</p>'; }
        if (!empty($plan['remainder'])) {
            echo '<p>'.esc_html(self::t('Only pending jobs from the previous run. New pages and popups require a new scan.','Только оставшиеся задания прошлого запуска. Для новых страниц и окон нужен новый расчёт.','მხოლოდ წინა გაშვების დარჩენილი დავალებები.')).'</p>';
        } elseif (!empty($plan['popups'])) {
            echo '<p>'.esc_html(self::t('Published Elementor popups selected','Выбрано опубликованных окон Elementor','არჩეული Elementor ფანჯრები').' · '.absint($plan['popup_count'])).'</p>';
        }
        if ($focus) {
            echo '<p class="as-note">'.esc_html(self::t('A job is one source text per language. Drafts and manual entries are kept. Recheck after completion.',
                'Одно задание — один уникальный текст на язык. Сохраняем черновики и ручные правки. После перевода проверьте результат.','თითო ტექსტი ერთხელ ითარგმნება თითო ენაზე.')).'</p>';
        }
        if (!empty($plan['unmatched'])) {
            echo '<p class="as-note">'.esc_html(self::t('Not sent (already saved, unavailable or not found in the selected sources)','Вне расчёта (уже сохранены, недоступны или отсутствуют в выбранных источниках)','გამოთვლის მიღმა').' · '.absint($plan['unmatched'])).'</p>';
        }
        if (!$q['queued']) {
            echo '<p>'.esc_html(self::t('No new jobs for the selected content. Check saved translations, drafts and exclusions.','Новых заданий нет. Проверьте готовые переводы, черновики и исключения.','ახალი დავალებები არ არის.')).' <a href="'.esc_url(AITMT_Workspace::editor()).'">'.esc_html__('Translations','ait-multilingual-translate').' →</a></p></section>';
            return;
        }
        if (!$ready) {
            echo '<p class="as-warning">'.esc_html(self::t('Check the queue or recalculate.','Нужно проверить очередь или повторить расчёт.','შეამოწმეთ რიგი.')).' <a href="'.esc_url(AITMT_Workspace::url('scanner')).'">'.esc_html__('Scanner','ait-multilingual-translate').' →</a></p></section>';
            return;
        }
        echo '<div class="as-routes">';
        foreach ($q['chars_by_language'] as $lang=>$v) {
            echo '<div><span data-au-language="'.esc_attr($lang).'">'.esc_html($langs[$lang]??$lang).'</span> · '.esc_html(self::t('Jobs','Заданий','დავალებები').' '.number_format_i18n($v['jobs']).' · '.number_format_i18n($v['characters']).' '.self::t('chars','симв.','სიმბ.')).'</div>';
        }
        echo '</div>';
        if (!empty($q['replacements'])) {
            echo '<details class="as-warning"><summary>'.esc_html(self::t('Machine results flagged for replacement','Машинные переводы на замену','შესაცვლელი თარგმანები').' · '.$q['replacements']).'</summary>';
            foreach ($q['replacement_examples']??array() as $row) {
                $link=add_query_arg('matrix_search',$row['hash'],AITMT_Workspace::editor($row['lang']));
                echo '<p><a href="'.esc_url($link).'">'.esc_html(strtoupper($row['lang']).' · '.$row['sample']).'</a></p>';
            }
            echo '</details>';
        }
        $batch=aitmt_fallback_provider_batch_limit($p,$o['max_segments_per_request']);
        $min_requests=self::minimum_requests($q,$o,$p);
        $short=0; $other_low=false; $daily_target=0;
        if (!empty($plan['fit_daily'])) {
            echo '<p class="as-note as-adjusted">'.esc_html(self::t('Temporary daily limit for this run only. Saved settings and the monthly limit are unchanged. No translation started.',
                'Суточный лимит изменён только для этого запуска. Настройки сайта и месячный лимит сохранены. Перевод ещё не запущен.',
                'დღიური ლიმიტი შეიცვალა მხოლოდ ამ გაშვებისთვის. თარგმანი ჯერ არ დაწყებულა.')).'</p>';
        }
        $warn=false;
        echo '<h3>'.esc_html(self::t('Limits for this run','Лимиты этого запуска','ლიმიტები')).'</h3>';
        foreach (array('quota_daily_chars'=>'Ymd','quota_monthly_chars'=>'Ym','quota_requests_per_day'=>'') as $k=>$period) {
            $cap=(int)$o[$k];
            $used=$period?aitmt_fallback_provider_chars_used($p,gmdate($period)):AITMT_Dispatch_Budget::requests_today($p);
            $left=$cap?max(0,$cap-$used):null;
            $low=$cap && $left<($period?$n:$min_requests);
            $warn=$warn||$low;
            if ($low && $period==='Ymd') { $short=$n-$left; $daily_target=$used+$n; }
            elseif ($low) { $other_low=true; }
            $label='Ym'===$period?self::t('Characters this month','Символы за месяц','სიმბოლოები თვეში'):($period?self::t('Characters today','Символы за сутки','სიმბოლოები დღეში'):self::t('Requests today','Запросы за сутки','მოთხოვნები დღეში'));
            echo '<div class="as-row'.($low?' as-low':'').'"><span>'.esc_html($label).'</span><b>'.esc_html(self::t('Left','Осталось','დარჩა').' '.($cap?number_format_i18n($left).' / '.number_format_i18n($cap):'∞')).'</b></div>';
        }
        echo '<p>'.esc_html(self::t('Minimum requests','Минимум запросов','მინიმალური მოთხოვნები').' · '.$min_requests.'   /   '.self::t('Texts per request','Строк в запросе','ტექსტი მოთხოვნაში').' · '.$batch.'   /   '.self::t('Requests per minute','Запросов в минуту','მოთხოვნები წუთში').' · '.(AITMT_Pace::rpm($p,$o)?:'∞')).'</p>';
        if ($warn) {
            echo '<div class="as-warning">';
            if ($short) {
                echo '<strong>'.esc_html(self::t('Daily character shortfall','Не хватает символов на сегодня','დღეს აკლია სიმბოლოები').' · '.number_format_i18n($short)).'</strong>';
            }
            echo '<p>'.esc_html(self::t('At these limits the queue will pause until the limit resets.',
                'С текущими лимитами очередь приостановится до обновления квоты.',
                'რიგი შეჩერდება ლიმიტის განახლებამდე.')).' <a href="'.esc_url($edit).'">'.esc_html(self::t('Change selection','Изменить выбор','შეცვლა')).' →</a></p>';
            if ($short && !$other_low && $daily_target<=100000000 && $p==='google_translate' && $plan['mode']==='saved' && empty($plan['limits'])) {
                self::form('fit_daily');
                echo '<input type="hidden" name="run" value="'.esc_attr($plan['run']).'">';
                echo '<button class="button" type="submit">'.esc_html(self::t('Recalculate with a daily limit of','Пересчитать с суточным лимитом','ახალი დღიური ლიმიტი').' '.number_format_i18n($daily_target)).'</button>';
                echo '<span>'.esc_html(self::t('This run only. No texts will be sent.','Только для этого запуска. Тексты не отправятся.','მხოლოდ ამ გაშვებისთვის. ტექსტები არ გაიგზავნება.')).'</span></form>';
            }
            echo '</div>';
        }
        if ('google_translate'===$p) {
            echo '<p>'.esc_html(self::t('AIT cannot see your remaining Google credit. Check the billing account before starting.','AIT не видит остаток бесплатного кредита Google. Проверьте его перед запуском.','შეამოწმეთ დარჩენილი კრედიტი Google-ში.')).' <a href="https://console.cloud.google.com/billing" target="_blank" rel="noopener noreferrer">Google Cloud ↗</a></p>';
        } else {
            echo '<p>'.esc_html(self::t('Your provider may charge according to your plan.','Стоимость зависит от тарифа сервиса.','ფასი დამოკიდებულია ტარიფზე.')).'</p>';
        }
        if ('1'!==$o['auto_translate']) { echo '<p class="as-warning">'.esc_html(self::t('Public translation display is disabled in Settings.','Показ переводов посетителям выключен в настройках.','თარგმანების ჩვენება გამორთულია.')).'</p>'; }
        self::form('start'); ?>
        <input type="hidden" name="run" value="<?php echo esc_attr($plan['run']); ?>">
        <p><?php echo esc_html(self::t('Starting sends the selected texts to the provider. AIT stops at this character count, including retries.','При запуске выбранные тексты уйдут в сервис перевода. AIT ограничит расход указанным числом символов, включая повторы.','არჩეული ტექსტები გადაეცემა პროვაიდერს. ლიმიტი მოიცავს განმეორებებს.')); ?></p>
        <button class="as-primary" type="submit"><?php echo esc_html($warn?self::t('Start with a quota pause','Запустить с паузой по лимиту','დაწყება ლიმიტით'):self::t('Start translation','Запустить перевод','თარგმნის დაწყება')); ?> →</button>
        </form></section>
        <?php
    }
    private static function setup($w) {
        $o=aitmt_fallback_options();
        $p=aitmt_fallback_active_provider();
        $src=aitmt_fallback_source_language();
        $targets=aitmt_fallback_queue_targets();
        $langs=self::language_list();
        $front=AITMT_Front_Run::front();
        $saved=get_transient(self::key());
        if (($saved['provider']??'')!==$p) { $saved=array(); }
        if (!empty($saved['focus'])) { $saved=array(); }
        $use_front=$front && (!$saved || !empty($saved['front']));
        $budget=$saved['mode']??('google_translate'===$p?'google':'saved');
        $sources=AITMT_Scanner::selection($o);
        $custom=array_replace($o,$saved['limits']??array());
        $defaults=aitmt_fallback_safety_presets()['google_free'];
        ?>
        <section class="as-card" id="aitmt-calculate">
        <div class="as-top"><h2><?php echo esc_html(self::t('Translate website','Перевести сайт','საიტის თარგმნა')); ?></h2>
        <a href="<?php echo esc_url(AITMT_Workspace::url('onboarding',array('advanced'=>1))); ?>"><?php echo esc_html(self::t('Advanced wizard','Расширенный мастер','გაფართოებული პარამეტრები')); ?> ↗</a></div>
        <?php self::form('scan'); ?>
        <div class="as-grid">
        <section><h3><b>1</b><?php echo esc_html(self::t('Content and languages','Материалы и языки','მასალები და ენები')); ?></h3>
        <label><?php echo esc_html(self::t('What to translate','Что перевести','რა ვთარგმნოთ')); ?>
        <select name="scope">
        <?php if ($front) : ?><option value="front" <?php selected($use_front); ?>><?php echo esc_html(self::t('Homepage and menus','Главная и меню','მთავარი და მენიუები')); ?></option><?php endif; ?>
        <option value="site" <?php selected(!$use_front); ?>><?php echo esc_html(self::t('Website · selected sources','Весь сайт · выбранные материалы','საიტი · არჩეული წყაროები')); ?></option>
        </select></label>
        <details data-site><summary><?php echo esc_html(self::t('Choose content','Выбрать материалы','მასალების არჩევა')); ?></summary>
        <input type="hidden" name="sources_set" value="1">
        <?php foreach (AITMT_Scanner::catalog() as $item) {
            $k=$item['key']; $on=!empty($sources[$k]);
            if (!$item['count'] && !$on && !in_array($k,array('pages','posts','menus','elementor_pages','widgets','seo_title','seo_description'),true)) { continue; }
            echo '<label class="as-check"><input type="checkbox" name="sources['.esc_attr($k).']" value="1" '.checked($on,true,false).'>'.esc_html($item['label'].($item['count']?' · '.$item['count']:'')).'</label>';
        } ?>
        </details>
        <?php if ($front && AITMT_Scanner::is_elementor_built($front)) : ?>
        <input type="hidden" name="has_linked" value="1"><label class="as-check" data-front><input type="checkbox" value="1" name="linked" <?php checked($saved['linked']??true); ?>> <?php echo esc_html(self::t('Include linked Elementor widgets','Включить подключённые блоки Elementor','დაკავშირებული Elementor ბლოკები')); ?></label>
        <?php endif; ?>
        <?php if (post_type_exists('elementor_library') || AITMT_Popups::ids()) : ?>
        <label class="as-check"><input type="checkbox" name="popups" value="1" <?php checked($saved['popups']??true); ?>> <?php echo esc_html(self::t('All published Elementor popups','Все опубликованные окна Elementor','Elementor-ის ყველა გამოქვეყნებული ფანჯარა')); ?></label>
        <?php endif; ?>
        <label><?php echo esc_html(self::t('Original','Язык оригинала','ორიგინალი')); ?>
        <select name="source"><?php foreach ($langs as $code=>$name) { echo '<option value="'.esc_attr($code).'" '.selected($code,$src,false).'>'.esc_html($name).'</option>'; } ?></select></label>
        <div class="as-label"><?php echo esc_html(self::t('Translate into','На какие языки','თარგმანის ენები')); ?></div>
        <div class="as-targets">
        <input type="search" autocomplete="off" aria-label="<?php echo esc_attr(self::t('Language search','Поиск языка','ენის ძიება')); ?>" placeholder="<?php echo esc_attr(self::t('Find a language','Найти язык','ენის ძიება')); ?>">
        <div class="as-list">
        <?php foreach (array_unique(array_merge($targets,array_keys($langs))) as $code) {
            echo '<label class="as-check"><input type="checkbox" name="to[]" value="'.esc_attr($code).'" '.checked(in_array($code,$targets,true),true,false).'><span data-au-language="'.esc_attr($code).'">'.esc_html($langs[$code]??$code).'</span> <small>'.esc_html(strtoupper($code)).'</small></label>';
        } ?>
        </div></div>
        </section>
        <section><h3><b>2</b><?php echo esc_html(self::t('Translation service','Сервис перевода','თარგმნის სერვისი')); ?></h3>
        <label><?php echo esc_html(self::t('Provider','Провайдер','პროვაიდერი')); ?>
        <select name="provider"><?php foreach (aitmt_fallback_provider_catalog() as $id=>$s) {
            echo '<option value="'.esc_attr($id).'" '.selected($id,$p,false).'>'.esc_html($s['label']).'</option>';
        } ?></select></label>
        <?php foreach (aitmt_fallback_provider_fields_schema() as $id=>$schema) {
            echo '<div data-service="'.esc_attr($id).'"><noscript>'.esc_html(aitmt_fallback_provider_label($id)).'</noscript>';
            foreach ($schema['fields'] as $field=>$s) {
                $secret='secret'===$s['type'];
                $external=$secret && 'plugin settings'!==aitmt_fallback_provider_key_source($id);
                $name='credentials['.$id.']['.$field.']';
                $stored=$secret && aitmt_fallback_provider_key($id);
                echo '<label>'.esc_html($s['label']);
                if ($stored) { echo ' <span class="as-ok">✓ '.esc_html($external?aitmt_fallback_provider_key_source($id):self::t('Saved','Сохранён','შენახულია')).'</span>'; }
                if ('select'===$s['type']) {
                    echo '<select name="'.esc_attr($name).'">';
                    foreach ($s['choices'] as $val=>$label) { echo '<option value="'.esc_attr($val).'" '.selected($val,$o[$field]??'',false).'>'.esc_html($label).'</option>'; }
                    echo '</select>';
                } elseif (!$external) {
                    echo '<input type="'.($secret?'password':('contact'===$s['type']?'email':'text')).'" autocomplete="new-password" name="'.esc_attr($name).'" value="'.esc_attr($secret?'':($o[$field]??'')).'" placeholder="'.esc_attr($stored?self::t('Enter only to replace','Заполните только для замены','მხოლოდ შესაცვლელად'):'').'" '.($secret&&!$stored?'data-required':'').'>';
                }
                echo '</label>';
            }
            if ('mymemory'===$id) { echo '<p>'.esc_html(self::t('No key required. The service receives the email if provided.','Ключ не нужен. Указанный email передаётся сервису.','გასაღები საჭირო არ არის.')).'</p>'; }
            echo '</div>';
        } ?>
        <label class="as-check"><input type="checkbox" name="draft" value="1" <?php checked($o['draft_mode'],'1'); ?>><?php echo esc_html(self::t('Save as drafts','Сохранять черновиками','შენახვა მონახაზად')); ?></label>
        <p data-publish><?php echo esc_html(self::t('New checked translations go live automatically.','Переводы, прошедшие проверку, увидят посетители.','შემოწმებული თარგმანები გამოქვეყნდება.')); ?></p>
        </section>
        <section><h3><b>3</b><?php echo esc_html(self::t('Limits','Лимиты','ლიმიტები')); ?></h3>
        <label><?php echo esc_html(self::t('For this run only','Только на этот запуск','მხოლოდ ამ გაშვებისთვის')); ?>
        <select name="budget">
        <option value="google" <?php selected('google',$budget); ?>>Google · 100 000</option>
        <option value="saved" <?php selected('saved',$budget); ?>><?php echo esc_html(self::t('Saved settings','Сохранённые настройки','შენახული პარამეტრები')); ?></option>
        <option value="custom" <?php selected('custom',$budget); ?>><?php echo esc_html(self::t('Custom limits','Свои лимиты','საკუთარი ლიმიტები')); ?></option>
        </select></label>
        <?php foreach (array('google'=>$defaults,'saved'=>$o) as $id=>$limits) {
            echo '<div class="as-box" data-budget="'.esc_attr($id).'">';
            foreach (array('quota_daily_chars'=>self::t('Chars / day','Символов в сутки','სიმბოლო დღეში'),'quota_monthly_chars'=>self::t('Chars / month','Символов в месяц','სიმბოლო თვეში'),'quota_requests_per_day'=>self::t('Requests / day','Запросов в сутки','მოთხოვნა დღეში'),'quota_requests_per_minute'=>self::t('Requests / min','Запросов в минуту','მოთხოვნა წუთში')) as $k=>$label) {
                echo '<div class="as-row"><span>'.esc_html($label).'</span><b>'.esc_html($limits[$k]?number_format_i18n($limits[$k]):'∞').'</b></div>';
            }
            echo '</div>';
        } ?>
        <div data-budget="custom" class="as-custom"><?php
        foreach (array('quota_daily_chars'=>array(__('Daily character limit','ait-multilingual-translate'),100000000),'quota_monthly_chars'=>array(__('Monthly character limit','ait-multilingual-translate'),100000000),'quota_requests_per_day'=>array(__('Requests per day','ait-multilingual-translate'),1000000),'quota_requests_per_minute'=>array(__('Requests per minute','ait-multilingual-translate'),1000),'max_segments_per_request'=>array(__('Batch size','ait-multilingual-translate'),100),'max_chars_per_request'=>array(__('Max characters per request','ait-multilingual-translate'),30000)) as $k=>$spec) {
            echo '<label>'.esc_html($spec[0]).'<input type="number" min="1" max="'.(int)$spec[1].'" name="limits['.esc_attr($k).']" value="'.absint($custom[$k]?:$defaults[$k]).'"></label>';
        } ?></div>
        <p><?php echo esc_html(self::t('AIT counts usage on this site. Provider limits and charges apply separately.','AIT считает расход этого сайта. Квоты и оплата сервиса учитываются отдельно.','AIT ითვლის ამ საიტის ხარჯს. პროვაიდერის ტარიფები ცალკეა.')); ?></p>
        </section></div>
        <div class="as-bottom"><p><?php echo esc_html(self::t('Save selections and scan. No texts go to the provider until you confirm.','Сохраним выбор и просканируем сайт. Тексты уйдут провайдеру только после подтверждения.','არჩევანი შეინახება. ტექსტი გაიგზავნება მხოლოდ დადასტურების შემდეგ.')); ?></p>
        <button type="submit" class="as-primary"><?php echo esc_html(self::t('Calculate volume and cost','Рассчитать объём и стоимость','მოცულობის გამოთვლა')); ?> →</button></div>
        </form></section>
        <?php
    }
}
