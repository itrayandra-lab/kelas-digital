<?php

namespace App\Support;

use App\Models\AssessmentDimension;
use App\Models\CourseSection;
use App\Models\QuizAttempt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Turns the paragraphs of a test document into questions. Two formats are read: the assessment package (see
 * parsePackage) and the original RayAcademy test template:
 *
 *   1. Question text            numbered multiple-choice question
 *   A. Option ... F. Option     its options
 *   Kunci: B                    the answer ("Kunci: A, C, E" for pick-several), or a key table with "No | Kunci" columns
 *   Skor: A=4; B=2; C=0         instead of a key: every option is acceptable but scores differently (skala sikap)
 *   Dimensi: D08 / Waktu: 60    optional: the competency it measures and its seconds
 *   SOAL ESSAY 1: ...           an essay (post-test only), everything up to the next essay or answer section
 *   PANDUAN JAWABAN IDEAL ESSAY 1 ...   the essay's answer guide, used by the AI grader
 */
class QuestionImport
{
    /**
     * @return array<int, array{type: string, question: string, options?: array<int, array{text: string, is_correct: bool}>, answer_key?: string}>
     */
    public static function parse(array $paragraphs, string $kind): array
    {
        $paragraphs = array_values($paragraphs);

        if (preg_grep(self::QUESTION, $paragraphs)) {
            return self::parsePackage($paragraphs, $kind);
        }

        $choices = $keys = $essays = $guides = $essayMeta = [];
        $mode = null;
        $current = null;

        foreach ($paragraphs as $i => $text) {
            if (preg_match('/^SOAL\s+ESSAY\s+(\d+)/i', $text, $m)) {
                [$mode, $current] = ['essay', (int) $m[1]];
                $essays[$current] = [$text];
                $essayMeta[$current] ??= [];

                continue;
            }
            if (preg_match('/^PANDUAN\s+JAWABAN\b.*?\bESSAY\s+(\d+)/i', $text, $m)) {
                [$mode, $current] = ['guide', (int) $m[1]];
                $guides[$current] = [$text];
                $essayMeta[$current] ??= [];

                continue;
            }
            if (preg_match('/^(KUNCI\s+JAWABAN|PANDUAN\s+JAWABAN)/i', $text)) {
                [$mode, $current] = ['keys', null];

                continue;
            }
            // "Dimensi:" or "Waktu:" under an essay or its guide belongs to that essay, not to its text.
            if (in_array($mode, ['essay', 'guide'], true) && self::readMeta($text, $essayMeta[$current])) {
                continue;
            }
            if ($mode === 'essay') {
                $essays[$current][] = $text;

                continue;
            }
            if ($mode === 'guide') {
                $guides[$current][] = $text;

                continue;
            }

            // A key table row: one cell with the number, the next with the letter.
            if (preg_match('/^\d+$/', $text) && preg_match('/^[A-H]$/i', $paragraphs[$i + 1] ?? '')) {
                $keys[(int) $text] = strtoupper($paragraphs[$i + 1]);

                continue;
            }
            if ($mode === 'keys') {
                continue;
            }
            if ($current !== null && preg_match('/^Kunci(?:\s+jawaban)?\s*:\s*([A-H](?:\s*[,;&]\s*[A-H]|\s+dan\s+[A-H])*)\s*$/i', $text, $m)) {
                $keys[$current] = self::letters($m[1]);

                continue;
            }
            if ($current !== null && isset($choices[$current]) && self::readMeta($text, $choices[$current])) {
                continue;
            }
            if (preg_match('/^(\d+)[.)]\s+(.+)$/s', $text, $m)) {
                $current = (int) $m[1];
                $choices[$current] = ['question' => trim($m[2]), 'options' => []];

                continue;
            }
            if ($current !== null && isset($choices[$current]) && preg_match('/^([A-H])[.)]\s+(.+)$/s', $text, $m)) {
                $choices[$current]['options'][strtoupper($m[1])] = trim($m[2]);
            }
        }

        return self::build($choices, $keys, $essays, $guides, $kind, $essayMeta);
    }

