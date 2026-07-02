<?php

namespace Modules\Assessment\Services\Translation;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Example alternative driver — Google Cloud Translation v2. Translates each
 * field string independently (no cross-field context). Included to show how a
 * second provider slots in behind {@see Translator}; enable it by setting
 * config `assessment.translation.driver` = "google" and providing an API key.
 *
 * Not wired as the default. Verify quota/billing before switching to it.
 */
class GoogleTranslator implements Translator
{
    public function __construct(private readonly string $apiKey) {}

    public function translate(array $fields, string $from, string $to): array
    {
        $out = $fields;

        foreach ($fields as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $response = Http::asForm()->post('https://translation.googleapis.com/language/translate/v2', [
                'key' => $this->apiKey,
                'q' => $value,
                'source' => $from,
                'target' => $to,
                'format' => 'text',
            ]);

            if ($response->failed()) {
                throw new RuntimeException(
                    "Google translation request failed ({$response->status()}): ".$response->body()
                );
            }

            $out[$key] = $response->json('data.translations.0.translatedText') ?? $value;
        }

        return $out;
    }
}
