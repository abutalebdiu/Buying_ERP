<?php

namespace Database\Seeders\Demo;

use App\Http\Controllers\Admin\Account\AccountTransferController;
use App\Http\Controllers\Admin\Account\DepositController;
use App\Http\Controllers\Admin\Account\OfficialLoanController;
use App\Http\Controllers\Admin\Account\OfficialLoanPaymentController;
use App\Http\Controllers\Admin\Account\OrderSupplierPaymentController;
use App\Http\Controllers\Admin\Account\WithdrawalController;
use App\Http\Controllers\Admin\Budget\BudgetDeskController;
use App\Http\Controllers\Admin\Expense\ExpenseController;
use App\Lib\Cheques;
use App\Lib\Journal;
use App\Models\Account\BankReconciliation;
use App\Models\Account\CashAdvance;
use App\Models\Account\Cheque;
use App\Models\Budget\Budget as BudgetRow;
use App\Models\Budget\CashForecast;
use App\Models\Crm\BuyerVisitExpense;
use App\Models\Expense\Expense;
use App\Models\Expense\ExpenseDetail;
use App\Models\Expense\ExpensePaymentHistory;
use App\Models\Finance\FxRevaluation;
use App\Models\Finance\PeriodLock;
use App\Models\Finance\TaxRate;
use App\Support\Budget as BudgetSupport;
use App\Support\Finance;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Stage: the office's day-to-day finance and banking, 15 Oct - 15 Dec 2026.
 *
 *   expenses and payments  rent, power, internet, phones, fuel, courier, stationery, audit and legal fees, bank charges, software
 *                          (paid from the bank, by cheque, from cash, from bKash, from a staff cash advance), staff claims that
 *                          wait for approval or for the money, the Nordlys buyer visit and the Iberia visit, the two sourcing purchases
 *   cheques and money      cheques in and out (cleared, in clearing, not presented, cancelled, bounced), capital in, drawings,
 *                          a sister concern's loan, transfers between our own accounts (cash, bKash, the BTB margin account)
 *   books                  an accrual, a provision, a settlement of staff advances (journal vouchers); tax rates
 *   planning               budgets by company and department (approved by the MD, one revised), the cash forecast, treasury
 *   banking                bank statements and their reconciliation (October and November agreed; December and the dollar account open)
 *   month end              FX revaluation of the dollar balances at 30 Nov, and last of all October locked
 *
 * Everything goes through the screens' own controllers and models, so the cash book, the journal and the cheque register post
 * exactly as they do on screen. Written as dated events and played in date order (FinanceTimeline). Money is sized from the
 * live balances: nothing is hard-coded that depends on what other stages posted.
 *
 *   php artisan db:seed --class='Database\Seeders\Demo\FinanceSeeder'          (FIN_DRY=1 plays it, prints, and rolls back)
 */
class FinanceSeeder extends Seeder
{
    use FinanceKit;

    private FinanceTimeline $tl;

    /** Things the events remember for later events and for the checks. */
    private array $ctx = [];

    /** What was left out because an account did not hold the money. */
    private array $skipped = [];

    /** Expenses: k (key), d (date), t (time), cat (expense category id), cc (department), by (employee id), v (voucher), pay, chq, items, note. */
    private function expenseRows(): array
    {
        $rent = fn (string $m, string $d, string $no, string $v) => ['k' => "rent_$m", 'd' => $d, 'cat' => 3, 'cc' => 5, 'by' => 14, 'v' => $v, 'pay' => 'bank', 'chq' => [$no, $d, 'Deshi Trust Bank PLC'],
            'items' => [['Office rent, ' . ['oct' => 'October', 'nov' => 'November', 'dec' => 'December'][$m] . ' 2026 (Gulshan Avenue, 4th floor, 2,850 sq ft)', 1, 185000]],
            'note' => 'Monthly office rent to the landlord, Gulshan Avenue. Cheque to the landlord.'];

        return [
            $rent('oct', '2026-10-15', '4471203', 'PV-2610-001'),
            ['k' => 'desco_sep', 'd' => '2026-10-16', 'cat' => 4, 'cc' => 5, 'by' => 14, 'v' => 'PV-2610-002', 'pay' => 'bank', 'items' => [['Electricity bill, September (DESCO prepaid meter + common area)', 1, 38640]], 'note' => 'Paid through the bank portal.'],
            ['k' => 'net_oct', 'd' => '2026-10-17', 'cat' => 4, 'cc' => 5, 'by' => 14, 'v' => 'PV-2610-003', 'pay' => 'bkash', 'items' => [['Dedicated broadband 50 Mbps, October (Link3 Corporate)', 1, 9500]], 'note' => 'Paid from bKash Corporate.'],
            ['k' => 'tea_oct', 'd' => '2026-10-18', 'cat' => 10, 'cc' => 5, 'by' => 15, 'v' => 'PV-2610-004', 'pay' => 'cash', 'items' => [['Tea, coffee and snacks for the office (week 3)', 1, 4850]], 'note' => ''],
            ['k' => 'stat_oct', 'd' => '2026-10-20', 'cat' => 11, 'cc' => 5, 'by' => 15, 'v' => 'PV-2610-005', 'pay' => 'cash', 'items' => [['A4 paper, 5 reams', 5, 2200], ['Printer toner (HP 79A)', 1, 4120]], 'note' => 'Bought at Nilkhet.'],
            ['k' => 'fuel_oct', 'd' => '2026-10-21', 'cat' => 9, 'cc' => 5, 'by' => 15, 'v' => 'PV-2610-006', 'pay' => 'cash', 'items' => [['Octane for the company car, 70 litres', 70, 9200]], 'note' => 'Fuel slips attached.'],
            ['k' => 'car_oct', 'd' => '2026-10-23', 'cat' => 5, 'cc' => 5, 'by' => 14, 'v' => 'PV-2610-007', 'pay' => 'bank', 'items' => [['Servicing of the company car (oil, filters, brake pads)', 1, 14900], ['Two tyres, rotation and balancing', 1, 3500]], 'note' => 'Garage bill 3317, Tejgaon.'],
            ['k' => 'print_oct', 'd' => '2026-10-24', 'cat' => 12, 'cc' => 1, 'by' => 3, 'v' => 'PV-2610-008', 'pay' => 'cash', 'items' => [['Visiting cards, 1,000 for the merchandising team', 1, 2250], ['Printed sample-room catalogues, 100', 100, 10500]], 'note' => ''],
            ['k' => 'adv1_courier', 'd' => '2026-10-24', 'cat' => 2, 'cc' => 1, 'by' => 3, 'v' => 'PV-2610-009', 'pay' => 'adv1', 'items' => [['DHL: two sample parcels to Nordlys and Costa Casual', 2, 9600]], 'note' => 'Paid from the sampling cost advance.'],
            ['k' => 'audit_ret', 'd' => '2026-10-27', 'cat' => 7, 'cc' => 4, 'by' => 13, 'v' => 'PV-2610-010', 'pay' => 'bank', 'chq' => ['4471210', '2026-10-27', 'Deshi Trust Bank PLC'],
                'items' => [['Statutory audit retainer FY2026, Hossain Rahim & Co., Chartered Accountants', 1, 50000]], 'note' => 'Retainer for the year-end audit. Cheque to the audit firm.'],
            ['k' => 'adv1_swatch', 'd' => '2026-10-29', 'cat' => 11, 'cc' => 1, 'by' => 3, 'v' => 'PV-2610-011', 'pay' => 'adv1', 'items' => [['Fabric swatches and trims for the fit samples', 1, 11400]], 'note' => 'Paid from the sampling cost advance.'],
            ['k' => 'bank_oct', 'd' => '2026-10-31', 'cat' => 6, 'cc' => 4, 'by' => 13, 'v' => 'PV-2610-012', 'pay' => 'bank', 'items' => [['DTB half-yearly account maintenance and SMS banking, incl. VAT', 1, 3450]], 'note' => 'Debited by the bank.'],
            ['k' => 'phone_oct', 'd' => '2026-10-31', 'cat' => 4, 'cc' => 5, 'by' => 14, 'v' => 'PV-2610-013', 'pay' => 'bank', 'items' => [['Corporate mobile bills, 14 SIMs, October (Grameenphone)', 1, 14200]], 'note' => ''],
            ['k' => 'brk_oct', 'd' => '2026-10-31', 'cat' => 1, 'cc' => 5, 'by' => 15, 'v' => 'PV-2610-014', 'pay' => 'cash', 'items' => [['Staff tiffin and morning tea, October', 1, 6000]], 'note' => ''],

            ['k' => 'adv1_courier2', 'd' => '2026-11-06', 'cat' => 2, 'cc' => 1, 'by' => 3, 'v' => 'PV-2611-001', 'pay' => 'adv1', 'items' => [['Courier: sample parcels to Rheinland and Bellavita', 2, 6500]], 'note' => 'Paid from the sampling cost advance.'],
            ['k' => 'chq_fee', 'd' => '2026-11-06', 'cat' => 6, 'cc' => 4, 'by' => 13, 'v' => 'PV-2611-002', 'pay' => 'bank', 'items' => [['Returned-cheque fee for cheque SC-009211, incl. VAT', 1, 575]], 'note' => 'Debited by the bank when the deposited cheque came back.'],
            ['k' => 'plotter', 'd' => '2026-11-05', 'cat' => 13, 'cc' => 1, 'by' => 3, 'v' => 'PV-2611-003', 'pay' => 'bank', 'items' => [['Plotter print-head cleaning and service visit', 1, 6500], ['Plotter ink set', 1, 5000]], 'note' => ''],
            ['k' => 'mouse', 'd' => '2026-11-10', 'cat' => 8, 'cc' => 5, 'by' => 15, 'v' => 'PV-2611-004', 'pay' => 'cash', 'items' => [['Wireless mouse, 6', 6, 3000], ['USB hubs, 2', 2, 1800], ['Laptop bags, 2', 2, 3000]], 'note' => 'Bought at Multiplan.'],
            ['k' => 'desco_oct', 'd' => '2026-11-12', 'cat' => 4, 'cc' => 5, 'by' => 14, 'v' => 'PV-2611-005', 'pay' => 'bank', 'items' => [['Electricity bill, October (DESCO)', 1, 41230]], 'note' => 'Paid through the bank portal.'],
            $rent('nov', '2026-11-15', '4471229', 'PV-2611-006'),
            ['k' => 'net_nov', 'd' => '2026-11-16', 'cat' => 4, 'cc' => 5, 'by' => 14, 'v' => 'PV-2611-007', 'pay' => 'bkash', 'items' => [['Dedicated broadband 50 Mbps, November (Link3 Corporate)', 1, 9500]], 'note' => 'Paid from bKash Corporate.'],
            ['k' => 'adv2_car', 'd' => '2026-11-17', 'cat' => 2, 'cc' => 1, 'by' => 5, 'v' => 'PV-2611-008', 'pay' => 'adv2', 'items' => [['Car hire for the Rheinland QA team, two days', 2, 9500]], 'note' => 'Paid from the buyer visit advance.'],
            ['k' => 'adv2_lunch', 'd' => '2026-11-18', 'cat' => 10, 'cc' => 1, 'by' => 5, 'v' => 'PV-2611-009', 'pay' => 'adv2', 'items' => [['Working lunches for the QA team at the factory', 1, 8200]], 'note' => 'Paid from the buyer visit advance.'],
            ['k' => 'fuel_nov', 'd' => '2026-11-18', 'cat' => 9, 'cc' => 5, 'by' => 15, 'v' => 'PV-2611-010', 'pay' => 'cash', 'items' => [['Octane for the company car, 66 litres', 66, 8600]], 'note' => ''],
            ['k' => 'adv2_transfer', 'd' => '2026-11-19', 'cat' => 2, 'cc' => 1, 'by' => 5, 'v' => 'PV-2611-011', 'pay' => 'adv2', 'items' => [['Hotel transfer for the QA team', 1, 3000]], 'note' => 'Paid from the buyer visit advance.'],
            ['k' => 'ms365', 'd' => '2026-11-20', 'cat' => 7, 'cc' => 4, 'by' => 13, 'v' => 'PV-2611-012', 'pay' => 'bank', 'items' => [['Microsoft 365 Business Standard, 15 users, annual subscription', 15, 54000]], 'note' => 'Annual subscription.'],
            ['k' => 'print_nov', 'd' => '2026-11-26', 'cat' => 12, 'cc' => 1, 'by' => 3, 'v' => 'PV-2611-013', 'pay' => 'cash', 'items' => [['Colour prints of the AW27 look book', 40, 8900]], 'note' => ''],
            ['k' => 'legal', 'd' => '2026-11-28', 'cat' => 7, 'cc' => 4, 'by' => 13, 'v' => 'PV-2611-014', 'pay' => 'bank', 'chq' => ['4471236', '2026-11-28', 'Deshi Trust Bank PLC'],
                'items' => [['Trade licence renewal, notary and stamp charges (agent)', 1, 21500], ['Legal opinion on the new buyer agreement', 1, 13500]], 'note' => 'Cheque to the law firm.'],
            ['k' => 'stat_nov', 'd' => '2026-11-28', 'cat' => 11, 'cc' => 5, 'by' => 15, 'v' => 'PV-2611-015', 'pay' => 'cash', 'items' => [['Files, folders, marker pens, sticky notes', 1, 5400]], 'note' => ''],
            ['k' => 'bank_nov', 'd' => '2026-11-30', 'cat' => 6, 'cc' => 4, 'by' => 13, 'v' => 'PV-2611-016', 'pay' => 'bank', 'items' => [['DTB charges: remittance advice, stamp duty and BTB document handling', 1, 9350]], 'note' => 'Debited by the bank.'],
            ['k' => 'phone_nov', 'd' => '2026-11-30', 'cat' => 4, 'cc' => 5, 'by' => 14, 'v' => 'PV-2611-017', 'pay' => 'bank', 'items' => [['Corporate mobile bills, 14 SIMs, November (Grameenphone)', 1, 15100]], 'note' => ''],
            ['k' => 'brk_nov', 'd' => '2026-11-30', 'cat' => 1, 'cc' => 5, 'by' => 15, 'v' => 'PV-2611-018', 'pay' => 'cash', 'items' => [['Staff tiffin and morning tea, November', 1, 6000]], 'note' => ''],

            ['k' => 'desco_nov', 'd' => '2026-12-08', 'cat' => 4, 'cc' => 5, 'by' => 14, 'v' => 'PV-2612-001', 'pay' => 'bank', 'items' => [['Electricity bill, November (DESCO)', 1, 43980]], 'note' => 'Paid through the bank portal.'],
            ['k' => 'net_dec', 'd' => '2026-12-09', 'cat' => 4, 'cc' => 5, 'by' => 14, 'v' => 'PV-2612-002', 'pay' => 'bkash', 'items' => [['Dedicated broadband 50 Mbps, December (Link3 Corporate)', 1, 9500]], 'note' => 'Paid from bKash Corporate.'],
            $rent('dec', '2026-12-10', '4471262', 'PV-2612-003'),
            ['k' => 'adv3_courier', 'd' => '2026-12-11', 'cat' => 2, 'cc' => 1, 'by' => 4, 'v' => 'PV-2612-004', 'pay' => 'adv3', 'items' => [['DHL: SS27 sample round, 3 parcels', 3, 5800]], 'note' => 'Paid from the courier advance.'],
            ['k' => 'fuel_dec', 'd' => '2026-12-12', 'cat' => 9, 'cc' => 5, 'by' => 15, 'v' => 'PV-2612-005', 'pay' => 'cash', 'items' => [['Octane for the company car, 71 litres', 71, 9800]], 'note' => ''],
            ['k' => 'ent_dec', 'd' => '2026-12-14', 'cat' => 10, 'cc' => 5, 'by' => 15, 'v' => 'PV-2612-006', 'pay' => 'cash', 'items' => [['Refreshments for the buyer meeting and year-end review', 1, 7400]], 'note' => ''],
            ['k' => 'stat_dec', 'd' => '2026-12-14', 'cat' => 11, 'cc' => 5, 'by' => 15, 'v' => 'PV-2612-007', 'pay' => 'cash', 'items' => [['A4 paper, 2 reams; whiteboard markers; staplers', 1, 4880]], 'note' => ''],
        ];
    }

