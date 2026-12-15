<?php

namespace App\Lib;

use App\Models\Order\OrderDetail;
use App\Models\Order\OrderReturnDetail;
use App\Models\Order\PurchaseDetail;
use App\Models\Order\PurchaseReturnDetail;
use App\Models\Product\Product;
use App\Models\Product\ProductDamage;
use App\Models\Product\ProductStock;
use Illuminate\Support\Facades\DB;

/**
 * What the stock is worth, FIFO — Step 7 of docs/accounting-plan.md.
 *
 * First in, first out: the goods sold are the oldest ones still on hand, so
 * what is left on the shelf is valued at what the most recent purchases cost.
 * That was the answer to Step 0 Q3.
 *
 * Every movement is replayed in date order into layers. A layer is a quantity
 * bought at a price; selling consumes the oldest layers first; a sales return
 * puts a layer back at the cost it went out at.
 *
 * **Where the cost is fixed.** A sale asks this class once, when the line is
 * written, and the answer is stored on `order_details.purchase_price`. Nothing
 * recomputes it afterwards — which is both correct (the cost of a sale is a
 * fact about the day it happened) and the only way the reports stay fast: the
 * journal, the Profit & Loss report and the income statement all keep reading
 * the stored figure.
 */
class InventoryValue
{
    /** Replayed movements, per product, within one request. */
    private static array $cache = [];

    /**
     * The source rows each product's movements are built from, loaded in bulk by preload() and held ONLY while onHand()
     * works through a chunk of products. Never kept past that: a write between two calls must not be read through a stale copy.
     */
    private static array $rows = [];

    /** products.purchase_price for the products in $rows: what a shortfall is priced at, without a query each time. */
    private static array $prices = [];

    /** The day the books opened, read once while rows are held: every product with an opening quantity needs it. */
    private static ?string $openingDate = null;

    /**
     * Buyer order lines take goods off the shelf only when orders are booked as sales (finance.order_sales = order).
     * Under the export flow a buyer order is made at a factory and shipped from there, so it never leaves this stock,
     * the same rule Order::countedAsSales() gives the sales reports.
     */
    private static function salesCount(): bool
    {
        return \App\Support\Finance::ordersPostSales();
    }

    public static function forget(): void
    {
        self::$cache       = [];
        self::$rows        = [];
        self::$prices      = [];
        self::$openingDate = null;
    }

    /**
     * The layers still on hand for one product, oldest first.
     *
     * @return array<int, array{qty: float, cost: float, date: string, from: string}>
     */
    public static function layers(int $productId, ?string $asOf = null): array
    {
        $key = $productId . '|' . ($asOf ?: 'now');

        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }

