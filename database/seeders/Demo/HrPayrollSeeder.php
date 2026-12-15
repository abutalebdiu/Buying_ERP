<?php

namespace Database\Seeders\Demo;

use App\Http\Controllers\Admin\HR\EmployeeRequestController;
use App\Http\Controllers\Admin\HR\SalaryGenerateController;
use App\Models\Account\CashAdvance;
use App\Models\Account\DepositCashAdvance;
use App\Models\Account\ReturnCashAdvance;
use App\Models\HR\ArrearSalary;
use App\Models\HR\ConveyanceAllowance;
use App\Models\HR\ConveyanceAllowancePayment;
use App\Models\HR\Employee;
use App\Models\HR\Loan;
use App\Models\HR\LoanReturn;
use App\Models\HR\OverTimeAllowance;
use App\Models\HR\SalaryAdvance;
use App\Models\HR\SalaryBonusSetup;
use App\Models\HR\SalaryDeduction;
use App\Models\HR\SalaryGenerate;
use App\Models\HR\SalaryIncrement;
use App\Models\HR\SalaryPaymentHistory;
use App\Models\HR\SalarySetup;
use App\Models\HR\SalaryType;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Stage: HR, payroll and company assets.
 *
 * Everything is written as dated events and played in date order (see HrTimeline), through the Eloquent models and the
 * screens' own controllers, so the books post themselves exactly as they do on screen:
 *
 *   HrAttendanceSeeder  holidays, weekly off, attendance, leave, corrections
 *   this class          salary heads and setups, raises, advances, loan, overtime, conveyance, arrear, bonus, fines,
 *                       payroll for October and November (generated and paid from the DTB account), staff cash advances
 *   HrAssetsSeeder      asset categories, assets, custody, repairs, depreciation, a sale, vehicles
 *   HrPeopleSeeder      performance reviews, recruitment, trips
 *
 * December payroll is not generated: the month is still running.
 */
class HrPayrollSeeder extends Seeder
{
    use HrKit;

    /** Overtime paid for: [emp, date, amount, note, how] ("cash" = paid on the spot from Cash in Hand; null = paid with that month's salary). */
    public const OVERTIME = [
        ['EMP-009', '2026-10-22', 2000, 'Pre-shipment inspection of the hoodie order after hours', null],
        ['EMP-015', '2026-10-26', 1500, 'Sample parcels packed and sent to buyers after hours', 'cash'],
        ['EMP-009', '2026-10-28', 1500, 'Inline inspection report writing and re-check', null],
        ['EMP-015', '2026-10-28', 1200, 'Loading and unloading of fabric rolls for the lab', null],
        ['EMP-009', '2026-11-05', 2500, 'Final inspection of the cardigan lots, stayed with the factory shift', null],
        ['EMP-009', '2026-11-12', 1800, 'Re-inspection after rework', null],
        ['EMP-015', '2026-11-18', 1400, 'Buyer visit preparation and sample room set-up', null],
        ['EMP-009', '2026-11-25', 1300, 'Carton inspection at the factory warehouse', null],
        ['EMP-015', '2026-11-25', 1200, 'Packing and loading of export samples', null],
        ['EMP-009', '2026-12-09', 1600, 'Pre-final inspection reports, two factories', null],
        ['EMP-015', '2026-12-14', 900, 'Sample dispatch and office move of the filing cabinets', null],
    ];

