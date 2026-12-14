<?php

namespace App\Providers;


use App\Constants\Status;
use App\Models\Setting\Frontend;
use App\Models\AdminNotification;
use Illuminate\Pagination\Paginator;
use App\Models\Setting\SupportTicket;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // UX-04: Bengali in a dompdf document is rendered by mPDF instead (see App\Lib\BanglaPdf).
        $this->app->bind('dompdf.wrapper', function ($app) {
            return new \App\Lib\BanglaPdf($app['dompdf'], $app['config'], $app['files'], $app['view']);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Who changed what — see App\Lib\Audit.
        foreach (['created', 'updated', 'deleted'] as $event) {
            \Illuminate\Support\Facades\Event::listen("eloquent.{$event}: *",
                fn (string $name, array $payload) => \App\Lib\Audit::observe($event, $payload[0]));
        }

        // The export side posts to the journal by rules (design 7.13): see App\Support\Posting.
        \App\Support\Posting::boot();

        // Who signed in, who failed to, and who left.
        foreach ([
            \Illuminate\Auth\Events\Login::class  => 'login',
            \Illuminate\Auth\Events\Logout::class => 'logout',
        ] as $class => $event) {
            \Illuminate\Support\Facades\Event::listen($class,
                fn ($e) => \App\Lib\Audit::login($event, $e->guard, $e->user));
        }

        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Failed::class,
            fn ($e) => \App\Lib\Audit::login('failed', $e->guard, $e->user,
                $e->credentials['username'] ?? $e->credentials['email'] ?? null));

        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Lockout::class,
            fn ($e) => \App\Lib\Audit::login('locked out', 'admin', null,
                $e->request->input('username') ?: $e->request->input('email')));

        // One password rule for every screen that sets one; its length and the rest are set on the Security Desk.
        \Illuminate\Validation\Rules\Password::defaults(
            fn () => \App\Support\Security::passwordRule()
        );

        $viewShare['general'] = gs();
        $viewShare['emptyMessage'] = 'Data not found';
        view()->share($viewShare);

        view()->composer('web.partials.header', function ($view) {
            $view->with('navCategories', \App\Lib\ProductCategories::tree());
            // Index for the header search dialog — small enough to filter client-side.
            $view->with('navSearch', Frontend::where('data_keys', 'products.element')->orderBy('id')->get()
                ->map(fn ($row) => [
                    't' => (string) (@$row->data_values->name ?: @$row->data_values->title),
                    'c' => (string) @$row->data_values->product_type,
                    'u' => route('products.show', $row->id),
                ])->filter(fn ($row) => $row['t'] !== '')->values());
        });

        view()->composer('web.partials.partners_strip', function ($view) {
            $view->with([
                'stripContent' => \App\Lib\WebPartners::content(),
                'stripPartners' => \App\Lib\WebPartners::items(),
            ]);
        });

        view()->composer('partials.seo', function ($view) {
            $seo = Frontend::where('data_keys', 'seo.data')->first();
            $view->with([
                'seo' => $seo ? $seo->data_values : $seo,
            ]);
        });

        view()->composer('admin.partials.sidenav', function ($view) {
            // Employee submissions waiting for review, per module. Cached for a
            // minute because the sidebar renders on every single admin page.
            $pendingApprovals = \Illuminate\Support\Facades\Cache::remember('pendingApprovalCounts', 60, fn () => \App\Lib\EmployeeRequests::counts());

            $view->with([
                'pendingSupportCount' => SupportTicket::whereIN('status', [Status::SUPPORT_OPEN, Status::SUPPORT_REPLY])->count(),
                'pendingApprovals'      => $pendingApprovals,
                'pendingApprovalsTotal' => array_sum($pendingApprovals),
                // Guarded: the sidebar must still render before the migration has run.
                'newLeadCount' => rescue(fn () => \App\Models\Website\WebsiteLead::where('status', 'New')->count(), 0, false),
            ]);
        });

        view()->composer('admin.partials.topnav', function ($view) {
            $view->with([
                'adminNotifications' => AdminNotification::where('is_read', Status::NO)->with('user')->orderBy('id', 'desc')->take(10)->get(),
                'adminNotificationCount' => AdminNotification::where('is_read', Status::NO)->count(),
            ]);
        });

        Paginator::useBootstrapFour();

        /**
         * Hide an action from an admin who cannot perform it.
         *
         * AdminPermissionMiddleware already blocks the request, but without this
         * the sidebar and the Edit/Delete buttons still render and simply fail
         * when clicked. Takes a route name (a permission code):
         *
         *     @canAccess('admin.expense.destroy')
         *         <a href="...">Delete</a>
         *     @endcanAccess
         *
         * Admin id 1 bypasses, exactly as Role::hasPermission() does.
         */
        Blade::if('canAccess', function ($code) {
            if (! auth('admin')->check()) {
                return false;
            }

            try {
                return \App\Models\Role::hasPermission($code);
            } catch (\Throwable $e) {
                // An admin with no role row must not blank the whole screen.
                return false;
            }
        });
    }
}
