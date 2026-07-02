<?php

namespace Modules\Assessment\Services\Translation;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * LLM driver — translates a question via the Google Gemini API
 * (generativelanguage.googleapis.com). Like the Anthropic driver it sends the
 * whole question as one JSON object (see {@see AbstractLlmTranslator}) and asks
 * for a JSON response, which suits the Indian target languages well.
 *
 * Requires config `assessment.translation.gemini.key`. Model is configurable via
 * `assessment.translation.gemini.model` (default: gemini-2.5-flash).
 */
class GeminiTranslator extends AbstractLlmTranslator
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = 'gemini-2.5-flash',
    ) {}

    protected function complete(string $system, string $userJson): string
    {
        $response = Http::withHeaders([
            'x-goog-api-key' => $this->apiKey,
            'content-type' => 'application/json',
        ])->timeout(60)->post(
            "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent",
            [
                'system_instruction' => ['parts' => [['text' => $system]]],
                'contents' => [[
                    'role' => 'user',
                    'parts' => [['text' => $userJson]],
                ]],
                // Force a raw JSON object back (no markdown fence).
                'generationConfig' => ['responseMimeType' => 'application/json'],
            ]
        );

        if ($response->failed()) {
            throw new RuntimeException(
                "Gemini translation request failed ({$response->status()}): ".$response->body()
            );
        }

        $text = $response->json('candidates.0.content.parts.0.text');

        if (! is_string($text)) {
            throw new RuntimeException('Gemini translation response had no text content.');
        }

        return $text;
    }
}
