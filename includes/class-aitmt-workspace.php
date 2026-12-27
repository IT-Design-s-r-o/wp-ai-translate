<?php
/** Admin presentation. No writes, remote requests or worker actions. */
defined('ABSPATH') || exit;

final class AITMT_Workspace {
    public static function url($page = '', $args = array(), $anchor = '') {
        $slug = AITMT_PUBLIC_SLUG . ($page ? '-' . $page : '');
        return add_query_arg(array('page' => $slug) + $args, admin_url('admin.php')) . ($anchor ? '#' . $anchor : '');
    }

    public static function editor($lang = '', $status = 'all') {
        return self::url('translations', array('matrix_status' => $status, 'matrix_language' => $lang));
    }

    public static function header($title, $description) {
        $nav = array(
            '' => __('Overview', 'ait-multilingual-translate'),
            'translations' => __('Translations', 'ait-multilingual-translate'),
            'scanner' => __('Scanner and Queue', 'ait-multilingual-translate'),
            'usage' => __('Usage & costs', 'ait-multilingual-translate'),
            'settings' => __('Settings', 'ait-multilingual-translate'),
            'debugger' => __('Debugger', 'ait-multilingual-translate'),
            'tools' => __('Tools & Support', 'ait-multilingual-translate'),
        );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Navigation only.
        $page = isset($_GET['page']) && is_string($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : AITMT_PUBLIC_SLUG;
        $key = $page === AITMT_PUBLIC_SLUG ? '' : substr($page, strlen(AITMT_PUBLIC_SLUG) + 1);
        $active = isset($nav[$key]) ? $key : ('page' === $key ? 'translations' : ('onboarding' === $key ? 'settings' : 'tools'));
        if ($key && isset($nav[$key])) { $title = $nav[$key]; }
        ?>
        <details class="ac-notices" open>
            <summary><?php echo esc_html(__('WordPress and plugin notices', 'ait-multilingual-translate')); ?> <b></b><span hidden><?php echo esc_html(__('Needs attention', 'ait-multilingual-translate')); ?></span></summary>
            <hr class="wp-header-end">
        </details>
        <div class="wrap aitmt-admin-page aitmt-ui aitmt-mode-<?php echo esc_attr(aitmt_fallback_admin_mode()); ?>" data-screen="<?php echo esc_attr($key); ?>" data-view-key="aitmt-view-<?php echo (int)get_current_blog_id().'-'.(int)get_current_user_id(); ?>" data-ui-locale="<?php echo esc_attr(AITMT_Interface_Language::filter_locale(determine_locale(), AITMT_PUBLIC_SLUG)); ?>">
        <header class="au-bar">
            <a class="au-logo" href="<?php echo esc_url(self::url()); ?>"><img width="34" height="34" alt="" src="<?php echo esc_url(aitmt_fallback_logo_url()); ?>">AIT Multilingual Translate <small><?php echo esc_html(AITMT_VERSION); ?></small></a>
            <div class="au-help">
                <?php AITMT_Interface_Language::picker(); ?>
                <a href="<?php echo esc_url(self::url('onboarding')); ?>"><span aria-hidden="true" class="dashicons dashicons-controls-play"></span><?php esc_html_e('Setup Wizard', 'ait-multilingual-translate'); ?></a>
                <a href="<?php echo esc_url(self::url('support')); ?>"><span aria-hidden="true" class="dashicons dashicons-editor-help"></span><?php esc_html_e('Support', 'ait-multilingual-translate'); ?></a>
            </div>
        </header>
        <nav class="au-nav" aria-label="AIT Multilingual Translate">
            <?php foreach ($nav as $slug => $label) : ?>
                <a href="<?php echo esc_url(self::url($slug)); ?>" <?php if ($active === $slug) { echo 'aria-current="page"'; } ?>><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="au-heading">
            <div><h1><?php echo esc_html($title); ?></h1>
            <?php if ($description) : ?><p<?php if (!$key) : ?> data-au-source="<?php echo esc_attr(aitmt_fallback_source_language()); ?>" data-au-name="<?php echo esc_attr(aitmt_fallback_languages()[aitmt_fallback_source_language()] ?? aitmt_fallback_source_language()); ?>"<?php endif; ?>><?php echo esc_html($description); ?></p><?php endif; ?></div>
            <?php if ('' === $key || 'translations' === $key) : ?>
                <a class="au-action" href="<?php echo esc_url(self::url('page')); ?>"><span aria-hidden="true">＋</span><?php esc_html_e('New translation', 'ait-multilingual-translate'); ?></a>
            <?php elseif ('settings' !== $key) : ?>
                <a class="au-mode" href="<?php echo esc_url(self::url('settings',array(),'aitmt-mode')); ?>"><span class="dashicons dashicons-admin-settings" aria-hidden="true"></span><?php echo esc_html(__('Interface mode', 'ait-multilingual-translate')).' · '; ?><span data-mode-label data-basic="<?php esc_attr_e('Basic','ait-multilingual-translate'); ?>" data-advanced="<?php esc_attr_e('Advanced','ait-multilingual-translate'); ?>"><?php echo 'advanced' === aitmt_fallback_admin_mode() ? esc_html__('Advanced', 'ait-multilingual-translate') : esc_html__('Basic', 'ait-multilingual-translate'); ?></span></a>
            <?php endif; ?>
        </div>
        <?php
    }

    // The universe is the same set of distinct HTML originals as in the matrix.
    // Include missing target cells even when the database has no row for them yet.
    public static function coverage($targets) {
        global $wpdb;
        $count = $targets ? aitmt_fallback_translation_matrix_total() : 0;
        $data = array_fill_keys($targets, array('live'=>0, 'draft'=>0, 'missing'=>$count));
        $table = aitmt_fallback_translation_table_sql();
        if ($count && $table) {
            $in = implode(',',array_fill(0,count($targets),'%s'));
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Validated table and fixed placeholders.
            $rows = $wpdb->get_results($wpdb->prepare("SELECT target_language,
                COUNT(DISTINCT CASE WHEN status IN ('published','manual','import') THEN source_hash END) AS live_count,
                COUNT(DISTINCT CASE WHEN status='draft' THEN source_hash END) AS draft_count
                FROM {$table} WHERE source_language=%s AND context='html' AND translated_text <> ''
                AND target_language IN ({$in}) GROUP BY target_language",
                array_merge(array(aitmt_fallback_source_language()),$targets)), ARRAY_A);
            $hidden = AITMT_Quality::hidden_counts($targets);
            foreach ((array) $rows as $r) {
                $live = max(0, (int) $r['live_count'] - ($hidden[$r['target_language']] ?? 0));
                $draft = (int) $r['draft_count'];
                $data[$r['target_language']] = array('live'=>$live,'draft'=>$draft,'missing'=>max(0,$count-$live-$draft));
            }
        }
        return array($count,$data);
    }

    /** Site totals for enabled language pairs, independent of the active worker scope. */
    private static function queue_counts() {
        global $wpdb;
        $table=aitmt_fallback_translation_table_sql();
        if (!$table || !aitmt_fallback_translation_table_exists()) { return array(); }
        $where=aitmt_fallback_queue_language_sql();
        $counts=$wpdb->get_results("SELECT status, COUNT(*) AS n FROM {$table} WHERE {$where}
            AND status IN ('queued','processing','awaiting_review') GROUP BY status",ARRAY_A);
        if (!is_array($counts) || $wpdb->last_error) { return array(); }
        $counts=array_column($counts,'n','status');
        return array('queue'=>absint($counts['queued']??0)+absint($counts['processing']??0),
            'review'=>absint($counts['awaiting_review']??0));
    }
    public static function overview($connection, $worker) {
        $source = aitmt_fallback_source_language();
        $languages = aitmt_fallback_languages();
        $targets = array_values(array_diff(aitmt_fallback_enabled_languages(), array($source)));
        list($originals, $groups) = self::coverage($targets);
        $sums = array('live'=>0,'draft'=>0,'missing'=>0);
        foreach ($groups as $g) {
            foreach ($g as $k=>$value) { $sums[$k] += $value; }
        }
        $labels = array('live'=>__('Published', 'ait-multilingual-translate'), 'draft'=>__('In review', 'ait-multilingual-translate'), 'missing'=>__('Needs translation', 'ait-multilingual-translate'));
        $filters = array('live'=>'visible','draft'=>'draft','missing'=>'untranslated');
        $total = array_sum($sums);
        $labels['missing']=AITMT_Start::t('No publication or draft','Без публикации и черновика','გამოქვეყნებისა და მონახაზის გარეშე');
        /* translators: 1: source language 2: count of enabled targets */
        aitmt_fallback_admin_page_start(__('Translation overview', 'ait-multilingual-translate'),sprintf(__('Original language — %1$s   ·   Target languages — %2$d', 'ait-multilingual-translate'),$languages[$source] ?? $source,count($targets)));
        ?>
        <nav class="ac-nav" aria-label="<?php echo esc_attr(AITMT_Start::t('Overview sections','Разделы обзора','მიმოხილვის სექციები')); ?>">
        <?php
        $views=array(
            'coverage'=>AITMT_Start::t('Results','Результат','შედეგი'),
            'start'=>AITMT_Start::t('Translation and limits','Перевод и лимиты','თარგმანი და ლიმიტები'),
            'history'=>AITMT_Start::t('Text archive','Архив текстов','ტექსტების არქივი'),
            'advanced'=>AITMT_Start::t('Queue tools','Управление очередью','რიგის მართვა')
        );
        foreach ($views as $view=>$title) {
            echo '<a href="#aitmt-'.esc_attr($view).'">'.esc_html($title).'</a>';
        }
        ?>
        </nav>
        <?php AITMT_Coverage_Report::panel($worker); ?>
        <?php AITMT_Start::render($worker); ?>
        <section id="aitmt-history" class="au-card ac-history" data-ac-view>
        <h2><?php echo esc_html(AITMT_Start::t('Text archive','Архив текстов','ტექსტების არქივი')); ?></h2>
        <p class="au-hint" data-au-refresh hidden><a href="<?php echo esc_url(self::url()); ?>"><?php esc_html_e('Queue changed. Refresh the language overview.', 'ait-multilingual-translate'); ?> ↻</a></p>
        <p><?php echo esc_html(AITMT_Start::t('All originals, including old templates. Empty cells do not indicate pending jobs or missing text on public pages.',
            'Здесь все найденные тексты, включая старые шаблоны. Пустые ячейки могут относиться к материалам, которых посетитель не видит. Они не добавляются в очередь автоматически при просмотре архива.',
            'ყველა ტექსტი ძველი შაბლონების ჩათვლით. ცარიელი უჯრები არ აჩვენებს რიგში დარჩენილ დავალებებს.')); ?></p>
        <p><b><?php echo esc_html(AITMT_Start::t('Originals × languages','Строки × языки','ტექსტები × ენები').' · '.number_format_i18n($originals).' × '.count($targets).' = '.number_format_i18n($total)); ?></b></p>
        <div class="ac-totals">
        <?php foreach ($labels as $k=>$label) : ?>
            <a href="<?php echo esc_url(self::editor('',$filters[$k])); ?>"><?php echo esc_html($label.' · '.number_format_i18n($sums[$k])); ?></a>
        <?php endforeach; ?>
            <a href="<?php echo esc_url(self::editor('','attention')); ?>"><?php esc_html_e('Needs attention','ait-multilingual-translate'); ?> →</a>
        </div>
        <section class="au-card au-languages">
            <div><h2><?php esc_html_e('Site languages', 'ait-multilingual-translate'); ?></h2><a href="<?php echo esc_url(self::url('settings',array(),'aitmt-languages')); ?>"><span class="dashicons dashicons-admin-settings" aria-hidden="true"></span><?php esc_html_e('Configure', 'ait-multilingual-translate'); ?></a></div>
            <?php if ($targets) : ?>
            <table><thead><tr><th><?php esc_html_e('Language', 'ait-multilingual-translate'); ?></th>
            <?php foreach ($labels as $label) : ?><th><?php echo esc_html($label); ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($groups as $lang=>$g) :
                $name = $languages[$lang] ?? $lang; ?>
                <tr><th scope="row"><a href="<?php echo esc_url(self::editor($lang)); ?>"><?php echo wp_kses_post(aitmt_fallback_flag_html($lang)); ?><span><span data-au-language="<?php echo esc_attr($lang); ?>"><?php echo esc_html($name); ?></span><small><?php echo esc_html(strtoupper($lang)); ?></small></span></a>
                    <a class="au-open-site" href="<?php echo esc_url(aitmt_fallback_apply_language_to_url(home_url('/'),$lang)); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('View homepage', 'ait-multilingual-translate'); ?> →</a></th>
                <?php foreach ($labels as $k=>$label) : ?>
                    <td><a class="au-<?php echo esc_attr($k); ?>" aria-label="<?php echo esc_attr($name.' · '.$label.' · '.$g[$k]); ?>" href="<?php echo esc_url(self::editor($lang,$filters[$k])); ?>">
                    <span><?php echo esc_html(number_format_i18n($g[$k])); ?></span>
                    <em><?php echo esc_html($label); ?></em></a></td>
                <?php endforeach; ?></tr>
            <?php endforeach; ?>
            </tbody></table>
            <?php else : ?><p><?php esc_html_e('Select target languages first.', 'ait-multilingual-translate'); ?></p><?php endif; ?>
        </section>
        </section>
        <div class="au-service">
            <a href="<?php echo esc_url(self::url('settings',array(),'aitmt-provider')); ?>"><b><?php echo esc_html(aitmt_fallback_provider_label(aitmt_fallback_active_provider())); ?></b> · <?php echo esc_html($connection); ?></a>
            <?php $site_counts=self::queue_counts(); ?>
            <div>
                <?php if ($site_counts) : ?>
                    <a href="<?php echo esc_url(self::url('scanner',array(),'aitmt-worker')); ?>"><b><?php echo esc_html(AITMT_Start::t('Site queue including active jobs','В очереди сайта и в работе','საიტის რიგში და პროცესში').' · '.number_format_i18n($site_counts['queue'])); ?></b></a>
                    · <a href="<?php echo esc_url(self::url('scanner',array(),'aitmt-confirm-budget')); ?>"><?php echo esc_html(AITMT_Start::t('Awaiting approval across site','Ждут подтверждения по сайту','დასადასტურებელი').' · '.number_format_i18n($site_counts['review'])); ?></a>
                <?php endif; ?>
                <?php if ('preview'!==$worker['status']) { echo esc_html(' · '.AITMT_Live::label($worker)); } ?>
            </div>
        </div>
        <?php
    }
}
