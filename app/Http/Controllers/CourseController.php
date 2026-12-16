<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\CourseProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        // Only plain strings; "?category[]=x" would otherwise break the queries and hidden inputs.
        $filters = collect($request->only(['q', 'category', 'type', 'level', 'sort', 'all']))
            ->map(fn ($v) => is_string($v) ? trim($v) : '')
            ->filter(fn ($v) => $v !== '')
            ->all();
        $categorySlug = $filters['category'] ?? null;
        $search = $filters['q'] ?? '';
        $type = $filters['type'] ?? null;
        $level = $filters['level'] ?? null;
        $sort = $filters['sort'] ?? null;

        $query = Course::listed()->with('category')
            ->withCount(['lessons', 'freeSections', 'enrollments as students_count' => fn ($q) => $q->where('payment_status', 'completed')])
            // A school (top category) shows the classes of all its programs too.
            ->when($categorySlug, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $categorySlug)
                ->orWhereHas('parent', fn ($p) => $p->where('slug', $categorySlug))))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhere('instructor', 'like', "%{$search}%")))
            ->when($type === 'free', fn ($q) => $q->where('course_type', 'free'))
            ->when($type === 'partial', fn ($q) => $q->where('course_type', 'paid')->whereHas('freeSections'))
            ->when($type === 'paid', fn ($q) => $q->where('course_type', 'paid')->whereDoesntHave('freeSections'))
            ->when(in_array($level, ['Beginner', 'Intermediate', 'Advanced'], true), fn ($q) => $q->where('level', $level));

        match ($sort) {
            'popular' => $query->orderByDesc('students_count')->latest(),
            'cheap' => $query->orderBy('price')->latest(),
            default => $query->latest(),
        };

        $courses = $query->paginate(12)->withQueryString();

        // Schools first, their programs only once a school is picked, so the list stays short as programs grow.
        // The category table is small (a few dozen rows), so it is read whole and grouped here.
        // Schools in the order set in Kelola Sekolah, as on the homepage; programs by name.
        $categories = CourseCategory::withCount(['courses' => fn ($q) => $q->listed(), 'courses as free_courses_count' => fn ($q) => $q->listed()->where(fn ($w) => $w->where('course_type', 'free')->orWhereHas('freeSections'))])
            ->inSchoolOrder()
            ->get();
        $schools = $categories->whereNull('parent_id')->each(function (CourseCategory $school) use ($categories) {
            $programs = $categories->where('parent_id', $school->id);
            $school->setRelation('programs', $programs->where('courses_count', '>', 0)->values());
            $school->total_count = $school->courses_count + $programs->sum('courses_count');
            $school->total_free = $school->free_courses_count + $programs->sum('free_courses_count');
        })->where('total_count', '>', 0)->values();

        $activeCategory = $categorySlug ? $categories->firstWhere('slug', $categorySlug) : null;
        $activeSchool = $activeCategory?->parent_id ? $schools->firstWhere('id', $activeCategory->parent_id) : $activeCategory;

        return view('course.index', compact('courses', 'schools', 'activeCategory', 'activeSchool', 'categorySlug', 'search', 'type', 'level', 'sort', 'filters'));
    }

    public function show($slug)
    {
        $course = Course::with(['sections.lessons', 'category.parent'])->where('slug', $slug)->firstOrFail();

        $user = Auth::user();
        abort_unless($course->isVisibleTo($user), 404);
        // Participants never see an assessment dressed as a class: they go to its room, or to the code page.
        if ($course->is_assessment && ! ($user && $course->isManageableBy($user))) {
            return CourseProgress::canStart($user, $course)
                ? redirect()->route('assessment.room', $course->slug)
                : redirect()->route('assessment.join', array_filter(['kode' => request('kode')]));
        }

        $userHasAccess = false;
        $userEnrollment = null;

        if ($user) {
            $userEnrollment = $user->enrollments()
                ->where('course_id', $course->id)
                ->first();

            $userHasAccess = CourseProgress::canAccessCourse($user, $course);
        }

        // Learners on the free chapters of a partly free course also get their progress shown.
        $progress = CourseProgress::canStart($user, $course) ? new CourseProgress($course, $user) : null;
        $course->sections->loadCount([
            'questions as pre_count' => fn ($q) => $q->where('kind', 'pre'),
            'questions as post_count' => fn ($q) => $q->where('kind', 'post'),
        ]);
        // An assessment part may be questions only, with no instruction page.
        $sections = $course->sections->filter(fn ($section) => $section->lessons->isNotEmpty() || ($course->is_assessment && $section->post_count))->values();
        $lessons = $sections->flatMap->lessons;
        $totalMinutes = (int) $lessons->sum(fn ($lesson) => (int) $lesson->duration);
        $questionCount = $course->questions()->count();
        $enrolledStudentsCount = $course->enrollments()->where('payment_status', 'completed')->count();

        // Related courses from same category
        $testSummary = $course->is_assessment ? $course->testSummary() : collect();

        $relatedCourses = Course::listed()->with('category')
            ->where('course_category_id', $course->course_category_id)
            ->where('id', '!=', $course->id)
            ->withCount('enrollments')
            ->latest()
            ->limit(6)
            ->get();

        return view('course.show', compact('course', 'userHasAccess', 'userEnrollment', 'progress', 'sections', 'lessons', 'totalMinutes', 'questionCount', 'enrolledStudentsCount', 'relatedCourses', 'testSummary'));
    }

    public function enroll($slug)
    {
        $course = Course::where('slug', $slug)->firstOrFail();
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu');
        }
        abort_unless($course->isVisibleTo($user), 404);
        // Assessments are joined only through /assessment, which also checks the employee-only and closing rules.
        if ($course->is_assessment && ! $course->isManageableBy($user)) {
            return redirect()->route('assessment.join', array_filter(['kode' => request('kode')]));
        }

        // The user's row is locked while this runs, so a double click can't make two enrollments.
        return DB::transaction(function () use ($course, $user) {
            User::whereKey($user->id)->lockForUpdate()->value('id');

            $existingEnrollment = $user->enrollments()
                ->where('course_id', $course->id)
                ->first();

            // A pending/rejected enrollment from when the course was still paid would otherwise lock the user out.
            if ($existingEnrollment && $course->isFreeClass() && $existingEnrollment->payment_status !== 'completed') {
                $existingEnrollment->update([
                    'status' => 'active',
                    'payment_status' => 'completed',
                    'payment_method' => 'free',
                ]);

                return redirect()->back()->with('message', 'Pendaftaran berhasil! Anda sudah terdaftar di kelas ini.');
            }

            // "Mulai gratis": any enrollment row opens the free chapters; paying later upgrades the same row.
            if ($course->isPartlyFree()) {
                if (! $existingEnrollment) {
                    Enrollment::create([
                        'user_id' => $user->id,
                        'course_id' => $course->id,
                        'status' => 'active',
                        'enrolled_at' => now(),
                        'payment_status' => 'pending',
                        'payment_method' => 'trial',
                    ]);
                }

                return redirect()->route('course.learn', $course->slug);
            }

            if ($existingEnrollment) {
                $message = $course->isFreeClass()
                    ? 'Anda sudah terdaftar di kelas ini.'
                    : 'Anda sudah mendaftar kelas ini. Silakan selesaikan pembayaran.';

                return redirect()->back()->with('message', $message);
            }

            if ($course->isFreeClass()) {
                Enrollment::create([
                    'user_id' => $user->id,
                    'course_id' => $course->id,
                    'status' => 'active',
                    'enrolled_at' => now(),
                    'payment_status' => 'completed',
                    'payment_method' => 'free',
                    'payment_proof' => null,
                ]);

                return redirect()->back()->with('message', 'Pendaftaran berhasil! Anda sudah terdaftar di kelas ini.');
            }

            $enrollment = Enrollment::create([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'status' => 'pending',
                'enrolled_at' => now(),
                'payment_status' => 'pending',
                'payment_method' => 'midtrans',
                'payment_proof' => null,
            ]);

            return redirect()->back()->with('message', 'Pendaftaran berhasil! Silakan lakukan pembayaran.');
        });
    }
}
