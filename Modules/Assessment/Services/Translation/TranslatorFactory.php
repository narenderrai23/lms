<?php

namespace Modules\Assessment\Services\Translation;

/**
 * Resolves the configured {@see Translator}. Translation now runs entirely on
 * the Laravel AI SDK (laravel/ai): `driver` is a SDK provider name (gemini,
 * openai, anthropic, ollama, openrouter, groq, …) — or "null" to disable.
 * Provider API keys/URLs live in the SDK's config/ai.php.
 */
class TranslatorFactory
{
    public static function make(): Translator
    {
        // `.env` DRIVER=null is parsed by DotEnv into a real PHP null, so an
        // unset/blank driver must fall back to the no-op translator.
        $driver = (string) config('assessment.translation.driver') ?: 'null';

        if ($driver === 'null') {
            return new NullTranslator;
        }

        return new AiTranslator(
            $driver, // Laravel AI SDK provider name
            (string) config('assessment.translation.model') ?: null,
        );
    }
}
