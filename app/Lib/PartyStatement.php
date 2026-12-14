<?php

namespace App\Lib;

use App\Models\Account\Cheque;
use App\Models\Account\CustomerDuePayment;
use App\Models\Account\OrderPayment;
use App\Models\Account\OrderReturnPayment;
use App\Models\Account\OrderSupplierPayment;
use App\Models\Account\PaymentMethod;
use App\Models\Account\PurchaseReturnPayment;
use App\Models\Account\Settlement;
use App\Models\Account\SupplierDuePayment;
use App\Models\Order\Order;
use App\Models\Order\OrderReturn;
use App\Models\Order\Purchse;
use App\Models\Order\PurchaseReturn;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The party ledger that is sent out: Date, Particulars, Challan / Invoice No,
 * Qty, DR, CR and a running balance, for a customer or a supplier.
 *
 * It reads the same rows as User::receivable() and User::payable(), so the
 * all-time closing balance equals them — change those and change this.
 *
 * A customer normally carries a DR balance (they owe us), a supplier a CR one.
 * An advance is not in the balance until it is adjusted against a bill.
 */
class PartyStatement
{
    public static function build(User $party, string $side, ?string $from = null, ?string $to = null): array
    {
        $customer = $side === 'customer';
        $sign     = $customer ? 1 : -1;      // how DR − CR moves the party's balance

        $rows = ($customer ? self::customerRows((int) $party->id) : self::supplierRows((int) $party->id))
            ->sortBy([['date', 'asc'], ['order', 'asc'], ['id', 'asc']])->values();

        $move = fn (Collection $set) => $sign * ($set->sum('dr') - $set->sum('cr'));

        $before  = $from ? $rows->filter(fn ($r) => $r['date'] < $from) : collect();
        $shown   = $rows->filter(fn ($r) => (!$from || $r['date'] >= $from) && (!$to || $r['date'] <= $to));
        $opening = round((float) $party->opening + $move($before), 2);
        $balance = $opening;

        $lines = $shown->map(function ($row) use (&$balance, $sign) {
            $balance = round($balance + $sign * ($row['dr'] - $row['cr']), 2);

            return $row + ['balance' => $balance];
        })->values();

        // The brought-forward figure sits in the column that makes TOTAL add up.
        $openingDr = round(max($sign * $opening, 0), 2);
        $openingCr = round(max(-$sign * $opening, 0), 2);

        $dr  = round($openingDr + $lines->sum('dr'), 2);
        $cr  = round($openingCr + $lines->sum('cr'), 2);
        $net = round($dr - $cr, 2);

        return [
            'side'      => $side,
            'party'     => $party,
            'name'      => $party->company_name ?: $party->name,
            'address'   => self::address($party),
            'lines'     => $lines,
            'opening'   => $opening,
            'openingDr' => $openingDr,
            'openingCr' => $openingCr,
            'dr'        => $dr,
            'cr'        => $cr,
            'closing'   => $balance,
            'closingOn' => $net < 0 ? 'CR' : 'DR',
            'advance'   => round((float) ($customer
                ? $party->customeradvancebalance($party->id)
                : $party->supplieradvancebalance($party->id)), 2),
            'from'      => $from,
            'to'        => $to,
        ];
    }

    /**
     * users.address is cast to an object but most rows hold plain text, which
     * the cast reads as null. Read what is really stored.
     */
    public static function address(User $party): string
    {
        $raw     = trim((string) $party->getRawOriginal('address'));
        $decoded = json_decode($raw, true);

        if (is_array($decoded)) {
            return implode(', ', array_filter($decoded, fn ($v) => is_scalar($v) && trim((string) $v) !== ''));
        }

        return is_string($decoded) ? $decoded : $raw;
    }

