<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setting\CurrencyRequest;
use App\Models\Setting\Currency;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Currencies — made by `php artisan erp:make-crud currencies --module=Setting`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class CurrencyController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Name' => 'name',
            'Symbol' => 'symbol',
            'Decimals' => 'decimals',
            'Is Base' => 'is_base',
            'Sort' => 'sort',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Currency::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'name', 'symbol']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Currency List')) {
            return $file;
        }

        $data['currencies'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.setting.currencies.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Currency::count();

        return view('admin.setting.currencies.view', $data);
    }

    public function create()
    {
        return view('admin.setting.currencies.create', $this->lookups());
    }

    public function store(CurrencyRequest $request)
    {
        Currency::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Currency successfully added'];

        return to_route('admin.currency.index')->withNotify($notify);
    }

    public function show(Currency $currency)
    {
        return view('admin.setting.currencies.show', compact('currency'));
    }

    public function edit(Currency $currency)
    {
        return view('admin.setting.currencies.edit', array_merge(compact('currency'), $this->lookups($currency)));
    }

    public function update(CurrencyRequest $request, Currency $currency)
    {
        $currency->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Currency successfully updated'];

        return to_route('admin.currency.index')->withNotify($notify);
    }

    public function destroy(Currency $currency)
    {
        try {
            $currency->update(['deleted_id' => auth('admin')->id()]);
            $currency->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Currency is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Currency deleted successfully'];

        return to_route('admin.currency.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Currency $item = null): array
    {
        return [

        ];
    }
}
