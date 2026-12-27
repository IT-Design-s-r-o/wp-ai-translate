<?php
/** Compare public server-rendered HTML without sending page data to a translation provider. */
defined('ABSPATH') || exit;
final class AITMT_Coverage_Report {
    const KEY='aitmt_coverage_report';
    public static $reading=false;

    private static function t($en,$ru,$ka='') { return AITMT_Start::t($en,$ru,$ka); }

    public static function explain($reason) {
        $key=preg_replace('/ \(.*$/','',(string)$reason);
        $labels=array(
            'object_excluded'=>self::t('Excluded in scanner settings.','Страница исключена целиком в сканере.'),
            'private_page'=>self::t('This page is private or protected.','Страница закрыта или защищена.'),
            'path_excluded'=>self::t('Path excluded in cache settings.','Адрес попадает в исключённые пути в настройках кеша.'),
            'private_or_excluded_object'=>self::t('Page is private or excluded by scanner settings.','Проверьте доступность страницы и исключения сканера.','შეამოწმეთ გვერდის წვდომა.'),
            'page_load_disabled'=>self::t('Page inspection is disabled by the page_load exclusion.','В настройках исключён источник page_load.','გამორიცხულია page_load.'),
            'field_exclusions'=>self::t('Use the read-only check in Overview.','Для проверки с исключениями откройте «Обзор».'),
            'no_text'=>self::t('No eligible text in page HTML.','В HTML нет доступного для проверки текста.'),
            'missing_source_header'=>self::t('The page response has no verification header. Check caching.','В ответе нет заголовка проверки. Проверьте кеш сайта.'),
            'invalid_source_signature'=>self::t('Unexpected page or language. Check caching.','Получена другая страница или язык. Проверьте кеш сайта.'),
            'ineligible_permalink'=>self::t('Check the public URL.','Проверьте постоянную ссылку страницы.'),
            'page_changed'=>self::t('The page changed during verification.','Страница изменилась во время проверки.'),
            'timeout'=>self::t('The site did not respond in time.','Сайт не ответил вовремя.'),
            'http_request_blocked'=>self::t('The server blocked the site request.','Сервер заблокировал запрос к сайту.'),
            'html_size_limit'=>self::t('HTML exceeds 512 KB.','Размер HTML превышает 512 КБ.'),
            'node_limit'=>self::t('Too many text nodes on the page.','На странице слишком много текстовых элементов.'),
            'dom_extension_missing'=>self::t('Enable PHP DOM.','Требуется расширение PHP DOM.'),
            'dom_parse_failed'=>self::t('Unable to read page markup.','Не удалось разобрать разметку страницы.'),
        );
        if (preg_match('/^(redirect|http_status)_([0-9]{3})$/',$key,$m)) {
            return ($m[1]==='redirect'?self::t('Redirect','Перенаправление').' · ':'').'HTTP '.$m[2];
        }
        return $labels[$key]??(self::t('Page verification failed','Не удалось подтвердить страницу','გვერდი ვერ შემოწმდა').($reason?' ('.$reason.')':''));
    }

    // Resolve field keys only within the page and the templates that actually rendered.
    // No HTML from this check is a source of jobs. Do not store excluded samples.
    private static function excluded_texts($dom,$id,$kind,$o) {
        $out=array('global'=>array(),'docs'=>array(),'objects'=>array());
        if (empty($o['scanner_exclusions']) && empty($o['scanner_object_exclusions'])) { return $out; }
        $raw=$o; $raw['scanner_exclusions']=$raw['scanner_object_exclusions']=array();
        $collect=static function($items,$type,$doc=0) use(&$out,$o) {
            foreach ($items as $item) {
                $owner=$item['object_id']; $field=$item['field_key'];
                if (AITMT_Scanner::is_excluded($type,$owner,$field,$o)) {
                    $hash=aitmt_fallback_translation_hash($item['text']);
                    if ($doc) { $out['docs'][$doc][$hash]=1; }
                    else { $out['global'][$hash]=1; }
                }
            }
        };
        if ($id && $kind==='post') {
            foreach (AITMT_Scanner::collect_post($id,$raw) as $type=>$items) { $collect($items,$type); }
        } elseif ($id && $kind==='term') {
            $term=get_term($id,'product_cat');
            if ($term && !is_wp_error($term)) {
                $b=array();
                aitmt_fallback_add_scan_source_text($b,'taxonomy',$term->name,$id,'term_name');
                aitmt_fallback_add_scan_source_html($b,'taxonomy',$term->description,$id,'term_description');
                $collect($b['taxonomy']??array(),'taxonomy');
            }
        }
        $collect(AITMT_Scanner::menu_items($raw),'menu');
        $xp=new DOMXPath($dom);
        $seen=array();
        foreach ($xp->query('//*[@data-elementor-id]') as $wrapper) {
            $doc=absint($wrapper->getAttribute('data-elementor-id'));
            if (!$doc || isset($seen[$doc])) { continue; }
            $seen[$doc]=true;
            $type=get_post_type($doc);
            if (AITMT_Scanner::object_excluded($type,$doc,$o)) { $out['objects'][$doc]=1; continue; }
            if (!in_array($type,array('elementor_library','sectionbuilder','litho-mega-menu'),true) || AITMT_Public_Coverage::private_post(get_post($doc))) { continue; }
            foreach (AITMT_Scanner::elementor_units($doc) as $unit) {
                $key=$unit['field_key'];
                if (AITMT_Scanner::is_excluded($type,$doc,$key,$o)
                    || AITMT_Scanner::is_excluded('elementor_popup',$doc,$key,$o)
                    || AITMT_Scanner::is_excluded('elementor',$id,'linked:'.$doc.':'.substr(hash('sha256',$key),0,32),$o)) {
                    $out['docs'][$doc][aitmt_fallback_translation_hash($unit['text'])]=1;
                }
            }
        }
        return $out;
    }

