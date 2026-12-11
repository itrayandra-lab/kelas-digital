<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** An assessment with a code only takes people who were given it; empty keeps it open to anyone with the link. */
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('access_code', 32)->nullable()->after('is_published');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('access_code');
        });
    }
};
