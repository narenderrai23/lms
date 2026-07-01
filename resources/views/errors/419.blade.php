{{--
    419 — CSRF token mismatch / Page Expired.
    Shown instead of Laravel's bare "Page Expired" when a session/CSRF token has
    gone stale (e.g. the page sat idle before a POST). Presents a friendly modal
    with a Log out button that starts a fresh, authenticated session.

    Self-contained (inline styles) so it renders even if app assets are stale.
--}}
@php
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\Route;

    // Point the Log out / Sign in buttons at the section the request came from
    // (admin = web guard by default; student / center / trainer have their own).
    $seg = (string) request()->segment(1); // '' when there's no first segment (root)
    $map = [
        'student' => ['guard' => 'student', 'logout' => 'student.logout', 'login' => 'student.login'],
        'center'  => ['guard' => 'center',  'logout' => 'center.logout',  'login' => 'center.login'],
        'trainer' => ['guard' => 'trainer', 'logout' => 'trainer.logout', 'login' => 'trainer.login'],
    ];
    $ctx = $map[$seg] ?? ['guard' => 'web', 'logout' => 'admin.logout', 'login' => 'admin.login'];

    // Only offer "Log out" when that section's guard is actually signed in — a
    // 419 can also hit a guest/public page, where logging out is meaningless.
    $authed    = Auth::guard($ctx['guard'])->check();
    $logoutUrl = ($authed && Route::has($ctx['logout'])) ? route($ctx['logout']) : null;
    $loginUrl  = Route::has($ctx['login']) ? route($ctx['login']) : url('/');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Session Expired') }} · {{ config('app.name') }}</title>
    <style>
        :root { --brand:#6366f1; --danger:#ef4444; }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: rgba(15, 23, 42, 0.55); padding: 20px; color: #1f2937;
        }
        .modal {
            width: 100%; max-width: 440px; background: #fff; border-radius: 16px;
            box-shadow: 0 24px 60px rgba(0,0,0,.28); overflow: hidden;
            animation: pop .18s ease-out; text-align: center;
        }
        @keyframes pop { from { transform: translateY(10px) scale(.97); opacity: 0; } to { transform: none; opacity: 1; } }
        .modal__body { padding: 32px 28px 8px; }
        .icon {
            width: 64px; height: 64px; margin: 0 auto 18px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            background: #fef2f2; color: var(--danger);
        }
        .icon svg { width: 32px; height: 32px; }
        h1 { font-size: 20px; margin: 0 0 8px; color: #111827; }
        p { margin: 0 0 6px; color: #6b7280; font-size: 14.5px; line-height: 1.55; }
        .code { display: inline-block; margin-top: 10px; font-size: 12px; color: #9ca3af; letter-spacing: .04em; }
        .modal__footer { padding: 22px 28px 28px; display: flex; flex-direction: column; gap: 10px; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 11px 16px; border-radius: 10px; font-size: 14.5px; font-weight: 600;
            text-decoration: none; border: 1px solid transparent; cursor: pointer; width: 100%;
        }
        .btn-primary { background: var(--brand); color: #fff; }
        .btn-primary:hover { background: #4f46e5; }
        .btn-ghost { background: #fff; color: #374151; border-color: #e5e7eb; }
        .btn-ghost:hover { background: #f9fafb; }
        form { margin: 0; }
    </style>
</head>
<body>
    <div class="modal" role="alertdialog" aria-labelledby="t419" aria-describedby="d419">
        <div class="modal__body">
            <div class="icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"></circle>
                    <line x1="12" y1="7" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            </div>
            <h1 id="t419">{{ __('Your session has expired') }}</h1>
            <p id="d419">
                @if ($logoutUrl)
                    {{ __('For your security, this page expired (CSRF token mismatch). Please log out and sign in again to continue.') }}
                @else
                    {{ __('For your security, this page expired (CSRF token mismatch). Please go back and try again.') }}
                @endif
            </p>
            <span class="code">419 · {{ __('Page Expired') }}</span>
        </div>
        <div class="modal__footer">
            @if ($logoutUrl)
                <form method="POST" action="{{ $logoutUrl }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                        {{ __('Log out') }}
                    </button>
                </form>
                <button type="button" class="btn btn-ghost" onclick="history.back()">{{ __('Go back') }}</button>
            @else
                <button type="button" class="btn btn-primary" onclick="history.back()">{{ __('Go back & try again') }}</button>
                <a href="{{ $loginUrl }}" class="btn btn-ghost">{{ __('Go to sign in') }}</a>
            @endif
        </div>
    </div>
</body>
</html>
