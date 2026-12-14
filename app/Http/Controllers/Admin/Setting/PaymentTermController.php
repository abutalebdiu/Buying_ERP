<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setting\PaymentTermRequest;
use App\Models\Setting\PaymentTerm;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Payment Terms — made by `php artisan erp:make-crud payment_terms --module=Setting`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class PaymentTermController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Code' => 'code',
            'Name' => 'name',
            'Type' => 'type',
            'Days' => 'days',
            'Advance %' => 'advance_pct',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = PaymentTerm::query()
            ->with(['entryuser:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['code', 'name']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Payment Term List')) {
            return $file;
        }

        $data['paymentterms'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.setting.paymentterms.inc.table', $data)) {
            return $response;
        }

        $data['total'] = PaymentTerm::count();

        return view('admin.setting.paymentterms.view', $data);
    }

    public function create()
    {
        return view('admin.setting.paymentterms.create', $this->lookups());
    }

    public function store(PaymentTermRequest $request)
    {
        PaymentTerm::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Payment Term successfully added'];

        return to_route('admin.paymentterm.index')->withNotify($notify);
    }

    public function show(PaymentTerm $paymentterm)
    {
        return view('admin.setting.paymentterms.show', compact('paymentterm'));
    }

    public function edit(PaymentTerm $paymentterm)
    {
        return view('admin.setting.paymentterms.edit', array_merge(compact('paymentterm'), $this->lookups($paymentterm)));
    }

    public function update(PaymentTermRequest $request, PaymentTerm $paymentterm)
    {
        $paymentterm->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Payment Term successfully updated'];

        return to_route('admin.paymentterm.index')->withNotify($notify);
    }

    public function destroy(PaymentTerm $paymentterm)
    {
        try {
            $paymentterm->update(['deleted_id' => auth('admin')->id()]);
            $paymentterm->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Payment Term is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Payment Term deleted successfully'];

        return to_route('admin.paymentterm.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?PaymentTerm $item = null): array
    {
        return [

        ];
    }
}
