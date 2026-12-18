<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // A part that is answered and stored but gives no score (Part 4 behavioral: "tidak ada skor numerik maupun kunci").
    public function up(): void
    {
        Schema::table('course_sections', fn (Blueprint $table) => $table->boolean('is_scored')->default(true)->after('is_profiling'));
    }

    public function down(): void
    {
        Schema::table('course_sections', fn (Blueprint $table) => $table->dropColumn('is_scored'));
    }
};
