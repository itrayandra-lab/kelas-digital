<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Models\QuizAttempt;
use App\Support\EssayGrader;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Recomputes essays marked before 21 Dec 2026, when an IE criterion (insufficient evidence) counted as 0.
 * IE now counts as half. Uses the criterion scores the AI already gave, so no AI call is made. Shows the change first; --simpan writes it.
 */
class RescoreIeEssays extends Command
{
    protected $signature = 'assessment:nilai-ulang-ie {slug : slug assessment} {--simpan : simpan hasilnya (tanpa ini hanya ditampilkan)}';

    protected $description = 'Hitung ulang essay assessment yang kriteria IE-nya dulu dihitung 0';

    public function handle(): int
    {
        $course = Course::where('is_assessment', true)->where('slug', $this->argument('slug'))->first();
        if (! $course) {
            $this->error('Assessment dengan slug itu tidak ditemukan.');

            return self::FAILURE;
        }

        $attempts = QuizAttempt::with('user:id,name')->where('course_id', $course->id)->where('kind', 'post')
            ->where('essay_rubric', 'like', '%[IE:%')->whereNull('reviewed_at')->get();
        $rows = [];

        DB::transaction(function () use ($attempts, $course, &$rows) {
            foreach ($attempts as $attempt) {
                $before = [$attempt->score, $attempt->status];
                if (! $changed = $attempt->rescoreIeCriteria()) {
                    continue;
                }
                $attempt->grade($attempt->questions(), $course);
                $rows[] = [$attempt->user?->name ?? '#'.$attempt->user_id, $before[0] ?? '-', $attempt->score ?? '-', $changed, $before[1].' -> '.$attempt->status];
                if ($this->option('simpan')) {
                    $attempt->save();
                }
            }
        });

        $this->table(['Nama', 'Nilai lama', 'Nilai baru', 'Essay berubah', 'Status'], $rows);
        $this->info(count($rows).' percobaan berubah. Setiap kriteria IE kini bernilai '.EssayGrader::IE_SCORE.'.');
        $this->line($this->option('simpan') ? 'Tersimpan.' : 'Belum disimpan. Jalankan lagi dengan --simpan setelah database di-backup.');

        return self::SUCCESS;
    }
}
