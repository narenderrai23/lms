<?php

namespace Modules\Assessment\Services\Translation;

use RuntimeException;

/**
 * Shared logic for LLM-backed drivers (Anthropic, Gemini): translate the whole
 * question as one JSON object so the model can use the surrounding context, and
 * be instructed to keep the JSON keys, preserve technical terms, and translate
 * meaning. Subclasses only implement {@see complete()} — the actual model call.
 */
abstract class AbstractLlmTranslator implements Translator
{
    /** Human-readable names for the locales we target, for a clearer prompt. */
    protected const LANGUAGE_NAMES = [
        'en' => 'English', 'hi' => 'Hindi', 'bn' => 'Bengali', 'mr' => 'Marathi',
        'te' => 'Telugu', 'ta' => 'Tamil', 'gu' => 'Gujarati', 'kn' => 'Kannada',
        'ml' => 'Malayalam', 'pa' => 'Punjabi', 'or' => 'Odia', 'ur' => 'Urdu',
        'as' => 'Assamese',
    ];

    public function translate(array $fields, string $from, string $to): array
    {
        // Only send fields that have content; empty/null options stay as-is.
        $payload = array_filter($fields, fn ($v) => $v !== null && $v !== '');

        if ($payload === []) {
            return $fields;
        }

        $system = $this->systemPrompt($from, $to);
        $userJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $translated = $this->decodeJson($this->complete($system, $userJson));

        // Merge back onto the original fields so untranslated (empty) keys survive.
        return array_merge($fields, array_intersect_key($translated, $fields));
    }

    /**
     * Send the prompt to the provider and return its raw text reply (expected to
     * be a JSON object). Throw on any transport/API error.
     */
    abstract protected function complete(string $system, string $userJson): string;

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
     * built-in map and finally the raw code — so the prompt stays sensible even
     * before the table exists (early boot / tests) or for an unlisted code.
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

        // Strip a leading/trailing markdown code fence if the model added one.
        if (str_starts_with($trimmed, '```')) {
            $trimmed = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $trimmed) ?? $trimmed;
        }

        $decoded = json_decode($trimmed, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('LLM translation response was not valid JSON: '.$text);
        }

        return $decoded;
    }
}
