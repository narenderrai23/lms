<?php

namespace Modules\Attendance\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Creates the backend permissions for the attendance screens
 * (view_attendances, add_attendances, edit_attendances, delete_attendances,
 * restore_attendances). "super admin" bypasses permissions entirely; grant
 * these to other roles from the admin panel as needed.
 *
 * Run: php artisan db:seed --class="Modules\\Attendance\\database\\seeders\\AttendanceDatabaseSeeder"
 */
class AttendanceDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('auth:permissions', ['name' => 'attendances']);

        echo Artisan::output();
    }
}
