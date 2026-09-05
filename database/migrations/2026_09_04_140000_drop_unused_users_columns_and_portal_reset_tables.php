<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two unrelated bits of dead schema, dropped together.
 *
 * 1. users.bio / users.address — never referenced anywhere in the codebase:
 *    not in StoreUserRequest/UpdateUserRequest rules, not on the user form,
 *    not read by any view. The User model uses $guarded, so they were only
 *    ever writable in theory. Both were NULL for every row.
 *
 * 2. The three portal password-reset token tables. Centers, students and
 *    trainers sign in with a one-time code and their password columns are
 *    gone, so their reset brokers were removed from config/auth.php — these
 *    tables have nothing left to reference them. All three were empty.
 *
 *    `password_reset_tokens` (no prefix) is deliberately KEPT: the `web`
 *    (admin) guard still has password login, its broker points at that table,
 *    and admin/forgot-password + admin/reset-password are live routes.
 *
 * Every step is guarded so the migration is safe to re-run and safe on a
 * database where the create migrations have already been edited.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $resetTables = [
        'center_password_reset_tokens',
        'student_password_reset_tokens',
        'trainer_password_reset_tokens',
    ];

    /** @var list<string> */
    private array $userColumns = ['bio', 'address'];

    public function up(): void
    {
        $drop = array_values(array_filter(
            $this->userColumns,
            fn (string $column) => Schema::hasColumn('users', $column)
        ));

        if ($drop !== []) {
            Schema::table('users', function (Blueprint $table) use ($drop) {
                $table->dropColumn($drop);
            });
        }

        foreach ($this->resetTables as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'address')) {
                $table->text('address')->nullable();
            }

            if (! Schema::hasColumn('users', 'bio')) {
                $table->text('bio')->nullable();
            }
        });

        foreach ($this->resetTables as $table) {
            if (Schema::hasTable($table)) {
                continue;
            }

            Schema::create($table, function (Blueprint $blueprint) {
                $blueprint->string('email')->primary();
                $blueprint->string('token');
                $blueprint->timestamp('created_at')->nullable();
            });
        }
    }
};
