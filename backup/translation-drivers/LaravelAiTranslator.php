<?php

namespace Modules\Assessment\Services\Translation;

use function Laravel\Ai\agent;

/**
 * LLM driver backed by the first-party Laravel AI SDK (laravel/ai). A single
 * driver that can reach any provider the SDK supports — openai, gemini,
 * anthropic, ollama, openrouter, groq, deepseek, mistral, xai, … — selected via
 * config. Provider API keys/URLs live in the SDK's own config (config/ai.php),
 * read from the standard env vars (GEMINI_API_KEY, OPENROUTER_API_KEY, …).
 *
 * Reuses {@see AbstractLlmTranslator}: sends the whole question as one JSON
 * object with a "return only JSON" instruction and parses the reply.
 *
 * Config `assessment.translation.laravel_ai`:
 *   • provider — an SDK provider name (null = the SDK's default provider)
 *   • model    — a model id for that provider (null = the provider's default)
 */
class LaravelAiTranslator extends AbstractLlmTranslator
{
    public function __construct(
        private readonly ?string $provider = null,
        private readonly ?string $model = null,
    ) {}

    protected function complete(string $system, string $userJson): string
    {
        return agent($system)->prompt(
            $userJson,
            provider: $this->provider ?: null,
            model: $this->model ?: null,
        )->text;
    }
}
