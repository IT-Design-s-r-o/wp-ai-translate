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
update_post_meta($pop,'_elementor_data',wp_slash(wp_json_encode([['id'=>'w1','widgetType'=>'heading','settings'=>['title'=>'Ask now']],['id'=>'w2','widgetType'=>'form','settings'=>['email_to'=>'nobody@example.org','button_text'=>'Notify me','form_fields'=>[['field_type'=>'text','placeholder'=>'Your surname','field_value'=>'SECRET'],['field_type'=>'textarea','placeholder'=>'Describe project'],['field_type'=>'select','field_options'=>"Order|order_code\nSupport|support_code"],['field_type'=>'hidden','field_label'=>'SECRET'],['field_type'=>'acceptance','acceptance_text'=>'Accept terms']]]]])));
$units=AITMT_Popups::units($pop,$o);echo implode(',',array_column($units,'text'))."\n";
$dict=['Ask now'=>'Задать вопрос','Your surname'=>'Ваша фамилия','Notify me'=>'Уведомить','Describe project'=>'Описание проекта','Order'=>'Заказ','Support'=>'Помощь','Accept terms'=>'Принимаю условия','Sample pitch'=>'Предложение'];
$requests=[];
add_filter('pre_http_request',function($r,$a,$url)use(&$requests,$dict){
 if(strpos($url,'translation.googleapis.com')===false)return new WP_Error('offline');
 $d=json_decode($a['body'],true); $requests[]=$d;$list=[];
 foreach($d['q'] as $x){$list[]=['translatedText'=>['ru'=>$dict[$x]??'Перевод','cs'=>'Příklad','uk'=>'Переклад','ka'=>'თარგმანი'][$d['target']]];}
 return ['response'=>['code'=>200,'message'=>'OK'],'body'=>json_encode(['data'=>['translations'=>$list]]),'headers'=>[],'cookies'=>[]];},999,3);
