<?php

namespace App\Http\Controllers\Admin\Sample;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sample\TrimsApprovalRequest;
use App\Models\Sample\TrimsApproval;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Trims Approvals — made by `php artisan erp:make-crud trims_approvals --module=Sample`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class TrimsApprovalController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Style' => 'style.style_no',
            'Product' => 'product.code',
            'Submitted On' => 'submitted_on',
            'Result' => 'result',
            'Result On' => 'result_on',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = TrimsApproval::query()
            ->with(['entryuser:id,name', 'style', 'product'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Trims Approval List')) {
            return $file;
        }

        $data['trimsapprovals'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sample.trimsapprovals.inc.table', $data)) {
            return $response;
        }

        $data['total'] = TrimsApproval::count();

        return view('admin.sample.trimsapprovals.view', $data);
    }

    public function create()
    {
        return view('admin.sample.trimsapprovals.create', $this->lookups());
    }

    public function store(TrimsApprovalRequest $request)
    {
        TrimsApproval::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Trims Approval successfully added'];

        return $this->backTo('admin.trimsapproval.index')->withNotify($notify);
    }

    public function show(TrimsApproval $trimsapproval)
    {
        $related = [];

        return view('admin.sample.trimsapprovals.show', compact('trimsapproval', 'related'));
    }

    public function edit(TrimsApproval $trimsapproval)
    {
        return view('admin.sample.trimsapprovals.edit', array_merge(compact('trimsapproval'), $this->lookups($trimsapproval)));
    }

    public function update(TrimsApprovalRequest $request, TrimsApproval $trimsapproval)
    {
        $trimsapproval->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Trims Approval successfully updated'];

        return $this->backTo('admin.trimsapproval.index')->withNotify($notify);
    }

    public function destroy(TrimsApproval $trimsapproval)
    {
        try {
            $trimsapproval->update(['deleted_id' => auth('admin')->id()]);
            $trimsapproval->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Trims Approval is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Trims Approval deleted successfully'];

        return $this->backTo('admin.trimsapproval.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?TrimsApproval $item = null): array
    {
        return [
            'styleOptions' => DB::table('styles')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->style_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(style_no, ifnull(concat(\' - \', (select code from users where users.id = styles.buyer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'productOptions' => DB::table('products')
                ->whereNull('deleted_at')
                ->whereIn('item_type', ['trim', 'accessory', 'packing'])
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->product_id))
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