    /** Conveyance claims: [emp, date, from, to, transport, claimed, purpose, sent on, outcome, decided by, decided on, approved amount, payments [[date, amount]], admin note] */
    private const CONVEYANCE = [
        ['EMP-011', '2026-10-19', 'Head Office, Gulshan', 'Kamalapur ICD, Dhaka', 'CNG', 650, 'Gate-in of the sample shipment cartons', '2026-10-19', 'Approved', 'shamima', '2026-10-21', 650, [['2026-10-25', 650]], null],
        ['EMP-003', '2026-10-27', 'Head Office, Gulshan', 'Meghna Woven, Fatullah', 'Ride Share', 1450, 'Fit session for the chino sample', '2026-10-28', 'Approved', 'farhana', '2026-10-28', 1450, [['2026-11-01', 1450]], null],
        ['EMP-009', '2026-11-03', 'Padma Knit, Mouchak', 'Brahmaputra Fashions, Kaliakoir', 'Bus', 340, 'Moving between factories for the final inspection', '2026-11-03', 'Approved', 'jahangir', '2026-11-04', 340, [['2026-11-08', 340]], null],
        ['EMP-011', '2026-11-04', 'Head Office, Gulshan', 'Chattogram port', 'Bus', 2600, 'Port visit: stuffing check of the first export container', '2026-11-04', 'Approved', 'shamima', '2026-11-04', 2600, [['2026-11-08', 2600]], null],
        ['EMP-004', '2026-11-10', 'Head Office, Gulshan', 'Brahmaputra Fashions, Kaliakoir', 'Bus', 1200, 'PP sample meeting at the factory', '2026-11-11', 'Approved', 'farhana', '2026-11-11', 1200, [['2026-11-26', 800]], null],
        ['EMP-005', '2026-11-12', 'Head Office, Gulshan', 'Padma Knit, Mouchak', 'Ride Share', 1650, 'Lab dip approval meeting', '2026-11-12', 'Approved', 'farhana', '2026-11-15', 1650, [['2026-11-26', 1650]], null],
        ['EMP-011', '2026-11-15', 'Head Office, Gulshan', 'C&F office, Motijheel', 'CNG', 380, 'Collect the draft bills of lading', '2026-11-15', 'Approved', 'shamima', '2026-11-16', 380, [['2026-11-26', 380]], null],
        ['EMP-006', '2026-11-22', 'Head Office, Gulshan', 'Kawran Bazar', 'CNG', 600, 'Buy sample trims', '2026-11-22', 'Rejected', 'farhana', '2026-11-23', null, [], 'The supplier sends trims by courier; please check with the office before buying.'],
        ['EMP-003', '2026-11-24', 'Head Office, Gulshan', 'Jamuna Sweater, Savar', 'Ride Share', 1900, 'Review of the sweater knit sample', '2026-11-24', 'Approved', 'farhana', '2026-11-25', 1900, [['2026-11-26', 1900]], null],
        ['EMP-009', '2026-11-24', 'Mouchak, Gazipur', 'Jamuna Sweater, Savar', 'Bus', 480, 'Inline inspection at the knit factory', '2026-11-24', 'Approved', 'jahangir', '2026-11-25', 480, [['2026-11-26', 480]], null],
        ['EMP-008', '2026-11-23', 'Agrabad, Chattogram', 'Karnaphuli Denim Mills, Kalurghat', 'CNG', 520, 'Inspection of denim lots', '2026-11-24', 'Approved', 'karim', '2026-11-25', 520, [['2026-11-26', 520]], null],
        ['EMP-004', '2026-12-01', 'Head Office, Gulshan', 'Padma Knit, Mouchak', 'Ride Share', 1450, 'Size set review at the factory', '2026-12-14', 'Pending', null, null, null, [], null],
        ['EMP-011', '2026-12-03', 'Head Office, Gulshan', 'Chattogram port', 'Train', 3400, 'Stuffing of the denim shipment and meeting at the C&F office', '2026-12-04', 'Approved', 'shamima', '2026-12-06', 3400, [], null],
        ['EMP-011', '2026-12-13', 'Head Office, Gulshan', 'Hazrat Shahjalal Airport, cargo village', 'CNG', 700, 'Air cargo handover of the sample parcels', '2026-12-15', 'Pending', null, null, null, [], null],
        ['EMP-005', '2026-12-14', 'Head Office, Gulshan', 'Surma Apparels, Ashulia', 'Ride Share', 1300, 'Pre-production meeting follow-up', '2026-12-15', 'Pending', null, null, null, [], null],
    ];

    private HrTimeline $tl;

