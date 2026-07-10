<?php

namespace Modules\SmsManager\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\InteraktWhatsAppSender;
use App\Services\SmsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Config;
use Modules\SmsManager\Http\Requests\SendTestSmsRequest;
use Modules\SmsManager\Http\Requests\SendTestWhatsAppRequest;
use Modules\SmsManager\Http\Requests\SmsSettingRequest;
use Modules\Settings\Models\Setting;
use Throwable;

class SmsSettingController extends Controller
{
    protected string $module_title = 'SMS API Manager';

    protected string $module_name = 'sms-settings';

    protected string $module_path = 'smsmanager::backend';

    protected string $module_icon = 'ti ti-message-2';

    /**
     * The settings keys this screen manages, with their config fallbacks.
     *
     * @var array<string, string>
     */
    protected array $fields = [
        'sms.url'      => 'services.sms.url',
        'sms.username' => 'services.sms.username',
        'sms.password' => 'services.sms.password',
        'sms.sender'   => 'services.sms.sender',
        'sms.accusage' => 'services.sms.accusage',

        'interakt.api_key'              => 'services.interakt.api_key',
        'interakt.login_otp_template'   => 'services.interakt.login_otp_template',
        'interakt.default_country_code' => 'services.interakt.default_country_code',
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
            $values[$this->shortKey($settingKey)] = setting($settingKey, Config::get($configKey));
        }

        logUserAccess($module_title.' '.$module_action);

        return view('smsmanager::backend.sms_settings.index', compact(
            'module_title', 'module_name', 'module_path', 'module_icon', 'module_action', 'values'
        ));
    }

    public function store(SmsSettingRequest $request): RedirectResponse
    {
        $data = $request->validated();

        foreach ($this->fields as $settingKey => $configKey) {
            $value = $data[$this->shortKey($settingKey)] ?? null;

            Setting::set($settingKey, (string) $value, 'string');
        }

        Setting::flushCache();

        flash('SMS settings saved.')->success()->important();

        logUserAccess($this->module_title.' Update');

        return redirect()->route('backend.sms-settings.index');
    }

    /**
     * Send a quick test SMS using the current (saved) gateway configuration.
     */
    public function testSms(SendTestSmsRequest $request): RedirectResponse
    {
        $this->applySavedConfig();

        $mobile = $request->string('test_mobile');
        $message = 'This is a test SMS from '.config('app.name').'. If you received it, your SMS gateway settings are working.';

        $sent = app(SmsService::class)->send((string) $mobile, $message);

        if ($sent) {
            flash('Test SMS sent to '.$mobile.'.')->success()->important();
        } else {
            flash('Could not send test SMS. Check the log for details.')->error()->important();
        }

        return back();
    }

    /**
     * Send a quick test WhatsApp OTP template message using the current
     * (saved) Interakt configuration.
     */
    public function testWhatsapp(SendTestWhatsAppRequest $request): RedirectResponse
    {
        $this->applySavedConfig();

        $template = config('services.interakt.login_otp_template');

        if (! $template) {
            flash('Set a Login OTP Template Name and save before sending a test WhatsApp message.')->error()->important();

            return back();
        }

        $mobile = (string) $request->string('test_mobile');
        [$countryCode, $phoneNumber] = $this->splitMobile($mobile);

        try {
            app(InteraktWhatsAppSender::class)->sendTemplate(
                countryCode: $countryCode,
                phoneNumber: $phoneNumber,
                templateName: $template,
                bodyValues: ['1234'],
                callbackData: 'Test WhatsApp OTP',
            );

            flash('Test WhatsApp message sent to '.$mobile.'.')->success()->important();
        } catch (Throwable $e) {
            flash('Could not send test WhatsApp message: '.$e->getMessage())->error()->important();
        }

        return back();
    }

    /**
     * Push the saved settings into runtime config (the provider also does this
     * at boot, but re-applying guarantees the latest values for a test send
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

    /**
     * Stored mobile numbers are plain local numbers with no country code
     * (e.g. "9000000001"). Split off a leading "+<code>" only when present.
     *
     * @return array{0: string, 1: string}
     */
    protected function splitMobile(string $mobile): array
    {
        $digits = preg_replace('/\D/', '', $mobile) ?? $mobile;

        if (str_starts_with($mobile, '+') && strlen($digits) > 10) {
            return [substr($digits, 0, -10), substr($digits, -10)];
        }

        return [(string) config('services.interakt.default_country_code', '91'), $digits];
    }

    protected function shortKey(string $settingKey): string
    {
        return str_replace('.', '_', $settingKey);
    }
}
