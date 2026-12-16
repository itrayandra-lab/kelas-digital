<?php

use App\Models\Course;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Participants now join an assessment by its code at /assessment, so every assessment gets one, in upper case,
 * and no two share it ("raya" and "RAYA" used to be two codes; the later one gets a fresh code).
 */
return new class extends Migration
{
    public function up(): void
    {
        $taken = [];
        Course::where('is_assessment', true)->orderBy('id')->get(['id', 'access_code'])->each(function (Course $course) use (&$taken) {
            $code = strtoupper(trim((string) $course->access_code));
            if ($code === '' || isset($taken[$code])) {
                $code = Course::newAccessCode();
            }
            $taken[$code] = true;
            $course->forceFill(['access_code' => $code])->saveQuietly();
        });

        Schema::table('courses', fn (Blueprint $table) => $table->unique('access_code'));
    }

    public function down(): void
    {
        // The codes stay (removing them would lock participants out); only the index goes.
        Schema::table('courses', fn (Blueprint $table) => $table->dropUnique(['access_code']));
    }
};
