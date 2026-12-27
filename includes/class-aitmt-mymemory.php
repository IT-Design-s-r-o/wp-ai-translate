<?php
/** MyMemory public lookup. Never contribute translations to the public archive. */
defined('ABSPATH') || exit;

final class AITMT_MyMemory {
    const URL = 'https://api.mymemory.translated.net/get';

    public static function accepts($text) {
        return is_string($text) && trim($text) !== '' && strlen($text) <= 500
            && !preg_match('/[\r\n\x{2028}\x{2029}]/u', $text) && wp_check_invalid_utf8($text) === $text
            && wp_strip_all_tags($text) === $text;
    }

    public static function limit_message() {
        return __('MyMemory accepts one line of plain text up to 500 UTF-8 bytes. Deselect longer strings or translate them manually.', 'ait-multilingual-translate');
    }

    public static function guide() {
        ?>
        <?php $settings = aitmt_fallback_options(); ?>
        <div class="ac-guide">
            <details>
                <summary><?php echo esc_html(__('Free test without an API key or payment card', 'ait-multilingual-translate')); ?></summary>
                <p><?php echo esc_html(__('Your site connects directly. Each administrator can enter their own contact email. MyMemory does not guarantee a separate quota per domain.', 'ait-multilingual-translate')); ?></p>
                <p><?php echo esc_html(self::limit_message()); ?></p>
                <p><?php echo esc_html(__('MyMemory combines translation memory and machine translation. Review each draft before publishing.', 'ait-multilingual-translate')); ?></p>
            </details>
            <div class="ac-links">
                <a href="https://mymemory.translated.net/doc/usagelimits.php" target="_blank" rel="noopener noreferrer"><?php echo esc_html(__('Usage limits', 'ait-multilingual-translate')); ?> →</a>
                <a href="https://mymemory.translated.net/doc/spec.php" target="_blank" rel="noopener noreferrer"><?php echo esc_html(__('Official instructions', 'ait-multilingual-translate')); ?> →</a>
            </div>
        </div>
        <p><?php echo esc_html(__('Leave email blank for 5,000 characters per day. A valid contact email raises the provider limit to 50,000. AIT limits still apply.', 'ait-multilingual-translate')); ?></p>
        <p class="description"><strong><?php echo esc_html(__('Saved AIT limits', 'ait-multilingual-translate')); ?></strong>
        <?php foreach (array('quota_daily_chars'=>__('Daily character limit', 'ait-multilingual-translate'), 'quota_monthly_chars'=>__('Monthly character limit', 'ait-multilingual-translate'), 'quota_requests_per_day'=>__('Requests per day', 'ait-multilingual-translate')) as $name=>$label) : ?>
            · <?php echo esc_html($label.' '.(!empty($settings[$name]) ? number_format_i18n(absint($settings[$name])) : '∞')); ?>
        <?php endforeach; ?></p>
        <p><?php echo esc_html(__('MyMemory receives the text, language pair and any email you enter in the request URL. Use public text only.', 'ait-multilingual-translate')); ?>
        <a href="https://mymemory.translated.net/terms-and-conditions" target="_blank" rel="noopener noreferrer"><?php echo esc_html(__('Terms and privacy', 'ait-multilingual-translate')); ?> →</a></p>
        <?php
    }