    public function run(): void
    {
        Demo::boot();
        $summary = [];
        DB::transaction(function () use (&$summary) {
            $this->tl = new HrTimeline();
            (new HrAttendanceSeeder($this->tl))->plan();
            $this->planSalaryHeads();
            $this->planLoanAndAdvances();
            $this->planOvertime();
            $this->planRaises();
            $this->planFinesBonusArrear();
            $this->planPayroll();
            $this->planConveyance();
            $this->planCashAdvances();
            (new HrAssetsSeeder($this->tl))->plan();
            (new HrPeopleSeeder($this->tl))->plan();
            $summary['events'] = $this->tl->play();
            $summary['checks'] = $this->check();
        });
        $this->report($summary);
    }

    // ------------------------------------------------------------------------------------------------ salary heads and setups

    private function planSalaryHeads(): void
    {
        $this->tl->add('2026-10-15 09:30:00', 'rubel', function () {
            $shares = [['Basic Salary', 0.60], ['House Rent', 0.25], ['Medical Allowance', 0.10], ['Transport Allowance', 0.05]];
            $types = [];
            foreach ($shares as [$name]) {
                $types[$name] = SalaryType::create(['name' => $name, 'entry_id' => auth('admin')->id(), 'status' => 'Active'])->id;
            }
            foreach (Employee::orderBy('emp_id')->get() as $e) {
                $left = round((float) $e->salary_amount, 2);
                foreach ($shares as $i => [$name, $share]) {
                    $amount = $i === count($shares) - 1 ? $left : round((float) $e->salary_amount * $share, 2);
                    $left = round($left - $amount, 2);
                    SalarySetup::create(['employee_id' => $e->id, 'salary_type_id' => $types[$name], 'amount' => $amount, 'entry_id' => auth('admin')->id(), 'status' => 'Active']);
                }
            }
        });
    }

    // ------------------------------------------------------------------------------------------------ loan and advances

    private function planLoanAndAdvances(): void
    {
        $y = $this->yearId();
        $controller = fn () => app(EmployeeRequestController::class);

        // The staff loan: asked for through the portal, approved by his head, paid from the DTB account, taken back
        // from pay in ten instalments (the first two come off the October and November salaries, paid in November and December).
        $loan = new \stdClass();
        $this->tl->add('2026-10-15 11:00:00', 'admin', function () use ($loan) {
            $loan->row = Loan::create(['employee_id' => $this->emp('EMP-011'), 'amount' => 100000, 'total_amount' => 100000, 'monthly_settlement' => 10000,
                'date' => '2026-10-15', 'year' => 2026, 'note' => 'Home repair at our house in Chattogram (roof and bathroom). I can repay BDT 10,000 a month.', 'type' => 'Regular', 'status' => 'Pending']);
        });
        $this->tl->add('2026-10-19 11:30:00', 'shamima', function () use ($loan, $y, $controller) {
            $controller()->approve(Request::create('/', 'POST', ['amount' => 100000, 'total_amount' => 100000, 'monthly_settlement' => 10000, 'date' => '2026-10-19',
                'start_month_id' => 10, 'year_id' => $y, 'admin_note' => 'Approved. Ten instalments of BDT 10,000 from the October salary.'] + $this->bank()), 'loan', $loan->row->id);
            // The approval screen leaves the number blank; the Loans screen numbers its loans LNP0<id>.
            $fresh = Loan::find($loan->row->id);
            $fresh->invoice_no = 'LNP0' . $fresh->id;
            $fresh->save();
        });
        // A second request still waiting for a decision.
        $this->tl->add('2026-12-14 16:10:00', 'admin', function () {
            Loan::create(['employee_id' => $this->emp('EMP-006'), 'amount' => 50000, 'total_amount' => 50000, 'monthly_settlement' => 5000, 'date' => '2026-12-14', 'year' => 2026,
                'note' => 'My mother\'s hospital expenses; repay BDT 5,000 a month from January.', 'type' => 'Regular', 'status' => 'Pending']);
        });
        // One instalment paid early in cash (his year-end bonus from a side job).
        $this->tl->add('2026-12-10 12:15:00', 'rubel', function () use ($loan) {
            $row = Loan::findOrFail($loan->row->id);
            $return = LoanReturn::create(['loan_id' => $row->id, 'employee_id' => $row->employee_id, 'date' => '2026-12-10', 'amount' => 10000, 'note' => 'One extra instalment paid in cash',
                'entry_id' => auth('admin')->id(), 'status' => 'Active'] + $this->cash());
            $return->invoice_no = 'ELR' . str_pad((string) $return->id, 5, '0', STR_PAD_LEFT);
            $return->save();
            \App\Lib\EmployeeLoans::refresh((int) $row->employee_id);
        });

        // Salary advances: one taken back in the October salary, one given in December (the month is still running).
        $advance = function (string $eid, string $asked, string $askedAt, string $reason, float $amount, int $month, string $by, string $date, array $fund) use ($y, $controller) {
            $row = new \stdClass();
            $this->tl->add($asked . ' ' . $askedAt, 'admin', function () use ($row, $eid, $amount, $month, $y, $asked, $reason) {
                $row->row = SalaryAdvance::create(['employee_id' => $this->emp($eid), 'amount' => $amount, 'month_id' => $month, 'year_id' => $y, 'date' => $asked,
                    'year' => 2026, 'note' => $reason, 'status' => 'Pending']);
            });
            $this->tl->add($date . ' 15:10:00', $by, function () use ($row, $controller, $amount, $date, $month, $y, $fund) {
                $controller()->approve(Request::create('/', 'POST', ['amount' => $amount, 'date' => $date, 'month_id' => $month, 'year_id' => $y,
                    'admin_note' => 'Approved; to be taken from the salary of the month.'] + $fund), 'advance', $row->row->id);
                $fresh = SalaryAdvance::find($row->row->id);
                $fresh->invoice_no = 'SA0' . $fresh->id;
                $fresh->save();
            });
        };
        $advance('EMP-015', '2026-10-21', '09:40:00', 'School fees for my son this month', 6000, 10, 'karim', '2026-10-21', $this->cash());
        $advance('EMP-009', '2026-12-08', '09:50:00', 'My daughter\'s medical expenses', 15000, 12, 'jahangir', '2026-12-08', $this->cash());
    }

