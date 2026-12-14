<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Models\Role;
use Illuminate\Http\Request;
use App\Models\Setting\Permission;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class RolesController extends Controller
{

    public function index()
    {
        $roles = Role::all();
        $pageTitle = "All Roles";
        return view('admin.roles.index', compact('roles', 'pageTitle'));
    }

    public function add()
    {
        $pageTitle = "Add New Role";
        $permissionGroups = Permission::all()->groupBy('group');
        return view('admin.roles.add', compact('pageTitle', 'permissionGroups'));
    }

    public function edit($id)
    {
        $pageTitle = "Edit Role";
        $role = Role::with('permissions')->findOrFail($id);
        $permissions = $role->permissions->pluck('pivot.permission_id');
        $permissionGroups = Permission::all()->groupBy('group');
        return view('admin.roles.add', compact('pageTitle', 'permissionGroups', 'role', 'permissions'));
    }

    public function save(Request $request, $id = 0)
    {
        $request->validate([
            // Names are the label people pick a role by, and the cache used to be
            // keyed by them (SEC-06). Unique here, with no DB index on purpose.
            'name' => ['required', 'string', 'max:255', \Illuminate\Validation\Rule::unique('roles', 'name')->ignore((int) $id)],
            'permissions' => 'nullable|array',
            'permissions.*' => 'required|integer',
        ]);

        if (!$id) {
            $role = new Role();
            $notification = 'New role added successfully';
        } else {
            $role = Role::findOrFail($id);
            $notification = 'New role updated successfully';
        }

        $wanted = array_map('intval', (array) $request->permissions);

        /**
         * You may not grant what you do not hold.
         *
         * This method is `$role->permissions()->sync($request->permissions)`
         * on any role id, and the Staff role held its permission — so a staff
         * user could open Roles → Staff, tick the boxes they did not have, and
         * save. Or open Roles → Admin and untick everything, locking out the
         * four real people on role 1 (only admin id 1 bypasses the check).
         *
         * Admin id 1 holds everything by definition, so this is a no-op for the
         * super admin and for anyone on a role that already has the permission
         * being granted. It is the standard anti-escalation rule: a role can
         * only ever be given a subset of what the person editing it can do.
         */
        if (!$this->isSuperAdmin()) {
            // The top role is top by definition. Deciding it from the current
            // permission sets alone meant that a Staff role which had drifted
            // back to holding all 717 could `sync([])` role 1 and lock out
            // every admin on it, because at that moment role 1 held nothing
            // Staff did not.
            if ((int) $id === \App\Lib\PermissionPolicy::SUPER_ROLE) {
                $notify[] = ['error', 'Only the super admin can edit the Admin role'];

                return back()->withNotify($notify);
            }

            $mine = Auth::guard('admin')->user()?->role?->permissions->pluck('id')
                ->map(fn ($v) => (int) $v)->all() ?? [];

            if ($beyond = array_diff($wanted, $mine)) {
                $names = Permission::whereIn('id', array_slice(array_values($beyond), 0, 3))->pluck('code')->implode(', ');
                $notify[] = ['error', 'You cannot grant a permission you do not hold yourself: ' . $names
                    . (count($beyond) > 3 ? ' and ' . (count($beyond) - 3) . ' more' : '')];

                return back()->withNotify($notify);
            }

            // And a role you cannot reach must not be editable by you at all,
            // or "remove every permission from Admin" is still available.
            if ($id && array_diff($role->permissions->pluck('id')->map(fn ($v) => (int) $v)->all(), $mine)) {
                $notify[] = ['error', 'This role holds permissions you do not hold, so only the super admin can edit it'];

                return back()->withNotify($notify);
            }
        }

        $role->name = $request->name;
        $role->save();

        $role->permissions()->sync($wanted);
        Role::forgetPermissionCache($role->id);
        $notify[] = ['success', $notification];
        return back()->withNotify($notify);
    }

    private function isSuperAdmin(): bool
    {
        return (int) Auth::guard('admin')->id() === \App\Http\Controllers\Admin\Auth\StaffController::SUPER_ADMIN;
    }
}

