<?php

use Illuminate\Support\Facades\Route;
use Modules\Center\Http\Controllers\Auth\LoginController;
use Modules\Center\Http\Controllers\Portal\LoggedInDevicesController;
use Modules\Center\Http\Controllers\Portal\StudentsController;

/*
|--------------------------------------------------------------------------
| Center Module Web Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';

// ── Authenticated center routes ──────────────────────────────────────
// Permissions resolve on the `center` guard, which AuthenticateGuard makes the
// request's default via Auth::shouldUse() — see docs/ROLES_AND_PERMISSIONS.md §5.2.
// Gated per route rather than per group: that is what makes the read/write split
// in the role matrix real, and it matches the admin backend's convention.
Route::prefix('center')->name('center.')->middleware(['web', 'auth.guard:center'])->group(function () {
    Route::get('dashboard', fn () => view('center::portal.dashboard'))
        ->middleware('can:view_dashboard')->name('dashboard');

    // Students assigned to this center (scoped to the logged-in center only)
    Route::get('students', [StudentsController::class, 'index'])
        ->middleware('can:view_students')->name('students.index');

    // Logged In Devices (active sessions for the current center user)
    Route::get('devices', [LoggedInDevicesController::class, 'index'])
        ->middleware('can:view_devices')->name('devices.index');
    Route::post('devices/logout-others', [LoggedInDevicesController::class, 'logoutOthers'])
        ->middleware('can:manage_devices')->name('devices.logout-others');
    Route::post('devices/logout-all', [LoggedInDevicesController::class, 'logoutAll'])
        ->middleware('can:manage_devices')->name('devices.logout-all');
    Route::post('devices/send-otp', [LoggedInDevicesController::class, 'sendOtp'])
        ->middleware('can:manage_devices')->name('devices.send-otp');
});

/*
 * Backend Routes
 */
Route::group([
    'namespace'  => '\Modules\Center\Http\Controllers\Backend',
    'as'         => 'backend.',
    'middleware' => ['web', 'auth', 'can:view_backend'],
    'prefix'     => 'admin',
], function () {

    /*
     * Centers
     */
    $module_name     = 'centers';
    $controller_name = 'CentersController';
    Route::get("$module_name/select2",    ['as' => "$module_name.select2",    'uses' => "$controller_name@select2"]);
    Route::get("$module_name/index_list", ['as' => "$module_name.index_list", 'uses' => "$controller_name@index_list"]);
    Route::get("$module_name/index_data", ['as' => "$module_name.index_data", 'uses' => "$controller_name@index_data"]);
    Route::get("$module_name/trashed",    ['as' => "$module_name.trashed",    'uses' => "$controller_name@trashed"]);
    Route::patch("$module_name/trashed/{id}", ['as' => "$module_name.restore", 'uses' => "$controller_name@restore"]);
    Route::patch("$module_name/bulk-restore", ['as' => "$module_name.bulk-restore", 'uses' => "$controller_name@bulkRestore"]);
    Route::delete("$module_name/bulk-force-delete", ['as' => "$module_name.bulk-force-delete", 'uses' => "$controller_name@bulkForceDelete"]);
    Route::delete("$module_name/trashed/{id}/force", ['as' => "$module_name.force-delete", 'uses' => "$controller_name@forceDelete"]);
    Route::resource("$module_name", "$controller_name");

    /*
     * Countries
     */
    $module_name     = 'countries';
    $controller_name = 'CountriesController';
    Route::get("$module_name/select2",    ['as' => "$module_name.select2",    'uses' => "$controller_name@select2"]);
    Route::get("$module_name/index_list", ['as' => "$module_name.index_list", 'uses' => "$controller_name@index_list"]);
    Route::get("$module_name/index_data", ['as' => "$module_name.index_data", 'uses' => "$controller_name@index_data"]);
    Route::get("$module_name/trashed",    ['as' => "$module_name.trashed",    'uses' => "$controller_name@trashed"]);
    Route::patch("$module_name/trashed/{id}", ['as' => "$module_name.restore", 'uses' => "$controller_name@restore"]);
    Route::patch("$module_name/bulk-restore", ['as' => "$module_name.bulk-restore", 'uses' => "$controller_name@bulkRestore"]);
    Route::delete("$module_name/bulk-force-delete", ['as' => "$module_name.bulk-force-delete", 'uses' => "$controller_name@bulkForceDelete"]);
    Route::delete("$module_name/trashed/{id}/force", ['as' => "$module_name.force-delete", 'uses' => "$controller_name@forceDelete"]);
    Route::resource("$module_name", "$controller_name");

    /*
     * States
     */
    $module_name     = 'states';
    $controller_name = 'StatesController';
    Route::get("$module_name/index_list", ['as' => "$module_name.index_list", 'uses' => "$controller_name@index_list"]);
    Route::get("$module_name/index_data", ['as' => "$module_name.index_data", 'uses' => "$controller_name@index_data"]);
    Route::get("$module_name/trashed",    ['as' => "$module_name.trashed",    'uses' => "$controller_name@trashed"]);
    Route::patch("$module_name/trashed/{id}", ['as' => "$module_name.restore", 'uses' => "$controller_name@restore"]);
    Route::patch("$module_name/bulk-restore", ['as' => "$module_name.bulk-restore", 'uses' => "$controller_name@bulkRestore"]);
    Route::delete("$module_name/bulk-force-delete", ['as' => "$module_name.bulk-force-delete", 'uses' => "$controller_name@bulkForceDelete"]);
    Route::delete("$module_name/trashed/{id}/force", ['as' => "$module_name.force-delete", 'uses' => "$controller_name@forceDelete"]);
    Route::resource("$module_name", "$controller_name");

    /*
     * AJAX helpers — dependent dropdowns
     */
    Route::get('ajax/states-by-country/{country_id}', ['as' => 'ajax.states_by_country', 'uses' => 'AjaxController@statesByCountry']);
});
