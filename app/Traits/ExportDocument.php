<?php

namespace App\Traits;

use App\Support\Export;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A sales contract, proforma invoice, shipment, commercial invoice or packing list (design 7.9):
 * numbered by the system (SHP-2026-0001), with the figures it can work out for itself.
 *
 * A shipment is fixed once shipped or cancelled, except the details that keep changing at sea
 * (ETA, vessel, voyage, remarks). A commercial invoice is fixed once final. A packing list follows
 * its shipment. A PI takes its currency, terms and total from its order when they are left blank.
 */
trait ExportDocument
{
    /** What may still change on a shipment after it has shipped. */
    protected static array $afterShipping = ['eta', 'vessel', 'voyage', 'remarks'];

    /** Rows that belong to a document and go with it when a draft is deleted. */
    protected static array $documentParts = [
        'shipments' => [
            ['shipment_lines', 'shipment_id'], ['doc_checklists', 'shipment_id'], ['shipping_instructions', 'shipment_id'], ['coo_records', 'shipment_id'],
            // Logistics (design 7.10): a draft's booking, containers and tracking go with it; its freight bills do not (see deleting).
            ['bookings', 'shipment_id'], ['containers', 'shipment_id'], ['shipment_events', 'shipment_id'],
        ],
        'commercial_invoices' => [['ci_lines', 'commercial_invoice_id']],
        'packing_lists' => [['cartons', 'packing_list_id']],
        'sales_contracts' => [['sales_contract_orders', 'sales_contract_id']],
        'proforma_invoices' => [],
    ];

    public static function bootExportDocument(): void
    {
        static::creating(function ($doc) {
            $doc->code = $doc->code ?: Export::nextCode($doc->getTable());
            if (in_array($doc->getTable(), ['shipments', 'commercial_invoices'], true)) {
                $doc->stage = 'draft';
            }
        });

        static::saving(function ($doc) {
            $table = $doc->getTable();
            $stage = $doc->exists ? ($doc->getOriginal('stage') ?: 'draft') : 'draft';
            $housekeeping = ['status', 'edit_id', 'updated_at', 'deleted_id'];

            if ($table === 'shipments' && $doc->exists && $stage !== 'draft') {
                $allowed = $stage === 'shipped' ? array_merge($housekeeping, static::$afterShipping) : array_merge($housekeeping, ['remarks']);
                if (array_diff(array_keys($doc->getDirty()), $allowed)) {
                    throw ValidationException::withMessages(['stage' => __('A shipped or cancelled shipment keeps its details; only the ETA, vessel, voyage and remarks can change.')]);
                }
            }
            if ($table === 'commercial_invoices') {
                if ($doc->exists && $stage === 'final' && array_diff(array_keys($doc->getDirty()), array_merge($housekeeping, ['remarks']))) {
                    throw ValidationException::withMessages(['stage' => __('A final invoice is fixed; only the remarks can change.')]);
                }
                $doc->buyer_id = DB::table('shipments')->where('id', $doc->shipment_id)->value('buyer_id') ?: $doc->buyer_id;
                $doc->total = $doc->exists ? (float) DB::table('ci_lines')->where('commercial_invoice_id', $doc->id)->sum('amount') : 0;
                $doc->base_total = round((float) $doc->total * (float) ($doc->exchange_rate ?: 1), 2);
            }
            if ($table === 'packing_lists' && $doc->exists && $doc->isDirty('shipment_id') === false) {
                $shipStage = DB::table('shipments')->where('id', $doc->shipment_id)->value('stage') ?: 'draft';
                if ($shipStage !== 'draft' && array_diff(array_keys($doc->getDirty()), array_merge($housekeeping, ['remarks']))) {
                    throw ValidationException::withMessages(['stage' => __('The shipment has left, so its packing list is fixed; only the remarks can change.')]);
                }
            }
            if ($table === 'proforma_invoices' && $doc->order_id) {
                $o = DB::table('orders')->where('id', $doc->order_id)->first(['currency_id', 'exchange_rate', 'incoterm_id', 'payment_term_id']);
                $doc->currency_id = $doc->currency_id ?: $o?->currency_id;
                $doc->exchange_rate = (float) $doc->exchange_rate > 0 ? $doc->exchange_rate : ($o?->exchange_rate ?: 1);
                $doc->incoterm_id = $doc->incoterm_id ?: $o?->incoterm_id;
                $doc->payment_term_id = $doc->payment_term_id ?: $o?->payment_term_id;
                if (! (float) $doc->total) {
                    $doc->total = round((float) DB::table('order_details')->whereNull('deleted_at')->where('order_id', $doc->order_id)->sum(DB::raw('qty * price')), 4);
                }
                $doc->base_amount = round((float) $doc->total * (float) $doc->exchange_rate, 2);
            }
            if ($table === 'sales_contracts') {
                $doc->base_amount = round((float) $doc->value * (float) ($doc->exchange_rate ?: 1), 2);
            }
        });

        static::saved(function ($doc) {
            if ($doc->getTable() === 'shipments' && ($doc->wasChanged('bl_date') || $doc->wasChanged('etd') || $doc->wasChanged('ex_factory_on'))) {
                Export::refreshExpDates($doc->id);
            }
        });

        static::deleting(function ($doc) {
            $table = $doc->getTable();
            $draft = match ($table) {
                'shipments', 'commercial_invoices' => ($doc->stage ?: 'draft') === 'draft',
                default => ! $doc->record_locked,
            };
            if (! $draft) {
                throw ValidationException::withMessages(['stage' => __('Only a draft can be deleted.')]);
            }
            if ($table === 'shipments') {
                foreach (['commercial_invoices' => 'invoices', 'packing_lists' => 'packing lists', 'exp_forms' => 'EXP forms', 'export_declarations' => 'bills of export', 'freight_bills' => 'freight bills'] as $t => $what) {
                    if (DB::table($t)->whereNull('deleted_at')->where('shipment_id', $doc->id)->exists()) {
                        throw ValidationException::withMessages(['stage' => __('This shipment has :what. Delete those first.', ['what' => __($what)])]);
                    }
                }
            }
            if ($table === 'commercial_invoices' && DB::table('exp_forms')->whereNull('deleted_at')->where('commercial_invoice_id', $doc->id)->exists()) {
                throw ValidationException::withMessages(['stage' => __('An EXP form is made on this invoice.')]);
            }
            if ($table === 'commercial_invoices' && (DB::table('realizations')->whereNull('deleted_at')->where('commercial_invoice_id', $doc->id)->exists()
                || DB::table('bill_submissions')->whereNull('deleted_at')->where('commercial_invoice_id', $doc->id)->exists())) {
                throw ValidationException::withMessages(['stage' => __('This invoice is with the bank or its money is recorded, so it stays.')]);
            }
            foreach (static::$documentParts[$table] ?? [] as [$parts, $key]) {
                DB::table($parts)->where($key, $doc->id)->delete();
            }
        });
    }

