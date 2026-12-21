<?php

namespace App\Models;

use App\Jobs\GradeEssayAnswers;
use App\Support\EssayGrader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * One run through a section's pre-test or post-test. Questions are shown one at a time; the server
 * keeps the index and when the current question started, so a refresh never adds time.
 */
class QuizAttempt extends Model
{
    /**
     * Exam timing the admin sets in Admin > Pengaturan Ujian (settings key exam_<name>); these are the starting values.
     * A question with its own time (duration_seconds) keeps that time.
     */
    public const RULES = [
        'choice_seconds' => 60,
        'essay_seconds' => 180,
        // Assessment essays are cases with guiding questions (Blueprint V1.5), so they get longer.
        'assessment_essay_seconds' => 240,
        // A test can be taken again this long after the previous attempt finished.
        'retake_minutes' => 5,
        // An assessment participant may leave the exam screen this many times, each with a warning; once more restarts the part.
        'max_warnings' => 3,
    ];

    /** Multiple choice in an assessment: pick exactly this many (AMM-02, six options, pick three). */
    public const ASSESSMENT_MULTIPLE_PICKS = 3;

    /** Allowance for network delay between the timer running out and the answer arriving. */
    // The browser sends the answer at 0 seconds; this covers the wait in a busy server's queue, not extra thinking time.
    public const GRACE_SECONDS = 10;

    /** One switch away often fires several browser events (blur, hidden, leaving full screen); they count once. */
    private const VIOLATION_DEBOUNCE_SECONDS = 3;

    protected $fillable = [
        'user_id', 'course_id', 'section_id', 'kind', 'status', 'current_index', 'question_started_at',
        'violations', 'restarts', 'violated_at', 'violation_log',
        'score', 'passed', 'answers', 'essay_marks', 'essay_detail', 'essay_rubric', 'ai_feedback', 'reviewed_at',
    ];

    protected $casts = [
        'passed' => 'boolean',
        'answers' => 'array',
        'essay_marks' => 'array',
        'essay_detail' => 'array',
        'essay_rubric' => 'array',
        'ai_feedback' => 'array',
        'question_started_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'violated_at' => 'datetime',
        'violation_log' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }

    public function questions(): Collection
    {
        return CourseQuestion::with('options')
            ->where('section_id', $this->section_id)
            ->where('kind', $this->kind)
            ->orderBy('order')->orderBy('id')
            ->get();
    }

