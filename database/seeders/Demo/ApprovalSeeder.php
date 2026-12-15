<?php

namespace Database\Seeders\Demo;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Approval part of the CrmSystem stage. The approval-engine tables have no screens or models yet (the My Approvals page reads
 * the source documents), so this is filled with plain inserts; every request points at a real offer, order change or buyer visit
 * and tells the same story as the document itself (who approved, when).
 *
 * Documents: price_offer, order_revision, factory_po, expense, buyer_visit, leave. Request status: Pending / Approved / Rejected.
 * Money limits are in BDT (leave: days). 1,000,000,000 stands for "no upper limit".
 */
class ApprovalSeeder
{
    private const NO_LIMIT = 1000000000;

    /** @var array<string, array{0:int,1:int}> workflow name => [id, step count] */
    private array $wf = [];

    public function run(): void
    {
        $this->workflows();
        $this->limits();
        $this->delegations();
        $this->conflicts();
        $this->offers();
        $this->revisions();
        $this->visits();
    }

    private function row(string $table, array $row, string $when, string $by = 'karim'): int
    {
        return Demo::put($table, $row + ['created_at' => $when, 'updated_at' => $when, 'entry_id' => CrmSystemKit::admin($by)]);
    }

    private function workflows(): void
    {
        $karim = CrmSystemKit::admin('karim');
        $staff = Demo::id('roles', 'name', 'Staff');
        $admin = Demo::id('roles', 'name', 'Admin');
        $shamima = CrmSystemKit::admin('shamima');
        $sabbir = CrmSystemKit::admin('sabbir');
        $rubel = CrmSystemKit::admin('rubel');

        // doc type, name, from, to, steps [role, admin]
        $defs = [
            ['price_offer', 'Price offer up to BDT 10 million', 0, 10000000, [[$admin, $karim]]],
            ['price_offer', 'Price offer above BDT 10 million', 10000000.01, self::NO_LIMIT, [[$staff, $shamima], [$admin, $karim]]],
            ['order_revision', 'Order change up to BDT 500,000', 0, 500000, [[$staff, null]]],
            ['order_revision', 'Order change above BDT 500,000', 500000.01, self::NO_LIMIT, [[$staff, null], [$admin, $karim]]],
            ['factory_po', 'Factory PO up to BDT 3 million', 0, 3000000, [[$staff, $sabbir]]],
            ['factory_po', 'Factory PO above BDT 3 million', 3000000.01, self::NO_LIMIT, [[$staff, $sabbir], [$admin, $karim]]],
            ['expense', 'Expense up to BDT 50,000', 0, 50000, [[$staff, $rubel]]],
            ['expense', 'Expense above BDT 50,000', 50000.01, self::NO_LIMIT, [[$staff, $rubel], [$admin, $karim]]],
            ['buyer_visit', 'Buyer visit cost up to BDT 100,000', 0, 100000, [[$staff, $rubel]]],
            ['buyer_visit', 'Buyer visit cost above BDT 100,000', 100000.01, self::NO_LIMIT, [[$staff, $rubel], [$admin, $karim]]],
            ['leave', 'Leave up to 5 days', 0, 5, [[$staff, null]]],
            ['leave', 'Leave above 5 days', 5.01, 365, [[$staff, null], [$admin, $karim]]],
        ];
        foreach ($defs as [$doc, $name, $from, $to, $steps]) {
            $id = $this->row('approval_workflows', [
                'doc_type' => $doc, 'name' => $name, 'branch_id' => null, 'min_amount' => $from, 'max_amount' => $to, 'is_active' => 1, 'status' => 'Active',
            ], '2026-10-15 10:05:00');
            foreach ($steps as $i => [$role, $adminId]) {
                Demo::put('approval_steps', [
                    'approval_workflow_id' => $id, 'step_no' => $i + 1, 'role_id' => $role, 'admin_id' => $adminId, 'allow_self' => 0,
                    'created_at' => '2026-10-15 10:05:00', 'updated_at' => '2026-10-15 10:05:00',
                ]);
            }
            $this->wf[$name] = [$id, count($steps)];
        }
    }