    // Labels are read only from an anonymous, signed response. Inputs, selected
    // values, textareas and scripts are never used for comparison.
    public static function parse($html,$o,&$reason,$source=true,$id=0,$kind='post') {
        $reason='dom_parse_failed';
        $safe=AITMT_Protected_Content::protect($html);
        if (empty($safe['valid']) || !class_exists('DOMDocument')) { return false; }
        $dom=new DOMDocument();
        if (!@$dom->loadHTML('<?xml encoding="utf-8" ?>'.$safe['html'],LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING)) { return false; }
        $body=$dom->getElementsByTagName('body')->item(0);
        if (!$body) { return false; }
        self::$reading=true;
        try {
            $excluded=$source?self::excluded_texts($dom,$id,$kind,$o):array();
            $texts=$attrs=$out=array();
            aitmt_fallback_collect_translation_nodes($body,$texts,$attrs,!$source);
            if ('1'===($o['translate_attributes']??'0')) { $texts=array_merge($texts,$attrs); }
            foreach (AITMT_Quality::form_labels($dom,'','',$safe,true) as $refs) {
                foreach ($refs as list($node,$s)) {
                    if ($source && !aitmt_fallback_is_translatable_text($s,false,array('source_type'=>'page_load','field_key'=>'dom_text'))) { continue; }
                    $texts[]=array('node'=>$node,'source'=>$s);
                }
            }
            foreach ($texts as $x) {
                $s=aitmt_fallback_normalize_text($x['source']);
                if (''===$s || AITMT_Protected_Content::is_placeholder($s)) { continue; }
                $n=$x['node'];
                $key=$n->getNodePath().(isset($x['attribute'])?'/@'.$x['attribute']:'');
                $p=$n instanceof DOMAttr?$n->ownerElement:$n;
                $hash=aitmt_fallback_translation_hash($s);
                if (isset($excluded['global'][$hash])) { continue; }
                $popup=0;
                while ($p && !($p instanceof DOMDocument)) {
                    if ($p instanceof DOMElement && $p->hasAttribute('data-elementor-id')) {
                        $doc=absint($p->getAttribute('data-elementor-id'));
                        if (isset($excluded['objects'][$doc]) || isset($excluded['docs'][$doc][$hash])) { continue 2; }
                    }
                    if (AITMT_Popups::wrapper($p)) {
                        $popup=absint($p->getAttribute('data-elementor-id')); break;
                    }
                    $p=$p->parentNode;
                }
                if ($popup) {
                    if (!isset($allowed[$popup])) { $allowed[$popup]=AITMT_Popups::allowed($popup,$o); }
                    if (!$allowed[$popup]) { continue; }
                }
                $out[$key]=array($s,$popup);
                if (count($out)>5000) { $reason='node_limit'; return false; }
            }
            $reason='';
            return $out;
        } finally { self::$reading=false; }
    }

