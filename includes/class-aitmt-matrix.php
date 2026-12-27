<?php
/** Incremental matrix saves. The signed snapshot contains no source or translated text. */
defined('ABSPATH') || exit;

final class AITMT_Matrix
{
    private static function version($row)
    {
        return hash('sha256', wp_json_encode(array(
            (string) ($row['id'] ?? 0), $row['updated_at'] ?? '', $row['status'] ?? '',
            $row['provider'] ?? '', $row['translated_text'] ?? '',
        )));
    }

    public static function snapshot($item, $row, $target)
    {
        $data = base64_encode(wp_json_encode(array($item['source_hash'], $item['source_language'],
            $target, self::version($row), get_current_user_id())));
        return $data . '.' . wp_hash($data, 'nonce');
    }

    public static function can_keep($row,$target)
    {
        return 'published' === ($row['status'] ?? '') && !in_array($row['provider'] ?? '',array('manual','import'),true)
            && '' !== trim((string)($row['source_text'] ?? ''))
            && aitmt_fallback_normalize_text($row['source_text']) === aitmt_fallback_normalize_text($row['translated_text'] ?? '')
            && !AITMT_Quality::reason(array_merge($row,array('target_language'=>$target)));
    }

    private static function apply($item)
    {
        global $wpdb;
        if (!is_array($item) || !is_string($item['snapshot'] ?? null) || !is_string($item['text'] ?? null)) {
            return false;
        }
        $parts = explode('.', $item['snapshot'], 2);
        if (count($parts) !== 2 || !hash_equals(wp_hash($parts[0], 'nonce'), $parts[1])) {
            return false;
        }
        $data = json_decode((string) base64_decode($parts[0], true), true);
        if (!is_array($data) || count($data) !== 5 || get_current_user_id() !== $data[4]) {
            return false;
        }
        list($hash, $source, $target, $expected) = $data;
        $table = aitmt_fallback_translation_table_sql();
        if (!$table || $source !== aitmt_fallback_source_language() || !in_array($target, aitmt_fallback_queue_targets(), true)) {
            return false;
        }
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT id, status, provider, source_text, translated_text, updated_at FROM {$table}
             WHERE source_hash = %s AND source_language = %s AND target_language = %s AND context = 'html'",
            $hash, $source, $target
        ), ARRAY_A);
        if ($wpdb->last_error || !hash_equals($expected, self::version($row)) || 'processing' === ($row['status'] ?? '')) {
            return false;
        }
        $old = (string) ($row['translated_text'] ?? '');
        $raw = trim($item['text']);
        $same = trim(str_replace("\r\n", "\n", $old)) === str_replace("\r\n", "\n", $raw);
        // A publish-only action must preserve placeholders, percent escapes and whitespace exactly.
        $text = $same ? $old : trim(sanitize_textarea_field($raw));
        $visible = in_array($row['status'] ?? '', array('published','manual','import'), true);
        $publish = true === ($item['publish'] ?? false);
        if ('' === trim($text)) {
            return false;
        }
        $keep = true === ($item['keep_original'] ?? false);
        if ($keep && (!$same || $publish || !self::can_keep($row,$target))) {
            return false;
        }
        if (!$keep && $same && ($visible || !$publish)) {
            return array('snapshot' => $item['snapshot'], 'text' => $old, 'status' => $row['status'], 'changed' => false);
        }
        $values = array(
            'translated_text' => $text,
            'status' => $visible || $publish ? 'manual' : 'draft',
            'provider' => 'manual',
            'updated_at' => current_time('mysql'),
        );
        if ($same && 'draft' === $row['status'] && $publish) {
            $values['provider'] = $row['provider'];
            $values['status'] = 'manual' === $row['provider'] ? 'manual' : 'published';
        }
        if ($row) {
            // Optimistic concurrency, including two saves during the same second.
            $where = array('id' => $row['id'], 'status' => $row['status'], 'provider' => $row['provider'],
                'updated_at' => $row['updated_at'], 'translated_text' => $old,
                'source_language' => $source, 'target_language' => $target, 'source_hash' => $hash, 'context' => 'html');
            if (1 !== $wpdb->update(aitmt_fallback_translation_table(), $values, $where)) {
                return false;
            }
            $id = $row['id'];
        } else {
            $origin = $wpdb->get_row($wpdb->prepare(
                "SELECT source_text, source_type, object_id, field_key FROM {$table}
                 WHERE source_language = %s AND source_hash = %s AND context = 'html' ORDER BY id LIMIT 1",
                $source, $hash
            ), ARRAY_A);
            if (!$origin || 1 !== $wpdb->insert(aitmt_fallback_translation_table(), $values + $origin + array(
                'source_hash' => $hash, 'source_language' => $source, 'target_language' => $target,
                'context' => 'html', 'created_at' => $values['updated_at'], 'failed_reason' => '',
            ))) {
                return false;
            }
            $id = $wpdb->insert_id;
        }
        aitmt_cache_purge_translation_id($id);
        $values['id'] = (string) $id;
        return array('snapshot' => self::snapshot(array('source_hash' => $hash, 'source_language' => $source), $values, $target),
            'text' => $text, 'status' => $values['status'], 'changed' => true);
    }

    public static function save($batch)
    {
        $result = array('accepted' => array(), 'failed' => array(), 'saved' => 0);
        if (!is_array($batch) || !$batch || count($batch) > 25) {
            return new WP_Error('invalid_batch', __('Invalid batch. Reload the page.', 'ait-multilingual-translate'));
        }
        foreach ($batch as $key => $item) {
            $out = self::apply($item);
            if (false === $out) {
                $result['failed'][] = $key;
            } else {
                $result['accepted'][$key] = $out;
                $result['saved'] += (int) $out['changed'];
            }
        }
        return $result;
    }

    /** One explicitly requested alternative. Never overwrite a live translation here. */
    public static function suggestion($snapshot,$service) {
        global $wpdb;
        if (!current_user_can('manage_options') || !is_string($snapshot) || $service!==aitmt_fallback_active_provider()) { return false; }
        $parts=explode('.',$snapshot,2);
        if (count($parts)!==2 || !hash_equals(wp_hash($parts[0],'nonce'),$parts[1])) { return false; }
        $data=json_decode((string)base64_decode($parts[0],true),true);
        if (!is_array($data) || count($data)!==5 || $data[4]!==get_current_user_id()) { return false; }
        list($hash,$src,$target,$expected)=$data;
        if ($src!==aitmt_fallback_source_language() || !in_array($target,aitmt_fallback_queue_targets(),true)) { return false; }
        $t=aitmt_fallback_translation_table_sql();
        if (!$t) { return false; }
        $row=$wpdb->get_row($wpdb->prepare("SELECT id,source_type,object_id,field_key,source_hash,source_text,status,provider,translated_text,updated_at
            FROM {$t} WHERE context='html' AND source_hash=%s AND source_language=%s AND target_language=%s",$hash,$src,$target),ARRAY_A);
        if (!$row || 'published'!==$row['status'] || in_array($row['provider'],array('manual','import'),true)
            || !hash_equals(self::version($row),$expected) || $hash!==aitmt_fallback_translation_hash($row['source_text'])) { return false; }
        $o=aitmt_fallback_options();
        $manifest=array();
        if (!in_array($row['source_type'],array('elementor','elementor_popup','elementor_library','page','post','menu','product','sectionbuilder','litho-mega-menu'),true)
            || !(int)$row['object_id'] || !AITMT_Scanner::queue_row_enabled($row,$o)
            || !AITMT_Scanner::matches_current_post_unit($row,$o,$manifest)
            || !aitmt_fallback_is_translatable_text($row['source_text'],false,$row)) { return false; }
        $key='aitmt_suggest_'.md5(aitmt_admin_connection_signature($service).$snapshot);
        $cached=get_transient($key);
        if (is_string($cached) && ''!==$cached) { return $cached; }
        $segments=array($hash=>$row['source_text']);
        list($locked,$tokens)=aitmt_fallback_runtime_lock_segments($segments,$src,$target);
        if (!$locked) { return false; }
        try {
            $answer=aitmt_fallback_translate_with_provider($segments,$src,$target,array('source_type'=>$row['source_type'],'batch_id'=>aitmt_fallback_queue_batch_id('suggest')));
            if (is_wp_error($answer) || empty($answer[$hash]) || wp_strip_all_tags($answer[$hash])!==$answer[$hash]) { return false; }
            set_transient($key,$answer[$hash],300);
            return $answer[$hash];
        } finally { aitmt_fallback_runtime_unlock_segments($tokens); }
    }
    public static function suggest_ajax() {
        check_ajax_referer('aitmt_save_translation_matrix');
        $text=self::suggestion($_POST['snapshot']??'',$_POST['service']??'');
        if (false===$text) { wp_send_json_error(null,409); }
        wp_send_json_success(array('text'=>$text));
    }
    public static function suggest_button($row,$target) {
        if ('published'!==($row['status']??'') || in_array($row['provider']??'',array('manual','import'),true)
            || empty($row['object_id']) || !in_array($row['source_type']??'',array('elementor','elementor_popup','elementor_library','page','post','menu','product','sectionbuilder','litho-mega-menu'),true)) { return; }
        $p=aitmt_fallback_active_provider();
        $n=aitmt_fallback_provider_char_count(array($row['source_text']));
        $price='google_translate'===$p?' · ≈ US$ '.number_format_i18n(aitmt_fallback_google_translation_cost_estimate($n),5):'';
        $confirm=aitmt_fallback_provider_label($p).' → '.strtoupper($target).' · '.$n.' '.AITMT_Start::t('characters','симв.','სიმბოლო').$price."\n".
            AITMT_Start::t('Send this original for a new suggestion? Charges may apply. The saved text stays in place.',
                'Отправить оригинал за новым вариантом? Сервис может списать средства. Сохранённый перевод останется на месте.',
                'გსურთ ახალი ვარიანტი? მომსახურება შეიძლება ფასიანი იყოს. შენახული ტექსტი არ შეიცვლება.');
        echo '<button type="button" class="button-link" data-suggest="'.esc_attr($p).'" data-confirm="'.esc_attr($confirm).'" data-use="'.esc_attr(AITMT_Start::t('Use in editor','Подставить в редактор','რედაქტორში ჩასმა')).'" data-error="'.esc_attr(AITMT_Start::t('Check the source, limits and provider.','Проверьте исходную строку, лимиты и сервис.','შეამოწმეთ ტექსტი, ლიმიტები და სერვისი.')).'">'.esc_html(AITMT_Start::t('Translate again','Перевести заново','ხელახლა თარგმნა')).'</button><div data-suggestion aria-live="polite"></div>';
    }

    public static function ajax()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(null, 403);
        }
        check_ajax_referer('aitmt_save_translation_matrix');
        $raw = isset($_POST['changes']) && is_string($_POST['changes']) ? wp_unslash($_POST['changes']) : '';
        // The JSON transport is validated and each edited field sanitized in apply().
        $result = self::save(json_decode($raw, true));
        if (is_wp_error($result)) {
            wp_send_json_error(null, 400);
        }
        wp_send_json_success($result);
    }
}
