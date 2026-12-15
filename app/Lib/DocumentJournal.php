<?php

namespace App\Lib;

use App\Models\Account\CustomerDuePayment;
use App\Models\Account\CustomerLoan;
use App\Models\Account\OfficialLoan;
use App\Models\Account\OrderPayment;
use App\Models\Account\OrderSupplierPayment;
use App\Models\Expense\Expense;
use App\Models\HR\ConveyanceAllowance;
use App\Models\HR\FestivalBonusDetail;
use App\Models\HR\Loan;
use App\Models\HR\OverTimeAllowance;
use App\Models\HR\ProvidentFundTransaction;
use App\Models\HR\SalaryGenerate;
use App\Models\Order\Order;
use App\Models\Order\OrderReturn;
use App\Models\Order\PurchaseReturn;
use App\Models\Order\Purchse;
use App\Models\Product\ProductDamage;
use App\Models\Product\ProductStock;
use App\Models\Report\Asset;
use App\Models\Service\ServiceInvoice;
use App\Models\Setting\Year;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * What the documents say, as journal entries — Step 3b of
 * docs/accounting-plan.md.
 *
 * `App\Lib\CashJournal` records the money moving. This records the *reason*:
 * a sale is income when it is invoiced, a cost when the goods go out, an
 * expense when it is approved — whether or not anybody has paid yet.
 *
 * Every rule here mirrors `App\Lib\ProfitLoss` exactly — the same rows, the
 * same filters, the same dates. That is deliberate: the income statement built
 * from this journal has to agree with the Profit & Loss report to the paisa,
 * and the only way to be sure is to recognise the same things on the same days.
 * `docs/tools/verify_journal.php` proves it, along with Receivable matching
 * `User::receivable()` and Payable matching `User::payable()`.
 *
 * A document's entry is keyed on (source, id), so posting it again restates it
 * rather than doubling it. That makes rebuild() safe to run whenever.
 */
class DocumentJournal
{
    /** Every document kind, as source => [model, the method that builds it]. */
    public const KINDS = [
        'customer.opening'   => [User::class, 'partyOpening'],
        'order.invoice'      => [Order::class, 'orderInvoice'],
        'order.cogs'         => [Order::class, 'orderCost'],
        'order_return'       => [OrderReturn::class, 'salesReturn'],
        'order_return.cogs'  => [OrderReturn::class, 'salesReturnCost'],
        'purchase'           => [Purchse::class, 'purchase'],
        'purchase_return'    => [PurchaseReturn::class, 'purchaseReturn'],
        'asset.contribution' => [Asset::class, 'assetContribution'],
        'order_payment.part' => [OrderPayment::class, 'customerPaymentParts'],
        'due_payment.part'   => [CustomerDuePayment::class, 'duePaymentParts'],
        'supplier_payment.part' => [OrderSupplierPayment::class, 'supplierPaymentParts'],
        'expense'            => [Expense::class, 'expense'],
        'salary'             => [SalaryGenerate::class, 'salary'],
        'service_invoice'    => [ServiceInvoice::class, 'serviceInvoice'],
        'conveyance'         => [ConveyanceAllowance::class, 'conveyance'],
        'overtime'           => [OverTimeAllowance::class, 'overtime'],
        'festival_bonus'     => [FestivalBonusDetail::class, 'festivalBonus'],
        'pf'                 => [ProvidentFundTransaction::class, 'providentFund'],
        'employee_loan'      => [Loan::class, 'employeeLoanInterest'],
        'customer_loan'      => [CustomerLoan::class, 'customerLoanInterest'],
        'official_loan'      => [OfficialLoan::class, 'officialLoanInterest'],
        'product_damage'     => [ProductDamage::class, 'productDamage'],
        'stock_adjustment'   => [ProductStock::class, 'stockAdjustment'],
    ];

    /** The sources a given model owns, so one model can post more than one. */
    public static function sourcesFor(Model $row): array
    {
        $out = [];

        foreach (self::KINDS as $source => [$class, $method]) {
            if ($row instanceof $class) {
                $out[$source] = $method;
            }
        }

        return $out;
    }

    /**
     * Refuse the save before it happens, when it would post into a closed year.
     *
     * The posting itself can only run once the row is written — a new document
     * has no id until then — and by that point refusing would leave the row
     * saved and the books behind it. So the period is checked here, on the way
     * in, and only when the entry would actually change: editing a customer's
     * phone number must not be blocked by a year closing.
     */
    public static function assertPostable(Model $row): void
    {
        if (!Journal::installed() || Journal::isMuted()) {
            return;
        }

        foreach (self::sourcesFor($row) as $source => $method) {
            $spec  = self::$method($row);
            $id    = $row->exists ? $row->getKey() : null;
            $entry = $id === null ? null : Journal::liveFor($source, $id);

            if (!Journal::wouldChange($source, $id, $spec)) {
                continue;
            }

            // Moving an entry out of a period changes that period too.
            if ($entry) {
                FinancialYears::guard($entry->date->format('Y-m-d'));
            }

            if ($spec['lines'] ?? []) {
                FinancialYears::guard($spec['date'] ?? null);
            }
        }
    }

