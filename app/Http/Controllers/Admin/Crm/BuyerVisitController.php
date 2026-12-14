<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Crm\BuyerVisitRequest;
use App\Models\Crm\BuyerVisit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Buyer Visits — made by `php artisan erp:make-crud buyer_visits --module=Crm`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class BuyerVisitController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Buyer' => 'buyer.code',
            'Purpose' => 'purpose',
            'Arrive On' => 'arrive_on',
            'Leave On' => 'leave_on',
            'Host' => 'host.name',
            'Recoverable' => 'recoverable',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = BuyerVisit::query()
            ->with(['entryuser:id,name', 'buyer', 'host'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'purpose']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Buyer Visit List')) {
            return $file;
        }

        $data['buyervisits'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.crm.buyervisits.inc.table', $data)) {
            return $response;
        }

        $data['total'] = BuyerVisit::count();

        return view('admin.crm.buyervisits.view', $data);
    }

    public function create()
    {
        return view('admin.crm.buyervisits.create', $this->lookups());
    }

    public function store(BuyerVisitRequest $request)
    {
        BuyerVisit::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Buyer Visit successfully added'];

        return $this->backTo('admin.buyervisit.index')->withNotify($notify);
    }

    public function show(BuyerVisit $buyervisit)
    {
        $related = [
            'buyer_visit_members' => \App\Models\Crm\BuyerVisitMember::query()->where('buyer_visit_id', $buyervisit->id)->latest('id')->get(),
            'buyer_visit_expenses' => \App\Models\Crm\BuyerVisitExpense::query()->where('buyer_visit_id', $buyervisit->id)->latest('id')->get(),
        ];

        return view('admin.crm.buyervisits.show', compact('buyervisit', 'related'));
    }

    public function edit(BuyerVisit $buyervisit)
    {
        return view('admin.crm.buyervisits.edit', array_merge(compact('buyervisit'), $this->lookups($buyervisit)));
    }

    public function update(BuyerVisitRequest $request, BuyerVisit $buyervisit)
    {
        $buyervisit->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Buyer Visit successfully updated'];

        return $this->backTo('admin.buyervisit.index')->withNotify($notify);
    }

    public function destroy(BuyerVisit $buyervisit)
    {
        try {
            $buyervisit->update(['deleted_id' => auth('admin')->id()]);
            $buyervisit->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Buyer Visit is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Buyer Visit deleted successfully'];

        return $this->backTo('admin.buyervisit.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?BuyerVisit $item = null): array
    {
        return [
            'buyerOptions' => DB::table('users')
                ->whereIn('type', ['buyer', 'customer'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->buyer_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'hostOptions' => DB::table('employees')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->host_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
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
