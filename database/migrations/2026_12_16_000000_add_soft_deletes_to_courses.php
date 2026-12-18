<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Deleting an assessment that people already took only hides it; their answers stay.
    public function up(): void
    {
        Schema::table('courses', fn (Blueprint $table) => $table->softDeletes());
    }

    public function down(): void
    {
        Schema::table('courses', fn (Blueprint $table) => $table->dropSoftDeletes());
    }
};