    /** Post or restate every entry this document owns. */
    public static function sync(Model $row): void
    {
        if (!Journal::installed() || Journal::isMuted()) {
            return;
        }

        foreach (self::sourcesFor($row) as $source => $method) {
            $spec = self::$method($row);

            Journal::post($source, $row->getKey(), [
                'date'      => $spec['date'] ?? null,
                'narration' => $spec['narration'] ?? null,
                'lines'     => $spec['lines'] ?? [],
            ] + array_intersect_key($spec, ['branch' => 1]));
        }
    }

    /** Deleting a document reverses its entries, which a closed year refuses. */
    public static function assertRemovable(Model $row): void
    {
        if (!Journal::installed() || Journal::isMuted()) {
            return;
        }

        foreach (array_keys(self::sourcesFor($row)) as $source) {
            if ($entry = Journal::liveFor($source, $row->getKey())) {
                FinancialYears::guard($entry->date->format('Y-m-d'));
            }
        }
    }

    /** The document is gone: reverse what it posted. */
    public static function remove(Model $row): void
    {
        if (!Journal::installed() || Journal::isMuted()) {
            return;
        }

        foreach (array_keys(self::sourcesFor($row)) as $source) {
            Journal::remove($source, $row->getKey(), 'The document it came from was deleted.');
        }
    }

    // ================================================================== openings

    /**
     * What a customer owed us, or we owed a supplier, before the books opened.
     *
     * The other side is capital: whatever the business was carrying on day one
     * was put there by its owner.
     */
    public static function partyOpening(User $user): array
    {
        $opening = round((float) $user->opening, 2);
        $isCustomer = $user->type !== 'supplier';

        return [
            'date'      => FinancialYears::openingDate() ?: date('Y-m-d'),
            'narration' => 'Opening balance — ' . $user->name,
            'lines'     => [
                $isCustomer
                    ? ['account' => ChartOfAccounts::RECEIVABLE, 'debit' => $opening, 'party_type' => 'customer', 'party_id' => $user->id]
                    : ['account' => ChartOfAccounts::PAYABLE, 'credit' => $opening, 'party_type' => 'supplier', 'party_id' => $user->id],
                ['account' => ChartOfAccounts::CAPITAL, 'debit' => $isCustomer ? 0 : $opening, 'credit' => $isCustomer ? $opening : 0],
            ],
        ];
    }

    // ================================================================== selling

    /**
     * The sales invoice.
     *
     * The customer owes the whole bill. Of it, the base is income, the VAT is
     * owed to the government, and the AIT is the customer's to withhold — 1150
     * is a control account that nets to nothing once they do.
     */
    public static function orderInvoice(Order $order): array
    {
        // Finance setting finance.order_sales: export orders earn through commercial invoices and commission
        // (App\Support\Posting), so by default an order itself posts no sales (design 7.13, D04).
        if (self::isDeleted($order) || ! \App\Support\Finance::ordersPostSales()) {
            return self::nothing();
        }

        $vat   = round((float) $order->vat_amount, 2);
        $ait   = round((float) $order->ait_amount, 2);
        $total = round((float) $order->totalamount, 2);

        return [
            'date'      => $order->date,
            'narration' => 'Sales invoice ' . ($order->invoice_no ?: $order->oid),
            'lines'     => [
                ['account' => ChartOfAccounts::RECEIVABLE, 'debit' => $total, 'party_type' => 'customer', 'party_id' => $order->customer_id],
                ['account' => ChartOfAccounts::SALES, 'credit' => round($total - $vat - $ait, 2)],
                ['account' => ChartOfAccounts::VAT_PAYABLE, 'credit' => $vat],
                ['account' => ChartOfAccounts::AIT_RECEIVABLE, 'credit' => $ait],
            ],
        ];
    }

    /** The goods leaving stock, at the cost fixed when the sale was made. */
    public static function orderCost(Order $order): array
    {
        if (self::isDeleted($order) || ! \App\Support\Finance::ordersPostSales()) {
            return self::nothing();
        }

        $cost = round((float) $order->purchase_amount, 2);

        return [
            'date'      => $order->date,
            'narration' => 'Cost of goods sold — ' . ($order->invoice_no ?: $order->oid),
            'lines'     => [
                ['account' => ChartOfAccounts::COGS, 'debit' => $cost],
                ['account' => ChartOfAccounts::INVENTORY, 'credit' => $cost],
            ],
        ];
    }

