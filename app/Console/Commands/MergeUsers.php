<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Moves everything one person did under a second account onto their main account, then deletes the second one. */
class MergeUsers extends Command
{
    protected $signature = 'pengguna:gabung
        {dari : username akun yang dihapus}
        {ke : username akun yang dipertahankan}
        {--email : pakai email akun "dari" (misalnya email SSO karyawan) untuk akun "ke"}
        {--daftar-ganda : kalau dua akun terdaftar di assessment atau kelas gratis/uji coba yang sama, hapus pendaftaran akun "dari" (jawabannya tetap dipindah)}
        {--nilai-pertama : kalau dua akun sama-sama mengerjakan assessment yang sama, pakai jawaban percobaan pertama dan hapus yang kedua (termasuk --daftar-ganda)}
        {--simpan : benar-benar simpan; tanpa ini hanya menampilkan rencana}';

    protected $description = 'Gabungkan dua akun milik satu orang: data akun "dari" pindah ke akun "ke", lalu akun "dari" dihapus.';

    /** Table => user column. Rows here move as they are. */
    private const MOVE = [
        'enrollments' => 'user_id',
        'quiz_attempts' => 'user_id',
        'profiling_responses' => 'user_id',
        'lesson_progress' => 'user_id',
        'event_registrations' => 'user_id',
        'employees' => 'user_id',
        'experts' => 'user_id',
        'articles' => 'author_id',
        'courses' => 'created_by',
        'vouchers' => 'created_by',
        'assessment_reviews' => 'reviewer_id',
        'users' => 'supervisor_id',
    ];

    /** Table => the columns that, with the user column, may appear only once per person. */
    private const ONE_PER_PERSON = [
        'enrollments' => ['course_id'],
        'profiling_responses' => ['section_id'],
        'lesson_progress' => ['lesson_id'],
        'event_registrations' => ['event_id'],
        'employees' => [],
        'experts' => [],
    ];

