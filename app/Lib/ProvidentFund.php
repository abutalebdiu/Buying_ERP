<?php

namespace App\Lib;

use App\Models\HR\Employee;
use App\Models\HR\ProvidentFundTransaction as PF;
use Illuminate\Support\Facades\DB;

/**
 * The provident fund, both sides of it — Step 9 of docs/accounting-plan.md.
 *
 * A member's balance was one number, which could not answer the question that
 * matters when somebody leaves: how much of this is their own money, and how
 * much did the company put in? Every row now carries a `share`, and profit is
 * credited to each side separately so each earns on its own balance.
 *
 * Vesting is **deliberately not automatic** (Step 0 Q6 — the answer was
 * "manual"). The fund statement shows how long a member has served and what
 * the setting says, and an admin forfeits the unvested company share by hand
 * when they decide to.
 */
class ProvidentFund
{
    public const EMPLOYEE = 'employee';
    public const EMPLOYER = 'employer';
    public const SHARES   = [self::EMPLOYEE, self::EMPLOYER];

    /** One member's balance on one side of the fund, now or as at a date. */
    public static function shareBalance($employeeId, string $share, ?string $asAt = null): float
    {
        $sum = fn (bool $credit) => (float) PF::where('employee_id', $employeeId)
            ->where('status', 'Active')
            ->where('share', $share)
            ->when($asAt, fn ($q) => $q->whereDate('date', '<=', $asAt))
            ->when($credit, fn ($q) => $q->whereIn('type', PF::CREDIT_TYPES))
            ->when(!$credit, fn ($q) => $q->whereNotIn('type', PF::CREDIT_TYPES))
            ->sum('amount');

        return round($sum(true) - $sum(false), 2);
    }

    /** Both sides, and the total, for one member. */
    public static function balances($employeeId): array
    {
        $employee = round(self::shareBalance($employeeId, self::EMPLOYEE), 2);
        $employer = round(self::shareBalance($employeeId, self::EMPLOYER), 2);

        return [
            'employee' => $employee,
            'employer' => $employer,
            'total'    => round($employee + $employer, 2),
        ];
    }

    /**
     * What each side is made of, for a year or for all time.
     *
     * opening + contributions + profit − withdrawals = closing, which is what
     * a fund statement has to show for anyone to trust it.
     */
    public static function statement($employeeId, ?string $from = null, ?string $to = null): array
    {
        $rows = PF::where('employee_id', $employeeId)->where('status', 'Active')
            ->orderBy('date')->orderBy('id')->get();

        $out = [];

        foreach (self::SHARES as $share) {
            $side = $rows->where('share', $share);

            $before = $from
                ? round((float) $side->filter(fn ($r) => $r->date < $from)->sum(fn ($r) => $r->signedAmount()), 2)
                : 0.0;

            $within = $side->filter(fn ($r) => (!$from || $r->date >= $from) && (!$to || $r->date <= $to));

            $part = fn (array $types) => round((float) $within
                ->filter(fn ($r) => in_array($r->type, $types, true))->sum('amount'), 2);

            // A brought-forward balance dated inside the period is still an
            // opening figure; leaving it out made the closing balance wrong.
            $opening    = round($before + $part(['opening']), 2);
            $contrib    = $part([$share === self::EMPLOYEE ? 'employee' : 'employer']);
            $profit     = $part(['profit']);
            $withdrawn  = $part(['withdrawal']);

            // A withdrawal either paid somebody or, with no account behind
            // it, took the company share back.
            $forfeited = round((float) $within
                ->filter(fn ($r) => $r->type === 'withdrawal' && !$r->account_id)->sum('amount'), 2);

            $out[$share] = [
                'opening'      => $opening,
                'contribution' => $contrib,
                'profit'       => $profit,
                'withdrawn'    => $withdrawn,
                'paid'         => round($withdrawn - $forfeited, 2),
                'forfeited'    => $forfeited,
                'closing'      => round($opening + $contrib + $profit - $withdrawn, 2),
                'rows'         => $within->values(),
            ];
        }

        $out['total'] = [
            'opening'      => round($out[self::EMPLOYEE]['opening'] + $out[self::EMPLOYER]['opening'], 2),
            'contribution' => round($out[self::EMPLOYEE]['contribution'] + $out[self::EMPLOYER]['contribution'], 2),
            'profit'       => round($out[self::EMPLOYEE]['profit'] + $out[self::EMPLOYER]['profit'], 2),
            'withdrawn'    => round($out[self::EMPLOYEE]['withdrawn'] + $out[self::EMPLOYER]['withdrawn'], 2),
            'paid'         => round($out[self::EMPLOYEE]['paid'] + $out[self::EMPLOYER]['paid'], 2),
            'forfeited'    => round($out[self::EMPLOYEE]['forfeited'] + $out[self::EMPLOYER]['forfeited'], 2),
            'closing'      => round($out[self::EMPLOYEE]['closing'] + $out[self::EMPLOYER]['closing'], 2),
        ];

        return $out;
    }

