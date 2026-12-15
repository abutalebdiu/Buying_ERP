<?php

namespace App\Support;

use App\Lib\EmployeeRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Everything in the ERP that waits for a second person: approvals, verifications, postings.
 *
 * Each kind is shown only to someone who holds the permission to act on it, and a record
 * that the person made or last changed is not theirs to approve (the maker-checker rule the
 * screens already enforce); those go to the "made by me, waiting" list instead.
 */
class Approvals
{
    /**
     * Kind => [label, icon, permission (route name), what it waits for].
     * The rows come from rows() below.
     */
    public const KINDS = [
        'statement' => ['Comparative statements', 'bi bi-clipboard-check', 'admin.sourcing.approvestatement', 'approve the chosen factory'],
        'revision' => ['Order changes', 'bi bi-pencil-square', 'admin.ordermerch.approverevision', 'approve the change'],
        'budget' => ['Budgets', 'bi bi-calculator', 'admin.budgetdesk.approve', 'approve the budget'],
        'stocktake' => ['Stock counts', 'bi bi-clipboard-data', 'admin.inventory.poststocktake', 'post the count'],
        'bank' => ['Party bank accounts', 'bi bi-bank', 'admin.party.verifybank', 'verify the bank account'],
        'trip' => ['Office travel', 'bi bi-airplane', 'admin.hrdesk.tripapprove', 'approve the trip'],
        'review' => ['Performance reviews', 'bi bi-star-half', 'admin.hrdesk.finalise', 'finalise the review'],
        'offer' => ['Price offers', 'bi bi-tags', 'admin.quotation.approve', 'approve the price offer'],
    ];

    /**
     * Groups for one admin: ['kind', 'label', 'icon', 'action', 'rows' => [ref, about, by, since, url]].
     *
     * @param  bool  $mine  true: the records this admin made that wait for someone else.
     */
    public static function groups(int $adminId, bool $mine = false): array
    {
        $out = [];
        foreach (self::KINDS as $kind => [$label, $icon, $perm, $action]) {
            if (! $mine && ! adminCan($perm)) {
                continue;
            }
            $rows = self::rows($kind, $adminId, $mine);
            if ($rows->isNotEmpty()) {
                $out[] = ['kind' => $kind, 'label' => $label, 'icon' => $icon, 'action' => $action, 'rows' => $rows];
            }
        }

        // Employee and office submissions (leave, advances, expense claims, requisitions, quotations ...).
        if (! $mine && adminCan('admin.employeerequest.approve')) {
            foreach (EmployeeRequests::TYPES as $type => $cfg) {
                $q = EmployeeRequests::pending($type);
                $n = (clone $q)->count();
                if (! $n) {
                    continue;
                }
                $rows = $q->latest('id')->limit(25)->get()->map(fn ($r) => (object) [
                    'ref' => '#' . $r->id,
                    'about' => rescue(fn () => EmployeeRequests::describe($type, $r), '', false),
                    'by' => null,
                    'since' => $r->created_at,
                    'url' => route('admin.employeerequest.show', [$type, $r->id]),
                ]);
                $out[] = ['kind' => 'req_' . $type, 'label' => $cfg['label'], 'icon' => 'bi ' . $cfg['icon'], 'action' => 'approve or reject', 'rows' => $rows, 'more' => max(0, $n - 25)];
            }
        }

        return $out;
    }

    /** How many things wait for this admin. Cached for a minute, as the count shows on every page. */
    public static function count(int $adminId): int
    {
        return (int) Cache::remember('myApprovals.' . $adminId, 60, function () use ($adminId) {
            return collect(self::groups($adminId))->sum(fn ($g) => $g['rows']->count() + ($g['more'] ?? 0));
        });
    }

    /** label => how many wait, for everyone (used by the emailed Needs Attention list). Shows 50+ as 50. */
    public static function waitingByKind(): array
    {
        $out = [];
        foreach (self::KINDS as $kind => [$label]) {
            $n = self::rows($kind, 0, false)->count();
            if ($n) {
                $out[$label] = $n;
            }
        }
        foreach (EmployeeRequests::counts() as $type => $n) {
            if ($n) {
                $out[EmployeeRequests::TYPES[$type]['label']] = $n;
            }
        }

        return $out;
    }

    public static function forget(): void
    {
        foreach (DB::table('admins')->pluck('id') as $id) {
            Cache::forget('myApprovals.' . $id);
        }
    }

