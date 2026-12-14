<?php

namespace App\Lib;

use App\Models\Account\TransactionHistory;
use App\Models\Expense\Expense;
use App\Models\HR\ArrearSalary;
use App\Models\HR\Attendance;
use App\Models\HR\AttendanceApplication;
use App\Models\HR\ConveyanceAllowance;
use App\Models\HR\Employee;
use App\Models\HR\FestivalBonusDetail;
use App\Models\HR\Loan;
use App\Models\HR\LoanReturn;
use App\Models\HR\OverTimeAllowance;
use App\Models\HR\ProvidentFundTransaction;
use App\Models\HR\SalaryAdvance;
use App\Models\HR\SalaryDeduction;
use App\Models\HR\SalaryGenerate;
use App\Models\HR\SalaryIncrement;
use App\Models\HR\SalaryPaymentHistory;
use App\Models\Order\Order;
use App\Models\Order\Quotation;
use App\Models\Requisition;
use App\Models\Service\ServiceInvoice;
use App\Models\Setting\Month;
use App\Models\Setting\Year;
use Illuminate\Support\Collection;

/**
 * Everything on file about one employee, for their show page.
 *
 * The history tabs list every record whatever its state. The totals count only
 * what is real money: pending, refused, cancelled and deleted rows are shown
 * but never added up.
 */
class EmployeeStatistics
{
    private const NOT_MONEY = ['Pending', 'Cancel', 'Canceled', 'Cancelled', 'Rejected', 'Deleted'];

