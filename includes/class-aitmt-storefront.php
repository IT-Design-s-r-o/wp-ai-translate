<?php
defined('ABSPATH') || exit;
require_once __DIR__ . '/class-aitmt-woo-literals.php';
require_once __DIR__ . '/class-aitmt-system-labels.php';

/** Storefront presentation only. Nothing here discovers strings or dispatches work. */
final class AITMT_Storefront {
    private static $language = '';
    private static $cart_language = '';
    private static $memory = array();
    private static $displayed = array();
    private static $switched = false;
    private static $locales = array('en' => 'en_US', 'ru' => 'ru_RU', 'ka' => 'ka_GE', 'uk' => 'uk');

    public static function register() {
        AITMT_System_Labels::register();
        add_action('init', array(__CLASS__, 'locale'), -100);
        add_action('wp', array(__CLASS__, 'components'));
        add_action('admin_notices', array(__CLASS__, 'packs_notice'));
    }

    /** Only customer-facing reads and cart updates, never checkout submission or integrations. */
    public static function transport($path, $query, $method) {
        if (isset($query['wc-api']) || preg_match('~/wc-api(?:/|$)~i', $path)) { return ''; }
        if (isset($query['wc-ajax'])) {
            return in_array($method, array('GET','POST'), true) && in_array($query['wc-ajax'], array('get_refreshed_fragments','update_order_review','get_variation','add_to_cart','remove_from_cart','apply_coupon','remove_coupon'), true) ? 'async' : '';
        }
        $rest = $query['rest_route'] ?? '';
        if (!is_string($rest)) { return ''; }
        if ($rest !== '' || strpos($path, '/wp-json/') !== false) {
            $route = $rest !== '' ? $rest : substr($path, strpos($path, '/wp-json/') + 8);
            return preg_match('~^/wc/store/v1/cart(?:/(?:items|add-item|remove-item|update-item|coupons|apply-coupon|remove-coupon|select-shipping-rate))?/?$~D', $route)
                && in_array($method, array('GET','POST'), true) ? 'async' : '';
        }
        return $method === 'GET' && !preg_match('~/(?:wp-admin|wp-login\.php|wp-cron\.php|xmlrpc\.php|wp-json|wc-api)(?:/|$)~i', $path) ? 'document' : '';
    }

    private static function proof($language) {
        return hash_hmac('sha256', 'aitmt-storefront|' . get_current_blog_id() . '|' . $language, wp_salt('auth'));
    }

    public static function cart_language() {
        return self::$cart_language;
    }

    public static function wordpress_locale($lang) {
        if (isset(self::$locales[$lang])) { return self::$locales[$lang]; }
        $available = get_available_languages();
        $exact = str_replace('-', '_', $lang);
        foreach ($available as $candidate) {
            if (strcasecmp($candidate,$exact) === 0) { return $candidate; }
        }
        $matches = array_values(array_filter($available, static function($candidate) use ($lang) {
            return strpos($candidate, $lang . '_') === 0;
        }));
        return count($matches) === 1 ? $matches[0] : '';
    }

    public static function sensitive_url($url) {
        $parts=wp_parse_url(html_entity_decode((string)$url,ENT_QUOTES,'UTF-8'));
        if (!is_array($parts)) { return true; }
        if (preg_match('~/(?:wp-json|wc-api|order-pay|order-received)(?:/|$)~i',$parts['path']??'')) { return true; }
        foreach (explode('&',$parts['query']??'') as $pair) {
            $name=rawurldecode(explode('=',$pair,2)[0]);
            if (preg_match('/(?:nonce|token|signature|^sig$|^key$|^order_key$|^rest_route$|^wc-api$|^wc-ajax$|^pay_for_order$)/i',$name)) { return true; }
        }
        return false;
    }

    private static function cookie_language() {
        $lang = filter_input(INPUT_COOKIE,'aitmt_language',FILTER_VALIDATE_REGEXP,array('options'=>array('regexp'=>'/^[a-zA-Z0-9_-]{2,16}$/D')));
        $proof = filter_input(INPUT_COOKIE,'aitmt_wc_proof',FILTER_VALIDATE_REGEXP,array('options'=>array('regexp'=>'/^[a-f0-9]{64}$/D')));
        return is_string($lang) && is_string($proof) && in_array($lang,aitmt_fallback_enabled_languages(),true) && hash_equals(self::proof($lang),$proof) ? $lang : '';
    }