$html='<html><body><h2>Sample pitch</h2><div data-elementor-type="popup" data-elementor-id="'.$pop.'" aria-hidden="true" style="display:none"><h2>Ask now</h2><form class="elementor-form"><input type="text" placeholder="Your surname" value="SECRET"><textarea placeholder="Describe project">TYPED</textarea><select><option>Order</option><option value="support_code">Support</option></select><label>Accept terms</label><button type="submit"><span>Notify me</span></button></form></div></body></html>';
wp_set_current_user(0);$_GET['lang']='ru';
$early=aitmt_fallback_translate_html($html);
preg_match('/data-aitmt-pending="([^"]+)"/',$early,$m);
$pending=explode(',',$m[1]??'');
verify_release(count($pending)===7 && !array_diff(array_map('aitmt_fallback_translation_hash',array_column($units,'text')),$pending),'pending markers include only 7 labels');
file_put_contents('/tmp/early',$early);
wp_set_current_user(1);unset($_GET['lang']);
$s=AITMT_Coverage_Report::begin($o);$why='';$orig=AITMT_Coverage_Report::parse($html,$o,$why,true,$front);
verify_release(count($orig)===8,'scan '.count($orig));
foreach ($s['langs'] as $lang) {
 AITMT_Coverage_Report::compare($s,$front,'post',$lang,$orig,$orig);
 $s['home_counts'][$lang]=$s['rows']['post:'.$front][$lang];
 $other=$orig;$other['/html/body/h2/text()']=['Other service',0];
 AITMT_Coverage_Report::compare($s,$extra,'post',$lang,$other,$other);
}
$s['done']=true;$s['time']=time();$s['pages']=2;$s['checked']=8;
update_option(AITMT_Coverage_Report::KEY,$s,false);
function render28($name){ob_start();aitmt_fallback_dashboard_043();file_put_contents('/tmp/'.$name,ob_get_clean());}
render28('report');
$op=TEST_OP;
verify_release(array_sum($s['reasons'])===36,'reused popup counted once per language');
$bad=AITMT_Start::prepare(['op'=>'home_dialogs','stamp'=>'invalid']);
verify_release(is_wp_error($bad),'stale report blocked');
aitmt_fallback_enqueue_translation('Other service','en','ru','page',$extra,'post_content',true);
$oldver=["quote_version"=>"0.4.28","focus"=>"home_dialogs","provider"=>"google_translate","mode"=>"saved"];set_transient("aitmt_launch_1",$oldver,1800);ob_start();AITMT_Start::render(["status"=>"preview"]);$html29=ob_get_clean();verify_release(strpos($html29,"Вернуться к выбору")!==false && strpos($html29,'value="start"')===false,"old quote prompts focused rescan only");delete_transient("aitmt_launch_1");
$opbudget=TEST_OP==='home_dialogs'?'saved':'google';
if ($opbudget==='saved') {
 update_option('aitmt_options',array_replace($o,['quota_daily_chars'=>160,'quota_monthly_chars'=>50000,'quota_requests_per_minute'=>30]));
}
$plan=AITMT_Start::prepare(['op'=>$op,'stamp'=>$s['stamp'],'budget'=>$opbudget]);
if(is_wp_error($plan)){echo 'ERROR '.$plan->get_error_message().$wpdb->last_error;return;}
echo 'jobs='.$plan['estimate']['queued'].' chars='.$plan['cap'].PHP_EOL;
set_transient('aitmt_launch_1',$plan,1800);render28('plan');
if ($opbudget==='saved') {
 $original=$plan;
 $tmp=$plan;
 $tmp['estimate']['characters']=5154;$tmp['estimate']['queued']=187;$tmp['estimate']['held']=143;$tmp['found']=65;
 $tmp['estimate']['google_cost']=.10308;$tmp['limits']=['quota_daily_chars'=>5000];
 $tmp['estimate']['chars_by_language']=['ru'=>['jobs'=>40,'characters'=>1072],'ka'=>['jobs'=>40,'characters'=>1065],'uk'=>['jobs'=>40,'characters'=>1061],'cs'=>['jobs'=>67,'characters'=>1956]];
 $tmp['limits']=[];
 update_option('aitmt_options',array_replace(aitmt_fallback_options(),['quota_daily_chars'=>5000]));
 $meth=new ReflectionMethod('AITMT_Start','signature');$meth->setAccessible(true);$tmp['signature']=$meth->invoke(null);
 set_transient('aitmt_launch_1',$tmp,1800);render28('replay');
 update_option('aitmt_options',array_replace(aitmt_fallback_options(),['quota_daily_chars'=>160]));
 set_transient('aitmt_launch_1',$original,1800);
 verify_release(is_wp_error(AITMT_Start::fit_daily($plan,'bad')),'bad confirmation rejected');
 $bad=$plan;$bad['snapshot']='changed';verify_release(is_wp_error(AITMT_Start::fit_daily($bad,$plan['run'])),'stale snapshot rejected');
 $plan=AITMT_Start::fit_daily($plan,$plan['run']);
 if(is_wp_error($plan)){echo 'ERROR '.$plan->get_error_message();return;}
 verify_release($plan['ids']===$original['ids']&&$plan['cap']===$original['cap']&&$plan['limits']===['quota_daily_chars'=>$plan['cap']],'exact size same IDs');
 verify_release($plan['snapshot']!==$original['snapshot']&&$plan['run']!==$original['run'],'fresh preview');
 verify_release(aitmt_fallback_options()['quota_daily_chars']===160 && aitmt_fallback_worker_state()['status']==='preview','settings and state unchanged');
 verify_release(is_wp_error(AITMT_Start::launch($plan,$original['run'])),'previous run rejected');
 set_transient('aitmt_launch_1',$plan,1800);render28('adjusted');
}
verify_release(!$requests,'no requests yet');
$lp=AITMT_Start::launch($plan,$plan['run']);
if(is_wp_error($lp)){echo 'ERROR '.$lp->get_error_message().$wpdb->last_error;return;}
for($i=0;$i<8;$i++){aitmt_fallback_cron_process_queue();$w=aitmt_fallback_worker_state();if($w['status']!=='running')break;}
echo $w['status'].' '.$w['last_message'].' req='.count($requests)."\n";
$_GET['lang']='ru';$out=aitmt_fallback_translate_html($html);$text=html_entity_decode($out,ENT_QUOTES|ENT_HTML5,'UTF-8');
verify_release(strpos($text,'SECRET')!==false && strpos($text,'TYPED')!==false && strpos($text,'value="Order"')!==false && strpos($text,'value="support_code"')!==false,'unchanged values');
$expected=$op==='dialogs'?28:($op==='home_dialogs'?32:36);
verify_release($plan['estimate']['queued']===$expected,'correct scope '.$op);
verify_release($w['status']==='completed','complete');
verify_release($op==='gaps'||strpos(json_encode($requests),'Other service')===false,'other jobs isolated');
verify_release(strpos(json_encode($requests),'SECRET')===false && strpos(json_encode($requests),'TYPED')===false && strpos(json_encode($requests),'order_code')===false,'no value dispatch');
foreach ($dict as $x=>$y) if ($x!=='Sample pitch'||$op!=='dialogs')verify_release(strpos($text,$y)!==false,'render '.$x);
verify_release(count(AITMT_Popups::lookup($pop,'ru',array_map('aitmt_fallback_translation_hash',array_keys($dict))))===7,'only approved popup fields');
wp_set_current_user(0);
$after=AITMT_Coverage_Report::begin($o);
foreach($after['langs'] as $l){
 $_GET['lang']=$l;
 $data=AITMT_Coverage_Report::parse(aitmt_fallback_translate_html($html),$o,$why,false,$front);
 AITMT_Coverage_Report::compare($after,$front,'post',$l,$orig,$data);
}
verify_release(strpos($out,'data-aitmt-pending')===false,'complete popup needs no refresh');
$expected_live=$op==='dialogs'?28:32;
verify_release(array_sum(array_column($after['totals'],'live'))===$expected_live,'matching public counts');
$probe=$after;
AITMT_Coverage_Report::compare($probe,$extra,'post','ru',$orig,$orig);
verify_release($probe['totals']['ru']['popup_live']===0 && $probe['totals']['ru']['popup']===7,'conflicting popup copy flagged once');
verify_release(array_sum($probe['reasons'])===array_sum(array_column($probe['totals'],'all'))-array_sum(array_column($probe['totals'],'live')),'reason totals');

verify_release(array_sum(array_column($after['totals'],'popup_live'))===28,'public popup verified');
wp_set_current_user(1);
$again=AITMT_Start::prepare(['op'=>'dialogs','budget'=>'google']);
verify_release(!is_wp_error($again)&&!$again['estimate']['queued'],'no repeat work');

render28('setup');
verify_release(!is_wp_error($again) && is_wp_error(AITMT_Start::launch($plan,$plan['run'])),'cannot resubmit spent quote');
