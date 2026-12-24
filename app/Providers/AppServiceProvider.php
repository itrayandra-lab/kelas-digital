<?php

namespace App\Providers;

use App\Http\View\Composers\CategoryComposer;
use App\Http\View\Composers\SettingsComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Once;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // once() caches (assessment ids, settings) last a whole process; a queue worker starts each job fresh.
        Queue::before(fn () => Once::flush());

        // Links and redirects stay on https even if Cloudflare's "Always Use HTTPS" is ever switched off.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
        // /up also answers "down" when the database is unreachable, so an uptime monitor catches it.
        Event::listen(DiagnosingHealth::class, fn () => DB::select('select 1'));

        // Daftarkan composer untuk layout app
        View::composer('layouts.app', CategoryComposer::class);
        View::composer('layouts.app', SettingsComposer::class);

        // Implicitly grant "Super-Admin" role all permission checks using can()
        Gate::before(function ($user, $ability) {
            if ($user && $user->hasRole('Super-Admin')) {
                return true;
            }
        });
        // Assessments (MagangHub) hold applicants' results for HR, so only admins run them.
        Gate::define('manage assessments', fn ($user) => $user->managesAllCourses());
        // A pakar adds programs to their own schools; schools themselves stay with the admin.
        Gate::define('manage programs', fn ($user) => $user->can('create course categories') || $user->isPakar());
        // Admins, pakar and mentors show a class in the catalog or turn it back into a draft (pakar and mentors only their
        // own, see course.access). Prices stay with "publish courses" (admins).
        Gate::define('publish classes', fn ($user) => $user->can('publish courses') || $user->isPakar() || $user->isMentor());
        // Pakar and mentors make vouchers for their own classes; an admin (manage enrollments) approves them.
        Gate::define('manage vouchers', fn ($user) => $user->can('manage enrollments') || $user->isPakar() || $user->isMentor());

        RateLimiter::for('login', function (Request $request) {
            $login = strtolower((string) $request->input('login'));

            return [
                Limit::perMinute(5)->by($login.'|'.$request->ip()),
                // Guessing one account's password from many addresses still stops here.
                Limit::perHour(20)->by('account|'.$login),
            ];
        });

        // A class or office signing up together shares one IP, so allow a group but not a flood.
        RateLimiter::for('register', function (Request $request) {
            return [Limit::perMinute(5)->by($request->ip()), Limit::perHour(30)->by($request->ip())];
        });

        // Employees sign up together from the office network; the employee ID is what's guarded, per name.
        // ip() is the real visitor: bootstrap/app.php trusts Cloudflare's forwarded address and nothing else.
        RateLimiter::for('raya', function (Request $request) {
            $ip = $request->ip();

            return [
                Limit::perMinute(config('raya.limits.per_minute'))->by('m'.$ip),
                Limit::perDay(config('raya.limits.per_day'))->by('d'.$ip),
            ];
        });
    }
}
