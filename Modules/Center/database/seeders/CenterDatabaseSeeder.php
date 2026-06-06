<?php

namespace Modules\Center\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class CenterDatabaseSeeder extends Seeder
{
    /**
     * Run command:
     * php artisan db:seed --class="Modules\\Center\\database\\seeders\\CenterDatabaseSeeder"
     */

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Driver-agnostic FK toggle (raw SET FOREIGN_KEY_CHECKS is MySQL-only and
        // breaks on the SQLite test database).
        Schema::disableForeignKeyConstraints();

        // Seed countries first (states depend on countries)
        $this->call(CountrySeeder::class);
        echo " Insert: countries\n";

        // Seed states (depends on countries)
        $this->call(StateSeeder::class);
        echo " Insert: states\n";

        // Seed centers from public/center_master.csv
        $this->call(CenterMasterSeeder::class);
        echo " Insert: centers\n\n";

        // Seed the center portal login (a Center is now its own login account)
        $this->call(CenterLoginSeeder::class);
        echo " Insert: center login\n\n";

        Schema::enableForeignKeyConstraints();
    }
}
