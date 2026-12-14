<?php

namespace App\Models;

 
use App\Models\Setting\Permission;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    public function permissions()
    {
        return $this->belongsToMany(Permission::class);
    }

    public static function hasPermission($code = null)
    {
        $admin = Auth::guard('admin')->user();

        if ($admin->id == 1) {
            return true;
        }

        $permissionCache = self::permissionCacheKey($admin->role->id);
        $permissions     = Cache::get($permissionCache);

        if (!$permissions) {
            $permissions = $admin->role->permissions->pluck('code')->toArray();
            Cache::put($permissionCache, $permissions);
        }

        if (is_array($code)) {

            $permissionsInString = implode(', ', $permissions);
            $codesInString       = implode(', ', $code);

            if (str_contains($codesInString, '*')) {
                foreach ($code as $route) {
                    $route = str_replace('*', '', $route);
                    if (str_contains($permissionsInString, $route)) {
                        return true;
                    }
                }
            }

            if (empty(array_intersect($code, $permissions))) {
                return false;
            }
            return true;
        }
        

        // Fails closed: a route is open to a role only when the role holds it.
        // A route with no permission row (or no name) is for the super admin
        // alone; self-service routes are in AdminPermissionMiddleware::ALWAYS_ALLOWED.
        $routeName = $code ?? request()->route()?->getName();

        return $routeName !== null && in_array($routeName, $permissions);
    }

    /**
     * The permission cache is keyed by role ID. Role names are not a key:
     * two roles may share a name, and a role renamed to "Admin" used to read
     * Admin's cached permissions (SEC-06).
     */
    public static function permissionCacheKey($roleId): string
    {
        return 'role_' . (int) $roleId . '_permission';
    }

    /** Clear one role's cached permissions, or every role's when no id is given. */
    public static function forgetPermissionCache($roleId = null): void
    {
        $ids = $roleId === null ? static::query()->pluck('id') : [$roleId];

        foreach ($ids as $id) {
            Cache::forget(self::permissionCacheKey($id));
        }
    }

    protected static function boot()
    {
        parent::boot();

        static::saved(fn (Role $role) => self::forgetPermissionCache($role->id));
        static::deleted(fn (Role $role) => self::forgetPermissionCache($role->id));
    }

}
