<?php

namespace App\Traits;

use App\Support\Finance;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rows of the Finance setup (design 7.13): posting rules, month locks, revaluations, post costing and bank
 * statement lines.
 *
 * The system fills what the user should not type: who locked a month and when, the balances behind a
 * revaluation and its gain or loss, and the taka value of a post-costing line. A rule change clears the cached
 * rules so the next posting reads the new one; the Finance Desk then lists entries that differ from it.
 */
trait FinanceRecord
{
    public static function bootFinanceRecord(): void
    {
        static::saving(function ($row) {
            $method = 'fill'.str_replace('_', '', ucwords($row->getTable(), '_'));
            if (method_exists(static::class, $method)) {
                static::{$method}($row);
            }
        });
        // Unlocking a month or dropping a rule keeps the row in the bin; the same month or rule made again
        // replaces it, since the database allows only one of each.
        static::creating(function ($row) {
            $keys = ['posting_rules' => ['event', 'business_model', 'money_path'], 'period_locks' => ['financial_year_id', 'month'],
                'post_costings' => ['order_id', 'cost_head_id']][$row->getTable()] ?? null;
            if ($keys) {
                $q = DB::table($row->getTable())->whereNotNull('deleted_at');
                foreach ($keys as $k) {
                    $q->where($k, $row->{$k});
                }
                $q->delete();
            }
        });
        static::saved(fn () => Finance::forget());
        static::deleting(function ($row) {
            if ($row->getTable() === 'bank_statement_lines' && $row->bank_reconciliation_id
                && DB::table('bank_reconciliations')->where('id', $row->bank_reconciliation_id)->whereNotNull('closed_at')->exists()) {
                throw ValidationException::withMessages(['id' => __('This statement belongs to a closed reconciliation. Reopen it first.')]);
            }
        });
        static::deleted(fn () => Finance::forget());
    }

    protected static function fillPeriodLocks($row): void
    {
        if (! $row->exists || $row->isDirty(['financial_year_id', 'month'])) {
            $row->locked_at = now();
            $row->locked_by = auth('admin')->id();
        }
    }

    /** The ledger's foreign balance on the date, what it is in taka at the rate, and the change. */
    protected static function fillFxRevaluations($row): void
    {
        if (! $row->revalued_on || ! $row->currency_id || ! $row->ledger_account_id || ! $row->rate) {
            return;
        }
        $date = substr((string) $row->revalued_on, 0, 10);
        $b = Finance::foreignBalances($date, (int) $row->ledger_account_id, (int) $row->currency_id, $row->exists ? (int) $row->id : null, (float) $row->rate);
        $b = $b[0] ?? null;
        $row->fc_balance = $b ? $b->fc : 0;
        $row->book_balance = $b ? $b->book : 0;
        $row->revalued_balance = $b ? $b->revalued : 0;
        $row->gain_loss = $b ? $b->difference : 0;
    }

    protected static function fillPostCostings($row): void
    {
        $row->base_amount = $row->actual === null ? null : round((float) $row->actual * (float) ($row->exchange_rate ?: 1), 2);
    }

    protected static function fillPostingRules($row): void
    {
        $row->description = $row->description ?: (Finance::EVENTS[$row->event ?? ''][0] ?? null);
        if ($row->business_model === 'direct') {
            $row->money_path = 'any';
        }
    }
}
