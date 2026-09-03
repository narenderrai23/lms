<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The trainer Address and Bio fields have been removed from the form, the
     * model and the create-trainers migration, so a fresh install never gets
     * these columns. This migration cleans up databases that were already
     * migrated.
     */
    public function up(): void
    {
        $drop = array_values(array_filter(
            ['address', 'bio'],
            fn (string $column) => Schema::hasColumn('trainers', $column)
        ));

        if ($drop) {
            Schema::table('trainers', function (Blueprint $table) use ($drop) {
                $table->dropColumn($drop);
            });
        }
    }

    /**
     * Irreversible in substance — the columns come back empty, since the data
     * they held is gone with them.
     */
    public function down(): void
    {
        Schema::table('trainers', function (Blueprint $table) {
            if (! Schema::hasColumn('trainers', 'address')) {
                $table->text('address')->nullable()->after('date_of_birth');
            }
            if (! Schema::hasColumn('trainers', 'bio')) {
                $table->text('bio')->nullable()->after('experience_years');
            }
        });
    }
};
