<?php

namespace Database\Seeders;

use App\Models\CourseCategory;
use App\Models\Expert;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Login accounts for every pakar and one demo mentor under each, for a local demo or presentation. Not part of
 * DatabaseSeeder; run it by hand:
 *
 *   php artisan db:seed --class=TeamAccountSeeder
 *
 * Every account below logs in with its username or email and the password in PASSWORD. Refuses to run on the live
 * site, where these people set their own passwords through Kelola Pengguna.
 */
class TeamAccountSeeder extends Seeder
{
    private const PASSWORD = 'RayDemo2026!';

    private const DOMAIN = 'rayacademy.test';

    /**
     * Pakar by their website profile (experts.slug) => their username, schools (slugs) and demo mentor.
     * No schools: a general pakar, who can be picked for a class in any school.
     */
    private const TEAMS = [
        'yusep-maulana' => ['yusep_maulana_mk', ['amaizing-class'], ['mentor_yusep', 'Mentor Demo Yusep']],
        'wendra-wilendra' => ['wendra_wilendra', ['dobetter-class'], ['mentor_wendra', 'Mentor Demo Wendra']],
        'ria-christiana' => ['ria_r_christiana', ['dobetter-class', 'levelup-class'], ['mentor_ria', 'Mentor Demo Ria']],
        'soraya-ratnawulan-mita' => ['dr_apt_soraya_ra', ['sekolah-kosmetik-indonesia'], ['mentor_soraya', 'Mentor Demo Soraya']],
        'zelika-mega-ramadhania' => ['apt_zelika_mega', ['sekolah-kosmetik-indonesia'], ['mentor_zelika', 'Mentor Demo Zelika']],
        'sriwidodo' => ['prof_dr_apt_sriw', ['sekolah-kosmetik-indonesia'], ['mentor_sriwidodo', 'Mentor Demo Sriwidodo']],
        'cahya-khairani-kusumawulan' => ['apt_cahya_khaira', ['sekolah-kosmetik-indonesia'], ['mentor_cahya', 'Mentor Demo Cahya']],
        'anis-yohana-chaerunisaa' => ['prof_dr_rer_nat', ['sekolah-kosmetik-indonesia'], ['mentor_anis', 'Mentor Demo Anis']],
        'tim-ray-academy' => ['tim_ray_academy', [], ['mentor_tim_ray', 'Mentor Demo Tim Ray']],
        'muhammad-taufan-akbar' => ['muhammad_taufan', [], ['mentor_taufan', 'Mentor Demo Taufan']],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('TeamAccountSeeder dilewati di production: kata sandi demo tidak boleh dipakai akun asli.');

            return;
        }

        $schools = CourseCategory::roots()->pluck('id', 'slug');
        $password = bcrypt(self::PASSWORD);

        foreach (self::TEAMS as $slug => [$username, $schoolSlugs, [$mentorUsername, $mentorName]]) {
            $expert = Expert::where('slug', $slug)->first();
            if (! $expert) {
                $this->command?->warn("Profil pakar {$slug} belum ada, dilewati.");

                continue;
            }

            $pakar = $expert->user ?? User::firstOrCreate(['username' => $username], ['name' => $expert->name]);
            $pakar->forceFill(['email' => "{$pakar->username}@".self::DOMAIN, 'password' => $password, 'email_verified_at' => now()])->save();
            $pakar->syncRoles(['pakar']);
            $pakar->schools()->sync($schools->only($schoolSlugs)->values());
            $expert->update(['user_id' => $pakar->id]);

            $mentor = User::updateOrCreate(['username' => $mentorUsername], [
                'name' => $mentorName,
                'email' => "{$mentorUsername}@".self::DOMAIN,
                'supervisor_id' => $pakar->id,
            ]);
            $mentor->forceFill(['password' => $password, 'email_verified_at' => now()])->save();
            $mentor->syncRoles(['mentor']);

            $this->command?->line("{$pakar->username} ({$pakar->name}) + {$mentorUsername}");
        }

        $this->command?->info('Semua akun di atas masuk dengan kata sandi '.self::PASSWORD);
    }
}
