<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseQuestion;
use App\Models\CourseSection;
use App\Models\ProfilingResponse;
use App\Models\QuizAttempt;
use App\Support\CourseProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Taking an assessment: the room lists the parts with their hours, and each part is taken on one full-screen page
 * that talks to the server in JSON, so the browser never leaves full screen between questions.
 * The server owns every clock (question time and the part's closing time) and counts leaving the screen.
 */
class AssessmentExamController extends Controller
{
    public function room(string $slug)
    {
        // Not in yet: the code page lets them in, and an employee assessment points to the SSO page.
        $assessment = Course::where('slug', $slug)->where('is_assessment', true)->firstOrFail();
        if (! CourseProgress::canStart(auth()->user(), $assessment)) {
            return redirect()->route('assessment.join')->withErrors(['kode' => 'Anda belum terdaftar di assessment ini. Masukkan kode akses dari panitia.']);
        }
        if (! $assessment->isScheduled() && ! $assessment->isManageableBy(auth()->user())) {
            return redirect()->route('dashboard.assessments')->with('message', 'Jadwal assessment ini belum ditentukan. Tunggu informasi dari panitia.');
        }
        [$course, $progress] = $this->context($slug);
        $sections = $course->sections()->get()->filter(fn ($s) => $s->is_profiling || $progress->sectionHasTest($s, 'post'))->values();
        $forms = ProfilingResponse::where('user_id', auth()->id())->whereIn('section_id', $sections->where('is_profiling', true)->pluck('id'))
            ->get(['section_id', 'submitted_at'])->keyBy('section_id');

        $attempts = QuizAttempt::where('user_id', auth()->id())->where('course_id', $course->id)->where('kind', 'post')
            ->latest('id')->get()->unique('section_id')->keyBy('section_id');
        // A part left running past its closing time is handed in with what was answered.
        foreach ($attempts as $attempt) {
            if ($attempt->isInProgress() && $sections->firstWhere('id', $attempt->section_id)?->schedule() === 'closed') {
                $attempt->closeOut($attempt->questions());
                $attempt->saveAndGrade($course);
            }
        }

        $questions = CourseQuestion::where('course_id', $course->id)->where('kind', 'post')->get(['course_id', 'section_id', 'type', 'duration_seconds'])->groupBy('section_id');

        $formCount = collect(ProfilingResponse::sections())->sum(fn ($step) => count($step['questions']));
        $parts = $sections->map(fn (CourseSection $s) => $s->is_profiling ? [
            'section' => $s,
            'started' => $forms->has($s->id),
            'done' => (bool) $forms->get($s->id)?->submitted_at,
            'count' => $formCount,
            'minutes' => $s->opens_at && $s->closes_at ? (int) $s->opens_at->diffInMinutes($s->closes_at) : 15,
            'url' => route('assessment.profile', [$slug, $s]),
        ] : [
            'section' => $s,
            'started' => $attempts->has($s->id),
            'done' => $attempts->has($s->id) && ! $attempts->get($s->id)->isInProgress(),
            'count' => $questions->get($s->id)?->count() ?? 0,
            'minutes' => QuizAttempt::minutesFor($questions->get($s->id) ?? collect()),
            'url' => route('assessment.exam', [$slug, $s]),
        ]);

        return view('assessments.room', compact('course', 'parts'));
    }

    public function exam(string $slug, CourseSection $section)
    {
        [$course, $progress] = $this->context($slug, $section);
        if ($progress->reviewer) {
            return redirect()->route('course.test', [$slug, $section, 'post']);
        }

        $questions = $section->testQuestions('post')->get(['id', 'course_id', 'type', 'duration_seconds']);

        return view('assessments.exam', [
            'course' => $course, 'section' => $section, 'user' => auth()->user(),
            'count' => $questions->count(), 'minutes' => QuizAttempt::minutesFor($questions),
            'pages' => $section->lessons()->get(['id', 'title', 'type', 'content', 'youtube_video_id', 'pdf_path']),
        ]);
    }

    public function state(string $slug, CourseSection $section): JsonResponse
    {
        [$course] = $this->context($slug, $section);

        return $this->locked($slug, fn () => $this->payload($course, $section, $this->open($course, $section)));
    }

    public function start(string $slug, CourseSection $section): JsonResponse
    {
        [$course] = $this->context($slug, $section);

        return $this->locked($slug, function () use ($course, $section) {
            $attempt = $this->open($course, $section);
            if (! $attempt && $section->schedule(auth()->id()) === 'open' && $course->assessmentIsOpen() && ! $this->handedIn($course, $section)) {
                $attempt = QuizAttempt::create([
                    'user_id' => auth()->id(), 'course_id' => $course->id, 'section_id' => $section->id, 'kind' => 'post',
                    'status' => 'in_progress', 'current_index' => 0, 'question_started_at' => now(), 'passed' => false, 'answers' => [],
                ]);
            }

            return $this->payload($course, $section, $attempt);
        });
    }

    public function answer(Request $request, string $slug, CourseSection $section): JsonResponse
    {
        [$course] = $this->context($slug, $section);

        return $this->locked($slug, function () use ($request, $course, $section) {
            $attempt = $this->open($course, $section);
            // Only the question on screen can be answered; a resubmitted or stale answer is ignored.
            if ($attempt && (int) $request->input('index') === $attempt->current_index && $section->schedule() !== 'closed') {
                $questions = $attempt->questions();
                $answer = $request->input('answer');
                $picks = ($current = $questions->get($attempt->current_index)) ? self::picks($current) : null;
                // "Pick exactly three": any other count is not an answer, so ticking everything can't earn points.
                if ($picks && count(array_unique((array) $answer)) !== $picks) {
                    $answer = null;
                }
                $attempt->answerCurrent($questions, $answer);
                $attempt->saveAndGrade($course);
            }

            return $this->payload($course, $section, $attempt?->fresh());
        });
    }

    public function violation(Request $request, string $slug, CourseSection $section): JsonResponse
    {
        [$course] = $this->context($slug, $section);
        $reason = (string) $request->validate(['reason' => 'required|string|max:60'])['reason'];

        return $this->locked($slug, function () use ($course, $section, $reason) {
            $attempt = $this->open($course, $section);
            $restarted = $attempt?->recordViolation($reason) ?? false;
            $attempt?->save();

            return $this->payload($course, $section, $attempt, $restarted);
        });
    }

    /** What the exam page shows next. Expired questions and a closed part are settled here first. */
    private function payload(Course $course, CourseSection $section, ?QuizAttempt $attempt, bool $restarted = false): JsonResponse
    {
        if ($attempt?->isInProgress()) {
            $questions = $attempt->questions();
            $current = $questions->get($attempt->current_index);

            if ($section->schedule() === 'closed') {
                $attempt->closeOut($questions);
                $attempt->saveAndGrade($course);
            } elseif ($current && $attempt->timeIsUp($current)) {
                // The participant left the question until its time ran out: it stays empty.
                $attempt->answerCurrent($questions, null);
                $attempt->saveAndGrade($course);
            } elseif (! $current) {
                // Questions were removed by an admin mid-attempt; nothing is left to show.
                $attempt->saveAndGrade($course);
            }
        }

        $base = [
            'roomUrl' => route('assessment.room', $course->slug),
            'closesIn' => $section->secondsToClose(),
            'opensIn' => $section->opens_at ? max(0, (int) now()->diffInSeconds($section->opens_at, false)) : 0,
            'maxWarnings' => QuizAttempt::rule('max_warnings'),
        ];

        if (! $attempt?->isInProgress()) {
            $status = match (true) {
                $this->handedIn($course, $section) => 'done',
                $section->schedule(auth()->id()) === 'soon' => 'soon',
                $section->schedule(auth()->id()) === 'waiting' => 'waiting',
                $section->schedule() === 'closed' || ! $course->assessmentIsOpen() => 'closed',
                default => 'ready',
            };

            return response()->json($base + ['status' => $status]);
        }

        $questions = $attempt->questions();
        $question = $questions->get($attempt->current_index);
        $limit = QuizAttempt::secondsFor($question);
        $left = min($attempt->secondsLeft($question), $section->secondsToClose() ?? PHP_INT_MAX);

        return response()->json($base + [
            'status' => 'question',
            'restarted' => $restarted,
            'violations' => $attempt->violations,
            'restarts' => $attempt->restarts,
            'index' => $attempt->current_index,
            'total' => $questions->count(),
            'limit' => $limit,
            'left' => $left,
            'question' => [
                'type' => $question->type,
                'html' => (string) $question->html(),
                // Only what the participant needs: never which option is right.
                'options' => $question->type === 'essay' ? [] : $question->options->map(fn ($o) => ['id' => $o->id, 'text' => $o->text])->values(),
                'picks' => self::picks($question),
            ],
        ]);
    }

    private function open(Course $course, CourseSection $section): ?QuizAttempt
    {
        return QuizAttempt::where('user_id', auth()->id())->where('course_id', $course->id)
            ->where('section_id', $section->id)->where('kind', 'post')->where('status', 'in_progress')->first();
    }

    /** How many options a multiple-choice question asks for: three of six (AMM-02); free when there are too few options. */
    private static function picks(CourseQuestion $question): ?int
    {
        return $question->type === 'multiple' && $question->options->count() > QuizAttempt::ASSESSMENT_MULTIPLE_PICKS
            ? QuizAttempt::ASSESSMENT_MULTIPLE_PICKS : null;
    }

    private function handedIn(Course $course, CourseSection $section): bool
    {
        return QuizAttempt::where('user_id', auth()->id())->where('course_id', $course->id)
            ->where('section_id', $section->id)->where('kind', 'post')->where('status', '!=', 'in_progress')->exists();
    }

    /** One write at a time per participant and assessment, so double clicks or two tabs can't race. */
    private function locked(string $slug, callable $callback): JsonResponse
    {
        return Cache::lock('quiz:'.auth()->id().':'.$slug, 15)->block(10, $callback);
    }

    private function context(string $slug, ?CourseSection $section = null): array
    {
        $course = Course::where('slug', $slug)->where('is_assessment', true)->firstOrFail();
        abort_if($section && $section->course_id !== $course->id, 404);
        abort_unless(CourseProgress::canStart(auth()->user(), $course), 403);
        abort_unless($course->isScheduled() || $course->isManageableBy(auth()->user()), 404);

        $progress = new CourseProgress($course, auth()->user());
        abort_if($section && ! $progress->sectionHasTest($section, 'post'), 404);

        return [$course, $progress];
    }
}
