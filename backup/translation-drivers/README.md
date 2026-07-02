# Backup — legacy assessment translation drivers

These are the original bespoke HTTP translation drivers, replaced by the unified
`Modules\Assessment\Services\Translation\AiTranslator`, which now runs everything
through the first-party **Laravel AI SDK** (`laravel/ai`).

They were **moved here (not deleted)** on 2026-07-02 as a backup. This folder is
outside every Composer autoload path, so the classes are dormant.

Files:
- `AbstractLlmTranslator.php` — shared base (JSON prompt + parse) for the LLM drivers below
- `AnthropicTranslator.php` — Anthropic (Claude) Messages API
- `GeminiTranslator.php` — Google Gemini `generateContent`
- `GoogleTranslator.php` — Google Cloud Translation v2 (per-string; **no SDK equivalent**)
- `OllamaTranslator.php` — local Ollama `/api/chat`
- `OpenRouterTranslator.php` — OpenRouter `/chat/completions`
- `LaravelAiTranslator.php` — interim SDK driver, folded into `AiTranslator`

## To restore one
1. Move the file back to `Modules/Assessment/Services/Translation/`.
2. Re-add its case to `TranslatorFactory::make()` (and its per-provider config
   block in `Modules/Assessment/Config/config.php`).
3. `composer dump-autoload`.
