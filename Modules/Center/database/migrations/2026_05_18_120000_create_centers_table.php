<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Timestamp 120000 — runs AFTER countries (112735) and states (112739).
     *
     * A Center is also the authenticatable login for its staff (uses the `center`
     * guard and the center_password_reset_tokens broker), so the login columns and
     * the reset-token table live here.
     */
    public function up(): void
    {
        Schema::create('centers', function (Blueprint $table) {
            $table->id();

            $table->string('code')->nullable()->unique()->comment('Center code e.g. IDEWE');
            $table->string('name')->comment('Center Name');

            $table->string('mobile')->nullable()->comment('Primary mobile number');
            $table->string('mobile_alt')->nullable()->comment('Alternative mobile number');

            // Login identity (a Center is its own authenticatable account).
            $table->string('email')->nullable()->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->string('role', 50)->default('staff')->comment('manager|receptionist|staff');
            $table->string('avatar')->nullable()->default('img/default-avatar.jpg');
            $table->string('last_ip', 45)->nullable();
            $table->timestamp('last_login')->nullable();

            $table->text('address')->nullable();
            $table->string('google_link')->nullable()->comment('Google Maps link');
            $table->string('city')->nullable();

            $table->string('gst_no')->nullable()->comment('GST number');

            $table->unsignedBigInteger('state_id')->nullable();
            $table->unsignedBigInteger('regional_id')->nullable();

            $table->tinyInteger('status')->default(1)->comment('1=Active 0=Inactive 2=Pending');

            $table->integer('created_by')->unsigned()->nullable();
            $table->integer('updated_by')->unsigned()->nullable();
            $table->integer('deleted_by')->unsigned()->nullable();

            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('centers', function (Blueprint $table) {
            $table->foreign('state_id')->references('id')->on('states')->nullOnDelete();
        });

        Schema::create('center_password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('center_password_reset_tokens');
        Schema::table('centers', function (Blueprint $table) {
            $table->dropForeign(['state_id']);
        });
        Schema::dropIfExists('centers');
    }
};
