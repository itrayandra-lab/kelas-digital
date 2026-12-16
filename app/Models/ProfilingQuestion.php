<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One question of the Employee Profiling Form. Answers are stored under its code (q01, q02, ...), so the code never changes.
 * Types: select (dropdown), radio (pick one), checks (pick several, optional max), short, long, matrix (one column per row).
 * An option named "Lainnya" opens a text field, stored as "<code>_lainnya".
 */
class ProfilingQuestion extends Model
{
    public const TYPES = [
        'radio' => 'Pilih satu',
        'select' => 'Pilih satu dari daftar panjang (dropdown)',
        'checks' => 'Pilih beberapa',
        'short' => 'Jawaban singkat',
        'long' => 'Jawaban panjang',
        'matrix' => 'Tabel (satu pilihan per baris)',
    ];

    protected $fillable = ['profiling_step_id', 'code', 'type', 'text', 'hint', 'options', 'rows', 'cols', 'max', 'optional', 'order'];

    protected $casts = ['options' => 'array', 'rows' => 'array', 'cols' => 'array', 'optional' => 'boolean', 'max' => 'integer'];

    protected static function booted(): void
    {
        static::saved(fn () => ProfilingResponse::forgetForm());
        static::deleted(fn () => ProfilingResponse::forgetForm());
    }

    public function step()
    {
        return $this->belongsTo(ProfilingStep::class, 'profiling_step_id');
    }

    /** The next free code after the highest qNN in use, so a new question never takes over old answers. */
    public static function nextCode(): string
    {
        $max = static::pluck('code')->map(fn ($c) => preg_match('/^q(\d+)$/', $c, $m) ? (int) $m[1] : 0)->max() ?? 0;

        return sprintf('q%02d', $max + 1);
    }

    /** Table columns keep their stored keys when the label stays, so earlier answers still read right; new labels get the next number. */
    public static function columnKeys(array $labels, array $old = []): array
    {
        $cols = [];
        $next = collect(array_keys($old))->filter(fn ($k) => is_numeric($k))->map(fn ($k) => (int) $k)->max();
        $next = $next === null ? 0 : $next + 1;
        foreach ($labels as $label) {
            $key = array_search($label, $old, true);
            $cols[(string) ($key === false ? $next++ : $key)] = $label;
        }

        return $cols;
    }

    /** Table columns as key => label, in the order the admin set ("cols" is stored as [key, label] pairs to keep that order). */
    public function columns(): array
    {
        return collect($this->cols ?? [])->mapWithKeys(fn ($pair) => [(string) $pair[0] => $pair[1]])->all();
    }

    public static function columnPairs(array $cols): array
    {
        return array_map(fn ($k, $label) => [(string) $k, $label], array_keys($cols), $cols);
    }

    /** The shape the form page, validation and admin pages read (the layout config/profiling.php used to have). */
    public function toForm(): array
    {
        return array_filter([
            'id' => $this->code, 'type' => $this->type, 'text' => $this->text, 'hint' => $this->hint,
            'options' => in_array($this->type, ['select', 'radio', 'checks'], true) ? array_values($this->options ?? []) : null,
            'rows' => $this->type === 'matrix' ? array_values($this->rows ?? []) : null,
            'cols' => $this->type === 'matrix' ? $this->columns() : null,
            'max' => $this->type === 'checks' ? $this->max : null,
            'optional' => $this->optional ?: null,
        ], fn ($v) => $v !== null && $v !== '');
    }
}