    /**
     * Every member's fund, for the whole-fund statement.
     *
     * Every figure is as at the end of the period, so a past year shows what
     * the fund held then, not what it holds today.
     *
     * @return array{rows: array, totals: array, liability: float}
     */
    public static function fund(?string $from = null, ?string $to = null): array
    {
        $ids = PF::where('status', 'Active')->distinct()->pluck('employee_id');
        $employees = Employee::whereIn('id', $ids)->orderBy('name')->get(['id', 'name', 'emp_id', 'joindate', 'status']);

        $rows   = [];
        $totals = ['opening' => 0.0, 'contribution' => 0.0, 'profit' => 0.0, 'withdrawn' => 0.0, 'closing' => 0.0,
            'employee' => 0.0, 'employer' => 0.0];

        foreach ($employees as $employee) {
            $statement = self::statement($employee->id, $from, $to);
            $balances  = [
                'employee' => $statement[self::EMPLOYEE]['closing'],
                'employer' => $statement[self::EMPLOYER]['closing'],
                'total'    => $statement['total']['closing'],
            ];

            // Leave out anybody with nothing in the fund up to the period's end
            // and no movement inside it.
            $quiet = collect(self::SHARES)->every(fn ($share) => $statement[$share]['rows']->isEmpty()
                && abs($statement[$share]['opening']) < 0.005);

            if ($quiet) {
                continue;
            }

            $rows[] = [
                'employee'  => $employee,
                'statement' => $statement,
                'balances'  => $balances,
                'months'    => self::monthsServed($employee),
                'vested'    => self::isVested($employee),
            ];

            foreach (['opening', 'contribution', 'profit', 'withdrawn', 'closing'] as $key) {
                $totals[$key] += $statement['total'][$key];
            }

            $totals['employee'] += $balances['employee'];
            $totals['employer'] += $balances['employer'];
        }

        return [
            'rows'    => $rows,
            'totals'  => array_map(fn ($v) => round($v, 2), $totals),
            'liability' => self::ledgerLiability($to),
        ];
    }

    /**
     * Contributions month by month for one calendar year, set against what the
     * salary sheets of that year deducted and added.
     */
    public static function register(int $year): array
    {
        $rows = PF::where('status', 'Active')->whereIn('type', ['employee', 'employer'])
            ->whereBetween('date', ["$year-01-01", "$year-12-31"])
            ->get(['employee_id', 'date', 'share', 'amount']);

        $employees = Employee::whereIn('id', $rows->pluck('employee_id')->unique())
            ->orderBy('name')->get(['id', 'name', 'emp_id']);

        $members = $employees->map(function ($employee) use ($rows) {
            $mine   = $rows->where('employee_id', $employee->id);
            $months = [];

            for ($m = 1; $m <= 12; $m++) {
                $months[$m] = round((float) $mine->filter(fn ($r) => (int) substr((string) $r->date, 5, 2) === $m)->sum('amount'), 2);
            }

            return [
                'employee' => $employee,
                'months'   => $months,
                'own'      => round((float) $mine->where('share', self::EMPLOYEE)->sum('amount'), 2),
                'company'  => round((float) $mine->where('share', self::EMPLOYER)->sum('amount'), 2),
                'total'    => round((float) $mine->sum('amount'), 2),
            ];
        })->values();

        $yearId = \App\Models\Setting\Year::where('name', (string) $year)->value('id');
        $sheets = \App\Models\HR\SalaryGenerate::where('year_id', $yearId ?: 0)->whereIn('status', ['Generated', 'Paid']);
        $payroll = round((float) (clone $sheets)->sum('pf_amount') + (float) (clone $sheets)->sum('tetra_pf_amount'), 2);
        $total   = round((float) $members->sum('total'), 2);

        $months = [];

        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = round((float) $members->sum(fn ($row) => $row['months'][$m]), 2);
        }

