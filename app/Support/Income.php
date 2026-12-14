<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Commission income, export money and claims (design 7.12; Decisions Master D03, D04, D05).
 *
 * D03: the commission on each order line is fixed when the order is confirmed (basis and rate on the
 * line), so a commission invoice only counts what has shipped. D04: on the pass-through path the buyer
 * pays the full price to us and we owe the factory its price (factory payables); on the commission-only
 * path the buyer or the factory pays us just the commission. D05: a commission invoice is a memo of what
 * is owed; it is income when the money comes (setting commission.income_policy = on_receipt, the default),
 * or when the goods ship (at_shipment, IFRS 15). Nothing posts to the ledger yet; that comes with Finance.
 */
class Income
{
    public const PREFIXES = [
        'commission_invoices' => 'CMI', 'commission_receipts' => 'CMR', 'bill_submissions' => 'BS',
        'realizations' => 'RLZ', 'factory_payables' => 'FP', 'buyer_claims' => 'CLM',
    ];

    public const POLICIES = [
        'on_receipt' => 'When the money comes (our rule, D05)',
        'at_shipment' => 'When the goods ship (IFRS 15)',
    ];

    public const PAYERS = ['buyer' => 'Buyer', 'factory' => 'Factory'];

    public const PAYMENT_MODES = [
        'tt' => 'TT after shipment',
        'dp' => 'D/P (documents against payment)',
        'da' => 'D/A (documents against acceptance)',
    ];

    /** Where the money of one realization goes. */
    public const DIST_HEADS = [
        'erq' => 'ERQ (retention quota) account',
        'btb' => 'BTB bill paid',
        'pc' => 'Packing credit repaid',
        'margin' => 'BTB margin',
        'factory' => 'Paid to the factory',
        'commission' => 'Our commission',
        'ait' => 'AIT deducted at source',
        'fx' => 'Exchange difference',
        'own' => 'Our account (balance)',
    ];

    public const CLAIM_TYPES = [
        'quality' => 'Quality / defects', 'short_shipment' => 'Short shipment', 'late_delivery' => 'Late delivery',
        'discount' => 'Discount / price', 'chargeback' => 'Chargeback', 'other' => 'Other',
    ];

    public const CLAIM_STAGES = ['open' => 'Open', 'agreed' => 'Agreed', 'settled' => 'Settled', 'rejected' => 'Rejected'];

    public const SETTLE_METHODS = [
        'deduct_payment' => 'Deducted from export payment', 'credit_note' => 'Credit note',
        'commission' => 'Deducted from our commission', 'next_order' => 'Adjusted on next order', 'cash' => 'Paid by bank',
    ];

    public const NOTE_TYPES = ['credit' => 'Credit note', 'debit' => 'Debit note'];

    public const RECOVERY_METHODS = ['payable' => 'Deducted from factory payment', 'debit_note' => 'Debit note', 'cash' => 'Paid by the factory'];

    public const STATE_COLORS = [
        'paid' => 'success', 'open' => 'info', 'due' => 'warning', 'overdue' => 'danger', 'cancelled' => 'secondary',
        'partly' => 'primary', 'settled' => 'success', 'agreed' => 'warning', 'rejected' => 'secondary', 'tracking' => 'light',
    ];

    /* ------------------------------------------------------------------ */
    /*  Settings                                                            */
    /* ------------------------------------------------------------------ */

    public static function setting(string $key, $default)
    {
        $v = DB::table('settings')->whereNull('deleted_at')->where('key', $key)->value('value');

        return $v === null || $v === '' ? $default : $v;
    }

    public static function incomePolicy(): string
    {
        $v = (string) self::setting('commission.income_policy', 'on_receipt');

        return array_key_exists($v, self::POLICIES) ? $v : 'on_receipt';
    }

    public static function atShipment(): bool
    {
        return self::incomePolicy() === 'at_shipment';
    }

    public static function dueDays(): int
    {
        $v = (int) self::setting('commission.due_days', 30);

        return $v >= 0 ? $v : 30;
    }

    public static function warnDays(): int
    {
        $v = (int) self::setting('realization.warn_days', 30);

        return $v > 0 ? $v : 30;
    }

