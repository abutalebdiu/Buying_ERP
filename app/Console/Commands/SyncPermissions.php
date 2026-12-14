<?php

namespace App\Console\Commands;

use App\Lib\PermissionPolicy;
use App\Models\Role;
use App\Models\Setting\Permission;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Builds the `permissions` catalogue from the router.
 *
 * The reference project hand-maintains a 3,500-line seeder for this; with 600+
 * admin routes here that would drift the moment anyone adds a route, so the
 * catalogue is generated from `Route::getRoutes()` instead. Re-run it after
 * adding routes and the new codes appear automatically.
 *
 * ⚠️ Enforcement is all-or-nothing on the catalogue being populated.
 * App\Models\Role::hasPermission() denies a route only when the route name is
 * IN the catalogue but NOT in the admin's role. So while `permissions` is empty
 * every role can reach everything, and the moment it is filled every role that
 * has not been granted anything loses everything. Only admin id 1 bypasses.
 *
 * That is why --grant exists: use it on the first run to keep the roles that
 * work today working, then narrow them down in Admin → Roles.
 */
class SyncPermissions extends Command
{
    protected $signature = 'permission:sync
                            {--grant= : Comma-separated role ids to grant every permission to (e.g. --grant=1,3)}
                            {--prune : Delete catalogue entries whose route no longer exists}
                            {--dry-run : Show what would change without writing}';

    protected $description = 'Generate the admin permission catalogue from the registered routes';

    public function handle(): int
    {
        $routes = $this->adminRoutes();

        if ($routes->isEmpty()) {
            $this->error('No admin.* routes found. Run this from the project root with routes loaded.');
            return self::FAILURE;
        }

        $existing = Permission::pluck('id', 'code');
        $dryRun   = (bool) $this->option('dry-run');

        $new     = $routes->reject(fn ($r) => $existing->has($r['code']));
        $orphans = $existing->keys()->reject(fn ($code) => $routes->contains('code', $code));

        $this->line(sprintf('  routes in scope : %d', $routes->count()));
        $this->line(sprintf('  already stored  : %d', $existing->count()));
        $this->line(sprintf('  to add          : %d', $new->count()));
        $this->line(sprintf('  orphaned        : %d%s', $orphans->count(), $orphans->count() && ! $this->option('prune') ? '  (use --prune to remove)' : ''));

        if ($dryRun) {
            $new->take(10)->each(fn ($r) => $this->line('    + ' . $r['code']));
            $orphans->take(10)->each(fn ($c) => $this->line('    - ' . $c));
            $this->warn('  dry run — nothing written');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($new, $orphans, $routes) {
            foreach ($new->chunk(200) as $chunk) {
                Permission::insert($chunk->values()->all());
            }

            if ($this->option('prune') && $orphans->isNotEmpty()) {
                $ids = Permission::whereIn('code', $orphans)->pluck('id');
                DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
                Permission::whereIn('id', $ids)->delete();
            }

            if ($grant = $this->option('grant')) {
                $roleIds = collect(explode(',', $grant))->map(fn ($v) => (int) trim($v))->filter()->all();
                $all     = Permission::pluck('id');

                // `--grant=1,3` is how the Staff role came to hold all 717,
                // including signing in as the super admin. "Everything" means
                // everything it is allowed to hold — see App\Lib\PermissionPolicy.
                $restricted = Permission::whereIn('code', array_keys(PermissionPolicy::restricted()))->pluck('id');

                foreach ($roleIds as $roleId) {
                    $role = Role::find($roleId);
                    if (! $role) {
                        $this->warn("  role {$roleId} not found — skipped");
                        continue;
                    }

                    $give = $roleId === PermissionPolicy::SUPER_ROLE ? $all : $all->diff($restricted);
                    $role->permissions()->sync($give);

                    $held = $all->count() - $give->count();
                    $this->info("  granted {$give->count()} permissions to role {$roleId} ({$role->name})"
                        . ($held ? "  — {$held} restricted to role ".PermissionPolicy::SUPER_ROLE : ''));
                }
            }
        });

        $this->forgetCaches();

        $this->info(sprintf('  catalogue now holds %d permissions', Permission::count()));
        $this->warnIfRolesWouldLoseAccess();

        return self::SUCCESS;
    }

    /**
     * Every named admin.* route, minus the ones that must never be gated —
     * otherwise an admin could lock themselves out of login or their own profile.
     * The exclusion list is the one already declared on the Permission model.
     */
    private function adminRoutes()
    {
        $excluded = (new Permission)->excludedActions;

        return collect(Route::getRoutes())
            ->filter(function ($route) use ($excluded) {
                $name = $route->getName();
                if (! $name || ! str_starts_with($name, 'admin.')) {
                    return false;
                }

                $action = class_basename($route->getActionName());          // Controller@method
                $controller = explode('@', $action)[0];

                return ! in_array($controller, $excluded, true)
                    && ! in_array($action, $excluded, true);
            })
            ->map(function ($route) {
                $code = $route->getName();
                $parts = explode('.', $code);                                // admin.expense.store
                $group = $parts[1] ?? 'general';

                return [
                    'code'  => $code,
                    'group' => ucwords(str_replace(['_', '-'], ' ', $group)),
                    'name'  => Str::headline(implode(' ', array_slice($parts, 1))),
                ];
            })
            ->unique('code')
            ->values();
    }

    /**
     * Role::hasPermission() caches per role under Role::permissionCacheKey() (by role id — a role's name is not
     * a safe key), and the catalogue as "AllPermissions". Role::saved()/Permission::saved() only clear some of
     * these, so clear them explicitly here.
     */
    private function forgetCaches(): void
    {
        Cache::forget('AllPermissions');

        Role::forgetPermissionCache();
    }

    private function warnIfRolesWouldLoseAccess(): void
    {
        $total = Permission::count();

        foreach (Role::withCount('permissions')->get() as $role) {
            if ($role->permissions_count === 0) {
                $this->warn("  role {$role->id} ({$role->name}) has NO permissions — every admin on it is now locked out of all gated routes");
            } elseif ($role->permissions_count < $total) {
                $this->line("  role {$role->id} ({$role->name}): {$role->permissions_count}/{$total}");
            } else {
                $this->line("  role {$role->id} ({$role->name}): full access");
            }
        }
    }
}
