<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // The Human Framework groups its 12 dimensions under four pillars (Good, Smart, Responsible, Growing Human) for reports.
    public function up(): void
    {
        Schema::table('assessment_dimensions', function (Blueprint $table) {
            $table->string('pillar', 40)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_dimensions', function (Blueprint $table) {
            $table->dropColumn('pillar');
        });
    }
};