    public static function signature($o) {
        return md5(wp_json_encode(array('report-028',aitmt_fallback_source_language(),aitmt_fallback_queue_targets(),
            get_option('page_on_front'),array_intersect_key($o,array_flip(array('auto_translate','translate_attributes',
            'scanner_sources','scanner_exclusions','scanner_object_exclusions','runtime_excluded_paths','runtime_excluded_selectors',
            'runtime_excluded_source_types','runtime_min_text_length','runtime_max_text_length'))))));
    }
    public static function begin($o) {
        $langs=aitmt_fallback_queue_targets();
        $front=AITMT_Front_Run::front();
        return array('sig'=>self::signature($o),'ticket'=>wp_generate_uuid4(),'revision'=>0,'src'=>aitmt_fallback_source_language(),
            'langs'=>$langs,'cursor'=>array('kind'=>'post','after'=>0),'list'=>$front?array(array($front,'post')):array(),
            'front'=>$front,'index'=>0,'excluded'=>0,'pages'=>0,'checked'=>0,'fail'=>array(),'failed'=>0,
            'totals'=>array_fill_keys($langs,array('all'=>0,'live'=>0,'popup'=>0,'popup_live'=>0)),
            'examples'=>array(),'rows'=>array(),'dialogs'=>array(),'needs'=>array(),'stamp'=>wp_generate_uuid4(),'done'=>false);
    }
    private static function failure(&$s,$page,$why) {
        $s['failed']++;
        if (count($s['fail'])<25) { $s['fail'][]=$page.' · '.self::explain($why); }
    }
    public static function compare(&$s,$id,$kind,$lang,$original,$target) {
        $unique=array();
        foreach ($original as $row) { $unique[aitmt_fallback_translation_hash($row[0])]=$row[0]; }
        $saved=$approved=$pending=array();
        global $wpdb;
        $t=aitmt_fallback_translation_table_sql();
        foreach(array_chunk($unique,150,true) as $chunk) {
            $saved+=aitmt_fallback_get_existing_translations($chunk,$s['src'],$lang,true,false,false);
            // Matching an unchanged machine response does not by itself verify a translation.
            $check=array_intersect_assoc($chunk,$saved)+array_diff_key($chunk,$saved);
            if ($check && $t) {
                $slots=implode(',',array_fill(0,count($check),'%s'));
                $rows=$wpdb->get_results($wpdb->prepare("SELECT source_hash,status,provider FROM {$t} WHERE context='html' AND source_language=%s AND target_language=%s AND source_hash IN ($slots)",array_merge(array($s['src'],$lang),array_keys($check))),ARRAY_A);
                foreach ((array)$rows as $row) {
                    $h=$row['source_hash'];$status=$row['status'];
                    if (in_array($status,array('manual','import'),true) || ('published'===$status && in_array($row['provider'],array('manual','import'),true))) { $approved[$h]=true; }
                    if (in_array($status,array('draft','failed','queued','processing','skipped','awaiting_review'),true)) { $pending[$h]=$status; }
                }
            }
        }
        $g=&$s['totals'][$lang];
        $page=$kind.':'.$id;
        $s['rows'][$page][$lang]=array(0,0);
        $local=&$s['rows'][$page][$lang];
        foreach ($original as $path=>list($text,$popup)) {
            $hash=aitmt_fallback_translation_hash($text);
            $render=$target[$path]??null;
            $missing=!$render || (int)$render[1]!==$popup;
            $expected=isset($saved[$hash])?aitmt_fallback_normalize_text($saved[$hash]):'';
            $match=!$missing && ''!==$expected && $render[0]===$expected && ($expected!==$text || isset($approved[$hash]));
            // A reused dialog is one unit per template, source text and target language.
            // If copies disagree the unit remains unresolved until every copy matches.
            if ($popup) {
                $prior=$s['dialogs'][$lang][$popup][$hash]??null;
                if (null!==$prior) {
                    if (!$prior || $match) { continue; }
                    --$g['live']; --$g['popup_live'];
                } else {
                    ++$g['all']; ++$g['popup'];
                    if ($match) { ++$g['live']; ++$g['popup_live']; }
                }
                $s['dialogs'][$lang][$popup][$hash]=$match;
            } else {
                ++$g['all']; ++$local[1];
                if ($match) { ++$g['live']; ++$local[0]; }
            }
            if ($match) { continue; }
            $why=$missing?'structure':($render[0]!==$text?'different':($expected===$text?'same':($expected!==''?'original':'missing')));
            if ('missing'===$why && isset($pending[$hash])) { $why=$pending[$hash]; }
            // Increment after deduplication, including the first conflicting copy.
            if ('same'===$why) { $s['same_count']=1+($s['same_count']??0); }
            $category=in_array($why,array('structure','different','original'),true)?'display':
                (in_array($why,array('same','draft','failed','skipped'),true)?'review':'pending');
            $s['reasons'][$category]=1+($s['reasons'][$category]??0);
            $owner=$popup?'popup:'.$popup:$page;
            if (in_array($why,array('missing','queued','awaiting_review','skipped','failed'),true)) {
                // Only store fingerprints. Fresh authored fields must independently pass the scanner.
                $s['needs'][$owner][$hash][$lang]=true;
            }
            if (isset($s['examples'][$lang][$owner][$hash])) { continue; }
            if (($s['sample_count']??0)<1200 && count($s['examples'][$lang][$owner]??array())<100) {
                $s['sample_count']=1+($s['sample_count']??0);
                $s['examples'][$lang][$owner][$hash]=array($kind,$id,$popup,$why,
                    wp_html_excerpt(aitmt_fallback_redact_sensitive_text($text),140,'…'),$hash);
            }
        }
    }