    /** Staff claims (the employee panel): who, what, when, and what became of it. */
    private function claimRows(): array
    {
        return [
            ['k' => 'claim_dinner', 'd' => '2026-11-26', 'emp' => 5, 'cat' => 10, 'cc' => 1, 'items' => [['Client dinner with the Rheinland QA team, 6 persons', 1, 14800]], 'note' => 'Receipt attached. Hosted the QA team after the factory visit.',
                'decide' => ['approve', '2026-11-27', 'farhana'], 'pay' => ['2026-11-27', 'rubel', 'cash']],
            ['k' => 'claim_port', 'd' => '2026-12-02', 'emp' => 11, 'cat' => 2, 'cc' => 3, 'items' => [['Port handling and container seal charges, Chattogram', 1, 15400], ['Documentation and gate pass fees', 1, 6000]], 'note' => 'Receipts of the C&F agent attached.',
                'decide' => ['approve', '2026-12-03', 'shamima'], 'pay' => null],
            ['k' => 'claim_swatch', 'd' => '2026-12-10', 'emp' => 4, 'cat' => 2, 'cc' => 1, 'items' => [['Courier of fabric swatches from the mill', 1, 3950]], 'note' => 'Sent by the mill on cash-on-delivery.', 'decide' => null, 'pay' => null],
            ['k' => 'claim_data', 'd' => '2026-12-12', 'emp' => 6, 'cat' => 7, 'cc' => 1, 'items' => [['Personal mobile data pack for the factory trip', 1, 1200]], 'note' => 'Data pack bought for the Savar trip.',
                'decide' => ['reject', '2026-12-13', 'farhana', 'The company pays the office SIM bill; please use the office connection.'], 'pay' => null],
            ['k' => 'claim_lunch', 'd' => '2026-12-14', 'emp' => 9, 'cat' => 10, 'cc' => 2, 'items' => [['Lunch and tea during the pre-final inspection, two days', 2, 2600]], 'note' => 'Inspection team of four.', 'decide' => null, 'pay' => null],
        ];
    }

    public function run(): void
    {
        Demo::boot();
        $dry = (bool) getenv('FIN_DRY');
        $started = microtime(true);
        $before = $this->counts();
        $summary = [];
        $this->ctx['entry_floor'] = (int) DB::table('journal_entries')->max('id');

        try {
            DB::transaction(function () use (&$summary, $dry) {
                $this->tl = new FinanceTimeline();
                $this->planTaxRates();
                $this->planMoney();
                $this->planExpenses();
                $this->planClaims();
                $this->planVisits();
                $this->planPurchases();
                $this->planCheques();
                $this->planJournalVouchers();
                $this->planBudgets();
                $this->planForecast();
                $this->planMonthEnd();
                $this->planBanking();
                $summary['events'] = $this->tl->play();
                $this->lockOctober();
                $summary['checks'] = $this->checks();
                $summary['counts'] = $this->counts();
                $summary['failed'] = array_keys(array_filter($summary['checks'], fn ($v) => $v[0] === false));
                if ($dry || $summary['failed']) {
                    throw new FinanceRollback();
                }
            });
        } catch (FinanceRollback) {
            $summary['rolled_back'] = true;
        }
        $this->report($summary, $before, round(microtime(true) - $started, 1));
        if (! empty($summary['failed'])) {
            throw new \RuntimeException('Finance stage checks failed (rolled back): ' . implode('; ', $summary['failed']));
        }
    }

