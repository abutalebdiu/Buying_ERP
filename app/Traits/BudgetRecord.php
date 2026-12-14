<?php

namespace App\Traits;

use App\Support\Budget;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Budgets and cash forecast lines (design 7.14).
 *
 * A new budget takes the next version number of its scope (year, branch, cost center) and starts as a Draft. Only
 * a draft changes or is deleted, with its lines; an approved one is copied as a new version instead, so the
 * approved figures stay as they were. A forecast line keeps its taka amount from the amount and the rate.
 */
trait BudgetRecord
{
    public static function bootBudgetRecord(): void
    {
        static::creating(function ($row) {
            if ($row->getTable() === 'budgets') {
                $row->version = Budget::nextVersion($row->financial_year_id, $row->branch_id, $row->cost_center_id);
                $row->stage = 'Draft';
            }
        });
        static::updating(function ($row) {
            if ($row->getTable() !== 'budgets') {
                return;
            }
            if ($row->getOriginal('stage') !== 'Draft' && $row->isDirty(['financial_year_id', 'branch_id', 'cost_center_id', 'name', 'status'])) {
                throw ValidationException::withMessages(['budget' => __('This budget is :s, so it cannot change. Copy it as a new version and change that.', ['s' => __($row->getOriginal('stage'))])]);
            }
            if ($row->isDirty(['financial_year_id', 'branch_id', 'cost_center_id'])) {
                $row->version = Budget::nextVersion($row->financial_year_id, $row->branch_id, $row->cost_center_id, (int) $row->id);
            }
        });
        static::saving(function ($row) {
            if ($row->getTable() === 'cash_forecasts') {
                $row->base_amount = round((float) $row->amount * (float) ($row->exchange_rate ?: 1), 2);
                $row->source_type = $row->source_type ?: 'manual';
            }
        });
        static::deleting(function ($row) {
            if ($row->getTable() !== 'budgets') {
                return;
            }
            if (($row->stage ?? 'Draft') !== 'Draft') {
                throw ValidationException::withMessages(['budget' => __('Only a draft budget can be deleted. An approved one stays for the record; a newer approved version replaces it.')]);
            }
            DB::table('budget_lines')->where('budget_id', $row->id)->delete();
        });
    }
}
