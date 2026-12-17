<?php

namespace App\Traits;

use App\Support\Income;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rows of commission income, export money and claims (design 7.12, D03 to D05).
 *
 * The system gives each record its number (CMI-2026-0001 ...), takes currency and rate from the order or
 * invoice it belongs to, works out BDT values, and counts a commission invoice's lines from what the
 * shipment carries (the commission fixed on each order line at confirmation, D03). Money already received,
 * paid or set off keeps its records: they cannot be deleted until what stands on them is removed first.
 */
trait IncomeRecord
{
    public static function bootIncomeRecord(): void
    {
        static::creating(function ($row) {
            $t = $row->getTable();
            if (isset(Income::PREFIXES[$t])) {
                $row->code = $row->code ?: Income::nextCode($t);
            }
            if ($t === 'credit_debit_notes') {
                $row->code = $row->code ?: Income::nextCode($t, $row->note_type === 'debit' ? 'DN' : 'CN');
            }
        });

        static::saving(function ($row) {
            $method = 'fill' . str_replace('_', '', ucwords($row->getTable(), '_'));
            if (method_exists(static::class, $method)) {
                static::{$method}($row);
            }
        });

        static::saved(function ($row) {
            $t = $row->getTable();
            if ($t === 'commission_invoices') {
                self::buildInvoiceLines($row);
            }
            if (in_array($t, ['commission_receipt_allocations', 'realization_distributions'], true)) {
                self::syncReceived([$row->commission_invoice_id, $row->getOriginal('commission_invoice_id')]);
            }
            if ($row->getTable() === 'realization_distributions') {
                self::syncBtbPaid([$row->btb_acceptance_id, $row->getOriginal('btb_acceptance_id')], DB::table('realizations')->where('id', $row->realization_id)->value('value_on'));
            }
        });

        static::deleted(function ($row) {
            if (in_array($row->getTable(), ['commission_receipt_allocations', 'realization_distributions'], true)) {
                self::syncReceived([$row->commission_invoice_id]);
            }
            if ($row->getTable() === 'realization_distributions') {
                self::syncBtbPaid([$row->btb_acceptance_id], DB::table('realizations')->where('id', $row->realization_id)->value('value_on'));
            }
        });

        static::deleting(function ($row) {
            $t = $row->getTable();
            $block = fn (string $field, string $msg) => throw ValidationException::withMessages([$field => $msg]);
            if ($t === 'commission_invoices') {
                if (Income::receivedOn((int) $row->id) > 0 || Income::creditedOn((int) $row->id) > 0) {
                    $block('amount', __('Money or a credit note stands on this commission invoice, so it stays. Set it to Inactive to cancel it instead.'));
                }
                DB::table('commission_invoice_lines')->where('commission_invoice_id', $row->id)->delete();
            }
            if ($t === 'commission_receipts' && DB::table('commission_receipt_allocations')->where('commission_receipt_id', $row->id)->exists()) {
                $block('amount', __('This money is set against commission invoices. Remove those lines first.'));
            }
            if ($t === 'bill_submissions' && DB::table('realizations')->whereNull('deleted_at')->where('bill_submission_id', $row->id)->exists()) {
                $block('submitted_on', __('Export money is recorded against this bill, so it stays.'));
            }
            if ($t === 'realizations') {
                if (DB::table('realization_distributions')->where('realization_id', $row->id)->exists()) {
                    $block('realized_amount', __('This money is already shared out. Remove its distribution lines first.'));
                }
                DB::table('factory_payables')->where('realization_id', $row->id)->update(['realization_id' => null]);
            }
            if ($t === 'factory_payables') {
                $s = Income::payableSettled($row);
                if ($s['paid'] > 0 || $s['export'] > 0 || $s['notes'] > 0 || $s['recovered'] > 0) {
                    $block('paid_amount', __('Part of this payable is paid or set off, so it stays.'));
                }
            }
            if ($t === 'buyer_claims') {
                if ($row->stage === 'settled') {
                    $block('stage', __('A settled claim stays on record.'));
                }
                if (DB::table('factory_recoveries')->whereNull('deleted_at')->where('buyer_claim_id', $row->id)->exists()
                    || DB::table('credit_debit_notes')->whereNull('deleted_at')->where('buyer_claim_id', $row->id)->exists()) {
                    $block('stage', __('Recoveries or notes stand on this claim. Remove them first.'));
                }
                DB::table('claim_lines')->where('buyer_claim_id', $row->id)->delete();
            }
        });
    }