    /** Each request makes at most one signed same-site GET. Never persist a target response. */
    public static function step(&$s,$o) {
        if ($s['sig']!==self::signature($o) || !$s['langs']) { return false; }
        if ($s['done']) { return true; }
        $s['revision']++;
        if (!$s['list']) {
            if (null===$s['cursor']) {
                $s['done']=true; $s['time']=time();
                unset($s['original'],$s['ticket'],$s['dialogs']);
                return update_option(self::KEY,$s,false) || $s===get_option(self::KEY);
            }
            $items=AITMT_Public_Coverage::catalog($o,$s['cursor'],$s['excluded'],true);
            foreach ($items as $item) {
                if ('post'!==$item[1] || $item[0]!==$s['front']) { $s['list'][]=$item; }
            }
            if (!$s['list']) { return true; }
        }
        list($id,$kind)=$s['list'][0];
        $label=$kind.' #'.$id;
        $why='';
        if (!isset($s['original'])) {
            $s['pages']++;
            $s['rows'][$kind.':'.$id]=array();
            $data=AITMT_Public_Coverage::fetch($id,$kind,$o,$why,$docs,$s['src']);
            if (!$data) {
                self::failure($s,$label,$why?:'no_text');
                array_shift($s['list']); return true;
            }
            $s['original']=$data;
            $s['index']=0;
            $s['origin']=AITMT_Public_Coverage::identity($id,$kind,$o,true);
            return true;
        }
        $lang=$s['langs'][$s['index']];
        $data=AITMT_Public_Coverage::fetch($id,$kind,$o,$why,$docs,$lang);
        if (!$data || !$s['origin'] || $s['origin']!==AITMT_Public_Coverage::identity($id,$kind,$o,true)) {
            self::failure($s,$label.' '.$lang,$why?:'page_changed');
        } else {
            self::compare($s,$id,$kind,$lang,$s['original'],$data);
            if ('post'===$kind && $id===$s['front']) {
                // The static front page is visited before the catalog. Copy scalar counters only.
                $s['home_counts'][$lang]=$s['rows']['post:'.$id][$lang];
            }
            $s['checked']++;
        }
        if (++$s['index']>=count($s['langs'])) {
            unset($s['origin'],$s['original']);
            $s['index']=0; array_shift($s['list']);
        }
        return true;
    }
    public static function ajax() {
        if (!current_user_can('manage_options')) { wp_send_json_error(null,403); }
        check_ajax_referer('aitmt_coverage');
        $key='aitmt_audit_'.get_current_user_id();
        $o=aitmt_fallback_options();
        $token=sanitize_text_field(wp_unslash($_POST['ticket']??''));
        $s=$token?get_transient($key):self::begin($o);
        if (!$s || ($token && (!hash_equals($s['ticket'],$token) || absint($_POST['rev']??0)!==$s['revision'])) || !self::step($s,$o)) {
            wp_send_json_error(null,409);
        }
        if ($s['done']) {
            delete_transient($key);
            ob_start();self::contents($s);
            wp_send_json_success(array('html'=>ob_get_clean()));
        }
        if (!set_transient($key,$s,900)) { wp_send_json_error(null,500); }
        // Each response describes completed work and what the next request will check.
        $next=isset($s['original']) ? ($s['langs'][$s['index']]??'') : '';
        wp_send_json_success(array('ticket'=>$s['ticket'],'rev'=>$s['revision'],'pages'=>$s['pages'],
            'checked'=>$s['checked'],'next'=>$next,'failed'=>$s['failed']));
    }
    private static function pct($n,$d) {
        if (!$d) { return '—'; }
        return ($n===$d?100:min(99.9,round($n*100/$d,1))).'%';
    }
    private static function contents($s) {
        $valid=!empty($s['done']) && $s['sig']===self::signature(aitmt_fallback_options());
        ob_start();
        $dialogs=self::popup_stats();
        $templates=ob_get_clean();
        $choices=array();
        if ($dialogs) {
            $choices['dialogs']=self::t('Elementor popups only','Только окна Elementor','მხოლოდ Elementor ფანჯრები');
            if ($valid && !empty($s['front']) && !empty($s['rows']['post:'.$s['front']])) {
                $choices['home_dialogs']=self::t('Homepage gaps + all Elementor popups','Пропуски на главной и все окна Elementor','მთავარი გვერდის გამოტოვებები და ყველა ფანჯარა');
            }
        }
        if ($valid && !empty($s['needs'])) {
            $choices['gaps']=self::t('Checked pages and embedded popup gaps','Пропуски на проверенных страницах и во встроенных окнах','გამოტოვებები შემოწმებულ გვერდებსა და ფანჯრებში');
        }
        self::results($s,$choices);
        echo wp_kses($templates,array('details'=>array('name'=>true),'summary'=>array(),'p'=>array(),'ul'=>array(),'li'=>array(),'b'=>array()));

    }
    public static function results($s,$choices=array()) {
        if (empty($s['done']) || $s['sig']!==self::signature(aitmt_fallback_options())) {
            if ($choices) { self::action($choices,''); }
            echo '<p class="ac-instruction">'.esc_html(self::t('Check public pages to get an up-to-date percentage.','Проверьте публичные страницы, чтобы увидеть текущий процент.','შეამოწმეთ საჯარო გვერდები.')).'</p>'; return;
        }
        $total=array_sum(array_column($s['totals'],'all'));
        $live=array_sum(array_column($s['totals'],'live'));
        $langs=aitmt_fallback_languages();
        if (!$total) {
            self::breakdown($s,$choices);
            echo '<p class="ac-warning">'.esc_html(self::t('Percentage unavailable. No language version could be compared.','Процент пока недоступен. Сравнить языковые версии не удалось.','პროცენტი მიუწვდომელია.')).'</p>';
            if (aitmt_fallback_source_type_is_excluded('page_load')) {
                echo '<p>'.esc_html(self::explain('page_load_disabled')).'</p>';
            } elseif ($s['fail']) { echo '<p>'.esc_html(implode(' · ',$s['fail'])).'</p>'; }
            else { echo '<p>'.esc_html(self::t('Check the scanner sources and page exclusions.','Проверьте выбор материалов и список исключённых страниц.','შეამოწმეთ წყაროები.')).'</p>'; }
            return;
        }
        $partial=$s['failed']>0;
        if ($partial) {
            echo '<p class="ac-warning">'.esc_html(self::t('Incomplete check. The percentage covers only the versions verified below.',
                'Проверка неполная. Процент рассчитан только по проверенным версиям страниц.','შემოწმება არასრულია.')).'</p>';
        }
        echo '<div class="ac-head"><strong>'.esc_html(self::pct($live,$total)).'</strong><div><b>'.esc_html(($partial?self::t('Verified part only','Только проверенная часть','მხოლოდ შემოწმებული ნაწილი'):self::t('Verified on selected pages','Подтверждено на выбранных страницах','შემოწმებული გვერდები')).' · '.$live.' / '.$total).'</b>';
        echo '<p>'.esc_html(wp_date('d.m.Y H:i T',$s['time']).' · '.self::t('Pages','Страниц','გვერდები').' '.$s['pages'].' · '.self::t('Language versions checked','Проверено языковых версий','შემოწმებული ვერსიები').' '.$s['checked'].' · '.self::t('Not checked / excluded','Не проверено / исключено','არ შემოწმდა / გამორიცხულია').' '.$s['failed'].' / '.$s['excluded']).'</p></div></div>';
        self::breakdown($s,$choices);
        echo '<details class="ac-langs" name="aitmt-result-group"><summary>'.esc_html(self::t('Languages and examples','По языкам и примерам','ენები და მაგალითები').' · '.count($s['langs'])).'</summary>';
        if (!empty($s['front']) && !empty($s['home_counts'])) {
            $home=array(self::t('Homepage without popups','Главная без окон','მთავარი გვერდი ფანჯრების გარეშე'));
            foreach ($s['langs'] as $code) {
                list($matched,$possible)=$s['home_counts'][$code]??array(0,0);
                $home[]=strtoupper($code).' '.($possible?self::pct($matched,$possible).' ('.$matched.'/'.$possible.')':'—');
            }
            echo '<p><strong>'.esc_html(implode(' · ',$home)).'</strong></p>';
        }
        foreach ($s['totals'] as $lang=>$g) {
            if (!$g['all']) {
                echo '<p>'.esc_html(($langs[$lang]??$lang).' · '.self::t('Not verified','Проверить не удалось','ვერ შემოწმდა')).'</p>'; continue;
            }
            $url=aitmt_fallback_apply_language_to_url(home_url('/'),$lang);
            echo '<div class="ac-route"><a target="_blank" rel="noopener noreferrer" href="'.esc_url($url).'"><span data-au-language="'.esc_attr($lang).'">'.esc_html($langs[$lang]??$lang).'</span> ↗</a><progress max="'.absint(max(1,$g['all'])).'" value="'.absint($g['live']).'"></progress><b>'.esc_html(self::pct($g['live'],$g['all'])).'</b><span>'.esc_html($g['live'].' / '.$g['all']).'</span></div>';
            $label=self::t('Pending confirmation','Не подтверждено','დაუდასტურებელი').' · '.($g['all']-$g['live']).'  /  '.self::t('Unique popup texts','Уникальные тексты окон','ფანჯრის ტექსტები').' '.$g['popup_live'].' / '.$g['popup'];
            if (empty($s['examples'][$lang])) { echo '<p>'.esc_html($label).'</p>';continue; }
            echo '<details name="aitmt-result-language"><summary>'.esc_html($label).'</summary><p>'.esc_html(self::t('Examples grouped by page or dialog. Select a text to review it.','До 100 примеров на страницу или окно и до 1 200 на отчёт. Нажмите на текст для поиска в редакторе.','100-მდე მაგალითი თითო გვერდზე')) .'</p>';
            $reasons=self::reason_labels();
            foreach ($s['examples'][$lang] as $owner=>$samples) {
                echo '<details class="ac-group" name="aitmt-result-examples"><summary>'.esc_html(self::name($owner).' · '.count($samples)).'</summary><ol>';
                foreach ($samples as list($kind,$id,$popup,$why,$sample,$hash)) {
                    $url='term'===$kind?get_term_link($id,'product_cat'):get_permalink($id);
                    echo '<li>'.esc_html($reasons[$why]).' · ';
                    if (is_string($url)) { echo '<a href="'.esc_url(aitmt_fallback_apply_language_to_url($url,$lang)).'" target="_blank" rel="noopener noreferrer">#'.absint($id).'</a> '; }
                    if ($popup) { echo 'Elementor #'.absint($popup).' · '; }
                    echo '<a href="'.esc_url(add_query_arg('matrix_search',$hash,AITMT_Workspace::editor($lang))).'">'.esc_html($sample).'</a></li>';
                }
                echo '</ol></details>';
            }
            echo '</details>';
        }
        echo '</details>';
        if ($s['fail']) {
            echo '<details open><summary>'.esc_html(self::t('Could not verify','Не удалось проверить','ვერ შემოწმდა')).'</summary><p>'.esc_html(implode(', ',$s['fail'])).'</p></details>';
        }
    }
    private static function name($owner) {
        list($kind,$id)=explode(':',$owner,2);
        $id=absint($id);
        if ('term'===$kind) {
            $term=get_term($id,'product_cat');
            $name=$term && !is_wp_error($term)?$term->name:'';
        } else {
            $post=get_post($id);
            $name=$post && !AITMT_Public_Coverage::private_post($post)?$post->post_title:'';
        }
        return ('popup'===$kind?'Elementor ':'').'#'.$id.' '.wp_html_excerpt(wp_strip_all_tags($name),80,'…');
    }

