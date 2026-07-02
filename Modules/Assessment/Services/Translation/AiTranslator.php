<?php

namespace Modules\Assessment\Services\Translation;

use RuntimeException;

use function Laravel\Ai\agent;

/**
 * The single translation driver, backed by the first-party Laravel AI SDK
 * (laravel/ai). Any provider configured in the SDK's config/ai.php can be used —
 * gemini, openai, anthropic, ollama, openrouter, groq, deepseek, mistral, xai, …
 * — chosen via the `provider` constructor argument; provider API keys/URLs live
 * in that SDK config (read from the standard *_API_KEY env vars).
 *
 * The whole question is sent as one JSON object so the model has the surrounding
 * context, with an instruction to keep the JSON keys and return only JSON.
 */
class AiTranslator implements Translator
{
    /** Fallback human-readable names for locales, for a clearer prompt. */
    protected const LANGUAGE_NAMES = [
        'en' => 'English', 'hi' => 'Hindi', 'bn' => 'Bengali', 'mr' => 'Marathi',
        'te' => 'Telugu', 'ta' => 'Tamil', 'gu' => 'Gujarati', 'kn' => 'Kannada',
        'ml' => 'Malayalam', 'pa' => 'Punjabi', 'or' => 'Odia', 'ur' => 'Urdu',
        'as' => 'Assamese',
    ];

    /**
     * @param  string|null  $provider  A Laravel AI SDK provider name (null = SDK default).
     * @param  string|null  $model     A model id for that provider (null = provider default).
     */
    public function __construct(
        private readonly ?string $provider = null,
        private readonly ?string $model = null,
    ) {}

    public function translate(array $fields, string $from, string $to): array
    {
        // Only send fields that have content; empty/null options stay as-is.
        $payload = array_filter($fields, fn ($v) => $v !== null && $v !== '');

        if ($payload === []) {
            return $fields;
        }

        $userJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $reply = agent($this->systemPrompt($from, $to))->prompt(
            $userJson,
            provider: $this->provider ?: null,
            model: $this->model ?: null,
        )->text;

        // Merge back onto the original fields so untranslated (empty) keys survive.
        return array_merge($fields, array_intersect_key($this->decodeJson($reply), $fields));
    }

    protected function systemPrompt(string $from, string $to): string
    {
        $fromName = $this->languageName($from);
        $toName = $this->languageName($to);

        return 'You are a professional translator localising a multiple-choice assessment '
            ."question from {$fromName} to {$toName}.\n"
            ."You will receive a JSON object. Translate every string VALUE into {$toName}, keeping "
            .'the JSON keys exactly as given. Preserve meaning over literal wording. Keep technical '
            .'terms, product names, units, numbers and any Latin-script acronyms intact. Do not add, '
            .'remove or reorder keys, and do not add commentary. Respond with ONLY the JSON object.';
    }

    /**
     * Human-readable name for a locale code used in the prompt. Prefers the
     * admin-managed Language table (single source of truth), falling back to the
     * built-in map and finally the raw code.
     */
    protected function languageName(string $code): string
    {
        if (class_exists(\Modules\Language\Models\Language::class)) {
            try {
                if ($name = \Modules\Language\Models\Language::nameFor($code)) {
                    return $name;
                }
            } catch (\Throwable) {
                // Table missing / DB error — fall through to the static map.
            }
        }

        return self::LANGUAGE_NAMES[$code] ?? $code;
    }

    /**
     * Parse the model's reply into an array, tolerating a ```json code fence.
     *
     * @return array<string, string>
     */
    protected function decodeJson(string $text): array
    {
        $trimmed = trim($text);

        if (str_starts_with($trimmed, '```')) {
            $trimmed = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $trimmed) ?? $trimmed;
        }

        $decoded = json_decode($trimmed, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('AI translation response was not valid JSON: '.$text);
        }

        return $decoded;
    }
}
