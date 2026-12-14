<?php

namespace App\Http\Controllers\Admin\Sourcing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sourcing\NominationRequest;
use App\Models\Sourcing\Nomination;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Nominations — made by `php artisan erp:make-crud nominations --module=Sourcing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class NominationController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Order Line' => 'orderDetail.id',
            'Nominated Factory' => 'factory.code',
            'Qty' => 'qty',
            'Factory Price / pc' => 'factory_price',
            'Currency' => 'currency.code',
            'Exchange Rate' => 'exchange_rate',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Nomination::query()
            ->with(['entryuser:id,name', 'orderDetail', 'factory', 'currency'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Nomination List')) {
            return $file;
        }

        $data['nominations'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sourcing.nominations.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Nomination::count();

        return view('admin.sourcing.nominations.view', $data);
    }

    public function create()
    {
        return view('admin.sourcing.nominations.create', $this->lookups());
    }

    public function store(NominationRequest $request)
    {
        Nomination::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active', 'base_amount' => round((float) $request->input('qty', 0) * (float) $request->input('factory_price', 1) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Nomination successfully added'];

        return $this->backTo('admin.nomination.index')->withNotify($notify);
    }

    public function show(Nomination $nomination)
    {
        $related = [];

        return view('admin.sourcing.nominations.show', compact('nomination', 'related'));
    }

    public function edit(Nomination $nomination)
    {
        return view('admin.sourcing.nominations.edit', array_merge(compact('nomination'), $this->lookups($nomination)));
    }

    public function update(NominationRequest $request, Nomination $nomination)
    {
        $nomination->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id(), 'base_amount' => round((float) $request->input('qty', 0) * (float) $request->input('factory_price', 1) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Nomination successfully updated'];

        return $this->backTo('admin.nomination.index')->withNotify($notify);
    }

    public function destroy(Nomination $nomination)
    {
        try {
            $nomination->update(['deleted_id' => auth('admin')->id()]);
            $nomination->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Nomination is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Nomination deleted successfully'];

        return $this->backTo('admin.nomination.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Nomination $item = null): array
    {
        return [
            'orderDetailOptions' => DB::table('order_details')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_detail_id))
                ->orderBy('id')->get(['id', DB::raw('(concat((select ifnull(oid, concat(\'Order #\', orders.id)) from orders where orders.id = order_details.order_id), \' - \', ifnull((select style_no from styles where styles.id = order_details.style_id), (select name from products where products.id = order_details.product_id)))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'factoryOptions' => DB::table('users')
                ->whereIn('type', ['factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->factory_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'currencyOptions' => DB::table('currencies')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->currency_id))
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
