<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setting\ExchangeRateRequest;
use App\Models\Setting\ExchangeRate;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Exchange Rates — made by `php artisan erp:make-crud exchange_rates --module=Setting`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ExchangeRateController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Currency' => 'currency.code',
            'Rate Date' => 'rate_date',
            'Rate' => 'rate',
            'Buy Rate' => 'buy_rate',
            'Sell Rate' => 'sell_rate',
            'Source' => 'source',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ExchangeRate::query()
            ->with(['entryuser:id,name', 'currency'])
            ->latest();

        $this->applySearch($request, $query, ['source']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Exchange Rate List')) {
            return $file;
        }

        $data['exchangerates'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.setting.exchangerates.inc.table', $data)) {
            return $response;
        }

        $data['total'] = ExchangeRate::count();

        return view('admin.setting.exchangerates.view', $data);
    }

    public function create()
    {
        return view('admin.setting.exchangerates.create', $this->lookups());
    }

    public function store(ExchangeRateRequest $request)
    {
        ExchangeRate::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Exchange Rate successfully added'];

        return to_route('admin.exchangerate.index')->withNotify($notify);
    }

    public function show(ExchangeRate $exchangerate)
    {
        return view('admin.setting.exchangerates.show', compact('exchangerate'));
    }

    public function edit(ExchangeRate $exchangerate)
    {
        return view('admin.setting.exchangerates.edit', array_merge(compact('exchangerate'), $this->lookups($exchangerate)));
    }

    public function update(ExchangeRateRequest $request, ExchangeRate $exchangerate)
    {
        $exchangerate->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Exchange Rate successfully updated'];

        return to_route('admin.exchangerate.index')->withNotify($notify);
    }

    public function destroy(ExchangeRate $exchangerate)
    {
        try {
            $exchangerate->update(['deleted_id' => auth('admin')->id()]);
            $exchangerate->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Exchange Rate is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Exchange Rate deleted successfully'];

        return to_route('admin.exchangerate.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?ExchangeRate $item = null): array
    {
        return [
            'currencyOptions' => DB::table('currencies')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->currency_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
        ];
    }
}