    // ------------------------------------------------------------------------------------------------ overtime

    private function planOvertime(): void
    {
        foreach (self::OVERTIME as [$eid, $date, $amount, $note, $how]) {
            $this->tl->add($date . ' 18:20:00', 'rubel', function () use ($eid, $date, $amount, $note, $how) {
                $row = OverTimeAllowance::create(['date' => $date, 'year' => substr($date, 0, 4), 'employee_id' => $this->emp($eid), 'amount' => $amount, 'note' => $note,
                    'entry_id' => auth('admin')->id(), 'status' => 'Active'] + ($how === 'cash' ? $this->cash() : []));
                $row->invoice_no = 'OTA' . str_pad((string) $row->id, 5, '0', STR_PAD_LEFT);
                $row->save();
            });
        }
    }

    // ------------------------------------------------------------------------------------------------ raises

    private function planRaises(): void
    {
        $y = $this->yearId();
        // Decided at the annual review on 27 Oct, effective from the November salary.
        $this->tl->add('2026-10-28 12:00:00', 'rubel', function () use ($y) {
            foreach ([['EMP-004', 66000], ['EMP-006', 42000], ['EMP-011', 52800]] as [$eid, $new]) {
                $employee = Employee::findOrFail($this->emp($eid));
                $previous = round((float) $employee->grosssalary($employee->id), 2);
                $rise = round($new - $previous, 2);
                SalaryIncrement::create(['employee_id' => $employee->id, 'date' => '2026-10-28', 'effective_month_id' => 11, 'effective_year_id' => $y,
                    'previous_amount' => $previous, 'increment_amount' => $rise, 'increment_percent' => round($rise / $previous * 100, 2), 'new_amount' => $new,
                    'note' => 'Annual review 2026, approved by the Managing Director on 27 Oct 2026. Effective from the November salary.', 'entry_id' => auth('admin')->id(), 'status' => 'Active']);
                $employee->applySalary((float) $new);
                // The fund contribution on the employee record follows the new basic pay.
                if ($employee->pf_allow === 'Yes') {
                    $employee->forceFill(['pf_amount' => round($employee->basicsalary($employee->id) * (float) gs('pf_rate') / 100, 2)])->save();
                }
            }
        });
    }

    // ------------------------------------------------------------------------------------------------ fines, bonus, arrear

