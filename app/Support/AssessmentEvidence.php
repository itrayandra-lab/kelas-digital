<?php

namespace App\Support;

use App\Models\Course;
use App\Models\CourseQuestion;
use App\Models\ProfilingQuestion;
use App\Models\ProfilingResponse;
use App\Models\QuizAttempt;
use Illuminate\Support\Facades\Cache;

/**
 * What the Analisis page needs beyond the scores, read from the stored answers (Master Blueprint V1.7.2):
 *  - Part 4 (MC-B) pattern interpretation through the DOC 03 lookup: no score, only orientation and flags for a human reviewer;
 *  - each essay case with its mark and the answer, for the human review the Blueprint requires;
 *  - question quality (difficulty, discrimination, option spread, ceiling), the "pilot" checks of the quality gate;
 *  - the Employee Profiling Form read as skill mapping, digital readiness, mobility, aspiration and obstacles.
 * Nothing here scores anyone. Cached for a few minutes per set of answers.
 */
class AssessmentEvidence
{
    private const LOOKUP = 'resources/data/part4-lookup.json';

    public static function for(Course $course): array
    {
        $stamp = QuizAttempt::where('course_id', $course->id)->selectRaw('count(*) n, max(updated_at) t')->first();
        $profiling = ProfilingResponse::selectRaw('count(*) n, max(updated_at) t')->first();
        $key = 'assessment-evidence:v2:'.$course->id.':'.$stamp->n.':'.$stamp->t.':'.$profiling->n.':'.$profiling->t;

        return Cache::remember($key, now()->addMinutes(10), fn () => self::compute($course));
    }

    private static function compute(Course $course): array
    {
        $codes = $course->dimensions->mapWithKeys(fn ($d) => [$d->id => substr($d->name, 0, 3)]);
        $sections = $course->sections()->where('is_profiling', false)->orderBy('order')->get();
        $questions = CourseQuestion::with('options')->where('course_id', $course->id)->where('kind', 'post')->orderBy('order')->orderBy('id')->get()->groupBy('section_id');
        $attempts = QuizAttempt::with('user:id,email')->where('course_id', $course->id)->where('kind', 'post')->whereIn('status', ['graded', 'pending'])
            ->orderBy('id')->get(['id', 'user_id', 'section_id', 'answers', 'essay_marks', 'essay_detail'])->groupBy('user_id')
            ->map(fn ($list) => $list->unique('section_id')->keyBy('section_id'));
        $emails = $attempts->map(fn ($list) => $list->first()->user?->email)->filter();

        $people = [];
        $items = [];
        $totals = [];
        $part4 = null;
        $part4Section = null;

        foreach ($sections as $section) {
            $part = preg_match('/Part\s*(\d)/i', $section->title, $m) ? (int) $m[1] : null;
            $list = $questions[$section->id] ?? collect();
            if ($list->isEmpty()) {
                continue;
            }
            if (! $section->is_scored && $part === 4 && $list->count() === 15 && is_file(base_path(self::LOOKUP))) {
                $part4Section = [$section, $list];

                continue;
            }
            if (! $section->is_scored) {
                continue;
            }
            $essayNo = 0;
            foreach ($list as $i => $q) {
                $rows = [];
                foreach ($attempts as $userId => $byUser) {
                    $attempt = $byUser[$section->id] ?? null;
                    if (! $attempt) {
                        continue;
                    }
                    $credit = $q->type === 'essay'
                        ? (array_key_exists($q->id, (array) $attempt->essay_marks) ? (float) $attempt->essay_marks[$q->id] : null)
                        : $q->scoreFor(($attempt->answers ?? [])[$q->id] ?? null);
                    if ($credit !== null) {
                        $rows[$userId] = $credit;
                        $totals[$userId] = ($totals[$userId] ?? 0) + $credit;
                    }
                    if ($q->type === 'essay' && ($email = $emails[$userId] ?? null)) {
                        $people[$email]['essay'][] = ['case' => $essayNo + 1, 'credit' => $credit, 'detail' => ($attempt->essay_detail ?? [])[$q->id] ?? null, 'answer' => mb_substr((string) (($attempt->answers ?? [])[$q->id] ?? ''), 0, 1500)];
                    }
                }
                $q->type === 'essay' ? $essayNo++ : null;
                $items[] = ['q' => $q, 'part' => $part, 'no' => $i + 1, 'section' => $section->id, 'credits' => $rows, 'dim' => $codes[$q->dimension_id] ?? null];
            }
        }

        $quality = array_map(fn ($it) => self::quality($it, $attempts, $totals), $items);

        if ($part4Section) {
            [$section, $list] = $part4Section;
            $part4 = self::part4($section, $list, $attempts, $emails, $people);
        }
        foreach ($people as &$p) {
            if (isset($p['essay'])) {
                usort($p['essay'], fn ($a, $b) => $a['case'] <=> $b['case']);
            }
        }
        unset($p);
        [$profile, $profilePeople] = self::profiling($emails);
        foreach ($profilePeople as $email => $card) {
            $people[$email]['profile'] = $card;
        }

        return ['people' => $people, 'quality' => $quality, 'part4' => $part4, 'profiling' => $profile];
    }