    // ------------------------------------------------------------------------------------------------ tax rates

    private function planTaxRates(): void
    {
        $this->tl->add('2026-10-15 09:20:00', 'rubel', function () {
            $rates = [
                ['vat', 'VAT, standard rate', 15, '2020-07-01', null, '2130'],
                ['vds', 'VAT deducted at source: house rent', 15, '2024-07-01', null, '2140'],
                ['tds', 'Tax deducted at source: house rent', 10, '2024-07-01', null, '2150'],
                ['tds', 'Tax deducted at source: professional and audit fees', 10, '2024-07-01', null, '2150'],
                ['ait', 'AIT on export proceeds (up to June 2026)', 1.0, '2024-07-01', '2026-06-30', '1150'],
                ['ait', 'AIT on export proceeds', 0.5, '2026-07-01', null, '1150'],
            ];
            foreach ($rates as [$type, $name, $rate, $from, $to, $ledger]) {
                TaxRate::create(['tax_type' => $type, 'name' => $name, 'rate' => $rate, 'effective_from' => $from, 'effective_to' => $to,
                    'ledger_account_id' => $this->ledger($ledger), 'status' => 'Active', 'entry_id' => auth('admin')->id()]);
            }
        });
    }

    // ------------------------------------------------------------------------------------------------ capital, drawings, loan, transfers

    /** A transfer between two of our own accounts, sized from what the source holds. */
    private function transfer(string $when, string $from, string $to, float|callable $amount, string $note, ?string $by = 'rubel', ?array $cheque = null): void
    {
        $this->tl->add($when, $by, function () use ($from, $to, $amount, $note, $cheque) {
            $amount = min(is_callable($amount) ? $amount() : $amount, floor($this->funds($from) - 1000));
            if ($amount < 1000) {
                $this->skipped[] = "transfer $from -> $to: $note";

                return;
            }
            $f = $this->fund($from);
            $t = $this->fund($to);
            $this->submit(AccountTransferController::class, 'store', [
                'amount' => $amount, 'date' => substr(now()->toDateString(), 0, 10), 'note' => $note,
                'payment_method_id' => $t['payment_method_id'], 'account_id' => $t['account_id'],
                'from_payment_method_id' => $f['payment_method_id'], 'from_account_id' => $f['account_id'],
            ] + $this->chequeFields($cheque));
            $this->ctx['transfers'][] = [$from, $to, $amount];
        });
    }

    private function planMoney(): void
    {
        // The MD tops up the capital with a cheque from his personal account; another one is still in clearing today.
        $this->tl->add('2026-10-20 11:30:00', 'rubel', function () {
            $this->submit(DepositController::class, 'store', $this->fund('dtb') + ['amount' => 1000000, 'date' => '2026-10-20',
                'note' => 'Capital top-up by the MD for the BTB margin and working capital, from his personal account'] + $this->chequeFields(['MD-PB-118820', '2026-10-20', 'Prime Bank PLC']));
        });
        $this->tl->add('2026-12-12 11:15:00', 'rubel', function () {
            $this->submit(DepositController::class, 'store', $this->fund('dtb') + ['amount' => 500000, 'date' => '2026-12-12',
                'note' => 'Second capital top-up by the MD (cheque from his personal account)'] + $this->chequeFields(['MD-PB-118903', '2026-12-12', 'Prime Bank PLC']));
        });
        // Interim drawings, by cheque.
        $this->tl->add('2026-12-10 12:00:00', 'rubel', function () {
            $amount = 300000;
            if ($this->funds('dtb') < $amount + 500000) {
                $this->skipped[] = 'owner drawings';

                return;
            }
            $this->submit(WithdrawalController::class, 'store', $this->fund('dtb') + ['amount' => $amount, 'date' => '2026-12-10',
                'note' => 'Owner drawings: interim dividend paid to the MD'] + $this->chequeFields(['4471255', '2026-12-10', 'Deshi Trust Bank PLC']));
        });

        // A short-term loan from the MD's sister concern. The first cheque comes back; a second one is good.
        $loan = fn (string $date, string $no) => $this->submit(OfficialLoanController::class, 'store', $this->fund('dtb') + [
            'title' => 'Short-term loan from Karim Trading (sister concern), interest free', 'date' => $date, 'amount' => 600000, 'interest' => 0, 'total_amount' => 600000,
            'monthly_settlement' => 150000, 'start_month_id' => 12, 'year_id' => Demo::id('years', 'name', '2026'),
            'note' => 'Bridge for the BTB margin until export money comes in; four monthly instalments of BDT 150,000 from December.',
        ] + $this->chequeFields([$no, $date, 'Prime Bank PLC']));
        $this->tl->add('2026-11-03 11:00:00', 'rubel', fn () => $loan('2026-11-03', 'SC-009211'));
        $this->tl->add('2026-11-09 11:00:00', 'rubel', function () use ($loan) {
            $loan('2026-11-09', 'SC-009245');
            $this->ctx['loan'] = DB::table('official_loans')->orderByDesc('id')->value('id');
        });
        $this->tl->add('2026-12-10 12:30:00', 'rubel', function () {
            if ($this->funds('dtb') < 400000) {
                $this->skipped[] = 'loan instalment';

                return;
            }
            $this->submit(OfficialLoanPaymentController::class, 'store', $this->fund('dtb') + ['official_loan_id' => $this->ctx['loan'], 'amount' => 150000, 'date' => '2026-12-10',
                'note' => 'First instalment of the sister concern loan']);
        });

        // Our own accounts.
        $this->transfer('2026-11-02 10:30:00', 'dtb', 'cash', 100000, 'Cash drawn at the DTB counter for petty cash');
        $this->transfer('2026-11-03 10:45:00', 'dtb', 'bkash', 100000, 'bKash Corporate top-up for the monthly bills');
        $this->transfer('2026-12-02 10:30:00', 'dtb', 'cash', 80000, 'Cash drawn at the DTB counter for petty cash');
        // The margin account must hold the next BTB bill (SFL/26/0934, due 20 Dec) by then: top it up with what is missing.
        $this->transfer('2026-12-14 15:30:00', 'dtb', 'btbm', function () {
            $due = (float) DB::table('btb_acceptances')->where('bill_no', 'SFL/26/0934')->whereNull('paid_on')->value('amount');

            return max(0, ceil(($due - $this->funds('btbm')) / 1000) * 1000);
        }, 'Margin top-up for BTB bill SFL/26/0934 maturing on 20 December (RTGS)');
        // Surplus cash goes back to the bank.
        $this->tl->add('2026-12-14 16:10:00', 'rubel', function () {
            $amount = min(40000, floor($this->funds('cash') - 30000));
            if ($amount < 1000) {
                $this->skipped[] = 'cash to bank';

                return;
            }
            $f = $this->fund('cash');
            $t = $this->fund('dtb');
            $this->submit(AccountTransferController::class, 'store', ['amount' => $amount, 'date' => '2026-12-14', 'note' => 'Surplus petty cash banked',
                'payment_method_id' => $t['payment_method_id'], 'account_id' => $t['account_id'],
                'from_payment_method_id' => $f['payment_method_id'], 'from_account_id' => $f['account_id']]);
        });
    }

    // ------------------------------------------------------------------------------------------------ expenses

    private function planExpenses(): void
    {
        foreach ($this->expenseRows() as $e) {
            $this->tl->add($e['d'] . ' ' . ($e['t'] ?? '11:00:00'), $e['maker'] ?? 'rubel', fn () => $this->spend($e));
        }
    }

    /** One expense entered by accounts: the expense, its lines, and how it was paid. */
    private function spend(array $e): ?Expense
    {
        $items = $e['items'];
        $total = round(array_sum(array_column($items, 2)), 2);
        $data = [
            'category_id' => $e['cat'], 'date' => $e['d'], 'voucher_no' => $e['v'] ?? '', 'expense_by' => (string) $e['by'], 'branch_id' => 1, 'cost_center_id' => $e['cc'],
            'order_id' => $e['order'] ?? null, 'note' => $e['note'] ?? '',
            'name' => array_column($items, 0), 'qty' => array_column($items, 1), 'amount' => array_column($items, 2),
        ];
        if (str_starts_with($e['pay'], 'adv')) {
            $advance = $this->advanceId((int) substr($e['pay'], 3));
            $data += ['payment_type' => 'Advanced', 'cash_advance_id' => $advance];
        } else {
            $from = $e['pay'] === 'bank' ? 'dtb' : $e['pay'];
            if ($this->funds($from) < $total + 1000) {
                $this->skipped[] = $e['k'] . ' (' . $from . ' holds too little)';

                return null;
            }
            $data += ['payment_type' => 'Account'] + $this->fund($from) + $this->chequeFields($e['chq'] ?? null);
        }
        $this->submit(ExpenseController::class, 'store', $data);
        $expense = Expense::orderByDesc('id')->firstOrFail();
        $this->ctx['exp'][$e['k']] = $expense->id;

        return $expense;
    }

    private function advanceId(int $n): int
    {
        $prefix = [1 => 'Sampling Cost Advance', 2 => 'Buyer Visit Advance', 3 => 'Sample Courier Advance'][$n];

        return (int) CashAdvance::where('name', 'like', $prefix . '%')->value('id');
    }

    // ------------------------------------------------------------------------------------------------ staff claims

