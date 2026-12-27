<?php
/** Contextual help for provider setup and failed requests. No network activity. */
defined('ABSPATH') || exit;
final class AITMT_Connect {
    public static function guide($provider) {
        if ('mymemory' === $provider) { AITMT_MyMemory::guide(); return; }
        $guides = array(
            'google_translate'=>array('https://docs.cloud.google.com/translate/docs/setup','https://console.cloud.google.com/apis/credentials',array(
                __('Choose a Google Cloud project with billing enabled. Enable Cloud Translation API.', 'ait-multilingual-translate'),
                __('Create an API key under Credentials and restrict it to Cloud Translation API. AIT uses Basic v2 from your server.', 'ait-multilingual-translate'),
                __('Use the server outbound IP if it is fixed. Browser referrer restrictions are unsuitable here.', 'ait-multilingual-translate'),
            )),
            'yandex_translate'=>array('https://yandex.cloud/ru/docs/translate/operations/translate','https://console.yandex.cloud/',array(
                __('Choose the Yandex Cloud folder with billing set up. Create a service account and grant it ai.translate.user on that folder.', 'ait-multilingual-translate'),
                __('Open the service account, choose Create new key → Create API key and set the scope to yc.ai.translate.execute.', 'ait-multilingual-translate'),
                __('Paste the secret without the Api-Key prefix. To send a Folder ID, copy the folder identifier, not the cloud or account ID. Leave it empty to omit folderId.', 'ait-multilingual-translate'),
            )),
            'yandexgpt'=>array('https://yandex.cloud/ru/docs/ai-studio/operations/get-api-key','https://console.yandex.cloud/',array(
                __('Grant ai.languageModels.user to a service account in your Yandex Cloud folder.', 'ait-multilingual-translate'),
                __('Create an API key with yc.ai.languageModels.execute. Enter its secret and the required Folder ID, then select a model.', 'ait-multilingual-translate'),
            )),
            'openai'=>array('https://developers.openai.com/api/docs/quickstart','https://platform.openai.com/api-keys',array(
                __('Select an OpenAI API project with billing and create a secret key for this site.', 'ait-multilingual-translate'),
                __('Allow the Responses API and choose a model available in your project. ChatGPT subscriptions do not include API usage.', 'ait-multilingual-translate'),
            )),
            'gemini'=>array('https://ai.google.dev/gemini-api/docs/api-key','https://aistudio.google.com/apikey',array(
                __('Open Google AI Studio, choose a project and create a Gemini API key.', 'ait-multilingual-translate'),
                __('Choose a Gemini model with available quota. Cloud Translation uses a separate API.', 'ait-multilingual-translate'),
            )),
            'grok'=>array('https://docs.x.ai/developers/quickstart','https://console.x.ai/',array(
                __('Select your team in the xAI console and create a key under API Keys.', 'ait-multilingual-translate'),
                __('Check spending limits and select a Grok model with Chat Completions access.', 'ait-multilingual-translate'),
            )),
            'deepl'=>array('https://developers.deepl.com/docs/getting-started/quickstart','https://www.deepl.com/your-account/keys',array(
                __('Open your DeepL API account and create an authentication key under API Keys.', 'ait-multilingual-translate'),
                __('Match the Free or Pro API plan to your account. AIT selects the endpoint from this setting.', 'ait-multilingual-translate'),
            )),
            'claude'=>array('https://platform.claude.com/docs/en/get-started','https://platform.claude.com/settings/keys',array(
                __('Select your workspace in the Claude Console and create an API key.', 'ait-multilingual-translate'),
                __('Check API billing and choose a Claude model available to that workspace.', 'ait-multilingual-translate'),
            )),
            'mistral'=>array('https://docs.mistral.ai/admin/identity-access/api-keys','https://console.mistral.ai/',array(
                __('Open the Mistral workspace, go to API Keys and create a key for this site.', 'ait-multilingual-translate'),
                __('Choose a chat model available under your API plan and check its limits.', 'ait-multilingual-translate'),
            )),
            'deepseek'=>array('https://api-docs.deepseek.com/','https://platform.deepseek.com/api_keys',array(
                __('Open the DeepSeek Platform and create a key under API Keys.', 'ait-multilingual-translate'),
                __('Check your API balance and select a supported DeepSeek model.', 'ait-multilingual-translate'),
            )),
            'qwen'=>array('https://www.alibabacloud.com/help/en/model-studio/get-api-key','https://modelstudio.console.alibabacloud.com/',array(
                __('In Alibaba Cloud Model Studio, choose the region and workspace, then create a DashScope API key.', 'ait-multilingual-translate'),
                __('Use the same API region in AIT. Choose a Qwen model deployed in that region.', 'ait-multilingual-translate'),
            )),
            'baidu'=>array('https://intl.cloud.baidu.com/en/doc/qianfan/s/qm8qxemze-intl-en','https://intl.cloud.baidu.com/',array(
                __('Enable Qianfan model access and create an API key in the Baidu AI Cloud console.', 'ait-multilingual-translate'),
                __('Check that your account supports api.baiduqianfan.ai and the chosen ERNIE model.', 'ait-multilingual-translate'),
            )),
        );
        if (!isset($guides[$provider])) { return; }
        list($docs,$console,$steps) = $guides[$provider];
        $external = 'plugin settings' !== aitmt_fallback_provider_key_source($provider);
        ?>
        <div class="ac-guide">
            <details>
                <summary><?php echo esc_html(__('How to get an API key', 'ait-multilingual-translate').' · '.aitmt_fallback_provider_label($provider)); ?></summary>
                <ol>
                    <?php foreach ($steps as $step) : ?><li><?php echo esc_html($step); ?></li><?php endforeach; ?>
                    <li><?php echo esc_html(__('Choose a test language, run Test connection, then save the settings separately.', 'ait-multilingual-translate')); ?></li>
                </ol>
                <?php if ('yandex_translate' === $provider || 'yandexgpt' === $provider) : ?>
                    <a href="https://yandex.cloud/ru/docs/resource-manager/operations/folder/get-id" target="_blank" rel="noopener noreferrer"><?php echo esc_html(__('Find Folder ID', 'ait-multilingual-translate')); ?> →</a>
                    <a href="https://yandex.cloud/ru/docs/iam/operations/authentication/manage-api-keys" target="_blank" rel="noopener noreferrer"><?php echo esc_html(__('Create an API key', 'ait-multilingual-translate')); ?> →</a>
                <?php endif; ?>
            </details>
            <div class="ac-links">
                <a href="<?php echo esc_url($console); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(__('Provider console', 'ait-multilingual-translate')); ?> →</a>
                <a href="<?php echo esc_url($docs); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(__('Official instructions', 'ait-multilingual-translate')); ?> →</a>
            </div>
        </div>
        <?php if ($external) : ?><p class="ac-external"><?php echo esc_html(__('The server key takes priority over a key entered here.', 'ait-multilingual-translate')); ?></p><?php endif; ?>
        <?php
    }

