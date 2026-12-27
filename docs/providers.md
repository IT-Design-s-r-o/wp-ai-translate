# Provider setup and spending limits

Select a service in **Settings → Translation Provider**. Confirm that the content is appropriate for that provider. Check its current terms and processing locations. See [External services](../readme.txt) for data flows and provider links.

- MyMemory can be tested without a key. The optional address and the source text can be included in a request URL. Send public text only.
- For Google Translate, use credentials for the correct Cloud project. Check billing and usage in the provider console before dispatch. AIT cannot see shared credits.
- For a model-based provider, review the model and editable rates. Token counts and prices are estimates.

A local request limit and a local character limit can each stop a run. A per-minute ceiling controls speed. A one-run allowance can differ from saved settings. An estimate is not a provider invoice. Retries can use the approved ceiling. Review remaining work before approving another run. Leave automatic processing off until you have verified the first batch.

## Available providers

AIT Multilingual Translate supports:

- OpenAI
- MyMemory
- Gemini
- Grok / xAI
- Google Translate
- DeepL
- Claude / Anthropic
- Yandex Translate
- YandexGPT
- Mistral AI
- DeepSeek
- Qwen / Alibaba Cloud Model Studio
- Baidu Qianfan

API keys can be stored in the WordPress installation or supplied through the documented `AITMT_*_API_KEY` constants. They are masked in diagnostics and should never be shared publicly.

Use the provider card's **Test connection** action to test unsaved credentials. The test uses WordPress AJAX, does not expose the key to the frontend, and does not save the entered value.

Connection tests can send a real request. Provider availability, supported models, regions, credits and account limits vary; the list above is not a live certification of each provider. See the [external services disclosure](../readme.txt) before sending site text.

## Google Cloud Translation Basic v2

1. Select a Google Cloud project controlled by the site owner. Follow Google's [setup instructions](https://docs.cloud.google.com/translate/docs/setup) to enable billing and the Cloud Translation API. A billing account is not a promise that your usage will be free.
2. Create a credential for that project. Restrict it to the Cloud Translation API. If restricting callers by IP, use the server's actual outbound IP; browser-referrer restrictions are unsuitable for this server-side call.
3. Open [Cloud Translation quotas](https://docs.cloud.google.com/translate/quotas). Review the project's applicable character and rate quotas, including usage by other applications. Set conservative limits before the first request. Configure [billing alerts](https://docs.cloud.google.com/billing/docs/how-to/budgets): a budget alert is not a hard spending cap.
4. In **Settings > Translation Provider**, choose Google Translate and enter the key. In **Budget & Automation**, set daily and monthly character limits and small batches. Leave background and page-load translation off while testing. Basic v2 translates characters, not model tokens.
5. Test one language and a short phrase. Read Usage before authorizing more. For 403 errors check credentials, API enablement, restrictions and quotas; for 429 wait for the indicated retry window. Do not repeatedly test a rejected key.

Local limits cover this plugin, not other sites or applications using the same project. Reservations can include failed attempts; handoff counters include requests passed to the HTTP client, not confirmed charges. The scanner's gross estimate does not deduct account credits. Use the provider console for actual charges and remaining account allowances.
