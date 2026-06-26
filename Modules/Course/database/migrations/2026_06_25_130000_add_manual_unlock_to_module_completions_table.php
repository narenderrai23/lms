<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-student manual module unlock. A trainer can unlock a specific module
     * for a specific enrollment, overriding the sequential lock. Tracks who
     * unlocked it and when for auditing.
     */
    public function up(): void
    {
        Schema::table('module_completions', function (Blueprint $table) {
            $table->boolean('manually_unlocked')->default(false)->after('trainer_approved');
            $table->foreignId('unlocked_by')->nullable()->after('manually_unlocked')
                ->constrained('trainers')->nullOnDelete();
            $table->timestamp('unlocked_at')->nullable()->after('unlocked_by');
        });
    }

    public function down(): void
    {
        Schema::table('module_completions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unlocked_by');
            $table->dropColumn(['manually_unlocked', 'unlocked_at']);
        });
    }
};
