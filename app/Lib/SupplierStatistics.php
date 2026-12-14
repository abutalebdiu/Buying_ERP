<?php

namespace App\Lib;

use App\Models\Account\OrderSupplierPayment;
use App\Models\Account\Settlement;
use App\Models\Account\SupplierDuePayment;
use App\Models\Order\PurchaseReturn;
use App\Models\Order\Purchse;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * One supplier's purchases and money, for their show page.
 *
 * The balance is `User::payable()` and the age of it comes off `Ageing`. Purchase
 * figures are what the supplier billed, deleted purchases left out; returns are
 * dated by the day they were entered. Product lines are the amounts as bought —
 * an invoice's discount and transport are not spread over them.
 */
class SupplierStatistics
{
    private const TOP_PRODUCTS = 10;

    private const RECENT = 10;

    public static function build(User $supplier): array
    {
        $purchases = Purchse::where('supplier_id', $supplier->id)
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'Deleted'))
            ->with('purchasedetail.product')
            ->get();

        $returns = PurchaseReturn::where('supplier_id', $supplier->id)->with('purchasereturndetail')->get();
        $bills   = OrderSupplierPayment::where('supplier_id', $supplier->id)->get();
        $dues    = SupplierDuePayment::where('supplier_id', $supplier->id)->get();
        $settled = Settlement::where('user_type', 'Supplier')->where('user_id', $supplier->id)
            ->where('type', 'Minus')->get();

        $payments = self::payments($bills, $dues, $settled, $purchases->keyBy('id'));

        $ageing = collect(Ageing::build(Ageing::PAYABLE)['rows'])->firstWhere('id', $supplier->id);

        $vat = (float) $bills->sum('vat_deducted_amount');
        $ait = (float) $bills->sum('ait_deducted_amount');

        return [
            'payable' => self::money($supplier->payable($supplier->id)),
            'advance' => self::money($supplier->supplieradvancebalance($supplier->id)),
            'opening' => self::money($supplier->opening),
            'oldest'  => $ageing['oldest'] ?? null,
            'purchases' => [
                'net'       => self::money($purchases->sum('totalamount') - $returns->sum('amount')),
                'count'     => $purchases->count(),
                'paid'      => $purchases->where('payment_status', 'Paid')->count(),
                'open'      => $purchases->whereIn('payment_status', ['Unpaid', 'Partial'])->count(),
                'average'   => $purchases->count() ? self::money($purchases->sum('totalamount') / $purchases->count()) : null,
                'discount'  => self::money($purchases->sum('discount')),
                'vat'       => self::money($purchases->sum('vat')),
                'ait'       => self::money($purchases->sum('ait')),
                'transport' => self::money($purchases->sum('transport_cost')),
                'returned'  => self::money($returns->sum('amount')),
                'returns'   => $returns->count(),
                'first'     => $purchases->min('date'),
                'last'      => $purchases->max('date'),
            ],
            'payments' => [
                'cash'    => self::money($payments->sum('cash')),
                'advance' => self::money($bills->sum('advance_amount')),
                'vat'     => self::money($vat),
                'ait'     => self::money($ait),
                // Whatever of "less" is not a tax.
                'other'   => self::money($bills->sum('less_amount') - $vat - $ait),
                'count'   => $payments->count(),
                'last'    => $payments->max('date'),
            ],
            'ageing'          => $ageing,
            'trend'           => self::trend($purchases, $returns, $payments),
            'recentPurchases' => $purchases->sortByDesc(fn ($p) => [substr((string) $p->date, 0, 10), $p->id])
                ->take(self::RECENT)->values(),
            'recentPayments'  => $payments->sortByDesc(fn ($p) => [$p['date'], $p['id']])
                ->take(self::RECENT)->values(),
            'products'        => self::topProducts($purchases, $returns),
        ];
    }

    /** Everything we paid them: against a purchase, against the balance, or settling it. */
    private static function payments(Collection $bills, Collection $dues, Collection $settled, Collection $purchases): Collection
    {
        $line = fn (string $type, $row, float $cash, float $total, ?string $against = null) => [
            'id'      => $row->id,
            'type'    => $type,
            'ref'     => $row->tnx_no,
            'against' => $against,
            'date'    => substr((string) ($row->date ?: $row->created_at), 0, 10),
            'cash'    => $cash,
            'total'   => $total,
        ];

        return collect()
            ->concat($bills->map(function ($p) use ($line, $purchases) {
                $purchase = $purchases->get($p->purchase_id);

                return $line('Payment', $p, (float) $p->amount,
                    (float) $p->amount + (float) $p->advance_amount + (float) $p->less_amount,
                    $purchase?->reference_invoice_no ?: $purchase?->pid);
            }))
            ->concat($dues->map(fn ($d) => $line('Due Payment', $d, (float) $d->amount, (float) $d->amount)))
            ->concat($settled->map(fn ($s) => $line('Settlement', $s, (float) $s->amount, (float) $s->amount)))
            ->values();
    }

    /** The last twelve months, this one included. */
    private static function trend(Collection $purchases, Collection $returns, Collection $payments): array
    {
        $out = [];

        for ($i = 11; $i >= 0; $i--) {
            $month = now()->startOfMonth()->subMonths($i);
            $key   = $month->format('Y-m');
            $in    = fn ($date) => str_starts_with((string) $date, $key);

            $out[] = [
                'label'     => $month->format('M y'),
                'purchases' => self::money(
                    $purchases->filter(fn ($p) => $in($p->date))->sum('totalamount')
                    - $returns->filter(fn ($r) => $in($r->created_at?->format('Y-m-d')))->sum('amount')),
                'paid'      => self::money($payments->filter(fn ($p) => $in($p['date']))->sum('cash')),
            ];
        }

        return $out;
    }

    /** What we buy most from this supplier, after returns. */
    private static function topProducts(Collection $purchases, Collection $returns): array
    {
        $rows = collect();

        foreach ($purchases as $purchase) {
            foreach ($purchase->purchasedetail as $line) {
                $rows->push(['id' => $line->product_id, 'product' => $line->product, 'purchase' => $purchase->id,
                    'date' => substr((string) $purchase->date, 0, 10), 'qty' => (float) $line->qty, 'amount' => (float) $line->amount]);
            }
        }

        foreach ($returns as $return) {
            foreach ($return->purchasereturndetail as $line) {
                $rows->push(['id' => $line->product_id, 'product' => null, 'purchase' => null,
                    'date' => null, 'qty' => -(float) $line->qty, 'amount' => -(float) $line->amount]);
            }
        }

        $total = $rows->sum('amount');

        return $rows->groupBy('id')
            ->map(function (Collection $group) use ($total) {
                $qty = round($group->sum('qty'), 2);

                return [
                    'product'   => $group->pluck('product')->filter()->first(),
                    'purchases' => $group->pluck('purchase')->filter()->unique()->count(),
                    'qty'       => $qty,
                    'amount'    => self::money($group->sum('amount')),
                    'rate'      => $qty > 0 ? self::money($group->sum('amount') / $qty) : null,
                    'share'     => $total > 0.004 ? round($group->sum('amount') / $total * 100, 1) : null,
                    'last'      => $group->max('date'),
                ];
            })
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