    private static function rows(string $kind, int $me, bool $mine)
    {
        $names = fn () => DB::table('admins')->pluck('name', 'id');
        $by = function ($q, string $col = 'entry_id') use ($me, $mine) {
            return $mine ? $q->where($col, $me) : $q->where(fn ($w) => $w->whereNull($col)->orWhere($col, '!=', $me));
        };
        $who = $names();
        $row = fn ($ref, $about, $by, $since, $url) => (object) ['ref' => $ref, 'about' => $about, 'by' => $who[$by] ?? null, 'since' => $since, 'url' => $url];

        switch ($kind) {
            case 'statement':
                $q = DB::table('comparative_statements as c')->join('rfqs as r', 'r.id', '=', 'c.rfq_id')->whereNull('c.deleted_at')->whereNull('r.deleted_at')
                    ->whereNull('c.approved_at')->where('c.status', 'Active');
                return $by($q, 'c.entry_id')->latest('c.id')->limit(50)->get(['c.id', 'c.rfq_id', 'c.entry_id', 'c.created_at', 'r.code', 'c.reason'])
                    ->map(fn ($r) => $row($r->code, $r->reason, $r->entry_id, $r->created_at, route('admin.rfq.show', $r->rfq_id)));

            case 'revision':
                $q = DB::table('order_revisions as v')->join('orders as o', 'o.id', '=', 'v.order_id')->whereNull('v.deleted_at')->whereNull('o.deleted_at')
                    ->whereNull('v.approved_by')->where('v.status', 'Active');
                return $by($q, 'v.entry_id')->latest('v.id')->limit(50)->get(['v.id', 'v.order_id', 'v.revision', 'v.reason', 'v.entry_id', 'v.created_at', 'o.oid'])
                    ->map(fn ($r) => $row(trim($r->oid . ' · Rev ' . $r->revision), $r->reason, $r->entry_id, $r->created_at, route('admin.ordermerch.show', $r->order_id) . '#revisions'));

            case 'budget':
                $q = DB::table('budgets')->whereNull('deleted_at')->where('status', 'Active')->where('stage', 'Draft');
                return $by($q)->latest('id')->limit(50)->get(['id', 'name', 'version', 'entry_id', 'created_at'])
                    ->map(fn ($r) => $row($r->name, 'Version ' . $r->version, $r->entry_id, $r->created_at, route('admin.budget.show', $r->id)));

            case 'stocktake':
                $q = DB::table('stocktakes as s')->leftJoin('warehouses as w', 'w.id', '=', 's.warehouse_id')->whereNull('s.deleted_at')->where('s.stage', 'draft');
                return $by($q, 's.entry_id')->latest('s.id')->limit(50)->get(['s.id', 's.code', 's.counted_on', 's.entry_id', 's.created_at', 'w.name as warehouse'])
                    ->map(fn ($r) => $row($r->code, trim($r->warehouse . ' · counted ' . $r->counted_on, ' ·'), $r->entry_id, $r->created_at, route('admin.stocktake.show', $r->id)));

            case 'bank':
                $q = DB::table('party_bank_accounts as b')->join('users as u', 'u.id', '=', 'b.user_id')->whereNull('b.deleted_at')->whereNull('b.verified_by')
                    ->where('b.status', 'Active');
                $q = $mine
                    ? $q->where(fn ($w) => $w->where('b.entry_id', $me)->orWhere('b.edit_id', $me))
                    : $q->where(fn ($w) => $w->whereNull('b.entry_id')->orWhere('b.entry_id', '!=', $me))->where(fn ($w) => $w->whereNull('b.edit_id')->orWhere('b.edit_id', '!=', $me));
                return $q->latest('b.id')->limit(50)->get(['b.id', 'b.user_id', 'b.bank_name', 'b.entry_id', 'b.created_at', DB::raw('coalesce(u.company_name, u.name) as party')])
                    ->map(fn ($r) => $row($r->party, $r->bank_name, $r->entry_id, $r->created_at, route('admin.party.show', $r->user_id)));

            case 'trip':
                $q = DB::table('travel_requests as t')->leftJoin('employees as e', 'e.id', '=', 't.employee_id')->whereNull('t.deleted_at')->where('t.stage', 'pending');
                return $by($q, 't.entry_id')->latest('t.id')->limit(50)->get(['t.id', 't.code', 't.destination', 't.from_on', 't.entry_id', 't.created_at', 'e.name as employee'])
                    ->map(fn ($r) => $row($r->code, trim($r->employee . ' · ' . $r->destination . ' · ' . $r->from_on, ' ·'), $r->entry_id, $r->created_at, route('admin.travelrequest.show', $r->id)));

            case 'review':
                $q = DB::table('performance_reviews as p')->leftJoin('employees as e', 'e.id', '=', 'p.employee_id')->whereNull('p.deleted_at')
                    ->where(fn ($w) => $w->whereNull('p.stage')->orWhere('p.stage', '!=', 'final'));
                return $by($q, 'p.entry_id')->latest('p.id')->limit(50)->get(['p.id', 'p.period', 'p.entry_id', 'p.created_at', 'e.name as employee'])
                    ->map(fn ($r) => $row($r->employee, $r->period, $r->entry_id, $r->created_at, route('admin.performancereview.show', $r->id)));

            case 'offer':
                // Its maker may approve it too (his decision), so an approver sees every waiting offer.
                $q = DB::table('quotations as q')->leftJoin('users as u', 'u.id', '=', 'q.customer_id')->whereNull('q.employee_id')
                    ->where('q.approval_status', 'Pending')->where('q.status', 'Active');
                if ($mine) {
                    $q->where('q.entry_id', $me);
                }
                return $q->latest('q.id')->limit(50)->get(['q.id', 'q.qid', 'q.entry_id', 'q.created_at', 'q.totalamount', DB::raw('coalesce(u.company_name, u.name) as buyer')])
                    ->map(fn ($r) => $row($r->qid, trim($r->buyer . ' · ' . number_format((float) $r->totalamount, 2), ' ·'), $r->entry_id, $r->created_at, route('admin.quotation.show', $r->id)));
        }

        return collect();
    }
}
