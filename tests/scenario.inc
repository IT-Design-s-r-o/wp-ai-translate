global $wpdb;
verify_release(AITMT_VERSION==='0.4.30','current version');
foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(AITMT_PLUGIN_DIR)) as $f) {
 if($f->getExtension()==='php')token_get_all(file_get_contents($f->getPathname()),TOKEN_PARSE);
}
echo "PHP syntax OK\n";
function verify_release($ok,$label){echo ($ok?"OK ":"FAIL ").$label."\n";}
$_GET['page']='ait-multilingual-translate';
update_option('aitmt_options',array_replace(aitmt_fallback_options(),['interface_language'=>'ru_RU','source_language'=>'en','enabled_languages'=>['en','ru','cs','ka','uk'],'provider'=>'google_translate','google_translate_api_key'=>'mock','draft_mode'=>'0','auto_translate'=>'1']));
$o=aitmt_fallback_options();
$_GET['page']='ait-multilingual-translate-settings';
update_option('aitmt_last_error','2026-12-26 10:32:54 - Run limit reached. Review remaining work.');
ob_start();aitmt_fallback_settings_page();file_put_contents('/tmp/settings',ob_get_clean());
$_GET['page']='ait-multilingual-translate';
$front=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Agency','post_content'=>'<p>Sample pitch</p>']);
update_option('show_on_front','page');update_option('page_on_front',$front);
$extra=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Research','post_content'=>'<p>Other service</p>']);
register_post_type('elementor_library',['public'=>true]);
$pop=wp_insert_post(['post_type'=>'elementor_library','post_status'=>'publish','post_title'=>'Ask us']);
update_post_meta($pop,'_elementor_template_type','popup');
function lab($i,$len,$t){
 $txt=$t.' '.chr(65+intdiv($i,26)).chr(65+$i%26);
 return substr($txt.' explore products and services for every small business now',0,$len);
}
$chunks=[];$popup=[];
for($i=0;$i<41;$i++){
 $popup[]=lab($i,26,'Dialog');
 $chunks[]=['id'=>'x'.$i,'widgetType'=>'heading','settings'=>['title'=>$popup[$i]]];
}
update_post_meta($pop,'_elementor_data',wp_slash(wp_json_encode($chunks)));
$units=array_values(AITMT_Popups::units($pop,$o));
echo 'units '.count($units).PHP_EOL;
$tags=[];$sources=[];
foreach(array_merge([17,17,17,28,28,28,24,24,25,47],array_fill(0,14,49)) as $i=>$len){
 $sources[]=$i===8?"Helpful description field":lab($i,$len,'Area');
 $tags[]='<p>'.$sources[$i].'</p>';
}
wp_update_post(['ID'=>$front,'post_content'=>implode('',$tags)]);
$t=aitmt_fallback_translation_table_sql();
$js=0;
$s=AITMT_Coverage_Report::begin($o);$owner='post:'.$front;
foreach(['ru'=>3,'cs'=>1,'uk'=>3,'ka'=>2] as $lang=>$saved){
 $s['rows'][$owner][$lang]=[0,24];
 foreach($sources as $i=>$v)if(($lang==='cs'&&$i!==8)||($lang==='ka'&&$i<3)||($lang==='ru'&&$i>=3&&$i<6)||($lang==='uk'&&$i>=6&&$i<=8)){
  $s['needs'][$owner][aitmt_fallback_translation_hash($v)][$lang]=true;
 }
 foreach($units as $i=>$u){
  if($i<$saved)aitmt_fallback_save_translation($u['text'],['ru'=>'Слово','ka'=>'ტექსტი','uk'=>'Слово','cs'=>'Text'][$lang],'en',$lang,'published','elementor_popup',$pop,$u['field_key']);
  elseif($lang==='ru'&&$i<5)aitmt_fallback_save_translation($u['text'],'សេវាកម្ម','en',$lang,'published','elementor_popup',$pop,$u['field_key']);
  elseif($js++<44)aitmt_fallback_enqueue_translation($u['text'],'en',$lang,'elementor_popup',$pop,$u['field_key']);
 }
}
$s['done']=true;$s['time']=time();$s['pages']=1;$s['checked']=4;update_option(AITMT_Coverage_Report::KEY,$s,false);
update_option('aitmt_provider_usage',['google_translate_'.gmdate('Ym')=>30369]);
$requests=[];
add_filter('pre_http_request',function($r,$a,$url)use(&$requests){
 if(strpos($url,'translation.googleapis.com')===false)return new WP_Error('offline');
 $d=json_decode($a['body'],true);$requests[]=$d;$list=[];
 foreach($d['q'] as $x)$list[]=['translatedText'=>['ru'=>'Перевод','cs'=>'Příklad','uk'=>'Переклад','ka'=>'თარგმანი'][$d['target']]];
 return ['response'=>['code'=>200,'message'=>'OK'],'body'=>json_encode(['data'=>['translations'=>$list]]),'headers'=>[],'cookies'=>[]];},999,3);