    private function limits(): void
    {
        $staff = Demo::id('roles', 'name', 'Staff');
        // [role, admin, doc type, the most they can approve alone]
        $rows = [
            [null, 'karim', 'price_offer', self::NO_LIMIT], [null, 'karim', 'order_revision', self::NO_LIMIT], [null, 'karim', 'factory_po', self::NO_LIMIT],
            [null, 'karim', 'expense', self::NO_LIMIT], [null, 'karim', 'buyer_visit', self::NO_LIMIT],
            [null, 'shamima', 'price_offer', 10000000], [null, 'sabbir', 'factory_po', 3000000], [null, 'jahangir', 'order_revision', 500000],
            [null, 'rubel', 'expense', 50000], [null, 'rubel', 'buyer_visit', 100000],
            [$staff, null, 'order_revision', 500000], [$staff, null, 'leave', 5],
        ];
        foreach ($rows as [$role, $user, $doc, $max]) {
            $this->row('approval_limits', [
                'role_id' => $role, 'admin_id' => $user ? CrmSystemKit::admin($user) : null, 'doc_type' => $doc, 'max_amount' => $max, 'status' => 'Active',
            ], '2026-10-15 10:20:00');
        }
    }

    private function delegations(): void
    {
        // [from, to, doc type, starts, ends, set on]
        $rows = [
            ['karim', 'shamima', 'price_offer', '2026-11-22', '2026-11-26', '2026-11-19 17:30:00'],
            ['karim', 'farhana', 'order_revision', '2026-11-22', '2026-11-26', '2026-11-19 17:32:00'],
            // The MD's year-end leave, set up on Monday.
            ['karim', 'shamima', 'price_offer', '2026-12-17', '2026-12-28', '2026-12-14 12:40:00'],
            ['karim', 'farhana', 'order_revision', '2026-12-17', '2026-12-28', '2026-12-14 12:41:00'],
            ['karim', 'rubel', 'expense', '2026-12-17', '2026-12-28', '2026-12-14 12:42:00'],
        ];
        foreach ($rows as [$from, $to, $doc, $a, $b, $when]) {
            $this->row('approval_delegations', [
                'from_admin_id' => CrmSystemKit::admin($from), 'to_admin_id' => CrmSystemKit::admin($to), 'doc_type' => $doc, 'starts_on' => $a, 'ends_on' => $b, 'status' => 'Active',
            ], $when);
        }
    }

    /** Pairs of permissions one person should not hold together (maker vs checker). Codes that do not exist here are skipped. */
    private function conflicts(): void
    {
        $pairs = [
            ['quotation.store', 'quotation.approve', 'Whoever writes a price offer does not approve it'],
            ['expense.store', 'expense.approve', 'Whoever enters an expense does not approve it'],
            ['expense.approve', 'expense.pay.store', 'Whoever approves an expense does not pay it'],
            ['ordermerch.revision', 'ordermerch.approverevision', 'Whoever changes a confirmed order does not approve the change'],
            ['partybankaccount.store', 'party.verifybank', 'Whoever enters a bank account does not verify it'],
            ['comparativestatement.store', 'sourcing.approvestatement', 'Whoever prepares a comparative statement does not approve it'],
            ['stocktake.store', 'inventory.poststocktake', 'Whoever counts stock does not post the count'],
            ['budget.store', 'budgetdesk.approve', 'Whoever drafts a budget does not approve it'],
            ['salarygenerate.store', 'salarypaymenthistory.store', 'Whoever generates salary does not pay it'],
            ['travelrequest.store', 'hrdesk.tripapprove', 'Whoever asks for a trip does not approve it'],
            ['performancereview.store', 'hrdesk.finalise', 'Whoever writes a review does not finalise it'],
        ];
        foreach ($pairs as [$a, $b, $note]) {
            $x = Demo::id('permissions', 'code', 'admin.' . $a, false);
            $y = Demo::id('permissions', 'code', 'admin.' . $b, false);
            if ($x && $y) {
                $this->row('sod_conflicts', ['permission_a_id' => $x, 'permission_b_id' => $y, 'note' => $note, 'status' => 'Active'], '2026-10-15 10:40:00');
            }
        }
    }

