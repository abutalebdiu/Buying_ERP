<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Exports\ViewExport;
use App\Lib\FinancialYears;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Lib\ProvidentFund;
use App\Models\Account\Account;
use App\Models\Account\TransactionHistory;
use App\Models\Setting\GeneralSetting;
use App\Models\HR\Department;
use App\Models\HR\Employee;
use App\Models\HR\ProvidentFundTransaction;
use App\Models\Setting\Month;
use App\Models\Setting\Year;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Provident fund.
 *
 * How the scheme works, and why the code is shaped this way (Bangladesh Labour
 * Act 2006, s.264(9) and the rules made under it):
 *
 *   - a worker qualifies after a year's service;
 *   - the member contributes 7-8% of basic wages each month, deducted from pay;
 *   - the employer contributes an equal amount, which is a company cost and is
 *     never deducted from the employee;
 *   - the fund earns a return, credited to members periodically;
 *   - the whole balance — both shares plus profit — is payable on retirement,
 *     resignation or termination.
 *
 * The rate, the basis, the qualifying period and the profit rate are all
 * settings rather than constants, because a fund's trust deed may be more
 * generous than the statutory minimum. The defaults are the minimum.
 *
 * Money only crosses an account on a withdrawal. Monthly contributions are
 * internal: the employee's share is already withheld from the salary payment
 * and the employer's share is an accrual, so debiting an account for either
 * would take the same money out twice.
 */
class ProvidentFundController extends Controller
{
    use \App\Traits\AjaxTable;
    use \App\Traits\SyncsLedger;

    /** The ledger module id for a provident fund withdrawal. */
    private const MODULE = 27;

    protected function exportColumns(): array
    {
        return [
            'SL'          => null,
            'Date'        => fn ($t) => date('d-m-Y', strtotime($t->date)),
            'Employee ID' => 'employee.emp_id',
            'Employee'    => 'employee.name',
            'Type'        => fn ($t) => ucfirst($t->type),
            'Period'      => fn ($t) => trim(optional($t->month)->name . ' ' . optional($t->year)->name),
            'Credit'      => fn ($t) => in_array($t->type, ProvidentFundTransaction::CREDIT_TYPES, true)
                ? number_format((float) $t->amount, 2) : '',
            'Debit'       => fn ($t) => in_array($t->type, ProvidentFundTransaction::CREDIT_TYPES, true)
                ? '' : number_format((float) $t->amount, 2),
            'Balance'     => fn ($t) => number_format((float) $t->balance_after, 2),
            'Note'        => 'note',
        ];
    }

    /** The whole fund's ledger. */
    public function index(Request $request)
    {
        $query = ProvidentFundTransaction::active()
            ->with(['employee:id,name,emp_id,department_id', 'employee.department:id,name',
                    'month:id,name', 'year:id,name'])
            ->orderByDesc('date')
            ->orderByDesc('id');

        if ($request->employee_id) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->type) {
            $query->where('type', $request->type);
        }

