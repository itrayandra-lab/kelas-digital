<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/** One person's Employee Profiling Form answers for one assessment part (form: ProfilingStep and ProfilingQuestion). */
class ProfilingResponse extends Model
{
    protected $fillable = ['user_id', 'section_id', 'answers', 'step', 'submitted_at'];

    protected $casts = ['answers' => 'array', 'submitted_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** The live form: steps with their questions, cached until an admin changes it. */
    public static function sections(): array
    {
        return Cache::rememberForever('profiling-form', fn () => ProfilingStep::with('questions')->orderBy('order')->get()
            ->map(fn (ProfilingStep $step) => [
                'title' => $step->title, 'intro' => $step->intro,
                'questions' => $step->questions->map->toForm()->all(),
            ])->filter(fn ($step) => $step['questions'])->values()->all());
    }

    /** Number of questions in the given steps, or in the live form. */
    public static function questionCount(?array $steps = null): int
    {
        return collect($steps ?? self::sections())->sum(fn ($step) => count($step['questions']));
    }

    public static function forgetForm(): void
    {
        Cache::forget('profiling-form');
    }

    /** Validation for one step of the form. Answers must be one of the listed options; free text is capped. */
    public static function rules(array $section): array
    {
        $rules = [];
        foreach ($section['questions'] as $q) {
            $need = empty($q['optional']) ? 'required' : 'nullable';
            $id = $q['id'];
            switch ($q['type']) {
                case 'select':
                case 'radio':
                    $rules[$id] = [$need, 'string', Rule::in($q['options'])];
                    break;
                case 'checks':
                    $rules[$id] = array_filter([$need, 'array', isset($q['max']) ? 'max:'.$q['max'] : null]);
                    $rules[$id.'.*'] = ['string', Rule::in($q['options'])];
                    break;
                case 'matrix':
                    foreach (array_keys($q['rows']) as $r) {
                        $rules["$id.$r"] = [$need, Rule::in(array_map('strval', array_keys($q['cols'])))];
                    }
                    break;
                default:
                    $rules[$id] = [$need, 'string', $q['type'] === 'short' ? 'max:500' : 'max:3000'];
            }
            if (in_array('Lainnya', $q['options'] ?? [], true)) {
                $rules[$id.'_lainnya'] = ['nullable', 'string', 'max:300'];
            }
        }

        return $rules;
    }

    /** Readable answer for admin pages: a string, a list of strings, or [row => column label] for tables. */
    public function answerFor(array $q): string|array|null
    {
        $a = $this->answers[$q['id']] ?? null;
        $other = $this->answers[$q['id'].'_lainnya'] ?? null;
        $withOther = fn ($v) => $v === 'Lainnya' && filled($other) ? 'Lainnya: '.$other : $v;

        return match ($q['type']) {
            'checks' => array_map($withOther, (array) $a),
            'matrix' => collect($q['rows'])->mapWithKeys(fn ($row, $i) => [$row => $q['cols'][$a[$i] ?? ''] ?? null])->all(),
            default => is_string($a) ? $withOther($a) : null,
        };
    }
}
