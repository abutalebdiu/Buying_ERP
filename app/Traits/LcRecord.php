<?php

namespace App\Traits;

use App\Support\Export;
use App\Support\Lc;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rows of the LC & banking module (design 7.11, D08).
 *
 * An LC's amount, expiry and last shipment date change only by amendment once one is recorded
 * (UCP 600 art. 10); an accepted amendment is fixed. Codes come from the system (DS-2026-0001 for
 * documents handed to the bank, PC-2026-0001 for export loans). The system writes the discrepancies
 * it can see on a presentation and keeps them up to date; money already paid or adjusted keeps its row.
 */
trait LcRecord
{
    private static array $lcTerms = ['amount', 'expires_on', 'last_ship_on'];

    public static function bootLcRecord(): void
    {
        static::creating(function ($row) {
            $t = $row->getTable();
            if (in_array($t, ['lc_document_submissions', 'export_loans'], true)) {
                $row->code = $row->code ?: Export::nextCode($t);
            }
            if ($t === 'lc_amendments') {
                $row->amend_no = (int) DB::table('lc_amendments')->where('lc_id', $row->lc_id)->max('amend_no') + 1;
            }
        });

        static::saving(function ($row) {
            $t = $row->getTable();
            if ($t === 'lcs') {
                $row->lc_no = strtoupper(trim((string) $row->lc_no));
                if ($row->is_own) {
                    $row->beneficiary_id = null;
                }
                if (! Lc::isUsance($row->lc_type)) {
                    $row->usance_days = null;
                }
                $row->presentation_days = $row->presentation_days ?: Lc::presentationDays();
                if ($row->exists && DB::table('lc_amendments')->where('lc_id', $row->id)->exists()
                    && array_intersect(array_keys($row->getDirty()), self::$lcTerms)) {
                    throw ValidationException::withMessages(['amount' => __('This LC has amendments. Change the amount, expiry or last shipment date by a new amendment.')]);
                }
            }
            if ($t === 'lc_amendments' && $row->exists && $row->getOriginal('accepted_on')
                && array_diff(array_keys($row->getDirty()), ['changes', 'status', 'edit_id', 'updated_at', 'deleted_id'])) {
                throw ValidationException::withMessages(['accepted_on' => __('An accepted amendment is part of the LC now; only its description can change.')]);
            }
            if ($t === 'btb_lcs') {
                $row->btb_no = strtoupper(trim((string) $row->btb_no));
                $row->margin_amount = round((float) $row->amount * (float) $row->margin_pct / 100, 4);
            }
            if ($t === 'btb_acceptances' && $row->accepted_on && ! $row->maturity_on) {
                $days = (int) DB::table('btb_lcs')->where('id', $row->btb_lc_id)->value('usance_days');
                $row->maturity_on = Carbon::parse($row->accepted_on)->addDays($days)->toDateString();
            }
            if ($t === 'lc_document_submissions') {
                $lc = Lc::lc($row->lc_id);
                if ($lc) {
                    $row->currency_id = $lc->currency_id;
                    $row->exchange_rate = $row->exchange_rate && (float) $row->exchange_rate > 0 ? $row->exchange_rate : $lc->exchange_rate;
                    if ($row->accepted_on && ! $row->maturity_on) {
                        $row->maturity_on = Lc::isUsance($lc->lc_type)
                            ? Carbon::parse($row->accepted_on)->addDays((int) $lc->usance_days)->toDateString()
                            : Carbon::parse($row->accepted_on)->toDateString();
                    }
                }
                $row->base_amount = round((float) $row->amount * (float) $row->exchange_rate, 2);
            }
            if ($t === 'export_loans') {
                $f = DB::table('bank_facilities')->where('id', $row->bank_facility_id)->first(['currency_id', 'exchange_rate']);
                if ($f && ! $row->currency_id) {
                    $row->currency_id = $f->currency_id;
                }
            }
        });

        static::saved(function ($row) {
            if ($row->getTable() === 'lc_document_submissions') {
                self::syncDiscrepancies($row);
            }
            if ($row->getTable() === 'lc_amendments' && $row->accepted_on) {
                // Later presentations may now fit (or no longer fit) the amended LC.
                foreach (DB::table('lc_document_submissions')->whereNull('deleted_at')->where('lc_id', $row->lc_id)->get() as $sub) {
                    self::syncDiscrepancies($sub);
                }
            }
        });

        static::deleting(function ($row) {
            $t = $row->getTable();
            $block = fn (string $field, string $msg) => throw ValidationException::withMessages([$field => $msg]);
            if ($t === 'lcs') {
                foreach (['lc_document_submissions' => 'documents handed to the bank', 'btb_lcs' => 'back-to-back LCs', 'export_loans' => 'export loans', 'commercial_invoices' => 'commercial invoices'] as $tbl => $what) {
                    $col = $tbl === 'btb_lcs' ? 'master_lc_id' : 'lc_id';
                    if (DB::table($tbl)->whereNull('deleted_at')->where($col, $row->id)->exists()) {
                        $block('lc_no', __('This LC has :what, so it stays.', ['what' => __($what)]));
                    }
                }
                DB::table('lc_orders')->where('lc_id', $row->id)->delete();
                DB::table('lc_amendments')->where('lc_id', $row->id)->delete();
            }
            if ($t === 'lc_amendments') {
                if ($row->accepted_on) {
                    $block('accepted_on', __('An accepted amendment is part of the LC and stays.'));
                }
                if (DB::table('lc_amendments')->where('lc_id', $row->lc_id)->where('amend_no', '>', $row->amend_no)->exists()) {
                    $block('amend_no', __('Only the latest amendment can be deleted.'));
                }
            }
            if ($t === 'btb_lcs' && DB::table('btb_acceptances')->where('btb_lc_id', $row->id)->exists()) {
                $block('btb_no', __('Documents under this BTB LC are accepted, so it stays.'));
            }
            if ($t === 'btb_acceptances' && $row->paid_on) {
                $block('paid_on', __('This bill is paid, so it stays.'));
            }
            if ($t === 'lc_document_submissions') {
                if ($row->accepted_on) {
                    $block('accepted_on', __('The bank has accepted these documents, so the record stays.'));
                }
                DB::table('discrepancies')->where('lc_document_submission_id', $row->id)->delete();
            }
            if ($t === 'discrepancies' && $row->is_auto && ! $row->resolved_on) {
                $block('description', __('The system found this discrepancy. Mark it resolved (or waived by the buyer) instead.'));
            }
            if ($t === 'bank_facilities' && DB::table('export_loans')->whereNull('deleted_at')->where('bank_facility_id', $row->id)->exists()) {
                $block('bank_name', __('Loans are drawn on this facility, so it stays.'));
            }
            if ($t === 'export_loans' && (float) $row->adjusted_amount > 0) {
                $block('adjusted_amount', __('Part of this loan is already adjusted, so it stays.'));
            }
        });
    }