    /** A sales return: the invoice, backwards. Dated when it was entered. */
    public static function salesReturn(OrderReturn $return): array
    {
        // Under the export flow an order posted no sales, so a return has none to take back (App\Support\OldSales).
        if (! \App\Support\Finance::ordersPostSales()) {
            return self::nothing();
        }

        $vat   = round((float) $return->vat_amount, 2);
        $ait   = round((float) $return->ait_amount, 2);
        $total = round((float) $return->totalamount, 2);

        return [
            'date'      => $return->created_at,
            'narration' => 'Sales return against order #' . $return->order_id,
            'lines'     => [
                ['account' => ChartOfAccounts::SALES, 'debit' => round($total - $vat - $ait, 2)],
                ['account' => ChartOfAccounts::VAT_PAYABLE, 'debit' => $vat],
                ['account' => ChartOfAccounts::AIT_RECEIVABLE, 'debit' => $ait],
                ['account' => ChartOfAccounts::RECEIVABLE, 'credit' => $total, 'party_type' => 'customer', 'party_id' => $return->customer_id],
            ],
        ];
    }

    public static function salesReturnCost(OrderReturn $return): array
    {
        if (! \App\Support\Finance::ordersPostSales()) {
            return self::nothing();
        }

        $cost = round((float) $return->purchase_total, 2);

        return [
            'date'      => $return->created_at,
            'narration' => 'Returned goods back into stock — order #' . $return->order_id,
            'lines'     => [
                ['account' => ChartOfAccounts::INVENTORY, 'debit' => $cost],
                ['account' => ChartOfAccounts::COGS, 'credit' => $cost],
            ],
        ];
    }

    // ================================================================== buying

    /**
     * A purchase.
     *
     * The supplier is owed the bill. Transport is a cost now; the discount is
     * income now; input VAT and AIT are recoverable. What is left is the value
     * of the goods, which sits in stock until they are sold.
     */
    public static function purchase(Purchse $purchase): array
    {
        if (self::isDeleted($purchase)) {
            return self::nothing();
        }

        $total     = round((float) $purchase->totalamount, 2);
        $discount  = round((float) $purchase->discount, 2);
        $vat       = round((float) $purchase->vat, 2);
        $ait       = round((float) $purchase->ait, 2);
        $transport = round((float) $purchase->transport_cost, 2);

        // Whatever is not tax, carriage or discount is the goods themselves.
        $goods = round($total + $discount - $vat - $ait - $transport, 2);

        return [
            'date'      => $purchase->date,
            'narration' => 'Purchase ' . ($purchase->pid ?: $purchase->reference_invoice_no),
            'lines'     => [
                ['account' => ChartOfAccounts::INVENTORY, 'debit' => $goods],
                ['account' => ChartOfAccounts::PURCHASE_TRANSPORT, 'debit' => $transport],
                ['account' => ChartOfAccounts::VAT_RECEIVABLE, 'debit' => $vat],
                ['account' => ChartOfAccounts::AIT_RECEIVABLE, 'debit' => $ait],
                ['account' => ChartOfAccounts::DISCOUNT_RECEIVED, 'credit' => $discount],
                ['account' => ChartOfAccounts::PAYABLE, 'credit' => $total, 'party_type' => 'supplier', 'party_id' => $purchase->supplier_id],
            ],
        ];
    }

    /**
     * A purchase return.
     *
     * Goods go back and the supplier owes us less. It is the purchase run backwards,
     * line for line:
     *
     *   purchase                          return
     *   Dr Inventory   goods              Cr Inventory   goods (their full value)
     *   Dr Transport   carriage           Cr Transport   carriage refunded
     *   Cr Discount    discount           Dr Discount    the discount that goes back with the goods
     *   Cr Payable     bill               Dr Payable     what the supplier no longer bills
     *
     * The discount is income the day the purchase is made, so it must be taken back
     * when the goods are, or sending everything back would leave that income standing
     * and a slice of Inventory with no goods behind it. Carriage is only credited when
     * the supplier actually refunds it. `ProfitLoss` follows the same two lines.
     *
     * The goods figure is worked back from the amount the supplier is credited rather than
     * summed from the lines, so an entry always balances even when the return was nudged by
     * a paisa to fit the purchase.
     */
    public static function purchaseReturn(PurchaseReturn $return): array
    {
        if (self::isDeleted($return)) {
            return self::nothing();
        }

        $amount    = round((float) $return->amount, 2);
        $vat       = round((float) $return->vat_amount, 2);
        $ait       = round((float) $return->ait_amount, 2);
        $discount  = round((float) $return->discount_amount, 2);
        $transport = round((float) $return->transport_amount, 2);
        $goods     = round($amount + $discount - $vat - $ait - $transport, 2);

        // ACC-03: Inventory moves by what FIFO took out (stored on the return when it was written), and whatever the
        // goods' value as the document states it differs by goes to Stock Valuation Variance. A return from before
        // that existed has no stored cost and posts the goods at their full value, exactly as it always did.
        $taken = $return->inventory_cost === null ? $goods : round((float) $return->inventory_cost, 2);

        return [
            'date'      => $return->created_at,
            'narration' => 'Purchase return against purchase #' . $return->purchase_id,
            'lines'     => array_merge([
                ['account' => ChartOfAccounts::PAYABLE, 'debit' => $amount, 'party_type' => 'supplier', 'party_id' => $return->supplier_id],
                ['account' => ChartOfAccounts::DISCOUNT_RECEIVED, 'debit' => $discount],
                ['account' => ChartOfAccounts::INVENTORY, 'credit' => $taken],
                ['account' => ChartOfAccounts::PURCHASE_TRANSPORT, 'credit' => $transport],
                ['account' => ChartOfAccounts::VAT_RECEIVABLE, 'credit' => $vat],
                ['account' => ChartOfAccounts::AIT_RECEIVABLE, 'credit' => $ait],
            ], self::variance($goods, $taken)),
        ];
    }

