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
use App\Models\Service\ServiceInvoice;
use App\Models\Setting\Year;

/**
 * Profit and loss for a period, on an accrual basis: income and cost count on
 * the date they arise, whether or not money has moved.
 *
 *   net sales    = invoices − returns, both without VAT and AIT
 *   gross profit = net sales − cost of the goods sold (returned cost added back)
 *   net profit   = gross profit + other income − expenses
 *
 * VAT and AIT are never income or expense here. Money lent, borrowed, repaid,
 * advanced, deposited or moved between accounts is not either, and buying stock
 * or assets is not an expense until the goods are sold.
 *
 * Dates: documents by their own date; returns, damages and stock adjustments by
 * when they were entered; anything billed or paid for a month (salary, monthly
 * service bills) counts when that month's last day falls inside the period.
 */
class ProfitLoss
{
    /**
     * What a sale is worth, in SQL — the invoice without the tax collected on
     * somebody else's behalf.
     *
     * The same rule as the `$withoutTax` closure in `build()`, written once so
     * that a screen which has to group by month or by customer (the dashboard
     * trend and its top-customer list) cannot quietly use a different
     * definition of "sales" from the report. Same reason
     * `ServiceInvoice::billedExpression()` exists.
     */
    public static function salesExpression(string $prefix = ''): string
    {
        return "({$prefix}totalamount - {$prefix}vat_amount - {$prefix}ait_amount)";
    }

