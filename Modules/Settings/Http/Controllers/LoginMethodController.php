<?php

namespace Modules\Settings\Http\Controllers;

use App\Support\LoginMethods;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use Modules\Settings\Models\Setting;

class LoginMethodController extends Controller
{
    public string $module_title = 'Login Methods';

    public string $module_name = 'login-methods';

    public string $module_icon = 'ti ti-shield-lock';

    /**
     * Show the per-role login method toggles.
     */
    public function index(): View
    {
        $module_title = $this->module_title;
        $module_name = $this->module_name;
        $module_icon = $this->module_icon;
        $module_action = 'List';

        logUserAccess($module_title.' '.$module_action);

        return view('settings::backend.login-methods.index', compact(
            'module_title',
            'module_name',
            'module_icon',
            'module_action'
        ));
    }

    /**
     * Persist the per-role login method toggles.
     *
     * Posted as login_methods[<guard>][<method>] = 0|1 (each checkbox is paired
     * with a hidden 0 input, so an unchecked box still posts).
     */
    public function update(Request $request): RedirectResponse
    {
        $loginMethods = $this->resolveLoginMethods($request);

        $this->assertNoLockedOutRole($loginMethods);

        foreach ($loginMethods as $guard => $methods) {
            foreach ($methods as $method => $enabled) {
                Setting::add(LoginMethods::key($guard, $method), $enabled ? '1' : '0', 'boolean');
            }
        }

        logUserAccess($this->module_title.' Update');

        return redirect()->back()->with('status', __('Login methods have been saved.'));
    }

    /**
     * Resolve the intended on/off state for every guard/method pair.
     *
     * @return array<string, array<string, bool>>
     */
    protected function resolveLoginMethods(Request $request): array
    {
        $input = (array) $request->input('login_methods', []);

        $resolved = [];
        foreach (LoginMethods::GUARDS as $guard) {
            foreach (LoginMethods::METHODS as $method) {
                // Unavailable combos (e.g. password for non-admin roles) are
                // forced off regardless of what was posted.
                $resolved[$guard][$method] = LoginMethods::available($guard, $method)
                    && (bool) (int) ($input[$guard][$method] ?? 0);
            }
        }

        return $resolved;
    }

    /**
     * Lockout guard: every role must keep at least one login method enabled.
     *
     * @param  array<string, array<string, bool>>  $loginMethods
     */
    protected function assertNoLockedOutRole(array $loginMethods): void
    {
        foreach ($loginMethods as $guard => $methods) {
            if (! in_array(true, $methods, true)) {
                throw ValidationException::withMessages([
                    'login_methods' => __('At least one login method must remain enabled for :role.', [
                        'role' => __(LoginMethods::GUARD_LABELS[$guard] ?? $guard),
                    ]),
                ]);
            }
        }
    }
}
