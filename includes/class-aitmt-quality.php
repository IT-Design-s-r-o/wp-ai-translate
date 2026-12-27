<?php
/** Translation review for AIT. No provider calls on page views. */
defined('ABSPATH') || exit;
final class AITMT_Quality {
    // These nodes are display-only. Never discover, enqueue or log values from a live form.
    public static function form_labels($dom,$src,$lang,&$protected,$read_only=false) {
        if ((!$read_only && $src===$lang) || !class_exists('DOMXPath')) { return array(); }
        $xp=new DOMXPath($dom);
        if (!$dom->documentElement) { return array(); }
        $forms=$xp->query('//form[contains(concat(" ",normalize-space(@class)," ")," elementor-form ")]');
        $labels=array();
        foreach ($forms as $form) {
            if (aitmt_fallback_runtime_node_excluded($form)) { continue; }
            $nodes=$xp->query('.//label//text()[not(ancestor::select or ancestor::button or ancestor::script or ancestor::style)] | .//option/text() | .//*[contains(concat(" ",normalize-space(@class)," ")," elementor-field-type-html ")]//text()[not(ancestor::script or ancestor::style or ancestor::textarea or ancestor::label)] | .//button[@type="submit" or contains(concat(" ",normalize-space(@class)," ")," e-form__buttons__wrapper__button-next ") or contains(concat(" ",normalize-space(@class)," ")," e-form__buttons__wrapper__button-previous ") or contains(concat(" ",normalize-space(@class)," ")," e-form__buttons__wrapper__button ")]//text()[not(ancestor::svg or ancestor::script or ancestor::style)] | .//input[@type="text" or @type="tel" or @type="email" or @type="url" or @type="number" or @type="search" or @type="date" or @type="time" or not(@type)]/@placeholder | .//comment()',$form);
            foreach ($nodes as $node) {
                $parent=$node instanceof DOMAttr ? $node->ownerElement : $node->parentNode;
                if (!$parent || $xp->evaluate('boolean(ancestor-or-self::*[self::textarea or self::template or self::noscript or self::svg or @contenteditable or contains(concat(" ",normalize-space(@class)," ")," elementor-message ") or contains(concat(" ",normalize-space(@class)," ")," elementor-error ")])',$parent)) { continue; }
                if (aitmt_fallback_runtime_node_excluded($parent,true) || $xp->evaluate('boolean(ancestor-or-self::*[@translate="no" or @data-aitmt-no-translate or contains(concat(" ",normalize-space(@class)," ")," notranslate ")])',$parent)) { continue; }
                if ($node instanceof DOMComment) {
                    // The textarea remains opaque. Inspect only its opening tag inside this Elementor form.
                    $token='<!--'.$node->nodeValue.'-->';
                    $block=$protected['map'][$token]??'';
                    if (0!==stripos($block,'<textarea') || !class_exists('WP_HTML_Tag_Processor')) { continue; }
                    $tag=new WP_HTML_Tag_Processor($block);
                    if (!$tag->next_tag('TEXTAREA') || null!==$tag->get_attribute('data-aitmt-no-translate')
                        || null!==$tag->get_attribute('data-no-translate') || null!==$tag->get_attribute('data-ai-translate-ignore')
                        || null!==$tag->get_attribute('hidden') || $tag->has_class('notranslate')
                        || 'no'===strtolower((string)$tag->get_attribute('translate'))) { continue; }
                    $x=aitmt_fallback_normalize_text((string)$tag->get_attribute('placeholder'));
                } else {
                    $x=aitmt_fallback_normalize_text($node->nodeValue);
                }
                if (!$x || AITMT_Protected_Content::is_placeholder($x) || aitmt_fallback_provider_char_count(array($x))>1200) { continue; }
                $labels[aitmt_fallback_translation_hash($x)][]=array($node,$x);
            }
        }
        if ($read_only) { return $labels; }
        if (has_action('litespeed_tag_add')) {
            foreach(array_keys($labels) as $hash) { do_action('litespeed_tag_add',aitmt_cache_text_tag($lang,$hash)); }
        }
        $pending=array();
        foreach (array_chunk($labels,150,true) as $group) {
            $sources=array();
            foreach ($group as $hash=>$refs) { $sources[$hash]=$refs[0][1]; }
            $saved=aitmt_fallback_get_existing_translations($sources,$src,$lang,true,false);
            foreach (array_diff_key($group,$saved) as $hash=>$refs) {
                foreach ($refs as list($node)) { $pending[]=array('node'=>$node,'hash'=>$hash); }
            }
            foreach ($saved as $hash=>$text) {
                if (''===trim($text) || wp_strip_all_tags($text)!==$text) { continue; }
                if (has_action('litespeed_tag_add')) { do_action('litespeed_tag_add',aitmt_cache_text_tag($lang,$hash)); }
                foreach ($group[$hash] as list($node,$x)) {
                    if ($node instanceof DOMComment) {
                        $token='<!--'.$node->nodeValue.'-->';
                        $tag=new WP_HTML_Tag_Processor($protected['map'][$token]);
                        if ($tag->next_tag('TEXTAREA') && $tag->set_attribute('placeholder',$text)) {
                            $protected['map'][$token]=$tag->get_updated_html();
                        }
                    } elseif ($node instanceof DOMAttr) { $node->ownerElement->setAttribute('placeholder',$text); }
                    else {
                        if ('option'===$node->parentNode->nodeName && !$node->parentNode->hasAttribute('value')) {
                            $node->parentNode->setAttribute('value',$node->parentNode->textContent);
                        }
                        $node->nodeValue=aitmt_fallback_apply_original_spacing($node->nodeValue,$text); }
                }
            }
        }
        return $pending;
    }

