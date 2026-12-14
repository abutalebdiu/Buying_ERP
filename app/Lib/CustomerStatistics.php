<?php

namespace App\Lib;

use App\Models\Order\Order;
use App\Models\Order\OrderReturn;
use App\Models\Service\ServiceInvoice;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * One customer's trading and money, for their show page.
 *
 * Nothing is recounted that another class already owns: the balance is
 * `User::receivable()`, what was received comes off `CustomerLedger`, the age of
 * the money off `Ageing`. Net sales follow `ProfitLoss`: without VAT and AIT,
 * after returns, deleted invoices left out, returns dated by the day entered.
 *
 * Service bills are shown on their own — they are not part of the customer due.
 */
class CustomerStatistics
{
    private const TOP_PRODUCTS = 10;

    private const RECENT = 10;

    private const RECEIPTS = ['Receipt', 'Due Payment', 'Settlement'];

    public static function build(User $customer): array
    {
        $orders = Order::where('customer_id', $customer->id)
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'Deleted'))
            ->with('orderdetail.product')
            ->get();

        $returns = OrderReturn::where('customer_id', $customer->id)->with('orderreturndetail')->get();
        $ledger  = CustomerLedger::build($customer);

        $withoutTax = fn ($row) => $row->totalamount - $row->vat_amount - $row->ait_amount;

        $net  = self::money($orders->sum($withoutTax) - $returns->sum($withoutTax));
        $cost = self::money($orders->sum('purchase_amount') - $returns->sum('purchase_total'));

        $receipts = $ledger['lines']->filter(
            fn ($l) => in_array($l['type'], self::RECEIPTS, true) && $l['credit'] > 0);

        $ageing = collect(Ageing::build(Ageing::RECEIVABLE)['rows'])->firstWhere('id', $customer->id);

        return [
            'receivable' => self::money($customer->receivable($customer->id)),
            'advance'    => $ledger['advance'],
            'opening'    => self::money($customer->opening),
            'oldest'     => $ageing['oldest'] ?? null,
            'sales' => [
                'net'      => $net,
                'billed'   => self::money($orders->sum('totalamount') - $returns->sum('totalamount')),
                'cost'     => $cost,
                'profit'   => self::money($net - $cost),
                'margin'   => abs($net) > 0.004 ? round(($net - $cost) / $net * 100, 1) : null,
                'orders'   => $orders->count(),
                'paid'     => $orders->where('payment_status', 'Paid')->count(),
                'open'     => $orders->whereIn('payment_status', ['Unpaid', 'Partial'])->count(),
                'average'  => $orders->count() ? self::money($orders->sum('totalamount') / $orders->count()) : null,
                'returned' => self::money($returns->sum('totalamount')),
                'returns'  => $returns->count(),
                'first'    => $orders->min('date'),
                'last'     => $orders->max('date'),
            ],
            'collections' => [
                'cash'    => $ledger['totals']['cash'],
                'advance' => $ledger['totals']['advance'],
                'vat'     => $ledger['totals']['vat'],
                'ait'     => $ledger['totals']['ait'],
                'other'   => $ledger['totals']['other'],
                'count'   => $receipts->count(),
                'last'    => $receipts->max('date'),
            ],
            'service'        => self::service($customer->id),
            'ageing'         => $ageing,
            'trend'          => self::trend($orders, $returns, $receipts),
            'recentOrders'   => $orders->sortByDesc(fn ($o) => [substr((string) $o->date, 0, 10), $o->id])
                ->take(self::RECENT)->values(),
            'recentReceipts' => $receipts->reverse()->take(self::RECENT)->values(),
            'products'       => self::topProducts($orders, $returns),
        ];
    }

    private static function service(int $customerId): array
    {
        $bills = ServiceInvoice::approved()
            ->where('customer_id', $customerId)
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', ['Deleted', 'Canceled']))
            ->with('payments')
            ->get()
            ->map(fn ($bill) => ServiceSummary::of($bill));

        return [
            'count'   => $bills->count(),
            'billed'  => self::money($bills->sum('billed')),
            'settled' => self::money($bills->sum('settled')),
            'due'     => self::money($bills->sum(fn ($b) => max(0, $b['due']))),
        ];
    }

    /** The last twelve months, this one included. */
    private static function trend(Collection $orders, Collection $returns, Collection $receipts): array
    {
        $withoutTax = fn ($row) => $row->totalamount - $row->vat_amount - $row->ait_amount;
        $out        = [];

        for ($i = 11; $i >= 0; $i--) {
            $month = now()->startOfMonth()->subMonths($i);
            $key   = $month->format('Y-m');
            $in    = fn ($date) => str_starts_with((string) $date, $key);

            $out[] = [
                'label'     => $month->format('M y'),
                'sales'     => self::money(
                    $orders->filter(fn ($o) => $in($o->date))->sum($withoutTax)
                    - $returns->filter(fn ($r) => $in($r->created_at?->format('Y-m-d')))->sum($withoutTax)),
                'collected' => self::money($receipts->filter(fn ($l) => $in($l['date']))->sum('cash')),
            ];
        }

        return $out;
    }

    /**
     * What this customer buys most, after returns. A line is worth its share of
     * the invoice without VAT and AIT, as in `ProfitLoss::breakdowns()`.
     */
    private static function topProducts(Collection $orders, Collection $returns): array
    {
        $share = function ($document, $lines) {
            $gross = (float) $lines->sum('amount');

            return $gross > 0 ? ($document->totalamount - $document->vat_amount - $document->ait_amount) / $gross : 0;
        };

        $rows = collect();

        foreach ($orders as $order) {
            $ratio = $share($order, $order->orderdetail);

            foreach ($order->orderdetail as $line) {
                $rows->push(['id' => $line->product_id, 'product' => $line->product, 'order' => $order->id,
                    'date' => substr((string) $order->date, 0, 10), 'qty' => (float) $line->qty, 'amount' => $line->amount * $ratio]);
            }
        }

        foreach ($returns as $return) {
            $ratio = $share($return, $return->orderreturndetail);

            foreach ($return->orderreturndetail as $line) {
                $rows->push(['id' => $line->product_id, 'product' => null, 'order' => null,
                    'date' => null, 'qty' => -(float) $line->qty, 'amount' => -$line->amount * $ratio]);
            }
        }

        $total = $rows->sum('amount');

        return $rows->groupBy('id')
            ->map(fn (Collection $group) => [
                'product' => $group->pluck('product')->filter()->first(),
                'orders'  => $group->pluck('order')->filter()->unique()->count(),
                'qty'     => round($group->sum('qty'), 2),
                'amount'  => self::money($group->sum('amount')),
                'share'   => $total > 0.004 ? round($group->sum('amount') / $total * 100, 1) : null,
                'last'    => $group->max('date'),
            ])
            ->filter(fn ($row) => $row['product'])
            ->sortByDesc('amount')
            ->take(self::TOP_PRODUCTS)
            ->values()
            ->all();
    }

    private static function money($value): float
    {
        return round((float) $value, 2);
    }
}
