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
    | Translation runs entirely on the first-party Laravel AI SDK (laravel/ai).
    | `driver` is a SDK provider name from config/ai.php — gemini, openai,
    | anthropic, ollama, openrouter, groq, deepseek, mistral, xai, … — or "null"
    | to disable (returns the source text unchanged). `model` is the model id for
    | that provider (blank = the provider's default). Provider API keys and URLs
    | are configured in the SDK's config/ai.php (read from the standard *_API_KEY
    | env vars, e.g. GEMINI_API_KEY, OPENROUTER_API_KEY).
    |
    */
    'translation' => [
        'enabled' => env('ASSESSMENT_TRANSLATION_ENABLED', true),

        // A Laravel AI SDK provider name, or "null" to disable.
        'driver' => env('ASSESSMENT_TRANSLATION_DRIVER', 'gemini'),

        // Model id for the chosen provider (blank = the provider's default).
        'model' => env('ASSESSMENT_TRANSLATION_MODEL'),

        // Source + target locales are managed in the Language module (which
        // overrides these at runtime); the values here are just fallbacks.
        'source' => 'en',
        'locales' => ['bn', 'hi', 'kn', 'te'],
    ],
];