    private function planClaims(): void
    {
        foreach ($this->claimRows() as $c) {
            $this->tl->add($c['d'] . ' 09:40:00', 'admin', fn () => $this->submitClaim($c));
            if ($c['decide']) {
                [$what, $on, $by] = $c['decide'];
                $this->tl->add($on . ' 14:20:00', $by, function () use ($c, $what) {
                    $expense = Expense::findOrFail($this->ctx['exp'][$c['k']]);
                    $what === 'approve'
                        ? app(ExpenseController::class)->approve($expense)
                        : $this->submit(ExpenseController::class, 'reject', ['reject_reason' => $c['decide'][3]], $expense);
                });
            }
            if ($c['pay']) {
                [$on, $by, $how] = $c['pay'];
                $this->tl->add($on . ' 16:00:00', $by, function () use ($c, $how) {
                    $expense = Expense::findOrFail($this->ctx['exp'][$c['k']]);
                    if ($this->funds($how) < (float) $expense->total_amount + 1000) {
                        $this->skipped[] = $c['k'] . ' payment';

                        return;
                    }
                    $this->submit(ExpenseController::class, 'pay', ['payment_type' => 'Account'] + $this->fund($how), $expense);
                });
            }
        }
    }

    /** What the employee panel does: an unpaid claim waiting for approval, with its lines. */
    private function submitClaim(array $c): Expense
    {
        $items = $c['items'];
        $expense = Expense::create([
            'voucher_no' => '', 'category_id' => $c['cat'], 'expense_by' => (string) $c['emp'], 'date' => $c['d'], 'total_amount' => round(array_sum(array_column($items, 2)), 2),
            'note' => $c['note'], 'status' => 'Unpaid', 'approval_status' => 'Pending', 'employee_id' => $c['emp'], 'entry_id' => null,
            'branch_id' => 1, 'cost_center_id' => $c['cc'], 'order_id' => $c['order'] ?? null, 'buyer_visit_id' => $c['visit'] ?? null,
        ]);
        $expense->invoice_no = 'EXP000' . $expense->id;
        $expense->save();
        foreach ($items as [$name, $qty, $amount]) {
            ExpenseDetail::create(['expense_id' => $expense->id, 'name' => $name, 'qty' => $qty, 'amount' => $amount, 'entry_id' => 0, 'status' => 'Active']);
        }
        $this->ctx['exp'][$c['k']] = $expense->id;

        return $expense;
    }

    // ------------------------------------------------------------------------------------------------ buyer visits

    /** Each expense of the Nordlys visit (17-21 Nov) and the Iberia visit (7-9 Dec) gets its expense, and the link is set. */
    private function planVisits(): void
    {
        $orderNordlys = Demo::id('orders', 'po_number', 'NF-4500231');
        $orderIberia = Demo::id('orders', 'po_number', 'IM-26-0521');
        $first = DB::table('buyer_visits')->where('code', 'VIS-2026-001')->first();
        $second = DB::table('buyer_visits')->where('code', 'VIS-2026-002')->first();
        $names = DB::table('expense_categories')->pluck('name', 'id');

        // VIS-2026-001: paid by accounts the day each bill came, from the bank (vendors) or from cash (small items).
        foreach (DB::table('buyer_visit_expenses')->where('buyer_visit_id', $first->id)->orderBy('spent_on')->orderBy('id')->get() as $i => $row) {
            $vendor = $row->vendor_id ? DB::table('users')->where('id', $row->vendor_id)->value('company_name') : null;
            $usd = $row->currency_id != 1;
            $this->tl->add($row->spent_on . ' ' . sprintf('15:%02d:00', 10 + $i), 'rubel', function () use ($row, $first, $vendor, $usd, $names, $orderNordlys, $i) {
                $label = ($names[$row->expense_category_id] ?? 'Expense') . ($vendor ? ': ' . $vendor : ': paid in cash') . ($usd ? ' (USD ' . number_format((float) $row->amount, 2) . ' at ' . (float) $row->exchange_rate . ')' : '');
                $expense = $this->spend(['k' => 'vis1_' . $row->id, 'd' => substr((string) $row->spent_on, 0, 10), 'cat' => (int) $row->expense_category_id, 'cc' => 1, 'by' => (int) $first->host_id,
                    'v' => 'PV-VIS001-' . ($i + 1), 'pay' => $row->vendor_id ? 'bank' : 'cash', 'order' => $orderNordlys,
                    'items' => [[$label . ' for the Nordlys visit, 17-21 Nov', 1, (float) $row->base_amount]],
                    'note' => 'Buyer visit VIS-2026-001, Nordlys Fashion: design review and factory visits. Bill ' . ($vendor ? 'from ' . $vendor : 'from petty purchases') . '.']);
                $this->linkVisitExpense($row->id, $first->id, $expense, $usd ? [(int) $row->currency_id, (float) $row->exchange_rate, (float) $row->base_amount] : null);
            });
        }

        // VIS-2026-002 (recoverable from Iberia): the host's claims, approved, mostly still unpaid.
        foreach (DB::table('buyer_visit_expenses')->where('buyer_visit_id', $second->id)->orderBy('spent_on')->orderBy('id')->get() as $i => $row) {
            $vendor = $row->vendor_id ? DB::table('users')->where('id', $row->vendor_id)->value('company_name') : null;
            $usd = $row->currency_id != 1;
            $claim = ['k' => 'vis2_' . $row->id, 'd' => substr((string) $row->spent_on, 0, 10), 'emp' => (int) $second->host_id, 'cat' => (int) $row->expense_category_id, 'cc' => 1, 'order' => $orderIberia, 'visit' => (int) $second->id,
                'items' => [[($names[$row->expense_category_id] ?? 'Expense') . ($vendor ? ': ' . $vendor : ': petty purchase') . ' for the Iberia visit, 7-9 Dec' . ($usd ? ' (USD ' . number_format((float) $row->amount, 2) . ' at ' . (float) $row->exchange_rate . ')' : ''), 1, (float) $row->base_amount]],
                'note' => 'Buyer visit VIS-2026-002, Iberia Moda: fabric selection. Recoverable from the buyer.',
                'decide' => ['approve', '2026-12-11', 'farhana'], 'pay' => $row->vendor_id ? null : ['2026-12-11', 'rubel', 'cash']];
            $this->tl->add($claim['d'] . ' 17:' . sprintf('%02d', 10 + $i) . ':00', 'admin', function () use ($claim, $row, $second, $usd) {
                $expense = $this->submitClaim($claim);
                $this->linkVisitExpense($row->id, $second->id, $expense, $usd ? [(int) $row->currency_id, (float) $row->exchange_rate, (float) $row->base_amount] : null);
            });
            $this->tl->add('2026-12-11 14:' . sprintf('%02d', 20 + $i) . ':00', 'farhana', fn () => app(ExpenseController::class)->approve(Expense::findOrFail($this->ctx['exp'][$claim['k']])));
            if ($claim['pay']) {
                $this->tl->add('2026-12-11 16:' . sprintf('%02d', 20 + $i) . ':00', 'rubel', function () use ($claim) {
                    $expense = Expense::findOrFail($this->ctx['exp'][$claim['k']]);
                    if ($this->funds('cash') < (float) $expense->total_amount + 1000) {
                        $this->skipped[] = $claim['k'] . ' payment';

                        return;
                    }
                    $this->submit(ExpenseController::class, 'pay', ['payment_type' => 'Account'] + $this->fund('cash'), $expense);
                });
            }
        }
    }

    private function linkVisitExpense(int $rowId, int $visitId, ?Expense $expense, ?array $usd): void
    {
        if (! $expense) {
            return;
        }
        $expense->forceFill(['buyer_visit_id' => $visitId] + ($usd ? ['currency_id' => $usd[0], 'exchange_rate' => $usd[1], 'base_amount' => $usd[2]] : ['currency_id' => 1, 'exchange_rate' => 1, 'base_amount' => $expense->total_amount]))->save();
        BuyerVisitExpense::whereKey($rowId)->update(['expense_id' => $expense->id]);
    }

    // ------------------------------------------------------------------------------------------------ the two sourcing purchases

    private function planPurchases(): void
    {
        $dtb = $this->fund('dtb');
        // P0001 Teesta Labels & Tags: paid in full by cheque, cleared.
        $this->tl->add('2026-12-08 11:20:00', 'rubel', function () use ($dtb) {
            $purchase = DB::table('purchses')->where('pid', 'P0001')->first();
            $this->payPurchase($purchase, round((float) $purchase->totalamount, 2), '2026-12-08', ['4471251', '2026-12-08', 'Deshi Trust Bank PLC'], 'Full settlement of invoice ' . $purchase->reference_invoice_no . ' (labels and tags); matched to the goods receipt.');
        });
        // P0002 Rupsha Trims & Packaging: part paid by cheque; the rest is held until the carton shortage is credited.
        $this->tl->add('2026-12-05 11:20:00', 'rubel', function () {
            $purchase = DB::table('purchses')->where('pid', 'P0002')->first();
            $this->payPurchase($purchase, 40000, '2026-12-05', ['4471247', '2026-12-05', 'Deshi Trust Bank PLC'], 'Part payment of invoice ' . $purchase->reference_invoice_no . '; the balance waits for the supplier\'s credit note for the short carton delivery.');
        });
    }

    private function payPurchase(object $purchase, float $amount, string $date, array $cheque, string $note): void
    {
        if ($this->funds('dtb') < $amount + 1000) {
            $this->skipped[] = 'payment of ' . $purchase->pid;

            return;
        }
        $this->submit(OrderSupplierPaymentController::class, 'store', ['purchase_id' => $purchase->id, 'payment_type' => 'Account', 'amount' => $amount, 'date' => $date, 'note' => $note]
            + $this->fund('dtb') + $this->chequeFields($cheque));
    }

    // ------------------------------------------------------------------------------------------------ cheque register

