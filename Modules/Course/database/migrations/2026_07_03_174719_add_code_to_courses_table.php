<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add column only if it doesn't exist.
        if (! Schema::hasColumn('courses', 'code')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->string('code', 20)->nullable()->after('id');
            });

            // Populate existing rows portably (avoid MySQL-only CONCAT/LPAD so
            // this also runs on sqlite for the test suite).
            foreach (DB::table('courses')->whereNull('code')->orderBy('id')->pluck('id') as $id) {
                DB::table('courses')->where('id', $id)->update([
                    'code' => 'CRS'.str_pad((string) $id, 3, '0', STR_PAD_LEFT),
                ]);
            }

            // Enforce NOT NULL via the schema builder (native, driver-agnostic).
            Schema::table('courses', function (Blueprint $table) {
                $table->string('code', 20)->nullable(false)->change();
            });
        }

        // Add the unique index only if it isn't already present.
        if (! $this->hasIndex('uq_courses_code')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->unique('code', 'uq_courses_code');
            });
        }
    }

    public function down(): void
    {
        if ($this->hasIndex('uq_courses_code')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->dropUnique('uq_courses_code');
            });
        }

        if (Schema::hasColumn('courses', 'code')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->dropColumn('code');
            });
        }
    }

    private function hasIndex(string $name): bool
    {
        return collect(Schema::getIndexes('courses'))
            ->contains(fn ($index) => ($index['name'] ?? null) === $name);
    }
};
