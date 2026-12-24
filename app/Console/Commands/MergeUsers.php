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

        $clashes = [];
        foreach (self::ONE_PER_PERSON as $table => $keys) {
            $column = self::MOVE[$table];
            $mine = DB::table($table)->where($column, $from->id)->get($keys ?: ['id']);
            foreach ($mine as $row) {
                $taken = DB::table($table)->where($column, $to->id)->where(fn ($q) => collect($keys)->each(fn ($k) => $q->where($k, $row->$k)))->exists();
                if ($taken) {
                    $clashes[] = $table.($keys ? ' ('.collect($keys)->map(fn ($k) => "$k={$row->$k}")->implode(', ').')' : '');
                }
            }
        }
        if ($clashes) {
            $this->error('Kedua akun sama-sama punya data ini, jadi tidak bisa digabung otomatis: '.implode('; ', $clashes));

            return self::FAILURE;
        }

        $counts = collect(self::MOVE)->map(fn ($column, $table) => DB::table($table)->where($column, $from->id)->count())->filter();
        $schools = DB::table('course_category_user')->where('user_id', $from->id)->count();
        $roles = $from->getRoleNames()->diff($to->getRoleNames());
        $this->table(['Data', 'Jumlah dipindah'], $counts->map(fn ($n, $t) => [$t, $n])->values()->push(['sekolah pakar', $schools])->push(['peran tambahan', $roles->implode(', ') ?: '-']));
        if ($this->option('email')) {
            $this->line("Email akun \"ke\" menjadi: {$from->email}");
        }

        if (! $this->option('simpan')) {
            $this->warn('Belum ada yang diubah. Jalankan lagi dengan --simpan untuk menggabungkan.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($from, $to, $roles) {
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