    /** "SOAL Q01 ..." or "SOAL 01 [Lesson ...]" starts a question; "Soal 01, 02, 03" in a key table does not. */
    private const QUESTION = '/^SOAL\s+Q?(\d+)\b(?!\s*,)(?:\s*:\s*(.+))?/is';

    /**
     * The RayAcademy assessment packages (2026). Two variants are read:
     *
     *   SOAL Q01 · TOPIC (Alokasi: 60 Detik)    SOAL 01  [Lesson 04.1 · Topic]   the question follows in the next paragraphs,
     *                                                                            or "Soal Q01: question" in one
     *   [ A ]  Option ... [ D ]  Option         A.  Option ... D.  Option
     *   EVALUASI Q01 · KUNCI: [ A ]             Soal 01: B,  Soal 01 (Kunci B — ...),  or a row "1. B | 2. A | 3. B"
     *   SOAL ESAI E01 ...                       SOAL 01: STUDI KASUS ESAI 1: ...   an essay, up to the next essay or section
     *   PANDUAN EVALUASI ESAI E01 ...           Model Jawaban Sempurna Esai 1 ...  its answer guide
     *   Rubrik Baku ...                         RUBRIK PENILAIAN ...               the rubric, added to every essay guide
     */
    private static function parsePackage(array $paragraphs, string $kind): array
    {
        $choices = $keys = $essays = $guides = $rubric = [];
        $mode = null;
        $current = null;

        foreach ($paragraphs as $text) {
            if (preg_match('/^(?:•\s*)?(?:EVALUASI\s+)?Q(\d+)\b.{0,40}?KUNCI\s*:\s*\[?\s*([A-H])\b/iu', $text, $m)
                || preg_match('/^Soal\s+(\d+)\s*(?::\s*|\(\s*Kunci\s+)([A-H])\b/i', $text, $m)) {
                $keys[(int) $m[1]] = strtoupper($m[2]);

                continue;
            }
            if (preg_match('/^\d+\.\s*[A-H]\s*(\||$)/', $text) && preg_match_all('/(\d+)\.\s*([A-H])\b/', $text, $rows, PREG_SET_ORDER)) {
                foreach ($rows as [, $no, $letter]) {
                    $keys[(int) $no] = strtoupper($letter);
                }

                continue;
            }
            if (preg_match('/^SOAL\s+(?:\d+\s*:\s*STUDI\s+KASUS\s+)?ESA[IY]\s+E?(\d+)/i', $text, $m)) {
                [$mode, $current] = ['essay', (int) $m[1]];
                $essays[$current] = [$text];

                continue;
            }
            if (preg_match('/^(?:PANDUAN\s+EVALUASI|Model\s+Jawaban\b.*?)\s+ESA[IY]\s+E?(\d+)/i', $text, $m)) {
                [$mode, $current] = ['guide', (int) $m[1]];
                $guides[$current] = [$text];

                continue;
            }
            if (preg_match('/^Rubrik\s+(Baku|Penilaian)/i', $text)) {
                $mode = 'rubric';
                $rubric[] = $text;

                continue;
            }
            if (preg_match('/^(BAGIAN\s+II\b|Skema\s+Kontrak|PEDOMAN\s+PENILAIAN|KUNCI\s+JAWABAN|STANDAR\s+KONVERSI)/i', $text)) {
                $mode = 'skip';

                continue;
            }
            // Section headings ("BAGIAN II: ...") can sit between questions; the next question resumes reading.
            if ($mode === 'skip' && preg_match(self::QUESTION, $text)) {
                $mode = null;
            }

            match ($mode) {
                'essay' => $essays[$current][] = $text,
                'guide' => $guides[$current][] = $text,
                'rubric' => $rubric[] = $text,
                'skip' => null,
                default => self::readChoiceLine($text, $choices, $current),
            };
        }

        foreach ($guides as $no => $lines) {
            $guides[$no] = array_merge($lines, $rubric);
        }

        $criteria = self::rubric($rubric);

        return array_map(fn ($q) => $q['type'] === 'essay' && $criteria ? $q + ['rubric' => $criteria] : $q,
            self::build($choices, $keys, $essays, $guides, $kind));
    }