        return [
            'year'       => $year,
            'rows'       => $members,
            'months'     => $months,
            'own'        => round((float) $members->sum('own'), 2),
            'company'    => round((float) $members->sum('company'), 2),
            'total'      => $total,
            'payroll'    => $payroll,
            'difference' => round($total - $payroll, 2),
        ];
    }

    /**
     * The control account (2170) as a ledger, and the proof that it equals the
     * members' own balances one by one.
     */
    public static function control(?string $from = null, ?string $to = null): array
    {
        $account = \App\Models\Account\LedgerAccount::where('code', ChartOfAccounts::PF_PAYABLE)->value('id') ?: 0;

        $query = fn () => DB::table('journal_lines as l')
            ->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('l.ledger_account_id', $account);

        $opening = $from ? round((float) $query()->where('e.date', '<', $from)
            ->selectRaw('COALESCE(SUM(l.credit - l.debit), 0) AS net')->value('net'), 2) : 0.0;

        $balance = $opening;

        $lines = $query()
            ->when($from, fn ($q) => $q->where('e.date', '>=', $from))
            ->when($to, fn ($q) => $q->where('e.date', '<=', $to))
            ->orderBy('e.date')->orderBy('e.id')->orderBy('l.id')
            ->get(['e.id as entry_id', 'e.entry_no', 'e.date', 'e.narration', 'l.debit', 'l.credit', 'l.party_type', 'l.party_id']);

        $books = $query()->when($to, fn ($q) => $q->where('e.date', '<=', $to))
            ->groupBy('l.party_type', 'l.party_id')
            ->get(['l.party_type', 'l.party_id', DB::raw('SUM(l.credit - l.debit) AS net')]);

        $fund = PF::where('status', 'Active')->when($to, fn ($q) => $q->whereDate('date', '<=', $to))->get()
            ->groupBy('employee_id')->map(fn ($rows) => round((float) $rows->sum(fn ($r) => $r->signedAmount()), 2));

        $byMember = $books->where('party_type', 'employee')->mapWithKeys(fn ($r) => [(int) $r->party_id => round((float) $r->net, 2)]);
        $ids      = $fund->keys()->merge($byMember->keys())->map(fn ($id) => (int) $id)->unique();
        $names    = Employee::whereIn('id', $ids->merge($lines->where('party_type', 'employee')->pluck('party_id'))->unique())
            ->get(['id', 'name', 'emp_id'])->keyBy('id');

        $lines = $lines->map(function ($line) use (&$balance, $names) {
            $balance      = round($balance + (float) $line->credit - (float) $line->debit, 2);
            $line->member = $line->party_type === 'employee' ? $names->get($line->party_id)?->name : null;
            $line->balance = $balance;

            return $line;
        });

        $members = $ids->map(function ($id) use ($fund, $byMember, $names) {
            $sub = (float) ($fund[$id] ?? 0);
            $gl  = (float) ($byMember[$id] ?? 0);

            return ['name' => $names->get($id)?->name ?: "Employee #$id", 'emp_id' => $names->get($id)?->emp_id,
                'fund' => round($sub, 2), 'books' => round($gl, 2), 'difference' => round($sub - $gl, 2)];
        })->filter(fn ($m) => abs($m['fund']) > 0.004 || abs($m['books']) > 0.004)->sortBy('name')->values();

        // Anything in the control account that names no member.
        $loose = round((float) $books->where('party_type', '!=', 'employee')->sum('net'), 2);

        if (abs($loose) > 0.004) {
            $members->push(['name' => 'Entries naming no member', 'emp_id' => null, 'fund' => 0.0,
                'books' => $loose, 'difference' => round(-$loose, 2)]);
        }

        return [
            'opening' => $opening,
            'lines'   => $lines,
            'debit'   => round((float) $lines->sum('debit'), 2),
            'credit'  => round((float) $lines->sum('credit'), 2),
            'closing' => $balance,
            'members' => $members,
            'fund'    => round((float) $members->sum('fund'), 2),
            'books'   => round((float) $members->sum('books'), 2),
            'agrees'  => $members->every(fn ($m) => abs($m['difference']) < 0.005),
        ];
    }

    /** What the books say the fund owes, which the total should match. */
    public static function ledgerLiability(?string $asAt = null): float
    {
        $account = \App\Models\Account\LedgerAccount::where('code', ChartOfAccounts::PF_PAYABLE)->value('id');

        if (!$account) {
            return 0.0;
        }

        return round((float) DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_lines.ledger_account_id', $account)
            ->when($asAt, fn ($q) => $q->where('journal_entries.date', '<=', substr($asAt, 0, 10)))
            ->selectRaw('COALESCE(SUM(journal_lines.credit - journal_lines.debit), 0) AS net')
            ->value('net'), 2);
    }

    public static function vestingMonths(): int
    {
        return (int) (gs('pf_employer_vesting_months') ?: 0);
    }

    public static function monthsServed(Employee $employee): int
    {
        if (!$employee->joindate) {
            return 0;
        }

        $joined = new \DateTimeImmutable((string) $employee->joindate);

        return max(0, (int) $joined->diff(new \DateTimeImmutable('today'))->y * 12
            + (int) $joined->diff(new \DateTimeImmutable('today'))->m);
    }

    /** Has the member served long enough to keep the company's share? */
    public static function isVested(Employee $employee): bool
    {
        $required = self::vestingMonths();

        return $required === 0 || self::monthsServed($employee) >= $required;
    }
}