    private static function action($choices,$stamp) {
        $p=aitmt_fallback_active_provider();
        $saved=get_transient('aitmt_launch_'.get_current_user_id());
        $focus=$saved['focus']??'';
        $budget=isset($choices[$focus]) && ($saved['provider']??'')===$p ? ($saved['mode']??'saved') : 'saved';
        echo '<form class="ac-plan" method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        echo '<input type="hidden" name="_wpnonce" value="'.esc_attr(wp_create_nonce('aitmt_plan')).'">';
        echo '<input type="hidden" name="action" value="aitmt_plan"><input type="hidden" name="stamp" value="'.esc_attr($stamp).'">';
        echo '<label>'.esc_html(self::t('What to finish','Что перевести','რა ვთარგმნოთ')).'<select name="op">';
        foreach ($choices as $op=>$label) {
            echo '<option value="'.esc_attr($op).'"'.selected($op,$focus,false).'>'.esc_html($label).'</option>';
        }
        echo '</select></label>';
        if ('google_translate'===$p) {
            echo '<select name="budget" aria-label="'.esc_attr(self::t('Run limits','Лимиты запуска')).'"><option value="saved">'.esc_html(self::t('Saved limits','Сохранённые лимиты','შენახული ლიმიტები')).'</option><option value="google"'.selected('google',$budget,false).'>'.esc_html(self::t('Google · 100,000 for this run only','Google · 100 000 только для запуска','Google · 100 000')).'</option></select>';
        }
        echo '<button type="submit" class="button button-primary">'.esc_html(self::t('Calculate cost','Рассчитать стоимость','ღირებულების გამოთვლა')).' →</button>';
        echo '<span>'.esc_html(aitmt_fallback_provider_label($p).' · '.self::t('Estimate first. Confirm before sending.','Сначала расчёт. Отправка после подтверждения.','ჯერ გამოთვლა. შემდეგ დასტური.')).'</span></form>';
    }
    private static function scope_button($owner,$include) {
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        echo '<input type="hidden" name="_wpnonce" value="'.esc_attr(wp_create_nonce('aitmt_scope_'.$owner)).'">';
        echo '<input type="hidden" name="action" value="aitmt_coverage_scope"><input type="hidden" name="owner" value="'.esc_attr($owner).'">';
        echo '<button class="button button-small" name="scope" value="'.($include?'in':'out').'">'.esc_html($include?self::t('Include again','Вернуть','დაბრუნება'):self::t('Exclude','Исключить','გამორიცხვა')).'</button></form>';
    }
    private static function reason_labels() {
        return array(
                'draft'=>self::t('Saved draft','Сохранён черновик','მონახაზი'),
                'failed'=>self::t('Review required','Нужно проверить результат','საჭიროა გადამოწმება'),
                'skipped'=>self::t('Skipped','Пропущено','გამოტოვებულია'),
                'queued'=>self::t('Queued','В очереди','რიგში'),
                'processing'=>self::t('In progress','В работе','მუშავდება'),
                'awaiting_review'=>self::t('Waiting for cost approval before dispatch','Ждёт подтверждения расходов до отправки','ელოდება ხარჯის დადასტურებას'),
                'same'=>self::t('Same as source, verify','Совпадает с оригиналом, проверить','ემთხვევა ორიგინალს'),'missing'=>self::t('No approved translation','Нет готового перевода'),'original'=>self::t('Original still displayed','Остался оригинал'),
                'different'=>self::t('Text differs, verify','Текст отличается, проверить'),'structure'=>self::t('Page layout differs','Структура отличается'));
    }

