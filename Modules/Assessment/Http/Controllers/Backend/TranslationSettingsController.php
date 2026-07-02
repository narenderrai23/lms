<?php

namespace Modules\Assessment\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Assessment\Services\Translation\TranslatorFactory;
use Modules\Settings\Models\Setting;

/**
 * Dedicated admin page to configure Assessment Test auto-translation, which runs
 * on the Laravel AI SDK (laravel/ai): enable / disable, choose the provider and
 * the model (a provider-dependent dropdown).
 *
 * Values are stored as `setting()` keys and applied over the .env / config
 * defaults at runtime by {@see \Modules\Assessment\Providers\AssessmentServiceProvider::applyTranslationSettings()}.
 * Provider API keys live in the SDK's config/ai.php (never shown or stored here).
 */
class TranslationSettingsController extends Controller
{
    /** Selectable providers (Laravel AI SDK provider names): value => label. */
    private array $drivers = [
        'null'       => 'Off (no translation)',
        'gemini'     => 'Google Gemini',
        'openai'     => 'OpenAI',
        'anthropic'  => 'Anthropic (Claude)',
        'ollama'     => 'Ollama (local)',
        'openrouter' => 'OpenRouter',
        'groq'       => 'Groq',
        'deepseek'   => 'DeepSeek',
        'mistral'    => 'Mistral',
        'xai'        => 'xAI (Grok)',
    ];

    /** Curated model options per provider (ollama is filled live from the server). */
    private array $providerModels = [
        'gemini'     => ['gemini-2.5-flash', 'gemini-2.5-pro', 'gemini-2.0-flash', 'gemini-1.5-flash', 'gemini-1.5-pro'],
        'openai'     => ['gpt-4o', 'gpt-4o-mini', 'gpt-4.1', 'gpt-4.1-mini', 'o4-mini'],
        'anthropic'  => ['claude-sonnet-4-5', 'claude-3-5-sonnet-latest', 'claude-3-5-haiku-latest', 'claude-3-opus-latest'],
        'openrouter' => ['openai/gpt-4o', 'openai/gpt-4o-mini', 'anthropic/claude-3.5-sonnet', 'google/gemini-2.0-flash-exp:free', 'meta-llama/llama-3.3-70b-instruct:free'],
        'groq'       => ['llama-3.3-70b-versatile', 'llama-3.1-8b-instant', 'gemma2-9b-it', 'mixtral-8x7b-32768'],
        'deepseek'   => ['deepseek-chat', 'deepseek-reasoner'],
        'mistral'    => ['mistral-large-latest', 'mistral-small-latest', 'open-mistral-nemo'],
        'xai'        => ['grok-2', 'grok-2-mini', 'grok-beta'],
        'ollama'     => [],
    ];