    /** A cheque moves on: deposited, cleared, bounced or cancelled (the screen's own actions). */
    private function chequeStep(string $when, string $account, string $no, string $action, string $note, string $by = 'rubel'): void
    {
        $this->tl->add($when, $by, function () use ($account, $no, $action, $note) {
            $cheque = Cheque::where('cheque_no', $no)->where('account_id', $this->acct($account))->orderByDesc('id')->first();
            if (! $cheque) {
                $this->skipped[] = "cheque $no not recorded ($action)";

                return;
            }
            [$ok, $message] = Cheques::act($cheque, $action, $note);
            if (! $ok) {
                throw new \RuntimeException("Cheque $no: $message");
            }
        });
    }

    private function planCheques(): void
    {
        // Cheques we wrote.
        $this->chequeStep('2026-10-17 11:40:00', 'dtb', '4471203', 'clear', 'Presented by the landlord');
        $this->chequeStep('2026-11-17 11:40:00', 'dtb', '4471229', 'clear', 'Presented by the landlord');
        $this->chequeStep('2026-12-02 11:40:00', 'dtb', '4471236', 'clear', 'Presented by the law firm');
        $this->chequeStep('2026-12-09 11:40:00', 'dtb', '4471247', 'clear', 'Presented by the supplier');
        $this->chequeStep('2026-12-11 11:40:00', 'dtb', '4471251', 'clear', 'Presented by the supplier');
        $this->chequeStep('2026-12-11 11:45:00', 'dtb', '4471255', 'clear', 'Presented by the MD');
        // 4471262 (December rent, written 10 Dec) has not been presented by the landlord yet.

        // The audit retainer cheque is lost by the courier on 30 Oct: stopped at the bank, the payment taken off the books,
        // and the retainer paid again with a new cheque on 31 Oct (cleared on 3 Nov).
        $this->tl->add('2026-10-30 12:20:00', 'rubel', function () {
            $cheque = Cheque::where('cheque_no', '4471210')->where('account_id', $this->acct('dtb'))->firstOrFail();
            [$ok, $message] = Cheques::act($cheque, 'cancel', 'Cheque lost in the courier; stop-payment given to DTB on 30 Oct. To be paid again with a new cheque.');
            if (! $ok) {
                throw new \RuntimeException($message);
            }
            ExpensePaymentHistory::where('expense_id', $this->ctx['exp']['audit_ret'])->get()->each->delete();
        });
        $this->tl->add('2026-10-31 11:10:00', 'rubel', function () {
            $expense = Expense::findOrFail($this->ctx['exp']['audit_ret']);
            $this->submit(ExpenseController::class, 'pay', ['payment_type' => 'Account'] + $this->fund('dtb') + $this->chequeFields(['4471218', '2026-10-31', 'Deshi Trust Bank PLC']), $expense);
        });
        $this->chequeStep('2026-11-03 11:40:00', 'dtb', '4471218', 'clear', 'Presented by the audit firm');

        // Cheques we received. The MD's capital cheque is good; the sister concern's first cheque comes back.
        $this->chequeStep('2026-10-21 10:20:00', 'dtb', 'MD-PB-118820', 'deposit', 'Deposited at the DTB branch');
        $this->chequeStep('2026-10-23 10:20:00', 'dtb', 'MD-PB-118820', 'clear', 'Credited by the bank');
        $this->chequeStep('2026-11-04 10:20:00', 'dtb', 'SC-009211', 'deposit', 'Deposited at the DTB branch');
        $this->chequeStep('2026-11-06 10:20:00', 'dtb', 'SC-009211', 'bounce', 'Returned by Prime Bank: insufficient funds in the drawer\'s account. Loan entry reversed; a new cheque was asked for.');
        $this->chequeStep('2026-11-10 10:20:00', 'dtb', 'SC-009245', 'deposit', 'Deposited at the DTB branch');
        $this->chequeStep('2026-11-12 10:20:00', 'dtb', 'SC-009245', 'clear', 'Credited by the bank');
        $this->chequeStep('2026-12-12 12:10:00', 'dtb', 'MD-PB-118903', 'deposit', 'Deposited at the DTB branch; in clearing');
    }

    // ------------------------------------------------------------------------------------------------ journal vouchers

    private function voucher(string $when, string $by, string $narration, array $lines): void
    {
        $this->tl->add($when, $by, function () use ($narration, $lines, $when) {
            $post = [];
            foreach ($lines as [$code, $debit, $credit, $note, $cc]) {
                $post[] = ['account' => $this->ledger($code), 'debit' => $debit, 'credit' => $credit, 'note' => $note] + ($cc ? ['cost_center_id' => $cc] : []);
            }
            $entry = Journal::post('manual', null, ['date' => substr($when, 0, 10), 'narration' => $narration, 'lines' => $post, 'manual' => true, 'branch' => 1]);
            $this->ctx['jv'][] = $entry->entry_no;
        });
    }

    private function planJournalVouchers(): void
    {
        // Accrual of the audit and tax-filing fee, one month at a time.
        $this->voucher('2026-10-31 17:30:00', 'rubel', 'Accrual: audit and tax-filing fee, October 2026 (provision BDT 25,000 a month)', [['6260', 25000, 0, 'Audit and tax-filing fee, October', 4], ['2180', 0, 25000, 'Hossain Rahim & Co.', null]]);
        $this->voucher('2026-11-30 17:30:00', 'rubel', 'Accrual: audit and tax-filing fee, November 2026 (provision BDT 25,000 a month)', [['6260', 25000, 0, 'Audit and tax-filing fee, November', 4], ['2180', 0, 25000, 'Hossain Rahim & Co.', null]]);
        // Provision for the Eid-ul-Fitr festival bonus (paid in March 2027).
        $this->voucher('2026-11-30 17:40:00', 'rubel', 'Provision: Eid-ul-Fitr 2027 festival bonus, October and November (BDT 30,000 a month)', [['6120', 60000, 0, 'Festival bonus provision', 5], ['2180', 0, 60000, 'Provision for festival bonus', null]]);
        // The cash advances spent on the advance holders' bills: the expense side was booked, so the advance is cleared against it.
        $this->settleAdvances('2026-11-30 17:50:00', ['adv1_courier', 'adv1_swatch', 'adv1_courier2', 'adv2_car', 'adv2_lunch', 'adv2_transfer'],
            'Staff cash advances spent: sampling advance (Tanvir Ahmed) and buyer visit advance (Imran Hossain) settled against their bills');
        $this->settleAdvances('2026-12-15 12:10:00', ['adv3_courier'], 'Staff cash advance spent so far: sample courier advance (Shirin Akter) settled against the DHL bill of 11 Dec');
    }

    /** Expenses paid from a staff advance post no entry for the advance itself; accounts clears it against the bills with a journal voucher. */
    private function settleAdvances(string $when, array $keys, string $narration): void
    {
        $this->tl->add($when, 'rubel', function () use ($when, $keys, $narration) {
            $spent = round((float) ExpensePaymentHistory::whereIn('expense_id', collect($this->ctx['exp'])->only($keys)->values())->sum('advance_amount'), 2);
            $entry = Journal::post('manual', null, ['date' => substr($when, 0, 10), 'narration' => $narration, 'manual' => true, 'branch' => 1,
                'lines' => [['account' => $this->ledger('2180'), 'debit' => $spent, 'credit' => 0, 'note' => 'Bills paid from the advances'], ['account' => $this->ledger('1180'), 'debit' => 0, 'credit' => $spent, 'note' => 'Cash advance to staff cleared']]]);
            $this->ctx['jv'][] = $entry->entry_no;
        });
    }

    // ------------------------------------------------------------------------------------------------ budgets

    /** Ledger code => [Oct, Nov, Dec]. */
    private const BUDGET_COMPANY = [
        '4110' => [3000000, 20000000, 16000000], '4400' => [200000, 1000000, 800000],
        '5110' => [3000000, 5500000, 3500000],
        '6110' => [1240000, 1255000, 1260000], '6120' => [0, 80000, 60000], '6130' => [56000, 56000, 57000], '6140' => [6000, 9000, 9000], '6150' => [4000, 12000, 8000],
        '6160' => [0, 9000, 0],         '6290' => [185000, 185000, 185000], '6350' => [65000, 70000, 70000], '6340' => [15000, 70000, 40000], '6250' => [8000, 60000, 30000], '6230' => [10000, 25000, 20000],
        '6300' => [20000, 10000, 10000], '6310' => [0, 12000, 0], '6210' => [4000, 6000, 8000], '6260' => [80000, 110000, 80000], '6320' => [15000, 8000, 8000],
        '6280' => [12000, 10000, 10000], '6240' => [0, 8000, 0], '6220' => [6000, 6000, 6000], '6330' => [0, 120000, 40000],
        '6480' => [300000, 900000, 1000000], '6490' => [20000, 40000, 40000],
    ];

    private const BUDGET_ADMIN = [
        '6110' => [325000, 325000, 330000], '6290' => [185000, 185000, 185000], '6350' => [65000, 70000, 70000], '6230' => [10000, 25000, 20000], '6300' => [20000, 10000, 10000],
        '6320' => [10000, 8000, 8000], '6250' => [6000, 6000, 12000], '6240' => [0, 8000, 0], '6220' => [6000, 6000, 6000], '6120' => [0, 40000, 30000],
    ];

    private const BUDGET_MERCH = [
        '6110' => [392000, 402000, 405000], '6280' => [12000, 10000, 10000], '6340' => [12000, 60000, 30000], '6310' => [0, 12000, 0], '6250' => [0, 50000, 20000],
        '6330' => [0, 120000, 40000], '6320' => [10000, 5000, 5000],
    ];

    private const BUDGET_ACCOUNTS = [
        '6110' => [148000, 148000, 150000], '6210' => [4000, 6000, 8000], '6260' => [80000, 110000, 80000],
    ];