    /** Difficulty, discrimination (credit against the rest of the test), option spread and the flags a pilot reviewer looks for. */
    private static function quality(array $it, $attempts, array $totals): array
    {
        $q = $it['q'];
        $credits = $it['credits'];
        $n = count($credits);
        $p = $n ? array_sum($credits) / $n : null;
        $rest = array_map(fn ($uid) => $totals[$uid] - $credits[$uid], array_keys($credits));
        $disc = AssessmentEngine::pearson(array_values($credits), $rest);

        $opts = [];
        if ($q->type !== 'essay') {
            $weights = $q->type === 'scale' ? $q->options->map(fn ($o) => (float) $o->score) : null;
            [$min, $max] = $weights ? [$weights->min(), $weights->max()] : [0, 1];
            $responded = 0;
            $count = [];
            foreach ($attempts as $byUser) {
                $a = $byUser[$it['section']] ?? null;
                if (! $a) {
                    continue;
                }
                $responded++;
                foreach (array_unique((array) (($a->answers ?? [])[$q->id] ?? [])) as $id) {
                    $count[(int) $id] = ($count[(int) $id] ?? 0) + 1;
                }
            }
            foreach ($q->options->values() as $k => $o) {
                $opts[] = [
                    'l' => chr(65 + $k), 't' => mb_substr($o->text, 0, 70), 'share' => $responded ? round(($count[$o->id] ?? 0) / $responded * 100) : 0,
                    'w' => $q->type === 'scale' ? ($max > $min ? round(($o->score - $min) / ($max - $min), 2) : 0) : ($o->is_correct ? 1 : 0),
                ];
            }
        }

        $flags = [];
        if ($n >= 10) {
            if ($p >= 0.9) {
                $flags[] = 'terlalu-mudah';
            } elseif ($p <= 0.2) {
                $flags[] = 'terlalu-sulit';
            }
            if ($disc !== null && $disc < 0) {
                $flags[] = 'daya-beda-negatif';
            } elseif ($disc !== null && $disc < 0.1) {
                $flags[] = 'daya-beda-rendah';
            }
            // The blueprint asks for the 0.00 option to stay plausible: nobody picking it means it is not a real distractor.
            if (array_filter($opts, fn ($o) => $o['w'] == 0 && $o['share'] < 3) && $q->type !== 'multiple') {
                $flags[] = 'pengecoh-sepi';
            }
            if ($opts && max(array_column($opts, 'share')) >= 80 && $q->type !== 'multiple') {
                $flags[] = 'satu-opsi-dominan';
            }
        }

        return [
            'id' => $q->id, 'part' => $it['part'], 'no' => $it['no'], 'type' => $q->type, 'dim' => $it['dim'], 'text' => mb_substr(preg_replace('/\s+/', ' ', $q->question), 0, 110),
            'n' => $n, 'p' => $p === null ? null : round($p, 2), 'disc' => $disc === null ? null : round($disc, 2), 'opts' => $opts, 'flags' => $flags,
        ];
    }

    /** Looks each participant's three picks up in DOC 03 and sums up how the group chose. */
    private static function part4($section, $list, $attempts, $emails, array &$people): array
    {
        $lookup = collect(json_decode(file_get_contents(base_path(self::LOOKUP)), true))->values();
        $summary = [];
        foreach ($list->values() as $i => $q) {
            $item = $lookup[$i];
            $letters = $q->options->values()->mapWithKeys(fn ($o, $k) => [$o->id => chr(65 + $k)]);
            $picked = array_fill_keys(array_keys($item['options']), 0);
            $flagged = 0;
            $responded = 0;
            foreach ($attempts as $userId => $byUser) {
                $given = (array) (($byUser[$section->id]->answers ?? [])[$q->id] ?? []);
                $code = collect($given)->map(fn ($id) => $letters[(int) $id] ?? null)->filter()->unique()->sort()->implode('');
                if (strlen($code) !== 3 || ! isset($item['combos'][$code])) {
                    continue;
                }
                $responded++;
                foreach (str_split($code) as $l) {
                    $picked[$l]++;
                }
                $combo = $item['combos'][$code];
                $flagged += $combo['flag'] ? 1 : 0;
                if ($email = $emails[$userId] ?? null) {
                    $people[$email]['part4'][] = ['id' => $item['id'], 'indicator' => $item['indicator'], 'title' => $item['title'], 'picks' => $code, 'orient' => $combo['orient'], 'flag' => $combo['flag']];
                }
            }
            $summary[] = [
                'id' => $item['id'], 'indicator' => $item['indicator'], 'title' => $item['title'], 'n' => $responded,
                'flagged' => $responded ? round($flagged / $responded * 100) : null,
                'options' => array_map(fn ($l) => ['l' => $l, 'orient' => $item['options'][$l]['orient'], 'reason' => $item['options'][$l]['reason'], 'share' => $responded ? round($picked[$l] / $responded * 100) : 0], array_keys($item['options'])),
            ];
        }

        return $summary;
    }

