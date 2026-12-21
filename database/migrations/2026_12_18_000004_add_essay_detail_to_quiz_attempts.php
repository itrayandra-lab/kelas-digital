<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rubric marks per sub-question (A/B/C, 0-4 or IE) behind each essay credit in essay_marks, kept for the human reviewer.
        Schema::table('quiz_attempts', fn (Blueprint $table) => $table->json('essay_detail')->nullable()->after('essay_marks'));
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', fn (Blueprint $table) => $table->dropColumn('essay_detail'));
    }
};