    /**
     * Reads the criteria of a rubric table whose cells come one per line: a name, then its weight ("35%"), then one
     * or more descriptor cells (the 2026 packages have one, or a "good" and a "needs work" one). Gives null when no
     * criteria are found or the weights don't add up to 100, so the rubric then stays plain text in the answer key.
     *
     * @return array<int, array{name: string, weight: int, description: string}>|null
     */
    public static function rubric(array $lines): ?array
    {
        $lines = array_values(array_map('trim', $lines));
        $weights = array_keys(array_filter($lines, fn ($line) => preg_match('/^\d{1,3}\s*%$/', $line)));

        if (! $weights || $weights[0] === 0) {
            return null;
        }

        // Descriptor cells per row, taken from the first two rows; the last row has no next name to stop at.
        $cells = isset($weights[1]) ? $weights[1] - $weights[0] - 2 : 1;
        $criteria = array_map(fn ($at) => [
            'name' => preg_replace('/^\d+\.\s*/', '', $lines[$at - 1]),
            'weight' => (int) $lines[$at],
            'description' => mb_substr(implode(' ', array_slice($lines, $at + 1, max(0, $cells))), 0, 500),
        ], $weights);

        return array_sum(array_column($criteria, 'weight')) === 100 ? $criteria : null;
    }

    private static function readChoiceLine(string $text, array &$choices, ?int &$current): void
    {
        if (preg_match(self::QUESTION, $text, $m)) {
            $current = (int) $m[1];
            // "Soal Q01: question", or a "SOAL 01 [Lesson ...]" header line with the question below it in the same paragraph.
            $question = $m[2] ?? (str_contains($text, "\n") ? substr($text, strpos($text, "\n") + 1) : '');
            $choices[$current] = ['question' => trim($question), 'options' => []];
        } elseif ($current !== null && preg_match('/^(?:\[\s*([A-H])\s*\]|([A-H])[.)])\s+(.+)$/s', $text, $m)) {
            $choices[$current]['options'][strtoupper($m[1] ?: $m[2])] = trim($m[3]);
        } elseif ($current !== null && ! $choices[$current]['options']) {
            // The question text follows its "SOAL 01 [Lesson ...]" header.
            $choices[$current]['question'] = trim($choices[$current]['question']."\n".$text);
        }
    }

    private static function build(array $choices, array $keys, array $essays, array $guides, string $kind, array $essayMeta = []): array
    {
        $problems = [];
        $questions = [];

        foreach ($choices as $no => $q) {
            $problems = array_merge($problems, self::check($q + ['key' => (array) ($keys[$no] ?? [])], "Soal no. {$no}"));
            $questions[] = self::question($q + ['key' => (array) ($keys[$no] ?? [])]);
        }

        foreach ($essays as $no => $lines) {
            if ($kind === 'pre') {
                $problems[] = 'Pre-test tidak boleh berisi essay. Pindahkan essay ke post-test.';

                break;
            }
            if (empty($guides[$no])) {
                $problems[] = "Essay {$no}: bagian \"PANDUAN JAWABAN IDEAL ESSAY {$no}\" tidak ditemukan. AI butuh panduan ini untuk menilai.";
            }
            $problems = array_merge($problems, self::secondsProblem($essayMeta[$no]['seconds'] ?? null, "Essay {$no}"));

            $questions[] = ['type' => 'essay', 'question' => implode("\n", $lines), 'answer_key' => implode("\n", $guides[$no] ?? []),
                'dimension' => $essayMeta[$no]['dimension'] ?? null, 'duration_seconds' => $essayMeta[$no]['seconds'] ?? null];
        }

        if (! $questions) {
            $problems[] = 'Tidak ada soal yang terbaca. Pastikan soal bernomor "1. ..." dengan opsi "A. ...", atau essay berjudul "SOAL ESSAY 1: ...".';
        }

        if ($problems) {
            throw new InvalidArgumentException(implode(' ', $problems));
        }

        return $questions;
    }

    /** "A, C dan E" => ['A', 'C', 'E']. */
    private static function letters(string $text): array
    {
        // Whole letters only, so the "d" and "a" of "A dan C" are not read as keys.
        preg_match_all('/\b[A-H]\b/i', $text, $m);

        return array_values(array_unique(array_map('strtoupper', $m[0])));
    }