    public static function locale() {
        if (!function_exists('WC') || is_admin() || wp_doing_cron() || (defined('WP_CLI') && WP_CLI)) { return; }
        $path = (string) wp_parse_url(aitmt_fallback_request_uri(true), PHP_URL_PATH);
        // Only presentation route selectors. Do not read the request body, order keys or customer fields.
        $query=array();
        foreach (array('wc-api','wc-ajax','rest_route') as $key) {
            if (filter_has_var(INPUT_GET,$key)) { $query[$key]=filter_input(INPUT_GET,$key,FILTER_VALIDATE_REGEXP,array('options'=>array('regexp'=>'~^[-/a-zA-Z0-9_]{1,128}$~D'))); }
        }
        $kind = self::transport($path, $query, strtoupper(sanitize_key(wp_unslash($_SERVER['REQUEST_METHOD'] ?? ''))));
        if (!$kind || (wp_doing_ajax() && $kind !== 'async')) { return; }
        if ($kind === 'async') {
            $lang = self::cookie_language();
            self::$cart_language = $lang ?: aitmt_fallback_source_language();
            if (!$lang) { return; }
        } else {
            $lang = aitmt_fallback_current_language();
        }
        self::$language = $lang;
        $locale = self::wordpress_locale($lang);
        if ($locale && get_locale() !== $locale) { self::$switched = switch_to_locale($locale); }
        foreach (array('woocommerce_get_cart_url','woocommerce_get_checkout_url','woocommerce_return_to_shop_redirect','woocommerce_get_myaccount_page_permalink') as $hook) {
            add_filter($hook, array(__CLASS__, 'navigation'));
        }
        add_filter('nav_menu_link_attributes', array(__CLASS__, 'menu_link'), 15, 2);
        add_filter('woocommerce_get_endpoint_url', array(__CLASS__, 'account_link'), 15, 3);
        if ($kind === 'async' && '1' === (aitmt_fallback_options()['runtime_translate_woocommerce_private'] ?? '0')) {
            self::static_hooks();
        }
    }

    public static function native_store_output() {
        return self::$switched && self::$language !== aitmt_fallback_source_language() && function_exists('is_woocommerce') && is_woocommerce();
    }

    public static function navigation($url) {
        $u = wp_parse_url($url);
        $home = wp_parse_url(home_url('/'));
        if (!is_array($u) || array_intersect(array('user','pass','query','fragment'), array_keys($u))) { return $url; }
        foreach (array('host','scheme','port') as $part) {
            if (($u[$part] ?? '') !== ($home[$part] ?? '')) { return $url; }
        }
        if (preg_match('~/(?:wc-api|wp-json|order-pay|order-received)(?:/|$)~i', $u['path'] ?? '')) { return $url; }
        return aitmt_fallback_apply_language_to_url($url, self::$language);
    }

    public static function menu_link($attributes,$item) {
        if (isset($attributes['href']) && ($item->object??'')==='page' && ($item->type??'')==='post_type'
            && in_array((int)$item->object_id,array_map('wc_get_page_id',array('cart','checkout','myaccount','shop')),true)) {
            $attributes['href']=self::navigation($attributes['href']);
        }
        return $attributes;
    }

    public static function account_link($url,$endpoint,$value) {
        return $value==='' && in_array($endpoint,array('orders','downloads','edit-account','edit-address','payment-methods'),true)
            ? self::navigation($url) : $url;
    }

    public static function components() {
        if (!self::$language || is_preview() || is_customize_preview() || is_feed()) { return; }
        $private = aitmt_fallback_is_woocommerce_private_request();
        $shop = function_exists('is_woocommerce') && is_woocommerce();
        if (!$shop && function_exists('wc_get_page_id') && aitmt_fallback_is_unsafe_page_load_request()) {
            $shop_id = wc_get_page_id('shop');
            $canonical = static function($url) {
                $path = (string)wp_parse_url($url,PHP_URL_PATH);
                $relative = aitmt_fallback_strip_home_path($path,(string)wp_parse_url(home_url('/'),PHP_URL_PATH));
                return implode('/',aitmt_fallback_strip_language_segment(explode('/',trim($relative,'/'))));
            };
            $shop = $shop_id > 0 && $canonical(aitmt_fallback_request_uri(true)) === $canonical(get_permalink($shop_id));
        }
        if (is_404() && !$shop) { return; }
        if (($private || $shop || aitmt_fallback_requested_language()) && !headers_sent()) {
            $path = defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/';
            $opts = array('expires'=>0, 'path'=>$path, 'secure'=>is_ssl(), 'httponly'=>true, 'samesite'=>'Lax', 'domain'=>defined('COOKIE_DOMAIN') ? (string) COOKIE_DOMAIN : '');
            // A signature proves language selection only; it is never an authorization or WC nonce.
            if (self::cookie_language() !== self::$language) {
                setcookie('aitmt_wc_proof', self::proof(self::$language), $opts);
            }
            if (empty($_COOKIE['aitmt_language']) && !aitmt_fallback_requested_language()) {
                setcookie('aitmt_language', self::$language, $opts);
            }
        }
        if (self::$language === aitmt_fallback_source_language()) { return; }
        $o = aitmt_fallback_options();
        if (!$private && '1' === $o['auto_translate'] && !aitmt_fallback_is_unsafe_page_load_request()) {
            add_filter('gettext_woocommerce', array(__CLASS__, 'literal'), 20, 2);
        }
        if ($private ? '1' !== $o['runtime_translate_woocommerce_private'] : (!$shop || '1' !== $o['auto_translate'] || !aitmt_fallback_is_unsafe_page_load_request())) { return; }
        self::static_hooks();
    }