    private function planFinesBonusArrear(): void
    {
        $y = $this->yearId();
        $fine = fn (string $at, string $eid, int $month, string $date, float $amount, string $note) => $this->tl->add($at, 'rubel', fn () => SalaryDeduction::create([
            'employee_id' => $this->emp($eid), 'month_id' => $month, 'year_id' => $y, 'date' => $date, 'year' => 2026, 'amount' => $amount, 'note' => $note,
            'entry_id' => auth('admin')->id(), 'status' => 'Active']));
        $fine('2026-10-28 10:30:00', 'EMP-006', 10, '2026-10-28', 600, 'Late arrival: six days after 9:30 in October (BDT 100 a day)');
        $fine('2026-11-26 10:30:00', 'EMP-006', 11, '2026-11-26', 1300, 'Absent without leave on 15 Nov (one day\'s pay)');
        $fine('2026-12-10 10:30:00', 'EMP-015', 12, '2026-12-10', 733, 'Absent without leave on 9 Dec (one day\'s pay); to be taken with the December salary');

        // Paid with the November salary: one month's arrear for the acting cashier duty, and the incentive for the orders closed in November.
        $this->tl->add('2026-11-24 12:00:00', 'rubel', function () use ($y) {
            ArrearSalary::create(['employee_id' => $this->emp('EMP-013'), 'month_id' => 11, 'year_id' => $y, 'arrear_month_id' => 10, 'arrear_year_id' => $y, 'amount' => 9000,
                'note' => 'Acting cashier allowance for Sep and Oct 2026, approved late; paid with the November salary', 'entry_id' => auth('admin')->id(), 'status' => 'Active']);
        });
        $this->tl->add('2026-11-26 11:00:00', 'rubel', function () use ($y) {
            foreach ([['EMP-003', 5000, 'Order closing incentive: O03 shipped and paid'], ['EMP-004', 5000, 'Order closing incentive: O01 shipped and paid'],
                ['EMP-005', 5000, 'Order closing incentive: O02 shipped and paid'], ['EMP-011', 3000, 'Shipping incentive: three November shipments on time']] as [$eid, $amount, $reason]) {
                SalaryBonusSetup::create(['employee_id' => $this->emp($eid), 'month_id' => 11, 'year_id' => $y, 'reason' => $reason, 'amount' => $amount, 'entry_id' => auth('admin')->id(), 'status' => 'Active']);
            }
        });
    }

    // ------------------------------------------------------------------------------------------------ payroll

    private function planPayroll(): void
    {
        $y = $this->yearId();
        foreach ([[10, '2026-10-29 11:00:00', '2026-11-01', '2026-11-02'], [11, '2026-11-30 11:00:00', '2026-12-02', '2026-12-03']] as [$month, $generatedAt, $payDay1, $payDay2]) {
            $this->tl->add($generatedAt, 'rubel', function () use ($month, $y) {
                app(SalaryGenerateController::class)->store(Request::create('/', 'POST', ['month_id' => $month, 'year_id' => $y]));
            });
            $this->tl->add($payDay1 . ' 10:30:00', 'rubel', function () use ($month, $y, $payDay1, $payDay2) {
                $sheets = SalaryGenerate::where('month_id', $month)->where('year_id', $y)->where('status', 'Generated')->orderBy('employee_id')->get();
                foreach ($sheets as $i => $sheet) {
                    // Most are paid on the first banking day; the last two the day after.
                    $date = $i < $sheets->count() - 2 ? $payDay1 : $payDay2;
                    Carbon::setTestNow(Carbon::parse($date . ' ' . sprintf('%02d:%02d:00', 10 + intdiv($i, 6), 10 + ($i * 7) % 45)));
                    $payment = new SalaryPaymentHistory(['entry_id' => auth('admin')->id(), 'status' => 'Paid']);
                    $payment->fill(['salary_generate_id' => $sheet->id, 'employee_id' => $sheet->employee_id, 'amount' => round((float) $sheet->payable_amount, 2),
                        'date' => $date] + $this->bank())->save();
                    $payment->invoice_no = 'SP0' . $payment->id;
                    $payment->save();
                }
            });
        }
    }

