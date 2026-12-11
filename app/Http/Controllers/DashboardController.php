<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\QuizAttempt;
use App\Support\CourseProgress;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // Only students can access /dashboard
        if (! $user->hasRole('student')) {
            return redirect()->route('admin.dashboard');
        }

        // Most recently enrolled first; each course paired with the learner's progress in it.
        $items = $user->enrolledCourses()
            ->with('category')
            ->orderByPivot('enrolled_at', 'desc')
            ->get()
            ->map(fn (Course $course) => ['course' => $course, 'progress' => new CourseProgress($course, $user)]);

        [$finished, $ongoing] = $items->partition(fn ($item) => $item['progress']->isCourseFinished());

        // Paid courses the learner started buying but has not paid for yet ("Mulai gratis" rows stay active until checkout).
        $unpaid = $user->enrollments()
            ->where('payment_status', 'pending')
            ->where('status', 'pending')
            ->with('course.category')
            ->latest()
            ->get()
            ->pluck('course')
            ->filter();

        $recentTests = QuizAttempt::with(['course:id,title,slug,is_assessment', 'section:id,title'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['graded', 'pending'])
            ->latest()
            ->limit(5)
            ->get();

        $stats = [
            'lessons' => $items->sum(fn ($item) => count($item['progress']->completedIds)),
            'passed' => QuizAttempt::where('user_id', $user->id)->where('kind', 'post')->where('passed', true)->distinct()->count('section_id'),
        ];

        // Courses from the categories the learner already studies come first.
        $categoryIds = $items->pluck('course.course_category_id')->unique();
        $recommended = Course::classes()->with('category')
            ->withCount(['lessons', 'freeSections', 'enrollments as students_count' => fn ($q) => $q->where('payment_status', 'completed')])
            ->whereNotIn('id', $items->pluck('course.id')->merge($unpaid->pluck('id')))
            ->latest()
            ->limit(12)
            ->get()
            ->sortBy(fn (Course $course) => $categoryIds->contains($course->course_category_id) ? 0 : 1)
            ->take(4);

        // Events the learner signed up for that haven't happened yet, soonest first.
        $myEvents = $user->eventRegistrations()
            ->with(['event', 'session'])
            ->whereHas('event', fn ($q) => $q->whereDate('event_date', '>=', today()))
            ->get()
            ->sortBy(fn ($r) => $r->event->event_date->format('Y-m-d').$r->session->starts_at)
            ->values();

        // For internship users: check if they're enrolled in the assessment course
        $assessmentCourse = null;
        $isEnrolledInAssessment = false;
        if ($user->internship_position) {
            $assessmentCourse = Course::where('slug', 'assessment-maganghub-kemnaker')->first();
            if ($assessmentCourse) {
                $isEnrolledInAssessment = $user->enrolledCourses()
                    ->where('course_id', $assessmentCourse->id)
                    ->exists();
            }
        }

        return view('dashboard.index', compact('user', 'ongoing', 'finished', 'unpaid', 'recentTests', 'stats', 'recommended', 'myEvents', 'assessmentCourse', 'isEnrolledInAssessment'));
    }
}