    private static function static_hooks() {
        AITMT_System_Labels::attach_scripts();
        foreach (AITMT_System_Labels::php_domains() as $domain) {
            if ($domain !== 'woocommerce') { add_filter('gettext_' . $domain, array(__CLASS__, 'core_literal'), 20, 3); }
            add_filter('gettext_with_context_' . $domain, array(__CLASS__, 'context_literal'), 20, 4);
        }
        add_filter('gettext_woocommerce', array(__CLASS__, 'literal'), 20, 2);
        add_filter('nav_menu_item_title', array(__CLASS__, 'menu'), 9, 2);
        add_filter('elementor/frontend/the_content', array(__CLASS__, 'layout'), 9);
        add_filter('woocommerce_account_menu_items', array(__CLASS__, 'labels'));
        add_filter('woocommerce_product_tabs', array(__CLASS__, 'tabs'));
        add_filter('woocommerce_checkout_fields', array(__CLASS__, 'checkout_fields'));
        add_filter('woocommerce_breadcrumb_defaults', array(__CLASS__, 'breadcrumb'));
        add_filter('woocommerce_product_get_name', array(__CLASS__, 'product_name'), 9, 2);
        add_filter('render_block_core/heading', array(__CLASS__, 'block'), 9, 2);
        add_filter('render_block_core/paragraph', array(__CLASS__, 'block'), 9, 2);
        add_action('wp_footer', array(__CLASS__, 'editor_sources'), 95);
    }

    public static function literal($translation, $original) {
        // Native catalogs own plural/context, formats and interpolation. Never inspect caller arguments.
        if (!is_string($original) || $original === '' || strlen($original)>512 || strpbrk($original,'%<>[]{}')!==false || !AITMT_Woo_Literals::verified($original)) { return $translation; }
        $record = self::memory_entry($original, aitmt_fallback_source_language(), self::$language);
        $legacy = $record && ($translation === $original || $record['status'] === 'manual') ? $record['translated_text'] : $translation;
        $output = AITMT_System_Labels::php_label('woocommerce', '', $original, $legacy, self::$language);
        if ($output !== $original) { self::$displayed[$output]=true; }
        return $output;
    }

    public static function core_literal($translated, $source, $domain) {
        if (!AITMT_Woo_Literals::verified($source, $domain)) { return $translated; }
        if ($translated === $source && in_array($domain,AITMT_System_Labels::theme_domains(),true)) {
            $translated = self::saved($source);
        }
        return AITMT_System_Labels::php_label($domain, '', $source, $translated, self::$language);
    }

    public static function context_literal($translated, $source, $context, $domain) {
        return AITMT_Woo_Literals::verified($source, $domain, $context)
            ? AITMT_System_Labels::php_label($domain, $context, $source, $translated, self::$language) : $translated;
    }

    public static function already_rendered($text) {
        return isset(self::$displayed[$text]);
    }

    /** Accept configuration labels only, never a rendered HTML fragment or a customer field value. */
    private static function saved($label) {
        $entry = self::memory_entry($label, aitmt_fallback_source_language(), self::$language);
        return $entry['translated_text'] ?? $label;
    }

