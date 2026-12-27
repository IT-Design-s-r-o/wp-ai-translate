<?php
defined('ABSPATH') || exit;

/** Bounded anonymous discovery. Content is not a provider request or permission to translate. */
final class AITMT_Public_Coverage {
    const LEGACY_REASON = 'Skipped unsafe, excluded, obsolete, or unpublished queue item before provider request.';

    public static function private_post($post) {
        if (!$post instanceof WP_Post) { return false; }
        if (!AITMT_Scanner::is_published($post)) { return true; }
        if (function_exists('wc_get_page_id') && in_array((int) $post->ID, array_map('wc_get_page_id', array('cart','checkout','myaccount')), true)) { return true; }
        foreach (array('woocommerce_cart','woocommerce_checkout','woocommerce_my_account','woocommerce_order_tracking') as $tag) {
            if (has_shortcode($post->post_content, $tag)) { return true; }
        }
        return (bool) preg_match('~<!--\s*wp:woocommerce/(?:cart|checkout|order-confirmation|my-account)(?:[\s/-])~i', $post->post_content);
    }

    public static function identity($id, $kind, $o, $inspect=false) {
        // Field exclusions apply to individual authored units during read-only inspection.
        // Unattributed runtime collection and recovery must still fail closed.
        if (!$id || (!$inspect && !empty($o['scanner_exclusions'])) || aitmt_fallback_source_type_is_excluded('page_load')) { return false; }
        $selection = AITMT_Scanner::selection($o);
        if ($kind === 'term') {
            $term = get_term($id, 'product_cat');
            if (!$term || is_wp_error($term) || empty($selection['taxonomies']) || AITMT_Scanner::object_excluded('taxonomy',$id,$o)) { return false; }
            $version = $term->slug . ':' . $term->description;
        } else {
            $post = get_post($id);
            if (!$post || !in_array($post->post_type,array('page','post','product'),true) || self::private_post($post)
                || (!AITMT_Scanner::source_enabled_for_post_type($post->post_type,$selection) && !('page'===$post->post_type && !empty($selection['elementor_pages']))) || AITMT_Scanner::object_excluded('page_load',$id,$o)) { return false; }
            $version = $post->post_modified_gmt;
        }
        $url=self::link($id,$kind);
        if (!$url) { return false; }
        $path=strtolower((string)wp_parse_url($url,PHP_URL_PATH));
        foreach (preg_split('/\R/',(string)($o['runtime_excluded_paths']??'')) as $pattern) {
            $pattern=strtolower(trim($pattern));
            if ($pattern!=='' && strpos($path,$pattern)!==false) { return false; }
        }
        return array((int)$id, 'public_' . $kind . ':' . substr(hash('sha256',$version),0,16));
    }

    public static function current_origin($o,&$reason=null,$inspect=false) {
        $reason='private_or_excluded_context';
        $keys=array('lang','aitmt_lang');
        if (self::scan_pair()) { $keys[]='aitmt_scan'; $keys[]='page_id'; $keys[]='p'; $keys[]='product'; $keys[]='product_cat'; }
        if (is_admin() || wp_doing_ajax() || is_user_logged_in() || is_preview() || is_customize_preview()
            || array_diff(array_keys($_COOKIE),array('aitmt_language','aitmt_wc_proof')) || array_diff(array_keys($_GET),$keys)
            || aitmt_fallback_is_unsafe_page_load_request() || aitmt_fallback_is_woocommerce_private_request()) { return false; }
        if (AITMT_Storefront::native_store_output()) { $reason='localized_storefront_not_source'; return false; }
        if (is_singular()) { return self::identity(get_queried_object_id(),'post',$o,$inspect); }
        if (is_tax('product_cat') && !is_paged() && !is_feed()) {return self::identity(get_queried_object_id(),'term',$o,$inspect);}
        $reason='unsupported_public_context';
        if (!self::scan_pair() || is_404() || is_feed() || is_search() || is_paged()) {return false;}
        global $wp;
        $path=wp_parse_url(aitmt_fallback_request_uri(true),PHP_URL_PATH);
        $shop=function_exists('wc_get_page_id')?(int)wc_get_page_id('shop'):0;
        $blog=(int)get_option('page_for_posts');
        $archives=array();
        if ($shop>0 && (is_post_type_archive('product') || (function_exists('is_shop') && is_shop()) || (($wp->matched_query??'')==='post_type=product' && get_query_var('post_type')==='product'))) {$archives[]=$shop;}
        if ($blog>0 && is_home() && 'page'===get_option('show_on_front') && get_queried_object_id()===$blog) {$archives[]=$blog;}
        foreach ($archives as $id) {
            $url=self::link($id,'post');
            if ($url && get_post_type($id)==='page' && untrailingslashit($path)===untrailingslashit(wp_parse_url($url,PHP_URL_PATH))) {
                $reason='private_or_excluded_context';
                return self::identity($id,'post',$o,$inspect);
            }
        }
        return false;
    }

