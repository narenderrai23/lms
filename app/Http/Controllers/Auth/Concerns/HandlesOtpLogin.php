<?php

namespace App\Http\Controllers\Auth\Concerns;

use App\Mail\LoginOtpMail;
use App\Services\InteraktWhatsAppSender;
use App\Services\SmsService;
use App\Support\PanelRedirector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

trait HandlesOtpLogin
{
    use EnforcesLoginMethods;

    public function showOtpRequestForm(): View|RedirectResponse
    {
        $this->ensureOtpLoginEnabled();

        return view($this->getAuthViewPrefix() . 'otp-request', [
            'sendOtpRoute' => $this->getOtpSendRouteName(),
            'loginRoute' => $this->getLoginRouteName(),
            'title' => __('OTP Login'),
            'guard' => $this->getAuthGuardName(),
        ]);
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $this->ensureOtpLoginEnabled();

        $method = $this->validateOtpMethod($request);

        // Block a disabled channel even if it was forced through the form.
        $this->ensureOtpChannelEnabled($method);

        $rules = $method === 'sms'
            ? ['mobile' => ['required', 'string', 'min:7', 'max:20']]
            : ['email'  => ['required', 'string', 'email']];

        $request->validate($rules);

        $identifier = $method === 'sms'
            ? $this->normalizeMobile($request->string('mobile'))
            : Str::lower($request->string('email'));

        $field = $method === 'sms' ? 'mobile' : 'email';
        $user  = $method === 'sms'
            ? $this->findUserByMobile($identifier)
            : $this->findUserByEmail($identifier);

        if (! $user || ($user->status ?? 1) !== 1) {
            throw ValidationException::withMessages([
                $field => __('auth.failed'),
            ]);
        }

        $code = $this->generateOtpCode();
        Cache::put($this->getOtpCacheKey($identifier, $method), $code, now()->addMinutes(10));

        if ($method === 'email') {
            $this->sendOtpEmail($user, $code);
        } else {
            $this->sendOtpSms($user, $code);
        }

        // Persist the OTP context for the whole verify step (not flash) so the
        // verify page keeps rendering after a wrong-code submit redirects back
        // to it; otherwise the missing session bounces the user to the request
        // page and the "invalid code" error is lost with it.
        $request->session()->put([
            'otp_identifier' => $identifier,
            'otp_method'     => $method,
        ]);

        return redirect()->route($this->getOtpVerifyRouteName())
            ->with([
                'status' => $method === 'sms'
                    ? __('A one-time code has been sent to your mobile.')
                    : __('A one-time code has been sent to your email.'),
            ]);
    }

    public function showOtpVerifyForm(Request $request): View|RedirectResponse
    {
        $this->ensureOtpLoginEnabled();

        $identifier = session('otp_identifier');
        $method     = session('otp_method');

        if (! $identifier || ! $method) {
            return redirect()->route($this->getOtpRequestRouteName());
        }

        return view($this->getAuthViewPrefix() . 'otp-verify', [
            'loginRoute'           => $this->getLoginRouteName(),
            'authenticateOtpRoute' => $this->getOtpAuthenticateRouteName(),
            'identifier'           => $identifier,
            'method'               => $method,
        ]);
    }

    // public function verifyOtp(Request $request): RedirectResponse
    // {
    //     $method = $this->validateOtpMethod($request);

    //     $request->validate([
    //         'identifier' => ['required', 'string'],
    //         'otp_code'   => ['required', 'string', 'size:4'],
    //     ]);

    //     $identifier = $method === 'sms'
    //         ? $this->normalizeMobile($request->string('identifier'))
    //         : Str::lower($request->string('identifier'));

    //     $expected = Cache::get($this->getOtpCacheKey($identifier, $method));

    //     if (! $expected || ! hash_equals($expected, $request->string('otp_code'))) {
    //         RateLimiter::hit($this->throttleKey($request));

    //         throw ValidationException::withMessages([
    //             'otp_code' => __('The one-time code is invalid or has expired.'),
    //         ]);
    //     }

    //     Cache::forget($this->getOtpCacheKey($identifier, $method));

    //     $user = $method === 'sms'
    //         ? $this->findUserByMobile($identifier)
    //         : $this->findUserByEmail($identifier);

    //     if (! $user) {
    //         throw ValidationException::withMessages([
    //             'otp_code' => __('auth.failed'),
    //         ]);
    //     }

    //     return $this->authenticateOtpUser($user, $request);
    // }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $this->ensureOtpLoginEnabled();

        $method = $this->validateOtpMethod($request);

        $this->ensureOtpChannelEnabled($method);

