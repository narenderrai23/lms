<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The center GST No. and Alternative Mobile fields have been removed from
     * the form, the listing, the model and the create-centers migration, so a
     * fresh install never gets these columns. This migration cleans up
     * databases that were already migrated.
     */
    public function up(): void
    {
        $drop = array_values(array_filter(
            ['gst_no', 'mobile_alt'],
            fn (string $column) => Schema::hasColumn('centers', $column)
        ));

        if ($drop) {
            Schema::table('centers', function (Blueprint $table) use ($drop) {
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
        Schema::table('centers', function (Blueprint $table) {
            if (! Schema::hasColumn('centers', 'mobile_alt')) {
                $table->string('mobile_alt')->nullable()->after('mobile')->comment('Alternative mobile number');
            }
            if (! Schema::hasColumn('centers', 'gst_no')) {
                $table->string('gst_no')->nullable()->after('city')->comment('GST number');
            }
        });
    }
};