    /**
     * One request and its log. $steps is [[step no, admin id, 'Y-m-d H:i:s', comment], ...] already decided; for a pending request the
     * last decided step is below the workflow's step count.
     */
    private function request(string $workflow, string $type, int $id, float $amount, int $maker, string $submitted, array $steps, string $status, ?string $decidedAt = null, ?string $note = null): int
    {
        [$wid, $count] = $this->wf[$workflow];
        $current = $status === 'Pending' ? count($steps) + 1 : $count;
        if ($status === 'Rejected') {
            $current = $steps ? end($steps)[0] : 1;
        }
        $rid = Demo::put('approval_requests', [
            'approval_workflow_id' => $wid, 'approvable_type' => $type, 'approvable_id' => $id, 'current_step' => $current, 'amount' => round($amount, 2),
            'requested_by' => $maker, 'decided_at' => $decidedAt, 'status' => $status, 'entry_id' => $maker,
            'created_at' => $submitted, 'updated_at' => $decidedAt ?? ($steps ? end($steps)[2] : $submitted),
        ]);
        Demo::put('approval_logs', ['approval_request_id' => $rid, 'step_no' => 0, 'action' => 'submitted', 'acted_by' => $maker, 'comment' => $note,
            'created_at' => $submitted, 'updated_at' => $submitted]);
        foreach ($steps as $s) {
            [$no, $by, $when, $comment] = $s;
            Demo::put('approval_logs', ['approval_request_id' => $rid, 'step_no' => $no, 'action' => $s[4] ?? 'approved', 'acted_by' => $by, 'comment' => $comment,
                'created_at' => $when, 'updated_at' => $when]);
        }

        return $rid;
    }

    private function at(string $date, int $h, int $m): string
    {
        return Carbon::parse($date)->setTime($h, $m, mt_rand(0, 59))->toDateTimeString();
    }

    private function offers(): void
    {
        $karim = CrmSystemKit::admin('karim');
        $shamima = CrmSystemKit::admin('shamima');
        $comments = ['Margin is fine', 'Prices checked against the cost sheet', 'Approved, send to the buyer', 'Freight and fabric rates are current', 'OK'];
        foreach (DB::table('quotations')->orderBy('id')->get() as $q) {
            $big = (float) $q->base_total > 10000000;
            $wf = $big ? 'Price offer above BDT 10 million' : 'Price offer up to BDT 10 million';
            $submitted = Carbon::parse($q->created_at)->addMinutes(mt_rand(4, 25))->toDateTimeString();
            $amount = (float) $q->base_total;

            if ($q->approval_status === 'Pending') {
                // Commercial has looked at it on Sunday; the MD is next.
                $step1 = $this->at('2026-12-13', 10, 15);
                $this->request($wf, 'App\Models\Order\Quotation', $q->id, $amount, (int) $q->entry_id, $submitted,
                    [[1, $shamima, $step1, 'Freight and rates agree with the cost sheet; commercial side is fine.']], 'Pending');

                continue;
            }
            if ((int) $q->id === 9) {
                // The first try came back: the freight on the sheet was old.
                $this->request($wf, 'App\Models\Order\Quotation', $q->id, $amount, (int) $q->entry_id, $submitted,
                    [[1, $karim, '2026-12-01 17:10:12', 'Genoa freight is still the October rate. Refresh it with the new forwarder quote and send it again.', 'rejected']],
                    'Rejected', '2026-12-01 17:10:12');
                $submitted = '2026-12-02 09:20:41';
            }
            $approved = Carbon::parse($q->approved_at)->toDateTimeString();
            $steps = [];
            if ($big) {
                $steps[] = [1, $shamima, Carbon::parse($q->approved_at)->subHours(mt_rand(4, 6))->subMinutes(mt_rand(0, 40))->toDateTimeString(), 'Checked with commercial', null];
                $steps[] = [2, $karim, $approved, $comments[$q->id % count($comments)], null];
            } else {
                $steps[] = [1, $karim, $approved, (int) $q->id === 9 ? 'Freight now from the new forwarder quote. Approved.' : $comments[$q->id % count($comments)], null];
            }
            $this->request($wf, 'App\Models\Order\Quotation', $q->id, $amount, (int) $q->entry_id, $submitted, $steps, 'Approved', $approved);
        }
    }