    private static function popup_examples($s,$count) {
        $labels=self::reason_labels();
        $shown=0;
        echo '<details class="ac-group" name="aitmt-result-group"><summary>'.esc_html(self::t('Review popup texts','Проверить тексты окон','ფანჯრების ტექსტების შემოწმება').' · '.$count).'</summary>';
        echo '<p>'.esc_html(self::t('A saved template can differ from the displayed form. Check the examples before translating again. For a name that should stay unchanged, select Keep this original in the editor, save and check again.',
            'Сохранённый шаблон может отличаться от формы на странице. Перед повторным переводом проверьте примеры. Для названия без изменений выберите «Оставить оригинал» в редакторе, сохраните и повторите проверку.',
            'შენახული შაბლონი შეიძლება განსხვავდებოდეს გვერდის ფორმისგან. ხელახლა თარგმნამდე შეამოწმეთ მაგალითები.')).'</p><ol>';
        foreach ($s['examples']??array() as $lang=>$groups) {
            foreach ($groups as $owner=>$items) {
                if (0!==strpos($owner,'popup:')) { continue; }
                foreach ($items as list($kind,$id,$popup,$why,$sample,$hash)) {
                    if ($shown>=60) { break 3; }
                    ++$shown;
                    $url=add_query_arg('matrix_search',$hash,AITMT_Workspace::editor($lang));
                    echo '<li><b>'.esc_html(strtoupper($lang).' · #'.absint($popup)).'</b> · '.esc_html($labels[$why]??$why).' · <a href="'.esc_url($url).'">'.esc_html($sample).'</a></li>';
                }
            }
        }
        echo '</ol>';
        if ($shown<$count) { echo '<p>'.esc_html(self::t('Examples shown','Показано примеров','ნაჩვენები მაგალითები').' · '.$shown.' / '.$count).'</p>'; }
        echo '</details>';
    }

