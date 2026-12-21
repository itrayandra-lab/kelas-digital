<?php

namespace App\Support;

use App\Models\ProfilingQuestion;
use App\Models\ProfilingResponse;
use App\Models\ProfilingStep;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The Employee Profiling Form as a spreadsheet: one row per question, so an admin can download it, edit it in Excel
 * and upload it again. Lists (choices, table rows, table columns) go in one cell, separated by "|" or a line break.
 */
class ProfilingSheet
{
    public const HEADER = ['Langkah', 'Keterangan langkah', 'Kode', 'Jenis', 'Pertanyaan', 'Petunjuk', 'Pilihan', 'Baris tabel', 'Kolom tabel', 'Maks pilih', 'Wajib'];

    /** Words an admin may type in the "Jenis" column. */
    private const TYPE_WORDS = [
        'dropdown' => 'select', 'daftar' => 'select', 'pilih beberapa' => 'checks', 'pilih satu' => 'radio',
        'jawaban singkat' => 'short', 'singkat' => 'short', 'jawaban panjang' => 'long', 'panjang' => 'long', 'tabel' => 'matrix',
    ];

    /** Why one question can't be saved, or null. Shared by the admin form and the import. */
    public static function problem(array $q): ?string
    {
        $choices = count($q['options'] ?? []);

        return match (true) {
            ! isset(ProfilingQuestion::TYPES[$q['type'] ?? '']) => 'Jenis tidak dikenal. Pakai salah satu: pilih satu, dropdown, pilih beberapa, jawaban singkat, jawaban panjang, tabel.',
            trim((string) ($q['text'] ?? '')) === '' => 'Pertanyaan masih kosong.',
            mb_strlen($q['text']) > 2000 => 'Pertanyaan terlalu panjang (paling banyak 2000 huruf).',
            mb_strlen((string) ($q['hint'] ?? '')) > 300 => 'Petunjuk terlalu panjang (paling banyak 300 huruf).',
            in_array($q['type'], ['radio', 'select', 'checks'], true) && $choices < 2 => 'Isi minimal 2 pilihan jawaban, dipisah tanda | atau baris baru.',
            $choices !== count(array_unique($q['options'] ?? [])) => 'Ada pilihan jawaban yang ditulis dua kali.',
            $q['type'] === 'checks' && $q['max'] !== null && ($q['max'] < 1 || $q['max'] > $choices) => "Maks pilih harus angka 1 sampai {$choices}, atau dikosongkan.",
            $q['type'] === 'matrix' && count($q['rows'] ?? []) < 1 => 'Tabel butuh minimal 1 baris (Baris tabel).',
            $q['type'] === 'matrix' && count($q['cols'] ?? []) < 2 => 'Tabel butuh minimal 2 kolom jawaban (Kolom tabel).',
            $q['type'] === 'matrix' && count($q['cols']) !== count(array_unique($q['cols'])) => 'Ada kolom tabel yang ditulis dua kali.',
            default => null,
        };
    }

