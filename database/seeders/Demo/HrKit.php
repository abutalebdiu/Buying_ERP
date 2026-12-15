<?php

namespace Database\Seeders\Demo;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Small helpers shared by the HR / payroll / assets stage: who signs in for a step, ids looked up by their code,
 * and the story's approval ladder (a head approves staff, the MD approves heads).
 */
trait HrKit
{
    /** Approver (an admin user name) for what each employee sends in. HR has no head sign-in, so the MD decides for HR staff. */
    protected const APPROVER = [
        'EMP-001' => 'admin', 'EMP-002' => 'karim',
        'EMP-003' => 'farhana', 'EMP-004' => 'farhana', 'EMP-005' => 'farhana', 'EMP-006' => 'farhana',
        'EMP-007' => 'karim', 'EMP-008' => 'karim', 'EMP-009' => 'jahangir',
        'EMP-010' => 'karim', 'EMP-011' => 'shamima', 'EMP-012' => 'karim', 'EMP-013' => 'rubel',
        'EMP-014' => 'karim', 'EMP-015' => 'karim',
    ];

    protected function adminId(string $user): int
    {
        return $user === 'admin' ? 1 : (int) Demo::id('admins', 'username', $user);
    }

    /** Runs $fn signed in as that admin (the maker or the approver of a step), then signs the previous one back in. */
    protected function asAdmin(string $user, callable $fn)
    {
        $guard = Auth::guard('admin');
        $before = $guard->id() ?: 1;
        $guard->loginUsingId($this->adminId($user));
        try {
            return $fn();
        } finally {
            $guard->loginUsingId($before);
        }
    }

    /** Runs $fn as that admin at that moment of the story. */
    protected function on(string $when, string $user, callable $fn)
    {
        return Demo::at($when, fn () => $this->asAdmin($user, $fn));
    }

    protected function emp(string $eid): int
    {
        return Demo::id('employees', 'emp_id', $eid);
    }

    protected function acct(string $title): int
    {
        return Demo::id('accounts', 'title', $title);
    }

    protected function bank(): array
    {
        return ['payment_method_id' => Demo::id('payment_methods', 'name', 'Bank'), 'account_id' => $this->acct('DTB Current A/C (BDT)')];
    }

    protected function cash(): array
    {
        return ['payment_method_id' => Demo::id('payment_methods', 'name', 'Cash'), 'account_id' => $this->acct('Cash in Hand')];
    }

    /** The one financial year of the story (2026). */
    protected function yearId(): int
    {
        return (int) DB::table('years')->where('name', '2026')->value('id');
    }
}