    private static function breakdown($s,$choices) {
        $rows=$s['rows']??array();
        $o=aitmt_fallback_options();
        $excluded=AITMT_Scanner::sanitize_exclusions($o['scanner_object_exclusions']??array(),true);
        $all=$live=0;
        foreach ($s['totals'] as $g) { $all+=$g['popup']; $live+=$g['popup_live']; }
        $other=array(0,0);
        foreach ($rows as $owner=>$langs) {
            if ($owner==='post:'.$s['front']) { continue; }
            foreach ($langs as $n) { $other[0]+=$n[0]; $other[1]+=$n[1]; }
        }
        $home=array(0,0);
        foreach ($s['home_counts']??array() as $n) { $home[0]+=$n[0]; $home[1]+=$n[1]; }
        $verified=$home[0]+$other[0]+$live;
        $unverified=$home[1]+$other[1]+$all-$verified;
        if ($verified+$unverified) {
            echo '<div class="ac-parts">';
            foreach (array(
                array(self::t('Homepage without popups','Главная без окон','მთავარი ფანჯრების გარეშე'),$home[0],$home[1]),
                array(self::t('Other pages without popups','Другие страницы без окон','სხვა გვერდები ფანჯრების გარეშე'),$other[0],$other[1]),
                array(self::t('Embedded popups','Встроенные окна','ჩაშენებული ფანჯრები'),$live,$all)
            ) as list($label,$n,$d)) {
                if (!$d) { continue; }
                echo '<div><b>'.esc_html($label).'</b><strong>'.esc_html(self::pct($n,$d)).'</strong><progress max="'.absint($d).'" value="'.absint($n).'" aria-label="'.esc_attr($label).'"></progress><small>'.esc_html($n.' / '.$d.' · '.self::t('Unverified','Не подтверждено','დაუდასტურებელი').' '.($d-$n)).'</small></div>';
            }
            echo '</div>';
            if ($unverified) {
                echo '<div class="ac-reasons"><b>'.esc_html(self::t('Unverified','Не подтверждено','დაუდასტურებელი').' · '.$unverified).'</b>';
                $same=min(absint($s['same_count']??0),absint($s['reasons']['review']??0));
                if ($same) {
                    $s['reasons']['review']-=$same;
                    $s['reasons']['same']=$same;
                }
                $names=array(
                    'same'=>self::t('Matches source','Совпадает с оригиналом','ემთხვევა ორიგინალს'),
                    'pending'=>self::t('No published match yet','Нет готового перевода','თარგმანი მზად არ არის'),
                    'review'=>self::t('Review or draft','На проверку или в черновиках','შესამოწმებელი ან მონახაზი'),
                    'display'=>self::t('Check display or layout','Проверить вывод или разметку','შეამოწმეთ გვერდის ჩვენება')
                );
                foreach ($names as $key=>$name) {
                    if (!empty($s['reasons'][$key])) { echo '<span>'.esc_html($name.' · '.$s['reasons'][$key]).'</span>'; }
                }
                echo '</div><p class="ac-note">'.esc_html(self::t('Repeated occurrences count here. A name can match the original. The estimate counts unique eligible texts per language.',
                    'Здесь учитываются повторы. Название может совпадать с оригиналом. В расчёт попадут только доступные для перевода уникальные тексты на каждом языке.',
                    'გვერდებზე გამეორებაც ითვლება. ხარჯის გამოთვლა ეფუძნება უნიკალურ ტექსტებს თითოეულ ენაზე.')).'</p>';
            }
        }
        if ($choices) { self::action($choices,$s['stamp']); }
        if ($all>$live) { self::popup_examples($s,$all-$live); }
        if ($rows || $excluded) {
            echo '<details class="ac-pages" name="aitmt-result-group"><summary>'.esc_html(self::t('Pages and exclusions','Страницы и исключения','გვერდები და გამონაკლისები')).'</summary>';
            echo '<p>'.esc_html(self::t('Page results exclude dialogs. Exclusions affect future scans. Pages and translations are kept.','Для каждой страницы показан результат без окон. Исключение действует при следующих проверках и сканированиях. Страницы и переводы сохраняются.','გვერდები ფანჯრების გარეშე. გამორიცხვა არ შლის თარგმანებს.')).'</p><div>';
            foreach ($rows as $owner=>$langs) {
                $parts=array();
                foreach ($s['langs'] as $lang) {
                    list($n,$d)=$langs[$lang]??array(0,0);
                    $parts[]=strtoupper($lang).' '.self::pct($n,$d);
                }
                echo '<div class="ac-line"><b>'.esc_html(self::name($owner)).'</b><span>'.esc_html(implode(' · ',$parts)).'</span>';
                self::scope_button($owner,false);
                echo '</div>';
            }
            foreach ($excluded as $owner=>$v) {
                list($kind,$id)=explode(':',$owner);
                if ('post'===$kind && !in_array(get_post_type((int)$id),array('page','post','product'),true)) { continue; }
                if ('term'===$kind && !term_exists((int)$id,'product_cat')) { continue; }
                echo '<div class="ac-line"><b>'.esc_html(self::name($owner)).'</b><span>'.esc_html(self::t('Excluded','Исключено','გამორიცხულია')).'</span>';
                self::scope_button($owner,true);
                echo '</div>';
            }
            echo '</div></details>';
        }
    }
    public static function scope($owner,$scope) {
        if (!current_user_can('manage_options') || !is_string($owner) || !preg_match('/^(post|term):[1-9][0-9]*$/D',$owner) || !in_array($scope,array('in','out'),true)) { return false; }
        $lock=aitmt_fallback_acquire_queue_lock('coverage_scope');
        if (is_wp_error($lock)) { return false; }
        try {
            $state=aitmt_fallback_worker_state();
            if ('running'===$state['status'] || 0===strpos($state['status'],'waiting_for_')) { return false; }
            $o=aitmt_fallback_options();
            $s=get_option(self::KEY,array());
            list($kind,$id)=explode(':',$owner);
            if ('post'===$kind && !in_array(get_post_type((int)$id),array('page','post','product'),true)) { return false; }
            if ('term'===$kind && !term_exists((int)$id,'product_cat')) { return false; }
            $stored=get_option('aitmt_options',array());
            if ('out'===$scope) {
                if (!isset($s['rows'][$owner]) || $s['sig']!==self::signature($o) || !AITMT_Public_Coverage::identity((int)$id,$kind,$o,true)) { return false; }
                $stored['scanner_object_exclusions'][$owner]='1';
            } else {
                unset($stored['scanner_object_exclusions'][$owner]);
            }
            if (!update_option('aitmt_options',$stored,false)) { return false; }
            delete_transient('aitmt_launch_'.get_current_user_id());
            return true;
        } finally { aitmt_fallback_release_queue_lock($lock); }
    }
    public static function change_scope() {
        $owner=is_string($_POST['owner']??null)?wp_unslash($_POST['owner']):'';
        check_admin_referer('aitmt_scope_'.$owner);
        if (!self::scope($owner,$_POST['scope']??'')) {
            wp_die(esc_html(self::t('Pause translation and refresh the report.','Приостановите перевод и обновите отчёт.','გააჩერეთ თარგმანი და განაახლეთ ანგარიში.')),'',array('back_link'=>true));
        }
        wp_safe_redirect(AITMT_Workspace::url('',array(),'aitmt-coverage'));
        exit;
    }

