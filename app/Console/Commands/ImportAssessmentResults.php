<?php

namespace App\Console\Commands;

use App\Models\AssessmentResultSnapshot;
use App\Models\Course;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportAssessmentResults extends Command
{
    protected $signature = 'assessment:impor-hasil {slug : slug assessment} {file : CSV dari halaman Hasil (Unduh CSV)}';

    protected $description = 'Muat CSV hasil assessment ke database supaya halaman Analisis bisa memakainya. Menggantikan impor sebelumnya.';

    public function handle(): int
    {
        $course = Course::where('slug', $this->argument('slug'))->where('is_assessment', true)->first();
        $path = $this->argument('file');
        if (! $course || ! is_file($path)) {
            $this->error($course ? "File tidak ditemukan: $path" : 'Assessment tidak ditemukan.');

            return self::FAILURE;
        }

        $handle = fopen($path, 'r');
        $head = fgetcsv($handle, 0, ';');
        $head[0] = ltrim((string) $head[0], "\xEF\xBB\xBF");
        $col = array_flip($head);
        $get = fn (array $r, string $name) => isset($col[$name]) ? trim((string) ($r[$col[$name]] ?? '')) : '';
        $num = fn ($v) => $v === '' ? null : (float) $v;

        $rows = [];
        while (($r = fgetcsv($handle, 0, ';')) !== false) {
            if (! array_filter($r)) {
                continue;
            }
            $pillars = $dimensions = [];
            foreach ($head as $name) {
                if (preg_match('/^Pilar (.+) \(%\)$/', $name, $m)) {
                    $pillars[$m[1]] = $num($get($r, $name));
                } elseif (preg_match('/^(D\d{2}) .+\(%\)$/', $name, $m)) {
                    $dimensions[$m[1]] = $num($get($r, $name));
                }
            }
            $rows[] = [
                'course_id' => $course->id, 'name' => $get($r, 'Nama'), 'username' => $get($r, 'Username') ?: null,
                'email' => $get($r, 'Email') ?: null, 'company' => $get($r, 'Perusahaan') ?: null, 'position' => $get($r, 'Posisi') ?: null,
                'parts' => (int) $get($r, 'Bagian selesai'), 'pillars' => json_encode($pillars), 'dimensions' => json_encode($dimensions),
                'final_score' => $num($get($r, 'Nilai akhir')), 'created_at' => now(), 'updated_at' => now(),
            ];
        }
        fclose($handle);

        DB::transaction(function () use ($course, $rows) {
            AssessmentResultSnapshot::where('course_id', $course->id)->delete();
            foreach (array_chunk($rows, 100) as $chunk) {
                AssessmentResultSnapshot::insert($chunk);
            }
        });

        $this->info(count($rows).' peserta dimuat untuk "'.$course->title.'".');

        return self::SUCCESS;
    }
}
