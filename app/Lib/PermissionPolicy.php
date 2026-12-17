<?php

namespace App\Lib;

use Illuminate\Support\Facades\DB;

/**
 * Which admin routes only the top role may hold — B3 of docs/audit-2026-11-30.md.
 *
 * The audit called this "a configuration choice, not a code hole". It was both.
 * `permission:sync --grant=1,3` handed every permission to both roles, and every
 * permission migration since then did the same with
 * `$roles = DB::table('roles')->pluck('id')`. So the Staff role did not merely
 * happen to hold 76 delete permissions — nothing could have stopped it, and
 * ticking the boxes back off on the Role Permissions screen would have lasted
 * until the next migration.
 *
 * It also went further than deleting. Staff held `admin.staff.login`, which is
 * `Auth::guard('admin')->loginUsingId($id)` with no check in it, so a staff user
 * could visit `/admin/staff/login/1` and *be* the super admin; and
 * `admin.roles.save`, which syncs any permission set onto any role. Either one
 * makes the other 76 beside the point.
 *
 * The rule, so that a route added next year is covered without anybody
 * remembering this file exists:
 *
 *   **A destructive route is restricted unless it is named as routine.**
 *
 * `DESTRUCTIVE` is a pattern, `ROUTINE` is the short explicit list of
 * housekeeping deletes — a master row with no money behind it, or a pre-sale
 * document that has never touched the ledger. A new `admin.foo.destroy` is
 * therefore Admin-only the day it is written, which is the right default for a
 * system with a journal: almost every delete in it unposts an entry.
 *
 * `PRIVILEGED` is the separate list of routes that are not destructive but hand
 * out power or reach outside the application.
 *
 * `permission_role` stays the authority — the Role Permissions screen still
 * decides, and this does not override it at request time. What this gives is a
 * default that is safe, a migration that applied it once, an audit finding when
 * it drifts, and three code guards on the escalation paths so that drift cannot
 * get as far as it did before.
 */
class PermissionPolicy
{
    /** The role that may hold everything. Admin id 1 bypasses checks regardless. */
    public const SUPER_ROLE = 1;

    /**
     * A route that erases something. `reopen` and `cancel` are in here because
     * undoing a decision is the same act as never having made it, and
     * `admin.cheque.cancel` reverses a payment.
     */
    public const DESTRUCTIVE = '/\.(destroy|delete|remove|reset|reopen|cancel|truncate)(\.|$)/';

    /**
     * Destructive routes that are ordinary work, with the reason each one is
     * safe. Nothing on this list writes to `transaction_histories`,
     * `journal_entries` or a payment table.
     */
    public const ROUTINE = [
        // Pre-sale paper. No ledger entry, no stock movement, no money.
        'admin.quotation.destroy'              => 'A quotation is an offer; nothing is posted until it becomes an order.',
        'admin.quotationdetail.destroy'        => 'One line of the same offer.',
        'admin.requisition.destroy'            => 'An internal request, not a document of account.',
        'admin.requisitiondetail.destroy'      => 'One line of the same request.',
        'admin.requisition.reopen'             => 'Puts a request back in the queue; moves no money.',

        // Master rows. Deleting one is a naming decision.
        'admin.documentterm.destroy'           => 'A terms library entry. Terms are COPIED onto each document, so removing one changes no document.',
        'admin.country.destroy'                => 'A list of names.',
        'admin.department.destroy'             => 'A label on an employee and an expense; no balance of its own.',
        'admin.warehouse.destroy'              => 'A location label.',
        'admin.productbrand.destroy'           => 'A label on a product.',
        'admin.productcategory.destroy'        => 'A label on a product.',
        'admin.salarytype.destroy'             => 'A label on a salary setup.',
        'admin.salarybonussetup.destroy'       => 'A rule for calculating a bonus, not a bonus that was paid.',
        'admin.expensecategory.destroy'        => 'A label on an expense. The expenses keep their ledger account.',

        // Records that deliberately affect no money.
        'admin.attendance.destroy'             => 'Attendance does not feed salary here — payroll is entered by hand.',

        // Website content and correspondence.
        'admin.frontend.remove'                => 'A website content block. Reversible by typing it again.',
        'admin.frontend.manage.pages.delete'   => 'A website page.',
        'admin.subscriber.remove'              => 'A newsletter address.',
        'admin.support.delete'                 => 'A support ticket.',
        'admin.language.delete.key'            => 'One translation string.',

        // Recording what the bank did, which is a fact, not a choice. The
        // reversal it causes is the system responding correctly to that fact.
        'admin.cheque.bounce'                  => 'The bank refused the cheque; somebody has to be able to say so the day it happens.',
    ];

