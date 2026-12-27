<?php
defined('ABSPATH') || exit;

/** A bounded run over one static WordPress front page and selected menu labels.
 * Its scope is part of the quote and survives WP-Cron, pauses and quota resets.
 * Other pending work stays in the database.
 */
final class AITMT_Front_Run {
    public static function front() {
        if ('page' !== get_option('show_on_front')) { return 0; }
        $id=absint(get_option('page_on_front'));
        $p=$id ? get_post($id) : null;
        if (!$p || 'page'!==$p->post_type || AITMT_Public_Coverage::private_post($p)) { return 0; }
        $o=aitmt_fallback_options();
        $which=AITMT_Scanner::selection($o);
        if (empty($which['pages']) && empty($which['elementor_pages'])) { return 0; }
        if (AITMT_Scanner::object_excluded('page',$id,$o)) { return 0; }
        $path=strtolower((string)wp_parse_url(get_permalink($id),PHP_URL_PATH));
        foreach (preg_split('/\R/',(string)$o['runtime_excluded_paths']) as $part) {
            $part=strtolower(trim($part));
            if (''!==$part && false!==strpos($path,$part)) { return 0; }
        }
        return $id;
    }

    public static function condition($id) {
        $id=absint($id);
        $filter=AITMT_Start::condition();
        if (!$id) { return $filter; }
        $extra=AITMT_Popups::$enabled ? "source_type='elementor_popup' OR " : '';
        return $filter." AND context='html' AND ({$extra}source_type='menu' OR (object_id={$id} AND source_type IN ('page','elementor','page_meta')))";
    }

    public static function localized($en,$ru,$ka) {
        $locale=AITMT_Interface_Language::filter_locale(determine_locale(),AITMT_Interface_Language::DOMAIN);
        return 'ru_RU'===$locale ? $ru : ('ka_GE'===$locale ? $ka : $en);
    }
    public static function title() {
        return self::localized('Translate homepage and menus','Перевести главную и меню','მთავარი გვერდისა და მენიუების თარგმნა');
    }
    public static function note() {
        return self::localized('Only the static homepage, its enabled metadata and menus are in this run. Other jobs remain in the queue.',
            'Этот запуск обработает статическую главную, её выбранные метаданные и меню. Остальные задания сохранятся в очереди.',
            'ითარგმნება მხოლოდ სტატიკური მთავარი გვერდი, მისი არჩეული მეტამონაცემები და მენიუები. სხვა დავალებები რიგში დარჩება.');
    }
    public static function button() {
        $id=self::front();
        if (!$id) { return; }
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
        wp_nonce_field('aitmt_scan_site');
        echo '<input type="hidden" name="action" value="aitmt_scan_site"><input type="hidden" name="front_run" value="'.absint($id).'">';
        submit_button(self::title(),'primary','submit',false);
        echo '<p>'.esc_html(self::note()).'</p></form>';
    }

    /** Only scan widgets actually present in the anonymous signed render. */
    private static function discover($id,$options) {
        $docs=array();
        $state=array('id'=>$id,'documents'=>array(),'excluded'=>0,'verified'=>false);
        $selection=AITMT_Scanner::selection($options);
        if (empty($selection['elementor_pages']) || !AITMT_Scanner::is_elementor_built($id)) {
            delete_option('aitmt_front_discovery');
            return array();
        }
        $reason='';
        $state['verified']=false!==AITMT_Public_Coverage::fetch($id,'post',$options,$reason,$docs);
        $state['reason']=$reason;
        $state['origin']=AITMT_Public_Coverage::identity($id,'post',$options,true);
        $items=array();
        foreach ($docs as $doc=>$widgets) {
            if (AITMT_Popups::allowed($doc,$options) && (AITMT_Popups::$enabled || AITMT_Start::guided_scan())) { continue; }
            $units=self::linked_units($id,$doc,$options,$widgets);
            if ($units) {
                $state['documents'][$doc]=$widgets;
                $items+=$units;
            } else { ++$state['excluded']; }
        }
        update_option('aitmt_front_discovery',$state,false);
        return $items;
    }

    public static function linked_units($id,$doc,$options,$widgets=null) {
        if (null===$widgets) {
            $state=get_option('aitmt_front_discovery',array());
            if (empty($state['verified']) || $id!==self::front() || $id!==$state['id']
                || empty($state['documents'][$doc]) || !$state['origin']
                || $state['origin']!==AITMT_Public_Coverage::identity($id,'post',$options,true)) { return array(); }
            $widgets=$state['documents'][$doc];
        }
        $post=get_post($doc);
        $type=$post ? $post->post_type : '';
        if (!in_array($type,array('elementor_library','sectionbuilder','litho-mega-menu'),true)
            || !AITMT_Start::linked($type,$options) || AITMT_Public_Coverage::private_post($post)
            || aitmt_fallback_source_type_is_excluded($type) || AITMT_Scanner::object_excluded($type,$doc,$options)) { return array(); }
        $buckets=array();
        foreach (AITMT_Scanner::elementor_units($doc) as $unit) {
            if (!isset($widgets[$unit['widget_id']]) || AITMT_Scanner::is_excluded($type,$doc,$unit['field_key'],$options)) { continue; }
            $key='linked:'.$doc.':'.substr(hash('sha256',$unit['field_key']),0,32);
            if (!AITMT_Scanner::is_excluded('elementor',$id,$key,$options)) {
                aitmt_fallback_add_scan_source_text($buckets,'elementor',$unit['text'],$id,$key);
            }
        }
        return $buckets['elementor']??array();
    }

    public static function discovery_note($id) {
        $state=get_option('aitmt_front_discovery',array());
        if (($state['id']??0)!==$id) { return ''; }
        if (!$state['verified']) {
            return AITMT_Coverage_Report::explain($state['reason']??'').' '.self::localized('Could not verify the public page. Linked templates are excluded.',
                'Не удалось проверить публичную страницу. Подключённые шаблоны не включены в расчёт.',
                'გვერდი ვერ შემოწმდა. დაკავშირებული შაბლონები გამოტოვებულია.');
        }
        return self::localized('Linked templates included / skipped (check scanner sources and visible fields)',
            'Подключённые шаблоны, включено / пропущено (проверьте источники сканера и видимые поля)',
            'დაკავშირებული შაბლონები, დამატებული / გამოტოვებული').' · '.count($state['documents']).' / '.$state['excluded'];
    }

    public static function buckets($id,$options) {
        if (AITMT_Popups::$enabled) { yield from AITMT_Popups::batches($options); }
        if (!$id) { yield from AITMT_Scanner::batches($options); return; }
        if (self::front()!==$id) { return; }
        $items=AITMT_Scanner::collect_post($id,$options);
        $items['elementor']=($items['elementor']??array())+self::discover($id,$options);
        yield array_intersect_key($items,array_flip(array('page','elementor','page_meta')));
        if (!empty(AITMT_Scanner::selection($options)['menus'])) {
            yield array('menu'=>AITMT_Scanner::menu_items($options));
        }
    }
}
