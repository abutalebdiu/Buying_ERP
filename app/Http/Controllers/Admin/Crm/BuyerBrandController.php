<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Crm\BuyerBrandRequest;
use App\Models\Crm\BuyerBrand;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Buyer Brands — made by `php artisan erp:make-crud buyer_brands --module=Crm`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class BuyerBrandController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Buyer' => 'buyer.code',
            'Name' => 'name',
            'Code' => 'code',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = BuyerBrand::query()
            ->with(['entryuser:id,name', 'buyer'])
            ->latest();

        $this->applySearch($request, $query, ['name', 'code']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Buyer Brand List')) {
            return $file;
        }

        $data['buyerbrands'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.crm.buyerbrands.inc.table', $data)) {
            return $response;
        }

        $data['total'] = BuyerBrand::count();

        return view('admin.crm.buyerbrands.view', $data);
    }

    public function create()
    {
        return view('admin.crm.buyerbrands.create', $this->lookups());
    }

    public function store(BuyerBrandRequest $request)
    {
        BuyerBrand::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Buyer Brand successfully added'];

        return $this->backTo('admin.buyerbrand.index')->withNotify($notify);
    }

    public function show(BuyerBrand $buyerbrand)
    {
        $related = [];

        return view('admin.crm.buyerbrands.show', compact('buyerbrand', 'related'));
    }

    public function edit(BuyerBrand $buyerbrand)
    {
        return view('admin.crm.buyerbrands.edit', array_merge(compact('buyerbrand'), $this->lookups($buyerbrand)));
    }

    public function update(BuyerBrandRequest $request, BuyerBrand $buyerbrand)
    {
        $buyerbrand->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Buyer Brand successfully updated'];

        return $this->backTo('admin.buyerbrand.index')->withNotify($notify);
    }

    public function destroy(BuyerBrand $buyerbrand)
    {
        try {
            $buyerbrand->update(['deleted_id' => auth('admin')->id()]);
            $buyerbrand->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Buyer Brand is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Buyer Brand deleted successfully'];

        return $this->backTo('admin.buyerbrand.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?BuyerBrand $item = null): array
    {
        return [
            'buyerOptions' => DB::table('users')
                ->whereIn('type', ['buyer', 'customer'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->buyer_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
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