    private function planBudgets(): void
    {
        $this->tl->add('2026-10-16 10:00:00', 'rubel', function () {
            // The depreciation of January-September was booked in one entry on 30 Sep (go-live catch-up): the plan carries it in September.
            $catchUp = (float) DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
                ->where('l.ledger_account_id', $this->ledger('6410'))->where('e.date', '<', '2026-10-01')->sum(DB::raw('l.debit - l.credit'));
            $this->ctx['dep_catch_up'] = ceil($catchUp / 5000) * 5000;
        });
        $this->budget('company', 'FY 2026 operating budget, whole company (October to December plan)', null, self::BUDGET_COMPANY, '2026-10-16 10:30:00', '2026-10-20 12:00:00', fn () => ['6410' => [9 => $this->ctx['dep_catch_up'], 10 => 93500, 11 => 93500, 12 => 93500]]);
        $this->budget('admin', 'Q4 2026 budget, HR & Administration', 5, self::BUDGET_ADMIN, '2026-10-16 11:15:00', '2026-10-20 12:10:00');
        $this->budget('merch', 'Q4 2026 budget, Merchandising', 1, self::BUDGET_MERCH, '2026-10-16 11:40:00', '2026-10-20 12:20:00');
        $this->budget('accounts', 'Q4 2026 budget, Accounts & Finance', 4, self::BUDGET_ACCOUNTS, '2026-10-16 12:05:00', '2026-10-20 12:30:00');

        // 5 Dec: freight and travel raised for the December shipments; a new version of the company budget, approved on the 6th.
        $this->tl->add('2026-12-05 10:30:00', 'rubel', function () {
            app(BudgetDeskController::class)->copy($this->ctx['budget']['company']);
            $id = (int) DB::table('budgets')->orderByDesc('id')->value('id');
            $rows = ['6480' => [300000, 900000, 1250000], '6330' => [0, 120000, 60000], '6340' => [15000, 70000, 60000]];
            $this->ctx['budget']['company_v2'] = $id;
            $this->saveBudgetLines($id, $rows);
        });
        $this->tl->add('2026-12-06 12:00:00', 'karim', function () {
            app(BudgetDeskController::class)->approve($this->ctx['budget']['company_v2']);
        });
        // A revised HR & Administration budget is drafted on the 12th and waits for the MD.
        $this->tl->add('2026-12-12 15:00:00', 'rubel', function () {
            app(BudgetDeskController::class)->copy($this->ctx['budget']['admin']);
            $id = (int) DB::table('budgets')->orderByDesc('id')->value('id');
            $this->ctx['budget']['admin_v2'] = $id;
            $this->saveBudgetLines($id, ['6290' => [185000, 185000, 185000], '6350' => [65000, 70000, 78000], '6250' => [6000, 6000, 20000]]);
        });
    }

    private function budget(string $key, string $name, ?int $cc, array $lines, string $madeAt, string $approvedAt, ?callable $more = null): void
    {
        $this->tl->add($madeAt, 'rubel', function () use ($key, $name, $cc, $lines, $more) {
            $lines = ($more ? $more() : []) + $lines;
            $budget = BudgetRow::create(['financial_year_id' => Demo::id('financial_years', 'name', 'FY 2026'), 'branch_id' => null, 'cost_center_id' => $cc, 'name' => $name,
                'remarks' => 'Plan for the quarter by ledger and month; actuals come from the books.', 'entry_id' => auth('admin')->id(), 'status' => 'Active']);
            $this->ctx['budget'][$key] = $budget->id;
            $this->saveBudgetLines($budget->id, $lines);
        });
        $this->tl->add($approvedAt, 'karim', fn () => app(BudgetDeskController::class)->approve($this->ctx['budget'][$key]));
    }

    /** The screen's own grid save: one amount per ledger and month (Oct, Nov, Dec). */
    private function saveBudgetLines(int $budgetId, array $codes): void
    {
        $amt = [];
        foreach ($codes as $code => $months) {
            $byMonth = array_key_exists(0, $months) ? array_combine([10, 11, 12], $months) : $months;   // Oct-Dec triple, or [month => amount]
            foreach ($byMonth as $month => $amount) {
                $amt[$this->ledger((string) $code)][(int) $month] = $amount;
            }
        }
        $this->submit(BudgetDeskController::class, 'lines', ['amt' => $amt], $budgetId);
    }

    // ------------------------------------------------------------------------------------------------ cash forecast

    private function planForecast(): void
    {
        // The treasury desk reads open commission invoices, export bills, factory payables, BTB bills (20 Dec), packing credit and freight
        // by itself; these lines add what the books cannot know. [on, direction, what, amount, probability, settled on, remarks]
        $payroll = fn () => round((float) DB::table('transaction_histories')->where('module_id', 6)->whereBetween('date', ['2026-12-01', '2026-12-05'])->sum('amount'), 2) ?: 1170000.0;
        $this->tl->add('2026-12-15 10:30:00', 'rubel', function () use ($payroll) {
            $pay = $payroll();
            $usd = Demo::id('currencies', 'code', 'USD');
            $rows = [
                ['2026-12-29', 'out', 'Year-end dinner and staff gifts', 90000, 70, null, 'Approved by the MD in principle.'],
                ['2027-01-02', 'out', 'Payroll, December 2026 (net salaries)', $pay, 100, null, 'Same as November; paid on the second working day.'],
                ['2027-01-05', 'out', 'Office contents and burglary insurance, annual premium', 28000, 100, null, null],
                ['2027-01-10', 'out', 'Office rent, January', 185000, 100, null, null],
                ['2027-01-10', 'out', 'Sister concern loan, instalment 2 of 4', 150000, 100, null, null],
                ['2027-01-12', 'out', 'Electricity, internet and phones, December bills', 72000, 90, null, null],
                ['2027-01-15', 'out', 'VAT and tax deducted at source on rent and fees, quarterly deposit', 62400, 100, null, null],
                ['2027-01-20', 'out', 'Audit fee, interim instalment', 120000, 80, null, null],
                ['2027-02-02', 'out', 'Payroll, January 2027 (net salaries)', $pay, 100, null, null],
                ['2027-02-10', 'out', 'Office rent, February; sister concern loan instalment 3', 335000, 100, null, null],
                ['2027-03-02', 'out', 'Payroll, February 2027 (net salaries)', round($pay * 1.02, 2), 100, null, null],
                ['2027-03-08', 'out', 'Eid-ul-Fitr festival bonus (one basic salary)', round($pay * 0.6, 2), 90, null, 'Provision of BDT 60,000 booked so far.'],
                ['2026-12-28', 'in', 'Hosting cost of the Iberia visit billed back to the buyer (VIS-2026-002)', 77051.60, 70, null, 'Recoverable visit; claims approved on 11 Dec.'],
                ['2027-01-12', 'in', 'Interest on the DTB current account, quarter', 12400, 100, null, null],
                ['2027-02-05', 'in', 'AIT refund claim, FY 2025-26', 145000, 40, null, 'Filed with the tax return.'],
            ];
            foreach ($rows as [$on, $dir, $what, $amount, $prob, $settled, $remarks]) {
                CashForecast::create(['forecast_on' => $on, 'account_id' => null, 'direction' => $dir, 'description' => $what, 'amount' => $amount, 'currency_id' => Demo::id('currencies', 'code', 'BDT'),
                    'exchange_rate' => 1, 'probability' => $prob, 'settled_on' => $settled, 'remarks' => $remarks, 'status' => 'Active', 'entry_id' => auth('admin')->id()]);
            }
            // A dollar inflow expected on the export account.
            CashForecast::create(['forecast_on' => '2027-01-18', 'account_id' => $this->acct('bcb'), 'direction' => 'in', 'description' => 'Sample and development charges from Lone Star Outfitters (USD)', 'amount' => 8400,
                'currency_id' => $usd, 'exchange_rate' => 123.0, 'probability' => 60, 'remarks' => 'Invoiced with the sample parcels.', 'status' => 'Active', 'entry_id' => auth('admin')->id()]);
        });
        // Lines that came true in the quarter: planned in October, ticked off on the day the money went (settled).
        foreach ([
            ['2026-10-16 15:00:00', '2026-11-01', 'Payroll, October 2026 (net salaries)', 1170996.0, '2026-11-02 17:00:00', 'Paid on 1-2 Nov.'],
            ['2026-10-16 15:05:00', '2026-11-15', 'Office rent, November', 185000, '2026-11-15 17:00:00', 'Cheque 4471229.'],
            ['2026-11-18 15:00:00', '2026-12-02', 'Payroll, November 2026 (net salaries)', 1221077.60, '2026-12-03 17:00:00', 'Paid on 2-3 Dec.'],
        ] as $i => [$madeAt, $on, $what, $amount, $settledAt, $remarks]) {
            $this->tl->add($madeAt, 'rubel', function () use ($i, $on, $what, $amount, $remarks) {
                $this->ctx['forecast'][$i] = CashForecast::create(['forecast_on' => $on, 'account_id' => $this->acct('dtb'), 'direction' => 'out', 'description' => $what, 'amount' => $amount,
                    'currency_id' => Demo::id('currencies', 'code', 'BDT'), 'exchange_rate' => 1, 'probability' => 100, 'remarks' => 'Planned in advance. ' . $remarks, 'status' => 'Active', 'entry_id' => auth('admin')->id()])->id;
            });
            $this->tl->add($settledAt, 'rubel', fn () => CashForecast::whereKey($this->ctx['forecast'][$i])->first()->update(['settled_on' => substr($settledAt, 0, 10), 'edit_id' => auth('admin')->id()]));
        }
    }

    // ------------------------------------------------------------------------------------------------ month end: FX revaluation

