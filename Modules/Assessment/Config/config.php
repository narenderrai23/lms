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
    | "gemini" (both LLM, whole-question JSON context) or "google" (Cloud
    | Translation, per-string) once a key is set.
    |
    */
    'translation' => [
        'enabled' => env('ASSESSMENT_TRANSLATION_ENABLED', true),

        'driver' => env('ASSESSMENT_TRANSLATION_DRIVER', 'gemini'), // gemini | anthropic | google | null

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
    ],
];
