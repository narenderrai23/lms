<?php

use Illuminate\Support\Facades\Route;
use Modules\Settings\Http\Controllers\EnvSettingController;
use Modules\Settings\Http\Controllers\LoginMethodController;
use Modules\Settings\Http\Controllers\SettingController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

/*
 * Backend Routes
 * These routes need view-backend permission
 */
Route::group(['prefix' => 'admin', 'as' => 'backend.', 'middleware' => ['web', 'auth', 'can:view_backend']], function () {
    /*
     * Settings Routes
     */
    Route::group(['middleware' => ['can:edit_settings']], function () {
        $module_name = 'settings';
        Route::get("{$module_name}", [SettingController::class, 'index'])->name("{$module_name}.index");
        Route::post("{$module_name}", [SettingController::class, 'store'])->name("{$module_name}.store");

        // Per-role login method controls (password / email OTP / phone OTP).
        Route::get('login-methods', [LoginMethodController::class, 'index'])->name('login-methods.index');
        Route::put('login-methods', [LoginMethodController::class, 'update'])->name('login-methods.update');
    });

    /*
     * Environment Settings — debug mode toggle.
     *
     * Super-admin only via the `manageEnvSettings` gate, NOT `edit_settings`:
     * debug mode surfaces stack traces, env vars and DB credentials on error
     * pages, so it deliberately sits above the rest of the Settings screen.
     */
    Route::group(['middleware' => ['can:manageEnvSettings']], function () {
        Route::get('settings/env', [EnvSettingController::class, 'index'])->name('settings.env.index');
        Route::put('settings/env', [EnvSettingController::class, 'update'])->name('settings.env.update');
    });
});