    public static function build(string $from, string $to): array
    {
        $created = [$from . ' 00:00:00', $to . ' 23:59:59'];
        $dated   = fn ($query, string $column = 'date') => $query->whereDate($column, '>=', $from)->whereDate($column, '<=', $to);
        $live    = fn ($query, string $table) => $query->where(fn ($q) => $q->whereNull("$table.status")->orWhere("$table.status", '!=', 'Deleted'));

        // Same rule as DocumentJournal::orderInvoice(): with finance.order_sales on "export" an order posts no sales.
        $orders = $live($dated(Order::query()), 'orders')->when(! \App\Support\Finance::ordersPostSales(), fn ($q) => $q->whereRaw('1 = 0'))->with('orderdetail.product.category', 'orderdetail.product.brand')->get();
        $returns = OrderReturn::query()->whereBetween('created_at', $created)
            ->with('orderreturndetail.product.category', 'orderreturndetail.product.brand')->get();

        // ------------------------------------------------------------ trading
        $withoutTax = fn ($row) => $row->totalamount - $row->vat_amount - $row->ait_amount;
        // Same rule as salesExpression(); keep the two in step.

        $sales = [
            'discount' => self::money($orders->sum('discount_amount')),
            'sales'    => self::money($orders->sum($withoutTax)),
            'returns'  => self::money($returns->sum($withoutTax)),
        ];
        $sales['before_discount'] = self::money($sales['sales'] + $sales['discount']);
        $sales['net']             = self::money($sales['sales'] - $sales['returns']);

        $cost = [
            'sold'     => self::money($orders->sum('purchase_amount')),
            'returned' => self::money($returns->sum('purchase_total')),
        ];
        $cost['net'] = self::money($cost['sold'] - $cost['returned']);

        $gross = self::money($sales['net'] - $cost['net']);

        // ------------------------------------------------------------ other income and expenses
        $monthEnds = self::monthEnds($from, $to);
        $inMonths  = function ($query) use ($monthEnds) {
            return $query->where(function ($q) use ($monthEnds) {
                $q->whereRaw('1 = 0');
                foreach ($monthEnds as [$month, $years]) {
                    $q->orWhere(fn ($w) => $w->where('month_id', $month)->whereIn('year_id', $years));
                }
            });
        };

        // A service bill carries VAT and AIT since Step 1 of the service plan,
        // so income is the bill WITHOUT them — the same rule sales follows.
        // It is dated by its own `date`, which the monthly generator sets to
        // the month end, so this and `DocumentJournal::serviceInvoice()` can
        // never land a bill in different months.
        $serviceBills = fn () => $live(ServiceInvoice::query()->where('approval_status', 'Approved'), 'service_invoices');
        // The same fallback `ServiceInvoice::billed()` applies, from the one
        // place that spells it, so the report and the journal cannot drift.
        $serviceIncome = 'COALESCE(SUM(' . ServiceInvoice::billedExpression()
            . ' - COALESCE(vat_amount, 0) - COALESCE(ait_amount, 0)), 0)';

        $service = (float) $dated($serviceBills()->whereNotNull('date'))->selectRaw("$serviceIncome AS total")->value('total')
            + (float) $serviceBills()->whereNull('date')->whereBetween('created_at', $created)
                ->selectRaw("$serviceIncome AS total")->value('total');

        $supplierLess = $dated(OrderSupplierPayment::query())
            ->selectRaw('COALESCE(SUM(less_amount - COALESCE(vat_deducted_amount, 0) - COALESCE(ait_deducted_amount, 0)), 0) AS total')->value('total');
        $customerLess = $dated(OrderPayment::query())
            ->selectRaw('COALESCE(SUM(less_amount - COALESCE(vat_deducted_amount, 0) - COALESCE(ait_deducted_amount, 0)), 0) AS total')->value('total')
            + $dated(CustomerDuePayment::query())->sum('less_amount');

        $purchases = $live($dated(Purchse::query()), 'purchses')->get(['id', 'discount', 'transport_cost', 'totalamount']);

        // Goods sent back take their share of the purchase discount with them, and any carriage the
        // supplier refunds. Dated by when the return was entered, as `DocumentJournal::purchaseReturn()`
        // does. Without this a full return left the discount standing as income (ACC-01).
        $purchaseReturns = $live(PurchaseReturn::query()->whereBetween('created_at', $created)->whereNull('deleted_at'), 'purchase_returns')
            ->get(['id', 'amount', 'vat_amount', 'ait_amount', 'discount_amount', 'transport_amount', 'inventory_cost']);

        // ACC-03. A row written under the valuation option carries its own rate and the FIFO cost taken; the figures come
        // from `DocumentJournal::stockValues()` so the report and the entry cannot read them differently. A legacy row has
        // no stored cost and stays at qty x the product's price, unrounded as it always was. The gap between a value and
        // the FIFO cost is `variance`, a credit (negative expense) when the value is above the cost.
        $variance    = 0.0;
        $adjustments = ProductStock::query()->where('type', 'settlement')->whereBetween('created_at', $created)->with('product:id,purchase_price')->get();
        $stockValue  = function (string $way) use ($adjustments, &$variance) {
            $sum = 0.0;

            foreach ($adjustments->where('status', $way) as $a) {
                if ($a->inventory_cost === null && ($a->unit_cost ?? null) === null) {
                    $sum += $a->qty * (float) $a->product?->purchase_price;

                    continue;
                }

                [$value, $taken] = \App\Lib\DocumentJournal::stockValues($a, (float) $a->product?->purchase_price);
                $sum      += $value;
                $variance += $value - $taken;
            }

            return $sum;
        };

        $damaged = 0.0;

        foreach (ProductDamage::query()->where('status', 'Active')->whereBetween('created_at', $created)->with('product:id,purchase_price')->get() as $d) {
            if ($d->inventory_cost === null) {
                $damaged += $d->qty * (float) $d->product?->purchase_price;

                continue;
            }

            [$value, $taken] = \App\Lib\DocumentJournal::stockValues($d, (float) $d->product?->purchase_price);
            $damaged  += $value;
            $variance += $value - $taken;
        }

        // Goods sent back leave Inventory at FIFO cost; what the supplier credits for them above that is a gain.
        foreach ($purchaseReturns->whereNotNull('inventory_cost') as $r) {
            $goods     = round((float) $r->amount + (float) $r->discount_amount - (float) $r->vat_amount - (float) $r->ait_amount - (float) $r->transport_amount, 2);
            $variance += $goods - round((float) $r->inventory_cost, 2);
        }

        $interest = fn ($query) => $dated($query)->get(['amount', 'total_amount'])->sum(fn ($l) => max(0, $l->total_amount - $l->amount));

        $income = self::lines([
            'Service Bills'                    => $service,
            'Discount Received on Purchases'   => $purchases->sum('discount') - $purchaseReturns->sum('discount_amount'),
            'Discount Received from Suppliers' => $supplierLess,
            'Stock Found (adjustment)'         => $stockValue('Plus'),
            'Interest on Employee Loans'       => $interest(Loan::query()->where('status', 'Approved')->where('type', 'Regular')),
        ]);

        $expenses = [];
        $claims = $live($dated(Expense::query()->where('approval_status', 'Approved')), 'expenses')->with('category:id,name')->get();

        foreach ($claims->groupBy(fn ($e) => $e->category?->name ?: 'Uncategorised')->sortKeys() as $category => $group) {
            $expenses['Expense: ' . $category] = $group->sum('total_amount');
        }

        $salaries = $inMonths(SalaryGenerate::query()->whereIn('status', ['Generated', 'Paid']))->get();

        $expenses += [
            // Advances and loan instalments taken out of pay are recoveries, not
            // a smaller cost; fines are.
            'Salary, Bonus & Arrear'          => $salaries->sum(fn ($s) => $s->salary_amount + $s->bonus_amount + $s->arrear_amount + $s->overtime_amount - $s->fine_amount),
            // Less what was forfeited back, as in the journal.
            'Provident Fund (company share)'  => $salaries->sum('tetra_pf_amount')
                - $dated(ProvidentFundTransaction::query()->where('type', 'withdrawal')->whereNull('account_id')->where('status', 'Active'))->sum('amount'),
            'Provident Fund Profit Credited'  => $dated(ProvidentFundTransaction::query()->where('type', 'profit')->where('status', 'Active'))->sum('amount'),
            'Overtime Paid Separately'        => $dated(OverTimeAllowance::query()->where('status', 'Active')->whereNotNull('account_id'))->sum('amount'),
            'Conveyance Allowance'            => $dated(ConveyanceAllowance::query()->whereIn('status', ['Unpaid', 'Paid', 'Partial']))->sum('amount'),
            'Festival Bonus'                  => FestivalBonusDetail::query()->where('status', 'Active')
                ->whereHas('festivalbonus', fn ($q) => $q->where('status', '!=', 'Deleted')->whereRaw('COALESCE(posting_date, date) BETWEEN ? AND ?', [$from, $to]))
                ->sum('amount'),
            'Discount Allowed to Customers'   => $customerLess,
            'Purchase Transport Cost'         => $purchases->sum('transport_cost') - $purchaseReturns->sum('transport_amount'),
            'Damaged Stock (at cost)'         => $damaged,
            'Stock Short (adjustment)'        => $stockValue('Minus'),
            'Stock Valuation Variance'        => -$variance,
            'Interest on Borrowed Money'      => $interest(CustomerLoan::query()) + $interest(OfficialLoan::query()),
        ];
        // Export, commission, claims, freight and exchange differences post through App\Support\Posting; they come
        // from the journal itself (sources "erp.*"), so this report and the ledger can never read them differently.
        foreach (\App\Support\Finance::exportProfitLines($from, $to) as [$kind, $label, $amount]) {
            if ($kind === 'income') {
                $income[$label] = self::money(($income[$label] ?? 0) + $amount);
            } else {
                $expenses[$label] = ($expenses[$label] ?? 0) + $amount;
            }
        }
        $expenses = self::lines($expenses);

        $incomeTotal  = self::money(array_sum($income));
        $expenseTotal = self::money(array_sum($expenses));

        // ------------------------------------------------------------ warnings
        $warnings = [];
        $noCost = $orders->flatMap->orderdetail->filter(fn ($l) => $l->amount > 0 && (float) $l->purchase_total <= 0);

        if ($noCost->isNotEmpty()) {
            $warnings[] = $noCost->count() . ' sold line(s) worth ' . number_format($noCost->sum('amount'), 2)
                . ' have no cost, so profit is overstated. A cost is fixed when the sale is made; set the purchase price before selling: '
                . $noCost->map(fn ($l) => $l->product?->name)->filter()->unique()->take(5)->implode(', ') . '.';
        }

        $pending = $dated(Expense::query()->where('approval_status', 'Pending'))->count();

        if ($pending) {
            $warnings[] = "$pending expense(s) await approval and are not counted.";
        }

        return [
            'from' => $from,
            'to'   => $to,
            'sales' => $sales,
            'cost' => $cost,
            'gross' => $gross,
            'income' => $income,
            'income_total' => $incomeTotal,
            'expenses' => $expenses,
            'expense_total' => $expenseTotal,
            'net' => self::money($gross + $incomeTotal - $expenseTotal),
            'memo' => [
                'VAT billed (after returns)' => self::money($orders->sum('vat_amount') - $returns->sum('vat_amount')),
                'AIT billed (after returns)' => self::money($orders->sum('ait_amount') - $returns->sum('ait_amount')),
                'Goods purchased in this period' => self::money($purchases->sum('totalamount')),
            ],
            'warnings' => $warnings,
        ] + self::breakdowns($orders, $returns);
    }