    /** "a | b" or one per line -> ['a', 'b']. */
    public static function list(?string $cell): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\||\R/', (string) $cell)), fn ($v) => $v !== ''));
    }

    /** Spreadsheet rows -> steps with questions. Throws with every row that needs fixing, so nothing half-saves. */
    public static function read(array $grid): array
    {
        $head = array_map(fn ($h) => mb_strtolower(trim((string) $h)), array_shift($grid) ?? []);
        $at = array_combine(array_map('mb_strtolower', self::HEADER), array_map(fn ($name) => array_search(mb_strtolower($name), $head, true), self::HEADER));
        if ($at['langkah'] === false || $at['pertanyaan'] === false || $at['jenis'] === false) {
            throw ValidationException::withMessages(['file' => 'Baris pertama harus berisi judul kolom, minimal Langkah, Jenis, dan Pertanyaan. Unduh template supaya formatnya pas.']);
        }
        $cell = fn ($row, $name) => $at[$name] === false ? '' : trim((string) ($row[$at[$name]] ?? ''));

        $steps = [];
        $errors = [];
        $codes = [];
        $last = null;
        foreach ($grid as $i => $row) {
            if (implode('', array_map(fn ($v) => trim((string) $v), $row)) === '') {
                continue;
            }
            $line = $i + 2;
            $title = $cell($row, 'langkah') ?: $last;
            if (! $title) {
                $errors[] = "Baris {$line}: kolom Langkah masih kosong.";

                continue;
            }
            $last = $title;
            $steps[$title] ??= ['title' => mb_substr($title, 0, 150), 'intro' => null, 'questions' => []];
            $steps[$title]['intro'] ??= $cell($row, 'keterangan langkah') ?: null;

            $type = self::type($cell($row, 'jenis'));
            $max = $cell($row, 'maks pilih');
            $q = [
                'code' => $cell($row, 'kode') ?: null, 'type' => $type, 'text' => $cell($row, 'pertanyaan'), 'hint' => $cell($row, 'petunjuk') ?: null,
                'options' => self::list($cell($row, 'pilihan')), 'rows' => self::list($cell($row, 'baris tabel')), 'cols' => self::list($cell($row, 'kolom tabel')),
                'max' => $max === '' ? null : (int) $max,
                'optional' => in_array(mb_strtolower($cell($row, 'wajib')), ['tidak', 'no', 'opsional', 'boleh kosong'], true),
            ];
            if ($q['code'] && ! preg_match('/^q\d{2,3}$/i', $q['code'])) {
                $errors[] = "Baris {$line}: kode \"{$q['code']}\" tidak dikenal. Kode berbentuk q01, q02, dan seterusnya. Kosongkan untuk pertanyaan baru.";
            } elseif ($q['code'] && isset($codes[strtolower($q['code'])])) {
                $errors[] = "Baris {$line}: kode {$q['code']} dipakai dua kali. Kosongkan kode untuk pertanyaan baru.";
            } elseif ($problem = self::problem($q)) {
                $errors[] = "Baris {$line}: {$problem}";
            }
            if ($q['code']) {
                $codes[strtolower($q['code'])] = true;
                $q['code'] = strtolower($q['code']);
            }
            $steps[$title]['questions'][] = $q;
        }

        if (! $steps && ! $errors) {
            $errors[] = 'File tidak berisi pertanyaan.';
        }
        if ($errors) {
            throw ValidationException::withMessages(['file' => implode("\n", array_slice($errors, 0, 30))]);
        }

        return array_values($steps);
    }

    /** Replaces the whole form in one go. Known codes keep their answers; new questions get codes never used before. */
    public static function replace(array $steps): void
    {
        DB::transaction(function () use ($steps) {
            $old = ProfilingQuestion::get()->keyBy('code');
            $next = (int) collect($steps)->flatMap(fn ($s) => array_column($s['questions'], 'code'))->merge($old->keys())
                ->map(fn ($c) => (int) substr((string) $c, 1))->max() + 1;

            ProfilingStep::query()->delete();
            foreach ($steps as $s => $step) {
                $model = ProfilingStep::create(['title' => $step['title'], 'intro' => $step['intro'], 'order' => $s]);
                foreach ($step['questions'] as $n => $q) {
                    $code = $q['code'] ?? sprintf('q%02d', $next++);
                    $model->questions()->create(self::attributes($q, $old->get($code)) + ['code' => $code, 'order' => $n]);
                }
            }
        });
        ProfilingResponse::forgetForm();
    }

    /** Model columns for one checked question; table columns keep the keys earlier answers were stored under. */
    public static function attributes(array $q, ?ProfilingQuestion $old = null): array
    {
        $choice = in_array($q['type'], ['radio', 'select', 'checks'], true);
        $matrix = $q['type'] === 'matrix';

        return [
            'type' => $q['type'], 'text' => trim($q['text']), 'hint' => $q['hint'] ?: null, 'optional' => (bool) $q['optional'],
            'options' => $choice ? array_values($q['options']) : null,
            'max' => $q['type'] === 'checks' ? $q['max'] : null,
            'rows' => $matrix ? array_values($q['rows']) : null,
            'cols' => $matrix ? ProfilingQuestion::columnPairs(ProfilingQuestion::columnKeys($q['cols'], $old?->columns() ?? [])) : null,
        ];
    }

    /** The live form as spreadsheet rows, header first. */
    public static function rows(): array
    {
        $rows = [self::HEADER];
        foreach (ProfilingStep::with('questions')->orderBy('order')->get() as $step) {
            foreach ($step->questions as $n => $q) {
                $rows[] = [
                    $step->title, $n === 0 ? $step->intro : '', $q->code, ProfilingQuestion::TYPES[$q->type] ?? $q->type, $q->text, $q->hint,
                    implode(' | ', $q->options ?? []), implode(' | ', $q->rows ?? []), implode(' | ', $q->columns()), $q->max, $q->optional ? 'Tidak' : 'Ya',
                ];
            }
        }

        return $rows;
    }

    private static function type(string $word): ?string
    {
        $word = mb_strtolower(trim($word));
        if (isset(ProfilingQuestion::TYPES[$word])) {
            return $word;
        }
        foreach (ProfilingQuestion::TYPES as $key => $label) {
            if ($word === mb_strtolower($label)) {
                return $key;
            }
        }
        foreach (self::TYPE_WORDS as $needle => $key) {
            if (str_contains($word, $needle)) {
                return $key;
            }
        }

        return null;
    }
}
