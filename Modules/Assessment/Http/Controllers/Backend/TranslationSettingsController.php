<?php

namespace Modules\Assessment\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Assessment\Services\Translation\TranslatorFactory;
use Modules\Settings\Models\Setting;

/**
 * Dedicated admin page to configure Assessment Test auto-translation: enable /
 * disable, choose the provider (AI) and set the per-provider model / endpoint.
 *
 * Values are stored as `setting()` keys and applied over the .env / config
 * defaults at runtime by {@see \Modules\Assessment\Providers\AssessmentServiceProvider::applyTranslationSettings()}.
 * API keys stay in .env (never shown or stored here).
 */
class TranslationSettingsController extends Controller
{
    /** Available drivers: value => label. */
    private array $drivers = [
        'null'       => 'Off (no translation)',
        'gemini'     => 'Google Gemini',
        'anthropic'  => 'Anthropic (Claude)',
        'google'     => 'Google Cloud Translation',
        'ollama'     => 'Ollama (local)',
        'openrouter' => 'OpenRouter',
    ];

    /** setting key => the config key it overrides (model/endpoint text fields). */
    private array $textFields = [
        'gemini_model'     => 'assessment.translation.gemini.model',
        'openrouter_model' => 'assessment.translation.openrouter.model',
        'ollama_endpoint'  => 'assessment.translation.ollama.endpoint',
        'ollama_model'     => 'assessment.translation.ollama.model',
    ];

    public function index(): View
    {
        logUserAccess('Translation Settings');

        // Effective values already reflect saved settings over .env (applied in
        // the service provider), so the form shows the live configuration.
        return view('assessment::backend.translation-settings.index', [
            'drivers' => $this->drivers,
            'enabled' => (bool) config('assessment.translation.enabled', true),
            'driver'  => (string) config('assessment.translation.driver', 'null'),
            'source'  => (string) config('assessment.translation.source', 'en'),
            'locales' => (array) config('assessment.translation.locales', []),
            'values'  => [
                'gemini_model'     => (string) config('assessment.translation.gemini.model'),
                'openrouter_model' => (string) config('assessment.translation.openrouter.model'),
                'ollama_endpoint'  => (string) config('assessment.translation.ollama.endpoint'),
                'ollama_model'     => (string) config('assessment.translation.ollama.model'),
            ],
            'keyStatus' => [
                'gemini'     => filled(config('assessment.translation.gemini.key')),
                'anthropic'  => filled(config('assessment.translation.anthropic.key')),
                'google'     => filled(config('assessment.translation.google.key')),
                'openrouter' => filled(config('assessment.translation.openrouter.key')),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled'          => ['required', 'in:0,1'],
            'driver'           => ['required', 'in:'.implode(',', array_keys($this->drivers))],
            'gemini_model'     => ['nullable', 'string', 'max:191'],
            'openrouter_model' => ['nullable', 'string', 'max:191'],
            'ollama_endpoint'  => ['nullable', 'string', 'max:191'],
            'ollama_model'     => ['nullable', 'string', 'max:191'],
        ]);

        Setting::set('assessment_translation_enabled', $data['enabled'], 'boolean');
        Setting::set('assessment_translation_driver', $data['driver'], 'string');

        foreach (array_keys($this->textFields) as $field) {
            if (! empty($data[$field])) {
                Setting::set('assessment_translation_'.$field, $data[$field], 'string');
            }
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
        // Apply the form's current selection just for this request.
        if (array_key_exists((string) $request->input('driver'), $this->drivers)) {
            config(['assessment.translation.driver' => $request->input('driver')]);
        }

        foreach ($this->textFields as $field => $configKey) {
            if ($request->filled($field)) {
                config([$configKey => $request->input($field)]);
            }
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

        if (Str::contains($raw, ['(401)', '(402)', '(403)']) || Str::contains($lc, ['permission_denied', 'unauthenticated', 'api key', 'api_key', 'credits'])) {
            return __('The provider rejected the request — check the API key / account credits in .env.');
        }

        return Str::limit(trim((string) preg_replace('/\s+/', ' ', $raw)), 200);
    }
}