    private static function customerRows(int $id): Collection
    {
        $rows = collect();

        foreach (Order::with('orderdetail.product:id,name')->where('customer_id', $id)->get() as $o) {
            self::push($rows, 1, $o, [
                'particulars' => self::items($o->orderdetail, 'Sales'),
                'qty'         => self::quantities($o->orderdetail),
                'ref'         => $o->invoice_no ?: $o->oid,
                'dr'          => $o->totalamount,
                'link'        => ['admin.order.show', $o->id],
            ]);
        }

        $payments = OrderPayment::where('customer_id', $id)->get();
        $cheques  = self::cheques(2, $payments);

        foreach ($payments as $p) {
            self::payment($rows, 2, $p, 'cr', 'Payment Received', $cheques);
        }

        $dues    = CustomerDuePayment::where('customer_id', $id)->get();
        $cheques = self::cheques(17, $dues);

        foreach ($dues as $d) {
            self::push($rows, 3, $d, ['particulars' => self::paid('Payment Received', $d, $cheques), 'ref' => $d->tnx_no, 'cr' => $d->amount]);
            self::push($rows, 3, $d, ['particulars' => 'Discount / Less', 'ref' => $d->tnx_no, 'cr' => (float) $d->total_amount - (float) $d->amount]);
        }

        $returns = OrderReturn::with('order:id,oid,invoice_no', 'orderreturndetail.product:id,name')->where('customer_id', $id)->get();

        foreach ($returns as $r) {
            self::push($rows, 4, $r, [
                'particulars' => 'Sales Return: ' . self::items($r->orderreturndetail, 'Goods'),
                'qty'         => self::quantities($r->orderreturndetail),
                'ref'         => $r->order?->invoice_no ?: $r->order?->oid,
                'cr'          => $r->totalamount,
                'link'        => ['admin.orderreturn.show', $r->id],
            ]);
        }

        $refunds = OrderReturnPayment::where('customer_id', $id)->get();
        $cheques = self::cheques(10, $refunds);

        foreach ($refunds as $r) {
            self::push($rows, 5, $r, ['particulars' => self::paid('Refund Paid', $r, $cheques), 'ref' => $r->tnx_no, 'dr' => $r->amount]);
        }

        self::settlements($rows, 'Customer', 34, $id);

        return $rows;
    }

    private static function supplierRows(int $id): Collection
    {
        $rows = collect();

        foreach (Purchse::with('purchasedetail.product:id,name')->where('supplier_id', $id)->get() as $p) {
            self::push($rows, 1, $p, [
                'particulars' => self::items($p->purchasedetail, 'Purchase'),
                'qty'         => self::quantities($p->purchasedetail),
                'ref'         => $p->reference_invoice_no ?: $p->pid,
                'cr'          => $p->totalamount,
                'link'        => ['admin.purchase.show', $p->id],
            ]);
        }

        $payments = OrderSupplierPayment::where('supplier_id', $id)->get();
        $cheques  = self::cheques(3, $payments);

        foreach ($payments as $p) {
            self::payment($rows, 2, $p, 'dr', 'Payment Made', $cheques);
        }

        $dues    = SupplierDuePayment::where('supplier_id', $id)->get();
        $cheques = self::cheques(18, $dues);

        foreach ($dues as $d) {
            self::push($rows, 3, $d, ['particulars' => self::paid('Payment Made', $d, $cheques), 'ref' => $d->tnx_no, 'dr' => $d->amount]);
        }

        $returns = PurchaseReturn::with('purchasereturndetail.product:id,name')->where('supplier_id', $id)->get();
        $bills   = Purchse::whereIn('id', $returns->pluck('purchase_id'))->get(['id', 'pid', 'reference_invoice_no'])->keyBy('id');

        foreach ($returns as $r) {
            $bill = $bills->get($r->purchase_id);

            self::push($rows, 4, $r, [
                'particulars' => 'Purchase Return: ' . self::items($r->purchasereturndetail, 'Goods'),
                'qty'         => self::quantities($r->purchasereturndetail),
                'ref'         => $bill?->reference_invoice_no ?: $bill?->pid,
                'dr'          => $r->amount,
            ]);
        }

        $refunds = PurchaseReturnPayment::where('supplier_id', $id)->get();
        $cheques = self::cheques(4, $refunds);

        foreach ($refunds as $r) {
            self::push($rows, 5, $r, ['particulars' => self::paid('Refund Received', $r, $cheques), 'cr' => $r->amount]);
        }

        self::settlements($rows, 'Supplier', 35, $id);

        return $rows;
    }

