<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The column used to fill in 30 seconds for every question, essays included. Empty now means "the default for this
 * type" (QuizAttempt::SECONDS_PER_CHOICE / SECONDS_PER_ESSAY); questions with any other time set by hand keep it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_questions', function (Blueprint $table) {
            $table->unsignedSmallInteger('duration_seconds')->nullable()->default(null)->comment('Detik untuk soal ini; kosong = bawaan sesuai jenis soal')->change();
        });

        DB::table('course_questions')->where('duration_seconds', 30)->update(['duration_seconds' => null]);
    }

    public function down(): void
    {
        DB::table('course_questions')->whereNull('duration_seconds')->update(['duration_seconds' => 30]);

        Schema::table('course_questions', function (Blueprint $table) {
            $table->unsignedSmallInteger('duration_seconds')->default(30)->nullable(false)->change();
        });
    }
};
