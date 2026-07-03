<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authorises server-to-server billing API calls with a shared static key.
 *
 * The billing portal sends the key as `Authorization: Bearer <key>` (or the
 * `X-Api-Key` header). It is compared to config('services.billing.api_key')
 * (env BILLING_API_KEY) in constant time. The request is rejected when the key
 * is unset on the server (fail closed), missing on the request, or wrong.
 */
class EnsureBillingApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.billing.api_key');
        $provided = (string) ($request->bearerToken() ?: $request->header('X-Api-Key', ''));

        if ($expected === '' || $provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['message' => 'Unauthorized.'], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
