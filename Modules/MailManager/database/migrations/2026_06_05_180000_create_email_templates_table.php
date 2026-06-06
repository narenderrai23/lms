<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Human label, e.g. "Welcome Email"');
            $table->string('key')->unique()->comment('Machine key used in code, e.g. welcome');
            $table->string('subject');
            $table->longText('body')->comment('HTML body; supports {{ placeholder }} tokens');
            $table->tinyInteger('status')->default(1)->unsigned()->comment('1=Active 0=Inactive');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_templates');
    }
};
