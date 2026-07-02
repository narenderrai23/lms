<?php

use Illuminate\Support\Facades\Route;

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
*
* Backend Routes
*
* --------------------------------------------------------------------
*/
Route::group(['namespace' => '\Modules\Assessment\Http\Controllers\Backend', 'as' => 'backend.', 'middleware' => ['web', 'auth', 'can:view_backend'], 'prefix' => 'admin'], function () {
    /*
    * These routes need view-backend permission
    * (good if you want to allow more than one group in the backend,
    * then limit the backend features by different roles or permissions)
    *
    * Note: Administrator has all permissions so you do not have to specify the administrator role everywhere.
    */

    /*
     *
     *  Backend Assessments Routes
     *
     * ---------------------------------------------------------------------
     */
    $module_name = 'assessments';
    $controller_name = 'AssessmentsController';
    Route::get("$module_name/index_list", ['as' => "$module_name.index_list", 'uses' => "$controller_name@index_list"]);
    Route::get("$module_name/index_data", ['as' => "$module_name.index_data", 'uses' => "$controller_name@index_data"]);
    Route::get("$module_name/trashed", ['as' => "$module_name.trashed", 'uses' => "$controller_name@trashed"]);
    Route::patch("$module_name/trashed/{id}", ['as' => "$module_name.restore", 'uses' => "$controller_name@restore"]);
    Route::resource("$module_name", "$controller_name");

    /*
     *
     *  Backend Assessment Results Routes (read-only student attempt review)
     *
     * ---------------------------------------------------------------------
     */
    Route::get('assessment-results', ['as' => 'assessment-results.index', 'uses' => 'AssessmentResultsController@index']);
    Route::get('assessment-results/{attempt}', ['as' => 'assessment-results.show', 'uses' => 'AssessmentResultsController@show']);

    /*
     *
     *  Translation settings — assessment auto-translation config (enable, driver, models)
     *
     * ---------------------------------------------------------------------
     */
    Route::get('translation-settings', ['as' => 'translation-settings.index', 'uses' => 'TranslationSettingsController@index'])->middleware('can:edit_settings');
    Route::put('translation-settings', ['as' => 'translation-settings.update', 'uses' => 'TranslationSettingsController@update'])->middleware('can:edit_settings');
    Route::post('translation-settings/test', ['as' => 'translation-settings.test', 'uses' => 'TranslationSettingsController@test'])->middleware('can:edit_settings');
});