    /** Validate machine output at dispatch, lookup and rescan with the same rules. */
    public static function reason($row) {
        if ('published' !== ($row['status'] ?? '') || in_array($row['provider'] ?? '',array('manual','import'),true)) { return ''; }
        return AITMT_Locales::review_reason((string)($row['source_text']??''),(string)($row['translated_text']??''),$row['target_language']??'');
    }

    public static function hidden_counts($targets) {
        global $wpdb;
        $counts = array_fill_keys($targets,0);
        $t = aitmt_fallback_translation_table_sql();
        if (!$t || !$targets) { return $counts; }
        $src = aitmt_fallback_source_language();
        $slots = implode(',',array_fill(0,count($targets),'%s'));
        $id = 0;
        do {
            $rows=$wpdb->get_results($wpdb->prepare(
                "SELECT id,source_text,translated_text,status,provider,target_language FROM {$t}
                 WHERE source_language=%s AND id>%d AND context='html' AND status='published' AND translated_text<>''
                 AND target_language IN ({$slots}) ORDER BY id LIMIT 250",
                array_merge(array($src,$id),$targets)),ARRAY_A);
            if (!$rows) { break; }
            foreach ($rows as $r) {
                $id=(int)$r['id'];
                if (self::reason($r)) { ++$counts[$r['target_language']]; }
            }
        } while (count($rows)===250);
        return $counts;
    }
    /** Only an explicit rescan of a currently eligible source may reopen a stale job.
     * Hold for a new cost approval. Never turn page views into retries.
     */
    public static function reconcile($table,$new,$options) {
        global $wpdb;
        $row=$wpdb->get_row($wpdb->prepare(
            "SELECT id,status,provider,translated_text,source_text,source_type,target_language,object_id,field_key,updated_at,failed_reason,attempt_count
             FROM {$table} WHERE source_hash=%s AND source_language=%s AND target_language=%s AND context='html'",
            $new['source_hash'],$new['source_language'],$new['target_language']),ARRAY_A);
        if (!$row || $row['source_text']!==$new['source_text'] || in_array($row['provider'],array('manual','import'),true)
            || !in_array($row['status'],array('published','skipped','failed','queued','awaiting_review'),true)) { return false; }
        $pending=in_array($row['status'],array('queued','awaiting_review'),true);
        if ('published'===$row['status']) {
            if (!self::reason($row)) { return false; }
        } elseif (!$pending && ''!==$row['translated_text']) { return false; }
        if ('failed'===$row['status'] && $row['provider']===aitmt_fallback_active_provider()
            && (int)$row['attempt_count']>=aitmt_fallback_retry_limit()) { return false; }
        if (!AITMT_Scanner::queue_row_enabled($new,$options)) { return false; }
        $data=array('source_type'=>$new['source_type'],'object_id'=>$new['object_id'],'field_key'=>$new['field_key']);
        if ($pending) {
            // A single job can appear on many pages. Prefer a menu, then the front page.
            if ($row['source_type']===$new['source_type'] && (int)$row['object_id']===$new['object_id']
                && $row['field_key']===$new['field_key']) { return false; }
            $home=absint(get_option('page_on_front'));
            $rank=static function($unit) use ($home) {
                if ($unit['source_type']==='menu') { return 0; }
                if ($home && $home===(int)$unit['object_id'] && in_array($unit['source_type'],array('page','elementor','page_meta'),true)) { return 1; }
                if (in_array($unit['source_type'],array('elementor_library','sectionbuilder','page_load'),true)) { return 3; }
                return 2;
            };
            if ($rank($row)<$rank($new) && AITMT_Scanner::queue_row_enabled($row,$options)) {
                $manifest=array();
                if (AITMT_Scanner::matches_current_post_unit($row+array('source_hash'=>$new['source_hash']),$options,$manifest)) { return false; }
            }
            if ($rank($row)===$rank($new) && $row['source_type']===$new['source_type']
                && (int)$row['object_id']!==$new['object_id'] && AITMT_Scanner::queue_row_enabled($row,$options)) {
                $manifest=array();
                if (AITMT_Scanner::matches_current_post_unit($row+array('source_hash'=>$new['source_hash']),$options,$manifest)) { return false; }
            }
        } else {
            $data+=array('status'=>'awaiting_review','batch_id'=>'','updated_at'=>current_time('mysql'),
                'failed_reason'=>'','last_attempt_at'=>null,'provider'=>aitmt_fallback_active_provider(),
                'attempt_count'=>('failed'===$row['status'] && $row['provider']===aitmt_fallback_active_provider()) ? (int)$row['attempt_count'] : 0);
        }
        $ok=$wpdb->update($table,$data,array('id'=>$row['id'],'status'=>$row['status'],'provider'=>$row['provider'],
            'updated_at'=>$row['updated_at'],'translated_text'=>$row['translated_text'],'source_type'=>$row['source_type'],
            'object_id'=>$row['object_id'],'field_key'=>$row['field_key']));
        return !$pending && 1===$ok;
    }
}
