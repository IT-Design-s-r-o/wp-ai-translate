<?php
/** Local, dismissible invitation. Only a manual link opens WordPress.org. */
defined('ABSPATH') || exit;
final class AITMT_Rating {
    const URL = 'https://wordpress.org/support/plugin/ait-multilingual-translate/reviews/#new-post';
    const META = 'aitmt_review_hidden';

    public static function hide() {
        if (!current_user_can('manage_options')) { wp_die('', '', array('response'=>403)); }
        check_admin_referer('aitmt_hide_review','_aitmt_hide_review_nonce');
        update_user_meta(get_current_user_id(),self::META,'1');
        wp_safe_redirect(AITMT_Workspace::url());
        exit;
    }
    public static function card() {
        if (get_user_meta(get_current_user_id(),self::META,true)) { return; }
        ?>
        <aside class="ap-rating">
            <div><strong><span aria-hidden="true">☆</span> <?php esc_html_e('How is AIT working for you?', 'ait-multilingual-translate'); ?></strong>
            <p><?php esc_html_e('Share what worked and what we can improve. Your review helps other WordPress users choose a translation plugin.', 'ait-multilingual-translate'); ?></p></div>
            <a class="button" href="<?php echo esc_url(self::URL); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Rate AIT on WordPress.org', 'ait-multilingual-translate'); ?> →</a>
            <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                <input type="hidden" name="action" value="aitmt_hide_review">
                <?php wp_nonce_field('aitmt_hide_review','_aitmt_hide_review_nonce',false); ?>
                <button type="submit" class="button-link"><?php esc_html_e('Hide for me', 'ait-multilingual-translate'); ?></button>
            </form>
        </aside>
        <?php
    }
}