    public static function build(Employee $employee): array
    {
        $id   = $employee->id;
        $mine = fn (string $model) => $model::where('employee_id', $id)->orderByDesc('id')->get();

        $sheets      = $mine(SalaryGenerate::class);
        $salaryPaid  = $mine(SalaryPaymentHistory::class);
        $advances    = $mine(SalaryAdvance::class);
        $loans       = $mine(Loan::class);
        $loanReturns = $mine(LoanReturn::class);
        $conveyance  = $mine(ConveyanceAllowance::class);
        $overtime    = $mine(OverTimeAllowance::class);
        $bonuses     = FestivalBonusDetail::with('festivalbonus')->where('employee_id', $id)->orderByDesc('id')->get();
        $increments  = $mine(SalaryIncrement::class);
        $arrears     = $mine(ArrearSalary::class);
        $deductions  = $mine(SalaryDeduction::class);
        $fund        = $mine(ProvidentFundTransaction::class);
        $attendance  = Attendance::where('employee_id', $id)->orderByDesc('date')->get();
        $leaves      = AttendanceApplication::with('leavetype:id,name')->where('employee_id', $id)->orderByDesc('id')->get();
        // An expense names its employee in either column, by how it was entered.
        $expenses     = Expense::where(fn ($q) => $q->where('employee_id', $id)->orWhere('expense_by', (string) $id))
            ->orderByDesc('id')->get();
        $requisitions = $mine(Requisition::class);
        $quotations   = $mine(Quotation::class);
        $bills        = $mine(ServiceInvoice::class);
        $orders       = Order::with('customer:id,name,company_name')->where('reference_id', $id)->orderByDesc('date')->get();
        $cash         = TransactionHistory::active()->with('moduletype', 'account')
            ->where('client_id', $id)
            // `client_id` is a customer or supplier for other modules.
            ->whereIn('module_id', array_keys(CashJournal::PARTY, 'employee', true))
            ->orderByDesc('date')->orderByDesc('id')->get();

        $counted = fn (Collection $rows) => $rows->reject(
            fn ($r) => in_array($r->status, self::NOT_MONEY, true)
                || in_array($r->approval_status ?? null, self::NOT_MONEY, true));
        $total = fn (Collection $rows, string $column = 'amount') => round((float) $counted($rows)->sum($column), 2);

        $approvedLoans = $loans->where('status', 'Approved');
        $liveSheets    = $sheets->whereIn('status', ['Generated', 'Paid']);
        $liveOrders    = $counted($orders);
        $approvedLeave = $leaves->where('status', 'Approved');
        $thisMonth     = now()->format('Y-m');

        $pending = [];
        foreach (array_keys(EmployeeRequests::TYPES) as $type) {
            $count = EmployeeRequests::pending($type)->where('employee_id', $id)->count();

            if ($count) {
                $pending[EmployeeRequests::TYPES[$type]['label']] = $count;
            }
        }

        $earned = round((float) $liveSheets->sum('payable_amount'), 2);
        $paid   = $total($salaryPaid);

        return [
            'salary'  => round((float) $employee->grosssalary(), 2),
            'loanDue' => EmployeeLoans::outstanding($id),
            'fund'    => ProvidentFund::balances($id),
            'pay'     => [
                'sheets'     => $liveSheets->count(),
                'earned'     => $earned,
                'paid'       => $paid,
                'unpaid'     => max(0, round($earned - $paid, 2)),
                'overtime'   => $total($overtime),
                'bonus'      => round((float) $counted($bonuses)
                    ->filter(fn ($b) => $b->festivalbonus?->status !== 'Deleted')->sum('amount'), 2),
                'deductions' => $total($deductions),
                'cash'       => round((float) $cash->where('cdf_type', 'debit')->sum('amount'), 2),
                'received'   => round((float) $cash->where('cdf_type', 'credit')->sum('amount'), 2),
            ],
            'claims' => [
                'advance'    => $total($advances),
                'loan'       => round((float) $approvedLoans->sum('total_amount'), 2),
                'repaid'     => round((float) $employee->loanpaid($id), 2),
                'conveyance' => round((float) $counted($conveyance)->sum('amount'), 2),
                'expense'    => round((float) $counted($expenses)->sum('total_amount'), 2),
            ],
            'work' => [
                'present'      => $attendance->count(),
                'month'        => $attendance->filter(fn ($a) => str_starts_with((string) $a->date, $thisMonth))->count(),
                'leave'        => (float) $approvedLeave->sum('day'),
                'requisitions' => $requisitions->count(),
                'quotations'   => $quotations->count(),
                'bills'        => $bills->count(),
                'billed'       => round((float) $counted($bills)->sum(fn ($b) => $b->billed()), 2),
                'orders'       => $liveOrders->count(),
                'sales'        => round((float) $liveOrders->sum('totalamount'), 2),
                'commission'   => round((float) $liveOrders->sum('commission_amount'), 2),
            ],
            'pending' => $pending,
            'trend'   => self::trend($cash),
            'tabs'    => self::tabs(compact('sheets', 'salaryPaid', 'advances', 'loans', 'loanReturns', 'conveyance',
                'overtime', 'bonuses', 'increments', 'arrears', 'deductions', 'fund', 'attendance', 'leaves',
                'expenses', 'requisitions', 'quotations', 'bills', 'orders', 'cash')),
        ];
    }

    /** Money paid to and received from the employee, the last twelve months. */
    private static function trend(Collection $cash): array
    {
        $out = [];

        for ($i = 11; $i >= 0; $i--) {
            $month = now()->startOfMonth()->subMonths($i);
            $rows  = $cash->filter(fn ($r) => str_starts_with((string) $r->date, $month->format('Y-m')));

            $out[] = [
                'label'    => $month->format('M y'),
                'paid'     => round((float) $rows->where('cdf_type', 'debit')->sum('amount'), 2),
                'received' => round((float) $rows->where('cdf_type', 'credit')->sum('amount'), 2),
            ];
        }

        return $out;
    }

