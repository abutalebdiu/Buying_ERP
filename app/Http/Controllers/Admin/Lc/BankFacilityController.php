<?php

namespace App\Http\Controllers\Admin\Lc;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Lc\BankFacilityRequest;
use App\Models\Lc\BankFacility;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Bank Limits — made by `php artisan erp:make-crud bank_facilities --module=Lc`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class BankFacilityController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Bank' => 'bank_name',
            'Our Bank Account' => 'account.title',
            'Limit Type' => 'facility_type',
            'Limit' => 'limit_amount',
            'Currency' => 'currency.code',
            'Rate to BDT' => 'exchange_rate',
            'Valid Until' => 'valid_until',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = BankFacility::query()
            ->with(['entryuser:id,name', 'account', 'currency'])
            ->latest();

        $this->applySearch($request, $query, ['bank_name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Bank Limit List')) {
            return $file;
        }

        $data['bankfacilities'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.lc.bankfacilities.inc.table', $data)) {
            return $response;
        }

        $data['total'] = BankFacility::count();

        return view('admin.lc.bankfacilities.view', $data);
    }

    public function create()
    {
        return view('admin.lc.bankfacilities.create', $this->lookups());
    }

    public function store(BankFacilityRequest $request)
    {
        BankFacility::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active', 'base_amount' => round((float) $request->input('limit_amount', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Bank Limit successfully added'];

        return $this->backTo('admin.bankfacility.index')->withNotify($notify);
    }

    public function show(BankFacility $bankfacility)
    {
        $related = [
            'export_loans' => \App\Models\Lc\ExportLoan::query()->where('bank_facility_id', $bankfacility->id)->latest('id')->get(),
        ];

        return view('admin.lc.bankfacilities.show', compact('bankfacility', 'related'));
    }

    public function edit(BankFacility $bankfacility)
    {
        return view('admin.lc.bankfacilities.edit', array_merge(compact('bankfacility'), $this->lookups($bankfacility)));
    }

    public function update(BankFacilityRequest $request, BankFacility $bankfacility)
    {
        $bankfacility->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id(), 'base_amount' => round((float) $request->input('limit_amount', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Bank Limit successfully updated'];

        return $this->backTo('admin.bankfacility.index')->withNotify($notify);
    }

    public function destroy(BankFacility $bankfacility)
    {
        try {
            $bankfacility->update(['deleted_id' => auth('admin')->id()]);
            $bankfacility->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Bank Limit is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Bank Limit deleted successfully'];

        return $this->backTo('admin.bankfacility.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?BankFacility $item = null): array
    {
        return [
            'accountOptions' => DB::table('accounts')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->account_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(bank_name, title), ifnull(concat(\' - \', account_number), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'currencyOptions' => DB::table('currencies')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->currency_id))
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