    /** "Skor: A=4; B=2", "Dimensi: D08", "Waktu: 60 detik": extra lines of a question in the Word or PDF template. */
    private static function readMeta(string $text, array &$q): bool
    {
        if (preg_match('/^Skor\s*:\s*(.+)$/i', $text, $m)) {
            $q['scores'] = self::scores($m[1]);
        } elseif (preg_match('/^(?:Dimensi|Kompetensi)\s*:\s*(.+)$/i', $text, $m)) {
            $q['dimension'] = trim($m[1]);
        } elseif (preg_match('/^(?:Waktu|Durasi|Detik)\s*:\s*(\d+)/i', $text, $m)) {
            $q['seconds'] = (int) $m[1];
        } else {
            return false;
        }

        return true;
    }

    /** "A=4; B=2; C=0" => ['A' => 4, 'B' => 2, 'C' => 0]. */
    private static function scores(string $text): array
    {
        preg_match_all('/([A-H])\s*[=:]\s*(-?\d+)/i', $text, $m, PREG_SET_ORDER);

        return collect($m)->mapWithKeys(fn ($x) => [strtoupper($x[1]) => (int) $x[2]])->all();
    }

    /** What is wrong with one parsed choice question, in words the person who wrote the file understands. */
    private static function check(array $q, string $where): array
    {
        $letters = array_keys($q['options']);
        $problems = [];

        if (trim($q['question']) === '') {
            $problems[] = "{$where}: teks soalnya kosong.";
        }
        if (count($letters) < 2) {
            $problems[] = "{$where}: pilihan jawaban (A, B, ...) tidak ditemukan, minimal 2.";
        } elseif (! empty($q['scores'])) {
            if ($missing = array_diff($letters, array_keys($q['scores']))) {
                $problems[] = "{$where}: skor untuk pilihan ".implode(', ', $missing).' belum diisi.';
            }
        } elseif (! $q['key']) {
            $problems[] = "{$where}: kunci jawaban belum diisi.";
        } elseif ($wrong = array_diff($q['key'], $letters)) {
            $problems[] = "{$where}: kunci ".implode(', ', $wrong).' tidak ada di pilihan jawabannya.';
        }

        return array_merge($problems, self::secondsProblem($q['seconds'] ?? null, $where));
    }

    /** The same 5 to 600 seconds the question form allows. */
    private static function secondsProblem(?int $seconds, string $where): array
    {
        return $seconds !== null && ($seconds < 5 || $seconds > 600) ? ["{$where}: waktu harus 5 sampai 600 detik."] : [];
    }

    /** One parsed choice question in the shape the controller saves: single, multiple (several keys) or scale (scores). */
    private static function question(array $q): array
    {
        $scale = ! empty($q['scores']);

        return [
            'type' => $scale ? 'scale' : (count($q['key']) > 1 ? 'multiple' : 'single'),
            'question' => trim($q['question']),
            'options' => collect($q['options'])->map(fn ($text, $letter) => [
                'text' => $text,
                'is_correct' => ! $scale && in_array($letter, $q['key'], true),
                'score' => $scale ? ($q['scores'][$letter] ?? 0) : null,
            ])->values()->all(),
            'dimension' => $q['dimension'] ?? null,
            'duration_seconds' => $q['seconds'] ?? null,
        ];
    }