    public static function translate($segments, $source, $target) {
        if (count($segments) !== 1 || !self::accepts(reset($segments))) {
            return new WP_Error('aitmt_mm_size', self::limit_message());
        }
        $from = AITMT_Locales::base($source);
        $to = AITMT_Locales::base($target);
        $pair_error = new WP_Error('aitmt_mm_pair', __('MyMemory could not translate this language pair. Try another target language.', 'ait-multilingual-translate'));
        if (!$from || !$to || $from === $to) { return $pair_error; }
        $text = reset($segments);
        $query = array('q'=>$text, 'langpair'=>$from.'|'.$to, 'mt'=>1);
        $email = trim((string) (aitmt_fallback_options()['mymemory_email'] ?? ''));
        if ('' !== $email) {
            if (!is_email($email)) {
                return new WP_Error('aitmt_mm_email', __('Enter a valid contact email or leave the field blank.', 'ait-multilingual-translate'));
            }
            $query['de'] = $email;
        }
        $reply = wp_remote_get(self::URL . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986), array(
            'timeout'=>15, 'redirection'=>0, 'limit_response_size'=>262144,
            'headers'=>array('Accept'=>'application/json'), 'user-agent'=>'AIT Multilingual Translate/'.AITMT_VERSION,
        ));
        // Never put request URLs, provider payloads or contact details in errors.
        if (is_wp_error($reply)) {
            return new WP_Error('aitmt_mm_transport', __('Could not connect to MyMemory. Check outbound HTTPS from the WordPress server.', 'ait-multilingual-translate'));
        }
        $http = (int) wp_remote_retrieve_response_code($reply);
        $retry = wp_remote_retrieve_header($reply,'retry-after');
        $retrySeconds = 0;
        if (is_string($retry) || is_numeric($retry)) {
            $retrySeconds = is_numeric($retry) ? absint($retry) : max(0,(int)strtotime($retry)-time());
        }
        $stored = get_option('aitmt_options',array());
        $sameContact = trim((string)($stored['mymemory_email'] ?? '')) === $email;
        $body = json_decode(wp_remote_retrieve_body($reply), true);
        $status = $body['responseStatus'] ?? null;
        $raw = $body['responseData']['translatedText'] ?? '';
        $translation = is_string($raw) ? trim(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
        $details = $body['responseDetails'] ?? '';
        $warning = $translation . ' ' . (is_string($details) ? $details : '');
        // The /get endpoint can put a quota warning directly into translatedText.
        if ($http === 429 || in_array($status, array(429,'429'), true) || !empty($body['quotaFinished'])
            || preg_match('/MYMEMORY WARNING|USED ALL AVAILABLE FREE TRANSLATIONS|QUOTA EXCEEDED/i', $warning)) {
            // Respect provider backoff. Do not impose a test's pause on a different saved contact.
            if ($sameContact) {
                $delay = $retrySeconds ?: 300;
                if (preg_match('/NEXT AVAILABLE IN\s+(\d{1,2}) HOURS?\s+(\d{1,2}) MINUTES?\s+(\d{1,2}) SECONDS?/i',$warning,$parts)) {
                    $delay = max($parts[1]*3600+$parts[2]*60+$parts[3]+1,$retrySeconds);
                }
                aitmt_fallback_set_provider_cooldown('mymemory',$delay);
            }
            return new WP_Error('aitmt_mm_limit', __('MyMemory reports an exhausted quota. Try later or enter a valid contact email if the field is empty.', 'ait-multilingual-translate'), array('status'=>429));
        }
        // Only use bounded numeric codes in messages. Never expose the response or the request URL.
        $code = $http === 200 && is_numeric($status) && $status >= 100 && $status < 600 ? (int)$status : $http;
        if ($code === 408 || $code >= 500 || $code === 0) {
            if ($sameContact && $retrySeconds) {
                aitmt_fallback_set_provider_cooldown('mymemory',$retrySeconds);
            }
            /* translators: %d: numeric service status. */
            return new WP_Error('aitmt_mm_service', sprintf(__('MyMemory is temporarily unavailable (status %d).', 'ait-multilingual-translate'), $code), array('status'=>$code));
        }
        if ($code === 400 || preg_match('/^(INVALID LANGUAGE|PLEASE SELECT|LANGUAGE PAIR)/i', $translation)) { return $pair_error; }
        if (($code >= 400 && $code < 500) || preg_match('/^(PLEASE PROVIDE|INVALID EMAIL)/i',$translation)) {
            /* translators: %d: numeric service status. */
            return new WP_Error('aitmt_mm_config',sprintf(__('MyMemory rejected the request (status %d). Check contact email, languages and provider access.', 'ait-multilingual-translate'),$code),array('status'=>$code));
        }
        if ($http !== 200 || !in_array($status, array(200,'200'), true) || '' === $translation
            || preg_match('/^(MYMEMORY (?:ERROR|NOTICE)|QUERY LENGTH LIMIT|NO TRANSLATION)/i', $translation)) {
            return new WP_Error('aitmt_mm_response', __('MyMemory returned an empty or unreadable response. No translation was saved for this request.', 'ait-multilingual-translate'));
        }
        if (wp_strip_all_tags($translation) !== $translation) {
            return new WP_Error('aitmt_mm_markup',__('MyMemory returned markup. Review this string manually.', 'ait-multilingual-translate'));
        }
        if ($translation === trim($text)) {
            return new WP_Error('aitmt_mm_unchanged', __('MyMemory returned the original text. Check this string manually.', 'ait-multilingual-translate'));
        }
        return array(key($segments) => $translation);
    }
}