    /** Org-level counts (not per person) plus one card per participant, from the Employee Profiling Form. */
    private static function profiling($emails): array
    {
        $texts = ProfilingQuestion::whereIn('code', ['q11', 'q21'])->get()->keyBy('code');
        $apps = (array) ($texts['q11']->rows ?? []);
        $moves = (array) ($texts['q21']->rows ?? []);
        $levels = ['Belum pernah', 'Sedikit', 'Dasar', 'Mandiri', 'Mahir'];
        $responses = ProfilingResponse::with('user:id,email')->get()->filter(fn ($r) => $r->user && $r->submitted_at);

        $count = fn (string $q) => $responses->flatMap(fn ($r) => (array) ($r->answers[$q] ?? []))->filter()->countBy()->sortDesc()->take(8)->all();
        $digital = [];
        foreach ($apps as $i => $app) {
            $vals = $responses->map(fn ($r) => isset($r->answers['q11'][$i]) ? (int) $r->answers['q11'][$i] : null)->filter(fn ($v) => $v !== null);
            $digital[] = ['app' => $app, 'n' => $vals->count(), 'mandiri' => $vals->count() ? round($vals->filter(fn ($v) => $v >= 3)->count() / $vals->count() * 100) : null, 'avg' => $vals->count() ? round($vals->avg(), 1) : null];
        }
        $mobility = [];
        foreach ($moves as $i => $row) {
            $vals = $responses->map(fn ($r) => isset($r->answers['q21'][$i]) ? (int) $r->answers['q21'][$i] : null)->filter(fn ($v) => $v !== null);
            $mobility[] = ['row' => $row, 'n' => $vals->count(), 'ready' => $vals->count() ? round($vals->filter(fn ($v) => $v === 0)->count() / $vals->count() * 100) : null, 'conditional' => $vals->count() ? round($vals->filter(fn ($v) => $v === 1)->count() / $vals->count() * 100) : null];
        }
        $mismatch = $responses->filter(fn ($r) => ($r->answers['q01'] ?? null) && ($r->answers['q16'] ?? null) && $r->answers['q01'] !== $r->answers['q16'])->count();

        $summary = [
            'n' => $responses->count(), 'digital' => $digital, 'mobility' => $mobility, 'fit' => $responses->pluck('answers.q13')->filter()->countBy()->all(),
            'obstacles' => $count('q25'), 'learning' => $count('q28'), 'expect' => $count('q20'), 'skills' => $count('q07'), 'preferOther' => $mismatch,
        ];

        $cards = [];
        $short = fn ($v, $n = 280) => mb_substr(trim((string) (is_array($v) ? implode(', ', $v) : $v)), 0, $n);
        foreach ($responses as $r) {
            $email = $r->user->email;
            if (! $email) {
                continue;
            }
            $a = $r->answers;
            $levelsOf = collect($apps)->map(fn ($app, $i) => ['app' => $app, 'v' => isset($a['q11'][$i]) ? (int) $a['q11'][$i] : null])->filter(fn ($x) => $x['v'] !== null);
            $cards[$email] = [
                'dept' => $a['q01'] ?? null, 'position' => $short($a['q02'] ?? null, 100), 'tenure' => $a['q03'] ?? null, 'fit' => $a['q13'] ?? null, 'prefer' => $a['q16'] ?? null,
                'liked' => $short($a['q15'] ?? null), 'skills' => $short($a['q07'] ?? null), 'hidden' => $short($a['q10'] ?? null), 'aspiration' => $short($a['q19'] ?? null),
                'responsibility' => $short($a['q18'] ?? null), 'expect' => $short($a['q20'] ?? null), 'learn' => $short($a['q28'] ?? null), 'training' => $short($a['q29'] ?? null),
                'obstacles' => $short($a['q25'] ?? null), 'ideas' => $short($a['q27'] ?? null),
                'digital' => $levelsOf->isEmpty() ? null : ['avg' => round($levelsOf->avg('v'), 1), 'top' => $levelsOf->sortByDesc('v')->take(3)->map(fn ($x) => $x['app'].' ('.$levels[$x['v']].')')->values()->all(), 'low' => $levelsOf->where('v', '<=', 1)->pluck('app')->take(4)->values()->all()],
                'mobility' => collect($moves)->map(fn ($row, $i) => isset($a['q21'][$i]) ? ['row' => $row, 'v' => (int) $a['q21'][$i]] : null)->filter()->values()->all(),
            ];
        }

        return [$summary, $cards];
    }
}