    /**
     * A fixed asset the owner put in, or one the business already had.
     *
     * Nothing was paid out of an account, so the other side is capital — the same reason
     * the opening entry credits it. An asset paid for from an account is not here: its cash
     * book row is its entry (module 38), and this returns nothing so the two cannot both post.
     */
    public static function assetContribution(Asset $asset): array
    {
        if (self::isDeleted($asset) || !$asset->funded_by_capital) {
            return self::nothing();
        }

        $cost = $asset->cost();

        return [
            'date'      => $asset->purchase_date ? substr((string) $asset->purchase_date, 0, 10) : null,
            'narration' => 'Fixed asset brought in — ' . $asset->title,
            'lines'     => [
                ['account' => $asset->ledgerAccountId(), 'debit' => $cost],
                ['account' => ChartOfAccounts::CAPITAL, 'credit' => $cost],
            ],
        ];
    }

    // ================================================================== settling without cash

    /**
     * The parts of a customer's payment that were not cash.
     *
     * The cash itself is module 2. What is left over settles the invoice all
     * the same: an advance already held, tax the customer withheld (modules 30
     * and 31), and a discount allowed. Only the advance and the discount belong
     * here — the two tax parts have cash book rows of their own.
     */
    public static function customerPaymentParts(OrderPayment $payment): array
    {
        // An order payment settles an order invoice; under the export flow there is none (the buyer's money
        // comes in through Export Money Received).
        if (! \App\Support\Finance::ordersPostSales()) {
            return self::nothing();
        }

        $advance  = round((float) $payment->advance_amount, 2);
        $discount = round((float) $payment->less_amount
            - (float) $payment->vat_deducted_amount - (float) $payment->ait_deducted_amount, 2);

        return [
            'date'      => $payment->date,
            'narration' => 'Settled without cash — ' . ($payment->tnx_no ?: 'order payment #' . $payment->id),
            'lines'     => [
                ['account' => ChartOfAccounts::CUSTOMER_ADVANCE, 'debit' => $advance, 'party_type' => 'customer', 'party_id' => $payment->customer_id],
                ['account' => ChartOfAccounts::DISCOUNT_ALLOWED, 'debit' => $discount],
                ['account' => ChartOfAccounts::RECEIVABLE, 'credit' => round($advance + $discount, 2), 'party_type' => 'customer', 'party_id' => $payment->customer_id],
            ],
        ];
    }

    /** The discount on a due payment; the cash is module 17. */
    public static function duePaymentParts(CustomerDuePayment $payment): array
    {
        $discount = round((float) $payment->less_amount, 2);

        return [
            'date'      => $payment->date,
            'narration' => 'Discount allowed — ' . ($payment->tnx_no ?: 'due payment #' . $payment->id),
            'lines'     => [
                ['account' => ChartOfAccounts::DISCOUNT_ALLOWED, 'debit' => $discount],
                ['account' => ChartOfAccounts::RECEIVABLE, 'credit' => $discount, 'party_type' => 'customer', 'party_id' => $payment->customer_id],
            ],
        ];
    }

    /** The mirror image on the buying side: our advance, and their discount. */
    public static function supplierPaymentParts(OrderSupplierPayment $payment): array
    {
        $advance  = round((float) $payment->advance_amount, 2);
        $discount = round((float) $payment->less_amount
            - (float) $payment->vat_deducted_amount - (float) $payment->ait_deducted_amount, 2);

        return [
            'date'      => $payment->date,
            'narration' => 'Settled without cash — ' . ($payment->tnx_no ?: 'supplier payment #' . $payment->id),
            'lines'     => [
                ['account' => ChartOfAccounts::PAYABLE, 'debit' => round($advance + $discount, 2), 'party_type' => 'supplier', 'party_id' => $payment->supplier_id],
                ['account' => ChartOfAccounts::SUPPLIER_ADVANCE, 'credit' => $advance, 'party_type' => 'supplier', 'party_id' => $payment->supplier_id],
                ['account' => ChartOfAccounts::DISCOUNT_RECEIVED, 'credit' => $discount],
            ],
        ];
    }

