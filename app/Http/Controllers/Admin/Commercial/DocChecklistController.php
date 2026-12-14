<?php

namespace App\Http\Controllers\Admin\Commercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Commercial\DocChecklistRequest;
use App\Models\Commercial\DocChecklist;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Document Checklist — made by `php artisan erp:make-crud doc_checklists --module=Commercial`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class DocChecklistController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Shipment' => 'shipment.code',
            'Document' => 'doc_type',
            'Required by Bank' => 'required',
            'Ready On' => 'ready_on',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = DocChecklist::query()
            ->with(['entryuser:id,name', 'shipment'])
            ->latest();

        $this->applySearch($request, $query, ['remarks']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Checklist Item List')) {
            return $file;
        }

        $data['docchecklists'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.commercial.docchecklists.inc.table', $data)) {
            return $response;
        }

        $data['total'] = DocChecklist::count();

        return view('admin.commercial.docchecklists.view', $data);
    }

    public function create()
    {
        return view('admin.commercial.docchecklists.create', $this->lookups());
    }

    public function store(DocChecklistRequest $request)
    {
        DocChecklist::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Checklist Item successfully added'];

        return $this->backTo('admin.docchecklist.index')->withNotify($notify);
    }

    public function show(DocChecklist $docchecklist)
    {
        $related = [];

        return view('admin.commercial.docchecklists.show', compact('docchecklist', 'related'));
    }

    public function edit(DocChecklist $docchecklist)
    {
        return view('admin.commercial.docchecklists.edit', array_merge(compact('docchecklist'), $this->lookups($docchecklist)));
    }

    public function update(DocChecklistRequest $request, DocChecklist $docchecklist)
    {
        $docchecklist->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Checklist Item successfully updated'];

        return $this->backTo('admin.docchecklist.index')->withNotify($notify);
    }

    public function destroy(DocChecklist $docchecklist)
    {
        try {
            $docchecklist->update(['deleted_id' => auth('admin')->id()]);
            $docchecklist->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Checklist Item is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Checklist Item deleted successfully'];

        return $this->backTo('admin.docchecklist.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?DocChecklist $item = null): array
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
