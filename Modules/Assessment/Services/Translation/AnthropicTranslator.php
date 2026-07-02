<?php

namespace Modules\Assessment\Services\Translation;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * LLM driver — translates a question via the Anthropic (Claude) Messages API.
 * The whole question is sent as one JSON object (see {@see AbstractLlmTranslator}).
 *
 * Requires config `assessment.translation.anthropic.key`. Model is configurable
 * via `assessment.translation.anthropic.model` (default: claude-sonnet-5).
 */
class AnthropicTranslator extends AbstractLlmTranslator
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = 'claude-sonnet-5',
    ) {}

    protected function complete(string $system, string $userJson): string
    {
        $response = Http::withHeaders([
            'x-api-key' => $this->apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])->timeout(60)->post('https://api.anthropic.com/v1/messages', [
            'model' => $this->model,
            'max_tokens' => 4096,
            'system' => $system,
            'messages' => [[
                'role' => 'user',
                'content' => $userJson,
            ]],
        ]);

        if ($response->failed()) {
            throw new RuntimeException(
                "Anthropic translation request failed ({$response->status()}): ".$response->body()
            );
        }

        $text = $response->json('content.0.text');

        if (! is_string($text)) {
            throw new RuntimeException('Anthropic translation response had no text content.');
        }

        return $text;
    }
}
