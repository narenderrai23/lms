<?php

return [
    'name' => 'Assessment',

    /*
    |--------------------------------------------------------------------------
    | Automatic question translation
    |--------------------------------------------------------------------------
    |
    | Questions are authored in `source` (English) and auto-translated into the
    | `locales` below whenever a question is created or its English text is
    | edited (see TranslateAssessmentQuestion job + AssessmentQuestionObserver).
    | Translations are stored per-locale in assessment_question_translations and
    | served to students by their preferred_language, falling back to English.
    |
    | `driver` selects the provider. "null" (default) returns the source text
    | unchanged so the pipeline works with no API key; switch to "anthropic",
    | "gemini" (both LLM, whole-question JSON context), "google" (Cloud
    | Translation, per-string), "ollama" (a local Ollama server — no API key,
    | no rate limits/cost), or "openrouter" (one key, many hosted models) once
    | configured.
    |
    */
    'translation' => [
        'enabled' => env('ASSESSMENT_TRANSLATION_ENABLED', true),

        'driver' => env('ASSESSMENT_TRANSLATION_DRIVER', 'gemini'), // gemini | anthropic | google | ollama | openrouter | null

        'source' => 'en',

        // Target languages (subset of Modules\Student\Models\Student::LANGUAGES).
        'locales' => ['bn', 'hi', 'kn', 'te'],

        'anthropic' => [
            'key' => env('ANTHROPIC_API_KEY'),
            'model' => env('ASSESSMENT_TRANSLATION_MODEL', 'claude-sonnet-5'),
        ],

        'gemini' => [
            'key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_TRANSLATION_MODEL', 'gemini-2.5-flash'),
        ],

        'google' => [
            'key' => env('GOOGLE_TRANSLATE_API_KEY'),
        ],

        // Local Ollama server (no API key). Pull a multilingual model first, e.g.
        // `ollama pull qwen2.5`, and set OLLAMA_TRANSLATION_MODEL to match.
        'ollama' => [
            'endpoint' => env('OLLAMA_ENDPOINT', 'http://localhost:11434'),
            'model' => env('OLLAMA_TRANSLATION_MODEL', 'llama3.1'),
            'timeout' => env('OLLAMA_TRANSLATION_TIMEOUT', 120),
        ],

        // OpenRouter — one key, many hosted models (openai/gpt-4o, anthropic/*, …).
        'openrouter' => [
            'key' => env('OPENROUTER_API_KEY'),
            'model' => env('OPENROUTER_TRANSLATION_MODEL', 'openai/gpt-4o'),
            'endpoint' => env('OPENROUTER_ENDPOINT', 'https://openrouter.ai/api/v1'),
            'max_tokens' => env('OPENROUTER_MAX_TOKENS', 2000),
        ],
    ],
];