    public static function panel($w) {
        $s=get_option(self::KEY,array());
        if (!is_array($s)) { $s=array(); }
        $refresh=!empty($s['done']) && ($s['sig']??'')!==self::signature(aitmt_fallback_options());
        $auto=$refresh || !empty($w['plan']) && !empty($w['last_batch']) && in_array($w['status'],array('completed','run_limit'),true) && (empty($s['time']) || $s['time']<get_gmt_from_date($w['last_batch'],'U'));
        if ('running'===($w['status']??'')) { $auto=false; }
        $copy=array(
            'busy'=>self::t('Checking public pages without translation','Идёт проверка без перевода','მიმდინარეობს შემოწმება თარგმნის გარეშე'),
            'pages'=>self::t('Pages opened','Начато страниц','დაწყებული გვერდები'),
            'versions'=>self::t('Language versions checked','Проверено языковых версий','შემოწმებული ვერსიები'),
            'next'=>self::t('Checking','Проверяем','მოწმდება'),
            'failed'=>self::t('Could not check','Не удалось проверить','ვერ შემოწმდა'),
            'stop'=>self::t('Stop check','Остановить проверку','შემოწმების შეჩერება'),
            'stopped'=>self::t('Check stopped. You can start again.','Проверка остановлена. Можно начать заново.','შემოწმება შეჩერებულია. შეგიძლიათ თავიდან დაიწყოთ.'),
            'timeout'=>self::t('No response for 30 seconds. Retry the check.','Сервер не ответил за 30 секунд. Повторите проверку.','სერვერმა 30 წამში არ უპასუხა. სცადეთ ხელახლა.'),
            'retry'=>self::t('Retry check','Повторить проверку','ხელახლა შემოწმება'),
            'error'=>self::t('Check interrupted. Retry.','Проверка прервана. Повторите попытку.','გაიმეორეთ შემოწმება.'),
            'refresh'=>self::t('Refresh this page to renew the session.','Обновите страницу для продолжения проверки.','განაახლეთ გვერდი.'),
            'blocked'=>self::t('Check available after translation finishes.','Проверка будет доступна после завершения перевода.','შემოწმება ხელმისაწვდომი იქნება თარგმნის შემდეგ.'),
        );
        echo '<section class="au-card ac-report" id="aitmt-coverage" data-ac-view data-nonce="'.esc_attr(wp_create_nonce('aitmt_coverage')).'" data-auto="'.(int)$auto.'" data-copy="'.esc_attr(wp_json_encode($copy)).'">';
        echo '<div class="ac-toolbar"><h2>'.esc_html(self::t('Public page translations','Перевод публичных страниц','საჯარო გვერდების თარგმნა')).'</h2>';
        if (aitmt_fallback_queue_targets()) { echo '<button type="button" class="button" '.disabled($w['status']??'','running',false).'>'.esc_html(self::t('Check without translation','Проверить без перевода','შემოწმება თარგმნის გარეშე')).'</button>'; }
        echo '</div><div class="ac-status" role="status" aria-atomic="true">'.esc_html('running'===($w['status']??'')?$copy['blocked']:'').'</div><div class="ac-body">';
        self::contents($s);
        echo '</div><details class="ac-how"><summary>'.esc_html(self::t('How the percentage works','Как считается процент','როგორ ითვლება პროცენტი')).'</summary><p class="ac-note">'.esc_html(self::t('Counts each page occurrence and one copy of each text per embedded popup and language. All copies must match. Excluded pages and JavaScript-only content are outside this check.',
            'В HTML страниц проверяем каждое вхождение. В окне Elementor каждый текст учитываем один раз на язык и шаблон. Все его копии должны совпасть с сохранённым переводом. Исключённые страницы и текст, загружаемый только через JavaScript, в процент не входят. Совпадение не гарантирует точность смысла.',
            'საჯარო HTML შედარებულია შენახულ თარგმანთან. მხოლოდ JavaScript-ით ჩატვირთული ტექსტები არ ითვლება.')).'</p></details>';
        echo '</section>';
    }
    private static function popup_stats() {
        $o=aitmt_fallback_options();$texts=$docs=$done=array();$count=0;$empty=0;
        foreach (AITMT_Popups::ids() as $id) {
            if (!AITMT_Popups::allowed($id,$o)) { continue; }
            ++$count;
            $units=AITMT_Popups::units($id,$o);
            if (!$units) { $empty++; }
            $docs[$id]=array();
            foreach ($units as $u) {
                $h=aitmt_fallback_translation_hash($u['text']);
                $texts[$h]=$u['text']; $docs[$id][$h]=1;
            }
        }
        if (!$count) { return; }
        $live=0;
        $targets=aitmt_fallback_queue_targets();
        if (!$targets) { return; }
        foreach ($targets as $lang) {
            $done[$lang]=array();
            foreach (array_chunk($texts,150,true) as $chunk) {
                $done[$lang]+=array_fill_keys(array_keys(array_filter(aitmt_fallback_get_existing_translations($chunk,aitmt_fallback_source_language(),$lang,true,false,false),'strlen')),1);
            }
        }
        foreach ($done as $rows) { $live+=count($rows); }
        echo '<details name="aitmt-result-group"><summary>'.esc_html(self::t('Published Elementor popups','Опубликованные окна Elementor','Elementor ფანჯრები').' · '.$count).' · '.esc_html(self::t('Saved in template memory','Сохранено для шаблонов','შენახულია შაბლონებისთვის').' '.$live.' / '.(count($texts)*count($targets))).'</summary>';
        echo '<p>'.esc_html(self::t('Unique texts from published templates, including conditional dialogs. Open the dialog on the site to check the result.',
            'В шаблонах могут быть скрытые подписи и условные окна. Выше учитываются только тексты из HTML проверенных страниц. После публикации откройте форму на сайте.','გამოქვეყნებული შაბლონების ტექსტები.')).'</p><ul>';
        foreach ($docs as $id=>$hashes) {
            $summary=array();
            foreach ($targets as $lang) {
                $summary[]=strtoupper($lang).' '.count(array_intersect_key($hashes,$done[$lang])).' / '.count($hashes);
            }
            echo '<li><b>'.esc_html('#'.$id.' '.get_the_title($id)).'</b> · '.esc_html(implode(' · ',$summary)).'</li>';
        }
        echo '</ul>';
        if ($empty) { echo '<p>'.esc_html(self::t('No eligible fields in','Окон без доступных полей','ველების გარეშე').' · '.$empty).'</p>'; }
        echo '</details>';
        return (bool)$texts;
    }
}
