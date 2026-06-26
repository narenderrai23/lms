<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A trainer now belongs to MANY centers (was a single center_id). This pivot
 * holds the many-to-many link; the legacy trainers.center_id column is
 * backfilled into it and then dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('center_trainer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trainer_id')->constrained('trainers')->cascadeOnDelete();
            $table->foreignId('center_id')->constrained('centers')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['trainer_id', 'center_id']);
        });

        // Backfill the existing single-center assignment into the pivot.
        if (Schema::hasColumn('trainers', 'center_id')) {
            DB::table('trainers')
                ->whereNotNull('center_id')
                ->select('id', 'center_id')
                ->orderBy('id')
                ->chunk(200, function ($rows) {
                    $now = now();
                    DB::table('center_trainer')->insert(
                        $rows->map(fn ($r) => [
                            'trainer_id' => $r->id,
                            'center_id'  => $r->center_id,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ])->all()
                    );
                });

            Schema::table('trainers', function (Blueprint $table) {
                $table->dropConstrainedForeignId('center_id');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('trainers', 'center_id')) {
            Schema::table('trainers', function (Blueprint $table) {
                $table->foreignId('center_id')->nullable()->after('id')
                    ->constrained('centers')->nullOnDelete();
            });
        }

        // Restore the first center per trainer onto the legacy column.
        DB::table('center_trainer')->orderBy('id')->get()
            ->groupBy('trainer_id')
            ->each(function ($rows, $trainerId) {
                DB::table('trainers')->where('id', $trainerId)
                    ->update(['center_id' => $rows->first()->center_id]);
            });

        Schema::dropIfExists('center_trainer');
    }
};
