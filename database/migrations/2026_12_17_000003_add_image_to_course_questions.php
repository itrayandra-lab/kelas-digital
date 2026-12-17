<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_questions', fn (Blueprint $table) => $table->string('image')->nullable()->after('question'));
    }

    public function down(): void
    {
        Schema::table('course_questions', fn (Blueprint $table) => $table->dropColumn('image'));
    }
};
