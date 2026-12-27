<?php
/** Scope a translation to one published page, one target and the checked strings. */
defined('ABSPATH') || exit;

final class AITMT_Page_Wizard {
    private static $reading = false;
    public static function reading() { return self::$reading; }

    public static function menu() {
        add_submenu_page(AITMT_PUBLIC_SLUG, __('Translate a page', 'ait-multilingual-translate'), __('Translate a page', 'ait-multilingual-translate'), 'manage_options',
            AITMT_PUBLIC_SLUG . '-page', array(__CLASS__, 'render'), 2);
    }

    public static function shortcut($actions, $post) {
        if ('page' === $post->post_type && current_user_can('manage_options') && self::allowed($post)) {
            $actions['aitmt_page'] = '<a href="' . esc_url(AITMT_Workspace::url('page', array('document'=>$post->ID))) . '">'
                . esc_html(__('Translate with AIT', 'ait-multilingual-translate')) . '</a>';
        }
        return $actions;
    }

    private static function allowed($p) {
        if (!$p instanceof WP_Post || 'page' !== $p->post_type || !current_user_can('edit_post',$p->ID)
            || AITMT_Public_Coverage::private_post($p)) { return false; }
        $o = aitmt_fallback_options();
        if (AITMT_Scanner::object_excluded('page',$p->ID,$o) || AITMT_Scanner::object_excluded('page_load',$p->ID,$o)) { return false; }
        $path = strtolower((string) wp_parse_url(get_permalink($p),PHP_URL_PATH));
        foreach (preg_split('/\R/', (string)($o['runtime_excluded_paths'] ?? '')) as $value) {
            $value = strtolower(trim($value));
            if ('' !== $value && false !== strpos($path,$value)) { return false; }
        }
        return true;
    }

