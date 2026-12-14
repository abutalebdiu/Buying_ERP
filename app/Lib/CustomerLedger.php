<?php

namespace App\Lib;

use App\Models\Account\CustomerDuePayment;
use App\Models\Account\OrderPayment;
use App\Models\Account\OrderReturnPayment;
use App\Models\Account\Settlement;
use App\Models\Order\Order;
use App\Models\Order\OrderReturn;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * A customer's account as a dated ledger with a running balance.
 *
 * Debit raises what the customer owes, credit lowers it. The closing balance of
 * an all-time statement equals User::receivable(), because it reads the same
 * rows. Money held as advance is not in the balance until it is adjusted
 * against an order.
 */
class CustomerLedger
{
    /** Ways a credit can arise, shown as their own columns. */
    public const PARTS = ['cash' => 'Cash / Bank', 'advance' => 'Advance Adjusted', 'vat' => 'VAT Deducted', 'ait' => 'AIT Deducted', 'other' => 'Other Less'];

    public static function build(User $customer, ?string $from = null, ?string $to = null): array
    {
        $rows = self::rows((int) $customer->id)->sortBy([['date', 'asc'], ['order', 'asc'], ['id', 'asc']])->values();

        $before = $from ? $rows->filter(fn ($r) => $r['date'] < $from) : collect();
        $shown  = $rows->filter(fn ($r) => (!$from || $r['date'] >= $from) && (!$to || $r['date'] <= $to));

        $opening = round((float) $customer->opening + $before->sum('debit') - $before->sum('credit'), 2);
        $balance = $opening;

        $lines = $shown->map(function ($row) use (&$balance) {
            $balance = round($balance + $row['debit'] - $row['credit'], 2);

            return $row + ['balance' => $balance];
        })->values();

        $totals = ['debit' => round($lines->sum('debit'), 2), 'credit' => round($lines->sum('credit'), 2)];

        foreach (array_keys(self::PARTS) as $part) {
            $totals[$part] = round($lines->sum($part), 2);
        }

        $byType = $lines->groupBy('type')->map(fn ($group) => round($group->sum('debit') + $group->sum('credit'), 2));

        return [
            'lines'   => $lines,
            'opening' => $opening,
            'closing' => $balance,
            'totals'  => $totals,
            'byType'  => $byType,
            'advance' => round((float) $customer->customeradvancebalance($customer->id), 2),
            'from'    => $from,
            'to'      => $to,
        ];
    }

    private static function rows(int $id): Collection
    {
        $day = fn ($date, $fallback = null) => substr((string) ($date ?: $fallback), 0, 10);
        $row = fn (array $data) => $data + ['debit' => 0.0, 'credit' => 0.0, 'cash' => 0.0, 'advance' => 0.0, 'vat' => 0.0, 'ait' => 0.0, 'other' => 0.0, 'link' => null];

        $rows = collect();

        foreach (Order::where('customer_id', $id)->get() as $o) {
            $rows->push($row([
                'id' => $o->id, 'order' => 1, 'type' => 'Invoice', 'date' => $day($o->date, $o->created_at),
                'ref' => $o->invoice_no ?: $o->oid,
                'details' => 'Sales invoice' . ($o->po_number ? ", PO {$o->po_number}" : ''),
                'debit' => (float) $o->totalamount,
                'link' => route('admin.order.show', $o->id, false),
            ]));
        }

        foreach (OrderPayment::with('order:id,oid,invoice_no', 'account:id,title')->where('customer_id', $id)->get() as $p) {
            $vat   = (float) $p->vat_deducted_amount;
            $ait   = (float) $p->ait_deducted_amount;
            $other = round((float) $p->less_amount - $vat - $ait, 2);

            $notes = array_filter([
                'Against ' . ($p->order?->invoice_no ?: $p->order?->oid),
                $p->amount > 0 ? $p->account?->title : null,
                $vat > 0 ? 'VAT challan ' . ($p->vat_challan_no ?: 'pending') : null,
                $ait > 0 ? 'AIT challan ' . ($p->ait_challan_no ?: 'pending') : null,
                $p->note,
            ]);

            $rows->push($row([
                'id' => $p->id, 'order' => 2, 'type' => 'Receipt', 'date' => $day($p->date, $p->created_at),
                'ref' => $p->tnx_no, 'details' => implode(' · ', $notes),
                'cash' => (float) $p->amount, 'advance' => (float) $p->advance_amount, 'vat' => $vat, 'ait' => $ait, 'other' => $other,
                'credit' => round((float) $p->amount + (float) $p->advance_amount + (float) $p->less_amount, 2),
            ]));
        }

        foreach (CustomerDuePayment::with('account:id,title')->where('customer_id', $id)->get() as $d) {
            $rows->push($row([
                'id' => $d->id, 'order' => 3, 'type' => 'Due Payment', 'date' => $day($d->date, $d->created_at),
                'ref' => $d->tnx_no, 'details' => implode(' · ', array_filter(['Due payment', $d->account?->title, $d->note])),
                'cash' => (float) $d->amount, 'other' => (float) $d->less_amount,
                'credit' => (float) $d->total_amount,
            ]));
        }

        foreach (OrderReturn::with('order:id,oid,invoice_no')->where('customer_id', $id)->get() as $r) {
            $rows->push($row([
                'id' => $r->id, 'order' => 4, 'type' => 'Return', 'date' => $day($r->created_at),
                'ref' => 'RET-' . $r->id, 'details' => 'Goods returned from ' . ($r->order?->invoice_no ?: $r->order?->oid),
                'credit' => (float) $r->totalamount,
                'link' => route('admin.orderreturn.show', $r->id, false),
            ]));
        }

        foreach (OrderReturnPayment::with('account:id,title')->where('customer_id', $id)->get() as $r) {
            $rows->push($row([
                'id' => $r->id, 'order' => 5, 'type' => 'Refund', 'date' => $day($r->date, $r->created_at),
                'ref' => $r->tnx_no, 'details' => implode(' · ', array_filter(['Refund paid to customer', $r->account?->title])),
                'debit' => (float) $r->amount,
            ]));
        }

        foreach (Settlement::with('account:id,title')->where('user_type', 'Customer')->where('user_id', $id)->get() as $s) {
            $received = $s->type === 'Plus';

            $rows->push($row([
                'id' => $s->id, 'order' => 6, 'type' => 'Settlement', 'date' => $day($s->date, $s->created_at),
                'ref' => $s->tnx_no,
                'details' => implode(' · ', array_filter([$received ? 'Settlement received' : 'Settlement paid to customer', $s->account?->title, $s->note])),
                'cash' => $received ? (float) $s->amount : 0.0,
                'credit' => $received ? (float) $s->amount : 0.0,
                'debit' => $received ? 0.0 : (float) $s->amount,
            ]));
        }

        return $rows;
    }
}
