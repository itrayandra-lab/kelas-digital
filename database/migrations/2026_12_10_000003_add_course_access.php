<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Who may manage which class:
 * - a pakar (expert) looks after one or more schools and sees every class in them;
 * - a mentor works under one pakar and only sees the classes they created;
 * - an expert's public profile can be linked to their login, so one person is one record.
 * The old "instructor" role is renamed "mentor"; event staff only run events.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('expert_id')->constrained('users')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('supervisor_id')->nullable()->after('internship_position')->constrained('users')->nullOnDelete();
        });

        // The schools a pakar looks after.
        Schema::create('course_category_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_category_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'course_category_id']);
        });

        Schema::table('experts', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->unique()->after('id')->constrained()->nullOnDelete();
        });

        DB::table('roles')->where('name', 'instructor')->where('guard_name', 'web')->update(['name' => 'mentor']);
        foreach (['mentor', 'pakar', 'event-staff'] as $role) {
            DB::table('roles')->insertOrIgnore(['name' => $role, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('roles')->where('name', 'mentor')->where('guard_name', 'web')->update(['name' => 'instructor']);

        Schema::table('experts', fn (Blueprint $table) => $table->dropConstrainedForeignId('user_id'));
        Schema::dropIfExists('course_category_user');
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('supervisor_id'));
        Schema::table('courses', fn (Blueprint $table) => $table->dropConstrainedForeignId('created_by'));
    }
};
