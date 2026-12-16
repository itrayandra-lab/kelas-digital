<?php

use App\Models\Course;
use Illuminate\Database\Migrations\Migration;

/** Participants now join an assessment by its code at /assessment, so every assessment gets one (upper case). */
return new class extends Migration
{
    public function up(): void
    {
        Course::where('is_assessment', true)->get(['id', 'access_code'])->each(function (Course $course) {
            $course->forceFill(['access_code' => filled($course->access_code) ? strtoupper($course->access_code) : Course::newAccessCode()])->saveQuietly();
        });
    }

    public function down(): void
    {
        // Codes stay: removing them would lock participants out.
    }
};