        if ($request->department_id) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $request->department_id));
        }

        $this->applySearch($request, $query, ['note', 'employee.name', 'employee.emp_id']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Provident Fund Ledger')) {
            return $file;
        }

        $scoped = clone $query;
        $data['totalCredit'] = (clone $scoped)->reorder()
            ->whereIn('type', ProvidentFundTransaction::CREDIT_TYPES)->sum('amount');
        $data['totalDebit']  = (clone $scoped)->reorder()
            ->whereNotIn('type', ProvidentFundTransaction::CREDIT_TYPES)->sum('amount');

        $data['transactions'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.providentfunds.inc.table', $data)) {
            return $response;
        }

        $data['employees']   = Employee::active()->orderBy('name')->get(['id', 'name', 'emp_id']);
        $data['departments'] = Department::orderBy('position')->get(['id', 'name']);

        return view('admin.hr.providentfunds.view', $data);
    }

    /**
     * Every member with their balance — the screen that answers "what does the
     * fund owe, and to whom". Somebody who has left stays on it for as long as
     * the fund holds money for them.
     */
    public function members(Request $request)
    {
        // Balances for everyone in one query rather than one per employee.
        $credits = ProvidentFundTransaction::active()
            ->whereIn('type', ProvidentFundTransaction::CREDIT_TYPES)
            ->groupBy('employee_id')
            ->pluck(DB::raw('SUM(amount)'), 'employee_id');

        $debits = ProvidentFundTransaction::active()
            ->whereNotIn('type', ProvidentFundTransaction::CREDIT_TYPES)
            ->groupBy('employee_id')
            ->pluck(DB::raw('SUM(amount)'), 'employee_id');

        $holding = $credits->keys()->merge($debits->keys())->unique()
            ->filter(fn ($id) => abs((float) ($credits[$id] ?? 0) - (float) ($debits[$id] ?? 0)) > 0.004)
            ->values();

        $employees = Employee::query()
            ->where(fn ($q) => $q->where('status', 'Active')->orWhereIn('id', $holding))
            ->with('department:id,name')
            ->when($request->department_id, fn ($q) => $q->where('department_id', $request->department_id))
            ->when($request->search, fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$request->search}%")
                ->orWhere('emp_id', 'like', "%{$request->search}%")))
            ->orderBy('name')
            ->get();

        $data['members'] = $employees->map(function ($employee) use ($credits, $debits) {
            $employee->pf_balance   = round((float) ($credits[$employee->id] ?? 0) - (float) ($debits[$employee->id] ?? 0), 2);
            $employee->pf_eligible  = $employee->status === 'Active' && $employee->pfEligible();
            $employee->pf_own_share = $employee->pfEmployeeContribution($employee->id);
            $employee->pf_company   = $employee->pfEmployerContribution($employee->id);

            return $employee;
        });

        $data['fundTotal']   = $data['members']->sum('pf_balance');
        $data['departments'] = Department::orderBy('position')->get(['id', 'name']);

        return view('admin.hr.providentfunds.members', $data);
    }

    /** One member's passbook for a period, both sides, with running balances. */
    public function statement(Employee $employee)
    {
        [$from, $to] = $this->period(request());

        $employee->load('department');

        return $this->report('member', [
            'employee'  => $employee,
            'statement' => ProvidentFund::statement($employee->id, $from, $to),
            'balance'   => ProvidentFundTransaction::balanceFor($employee->id),
            'from'      => $from,
            'to'        => $to,
        ], 'Provident Fund Member Statement', 'pf-statement-' . $employee->id, 'admin.hr.providentfunds.statement');
    }

    /** Contributions month by month, set against the salary sheets. */
    public function register(Request $request)
    {
        $request->validate(['year' => 'nullable|integer|min:2000|max:2100']);

        $year = (int) ($request->year ?: date('Y'));

        return $this->report('register', [
            'register' => ProvidentFund::register($year),
            'years'    => Year::orderBy('name', 'DESC')->pluck('name'),
            'from'     => "$year-01-01",
            'to'       => "$year-12-31",
        ], 'Provident Fund Contribution Register', "pf-register-$year", 'admin.hr.providentfunds.register');
    }

    /** The control account, and its agreement with the members' balances. */
    public function reconciliation(Request $request)
    {
        [$from, $to] = $this->period($request);

        return $this->report('control', [
            'control' => ProvidentFund::control($from, $to),
            'from'    => $from,
            'to'      => $to,
        ], 'Provident Fund Control Account', 'pf-control-account', 'admin.hr.providentfunds.reconciliation');
    }

    /** @return array{0: ?string, 1: ?string} */
    private function period(Request $request): array
    {
        $request->validate([
            'from' => 'nullable|date',
            'to'   => 'nullable|date|after_or_equal:from',
        ]);

        $day = fn (string $key) => $request->filled($key) ? date('Y-m-d', strtotime($request->input($key))) : null;

        return [$day('from'), $day('to')];
    }

    /** The same table on screen, in the PDF and in the Excel sheet. */
    private function report(string $table, array $data, string $title, string $file, string $screen)
    {
        $data += ['table' => 'report.providentfund.' . $table, 'title' => $title, 'excel' => false];

        if (request()->has('pdf')) {
            return Pdf::loadView('report.providentfund.pdf', $data)
                ->setPaper('a4', 'landscape')->download("$file.pdf");
        }

        if (request()->has('excel')) {
            return Excel::download(new ViewExport('report.providentfund.excel', ['excel' => true] + $data), "$file.xlsx");
        }

        return view($screen, $data);
    }

    /**
     * What each employee already had in the fund when the books started, both
     * sides of it. One screen for everybody, because it is typed in once, at
     * the start.
     */
    public function openingForm()
    {
        $existing = ProvidentFundTransaction::active()->where('type', 'opening')
            ->groupBy('employee_id', 'share')
            ->get(['employee_id', 'share', DB::raw('SUM(amount) as total')])
            ->groupBy('employee_id')
            ->map(fn ($rows) => $rows->pluck('total', 'share'));

        return view('admin.hr.providentfunds.opening', [
            'employees' => Employee::orderByRaw("status = 'Active' desc")->orderBy('name')
                ->get(['id', 'name', 'emp_id', 'status', 'opening_pf_amount']),
            'existing'  => $existing,
            'date'      => FinancialYears::openingDate(),
        ]);
    }

    /**
     * Each side of an opening balance is recorded once: a second one would
     * silently double what the fund owes. All the rows save, or none.
     */
    public function openingStore(Request $request)
    {
        // A single employee may also be posted as employee_id + amounts.
        if ($request->filled('employee_id')) {
            $request->merge(['rows' => [(int) $request->employee_id => [
                'own' => $request->amount, 'company' => $request->company_amount,
            ]]]);
        }

        $request->validate([
            'date'           => [FinancialYears::openingDate() ? 'nullable' : 'required', 'date'],
            'rows'           => 'required|array',
            'rows.*.own'     => 'nullable|numeric|min:0|max:999999999',
            'rows.*.company' => 'nullable|numeric|min:0|max:999999999',
            'note'           => 'nullable|string|max:500',
        ], [], ['rows.*.own' => 'member share', 'rows.*.company' => 'company share']);

        // The journal books a brought-forward balance on the opening date of
        // the books; the row carries the same date so the reports agree.
        $date  = FinancialYears::openingDate() ?: $request->date;
        $names = Employee::whereIn('id', array_keys($request->rows))->pluck('name', 'id');
        $new   = [];

        foreach ($request->rows as $employeeId => $row) {
            foreach ([ProvidentFund::EMPLOYEE => 'own', ProvidentFund::EMPLOYER => 'company'] as $share => $field) {
                $amount = round((float) ($row[$field] ?? 0), 2);

                if ($amount <= 0) {
                    continue;
                }

                if (!isset($names[$employeeId])) {
                    return back()->withErrors(['rows' => 'An employee on the list no longer exists.'])->withInput();
                }

                $exists = ProvidentFundTransaction::active()->where('employee_id', $employeeId)
                    ->where('type', 'opening')->where('share', $share)->exists();

                if ($exists) {
                    return back()->withErrors(['rows' => $names[$employeeId] . ' already has an opening balance for the '
                        . ($share === ProvidentFund::EMPLOYEE ? 'member' : 'company') . ' share.'])->withInput();
                }

                $new[] = [$employeeId, $share, $amount];
            }
        }

        if (!$new) {
            return back()->withErrors(['rows' => 'Enter at least one amount.'])->withInput();
        }

        try {
            DB::transaction(function () use ($new, $date, $request) {
                foreach ($new as [$employeeId, $share, $amount]) {
                    $this->record($employeeId, 'opening', $amount, $date, [
                        'share' => $share,
                        'note'  => $request->note ?: 'Opening balance',
                    ]);
                }
            });
        } catch (\Throwable $e) {
            return back()->withErrors(['rows' => 'Nothing was saved: ' . $e->getMessage()])->withInput();
        }

        $total = array_sum(array_column($new, 2));

        return to_route('admin.providentfund.members')->withNotify([['success',
            'Opening balances recorded, total ' . number_format($total, 2)]]);
    }

    /** Crediting the year's return to every member holding a balance. */
    public function profitForm()
    {
        return view('admin.hr.providentfunds.profit', [
            'years' => Year::orderBy('name', 'DESC')->get(['id', 'name']),
            'rate'  => gs('pf_profit_rate'),
        ]);
    }

    public function profitStore(Request $request)
    {
        $request->validate([
            'date'    => 'required|date',
            'year_id' => 'required|exists:years,id',
            'rate'    => 'required|numeric|min:0|max:100',
            'note'    => 'nullable|string',
        ]);

        $rate = (float) $request->rate;

        // Whoever the fund holds money for, whether or not they still work here.
        $employees = Employee::whereIn('id', ProvidentFundTransaction::active()->distinct()->pluck('employee_id'))
            ->get(['id', 'joindate', 'pf_allow']);

        $credited = 0;
        $total    = 0.0;

        DB::beginTransaction();
        try {
            foreach ($employees as $employee) {
                // Guard against crediting the same year twice.
                $already = ProvidentFundTransaction::where('employee_id', $employee->id)
                    ->where('type', 'profit')->where('year_id', $request->year_id)
                    ->where('status', 'Active')->exists();

                if ($already) {
                    continue;
                }

                // One row per side (Step 9): each share earns on its own
                // balance, so a member can be told how much of their fund is
                // their money and how much the company's — and so the company
                // share can be forfeited on its own if it ever has to be.
                //
                // Profit follows the balance rather than eligibility: someone
                // who has stopped contributing still earns on what is theirs.
                $any = false;

                foreach (\App\Lib\ProvidentFund::SHARES as $share) {
                    // The balance on the day the profit is dated, not today's.
                    $balance = ProvidentFund::shareBalance($employee->id, $share, $request->date);

                    if ($balance <= 0) {
                        continue;
                    }

                    $profit = round($balance * $rate / 100, 2);

                    if ($profit <= 0) {
                        continue;
                    }

                    $this->record($employee->id, 'profit', $profit, $request->date, [
                        'year_id' => $request->year_id,
                        'share'   => $share,
                        'note'    => ($request->note ?: "Profit at {$rate}%") . ' — ' . $share . ' share',
                    ]);

                    $total += $profit;
                    $any = true;
                }

                if ($any) {
                    $credited++;
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'No profit was credited: ' . $e->getMessage()])->withInput();
        }

        if (! $credited) {
            return back()->withNotify([['error', 'Nothing to credit — no member holds a balance, or the year is already done.']]);
        }

        return to_route('admin.providentfund.members')->withNotify([['success',
            "Profit credited to {$credited} members, total " . number_format($total, 2)]]);
    }

    /**
     * Paying money out. The only movement that leaves an account, so the only
     * one that writes to the shared ledger.
     */
    public function withdrawalForm(Request $request)
    {
        $request->validate(['employee_id' => 'required|exists:employees,id']);

        $employee = Employee::findOrFail($request->employee_id);

        return view('admin.hr.providentfunds.withdrawal', [
            'employee' => $employee,
            'balances' => ProvidentFund::balances($employee->id),
        ]);
    }

    /**
     * The member's money and the company's are paid out of their own sides, and
     * each side gets its own entry. A single `amount` takes the member's share
     * first and the rest from the company's.
     */
    public function withdrawalStore(Request $request)
    {
        $request->validate([
            'employee_id'       => 'required|exists:employees,id',
            'date'              => 'required|date',
            'amount'            => 'required_without_all:own_amount,company_amount|nullable|numeric|min:0.01',
            'own_amount'        => 'nullable|numeric|min:0',
            'company_amount'    => 'nullable|numeric|min:0',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'account_id'        => 'required|exists:accounts,id',
            'note'              => 'nullable|string',
        ]);

        $balances = ProvidentFund::balances($request->employee_id);
        $refuse   = fn (string $field, string $message) => back()->withErrors([$field => $message])->withInput();

        if ($request->filled('own_amount') || $request->filled('company_amount')) {
            $parts = [
                ProvidentFund::EMPLOYEE => round((float) $request->own_amount, 2),
                ProvidentFund::EMPLOYER => round((float) $request->company_amount, 2),
            ];
        } else {
            $amount = round((float) $request->amount, 2);

            if ($amount > $balances['total'] + 0.001) {
                return $refuse('amount', 'The fund holds only ' . number_format($balances['total'], 2) . ' for this employee.');
            }

            $own   = round(min($amount, max(0, $balances['employee'])), 2);
            $parts = [ProvidentFund::EMPLOYEE => $own, ProvidentFund::EMPLOYER => round($amount - $own, 2)];
        }

        // A fund cannot pay out money it does not hold on that side.
        foreach ($parts as $share => $amount) {
            if ($amount > $balances[$share] + 0.001) {
                $own = $share === ProvidentFund::EMPLOYEE;

                return $refuse($own ? 'own_amount' : 'company_amount', 'The ' . ($own ? 'member' : 'company')
                    . ' share is only ' . number_format($balances[$share], 2) . '.');
            }
        }

        $total = round(array_sum($parts), 2);

        if ($total <= 0) {
            return $refuse('own_amount', 'Enter an amount to pay.');
        }

        DB::beginTransaction();
        try {
            foreach (array_filter($parts, fn ($amount) => $amount > 0) as $share => $amount) {
                $this->record($request->employee_id, 'withdrawal', $amount, $request->date, [
                    'share'             => $share,
                    'payment_method_id' => $request->payment_method_id,
                    'account_id'        => $request->account_id,
                    'note'              => ($request->note ?: 'Provident fund withdrawal') . ' — '
                        . ($share === ProvidentFund::EMPLOYEE ? 'member' : 'company') . ' share',
                ]);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return $refuse('error', 'Nothing was paid: ' . $e->getMessage());
        }

        return to_route('admin.providentfund.statement', $request->employee_id)
            ->withNotify([['success', 'Withdrawal of ' . number_format($total, 2) . ' recorded']]);
    }

    /**
     * Deleting a movement.
     *
     * A contribution written by payroll is not deleted here — it belongs to a
     * salary run, and removing it would leave the payslip claiming a deduction
     * the fund never received.
     */
    public function destroy(ProvidentFundTransaction $providentfund)
    {
        if ($providentfund->salary_generate_id) {
            return back()->withNotify([['error',
                'This contribution came from a salary run — remove it by editing that salary, not here.']]);
        }

        DB::beginTransaction();
        try {
            $employeeId = $providentfund->employee_id;

            // Money already paid out cannot have its source taken from under it.
            if (in_array($providentfund->type, ProvidentFundTransaction::CREDIT_TYPES, true)) {
                $left = ProvidentFund::shareBalance($employeeId, $providentfund->share) - (float) $providentfund->amount;

                if ($left < -0.004) {
                    DB::rollBack();

                    return back()->withNotify([['error',
                        'This entry cannot be removed: part of it has already been paid out. Delete the withdrawal first.']]);
                }
            }

            $providentfund->deleted_id = auth('admin')->id();
            $providentfund->save();
            $providentfund->delete();

            ProvidentFundTransaction::rebuildBalances($employeeId);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withNotify([['error', 'Could not delete: ' . $e->getMessage()]]);
        }

        return back()->withNotify([['success', 'Entry removed']]);
    }

    /** The scheme's own rules, kept out of the very long general settings form. */
    public function settings()
    {
        return view('admin.hr.providentfunds.setting');
    }

    public function settingsUpdate(Request $request)
    {
        $request->validate([
            'pf_rate'               => 'required|numeric|min:0|max:100',
            'pf_employer_rate'      => 'required|numeric|min:0|max:100',
            'pf_basis'              => 'required|in:basic,gross',
            'pf_eligibility_months' => 'required|integer|min:0|max:120',
            'pf_profit_rate'        => 'required|numeric|min:0|max:100',
        ]);

        $general = GeneralSetting::first();
        $general->fill($request->only([
            'pf_rate', 'pf_employer_rate', 'pf_basis', 'pf_eligibility_months', 'pf_profit_rate',
        ]))->save();

        // gs() reads a cached singleton; without this the screen would keep
        // showing the old rate until the cache happened to expire.
        Cache::forget('GeneralSetting');

        return back()->withNotify([['success', 'Provident fund settings updated']]);
    }

    /**
     * Write one movement and refresh the member's running balance.
     *
     * Callers own the transaction. Every write goes through here so that
     * balance_after can never be forgotten.
     */
    /**
     * The whole fund: how it moved over a period, and each member's part.
     *
     * Checked against 2170 Provident Fund Payable, which is what the books
     * say is owed. The two must match, or money has gone into the fund
     * without a journal entry.
     */
    public function fundStatement(Request $request)
    {
        [$from, $to] = $this->period($request);

        return $this->report('fund', [
            'fund'    => ProvidentFund::fund($from, $to),
            'from'    => $from,
            'to'      => $to,
            'vesting' => ProvidentFund::vestingMonths(),
        ], 'Provident Fund Statement', 'pf-fund-statement', 'admin.hr.providentfunds.fund');
    }

    public function forfeitForm(Request $request)
    {
        $request->validate(['employee_id' => 'required|exists:employees,id']);

        $employee = Employee::findOrFail($request->employee_id);

        return view('admin.hr.providentfunds.forfeit', [
            'employee' => $employee,
            'balances' => \App\Lib\ProvidentFund::balances($employee->id),
            'months'   => \App\Lib\ProvidentFund::monthsServed($employee),
            'vesting'  => \App\Lib\ProvidentFund::vestingMonths(),
            'vested'   => \App\Lib\ProvidentFund::isVested($employee),
        ]);
    }

    /**
     * Take back the company's share when somebody leaves before it is theirs.
     *
     * Always by hand — that was the answer to Step 0 Q6. The screen says how
     * long they served and what the setting is, and an admin decides. The
     * money goes back where it came from: the liability falls and so does the
     * payroll cost that created it.
     */
    public function forfeit(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'amount'      => 'required|numeric|gt:0',
            'date'        => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'note'        => 'nullable|string|max:500',
        ]);

        $employee = Employee::findOrFail($request->employee_id);
        $company  = \App\Lib\ProvidentFund::shareBalance($employee->id, \App\Lib\ProvidentFund::EMPLOYER);
        $amount   = round((float) $request->amount, 2);

        if ($amount > $company + 0.009) {
            return back()->withNotify([['error',
                'The company share is only ' . number_format($company, 2) . '.']])->withInput();
        }

        DB::transaction(function () use ($employee, $amount, $request) {
            $row = $this->record($employee->id, 'withdrawal', $amount, $request->date, [
                'share' => \App\Lib\ProvidentFund::EMPLOYER,
                'note'  => $request->note ?: 'Unvested company share forfeited',
            ]);

            // No cash moves, so this posts its own entry: the fund owes less,
            // and the payroll cost that put it there is given back.
            \App\Lib\Journal::post('pf.forfeit', $row->id, [
                'date'      => $request->date,
                'narration' => 'Provident fund company share forfeited — ' . $employee->name,
                'lines'     => [
                    ['account' => \App\Lib\ChartOfAccounts::PF_PAYABLE, 'debit' => $amount,
                        'party_type' => 'employee', 'party_id' => $employee->id],
                    ['account' => \App\Lib\ChartOfAccounts::PF_COMPANY, 'credit' => $amount],
                ],
            ]);
        });

        return to_route('admin.providentfund.statement', $employee->id)->withNotify([['success',
            number_format($amount, 2) . ' of the company share was forfeited']]);
    }

    private function record($employeeId, string $type, float $amount, $date, array $extra = []): ProvidentFundTransaction
    {
        $transaction = ProvidentFundTransaction::create(array_merge([
            'employee_id'   => $employeeId,
            'date'          => $date,
            'type'          => $type,
            'amount'        => $amount,
            'balance_after' => 0,   // set by rebuildBalances below
            'entry_id'      => auth('admin')->id(),
            'status'        => 'Active',
        ], $extra));

        ProvidentFundTransaction::rebuildBalances($employeeId);

        return $transaction->fresh();
    }
}