    private function planMonthEnd(): void
    {
        // November month end: every foreign-currency ledger revalued at the Bangladesh Bank rate of 30 November (reversed on 1 Dec by the posting itself).
        $this->tl->add('2026-12-01 09:45:00', 'rubel', function () {
            foreach (Finance::foreignBalances('2026-11-30') as $b) {
                $rate = Finance::rateOn((int) $b->currency_id, '2026-11-30');
                if (! $rate) {
                    continue;
                }
                $row = FxRevaluation::create(['revalued_on' => '2026-11-30', 'currency_id' => $b->currency_id, 'rate' => $rate, 'ledger_account_id' => $b->ledger_account_id,
                    'remarks' => 'November month-end revaluation of ' . $b->code . ' ' . $b->name . ' at the Bangladesh Bank rate of 30 Nov.', 'status' => 'Active', 'entry_id' => auth('admin')->id()]);
                $this->ctx['fxr'][] = $row->id;
            }
        });
    }

    // ------------------------------------------------------------------------------------------------ bank statements and reconciliation

    private function planBanking(): void
    {
        $bank = new FinanceBanking();
        // October: agreed on 4 Nov. The new audit cheque (cleared 3 Nov) is not on the October statement.
        $this->tl->add('2026-11-04 15:00:00', 'rubel', function () use ($bank) {
            $this->ctx['recs']['dtb_oct'] = $bank->statement('dtb', '2026-10-15', '2026-10-31', ['note' => 'DTB statement for the second half of October.', 'close' => true, 'closer' => 'karim',
                'close_note' => 'Agreed with the DTB statement; the audit retainer cheque cleared on 3 Nov.']);
        });
        // November: agreed on 3 Dec. The law firm's cheque (4471236) is not presented yet on 30 Nov.
        $this->tl->add('2026-12-03 15:00:00', 'rubel', function () use ($bank) {
            $this->ctx['recs']['dtb_nov'] = $bank->statement('dtb', '2026-11-01', '2026-11-30', ['note' => 'DTB statement for November.', 'close' => true, 'closer' => 'karim',
                'close_note' => 'Agreed with the DTB statement; cheque 4471236 cleared on 2 Dec.']);
        });
        // December, up to today: left open. The bank took a quarterly fee the books do not have yet, and the electricity payment shows a different amount.
        $this->tl->add('2026-12-15 16:30:00', 'rubel', function () use ($bank) {
            $desco = $this->journalLineOf('desco_nov', 'dtb');
            $bookedAmount = (float) DB::table('journal_lines')->where('id', $desco)->value('credit');
            $charge = 1150.0;
            $this->ctx['recs']['dtb_dec'] = $bank->statement('dtb', '2026-12-01', '2026-12-15', [
                'note' => 'DTB statement 1-15 December. Open: two items to chase (see the lines).',
                'extra' => [['2026-12-12', 'DTB SMS banking and e-statement quarterly fee, incl. VAT', $charge, 0]],
                'wrong' => [$desco => $bookedAmount - 90],
                // The bank balance is lower by the fee it took, and higher by the 90 it took less on the electricity payment.
                'adjust' => -$charge + 90,
            ]);
            $this->ctx['desco_line'] = $desco;
        });
        // The dollar export account: matched line by line against the ledger, open (the cash book carries no rows for an account the export side posts to).
        $this->tl->add('2026-12-15 17:00:00', 'rubel', function () use ($bank) {
            $usd = (float) DB::table('journal_lines')->where('ledger_account_id', Demo::id('accounts', 'title', self::ACCOUNTS['bcb']) ? DB::table('accounts')->where('id', $this->acct('bcb'))->value('ledger_account_id') : 0)->sum(DB::raw('fc_debit - fc_credit'));
            $this->ctx['recs']['bcb'] = $bank->statement('bcb', '2026-10-15', '2026-12-15', [
                'note' => 'BCB statement in USD, 15 October to 15 December. Matched to the export-side postings; open until the SWIFT charge is booked.',
                'extra' => [['2026-12-11', 'SWIFT and correspondent bank charges (USD)', 35.0, 0]],
                'balance' => round($usd - 35.0, 2),
            ]);
        });
    }

    /** The journal line of an expense's payment on an account. */
    private function journalLineOf(string $expenseKey, string $account): int
    {
        $payment = ExpensePaymentHistory::where('expense_id', $this->ctx['exp'][$expenseKey])->firstOrFail();
        $cash = DB::table('transaction_histories')->where('module_id', 5)->where('module_invoice_id', $payment->id)->firstOrFail();

        return (int) DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('e.source_type', 'cash')->where('e.source_id', $cash->id)->where('l.ledger_account_id', DB::table('accounts')->where('id', $this->acct($account))->value('ledger_account_id'))->value('l.id');
    }

    // ------------------------------------------------------------------------------------------------ period lock

    /** October is signed off by the MD on 2 Dec; November stays open for the month-end close in progress. Last thing the stage does. */
    private function lockOctober(): void
    {
        $this->on('2026-12-02 17:30:00', 'karim', function () {
            $lock = PeriodLock::create(['financial_year_id' => Demo::id('financial_years', 'name', 'FY 2026'), 'month' => 10,
                'remarks' => 'October closed after the bank reconciliation and the audit accruals; no more entries.', 'status' => 'Active', 'entry_id' => auth('admin')->id()]);
            $this->ctx['lock'] = $lock->id;
        });
    }

    // ------------------------------------------------------------------------------------------------ checks

    /** @return array<string, array{0: bool, 1: string}> */
    private function checks(): array
    {
        $c = [];
        $ok = function (string $what, bool $pass, string $detail = '') use (&$c) {
            $c[$what] = [$pass, $detail];
        };

        // The journal balances: overall and entry by entry.
        [$debit, $credit] = Finance::journalTotals();
        $ok('journal debit = credit', abs($debit - $credit) < 0.005, number_format($debit, 2) . ' / ' . number_format($credit, 2));
        $bad = DB::table('journal_lines')->select('journal_entry_id')->groupBy('journal_entry_id')->havingRaw('ROUND(SUM(debit) - SUM(credit), 2) != 0')->count();
        $ok('every journal entry balances', $bad === 0, "$bad unbalanced");
        $ok('every cash book row is journalised', count(\App\Lib\CashJournal::unposted()) === 0, count(\App\Lib\CashJournal::unposted()) . ' not posted');

        // No account below zero, in the cash book or in the ledger (dollar accounts in dollars), and the running balance never dipped.
        foreach (self::ACCOUNTS as $key => $title) {
            $account = DB::table('accounts')->where('id', $this->acct($key))->first();
            $foreign = $account->currency_id && (int) $account->currency_id !== (int) Finance::baseCurrencyId();
            $line = DB::table('journal_lines')->where('ledger_account_id', $account->ledger_account_id);
            $ledger = round((float) (clone $line)->sum(DB::raw($foreign ? 'fc_debit - fc_credit' : 'debit - credit')), 2);
            $book = round((float) \App\Models\Account\Account::find($account->id)->balance($account->id), 2);
            // End-of-day balance of the ledger on every day since the quarter began: never below zero.
            $days = DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')->where('l.ledger_account_id', $account->ledger_account_id)
                ->groupBy('e.date')->orderBy('e.date')->selectRaw('e.date, sum(' . ($foreign ? 'l.fc_debit - l.fc_credit' : 'l.debit - l.credit') . ') as net')->pluck('net', 'date');
            $run = 0.0;
            $lowest = [null, 0.0];
            foreach ($days as $date => $net) {
                $run += (float) $net;
                if ($lowest[0] === null || $run < $lowest[1]) {
                    $lowest = [$date, $run];
                }
            }
            $ok("$title is not overdrawn", $ledger > -0.005 && $book > -0.005 && $lowest[1] > -0.005, 'ledger ' . number_format($ledger, 2) . ', cash book ' . number_format($book, 2)
                . ($lowest[0] ? ', lowest end-of-day ' . number_format($lowest[1], 2) . ' on ' . $lowest[0] : ''));
        }
        $low = DB::table('transaction_histories')->where('created_at', '>=', '2026-10-15')->where('module_id', '!=', 1)->min('per_balance');
        $ok('no cash book row left an account negative', $low === null || (float) $low > -0.005, 'lowest balance after a row ' . number_format((float) $low, 2));

        // Staff advances: the register and the ledger agree once the vouchers are posted; the payables hold exactly the open claims and provisions.
        $registers = round((float) CashAdvance::all()->sum(fn ($a) => $a->balance($a->id)), 2);
        $ok('staff advances: register = ledger 1180', abs($registers - Finance::ledgerBalance('1180')) < 0.005, number_format($registers, 2) . ' / ' . number_format(Finance::ledgerBalance('1180'), 2));
        $unpaid = round((float) Expense::where('approval_status', 'Approved')->where('status', 'Unpaid')->sum('total_amount'), 2);
        $accrued = round(-1 * (float) DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('l.ledger_account_id', $this->ledger('2180'))->where('e.id', '>', $this->ctx['entry_floor'])->sum(DB::raw('l.debit - l.credit')), 2);
        $provisions = round((float) DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('e.source_type', 'manual')->where('e.id', '>', $this->ctx['entry_floor'])->where('l.ledger_account_id', $this->ledger('2180'))->where('e.narration', 'not like', '%advance%')->sum('l.credit'), 2);
        $ok('expenses payable (this stage) = unpaid approved claims + the provisions', abs($accrued - ($unpaid + $provisions)) < 0.005,
            number_format($accrued, 2) . ' vs ' . number_format($unpaid, 2) . ' + ' . number_format($provisions, 2));

        // Bank statements against the ledger: only the intended differences are left.
        $this->checkStatements($ok);

        // Budgets: actual = what the journal holds on the same ledger, months and scope.
        $this->checkBudgets($ok);

        // Nothing dated after today.
        $late = 0;
        foreach (['expenses' => 'date', 'transaction_histories' => 'date', 'journal_entries' => 'date', 'deposits' => 'date', 'withdrawals' => 'date', 'account_transfers' => 'date', 'official_loans' => 'date',
            'official_loan_payments' => 'date', 'cheques' => 'cheque_date', 'bank_reconciliations' => 'statement_date', 'bank_statement_lines' => 'line_on', 'fx_revaluations' => 'revalued_on',
            'order_supplier_payments' => 'date'] as $table => $col) {
            $late += DB::table($table)->where($col, '>', Demo::TODAY)->count();
        }
        foreach (['expenses', 'expense_payment_histories', 'transaction_histories', 'journal_entries', 'cheques', 'budgets', 'cash_forecasts', 'bank_reconciliations', 'fx_revaluations', 'period_locks', 'tax_rates'] as $table) {
            $late += DB::table($table)->where('created_at', '>', Demo::TODAY . ' 23:59:59')->count();
        }
        $ok('nothing dated after 15 Dec 2026', $late === 0, "$late rows");

        // The October lock: exists, refuses new entries, and nothing of ours was written after it into October.
        $lock = DB::table('period_locks')->where('id', $this->ctx['lock'] ?? 0)->first();
        $others = DB::table('period_locks')->whereNull('deleted_at')->where('status', 'Active')->where('id', '!=', $lock->id ?? 0)->count();
        $ok('only October is locked', $lock && (int) $lock->month === 10 && $others === 0, 'locks: ' . DB::table('period_locks')->whereNull('deleted_at')->count());
        $ok('a locked month refuses entries', \App\Lib\FinancialYears::problemWith('2026-10-20') !== null && \App\Lib\FinancialYears::problemWith('2026-11-20') === null, (string) \App\Lib\FinancialYears::problemWith('2026-10-20'));
        $refused = false;
        DB::beginTransaction();
        try {
            $this->submit(DepositController::class, 'store', $this->fund('dtb') + ['amount' => 1000, 'date' => '2026-10-20', 'note' => 'lock probe']);
        } catch (\Throwable) {
            $refused = true;
        }
        DB::rollBack();
        $ok('a deposit dated in October is refused', $refused);
        $inOct = DB::table('journal_entries')->whereBetween('date', ['2026-10-01', '2026-10-31'])->where('created_at', '>', $lock->locked_at ?? '9999')->count();
        $ok('nothing written into October after the lock', $inOct === 0, "$inOct entries");
        $ok('closed financial year: none (FY 2026 stays open)', DB::table('financial_years')->where('status', 'Closed')->count() === 0);

        return $c;
    }

