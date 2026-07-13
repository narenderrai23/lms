<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Log Viewer — admin-chromed wrapper
|--------------------------------------------------------------------------
|
| The opcodesio/log-viewer SPA is served (via config('log-viewer.route_path'))
| at `admin/log-viewer/embed`. This route renders it inside the backend admin
| layout by embedding that path in an iframe — which sandboxes the SPA's global
| Tailwind preflight so it can't bleed into the admin theme.
|
| Same middleware as the log-viewer UI so access stays consistent.
|
*/
Route::middleware(['web', 'auth', 'permission:view_logs'])
    ->get('admin/log-viewer', fn () => view('logviewer::embed'))
    ->name('backend.log-viewer');