    public function getRecordLockedAttribute(): bool
    {
        return match ($this->getTable()) {
            'shipments' => ($this->stage ?: 'draft') === 'cancelled',
            'commercial_invoices' => ($this->stage ?: 'draft') === 'final',
            'packing_lists' => (DB::table('shipments')->where('id', $this->shipment_id)->value('stage') ?: 'draft') !== 'draft',
            default => false,
        };
    }

    public function getChildrenLockedAttribute(): bool
    {
        return match ($this->getTable()) {
            'shipments' => ($this->stage ?: 'draft') !== 'draft',
            default => $this->record_locked,
        };
    }

    /** A shipment's lines are fixed once it ships; its papers can still be added until it is cancelled. */
    public function childLocked(string $child): bool
    {
        if ($this->getTable() === 'shipments') {
            if ($child === 'freight_bills') {
                // Charges come in even for a cancelled shipment (dead freight, storage), so its bills stay open.
                return false;
            }

            return $child === 'shipment_lines' ? ($this->stage ?: 'draft') !== 'draft' : ($this->stage ?: 'draft') === 'cancelled';
        }

        if ($this->getTable() === 'commercial_invoices' && in_array($child, ['bill_submissions', 'realizations'], true)) {
            // The bank and the money come after the invoice is final.
            return ($this->stage ?: 'draft') !== 'final';
        }

        return $this->children_locked;
    }

    /** A bill for collection is for an invoice without an LC, one per invoice; money only while some is still to come. */
    public function childAddable(string $child): bool
    {
        if ($this->getTable() === 'commercial_invoices') {
            if ($child === 'bill_submissions') {
                return ! $this->lc_id && ! DB::table('bill_submissions')->whereNull('deleted_at')->where('commercial_invoice_id', $this->id)->exists();
            }
            if ($child === 'realizations') {
                return \App\Support\Income::ciOpen((object) $this->getAttributes()) > 0.005;
            }
        }

        return true;
    }

    public function getStageLabelAttribute(): string
    {
        $stage = $this->stage ?: 'draft';

        return __(Export::SHIPMENT_STAGES[$stage] ?? Export::CI_STAGES[$stage] ?? $stage);
    }
}