    private function checkStatements(callable $ok): void
    {
        $recs = $this->ctx['recs'] ?? [];
        foreach (['dtb_oct' => 'DTB October', 'dtb_nov' => 'DTB November'] as $k => $label) {
            $r = $recs[$k] ?? null;
            $ok("$label reconciliation closed, every line matched", $r && $r['closed'] && $r['matched'] === $r['lines'] && abs((float) $r['difference']) < 0.01,
                $r ? $r['lines'] . ' lines, ' . $r['matched'] . ' matched, difference ' . $r['difference'] : 'missing');
        }
        // December: exactly two statement lines unmatched (the fee not booked; the electricity amount), difference = fee - 90.
        $dec = $recs['dtb_dec'] ?? null;
        $ok('DTB December open with exactly the two intended statement differences', $dec && ! $dec['closed'] && count($dec['unmatched']) === 2 && abs((float) $dec['difference'] - (-1060.0)) < 0.01,
            $dec ? 'unmatched: ' . implode(' | ', $dec['unmatched']) . '; difference ' . $dec['difference'] : 'missing');
        // Ledger lines of the DTB account that no statement line covers: only the wrong-amount one, the cheque not presented, the deposit in clearing, the cancelled cheque's pair.
        $account = DB::table('accounts')->where('id', $this->acct('dtb'))->first();
        $matched = DB::table('bank_statement_lines')->whereNotNull('journal_line_id')->pluck('journal_line_id')->all();
        $open = DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('l.ledger_account_id', $account->ledger_account_id)->where('e.date', '>=', '2026-10-15')->whereNotIn('e.source_type', ['opening.balances', 'erp.fxr', 'erp.fxr.back'])
            ->whereNotIn('l.id', $matched ?: [0])->get(['l.id', 'e.source_type', 'e.source_id', 'e.status']);
        $chequeOf = DB::table('cheques')->whereIn('transaction_history_id', $open->where('source_type', 'cash')->pluck('source_id')->all() ?: [0])->get()->keyBy('transaction_history_id');
        $stray = $open->filter(function ($l) use ($chequeOf) {
            $cheque = $chequeOf->get($l->source_id);
            if ($l->id === ($this->ctx['desco_line'] ?? 0)) {
                return false;
            }

            return ! ($cheque && in_array($cheque->status, ['Pending', 'Deposited', 'Cancelled'], true));
        });
        $ok('DTB ledger lines off the statement are only the intended ones', $stray->isEmpty(), $open->count() . ' off the statement, ' . $stray->count() . ' unexplained');
        $bcb = $recs['bcb'] ?? null;
        $ok('BCB dollar statement: every ledger line matched, one bank charge not booked', $bcb && $bcb['matched'] === $bcb['lines'] - 1 && count($bcb['unmatched']) === 1, $bcb ? $bcb['lines'] . ' lines, ' . $bcb['matched'] . ' matched' : 'missing');
        $ok('statement lines never later than their statement', DB::table('bank_statement_lines as s')->join('bank_reconciliations as r', 'r.id', '=', 's.bank_reconciliation_id')->whereColumn('s.line_on', '>', 'r.statement_date')->count() === 0);
        $ok('a matched line has the ledger line\'s amount', DB::table('bank_statement_lines as s')->join('journal_lines as l', 'l.id', '=', 's.journal_line_id')->join('bank_reconciliations as r', 'r.id', '=', 's.bank_reconciliation_id')
            ->join('accounts as a', 'a.id', '=', 'r.account_id')
            ->whereRaw("round(case when a.currency_id = 1 then s.debit + s.credit else s.debit + s.credit end, 2) != round(case when a.currency_id = 1 then l.debit + l.credit else l.fc_debit + l.fc_credit end, 2)")->count() === 0);
    }

    private function checkBudgets(callable $ok): void
    {
        $year = DB::table('financial_years')->where('name', 'FY 2026')->first();
        $wrong = [];
        $lines = 0;
        foreach (BudgetSupport::approvedIn((int) $year->id) as $a) {
            $b = $a->budget;
            foreach ($a->report['rows'] as $row) {
                $upto = $a->report['upto'];
                $to = $a->report['months'][$upto - 1][3];
                $q = DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
                    ->where('l.ledger_account_id', $row->id)->whereBetween('e.date', [$year->start_date, $to])
                    ->when($b->branch_id, fn ($q) => $q->where('e.branch_id', $b->branch_id))->when($b->cost_center_id, fn ($q) => $q->where('l.cost_center_id', $b->cost_center_id));
                $dr = (float) (clone $q)->sum('l.debit');
                $cr = (float) (clone $q)->sum('l.credit');
                $actual = round($row->type === 'Expense' ? $dr - $cr : $cr - $dr, 2);
                $lines++;
                if (abs($actual - $row->actual) > 0.005) {
                    $wrong[] = $b->name . ' ' . $row->code . ' ' . $row->actual . ' vs ' . $actual;
                }
            }
        }
        $ok('budget actuals = the ledger', ! $wrong && $lines > 0, $lines . ' lines checked' . ($wrong ? '; ' . implode(', ', array_slice($wrong, 0, 3)) : ''));
        $states = DB::table('budgets')->whereNull('deleted_at')->selectRaw('stage, count(*) n')->groupBy('stage')->pluck('n', 'stage')->all();
        $ok('budgets: approved by someone else than the maker', DB::table('budgets')->where('stage', 'Approved')->whereColumn('approved_by', 'entry_id')->count() === 0, json_encode($states));
    }

    // ------------------------------------------------------------------------------------------------ report

    private function counts(): array
    {
        $out = [];
        foreach (['expenses', 'expense_details', 'expense_payment_histories', 'order_supplier_payments', 'transaction_histories', 'journal_entries', 'journal_lines', 'cheques', 'deposits', 'withdrawals',
            'account_transfers', 'official_loans', 'official_loan_payments', 'buyer_visit_expenses', 'budgets', 'budget_lines', 'cash_forecasts', 'bank_reconciliations', 'bank_statement_lines',
            'fx_revaluations', 'tax_rates', 'period_locks'] as $table) {
            $out[$table] = DB::table($table)->count();
        }

        return $out;
    }

    private function report(array $summary, array $before, float $seconds): void
    {
        $say = fn (string $line) => $this->command ? $this->command->line($line) : print($line . "\n");
        $say('Finance: ' . ($summary['events'] ?? 0) . ' dated events played in ' . $seconds . ' s' . (! empty($summary['rolled_back']) ? ' (ROLLED BACK)' : '') . '.');
        foreach ($summary['counts'] ?? [] as $table => $n) {
            $say(sprintf('  %-28s %6d  (+%d)', $table, $n, $n - $before[$table]));
        }
        foreach ($summary['checks'] ?? [] as $what => [$pass, $detail]) {
            $say(sprintf('  [%s] %-70s %s', $pass ? 'ok' : 'FAIL', $what, $detail));
        }
        foreach ($this->skipped as $s) {
            $say('  skipped (not enough money): ' . $s);
        }
        foreach ($this->ctx['jv'] ?? [] as $no) {
            $say('  journal voucher ' . $no);
        }
    }
}

/** Thrown to roll the stage back after a dry run or failed checks. */
class FinanceRollback extends \RuntimeException
{
}
