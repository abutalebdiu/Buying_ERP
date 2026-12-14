<?php

namespace App\Http\Controllers\Admin\Commercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Commercial\PackingListRequest;
use App\Models\Commercial\PackingList;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Packing Lists — made by `php artisan erp:make-crud packing_lists --module=Commercial`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class PackingListController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Shipment' => 'shipment.code',
            'Commercial Invoice' => 'commercialInvoice.code',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = PackingList::query()
            ->with(['entryuser:id,name', 'shipment', 'commercialInvoice'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Packing List List')) {
            return $file;
        }

        $data['packinglists'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.commercial.packinglists.inc.table', $data)) {
            return $response;
        }

        $data['total'] = PackingList::count();

        return view('admin.commercial.packinglists.view', $data);
    }

    public function create()
    {
        return view('admin.commercial.packinglists.create', $this->lookups());
    }

    public function store(PackingListRequest $request)
    {
        PackingList::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Packing List successfully added'];

        return $this->backTo('admin.packinglist.index')->withNotify($notify);
    }

    public function show(PackingList $packinglist)
    {
        $related = [
            'cartons' => \App\Models\Commercial\Carton::query()->where('packing_list_id', $packinglist->id)->latest('id')->get(),
        ];

        return view('admin.commercial.packinglists.show', compact('packinglist', 'related'));
    }

    public function edit(PackingList $packinglist)
    {
        return view('admin.commercial.packinglists.edit', array_merge(compact('packinglist'), $this->lookups($packinglist)));
    }

    public function update(PackingListRequest $request, PackingList $packinglist)
    {
        $packinglist->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Packing List successfully updated'];

        return $this->backTo('admin.packinglist.index')->withNotify($notify);
    }

    public function destroy(PackingList $packinglist)
    {
        try {
            $packinglist->update(['deleted_id' => auth('admin')->id()]);
            $packinglist->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Packing List is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Packing List deleted successfully'];

        return $this->backTo('admin.packinglist.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?PackingList $item = null): array
    {
        return [
            'shipmentOptions' => DB::table('shipments')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->shipment_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = shipments.buyer_id)), \'\'), ifnull(concat(\' (\', bl_no, \')\'), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'commercialInvoiceOptions' => DB::table('commercial_invoices')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->commercial_invoice_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from shipments where shipments.id = commercial_invoices.shipment_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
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
