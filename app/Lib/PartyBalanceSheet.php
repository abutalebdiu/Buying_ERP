<?php

namespace App\Lib;

use App\Models\Account\CustomerDuePayment;
use App\Models\Account\OrderPayment;
use App\Models\Account\OrderReturnPayment;
use App\Models\Account\OrderSupplierPayment;
use App\Models\Account\PurchaseReturnPayment;
use App\Models\Account\Settlement;
use App\Models\Account\SupplierDuePayment;
use App\Models\Account\TransactionHistory;
use App\Models\Order\Order;
use App\Models\Order\OrderReturn;
use App\Models\Order\Purchse;
use App\Models\Order\PurchaseReturn;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The statement screen's summary: how one party's balance is arrived at.
 *
 * The same terms as `User::receivable()` and `User::payable()`, listed one by
 * one so that the figures on the screen add up to the balance. Change those and
 * change this.
 */
class PartyBalanceSheet
{
    /**
     * @return array{rows: array<int, array{label: string, amount: float, sign: int}>, balance: float, advance: float}
     */
    public static function customer(User $customer): array
    {
        $id       = $customer->id;
        $payments = fn (string $column) => OrderPayment::where('customer_id', $id)->sum($column);
        $settled  = fn (string $type) => Settlement::where('user_id', $id)->where('type', $type)->sum('amount');

        return self::result([
            ['Opening Due', $customer->opening, 1],
            ['Sales Billed', Order::where('customer_id', $id)->sum('totalamount'), 1],
            ['Sales Returns', OrderReturn::where('customer_id', $id)->sum('totalamount'), -1],
            ['Received on Invoices', $payments('amount'), -1],
            ['Advance Adjusted', $payments('advance_amount'), -1],
            ['Less (VAT, AIT, discount)', $payments('less_amount'), -1],
            ['Due Payments (with less)', CustomerDuePayment::where('customer_id', $id)->sum('total_amount'), -1],
            ['Settlement Received', $settled('Plus'), -1],
            ['Settlement Paid to Customer', $settled('Minus'), 1],
            ['Refunded to Customer', OrderReturnPayment::where('customer_id', $id)->sum('amount'), 1],
        ], $customer->customeradvancebalance($id));
    }

    public static function supplier(User $supplier): array
    {
        $id       = $supplier->id;
        $payments = fn (string $column) => OrderSupplierPayment::where('supplier_id', $id)->sum($column);
        $settled  = fn (string $type) => Settlement::where('user_id', $id)->where('type', $type)->sum('amount');

        return self::result([
            ['Opening Payable', $supplier->opening, 1],
            ['Purchases', Purchse::where('supplier_id', $id)->sum('totalamount'), 1],
            ['Purchase Returns', PurchaseReturn::where('supplier_id', $id)->sum('amount'), -1],
            ['Paid on Purchases', $payments('amount'), -1],
            ['Advance Adjusted', $payments('advance_amount'), -1],
            ['Less (VAT, AIT, discount)', $payments('less_amount'), -1],
            ['Due Payments', SupplierDuePayment::where('supplier_id', $id)->sum('amount'), -1],
            ['Settlement Paid', $settled('Minus'), -1],
            ['Settlement Received from Supplier', $settled('Plus'), 1],
            ['Refund Received from Supplier', PurchaseReturnPayment::where('supplier_id', $id)->sum('amount'), 1],
        ], $supplier->supplieradvancebalance($id));
    }

    /**
     * This party's rows in the cash book. `client_id` holds an employee's id for
     * payroll modules, so the module has to be checked as well as the id.
     */
    public static function transactions(User $party, string $side): Collection
    {
        return TransactionHistory::active()
            ->with('moduletype', 'paymentmethod', 'account')
            ->where('client_id', $party->id)
            ->whereIn('module_id', array_keys(CashJournal::PARTY, $side, true))
            ->orderBy('date')->orderBy('id')
            ->get();
    }

    private static function result(array $terms, $advance): array
    {
        $rows = array_map(fn ($t) => ['label' => $t[0], 'amount' => round((float) $t[1], 2), 'sign' => $t[2]], $terms);

        return [
            'rows'    => $rows,
            'balance' => round(array_sum(array_map(fn ($r) => $r['sign'] * $r['amount'], $rows)), 2),
            'advance' => round((float) $advance, 2),
        ];
    }
}
