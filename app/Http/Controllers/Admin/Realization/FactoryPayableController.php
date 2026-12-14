<?php

namespace App\Http\Controllers\Admin\Realization;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Realization\FactoryPayableRequest;
use App\Models\Realization\FactoryPayable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Factory Payables — made by `php artisan erp:make-crud factory_payables --module=Realization`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class FactoryPayableController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Factory' => 'factory.code',
            'Order' => 'order.id',
            'From Export Money' => 'realization.code',
            'Owed to Factory' => 'amount',
            'Due Date' => 'due_on',
            'Paid Direct' => 'paid_amount',
            'Paid On' => 'paid_on',
            'Paid From Account' => 'account.title',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = FactoryPayable::query()
            ->with(['entryuser:id,name', 'factory', 'order', 'realization', 'account'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Factory Payable List')) {
            return $file;
        }

        $data['factorypayables'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.realization.factorypayables.inc.table', $data)) {
            return $response;
        }

        $data['total'] = FactoryPayable::count();

        return view('admin.realization.factorypayables.view', $data);
    }

    public function create()
    {
        return view('admin.realization.factorypayables.create', $this->lookups());
    }

    public function store(FactoryPayableRequest $request)
    {
        FactoryPayable::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Factory Payable successfully added'];

        return $this->backTo('admin.factorypayable.index')->withNotify($notify);
    }

    public function show(FactoryPayable $factorypayable)
    {
        $related = [
            'credit_debit_notes' => \App\Models\Claim\CreditDebitNote::query()->where('factory_payable_id', $factorypayable->id)->latest('id')->get(),
        ];

        return view('admin.realization.factorypayables.show', compact('factorypayable', 'related'));
    }

    public function edit(FactoryPayable $factorypayable)
    {
        return view('admin.realization.factorypayables.edit', array_merge(compact('factorypayable'), $this->lookups($factorypayable)));
    }

    public function update(FactoryPayableRequest $request, FactoryPayable $factorypayable)
    {
        $factorypayable->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Factory Payable successfully updated'];

        return $this->backTo('admin.factorypayable.index')->withNotify($notify);
    }

    public function destroy(FactoryPayable $factorypayable)
    {
        try {
            $factorypayable->update(['deleted_id' => auth('admin')->id()]);
            $factorypayable->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Factory Payable is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Factory Payable deleted successfully'];

        return $this->backTo('admin.factorypayable.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?FactoryPayable $item = null): array
    {
        return [
            'factoryOptions' => DB::table('users')
                ->whereIn('type', ['factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->factory_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'orderOptions' => DB::table('orders')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(oid, concat(\'Order #\', id)), ifnull(concat(\' - \', (select code from users where users.id = orders.customer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'realizationOptions' => DB::table('realizations')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->realization_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from commercial_invoices where commercial_invoices.id = realizations.commercial_invoice_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'accountOptions' => DB::table('accounts')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->account_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(bank_name, title), ifnull(concat(\' - \', account_number), \'\'))) as label')])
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
