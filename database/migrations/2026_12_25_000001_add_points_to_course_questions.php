<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** What a question is worth in a class test scored by points, like the mid test (1, 3 or 5). Empty keeps the usual scoring. */
    public function up(): void
    {
        Schema::table('course_questions', function (Blueprint $table) {
            $table->unsignedTinyInteger('points')->nullable()->after('duration_seconds');
        });
    }

    public function down(): void
    {
        Schema::table('course_questions', function (Blueprint $table) {
            $table->dropColumn('points');
        });
    }
};
