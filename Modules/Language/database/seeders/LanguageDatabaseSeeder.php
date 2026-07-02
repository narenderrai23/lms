<?php

namespace Modules\Language\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Language\Models\Language;

class LanguageDatabaseSeeder extends Seeder
{
    /**
     * Seed the supported languages.
     *
     * Mirrors the previously hardcoded list (Student::LANGUAGES) so nothing that
     * relied on it breaks: English is the source language, and the languages the
     * assessment translator already targeted (bn, hi, kn, te) are flagged as
     * translation targets. Idempotent — safe to re-run.
     */
    public function run(): void
    {
        // code => [English name, native name]
        $languages = [
            'en' => ['English', 'English'],
            'hi' => ['Hindi', 'हिन्दी'],
            'bn' => ['Bengali', 'বাংলা'],
            'mr' => ['Marathi', 'मराठी'],
            'te' => ['Telugu', 'తెలుగు'],
            'ta' => ['Tamil', 'தமிழ்'],
            'gu' => ['Gujarati', 'ગુજરાતી'],
            'kn' => ['Kannada', 'ಕನ್ನಡ'],
            'ml' => ['Malayalam', 'മലയാളം'],
            'pa' => ['Punjabi', 'ਪੰਜਾਬੀ'],
            'or' => ['Odia', 'ଓଡ଼ିଆ'],
            'ur' => ['Urdu', 'اردو'],
            'as' => ['Assamese', 'অসমীয়া'],
        ];

        // Locales the assessment translator already auto-translated into.
        $targets = ['bn', 'hi', 'kn', 'te'];

        $sort = 0;

        foreach ($languages as $code => [$name, $nativeName]) {
            Language::updateOrCreate(
                ['code' => $code],
                [
                    'name'                  => $name,
                    'native_name'           => $nativeName,
                    'is_source'             => $code === 'en',
                    'is_translation_target' => in_array($code, $targets, true),
                    'status'                => 1,
                    'sort_order'            => $sort += 10,
                ]
            );
        }

        echo " Insert: languages (" . count($languages) . ") \n\n";
    }
}
