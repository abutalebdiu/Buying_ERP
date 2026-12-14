<?php

namespace App\Lib;

use App\Models\Expense\Expense;
use Illuminate\Support\Facades\DB;

/**
 * RPT-03. The Expense Report: every expense the books count in a period, by category and one by one.
 *
 * It counts exactly what `ProfitLoss` counts as an expense claim: approved, not deleted, by the day the expense
 * happened (`date`, falling back to the day it was entered). A pending or refused claim is never money spent, so it
 * is left out of the total and only counted beside it, so nobody wonders where it went.
 */
class ExpenseReport
{
    /** Same wording ProfitLoss uses for a claim with no category. */
    private const UNCATEGORISED = 'Uncategorised';

    /**
     * @param string $from 'Y-m-d' or 'Y-m-d H:i:s'
     * @param string $to   the period's last day; a bare date is read as the whole day
     */
    public static function build(string $from, string $to): array
    {
        $from = substr($from, 0, 10) . ' 00:00:00';
        $to   = substr($to, 0, 10) . ' 23:59:59';

        $day  = 'COALESCE(`expenses`.`date`, `expenses`.`created_at`)';
        $base = fn () => Expense::query()
            ->where(fn ($q) => $q->whereNull('expenses.status')->orWhere('expenses.status', '!=', 'Deleted'))
            ->whereBetween(DB::raw($day), [$from, $to]);

        $rows = $base()->where('approval_status', 'Approved')
            ->with(['category:id,name', 'employee:id,name', 'expenseby:id,name'])
            ->orderBy(DB::raw($day))
            ->orderBy('expenses.id')
            ->get();

        $total      = round((float) $rows->sum('total_amount'), 2);
        $categories = [];

        foreach ($rows->groupBy(fn ($e) => $e->category?->name ?: self::UNCATEGORISED)->sortKeys() as $name => $group) {
            $amount = round((float) $group->sum('total_amount'), 2);

            $categories[] = [
                'name'   => $name,
                'count'  => $group->count(),
                'amount' => $amount,
                'share'  => $total > 0 ? round($amount / $total * 100, 1) : null,
            ];
        }

        $notCounted = $base()->where('approval_status', '!=', 'Approved');

        return [
            'from'               => substr($from, 0, 10),
            'to'                 => substr($to, 0, 10),
            'rows'               => $rows,
            'categories'         => $categories,
            'total'              => $total,
            'count'              => $rows->count(),
            'not_counted_count'  => (clone $notCounted)->count(),
            'not_counted_amount' => round((float) (clone $notCounted)->sum('total_amount'), 2),
        ];
    }
}
