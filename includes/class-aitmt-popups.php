<?php
defined('ABSPATH') || exit;

/** Published Elementor popups are a separate opt-in source, independent of the library switch. */
final class AITMT_Popups {
    public static $enabled=false;
    const XPATH='//*[@data-elementor-id and (@data-elementor-type="popup" or contains(concat(" ",normalize-space(@class)," ")," elementor-location-popup "))]';
    public static function wrapper($el) {
        return $el instanceof DOMElement && $el->hasAttribute('data-elementor-id')
            && ('popup'===$el->getAttribute('data-elementor-type') || preg_match('/(?:^|\s)elementor-location-popup(?:\s|$)/',$el->getAttribute('class')));
    }

    // Only label fingerprints that were actually missing when this HTML was built.
    // A cached page may be opened after an administrator publishes its translations.
    public static function pending($nodes,$translations=array()) {
        $roots=array();
        foreach ($nodes as $item) {
            if (isset($translations[$item['hash']])) { continue; }
            $node=$item['node'];
            $el=$node instanceof DOMAttr?$node->ownerElement:($node instanceof DOMElement?$node:$node->parentNode);
            while ($el instanceof DOMElement) {
                if (self::wrapper($el)) {
                    $key=spl_object_hash($el);
                    $roots[$key]['root']=$el;
                    $roots[$key]['hashes'][$item['hash']]=true;
                    break;
                }
                $el=$el->parentNode;
            }
        }
        foreach ($roots as $entry) {
            $root=$entry['root'];
            if (!$root->hasAttribute('data-aitmt-rendered')) { continue; }
            $list=trim($root->getAttribute('data-aitmt-pending').','.implode(',',array_keys($entry['hashes'])),',');
            $root->setAttribute('data-aitmt-pending',$list);
        }
    }

    public static function ids() {
        global $wpdb;
        $taxonomy=taxonomy_exists('elementor_library_type')?
            " OR EXISTS (SELECT 1 FROM {$wpdb->term_relationships} rel JOIN {$wpdb->term_taxonomy} tax ON tax.term_taxonomy_id=rel.term_taxonomy_id JOIN {$wpdb->terms} term ON term.term_id=tax.term_id WHERE rel.object_id=p.ID AND tax.taxonomy='elementor_library_type' AND term.slug='popup')":'';
        return array_map('intval',(array)$wpdb->get_col("SELECT p.ID FROM {$wpdb->posts} p WHERE p.post_type='elementor_library' AND p.post_status='publish' AND p.post_password='' AND
             (EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id=p.ID AND m.meta_key='_elementor_template_type' AND m.meta_value='popup') {$taxonomy}) ORDER BY p.ID"));
    }

    public static function allowed($id,$o) {
        $p=get_post($id);
        if (!$p || $p->post_type!=='elementor_library' || AITMT_Public_Coverage::private_post($p)
            || AITMT_Scanner::object_excluded('elementor_library',$id,$o)
            || aitmt_fallback_source_type_is_excluded('elementor_library') || aitmt_fallback_source_type_is_excluded('elementor_popup')) { return false; }
        return 'popup'===get_post_meta($id,'_elementor_template_type',true)
            || (taxonomy_exists('elementor_library_type') && has_term('popup','elementor_library_type',$id));
    }

    public static function units($id,$o) {
        $b=array();
        if (!self::allowed($id,$o)) { return array(); }
        foreach (AITMT_Scanner::elementor_units($id) as $unit) {
            $key=$unit['field_key'];
            if (AITMT_Scanner::is_excluded('elementor_library',$id,$key,$o) || AITMT_Scanner::is_excluded('elementor_popup',$id,$key,$o)) { continue; }
            if (preg_match('~(?:\[/?[a-zA-Z][^\]]*\]|\{\{|\}\}|https?://|[\w.+-]+@[\w.-]+\.\w+)~u',$unit['text'])) { continue; }
            aitmt_fallback_add_scan_source_text($b,'elementor_popup',$unit['text'],$id,$key);
        }
        return $b['elementor_popup']??array();
    }

    public static function batches($o) {
        foreach (self::ids() as $id) {
            yield array('elementor_popup'=>self::units($id,$o));
        }
    }

    // No raw values or labels are submitted by the browser. Match only the requested
    // hashes of authored fields in this published popup, never a site-wide dictionary.
    public static function lookup($id,$lang,$hashes) {
        $o=aitmt_fallback_options();
        if (!$id || '1'!==$o['auto_translate'] || !in_array($lang,aitmt_fallback_queue_targets(),true) || !$hashes || count($hashes)>100) { return array(); }
        $set=array();
        foreach ($hashes as $h) {
            if (is_string($h) && preg_match('/^[a-f0-9]{64}$/D',$h)) { $set[$h]=true; }
        }
        if (!$set) { return array(); }
        $want=array();
        foreach (self::units($id,$o) as $item) {
            $h=aitmt_fallback_translation_hash($item['text']);
            if (isset($set[$h])) { $want[$h]=$item['text']; }
        }
        $out=array();
        foreach (aitmt_fallback_get_existing_translations($want,aitmt_fallback_source_language(),$lang,true,false) as $h=>$v) {
            if (isset($set[$h]) && trim($v)!=='' && $v===wp_strip_all_tags($v)) { $out[$h]=$v; }
        }
        return $out;
    }
    public static function ajax() {
        if (!check_ajax_referer('aitmt_popup_read','nonce',false)) { wp_send_json_error(null,403); }
        $id=is_scalar($_POST['doc']??null)?absint($_POST['doc']):0;
        $lang=is_string($_POST['target']??null)?aitmt_fallback_normalize_language(wp_unslash($_POST['target'])):'';
        wp_send_json_success(self::lookup($id,$lang,(array)($_POST['hashes']??array())));
    }
    public static function assets() {
        if (!aitmt_fallback_should_translate_request() || !post_type_exists('elementor_library') || isset($_SERVER['HTTP_X_AITMT_SCAN'])) { return; }
        $o=aitmt_fallback_options();
        wp_enqueue_script('aitmt-popups',AITMT_PLUGIN_URL.'assets/js/popups.js',array(),AITMT_VERSION,true);
        wp_localize_script('aitmt-popups','AITMTPopup',array('url'=>admin_url('admin-ajax.php','relative'),
            'nonce'=>wp_create_nonce('aitmt_popup_read'),'target'=>aitmt_fallback_current_language(),
            'exclude'=>(string)$o['runtime_excluded_selectors'],'attrs'=>'1'===$o['translate_attributes']));
    }
}
