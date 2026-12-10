<?php

namespace App\Http\Middleware;

use App\Models\Course;
use App\Models\CourseQuestion;
use App\Models\CourseSection;
use App\Models\Lesson;
use App\Models\QuizAttempt;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin pages of one class (details, curriculum, tests, learners, monitoring) only open for staff who may manage
 * that class: a mentor for the classes they made or help with, a pakar for their schools and classes (Course::manageableBy).
 * The class is found from whichever part of it the route names.
 */
class EnsureCourseAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $course = $this->courseOf($request);

        abort_if($course && ! $course->isManageableBy($request->user()), 403, 'Kelas ini bukan bagian dari kelas yang kamu kelola.');

        return $next($request);
    }

    private function courseOf(Request $request): ?Course
    {
        foreach ($request->route()->parameters() as $value) {
            $course = match (true) {
                $value instanceof Course => $value,
                $value instanceof CourseSection, $value instanceof Lesson,
                $value instanceof CourseQuestion, $value instanceof QuizAttempt => $value->course,
                default => null,
            };

            if ($course) {
                return $course;
            }
        }

        // The course resource routes (/admin/courses/{course}) pass the id as a plain string.
        $id = $request->route('course');

        return is_string($id) && ctype_digit($id) ? Course::find($id) : null;
    }
}