        $request->validate([
            'identifier' => ['required', 'string'],
            'otp_code'   => ['required', 'string', 'size:4'],
        ]);

        $identifier = $method === 'sms'
            ? $this->normalizeMobile($request->string('identifier'))
            : Str::lower($request->string('identifier'));

        $otpCode = (string) $request->string('otp_code');

        $expected = Cache::get($this->getOtpCacheKey($identifier, $method));

        if (! $expected || ! hash_equals((string) $expected, $otpCode)) {
            RateLimiter::hit($this->throttleKey($request));

            throw ValidationException::withMessages([
                'otp_code' => __('The one-time code is invalid or has expired.'),
            ]);
        }

        Cache::forget($this->getOtpCacheKey($identifier, $method));

        $request->session()->forget(['otp_identifier', 'otp_method']);

        $user = $method === 'sms'
            ? $this->findUserByMobile($identifier)
            : $this->findUserByEmail($identifier);

        if (! $user) {
            throw ValidationException::withMessages([
                'otp_code' => __('auth.failed'),
            ]);
        }

        return $this->authenticateOtpUser($user, $request);
    }

    protected function validateOtpMethod(Request $request): string
    {
        $request->validate([
            'method' => ['required', 'string', 'in:email,sms'],
        ]);

        return (string) $request->string('method');
    }

    protected function normalizeMobile(string $mobile): string
    {
        return preg_replace('/[^\d+]/', '', $mobile) ?? $mobile;
    }

    protected function findUserByMobile(string $mobile): ?object
    {
        return null;
    }

    protected function panelRedirector(): PanelRedirector
    {
        return app(PanelRedirector::class);
    }

    protected function getLoginRouteName(): string
    {
        return $this->getRouteNamePrefix() . '.login';
    }

    protected function getOtpRequestRouteName(): string
    {
        return $this->getRouteNamePrefix() . '.login.otp.request';
    }

    protected function getOtpSendRouteName(): string
    {
        return $this->getRouteNamePrefix() . '.login.otp.send';
    }

    protected function getOtpVerifyRouteName(): string
    {
        return $this->getRouteNamePrefix() . '.login.otp.verify';
    }

    protected function getOtpAuthenticateRouteName(): string
    {
        return $this->getRouteNamePrefix() . '.login.otp.authenticate';
    }

    protected function getOtpCacheKey(string $identifier, string $method): string
    {
        return sprintf('login_otp:%s:%s:%s', $this->getRouteNamePrefix(), Str::lower($identifier), $method);
    }

    protected function generateOtpCode(): string
    {
        return str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    protected function sendOtpEmail(object $user, string $code): void
    {
        // Queue the email so the verify page renders immediately — the code is
        // already in Redis with a 10-min TTL, so the user can be waiting on the
        // verify screen before the email lands. Falls back to inline send when
        // QUEUE_CONNECTION=sync.
        Mail::to($user->email)->queue(new LoginOtpMail($code, $this->getRouteNamePrefix()));
    }

    protected function sendOtpSms(object $user, string $code): void
    {
        $this->sendOtpWhatsApp($user, $code);

        $message = "OTP: {$code}, Please use this for login to VIBES Employee KYC System.\nDo not share this. Contact VIBES HR Dept.";

        app(SmsService::class)->send($user->mobile, $message);
    }

    protected function sendOtpWhatsApp(object $user, string $code): void
    {
        $template = config('services.interakt.login_otp_template');

        if (! $template) {
            Log::warning('[OTP] INTERAKT_LOGIN_OTP_TEMPLATE is not configured; WhatsApp OTP not sent.');

            return;
        }

        [$countryCode, $phoneNumber] = $this->splitMobile($user->mobile);

        try {
            app(InteraktWhatsAppSender::class)->sendTemplate(
                countryCode: $countryCode,
                phoneNumber: $phoneNumber,
                templateName: $template,
                bodyValues: [$code],
                callbackData: 'Login OTP',
            );
        } catch (Throwable $e) {
            Log::error("[OTP] WhatsApp OTP send failed for {$user->mobile}: {$e->getMessage()}");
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

    protected function authenticateOtpUser(object $user, Request $request): RedirectResponse
    {
        Auth::guard($this->getAuthGuardName())->login($user);

        $request->session()->regenerate();

        return redirect($this->panelRedirector()->intendedUrlForGuard($this->getAuthGuardName()));
    }

    protected function getAuthGuardName(): string
    {
        return property_exists($this, 'guard') ? $this->guard : 'web';
    }

    abstract protected function getRouteNamePrefix(): string;
    abstract protected function getAuthViewPrefix(): string;
    abstract protected function findUserByEmail(string $email): ?object;
    abstract protected function throttleKey(Request $request): string;
}