    // ------------------------------------------------------------------------------------------------ conveyance

    private function planConveyance(): void
    {
        $y = $this->yearId();
        foreach (self::CONVEYANCE as [$eid, $date, $from, $to, $transport, $claimed, $purpose, $sent, $outcome, $by, $decided, $approved, $payments, $note]) {
            $claim = new \stdClass();
            $this->tl->add($sent . ' 09:40:00', 'admin', function () use ($claim, $eid, $date, $from, $to, $transport, $claimed, $purpose, $y) {
                $t = strtotime($date);
                $claim->row = ConveyanceAllowance::create(['date' => $date, 'from_place' => $from, 'to_place' => $to, 'transport' => $transport, 'amount' => $claimed, 'note' => $purpose,
                    'employee_id' => $this->emp($eid), 'month_id' => (int) date('n', $t), 'year_id' => $y, 'year' => date('Y', $t), 'claimed_amount' => $claimed,
                    'status' => 'Pending', 'approval_status' => 'Pending']);
            });
            if ($outcome === 'Pending') {
                continue;
            }
            $this->tl->add($decided . ' 12:10:00', $by, function () use ($claim, $outcome, $date, $approved, $note) {
                $controller = app(EmployeeRequestController::class);
                if ($outcome === 'Approved') {
                    $controller->approve(Request::create('/', 'POST', ['amount' => $approved, 'date' => $date, 'admin_note' => $note]), 'conveyance', $claim->row->id);
                } else {
                    $controller->reject(Request::create('/', 'POST', ['admin_note' => $note]), 'conveyance', $claim->row->id);
                }
            });
            foreach ($payments as [$payDate, $amount]) {
                $this->tl->add($payDate . ' 15:20:00', 'rubel', function () use ($claim, $payDate, $amount) {
                    $allowance = ConveyanceAllowance::findOrFail($claim->row->id);
                    $payment = new ConveyanceAllowancePayment(['entry_id' => auth('admin')->id(), 'status' => 'Paid']);
                    $payment->fill(['conveyance_allowance_id' => $allowance->id, 'employee_id' => $allowance->employee_id, 'month_id' => $allowance->month_id, 'amount' => $amount,
                        'date' => $payDate, 'year' => date('Y', strtotime($payDate)), 'note' => 'Conveyance paid in cash'] + $this->cash())->save();
                    $payment->tnx_no = 'CAP00' . $payment->id;
                    $payment->save();
                });
            }
        }
    }

    // ------------------------------------------------------------------------------------------------ staff cash advances

    private function planCashAdvances(): void
    {
        // [head, note, [[date, kind, amount, note]]]
        $heads = [
            ['Sampling Cost Advance - Tanvir Ahmed (EMP-003)', 'Money kept with the senior merchandiser for sample courier, fabric swatches and fit-model fees.',
                [['2026-10-22', 'deposit', 40000, 'Advance for sampling costs, autumn programme'], ['2026-11-30', 'return', 12500, 'Unused balance returned after the sample dispatches']]],
            ['Buyer Visit Advance - Imran Hossain (EMP-005)', 'Hosting costs of the Rheinland QA team visit to the factory (car hire, meals, hotel transfer).',
                [['2026-11-16', 'deposit', 25000, 'Advance for the buyer QA visit, 17-19 Nov'], ['2026-11-25', 'return', 4300, 'Balance returned after the visit']]],
            ['Sample Courier Advance - Shirin Akter (EMP-004)', 'Courier and sample handling advance for the spring programme.',
                [['2026-12-10', 'deposit', 15000, 'Advance for courier charges of the SS27 sample round']]],
        ];
        foreach ($heads as [$name, $note, $moves]) {
            $head = new \stdClass();
            $this->tl->add($moves[0][0] . ' 09:50:00', 'rubel', function () use ($head, $name, $note) {
                $head->row = CashAdvance::create(['name' => $name, 'note' => $note, 'entry_id' => auth('admin')->id(), 'status' => 'Active']);
            });
            foreach ($moves as [$date, $kind, $amount, $moveNote]) {
                $this->tl->add($date . ' 14:30:00', 'rubel', function () use ($head, $date, $kind, $amount, $moveNote) {
                    if ($kind === 'deposit') {
                        $row = DepositCashAdvance::create(['cash_advance_id' => $head->row->id, 'date' => $date, 'amount' => $amount, 'type' => 'Regular', 'note' => $moveNote,
                            'entry_id' => auth('admin')->id(), 'status' => 'Paid'] + $this->bank());
                        $row->tnx_no = 'CA00' . $row->id;
                    } else {
                        $row = ReturnCashAdvance::create(['cash_advance_id' => $head->row->id, 'date' => $date, 'amount' => $amount, 'note' => $moveNote,
                            'entry_id' => auth('admin')->id(), 'status' => 'Paid'] + $this->bank());
                        $row->tnx_no = 'RCA00' . $row->id;
                    }
                    $row->save();
                });
            }
        }
    }

