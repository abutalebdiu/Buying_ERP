<?php

namespace App\Lib;

use App\Models\Account\LedgerAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What it costs to run the business — Step 10 of docs/accounting-plan.md.
 *
 * By category, month by month, against the same months last year. The
 * categories are the chart's own operating expense accounts, which the
 * expense categories were mapped to in Step 1, so nobody re-types anything and
 * the total is the same Operating Expenses figure the Income Statement shows.
 *
 * **By department is worked out differently, on purpose.** A journal line
 * carries an account, not a department, so the departmental split is read from
 * the documents themselves — an expense's employee, a payroll run's employee —
 * through `employees.department_id`. The report says so, and shows what it
 * could not attribute rather than quietly dropping it.
 */
class OperatingCost
{
    /** @return array{months: array, rows: array, totals: array, previous: array, departments: array} */
    public static function build(string $from, string $to): array
    {
        $from   = substr($from, 0, 10);
        $to     = substr($to, 0, 10);
        $months = self::monthsBetween($from, $to);

        $accounts = LedgerAccount::postable()
            ->where('subtype', FinancialStatements::OPERATING)
            ->orderBy('code')->get();

        $spend = self::spendByAccountAndMonth($from, $to);

        $earlier = [date('Y-m-d', strtotime($from . ' -1 year')), date('Y-m-d', strtotime($to . ' -1 year'))];
        $before  = self::spendByAccountAndMonth($earlier[0], $earlier[1]);

        $rows   = [];
        $totals = array_fill_keys(array_column($months, 'key'), 0.0);
        $grand  = 0.0;
        $grandBefore = 0.0;

        foreach ($accounts as $account) {
            $byMonth = [];
            $line    = 0.0;

            foreach ($months as $month) {
                $amount = round((float) ($spend[$account->id][$month['key']] ?? 0), 2);
                $byMonth[$month['key']] = $amount;
                $totals[$month['key']] += $amount;
                $line += $amount;
            }

            $last = round((float) array_sum($before[$account->id] ?? []), 2);

            // An account nobody spent anything on, this year or last, is noise.
            if (abs($line) < Journal::TOLERANCE && abs($last) < Journal::TOLERANCE) {
                continue;
            }

            $rows[] = [
                'account'  => $account,
                'months'   => $byMonth,
                'total'    => round($line, 2),
                'previous' => $last,
                'change'   => abs($last) > Journal::TOLERANCE ? round(($line - $last) / abs($last) * 100, 1) : null,
            ];

            $grand += $line;
            $grandBefore += $last;
        }

        return [
            'from'        => $from,
            'to'          => $to,
            'months'      => $months,
            'rows'        => $rows,
            'totals'      => array_map(fn ($v) => round($v, 2), $totals),
            'total'       => round($grand, 2),
            'previous'    => round($grandBefore, 2),
            'change'      => abs($grandBefore) > Journal::TOLERANCE
                ? round(($grand - $grandBefore) / abs($grandBefore) * 100, 1) : null,
            'departments' => self::byDepartment($from, $to),
        ];
    }

