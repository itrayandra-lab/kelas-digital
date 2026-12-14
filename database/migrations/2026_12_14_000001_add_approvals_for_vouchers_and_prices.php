<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pakar and mentors may make vouchers for their classes and change a published class's price, but both wait for an
 * admin: a voucher works once approved_at is set, a new price sits in pending_price (0 = becomes free) until approved.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('course_id')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('is_active')->index();
        });
        // Every voucher so far was made by an admin.
        DB::table('vouchers')->update(['approved_at' => now()]);

        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedInteger('pending_price')->nullable()->after('price')->index();
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('pending_price');
        });
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn('approved_at');
        });
    }
};
