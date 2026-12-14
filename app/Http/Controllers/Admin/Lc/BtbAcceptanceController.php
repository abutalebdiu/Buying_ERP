<?php

namespace App\Http\Controllers\Admin\Lc;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Lc\BtbAcceptanceRequest;
use App\Models\Lc\BtbAcceptance;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * BTB Acceptances — made by `php artisan erp:make-crud btb_acceptances --module=Lc`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class BtbAcceptanceController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'BTB LC' => 'btbLc.id',
            'Supplier Bill No.' => 'bill_no',
            'Documents Received' => 'docs_received_on',
            'Accepted On' => 'accepted_on',
            'Bill Amount' => 'amount',
            'Maturity Date' => 'maturity_on',
            'Paid On' => 'paid_on',
            'Remarks' => 'remarks',
        ];
    }

    public function index(Request $request)
    {
        $query = BtbAcceptance::query()
            ->with(['btbLc'])
            ->latest();

        $this->applySearch($request, $query, ['bill_no']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'BTB Acceptance List')) {
            return $file;
        }

        $data['btbacceptances'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.lc.btbacceptances.inc.table', $data)) {
            return $response;
        }

        $data['total'] = BtbAcceptance::count();

        return view('admin.lc.btbacceptances.view', $data);
    }

    public function create()
    {
        return view('admin.lc.btbacceptances.create', $this->lookups());
    }

    public function store(BtbAcceptanceRequest $request)
    {
        BtbAcceptance::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'BTB Acceptance successfully added'];

        return $this->backTo('admin.btbacceptance.index')->withNotify($notify);
    }

    public function show(BtbAcceptance $btbacceptance)
    {
        $related = [];

        return view('admin.lc.btbacceptances.show', compact('btbacceptance', 'related'));
    }

    public function edit(BtbAcceptance $btbacceptance)
    {
        return view('admin.lc.btbacceptances.edit', array_merge(compact('btbacceptance'), $this->lookups($btbacceptance)));
    }

    public function update(BtbAcceptanceRequest $request, BtbAcceptance $btbacceptance)
    {
        $btbacceptance->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'BTB Acceptance successfully updated'];

        return $this->backTo('admin.btbacceptance.index')->withNotify($notify);
    }

    public function destroy(BtbAcceptance $btbacceptance)
    {
        try {
            $btbacceptance->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This BTB Acceptance is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'BTB Acceptance deleted successfully'];

        return $this->backTo('admin.btbacceptance.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?BtbAcceptance $item = null): array
    {
        return [
            'btbLcOptions' => DB::table('btb_lcs')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->btb_lc_id))
                ->orderBy('id')->get(['id', DB::raw('(btb_no) as label')])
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