    /**
     * The Excel template: one row per question under a title row with these columns (any order, other columns ignored):
     * No | Jenis | Soal | A ... F | Kunci | Skor | Dimensi | Detik | Panduan Essay.
     * "Jenis" may be empty: several keys make it pick-several, scores make it skala sikap, no options make it an essay.
     */
    public static function fromSheet(array $grid, string $kind): array
    {
        $titles = array_map(fn ($t) => strtolower(trim((string) $t)), array_shift($grid) ?? []);
        $col = fn (string ...$names) => collect($names)->map(fn ($n) => array_search($n, $titles, true))->first(fn ($i) => $i !== false);
        $at = ['question' => $col('soal', 'pertanyaan'), 'type' => $col('jenis', 'tipe'), 'key' => $col('kunci', 'kunci jawaban'),
            'scores' => $col('skor'), 'dimension' => $col('dimensi', 'kompetensi'), 'seconds' => $col('detik', 'waktu', 'waktu (detik)'),
            'guide' => $col('panduan essay', 'panduan jawaban', 'panduan'), 'no' => $col('no', 'nomor')];
        if ($at['question'] === null) {
            throw new InvalidArgumentException('Kolom "Soal" tidak ditemukan di baris pertama. Pakai template Excel dari halaman ini.');
        }
        $optionCols = collect(range('A', 'H'))->mapWithKeys(fn ($l) => [$l => array_search(strtolower($l), $titles, true)])->filter(fn ($i) => $i !== false);
        if ($optionCols->isEmpty() && $at['guide'] === null) {
            throw new InvalidArgumentException('Kolom pilihan jawaban (A, B, C, ...) tidak ditemukan di baris pertama. Samakan judul kolom dengan template Excel.');
        }

        $cell = fn (array $row, ?int $i) => $i === null ? '' : trim((string) ($row[$i] ?? ''));
        $questions = $problems = [];
        foreach ($grid as $r => $row) {
            $where = 'Baris '.($r + 2).($cell($row, $at['no']) !== '' ? ' (soal '.$cell($row, $at['no']).')' : '');
            if ($cell($row, $at['question']) === '') {
                // A blank row is skipped; a row with options but no question text would otherwise vanish without a word.
                if ($optionCols->contains(fn ($i) => $cell($row, $i) !== '') || $cell($row, $at['key']) !== '') {
                    $problems[] = "{$where}: kolom Soal masih kosong.";
                }

                continue;
            }
            $type = strtolower($cell($row, $at['type']));
            $options = $optionCols->map(fn ($i) => $cell($row, $i))->filter(fn ($t) => $t !== '')->all();
            $seconds = $cell($row, $at['seconds']);
            $meta = ['dimension' => $cell($row, $at['dimension']) ?: null] + ($seconds !== '' ? ['seconds' => (int) $seconds] : []);

            if (str_contains($type, 'essay') || str_contains($type, 'esai') || ($type === '' && ! $options)) {
                if ($kind === 'pre') {
                    $problems[] = "{$where}: pre-test tidak boleh berisi essay.";
                } elseif ($cell($row, $at['guide']) === '') {
                    $problems[] = "{$where}: essay wajib diberi panduan jawaban di kolom \"Panduan Essay\".";
                }
                $problems = array_merge($problems, self::secondsProblem($meta['seconds'] ?? null, $where));
                $questions[] = ['type' => 'essay', 'question' => $cell($row, $at['question']), 'answer_key' => $cell($row, $at['guide']),
                    'dimension' => $meta['dimension'], 'duration_seconds' => $meta['seconds'] ?? null];

                continue;
            }

            $q = ['question' => $cell($row, $at['question']), 'options' => $options, 'key' => self::letters($cell($row, $at['key']))]
                + (str_contains($type, 'skala') || $cell($row, $at['scores']) !== '' ? ['scores' => self::scores($cell($row, $at['scores']))] : []) + $meta;
            $problems = array_merge($problems, self::check($q, $where));
            if ((str_contains($type, 'tunggal') || str_contains($type, 'satu')) && count($q['key']) > 1) {
                $problems[] = "{$where}: jenisnya 1 jawaban, tapi kuncinya lebih dari satu.";
            }
            $questions[] = self::question($q);
        }

        if (! $questions) {
            $problems[] = 'Tidak ada soal di file ini. Isi mulai baris kedua, satu baris untuk satu soal.';
        }
        if ($problems) {
            throw new InvalidArgumentException(implode("\n", $problems));
        }

        return $questions;
    }

