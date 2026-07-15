<?php

namespace Modules\Settings\Http\Controllers;

use App\Support\DebugMode;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Environment settings — currently just the debug-mode switch.
 *
 * Super-admin only (see the `manageEnvSettings` gate): debug mode exposes stack
 * traces, environment variables and DB credentials on error pages, so it sits a
 * step above the `edit_settings` permission that guards the rest of Settings.
 */
class EnvSettingController extends Controller
{
    public string $module_title = 'Environment';

    public string $module_name = 'env';

    public string $module_icon = 'ti ti-bug';

    /**
     * Show the debug-mode switch.
     */
    public function index(): View
    {
        $module_title = $this->module_title;
        $module_name = $this->module_name;
        $module_icon = $this->module_icon;
        $module_action = 'List';

        $debugEnabled = DebugMode::enabled();
        $debugOverride = DebugMode::override();
        $envDefault = DebugMode::envDefault();
        $isProduction = DebugMode::isProduction();

        logUserAccess($module_title.' '.$module_action);

        return view('settings::backend.env.index', compact(
            'module_title',
            'module_name',
            'module_icon',
            'module_action',
            'debugEnabled',
            'debugOverride',
            'envDefault',
            'isProduction'
        ));
    }

    /**
     * Persist the debug-mode switch.
     *
     * `app_debug` is paired with a hidden 0 input, so an unchecked box still
     * posts. Submitting `use_env_default` instead drops the override entirely
     * and hands control back to APP_DEBUG in .env.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'app_debug' => ['required', 'boolean'],
            'use_env_default' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('use_env_default')) {
            DebugMode::clearOverride();

            logUserAccess($this->module_title.' Update (debug override cleared)');

            return redirect()->back()->with('status', __('Debug mode now follows APP_DEBUG from .env.'));
        }

        $enabled = (bool) $validated['app_debug'];

        DebugMode::set($enabled);

        // Deliberately logged either way: flipping debug on is a security-relevant
        // action and should leave a trail in the access log.
        logUserAccess($this->module_title.' Update (debug '.($enabled ? 'enabled' : 'disabled').')');

        return redirect()->back()->with('status', $enabled
            ? __('Debug mode has been enabled.')
            : __('Debug mode has been disabled.'));
    }
}