$plan=AITMT_Start::prepare(['op'=>'home_dialogs','stamp'=>$s['stamp'],'budget'=>'saved']);
if(is_wp_error($plan)){echo 'ERROR '.$plan->get_error_message();return;}
$q=$plan['estimate'];
echo json_encode($q,JSON_UNESCAPED_UNICODE).PHP_EOL;
verify_release($q['characters']===5154 && $q['queued']===187 && $q['held']===143 && $plan['found']===65,'187 jobs actual estimate');
verify_release(($q['replacements']??0)===2,'2 flagged results');
function dumpcase($p,$f){set_transient('aitmt_launch_1',$p,1800);ob_start();aitmt_fallback_dashboard_043();$content=ob_get_clean();file_put_contents('/tmp/'.$f,$content);return $content;}
$page=dumpcase($plan,'replay');
verify_release(strpos($page,'· 154')!==false && strpos($page,'19,631')!==false && strpos($page,'запросов · 40')!==false,'screen deficit and month and requests');
$new=AITMT_Start::fit_daily($plan,$plan['run']);
if(is_wp_error($new)){echo 'ERROR '.$new->get_error_message();return;}
verify_release($plan['ids']===$new['ids'] && $new['limits']===['quota_daily_chars'=>5154] && $new['cap']===5154 && !$requests,'limited preview, no traffic');
dumpcase($new,'adjusted');
$ok=AITMT_Start::launch($new,$new['run']);
if(is_wp_error($ok)){echo 'ERROR '.$ok->get_error_message();return;}
$cycles=0;
for($i=0;$i<50;$i++){
 aitmt_fallback_cron_process_queue();$w=aitmt_fallback_worker_state();
 if($w['status']==='waiting_for_rate_limit'){
  $cycles++;
  $key='aitmt_dispatch_v1_google_translate';
  $state=json_decode($wpdb->get_var("SELECT option_value FROM {$wpdb->options} WHERE option_name='$key'"),true);
  $state['seconds']=[];
  $wpdb->update($wpdb->options,['option_value'=>wp_json_encode($state)],['option_name'=>$key]);
  $w['retry_at']=time()-1;update_option('aitmt_worker_state',$w,false);
 }elseif($w['status']!=='running')break;
}
echo $w['status'].' '.$w['last_message'].' req='.count($requests).' simulated rate windows '.$cycles.' chars='.aitmt_fallback_provider_chars_used('google_translate',gmdate('Ymd')).PHP_EOL;
verify_release($w['status']==='completed' && array_sum(array_map(function($r){return count($r['q']);},$requests))===187,'all jobs completed');
verify_release(aitmt_fallback_options()['quota_daily_chars']==5000 && aitmt_fallback_provider_chars_used('google_translate',gmdate('Ymd'))===5154,'persistent limits unchanged, spend accounted');