    private static function rate($given, $fallback): float
    {
        return $given !== null && (float) $given > 0 ? (float) $given : ((float) $fallback > 0 ? (float) $fallback : 1.0);
    }

    protected static function fillCommissionInvoices($row): void
    {
        if ($row->exists && $row->status === 'Inactive' && $row->isDirty('status')
            && (Income::receivedOn((int) $row->id) > 0 || Income::creditedOn((int) $row->id) > 0)) {
            throw ValidationException::withMessages(['status' => __('Money or a credit note stands on this invoice, so it cannot be cancelled. Give a credit note for what will not be paid.')]);
        }
        $order = Income::order($row->order_id);
        if ($order) {
            $row->currency_id = $order->currency_id;
            $row->commission_agreement_id = $order->commission_agreement_id;
            $row->exchange_rate = self::rate(null, $order->exchange_rate);
        }
        if ($row->invoice_on && ! $row->due_on) {
            $row->due_on = Carbon::parse($row->invoice_on)->addDays(Income::dueDays())->toDateString();
        }
        $row->amount = round(array_sum(array_column(self::invoiceLines($row), 2)), 4);
        $row->base_amount = round((float) $row->amount * (float) $row->exchange_rate, 2);
        if ($row->exists) {
            $row->received_amount = Income::receivedOn((int) $row->id);
        }
    }

    /** The shipment's lines of the order that this payer owes commission on (a factory pays only on its own lines). */
    private static function invoiceLines($row): array
    {
        if (! $row->order_id || ! $row->shipment_id) {
            return [];
        }
        $isFactory = DB::table('users')->where('id', $row->payer_id)->value('type') === 'factory';

        return array_values(array_filter(
            Income::shipmentLines((int) $row->order_id, (int) $row->shipment_id, $isFactory ? (int) $row->payer_id : null),
            fn ($l) => $l[2] > 0
        ));
    }

