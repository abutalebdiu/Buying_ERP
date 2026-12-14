<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Crm\BuyerVisitExpenseRequest;
use App\Models\Crm\BuyerVisitExpense;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Buyer Visit Expenses — made by `php artisan erp:make-crud buyer_visit_expenses --module=Crm`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class BuyerVisitExpenseController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Buyer Visit' => 'buyer_visit_id',
            'Expense Category' => 'expenseCategory.name',
            'Vendor' => 'vendor.code',
            'Spent On' => 'spent_on',
            'Amount' => 'amount',
            'Currency' => 'currency.code',
            'Exchange Rate' => 'exchange_rate',
        ];
    }

    public function index(Request $request)
    {
        $query = BuyerVisitExpense::query()
            ->with(['expenseCategory', 'vendor', 'currency'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Buyer Visit Expense List')) {
            return $file;
        }

        $data['buyervisitexpenses'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.crm.buyervisitexpenses.inc.table', $data)) {
            return $response;
        }

        $data['total'] = BuyerVisitExpense::count();

        return view('admin.crm.buyervisitexpenses.view', $data);
    }

    public function create()
    {
        return view('admin.crm.buyervisitexpenses.create', $this->lookups());
    }

    public function store(BuyerVisitExpenseRequest $request)
    {
        BuyerVisitExpense::create(array_merge($request->validated(), ['base_amount' => round((float) $request->input('amount', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Buyer Visit Expense successfully added'];

        return $this->backTo('admin.buyervisitexpense.index')->withNotify($notify);
    }

    public function show(BuyerVisitExpense $buyervisitexpense)
    {
        $related = [];

        return view('admin.crm.buyervisitexpenses.show', compact('buyervisitexpense', 'related'));
    }

    public function edit(BuyerVisitExpense $buyervisitexpense)
    {
        return view('admin.crm.buyervisitexpenses.edit', array_merge(compact('buyervisitexpense'), $this->lookups($buyervisitexpense)));
    }

    public function update(BuyerVisitExpenseRequest $request, BuyerVisitExpense $buyervisitexpense)
    {
        $buyervisitexpense->update(array_merge($request->validated(), ['base_amount' => round((float) $request->input('amount', 0) * (float) $request->input('exchange_rate', 1), 2)]));

        $notify[] = ['success', 'Buyer Visit Expense successfully updated'];

        return $this->backTo('admin.buyervisitexpense.index')->withNotify($notify);
    }

    public function destroy(BuyerVisitExpense $buyervisitexpense)
    {
        try {
            $buyervisitexpense->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Buyer Visit Expense is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Buyer Visit Expense deleted successfully'];

        return $this->backTo('admin.buyervisitexpense.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?BuyerVisitExpense $item = null): array
    {
        return [
            'buyerVisitOptions' => DB::table('buyer_visits')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->buyer_visit_id))
                ->orderBy('code')->get(['id', 'code'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->code]),
            'expenseCategoryOptions' => DB::table('expense_categories')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->expense_category_id))
                ->orderBy('name')->get(['id', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->name]),
            'vendorOptions' => DB::table('users')
                ->whereIn('type', ['supplier', 'hotel', 'transport', 'forwarder', 'cnf', 'agent'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->vendor_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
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