    // ================================================================== running costs

    /** An approved expense, on its own category's account. */
    public static function expense(Expense $expense): array
    {
        if (self::isDeleted($expense) || $expense->approval_status !== 'Approved') {
            return self::nothing();
        }

        $amount = round((float) $expense->total_amount, 2);

        // Branch and department (design 7.14) let Budget vs Actual read the cost where it was spent.
        return [
            'date'      => $expense->date,
            'branch'    => $expense->branch_id ?: null,
            'narration' => 'Expense ' . ($expense->voucher_no ?: $expense->invoice_no ?: '#' . $expense->id),
            'lines'     => [
                ['account' => self::expenseAccount($expense), 'debit' => $amount, 'cost_center_id' => $expense->cost_center_id],
                ['account' => ChartOfAccounts::EXPENSE_PAYABLE, 'credit' => $amount],
            ],
        ];
    }

    /**
     * One month's payroll for one employee.
     *
     * Gross pay and the company's fund share are the cost; out of it come the
     * member's own fund share, any advance or loan instalment recovered, and
     * what is actually left to pay.
     */
    public static function salary(SalaryGenerate $salary): array
    {
        if (!in_array($salary->status, ['Generated', 'Paid'], true)) {
            return self::nothing();
        }

        $employee = ['party_type' => 'employee', 'party_id' => $salary->employee_id];
        $pf       = round((float) $salary->pf_amount, 2);
        $company  = round((float) $salary->tetra_pf_amount, 2);

        // The cost lines carry the employee's department (design 7.14), when one is set, for Budget vs Actual.
        $person = \Illuminate\Support\Facades\DB::table('employees')->where('id', $salary->employee_id)->first(['cost_center_id', 'branch_id']);
        $cost   = $employee + ($person?->cost_center_id ? ['cost_center_id' => (int) $person->cost_center_id] : []);

        return ['branch' => $person?->branch_id ? (int) $person->branch_id : null] + [
            'date'      => self::monthEnd($salary->month_id, $salary->year_id),
            'narration' => 'Payroll — employee #' . $salary->employee_id,
            'lines'     => [
                // A fine is a reduction of the cost, not a separate income.
                ['account' => ChartOfAccounts::SALARY, 'debit' => round((float) $salary->salary_amount - (float) $salary->fine_amount, 2)] + $cost,
                ['account' => ChartOfAccounts::FESTIVAL_BONUS, 'debit' => round((float) $salary->bonus_amount, 2)] + $cost,
                ['account' => ChartOfAccounts::ARREAR, 'debit' => round((float) $salary->arrear_amount, 2)] + $cost,
                ['account' => ChartOfAccounts::OVERTIME, 'debit' => round((float) $salary->overtime_amount, 2)] + $cost,
                ['account' => ChartOfAccounts::PF_COMPANY, 'debit' => $company] + $cost,
                ['account' => ChartOfAccounts::PF_PAYABLE, 'credit' => round($pf + $company, 2)] + $employee,
                ['account' => ChartOfAccounts::EMPLOYEE_ADVANCE, 'credit' => round((float) $salary->advance_salary_amount + (float) $salary->loan_amount, 2)] + $employee,
                ['account' => ChartOfAccounts::SALARY_PAYABLE, 'credit' => round((float) $salary->payable_amount, 2)] + $employee,
            ],
        ];
    }

    /** A service bill — income, but never part of the customer due. */
    public static function serviceInvoice(ServiceInvoice $invoice): array
    {
        if (self::isDeleted($invoice) || $invoice->approval_status !== 'Approved') {
            return self::nothing();
        }

        // Since Step 1 of the service plan a bill carries VAT and AIT, so the
        // customer owes the whole bill while only the base is income — the
        // same shape as a sales invoice.
        $total = $invoice->billed();
        $vat   = round((float) $invoice->vat_amount, 2);
        $ait   = round((float) $invoice->ait_amount, 2);

        return [
            // `date` is the authority, and ProfitLoss reads the same column.
            // The month-end fallback is only for bills raised before the
            // column existed.
            'date'      => $invoice->date
                ?: ($invoice->month_id ? self::monthEnd($invoice->month_id, $invoice->year_id) : $invoice->created_at),
            'narration' => 'Service bill ' . ($invoice->invoice_no ?: '#' . $invoice->id),
            'lines'     => [
                ['account' => ChartOfAccounts::SERVICE_RECEIVABLE, 'debit' => $total, 'party_type' => 'customer', 'party_id' => $invoice->customer_id],
                ['account' => ChartOfAccounts::SERVICE_INCOME, 'credit' => round($total - $vat - $ait, 2)],
                ['account' => ChartOfAccounts::VAT_PAYABLE, 'credit' => $vat],
                ['account' => ChartOfAccounts::AIT_RECEIVABLE, 'credit' => $ait],
            ],
        ];
    }

