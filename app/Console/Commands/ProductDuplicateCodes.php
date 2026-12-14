<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\Product\ProductController;
use App\Models\Product\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Lists the product codes that more than one product carries — DB-03 of
 * docs/audit-2026-12-02.md.
 *
 *   php artisan products:duplicate-codes
 *
 * Read-only. Nothing is renamed or merged: which product keeps a code is the
 * owner's decision, and this is what they need to make it. A product that has
 * been sold or purchased is part of the books and is best left alone; the one
 * that has not is the natural one to rename.
 *
 * Codes are compared the way the product form compares them: trimmed, and
 * without regard to case.
 */
class ProductDuplicateCodes extends Command
{
    protected $signature = 'products:duplicate-codes';

    protected $description = 'List product codes shared by more than one product (read-only)';

    public function handle(): int
    {
        $products = Product::query()
            ->whereNotNull('code')
            ->whereRaw("TRIM(code) <> ''")
            ->orderBy('id')
            ->get(['id', 'name', 'code', 'qty', 'status']);

        $groups = $products->groupBy(fn ($p) => ProductController::normalizeCode($p->code))
            ->filter(fn ($g) => $g->count() > 1);

        if ($groups->isEmpty()) {
            $this->info('No product code is shared by two products.');

            return self::SUCCESS;
        }

        $ids   = $groups->flatten()->pluck('id')->all();
        $stock = Product::stockMapFor($ids);
        $used  = fn (string $table) => DB::table($table)->whereIn('product_id', $ids)->distinct()->pluck('product_id')->flip()->all();
        $sold  = $used('order_details');
        $bought = $used('purchase_details');

        foreach ($groups->sortKeys() as $group) {
            $this->line('');
            $this->line('Code "' . trim($group->first()->code) . '" - ' . $group->count() . ' products');

            $this->table(
                ['Product id', 'Name', 'Code as typed', 'Stock', 'Sold', 'Purchased', 'Status'],
                $group->map(fn ($p) => [
                    $p->id,
                    $p->name,
                    $p->code,
                    $stock[$p->id] ?? 0,
                    isset($sold[$p->id]) ? 'yes' : 'no',
                    isset($bought[$p->id]) ? 'yes' : 'no',
                    $p->status,
                ])->all()
            );
        }

        $this->line('');
        $this->info($groups->count() . ' duplicate code(s) covering ' . $groups->flatten()->count() . ' products. Nothing was changed.');

        return self::SUCCESS;
    }
}
