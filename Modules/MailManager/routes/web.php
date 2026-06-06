<?php

use Illuminate\Support\Facades\Route;
use Modules\MailManager\Http\Controllers\Backend\EmailTemplatesController;
use Modules\MailManager\Http\Controllers\Backend\MailSettingController;

/*
|--------------------------------------------------------------------------
| MailManager Module Web Routes
|--------------------------------------------------------------------------
*/

// ── Admin backend — mail management (web guard + view_backend) ─────────────────
Route::prefix('admin')->name('backend.')->middleware(['web', 'auth', 'can:view_backend'])->group(function () {
    // Email Templates CRUD (+ test send). Authorizable maps actions to
    // view/add/edit/delete_email_templates permissions.
    $module = 'email_templates';
    Route::get("{$module}/index_data", [EmailTemplatesController::class, 'index_data'])->name("{$module}.index_data");
    Route::post("{$module}/{id}/test", [EmailTemplatesController::class, 'test'])->name("{$module}.test");
    Route::resource($module, EmailTemplatesController::class);

    // Mail (SMTP) settings — reuses the existing edit_settings permission.
    Route::middleware(['can:edit_settings'])->group(function () {
        Route::get('mail-settings', [MailSettingController::class, 'index'])->name('mail-settings.index');
        Route::post('mail-settings', [MailSettingController::class, 'store'])->name('mail-settings.store');
        Route::post('mail-settings/test', [MailSettingController::class, 'test'])->name('mail-settings.test');
    });
});
