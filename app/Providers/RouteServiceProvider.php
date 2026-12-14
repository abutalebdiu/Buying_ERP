<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/user/dashboard';
    public const ADMIN_DASHBOARD = '/admin/dashboard';
    public const EMPLOYEE_DASHBOARD = '/employee/dashboard';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Customer-portal password reset. Named limiters, because a plain `throttle:5,1`
        // gives every guest ONE bucket shared by all routes that use it — the three reset
        // steps would drain each other, and an office behind one address would lock itself out.
        RateLimiter::for('portal-reset-request', function (Request $request) {
            return [
                Limit::perMinute(5)->by($request->ip()),
                // Whoever is typed, however many addresses the requests come from: no inbox flooding.
                Limit::perHour(5)->by('reset-for|' . sha1(mb_strtolower(trim((string) $request->input('value'))))),
            ];
        });
        // SEC-09: every sign-in screen (admin, employee, customer portal) shares this per-address
        // ceiling. The per-account counters in each login still stop one account being guessed,
        // but a script that tries one password against many accounts never trips those.
        RateLimiter::for('login-ip', fn (Request $request) => [
            Limit::perMinute(20)->by('login-ip|' . $request->ip()),
            Limit::perHour(100)->by('login-ip-h|' . $request->ip()),
        ]);
        RateLimiter::for('portal-reset-code', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('portal-reset-submit', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware(['web', 'maintenance'])
                ->group(base_path('routes/web.php'));

            Route::middleware(['web', 'maintenance'])
                ->prefix('user')
                ->name('user.')
                ->group(base_path('routes/user.php'));

            Route::middleware(['web'])
                ->prefix('employee')
                ->name('employee.')
                ->group(base_path('routes/employee.php'));

            Route::middleware(['web'])
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));

            Route::middleware(['web'])
                ->namespace('Admin')
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/general.php'));

            Route::middleware(['web'])
                ->namespace('Admin')
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/report.php'));

            Route::middleware(['web'])
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/mail.php'));

        });

        Route::get('maintenance-mode', 'App\Http\Controllers\WebController@maintenance')->name('maintenance');
    }
}