    /**
     * Not destructive, but it hands out power or reaches outside the
     * application. Reason => patterns; a trailing `*` matches a prefix.
     *
     * Read-only screens are deliberately left out where seeing the figures is
     * part of doing the books — the journal and the chart of accounts can be
     * *read* by Staff, only not written. The settings, roles and staff screens
     * are restricted whole, because on those the screen is the power: the mail
     * and SMS pages show the gateway credentials, and the role and staff lists
     * are one click from editing them.
     */
    public const PRIVILEGED = [
        'Deciding what a role may do — and `roles.save` syncs any permission set onto any role, including the one doing the syncing.' => [
            'admin.roles.*', 'admin.permissions.*',
        ],
        'The record of what every admin did; only the top role reads it.' => [
            'admin.auditlog.*',
        ],
        'Mails every customer or supplier their ledger at once; a mistake cannot be called back.' => [
            'admin.reports.ledgerbulk*',
        ],
        'Creating admins, resetting an admin password, and `staff.login`, which signs you in as any admin there is.' => [
            'admin.staff.*',
        ],
        'Site settings, the mail and SMS gateway credentials, notification templates, custom CSS and the system configuration.' => [
            'admin.setting.*',
        ],
        'Decides who receives every customer enquiry, outside the application.' => [
            'admin.websitelead.settings',
        ],
        'Puts tracking codes on every public page, sending visitor data to whichever account is named.' => [
            'admin.websiteseo.update',
        ],
        'Empties every cache on the server — views, config, routes and the permission cache — and the next request pays for it; it was a GET that any page could fire.' => [
            'admin.cache.clear',
        ],
        'Takes the public site off the air.' => [
            'admin.maintenance.*',
        ],
        'An extension stores a script snippet that every public page renders verbatim. It is a script tag with a form around it.' => [
            'admin.extensions.*',
        ],
        'Adding or removing a language writes and deletes translation files on disk.' => [
            'admin.language.manage*',
        ],
        'A hand-written double-entry journal entry — the one way to move money with no document behind it.' => [
            'admin.journal.create', 'admin.journal.store', 'admin.journal.reverse',
        ],
        'The chart of accounts. Repointing an account moves every figure that reads it.' => [
            'admin.ledger.store', 'admin.ledger.update',
        ],
        'Opens and closes the periods that decide what may be posted at all.' => [
            'admin.financialyear.store', 'admin.financialyear.update', 'admin.financialyear.close',
        ],
        'Closes the year into retained earnings.' => [
            'admin.yearend.close',
        ],
    ];

    /** The reason this code is restricted, or null if it is not. */
    public static function reason(string $code): ?string
    {
        foreach (self::PRIVILEGED as $because => $patterns) {
            foreach ($patterns as $pattern) {
                if (self::matches($code, $pattern)) {
                    return $because;
                }
            }
        }

        if (preg_match(self::DESTRUCTIVE, $code) && !isset(self::ROUTINE[$code])) {
            return 'Erases something that is on the books. Routine deletes are listed in App\Lib\PermissionPolicy::ROUTINE.';
        }

        return null;
    }

    public static function isRestricted(string $code): bool
    {
        return self::reason($code) !== null;
    }

    private static function matches(string $code, string $pattern): bool
    {
        return str_ends_with($pattern, '*')
            ? str_starts_with($code, rtrim($pattern, '*'))
            : $code === $pattern;
    }

    /** Every restricted code in the catalogue, as code => reason. */
    public static function restricted(): array
    {
        $out = [];

        foreach (DB::table('permissions')->orderBy('code')->pluck('code') as $code) {
            if ($reason = self::reason((string) $code)) {
                $out[(string) $code] = $reason;
            }
        }

        return $out;
    }

    /** The role ids a permission may be granted to. */
    public static function rolesFor(string $code): array
    {
        return self::isRestricted($code)
            ? [self::SUPER_ROLE]
            : DB::table('roles')->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Restricted permissions a role other than the top one is holding right
     * now. Empty is the only acceptable answer, and `audit_security.php` reports
     * a `high` when it is not — which is how this is kept from drifting back.
     *
     * @return list<array{role_id:int,role:string,code:string,reason:string}>
     */
    public static function violations(): array
    {
        $restricted = self::restricted();

        if (!$restricted) {
            return [];
        }

        $rows = DB::table('permission_role')
            ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->join('roles', 'roles.id', '=', 'permission_role.role_id')
            ->where('permission_role.role_id', '!=', self::SUPER_ROLE)
            ->whereIn('permissions.code', array_keys($restricted))
            ->orderBy('roles.id')->orderBy('permissions.code')
            ->get(['permission_role.role_id', 'roles.name as role', 'permissions.code']);

        return $rows->map(fn ($r) => [
            'role_id' => (int) $r->role_id,
            'role'    => (string) $r->role,
            'code'    => (string) $r->code,
            'reason'  => $restricted[$r->code ?? ''] ?? '',
        ])->all();
    }

    /**
     * Take every restricted permission away from every role but the top one.
     * Used by the migration and re-runnable by hand.
     *
     * @return int rows removed
     */
    public static function enforce(): int
    {
        $ids = DB::table('permissions')->whereIn('code', array_keys(self::restricted()))->pluck('id');

        if ($ids->isEmpty()) {
            return 0;
        }

        return DB::table('permission_role')
            ->whereIn('permission_id', $ids)
            ->where('role_id', '!=', self::SUPER_ROLE)
            ->delete();
    }
}