    public static function row_reason($row,$o) {
        if ('1' !== ($o['queue_missing'] ?? '') || '1' !== ($o['runtime_db_storage'] ?? '')) { return 'runtime_collection_disabled'; }
        $field = $row['field_key'] ?? '';
        if (!preg_match('/^public_(post|term):[a-f0-9]{16}$/D',$field,$m)) { return 'runtime_public_origin_unverified'; }
        $origin = self::identity(absint($row['object_id'] ?? 0),$m[1],$o);
        return $origin && $origin[1] === $field ? '' : 'runtime_source_changed_private_or_excluded';
    }

    public static function quota_changed($old,$new) {
        $state=get_option('aitmt_worker_state',array());
        $old = wp_parse_args($old, aitmt_fallback_default_options());
        $new = wp_parse_args($new, aitmt_fallback_default_options());
        $limits=array('waiting_for_daily_quota'=>array('quota_daily_chars','quota_requests_per_day'),'waiting_for_monthly_quota'=>array('quota_monthly_chars'));
        if(empty($state['started_at']) || !isset($limits[$state['status']??'']) || aitmt_fallback_provider_cooldown_remaining()>0){return;}
        foreach($limits[$state['status']] as $key){
            $was=(int)($old[$key]??0); $now=(int)($new[$key]??0);
            if($was>0 && ($now>$was || $now===0)){
                // Wake the authorized worker; its atomic reservation still decides admission.
                set_transient('aitmt_local_quota_wake',array($state['started_at'],$state['status'],$state['retry_at']??0),HOUR_IN_SECONDS);
                aitmt_fallback_schedule_worker_now($state);
                break;
            }
        }
    }

    private static function link($id,$kind) {
        $url = $kind==='term' ? get_term_link((int)$id,'product_cat') : get_permalink($id);
        if (!$url || is_wp_error($url)) { return false; }
        $p=wp_parse_url($url); $h=wp_parse_url(home_url('/'));
        if (!$p || !in_array($p['scheme'] ?? '',array('http','https'),true) || (isset($p['query']) && !preg_match('/^(?:p|page_id)='.absint($id).'$/D',$p['query'])) || isset($p['fragment']) || isset($p['user']) || isset($p['pass'])) { return false; }
        foreach(array('scheme','host','port') as $k){ if (($p[$k] ?? '')!==($h[$k] ?? '')) {return false;} }
        if(preg_match('~/(?:wp-admin|wp-json|wp-login\.php|cart|checkout|my-account|order-pay|order-received)(?:/|$)~i',$p['path'] ?? '')) {return false;}
        return $url;
    }

    private static function proof($origin,$nonce) {
        return hash_hmac('sha256', implode('|',$origin).'|'.$nonce,wp_salt('auth'));
    }
    private static function scan_pair() {
        $challenge=$_SERVER['HTTP_X_AITMT_SCAN']??'';
        return is_string($challenge) && preg_match('/^[a-f0-9]{32}$/D',$challenge) && $challenge===($_GET['aitmt_scan']??null);
    }
    public static function attest() {
        if (!isset($_SERVER['HTTP_X_AITMT_SCAN']) && !isset($_GET['aitmt_scan'])) {return;}
        nocache_headers();
        do_action('litespeed_control_set_nocache','anonymous scanner preview');
        if (!self::scan_pair() || !empty($_COOKIE)) {status_header(403);exit;}
        $nonce = (string) $_SERVER['HTTP_X_AITMT_SCAN'];
        $target=aitmt_fallback_current_language();
        $audit=isset($_SERVER['HTTP_X_AITMT_AUDIT']) && is_string($_SERVER['HTTP_X_AITMT_AUDIT'])
            && hash_equals(self::proof(array('audit',$target),$nonce),$_SERVER['HTTP_X_AITMT_AUDIT']);
        $origin=self::current_origin(aitmt_fallback_options(),$reason,$audit);
        if (!$origin || (!$audit && $target !== aitmt_fallback_source_language())) {
            $reason=$origin?'source_language_mismatch':$reason;
            header('X-AITMT-Scan-Refusal: '.$reason.'.'.self::proof(array('refused',$reason),$nonce));
            status_header(403);exit;
        }
        if ($audit) { $origin[]=$target; }
        header('X-AITMT-Public-Source: '.self::proof($origin,$nonce));
    }

