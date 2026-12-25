<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class CourseQuestion extends Model
{
    public const TYPES = [
        'single' => 'Pilihan ganda (1 jawaban)',
        'multiple' => 'Pilihan ganda (lebih dari 1 jawaban)',
        'true_false' => 'Benar / Salah',
        'essay' => 'Essay',
        'scale' => 'Skala sikap (tiap pilihan punya skor)',
    ];

    /** Pre-tests only measure the starting point, so they have no essays. */
    public const PRE_TYPES = ['single', 'multiple', 'true_false'];

    protected $fillable = ['course_id', 'section_id', 'kind', 'dimension_id', 'type', 'question', 'image', 'answer_key', 'rubric', 'order', 'duration_seconds', 'points'];

    protected $casts = ['rubric' => 'array', 'points' => 'integer'];

    protected static function booted(): void
    {
        static::deleted(fn (self $question) => $question->image && Storage::disk('public')->delete($question->image));
    }

    /**
     * The question as safe HTML for participants: text lines stay as written, lines starting with "|" become a table
     * (the first of them is the header row), and the uploaded picture follows the text.
     */
    public function html(): HtmlString
    {
        $out = $text = $rows = [];
        $flushText = function () use (&$out, &$text) {
            if ($text) {
                $out[] = '<p style="margin:0 0 .6em">'.implode('<br>', array_map('e', $text)).'</p>';
                $text = [];
            }
        };
        $flushTable = function () use (&$out, &$rows) {
            if (! $rows) {
                return;
            }
            $cells = fn (array $row, string $tag, string $style) => implode('', array_map(fn ($c) => "<{$tag} style=\"{$style}\">".e($c)."</{$tag}>", $row));
            $cell = 'border:1px solid #d5dee6;padding:6px 10px;text-align:left;vertical-align:top;font-weight:400';
            $head = array_shift($rows);
            $out[] = '<div style="overflow-x:auto;margin:0 0 .8em"><table style="border-collapse:collapse;width:100%;font-size:.92em">'
                .'<thead><tr>'.$cells($head, 'th', $cell.';background:#eaf1f7;font-weight:600').'</tr></thead><tbody>'
                .implode('', array_map(fn ($r) => '<tr>'.$cells($r, 'td', $cell).'</tr>', $rows)).'</tbody></table></div>';
            $rows = [];
        };

        foreach (preg_split('/\R/', trim((string) $this->question)) as $line) {
            $line = trim($line);
            if (str_starts_with($line, '|')) {
                $flushText();
                // A "|---|---|" line under the header is optional and only there for people used to Markdown.
                if (! preg_match('/^[|:\-\s]+$/', $line)) {
                    $rows[] = array_map('trim', explode('|', trim($line, '|')));
                }

                continue;
            }
            $flushTable();
            $text[] = $line;
        }
        $flushText();
        $flushTable();

        if ($this->image) {
            $out[] = '<img src="'.e(asset('storage/'.$this->image)).'" alt="Gambar soal" loading="lazy" style="display:block;max-width:100%;height:auto;border-radius:10px;margin:0 0 .8em">';
        }

        return new HtmlString(implode('', $out));
    }

    public function section()
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function dimension()
    {
        return $this->belongsTo(AssessmentDimension::class, 'dimension_id');
    }

    public function options()
    {
        return $this->hasMany(QuestionOption::class)->orderBy('id');
    }

    /** How many options a multiple-choice question asks for: three of six (AMM-02); free when there are too few options. */
    public function picks(): ?int
    {
        return $this->type === 'multiple' && $this->options->count() > QuizAttempt::ASSESSMENT_MULTIPLE_PICKS
            ? QuizAttempt::ASSESSMENT_MULTIPLE_PICKS : null;
    }

    /** How many options a learner may tick in a test scored by points: as many as there are right ones. Null means no limit. */
    public function pickLimit(): ?int
    {
        return $this->points && $this->type === 'multiple' ? $this->options->where('is_correct', true)->count() : null;
    }

    /**
     * Credit for a choice question, from 0 to 1. Single and true/false are all or nothing. "Pick all that
     * apply" gives partial credit: each correct pick adds a share, each wrong pick takes one away
     * (so ticking every option doesn't pay off), never below zero. With points, every correct pick counts and a
     * wrong one costs nothing, since only as many options as there are right ones may be ticked. Essays are scored by the AI or an admin.
     */
    public function scoreFor(mixed $answer): float
    {
        if ($this->type === 'essay') {
            return 0.0;
        }

        // Skala sikap: every answer is acceptable but worth different points; the lowest scores 0, the highest 1.
        if ($this->type === 'scale') {
            $picked = $this->options->firstWhere('id', (int) collect((array) $answer)->first());
            [$min, $max] = [$this->options->min('score'), $this->options->max('score')];

            return $picked && $max > $min ? ($picked->score - $min) / ($max - $min) : 0.0;
        }

        $given = collect((array) $answer)->map(fn ($id) => (int) $id)->unique();
        $correct = $this->options->where('is_correct', true)->pluck('id');

        if ($given->isEmpty() || $correct->isEmpty()) {
            return 0.0;
        }

        if ($this->type !== 'multiple') {
            return $given->values()->all() === $correct->values()->all() ? 1.0 : 0.0;
        }

        $hits = $given->intersect($correct)->count();
        $misses = $given->diff($correct)->count();

        // Pick-three in an assessment: 3 right = 1, 2 right = 0.5, 0 or 1 right = 0 (Part 3 scoring rule), whatever the third pick was.
        if ($correct->count() === QuizAttempt::ASSESSMENT_MULTIPLE_PICKS && in_array($this->course_id, Course::assessmentIds()) && $this->options->count() > $correct->count()) {
            return [0.0, 0.0, 0.5, 1.0][min($hits, 3)];
        }

        // The page stops at the limit; picks beyond it (a tampered form) each cancel a correct one.
        if ($this->points) {
            return max(0, $hits - max(0, $given->count() - $correct->count())) / $correct->count();
        }

        return max(0, $hits - $misses) / $correct->count();
    }
}