    public function index(): View
    {
        logUserAccess('Translation Settings');

        $driver = (string) config('assessment.translation.driver', 'null');
        $model  = (string) config('assessment.translation.model');

        // Effective values already reflect saved settings over .env (applied in
        // the service provider), so the form shows the live configuration.
        return view('assessment::backend.translation-settings.index', [
            'drivers'        => $this->drivers,
            'enabled'        => (bool) config('assessment.translation.enabled', true),
            'driver'         => $driver,
            'model'          => $model,
            'providerModels' => $this->modelsForForm($driver, $model),
            'ollamaUrl'      => (string) config('ai.providers.ollama.url'),
            'source'         => (string) config('assessment.translation.source', 'en'),
            'locales'        => (array) config('assessment.translation.locales', []),
            'keyStatus'      => $this->keyStatus(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled'      => ['required', 'in:0,1'],
            'driver'       => ['required', 'in:'.implode(',', array_keys($this->drivers))],
            'model'        => ['nullable', 'string', 'max:191'],
            'model_custom' => ['nullable', 'string', 'max:191'],
            'api_key'      => ['nullable', 'string', 'max:500'],
            'ollama_url'   => ['nullable', 'string', 'max:191'],
        ]);

        $model = $this->resolveModel($request);

        Setting::set('assessment_translation_enabled', $data['enabled'], 'boolean');
        Setting::set('assessment_translation_driver', $data['driver'], 'string');

        if ($model !== '') {
            Setting::set('assessment_translation_model', $model, 'string');
        } else {
            // Cleared → fall back to the .env / provider default.
            Setting::remove('assessment_translation_model');
        }

        // API key for the selected provider (stored encrypted; blank keeps the
        // current key so it is never wiped by an empty field).
        $apiKey = trim((string) $request->input('api_key'));
        if ($apiKey !== '' && $data['driver'] !== 'null') {
            Setting::set("assessment_translation_key_{$data['driver']}", Crypt::encryptString($apiKey), 'string');
        }

        // Ollama server URL.
        $ollamaUrl = trim((string) $request->input('ollama_url'));
        if ($ollamaUrl !== '') {
            Setting::set('assessment_translation_ollama_url', $ollamaUrl, 'string');
        }

        Setting::flushCache();

        flash(__('Translation settings saved.'))->success()->important();
        logUserAccess('Translation Settings Update');

        return redirect()->route('backend.translation-settings.index');
    }

    /**
     * Run one sample translation with the posted (possibly unsaved) provider
     * selection and return the result as JSON, so the admin can "Test" a driver
     * from the page before saving. Config is overridden only for this request.
     */
    public function test(Request $request): JsonResponse
    {
        $postedDriver = (string) $request->input('driver');

        if (array_key_exists($postedDriver, $this->drivers)) {
            config(['assessment.translation.driver' => $postedDriver]);
        }

        if (($model = $this->resolveModel($request)) !== '') {
            config(['assessment.translation.model' => $model]);
        }

        // Apply the (unsaved) key / URL from the form just for this test request.
        if ($request->filled('api_key') && $postedDriver !== 'null') {
            config(["ai.providers.{$postedDriver}.key" => $request->input('api_key')]);
        }

        if ($request->filled('ollama_url')) {
            config(['ai.providers.ollama.url' => $request->input('ollama_url')]);
        }

        $source  = (string) config('assessment.translation.source', 'en');
        $targets = (array) config('assessment.translation.locales', []);
        $to      = (string) ($request->input('to') ?: ($targets[0] ?? 'hi'));
        $driver  = (string) (config('assessment.translation.driver') ?: 'null');

        try {
            $out = TranslatorFactory::make()->translate([
                'question' => 'What is the largest organ of the human body?',
                'option_a' => 'Skin',
            ], $source, $to);

            logUserAccess("Translation Settings Test | driver: {$driver} | {$source}->{$to}");

            return response()->json([
                'ok'       => true,
                'driver'   => $driver,
                'from'     => $source,
                'to'       => $to,
                'question' => $out['question'] ?? '',
                'option_a' => $out['option_a'] ?? '',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'ok'     => false,
                'driver' => $driver,
                'to'     => $to,
                'error'  => $this->friendlyError($e->getMessage()),
            ]);
        }
    }

    /**
     * The model chosen in the form. The dropdown's "Other…" option sends the
     * literal "__other__" and the real id in `model_custom`.
     */
    private function resolveModel(Request $request): string
    {
        $model = (string) $request->input('model');

        if ($model === '__other__') {
            $model = (string) $request->input('model_custom');
        }

        return trim($model);
    }

    /**
     * The provider => [model options] map for the form. Ollama's list is fetched
     * live from the server; the currently-configured model is always included so
     * it stays selected even if it isn't in the curated list.
     *
     * @return array<string, array<int, string>>
     */
    private function modelsForForm(string $driver, string $model): array
    {
        $models = $this->providerModels;
        $models['ollama'] = $this->ollamaModels();

        if ($model !== '' && isset($models[$driver]) && ! in_array($model, $models[$driver], true)) {
            array_unshift($models[$driver], $model);
        }

        return $models;
    }

    /**
     * Models installed on the Ollama server (best-effort; falls back to a small
     * default list when the server is unreachable).
     *
     * @return array<int, string>
     */
    private function ollamaModels(): array
    {
        try {
            $url = rtrim((string) config('ai.providers.ollama.url', 'http://localhost:11434'), '/');
            $res = Http::connectTimeout(2)->timeout(4)->get($url.'/api/tags');

            if ($res->ok()) {
                $names = collect($res->json('models', []))->pluck('name')->filter()->values()->all();

                if ($names !== []) {
                    return $names;
                }
            }
        } catch (\Throwable) {
            // Server unreachable — fall through to the defaults.
        }

        return ['translategemma:latest', 'qwen2.5', 'gemma2', 'llama3.1'];
    }

    /**
     * Which selectable providers have an API key configured in the SDK
     * (config/ai.php). Ollama needs no key, so it's excluded.
     *
     * @return array<string, bool>
     */
    private function keyStatus(): array
    {
        $status = [];

        foreach (array_keys($this->drivers) as $provider) {
            if (in_array($provider, ['null', 'ollama'], true)) {
                continue;
            }

            $status[$provider] = filled(config("ai.providers.{$provider}.key"));
        }

        return $status;
    }

    /** Condense a provider exception into a short, admin-friendly line. */
    private function friendlyError(string $raw): string
    {
        $lc = strtolower($raw);

        if (Str::contains($lc, ['could not connect', 'failed to connect', "couldn't connect", 'connection refused', 'connection timed out', 'curl error 7', 'curl error 28'])) {
            return __('Could not reach the translation server. Check the endpoint / that the server is running.');
        }

        if (Str::contains($raw, '(429)') || Str::contains($lc, ['resource_exhausted', 'quota', 'rate limit'])) {
            return __('Provider rate limit / quota exceeded. Wait a moment or check your plan and billing.');
        }

        if (Str::contains($raw, ['(401)', '(402)', '(403)']) || Str::contains($lc, ['permission_denied', 'unauthenticated', 'api key', 'api_key', 'credits', 'insufficient'])) {
            return __('The provider rejected the request — check the API key / account credits in config/ai.php (.env).');
        }

        return Str::limit(trim((string) preg_replace('/\s+/', ' ', $raw)), 200);
    }
}
