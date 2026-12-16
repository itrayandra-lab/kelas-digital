<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Reads the live settings and says, in plain words, what is fine and what to fix. Changes nothing and never
 * prints a secret. Run it on the server after every deploy: php artisan app:cek-produksi
 */
class CheckProduction extends Command
{
    protected $signature = 'app:cek-produksi';

    protected $description = 'Cek pengaturan server produksi (hanya membaca, tidak mengubah apa pun)';

    public function handle(): int
    {
        try {
            DB::select('select 1');
            $database = true;
        } catch (\Throwable) {
            $database = false;
        }
        $queue = $database ? DB::table('jobs')->min('available_at') : null;

        $checks = [
            'APP_ENV=production' => app()->isProduction(),
            'APP_DEBUG=false (error tidak tampil ke pengunjung)' => ! config('app.debug'),
            'APP_URL memakai https' => str_starts_with((string) config('app.url'), 'https://'),
            'Cookie login hanya lewat https (SESSION_SECURE_COOKIE)' => (bool) config('session.secure'),
            'Log harian, dihapus otomatis (LOG_STACK=daily)' => in_array('daily', config('logging.channels.stack.channels', []), true),
            'Database tersambung' => $database,
            'Antrean tidak memakai sync (QUEUE_CONNECTION=database)' => config('queue.default') !== 'sync',
            // A job waiting over 10 minutes means the scheduler cron that empties the queue is not running.
            'Cron scheduler jalan (tidak ada antrean macet > 10 menit)' => $database && (! $queue || $queue > now()->subMinutes(10)->timestamp),
            'Folder gambar tersambung (php artisan storage:link)' => file_exists(public_path('storage')),
            'Login karyawan SSO terisi (SSO_CLIENT_ID dan SSO_CLIENT_SECRET)' => filled(config('services.ssoraycorp.client_id')) && filled(config('services.ssoraycorp.client_secret')),
            'Alamat callback SSO memakai domain situs (SSO_REDIRECT_URI)' => str_starts_with((string) config('services.ssoraycorp.redirect_uri'), rtrim((string) config('app.url'), '/').'/auth/sso/callback'),
            'PHP bisa membaca file Excel (ekstensi zip)' => class_exists(\ZipArchive::class),
        ];

        $failed = 0;
        foreach ($checks as $label => $ok) {
            $this->line(($ok ? '  <info>✓</info> ' : '  <error>✗</error> ').$label);
            $failed += $ok ? 0 : 1;
        }

        if ($database && ($count = DB::table('failed_jobs')->count())) {
            $this->warn("  ! {$count} job gagal tersimpan. Lihat dengan: php artisan queue:failed");
        }

        $this->newLine();
        $failed ? $this->error("{$failed} hal perlu dibenahi.") : $this->info('Semua aman.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