    /**
     * The history tables, each as headings and ready-to-print rows.
     *
     * A column is [heading, value, type]; type is text, money or link
     * (value then returns [text, route name, parameter]).
     *
     * @return array<string, array{label: string, groups: array}>
     */
    private static function tabs(array $d): array
    {
        $months = Month::pluck('name', 'id');
        $years  = Year::pluck('name', 'id');
        $period = fn ($m, $y) => trim(($months[$m] ?? '') . ' ' . ($years[$y] ?? '')) ?: '—';
        $date   = fn ($v) => $v ? date('d M Y', strtotime((string) $v)) : '—';
        $col    = fn (string $head, callable $value, string $type = 'text') => [$head, $value, $type];
        $money  = fn (string $head, string $field) => [$head, fn ($r) => (float) $r->{$field}, 'money'];
        $on     = fn (string $field = 'date') => ['Date', fn ($r) => $date($r->{$field}), 'text'];
        $status = ['Status', fn ($r) => $r->approval_status && $r->approval_status !== 'Approved' ? $r->approval_status : $r->status, 'text'];
        $link   = fn (string $head, string $field, string $route) => [$head, fn ($r) => [$r->{$field} ?: '#' . $r->id, $route, $r->id], 'link'];
        $table  = fn (string $title, Collection $rows, array $columns) => compact('title', 'rows', 'columns');

        $tabs = [
            'salary' => ['label' => 'Salary', 'groups' => [
                $table('Salary sheets', $d['sheets'], [
                    $col('Month', fn ($r) => $period($r->month_id, $r->year_id)),
                    $money('Salary', 'salary_amount'), $money('Bonus', 'bonus_amount'), $money('Arrear', 'arrear_amount'),
                    $money('Overtime', 'overtime_amount'), $money('Advance', 'advance_salary_amount'),
                    $money('Loan', 'loan_amount'), $money('Fine', 'fine_amount'), $money('Provident Fund', 'pf_amount'),
                    $money('Payable', 'payable_amount'), $col('Status', fn ($r) => $r->status),
                ]),
                $table('Salary payments', $d['salaryPaid'], [
                    $on(), $col('Invoice', fn ($r) => $r->invoice_no), $money('Amount', 'amount'), $col('Status', fn ($r) => $r->status),
                ]),
            ]],
            'changes' => ['label' => 'Increment & Deduction', 'groups' => [
                $table('Salary increments', $d['increments'], [
                    $on(), $col('Effective', fn ($r) => $period($r->effective_month_id, $r->effective_year_id)),
                    $money('Previous', 'previous_amount'), $money('Increment', 'increment_amount'), $money('New Salary', 'new_amount'),
                    $col('Status', fn ($r) => $r->status),
                ]),
                $table('Arrears', $d['arrears'], [
                    $col('Paid In', fn ($r) => $period($r->month_id, $r->year_id)),
                    $col('For', fn ($r) => $period($r->arrear_month_id, $r->arrear_year_id)),
                    $money('Amount', 'amount'), $col('Note', fn ($r) => $r->note), $col('Status', fn ($r) => $r->status),
                ]),
                $table('Deductions', $d['deductions'], [
                    $on(), $col('Month', fn ($r) => $period($r->month_id, $r->year_id)),
                    $money('Amount', 'amount'), $col('Note', fn ($r) => $r->note), $col('Status', fn ($r) => $r->status),
                ]),
            ]],
            'allowance' => ['label' => 'Allowance & Bonus', 'groups' => [
                $table('Conveyance', $d['conveyance'], [
                    $on(), $col('From – To', fn ($r) => trim($r->from_place . ' → ' . $r->to_place, ' →')),
                    $money('Claimed', 'claimed_amount'), $money('Amount', 'amount'), $status,
                ]),
                $table('Overtime', $d['overtime'], [
                    $on(), $link('Invoice', 'invoice_no', 'admin.overtimeallowance.show'),
                    $money('Amount', 'amount'), $col('Note', fn ($r) => $r->note), $col('Status', fn ($r) => $r->status),
                ]),
                $table('Festival bonus', $d['bonuses'], [
                    $col('Date', fn ($r) => $date($r->festivalbonus?->date)),
                    $money('Amount', 'amount'), $col('Status', fn ($r) => $r->status),
                ]),
            ]],
            'loan' => ['label' => 'Advance & Loan', 'groups' => [
                $table('Salary advances', $d['advances'], [
                    $on(), $col('Invoice', fn ($r) => $r->invoice_no), $col('Month', fn ($r) => $period($r->month_id, $r->year_id)),
                    $money('Amount', 'amount'), $col('Status', fn ($r) => $r->status),
                ]),
                $table('Loans', $d['loans'], [
                    $on(), $col('Invoice', fn ($r) => $r->invoice_no), $money('Amount', 'amount'), $money('Interest', 'interest'),
                    $money('Total', 'total_amount'), $money('Monthly Instalment', 'monthly_settlement'), $col('Status', fn ($r) => $r->status),
                ]),
                $table('Loan returns', $d['loanReturns'], [
                    $on(), $link('Invoice', 'invoice_no', 'admin.loanreturn.show'), $money('Amount', 'amount'),
                    $col('Note', fn ($r) => $r->note), $col('Status', fn ($r) => $r->status),
                ]),
            ]],
            'fund' => ['label' => 'Provident Fund', 'groups' => [
                $table('Provident fund entries', $d['fund'], [
                    $on(), $col('Type', fn ($r) => ucfirst((string) $r->type)), $col('Share', fn ($r) => ucfirst((string) $r->share)),
                    $money('Amount', 'amount'), $col('Note', fn ($r) => $r->note), $col('Status', fn ($r) => $r->status),
                ]),
            ]],
            'attendance' => ['label' => 'Attendance & Leave', 'groups' => [
                $table('Attendance', $d['attendance'], [
                    $on(), $col('In', fn ($r) => $r->in_time ?: '—'), $col('Out', fn ($r) => $r->out_time ?: '—'),
                    $col('Hours', fn ($r) => $r->total_hour ?: '—'), $col('Note', fn ($r) => $r->note), $col('Status', fn ($r) => $r->status),
                ]),
                $table('Leave applications', $d['leaves'], [
                    $col('Type', fn ($r) => $r->leavetype?->name ?: '—'), $col('From', fn ($r) => $date($r->start_date)),
                    $col('To', fn ($r) => $date($r->end_time)), $col('Days', fn ($r) => $r->day),
                    $col('Reason', fn ($r) => $r->reason), $col('Status', fn ($r) => $r->status),
                ]),
            ]],
            'expense' => ['label' => 'Expense', 'groups' => [
                $table('Expenses', $d['expenses'], [
                    $on(), $link('Invoice', 'invoice_no', 'admin.expense.show'), $col('Note', fn ($r) => $r->note),
                    $money('Amount', 'total_amount'), $status,
                ]),
            ]],
            'documents' => ['label' => 'Sales & Documents', 'groups' => [
                $table('Orders referred', $d['orders'], [
                    $on(), $link('Invoice', 'invoice_no', 'admin.order.show'),
                    $col('Customer', fn ($r) => $r->customer?->company_name ?: $r->customer?->name),
                    $money('Amount', 'totalamount'), $money('Due', 'order_due'), $money('Commission', 'commission_amount'),
                    $col('Payment', fn ($r) => $r->payment_status),
                ]),
                $table('Quotations', $d['quotations'], [
                    $on(), $link('QID', 'qid', 'admin.quotation.show'), $money('Amount', 'totalamount'), $status,
                ]),
                $table('Requisitions', $d['requisitions'], [
                    $on(), $link('RUID', 'ruid', 'admin.requisition.show'), $col('Qty', fn ($r) => $r->total_qty + 0), $status,
                ]),
                $table('Service bills', $d['bills'], [
                    $on(), $link('Invoice', 'invoice_no', 'admin.serviceinvoice.show'),
                    ['Billed', fn ($r) => $r->billed(), 'money'], $money('Due', 'service_due'), $status,
                ]),
            ]],
            'cash' => ['label' => 'Money Transactions', 'groups' => [
                $table('Cash book', $d['cash'], [
                    $on(), $col('T. No', fn ($r) => $r->txt_no), $col('Type', fn ($r) => $r->moduletype?->name),
                    $col('Account', fn ($r) => $r->account?->title),
                    ['Paid to Employee', fn ($r) => $r->cdf_type === 'debit' ? (float) $r->amount : 0.0, 'money'],
                    ['Received', fn ($r) => $r->cdf_type === 'credit' ? (float) $r->amount : 0.0, 'money'],
                    $col('Note', fn ($r) => $r->note),
                ]),
            ]],
        ];

        return $tabs;
    }
}