    /** Operating spend per account per month, straight from the journal. */
    private static function spendByAccountAndMonth(string $from, string $to): array
    {
        $rows = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('ledger_accounts', 'ledger_accounts.id', '=', 'journal_lines.ledger_account_id')
            ->where('ledger_accounts.subtype', FinancialStatements::OPERATING)
            ->whereBetween('journal_entries.date', [$from, $to])
            ->groupBy('journal_lines.ledger_account_id', DB::raw("DATE_FORMAT(journal_entries.date, '%Y-%m')"))
            ->selectRaw("journal_lines.ledger_account_id AS account,
                DATE_FORMAT(journal_entries.date, '%Y-%m') AS month,
                COALESCE(SUM(journal_lines.debit - journal_lines.credit), 0) AS amount")
            ->get();

        $out = [];

        foreach ($rows as $row) {
            $out[(int) $row->account][$row->month ?? ''] = round((float) $row->amount, 2);
        }

        return $out;
    }

    /**
     * Operating cost per department.
     *
     * Read from the documents rather than the journal, because a journal line
     * knows its account but not whose department spent it. Anything with no
     * employee behind it cannot be attributed, and is reported as such.
     */
    public static function byDepartment(string $from, string $to): array
    {
        $rows = [];

        if (!Schema::hasTable('departments') || !Schema::hasColumn('employees', 'department_id')) {
            return ['rows' => [], 'unattributed' => 0.0, 'total' => 0.0];
        }

        $names = DB::table('departments')->pluck('name', 'id');

        $expenses = DB::table('expenses')
            ->leftJoin('employees', 'employees.id', '=', 'expenses.employee_id')
            ->where('expenses.approval_status', 'Approved')
            ->where(fn ($q) => $q->whereNull('expenses.status')->orWhere('expenses.status', '!=', 'Deleted'))
            ->whereBetween('expenses.date', [$from, $to])
            ->groupBy('employees.department_id')
            ->selectRaw('employees.department_id AS department, COALESCE(SUM(expenses.total_amount), 0) AS amount')
            ->get();

        // Payroll belongs to the month it was for, which is how ProfitLoss
        // and the journal both date it.
        $payroll = DB::table('salary_generates')
            ->join('employees', 'employees.id', '=', 'salary_generates.employee_id')
            ->leftJoin('years', 'years.id', '=', 'salary_generates.year_id')
            ->whereIn('salary_generates.status', ['Generated', 'Paid'])
            ->whereRaw("LAST_DAY(STR_TO_DATE(CONCAT(years.name, '-', LPAD(salary_generates.month_id, 2, '0'), '-01'), '%Y-%m-%d')) BETWEEN ? AND ?", [$from, $to])
            ->groupBy('employees.department_id')
            ->selectRaw('employees.department_id AS department,
                COALESCE(SUM(salary_generates.salary_amount + salary_generates.bonus_amount
                    + salary_generates.arrear_amount + salary_generates.overtime_amount
                    - salary_generates.fine_amount + salary_generates.tetra_pf_amount), 0) AS amount')
            ->get();

        $totals       = [];
        $unattributed = 0.0;

        foreach ([[$expenses, 'expense'], [$payroll, 'payroll']] as [$set, $kind]) {
            foreach ($set as $row) {
                $amount = round((float) $row->amount, 2);

                if (!$row->department) {
                    $unattributed += $amount;

                    continue;
                }

                $id = (int) $row->department;
                $totals[$id]['name'] = $names[$id] ?? ('#' . $id);
                $totals[$id][$kind]  = round(($totals[$id][$kind] ?? 0) + $amount, 2);
            }
        }

        foreach ($totals as $id => $row) {
            $rows[] = [
                'name'    => $row['name'],
                'expense' => round((float) ($row['expense'] ?? 0), 2),
                'payroll' => round((float) ($row['payroll'] ?? 0), 2),
                'total'   => round((float) ($row['expense'] ?? 0) + (float) ($row['payroll'] ?? 0), 2),
            ];
        }

        usort($rows, fn ($a, $b) => $b['total'] <=> $a['total']);

        return [
            'rows'         => $rows,
            'unattributed' => round($unattributed, 2),
            'total'        => round(array_sum(array_column($rows, 'total')) + $unattributed, 2),
        ];
    }

    /** @return array<int, array{key: string, label: string}> */
    private static function monthsBetween(string $from, string $to): array
    {
        $months = [];
        $cursor = strtotime(date('Y-m-01', strtotime($from)));
        $limit  = strtotime(date('Y-m-01', strtotime($to)));

        // A long range would make an unreadable table; cap it at two years.
        for ($i = 0; $cursor <= $limit && $i < 24; $i++) {
            $months[] = ['key' => date('Y-m', $cursor), 'label' => date('M Y', $cursor)];
            $cursor = strtotime('+1 month', $cursor);
        }

        return $months;
    }
}
