<?php

namespace App\Http\Controllers\Admin\Product;

use App\Exports\ProductExport;
use Illuminate\Http\Request;
use App\Imports\ProductImport;
use App\Models\Product\Product;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Product\ProductBrand;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\Product\ProductCategory;
use App\Models\Setting\Country;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    use \App\Traits\AjaxTable;

    /** INV-05: the most products one import file may carry. */
    public const IMPORT_ROW_LIMIT = 1000;

    /**
     * Declared once; drives both the PDF and the Excel sheet.
     *
     * Takes the batched stock map: getstock() costs six SUM queries per product,
     * so an export of all 423 would otherwise be ~2,500 queries.
     */
    protected function exportColumns(array $stockMap = []): array
    {
        return [
            'SL'             => null,
            'Name'           => 'name',
            'Code No'        => 'code',
            'Category'       => 'category.name',
            'Brand'          => 'brand.name',
            'Origin'         => 'country.name',
            'Purchase Price' => fn ($p) => number_format((float) $p->purchase_price, 2),
            'Sale Price'     => fn ($p) => number_format((float) $p->sale_price, 2),
            'Stock'          => fn ($p) => $stockMap[$p->id] ?? $p->getstock($p->id),
            'Status'         => 'status',
        ];
    }

    /**
     * Header text => column, for the headers whose cell is a plain column the export map does not name
     * (money held in a closure there). Click-to-sort reads this beside exportColumns(); see App\Lib\ListSort.
     */
    protected function sortableColumns(): array
    {
        return [
            'Product Name' => 'name',
            'Purchase Price' => 'purchase_price',
            'Sale Price' => 'sale_price',
        ];
    }

    public function index(Request $request)
    {
        // Eager-loaded because inc/table.blade.php renders all three per row.
        $query = Product::query()->with(['category', 'brand', 'country']);

        foreach (['code', 'name'] as $like) {
            if ($request->$like) {
                $query->where($like, 'like', '%' . $request->$like . '%');
            }
        }

        foreach (['product_category_id', 'product_brand_id'] as $exact) {
            if ($request->$exact) {
                $query->where($exact, $request->$exact);
            }
        }

        $this->applySearch($request, $query, ['name', 'code', 'category.name', 'brand.name']);
        // products has no date column — the range filter is deliberately absent.

        if ($request->has('pdf') || $request->has('excel')) {
            // The old export ran on $data['products'], which was already
            // paginated — so a download only ever held the current page. It now
            // takes the whole filtered set, with stock batched rather than six
            // queries per row.
            $records  = (clone $query)->latest()->take(static::$exportCap)->get();
            $stockMap = Product::stockMapFor($records->pluck('id')->all());

            static::$pdfRecordsAs = 'products';
            static::$pdfExtra     = ['stockMap' => $stockMap];

            if ($file = $this->exportResponse(
                $request, (clone $query)->latest(), $this->exportColumns($stockMap), 'Product List', [],
                'admin.products.products.product_pdf'
            )) {
                return $file;
            }
        }

        $data['products'] = $this->paginateFor($request, $query->latest());

        // Stock for the whole page in six queries instead of six per row.
        $data['stockMap'] = Product::stockMapFor($data['products']->pluck('id')->all());

        if ($response = $this->ajaxTable($request, 'admin.products.products.inc.table', $data)) {
            return $response;
        }

        $data['categories'] = ProductCategory::get();
        $data['brands']     = ProductBrand::get();

        return view('admin.products.products.view', $data);
    }


    public function create()
    {
        $data['categories'] = ProductCategory::get();
        $data['brands'] = ProductBrand::get();
        $data['countries'] = Country::where('status','Active')->get();
        $data += $this->erpLookups();
        return view('admin.products.products.create', $data);
    }

    /** Item types, units and HS codes for the form (Buying ERP fields). */
    private function erpLookups(?Product $product = null): array
    {
        $pick = fn ($table, $col) => \Illuminate\Support\Facades\DB::table($table)->whereNull('deleted_at')
            ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $product?->{$col}))
            ->orderBy('code')->get(['id', 'code']);

        return [
            'itemTypes' => Product::ITEM_TYPES,
            'uoms' => $pick('uoms', 'uom_id'),
            'hsCodes' => $pick('hs_codes', 'hs_code_id'),
        ];
    }

    /**
     * Shared by add and edit. Only what is listed here is saved.
     * inc/form.blade.php mirrors these in the browser.
     */
    private function rules(?Product $product = null): array
    {
        return [
            'code'                => $this->codeRules($product),
            'name'                => 'required|string|max:255',
            'product_category_id' => 'required|exists:product_categories,id',
            'product_brand_id'    => 'nullable|exists:product_brands,id',
            'country_id'          => 'nullable|exists:countries,id',
            'purchase_price'      => 'nullable|numeric|min:0|max:999999999',
            'sale_price'          => 'nullable|numeric|min:0|max:999999999',
            'item_type'           => ['required', \Illuminate\Validation\Rule::in(array_keys(Product::ITEM_TYPES))],
            'uom_id'              => 'nullable|integer|exists:uoms,id',
            'hs_code_id'          => 'nullable|integer|exists:hs_codes,id',
            'sku'                 => 'nullable|string|max:191',
            // The pixel limit stops a small file that unpacks into a huge picture.
            'image'               => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:max_width=6000,max_height=6000',
        ];
    }

    /** The one way a code is compared: trimmed, and without regard to case. */
    public static function normalizeCode(?string $code): string
    {
        return mb_strtolower(trim((string) $code));
    }

    /** Another product already carrying this code, or null. */
    public static function productWithCode(string $code, ?int $exceptId = null): ?Product
    {
        return Product::whereRaw('LOWER(TRIM(code)) = ?', [self::normalizeCode($code)])
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->orderBy('id')
            ->first(['id', 'name', 'code']);
    }

    private static function codeTakenMessage(Product $other, string $code): string
    {
        return 'The code "' . trim($code) . '" already belongs to "' . $other->name . '" (product #' . $other->id . '). Product codes must be unique.';
    }

    /**
     * A code is required, and no two products may share one (ignoring case and
     * surrounding spaces). A product keeps whatever code it already has: 15
     * groups of live products share a code today and the owner has not chosen
     * which to rename, so an edit that leaves the code alone must still save.
     * A product that has no code yet may stay without one.
     */
    private function codeRules(?Product $product): array
    {
        $hadCode = $product && trim((string) $product->code) !== '';

        return [
            ($product && !$hadCode) ? 'nullable' : 'required',
            'string',
            'max:255',
            function ($attribute, $value, $fail) use ($product) {
                if ($product && self::normalizeCode($value) === self::normalizeCode($product->code)) {
                    return;
                }

                if ($other = self::productWithCode((string) $value, $product?->id)) {
                    $fail(self::codeTakenMessage($other, (string) $value));
                }
            },
        ];
    }

    public function store(Request $request)
    {
        // INV-01. A new product starts with NO stock. `products.qty` is the opening quantity and reaches the books only
        // when the opening entry is restated (accounting:backfill), so a product created today with a quantity had stock
        // the journal and the balance sheet did not know about. Stock comes in through a purchase (or, for goods found,
        // a stock adjustment), which is dated and journalled. A posted quantity above zero is refused, not ignored.
        $data = $request->validate($this->rules() + [
            'qty' => ['nullable', 'integer', 'min:0', 'max:0'],
        ], [
            'qty.max' => 'A new product starts with no stock. Record its stock as a purchase or a stock adjustment so the books see it.',
        ]);

        // The column has no default, and a blank box arrives as null.
        $data['qty'] = 0;

        unset($data['image']);

        if ($request->hasFile('image')) {
            $data['image'] = Product::saveImage($request->file('image'));
        }

        $product = Product::create(array_merge($data, [
            'entry_id'  => auth('admin')->user()->id,
            'status'    => 'Active'
        ]));

        // if ($request->qty) {
        //     $productstock = new ProductStock();
        //     $productstock->product_id = $product->id;
        //     $productstock->stock_id   = 1;
        //     $productstock->qty        = $request->qty;
        //     $productstock->entry_id   = auth('admin')->user()->id;
        //     $productstock->type       = 'Opening';
        //     $productstock->status     = 'Plus';
        //     $productstock->save();
        // }


        $notify[] = ['success', 'Product successfully Added'];
        return to_route('admin.product.index')->withNotify($notify);
    }

    public function show(Product $product)
    {
        $product->load(['category', 'brand', 'country', 'entryuser']);
        $stats = \App\Lib\ProductStatistics::build($product);

        return view('admin.products.products.show', compact('product', 'stats'));
    }

    public function edit(Product $product)
    {
        $data['categories'] = ProductCategory::get();
        $data['brands'] = ProductBrand::get();
        $data['countries'] = Country::where('status','Active')->get();
        $data += $this->erpLookups($product);
        return view('admin.products.products.edit', compact('product'), $data);
    }

    public function update(Request $request, Product $product)
    {
        // qty is the OPENING quantity: set once, and corrected afterwards by a
        // stock adjustment, which the books can see. It is not in rules(), so
        // a posted one is ignored.
        $data = $request->validate($this->rules($product));
        $old  = $product->image;

        // No file chosen leaves the picture as it is.
        unset($data['image']);

        if ($request->hasFile('image')) {
            $data['image'] = Product::saveImage($request->file('image'));
        } elseif ($request->boolean('remove_image')) {
            $data['image'] = null;
        }

        $product->update(array_merge($data, [
            'edit_id'  => auth('admin')->user()->id,
            'edit_at'  => now(),
        ]));

        // Only once the new value is saved.
        if (array_key_exists('image', $data)) {
            Product::removeImage($old);
        }

        $notify[] = ['success', 'Product successfully Updated'];
        return to_route('admin.product.index')->withNotify($notify);
    }

    public function destroy(Product $product)
    {
        // A product on any document, or with stock on the books, is part of the
        // record: deleting it would leave those lines pointing at nothing.
        $lines = fn (string $table) => DB::table($table)->where('product_id', $product->id)->exists();

        $used = array_keys(array_filter([
            'sales'            => $lines('order_details'),
            'purchases'        => $lines('purchase_details'),
            'sales returns'    => $lines('order_return_details'),
            'purchase returns' => $lines('purchase_return_details'),
            'quotations'       => $lines('quotation_details'),
            'requisitions'     => $lines('requisition_details'),
            'stock records'    => $lines('product_stocks'),
            'damage records'   => $lines('product_damages'),
            'opening stock'    => (float) $product->qty != 0,
        ]));

        if ($used) {
            $notify[] = ['error', 'This product cannot be deleted. It has: ' . implode(', ', $used) . '.'];
            return back()->withNotify($notify);
        }

        $product->delete();
        Product::removeImage($product->image);
        $notify[] = ['success', "Product deleted successfully"];
        return back()->withNotify($notify);
    }


    /**
     * Columns, as in the example file:
     * SL, Code, Product Name, Brand ID, Category ID, Purchase Price, Sales Price, Stock.
     *
     * All or nothing: one bad row and no product is saved.
     *
     * INV-01: Stock must be blank or 0 — opening stock does not reach the books from here. INV-05: at most
     * IMPORT_ROW_LIMIT rows, a text cell that starts with = + - @ (a spreadsheet formula) is refused, and a code may
     * not repeat inside the file or an existing product (see codeRules()).
     */
    public function productupload(Request $request)
    {
        $request->validate([
            'csvfile' => 'required|mimes:xlsx,xls,csv|max:5120',
        ], [
            'csvfile.required' => 'Please upload a file.',
            'csvfile.mimes' => 'The file must be a valid Excel or CSV file.',
            'csvfile.max'   => 'The file may not be larger than 5 MB.',
        ]);


        try {
            $sheet = Excel::toArray(new ProductImport(), $request->file('csvfile'))[0] ?? [];
        } catch (\Throwable $e) {
            report($e);
            return back()->withNotify([['error', 'The file could not be read.']]);
        }

        if (count($sheet) - 1 > self::IMPORT_ROW_LIMIT) {
            return back()->withNotify([['error', 'The file has ' . (count($sheet) - 1) . ' rows. Upload at most ' . self::IMPORT_ROW_LIMIT . ' products at a time.']]);
        }

        $categories = ProductCategory::pluck('id')->flip();
        $brands     = ProductBrand::pluck('id')->flip();
        $rows       = [];
        $errors     = [];
        $seenCodes  = []; // normalised code => the sheet row that had it first

        // The first row is the heading.
        foreach (array_slice($sheet, 1, null, true) as $index => $cells) {
            $cells = array_map(fn ($v) => trim((string) $v), array_pad(array_slice($cells, 0, 8), 8, ''));
            [, $code, $name, $brand, $category, $purchase, $sale, $qty] = $cells;

            // An untouched row of the template, perhaps with only its serial.
            if (implode('', array_slice($cells, 1)) === '') {
                continue;
            }

            // A cell that opens with = + - @ is a formula to a spreadsheet; it has no place in a code or a name.
            foreach (['Code' => $code, 'Product Name' => $name] as $label => $text) {
                if ($text !== '' && preg_match('/^[=+\-@]/', $text)) {
                    $errors[] = 'Row ' . ($index + 1) . ': ' . $label . ' "' . mb_substr($text, 0, 40) . '" starts with = + - or @, which a spreadsheet reads as a formula.';
                    continue 2;
                }
            }

            // INV-01: stock does not enter the books through an import.
            if ($qty !== '' && is_numeric($qty) && (float) $qty != 0.0) {
                $errors[] = 'Row ' . ($index + 1) . ': Stock must be blank or 0. Record stock as a purchase or a stock adjustment so the books see it.';
                continue;
            }

            $row = [
                'code'                => $code === '' ? null : $code,
                'name'                => $name,
                'product_brand_id'    => $brand === '' ? null : $brand,
                'product_category_id' => $category,
                'purchase_price'      => $purchase === '' ? null : $purchase,
                'sale_price'          => $sale === '' ? null : $sale,
                'qty'                 => $qty === '' ? 0 : $qty,
            ];

            $validator = Validator::make($row, [
                'code'                => 'required|max:255',
                'name'                => 'required|max:255',
                'product_brand_id'    => ['nullable', function ($attribute, $value, $fail) use ($brands) {
                    if (!$brands->has($value)) {
                        $fail("Brand ID $value does not exist.");
                    }
                }],
                'product_category_id' => ['required', function ($attribute, $value, $fail) use ($categories) {
                    if (!$categories->has($value)) {
                        $fail("Category ID $value does not exist.");
                    }
                }],
                'purchase_price'      => 'nullable|numeric|min:0',
                'sale_price'          => 'nullable|numeric|min:0',
                'qty'                 => 'integer|min:0',
            ]);

            if ($validator->fails()) {
                $errors[] = 'Row ' . ($index + 1) . ': ' . $validator->errors()->first();
                continue;
            }

            // Unique inside the file, and against the products already saved.
            $key = self::normalizeCode($code);

            if (isset($seenCodes[$key])) {
                $errors[] = 'Row ' . ($index + 1) . ': the code "' . $code . '" is already used on row ' . $seenCodes[$key] . ' of this file.';
                continue;
            }

            $seenCodes[$key] = $index + 1;

            if ($other = self::productWithCode($code)) {
                $errors[] = 'Row ' . ($index + 1) . ': ' . self::codeTakenMessage($other, $code);
                continue;
            }

            $rows[] = $row;
        }

        if ($errors) {
            $notify = array_map(fn ($message) => ['error', $message], array_slice($errors, 0, 5));
            $notify[] = ['error', 'Nothing was uploaded. ' . count($errors) . ' row(s) need correcting.'];
            return back()->withNotify($notify);
        }

        if (!$rows) {
            return back()->withNotify([['error', 'The file has no product rows.']]);
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                Product::create($row + ['entry_id' => auth('admin')->id(), 'status' => 'Active']);
            }
        });

        $notify[] = ['success', count($rows) . ' product(s) uploaded successfully'];
        return to_route('admin.product.index')->withNotify($notify);
    }
}