    // ------------------------------------------------------------------------------------------------ checks and report

    /** @return array<string, mixed> */
    private function check(): array
    {
        $out = [];
        $sheets = SalaryGenerate::all();
        $out['sheets'] = $sheets->count();
        $out['net pay = gross - deductions (sheets off)'] = $sheets->filter(fn ($s) => abs(SalaryGenerate::netOf($s->only(['salary_amount', 'bonus_amount', 'arrear_amount', 'overtime_amount', 'advance_salary_amount', 'fine_amount', 'loan_amount', 'pf_amount'])) - (float) $s->payable_amount) > 0.005)->count();
        $out['unpaid sheets'] = $sheets->where('status', '!=', 'Paid')->count();
        $out['salary paid (payments)'] = round((float) SalaryPaymentHistory::sum('amount'), 2);
        $out['salary paid (cash book)'] = round((float) DB::table('transaction_histories')->where('module_id', 6)->whereNull('deleted_at')->sum('amount'), 2);
        $out['PF off balances'] = Employee::all()->filter(function ($e) {
            $last = SalaryGenerate::where('employee_id', $e->id)->orderByDesc('year_id')->orderByDesc('month_id')->first();
            $fund = \App\Models\HR\ProvidentFundTransaction::balanceFor($e->id);

            return $last && abs((float) $last->total_pf_amount - $fund) > 0.005;
        })->count();
        $out['PF in sheets (member + company)'] = round((float) $sheets->sum('pf_amount') + (float) $sheets->sum('tetra_pf_amount'), 2);
        $out['PF in fund rows'] = round((float) DB::table('provident_fund_transactions')->whereNull('deleted_at')->sum('amount'), 2);
        $out['journal debit'] = round((float) DB::table('journal_lines')->sum('debit'), 2);
        $out['journal credit'] = round((float) DB::table('journal_lines')->sum('credit'), 2);
        $out['unbalanced journal entries'] = DB::table('journal_lines')->select('journal_entry_id')->groupBy('journal_entry_id')->havingRaw('ROUND(SUM(debit) - SUM(credit), 2) != 0')->get()->count();

        return $out;
    }

    private function report(array $summary): void
    {
        $say = fn (string $line) => $this->command ? $this->command->line($line) : print($line . "\n");
        $say('HR, payroll and assets: ' . ($summary['events'] ?? 0) . ' dated events played.');
        foreach ([
            'holidays', 'salary_types', 'salary_setups', 'salary_bonus_setups', 'salary_increments', 'salary_generates', 'salary_payment_histories', 'salary_advances', 'salary_deductions',
            'loans', 'loan_returns', 'arrear_salaries', 'over_time_allowances', 'conveyance_allowances', 'conveyance_allowance_payments', 'provident_fund_transactions',
            'attendances', 'attendance_applications', 'attendance_requests', 'performance_reviews', 'job_posts', 'applicants', 'travel_requests', 'vehicles', 'asset_categories',
            'assets', 'asset_custodies', 'asset_maintenances', 'depreciation_runs', 'cash_advances', 'deposit_cash_advances', 'return_cash_advances',
        ] as $table) {
            $say(sprintf('  %-32s %6d', $table, DB::table($table)->count()));
        }
        foreach ($summary['checks'] ?? [] as $what => $value) {
            $say(sprintf('  check: %-40s %s', $what, $value));
        }
    }
}
