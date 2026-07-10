<?php

use Illuminate\Support\Facades\Route;
use Modules\SmsManager\Http\Controllers\Backend\SmsSettingController;

/*
|--------------------------------------------------------------------------
| SmsManager Module Web Routes
|--------------------------------------------------------------------------
*/

// ── Admin backend — SMS/WhatsApp settings (web guard + view_backend) ───────
Route::prefix('admin')->name('backend.')->middleware(['web', 'auth', 'can:view_backend'])->group(function () {
    // SMS gateway + WhatsApp (Interakt) settings — reuses the existing edit_settings permission.
    Route::middleware(['can:edit_settings'])->group(function () {
        Route::get('sms-settings', [SmsSettingController::class, 'index'])->name('sms-settings.index');
        Route::post('sms-settings', [SmsSettingController::class, 'store'])->name('sms-settings.store');
        Route::post('sms-settings/test-sms', [SmsSettingController::class, 'testSms'])->name('sms-settings.test-sms');
        Route::post('sms-settings/test-whatsapp', [SmsSettingController::class, 'testWhatsapp'])->name('sms-settings.test-whatsapp');
    });
});
