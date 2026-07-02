<?php

namespace Modules\Assessment\Services\Translation;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * LLM driver — translates a question via OpenRouter (https://openrouter.ai), an
 * OpenAI-compatible gateway to many models (openai/gpt-4o, anthropic/claude-*,
 * google/gemini-*, meta-llama/*, …). Sends the whole question as one JSON object
 * (see {@see AbstractLlmTranslator}) and asks for a JSON response.
 *
 * Config `assessment.translation.openrouter`:
 *   • key      — OpenRouter API key (sk-or-...)
 *   • model    — any model slug, e.g. "openai/gpt-4o" (default)
 *   • endpoint — base URL (default https://openrouter.ai/api/v1)
 */
class OpenRouterTranslator extends AbstractLlmTranslator
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = 'openai/gpt-4o',
        private readonly string $endpoint = 'https://openrouter.ai/api/v1',
    ) {}

    protected function complete(string $system, string $userJson): string
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.$this->apiKey,
            'Content-Type' => 'application/json',
            // Optional attribution headers OpenRouter uses for its rankings.
            'HTTP-Referer' => (string) config('app.url'),
            'X-Title' => (string) config('app.name'),
        ])->timeout(60)->post(rtrim($this->endpoint, '/').'/chat/completions', [
            'model' => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $userJson],
            ],
            // A question translation is small; cap output so the request stays
            // affordable (OpenRouter otherwise reserves the model's full context).
            'max_tokens' => (int) config('assessment.translation.openrouter.max_tokens', 2000),
            // Force a raw JSON object back (supported by gpt-4o and most chat models).
            'response_format' => ['type' => 'json_object'],
        ]);

        if ($response->failed()) {
            throw new RuntimeException(
                "OpenRouter translation request failed ({$response->status()}): ".$response->body()
            );
        }

        $text = $response->json('choices.0.message.content');

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('OpenRouter translation response had no text content.');
        }

        return $text;
    }
}
