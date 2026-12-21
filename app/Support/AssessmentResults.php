<?php

namespace App\Support;

use App\Models\Course;
use App\Models\CourseQuestion;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The ranking of an assessment. Per participant: the share of points earned in each competency and in each Human
 * Framework pillar (all questions of the pillar's competencies pooled), and a final score weighted by the competencies'
 * weights (a plain average of every question when no weight is set).
 *
 * Computed from the stored answers against the questions as they are now, so scores and competencies an admin adds
 * after the test still count for everyone who already took it. Parts not handed in score 0.
 */
class AssessmentResults
{
    /** @return Collection<int, array{rank:int, user:User, parts:int, scores:Collection, pillars:Collection, final:?float, unmarked:int, duplicate:bool}> */
    public static function for(Course $course): Collection
    {
        $dimensions = $course->dimensions;
        $pillarOf = $dimensions->pluck('pillar', 'id')->filter();
        $pillars = self::pillars($course);
        // Parts marked "tidak dinilai" (Part 4) are answered and stored but never count toward a score.
        $bySection = CourseQuestion::with('options')->where('course_id', $course->id)->where('kind', 'post')
            ->whereNotIn('section_id', $course->sections()->where('is_scored', false)->pluck('id'))->get()->groupBy('section_id');

        // shortcut: every handed-in attempt is loaded at once; fine for a few thousand participants, chunk per user past that.
        $attempts = QuizAttempt::with(['user:id,name,username,email,phone,company_code,internship_position', 'user.employee:id,user_id,company,division'])
            ->where('course_id', $course->id)->where('kind', 'post')->whereIn('status', ['graded', 'pending'])
            ->orderBy('id')->get(['id', 'user_id', 'section_id', 'answers', 'essay_marks', 'restarts', 'violation_log']);

        $rows = $attempts->groupBy('user_id')->map(function (Collection $userAttempts) use ($bySection, $dimensions, $pillarOf, $pillars) {
            $earned = $count = [];
            $unmarked = 0;
            // The first hand-in of each part is the one that counts.
            $handedIn = $userAttempts->unique('section_id');

            // A part not handed in counts as 0 for its questions, so skipping a part can't lift anyone's score.
            foreach ($bySection as $sectionId => $questions) {
                $attempt = $handedIn->firstWhere('section_id', $sectionId);
                $marks = (array) $attempt?->essay_marks;
                foreach ($questions as $question) {
                    $credit = match (true) {
                        ! $attempt => 0.0,
                        $question->type === 'essay' => array_key_exists($question->id, $marks) ? (float) $marks[$question->id] : null,
                        default => $question->scoreFor(($attempt->answers ?? [])[$question->id] ?? null),
                    };

                    if ($credit === null) {
                        $unmarked++;

                        continue;
                    }
                    $earned['part:'.$sectionId] = ($earned['part:'.$sectionId] ?? 0) + $credit;
                    $count['part:'.$sectionId] = ($count['part:'.$sectionId] ?? 0) + 1;
                    $pillar = $pillarOf[$question->dimension_id] ?? null;
                    foreach (array_filter(['all', $question->dimension_id ?? 'none', $pillar ? 'pillar:'.$pillar : null]) as $key) {
                        $earned[$key] = ($earned[$key] ?? 0) + $credit;
                        $count[$key] = ($count[$key] ?? 0) + 1;
                    }
                }
            }

            $percent = fn ($key) => isset($count[$key]) ? round($earned[$key] / $count[$key] * 100, 1) : null;
            $scores = $dimensions->mapWithKeys(fn ($d) => [$d->id => $percent($d->id)]);
            $weighted = $dimensions->filter(fn ($d) => $d->weight > 0 && $scores[$d->id] !== null);

            return [
                'user' => $userAttempts->first()->user,
                'parts' => $handedIn->count(),
                'scores' => $scores,
                'pillars' => $pillars->mapWithKeys(fn ($p) => [$p => $percent('pillar:'.$p)]),
                'partScores' => $bySection->keys()->mapWithKeys(fn ($id) => [$id => $percent('part:'.$id)])->all(),
                'final' => $weighted->isNotEmpty()
                    ? round($weighted->sum(fn ($d) => $d->weight * $scores[$d->id]) / $weighted->sum('weight'), 1)
                    : $percent('all'),
                'unmarked' => $unmarked,
                // Times the exam screen was left, and parts restarted from question 1 for leaving too often: worth a look.
                'leaves' => $userAttempts->sum(fn ($a) => count((array) $a->violation_log)),
                'restarts' => (int) $userAttempts->sum('restarts'),
            ];
        })->filter(fn ($row) => $row['user'])->sortByDesc('final')->values();

        // The same phone number or name on two accounts: probably one person who signed up twice to retake the test.
        $phones = $rows->map(fn ($row) => self::phoneKey($row['user']->phone))->filter()->countBy();
        $names = $rows->map(fn ($row) => mb_strtolower(trim($row['user']->name)))->countBy();

        return $rows->map(fn ($row, $i) => $row + [
            'rank' => $i + 1,
            'duplicate' => ($phones[self::phoneKey($row['user']->phone)] ?? 0) > 1 || $names[mb_strtolower(trim($row['user']->name))] > 1,
        ]);
    }

    /** Pillar names used by this assessment's competencies, in their order. */
    public static function pillars(Course $course): Collection
    {
        return $course->dimensions->pluck('pillar')->filter()->unique()->values();
    }

    /** 0812-3456 7890, +62 812 3456 7890 and 6281234567890 are one number. */
    public static function phoneKey(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return strlen($digits) < 8 ? null : preg_replace('/^(62|0)/', '', $digits);
    }
}
