<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Emailed one-time code used to confirm a sensitive action for accounts that
 * have no password to confirm with.
 *
 * Only the `web` (admin) guard stores a password; students, trainers and
 * centers sign in with OTP and their tables have no password column, so a
 * "re-enter your password" prompt is impossible for them. This concern is the
 * stand-in: a 6-digit code, hashed and short-lived in the cache, mailed to the
 * address on file.
 *
 * The consumer supplies the guard via deviceGuard(), which also namespaces the
 * cache key so a code issued for one guard cannot be replayed against another.
 */
trait ConfirmsWithEmailOtp
{
    abstract protected function deviceGuard(): string;

    /**
     * Generate a code and email it to the signed-in account.
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $user = Auth::guard($this->deviceGuard())->user();

        if (! $user) {
            return response()->json(['message' => __('Unauthenticated.')], 401);
        }

        if (empty($user->email)) {
            return response()->json(['message' => __('No email is on file for your account.')], 422);
        }

        $code = (string) random_int(100000, 999999);

        // Store hashed, short-lived, server-side — never trust a client copy.
        Cache::put($this->otpCacheKey($user), Hash::make($code), now()->addMinutes(10));

        try {
            Mail::raw(
                __('Your verification code is :code. It expires in 10 minutes. If you did not request this, you can ignore this email.', ['code' => $code]),
                fn ($message) => $message->to($user->email)->subject(__('Your verification code'))
            );
        } catch (\Throwable $e) {
            Log::warning("Logout OTP email failed for {$this->deviceGuard()} {$user->getAuthIdentifier()}: ".$e->getMessage());

            return response()->json(['message' => __('Could not send the code right now. Please try again later.')], 500);
        }

        return response()->json([
            'message' => __('A verification code has been sent to :email.', ['email' => $this->maskEmail($user->email)]),
        ]);
    }

    /**
     * Validate the submitted OTP, throwing a ValidationException (in the given
     * error bag) when it is missing, wrong, or expired. Consumes the code on
     * success so it cannot be replayed.
     */
    protected function verifyOtp(Request $request, $user, string $bag = 'default'): void
    {
        $request->validateWithBag($bag, [
            'otp' => ['required', 'string'],
        ]);

        $hashed = Cache::get($this->otpCacheKey($user));

        if (! $hashed || ! Hash::check((string) $request->input('otp'), $hashed)) {
            throw ValidationException::withMessages([
                'otp' => __('Invalid or expired verification code.'),
            ])->errorBag($bag);
        }

        Cache::forget($this->otpCacheKey($user));
    }

    /**
     * Cache key holding the hashed OTP, namespaced per guard.
     */
    protected function otpCacheKey($user): string
    {
        return "{$this->deviceGuard()}_logout_otp:{$user->getAuthIdentifier()}";
    }

    /**
     * Mask an email for display, e.g. "jo***@example.com".
     */
    protected function maskEmail(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $visible = mb_substr($name, 0, min(2, mb_strlen($name)));

        return $visible.str_repeat('*', max(1, mb_strlen($name) - mb_strlen($visible))).'@'.$domain;
    }
}
