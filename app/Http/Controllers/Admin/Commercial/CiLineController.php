<?php

namespace App\Http\Controllers\Admin\Commercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Commercial\CiLineRequest;
use App\Models\Commercial\CiLine;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * CI Lines — made by `php artisan erp:make-crud ci_lines --module=Commercial`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CiLineController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Commercial Invoice' => 'commercialInvoice.code',
            'Order Line' => 'orderDetail.id',
            'Description' => 'description',
            'HS Code' => 'hsCode.code',
            'Qty' => 'qty',
            'Unit' => 'uom.code',
            'Unit Price' => 'unit_price',
        ];
    }

    public function index(Request $request)
    {
        $query = CiLine::query()
            ->with(['commercialInvoice', 'orderDetail', 'hsCode', 'uom'])
            ->latest();

        $this->applySearch($request, $query, ['description']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'CI Line List')) {
            return $file;
        }

        $data['cilines'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.commercial.cilines.inc.table', $data)) {
            return $response;
        }

        $data['total'] = CiLine::count();

        return view('admin.commercial.cilines.view', $data);
    }

    public function create()
    {
        return view('admin.commercial.cilines.create', $this->lookups());
    }

    public function store(CiLineRequest $request)
    {
        CiLine::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'CI Line successfully added'];

        return $this->backTo('admin.ciline.index')->withNotify($notify);
    }

    public function show(CiLine $ciline)
    {
        $related = [];

        return view('admin.commercial.cilines.show', compact('ciline', 'related'));
    }

    public function edit(CiLine $ciline)
    {
        return view('admin.commercial.cilines.edit', array_merge(compact('ciline'), $this->lookups($ciline)));
    }

    public function update(CiLineRequest $request, CiLine $ciline)
    {
        $ciline->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'CI Line successfully updated'];

        return $this->backTo('admin.ciline.index')->withNotify($notify);
    }

    public function destroy(CiLine $ciline)
    {
        try {
            $ciline->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This CI Line is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'CI Line deleted successfully'];

        return $this->backTo('admin.ciline.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?CiLine $item = null): array
    {
        return [
            'commercialInvoiceOptions' => DB::table('commercial_invoices')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->commercial_invoice_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from shipments where shipments.id = commercial_invoices.shipment_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'orderDetailOptions' => DB::table('order_details')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_detail_id))
                ->orderBy('id')->get(['id', DB::raw('(concat((select ifnull(oid, concat(\'Order #\', orders.id)) from orders where orders.id = order_details.order_id), \' - \', ifnull((select style_no from styles where styles.id = order_details.style_id), (select name from products where products.id = order_details.product_id)))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'hsCodeOptions' => DB::table('hs_codes')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->hs_code_id))
                ->orderBy('code')->get(['id', 'code', 'description'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->description])->filter()->implode(' - ')]),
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
