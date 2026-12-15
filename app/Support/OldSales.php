<?php

namespace App\Support;

/**
 * The old local-sale screens: the BDT order form with VAT, AIT and discount, Order Payment, Order Return,
 * Return Payment and Requisitions (staff taking goods out to sell).
 *
 * The company sells for export only (his word, 15 Dec 2026), so these stay open for new entries only when
 * Finance setting finance.order_sales is the old way ('order'). Under the export flow (the default) their
 * menus are hidden and a new entry or a change is refused; what was saved earlier can still be opened.
 * Orders are taken on the Order Board, price offers come from inquiries and cost sheets, the buyer's money
 * comes in through Export Money Received and a buyer's claim goes to Claims.
 */
class OldSales
{
    private static ?bool $open = null;

    /** Read-only actions; everything else is a new entry or a change. */
    public const READ = ['index', 'show', 'pendingReturn', 'salesReport', 'printinvoice', 'printchallan',
        'searchProduct', 'searchCustomer', 'searchEmployee', 'searchReferance', 'invoice', 'print'];

    public static function open(): bool
    {
        return self::$open ??= Finance::ordersPostSales();
    }

    /**
     * Which old local-sale lists hold records, route => label, so they can still be opened from the sidebar
     * after the screens are closed. Cached for ten minutes; empty lists are not shown.
     */
    public static function listsWithRecords(): array
    {
        $lists = \Illuminate\Support\Facades\Cache::remember('oldSales.lists', 600, function () {
            $out = [];
            foreach (['admin.requisition.index' => ['requisitions', 'Requisitions'], 'admin.orderpayment.index' => ['order_payments', 'Order Payments'],
                'admin.orderreturn.index' => ['order_returns', 'Order Returns'], 'admin.orderreturnpayment.index' => ['order_return_payments', 'Return Payments']] as $route => [$table, $label]) {
                if (\Illuminate\Support\Facades\Schema::hasTable($table) && \Illuminate\Support\Facades\DB::table($table)->exists()) {
                    $out[$route] = $label;
                }
            }

            return $out;
        });

        return array_filter($lists, fn ($label, $route) => \Illuminate\Support\Facades\Route::has($route) && adminCan($route), ARRAY_FILTER_USE_BOTH);
    }

    public static function forget(): void
    {
        self::$open = null;
    }

    /** The same, worded for the staff panel. */
    public static function staffMessage(): string
    {
        return __('This request is closed because the company now sells for export only. The ones you sent earlier can still be opened.');
    }

    public static function message(): string
    {
        return __('This old local-sale screen is closed for new entries because the company sells for export. Earlier records can still be opened. Finance Desk setting "How orders reach the books" opens it again.');
    }
}
