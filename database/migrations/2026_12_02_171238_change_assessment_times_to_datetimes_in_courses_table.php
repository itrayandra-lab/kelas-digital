<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['assessment_start_time', 'assessment_end_time']);
            $table->dateTime('assessment_start_datetime')->nullable()->after('post_test_pass_score');
            $table->dateTime('assessment_end_datetime')->nullable()->after('assessment_start_datetime');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['assessment_start_datetime', 'assessment_end_datetime']);
            $table->time('assessment_start_time')->nullable()->after('post_test_pass_score');
            $table->time('assessment_end_time')->nullable()->after('assessment_start_time');
        });
    }
};