    public static function conveyance(ConveyanceAllowance $claim): array
    {
        if (!in_array($claim->status, ['Unpaid', 'Paid', 'Partial'], true)) {
            return self::nothing();
        }

        $amount = round((float) $claim->amount, 2);

        return [
            'date'      => $claim->date,
            'narration' => 'Conveyance allowance — employee #' . $claim->employee_id,
            'lines'     => [
                ['account' => ChartOfAccounts::CONVEYANCE, 'debit' => $amount, 'party_type' => 'employee', 'party_id' => $claim->employee_id],
                ['account' => ChartOfAccounts::SALARY_PAYABLE, 'credit' => $amount, 'party_type' => 'employee', 'party_id' => $claim->employee_id],
            ],
        ];
    }

    /**
     * Overtime paid on its own, outside the payroll run.
     *
     * Without an account it was part of the month's pay and is already in the
     * payroll entry; counting it here as well would double the cost.
     */
    public static function overtime(OverTimeAllowance $allowance): array
    {
        if ($allowance->status !== 'Active' || !$allowance->account_id) {
            return self::nothing();
        }

        $amount = round((float) $allowance->amount, 2);

        return [
            'date'      => $allowance->date,
            'narration' => 'Overtime allowance — employee #' . $allowance->employee_id,
            'lines'     => [
                ['account' => ChartOfAccounts::OVERTIME, 'debit' => $amount, 'party_type' => 'employee', 'party_id' => $allowance->employee_id],
                ['account' => ChartOfAccounts::SALARY_PAYABLE, 'credit' => $amount, 'party_type' => 'employee', 'party_id' => $allowance->employee_id],
            ],
        ];
    }

    public static function festivalBonus(FestivalBonusDetail $detail): array
    {
        $parent = $detail->festivalbonus;

        if ($detail->status !== 'Active' || !$parent || $parent->status === 'Deleted') {
            return self::nothing();
        }

        $amount = round((float) $detail->amount, 2);

        return [
            'date'      => $parent->posting_date ?: $parent->date,
            'narration' => 'Festival bonus — employee #' . $detail->employee_id,
            'lines'     => [
                ['account' => ChartOfAccounts::FESTIVAL_BONUS, 'debit' => $amount, 'party_type' => 'employee', 'party_id' => $detail->employee_id],
                ['account' => ChartOfAccounts::SALARY_PAYABLE, 'credit' => $amount, 'party_type' => 'employee', 'party_id' => $detail->employee_id],
            ],
        ];
    }

    /**
     * The provident fund.
     *
     * Only two of its five kinds post here. Contributions come in through the
     * payroll entry and a withdrawal is cash; what is left is interest credited
     * to members — a cost to the company — and a balance carried in.
     */
    public static function providentFund(ProvidentFundTransaction $row): array
    {
        if ($row->status !== 'Active') {
            return self::nothing();
        }

        $amount   = round((float) $row->amount, 2);
        $employee = ['party_type' => 'employee', 'party_id' => $row->employee_id];

        if ($row->type === 'profit') {
            return [
                'date'      => $row->date,
                'narration' => 'Provident fund interest credited — employee #' . $row->employee_id,
                'lines'     => [
                    // Its own expense account: profit paid to members is not
                    // the company's matching contribution.
                    ['account' => ChartOfAccounts::PF_INTEREST, 'debit' => $amount] + $employee,
                    ['account' => ChartOfAccounts::PF_PAYABLE, 'credit' => $amount] + $employee,
                ],
            ];
        }

        if ($row->type === 'opening') {
            return [
                'date'      => FinancialYears::openingDate() ?: $row->date,
                'narration' => 'Provident fund brought forward — employee #' . $row->employee_id,
                'lines'     => [
                    ['account' => ChartOfAccounts::CAPITAL, 'debit' => $amount],
                    ['account' => ChartOfAccounts::PF_PAYABLE, 'credit' => $amount] + $employee,
                ],
            ];
        }

        return self::nothing();
    }

    // ================================================================== lending and borrowing

    /** Interest owed on an employee loan, earned the day it is given. */
    public static function employeeLoanInterest(Loan $loan): array
    {
        if ($loan->status !== 'Approved' || $loan->type !== 'Regular') {
            return self::nothing();
        }

        $interest = round(max(0, (float) $loan->total_amount - (float) $loan->amount), 2);

        return [
            'date'      => $loan->date,
            'narration' => 'Interest on employee loan ' . ($loan->invoice_no ?: '#' . $loan->id),
            'lines'     => [
                ['account' => ChartOfAccounts::EMPLOYEE_ADVANCE, 'debit' => $interest, 'party_type' => 'employee', 'party_id' => $loan->employee_id],
                ['account' => ChartOfAccounts::INTEREST_INCOME, 'credit' => $interest],
            ],
        ];
    }

    public static function customerLoanInterest(CustomerLoan $loan): array
    {
        return self::borrowedInterest($loan, ChartOfAccounts::CUSTOMER_LOAN, 'customer loan');
    }