    protected static function buildInvoiceLines($row): void
    {
        DB::table('commission_invoice_lines')->where('commission_invoice_id', $row->id)->delete();
        foreach (self::invoiceLines($row) as [$line, $qty, $amount]) {
            DB::table('commission_invoice_lines')->insert([
                'commission_invoice_id' => $row->id, 'order_detail_id' => $line->id, 'qty' => $qty,
                'basis' => $line->commission_basis, 'rate' => (float) $line->commission_rate, 'amount' => $amount,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    /** Keep each commission invoice's "received" figure in line with receipts and commission kept from export money. */
    /**
     * A BTB bill that export money pays in full is paid on that money's value date; when the money shared to it is
     * reduced or removed, it is unpaid again. Bills paid outside (no export money on them) are not touched.
     */
    protected static function syncBtbPaid(array $ids, ?string $removedOn = null): void
    {
        foreach (array_unique(array_filter($ids)) as $id) {
            $open = Income::debtOpen('btb', $id);
            $paidOn = DB::table('btb_acceptances')->where('id', $id)->value('paid_on');
            $last = DB::table('realization_distributions as x')->join('realizations as z', 'z.id', '=', 'x.realization_id')
                ->whereNull('z.deleted_at')->where('x.head', 'btb')->where('x.btb_acceptance_id', $id)->max('z.value_on');
            if ($open === null) {
                continue;
            }
            if ($last && $open <= 0.005) {
                DB::table('btb_acceptances')->where('id', $id)->update(['paid_on' => $last, 'updated_at' => now()]);
            } elseif ($paidOn && ($last || ($removedOn && substr((string) $paidOn, 0, 10) === substr($removedOn, 0, 10)))) {
                DB::table('btb_acceptances')->where('id', $id)->update(['paid_on' => null, 'updated_at' => now()]);
            }
        }
    }

    protected static function syncReceived(array $ids): void
    {
        foreach (array_unique(array_filter($ids)) as $id) {
            DB::table('commission_invoices')->where('id', $id)->update(['received_amount' => Income::receivedOn((int) $id)]);
        }
    }

    protected static function fillCommissionReceipts($row): void
    {
        $row->base_amount = round((float) $row->amount * (float) $row->exchange_rate, 2);
    }

    protected static function fillBillSubmissions($row): void
    {
        $ci = Income::ci($row->commercial_invoice_id);
        if ($ci) {
            $row->currency_id = $ci->currency_id;
            $row->exchange_rate = self::rate(null, $ci->exchange_rate);
        }
        if ($row->payment_mode !== 'da') {
            $row->tenor_days = null;
        }
        if ($row->submitted_on) {
            $row->due_on = Carbon::parse($row->submitted_on)->addDays((int) $row->tenor_days)->toDateString();
        }
        $row->base_amount = round((float) $row->amount * (float) $row->exchange_rate, 2);
    }

    protected static function fillRealizations($row): void
    {
        $ci = Income::ci($row->commercial_invoice_id);
        if ($ci) {
            $row->currency_id = $ci->currency_id;
            $row->invoice_value = $ci->total;
            $row->lc_document_submission_id = $ci->lc_id
                ? DB::table('lc_document_submissions')->whereNull('deleted_at')->where('commercial_invoice_id', $ci->id)->orderBy('id')->value('id')
                : null;
            $row->bill_submission_id = $ci->lc_id ? null
                : DB::table('bill_submissions')->whereNull('deleted_at')->where('commercial_invoice_id', $ci->id)->value('id');
        }
        if ((float) $row->short_amount <= 0) {
            $row->short_reason = null;
        }
        $row->base_amount = round((float) $row->realized_amount * (float) $row->exchange_rate, 2);
    }

    /** Which record each kind of distribution points at; the others are cleared. */
    public const HEAD_REFS = [
        'commission' => ['commission_invoice_id', 'commission_invoices'],
        'factory' => ['factory_payable_id', 'factory_payables'],
        'btb' => ['btb_acceptance_id', 'btb_acceptances'],
        'pc' => ['export_loan_id', 'export_loans'],
    ];

    protected static function fillRealizationDistributions($row): void
    {
        $keep = self::HEAD_REFS[$row->head ?? ''][0] ?? null;
        foreach (self::HEAD_REFS as [$col]) {
            if ($col !== $keep) {
                $row->{$col} = null;
            }
        }
        $row->reference_type = $keep ? self::HEAD_REFS[$row->head ?? ''][1] : null;
        $row->reference_id = $keep ? $row->{$keep} : null;
        $rate = (float) DB::table('realizations')->where('id', $row->realization_id)->value('exchange_rate');
        $row->base_amount = round((float) $row->amount * ($rate > 0 ? $rate : 1), 2);
    }

    protected static function fillFactoryPayables($row): void
    {
        $order = Income::order($row->order_id);
        if ($order) {
            $row->currency_id = $order->currency_id;
            $row->exchange_rate = self::rate(null, $order->exchange_rate);
        }
        if ((float) $row->paid_amount <= 0) {
            $row->paid_on = null;
        }
        $row->base_amount = round((float) $row->amount * (float) $row->exchange_rate, 2);
    }

    protected static function fillBuyerClaims($row): void
    {
        $order = Income::order($row->order_id);
        if ($order) {
            $row->currency_id = $order->currency_id;
            $row->exchange_rate = self::rate(null, $order->exchange_rate);
        }
        if (in_array($row->stage, ['open', 'rejected'], true)) {
            $row->agreed_amount = 0;
            $row->factory_share = 0;
            $row->own_share = 0;
            $row->settle_method = null;
        }
        if ($row->stage !== 'settled') {
            $row->settled_on = null;
        }
        // What the buyer gave up from the claim, once the amount is agreed.
        $row->buyer_share = in_array($row->stage, ['agreed', 'settled'], true) ? max(0, round((float) $row->claimed_amount - (float) $row->agreed_amount, 4)) : 0;
        $amount = (float) $row->agreed_amount > 0 ? (float) $row->agreed_amount : (float) $row->claimed_amount;
        $row->base_amount = round($amount * (float) $row->exchange_rate, 2);
    }

    protected static function fillFactoryRecoveries($row): void
    {
        $claim = Income::claim($row->buyer_claim_id);
        if ($claim) {
            $row->currency_id = $claim->currency_id;
            $row->exchange_rate = self::rate(null, $claim->exchange_rate);
        }
        $row->base_amount = round((float) $row->amount * (float) $row->exchange_rate, 2);
    }

    protected static function fillCreditDebitNotes($row): void
    {
        if ($row->note_type === 'credit') {
            $row->factory_payable_id = null;
        } else {
            $row->commission_invoice_id = null;
            $row->buyer_claim_id = null;
        }
        $ref = null;
        foreach (['buyer_claim_id' => 'buyer_claims', 'commission_invoice_id' => 'commission_invoices', 'factory_payable_id' => 'factory_payables'] as $col => $tbl) {
            if ($row->{$col}) {
                $ref = [$tbl, $row->{$col}];
                break;
            }
        }
        $row->reference_type = $ref[0] ?? null;
        $row->reference_id = $ref[1] ?? null;
        if ($ref) {
            $r = DB::table($ref[0])->where('id', $ref[1])->first(['currency_id', 'exchange_rate']);
            if ($r) {
                $row->currency_id = $r->currency_id;
                $row->exchange_rate = self::rate(null, $r->exchange_rate);
            }
        }
        $row->base_amount = round((float) $row->amount * (float) ($row->exchange_rate ?: 1), 2);
    }

    /* ---------------- For screens ---------------- */

    /** Rows that stand on a record and stop new lines on its page. */
    public function childAddable(string $table): bool
    {
        $t = $this->getTable();
        if ($t === 'realizations' && in_array($table, ['realization_distributions', 'factory_payables'], true)) {
            $ci = Income::ci($this->commercial_invoice_id);

            return $ci && Income::ciIsOurs($ci) && ($table === 'factory_payables' || Income::net((object) $this->getAttributes()) - Income::distributed((int) $this->id) > 0.005);
        }
        if ($t === 'commission_invoices') {
            return $this->status !== 'Inactive' && Income::invoiceOpen((object) $this->getAttributes()) > 0.005;
        }
        if ($t === 'commission_receipts') {
            return (float) $this->amount - Income::allocated((int) $this->id) > 0.005;
        }
        if ($t === 'buyer_claims') {
            return match ($table) {
                'factory_recoveries' => (float) $this->factory_share > 0,
                'credit_debit_notes' => in_array($this->stage, ['agreed', 'settled'], true),
                'claim_lines' => $this->stage !== 'settled',
                default => true,
            };
        }

        return true;
    }

    /** What a distribution or a note settles, by its number. */
    public function getReferenceLabelAttribute(): string
    {
        if (! $this->reference_type || ! $this->reference_id) {
            return '';
        }
        $col = $this->reference_type === 'btb_acceptances' ? 'bill_no' : 'code';
        $code = DB::table($this->reference_type)->where('id', $this->reference_id)->value($col);

        return $this->reference_type === 'btb_acceptances' ? __('BTB bill :n', ['n' => $code]) : (string) $code;
    }

    public function getIncomeStateAttribute(): array
    {
        return Income::invoiceState((object) $this->getAttributes());
    }
}
