<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\ProfilingResponse;
use App\Models\QuizAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin walks through the real participant screens (room, full exam page, timers, warnings) with nothing saved:
 * progress lives only in the admin's session, ignores the schedule and never touches attempts or results.
 */
class AssessmentSimulationController extends Controller
{
    public function room(Course $assessment)
    {
        abort_unless($assessment->is_assessment, 404);
        $state = session("sim.{$assessment->id}", []);
        $parts = $assessment->sections()->get()
            ->map(function (CourseSection $s) use ($assessment, $state) {
                $qs = $s->is_profiling ? collect() : $s->testQuestions('post')->get(['id', 'type', 'duration_seconds']);
                $sim = $state[$s->id] ?? null;

                return [
                    'section' => $s,
                    'started' => (bool) $sim && ! ($sim['done'] ?? false),
                    'done' => (bool) ($sim['done'] ?? false),
                    'count' => $s->is_profiling ? collect(ProfilingResponse::sections())->sum(fn ($step) => count($step['questions'])) : $qs->count(),
                    'minutes' => $s->is_profiling ? 15 : QuizAttempt::minutesFor($qs),
                    'url' => $s->is_profiling ? route('admin.assessments.preview', $assessment) : route('admin.assessments.simulation.exam', [$assessment, $s]),
                ];
            })
            // A part without questions cannot be taken; the profiling form brings its own.
            ->filter(fn ($p) => $p['section']->is_profiling || $p['count'])->values();

        return view('assessments.room', ['course' => $assessment, 'parts' => $parts, 'sim' => true, 'back' => route('admin.assessments.index')]);
    }

    public function exam(Course $assessment, CourseSection $section)
    {
        abort_if($section->is_profiling, 404);
        $questions = $section->testQuestions('post')->get(['id', 'course_id', 'type', 'duration_seconds']);
        $route = fn ($name) => route("admin.assessments.simulation.$name", [$assessment, $section]);

        return view('assessments.exam', [
            'course' => $assessment, 'section' => $section, 'user' => auth()->user(), 'sim' => true,
            'count' => $questions->count(), 'minutes' => QuizAttempt::minutesFor($questions),
            'pages' => $section->lessons()->get(['id', 'title', 'type', 'content', 'youtube_video_id', 'pdf_path']),
            'urls' => ['state' => $route('state'), 'start' => $route('start'), 'answer' => $route('answer'), 'violation' => $route('violation')],
            'roomUrl' => route('admin.assessments.simulation', $assessment),
        ]);
    }

    public function reset(Course $assessment)
    {
        session()->forget("sim.{$assessment->id}");

        return redirect()->route('admin.assessments.simulation', $assessment);
    }

    public function state(Course $assessment, CourseSection $section): JsonResponse
    {
        return $this->payload($assessment, $section);
    }

    public function start(Course $assessment, CourseSection $section): JsonResponse
    {
        $state = $this->get($assessment, $section);
        if (! $state) {
            $this->put($assessment, $section, ['index' => 0, 'at' => time(), 'violations' => 0, 'restarts' => 0, 'done' => false]);
        }

        return $this->payload($assessment, $section);
    }

    public function answer(Request $request, Course $assessment, CourseSection $section): JsonResponse
    {
        $state = $this->get($assessment, $section);
        if ($state && ! $state['done'] && (int) $request->input('index') === $state['index']) {
            $this->advance($assessment, $section, $state);
        }

        return $this->payload($assessment, $section);
    }

    public function violation(Course $assessment, CourseSection $section): JsonResponse
    {
        $state = $this->get($assessment, $section);
        $restarted = false;
        if ($state && ! $state['done']) {
            $state['violations']++;
            if ($state['violations'] > QuizAttempt::rule('max_warnings')) {
                $state = ['index' => 0, 'at' => time(), 'violations' => 0, 'restarts' => $state['restarts'] + 1, 'done' => false];
                $restarted = true;
            }
            $this->put($assessment, $section, $state);
        }

        return $this->payload($assessment, $section, $restarted);
    }

    private function questions(CourseSection $section)
    {
        return $section->testQuestions('post')->with('options')->get();
    }

    private function get(Course $a, CourseSection $s): ?array
    {
        return session("sim.{$a->id}.{$s->id}");
    }

    private function put(Course $a, CourseSection $s, array $state): void
    {
        session(["sim.{$a->id}.{$s->id}" => $state]);
    }

    private function advance(Course $a, CourseSection $s, array $state): void
    {
        $state['index']++;
        $state['at'] = time();
        $state['done'] = $state['index'] >= $this->questions($s)->count();
        $this->put($a, $s, $state);
    }

    private function payload(Course $a, CourseSection $s, bool $restarted = false): JsonResponse
    {
        $base = ['roomUrl' => route('admin.assessments.simulation', $a), 'closesIn' => null, 'opensIn' => 0, 'maxWarnings' => QuizAttempt::rule('max_warnings')];
        $state = $this->get($a, $s);
        $questions = $this->questions($s);

        // A question whose time ran out stays empty, as for a participant.
        while ($state && ! $state['done'] && ($q = $questions->get($state['index'])) && time() - $state['at'] >= QuizAttempt::secondsFor($q)) {
            $this->advance($a, $s, $state);
            $state = $this->get($a, $s);
        }
        if (! $state) {
            return response()->json($base + ['status' => 'ready']);
        }
        if ($state['done']) {
            return response()->json($base + ['status' => 'done']);
        }

        $q = $questions->get($state['index']);
        $limit = QuizAttempt::secondsFor($q);

        return response()->json($base + [
            'status' => 'question', 'restarted' => $restarted, 'violations' => $state['violations'], 'restarts' => $state['restarts'],
            'index' => $state['index'], 'total' => $questions->count(), 'limit' => $limit,
            'left' => max(0, $limit - (time() - $state['at'])),
            'question' => [
                'type' => $q->type, 'html' => (string) $q->html(),
                'options' => $q->type === 'essay' ? [] : $q->options->map(fn ($o) => ['id' => $o->id, 'text' => $o->text])->values(),
                'picks' => $q->type === 'multiple' && $q->options->count() > QuizAttempt::ASSESSMENT_MULTIPLE_PICKS ? QuizAttempt::ASSESSMENT_MULTIPLE_PICKS : null,
            ],
        ]);
    }
}
