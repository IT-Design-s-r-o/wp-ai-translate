<?php
/** AIT uses its own text domain. No changes to the WordPress or public content locale. */
defined('ABSPATH') || exit;
final class AITMT_Interface_Language {
    const DOMAIN = 'ait-multilingual-translate';
    const PREF = 'aitmt_personal_ui_locale';

    public static function bootstrap() {
        add_filter('plugin_locale', array(__CLASS__, 'filter_locale'), 10, 2);
        add_action('init', array(__CLASS__, 'load'), 0);
        add_action('admin_post_aitmt_personal_locale', array(__CLASS__, 'save'));
    }

    private static function catalogs() {
        static $list = null;
        if (null !== $list) { return $list; }
        $list = array();
        foreach (array(AITMT_PLUGIN_DIR.'languages/', WP_LANG_DIR.'/plugins/') as $dir) {
            if (!is_dir($dir)) { continue; }
            $files = (array) glob($dir.self::DOMAIN.'-*.mo');
            if (class_exists('WP_Translation_Controller')) {
                $files = array_merge($files, (array) glob($dir.self::DOMAIN.'-*.l10n.php'));
            }
            foreach ($files as $file) {
                if (!$file || !is_readable($file)) { continue; }
                $name = substr(basename($file),strlen(self::DOMAIN)+1);
                if (preg_match('/^([a-z]{2,3}(?:_[A-Za-z0-9]+){0,3})\.(?:mo|l10n\.php)$/D',$name,$m)) {
                    $list[$m[1]][] = $file;
                }
            }
        }
        return $list;
    }
    private static function names() {
        $names = array('en_US'=>'English','ru_RU'=>'Русский','ka_GE'=>'ქართული');
        foreach (array_keys(self::catalogs()) as $locale) {
            if (!isset($names[$locale])) { $names[$locale]=$locale; }
        }
        return $names;
    }
    public static function choices() {
        return array('auto'=>__('Use WordPress language', 'ait-multilingual-translate')) + self::names();
    }
    public static function sanitize($locale) {
        return is_string($locale) && isset(self::names()[$locale]) ? $locale : 'auto';
    }
    private static function personal() {
        if (!is_admin() || !get_current_user_id()) { return ''; }
        $v = get_user_meta(get_current_user_id(), self::PREF, true);
        return 'auto' === $v || (is_string($v) && isset(self::names()[$v])) ? $v : '';
    }
    public static function selected() {
        $personal = self::personal();
        if ('' !== $personal) { return $personal; }
        $o = get_option('aitmt_options',array());
        return self::sanitize($o['interface_language'] ?? 'auto');
    }
    public static function filter_locale($locale, $domain) {
        if (self::DOMAIN !== $domain) { return $locale; }
        $choice = self::selected();
        if ('auto' !== $choice) { return $choice; }
        if (isset(self::names()[$locale])) { return $locale; }
        $base = strtolower(substr((string)$locale,0,2));
        return array('ru'=>'ru_RU','ka'=>'ka_GE')[$base] ?? $locale;
    }
    public static function load() {
        $choice = self::filter_locale(determine_locale(), self::DOMAIN);
        $files = self::catalogs()[$choice] ?? array();
        if (!$files && 'en_US' !== $choice) { return; }
        // Keep the controller in the current WP locale. Only the AIT catalog changes.
        unload_textdomain(self::DOMAIN);
        if ('en_US' === $choice) {
            $GLOBALS['l10n'][self::DOMAIN] = new NOOP_Translations();
            return;
        }
        foreach (array_reverse($files) as $file) {
            if (load_textdomain(self::DOMAIN, $file)) { break; }
        }
    }
    public static function is_rtl() {
        return in_array(substr(self::filter_locale(determine_locale(),self::DOMAIN),0,2), array('ar','he','fa','ur'),true);
    }
    public static function save() {
        if (!current_user_can('manage_options')) { wp_die('', '', array('response'=>403)); }
        check_admin_referer('aitmt_personal_locale');
        $value = isset($_POST['aitmt_locale']) && is_string($_POST['aitmt_locale']) ? wp_unslash($_POST['aitmt_locale']) : null;
        if ('' === $value) { delete_user_meta(get_current_user_id(), self::PREF); }
        elseif ('auto' === $value || (null !== $value && isset(self::names()[$value]))) {
            update_user_meta(get_current_user_id(), self::PREF, $value);
        }
        $back = wp_get_referer();
        wp_safe_redirect($back ?: admin_url('admin.php?page='.self::DOMAIN));
        exit;
    }
    public static function picker() {
        $personal = self::personal();
        $locale = self::filter_locale(determine_locale(),self::DOMAIN);
        $names = self::names();
        $choices = array(''=>__('Use AIT settings', 'ait-multilingual-translate')) + self::choices();
        ?>
        <details class="au-locale">
            <summary><span class="dashicons dashicons-translation" aria-hidden="true"></span><?php echo esc_html($names[$locale] ?? 'English'); ?></summary>
            <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                <?php wp_nonce_field('aitmt_personal_locale'); ?>
                <input type="hidden" name="action" value="aitmt_personal_locale">
                <label for="au-my-language"><?php esc_html_e('My AIT language', 'ait-multilingual-translate'); ?></label>
                <select id="au-my-language" name="aitmt_locale">
                <?php foreach ($choices as $key=>$name) : ?>
                    <option value="<?php echo esc_attr($key); ?>" <?php selected($key,$personal); ?>><?php echo esc_html($name); ?></option>
                <?php endforeach; ?>
                </select>
                <p><?php esc_html_e('Only your AIT dashboard changes. Save any edits before switching.', 'ait-multilingual-translate'); ?></p>
                <?php if (!isset($names[$locale])) : ?><p><?php esc_html_e('No matching AIT language pack is installed. English is shown.', 'ait-multilingual-translate'); ?></p><?php endif; ?>
                <button class="button button-primary" type="submit"><?php esc_html_e('Apply language', 'ait-multilingual-translate'); ?></button>
            </form>
        </details>
        <?php
    }
}
