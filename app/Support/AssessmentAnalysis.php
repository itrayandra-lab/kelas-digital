<?php

namespace App\Support;

use App\Models\AssessmentDimension;
use App\Models\AssessmentResultSnapshot;
use App\Models\AssessmentReview;
use App\Models\Course;
use App\Models\CourseQuestion;
use Illuminate\Support\Collection;

/**
 * Everything the Analisis page needs, in one array the page turns into charts: the Human Framework (4 pillars, 12 dimensions,
 * 48 indicators of the Master Blueprint), one row per participant, and the evidence each dimension rests on
 * (scored questions per part, from the questions as they are now).
 *
 * Participants come from the live attempts; with none yet (or none left) from the last CSV loaded with assessment:impor-hasil.
 */
class AssessmentAnalysis
{
    public static function for(Course $course): array
    {
        $framework = self::framework();
        $codes = $course->dimensions->mapWithKeys(fn ($d) => [$d->id => substr($d->name, 0, 3)]);

        $live = AssessmentResults::for($course);
        if ($live->isNotEmpty()) {
            $source = ['type' => 'live', 'label' => 'Hasil langsung dari jawaban peserta', 'at' => null];
            $participants = $live->map(fn ($r) => [
                'name' => $r['user']->name, 'email' => $r['user']->email, 'company' => $r['user']->company_code, 'position' => $r['user']->internship_position,
                'parts' => $r['parts'], 'pillars' => $r['pillars']->all(),
                'dims' => $r['scores']->mapWithKeys(fn ($v, $id) => [$codes[$id] ?? $id => $v])->all(), 'final' => $r['final'],
            ]);
        } else {
            $snapshots = AssessmentResultSnapshot::where('course_id', $course->id)->orderByDesc('final_score')->get();
            $source = $snapshots->isEmpty()
                ? ['type' => 'none', 'label' => 'Belum ada hasil', 'at' => null]
                : ['type' => 'csv', 'label' => 'Hasil dari file CSV yang dimuat', 'at' => $snapshots->max('updated_at')?->format('d M Y H:i')];
            $participants = $snapshots->map(fn ($s) => [
                'name' => $s->name, 'email' => $s->email, 'company' => $s->company, 'position' => $s->position,
                'parts' => $s->parts, 'pillars' => $s->pillars, 'dims' => $s->dimensions, 'final' => $s->final_score,
            ]);
        }

        // Part number (from "Part 3: ...") by section id, so a participant's score per part can be shown as P1..P5.
        $partOf = $course->sections()->get()->mapWithKeys(fn ($s) => [$s->id => preg_match('/Part\s*(\d)/i', $s->title, $m) ? (int) $m[1] : null])->filter();
        if ($live->isNotEmpty()) {
            $participants = $participants->map(fn ($p, $i) => $p + ['partScores' => collect($live[$i]['partScores'])->mapWithKeys(fn ($v, $id) => isset($partOf[$id]) ? [$partOf[$id] => $v] : [])->all()]);
        }

        $coverage = self::coverage($course, $framework, $codes);
        $enough = collect($coverage['rows'])->mapWithKeys(fn ($r) => [$r['code'] => $r['status'] === 'kandidat'])->all();

        $engine = AssessmentEngine::run(AssessmentInterpretation::enrich($participants->values()->map(fn ($p, $i) => ['id' => $i] + $p)->all(), $enough), $enough);

        return [
            'source' => $source,
            'framework' => $framework,
            'participants' => $engine['participants'],
            'org' => $engine['org'],
            'lenses' => AssessmentInterpretation::LENSES,
            'patterns' => AssessmentEngine::PATTERNS,
            'ev' => collect(AssessmentEvidence::for($course))->only(['quality', 'part4', 'profiling'])->all(),
            'reviews' => AssessmentReview::where('course_id', $course->id)->pluck('status', 'email')->all(),
            'dictionary' => AssessmentInterpretation::dictionary(),
            'coverage' => $coverage,
        ];
    }

    /** @return list<array{pillar:string, dims:list<array{code:string, name:string, indicators:list<string>}>}> */
    public static function framework(): array
    {
        $out = [];
        foreach (AssessmentDimension::HUMAN_FRAMEWORK as $pillar => $dims) {
            $list = [];
            foreach ($dims as $name => $indicators) {
                $list[] = ['code' => substr($name, 0, 3), 'name' => trim(substr($name, 4)), 'indicators' => array_map('trim', explode(';', $indicators))];
            }
            $out[] = ['pillar' => $pillar, 'dims' => $list];
        }

        return $out;
    }

    /**
     * Questions per dimension and part. Only parts that count toward the score are evidence: the blueprint wants at least two
     * substantive pieces from different situations before an indicator is scored; fewer is "IE" (bukti tidak cukup), not zero.
     */
    private static function coverage(Course $course, array $framework, Collection $codes): array
    {
        $sections = $course->sections()->where('is_profiling', false)->get()->filter(fn ($s) => $s->testQuestions('post')->exists())->values();
        $questions = CourseQuestion::where('course_id', $course->id)->where('kind', 'post')->whereNotNull('dimension_id')->get(['section_id', 'dimension_id']);

        $rows = [];
        foreach ($framework as $group) {
            foreach ($group['dims'] as $dim) {
                $mine = $questions->filter(fn ($q) => ($codes[$q->dimension_id] ?? null) === $dim['code']);
                $counts = $sections->mapWithKeys(fn ($s) => [$s->id => $mine->where('section_id', $s->id)->count()])->all();
                $scored = $sections->where('is_scored', true)->sum(fn ($s) => $counts[$s->id]);
                $rows[] = [
                    'code' => $dim['code'], 'counts' => $counts, 'scored' => $scored,
                    'status' => $scored >= 2 ? 'kandidat' : ($scored === 1 ? 'awal' : 'kosong'),
                ];
            }
        }

        return [
            'sections' => $sections->map(fn ($s) => ['id' => $s->id, 'title' => $s->title, 'scored' => (bool) $s->is_scored])->all(),
            'rows' => $rows,
        ];
    }
}
