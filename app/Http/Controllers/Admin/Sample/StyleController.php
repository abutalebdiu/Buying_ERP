<?php

namespace App\Http\Controllers\Admin\Sample;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sample\StyleRequest;
use App\Models\Sample\Style;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Styles — made by `php artisan erp:make-crud styles --module=Sample`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class StyleController extends Controller
{
    use \App\Traits\AjaxTable;

    use \App\Traits\ErpImages;

    /** Picture columns and their folders under public/. */
    protected array $imageColumns = ['image' => 'assets/images/style'];

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Style No' => 'style_no',
            'Buyer' => 'buyer.code',
            'Buyer Brand' => 'buyerBrand.code',
            'Season' => 'season.code',
            'Product Category' => 'productCategory.name',
            'Product' => 'product.code',
            'Description' => 'description',
            'Gender' => 'gender',
            'Composition' => 'composition',
            'Gsm' => 'gsm',
            'Size Set' => 'sizeSet.name',
            'HS Code' => 'hsCode.code',
            'UOM' => 'uom.code',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Style::query()
            ->with(['entryuser:id,name', 'buyer', 'buyerBrand', 'season', 'productCategory', 'product', 'sizeSet', 'hsCode', 'uom'])
            ->latest();

        $this->applySearch($request, $query, ['style_no', 'description', 'composition']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Style List')) {
            return $file;
        }

        $data['styles'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sample.styles.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Style::count();

        return view('admin.sample.styles.view', $data);
    }

    public function create()
    {
        return view('admin.sample.styles.create', $this->lookups());
    }

    public function store(StyleRequest $request)
    {
        Style::create(array_merge($this->withImages($request, $request->validated()), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Style successfully added'];

        return $this->backTo('admin.style.index')->withNotify($notify);
    }

    public function show(Style $style)
    {
        $related = [
            'style_colors' => \App\Models\Sample\StyleColor::query()->where('style_id', $style->id)->latest('id')->get(),
            'tech_packs' => \App\Models\Sample\TechPack::query()->where('style_id', $style->id)->latest('id')->get(),
            'boms' => \App\Models\Sample\Bom::query()->where('style_id', $style->id)->latest('id')->get(),
            'samples' => \App\Models\Sample\Sample::query()->where('style_id', $style->id)->latest('id')->get(),
            'lab_dips' => \App\Models\Sample\LabDip::query()->where('style_id', $style->id)->latest('id')->get(),
            'trims_approvals' => \App\Models\Sample\TrimsApproval::query()->where('style_id', $style->id)->latest('id')->get(),
        ];

        return view('admin.sample.styles.show', compact('style', 'related'));
    }

    public function edit(Style $style)
    {
        return view('admin.sample.styles.edit', array_merge(compact('style'), $this->lookups($style)));
    }

    public function update(StyleRequest $request, Style $style)
    {
        $style->update(array_merge($this->withImages($request, $request->validated(), $style), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Style successfully updated'];

        return $this->backTo('admin.style.index')->withNotify($notify);
    }

    public function destroy(Style $style)
    {
        try {
            $style->update(['deleted_id' => auth('admin')->id()]);
            $style->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Style is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Style deleted successfully'];

        return $this->backTo('admin.style.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Style $item = null): array
    {
        return [
            'buyerOptions' => DB::table('users')
                ->whereIn('type', ['buyer', 'customer'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->buyer_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'buyerBrandOptions' => DB::table('buyer_brands')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->buyer_brand_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'seasonOptions' => DB::table('seasons')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->season_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'productCategoryOptions' => DB::table('product_categories')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->product_category_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
            'productOptions' => DB::table('products')
                ->whereNull('deleted_at')
                ->whereIn('item_type', ['finished'])
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->product_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'sizeSetOptions' => DB::table('size_sets')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->size_set_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
            'hsCodeOptions' => DB::table('hs_codes')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->hs_code_id))
                ->orderBy('code')->get(['id', 'code'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->code]),
            'uomOptions' => DB::table('uoms')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->uom_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
        ];
    }

    /** After saving, go back to the page the form was opened from, if it is a page of this admin panel. */
    protected function backTo(string $route)
    {
        $to = (string) request('return_to');

        if (str_starts_with($to, '/admin/') && ! str_contains($to, '//')) {
            return redirect($to);
        }

        return to_route($route);
    }
}