    public static function hint($error,$status,$provider) {
        $code = $error->get_error_code();
        if (0 === strpos($code, 'aitmt_mm_')) { return $error->get_error_message(); }
        if ('gemini' === $provider && false !== stripos($error->get_error_message(), 'user location is not supported')) {
            return __('Gemini does not serve this server location. Select MyMemory to try a translation without a key.', 'ait-multilingual-translate');
        }
        $limits = array(
            'aitmt_requests_per_minute'=>__('Requests per minute', 'ait-multilingual-translate'),
            'aitmt_tokens_per_minute'=>__('Tokens per minute', 'ait-multilingual-translate'),
            'aitmt_requests_per_day'=>__('Requests per day', 'ait-multilingual-translate'),
            'aitmt_daily_quota'=>__('Daily character limit', 'ait-multilingual-translate'),
            'aitmt_monthly_quota'=>__('Monthly character limit', 'ait-multilingual-translate'),
            'aitmt_request_char_limit'=>__('Characters per request', 'ait-multilingual-translate'),
            'aitmt_estimated_cost_limit'=>__('Estimated cost limit', 'ait-multilingual-translate'),
        );
        if (isset($limits[$code])) {
            return __('Local AIT limit reached. Check Budget & Automation.', 'ait-multilingual-translate').' · '.$limits[$code];
        }
        if ('aitmt_provider_cooldown' === $code) {
            return self::pause($provider);
        }
        if (false !== strpos($code,'missing')) {
            return __('Check the API key and required fields in the provider settings.', 'ait-multilingual-translate');
        }
        if (401 === (int)$status || 403 === (int)$status) {
            return __('Access denied. Check the key, permissions, billing and API restrictions.', 'ait-multilingual-translate').' (HTTP '.(int)$status.')';
        }
        if (429 === (int)$status || 'aitmt_remote_limit' === $code) {
            $message = __('The provider reported a limit. Check its quota and billing before retrying.', 'ait-multilingual-translate');
            return $message . (aitmt_fallback_provider_cooldown_remaining($provider) ? ' '.self::pause($provider) : '');
        }
        return '';
    }

