<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Mints the one-time signed "magic link" URLs consumed by
 * App\Http\Controllers\Backend\MagicLinkController::login().
 *
 * Issuing is deliberately separate from authorising: this class only creates a
 * token once its caller has decided the request is allowed. Two callers do that
 * today — an admin holding the generate_magic_link permission (any panel), and
 * a trainer issuing for a student at one of their own centers.
 */
final class MagicLinkIssuer
{
    /** Minutes a freshly-minted link stays valid. */
    public const TTL_MINUTES = 15;

    /**
     * Cache key for a one-time login token.
     */
    public static function tokenKey(string $token): string
    {
        return 'magic_link:'.$token;
    }

    /**
     * Mint a single-use signed URL for the given panel and user id, shaped as
     * the JSON body the magic-link modal script expects.
     *
     * @return array{url: string, name: string, label: string, expires_at: string, expires_in: string}
     */
    public function issue(string $type, int $id, string $label, string $name): array
    {
        $expiresAt = now()->addMinutes(self::TTL_MINUTES);

        // One-time token: stored in the cache and consumed on first use, so the
        // link works exactly once (the signed URL's own expiry still caps its
        // lifetime at TTL_MINUTES).
        $token = Str::random(48);

        Cache::put(self::tokenKey($token), [
            'type' => $type,
            'id'   => $id,
        ], $expiresAt);

        return [
            'url' => URL::temporarySignedRoute('magic-link.login', $expiresAt, [
                'type'  => $type,
                'id'    => $id,
                'token' => $token,
            ]),
            'name'       => $name,
            'label'      => $label,
            'expires_at' => $expiresAt->toIso8601String(),
            'expires_in' => __(':minutes minutes', ['minutes' => self::TTL_MINUTES]),
        ];
    }
}
