<?php

namespace App\Support;

use Modules\Settings\Models\Setting;

/**
 * Central source of truth for which login methods are enabled per guard.
 *
 * Methods are toggled by the admin from the Settings screen (Login Methods tab)
 * and stored in the `settings` table under keys of the form:
 *
 *     login_{guard}_{method}   e.g. login_student_email_otp
 *
 * A missing setting defaults to ENABLED, so existing installations keep every
 * login method available until an admin explicitly turns one off.
 */
class LoginMethods
{
    /** Guards that have configurable login methods. */
    public const GUARDS = ['web', 'student', 'trainer', 'center'];

    /** Available login methods. */
    public const METHODS = ['password', 'email_otp', 'phone_otp'];

    /**
     * Methods each guard may use. Password login is admin-only: students,
     * trainers and centers sign in with OTP (their accounts are created
     * without a password from the backend forms).
     */
    public const GUARD_METHODS = [
        'web'     => ['password', 'email_otp', 'phone_otp'],
        'student' => ['email_otp', 'phone_otp'],
        'trainer' => ['email_otp', 'phone_otp'],
        'center'  => ['email_otp', 'phone_otp'],
    ];

    /** Human friendly guard labels for the settings UI. */
    public const GUARD_LABELS = [
        'web'     => 'Admin',
        'student' => 'Student',
        'trainer' => 'Trainer',
        'center'  => 'Center',
    ];

    /** Human friendly method labels for the settings UI. */
    public const METHOD_LABELS = [
        'password'  => 'Password Login',
        'email_otp' => 'Email OTP Login',
        'phone_otp' => 'Phone OTP Login',
    ];

    /**
     * Build the setting key for a guard/method pair.
     */
    public static function key(string $guard, string $method): string
    {
        return "login_{$guard}_{$method}";
    }

    /**
     * May the guard use this method at all? Unlike enabled(), this is a hard
     * rule (not admin-configurable): password login exists only for admins.
     */
    public static function available(string $guard, string $method): bool
    {
        return in_array($method, self::GUARD_METHODS[$guard] ?? [], true);
    }

    /**
     * Is the given login method enabled for the guard?
     * Defaults to true when the setting has never been saved.
     */
    public static function enabled(string $guard, string $method): bool
    {
        if (! self::available($guard, $method)) {
            return false;
        }

        $value = Setting::get(self::key($guard, $method));

        // Never configured -> default ON. Otherwise honour the stored 0/1.
        if ($value === null) {
            return true;
        }

        return (bool) (int) $value;
    }

    public static function passwordEnabled(string $guard): bool
    {
        return self::enabled($guard, 'password');
    }

    /**
     * Is OTP login (email and/or phone) available at all for the guard?
     * Used to decide whether to show the "Sign in with OTP" link.
     */
    public static function otpEnabled(string $guard): bool
    {
        return self::enabled($guard, 'email_otp') || self::enabled($guard, 'phone_otp');
    }

    /**
     * Map an OTP delivery channel ("email"/"sms") to its method key and check it.
     */
    public static function otpChannelEnabled(string $guard, string $channel): bool
    {
        $method = $channel === 'sms' ? 'phone_otp' : 'email_otp';

        return self::enabled($guard, $method);
    }

    /**
     * How many methods are currently enabled for the guard.
     * Used by the lockout guard when saving settings.
     */
    public static function enabledCount(string $guard): int
    {
        return collect(self::METHODS)
            ->filter(fn (string $method) => self::enabled($guard, $method))
            ->count();
    }
}