    /**
     * Gross profit by product, category and brand. An invoice's discount is
     * shared over its lines in proportion, so each table totals to the report's
     * gross profit.
     */
    private static function breakdowns($orders, $returns): array
    {
        $lines = collect();

        foreach ($orders as $order) {
            $gross = (float) $order->orderdetail->sum('amount');
            $ratio = $gross > 0 ? ($order->totalamount - $order->vat_amount - $order->ait_amount) / $gross : 0;

            foreach ($order->orderdetail as $line) {
                $lines->push(['product' => $line->product, 'qty' => (float) $line->qty, 'sales' => $line->amount * $ratio, 'cost' => (float) $line->purchase_total]);
            }
        }

        foreach ($returns as $return) {
            $gross = (float) $return->orderreturndetail->sum('amount');
            $ratio = $gross > 0 ? ($return->totalamount - $return->vat_amount - $return->ait_amount) / $gross : 0;

            foreach ($return->orderreturndetail as $line) {
                $lines->push(['product' => $line->product, 'qty' => -(float) $line->qty, 'sales' => -$line->amount * $ratio, 'cost' => -(float) $line->purchase_total]);
            }
        }

        $group = fn (callable $name) => $lines->groupBy(fn ($l) => $name($l['product']) ?: 'Not set')
            ->map(fn ($rows, $label) => [
                'name'   => $label,
                'qty'    => round($rows->sum('qty'), 2),
                'sales'  => self::money($rows->sum('sales')),
                'cost'   => self::money($rows->sum('cost')),
                'profit' => self::money($rows->sum('sales') - $rows->sum('cost')),
            ])
            ->sortByDesc('profit')->values()->all();

        return [
            'products'   => $group(fn ($p) => $p?->name),
            'categories' => $group(fn ($p) => $p?->category?->name),
            'brands'     => $group(fn ($p) => $p?->brand?->name),
        ];
    }

    /** [month number, year ids] for every month whose last day is in the period. */
    private static function monthEnds(string $from, string $to): array
    {
        $years = Year::pluck('id', 'name');
        $out   = [];

        for ($day = strtotime(date('Y-m-01', strtotime($from))); $day <= strtotime($to); $day = strtotime('+1 month', $day)) {
            $end = date('Y-m-t', $day);
            $id  = $years[date('Y', $day)] ?? null;

            if ($id && $end >= $from && $end <= $to) {
                $out[(int) date('n', $day)][] = $id;
            }
        }

        return array_map(fn ($month, $ids) => [$month, $ids], array_keys($out), $out);
    }

    /** Rounded, and without the lines that came to nothing. */
    private static function lines(array $amounts): array
    {
        return array_filter(array_map(fn ($v) => self::money($v), $amounts), fn ($v) => abs($v) > 0.004);
    }

    private static function money($value): float
    {
        return round((float) $value, 2);
    }
}
