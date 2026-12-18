<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\CourseProgress;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/** The learner area: home, assessments, and my courses, each with the learner sidebar. */
class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if (! $user->hasRole('student')) {
            return redirect()->route('admin.dashboard');
        }

        $items = $this->enrolled($user);
        [$assessments, $courses] = $items->partition(fn ($item) => $item['course']->is_assessment);
        $todo = $assessments->reject(fn ($item) => $item['progress']->isCourseFinished())->values();
        $continue = $courses->reject(fn ($item) => $item['progress']->isCourseFinished())->take(3)->values();

        $recentTests = QuizAttempt::with(['course:id,title,slug,is_assessment', 'section:id,title'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['graded', 'pending'])
            ->latest()
            ->limit(5)
            ->get();

        $stats = [
            'courses' => $courses->count(),
            'assessments' => $assessments->count(),
            'lessons' => $items->sum(fn ($item) => count($item['progress']->completedIds)),
            'finished' => $courses->filter(fn ($item) => $item['progress']->isCourseFinished())->count(),
        ];

        // Courses from the categories the learner already studies come first.
        $categoryIds = $items->pluck('course.course_category_id')->unique();
        $recommended = Course::listed()->with('category')
            ->withCount(['lessons', 'freeSections', 'enrollments as students_count' => fn ($q) => $q->where('payment_status', 'completed')])
            ->whereNotIn('id', $items->pluck('course.id'))
            ->latest()
            ->limit(12)
            ->get()
            ->sortBy(fn (Course $course) => $categoryIds->contains($course->course_category_id) ? 0 : 1)
            ->take(3);

        // Events the learner signed up for that haven't happened yet, soonest first.
        $myEvents = $user->eventRegistrations()
            ->with(['event', 'session'])
            ->whereHas('event', fn ($q) => $q->whereDate('event_date', '>=', today()))
            ->get()
            ->sortBy(fn ($r) => $r->event->event_date->format('Y-m-d').$r->session->starts_at)
            ->values();

        return view('dashboard.index', compact('user', 'todo', 'continue', 'recentTests', 'stats', 'recommended', 'myEvents')
            + $this->maganghub($user));
    }

    public function assessments()
    {
        $user = Auth::user();
        $items = $this->enrolled($user)->filter(fn ($item) => $item['course']->is_assessment)->values();

        // Latest graded or pending score per assessment, for the "Selesai" rows.
        $scores = QuizAttempt::where('user_id', $user->id)->whereIn('course_id', $items->pluck('course.id'))
            ->whereIn('status', ['graded', 'pending'])->latest()->get()->unique('course_id')->keyBy('course_id');

        return view('dashboard.assessments', compact('user', 'items', 'scores') + $this->maganghub($user));
    }

    /** Every event the learner signed up for: upcoming soonest first, past ones newest first. */
    public function tickets()
    {
        $registrations = Auth::user()->eventRegistrations()->with(['event', 'session'])->latest()->limit(200)->get()
            ->filter(fn ($r) => $r->event && $r->session);
        [$past, $upcoming] = $registrations->partition(fn ($r) => $r->event->event_date->lt(today()));

        return view('dashboard.tickets', [
            'upcoming' => $upcoming->sortBy(fn ($r) => $r->event->event_date->format('Y-m-d').$r->session->starts_at)->values(),
            'past' => $past->sortByDesc(fn ($r) => $r->event->event_date)->values(),
        ]);
    }

    public function courses()
    {
        $user = Auth::user();
        $items = $this->enrolled($user)->reject(fn ($item) => $item['course']->is_assessment);
        [$finished, $ongoing] = $items->partition(fn ($item) => $item['progress']->isCourseFinished());

        // Paid courses the learner started buying but has not paid for yet ("Mulai gratis" rows stay active until checkout).
        $unpaid = $user->enrollments()
            ->where('payment_status', 'pending')
            ->where('status', 'pending')
            ->with('course.category.parent')
            ->latest()
            ->get()
            ->pluck('course')
            ->filter();

        return view('dashboard.courses', compact('user', 'ongoing', 'finished', 'unpaid'));
    }

    /** Enrolled courses, newest first, each with the learner's progress. */
    private function enrolled(User $user): Collection
    {
        return $user->enrolledCourses()
            ->with('category.parent')
            ->orderByPivot('enrolled_at', 'desc')
            ->get()
            ->reject(fn (Course $course) => $course->is_assessment && ! $course->isScheduled())
            ->map(fn (Course $course) => ['course' => $course, 'progress' => new CourseProgress($course, $user)]);
    }

    /** MagangHub interns who haven't joined their assessment yet get a sign-up card. */
    private function maganghub(User $user): array
    {
        $course = $user->internship_position ? Course::where('slug', 'assessment-maganghub-kemnaker')->first() : null;

        return ['maganghubCourse' => $course && ! $user->enrolledCourses()->whereKey($course->id)->exists() ? $course : null];
    }
}
