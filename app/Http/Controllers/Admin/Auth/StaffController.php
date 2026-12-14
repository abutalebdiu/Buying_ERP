<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Admin id 1 bypasses every permission check — see Role::hasPermission(). */
    public const SUPER_ADMIN = 1;

    /** Session key marking a "signed in as somebody else" visit. */
    public const VIEWING = 'admin_viewing_as';


    /**
     * Staff accounts: ajax, search and pagination.
     *
     * No PDF/Excel — a downloadable list of admin usernames and roles is a
     * security artefact, not a report. Ask if you want it and it is four lines.
     */
    /** Header text => column for click-to-sort (App\Lib\ListSort); this list has no export map to derive them from. */
    protected function sortableColumns(): array
    {
        return [
            'Username' => 'username',
            'Name' => 'name',
            'Email' => 'email',
            'Mobile' => 'mobile',
            'Role' => 'role.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Admin::with('role');

        $this->applySearch($request, $query, ['username', 'name', 'email', 'mobile']);

        $allStaff = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.staff.inc.table', compact('allStaff'))) {
            return $response;
        }

        $roles = Role::all();

        return view('admin.staff.index', compact('allStaff', 'roles'));
    }


    public function status($id)
    {
        if ($id == self::SUPER_ADMIN && !$this->isSuperAdmin()) {
            $notify[] = ['error', 'The super admin account cannot be disabled from here'];

            return back()->withNotify($notify);
        }

        return Admin::changeStatus($id);
    }

    public function save(Request $request, $id = 0)
    {

        $this->validation($request, $id);
        if ($id) {
            $staff = Admin::findOrFail($id);
            $message = "Staff updated successfully";
        } else {
            $staff = new Admin();
            $message = "New staff added successfully";
        }

        // Admin id 1 bypasses every permission check, so being able to set its
        // password is being able to be it. Only it may edit itself.
        if ($id == self::SUPER_ADMIN && !$this->isSuperAdmin()) {
            $notify[] = ['error', 'The super admin account can only be edited by itself'];

            return back()->withNotify($notify);
        }

        // Nor may you put somebody on a role that can do more than you can —
        // otherwise "add staff" is "promote myself", one account removed.
        if (!$this->isSuperAdmin() && $this->rolePowerBeyondMine((int) $request->role_id)) {
            $notify[] = ['error', 'You cannot assign a role that holds permissions you do not hold yourself'];

            return back()->withNotify($notify);
        }

        $staff->name = $request->name;
        $staff->username = $request->username;
        $staff->email = $request->email;
        $staff->mobile = $request->mobile;
        $staff->role_id = $request->role_id;
        $staff->password = $request->password ? Hash::make($request->password) : $staff->password;
        $staff->save();
        $notify[] = ['success', $message];
        return back()->withNotify($notify);
    }

    private function validation($request, $id)
    {
        $request->validate([
            'username' => 'required|unique:admins,username,' . $id,
            'name' => 'required',
            'email' => 'required|unique:admins,email,' . $id,
            'role_id' => 'required|integer|gt:0',
            'password' => !$id ? ['required', \Illuminate\Validation\Rules\Password::defaults()] : ['nullable', \Illuminate\Validation\Rules\Password::defaults(), \App\Support\Security::notReused(\App\Models\Admin::find($id))],
        ]);
    }

    /**
     * Sign in as another admin, to see what they see.
     *
     * This was a **GET** route with `loginUsingId($id)` and nothing else in it,
     * and the Staff role held its permission — so any staff user could type
     * `/admin/staff/login/1` and become the super admin, who bypasses every
     * permission check there is. B3 of docs/audit-2026-11-30.md counted the 76
     * deletes Staff could do; this was the door behind which all 717 were.
     *
     * Now: POST, super admin only, and it records who did it so the session is
     * visibly a visit rather than an identity.
     */
    public function login(Request $request, $id)
    {
        if (!$this->isSuperAdmin()) {
            $notify[] = ['error', 'Only the super admin can sign in as another admin'];

            return back()->withNotify($notify);
        }

        $target = Admin::findOrFail($id);

        if ($target->id == Auth::guard('admin')->id()) {
            $notify[] = ['error', 'You are already signed in as that account'];

            return back()->withNotify($notify);
        }

        $actor = Auth::guard('admin')->user();
        Auth::guard('admin')->loginUsingId($target->id);
        session([self::VIEWING => ['by' => $actor->id, 'username' => $actor->username]]);

        $notify[] = ['success', 'Signed in as ' . $target->username . '. Log out to return to your own account.'];

        return to_route('admin.dashboard')->withNotify($notify);
    }

    private function isSuperAdmin(): bool
    {
        return (int) Auth::guard('admin')->id() === self::SUPER_ADMIN;
    }

    /** Does this role hold anything the signed-in admin's own role does not? */
    private function rolePowerBeyondMine(int $roleId): bool
    {
        // The top role is top by definition, not by what it currently holds.
        // Comparing permission sets alone let a Staff role that had drifted
        // back to holding all 717 mint a brand new role-1 admin, because at
        // that moment role 1 could do nothing Staff could not.
        if ($roleId === \App\Lib\PermissionPolicy::SUPER_ROLE) {
            return true;
        }

        $mine = Auth::guard('admin')->user()?->role?->permissions->pluck('code')->all() ?? [];
        $theirs = Role::with('permissions')->find($roleId)?->permissions->pluck('code')->all() ?? [];

        return (bool) array_diff($theirs, $mine);
    }
}

