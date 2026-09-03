<?php

use App\Http\Controllers\Backend\BackendController;
use App\Http\Controllers\Backend\LoggedInDevicesController;
use App\Http\Controllers\Backend\MagicLinkController;
use App\Http\Controllers\Backend\RedisDashboardController;
use App\Http\Controllers\Backend\RolesController;
use App\Http\Controllers\Backend\UserController as BackendUserController;
use App\Http\Controllers\Frontend\ContactController;
use App\Http\Controllers\Frontend\FrontendController;
use Illuminate\Support\Facades\Route;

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
|
| The public website is a single page: home, the course catalogue (details
| open in modals), about, centers and the contact form are sections of "/"
| reached through #anchors; only the legal pages are separate. Everything
| here is guest-accessible; the portals (student / trainer / center / admin)
| keep their own login pages and are linked from the header.
| Controllers: app/Http/Controllers/Frontend, views: resources/views/frontend.
|
*/
Route::name('frontend.')->group(function () {
    Route::get('/', [FrontendController::class, 'index'])->name('index');

    Route::post('contact', [ContactController::class, 'send'])
        ->middleware('throttle:5,1')
        ->name('contact.send');

    Route::get('privacy', [FrontendController::class, 'privacy'])->name('privacy');
    Route::get('terms', [FrontendController::class, 'terms'])->name('terms');
});

// The former multi-page URLs jump to the matching section of the single page
// (a course's modal for /courses/{slug}; /contact keeps its ?course= pre-selection).
Route::redirect('/about', '/#about');
Route::redirect('/courses', '/#courses');
Route::redirect('/centers', '/#centers');
Route::get('courses/{slug}', [FrontendController::class, 'course']);
Route::get('contact', [FrontendController::class, 'contact']);

// Named 'home' — referenced by auth redirects (e.g. SocialLoginController).
Route::redirect('/home', '/')->name('home');

// Passwordless "magic link" login (issued from the admin panel). The signed
// middleware validates the signature + expiry minted by MagicLinkController.
Route::get('magic-link/{type}/{id}', [MagicLinkController::class, 'show'])
    ->whereIn('type', ['student', 'trainer', 'center'])
    ->whereNumber('id')
    ->middleware('signed')
    ->name('magic-link.login');

Route::post('magic-link/{type}/{id}', [MagicLinkController::class, 'login'])
    ->whereIn('type', ['student', 'trainer', 'center'])
    ->whereNumber('id')
    ->name('magic-link.complete');

/*
|--------------------------------------------------------------------------
| Backend Routes
|--------------------------------------------------------------------------
*/

// Admin dashboard — where an admin lands after logging in. Named `admin.`
// rather than `backend.` because that is the name the whole panel links to.
Route::group(['prefix' => 'admin', 'as' => 'admin.', 'middleware' => ['auth:web']], function () {
    Route::get('dashboard', [BackendController::class, 'index'])->name('dashboard');
});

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

    // Queue Manager — Laravel Horizon embedded in the admin layout (super admin only,
    // reusing the viewHorizon gate defined in App\Providers\HorizonServiceProvider).
    Route::get('queue-manager', fn () => view('backend.horizon'))
        ->middleware('can:viewHorizon')->name('queue-manager');

    // Logged In Devices (active sessions for the current admin)
    Route::get('devices', [LoggedInDevicesController::class, 'index'])->name('devices.index');
    Route::post('devices/logout-others', [LoggedInDevicesController::class, 'logoutOthers'])->name('devices.logout-others');
    Route::post('devices/logout-all', [LoggedInDevicesController::class, 'logoutAll'])->name('devices.logout-all');

    // Roles
    $module_name = 'roles';
    Route::resource("{$module_name}", RolesController::class);

    // Users
    $module_name = 'users';
    Route::get("{$module_name}/{id}/resend-email-confirmation", [BackendUserController::class, 'emailConfirmationResend'])->name("{$module_name}.emailConfirmationResend");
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
