<?php

namespace Modules\Assessment\Services\Translation;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * LLM driver — translates a question via a local Ollama server
 * (https://ollama.com). Runs entirely on your own machine/network, so no API
 * key and no per-request cost or rate limit. Like the other LLM drivers it
 * sends the whole question as one JSON object (see {@see AbstractLlmTranslator})
 * and asks Ollama for a JSON response (`format: json`).
 *
 * Config `assessment.translation.ollama`:
 *   • endpoint — base URL of the Ollama server (default http://localhost:11434)
 *   • model    — a model you have pulled (`ollama pull <model>`); pick a
 *                multilingual one (e.g. qwen2.5, gemma2, aya) for good Indic output
 *   • timeout  — request timeout in seconds (local models can be slow to load)
 */
class OllamaTranslator extends AbstractLlmTranslator
{
    public function __construct(
        private readonly string $endpoint = 'http://localhost:11434',
        private readonly string $model = 'llama3.1',
        private readonly int $timeout = 120,
    ) {}

    protected function complete(string $system, string $userJson): string
    {
        $url = rtrim($this->endpoint, '/').'/api/chat';

        try {
            $response = Http::timeout($this->timeout)
                ->connectTimeout(5)
                ->post($url, [
                    'model' => $this->model,
                    'stream' => false,
                    // Force a raw JSON object back (no markdown fence).
                    'format' => 'json',
                    'options' => ['temperature' => 0.2],
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $userJson],
                    ],
                ]);
        } catch (ConnectionException $e) {
            // Transport failure (server down / wrong host / unreachable) — give an
            // actionable message instead of the raw cURL error.
            throw new RuntimeException(
                "Could not connect to the Ollama server at {$this->endpoint}. ".
                'Make sure Ollama is running and reachable (run `ollama serve`), or update '.
                'OLLAMA_ENDPOINT. ['.$e->getMessage().']'
            );
        }

        if ($response->failed()) {
            throw new RuntimeException(
                "Ollama translation request failed ({$response->status()}): ".$response->body()
            );
        }

        $text = $response->json('message.content');

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('Ollama translation response had no text content.');
        }

        return $text;
    }
}
