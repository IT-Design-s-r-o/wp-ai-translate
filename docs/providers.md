# Providers

AIT Multilingual Translate supports:

- OpenAI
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
