<?php

use App\Models\Course;
use App\Models\CourseCategory;
use Illuminate\Database\Migrations\Migration;

/** The first two classes were made before schools had programs, so they sit straight under their school. */
return new class extends Migration
{
    private const PROGRAMS = [
        'amaizing-class' => ['AI for Marketing', 'Strategi dan konten pemasaran dengan bantuan AI.', 'marketing-strategy-in-the-ai-era'],
        'levelup-class' => ['Communication & Copywriting', 'Menulis dan berkomunikasi yang meyakinkan untuk bisnis.', 'the-power-of-words-mastering-copywriting-merangkai-kata-menciptakan-pengaruh-2'],
    ];

    public function up(): void
    {
        foreach (self::PROGRAMS as $schoolSlug => [$name, $description, $courseSlug]) {
            $school = CourseCategory::where('slug', $schoolSlug)->whereNull('parent_id')->first();
            $course = Course::where('slug', $courseSlug)->first();
            // Skipped where the school or class isn't there (a fresh install) or the class was already filed elsewhere.
            if (! $school || ! $course || $course->course_category_id !== $school->id) {
                continue;
            }
            $program = CourseCategory::firstOrCreate(['name' => $name], ['parent_id' => $school->id, 'description' => $description]);
            $course->update(['course_category_id' => $program->id]);
        }
    }

    public function down(): void
    {
        foreach (self::PROGRAMS as $schoolSlug => [$name, , $courseSlug]) {
            $program = CourseCategory::where('name', $name)->first();
            if ($program) {
                Course::where('slug', $courseSlug)->where('course_category_id', $program->id)->update(['course_category_id' => $program->parent_id]);
            }
        }
    }
};