    private function revisions(): void
    {
        foreach (DB::table('order_revisions')->orderBy('id')->get() as $r) {
            $before = json_decode($r->before, true);
            $after = json_decode($r->after, true);
            $rate = (float) ($before['order']['exchange_rate'] ?? 1);
            $delta = 0.0;
            foreach ($after['lines'] ?? [] as $i => $line) {
                $old = $before['lines'][$i] ?? $line;
                $delta += abs($line['price'] * $line['qty'] - $old['price'] * $old['qty']);
            }
            $amount = $delta * ($rate ?: 1);
            $wf = $amount > 500000 ? 'Order change above BDT 500,000' : 'Order change up to BDT 500,000';
            $maker = (int) $r->entry_id;
            $submitted = Carbon::parse($r->created_at)->subMinutes(55)->toDateTimeString();
            if ($r->approved_by) {
                $this->request($wf, 'App\Models\Merchandising\OrderRevision', $r->id, $amount, $maker, $submitted,
                    [[1, (int) $r->approved_by, Carbon::parse($r->created_at)->toDateTimeString(), 'Buyer confirmed in writing. Approved.', null]], 'Approved', $r->created_at);
            } else {
                $this->request($wf, 'App\Models\Merchandising\OrderRevision', $r->id, $amount, $maker, Carbon::parse($r->created_at)->toDateTimeString(), [], 'Pending');
            }
        }
    }

    private function visits(): void
    {
        $farhana = CrmSystemKit::admin('farhana');
        $rubel = CrmSystemKit::admin('rubel');
        $karim = CrmSystemKit::admin('karim');
        $cost = fn ($id) => (float) DB::table('buyer_visit_expenses')->where('buyer_visit_id', $id)->sum('base_amount');
        $v1 = Demo::id('buyer_visits', 'code', 'VIS-2026-001');
        $v2 = Demo::id('buyer_visits', 'code', 'VIS-2026-002');

        // The Nordlys visit cost more than BDT 100,000: accounts checked it on Monday, the MD signed after coming back.
        $this->request('Buyer visit cost above BDT 100,000', 'App\Models\Crm\BuyerVisit', $v1, $cost($v1), $farhana, '2026-11-22 10:10:35', [
            [1, $rubel, '2026-11-23 11:05:20', 'Receipts match the lines. Hotel in USD at the Nov 17 rate.', null],
            [2, $karim, '2026-11-29 10:20:44', 'Approved.', null],
        ], 'Approved', '2026-11-29 10:20:44');
        // The Iberia visit was small enough for accounts alone.
        $this->request('Buyer visit cost up to BDT 100,000', 'App\Models\Crm\BuyerVisit', $v2, $cost($v2), $farhana, '2026-12-10 10:30:18', [
            [1, $rubel, '2026-12-10 15:45:09', 'Approved. To be billed back to the buyer.', null],
        ], 'Approved', '2026-12-10 15:45:09');
    }
}