    public static function pause($provider) {
        $seconds = aitmt_fallback_provider_cooldown_remaining($provider);
        return aitmt_fallback_provider_label($provider).' · '.__('Requests paused until', 'ait-multilingual-translate').' '.
            gmdate('Y-m-d H:i:s',time()+$seconds).' UTC';
    }

    public static function history($last) {
        $provider = aitmt_fallback_active_provider();
        if (aitmt_fallback_provider_cooldown_remaining($provider)) {
            echo '<div class="notice notice-warning inline"><p>'.esc_html(self::pause($provider)).' <a href="'.esc_url(AITMT_Workspace::url('usage')).'">'.esc_html(__('Usage & costs', 'ait-multilingual-translate')).'</a></p></div>';
        }
        if (is_string($last) && $last) {
            $date='';
            if (preg_match('/^([0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}) - (.*)$/sD',$last,$m)) {
                $date=$m[1].' · ';
                $last=$m[2];
            }
            if ('Run limit reached. Review remaining work.'===$last) {
                $last=AITMT_Start::t('A previous run reached its confirmed character limit.','Предыдущий запуск исчерпал подтверждённый объём символов.','წინა გაშვების სიმბოლოების ლიმიტი ამოიწურა.');
            }
            echo '<details class="au-diagnostic ac-history"><summary>'.esc_html(__('Last logged error · history', 'ait-multilingual-translate')).'</summary><p>'.
                esc_html($date.aitmt_fallback_redact_sensitive_text($last)).' <a href="'.esc_url(AITMT_Workspace::url('debugger')).'">'.esc_html(__('Debugger', 'ait-multilingual-translate')).'</a></p></details>';
        }
    }

    public static function status($code) {
        $labels = array('success'=>__('Successful', 'ait-multilingual-translate'),'partial'=>__('Partial response', 'ait-multilingual-translate'),'blocked'=>__('Blocked', 'ait-multilingual-translate'),'error'=>__('Error', 'ait-multilingual-translate'));
        return $labels[$code] ?? $code;
    }

    public static function toolbar() {
        ?>
        <div class="ac-logbar" hidden>
            <label><?php echo esc_html(__('Search requests', 'ait-multilingual-translate')); ?><input type="search" autocomplete="off" data-ac-search></label>
            <label><input type="checkbox" data-ac-issues> <?php echo esc_html(__('Only errors and blocked or partial requests', 'ait-multilingual-translate')); ?></label>
            <span data-ac-count role="status"></span>
            <button class="button" type="button" data-ac-prev><?php echo esc_html(__('Previous', 'ait-multilingual-translate')); ?></button>
            <button class="button" type="button" data-ac-next><?php echo esc_html(__('Next', 'ait-multilingual-translate')); ?></button>
        </div>
        <?php
    }
}