    public static function fetch($id,$kind,$o,&$reason=null,&$documents=null,$audit_lang='') {
        $reason='private_or_excluded_object';
        $documents_only=is_array($documents) && ''===$audit_lang;
        if ($documents_only) { $audit_lang=aitmt_fallback_source_language(); }
        $origin=self::identity($id,$kind,$o,''!==$audit_lang); $url=self::link($id,$kind);
        if (!$origin && aitmt_fallback_source_type_is_excluded('page_load')) { $reason='page_load_disabled'; }
        elseif (!$origin && !$audit_lang && !empty($o['scanner_exclusions'])) { $reason='field_exclusions'; }
        elseif (!$origin && AITMT_Scanner::object_excluded($kind==='term'?'taxonomy':'page_load',$id,$o)) { $reason='object_excluded'; }
        elseif (!$origin && $kind==='post' && self::private_post(get_post($id))) { $reason='private_page'; }
        elseif (!$origin && $url) {
            $path=strtolower((string)wp_parse_url($url,PHP_URL_PATH));
            foreach (preg_split('/\R/',(string)($o['runtime_excluded_paths']??'')) as $pattern) {
                $pattern=strtolower(trim($pattern));
                if ($pattern!=='' && strpos($path,$pattern)!==false) { $reason='path_excluded'; break; }
            }
        }
        if (!$url) {$reason='ineligible_permalink';}
        if (!$origin || !$url) { return false; }
        $nonce=str_replace('-','',wp_generate_uuid4());
        // Core can provision the signing salt lazily. Resolve it before starting the loopback.
        $headers=array('X-AITMT-Scan'=>$nonce,'Cache-Control'=>'no-cache','Accept'=>'text/html');
        if ($audit_lang) {
            $origin[]=$audit_lang;
            $headers['X-AITMT-Audit']=self::proof(array('audit',$audit_lang),$nonce);
        }
        $expected_proof=self::proof($origin,$nonce);
        $url=add_query_arg(array('lang'=>$audit_lang?:aitmt_fallback_source_language(),'aitmt_scan'=>$nonce),$url);
        // A step visits at most two objects. Allow a cold WooCommerce render without retrying the URL.
        $response=wp_safe_remote_get($url,array('timeout'=>12,'redirection'=>0,'limit_response_size'=>524289,'cookies'=>array(),
            'headers'=>$headers));
        // Classify locally. Transport messages, URLs, response headers and bodies can contain secrets.
        if (is_wp_error($response)) {
            $message=$response->get_error_message(); $reason='http_transport_error';
            foreach(array('timeout'=>'~(?:cURL error 28\b|timed?\s*out|timeout)~i','dns_failure'=>'~(?:cURL error 6\b|could not resolve|getaddrinfo)~i','tls_failure'=>'~(?:cURL error (?:35|51|60|77)\b|certificate verify|SSL certificate)~i','connection_failure'=>'~(?:cURL error 7\b|connection refused)~i') as $code=>$pattern) {
                if(preg_match($pattern,$message)){$reason=$code;break;}
            }
            if(in_array($response->get_error_code(),array('http_request_not_executed','http_request_rejected'),true)){$reason='http_request_blocked';}
            return false;
        }
        $status=(int)wp_remote_retrieve_response_code($response);
        $cache=(strtolower(trim((string)wp_remote_retrieve_header($response,'x-litespeed-cache')))==='hit')?' (LiteSpeed HIT)':'';
        if($status!==200){
            $reason=(($status>=300 && $status<400)?'redirect_':'http_status_').$status.$cache;
            if($status===403){
                $refusal=(string)wp_remote_retrieve_header($response,'x-aitmt-scan-refusal');
                foreach(array('source_language_mismatch','private_or_excluded_context','unsupported_public_context') as $code){
                    if(hash_equals($code.'.'.self::proof(array('refused',$code),$nonce),$refusal)){$reason=$code;break;}
                }
            }
            return false;
        }
        $proof=(string)wp_remote_retrieve_header($response,'x-aitmt-public-source');
        if($proof==='' || !hash_equals($expected_proof,$proof)){
            $reason=($proof===''?'missing_source_header':'invalid_source_signature').$cache;return false;
        }
        if(stripos((string)wp_remote_retrieve_header($response,'content-type'),'text/html')!==0){$reason='unexpected_content_type';return false;}
        $html=wp_remote_retrieve_body($response);
        if (!$html) {$reason='empty_html';return false;}
        if (strlen($html)>524288 || (int)wp_remote_retrieve_header($response,'content-length')>524288) {$reason='html_size_limit';return false;}
        if (!class_exists('DOMDocument')) {$reason='dom_extension_missing';return false;}
        if ($audit_lang && !$documents_only) { return AITMT_Coverage_Report::parse($html,$o,$reason,$audit_lang===aitmt_fallback_source_language(),$id,$kind); }
        $reason='dom_parse_failed';
        $dom=new DOMDocument();
        if (!@$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)) {return false;}
        $body=$dom->getElementsByTagName('body')->item(0);
        if (!$body) {return false;}
        if (is_array($documents)) {
            $xpath=new DOMXPath($dom);
            foreach ($xpath->query('.//*[@data-elementor-id and @data-elementor-type]',$body) as $wrapper) {
                $doc=absint($wrapper->getAttribute('data-elementor-id'));
                if (!$doc || $doc===$id) { continue; }
                if (!isset($documents[$doc]) && count($documents)>=32) { break; }
                $documents[$doc]=$documents[$doc]??array();
                foreach ($xpath->query('.//*[@data-id and (@data-widget_type or @data-element_type="widget")]',$wrapper) as $widget) {
                    $key=sanitize_key($widget->getAttribute('data-id'));
                    if ($key && strlen($key)<=64) { $documents[$doc][$key]=true; }
                    if (count($documents[$doc])>=512) { break; }
                }
            }
            $reason='';
            return array();
        }
        $texts=array(); $attrs=array(); aitmt_fallback_collect_translation_nodes($body,$texts,$attrs);
        $units=array();
        foreach(array_merge($texts, '1'===($o['translate_attributes']??'0')?$attrs:array()) as $item){
            $units[$item['hash']]=$item['source']; if(count($units)>=160){break;}
        }
        $reason='';return $units;
    }

    // A cursor advances over raw IDs, including rejected objects. No whole-site query.
    public static function catalog($o,&$cursor,&$excluded,$inspect=false) {
        $types=array_values(array_filter(array('page','post','product'),static function($t)use($o){return AITMT_Scanner::source_enabled_for_post_type($t,AITMT_Scanner::selection($o)) || ('page'===$t && !empty(AITMT_Scanner::selection($o)['elementor_pages']));}));
        $list=array();
        if($cursor['kind']==='post'){
            global $wpdb;
            $ids=$types?$wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_status='publish' AND ID>%d AND post_type IN (".implode(',',array_fill(0,count($types),'%s')).") ORDER BY ID LIMIT 40",array_merge(array($cursor['after']),$types))):array();
            foreach($ids as $id){$cursor['after']=(int)$id;if(self::identity($id,'post',$o,$inspect)){$list[]=array((int)$id,'post');}else{$excluded++;}}
            if(count($ids)<40){$cursor=array('kind'=>'term','after'=>0);}
        }elseif($cursor['kind']==='term'){
            $terms=taxonomy_exists('product_cat') && !empty(AITMT_Scanner::selection($o)['taxonomies']) ? get_terms(array('taxonomy'=>'product_cat','fields'=>'ids','number'=>10,'offset'=>$cursor['after'],'orderby'=>'term_id','order'=>'ASC','hide_empty'=>true)):array();
            if(is_wp_error($terms)){wp_die(esc_html__('Could not enumerate product categories. Retry the preview.','ait-multilingual-translate'));}
            foreach($terms as $id){if(self::identity($id,'term',$o,$inspect)){$list[]=array((int)$id,'term');}else{$excluded++;}}
            $cursor['after']+=count($terms);
            if(count($terms)<10){$cursor=null;}
        }
        return $list;
    }

    private static function key(){return 'aitmt_deep_046_'.get_current_user_id();}
    private static function candidates($units,$lang,$source){
        global $wpdb;
        if (!$units) {return array();}
        $table=aitmt_fallback_translation_table_sql();
        $missing=array_diff_key($units,aitmt_fallback_get_existing_translations($units,$source,$lang,true,true));
        if (!$table || !$missing) {return array();}
        $slots=implode(',',array_fill(0,count($missing),'%s'));
        $rows=$wpdb->get_results($wpdb->prepare("SELECT id,source_hash,status,source_type,failed_reason,translated_text,provider,attempt_count FROM {$table} WHERE context='html' AND source_language=%s AND target_language=%s AND source_hash IN ($slots)",array_merge(array($source,$lang),array_keys($missing))),ARRAY_A);
        $result=array_fill_keys(array_keys($missing),0);
        foreach($rows as $r){
            $hash=$r['source_hash'];
            if ($r['source_type']==='page_load' && $r['status']==='skipped' && $r['translated_text']==='' && !in_array($r['provider'],array('manual','import'),true)
                && (int)$r['attempt_count']<aitmt_fallback_retry_limit() && in_array($r['failed_reason'],array(self::LEGACY_REASON,'runtime_public_origin_unverified','runtime_source_changed_private_or_excluded'),true)) {
                $result[$hash]=(int)$r['id'];
            }else{unset($result[$hash]);}
        }
        return $result;
    }

    public static function handle() {
        if (!current_user_can('manage_options')) {wp_die(esc_html__('Permission denied.','ait-multilingual-translate'),'',403);}
        check_admin_referer('aitmt_deep_scan');
        global $wpdb;
        $ajax=wp_doing_ajax(); $key=self::key(); $op=sanitize_key(wp_unslash($_POST['scan_op'] ?? ''));
        if($op!=='status'){
            $mutex='aitmt_deep_'.md5(DB_NAME.':'.$wpdb->prefix.':'.$key);
            if(1!==(int)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,0)',$mutex))){
                wp_die(esc_html__('Another tab is scanning. Refresh progress.','ait-multilingual-translate'),'',array('response'=>409));
            }
            try{
                $current=get_transient($key);
                if(($ajax || isset($_POST['revision'])) && ($current['revision']??'')!==sanitize_text_field(wp_unslash($_POST['revision']??''))){
                    wp_die(esc_html__('Preview changed. Refresh progress.','ait-multilingual-translate'),'',array('response'=>409));
                }
                self::step($op,$key,$current);
            }finally{$wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$mutex));}
        }
        if($ajax){
            ob_start(); self::panel(true); $html=ob_get_clean();
            wp_send_json_success(array('html'=>$html));
        }
        wp_safe_redirect(admin_url('admin.php?page='.AITMT_PUBLIC_SLUG.'-scanner#aitmt-deep'));exit;
    }
    private static function step($op,$key,$s){
        $o=aitmt_fallback_options();
        if(in_array($op,array('pause','resume'),true) && $s){
            $s['paused']=$op==='pause';$s['revision']=wp_generate_uuid4();set_transient($key,$s,HOUR_IN_SECONDS);return;
        }
        if(!empty($s['paused']) && $op!=='stop'){wp_die(esc_html__('Resume the preview first.','ait-multilingual-translate'));}
        if ($op==='start'){
            $s=array('cursor'=>array('kind'=>'post','after'=>0),'excluded'=>0,'eligible'=>0,'prior'=>0,'prior_ok'=>0,'resume_key'=>'','list'=>array(),'at'=>0,'ok'=>0,'pages'=>array(),'langs'=>aitmt_fallback_queue_targets(),'source'=>aitmt_fallback_source_language(),'jobs'=>array(),'chars'=>0,'recovery'=>0,'added'=>0,'mode'=>'preview');
        }elseif(!$s){wp_die(esc_html__('Preview expired. Start a new scan.','ait-multilingual-translate'));}
        if($op==='more' && in_array($s['mode'],array('preview','done'),true)){
            // Advance only on an explicit action: unconfirmed proposals are not queued.
            $s['jobs']=array();$s['recovery']=0;$s['chars']=0;$s['mode']='preview';$op='next';
        }
        if ($op==='stop'){delete_transient($key);}
        elseif (in_array($op,array('start','next'),true) && $s['mode']==='preview'){
            if(count($s['jobs'])>=1500){wp_die(esc_html__('Review or discard the current proposals before continuing.','ait-multilingual-translate'));}
            if($s['at']===count($s['list']) && $s['cursor']!==null){
                if(count($s['list'])>=200){
                    if($s['jobs']){wp_die(esc_html__('Review the current batch before continuing.','ait-multilingual-translate'));}
                    $s['prior']+=$s['at'];$s['prior_ok']+=$s['ok'];$s['at']=$s['ok']=0;$s['list']=$s['pages']=$s['reasons']=array();
                }
                $chunk=self::catalog($o,$s['cursor'],$s['excluded']);$s['list']=array_merge($s['list'],$chunk);$s['eligible']+=count($chunk);
            }
            for($n=0;$n<2 && $s['at']<count($s['list']);$n++){
                list($id,$kind)=$s['list'][$s['at']]; $units=self::fetch($id,$kind,$o,$reason);
                $pagekey=$kind.':'.$id; $s['pages'][$pagekey]=$units===false?'unverified':count($units);
                if($units===false){$s['reasons'][$pagekey]=$reason;$s['at']++;$s['resume_key']='';continue;}
                $proposals=array();
                foreach($s['langs'] as $lang){
                    foreach(self::candidates($units,$lang,$s['source']) as $hash=>$row){
                        $job=$lang.'|'.$hash;
                        $proposals[$job]=array($hash,$row);
                    }
                }
                ksort($proposals,SORT_STRING);
                foreach($proposals as $job=>$proposal){
                    if(strcmp($job,$s['resume_key'])<=0 || isset($s['jobs'][$job])){continue;}
                    if(count($s['jobs'])>=1500){break 2;}
                    list($hash,$row)=$proposal;$s['resume_key']=$job;
                    $s['jobs'][$job]=array($id,$kind,$row);$s['chars']+=aitmt_fallback_text_length($units[$hash]);if($row){$s['recovery']++;}
                }
                $s['ok']++;$s['at']++;$s['resume_key']='';unset($s['reasons'][$pagekey]);
            }
            if($s['cursor']===null && $s['at']===count($s['list'])){
                $totals=array();
                foreach($s['jobs'] as $job=>$item){
                    list($lang)=explode('|',$job,2);
                    $k=$item[1].':'.$item[0];
                    $totals[$k][$lang]=1+($totals[$k][$lang]??0);
                }
                update_option('aitmt_last_public_survey',array('at'=>time(),'source'=>$s['source'],'eligible'=>$s['eligible'],'verified'=>$s['prior_ok']+$s['ok'],'excluded'=>$s['excluded'],'pages'=>$s['pages'],'missing'=>$totals,'reasons'=>$s['reasons']??array()),false);
            }
            $s['revision']=wp_generate_uuid4(); set_transient($key,$s,HOUR_IN_SECONDS);
        }elseif($op==='apply' || $op==='continue'){
            if ($op==='apply' && ($s['mode']!=='preview' || empty($_POST['confirmed']) || !hash_equals($s['revision'],sanitize_text_field(wp_unslash($_POST['revision']??''))))) {wp_die(esc_html__('Confirm the current preview.','ait-multilingual-translate'));}
            if ($op==='continue' && $s['mode']!=='apply'){wp_die('Invalid scan state');}
            if('1'!==($o['queue_missing']??'') || '1'!==($o['runtime_db_storage']??'') || $s['source']!==aitmt_fallback_source_language()){wp_die(esc_html__('Check the source language and enable runtime collection and storage before adding jobs.','ait-multilingual-translate'));}
            if($op==='apply'){$s['confirmed']=count($s['jobs']);$s['recovered']=0;}
            $s['mode']='apply'; $lock=aitmt_fallback_acquire_queue_lock('deep_scan_apply');
            if(is_wp_error($lock)){wp_die(esc_html__('Queue busy. Retry this step later.','ait-multilingual-translate'));}
            try{
                global $wpdb;
                $batch=reset($s['jobs']);
                if($batch){
                    list($id,$kind)=$batch; $units=self::fetch($id,$kind,$o);
                    $origin=self::identity($id,$kind,$o); $allowed=array();
                    foreach(array_intersect($s['langs'],aitmt_fallback_queue_targets()) as $lang){$allowed[$lang]=self::candidates($units?:array(),$lang,$s['source']);}
                    foreach($s['jobs'] as $job=>$meta){
                        if($id!==$meta[0] || $kind!==$meta[1]){continue;}
                        list($lang,$hash)=explode('|',$job,2); unset($s['jobs'][$job]);
                        if(!$origin || !isset($allowed[$lang][$hash]) || $allowed[$lang][$hash]!==$meta[2]){continue;}
                        if($meta[2]){
                            $updated=$wpdb->update(aitmt_fallback_translation_table(),array('status'=>'queued','object_id'=>$origin[0],'field_key'=>$origin[1],'failed_reason'=>'','batch_id'=>''),
                                array('id'=>$meta[2],'status'=>'skipped','translated_text'=>'','source_type'=>'page_load','source_hash'=>$hash,'target_language'=>$lang));
                        }else{$updated=aitmt_fallback_enqueue_translation($units[$hash],$s['source'],$lang,'page_load',$origin[0],$origin[1]);}
                        $s['added']+=(int)(bool)$updated;
                        if($meta[2] && $updated){$s['recovered']=1+($s['recovered']??0);}
                    }
                }
                if(!$s['jobs']){$s['mode']='done';}
                $s['revision']=wp_generate_uuid4();
                set_transient($key,$s,HOUR_IN_SECONDS);
            }finally{aitmt_fallback_release_queue_lock($lock);}
        }
    }

    private static function button($op,$label,$revision=''){
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        wp_nonce_field('aitmt_deep_scan');
        echo '<input type="hidden" name="action" value="aitmt_deep_scan"><input type="hidden" name="scan_op" value="'.esc_attr($op).'">';
        if(!$revision){$state=get_transient(self::key());$revision=$state['revision']??'';}
        echo '<input type="hidden" name="revision" value="'.esc_attr($revision).'">';
        if($op==='apply'){echo '<label><input required type="checkbox" name="confirmed" value="1"> '.esc_html__('I confirm the reviewed jobs and estimated usage.','ait-multilingual-translate').'</label> ';}
        submit_button($label,'secondary','submit',false);echo '</form>';
    }
    public static function panel($compact=false){
        global $wpdb;
        echo '<section id="aitmt-deep" class="aitmt-work-area"><h2>'.esc_html__('Public HTML scan and recovery','ait-multilingual-translate').'</h2><p>'.esc_html__('An empty queue is not a coverage report. Discovery reads the public catalog in batches, with up to 160 strings per URL and 1,500 proposals per review. No provider calls. JavaScript and AJAX are not executed.','ait-multilingual-translate').'</p>';
        if (!empty(aitmt_fallback_options()['scanner_exclusions'])) {
            echo '<p class="notice notice-info inline">'.esc_html(AITMT_Start::t('Field exclusions prevent automatic recovery from raw HTML. Check public translations on the Overview tab.','При исключённых полях восстановление из HTML ограничено. Проверка переводов доступна в обзоре.','გამონაკლისების გამო აღდგენა შეზღუდულია.')).' <a href="'.esc_url(AITMT_Workspace::url('',array(),'aitmt-coverage')).'">'.esc_html(AITMT_Start::t('Overview','Обзор','მიმოხილვა')).' →</a></p>';
        }
        $s=get_transient(self::key());
        echo '<div id="aitmt-scan-controls" data-revision="'.esc_attr($s['revision']??'').'">';
        if(!$s){self::button('start',__('Preview public pages','ait-multilingual-translate'));}
        else{
            /* translators: 1: eligible objects discovered, 2: checked, 3: verified, 4: awaiting checks, 5: unavailable, 6: excluded. */
            echo '<p>'.esc_html(sprintf(__('Eligible discovered: %1$d; checked: %2$d; verified: %3$d; pending among discovered: %4$d; unavailable: %5$d; excluded: %6$d.','ait-multilingual-translate'),$s['eligible'],$s['prior']+$s['at'],$s['prior_ok']+$s['ok'],count($s['list'])-$s['at'],$s['prior']+$s['at']-$s['prior_ok']-$s['ok'],$s['excluded'])).'</p>';
            if($s['cursor']!==null){echo '<p>'.esc_html__('Catalog enumeration is not finished. More objects may remain.','ait-multilingual-translate').'</p>';}
            /* translators: 1: proposed jobs, 2: recoverable jobs, 3: source characters, 4: jobs added after confirmation. */
            echo '<p>'.esc_html(sprintf(__('Current review: %1$d jobs, %2$d recoverable, %3$d characters. Added: %4$d.','ait-multilingual-translate'),count($s['jobs']),$s['recovery'],$s['chars'],$s['added'])).'</p>';
            if(aitmt_fallback_active_provider()==='google_translate'){
                /* translators: %s: estimated US dollar amount before credits. */
                echo '<p>'.esc_html(sprintf(__('Google estimate before credits: US$%s. Actual billing depends on your account.','ait-multilingual-translate'),number_format_i18n($s['chars']*20/1000000,4))).'</p>';
            }else{echo '<p>'.esc_html__('Cost unknown; depends on the provider and plan.','ait-multilingual-translate').'</p>';}
            if($s['pages']){echo '<details><summary>'.esc_html__('Observed public objects and string counts','ait-multilingual-translate').'</summary>';foreach($s['pages'] as $page=>$count){echo '<div>'.esc_html($page.' : '.($s['reasons'][$page]??$count)).'</div>';}echo '</details>';}
            $adding=$s['mode']!=='preview';
            $maximum=$adding?($s['confirmed']??0):($s['cursor']===null?$s['eligible']:0);
            $value=$adding?max(0,$maximum-count($s['jobs'])):$s['prior']+$s['at'];
            echo '<progress aria-label="'.esc_attr__('Scan step progress','ait-multilingual-translate').'"'.($maximum?' max="'.absint($maximum).'" value="'.absint($value).'"':'').'></progress> ';
            if($maximum){echo esc_html(round(100*$value/$maximum).'%');}
            /* translators: 1: confirmed jobs, 2: outstanding rechecks, 3: recovered jobs. */
            if($adding){echo '<p>'.esc_html(sprintf(__('Confirmed: %1$d; awaiting recheck: %2$d; recovered: %3$d.','ait-multilingual-translate'),$maximum,count($s['jobs']),$s['recovered']??0)).'</p>';}
            if(!empty($s['paused'])){self::button('resume',__('Resume preview','ait-multilingual-translate'));}
            elseif($s['mode']==='preview'){
                if(count($s['jobs'])>=1500 || ($s['cursor']!==null && $s['at']===count($s['list']) && $s['at']>=200 && $s['jobs'])){
                    self::button('more',__('Discard these proposals and continue discovery','ait-multilingual-translate'));
                }elseif($s['at']<count($s['list']) || $s['cursor']!==null){
                    self::button('next',__('Scan next pages','ait-multilingual-translate'));
                    self::button('pause',__('Pause discovery','ait-multilingual-translate'));
                }
                if($s['jobs']){self::button('apply',__('Recheck and add reviewed jobs','ait-multilingual-translate'),$s['revision']);}
            }elseif($s['mode']==='apply'){self::button('continue',__('Continue adding confirmed jobs','ait-multilingual-translate'));self::button('pause',__('Pause adding jobs','ait-multilingual-translate'));}
            elseif($s['cursor']!==null || $s['at']<count($s['list'])){self::button('more',__('Continue discovery','ait-multilingual-translate'));}
            self::button('stop',__('Discard scan preview','ait-multilingual-translate'));
        }
        echo '</div>';
        if($compact){echo '</section>';return;}
        $table=aitmt_fallback_translation_table_sql();
        $survey=get_option('aitmt_last_public_survey',array());
        if(isset($survey['at'])){
            echo '<details><summary>'.esc_html__('Last completed sample: eligible missing jobs by object and language at discovery','ait-multilingual-translate').'</summary><p>'.esc_html(wp_date('Y-m-d H:i T',$survey['at']).' / '.$survey['source']).'</p><ul>';
            foreach($survey['pages'] as $page=>$observed){
                $counts=array();
                foreach($survey['missing'][$page]??array() as $lang=>$num){$counts[]=$lang.': '.(int)$num;}
                echo '<li>'.esc_html($page.' / '.($observed==='unverified'?($survey['reasons'][$page]??__('Unverified (repeat preview for details)','ait-multilingual-translate')):($counts?implode(', ',$counts):'0'))).'</li>';
            }
            echo '</ul></details>';
        }
        if($table && aitmt_fallback_translation_table_exists()){
            $rows=$wpdb->get_results($wpdb->prepare("SELECT target_language,source_type,status,COUNT(*) AS jobs FROM {$table} WHERE source_language=%s GROUP BY target_language,source_type,status ORDER BY target_language,source_type,status",aitmt_fallback_source_language()),ARRAY_A);
            echo '<details><summary>'.esc_html__('Stored jobs by language, source and status (independent of worker sessions)','ait-multilingual-translate').'</summary><ul>';
            $targets=aitmt_fallback_queue_targets();
            foreach($rows as $r){echo '<li>'.esc_html(implode(' / ',$r).(in_array($r['target_language'],$targets,true)?'':' (disabled)')).'</li>';}echo '</ul></details>';
            $reasons=$wpdb->get_results($wpdb->prepare("SELECT failed_reason, COUNT(*) AS jobs FROM {$table} WHERE source_language=%s AND status='skipped' GROUP BY failed_reason ORDER BY jobs DESC LIMIT 15",aitmt_fallback_source_language()),ARRAY_A);
            if($reasons){
                echo '<details><summary>'.esc_html__('Most frequent skip reasons','ait-multilingual-translate').'</summary><ul>';
                foreach($reasons as $r){
                    $reason=preg_match('/^[a-z_]{1,80}$/D',(string)$r['failed_reason'])?$r['failed_reason']:__('Legacy or unclassified; revalidate the source','ait-multilingual-translate');
                    echo '<li>'.esc_html($reason.' : '.$r['jobs']).'</li>';
                }
                echo '</ul></details>';
            }
        }
        echo '</section>';
    }
}
