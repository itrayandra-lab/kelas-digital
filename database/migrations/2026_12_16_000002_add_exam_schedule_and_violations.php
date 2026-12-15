<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Each assessment part opens and closes at its own time; an attempt counts how often the participant left the exam. */
    public function up(): void
    {
        Schema::table('course_sections', function (Blueprint $table) {
            $table->dateTime('opens_at')->nullable()->after('pretest_after');
            $table->dateTime('closes_at')->nullable()->after('opens_at');
        });
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->unsignedTinyInteger('violations')->default(0)->after('current_index');
            $table->unsignedTinyInteger('restarts')->default(0)->after('violations');
            $table->timestamp('violated_at')->nullable()->after('restarts');
            $table->json('violation_log')->nullable()->after('violated_at');
        });
    }

    public function down(): void
    {
        Schema::table('course_sections', fn (Blueprint $table) => $table->dropColumn(['opens_at', 'closes_at']));
        Schema::table('quiz_attempts', fn (Blueprint $table) => $table->dropColumn(['violations', 'restarts', 'violated_at', 'violation_log']));
    }
};
