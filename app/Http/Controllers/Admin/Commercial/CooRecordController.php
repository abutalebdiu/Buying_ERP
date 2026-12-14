<?php

namespace App\Http\Controllers\Admin\Commercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Commercial\CooRecordRequest;
use App\Models\Commercial\CooRecord;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Certificates of Origin — made by `php artisan erp:make-crud coo_records --module=Commercial`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CooRecordController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Shipment' => 'shipment.code',
            'Certificate' => 'type',
            'Certificate No.' => 'number',
            'Issued On' => 'issued_on',
            'Issued By' => 'issued_by',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = CooRecord::query()
            ->with(['entryuser:id,name', 'shipment'])
            ->latest();

        $this->applySearch($request, $query, ['number', 'issued_by']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Certificate of Origin List')) {
            return $file;
        }

        $data['coorecords'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.commercial.coorecords.inc.table', $data)) {
            return $response;
        }

        $data['total'] = CooRecord::count();

        return view('admin.commercial.coorecords.view', $data);
    }

    public function create()
    {
        return view('admin.commercial.coorecords.create', $this->lookups());
    }

    public function store(CooRecordRequest $request)
    {
        CooRecord::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Certificate of Origin successfully added'];

        return $this->backTo('admin.coorecord.index')->withNotify($notify);
    }

    public function show(CooRecord $coorecord)
    {
        $related = [];

        return view('admin.commercial.coorecords.show', compact('coorecord', 'related'));
    }

    public function edit(CooRecord $coorecord)
    {
        return view('admin.commercial.coorecords.edit', array_merge(compact('coorecord'), $this->lookups($coorecord)));
    }

    public function update(CooRecordRequest $request, CooRecord $coorecord)
    {
        $coorecord->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Certificate of Origin successfully updated'];

        return $this->backTo('admin.coorecord.index')->withNotify($notify);
    }

    public function destroy(CooRecord $coorecord)
    {
        try {
            $coorecord->update(['deleted_id' => auth('admin')->id()]);
            $coorecord->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Certificate of Origin is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Certificate of Origin deleted successfully'];

        return $this->backTo('admin.coorecord.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?CooRecord $item = null): array
    {
        return [
            'shipmentOptions' => DB::table('shipments')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->shipment_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = shipments.buyer_id)), \'\'), ifnull(concat(\' (\', bl_no, \')\'), \'\'))) as label')])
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
