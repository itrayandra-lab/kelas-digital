<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Midtrans order a checkout made last. Older orders stay payable for a day, so a notification about one of them
 * must not reject the row while the newest order is still open.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->string('order_id', 64)->nullable()->after('snap_token');
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropColumn('order_id');
        });
    }
};
