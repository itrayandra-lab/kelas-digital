<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Results exported from the Hasil page (CSV), kept so the Analisis page can work from them when there are no live attempts. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_result_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('username')->nullable();
            $table->string('email')->nullable();
            $table->string('company')->nullable();
            $table->string('position')->nullable();
            $table->unsignedTinyInteger('parts')->default(0);
            $table->json('pillars');
            $table->json('dimensions'); // {"D01": 68.8, ...}; null = bukti tidak cukup
            $table->decimal('final_score', 5, 1)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_result_snapshots');
    }
};
