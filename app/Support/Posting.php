<?php

namespace App\Support;

use App\Lib\ChartOfAccounts;
use App\Lib\FinancialYears;
use App\Lib\Journal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Automatic posting of the export side to the old double-entry journal (design 7.13, plan step S47).
 *
 * Each record of the new modules owns one or more sources (for example a factory payable owns the payable itself
 * and its direct payment). A source's entry is a list of legs; each leg is one event of Finance::EVENTS for one
 * amount in taka, and the event's posting rule names the ledger debited and the ledger credited. A blank side of a
 * rule is filled from the record: its bank account, the ledger being settled, or the account money moves to.
 *
 * App\Lib\Journal keeps its one rule (debits equal credits) and its life cycle: an entry is restated when its
 * record changes, reversed when the record is deleted, and refused in a closed year or a locked month. A record
 * whose rule is missing posts nothing and shows on the Finance Desk instead of posting half an entry.
 *
 * D05: under the default rule (income on receipt) a commission invoice is only a memo and posts nothing; the
 * receipt, or the commission kept out of pass-through export money, is the income. Under the IFRS 15 setting the
 * invoice books the income at shipment and the receipt settles it, with any rate change as exchange gain or loss.
 */
class Posting
{
    /** source => [model class, builder method]. */
    public const SOURCES = [
        'erp.ci' => [\App\Models\Commercial\CommercialInvoice::class, 'ci'],
        'erp.fp' => [\App\Models\Realization\FactoryPayable::class, 'fp'],
        'erp.fp.paid' => [\App\Models\Realization\FactoryPayable::class, 'fpPaid'],
        'erp.cmi' => [\App\Models\Realization\CommissionInvoice::class, 'cmi'],
        'erp.cmr' => [\App\Models\Realization\CommissionReceipt::class, 'cmr'],
        'erp.rlz' => [\App\Models\Realization\Realization::class, 'rlz'],
        'erp.rdist' => [\App\Models\Realization\RealizationDistribution::class, 'rdist'],
        'erp.note' => [\App\Models\Claim\CreditDebitNote::class, 'note'],
        'erp.recovery' => [\App\Models\Claim\FactoryRecovery::class, 'recovery'],
        'erp.freight' => [\App\Models\Logistics\FreightBill::class, 'freight'],
        'erp.freight.paid' => [\App\Models\Logistics\FreightBill::class, 'freightPaid'],
        'erp.btb' => [\App\Models\Lc\BtbAcceptance::class, 'btb'],
        'erp.btb.paid' => [\App\Models\Lc\BtbAcceptance::class, 'btbPaid'],
        'erp.pc' => [\App\Models\Lc\ExportLoan::class, 'pc'],
        'erp.fxr' => [\App\Models\Finance\FxRevaluation::class, 'fxr'],
        'erp.fxr.back' => [\App\Models\Finance\FxRevaluation::class, 'fxrBack'],
    ];

    /** What each source is called on screen. */
    public const SOURCE_LABELS = [
        'erp.ci' => 'Commercial invoice', 'erp.fp' => 'Factory payable', 'erp.fp.paid' => 'Factory paid directly',
        'erp.cmi' => 'Commission invoice', 'erp.cmr' => 'Commission received', 'erp.rlz' => 'Export money received',
        'erp.rdist' => 'Export money shared out', 'erp.note' => 'Credit / debit note', 'erp.recovery' => 'Factory recovery',
        'erp.freight' => 'Freight bill', 'erp.freight.paid' => 'Freight bill paid', 'erp.btb' => 'BTB bill accepted',
        'erp.btb.paid' => 'BTB bill paid', 'erp.pc' => 'Packing credit / EDF', 'erp.fxr' => 'FX revaluation', 'erp.fxr.back' => 'FX revaluation reversed',
    ];

    /** Records that change another record's entry: class => [table, foreign key, source] of the dependants. */
    public const DEPENDANTS = [
        \App\Models\Commercial\CommercialInvoice::class => [['realizations', 'commercial_invoice_id', 'erp.rlz']],
        \App\Models\Realization\Realization::class => [['realization_distributions', 'realization_id', 'erp.rdist']],
        \App\Models\Realization\FactoryPayable::class => [['realization_distributions', 'factory_payable_id', 'erp.rdist']],
        \App\Models\Lc\ExportLoan::class => [['realization_distributions', 'export_loan_id', 'erp.rdist']],
        \App\Models\Lc\BtbAcceptance::class => [['realization_distributions', 'btb_acceptance_id', 'erp.rdist']],
        \App\Models\Realization\CommissionInvoice::class => [['realization_distributions', 'commission_invoice_id', 'erp.rdist']],
    ];

    private static bool $booted = false;

