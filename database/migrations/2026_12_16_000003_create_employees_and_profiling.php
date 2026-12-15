<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The HR list. An employee claims their row once on /karyawan, which creates their account.
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name')->index();
            $table->string('email')->nullable();
            $table->string('company')->nullable()->index();
            $table->string('division')->nullable()->index();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->boolean('for_employees')->default(false)->index()->after('access_code');
        });

        Schema::table('course_sections', function (Blueprint $table) {
            $table->boolean('is_profiling')->default(false)->after('closes_at');
        });

        // Employee Profiling Form answers: no right or wrong, one row per person per part.
        Schema::create('profiling_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->constrained('course_sections')->cascadeOnDelete();
            $table->json('answers')->nullable();
            $table->unsignedTinyInteger('step')->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->unique(['section_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiling_responses');
        Schema::table('course_sections', fn (Blueprint $table) => $table->dropColumn('is_profiling'));
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn('for_employees'));
        Schema::dropIfExists('employees');
    }
};
