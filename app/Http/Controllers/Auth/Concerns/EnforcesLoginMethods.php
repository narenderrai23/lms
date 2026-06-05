<?php

namespace App\Http\Controllers\Auth\Concerns;

use App\Support\LoginMethods;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

/**
 * Server-side enforcement of the admin-configured login methods.
 *
 * The login views hide disabled methods, but these guards make the rule
 * un-bypassable: hitting a disabled method's route directly (e.g. a bookmarked
 * OTP URL) is rejected here rather than silently working.
 *
 * Relies on getAuthGuardName() provided by HandlesOtpLogin.
 */
trait EnforcesLoginMethods
{
    /**
     * When password login is disabled for this guard, send the visitor to the
     * OTP login screen instead of showing an empty password form. Returns null
     * when password login is enabled (the caller should render normally).
     */
    protected function redirectIfPasswordLoginDisabled(): ?RedirectResponse
    {
        $guard = $this->getAuthGuardName();

        if (LoginMethods::passwordEnabled($guard)) {
            return null;
        }

        // Password is off — fall back to OTP if any OTP channel is available.
        if (LoginMethods::otpEnabled($guard)) {
            return redirect()->route($this->getOtpRequestRouteName());
        }

        // No method at all: let the login view render its "unavailable" notice.
        return null;
    }

    /**
     * Abort the password login flow if password login is disabled for this guard.
     */
    protected function ensurePasswordLoginEnabled(): void
    {
        if (! LoginMethods::passwordEnabled($this->getAuthGuardName())) {
            throw ValidationException::withMessages([
                'email' => __('Password login is not available. Please use a one-time code instead.'),
            ]);
        }
    }

    /**
     * Abort any OTP flow if no OTP method is enabled for this guard.
     */
    protected function ensureOtpLoginEnabled(): void
    {
        if (! LoginMethods::otpEnabled($this->getAuthGuardName())) {
            throw ValidationException::withMessages([
                'email' => __('One-time code login is not available for this account type.'),
            ]);
        }
    }

    /**
     * Abort a specific OTP channel ("email"/"sms") if that method is disabled.
     */
    protected function ensureOtpChannelEnabled(string $channel): void
    {
        if (! LoginMethods::otpChannelEnabled($this->getAuthGuardName(), $channel)) {
            $field = $channel === 'sms' ? 'mobile' : 'email';

            throw ValidationException::withMessages([
                $field => __('This one-time code method is not available.'),
            ]);
        }
    }
}