    /** Hooks the posting onto the models; called once from the service provider. */
    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;
        foreach (array_unique(array_column(self::SOURCES, 0)) as $class) {
            if (! class_exists($class)) {
                continue;
            }
            $class::saving(fn (Model $m) => self::assertPostable($m));
            $class::saved(function (Model $m) {
                self::sync($m);
                self::syncDependants($m);
            });
            $class::deleting(fn (Model $m) => self::assertRemovable($m));
            $class::deleted(function (Model $m) {
                foreach (self::sourcesFor($m) as $source => $method) {
                    Journal::remove($source, $m->getKey());
                }
                self::syncDependants($m);
            });
        }
        // An allocation changes its receipt's entry (IFRS 15 setting); a BTB LC's rate changes its bills.
        foreach ([\App\Models\Realization\CommissionReceiptAllocation::class => ['commission_receipts', 'commission_receipt_id', 'erp.cmr', true],
            \App\Models\Lc\BtbLc::class => ['btb_acceptances', 'btb_lc_id', 'erp.btb', false]] as $class => $dep) {
            if (! class_exists($class)) {
                continue;
            }
            $again = function (Model $m) use ($dep) {
                [$table, $fk, $source, $parent] = $dep;
                $ids = $parent ? [$m->{$fk}] : DB::table($table)->where($fk, $m->getKey())->pluck('id')->all();
                self::resync($source, array_filter($ids));
                if (! $parent) {
                    self::resync('erp.btb.paid', $ids);
                }
            };
            $class::saved($again);
            $class::deleted($again);
        }
    }

    public static function sourcesFor(Model $row): array
    {
        $out = [];
        foreach (self::SOURCES as $source => [$class, $method]) {
            if ($row instanceof $class) {
                $out[$source] = $method;
            }
        }

        return $out;
    }

    // ------------------------------------------------------------------ life cycle

    /** Refuse a save that would post into, or move an entry out of, a closed year or a locked month. */
    public static function assertPostable(Model $row): void
    {
        if (! Journal::installed() || Journal::isMuted()) {
            return;
        }
        foreach (self::sourcesFor($row) as $source => $method) {
            $spec = self::build($source, $row);
            if ($spec['problems']) {
                continue;
            }
            $id = $row->exists ? $row->getKey() : null;
            if (! Journal::wouldChange($source, $id, $spec)) {
                continue;
            }
            if ($id && ($entry = Journal::liveFor($source, $id))) {
                FinancialYears::guard($entry->date->format('Y-m-d'), self::dateField($source));
            }
            if ($spec['lines']) {
                FinancialYears::guard($spec['date'], self::dateField($source));
            }
        }
    }

    public static function assertRemovable(Model $row): void
    {
        if (! Journal::installed() || Journal::isMuted()) {
            return;
        }
        foreach (array_keys(self::sourcesFor($row)) as $source) {
            if ($entry = Journal::liveFor($source, $row->getKey())) {
                FinancialYears::guard($entry->date->format('Y-m-d'), self::dateField($source));
            }
        }
    }

    /** Post or restate every entry this record owns. A record with a missing rule keeps what it had. */
    public static function sync(Model $row): void
    {
        if (! Journal::installed() || Journal::isMuted()) {
            return;
        }
        foreach (self::sourcesFor($row) as $source => $method) {
            $spec = self::build($source, $row);
            if ($spec['problems']) {
                continue;
            }
            Journal::post($source, $row->getKey(), ['date' => $spec['date'], 'narration' => $spec['narration'], 'lines' => $spec['lines']]);
        }
    }

    public static function syncDependants(Model $row): void
    {
        foreach (self::DEPENDANTS[get_class($row)] ?? [] as [$table, $fk, $source]) {
            self::resync($source, DB::table($table)->where($fk, $row->getKey())->pluck('id')->all());
        }
        if ($row instanceof \App\Models\Realization\RealizationDistribution) {
            if ($row->btb_acceptance_id) {
                self::resync('erp.btb.paid', [$row->btb_acceptance_id]);
            }
        }
    }

    public static function resync(string $source, array $ids): void
    {
        [$class] = self::SOURCES[$source];
        foreach (array_unique(array_filter($ids)) as $id) {
            $row = $class::find($id);
            if (! $row) {
                continue;
            }
            $spec = self::build($source, $row);
            if (! $spec['problems']) {
                Journal::post($source, $row->getKey(), ['date' => $spec['date'], 'narration' => $spec['narration'], 'lines' => $spec['lines']]);
            }
        }
    }

    /**
     * Re-post every record of every source, for a changed rule or setting. An entry in a closed year or a locked
     * month is left as it stands and counted as refused. Returns ['posted' => n, 'refused' => [...], 'problems' => n].
     */
    public static function rebuild(): array
    {
        Finance::forget();
        $out = ['posted' => 0, 'cleared' => 0, 'refused' => [], 'problems' => 0];
        foreach (self::SOURCES as $source => [$class, $method]) {
            if (! class_exists($class)) {
                continue;
            }
            $class::query()->orderBy('id')->chunk(200, function ($rows) use ($source, &$out) {
                foreach ($rows as $row) {
                    $spec = self::build($source, $row);
                    if ($spec['problems']) {
                        $out['problems']++;

                        continue;
                    }
                    try {
                        $had = (bool) Journal::liveFor($source, $row->getKey());
                        Journal::post($source, $row->getKey(), ['date' => $spec['date'], 'narration' => $spec['narration'], 'lines' => $spec['lines']]);
                        $spec['lines'] ? $out['posted']++ : ($had ? $out['cleared']++ : null);
                    } catch (\Illuminate\Validation\ValidationException $e) {
                        $out['refused'][] = __(self::SOURCE_LABELS[$source]).' '.($row->code ?? $row->bill_no ?? '#'.$row->getKey()).': '.collect($e->errors())->flatten()->first();
                    }
                }
            });
        }

        return $out;
    }

    /** Old orders' sales entries, again, after the order-sales setting changed. */
    public static function rebuildOrders(): array
    {
        $out = ['posted' => 0, 'refused' => []];
        \App\Models\Order\Order::query()->orderBy('id')->chunk(200, function ($rows) use (&$out) {
            foreach ($rows as $order) {
                foreach (['order.invoice' => 'orderInvoice', 'order.cogs' => 'orderCost'] as $source => $method) {
                    $spec = \App\Lib\DocumentJournal::$method($order);
                    try {
                        $entry = Journal::post($source, $order->getKey(), ['date' => $spec['date'] ?? null, 'narration' => $spec['narration'] ?? null, 'lines' => $spec['lines'] ?? []]);
                        $out['posted'] += $entry ? 1 : 0;
                    } catch (\Illuminate\Validation\ValidationException $e) {
                        $out['refused'][] = ($order->oid ?: '#'.$order->id).': '.collect($e->errors())->flatten()->first();
                    }
                }
            }
        });

        return $out;
    }

    /**
     * Records that should post but do not: a missing or half-set rule, no bank account, or an entry that differs
     * from what the record says now (a rule changed since). For the Finance Desk.
     */
    public static function problems(int $limit = 50): array
    {
        $out = [];
        foreach (self::SOURCES as $source => [$class, $method]) {
            if (! class_exists($class)) {
                continue;
            }
            foreach ($class::query()->orderByDesc('id')->limit(300)->get() as $row) {
                $spec = self::build($source, $row);
                $entry = Journal::liveFor($source, $row->getKey());
                $reason = null;
                if ($spec['problems']) {
                    $reason = implode(' ', array_unique($spec['problems']));
                } elseif ($spec['lines'] && ! $entry) {
                    $reason = __('Not posted yet.');
                } elseif ($spec['lines'] && Journal::wouldChange($source, $row->getKey(), $spec)) {
                    $reason = __('The entry differs from the rules now; post again to restate it.');
                } elseif (! $spec['lines'] && $entry) {
                    $reason = __('An entry stands, but the record no longer posts; post again to clear it.');
                }
                if ($reason) {
                    $out[] = (object) ['source' => $source, 'label' => __(self::SOURCE_LABELS[$source]), 'id' => $row->getKey(),
                        'ref' => $row->code ?? $row->bill_no ?? ('#'.$row->getKey()), 'date' => $spec['date'], 'reason' => $reason];
                    if (count($out) >= $limit) {
                        return $out;
                    }
                }
            }
        }

        return $out;
    }

    private static function dateField(string $source): string
    {
        return match ($source) {
            'erp.ci' => 'ci_date', 'erp.cmi' => 'invoice_on', 'erp.cmr' => 'received_on', 'erp.rlz', 'erp.rdist' => 'value_on',
            'erp.note' => 'issued_on', 'erp.recovery' => 'recovered_on', 'erp.freight' => 'bill_on', 'erp.freight.paid', 'erp.fp.paid' => 'paid_on',
            'erp.btb' => 'accepted_on', 'erp.btb.paid' => 'paid_on', 'erp.pc' => 'disbursed_on', 'erp.fxr', 'erp.fxr.back' => 'revalued_on', default => 'date',
        };
    }

    // ------------------------------------------------------------------ building

    /** ['date', 'narration', 'lines', 'problems'] for one source of one record. */
    public static function build(string $source, Model $row): array
    {
        $method = self::SOURCES[$source][1];
        $spec = self::$method($row) + ['date' => null, 'narration' => null, 'legs' => [], 'problems' => []];
        $spec['date'] = $spec['date'] ? substr((string) $spec['date'], 0, 10) : now()->format('Y-m-d');
        [$lines, $problems] = self::lines($spec['legs']);

        // The record's own problem (a missing bank account) says it best; the rule's echo of it adds nothing.
        $problems = $spec['problems'] ?: $problems;

        return ['date' => $spec['date'], 'narration' => $spec['narration'], 'lines' => $problems ? [] : $lines,
            'problems' => array_values(array_unique($problems)), 'legs' => $spec['legs']];
    }

    /** Turns legs into journal lines through the rules. */
    private static function lines(array $legs): array
    {
        $lines = [];
        $problems = [];
        $base = Finance::baseCurrencyId();
        foreach ($legs as $leg) {
            $amount = round((float) $leg['amount'], 2);
            if (abs($amount) < 0.005) {
                continue;
            }
            $rule = Finance::rule($leg['event'], $leg['model'] ?? null, $leg['path'] ?? null);
            if (! $rule) {
                $problems[] = __('No posting rule for ":e".', ['e' => Finance::eventLabel($leg['event'])]);

                continue;
            }
            $sides = [];
            foreach (['debit' => $rule->debit_ledger_id, 'credit' => $rule->credit_ledger_id] as $side => $ledger) {
                if (! $ledger) {
                    $from = Finance::blankSide($leg['event'], $side);
                    $ledger = $from ? ($leg[$from] ?? null) : null;
                    if (! $ledger) {
                        $problems[] = match ($from) {
                            Finance::FROM_BANK => __('Choose the bank account (it has no ledger).'),
                            Finance::FROM_TARGET => __('Choose the account the money goes to.'),
                            default => __('The rule for ":e" has no :s ledger.', ['e' => Finance::eventLabel($leg['event']), 's' => __($side)]),
                        };

                        continue 2;
                    }
                }
                $sides[$side] = (int) $ledger;
            }
            if (! empty($leg['swap'])) {
                // A reversal: the same rule, sides exchanged.
                $sides = ['debit' => $sides['credit'], 'credit' => $sides['debit']];
            }
            $common = ['party_type' => $leg['party'][0] ?? null, 'party_id' => $leg['party'][1] ?? null, 'note' => Finance::eventLabel($leg['event']),
                'order_id' => $leg['order'] ?? null];
            foreach (['debit', 'credit'] as $side) {
                // One side may be kept in another currency: a taka loan repaid out of dollars stays a taka loan.
                $currency = array_key_exists($side.'_currency', $leg) ? $leg[$side.'_currency'] : ($leg['currency'] ?? null);
                $currency = $currency && (int) $currency !== $base ? (int) $currency : null;
                $line = ['account' => $sides[$side], $side => $amount] + $common;
                if ($currency) {
                    $line += ['currency_id' => $currency, 'exchange_rate' => (float) ($leg[$side.'_rate'] ?? $leg['rate'] ?? 1),
                        'fc_'.$side => round((float) ($leg[$side.'_fc'] ?? $leg['fc'] ?? 0), 4)];
                }
                $lines[] = $line;
            }
        }

        return [$lines, $problems];
    }

    /** A leg: one event, an amount in foreign currency and its rate. */
    private static function leg(string $event, float $fc, float $rate, array $ctx, array $extra = []): array
    {
        return ['event' => $event, 'amount' => round($fc * $rate, 2), 'fc' => $fc, 'rate' => $rate] + $extra + $ctx;
    }

    /**
     * The exchange difference when a foreign amount booked at one rate is settled at another.
     * An asset settled at a higher rate gains; a liability settled at a higher rate loses.
     */
    private static function fxLeg(float $fc, float $payRate, float $bookRate, bool $liability, ?int $settled, array $ctx, string $prefix = 'fx'): ?array
    {
        $diff = round($fc * ($payRate - $bookRate), 2);
        if (abs($diff) < 0.005) {
            return null;
        }
        $gain = $liability ? $diff < 0 : $diff > 0;

        return ['event' => $prefix.($gain ? '_gain' : '_loss'), 'amount' => abs($diff), 'fc' => 0, 'rate' => $payRate, 'settled' => $settled] + $ctx;
    }

    private static function active(Model $row): bool
    {
        return ($row->status ?? 'Active') === 'Active' && ! ($row->deleted_at ?? null);
    }

    /** The ledger behind a bank account; an account not yet in the chart is filed under Cash & Bank first. */
    public static function bankLedger($accountId): ?int
    {
        if (! $accountId) {
            return null;
        }
        $id = DB::table('accounts')->where('id', $accountId)->value('ledger_account_id');
        if (! $id && DB::table('accounts')->where('id', $accountId)->exists()) {
            ChartOfAccounts::linkAccounts();
            $id = DB::table('accounts')->where('id', $accountId)->value('ledger_account_id');
        }

        return $id ? (int) $id : null;
    }

    /** Business model and money path of an order; the path matters only for the buying-house model. */
    private static function orderCtx($orderId): array
    {
        $o = $orderId ? DB::table('orders')->where('id', $orderId)->first(['id', 'business_model', 'money_path']) : null;
        $model = $o?->business_model ?: 'agency';

        return ['model' => $model, 'path' => $model === 'agency' ? ($o?->money_path ?: 'pass_through') : 'any', 'order' => $o?->id];
    }

    /** The first order a shipment carries: freight is charged to it in the order's profit. */
    private static function shipmentOrderId($shipmentId): ?int
    {
        return $shipmentId ? ((int) DB::table('shipment_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')
            ->where('l.shipment_id', $shipmentId)->orderBy('l.id')->value('d.order_id') ?: null) : null;
    }

    private static function ciOrderId($ciId): ?int
    {
        if (! $ciId) {
            return null;
        }
        $shipment = DB::table('commercial_invoices')->where('id', $ciId)->value('shipment_id');

        return $shipment ? (int) DB::table('shipment_lines as l')->join('order_details as d', 'd.id', '=', 'l.order_detail_id')
            ->where('l.shipment_id', $shipment)->orderBy('l.id')->value('d.order_id') ?: null : null;
    }

    private static function policy(): string
    {
        return Income::setting('commission.income_policy', 'on_receipt');
    }

    private static function rateOf($row): float
    {
        return (float) ($row->exchange_rate ?: 1) ?: 1.0;
    }

    // ------------------------------------------------------------------ the records

    /** A final commercial invoice: the export bill the buyer owes (direct: export sales; pass-through: buyer money held). */
    private static function ci(Model $ci): array
    {
        if (! self::active($ci) || $ci->stage !== 'final') {
            return [];
        }
        $ctx = self::orderCtx(self::ciOrderId($ci->id)) + ['party' => ['buyer', $ci->buyer_id], 'currency' => $ci->currency_id];
        if ($ctx['model'] === 'agency' && $ctx['path'] === 'commission_only') {
            return []; // The buyer pays the factory; nothing of ours moves (D04).
        }

        return ['date' => $ci->ci_date, 'narration' => 'Commercial invoice '.$ci->code,
            'legs' => [self::leg('export_invoice', (float) $ci->total, self::rateOf($ci), $ctx)]];
    }

    /** What we owe a factory out of the buyer's money on a pass-through order. */
    private static function fp(Model $p): array
    {
        if (! self::active($p)) {
            return [];
        }
        $ctx = self::orderCtx($p->order_id) + ['party' => ['factory', $p->factory_id], 'currency' => $p->currency_id];
        $date = $p->realization_id ? DB::table('realizations')->where('id', $p->realization_id)->value('value_on') : null;

        return ['date' => $date ?: ($p->created_at ?? now()), 'narration' => 'Factory payable '.$p->code,
            'legs' => [self::leg('factory_payable', (float) $p->amount, self::rateOf($p), $ctx)]];
    }

    /** Paid to the factory directly, outside export money. */
    private static function fpPaid(Model $p): array
    {
        if (! self::active($p) || (float) $p->paid_amount <= 0) {
            return [];
        }
        $ctx = self::orderCtx($p->order_id) + ['party' => ['factory', $p->factory_id], 'currency' => $p->currency_id, 'bank' => self::bankLedger($p->account_id)];

        return ['date' => $p->paid_on, 'narration' => 'Factory paid '.$p->code,
            'legs' => [self::leg('factory_paid', (float) $p->paid_amount, self::rateOf($p), $ctx)],
            'problems' => $p->account_id ? [] : [__('Choose the bank account the factory was paid from.')]];
    }

    /** A commission invoice books income only under the IFRS 15 setting; otherwise it is a memo (D05). */
    private static function cmi(Model $i): array
    {
        if (! self::active($i) || self::policy() !== 'at_shipment') {
            return [];
        }
        $ctx = self::orderCtx($i->order_id) + ['party' => [self::payerType($i->payer_id), $i->payer_id], 'currency' => $i->currency_id];

        return ['date' => $i->invoice_on, 'narration' => 'Commission invoice '.$i->code,
            'legs' => [self::leg('commission_accrual', (float) $i->amount, self::rateOf($i), $ctx)]];
    }

    /** Commission money received: income now (D05), or settling invoices already booked (IFRS 15 setting). */
    private static function cmr(Model $r): array
    {
        if (! self::active($r)) {
            return [];
        }
        $rate = self::rateOf($r);
        $amount = (float) $r->amount;
        $charges = (float) $r->bank_charges;
        $ctx = ['party' => [self::payerType($r->payer_id), $r->payer_id], 'currency' => $r->currency_id, 'bank' => self::bankLedger($r->account_id)];
        $problems = $r->account_id ? [] : [__('Choose the bank account the commission came to.')];
        $legs = [];
        if (self::policy() === 'at_shipment') {
            $settled = Finance::rule('commission_collected')?->credit_ledger_id;
            $legs[] = self::leg('commission_collected', $amount - $charges, $rate, $ctx);
            $legs[] = self::leg('bank_charges', $charges, $rate, $ctx + ['settled' => $settled]);
            foreach (DB::table('commission_receipt_allocations as a')->join('commission_invoices as i', 'i.id', '=', 'a.commission_invoice_id')
                ->where('a.commission_receipt_id', $r->id)->get(['a.amount', 'i.exchange_rate']) as $a) {
                if ($fx = self::fxLeg((float) $a->amount, $rate, (float) $a->exchange_rate ?: $rate, false, $settled, $ctx)) {
                    $legs[] = $fx;
                }
            }
        } else {
            $settled = Finance::rule('commission_received')?->credit_ledger_id;
            $legs[] = self::leg('commission_received', $amount - $charges, $rate, $ctx);
            $legs[] = self::leg('bank_charges', $charges, $rate, $ctx + ['settled' => $settled]);
        }

        return ['date' => $r->received_on, 'narration' => 'Commission received '.$r->code, 'legs' => $legs, 'problems' => $problems];
    }

    /** Export money received against a commercial invoice, with charges, short and the exchange difference. */
    private static function rlz(Model $z): array
    {
        if (! self::active($z)) {
            return [];
        }
        $ci = DB::table('commercial_invoices')->where('id', $z->commercial_invoice_id)->first();
        if (! $ci) {
            return [];
        }
        $ctx = self::orderCtx(self::ciOrderId($ci->id));
        if ($ctx['model'] === 'agency' && $ctx['path'] === 'commission_only') {
            return [];
        }
        $ctx += ['party' => ['buyer', $ci->buyer_id], 'currency' => $z->currency_id, 'bank' => self::bankLedger($z->account_id)];
        $rate = self::rateOf($z);
        $book = (float) ($ci->exchange_rate ?: $rate);
        $realized = (float) $z->realized_amount;
        $charges = (float) $z->bank_charges;
        $settled = Finance::rule('export_realized', $ctx['model'], $ctx['path'])?->credit_ledger_id;
        $legs = [
            self::leg('export_realized', $realized - $charges, $rate, $ctx),
            self::leg('bank_charges', $charges, $rate, $ctx + ['settled' => $settled]),
            self::leg('export_short', (float) $z->short_amount, $book, $ctx),
        ];
        if ($fx = self::fxLeg($realized, $rate, $book, false, $settled, $ctx)) {
            $legs[] = $fx;
        }

        return ['date' => $z->value_on, 'narration' => 'Export money received '.$z->code.' on '.$ci->code, 'legs' => $legs,
            'problems' => $z->account_id ? [] : [__('Choose the account the export money came to.')]];
    }

    /** One share of export money: where it went and what it settled. */
    private static function rdist(Model $d): array
    {
        $z = DB::table('realizations')->where('id', $d->realization_id)->first();
        if (! $z || $z->deleted_at || $z->status !== 'Active') {
            return [];
        }
        $rate = (float) ($z->exchange_rate ?: 1) ?: 1.0;
        $amount = (float) $d->amount;
        $ctx = self::orderCtx(self::ciOrderId($z->commercial_invoice_id)) + ['currency' => $z->currency_id, 'bank' => self::bankLedger($z->account_id)];
        $base = ['date' => $z->value_on, 'narration' => 'Export money '.$z->code.': '.__(Income::DIST_HEADS[$d->head ?? ''] ?? $d->head)];
        $problems = $z->account_id ? [] : [__('Choose the account the export money came to.')];
        $legs = [];
        switch ($d->head) {
            case 'factory':
                $p = $d->factory_payable_id ? DB::table('factory_payables')->where('id', $d->factory_payable_id)->first() : null;
                $ctx['party'] = ['factory', $p?->factory_id];
                $settled = Finance::rule('dist_factory', $ctx['model'], $ctx['path'])?->debit_ledger_id;
                $legs[] = self::leg('dist_factory', $amount, $rate, $ctx);
                if ($p && (int) $p->currency_id === (int) $z->currency_id && ($fx = self::fxLeg($amount, $rate, (float) $p->exchange_rate ?: $rate, true, $settled, $ctx))) {
                    $legs[] = $fx;
                }
                break;
            case 'btb':
            case 'pc':
                $event = $d->head === 'btb' ? 'dist_btb' : 'dist_pc';
                $debt = Income::refDebt($d->head, $d->head === 'btb' ? $d->btb_acceptance_id : $d->export_loan_id);
                $settled = Finance::rule($event, $ctx['model'], $ctx['path'])?->debit_ledger_id;
                $leg = self::leg($event, $amount, $rate, $ctx);
                if ($debt && $debt['currency_id'] !== (int) $z->currency_id) {
                    // The debt keeps its own currency in the ledger; the bank side stays in the money's currency.
                    $leg += ['debit_currency' => $debt['currency_id'], 'debit_fc' => Income::toDebt($amount, $z, $debt), 'debit_rate' => $debt['rate']];
                }
                $legs[] = $leg;
                // A debt in the same foreign currency was booked at its own rate; a taka debt has no difference.
                if ($debt && $debt['currency_id'] === (int) $z->currency_id && $debt['currency_id'] !== Finance::baseCurrencyId()
                    && ($fx = self::fxLeg($amount, $rate, $debt['rate'], true, $settled, $ctx))) {
                    $legs[] = $fx;
                }
                break;
            case 'margin':
                $legs[] = self::leg('dist_margin', $amount, $rate, $ctx);
                break;
            case 'ait':
                $legs[] = self::leg('dist_ait', $amount, $rate, $ctx);
                break;
            case 'erq':
                $legs[] = self::leg('dist_erq', $amount, $rate, $ctx + ['target' => self::bankLedger($d->account_id)]);
                break;
            case 'commission':
                // Kept out of the buyer's money: income now under D05; under IFRS 15 it was booked at shipment.
                if (self::policy() === 'on_receipt') {
                    $legs[] = self::leg('commission_kept', $amount, $rate, $ctx);
                }
                break;
            default:
                // 'own' stays in the account and 'fx' is booked on the receipt itself: nothing to post.
        }

        return $base + ['legs' => $legs, 'problems' => $legs ? $problems : []];
    }

    /** A credit note to the buyer, or a debit note to a factory. */
    private static function note(Model $n): array
    {
        if (! self::active($n)) {
            return [];
        }
        $rate = self::rateOf($n);
        $orderId = $n->buyer_claim_id ? DB::table('buyer_claims')->where('id', $n->buyer_claim_id)->value('order_id')
            : ($n->commission_invoice_id ? DB::table('commission_invoices')->where('id', $n->commission_invoice_id)->value('order_id')
                : ($n->factory_payable_id ? DB::table('factory_payables')->where('id', $n->factory_payable_id)->value('order_id') : null));
        $ctx = self::orderCtx($orderId) + ['party' => [self::payerType($n->party_id), $n->party_id], 'currency' => $n->currency_id];
        $base = ['date' => $n->issued_on, 'narration' => ($n->note_type === 'debit' ? 'Debit note ' : 'Credit note ').$n->code];
        if ($n->note_type === 'debit') {
            $event = $n->factory_payable_id ? 'recovery_payable' : 'factory_debit_note';

            return $base + ['legs' => [self::leg($event, (float) $n->amount, $rate, $ctx)]];
        }
        if ($n->commission_invoice_id) {
            // A memo invoice (D05 default) was never income, so crediting it moves nothing.
            return self::policy() === 'at_shipment' ? $base + ['legs' => [self::leg('commission_credit_note', (float) $n->amount, $rate, $ctx)]] : [];
        }
        if ($ctx['model'] === 'agency' && $ctx['path'] === 'commission_only') {
            return []; // No export bill of ours to reduce; credit the commission invoice instead.
        }

        return $base + ['legs' => [self::leg('claim_credit_note', (float) $n->amount, $rate, $ctx)]];
    }

    /** The factory's share of a claim: cut from its payable, or paid in money. A debit note posts on its own. */
    private static function recovery(Model $r): array
    {
        if (! self::active($r) || $r->method === 'debit_note') {
            return [];
        }
        $orderId = DB::table('buyer_claims')->where('id', $r->buyer_claim_id)->value('order_id');
        $ctx = self::orderCtx($orderId) + ['party' => ['factory', $r->factory_id], 'currency' => $r->currency_id, 'bank' => self::bankLedger($r->account_id ?? null)];
        $cash = $r->method === 'cash';

        return ['date' => $r->recovered_on, 'narration' => 'Claim recovered from the factory',
            'legs' => [self::leg($cash ? 'recovery_cash' : 'recovery_payable', (float) $r->amount, self::rateOf($r), $ctx)],
            'problems' => $cash && ! ($r->account_id ?? null) ? [__('Choose the bank account the factory paid into.')] : []];
    }

    private static function freight(Model $b): array
    {
        if (! self::active($b)) {
            return [];
        }
        $ctx = ['party' => ['vendor', $b->vendor_id], 'currency' => $b->currency_id, 'order' => self::shipmentOrderId($b->shipment_id)];

        return ['date' => $b->bill_on, 'narration' => 'Freight bill '.$b->bill_no, 'legs' => [self::leg('freight_bill', (float) $b->amount, self::rateOf($b), $ctx)]];
    }

    private static function freightPaid(Model $b): array
    {
        if (! self::active($b) || (float) $b->paid_amount <= 0) {
            return [];
        }
        $ctx = ['party' => ['vendor', $b->vendor_id], 'currency' => $b->currency_id, 'bank' => self::bankLedger($b->account_id ?? null)];

        return ['date' => $b->paid_on ?? $b->bill_on, 'narration' => 'Freight bill paid '.$b->bill_no,
            'legs' => [self::leg('freight_paid', (float) $b->paid_amount, self::rateOf($b), $ctx)],
            'problems' => ($b->account_id ?? null) ? [] : [__('Choose the bank account the freight was paid from.')]];
    }

    /** A bill accepted under our own BTB LC; a factory's BTB LC is only tracked (D08). */
    private static function btb(Model $a): array
    {
        $lc = DB::table('btb_lcs')->where('id', $a->btb_lc_id)->first();
        if (! $lc || $lc->deleted_at || $lc->status !== 'Active' || ! $a->accepted_on || ! Lc::ownBase($lc->master_lc_id, $lc->sales_contract_id)) {
            return [];
        }
        $ctx = ['party' => ['supplier', $lc->supplier_id], 'currency' => $lc->currency_id];

        return ['date' => $a->accepted_on, 'narration' => 'BTB bill '.$a->bill_no.' accepted ('.$lc->btb_no.')',
            'legs' => [self::leg('btb_accepted', (float) $a->amount, (float) ($lc->exchange_rate ?: 1), $ctx)]];
    }

    /** A BTB bill marked paid that export money did not cover: paid from the LC's bank account. */
    private static function btbPaid(Model $a): array
    {
        $lc = DB::table('btb_lcs')->where('id', $a->btb_lc_id)->first();
        if (! $lc || $lc->deleted_at || ! $a->paid_on || ! $a->accepted_on || ! Lc::ownBase($lc->master_lc_id, $lc->sales_contract_id)) {
            return [];
        }
        $open = (float) Income::debtOpen('btb', $a->id);
        if ($open <= 0.005) {
            return [];
        }
        $ctx = ['party' => ['supplier', $lc->supplier_id], 'currency' => $lc->currency_id, 'bank' => self::bankLedger($lc->account_id)];

        return ['date' => $a->paid_on, 'narration' => 'BTB bill '.$a->bill_no.' paid ('.$lc->btb_no.')',
            'legs' => [self::leg('btb_paid', $open, (float) ($lc->exchange_rate ?: 1), $ctx)],
            'problems' => $lc->account_id ? [] : [__('Choose the bank account on BTB LC :b.', ['b' => $lc->btb_no])]];
    }

    /** Packing credit or EDF received into the facility's bank account. */
    private static function pc(Model $l): array
    {
        if (! self::active($l)) {
            return [];
        }
        $account = $l->bank_facility_id ? DB::table('bank_facilities')->where('id', $l->bank_facility_id)->value('account_id') : null;
        $ctx = ['currency' => $l->currency_id, 'bank' => self::bankLedger($account)];

        return ['date' => $l->disbursed_on, 'narration' => 'Packing credit / EDF '.$l->code,
            'legs' => [self::leg('packing_credit', (float) $l->amount, self::rateOf($l), $ctx)],
            'problems' => $account ? [] : [__('The bank facility has no bank account.')]];
    }

    /**
     * A month-end revaluation of one ledger's foreign balance (IAS 21, plan step S48). gain_loss is the change in the
     * ledger's taka balance, debit positive: a rise is a gain whether the ledger is an asset or a liability (a smaller
     * liability is a rise). Reversed on the first day of the next month, so money settled later is measured against
     * its own booking rate and nothing is counted twice.
     */
    private static function fxr(Model $f, bool $back = false): array
    {
        if (! self::active($f) || abs((float) $f->gain_loss) < 0.005 || ! $f->revalued_on) {
            return [];
        }
        $gain = (float) $f->gain_loss > 0;
        $event = $gain ? 'fx_revaluation_gain' : 'fx_revaluation_loss';
        $ctx = ['currency' => $f->currency_id, 'settled' => (int) $f->ledger_account_id, 'rate' => (float) $f->rate, 'swap' => $back];
        $on = substr((string) $f->revalued_on, 0, 10);
        $rate = rtrim(rtrim(number_format((float) $f->rate, 6, '.', ''), '0'), '.');

        return ['date' => $back ? date('Y-m-d', strtotime(date('Y-m-01', strtotime($on)).' +1 month')) : $on,
            'narration' => ($back ? 'Reversal of revaluation of ' : 'Revaluation at '.$rate.' of ').$on,
            'legs' => [['event' => $event, 'amount' => abs((float) $f->gain_loss), 'fc' => 0] + $ctx]];
    }

    private static function fxrBack(Model $f): array
    {
        return self::fxr($f, true);
    }

    private static function payerType($userId): string
    {
        $type = $userId ? DB::table('users')->where('id', $userId)->value('type') : null;

        return $type ?: 'party';
    }
}
