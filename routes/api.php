<?php

use App\Http\Controllers\Api\StudentApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Billing → LMS API (v1)
|--------------------------------------------------------------------------
|
| Server-to-server endpoints for the external billing portal. Every route is
| authorised by a shared static key (EnsureBillingApiKey, alias "billing.key")
| and rate-limited. Callers must send:
|
|   Authorization: Bearer <BILLING_API_KEY>     (or  X-Api-Key: <BILLING_API_KEY>)
|   Accept: application/json
|
| These routes are registered under the "/api" prefix by bootstrap/app.php, so
| the full path is e.g.  POST /api/v1/students
|
*/
Route::prefix('v1')
    ->middleware(['billing.key', 'throttle:30,1'])
    ->group(function () {
        Route::post('students', [StudentApiController::class, 'store'])->name('api.v1.students.store');
    });
