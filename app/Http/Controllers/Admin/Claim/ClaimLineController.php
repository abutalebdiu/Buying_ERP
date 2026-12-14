<?php

namespace App\Http\Controllers\Admin\Claim;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Claim\ClaimLineRequest;
use App\Models\Claim\ClaimLine;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Claim Lines — made by `php artisan erp:make-crud claim_lines --module=Claim`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ClaimLineController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Claim' => 'buyerClaim.code',
            'Order Line' => 'orderDetail.id',
            'Defect' => 'defectCode.code',
            'Pcs' => 'qty',
            'Amount' => 'amount',
            'Remarks' => 'remarks',
        ];
    }

    public function index(Request $request)
    {
        $query = ClaimLine::query()
            ->with(['buyerClaim', 'orderDetail', 'defectCode'])
            ->latest();

        $this->applySearch($request, $query, ['remarks']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Claim Line List')) {
            return $file;
        }

        $data['claimlines'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.claim.claimlines.inc.table', $data)) {
            return $response;
        }

        $data['total'] = ClaimLine::count();

        return view('admin.claim.claimlines.view', $data);
    }

    public function create()
    {
        return view('admin.claim.claimlines.create', $this->lookups());
    }

    public function store(ClaimLineRequest $request)
    {
        ClaimLine::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Claim Line successfully added'];

        return $this->backTo('admin.claimline.index')->withNotify($notify);
    }

    public function show(ClaimLine $claimline)
    {
        $related = [];

        return view('admin.claim.claimlines.show', compact('claimline', 'related'));
    }

    public function edit(ClaimLine $claimline)
    {
        return view('admin.claim.claimlines.edit', array_merge(compact('claimline'), $this->lookups($claimline)));
    }

    public function update(ClaimLineRequest $request, ClaimLine $claimline)
    {
        $claimline->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Claim Line successfully updated'];

        return $this->backTo('admin.claimline.index')->withNotify($notify);
    }

    public function destroy(ClaimLine $claimline)
    {
        try {
            $claimline->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Claim Line is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Claim Line deleted successfully'];

        return $this->backTo('admin.claimline.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?ClaimLine $item = null): array
    {
        return [
            'buyerClaimOptions' => DB::table('buyer_claims')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->buyer_claim_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = buyer_claims.buyer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'orderDetailOptions' => DB::table('order_details')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_detail_id))
                ->orderBy('id')->get(['id', DB::raw('(concat((select ifnull(oid, concat(\'Order #\', orders.id)) from orders where orders.id = order_details.order_id), \' - \', ifnull((select style_no from styles where styles.id = order_details.style_id), (select name from products where products.id = order_details.product_id)))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'defectCodeOptions' => DB::table('defect_codes')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->defect_code_id))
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