    public function handle(): int
    {
        $from = User::where('username', $this->argument('dari'))->first();
        $to = User::where('username', $this->argument('ke'))->first();
        if (! $from || ! $to || $from->is($to)) {
            $this->error(! $from || ! $to ? 'Username tidak ditemukan.' : 'Dua username itu akun yang sama.');

            return self::FAILURE;
        }

        if ($this->option('email') && blank($from->email)) {
            $this->error("Akun {$from->username} tidak punya email, jadi --email akan mengosongkan email akun {$to->username}. Jalankan tanpa --email.");

            return self::FAILURE;
        }

        $this->line("Dari: {$from->username} ({$from->name}, {$from->email}) → dihapus");
        $this->line("Ke:   {$to->username} ({$to->name}, {$to->email}) → dipertahankan");

        // Two sign-ups to the same assessment, or to the same class without paying (free or trial): the answers sit in
        // quiz_attempts, so one sign-up row can go. A paid sign-up may hold an order, so it always stops the merge.
        $firstOnly = $this->option('nilai-pertama');
        $assessments = DB::table('courses')->where('is_assessment', true)->pluck('id');
        $doubleSignUps = $this->option('daftar-ganda') || $firstOnly
            ? DB::table('enrollments')->where('user_id', $from->id)
                ->whereIn('course_id', DB::table('enrollments')->where('user_id', $to->id)->select('course_id'))
                ->where(fn ($q) => $q->whereIn('course_id', $assessments)
                    ->orWhere(fn ($q) => $q->whereIn('payment_method', ['free', 'trial'])->whereNull('order_id')))
                ->pluck('id')
            : collect();
        // A lesson both accounts opened only says "done" twice; the target's mark stays.
        $doubleLessons = DB::table('lesson_progress')->where('user_id', $from->id)
            ->whereIn('lesson_id', DB::table('lesson_progress')->where('user_id', $to->id)->select('lesson_id'))->pluck('id');

        // Both accounts took the same assessment (someone retaking it under a new account): only one try may count.
        $startedAt = fn (User $user) => DB::table('quiz_attempts')->where('user_id', $user->id)->whereIn('course_id', $assessments)
            ->selectRaw('course_id, min(created_at) as started')->groupBy('course_id')->pluck('started', 'course_id');
        [$fromStarts, $toStarts] = [$startedAt($from), $startedAt($to)];
        $retaken = $fromStarts->keys()->intersect($toStarts->keys());
        if ($retaken->isNotEmpty() && ! $firstOnly) {
            $this->error('Kedua akun sudah mengerjakan assessment yang sama (course_id='.$retaken->implode(', ').'). Tambahkan --nilai-pertama untuk memakai jawaban percobaan pertama.');

            return self::FAILURE;
        }
        // Course => whose answers go: the account that started later.
        $secondTries = $retaken->mapWithKeys(fn ($course) => [$course => $fromStarts[$course] <= $toStarts[$course] ? $to->id : $from->id]);
        $dropped = $secondTries->map(fn ($user, $course) => DB::table('quiz_attempts')->where('user_id', $user)->where('course_id', $course)->count());

        $clashes = [];
        foreach (self::ONE_PER_PERSON as $table => $keys) {
            $column = self::MOVE[$table];
            $mine = DB::table($table)->where($column, $from->id)->whereNotIn('id', match ($table) {
                'enrollments' => $doubleSignUps, 'lesson_progress' => $doubleLessons, default => []
            })->get($keys ?: ['id']);
            foreach ($mine as $row) {
                $taken = DB::table($table)->where($column, $to->id)->where(fn ($q) => collect($keys)->each(fn ($k) => $q->where($k, $row->$k)))->exists();
                if ($taken) {
                    $clashes[] = $table.($keys ? ' ('.collect($keys)->map(fn ($k) => "$k={$row->$k}")->implode(', ').')' : '');
                }
            }
        }
        if ($clashes) {
            $this->error('Kedua akun sama-sama punya data ini, jadi tidak bisa digabung otomatis: '.implode('; ', $clashes).'. Kalau yang dobel hanya pendaftaran assessment atau kelas gratis, tambahkan --daftar-ganda.');

            return self::FAILURE;
        }

        $counts = collect(self::MOVE)->map(fn ($column, $table) => DB::table($table)->where($column, $from->id)->count())
            ->put('enrollments', DB::table('enrollments')->where('user_id', $from->id)->count() - $doubleSignUps->count())
            ->put('lesson_progress', DB::table('lesson_progress')->where('user_id', $from->id)->count() - $doubleLessons->count())
            ->put('quiz_attempts', DB::table('quiz_attempts')->where('user_id', $from->id)->count() - $dropped->filter(fn ($n, $course) => $secondTries[$course] === $from->id)->sum())
            ->filter();
        $schools = DB::table('course_category_user')->where('user_id', $from->id)->count();
        $roles = $from->getRoleNames()->diff($to->getRoleNames());
        $this->table(['Data', 'Jumlah dipindah'], $counts->map(fn ($n, $t) => [$t, $n])->values()->push(['sekolah pakar', $schools])->push(['pendaftaran ganda dihapus', $doubleSignUps->count()])->push(['jawaban percobaan kedua dihapus', $dropped->sum()])->push(['peran tambahan', $roles->implode(', ') ?: '-']));
        if ($this->option('email')) {
            $this->line("Email akun \"ke\" menjadi: {$from->email}");
        }

        if (! $this->option('simpan')) {
            $this->warn('Belum ada yang diubah. Jalankan lagi dengan --simpan untuk menggabungkan.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($from, $to, $roles, $doubleSignUps, $doubleLessons, $secondTries) {
            DB::table('enrollments')->whereIn('id', $doubleSignUps)->delete();
            DB::table('lesson_progress')->whereIn('id', $doubleLessons)->delete();
            foreach ($secondTries as $course => $user) {
                DB::table('quiz_attempts')->where('user_id', $user)->where('course_id', $course)->delete();
            }
            foreach (self::MOVE as $table => $column) {
                DB::table($table)->where($column, $from->id)->update([$column => $to->id]);
            }
            foreach (DB::table('course_category_user')->where('user_id', $from->id)->pluck('course_category_id') as $school) {
                DB::table('course_category_user')->insertOrIgnore(['user_id' => $to->id, 'course_category_id' => $school]);
            }
            // Their open sessions belong to an account that is about to go; they sign in again.
            DB::table('sessions')->where('user_id', $from->id)->delete();
            $email = $from->email;
            $to->assignRole($roles->all());
            $from->syncRoles([]);
            $from->delete();
            if ($this->option('email')) {
                $to->forceFill(['email' => $email, 'email_verified_at' => $to->email_verified_at ?? now()])->save();
            }
        });

        $this->info("Selesai. Akun {$from->username} sudah digabung ke {$to->username} dan dihapus.");

        return self::SUCCESS;
    }
}
