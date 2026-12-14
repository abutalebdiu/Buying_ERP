<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Service\ServiceInvoice;
use App\Models\User;
use App\Traits\AjaxTable;
use App\Traits\EmployeeSubmits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Employee panel — service bills.
 *
 * Only the "One Call" shape is offered: one customer, one amount, one note.
 * The admin controller's other branch bulk-generates monthly invoices for every
 * subscriber, which is a scheduled admin job, not something an individual
 * submits.
 *
 * ⚠️ Like the expense claim, this creates the document only. `status` stays
 * 'Generated' and no ServiceInvoicePayment is written, so nothing here touches
 * `Account::balance()` — receivables and payments remain admin actions taken
 * after approval.
 */
class ServiceInvoiceController extends Controller
{
    use AjaxTable, EmployeeSubmits;

    protected string $model = ServiceInvoice::class;

    public function index(Request $request)
    {
        $query = $this->ownQuery()->with('customer')->latest();

        if ($request->approval_status) {
            $query->where('approval_status', $request->approval_status);
        }

        $data['invoices']  = $this->paginateFor($request, $query);
        $data['pageTitle'] = 'My Service Bills';

        if ($response = $this->ajaxTable($request, 'employee.serviceinvoices.inc.table', $data)) {
            return $response;
        }

        return view('employee.serviceinvoices.index', $data);
    }

    public function create()
    {
        return view('employee.serviceinvoices.create', [
            'pageTitle' => 'New Service Bill',
            // The contract rates come along so the employee can see what the
            // customer will actually be billed, without being able to set them.
            'customers' => User::where('type', 'customer')->orderBy('name')
                ->get(['id', 'name', 'company_name', 'service_vat', 'service_ait']),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:users,id',
            'date'        => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'amount'      => 'required|numeric|gt:0',
            'note'        => 'required|string|max:500',
        ], [], ['note' => 'what the job was']);

        try {
            DB::beginTransaction();

            // VAT and AIT come from the customer's contract, not from the
            // employee — they are raising a charge, not setting tax policy.
            // The approver can change them before approving.
            $customer = User::findOrFail($request->customer_id);

            $totals = \App\Lib\DocumentTotals::calculate((float) $request->amount, [
                'vat_type' => 'Percentage', 'vat' => (float) ($customer->service_vat ?? 0),
                'ait_type' => 'Percentage', 'ait' => (float) ($customer->service_ait ?? 0),
            ]);

            $invoice = ServiceInvoice::create(array_merge([
                'customer_id' => $request->customer_id,
                'date'        => $request->date,
                'amount'      => $totals['sub_total'],
                'type'        => 'One Call',
                'note'        => $request->note,

                // Document only — unpaid, and no payment row is created here.
                // It reaches the books only once an admin approves it.
                'status'      => 'Generated',
            ], $totals, $this->submissionAttributes()));

            $invoice->invoice_no = 'SI0' . $invoice->id;
            $invoice->save();

            DB::commit();

            return to_route('employee.serviceinvoice.index')
                ->withNotify([['success', 'Service bill submitted. It is now waiting for approval.']]);
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()
                ->withNotify([['error', 'Could not submit the service bill: ' . $e->getMessage()]]);
        }
    }

    public function show($id)
    {
        return view('employee.serviceinvoices.show', [
            'pageTitle' => 'Service Bill',
            'invoice'   => $this->ownRecord($id)->load('customer', 'payments'),
        ]);
    }

    public function destroy($id)
    {
        $invoice = $this->ownRecord($id);

        if (! $this->isEditable($invoice)) {
            return back()->withNotify([['error', 'This service bill has already been reviewed and can no longer be removed.']]);
        }

        $invoice->delete();

        return back()->withNotify([['success', 'Service bill withdrawn.']]);
    }
}
