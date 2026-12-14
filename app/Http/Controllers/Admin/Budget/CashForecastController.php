<?php

namespace App\Http\Controllers\Admin\Budget;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Budget\CashForecastRequest;
use App\Models\Budget\CashForecast;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Cash Forecasts — made by `php artisan erp:make-crud cash_forecasts --module=Budget`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CashForecastController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Expected On' => 'forecast_on',
            'Bank Account (optional)' => 'account.title',
            'In or Out' => 'direction',
            'What It Is' => 'description',
            'Amount' => 'amount',
            'Currency' => 'currency.code',
            'Rate to BDT' => 'exchange_rate',
            'Probability (%)' => 'probability',
            'Settled On (blank: still expected)' => 'settled_on',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = CashForecast::query()
            ->with(['entryuser:id,name', 'account', 'currency'])
            ->latest();

        $this->applySearch($request, $query, ['description']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Cash Forecast List')) {
            return $file;
        }

        $data['cashforecasts'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.budget.cashforecasts.inc.table', $data)) {
            return $response;
        }

        $data['total'] = CashForecast::count();

        return view('admin.budget.cashforecasts.view', $data);
    }

    public function create()
    {
        return view('admin.budget.cashforecasts.create', $this->lookups());
    }

    public function store(CashForecastRequest $request)
    {
        CashForecast::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active', 'base_amount' => round((float) $request->input('amount', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Cash Forecast successfully added'];

        return $this->backTo('admin.cashforecast.index')->withNotify($notify);
    }

    public function show(CashForecast $cashforecast)
    {
        $related = [];

        return view('admin.budget.cashforecasts.show', compact('cashforecast', 'related'));
    }

    public function edit(CashForecast $cashforecast)
    {
        return view('admin.budget.cashforecasts.edit', array_merge(compact('cashforecast'), $this->lookups($cashforecast)));
    }

    public function update(CashForecastRequest $request, CashForecast $cashforecast)
    {
        $cashforecast->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id(), 'base_amount' => round((float) $request->input('amount', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Cash Forecast successfully updated'];

        return $this->backTo('admin.cashforecast.index')->withNotify($notify);
    }

    public function destroy(CashForecast $cashforecast)
    {
        try {
            $cashforecast->update(['deleted_id' => auth('admin')->id()]);
            $cashforecast->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Cash Forecast is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Cash Forecast deleted successfully'];

        return $this->backTo('admin.cashforecast.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?CashForecast $item = null): array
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