    public static function officialLoanInterest(OfficialLoan $loan): array
    {
        return self::borrowedInterest($loan, ChartOfAccounts::OFFICIAL_LOAN, 'official loan');
    }

    /** Interest we owe on money borrowed, counted the day we borrow it. */
    private static function borrowedInterest(Model $loan, string $liability, string $label): array
    {
        $interest = round(max(0, (float) $loan->total_amount - (float) $loan->amount), 2);

        return [
            'date'      => $loan->date,
            'narration' => 'Interest on ' . $label . ' #' . $loan->getKey(),
            'lines'     => [
                ['account' => ChartOfAccounts::INTEREST_EXPENSE, 'debit' => $interest],
                ['account' => $liability, 'credit' => $interest],
            ],
        ];
    }

    // ================================================================== stock

    public static function productDamage(ProductDamage $damage): array
    {
        if ($damage->status !== 'Active') {
            return self::nothing();
        }

        // ACC-03. A damage written after the valuation option has a stored rate and a stored FIFO cost: the expense is
        // rate x qty, Inventory goes down by what FIFO took, and the difference is the variance. One from before that
        // has neither (NULL) and keeps today's entry: qty x the product's price on both sides.
        [$value, $taken] = self::stockValues($damage, (float) $damage->product?->purchase_price);

        return [
            'date'      => $damage->created_at,
            'narration' => 'Damaged stock — product #' . $damage->product_id,
            'lines'     => array_merge([
                ['account' => ChartOfAccounts::DAMAGED_STOCK, 'debit' => $value],
                ['account' => ChartOfAccounts::INVENTORY, 'credit' => $taken],
            ], self::variance($value, $taken)),
        ];
    }

    /** A counted difference: stock found is a gain, stock short is a loss. */
    public static function stockAdjustment(ProductStock $stock): array
    {
        if ($stock->type !== 'settlement') {
            return self::nothing();
        }

        $found = $stock->status === 'Plus';

        // ACC-03. Found goods enter at the stored rate (their FIFO layer is made at the same rate), so no variance is
        // needed; short goods leave at FIFO cost, the rest of rate x qty going to the variance account.
        [$value, $taken] = self::stockValues($stock, (float) $stock->product?->purchase_price);

        return [
            'date'      => $stock->created_at,
            'narration' => ($found ? 'Stock found' : 'Stock short') . ' — product #' . $stock->product_id,
            'lines'     => $found
                ? [
                    ['account' => ChartOfAccounts::INVENTORY, 'debit' => $value],
                    ['account' => ChartOfAccounts::STOCK_FOUND, 'credit' => $value],
                ]
                : array_merge([
                    ['account' => ChartOfAccounts::STOCK_SHORT, 'debit' => $value],
                    ['account' => ChartOfAccounts::INVENTORY, 'credit' => $taken],
                ], self::variance($value, $taken)),
        ];
    }

    /**
     * [what the movement is worth at its rate, what FIFO carried for it] for a damage or an adjustment.
     *
     * With a stored `inventory_cost` the row was written under the valuation option: the value is qty x the stored rate.
     * Without one it is a legacy row, valued at the product's current price on both sides — the old behaviour, untouched.
     * `App\Lib\ProfitLoss` reads the same two figures through this method's twin, `stockFigures()`; keep them in step.
     */
    public static function stockValues(Model $row, float $livePrice): array
    {
        if ($row->inventory_cost === null) {
            $value = round((float) $row->qty * $livePrice, 2);

            // A Plus row stamped with a rate but no FIFO cost (found goods have none) still uses its own rate.
            if (($row->unit_cost ?? null) !== null && ($row->status ?? null) === 'Plus') {
                $value = round((float) $row->qty * (float) $row->unit_cost, 2);
            }

            return [$value, $value];
        }

        $taken = round((float) $row->inventory_cost, 2);
        $value = ($row->unit_cost ?? null) !== null ? round((float) $row->qty * (float) $row->unit_cost, 2) : $taken;

        // Found goods carry no FIFO take: their layer is made at the rate, so cost and value are one figure.
        return ($row->status ?? null) === 'Plus' ? [$value, $value] : [$value, $taken];
    }

    /**
     * The line that makes up the difference between a value stated and the FIFO cost taken: a credit when the value is
     * above the cost (the expense was overstated, or the supplier credits more than the goods carried), a debit below it.
     */
    private static function variance(float $value, float $taken): array
    {
        $diff = round($value - $taken, 2);

        if (abs($diff) < 0.005) {
            return [];
        }

        return [$diff > 0
            ? ['account' => ChartOfAccounts::STOCK_VARIANCE, 'credit' => $diff]
            : ['account' => ChartOfAccounts::STOCK_VARIANCE, 'debit' => -$diff]];
    }

    // ================================================================== helpers