    /**
     * Text pulled from a PDF comes as lines, and a long question or option wraps over several of them. Lines that don't
     * start a new part (a number, a letter, "Kunci:", an essay title, ...) are joined to the line before.
     */
    public static function pdfParagraphs(string $text): array
    {
        $start = '/^(\d+[.)]\s|[A-H][.)]\s|\[\s*[A-H]\s*\]|(?i:Kunci|Skor|Dimensi|Kompetensi|Waktu|Durasi)\s*:|SOAL ESSAY\b|SOAL Q\d|PANDUAN JAWABAN\b|KUNCI JAWABAN\b)/u';
        $paragraphs = [];
        foreach (preg_split('/\R/u', $text) as $line) {
            $line = trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $line));
            if ($line === '') {
                continue;
            }
            if ($paragraphs && ! preg_match($start, $line)) {
                $paragraphs[count($paragraphs) - 1] .= ' '.$line;
            } else {
                $paragraphs[] = $line;
            }
        }

        return $paragraphs;
    }

    /**
     * Saves parsed questions into an empty part. Codes D01 to D12 bring the Human Framework with them; an unknown
     * competency or a wrong pick-three key leaves nothing behind. Returns how many framework competencies were added.
     */
    public static function save(CourseSection $section, array $questions, string $kind): int
    {
        if (! $section->course->is_assessment && collect($questions)->contains('type', 'scale')) {
            throw ValidationException::withMessages(['file' => 'Soal skala (kolom Skor) hanya untuk assessment. Di kelas, pakai kolom Kunci.']);
        }

        if ($section->course->is_assessment) {
            foreach ($questions as $i => $q) {
                if (($q['type'] ?? null) === 'multiple' && count($q['options']) > QuizAttempt::ASSESSMENT_MULTIPLE_PICKS
                    && collect($q['options'])->where('is_correct', true)->count() !== QuizAttempt::ASSESSMENT_MULTIPLE_PICKS) {
                    throw ValidationException::withMessages(['file' => 'Soal no. '.($i + 1).': Multiple Choice assessment harus punya tepat '.QuizAttempt::ASSESSMENT_MULTIPLE_PICKS.' kunci, karena peserta wajib memilih '.QuizAttempt::ASSESSMENT_MULTIPLE_PICKS.' jawaban.']);
                }
            }
        }

        // One transaction: a file refused below (an unknown competency) leaves no framework or questions behind.
        return DB::transaction(function () use ($questions, $section, $kind) {
            // A file using the blueprint codes D01 to D12 brings the Human Framework with it, so the admin needn't set it up first.
            $installed = 0;
            $codes = collect($questions)->pluck('dimension')->filter()->map(fn ($d) => strtoupper(trim($d)));
            if ($section->course->is_assessment && $codes->contains(fn ($c) => preg_match('/^D(0[1-9]|1[0-2])\b/', $c))) {
                $installed = AssessmentDimension::installFramework($section->course);
            }

            // "D08" or "Problem Solving" finds the competency whose name starts with or equals it.
            $dimensions = $section->course->dimensions()->get(['id', 'name']);
            $unknown = [];
            foreach ($questions as $i => $q) {
                $wanted = strtolower(trim((string) ($q['dimension'] ?? '')));
                $questions[$i]['dimension_id'] = $wanted === '' ? null : $dimensions->first(fn ($d) => strtolower($d->name) === $wanted || str_starts_with(strtolower($d->name), $wanted.' '))?->id;
                if ($wanted !== '' && ! $questions[$i]['dimension_id']) {
                    $unknown[] = $q['dimension'];
                }
            }
            if ($unknown) {
                throw ValidationException::withMessages(['file' => 'Dimensi '.implode(', ', array_unique($unknown)).' tidak dikenal. Pakai kode D01 sampai D12, atau kosongkan kolom Dimensi.']);
            }

            foreach ($questions as $i => $q) {
                $question = $section->questions()->create([
                    'course_id' => $section->course_id, 'kind' => $kind, 'type' => $q['type'], 'question' => $q['question'],
                    'answer_key' => $q['answer_key'] ?? null, 'rubric' => $q['rubric'] ?? null, 'order' => $i + 1,
                    'dimension_id' => $q['dimension_id'], 'duration_seconds' => $q['duration_seconds'] ?? null,
                ]);
                $question->options()->createMany($q['options'] ?? []);
            }

            return $installed;
        });
    }
}
