<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rules shared by an RFQ, its quotes and its comparative statement: once the statement is
 * approved the choice is fixed, so nothing under the RFQ is edited or deleted any more.
 */
trait SourcingApproval
{
    public static function bootSourcingApproval(): void
    {
        static::deleting(function ($row) {
            if ($row->rfqApproved()) {
                throw ValidationException::withMessages(['rfq_id' => __('This RFQ\'s comparative statement is approved, so nothing under it is deleted.')]);
            }
        });
    }

    public function rfqApproved(): bool
    {
        $rfqId = $this->getTable() === 'rfqs' ? $this->id : $this->rfq_id;

        return DB::table('comparative_statements')->where('rfq_id', $rfqId)->whereNull('deleted_at')->whereNotNull('approved_at')->exists();
    }

    /** On an RFQ page: no adding or editing quotes once the choice is approved. */
    public function getChildrenLockedAttribute(): bool
    {
        return $this->rfqApproved();
    }

    /** A comparative statement's choice as people read it: factory and price. */
    public function getChoiceLabelAttribute(): string
    {
        $q = DB::table('rfq_quotes as q')->leftJoin('users as f', 'f.id', '=', 'q.factory_id')->leftJoin('currencies as c', 'c.id', '=', 'q.currency_id')
            ->where('q.id', $this->selected_quote_id ?? 0)->first(['f.code', 'f.company_name', 'q.price', 'c.code as cur']);

        return $q ? trim($q->code . ' - ' . $q->company_name) . ' @ ' . $q->cur . ' ' . rtrim(rtrim(number_format((float) $q->price, 4), '0'), '.') : '';
    }

    public function getIsApprovedAttribute(): bool
    {
        return $this->getTable() === 'comparative_statements' && $this->approved_at !== null;
    }
}
