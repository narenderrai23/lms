<?php

namespace Modules\MailManager\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Modules\MailManager\Http\Requests\MailSettingRequest;
use Modules\MailManager\Http\Requests\SendTestMailRequest;
use Modules\Settings\Models\Setting;

class MailSettingController extends Controller
{
    protected string $module_title = 'Mail Settings';

    protected string $module_name = 'mail-settings';

    protected string $module_path = 'mailmanager::backend';

    protected string $module_icon = 'ti ti-settings';

    /**
     * The settings keys this screen manages, with their config fallbacks.
     *
     * @var array<string, string>
     */
    protected array $fields = [
        'mail.mailer'       => 'mail.default',
        'mail.host'         => 'mail.mailers.smtp.host',
        'mail.port'         => 'mail.mailers.smtp.port',
        'mail.username'     => 'mail.mailers.smtp.username',
        'mail.password'     => 'mail.mailers.smtp.password',
        'mail.encryption'   => 'mail.mailers.smtp.encryption',
        'mail.from_address' => 'mail.from.address',
        'mail.from_name'    => 'mail.from.name',
    ];

    public function index(): View
    {
        $module_title = $this->module_title;
        $module_name = $this->module_name;
        $module_path = $this->module_path;
        $module_icon = $this->module_icon;
        $module_action = 'Settings';

        // Current effective value = saved setting, else the runtime config value.
        $values = [];
        foreach ($this->fields as $settingKey => $configKey) {
            $short = str_replace('mail.', '', $settingKey);
            $values[$short] = setting($settingKey, Config::get($configKey));
        }

        logUserAccess($module_title.' '.$module_action);

        return view('mailmanager::backend.mail_settings.index', compact(
            'module_title', 'module_name', 'module_path', 'module_icon', 'module_action', 'values'
        ));
    }

    public function store(MailSettingRequest $request): RedirectResponse
    {
        $data = $request->validated();

        foreach ($this->fields as $settingKey => $configKey) {
            $short = str_replace('mail.', '', $settingKey);
            $value = $data[$short] ?? null;

            // Normalise "none" encryption to an empty value.
            if ($short === 'encryption' && $value === 'none') {
                $value = '';
            }

            Setting::set($settingKey, (string) $value, $short === 'port' ? 'int' : 'string');
        }

        Setting::flushCache();

        flash('Mail settings saved.')->success()->important();

        logUserAccess($this->module_title.' Update');

        return redirect()->route('backend.mail-settings.index');
    }

    /**
     * Send a quick test email using the current (saved) mail configuration.
     */
    public function test(SendTestMailRequest $request): RedirectResponse
    {
        $this->applySavedConfig();

        try {
            Mail::raw(
                'This is a test email from '.config('app.name').'. If you received it, your mail settings are working.',
                function ($message) use ($request) {
                    $message->to($request->input('test_email'))
                        ->subject('Test Email — '.config('app.name'));
                }
            );

            flash('Test email sent to '.$request->input('test_email').'.')->success()->important();
        } catch (\Throwable $e) {
            flash('Could not send test email: '.$e->getMessage())->error()->important();
        }

        return back();
    }

    /**
     * Push the saved mail settings into runtime config (the provider also does
     * this at boot, but re-applying guarantees the latest values for a test send
     * within the same request that just saved them).
     */
    protected function applySavedConfig(): void
    {
        foreach ($this->fields as $settingKey => $configKey) {
            $value = setting($settingKey);

            if (filled($value)) {
                Config::set($configKey, $value);
            }
        }
    }
}