    public function isInProgress(): bool
    {
        return $this->status === 'in_progress';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public static function rule(string $name): int
    {
        return (int) Setting::get('exam_'.$name, self::RULES[$name]);
    }

    public static function secondsFor(CourseQuestion $question): int
    {
        if ($question->duration_seconds) {
            return (int) $question->duration_seconds;
        }
        if ($question->type !== 'essay') {
            return self::rule('choice_seconds');
        }

        return in_array($question->course_id, Course::assessmentIds())
            ? self::rule('assessment_essay_seconds') : self::rule('essay_seconds');
    }

    /** Total time for a set of questions, for showing "20 menit" before a test starts. */
    public static function minutesFor(Collection $questions): int
    {
        return (int) ceil($questions->sum(fn ($q) => self::secondsFor($q)) / 60);
    }

    public function secondsLeft(CourseQuestion $question): int
    {
        return max(0, self::secondsFor($question) - (int) $this->question_started_at->diffInSeconds(now(), true));
    }

    public function timeIsUp(CourseQuestion $question): bool
    {
        return $this->question_started_at->diffInSeconds(now(), true) > self::secondsFor($question) + self::GRACE_SECONDS;
    }

    /**
     * Stores the answer for the current question (empty if its time ran out) and moves on.
     */
    public function answerCurrent(Collection $questions, mixed $answer): void
    {
        $question = $questions->get($this->current_index);
        $answers = (array) $this->answers;

        if ($question) {
            $answers[$question->id] = $this->timeIsUp($question) ? null : $this->clean($question, $answer);
        }

        $this->answers = $answers;
        $this->current_index++;
        $this->question_started_at = now();
    }

    /**
     * The participant left the exam screen. Within the max_warnings rule it is only counted; past it the part starts over from
     * the first question with its answers cleared. The part's closing time doesn't move. Returns true on a restart.
     */
    public function recordViolation(string $reason): bool
    {
        if ($this->violated_at && $this->violated_at->diffInSeconds(now(), true) < self::VIOLATION_DEBOUNCE_SECONDS) {
            return false;
        }

        $log = (array) $this->violation_log;
        $log[] = ['at' => now()->format('H:i:s'), 'reason' => mb_substr($reason, 0, 60)];
        $this->fill(['violation_log' => array_slice($log, -30), 'violated_at' => now(), 'violations' => $this->violations + 1]);

        if ($this->violations <= self::rule('max_warnings')) {
            return false;
        }

        $this->fill(['answers' => [], 'current_index' => 0, 'question_started_at' => now(), 'violations' => 0, 'restarts' => $this->restarts + 1]);

        return true;
    }

    /** The part closed while questions were left: they stay unanswered and the attempt is handed in. */
    public function closeOut(Collection $questions): void
    {
        $answers = (array) $this->answers;
        foreach ($questions->slice($this->current_index) as $question) {
            $answers[$question->id] ??= null;
        }
        $this->answers = $answers;
        $this->current_index = $questions->count();
    }

    /** Saves the attempt; once every question is answered it is scored, and essays go to the AI grader after saving. */
    public function saveAndGrade(Course $course): void
    {
        $questions = $this->questions();
        $finished = $this->isFinished($questions);

        // Choice questions are marked right away; a test with essays stays pending until they are marked.
        if ($finished) {
            $this->grade($questions, $course);
        }

        $this->save();

        // Only after the answers are saved: with a sync queue the job runs at once and must see them.
        if ($finished && $this->isPending()) {
            GradeEssayAnswers::dispatch($this->id);
        }
    }

    public function isFinished(Collection $questions): bool
    {
        return $this->current_index >= $questions->count();
    }

    private static function ieNote(array $criteria): string
    {
        $ie = count(array_filter($criteria, fn ($c) => ! empty($c['ie'])));

        return $ie ? "{$ie} kriteria IE diberi nilai ".EssayGrader::IE_SCORE.'. ' : '';
    }

    /**
     * Essays marked before 21 Dec 2026 counted an IE criterion as 0. This flags those criteria (their AI reason starts
     * with "[IE:") and recomputes the essay the current way, IE worth half. Attempts an admin already marked by hand
     * are left alone. Returns the essays whose mark changed.
     */
    public function rescoreIeCriteria(): int
    {
        if ($this->reviewed_at) {
            return 0;
        }
        [$rubrics, $marks, $feedback] = [(array) $this->essay_rubric, (array) $this->essay_marks, (array) $this->ai_feedback];
        $changed = 0;

        foreach ($rubrics as $id => $criteria) {
            $criteria = array_map(fn ($c) => $c + ['ie' => str_starts_with((string) ($c['reason'] ?? ''), '[IE:')], $criteria);
            $rubrics[$id] = $criteria;
            $mark = EssayGrader::total($criteria);
            if (! self::ieNote($criteria) || $mark === ($marks[$id] ?? null)) {
                continue;
            }

            $changed++;
            $marks[$id] = $mark;
            $feedback[$id] = 'Skor '.round($mark * 100).'/100. '.self::ieNote($criteria).preg_replace('/^Skor \d+\/100\. /', '', (string) ($feedback[$id] ?? ''));
        }

        [$this->essay_rubric, $this->essay_marks, $this->ai_feedback] = [$rubrics, $marks, $feedback];

        return $changed;
    }

    /**
     * Essays go to the AI grader; an empty essay is simply wrong. If the AI can't be reached or the
     * question has no answer key, the essay stays unmarked and the attempt waits for an admin.
     */
    public function finish(Collection $questions, Course $course, EssayGrader $grader): void
    {
        $marks = (array) $this->essay_marks;
        $feedback = (array) $this->ai_feedback;
        $rubrics = (array) $this->essay_rubric;

        foreach ($questions->where('type', 'essay') as $q) {
            $answer = trim((string) ($this->answers[$q->id] ?? ''));

            if ($answer === '') {
                // Assessment: empty or timed-out is IE (insufficient evidence), not an automatic 0; an admin reviews it.
                if ($course->is_assessment) {
                    $feedback[$q->id] = 'IE: tidak ada jawaban untuk dinilai, perlu review manusia.';

                    continue;
                }
                $marks[$q->id] = 0;
                $feedback[$q->id] = 'Tidak dijawab.';

                continue;
            }

            // Without an answer key the AI has nothing to compare against; an admin marks it instead.
            if (trim((string) $q->answer_key) === '') {
                continue;
            }

            if ($result = $grader->grade($q->question, (string) $q->answer_key, $answer, $q->rubric)) {
                if (isset($result['criteria'])) {
                    $rubrics[$q->id] = $result['criteria'];
                }
                $marks[$q->id] = $result['score'];
                $feedback[$q->id] = 'Skor '.round($result['score'] * 100).'/100. '.self::ieNote($result['criteria'] ?? []).$result['reason'].' (dinilai AI via '.$result['provider'].')';
            }
        }

        $this->essay_marks = $marks;
        $this->ai_feedback = $feedback;
        $this->essay_rubric = $rubrics ?: null;
        $this->grade($questions, $course);
    }

    /**
     * Scores the attempt. Choice questions are checked automatically; essays count only once marked,
     * so an attempt with an unmarked essay stays pending without a score. Essay marks are 0 to 1.
     *
     * In a class, as in a school exam, the choice questions and the essays are each scored out of 100 and
     * combined by the class's essay weight: 60/40 by default, whatever the number of questions on each side.
     * An assessment counts every question as one point; its ranking weighs competencies instead.
     */
    public function grade(Collection $questions, Course $course): void
    {
        $marks = (array) $this->essay_marks;
        $hasUnmarkedEssay = $questions->contains(fn ($q) => $q->type === 'essay' && ! array_key_exists($q->id, $marks));

        if ($hasUnmarkedEssay) {
            $this->fill(['status' => 'pending', 'score' => null, 'passed' => false]);

            return;
        }

        // Each question earns 0 to 1; partial answers earn part of it.
        $credit = fn ($q) => $q->type === 'essay' ? (float) $marks[$q->id] : $q->scoreFor($this->answers[$q->id] ?? null);
        $average = fn (Collection $part) => $part->isEmpty() ? null : $part->sum($credit) / $part->count();
        [$essays, $choices] = $questions->partition(fn ($q) => $q->type === 'essay');
        [$essayAvg, $choiceAvg] = [$average($essays), $average($choices)];

        $share = match (true) {
            $questions->isEmpty() => 1.0,
            $course->is_assessment, $essayAvg === null || $choiceAvg === null => $average($questions),
            default => $choiceAvg * (100 - $course->essay_weight) / 100 + $essayAvg * $course->essay_weight / 100,
        };
        $score = (int) round($share * 100);

        $this->fill([
            'status' => 'graded',
            'score' => $score,
            // The pre-test only needs to be taken; the post-test must reach the course's pass score.
            'passed' => $this->kind === 'pre' || $score >= $course->post_test_pass_score,
        ]);
    }

    private function clean(CourseQuestion $question, mixed $answer): mixed
    {
        if ($question->type === 'essay') {
            $text = trim(mb_substr((string) $answer, 0, 5000));

            return $text === '' ? null : $text;
        }

        // Only option ids that belong to this question are kept.
        $ids = collect((array) $answer)->map(fn ($id) => (int) $id)->intersect($question->options->pluck('id'))->values();

        if ($ids->isEmpty()) {
            return null;
        }

        return $question->type === 'multiple' ? $ids->all() : $ids->first();
    }
}
