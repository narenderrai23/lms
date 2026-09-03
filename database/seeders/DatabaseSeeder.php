<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Traits\AutoDiscoverModuleSeeders;
use Database\Seeders\Auth\PortalRoleAssignmentSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Modules\Center\database\seeders\CenterDatabaseSeeder;
use Modules\Course\database\seeders\CourseDatabaseSeeder;
use Modules\MailManager\database\seeders\MailManagerDatabaseSeeder;
use Modules\Student\database\seeders\StudentDatabaseSeeder;
use Modules\Trainer\database\seeders\TrainerDatabaseSeeder;

class DatabaseSeeder extends Seeder
{
    use AutoDiscoverModuleSeeders;

    /**
     * Run command:
     * php artisan db:seed --class="Database\\Seeders\\DatabaseSeeder"
     */

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();

        // Always run essential seeders
        $this->call(AuthTableSeeder::class);

        // Seed Center module data
        $this->call(CenterDatabaseSeeder::class);

        // Seed course catalogue
        $this->call(CourseDatabaseSeeder::class);

        // Seed portal login accounts and sample data
        $this->call(StudentDatabaseSeeder::class);
        $this->call(TrainerDatabaseSeeder::class);

        // Seed default email templates (welcome, password reset, …)
        $this->call(MailManagerDatabaseSeeder::class);

        // Last: every Center / Trainer above must end up holding its panel's
        // role, or the permission-gated portal routes lock them out. Runs here
        // because the role seeders execute before the accounts exist.
        $this->call(PortalRoleAssignmentSeeder::class);

        Schema::enableForeignKeyConstraints();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
    }

    /**
     * Determine if dummy data should be seeded.
     */
    protected function shouldSeedDummyData(): bool
    {
        // Check environment variable first
        if (env('SEED_DUMMY_DATA') !== null) {
            return env('SEED_DUMMY_DATA', true);
        }

        // Check for command line option
        if (isset($_SERVER['argv']) && in_array('--no-dummy', $_SERVER['argv'])) {
            return false;
        }

        // Default to seeding dummy data
        return true;
    }

    /**
     * Call dummy data module seeders for development/testing purposes.
     * Category, Tag, and Post modules have been removed.
     */
    protected function callDummyDataSeeders(): void
    {
        // No dummy data modules configured
    }
}
