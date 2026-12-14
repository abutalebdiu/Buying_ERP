<?php

namespace App\Lib;

use App\Models\Account\OrderSupplierPayment;
use App\Models\Account\PurchaseReturnPayment;
use App\Models\Account\Settlement;
use App\Models\Account\SupplierDuePayment;
use App\Models\Order\Purchse;
use App\Models\Order\PurchaseReturn;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * A supplier's account as a dated ledger with a running balance — the detailed
 * view, and the supplier's side of CustomerLedger.
 *
 * Credit raises what we owe the supplier, debit lowers it. The closing balance
 * of an all-time statement equals User::payable(), because it reads the same
 * rows. Money held as advance is not in the balance until it is adjusted
 * against a purchase.
 */
class SupplierLedger
{
    /** Ways a debit can arise, shown as their own columns. The same on both sides. */
    public const PARTS = CustomerLedger::PARTS;

    public static function build(User $supplier, ?string $from = null, ?string $to = null): array
    {
        $rows = self::rows((int) $supplier->id)->sortBy([['date', 'asc'], ['order', 'asc'], ['id', 'asc']])->values();

        $before = $from ? $rows->filter(fn ($r) => $r['date'] < $from) : collect();
        $shown  = $rows->filter(fn ($r) => (!$from || $r['date'] >= $from) && (!$to || $r['date'] <= $to));

        $opening = round((float) $supplier->opening + $before->sum('credit') - $before->sum('debit'), 2);
        $balance = $opening;

        $lines = $shown->map(function ($row) use (&$balance) {
            $balance = round($balance + $row['credit'] - $row['debit'], 2);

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
            'advance' => round((float) $supplier->supplieradvancebalance($supplier->id), 2),
            'from'    => $from,
            'to'      => $to,
        ];
    }

    private static function rows(int $id): Collection
    {
        $day = fn ($date, $fallback = null) => substr((string) ($date ?: $fallback), 0, 10);
        $row = fn (array $data) => $data + ['debit' => 0.0, 'credit' => 0.0, 'cash' => 0.0, 'advance' => 0.0, 'vat' => 0.0, 'ait' => 0.0, 'other' => 0.0, 'link' => null];

        $rows      = collect();
        $purchases = Purchse::where('supplier_id', $id)->get()->keyBy('id');
        $number    = fn ($purchaseId) => $purchases->get($purchaseId)?->reference_invoice_no ?: $purchases->get($purchaseId)?->pid;

        foreach ($purchases as $p) {
            $rows->push($row([
                'id' => $p->id, 'order' => 1, 'type' => 'Purchase', 'date' => $day($p->date, $p->created_at),
                'ref' => $p->reference_invoice_no ?: $p->pid,
                'details' => 'Purchase invoice' . ($p->reference_invoice_no && $p->pid ? ", {$p->pid}" : ''),
                'credit' => (float) $p->totalamount,
                'link' => route('admin.purchase.show', $p->id, false),
            ]));
        }

        foreach (OrderSupplierPayment::with('account:id,title')->where('supplier_id', $id)->get() as $p) {
            $vat   = (float) $p->vat_deducted_amount;
            $ait   = (float) $p->ait_deducted_amount;
            $other = round((float) $p->less_amount - $vat - $ait, 2);

            $notes = array_filter([
                $number($p->purchase_id) ? 'Against ' . $number($p->purchase_id) : null,
                $p->amount > 0 ? $p->account?->title : null,
                $vat > 0 ? 'VAT challan ' . ($p->vat_challan_no ?: 'pending') : null,
                $ait > 0 ? 'AIT challan ' . ($p->ait_challan_no ?: 'pending') : null,
                $p->note,
            ]);

            $rows->push($row([
                'id' => $p->id, 'order' => 2, 'type' => 'Payment', 'date' => $day($p->date, $p->created_at),
                'ref' => $p->tnx_no, 'details' => implode(' · ', $notes),
                'cash' => (float) $p->amount, 'advance' => (float) $p->advance_amount, 'vat' => $vat, 'ait' => $ait, 'other' => $other,
                'debit' => round((float) $p->amount + (float) $p->advance_amount + (float) $p->less_amount, 2),
            ]));
        }

        foreach (SupplierDuePayment::with('account:id,title')->where('supplier_id', $id)->get() as $d) {
            $rows->push($row([
                'id' => $d->id, 'order' => 3, 'type' => 'Due Payment', 'date' => $day($d->date, $d->created_at),
                'ref' => $d->tnx_no, 'details' => implode(' · ', array_filter(['Due payment', $d->account?->title, $d->note])),
                'cash' => (float) $d->amount, 'debit' => (float) $d->amount,
            ]));
        }

        foreach (PurchaseReturn::where('supplier_id', $id)->get() as $r) {
            $rows->push($row([
                'id' => $r->id, 'order' => 4, 'type' => 'Return', 'date' => $day($r->created_at),
                'ref' => 'RET-' . $r->id, 'details' => 'Goods returned from ' . $number($r->purchase_id),
                'debit' => (float) $r->amount,
                'link' => route('admin.purchasereturn.show', $r->id, false),
            ]));
        }

        foreach (PurchaseReturnPayment::with('account:id,title')->where('supplier_id', $id)->get() as $r) {
            $rows->push($row([
                'id' => $r->id, 'order' => 5, 'type' => 'Refund', 'date' => $day($r->date, $r->created_at),
                'ref' => $r->tnx_no, 'details' => implode(' · ', array_filter(['Refund received from supplier', $r->account?->title])),
                'credit' => (float) $r->amount,
            ]));
        }

        foreach (Settlement::with('account:id,title')->where('user_type', 'Supplier')->where('user_id', $id)->get() as $s) {
            $paid = $s->type === 'Minus';

            $rows->push($row([
                'id' => $s->id, 'order' => 6, 'type' => 'Settlement', 'date' => $day($s->date, $s->created_at),
                'ref' => $s->tnx_no,
                'details' => implode(' · ', array_filter([$paid ? 'Settlement paid' : 'Settlement received from supplier', $s->account?->title, $s->note])),
                'cash' => $paid ? (float) $s->amount : 0.0,
                'debit' => $paid ? (float) $s->amount : 0.0,
                'credit' => $paid ? 0.0 : (float) $s->amount,
            ]));
        }

        return $rows;
    }
}
