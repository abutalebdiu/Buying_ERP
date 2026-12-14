<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Crm\BuyerVisitMemberRequest;
use App\Models\Crm\BuyerVisitMember;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Buyer Visit Members — made by `php artisan erp:make-crud buyer_visit_members --module=Crm`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class BuyerVisitMemberController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Buyer Visit' => 'buyer_visit_id',
            'Name' => 'name',
            'Designation' => 'designation',
        ];
    }

    public function index(Request $request)
    {
        $query = BuyerVisitMember::query()
            ->latest();

        $this->applySearch($request, $query, ['name', 'designation']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Buyer Visit Member List')) {
            return $file;
        }

        $data['buyervisitmembers'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.crm.buyervisitmembers.inc.table', $data)) {
            return $response;
        }

        $data['total'] = BuyerVisitMember::count();

        return view('admin.crm.buyervisitmembers.view', $data);
    }

    public function create()
    {
        return view('admin.crm.buyervisitmembers.create', $this->lookups());
    }

    public function store(BuyerVisitMemberRequest $request)
    {
        BuyerVisitMember::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Buyer Visit Member successfully added'];

        return $this->backTo('admin.buyervisitmember.index')->withNotify($notify);
    }

    public function show(BuyerVisitMember $buyervisitmember)
    {
        $related = [];

        return view('admin.crm.buyervisitmembers.show', compact('buyervisitmember', 'related'));
    }

    public function edit(BuyerVisitMember $buyervisitmember)
    {
        return view('admin.crm.buyervisitmembers.edit', array_merge(compact('buyervisitmember'), $this->lookups($buyervisitmember)));
    }

    public function update(BuyerVisitMemberRequest $request, BuyerVisitMember $buyervisitmember)
    {
        $buyervisitmember->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Buyer Visit Member successfully updated'];

        return $this->backTo('admin.buyervisitmember.index')->withNotify($notify);
    }

    public function destroy(BuyerVisitMember $buyervisitmember)
    {
        try {
            $buyervisitmember->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Buyer Visit Member is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Buyer Visit Member deleted successfully'];

        return $this->backTo('admin.buyervisitmember.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?BuyerVisitMember $item = null): array
    {
        return [
            'buyerVisitOptions' => DB::table('buyer_visits')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->buyer_visit_id))
                ->orderBy('code')->get(['id', 'code'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->code]),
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
