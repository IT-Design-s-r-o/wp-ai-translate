global $wpdb;
$front=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Sample']);
$o=array_replace(aitmt_fallback_options(),['provider'=>'mymemory','source_language'=>'en','enabled_languages'=>['en','de','es']]);
update_option('aitmt_options',$o);
foreach(['de','es'] as $l) aitmt_fallback_save_translation('PDF','PDF','en',$l,'published','page',$front);
function report_check($n){
 global $front;
 $s=AITMT_Coverage_Report::begin(aitmt_fallback_options());
 $labels=['title'=>['PDF',77]];
 foreach(['de','es'] as $l){
  AITMT_Coverage_Report::compare($s,$front,'post',$l,$labels,$labels);
  AITMT_Coverage_Report::compare($s,$front+1,'post',$l,$labels,$labels);
 }
 if(($s['same_count']??0)!==$n||array_sum(array_column($s['totals'],'popup_live'))!==2-$n) throw new Exception('Unexpected comparison');
}
report_check(2);
$row=$wpdb->get_row("SELECT * FROM ".$wpdb->prefix."aitmt_translations WHERE target_language='de' AND source_text='PDF'",ARRAY_A);
$item=['snapshot'=>AITMT_Matrix::snapshot($row,$row,'de'),'text'=>'PDF'];
if(AITMT_Matrix::save([$item])['saved'])throw new Exception('Implicit approval');
$item['keep_original']=true;
if(empty(AITMT_Matrix::save([array_replace($item,['text'=>'File'])])['failed']))throw new Exception('Changed text');
if(1!==AITMT_Matrix::save([$item])['saved'])throw new Exception('Cannot confirm');
if(empty(AITMT_Matrix::save([$item])['failed']))throw new Exception('Stale snapshot');
report_check(1);
echo "OK explicit confirmation, replay protection, scope and deduplication";
