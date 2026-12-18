<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Models\Employee;
use App\Support\QuestionImport;
use App\Support\Spreadsheet;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sets up the Annual Human Assessment the way Master Blueprint V1.6 lays it out: the profiling form, then five
 * parts, each filled from an Excel file in the question template ("...part-1-....xlsx" up to "...part-5-....xlsx").
 * Without a folder it uses the example questions in database/data/soal-awal-v16. The repo is public, so real
 * (confidential) questions never go there: add them in the admin, or upload files to the server and point here.
 *
 * php artisan assessment:buat-v16 --tanggal=2026-12-20 --karyawan
 */
class CreateAnnualAssessment extends Command
{
    protected $signature = 'assessment:buat-v16 {folder=database/data/soal-awal-v16 : folder berisi file Excel part-1 sampai part-5}
        {--judul=Annual Human Assessment RayCorp} {--tanggal= : tanggal pelaksanaan, misal 2026-12-20} {--karyawan : otomatis untuk semua karyawan}';

    protected $description = 'Buat assessment format Blueprint V1.6 (form profil + 5 part) dan impor soalnya dari Excel';

    /** The same schedule as the "Pakai format V1.6" button in the assessment form. */
    private const PARTS = [
        ['Employee Profiling Form', '14:30', '14:45'],
        ['Part 1: Single Choice Objective', '14:45', '15:10'],
        ['Part 2: Behavioral Judgment', '15:10', '15:35'],
        ['Part 3: Multiple Choice Objective', '15:55', '16:10'],
        ['Part 4: Multi-Dimensional Behavioral', '16:10', '16:25'],
        ['Part 5: Structured Guided Essay', '16:30', '17:10'],
    ];

    public function handle(): int
    {
        $folder = rtrim($this->argument('folder'), '/\\');
        $day = $this->option('tanggal');
        if ($day && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
            $this->error('Tanggal ditulis tahun-bulan-tanggal, misal 2026-12-20.');

            return self::FAILURE;
        }

        // Read every file before touching the database, so a mistake in one leaves nothing half made.
        $questions = [];
        foreach (range(1, 5) as $part) {
            $files = glob("{$folder}/*part-{$part}-*.xlsx") ?: [];
            if (count($files) !== 1) {
                $this->error("Part {$part}: harus ada tepat satu file \"...part-{$part}-....xlsx\" di {$folder}, ditemukan ".count($files).'.');

                return self::FAILURE;
            }
            try {
                $questions[$part] = QuestionImport::fromSheet(Spreadsheet::grid($files[0], 'xlsx'), 'post');
            } catch (\Throwable $e) {
                $this->error("Part {$part} (".basename($files[0])."):\n".$e->getMessage());

                return self::FAILURE;
            }
        }

        try {
            $assessment = DB::transaction(function () use ($questions, $day, $folder) {
                $assessment = Course::createAssessment([
                    'title' => $this->option('judul'),
                    'description' => 'Isi form profil karyawan dulu, lalu kerjakan lima bagian soal sesuai jadwal. Jeda antarbagian adalah waktu istirahat.',
                    'access_code' => Course::newAccessCode(),
                    'for_employees' => (bool) $this->option('karyawan'),
                ], null);

                foreach (self::PARTS as $i => [$title, $start, $end]) {
                    $section = $assessment->sections()->create([
                        'title' => $title, 'order' => $i + 1, 'is_free' => true, 'is_profiling' => $i === 0, 'is_scored' => $i !== 4,
                        'opens_at' => $day ? Carbon::parse("{$day} {$start}") : null,
                        'closes_at' => $day ? Carbon::parse("{$day} {$end}") : null,
                    ]);
                    if ($i > 0) {
                        QuestionImport::save($section, $questions[$i], 'post');
                    }
                    // Excel can't hold a rubric table; Part 5 takes one from "rubrik-part-5.json" ({"1": [criteria of essay 1], ...}).
                    if ($i === 5 && is_file($rubricFile = "{$folder}/rubrik-part-5.json")) {
                        $rubrics = json_decode(file_get_contents($rubricFile), true) ?: [];
                        foreach ($section->questions()->orderBy('order')->get() as $k => $essay) {
                            $essay->update(['rubric' => $rubrics[$k + 1] ?? null]);
                        }
                    }
                }

                return $assessment;
            });
        } catch (ValidationException $e) {
            $this->error(collect($e->errors())->flatten()->implode("\n"));

            return self::FAILURE;
        }

        if ($assessment->for_employees) {
            Employee::enroll(Employee::whereNotNull('user_id')->pluck('user_id'), $assessment);
        }

        foreach ($questions as $part => $list) {
            $this->line("Part {$part}: ".count($list).' soal');
        }
        $this->info("Selesai: {$assessment->title}, kode akses {$assessment->access_code}.");
        $this->line('Buka: '.route('admin.curriculum.show', [$assessment, 'tab' => 'tes']));

        return self::SUCCESS;
    }
}