    private static function nothing(): array
    {
        return ['lines' => []];
    }

    private static function isDeleted(Model $row): bool
    {
        return ($row->status ?? null) === 'Deleted' || $row->deleted_at !== null;
    }

    /** An expense category's own account, or the catch-all. */
    private static function expenseAccount(Expense $expense)
    {
        $category = $expense->category;

        return $category?->ledger_account_id ? (int) $category->ledger_account_id : ChartOfAccounts::OTHER_EXPENSE;
    }

    /**
     * The last day of a payroll or billing month.
     *
     * Anything billed for a month belongs to that month, which is what
     * ProfitLoss does, so a report for March includes March's salary whenever
     * it was generated.
     */
    public static function monthEnd($monthId, $yearId): string
    {
        $year  = Year::find($yearId)?->name ?: date('Y');
        $month = max(1, min(12, (int) $monthId));

        return date('Y-m-t', strtotime(sprintf('%04d-%02d-01', (int) $year, $month)));
    }

    // ================================================================== keeping it honest

    /**
     * Post every document that has no entry, and restate the ones that drifted.
     *
     * Safe to run whenever: each entry is keyed on its document, so this
     * restates rather than duplicates. Step 4 uses it for the backfill.
     *
     * @return array source => how many were written
     */
    public static function rebuild(?callable $progress = null): array
    {
        $counts = [];

        foreach (self::KINDS as $source => [$class, $method]) {
            $written = 0;

            $class::query()->orderBy((new $class)->getKeyName())->chunk(200, function ($rows) use ($source, $method, &$written) {
                foreach ($rows as $row) {
                    $spec = self::$method($row);

                    // Counted on what came back, not on what was offered: a
                    // document whose amounts are all zero posts nothing, and
                    // reporting it as written would be a lie.
                    $entry = Journal::post($source, $row->getKey(), [
                        'date'      => $spec['date'] ?? null,
                        'narration' => $spec['narration'] ?? null,
                        'lines'     => $spec['lines'] ?? [],
                    ] + array_intersect_key($spec, ['branch' => 1]));

                    if ($entry) {
                        $written++;
                    }
                }
            });

            $counts[$source] = $written;

            if ($progress) {
                $progress($source, $written);
            }
        }

        return $counts;
    }

    /**
     * Entries whose document is gone.
     *
     * `pending()` walks the documents and asks what each one is missing, so
     * it is blind in the other direction: an entry left behind when its
     * document was removed outside the models — a delete straight in the
     * database, a truncate, an import — is invisible to it. That entry goes
     * on claiming a receivable for a sale nobody can see, which is exactly
     * how the books and `User::receivable()` drift apart.
     *
     * @return array<int, array{entry: JournalEntry, source: string, id: int}>
     */
    public static function orphans(): array
    {
        if (!Journal::installed()) {
            return [];
        }

        $out = [];

        foreach (self::KINDS as $source => [$class, $method]) {
            $live = $class::query()->pluck((new $class)->getKeyName())->flip();

            $entries = \App\Models\Account\JournalEntry::posted()
                ->where('source_type', $source)
                ->whereNotNull('source_id')
                ->get();

            foreach ($entries as $entry) {
                if (!$live->has($entry->source_id)) {
                    $out[] = ['entry' => $entry, 'source' => $source, 'id' => (int) $entry->source_id];
                }
            }
        }

        return $out;
    }

    /**
     * Remove them.
     *
     * Erased rather than reversed: a reversal records that something happened
     * and was undone, but these record something that is no longer there at
     * all, and a reversal pair would leave the same confusion behind in two
     * rows instead of one.
     *
     * @return int how many were removed
     */
    public static function pruneOrphans(): int
    {
        $removed = 0;

        foreach (self::orphans() as $orphan) {
            Journal::discard($orphan['source'], $orphan['id']);
            $removed++;
        }

        return $removed;
    }

    /** Documents whose entry is missing or disagrees with the row. */
    public static function pending(): array
    {
        $out = [];

        foreach (self::KINDS as $source => [$class, $method]) {
            $class::query()->chunk(200, function ($rows) use ($source, $method, &$out) {
                foreach ($rows as $row) {
                    $spec  = self::$method($row);
                    $lines = $spec['lines'] ?? [];
                    $want  = round(array_sum(array_map(fn ($l) => (float) ($l['debit'] ?? 0), $lines)), 2);
                    $entry = Journal::liveFor($source, $row->getKey());

                    if ($want <= 0) {
                        if ($entry) {
                            $out[] = "$source #{$row->getKey()}: posted but should not be";
                        }

                        continue;
                    }

                    if (!$entry) {
                        $out[] = "$source #{$row->getKey()}: no entry";
                    } elseif (abs((float) $entry->total - $want) > Journal::TOLERANCE) {
                        $out[] = "$source #{$row->getKey()}: entry {$entry->total}, document {$want}";
                    }
                }
            });
        }

        return $out;
    }
}
