<?php

namespace Modules\Assessment\Services\Translation;

use Closure;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Resolves the configured {@see Translator} driver. Keeps driver selection in
 * one place so the job/observer depend only on the interface.
 */
class TranslatorFactory
{
    public static function make(): Translator
    {
        // Coalesce empty to the no-op driver: `.env` DRIVER=null is parsed by
        // DotEnv into a real PHP null (not the string "null"), so an unset/blank
        // driver must fall back to NullTranslator rather than blow up.
        $driver = (string) config('assessment.translation.driver') ?: 'null';

        return match ($driver) {
            'null' => new NullTranslator,
            'anthropic' => self::withKey('anthropic', fn (string $key) => new AnthropicTranslator(
                $key,
                (string) config('assessment.translation.anthropic.model', 'claude-sonnet-5'),
            )),
            'gemini' => self::withKey('gemini', fn (string $key) => new GeminiTranslator(
                $key,
                (string) config('assessment.translation.gemini.model', 'gemini-2.5-flash'),
            )),
            'google' => self::withKey('google', fn (string $key) => new GoogleTranslator($key)),
            // Local Ollama server — no API key required.
            'ollama' => new OllamaTranslator(
                (string) config('assessment.translation.ollama.endpoint', 'http://localhost:11434'),
                (string) config('assessment.translation.ollama.model', 'llama3.1'),
                (int) config('assessment.translation.ollama.timeout', 120),
            ),
            'openrouter' => self::withKey('openrouter', fn (string $key) => new OpenRouterTranslator(
                $key,
                (string) config('assessment.translation.openrouter.model', 'openai/gpt-4o'),
                (string) config('assessment.translation.openrouter.endpoint', 'https://openrouter.ai/api/v1'),
            )),
            default => throw new InvalidArgumentException("Unknown translation driver [{$driver}]."),
        };
    }

    /**
     * Build a key-requiring driver, or degrade to the no-op translator when no
     * key is configured — so a real-provider default never hard-fails a question
     * save just because the key hasn't been set on this host yet.
     */
    private static function withKey(string $driver, Closure $make): Translator
    {
        $key = (string) config("assessment.translation.{$driver}.key");

        if ($key === '') {
            Log::warning("Assessment translation driver [{$driver}] has no API key; using the no-op translator.");

            return new NullTranslator;
        }

        return $make($key);
    }
}