    /** One line, dated by the document's own date; a money line moving nothing is left out. */
    private static function push(Collection $rows, int $order, $model, array $line): void
    {
        $line += ['particulars' => '', 'ref' => '', 'qty' => '', 'dr' => 0, 'cr' => 0, 'link' => null];
        $line['dr'] = round((float) $line['dr'], 2);
        $line['cr'] = round((float) $line['cr'], 2);

        // A sale or purchase is listed even at zero value.
        if ($order !== 1 && $line['dr'] == 0.0 && $line['cr'] == 0.0) {
            return;
        }

        $rows->push($line + [
            'id'    => $model->id,
            'order' => $order,
            'date'  => substr((string) ($model->date ?: $model->created_at), 0, 10),
        ]);
    }

    /** A bill payment split into what actually happened: money, advance, tax, less. */
    private static function payment(Collection $rows, int $order, $p, string $column, string $label, Collection $cheques): void
    {
        $vat = (float) $p->vat_deducted_amount;
        $ait = (float) $p->ait_deducted_amount;

        $parts = [
            [self::paid($label, $p, $cheques), $p->amount],
            ['Advance Adjusted', $p->advance_amount],
            ['VAT Deducted at Source' . ($vat > 0 ? ' (Challan ' . ($p->vat_challan_no ?: 'pending') . ')' : ''), $vat],
            ['AIT Deducted at Source' . ($ait > 0 ? ' (Challan ' . ($p->ait_challan_no ?: 'pending') . ')' : ''), $ait],
            ['Discount / Less', (float) $p->less_amount - $vat - $ait],
        ];

        foreach ($parts as [$particulars, $amount]) {
            self::push($rows, $order, $p, ['particulars' => $particulars, 'ref' => $p->tnx_no, $column => $amount]);
        }
    }

    private static function settlements(Collection $rows, string $userType, int $module, int $id): void
    {
        $settlements = Settlement::where('user_type', $userType)->where('user_id', $id)->get();
        $cheques     = self::cheques($module, $settlements);

        foreach ($settlements as $s) {
            $in = $s->type === 'Plus';      // money into our account

            self::push($rows, 6, $s, [
                'particulars' => self::paid($in ? 'Settlement Received' : 'Settlement Paid', $s, $cheques),
                'ref'         => $s->tnx_no,
                $in ? 'cr' : 'dr' => $s->amount,
            ]);
        }
    }

    private static function cheques(int $module, Collection $payments): Collection
    {
        return Cheque::where('module_id', $module)->whereIn('module_invoice_id', $payments->pluck('id'))
            ->get()->keyBy('module_invoice_id');
    }

    /** "Payment Received - CHQ 102 (Pending)" or "Payment Received - Cash". */
    private static function paid(string $label, $payment, Collection $cheques): string
    {
        if ($cheque = $cheques->get($payment->id)) {
            return "$label - CHQ {$cheque->cheque_no}" . ($cheque->status === 'Cleared' ? '' : " ({$cheque->status})");
        }

        $method = $payment->payment_method_id
            ? PaymentMethod::whereKey($payment->payment_method_id)->value('name')
            : null;

        return $method ? "$label - $method" : $label;
    }

    private static function items(Collection $details, string $fallback): string
    {
        return $details->map(fn ($d) => $d->product?->name)->filter()->implode(', ') ?: $fallback;
    }

    /** "1+1+3", in the same order as the item names. */
    private static function quantities(Collection $details): string
    {
        return $details->map(fn ($d) => (string) ($d->qty + 0))->implode('+');
    }
}
