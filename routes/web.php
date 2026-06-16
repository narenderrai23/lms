<?php

use App\Http\Controllers\Backend\LoggedInDevicesController;
use App\Http\Controllers\Backend\MagicLinkController;
use App\Http\Controllers\Backend\NotificationsController;
use App\Http\Controllers\Backend\RedisDashboardController;
use App\Http\Controllers\Backend\RolesController;
use App\Http\Controllers\Backend\UserController as BackendUserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/student/login');
Route::redirect('/login', '/student/login')->name('login');
Route::redirect('/admin', '/admin/dashboard')->name('backend.home');
Route::redirect('/center', '/center/dashboard');
Route::redirect('/trainer', '/trainer/dashboard');
Route::redirect('/student', '/student/dashboard');

/*
|--------------------------------------------------------------------------
| Auth Routes
|--------------------------------------------------------------------------
*/
require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Frontend Routes
|--------------------------------------------------------------------------
*/

// Named 'home' — used by auth redirects, layouts, etc.
// Route::get('/', function () {
//     if (!auth()->check()) {
//         return redirect()->route('login');
//     }else{
//         return redirect()->route('admin.dashboard');
//     }
//     // Note: You should also define what happens if they are NOT logged in!
// });

// Passwordless "magic link" login (issued from the admin panel). The signed
// middleware validates the signature + expiry minted by MagicLinkController.
Route::get('magic-link/{type}/{id}', [MagicLinkController::class, 'login'])
    ->whereIn('type', ['student', 'trainer', 'center'])
    ->whereNumber('id')
    ->middleware('signed')
    ->name('magic-link.login');

/*
|--------------------------------------------------------------------------
| Backend Routes
|--------------------------------------------------------------------------
*/
Route::group(['prefix' => 'admin', 'as' => 'backend.', 'middleware' => ['auth:web', 'can:view_backend']], function () {

    // Magic Link login generation (student / trainer / center panels)
    Route::post('magic-link/{type}/{id}', [MagicLinkController::class, 'generate'])
        ->whereIn('type', ['student', 'trainer', 'center'])
        ->whereNumber('id')
        ->middleware('can:generate_magic_link')
        ->name('magic-link.generate');

    // Redis Management
    Route::get('redis', [RedisDashboardController::class, 'index'])->name('redis.index');
    Route::post('redis/ping', [RedisDashboardController::class, 'ping'])->name('redis.ping');
    Route::post('redis/flush-cache', [RedisDashboardController::class, 'flushCache'])->name('redis.flush-cache');
    Route::post('redis/flush-sessions', [RedisDashboardController::class, 'flushSessions'])->name('redis.flush-sessions');

    // Logged In Devices (active sessions for the current admin)
    Route::get('devices', [LoggedInDevicesController::class, 'index'])->name('devices.index');
    Route::post('devices/logout-others', [LoggedInDevicesController::class, 'logoutOthers'])->name('devices.logout-others');
    Route::post('devices/logout-all', [LoggedInDevicesController::class, 'logoutAll'])->name('devices.logout-all');

    // Notifications
    $module_name = 'notifications';
    Route::get("{$module_name}", [NotificationsController::class, 'index'])->name("{$module_name}.index");
    Route::get("{$module_name}/markAllAsRead", [NotificationsController::class, 'markAllAsRead'])->name("{$module_name}.markAllAsRead");
    Route::delete("{$module_name}/deleteAll", [NotificationsController::class, 'deleteAll'])->name("{$module_name}.deleteAll");
    Route::get("{$module_name}/{id}", [NotificationsController::class, 'show'])->name("{$module_name}.show");

    // Roles
    $module_name = 'roles';
    Route::resource("{$module_name}", RolesController::class);

    // Users
    $module_name = 'users';
    Route::get("{$module_name}/{id}/resend-email-confirmation", [BackendUserController::class, 'emailConfirmationResend'])->name("{$module_name}.emailConfirmationResend");
    Route::delete("{$module_name}/user-provider-destroy", [BackendUserController::class, 'userProviderDestroy'])->name("{$module_name}.userProviderDestroy");
    Route::get("{$module_name}/{id}/change-password", [BackendUserController::class, 'changePassword'])->name("{$module_name}.changePassword");
    Route::patch("{$module_name}/{id}/change-password", [BackendUserController::class, 'changePasswordUpdate'])->name("{$module_name}.changePasswordUpdate");
    Route::get("{$module_name}/trashed", [BackendUserController::class, 'trashed'])->name("{$module_name}.trashed");
    Route::patch("{$module_name}/{id}/trashed", [BackendUserController::class, 'restore'])->name("{$module_name}.restore");
    Route::patch("{$module_name}/bulk-restore", [BackendUserController::class, 'bulkRestore'])->name("{$module_name}.bulk-restore");
    Route::delete("{$module_name}/bulk-force-delete", [BackendUserController::class, 'bulkForceDelete'])->name("{$module_name}.bulk-force-delete");
    Route::delete("{$module_name}/{id}/force-delete", [BackendUserController::class, 'forceDelete'])->name("{$module_name}.force-delete");
    Route::get("{$module_name}/index_data", [BackendUserController::class, 'index_data'])->name("{$module_name}.index_data");
    Route::get("{$module_name}/index_list", [BackendUserController::class, 'index_list'])->name("{$module_name}.index_list");
    Route::patch("{$module_name}/{id}/block", [BackendUserController::class, 'block'])->name("{$module_name}.block")->middleware('can:block_users');
    Route::patch("{$module_name}/{id}/unblock", [BackendUserController::class, 'unblock'])->name("{$module_name}.unblock")->middleware('can:block_users');
    Route::resource("{$module_name}", BackendUserController::class);
});
