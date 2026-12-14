<?php

namespace App\Http\Controllers\Admin\Lc;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Lc\LcAmendmentRequest;
use App\Models\Lc\LcAmendment;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * LC Amendments — made by `php artisan erp:make-crud lc_amendments --module=Lc`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class LcAmendmentController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'LC' => 'lc.lc_no',
            'Amendment Date' => 'amended_on',
            'New LC Amount' => 'new_amount',
            'New Expiry Date' => 'new_expires_on',
            'New Last Shipment Date' => 'new_last_ship_on',
            'What Changed' => 'changes',
            'Accepted On' => 'accepted_on',
        ];
    }

    public function index(Request $request)
    {
        $query = LcAmendment::query()
            ->with(['lc'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'LC Amendment List')) {
            return $file;
        }

        $data['lcamendments'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.lc.lcamendments.inc.table', $data)) {
            return $response;
        }

        $data['total'] = LcAmendment::count();

        return view('admin.lc.lcamendments.view', $data);
    }

    public function create()
    {
        return view('admin.lc.lcamendments.create', $this->lookups());
    }

    public function store(LcAmendmentRequest $request)
    {
        LcAmendment::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'LC Amendment successfully added'];

        return $this->backTo('admin.lcamendment.index')->withNotify($notify);
    }

    public function show(LcAmendment $lcamendment)
    {
        $related = [];

        return view('admin.lc.lcamendments.show', compact('lcamendment', 'related'));
    }

    public function edit(LcAmendment $lcamendment)
    {
        return view('admin.lc.lcamendments.edit', array_merge(compact('lcamendment'), $this->lookups($lcamendment)));
    }

    public function update(LcAmendmentRequest $request, LcAmendment $lcamendment)
    {
        $lcamendment->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'LC Amendment successfully updated'];

        return $this->backTo('admin.lcamendment.index')->withNotify($notify);
    }

    public function destroy(LcAmendment $lcamendment)
    {
        try {
            $lcamendment->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This LC Amendment is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'LC Amendment deleted successfully'];

        return $this->backTo('admin.lcamendment.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?LcAmendment $item = null): array
    {
        return [
            'lcOptions' => DB::table('lcs')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->lc_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(lc_no, ifnull(concat(\' - \', (select code from users where users.id = lcs.buyer_id)), \'\'), if(is_own = 1, \'\', \' (factory)\'))) as label')])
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