    /** Presentation lookup: no inserts, counters, cache warming jobs or provider calls. */
    public static function memory_entry($label, $source, $target) {
        if (!is_string($label) || $label === '' || strlen($label) > 2048 || strpbrk($label, '<>[]{}%') !== false || $target === $source) { return null; }
        $key = $source . '|' . $target . '|' . $label;
        if (!array_key_exists($key, self::$memory)) {
            global $wpdb;
            if (!aitmt_fallback_translation_table_sql()) { return null; }
            $match = $wpdb->get_row($wpdb->prepare(
                "SELECT translated_text,status,source_text FROM {$wpdb->prefix}aitmt_translations WHERE source_hash IN (%s,%s) AND source_text = %s AND source_language = %s AND target_language = %s AND context = 'html' AND status IN ('published','manual','import') AND translated_text <> '' ORDER BY id DESC LIMIT 1",
                aitmt_fallback_translation_hash($label), aitmt_fallback_legacy_translation_hash($label), $label, $source, $target
            ), ARRAY_A);
            if ($match && ($match['source_text'] !== $label || AITMT_Quality::reason($match + array('target_language'=>$target)))) {
                $match = null;
            }
            if ($match) { unset($match['source_text']); }
            self::$memory[$key] = $match && strpbrk($match['translated_text'], '<>[]{}%') === false ? array_merge($match,array('source'=>$label)) : null;
        }
        return self::$memory[$key];
    }

    public static function menu($title, $item) {
        if (!($item instanceof WP_Post) || $item->post_type !== 'nav_menu_item') { return $title; }
        $raw = get_post_field('post_title', $item->ID, 'raw');
        if ($raw === '' && $item->type === 'post_type') {
            $post = get_post($item->object_id);
            if (!$post || $post->post_password !== '' || $post->post_status !== 'publish') { return $title; }
            $raw = $post->post_title;
        }
        return is_string($raw) && $raw === $title ? esc_html(self::saved($raw)) : $title;
    }

    private static function layout_fields($elements, &$fields) {
        $schema = array('heading'=>'title','button'=>'text','text-editor'=>'editor','header-call'=>'heading');
        foreach ($elements as $el) {
            $type = $el['widgetType'] ?? '';
            $id = $el['id'] ?? '';
            $key = $schema[$type] ?? '';
            $settings = $el['settings'] ?? array();
            $raw = $settings[$key] ?? null;
            if ($key && is_string($id) && preg_match('/^[a-z0-9_-]{1,64}$/iD',$id) && empty($settings['__dynamic__'][$key]) && is_string($raw)
                && strlen($raw) <= 8192 && strpbrk($raw,'[]{}') === false) {
                $texts = array();
                if (strpos($raw,'<') === false) { $texts[] = $raw; }
                elseif ($type === 'text-editor' && preg_match('~^(?:\s*<p>[^<>]*</p>\s*)+$~iD',$raw)) {
                    preg_match_all('~<p>([^<>]*)</p>~i',$raw,$m); $texts=$m[1];
                }
                foreach ($texts as $text) {
                    $text=trim(html_entity_decode($text, ENT_QUOTES, 'UTF-8'));
                    if ($text !== '') { $fields[$id][$type][$text] = true; }
                }
            }
            if (!empty($el['elements']) && is_array($el['elements'])) { self::layout_fields($el['elements'],$fields); }
        }
    }

    /** After Elementor's element cache. Only change text in the known slot of its saved widget. */
    public static function layout($html) {
        if (!class_exists('Elementor\Plugin') || !class_exists('WP_HTML_Processor') || !method_exists('WP_HTML_Processor','set_modifiable_text')) { return $html; }
        $doc = \Elementor\Plugin::$instance->documents->get_current();
        $post = $doc ? $doc->get_post() : null;
        if (!$post || $post->post_status !== 'publish' || $post->post_password !== '' || AITMT_Public_Coverage::private_post($post)) { return $html; }
        $data = json_decode((string)get_post_meta($post->ID,'_elementor_data',true),true);
        if (!is_array($data)) { return $html; }
        $fields=array(); self::layout_fields($data,$fields);
        if (!$fields) { return $html; }
        $p = WP_HTML_Processor::create_fragment($html);
        if (!$p) { return $html; }
        $owner = null;
        while ($p->next_token()) {
            $depth = $p->get_current_depth();
            if ($owner && $depth <= $owner[0]) { $owner=null; }
            if ($p->get_token_type()==='#tag' && !$p->is_tag_closer() && $p->get_attribute('data-widget_type')) {
                $id = $p->get_attribute('data-id');
                $type = explode('.',(string)$p->get_attribute('data-widget_type'))[0];
                $owner = isset($fields[$id][$type]) ? array($depth,$id,$type) : null;
            }
            if (!$owner || $p->get_token_type() !== '#text') { continue; }
            $tags = implode('/',array_slice($p->get_breadcrumbs(),$owner[0]));
            $paths = array('header-call'=>'~^(?:DIV/)?DIV/DIV/SPAN/#text$~','text-editor'=>'~^(?:DIV/)?(?:P/)?#text$~','heading'=>'~^(?:DIV/)?H[1-6]/(?:A/)?#text$~','button'=>'~^(?:DIV/){0,2}A/SPAN/SPAN/#text$~');
            if (!preg_match($paths[$owner[2]],$tags)) { continue; }
            $raw=$p->get_modifiable_text(); $source=trim($raw);
            if (!isset($fields[$owner[1]][$owner[2]][$source])) { continue; }
            $tr=self::saved($source);
            if ($tr!==$source) { $p->set_modifiable_text(str_replace($source,$tr,$raw)); }
        }
        return $p->get_updated_html();
    }