    /** Keep the system's discrepancies on a presentation in line with what it can see now. */
    protected static function syncDiscrepancies(object $sub): void
    {
        $found = Lc::findDiscrepancies($sub);
        $have = DB::table('discrepancies')->where('lc_document_submission_id', $sub->id)->where('is_auto', 1)->get()->keyBy('kind');
        foreach ($found as $kind => $text) {
            if ($have->has($kind)) {
                if (! $have[$kind]->resolved_on) {
                    DB::table('discrepancies')->where('id', $have[$kind]->id)->update(['description' => $text, 'updated_at' => now()]);
                }
            } else {
                DB::table('discrepancies')->insert(['lc_document_submission_id' => $sub->id, 'kind' => $kind, 'is_auto' => 1, 'description' => $text,
                    'fee' => 0, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        foreach ($have as $kind => $d) {
            if (! isset($found[$kind]) && ! $d->resolved_on) {
                DB::table('discrepancies')->where('id', $d->id)->delete();
            }
        }
    }

    public function getLcStateAttribute(): array
    {
        return Lc::state((object) $this->getAttributes());
    }

    /**
     * On our own LC, new back-to-back LCs and packing credit need the bonded exporter setting (Bangladesh Bank,
     * D08). While it is off the lists take no new rows; the saved ones stay editable.
     */
    public function childAddable(string $table): bool
    {
        if ($this->getTable() === 'lcs' && in_array($table, ['btb_lcs', 'export_loans'], true)) {
            return ! $this->is_own || \App\Support\Lc::bondedExporter();
        }

        return true;
    }
}