    public static function nextCode(string $table, ?string $prefix = null): string
    {
        $prefix = ($prefix ?? self::PREFIXES[$table]) . '-' . now()->year . '-';
        $last = DB::table($table)->where('code', 'like', $prefix . '%')->orderByDesc('code')->value('code');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public static function label(array $list, ?string $code): string
    {
        return $code ? __($list[$code] ?? $code) : '';
    }

    public static function badge(string $state, string $label): string
    {
        $c = self::STATE_COLORS[$state] ?? 'secondary';

        return '<span class="badge bg-' . $c . ($c === 'light' ? ' text-dark border' : '') . '">' . e($label) . '</span>';
    }

    private static function d($v): ?string
    {
        return $v ? Carbon::parse($v)->toDateString() : null;
    }

    /* ------------------------------------------------------------------ */
    /*  Commission owed on what has shipped (D03)                           */
    /* ------------------------------------------------------------------ */

    public static function order($id): ?object
    {
        return is_numeric($id) ? DB::table('orders')->whereNull('deleted_at')->where('id', $id)->first() : null;
    }

    public static function shipment($id): ?object
    {
        return is_numeric($id) ? DB::table('shipments')->whereNull('deleted_at')->where('id', $id)->first() : null;
    }

    /**
     * Commission on a quantity of one order line. The line's commission was fixed at confirmation (D03),
     * so a part shipment earns its share of it (this also spreads a per-order commission fairly).
     */
    public static function lineCommission(object $line, float $qty): float
    {
        if ((float) $line->qty <= 0) {
            return 0.0;
        }
        $amount = (float) ($line->commission_amount ?? 0);
        if ($amount <= 0) {
            $amount = Commission::perPiece($line->commission_basis, $line->commission_rate, $line->price, $line->qty) * (float) $line->qty;
        }

        return round($amount * $qty / (float) $line->qty, 4);
    }

    /** The order's lines this shipment carries, with the commission on each: [line, qty, amount]. */
    public static function shipmentLines(int $orderId, int $shipmentId, ?int $factoryId = null): array
    {
        $rows = DB::table('shipment_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')
            ->where('l.shipment_id', $shipmentId)->where('d.order_id', $orderId)->whereNull('d.deleted_at')
            ->when($factoryId, fn ($q) => $q->where('d.factory_id', $factoryId))
            ->groupBy('d.id')->orderBy('d.id')
            ->get(['d.id', DB::raw('sum(l.qty) as qty')]);
        $out = [];
        foreach ($rows as $r) {
            $line = DB::table('order_details')->where('id', $r->id)->first();
            $out[] = [$line, (float) $r->qty, self::lineCommission($line, (float) $r->qty)];
        }

        return $out;
    }

    /** Commission earned on everything of the order that has shipped (shipments marked shipped). */
    public static function orderEarned(int $orderId): float
    {
        $sum = 0.0;
        foreach (DB::table('order_details')->whereNull('deleted_at')->where('order_id', $orderId)->get() as $line) {
            $sum += self::lineCommission($line, Export::shippedQty((int) $line->id, null, true));
        }

        return round($sum, 4);
    }

    public static function invoiced(int $orderId): float
    {
        return round((float) DB::table('commission_invoices')->whereNull('deleted_at')->where('order_id', $orderId)
            ->where('status', '!=', 'Inactive')->sum('amount'), 4);
    }

    /** Money received against a commission invoice: receipts allocated to it, and commission kept from export money. */
    public static function receivedOn(int $invoiceId, ?int $exceptAllocation = null, ?int $exceptDistribution = null): float
    {
        $alloc = DB::table('commission_receipt_allocations as a')->join('commission_receipts as r', 'r.id', '=', 'a.commission_receipt_id')
            ->whereNull('r.deleted_at')->where('a.commission_invoice_id', $invoiceId)
            ->when($exceptAllocation, fn ($q) => $q->where('a.id', '!=', $exceptAllocation))->sum('a.amount');
        $kept = DB::table('realization_distributions as x')->join('realizations as z', 'z.id', '=', 'x.realization_id')
            ->whereNull('z.deleted_at')->where('x.head', 'commission')->where('x.commission_invoice_id', $invoiceId)
            ->when($exceptDistribution, fn ($q) => $q->where('x.id', '!=', $exceptDistribution))->sum('x.amount');

        return round((float) $alloc + (float) $kept, 4);
    }

    /** Credit notes given against a commission invoice (they lower what the payer owes). */
    public static function creditedOn(int $invoiceId, ?int $exceptNote = null): float
    {
        return round((float) DB::table('credit_debit_notes')->whereNull('deleted_at')->where('note_type', 'credit')
            ->where('commission_invoice_id', $invoiceId)->when($exceptNote, fn ($q) => $q->where('id', '!=', $exceptNote))->sum('amount'), 4);
    }

    public static function invoiceOpen(object $inv, ?int $exceptAllocation = null, ?int $exceptDistribution = null, ?int $exceptNote = null): float
    {
        if ($inv->status === 'Inactive') {
            return 0.0;
        }

        return round((float) $inv->amount - self::receivedOn((int) $inv->id, $exceptAllocation, $exceptDistribution) - self::creditedOn((int) $inv->id, $exceptNote), 4);
    }

    /** [key, label, detail] for a commission invoice. */
    public static function invoiceState(object $inv): array
    {
        if ($inv->status === 'Inactive') {
            return ['cancelled', __('Cancelled (inactive)'), ''];
        }
        $open = self::invoiceOpen($inv);
        if ($open <= 0.005) {
            return ['paid', __('Received'), ''];
        }
        $part = $open < (float) $inv->amount - 0.005;
        if ($inv->due_on) {
            $days = (int) now()->startOfDay()->diffInDays(Carbon::parse($inv->due_on), false);
            if ($days < 0) {
                return ['overdue', __('Overdue :d days', ['d' => -$days]), $part ? __('Part received') : ''];
            }
            if ($days <= self::warnDays()) {
                return ['due', $days === 0 ? __('Due today') : __('Due in :d days', ['d' => $days]), $part ? __('Part received') : ''];
            }
        }

        return [$part ? 'partly' : 'open', $part ? __('Part received') : __('Open'), ''];
    }

    public static function allocated(int $receiptId, ?int $except = null): float
    {
        return round((float) DB::table('commission_receipt_allocations')->where('commission_receipt_id', $receiptId)
            ->when($except, fn ($q) => $q->where('id', '!=', $except))->sum('amount'), 4);
    }

    /**
     * Income in BDT from a receipt and, under IFRS 15, the exchange difference against the invoice rate:
     * ['income' => BDT, 'fx' => BDT]. On receipt (D05): allocated x receipt rate is income.
     * At shipment: the income was the invoice x invoice rate; the receipt adds the rate difference.
     */
    public static function receiptIncome(object $receipt): array
    {
        $rows = DB::table('commission_receipt_allocations as a')->join('commission_invoices as i', 'i.id', '=', 'a.commission_invoice_id')
            ->where('a.commission_receipt_id', $receipt->id)->get(['a.amount', 'i.exchange_rate']);
        $rate = (float) $receipt->exchange_rate;
        $income = 0.0;
        $fx = 0.0;
        foreach ($rows as $r) {
            if (self::atShipment()) {
                $fx += (float) $r->amount * ($rate - (float) $r->exchange_rate);
            } else {
                $income += (float) $r->amount * $rate;
            }
        }

        return ['income' => round($income, 2), 'fx' => round($fx, 2)];
    }

    /** Ageing of open commission (memo receivable): [payer_id => [code, name, b0, b30, b60, b90, total]]. */
    public static function ageing(): array
    {
        $out = [];
        $invs = DB::table('commission_invoices')->whereNull('deleted_at')->where('status', '!=', 'Inactive')->orderBy('due_on')->get();
        foreach ($invs as $inv) {
            $open = self::invoiceOpen($inv);
            if ($open <= 0.005) {
                continue;
            }
            $late = $inv->due_on ? (int) Carbon::parse($inv->due_on)->diffInDays(now()->startOfDay(), false) : 0;
            $bucket = $late <= 0 ? 'b0' : ($late <= 30 ? 'b30' : ($late <= 60 ? 'b60' : 'b90'));
            $key = $inv->payer_id . '-' . $inv->currency_id;
            if (! isset($out[$key])) {
                $p = DB::table('users')->where('id', $inv->payer_id)->first(['code', 'company_name', 'name']);
                $out[$key] = ['payer_id' => $inv->payer_id, 'code' => $p->code ?? '', 'name' => $p->company_name ?? ($p->name ?? ''), 'currency_id' => $inv->currency_id,
                    'b0' => 0.0, 'b30' => 0.0, 'b60' => 0.0, 'b90' => 0.0, 'total' => 0.0, 'base' => 0.0];
            }
            $out[$key][$bucket] += $open;
            $out[$key]['total'] += $open;
            $out[$key]['base'] += $open * (float) $inv->exchange_rate;
        }

        return array_values($out);
    }

    /* ------------------------------------------------------------------ */
    /*  Export money (realization)                                          */
    /* ------------------------------------------------------------------ */

    public static function ci($id): ?object
    {
        return is_numeric($id) ? DB::table('commercial_invoices')->whereNull('deleted_at')->where('id', $id)->first() : null;
    }

    /** What has come in or been written off against a commercial invoice: realized + short. */
    public static function settledOnCi(int $ciId, ?int $except = null): float
    {
        return round((float) DB::table('realizations')->whereNull('deleted_at')->where('commercial_invoice_id', $ciId)
            ->when($except, fn ($q) => $q->where('id', '!=', $except))->sum(DB::raw('realized_amount + short_amount')), 4);
    }

    public static function ciOpen(object $ci, ?int $except = null): float
    {
        return round((float) $ci->total - self::settledOnCi((int) $ci->id, $except), 4);
    }

    /** True when the invoice is ours to collect: our own LC, a sales contract, or a direct-export shipment. */
    public static function ciIsOurs(object $ci): bool
    {
        if ($ci->lc_id) {
            return (bool) DB::table('lcs')->where('id', $ci->lc_id)->value('is_own');
        }
        if ($ci->sales_contract_id) {
            return true;
        }

        return DB::table('shipments')->where('id', $ci->shipment_id)->value('business_model') === 'direct'
            || DB::table('shipment_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')->join('orders as o', 'o.id', '=', 'd.order_id')
                ->where('l.shipment_id', $ci->shipment_id)->where('o.money_path', 'pass_through')->exists();
    }

    public static function net(object $r): float
    {
        return round((float) $r->realized_amount - (float) $r->bank_charges, 4);
    }

    public static function distributed(int $realizationId, ?int $except = null): float
    {
        return round((float) DB::table('realization_distributions')->where('realization_id', $realizationId)
            ->when($except, fn ($q) => $q->where('id', '!=', $except))->sum('amount'), 4);
    }

    /**
     * A BTB bill or an export loan that export money pays off: [currency_id, rate, amount still owed before export money, label].
     * BTB bills are in the BTB LC's currency; loans (packing credit, EDF) in their own, often BDT.
     */
    public static function refDebt(string $head, $id): ?array
    {
        if ($head === 'btb') {
            $a = DB::table('btb_acceptances as a')->join('btb_lcs as b', 'b.id', '=', 'a.btb_lc_id')->where('a.id', $id)
                ->first(['a.id', 'a.bill_no', 'a.amount', 'a.accepted_on', 'a.paid_on', 'b.btb_no', 'b.currency_id', 'b.exchange_rate', 'b.master_lc_id', 'b.sales_contract_id']);

            return $a ? ['currency_id' => (int) $a->currency_id, 'rate' => (float) ($a->exchange_rate ?: 1), 'owed' => (float) $a->amount, 'row' => $a] : null;
        }
        if ($head === 'pc') {
            $l = DB::table('export_loans')->whereNull('deleted_at')->where('id', $id)->first();

            return $l ? ['currency_id' => (int) $l->currency_id, 'rate' => (float) ($l->exchange_rate ?: 1), 'owed' => (float) $l->amount - (float) $l->adjusted_amount, 'row' => $l] : null;
        }

        return null;
    }

    /** An amount of export money (in the realization's currency) in the currency of the debt it pays. */
    public static function toDebt(float $amount, object $realization, array $debt): float
    {
        if ((int) $realization->currency_id === $debt['currency_id']) {
            return $amount;
        }

        return round($amount * (float) $realization->exchange_rate / ($debt['rate'] ?: 1), 4);
    }

    /** What is still owed on a BTB bill or loan after export money already shared to it, in the debt's currency. */
    public static function debtOpen(string $head, $id, ?int $exceptDistribution = null): ?float
    {
        $debt = self::refDebt($head, $id);
        if (! $debt) {
            return null;
        }
        $col = $head === 'btb' ? 'btb_acceptance_id' : 'export_loan_id';
        $paid = 0.0;
        foreach (DB::table('realization_distributions as x')->join('realizations as z', 'z.id', '=', 'x.realization_id')->whereNull('z.deleted_at')
            ->where('x.head', $head)->where("x.$col", $id)->when($exceptDistribution, fn ($q) => $q->where('x.id', '!=', $exceptDistribution))
            ->get(['x.amount', 'z.currency_id', 'z.exchange_rate']) as $x) {
            $paid += self::toDebt((float) $x->amount, $x, $debt);
        }

        return round($debt['owed'] - $paid, 4);
    }

    /** The debt's open amount back in the realization's currency, for suggestions. */
    public static function fromDebt(float $amount, object $realization, array $debt): float
    {
        if ((int) $realization->currency_id === $debt['currency_id']) {
            return $amount;
        }

        return round($amount * ($debt['rate'] ?: 1) / ((float) $realization->exchange_rate ?: 1), 2);
    }

    /** Invoices shipped and final whose money has not fully come, with the EXP money due date. */
    public static function moneyToCome(int $limit = 50)
    {
        return DB::table('commercial_invoices as c')->join('shipments as s', 's.id', '=', 'c.shipment_id')
            ->leftJoin('exp_forms as e', fn ($j) => $j->on('e.commercial_invoice_id', '=', 'c.id')->whereNull('e.deleted_at'))
            ->leftJoin('users as b', 'b.id', '=', 'c.buyer_id')
            ->whereNull('c.deleted_at')->where('c.stage', 'final')->where('s.stage', 'shipped')
            ->orderByRaw('e.repatriation_due_on is null, e.repatriation_due_on')->limit($limit)
            ->get(['c.id', 'c.code', 'c.total', 'c.currency_id', 'c.lc_id', 'c.sales_contract_id', 'c.shipment_id', 's.bl_date', 'b.code as buyer', 'e.repatriation_due_on', 'e.exp_no'])
            ->map(function ($c) {
                $c->settled = self::settledOnCi((int) $c->id);
                $c->open = round((float) $c->total - $c->settled, 4);

                return $c;
            })->filter(fn ($c) => $c->open > 0.005)->values();
    }

    /* ------------------------------------------------------------------ */
    /*  Factory payables on the pass-through path (D04)                     */
    /* ------------------------------------------------------------------ */

    /** The factory's price of what has shipped of an order from that factory. */
    public static function factoryValue(int $orderId, int $factoryId): float
    {
        $sum = 0.0;
        foreach (DB::table('order_details')->whereNull('deleted_at')->where('order_id', $orderId)->where('factory_id', $factoryId)->get() as $line) {
            $sum += Export::shippedQty((int) $line->id, null, true) * (float) $line->factory_price;
        }

        return round($sum, 4);
    }

    public static function payablesFor(int $orderId, int $factoryId, ?int $except = null): float
    {
        return round((float) DB::table('factory_payables')->whereNull('deleted_at')->where('order_id', $orderId)->where('factory_id', $factoryId)
            ->where('status', '!=', 'Inactive')->when($except, fn ($q) => $q->where('id', '!=', $except))->sum('amount'), 4);
    }

    /** Paid directly, paid out of export money and set off by debit notes on a factory payable (before claim deductions). */
    private static function payableRaw(object $p, ?int $exceptDistribution = null, ?int $exceptNote = null): array
    {
        $fromExport = (float) DB::table('realization_distributions as x')->join('realizations as z', 'z.id', '=', 'x.realization_id')
            ->whereNull('z.deleted_at')->where('x.head', 'factory')->where('x.factory_payable_id', $p->id)
            ->when($exceptDistribution, fn ($q) => $q->where('x.id', '!=', $exceptDistribution))->sum('x.amount');
        $notes = (float) DB::table('credit_debit_notes')->whereNull('deleted_at')->where('note_type', 'debit')->where('factory_payable_id', $p->id)
            ->when($exceptNote, fn ($q) => $q->where('id', '!=', $exceptNote))->sum('amount');

        return ['paid' => round((float) $p->paid_amount, 4), 'export' => round($fromExport, 4), 'notes' => round($notes, 4),
            'open' => round((float) $p->amount - (float) $p->paid_amount - $fromExport - $notes, 4)];
    }

    /** Claim recoveries taken by deducting from what we owe the factory on an order. */
    public static function deducted(int $orderId, int $factoryId, ?int $exceptRecovery = null): float
    {
        return round((float) DB::table('factory_recoveries as r')->join('buyer_claims as c', 'c.id', '=', 'r.buyer_claim_id')
            ->whereNull('r.deleted_at')->whereNull('c.deleted_at')->where('r.status', '!=', 'Inactive')->where('r.method', 'payable')
            ->where('c.order_id', $orderId)->where('r.factory_id', $factoryId)
            ->when($exceptRecovery, fn ($q) => $q->where('r.id', '!=', $exceptRecovery))->sum('r.amount'), 4);
    }

    /** Owed to the factory on an order before claim deductions (all its open payables). */
    public static function payableRoom(int $orderId, int $factoryId): float
    {
        $sum = 0.0;
        foreach (DB::table('factory_payables')->whereNull('deleted_at')->where('status', '!=', 'Inactive')->where('order_id', $orderId)->where('factory_id', $factoryId)->get() as $p) {
            $sum += max(0, self::payableRaw($p)['open']);
        }

        return round($sum, 4);
    }

    /**
     * Settled on a factory payable: paid directly, paid out of export money, set off by a debit note, or a claim
     * recovery deducted from the factory's payment. Deductions on an order go to its payables oldest first.
     */
    public static function payableSettled(object $p, ?int $exceptDistribution = null, ?int $exceptNote = null): array
    {
        $raw = self::payableRaw($p, $exceptDistribution, $exceptNote);
        $raw['recovered'] = 0.0;
        if (($p->status ?? 'Active') !== 'Inactive' && $p->order_id && $p->factory_id) {
            $left = self::deducted((int) $p->order_id, (int) $p->factory_id);
            foreach (DB::table('factory_payables')->whereNull('deleted_at')->where('status', '!=', 'Inactive')->where('order_id', $p->order_id)
                ->where('factory_id', $p->factory_id)->orderBy('id')->get() as $other) {
                if ($left <= 0.005) {
                    break;
                }
                $open = (int) $other->id === (int) $p->id ? $raw['open'] : self::payableRaw($other)['open'];
                $take = min(max(0, $open), $left);
                if ((int) $other->id === (int) $p->id) {
                    $raw['recovered'] = round($take, 4);
                    break;
                }
                $left -= $take;
            }
        }
        $raw['open'] = round($raw['open'] - $raw['recovered'], 4);

        return $raw;
    }

    /* ------------------------------------------------------------------ */
    /*  Buyer claims                                                        */
    /* ------------------------------------------------------------------ */

    public static function claim($id): ?object
    {
        return is_numeric($id) ? DB::table('buyer_claims')->whereNull('deleted_at')->where('id', $id)->first() : null;
    }

    public static function claimLinesTotal(int $claimId, ?int $except = null): float
    {
        return round((float) DB::table('claim_lines')->where('buyer_claim_id', $claimId)->when($except, fn ($q) => $q->where('id', '!=', $except))->sum('amount'), 4);
    }

    public static function recovered(int $claimId, ?int $except = null): float
    {
        return round((float) DB::table('factory_recoveries')->whereNull('deleted_at')->where('buyer_claim_id', $claimId)
            ->where('status', '!=', 'Inactive')->when($except, fn ($q) => $q->where('id', '!=', $except))->sum('amount'), 4);
    }

    public static function claimCredited(int $claimId, ?int $except = null): float
    {
        return round((float) DB::table('credit_debit_notes')->whereNull('deleted_at')->where('note_type', 'credit')
            ->where('buyer_claim_id', $claimId)->when($except, fn ($q) => $q->where('id', '!=', $except))->sum('amount'), 4);
    }

    /** The factories that made the order's lines. */
    public static function orderFactories(?int $orderId): array
    {
        return $orderId ? DB::table('order_details')->whereNull('deleted_at')->where('order_id', $orderId)->whereNotNull('factory_id')
            ->distinct()->pluck('factory_id')->map(fn ($v) => (int) $v)->all() : [];
    }
}