    public static function labels($labels) {
        foreach ($labels as $key => $label) { $labels[$key] = self::saved($label); }
        return $labels;
    }
    public static function product_name($name, $product) {
        $post = get_post($product->get_id());
        if (!$post || $post->post_type !== 'product' || $post->post_status !== 'publish' || $post->post_password !== '' || $post->post_title !== $name) { return $name; }
        return self::saved($post->post_title);
    }
    public static function block($html, $block) {
        if (!empty($block['attrs']['metadata']['bindings']) || !empty($block['innerBlocks']) || $html !== ($block['innerHTML'] ?? null)) { return $html; }
        if (!preg_match('~^(\s*<(p|h[1-6])\b[^>]*>)([^<>]+)(</\2>\s*)$~isD', $html, $m)) { return $html; }
        $raw = html_entity_decode($m[3], ENT_QUOTES, 'UTF-8');
        $tr = self::saved($raw);
        return $tr !== $raw ? $m[1] . esc_html($tr) . $m[4] : $html;
    }
    public static function tabs($tabs) {
        foreach ($tabs as &$tab) { if (isset($tab['title'])) { $tab['title'] = self::saved($tab['title']); } }
        return $tabs;
    }
    public static function checkout_fields($groups) {
        foreach ($groups as &$group) {
            foreach ($group as &$field) { if (isset($field['label'])) { $field['label'] = self::saved($field['label']); } }
        }
        return $groups;
    }
    public static function breadcrumb($defaults) {
        if (isset($defaults['home'])) { $defaults['home'] = self::saved($defaults['home']); }
        return $defaults;
    }

    public static function editor_sources() {
        if (!aitmt_fallback_is_woocommerce_private_request() || !aitmt_fallback_frontend_editor_enabled()) { return; }
        $links = array();
        foreach (self::$memory as $entry) {
            if ($entry === null) { continue; }
            $source = $entry['source'];
            $url = add_query_arg(array('page'=>'ait-multilingual-translate-translations', 'matrix_search'=>aitmt_fallback_translation_hash($source)), admin_url('admin.php'));
            $links[] = '<li><a href="' . esc_url($url) . '">' . esc_html($source) . '</a></li>';
            if (count($links) >= 20) { break; }
        }
        if ($links) {
            echo '<details><summary>' . esc_html__('Edit saved storefront labels', 'ait-multilingual-translate') . '</summary><ul>' . wp_kses(implode('', $links), array('li'=>array(), 'a'=>array('href'=>true))) . '</ul></details>';
        }
    }

    public static function packs_notice() {
        $screen = get_current_screen();
        if (!$screen || strpos($screen->id, 'ait-multilingual-translate') === false || !function_exists('WC') || !current_user_can('update_plugins')) { return; }
        $missing = array();
        foreach (aitmt_fallback_enabled_languages() as $lang) {
            $l = self::$locales[$lang] ?? '';
            if ($l && $l !== 'en_US' && (!in_array($l, get_available_languages(), true) || (!file_exists(WP_LANG_DIR . '/plugins/woocommerce-' . $l . '.mo') && !file_exists(WP_LANG_DIR . '/plugins/woocommerce-' . $l . '.l10n.php')))) { $missing[] = $l; }
        }
        if ($missing) {
            echo '<div class="notice notice-info"><p>' . esc_html__('Missing WordPress or WooCommerce storefront translations:', 'ait-multilingual-translate') . ' ' . esc_html(implode(', ', $missing)) . '. <a href="' . esc_url(admin_url('update-core.php')) . '">' . esc_html__('Check translation updates', 'ait-multilingual-translate') . '</a></p></div>';
            echo '<details><summary>' . esc_html__('Install missing language packs with WP-CLI', 'ait-multilingual-translate') . '</summary><p>' . esc_html__('Run these commands on your staging site. They install official translations without changing Site Language.', 'ait-multilingual-translate') . '</p>';
            foreach ($missing as $locale) {
                echo '<p><code>wp language core install ' . esc_html($locale) . '</code><br><code>wp language plugin install woocommerce ' . esc_html($locale) . '</code></p>';
            }
            echo '</details>';
        }
    }
}
