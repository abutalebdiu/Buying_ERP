<?php

namespace App\Http\Controllers\Admin\Quality;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Quality\LabTestRequest;
use App\Models\Quality\LabTest;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Lab Tests — made by `php artisan erp:make-crud lab_tests --module=Quality`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class LabTestController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Order' => 'order.id',
            'Style' => 'style.style_no',
            'Lab' => 'lab.code',
            'Test' => 'test_type',
            'Sent On' => 'sent_on',
            'Result On' => 'result_on',
            'Result' => 'result',
            'Report No.' => 'report_no',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = LabTest::query()
            ->with(['entryuser:id,name', 'order', 'style', 'lab'])
            ->latest();

        $this->applySearch($request, $query, ['report_no']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Lab Test List')) {
            return $file;
        }

        $data['labtests'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.quality.labtests.inc.table', $data)) {
            return $response;
        }

        $data['total'] = LabTest::count();

        return view('admin.quality.labtests.view', $data);
    }

    public function create()
    {
        return view('admin.quality.labtests.create', $this->lookups());
    }

    public function store(LabTestRequest $request)
    {
        LabTest::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Lab Test successfully added'];

        return $this->backTo('admin.labtest.index')->withNotify($notify);
    }

    public function show(LabTest $labtest)
    {
        $related = [];

        return view('admin.quality.labtests.show', compact('labtest', 'related'));
    }

    public function edit(LabTest $labtest)
    {
        return view('admin.quality.labtests.edit', array_merge(compact('labtest'), $this->lookups($labtest)));
    }

    public function update(LabTestRequest $request, LabTest $labtest)
    {
        $labtest->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Lab Test successfully updated'];

        return $this->backTo('admin.labtest.index')->withNotify($notify);
    }

    public function destroy(LabTest $labtest)
    {
        try {
            $labtest->update(['deleted_id' => auth('admin')->id()]);
            $labtest->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Lab Test is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Lab Test deleted successfully'];

        return $this->backTo('admin.labtest.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?LabTest $item = null): array
    {
        return [
            'orderOptions' => DB::table('orders')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(oid, concat(\'Order #\', id)), ifnull(concat(\' - \', (select code from users where users.id = orders.customer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'styleOptions' => DB::table('styles')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->style_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(style_no, ifnull(concat(\' - \', (select code from users where users.id = styles.buyer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'labOptions' => DB::table('users')
                ->whereIn('type', ['lab'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->lab_id))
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