    // Use the storefront node rules here. The legacy bulk scanner flattens paragraph separators.
    public static function body_strings($html,$id,$type='page') {
        if (!class_exists('DOMDocument') || !trim($html)) { return array(); }
        $options = aitmt_fallback_options();
        if ($id && !empty($options['scanner_exclusions'])) {
            foreach (aitmt_fallback_extract_strings_from_html($html) as $index=>$unused) {
                if (AITMT_Scanner::is_excluded($type,$id,'post_content.text:'.$index,$options)) { return array(); }
            }
        }
        $protected = AITMT_Protected_Content::protect(strip_shortcodes($html));
        if (!$protected['valid']) { return array(); }
        $dom = new DOMDocument('1.0','UTF-8');
        $ok = @$dom->loadHTML('<?xml encoding="utf-8" ?><html><body>'.$protected['html'].'</body></html>',LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
        if (!$ok) { return array(); }
        $nodes = $attributes = $strings = array();
        aitmt_fallback_collect_translation_nodes($dom,$nodes,$attributes);
        if ('1' === ($options['translate_attributes'] ?? '0')) { $nodes=array_merge($nodes,$attributes); }
        foreach ($nodes as $entry) {
            if (!AITMT_Protected_Content::is_placeholder($entry['source'])) {
                aitmt_fallback_add_scan_text($strings,$entry['source']);
            }
        }
        return array_values($strings);
    }

    private static function stale() {
        return new WP_Error('changed',__('The page, settings or translations changed, or the estimate expired. Reload and check the selection again.', 'ait-multilingual-translate'));
    }

    public static function manifest($id,$target) {
        global $wpdb;
        $page = $id ? get_post($id) : null;
        if (!class_exists('DOMDocument')) { return new WP_Error('dom',__('Enable the PHP DOM extension to preview page content.', 'ait-multilingual-translate')); }
        if (!current_user_can('manage_options') || !self::allowed($page) || !in_array($target,aitmt_fallback_queue_targets(),true)) {
            return new WP_Error('scope',__('Select a published page without a password and an enabled target language. Private, checkout and excluded pages are unavailable.', 'ait-multilingual-translate'));
        }
        $table = aitmt_fallback_translation_table_sql();
        if (!$table || !aitmt_fallback_translation_table_exists()) { return new WP_Error('table',__('Check the translation table in Debugger.', 'ait-multilingual-translate')); }
        $options = aitmt_fallback_options();
        $source = aitmt_fallback_source_language();
        $provider = aitmt_fallback_active_provider();
        $model = aitmt_fallback_provider_model($provider);
        $items = array();
        self::$reading = true;
        try {
            // Arbitrary custom fields can contain internal data. This wizard handles page content and supported metadata.
            $scan = $options;
            $scan['scanner_sources'] = AITMT_Scanner::selection($options);
            $scan['scanner_sources']['custom_fields'] = '0';
            $buckets = AITMT_Scanner::collect_post($id,$scan);
        } finally { self::$reading = false; }
        foreach ($buckets as $type=>$rows) {
            if (!in_array($type,array('page','page_meta','elementor'),true) || aitmt_fallback_source_type_is_excluded($type)) { continue; }
            foreach ($rows as $unit) {
                $hash = aitmt_fallback_translation_hash($unit['text']);
                $row = $unit + array('source_type'=>$type,'source_hash'=>$hash);
                if (!AITMT_Scanner::queue_row_enabled($row,$scan)) { continue; }
                if (!isset($items[$hash])) {
                    $items[$hash] = $row + array('chars'=>aitmt_fallback_provider_char_count(array($unit['text'])),
                        'fields'=>array(),'state'=>'new','saved'=>'','old'=>array());
                }
                $items[$hash]['fields'][] = $row['field_key'];
            }
        }
        $langs = array_unique(array_filter(array($target,AITMT_Locales::base($target))));
        $lookup = array();
        foreach ($items as $h=>$item) {
            $lookup[$h] = $h;
            $lookup[aitmt_fallback_legacy_translation_hash($item['text'])] = $h;
        }
        $rank = array();
        foreach (array_chunk(array_keys($lookup),180) as $chunk) {
            $in = implode(',',array_fill(0,count($chunk),'%s'));
            $codes = implode(',',array_fill(0,count($langs),'%s'));
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Validated table and fixed placeholders.
            $stored = $wpdb->get_results($wpdb->prepare("SELECT id, source_hash,target_language,status,provider,source_text,translated_text,updated_at,object_id,source_type,field_key,batch_id
                FROM {$table} WHERE source_language=%s AND context='html' AND target_language IN ({$codes}) AND source_hash IN ({$in})",
                array_merge(array($source),array_values($langs),$chunk)),ARRAY_A);
            if ($wpdb->last_error) { return new WP_Error('db',__('Check the translation table in Debugger.', 'ait-multilingual-translate')); }
            foreach ((array)$stored as $r) {
                $h = $lookup[$r['source_hash']] ?? '';
                if (!isset($items[$h])) { continue; }
                $exact = $target === $r['target_language'] && $r['source_hash'] === $h;
                $known = !AITMT_Quality::reason($r) && '' !== trim($r['translated_text']) && in_array($r['status'],array('draft','published','manual','import'),true);
                if (!$exact && !$known) { continue; }
                $priority = $known ? ($exact ? 3 : 2) : 1;
                if (($rank[$h] ?? 0) >= $priority) { continue; }
                $rank[$h] = $priority;
                if ($known) {
                    $items[$h]['state'] = !$exact ? 'memory' : ('draft' === $r['status'] ? 'draft' : 'live');
                    $items[$h]['saved'] = $r['translated_text'];
                } else {
                    $same = (int)$r['object_id'] === $id && $items[$h]['source_type'] === $r['source_type']
                        && in_array($r['field_key'],$items[$h]['fields'],true);
                    $items[$h]['state'] = $same && '' === $r['translated_text'] && in_array($r['status'],array('queued','awaiting_review','failed'),true)
                        ? 'pending' : 'busy';
                }
                $items[$h]['old'] = $r;
            }
        }
        $max = aitmt_fallback_provider_batch_limit($provider,$options['max_segments_per_request']);
        $cap = absint($options['max_chars_per_request']);
        $fixed = 110 + (int)ceil(strlen(aitmt_fallback_translation_instruction() . AITMT_Locales::translation_instruction($source,$target,aitmt_fallback_languages())) / 3);
        $version = wp_hash(wp_json_encode(array(AITMT_VERSION,get_current_user_id(),get_current_blog_id(),$id,$page->post_modified_gmt,
            $source,$target,$options,'mymemory' === $provider ? AITMT_Pace::profile() : '',aitmt_admin_connection_signature($provider),$model,$fixed,$max,$cap,array_keys($items),
            array_column($items,'fields'))),'nonce');
        return compact('id','source','target','provider','model','max','cap','fixed','version','items');
    }

    // USD reference prices per 1M units. See README for links and assumptions.
    public static function rates($provider,$model) {
        if ('mymemory' === $provider) { return array('characters','0','0'); }
        if ('google_translate' === $provider) {
            $rate = aitmt_fallback_google_translation_cost_estimate(1000000);
            return array('characters',$rate > 0 ? (string)$rate : '','0');
        }
        $prices = array('openai:gpt-4o-mini'=>array('0.15','0.60'),'openai:gpt-4.1-mini'=>array('0.40','1.60'),
            'openai:gpt-4o'=>array('2.50','10'));
        $mode = in_array($provider,array('deepl','yandex_translate'),true) ? 'characters' : 'tokens';
        return array_merge(array($mode),$prices[$provider.':'.$model] ?? array('',''));
    }

    private static function rate($raw) {
        if (!is_string($raw) || !preg_match('/^\d{1,7}(?:[.,]\d{1,8})?$/D',$raw)) { return null; }
        return (float)str_replace(',','.',$raw);
    }

    private static function ticket($plan,$key,$deadline) {
        return wp_hash(wp_json_encode(array($plan['version'],$plan['rows'],$plan['rates'],$plan['manual'],$key,$deadline)),'nonce');
    }

    private static function user_slot() {
        return 'aitmt_page_ticket_' . get_current_user_id();
    }

    // Persist only a random single-use marker. A new quote supersedes the previous one for this administrator.
    private static function issue($plan,$deadline) {
        $key = wp_generate_uuid4();
        if (!update_option(self::user_slot(),$key,false)) { return self::stale(); }
        return array('key'=>$key,'deadline'=>$deadline,'proof'=>self::ticket($plan,$key,$deadline));
    }

    private static function consume($plan,$data) {
        global $wpdb;
        $key = $data['key'] ?? null;
        $deadline = $data['deadline'] ?? null;
        if (!is_string($key) || !is_int($deadline) || $deadline < time() || !is_string($data['proof'] ?? null)
            || !hash_equals(self::ticket($plan,$key,$deadline),$data['proof'])) { return false; }
        $name = self::user_slot();
        // Compare and delete atomically so double clicks cannot repeat a paid request.
        $deleted = $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name=%s AND option_value=%s",$name,$key));
        wp_cache_delete($name,'options');
        return 1 === $deleted;
    }

    private static function plan($m,$d) {
        $manual = 'manual' === ($d['mode'] ?? '');
        $rows = array();
        if (!is_array($d['selected'] ?? null) || empty($d['selected']) || !in_array($d['mode'] ?? '',array('provider','manual'),true)) { return self::stale(); }
        $selection = array();
        foreach ($d['selected'] as $h) {
            if (!is_string($h) || isset($selection[$h]) || !isset($m['items'][$h])) { return self::stale(); }
            $selection[$h] = true;
        }
        $unit = $d['unit'] ?? '';
        $a = self::rate($d['price'] ?? null);
        $b = 'characters' === $unit ? 0 : self::rate($d['output'] ?? null);
        if (!$manual && 'mymemory' === $m['provider']) {
            $unit = 'characters'; $a = 0; $b = 0;
        } elseif (!$manual && (!in_array($unit,array('characters','tokens'),true) || !$a || ('tokens' === $unit && !$b))) {
            return new WP_Error('rate',__('Enter your positive USD rates per million units or choose manual translation.', 'ait-multilingual-translate'));
        }
        $rates = $manual ? array('manual',0,0) : array($unit,$a,$b);
        $parts = array();
        $group = array();
        $size = $chars = $tokens = 0;
        foreach ($m['items'] as $h=>$r) {
            if (!isset($selection[$h])) { continue; }
            if (!in_array($r['state'],array('new','pending'),true)
                || ('pending' === $r['state']) !== in_array($h,(array)($d['pending'] ?? array()),true)) { return self::stale(); }
            if ($manual) {
                $value = $d['texts'][$h] ?? '';
                if (!is_string($value) || '' === trim(wp_check_invalid_utf8($value)) || wp_strip_all_tags($value) !== trim($value)) { return new WP_Error('blank',__('Enter plain text for each selected string.', 'ait-multilingual-translate')); }
                $r['translation'] = trim($value);
            } elseif ('mymemory' === $m['provider'] && !AITMT_MyMemory::accepts($r['text'])) {
                return new WP_Error('aitmt_mm_size', AITMT_MyMemory::limit_message());
            } elseif ($m['cap'] && $r['chars'] > $m['cap']) {
                return new WP_Error('long',__('A selected string exceeds the request limit. Deselect it or translate it manually.', 'ait-multilingual-translate'));
            }
            if ($group && (count($group) >= ($manual ? 25 : $m['max']) || (!$manual && $m['cap'] && $size + $r['chars'] > $m['cap']))) {
                $parts[] = $group; $group = array(); $size = 0;
            }
            $rows[$h] = $r;
            $group[$h] = $r['text'];
            $size += $r['chars'];
            $chars += $r['chars'];
            // Include the 64-character identifiers and JSON wrappers in both directions.
            $tokens += 50 + (int)ceil(strlen($r['text'])/3);
        }
        if ($group) { $parts[] = $group; }
        $requests = $manual ? 0 : count($parts);
        $in = 'tokens' === $unit && !$manual ? $tokens + $requests*$m['fixed'] : 0;
        $out = $in ? $tokens + $requests*8 : 0;
        $cost = $manual ? 0 : (($in ?: $chars)*$a + $out*$b)/1000000;
        $warning = '';
        if (!$manual) {
            $o = aitmt_fallback_options();
            if (in_array('api_key',AITMT_Provider_Registry::get($m['provider'])->get_credential_fields(),true) && !trim(aitmt_fallback_provider_key($m['provider']))) { $warning = __('Configure the provider API key before translating.', 'ait-multilingual-translate'); }
            if ('yandexgpt' === $m['provider'] && !trim(aitmt_fallback_provider_setting('yandexgpt','folder_id'))) {
                $warning = __('YandexGPT API key and folder ID are required.', 'ait-multilingual-translate');
            }
            if (aitmt_fallback_provider_cooldown_remaining($m['provider'])) {
                $warning = AITMT_Connect::pause($m['provider']);
            }
            foreach (array('Ymd'=>'quota_daily_chars','Ym'=>'quota_monthly_chars') as $period=>$field) {
                $limit = absint($o[$field]);
                if ($limit && aitmt_fallback_provider_chars_used($m['provider'],gmdate($period)) + $chars > $limit) {
                    $warning = __('The selected volume exceeds the remaining daily or monthly character limit.', 'ait-multilingual-translate');
                }
            }
            $daily = absint($o['quota_requests_per_day']);
            if ($daily && AITMT_Dispatch_Budget::requests_today($m['provider']) + $requests > $daily) {
                $warning = __('This selection exceeds the remaining daily request limit.', 'ait-multilingual-translate');
            }
            foreach ($parts as $part) {
                $limit = (float)$o['estimated_cost_limit'];
                $weight = 0;
                foreach ($part as $text) { $weight += 50 + (int)ceil(strlen($text)/3); }
                $estimate = 'characters' === $unit ? aitmt_fallback_provider_char_count($part)*$a : ($weight+$m['fixed'])*$a + ($weight+8)*$b;
                if (($limit > 0 && $estimate/1000000 > $limit) || is_wp_error(aitmt_fallback_provider_quota_check($m['provider'],$part))) {
                    $warning = __('A batch exceeds the configured cost limit. Reduce the selection or check Budget & Automation.', 'ait-multilingual-translate');
                }
            }
        }
        return array('version'=>$m['version'],'manual'=>$manual,'rates'=>$rates,'rows'=>$rows,'parts'=>$parts,
            'summary'=>compact('chars','in','out','requests','cost','warning'));
    }

    private static function store($m,$r,$text,$manual) {
        global $wpdb;
        if (!is_string($text) || '' === trim($text)) { return false; }
        $table = aitmt_fallback_translation_table();
        $now = current_time('mysql');
        $values = array('status'=>'draft','provider'=>$manual?'manual':$m['provider'],'updated_at'=>$now,
            'translated_text'=>$text,'failed_reason'=>'','batch_id'=>'');
        $identity = array('source_hash'=>$r['source_hash'],'source_language'=>$m['source'],'target_language'=>$m['target'],'context'=>'html');
        if ($r['old']) {
            $old = $r['old'];
            $changed = $wpdb->update($table,$values,$identity + array('id'=>$old['id'],'status'=>$old['status'],'updated_at'=>$old['updated_at'],
                'batch_id'=>$old['batch_id'],'translated_text'=>'','object_id'=>$m['id'],'field_key'=>$old['field_key'],'source_type'=>$old['source_type']));
        } else {
            $changed = $wpdb->insert($table,$values + $identity + array('object_id'=>$m['id'],'source_type'=>$r['source_type'],
                'field_key'=>$r['field_key'],'source_text'=>$r['text'],'created_at'=>$now));
        }
        if (1 !== $changed) { return false; }
        do_action('aitmt_translation_updated',$m['id'],$m['target'],'draft');
        return true;
    }

    private static function batch($m,$plan,$deadline) {
        $chunk = $plan['parts'][0];
        $tokens = array();
        $result = array();
        try {
            if ($plan['manual']) {
                foreach ($chunk as $h=>$unused) { $result[$h] = $plan['rows'][$h]['translation']; }
            } else {
                list($locked,$tokens) = aitmt_fallback_runtime_lock_segments($chunk,$m['source'],$m['target']);
                if (count($locked) !== count($chunk)) { return self::stale(); }
                $result = aitmt_fallback_translate_with_provider($chunk,$m['source'],$m['target'],array(
                    'source_type'=>'page','batch_id'=>aitmt_fallback_queue_batch_id('wizard'),
                    'on_review'=>static function ($hash,$detail) { /* Rejected responses stay out of drafts. */ },
                ));
                if (is_wp_error($result)) {
                    $data = $result->get_error_data();
                    // A competing request can fill the window after the last quote.
                    if ('mymemory' === $m['provider'] && 'aitmt_requests_per_minute' === $result->get_error_code() && !empty($data['retry_at'])) {
                        $next = self::issue($plan,$deadline);
                        if (is_wp_error($next)) { return $next; }
                        return array('next'=>$next, 'wait'=>max(1,$data['retry_at']-time()), 'saved'=>array());
                    }
                    $hint = AITMT_Connect::hint($result,is_array($data) ? ($data['status'] ?? 0) : 0,$m['provider']);
                    if ($hint) { return new WP_Error('provider',$hint); }
                    return new WP_Error('provider', __('The service or a request limit stopped the translation. Check Debugger and Usage before retrying.', 'ait-multilingual-translate') . ' (' . sanitize_key($result->get_error_code()) . ')');
                }
            }
            $saved = array();
            foreach ($chunk as $hash=>$original) {
                if (self::store($m,$plan['rows'][$hash],$result[$hash] ?? null,$plan['manual'])) {
                    $saved[] = array('hash'=>$hash,'text'=>$result[$hash],'url'=>AITMT_Workspace::url('translations',array('matrix_language'=>$m['target'],'matrix_search'=>$hash)));
                }
                unset($plan['rows'][$hash]);
            }
            $response = array('saved'=>$saved,'next'=>null,'partial'=>count($saved)!==count($chunk));
            if ($plan['rows'] && !$response['partial']) {
                $response['next'] = self::issue($plan,$deadline);
                if (is_wp_error($response['next'])) { return self::stale(); }
            }
            return $response;
        } finally {
            aitmt_fallback_runtime_unlock_segments($tokens);
        }
    }

    public static function request($d) {
        if (!current_user_can('manage_options') || !is_array($d) || !is_int($d['id'] ?? null) || !is_string($d['target'] ?? null)) { return self::stale(); }
        $run = 'run' === ($d['op'] ?? '');
        if (!$run && 'quote' !== ($d['op'] ?? '')) { return self::stale(); }
        if ($run && true !== ($d['consent'] ?? null)) { return self::stale(); }
        $lock = $run ? aitmt_fallback_acquire_queue_lock('page_wizard') : '';
        if (is_wp_error($lock)) { return new WP_Error('busy',__('The queue is busy. Wait for the current batch and check the selection again.', 'ait-multilingual-translate')); }
        try {
            $m = self::manifest($d['id'],$d['target']);
            if (is_wp_error($m)) { return $m; }
            if ($m['version'] !== ($d['version'] ?? null)) { return self::stale(); }
            $plan = self::plan($m,$d);
            if (is_wp_error($plan)) { return $plan; }
            if (!$run) {
                $ttl = 1800;
                if ('mymemory' === $m['provider'] && !$plan['manual']) {
                    $rpm = AITMT_Pace::rpm('mymemory',aitmt_fallback_options());
                    $ttl = min(DAY_IN_SECONDS,1800+(int)ceil($plan['summary']['requests']*62/max(1,$rpm)));
                    $plan['summary']['wait'] = AITMT_Dispatch_Budget::minute_wait('mymemory',$rpm);
                }
                $token = $plan['summary']['warning'] ? null : self::issue($plan,time()+$ttl);
                if (is_wp_error($token)) { return $token; }
                return array('summary'=>$plan['summary'],'ticket'=>$token);
            }
            if (!self::consume($plan,$d)) { return self::stale(); }
            if ($plan['summary']['warning']) { return new WP_Error('limits',$plan['summary']['warning']); }
            $result = self::batch($m,$plan,$d['deadline']);
            if ('mymemory' === $m['provider'] && !$plan['manual'] && !is_wp_error($result) && !empty($result['next']) && !isset($result['wait'])) {
                $result['wait'] = AITMT_Dispatch_Budget::minute_wait('mymemory',AITMT_Pace::rpm('mymemory',aitmt_fallback_options()));
            }
            return $result;
        } finally {
            if ($run) { aitmt_fallback_release_queue_lock($lock); }
        }
    }

    public static function ajax() {
        if (!current_user_can('manage_options')) { wp_send_json_error(null,403); }
        check_ajax_referer('aitmt_page_wizard');
        $raw = isset($_POST['selection']) && is_string($_POST['selection']) ? wp_unslash($_POST['selection']) : '';
        $out = self::request(json_decode($raw,true,8));
        if (is_wp_error($out)) { wp_send_json_error($out->get_error_message()); }
        wp_send_json_success($out);
    }

    private static function param($key) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen navigation.
        return isset($_GET[$key]) && is_string($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : '';
    }

    public static function render() {
        if (!current_user_can('manage_options')) { return; }
        $id = absint(self::param('document'));
        $target = self::param('target');
        $m = $id && $target ? self::manifest($id,$target) : null;
        $stage = $m && !is_wp_error($m) ? 2 : 1;
        aitmt_fallback_admin_page_start(__('Translate a page', 'ait-multilingual-translate'),__('Preview the text and cost before making any requests. Results are saved as drafts.', 'ait-multilingual-translate'));
        ?>
        <div id="aitmt-wizard">
            <ol class="aw-steps">
            <?php foreach (array(1=>__('Page and language', 'ait-multilingual-translate'),2=>__('Select strings', 'ait-multilingual-translate'),3=>__('Confirm', 'ait-multilingual-translate'),4=>__('Drafts', 'ait-multilingual-translate')) as $i=>$label) : ?>
                <li <?php if ($stage === $i) { echo 'aria-current="step"'; } ?>><b><?php echo (int)$i; ?></b><?php echo esc_html($label); ?></li>
            <?php endforeach; ?>
            </ol>
            <?php
            if (is_wp_error($m)) { echo '<p class="aw-error">'.esc_html($m->get_error_message()).'</p>'; }
            if (2 === $stage) { self::preview($m); }
            else { self::picker($id,$target ?: self::param('preferred')); }
            ?>
        </div>
        <?php
        aitmt_fallback_admin_page_end();
    }

    private static function picker($id,$target) {
        $targets = aitmt_fallback_queue_targets();
        if (!$targets) {
            echo '<a class="au-action" href="'.esc_url(AITMT_Workspace::url('onboarding')).'">'.esc_html(__('Set up target languages', 'ait-multilingual-translate')).'</a>';
            return;
        }
        $search = self::param('aw_search');
        $num = max(1,absint(self::param('aw_num')));
        $slug = AITMT_PUBLIC_SLUG.'-page';
        $query = new WP_Query(array('post_type'=>'page','post_status'=>'publish','has_password'=>false,'s'=>$search,
            'orderby'=>array('modified'=>'DESC','ID'=>'DESC'),'posts_per_page'=>12,'paged'=>$num));
        $pages = $query->posts;
        if ($id && self::allowed(get_post($id)) && !in_array($id,wp_list_pluck($pages,'ID'),true)) { array_unshift($pages,get_post($id)); }
        $languages = aitmt_fallback_languages();
        $source = aitmt_fallback_source_language();
        ?>
        <section class="aw-grid">
            <div class="aw-card">
                <form class="aw-line aw-top" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
                    <input type="hidden" name="page" value="<?php echo esc_attr($slug); ?>">
                    <input type="search" aria-label="<?php echo esc_attr(__('Search pages', 'ait-multilingual-translate')); ?>" placeholder="<?php echo esc_attr(__('Search pages', 'ait-multilingual-translate')); ?>" name="aw_search" value="<?php echo esc_attr($search); ?>">
                    <button class="aw-btn"><?php echo esc_html(__('Search', 'ait-multilingual-translate')); ?></button>
                </form>
                <?php $shown = 0; foreach ($pages as $p) :
                    if (!self::allowed($p)) { continue; } $shown++; ?>
                    <label class="aw-row">
                        <input form="aw-open" type="radio" name="document" required value="<?php echo (int)$p->ID; ?>" <?php checked($id,(int)$p->ID); ?>>
                        <span><strong><?php echo esc_html($p->post_title ?: '#'.$p->ID); ?></strong>
                        <small><?php echo esc_html(wp_make_link_relative(get_permalink($p)).' · ID '.$p->ID); ?></small></span>
                    </label>
                <?php endforeach;
                if (!$shown) { echo '<p>'.esc_html(__('No eligible pages here. Try another search or check the scanner exclusions.', 'ait-multilingual-translate')).'</p>'; } ?>
                <div class="aw-line">
                <?php foreach (array(-1=>__('Previous', 'ait-multilingual-translate'),1=>__('Next', 'ait-multilingual-translate')) as $offset=>$text) :
                    if ($num+$offset<1 || $num+$offset>$query->max_num_pages) { continue; } ?>
                    <a href="<?php echo esc_url(AITMT_Workspace::url('page',array('aw_search'=>$search,'aw_num'=>$num+$offset))); ?>"><?php echo esc_html($text); ?></a>
                <?php endforeach; ?>
                </div>
            </div>
            <form id="aw-open" class="aw-card aw-side" action="<?php echo esc_url(admin_url('admin.php')); ?>" method="get">
                <input type="hidden" name="page" value="<?php echo esc_attr($slug); ?>">
                <h2><?php echo esc_html(__('Translation direction', 'ait-multilingual-translate')); ?></h2>
                <p><?php echo esc_html(__('Source language', 'ait-multilingual-translate')); ?> · <b data-au-language="<?php echo esc_attr($source); ?>"><?php echo esc_html($languages[$source] ?? $source); ?></b></p>
                <label><?php echo esc_html(__('Target language', 'ait-multilingual-translate')); ?>
                    <select name="target" required>
                    <option value=""><?php echo esc_html(__('Choose a language', 'ait-multilingual-translate')); ?></option>
                    <?php foreach ($targets as $code) : ?>
                        <option value="<?php echo esc_attr($code); ?>" <?php selected($target,$code); ?>><?php echo esc_html(($languages[$code] ?? $code).' · '.$code); ?></option>
                    <?php endforeach; ?>
                    </select>
                </label>
                <button class="aw-btn aw-primary" <?php disabled(!$shown); ?>><?php echo esc_html(__('Preview and estimate', 'ait-multilingual-translate')); ?> →</button>
                <p><?php echo esc_html(__('One published page at a time. The preview uses your scanner settings. Site menus, global templates and dynamic text are outside this selection.', 'ait-multilingual-translate')); ?></p>
                <a href="<?php echo esc_url(AITMT_Workspace::url('scanner')); ?>"><?php echo esc_html(__('Scanner and Queue', 'ait-multilingual-translate')); ?></a>
            </form>
        </section>
        <?php
    }

    private static function preview($m) {
        $id = $m['id'];
        $target = $m['target'];
        list($unit,$price,$output) = self::rates($m['provider'],$m['model']);
        $config = array_intersect_key($m,array_flip(array('id','target','max','cap','fixed','version')));
        $config['nonce'] = wp_create_nonce('aitmt_page_wizard');
        $config['free'] = 'mymemory' === $m['provider'];
        $config['mmLimit'] = AITMT_MyMemory::limit_message();
        $config['rpm'] = AITMT_Pace::rpm($m['provider'],aitmt_fallback_options());
        $config['eta'] = __('Estimated time left', 'ait-multilingual-translate');
        $config['minutes'] = /* translators: %d: minutes remaining. */ __('%d min', 'ait-multilingual-translate');
        $config['estimateWait'] = $config['free'] ? AITMT_Dispatch_Budget::minute_wait('mymemory',$config['rpm']) : 0;
        $config['error'] = __('The result could not be confirmed. Check drafts and usage before trying again.', 'ait-multilingual-translate');
        $config['partial'] = __('Stopped early. Check saved drafts, usage and Debugger before continuing.', 'ait-multilingual-translate');
        $config['wait'] = /* translators: %d: seconds until the next attempt. */ __('Waiting for the AIT request limit. Next attempt in %d s.', 'ait-multilingual-translate');
        $config['working'] = __('Saving drafts. Keep this tab open.', 'ait-multilingual-translate');
        $config['done'] = __('Drafts saved. Review them before publishing.', 'ait-multilingual-translate');
        $config['long'] = __('A selected string exceeds the request limit. Deselect it or translate it manually.', 'ait-multilingual-translate');
        $config['unknown'] = __('Enter your positive USD rates per million units or choose manual translation.', 'ait-multilingual-translate');
        $config['blank'] = __('Enter plain text for each selected string.', 'ait-multilingual-translate');
        $states = array('new'=>__('New', 'ait-multilingual-translate'),'busy'=>__('Protected', 'ait-multilingual-translate'),'pending'=>__('In queue or awaiting review', 'ait-multilingual-translate'),'memory'=>__('Translation memory', 'ait-multilingual-translate'),'draft'=>__('Draft', 'ait-multilingual-translate'),'live'=>__('Translated', 'ait-multilingual-translate'));
        $fields = array('post_title'=>__('Page title', 'ait-multilingual-translate'),'post_excerpt'=>__('Excerpt', 'ait-multilingual-translate'),'post_content'=>__('Page content', 'ait-multilingual-translate'));
        $service = aitmt_fallback_provider_label($m['provider']);
        if ($m['model'] && 'tokens' === $unit) { $service .= ' · '.$m['model']; }
        ?>
        <div class="aw-line aw-doc">
            <strong><?php echo esc_html(get_the_title($id) ?: '#'.$id); ?></strong>
            <span><?php echo esc_html(strtoupper($m['source']).' → '.strtoupper($target)); ?></span>
            <a href="<?php echo esc_url(AITMT_Workspace::url('page',array('document'=>$id,'preferred'=>$target))); ?>"><?php echo esc_html(__('Change page or language', 'ait-multilingual-translate')); ?></a>
        </div>
        <?php if (!$m['items']) : ?>
            <p class="aw-card"><?php echo esc_html(__('No strings found. Check page content, scanner sources and exclusions.', 'ait-multilingual-translate')); ?> <a href="<?php echo esc_url(AITMT_Workspace::url('scanner')); ?>"><?php echo esc_html(__('Scanner and Queue', 'ait-multilingual-translate')); ?></a></p>
        <?php return; endif; ?>
        <noscript><?php echo esc_html(__('Enable JavaScript to calculate the cost and continue.', 'ait-multilingual-translate')); ?></noscript>
        <section class="aw-grid" id="aw-config" data-setup="<?php echo esc_attr(wp_json_encode($config)); ?>">
            <div class="aw-card">
                <div class="aw-line aw-top"><h2 id="aw-heading" tabindex="-1"><?php echo esc_html(__('Page strings', 'ait-multilingual-translate')); ?> · <?php echo count($m['items']); ?></h2>
                    <div class="aw-line" data-edit><button class="aw-link" id="aw-new"><?php echo esc_html(__('Select new', 'ait-multilingual-translate')); ?></button>
                    <button class="aw-link" id="aw-none"><?php echo esc_html(__('Clear selection', 'ait-multilingual-translate')); ?></button></div>
                </div>
                <p data-edit><?php echo esc_html(__('Duplicates count once. Existing translations are protected. Select empty queue entries individually to turn them into drafts.', 'ait-multilingual-translate')); ?></p>
                <?php foreach ($m['items'] as $hash=>$r) :
                    $enabled = in_array($r['state'],array('new','pending'),true);
                    $oversize = $config['free'] && !AITMT_MyMemory::accepts($r['text']);
                    $field = $fields[$r['field_key']] ?? ('elementor' === $r['source_type'] ? 'Elementor' : ('page_meta' === $r['source_type'] ? __('Metadata', 'ait-multilingual-translate') : __('Page content', 'ait-multilingual-translate')));
                    ?>
                    <div class="aw-row" data-mm-limit="<?php echo $oversize ? '1' : '0'; ?>" data-state="<?php echo esc_attr($r['state']); ?>" data-n="<?php echo (int)$r['chars']; ?>" data-weight="<?php echo 50+(int)ceil(strlen($r['text'])/3); ?>">
                        <input type="checkbox" id="aw-<?php echo esc_attr($hash); ?>" value="<?php echo esc_attr($hash); ?>" <?php checked('new' === $r['state'] && !$oversize); disabled(!$enabled); ?>>
                        <div><label for="aw-<?php echo esc_attr($hash); ?>">
                            <small><span title="<?php echo esc_attr(implode(', ',$r['fields'])); ?>"><?php echo esc_html($field); ?></span> · <?php echo (int)$r['chars']; ?> <?php echo esc_html(__('chars', 'ait-multilingual-translate')); ?> <em><?php echo esc_html($states[$r['state']]); ?></em></small>
                            <?php if ($oversize && $enabled) : ?><small><?php echo esc_html(AITMT_MyMemory::limit_message()); ?></small><?php endif; ?>
                            <span dir="auto" class="aw-text"><?php echo esc_html($r['text']); ?></span>
                        </label>
                        <?php if ($r['saved']) : ?><div dir="auto" class="aw-saved"><?php echo esc_html($r['saved']); ?></div><?php endif; ?>
                        <?php if ($enabled) : ?><textarea hidden dir="auto" rows="2" aria-label="<?php echo esc_attr(__('Translation', 'ait-multilingual-translate').' · '.$r['text']); ?>" placeholder="<?php echo esc_attr(__('Translation', 'ait-multilingual-translate')); ?>"></textarea><?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <button id="aw-jump" class="aw-link" data-edit><?php echo esc_html(__('Estimated cost', 'ait-multilingual-translate')); ?> · <span></span> ↑</button>
            </div>
            <aside class="aw-card aw-side">
                <?php if (!array_intersect(array('new','pending'),array_column($m['items'],'state'))) : ?>
                    <p><?php echo esc_html(__('No new strings. Existing translations and busy entries are protected.', 'ait-multilingual-translate')); ?></p>
                    <a href="<?php echo esc_url(AITMT_Workspace::editor($target)); ?>"><?php echo esc_html(__('Translations', 'ait-multilingual-translate')); ?> →</a>
                <?php endif; ?>
                <div data-edit>
                    <label><b><?php echo esc_html(__('Translation method', 'ait-multilingual-translate')); ?></b>
                    <select id="aw-mode"><option value="provider"><?php echo esc_html($service); ?></option><option value="manual"><?php echo esc_html(__('Manual translation', 'ait-multilingual-translate')); ?></option></select></label>
                </div>
                <div hidden id="aw-confirm">
                    <h2><?php echo esc_html(__('Confirm selection', 'ait-multilingual-translate')); ?></h2>
                    <p id="aw-service"></p>
                </div>
                <div id="aw-eta" class="ap-time" hidden></div>
                <div class="aw-price"><span><?php echo esc_html(__('Estimated cost', 'ait-multilingual-translate')); ?></span><strong id="aw-cost" aria-live="polite">—</strong><span id="aw-formula" dir="ltr"></span></div>
                <dl>
                    <?php foreach (array('num'=>__('Selected strings', 'ait-multilingual-translate'),'chars'=>__('Characters', 'ait-multilingual-translate'),'requests'=>__('Requests', 'ait-multilingual-translate'),'in'=>__('Input tokens', 'ait-multilingual-translate'),'out'=>__('Output tokens', 'ait-multilingual-translate')) as $key=>$label) : ?>
                        <div><dt><?php echo esc_html($label); ?></dt><dd id="aw-<?php echo esc_attr($key); ?>">—</dd></div>
                    <?php endforeach; ?>
                </dl>
                <div id="aw-rates">
                    <details <?php if ('' === $price) { echo 'open'; } ?>>
                        <summary><?php echo esc_html(__('Rates in USD per million', 'ait-multilingual-translate')); ?></summary>
                        <label><?php echo esc_html(__('Billing unit', 'ait-multilingual-translate')); ?><select id="aw-unit"><option value="characters" <?php selected($unit,'characters'); ?>><?php echo esc_html(__('Characters', 'ait-multilingual-translate')); ?></option><option value="tokens" <?php selected($unit,'tokens'); ?>><?php echo esc_html(__('Tokens', 'ait-multilingual-translate')); ?></option></select></label>
                        <div class="aw-line">
                        <label><span id="aw-caption"><?php echo esc_html(__('Input', 'ait-multilingual-translate')); ?></span><input type="text" inputmode="decimal" id="aw-price" value="<?php echo esc_attr($price); ?>"></label>
                        <label><?php echo esc_html(__('Output', 'ait-multilingual-translate')); ?><input type="text" inputmode="decimal" id="aw-output" value="<?php echo esc_attr($output); ?>"></label>
                        </div>
                    </details>
                    <p><?php echo esc_html(__('Check your rate. Credits, discounts and taxes are excluded. Actual charges can differ.', 'ait-multilingual-translate')); ?> <span id="aw-assume"><?php echo esc_html(__('Token counts assume similar text length.', 'ait-multilingual-translate')); ?></span></p>
                </div>
                <div id="aw-warning" class="aw-error" role="alert" hidden></div>
                <button id="aw-quote" data-edit class="aw-btn aw-primary" disabled><?php echo esc_html(__('Review selection', 'ait-multilingual-translate')); ?> →</button>
                <div id="aw-consent" hidden>
                    <label><input id="aw-agree" type="checkbox" autocomplete="off"> <span><?php echo esc_html($config['free'] ? __('Send the selected public strings and any configured contact email to MyMemory.', 'ait-multilingual-translate') : __('Send the selected strings to the provider shown above. Charges may apply.', 'ait-multilingual-translate')); ?></span></label>
                    <button class="aw-btn aw-primary" id="aw-run" disabled><?php echo esc_html(__('Create drafts', 'ait-multilingual-translate')); ?></button>
                    <button class="aw-link" id="aw-back">← <?php echo esc_html(__('Edit selection', 'ait-multilingual-translate')); ?></button>
                </div>
                <div hidden id="aw-results">
                    <h2 id="aw-result" tabindex="-1" role="status"></h2>
                    <progress value="0" max="1"></progress>
                    <p id="aw-count"></p>
                    <button id="aw-stop" class="aw-btn"><?php echo esc_html(__('Stop after current batch', 'ait-multilingual-translate')); ?></button>
                    <a id="aw-review" href="<?php echo esc_url(AITMT_Workspace::editor($target,'draft')); ?>"><?php echo esc_html(__('Review drafts', 'ait-multilingual-translate')); ?> →</a>
                    <p><a href="<?php echo esc_url(AITMT_Workspace::url('page',array('document'=>$id,'target'=>$target))); ?>"><?php echo esc_html(__('Refresh page preview', 'ait-multilingual-translate')); ?></a></p>
                </div>
                <p><?php echo esc_html(__('Publishing a translation later may change matching text on other pages.', 'ait-multilingual-translate')); ?></p>
                <div class="aw-line"><a href="<?php echo esc_url(AITMT_Workspace::url('settings',array(),'aitmt-provider')); ?>"><?php echo esc_html(__('Settings', 'ait-multilingual-translate')); ?></a><a href="<?php echo esc_url(AITMT_Workspace::url('usage')); ?>"><?php echo esc_html(__('Usage & costs', 'ait-multilingual-translate')); ?></a></div>
            </aside>
        </section>
        <?php
    }
}