        return self::$cache[$key] = self::replay($productId, $asOf);
    }

    /**
     * Replay a product's movements into layers.
     *
     * @param  array<int, string>|null  $except  movement refs ('damage:5') to leave out, so a row being edited can ask
     *                                           what it WOULD cost without counting itself
     * @param  array<string, float>|null  $costs  filled with what each outgoing movement consumed, by ref
     */
    private static function replay(int $productId, ?string $asOf, ?array $except = null, ?array &$costs = null): array
    {
        $layers = [];

        foreach (self::movements($productId, $asOf) as $move) {
            if ($except && in_array($move['ref'], $except, true)) {
                continue;
            }

            if ($move['qty'] > 0) {
                // Goods arriving first settle anything the layers already owe —
                // see consume(). Otherwise a sale made before its purchase was
                // recorded would leave both the shortfall and the new stock on
                // hand, counting the same goods twice.
                $arriving = self::settleShortfall($layers, $move['qty']);

                if ($arriving > 0.0000001) {
                    $layers[] = ['qty' => $arriving, 'cost' => $move['cost'],
                        'date' => $move['date'], 'from' => $move['from']];
                }

                continue;
            }

            $took = self::consume($layers, -$move['qty'], $productId);

            if ($costs !== null) {
                $costs[$move['ref']] = $took;
            }
        }

        // Anything fully used up is not worth carrying around. A NEGATIVE layer
        // stays: it is stock that has gone out and not been accounted for
        // coming in, and dropping it would overstate what is on hand.
        return array_values(array_filter($layers, fn ($l) => abs($l['qty']) > 0.0000001));
    }

    /**
     * Take a quantity out of the layers, oldest first, and say what it cost.
     *
     * Running out of layers is not an error to throw at the person selling —
     * stock records are often behind reality — so the shortfall is valued at
     * the product's own purchase price and the caller can see it happened.
     */
    private static function consume(array &$layers, float $qty, int $productId): float
    {
        $cost = 0.0;

        foreach ($layers as &$layer) {
            if ($qty <= 0.0000001) {
                break;
            }

            if ($layer['qty'] <= 0) {
                continue;
            }

            $take = min($layer['qty'], $qty);
            $cost += $take * $layer['cost'];
            $layer['qty'] -= $take;
            $qty -= $take;
        }

        unset($layer);

        if ($qty > 0.0000001) {
            $cost += $qty * self::fallbackCost($productId);

            // And remember that it happened. Pricing the shortfall without
            // recording it meant the goods left the books but never left the
            // stock count, and `Inventory` drifted from the valuation by
            // exactly that quantity — found on live data, where a sale was
            // dated before the purchase that supplied it.
            $layers[] = ['qty' => -$qty, 'cost' => self::fallbackCost($productId),
                'date' => null, 'from' => 'sold before it was bought'];
        }

        return round($cost, 2);
    }

    /**
     * Let arriving goods cancel what the layers owe, oldest debt first.
     *
     * @return float how much of the arriving quantity is left to lay down
     */
    private static function settleShortfall(array &$layers, float $qty): float
    {
        foreach ($layers as &$layer) {
            if ($qty <= 0.0000001 || $layer['qty'] >= 0) {
                continue;
            }

            $settle = min(-$layer['qty'], $qty);
            $layer['qty'] += $settle;
            $qty -= $settle;
        }

        unset($layer);

        return $qty;
    }

    /**
     * What it would cost to sell this quantity now.
     *
     * With no purchase history at all — a product that was only ever given an
     * opening quantity — this is simply the product's purchase price, which is
     * what the system did before FIFO existed.
     */
    public static function costOf(int $productId, float $qty, ?string $asOf = null, ?array $except = null): float
    {
        if ($qty <= 0) {
            return 0.0;
        }

        // Asking "without these rows" is never cached: the answer depends on the rows left out.
        $layers = $except ? self::replay($productId, $asOf, $except) : self::layers($productId, $asOf);

        return self::consume($layers, $qty, $productId);
    }

    /** The unit cost a sale of this size would be struck at. */
    public static function unitCostOf(int $productId, float $qty, ?string $asOf = null, ?array $except = null): float
    {
        if ($qty <= 0) {
            return round((float) self::fallbackCost($productId), 2);
        }

        return round(self::costOf($productId, $qty, $asOf, $except) / $qty, 2);
    }

    // ================================================================ ACC-03: the cost a stock movement is fixed at

    /** 'fifo' or 'purchase_price': the rate offered for damage and adjustments when none is typed. */
    public static function basis(): string
    {
        return gs('stock_valuation_basis') === 'purchase_price' ? 'purchase_price' : 'fifo';
    }

    /**
     * The rate per unit (four places) used when the person does not type one: what FIFO would take for this quantity now,
     * or the product's current purchase price, as the setting says. Fixed on the row when it is written and never
     * recomputed — the same principle a sale's cost follows.
     *
     * @param  array<int, string>|null  $except  the row's own ref when it is being edited
     */
    public static function defaultRate(int $productId, float $qty, ?array $except = null): float
    {
        self::forget();

        if (self::basis() === 'purchase_price') {
            return round((float) self::fallbackCost($productId), 4);
        }

        return $qty > 0 ? round(self::costOf($productId, $qty, null, $except) / $qty, 4) : round((float) self::fallbackCost($productId), 4);
    }

    /** What FIFO takes from the layers for this quantity now (a total): the estimate stored as `inventory_cost`. */
    public static function takeCost(int $productId, float $qty, ?array $except = null): float
    {
        self::forget();

        return round(self::costOf($productId, $qty, null, $except), 2);
    }

    /**
     * What the replay really consumes for each outgoing movement of a product, by ref ('damage:5', 'purchase return:9').
     *
     * @return array<string, float>
     */
    public static function movementCosts(int $productId): array
    {
        self::forget();
        $costs = [];
        self::replay($productId, null, null, $costs);

        return $costs;
    }

    /**
     * Make the cost stored on a row equal to what the replay now consumes for it. The cost written with the row is an
     * estimate (everything already on the books comes first); this is the exact figure, and it only writes when the two differ.
     *
     * A row's cost is a fact about the day it was written. A purchase back-dated afterwards, or an earlier movement
     * deleted, changes what a replay would take and leaves this figure alone, which is how a sale's cost already behaves.
     */
    public static function pin(\Illuminate\Database\Eloquent\Model $row): void
    {
        if ($row instanceof \App\Models\Order\PurchaseReturn) {
            $details = $row->purchasereturndetail()->get(['id', 'product_id']);
            $costs   = [];

            foreach ($details->pluck('product_id')->unique() as $productId) {
                $costs += self::movementCosts((int) $productId);
            }

            $exact = round($details->sum(fn ($d) => $costs['purchase return:' . $d->id] ?? 0.0), 2);
        } else {
            // Found goods take nothing from the layers: their cost is rate x qty, set when the row is written.
            if ($row instanceof ProductStock && $row->status === 'Plus') {
                return;
            }

            $ref   = ($row instanceof ProductDamage ? 'damage' : 'adjustment') . ':' . $row->id;
            $exact = round(self::movementCosts((int) $row->product_id)[$ref] ?? 0.0, 2);
        }

        if ($row->inventory_cost === null || abs((float) $row->inventory_cost - $exact) > 0.004) {
            $row->inventory_cost = $exact;
            $row->save();
        }
    }

    /** Quantity and value on hand, per product. */
    public static function onHand(?array $productIds = null, ?string $asOf = null): array
    {
        // null is every active product. An EMPTY list is none: it used to fall back to all of them, so a search that matched
        // nothing still valued the whole catalogue (PERF-01).
        $ids = $productIds === null ? Product::where('status', 'Active')->pluck('id')->all() : $productIds;
        $out = [];

        // Chunked, so the rows held at any moment stay bounded however large the catalogue grows.
        foreach (array_chunk(array_map('intval', $ids), 500) as $chunk) {
            try {
                self::preload($chunk, $asOf);

                foreach ($chunk as $id) {
                    $layers = self::layers($id, $asOf);
                    $qty    = round(array_sum(array_column($layers, 'qty')), 4);
                    $value  = round(array_sum(array_map(fn ($l) => $l['qty'] * $l['cost'], $layers)), 2);

                    $out[$id] = [
                        'qty'    => $qty,
                        'value'  => $value,
                        'unit'   => $qty > 0 ? round($value / $qty, 2) : 0.0,
                        'layers' => $layers,
                    ];
                }
            } finally {
                self::$rows        = [];
                self::$prices      = [];
                self::$openingDate = null;
            }
        }

        return $out;
    }

    /** What the whole stock is worth. */
    public static function total(?string $asOf = null): float
    {
        return round(array_sum(array_column(self::onHand(null, $asOf), 'value')), 2);
    }

    /** The Inventory account's balance, which this should agree with. */
    public static function ledgerBalance(?string $asOf = null): float
    {
        $account = \App\Models\Account\LedgerAccount::where('code', ChartOfAccounts::INVENTORY)->value('id');

        if (!$account) {
            return 0.0;
        }

        return round((float) DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_lines.ledger_account_id', $account)
            ->when($asOf, fn ($q) => $q->where('journal_entries.date', '<=', substr($asOf, 0, 10)))
            ->selectRaw('COALESCE(SUM(journal_lines.debit - journal_lines.credit), 0) AS net')
            ->value('net'), 2);
    }

    /**
     * The stock the business already had when the books opened.
     *
     * `products.qty` is the opening quantity — everything since is a recorded
     * movement — so this is what Inventory starts at. The opening entry needs
     * it or the balance sheet would show no stock at all on day one.
     */
    public static function openingStockValue(): float
    {
        return round((float) DB::table('products')
            ->where('status', 'Active')
            ->selectRaw('COALESCE(SUM(qty * purchase_price), 0) AS value')
            ->value('value'), 2);
    }

    private static function fallbackCost(int $productId): float
    {
        return self::$prices[$productId] ?? round((float) (Product::find($productId)?->purchase_price ?? 0), 2);
    }

    /**
     * Load, for a whole set of products at once, every row their movements are built from — nine queries however many products,
     * where movements() used to ask eight of them for EACH product. The rows are exactly the ones loadRows() fetches one product
     * at a time; only the asking changed, so the figures cannot.
     *
     * Products whose layers are already cached for this as-of date are left alone.
     */
    private static function preload(array $ids, ?string $asOf): void
    {
        $suffix = '|' . ($asOf ?: 'now');
        $todo   = array_values(array_filter($ids, fn ($id) => !isset(self::$cache[$id . $suffix])));

        if (!$todo) {
            return;
        }

        self::$openingDate = FinancialYears::openingDate() ?: '1970-01-01';

        $products        = Product::whereIn('id', $todo)->get(['id', 'qty', 'purchase_price'])->keyBy('id');
        $purchases       = PurchaseDetail::whereIn('product_id', $todo)->with('purchase:id,date')->get()->groupBy('product_id');
        $returns         = OrderReturnDetail::whereIn('product_id', $todo)->get()->groupBy('product_id');
        $stockIn         = ProductStock::whereIn('product_id', $todo)->whereIn('type', ['settlement', 'Opening'])->where('status', 'Plus')->get()->groupBy('product_id');
        $sales           = self::salesCount()
            ? OrderDetail::whereIn('product_id', $todo)->with('order:id,date')->get()->groupBy('product_id')
            : collect();
        $purchaseReturns = PurchaseReturnDetail::whereIn('product_id', $todo)->get()->groupBy('product_id');
        $damages         = ProductDamage::whereIn('product_id', $todo)->where('status', 'Active')->get()->groupBy('product_id');
        $stockOut        = ProductStock::whereIn('product_id', $todo)->where('type', 'settlement')->where('status', 'Minus')->get()->groupBy('product_id');

        foreach ($todo as $id) {
            self::$rows[$id] = [
                'product'         => $products->get($id),
                'purchases'       => $purchases->get($id, collect()),
                'returns'         => $returns->get($id, collect()),
                'stockIn'         => $stockIn->get($id, collect()),
                'sales'           => $sales->get($id, collect()),
                'purchaseReturns' => $purchaseReturns->get($id, collect()),
                'damages'         => $damages->get($id, collect()),
                'stockOut'        => $stockOut->get($id, collect()),
            ];
            self::$prices[$id] = round((float) ($products->get($id)?->purchase_price ?? 0), 2);
        }
    }

    /** The same rows preload() fetches in bulk, for one product — what is used when nothing was preloaded. */
    private static function loadRows(int $productId): array
    {
        return [
            'product'         => Product::find($productId),
            'purchases'       => PurchaseDetail::where('product_id', $productId)->with('purchase:id,date')->get(),
            'returns'         => OrderReturnDetail::where('product_id', $productId)->get(),
            'stockIn'         => ProductStock::where('product_id', $productId)->whereIn('type', ['settlement', 'Opening'])->where('status', 'Plus')->get(),
            'sales'           => self::salesCount() ? OrderDetail::where('product_id', $productId)->with('order:id,date')->get() : collect(),
            'purchaseReturns' => PurchaseReturnDetail::where('product_id', $productId)->get(),
            'damages'         => ProductDamage::where('product_id', $productId)->where('status', 'Active')->get(),
            'stockOut'        => ProductStock::where('product_id', $productId)->where('type', 'settlement')->where('status', 'Minus')->get(),
        ];
    }

    /**
     * Every movement of one product, in the order it happened.
     *
     * A positive quantity adds a layer, a negative one takes from the oldest.
     * The dates mirror what `App\Lib\ProfitLoss` and `Product::stockMapFor()`
     * already use, so quantity here can never disagree with quantity there.
     *
     * @return array<int, array{date: string, qty: float, cost: float, from: string}>
     */
    private static function movements(int $productId, ?string $asOf = null): array
    {
        $limit = $asOf ? substr($asOf, 0, 10) : null;
        $moves = [];
        $data  = self::$rows[$productId] ?? self::loadRows($productId);

        $product = $data['product'];
        $opening = (float) ($product->qty ?? 0);

        if ($opening > 0) {
            $moves[] = ['date' => self::$openingDate ?? (FinancialYears::openingDate() ?: '1970-01-01'), 'seq' => 0,
                'qty' => $opening, 'cost' => (float) $product->purchase_price, 'from' => 'opening', 'ref' => 'opening'];
        }

        // In, at what was paid for them.
        foreach ($data['purchases'] as $line) {
            $date = $line->purchase?->date ?: $line->created_at?->format('Y-m-d');

            if ($limit && $date > $limit) {
                continue;
            }

            $moves[] = ['date' => (string) $date, 'seq' => $line->id, 'qty' => (float) $line->qty,
                'cost' => (float) $line->price, 'from' => 'purchase', 'ref' => 'purchase:' . $line->id];
        }

        // Back in, at the cost they went out at.
        foreach ($data['returns'] as $line) {
            $date = $line->created_at?->format('Y-m-d');

            if ($limit && $date > $limit) {
                continue;
            }

            $moves[] = ['date' => (string) $date, 'seq' => $line->id, 'qty' => (float) $line->qty,
                'cost' => ((float) $line->purchase_price ?: self::fallbackCost($productId)), 'from' => 'sales return', 'ref' => 'sales return:' . $line->id];
        }

        foreach ($data['stockIn'] as $line) {
            $date = $line->created_at?->format('Y-m-d');

            if ($limit && $date > $limit) {
                continue;
            }

            $moves[] = ['date' => (string) $date, 'seq' => $line->id, 'qty' => (float) $line->qty,
                // A Plus adjustment keeps the rate it was written at; one from before that existed reads the live price.
                'cost' => ($line->unit_cost ?? null) !== null ? (float) $line->unit_cost : self::fallbackCost($productId),
                'from' => 'adjustment', 'ref' => 'adjustment:' . $line->id];
        }

        // Out, oldest layers first.
        $out = [
            [$data['sales'], 'sale', 'order'],
            [$data['purchaseReturns'], 'purchase return', null],
            [$data['damages'], 'damage', null],
            [$data['stockOut'], 'adjustment', null],
        ];

        foreach ($out as [$rows, $label, $relation]) {
            foreach ($rows as $line) {
                $date = $relation && $line->{$relation} ? $line->{$relation}->date : $line->created_at?->format('Y-m-d');

                if ($limit && $date > $limit) {
                    continue;
                }

                $moves[] = ['date' => (string) $date, 'seq' => $line->id, 'qty' => -(float) $line->qty,
                    'cost' => 0.0, 'from' => $label, 'ref' => $label . ':' . $line->id];
            }
        }

        usort($moves, fn ($a, $b) => [$a['date'], $a['seq']] <=> [$b['date'], $b['seq']]);

        return $moves;
    }
}
