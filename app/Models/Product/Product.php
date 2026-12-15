<?php

namespace App\Models\Product;

use App\Models\Admin;
use App\Traits\Searchable;

use App\Models\Order\OrderDetail;
use App\Models\Order\PurchaseDetail;
use App\Models\Setting\Country;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use Searchable;

    protected $guarded = [];

    /** What the item is used for (Buying ERP): garments sold, or materials in a BOM, or office goods. */
    public const ITEM_TYPES = [
        'finished' => 'Finished garment',
        'fabric' => 'Fabric',
        'trim' => 'Trim',
        'accessory' => 'Accessory',
        'packing' => 'Packing material',
        'service' => 'Service',
        'office' => 'Office item',
    ];

    /** Item types that go into a BOM or a trims approval. */
    public const MATERIAL_TYPES = ['fabric', 'trim', 'accessory', 'packing'];

    public function uom()
    {
        return $this->belongsTo(\App\Models\Setting\Uom::class, 'uom_id');
    }

    public function hsCode()
    {
        return $this->belongsTo(\App\Models\Setting\HsCode::class, 'hs_code_id');
    }

    /** Where product pictures live, under public/. `products.image` holds the file name. */
    public const IMAGE_PATH = 'assets/images/product';

    /** A bigger picture is scaled down to fit inside this square. */
    private const IMAGE_MAX = 1000;

    /** The picture's address, or null when there is none to show. */
    public function imageUrl(): ?string
    {
        $path = self::IMAGE_PATH . '/' . $this->image;

        return $this->image && is_file(public_path($path)) ? asset($path) : null;
    }

    /** Saves an already validated upload and returns its file name. */
    public static function saveImage(\Illuminate\Http\UploadedFile $file): string
    {
        $folder = public_path(self::IMAGE_PATH);
        \Illuminate\Support\Facades\File::ensureDirectoryExists($folder);

        // The extension comes from what the file contains, never from its name.
        $name = \Illuminate\Support\Str::random(24) . '.' . $file->guessExtension();

        (new \Intervention\Image\ImageManager(new \Intervention\Image\Drivers\Gd\Driver()))
            ->decodePath($file->getRealPath())
            ->scaleDown(self::IMAGE_MAX, self::IMAGE_MAX)
            ->save($folder . DIRECTORY_SEPARATOR . $name);

        return $name;
    }

    public static function removeImage(?string $name): void
    {
        if ($name) {
            \Illuminate\Support\Facades\File::delete(public_path(self::IMAGE_PATH . '/' . basename($name)));
        }
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function brand()
    {
        return $this->belongsTo(ProductBrand::class, 'product_brand_id');
    }


    public function entryuser()
    {
        return $this->belongsTo(Admin::class, 'entry_id');
    }

    public function edituser()
    {
        return $this->belongsTo(Admin::class, 'edit_id');
    }

    public function deleteuser()
    {
        return $this->belongsTo(Admin::class, 'deleted_id');
    }

    public function getstock($id)
    {
        return    self::openingstock($id)
                + self::purchaseproduct($id)
                + self::stocksettlementplus($id)
                + self::salereturnproduct($id)
                - self::purchasereturnproduct($id)
                - self::saleproduct($id)
                - self::productdamange($id)
                - self::stocksettlementminus($id);
    }

    public static function openingstock($id)
    {
        return Product::where('id', $id)->sum('qty');
    }
    
    public static function saleproduct($id)
    {
        // Buyer orders leave this stock only when orders are booked as sales (same rule as InventoryValue).
        if (! \App\Support\Finance::ordersPostSales()) {
            return 0;
        }

        return OrderDetail::where('product_id', $id)->sum('qty');
    }

    public  static function purchaseproduct($id)
    {
        return PurchaseDetail::where('product_id', $id)->sum('qty');
    }

    /** Goods a customer sent back. */
    public static function salereturnproduct($id)
    {
        return \App\Models\Order\OrderReturnDetail::where('product_id', $id)->sum('qty');
    }

    /** Goods we sent back to a supplier. */
    public static function purchasereturnproduct($id)
    {
        return \App\Models\Order\PurchaseReturnDetail::where('product_id', $id)->sum('qty');
    }

    public static function productdamange($id)
    {
        return ProductDamage::where('product_id', $id)->sum('qty');
    }


    public static function stocksettlementplus($id)
    {
        return ProductStock::where('product_id', $id)->whereIn('type', ['settlement', 'Opening'])->where('status', 'Plus')->sum('qty');
    }


    public static function stocksettlementminus($id)
    {
        return ProductStock::where('product_id', $id)->where('type', 'settlement')->where('status', 'Minus')->sum('qty');
    }

    /**
     * Stock for many products at once, as [product_id => stock].
     *
     * getstock() runs six SUM queries for a single product, so a listing that
     * calls it per row costs 6 x rows queries (a 50-row page measured 305).
     * This returns the same figure for a whole page in six grouped queries,
     * whatever the page size. Same arithmetic as getstock() — keep them in step.
     */
    public static function stockMapFor(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $sum = function ($query, string $column = 'qty') use ($ids) {
            return $query->whereIn($column === 'id' ? 'id' : 'product_id', $ids)
                ->groupBy($column === 'id' ? 'id' : 'product_id')
                ->pluck(\DB::raw('SUM(qty)'), $column === 'id' ? 'id' : 'product_id')
                ->all();
        };

        $opening    = Product::whereIn('id', $ids)->groupBy('id')->pluck(\DB::raw('SUM(qty)'), 'id')->all();
        $purchase   = $sum(PurchaseDetail::query());
        $sale       = \App\Support\Finance::ordersPostSales() ? $sum(OrderDetail::query()) : [];
        $damage     = $sum(ProductDamage::query());
        $saleBack   = $sum(\App\Models\Order\OrderReturnDetail::query());
        $bought     = $sum(\App\Models\Order\PurchaseReturnDetail::query());
        $settlePlus = $sum(ProductStock::whereIn('type', ['settlement', 'Opening'])->where('status', 'Plus'));
        $settleMinus= $sum(ProductStock::where('type', 'settlement')->where('status', 'Minus'));

        $map = [];
        foreach ($ids as $id) {
            $map[$id] = ($opening[$id]    ?? 0)
                      + ($purchase[$id]   ?? 0)
                      + ($settlePlus[$id] ?? 0)
                      + ($saleBack[$id]   ?? 0)
                      - ($bought[$id]     ?? 0)
                      - ($sale[$id]       ?? 0)
                      - ($damage[$id]     ?? 0)
                      - ($settleMinus[$id] ?? 0);
        }

        return $map;
    }
}
