<?php

namespace App\Http\Controllers\Admin\Service;

use App\Models\User;
use App\Models\Setting\Year;
use Illuminate\Http\Request;
use App\Models\Setting\Month;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Controllers\Controller;
use App\Lib\DocumentTotals;
use App\Lib\ServiceSummary;
use App\Models\Service\ServiceInvoice;
use App\Models\Service\ServiceInvoicePayment;


class ServiceInvoiceController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;

    use \App\Traits\ApprovesSubmissions;

    /**
     * Approve an employee-submitted service bill. The bill stays 'Generated'
     * and unpaid — taking payment is still a separate admin action.
     */
    /**
     * Look at an employee's bill before approving it.
     *
     * Approving is what makes it real — it reaches the books, the customer's
     * service due and the collection screens — so the approver sees the money
     * and can correct the tax before that happens, rather than approving
     * blind and editing afterwards.
     */
    public function review(ServiceInvoice $serviceinvoice)
    {
        return view('admin.services.invoices.review', [
            'invoice' => $serviceinvoice->load('customer', 'employee'),
            'summary' => ServiceSummary::of($serviceinvoice),
        ]);
    }

    public function approve(Request $request, ServiceInvoice $serviceinvoice)
    {
        // The approver may correct the charge or the tax on the way through.
        if ($request->filled('amount')) {
            if ($serviceinvoice->approval_status !== 'Pending') {
                return back()->withNotify([['error', 'Only a pending bill can be changed here.']]);
            }

            $request->validate([
                'amount'        => 'required|numeric|gt:0',
                'date'          => ['required', 'date', new \App\Rules\OpenFinancialYear],
                'discount_type' => 'nullable|in:Fixed,Percentage',
                'discount'      => 'nullable|numeric|min:0',
                'vat_type'      => 'nullable|in:Fixed,Percentage',
                'vat'           => 'nullable|numeric|min:0',
                'ait_type'      => 'nullable|in:Fixed,Percentage',
                'ait'           => 'nullable|numeric|min:0',
            ]);

            $totals = DocumentTotals::calculate((float) $request->amount, $request->all());

            $serviceinvoice->forceFill($totals + [
                'amount'  => $totals['sub_total'],
                'date'    => $request->date,
                'edit_id' => auth('admin')->id(),
                'edit_at' => now(),
            ])->save();
        }

        return $this->approveSubmission($serviceinvoice->fresh(), 'admin.serviceinvoice.index', 'service bill');
    }

    /** Send an employee submission back with a reason. */
    public function reject(Request $request, ServiceInvoice $serviceinvoice)
    {
        return $this->rejectSubmission($request, $serviceinvoice, 'admin.serviceinvoice.index', 'service bill', 'note');
    }


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'            => null,
            'Invoice No'    => 'invoice_no',
            'Customer Name' => 'customer.name',
            'Month'         => 'month.name',
            'Year'          => 'year.name',
            'Note'          => 'note',
            'Service charge' => fn ($i) => number_format(((float) $i->sub_total ?: (float) $i->amount), 2),
            'AIT'            => fn ($i) => number_format((float) $i->ait_amount, 2),
            'VAT'            => fn ($i) => number_format((float) $i->vat_amount, 2),
            'Billed'         => fn ($i) => number_format($i->billed(), 2),
            'Collected'      => fn ($i) => number_format((float) $i->paid_amount + (float) $i->less_amount, 2),
            'Due'            => fn ($i) => number_format((float) $i->service_due, 2),
            'Approval'       => fn ($i) => $i->approval_status ?: 'Approved',
            'Status'         => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ServiceInvoice::query()
            ->with(['customer:id,name', 'month:id,name', 'year:id,name', 'employee:id,name'])
            ->latest();

        $this->applySearch($request, $query, ['invoice_no', 'note', 'customer.name']);
        // A bill has its own date since Step 1 of the service plan.
        $this->applyDateRange($request, $query, 'date');

        // The review screen links here with ?approval_status=Pending.
        if (in_array($request->approval_status, ['Pending', 'Approved', 'Rejected'], true)) {
            $query->where('approval_status', $request->approval_status);
        }

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Service Invoice List')) {
            return $file;
        }

        $data['totalAmount'] = (float) (clone $query)->reorder()
            ->selectRaw('COALESCE(SUM(' . ServiceInvoice::billedExpression() . '), 0) AS total')->value('total');
        $data['totalDue']    = (clone $query)->reorder()->sum('service_due');
        $data['waiting']     = ServiceInvoice::where('approval_status', 'Pending')->count();
        $data['invoices']    = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.services.invoices.inc.table', $data)) {
            return $response;
        }

        return view('admin.services.invoices.view', $data);
    }


    public function create(Request $request)
    {
        // A one-call job can be billed to any customer, not only a subscriber;
        // only the monthly run is limited to contracts.
        $data['customers'] = User::where('type', 'customer')
            ->when($request->type !== 'onecall', fn ($q) => $q->where('subscribe', 'Yes'))
            ->orderBy('name')
            ->get(['id', 'name', 'company_name', 'amount', 'service_vat', 'service_ait']);
        $data['months'] = Month::get();
        $data['years'] = Year::latest()->get();
        if ($request->type == "onecall") {
            return view('admin.services.invoices.create_oncall', $data);
        } else {
            return view('admin.services.invoices.create', $data);
        }
    }

    public function store(Request $request)
    {
        if ($request->type === 'One Call') {
            $data = $this->oneCall($request);

            $invoice = ServiceInvoice::create($data + ['status' => 'Generated', 'type' => 'One Call', 'entry_id' => auth('admin')->id()]);
            $invoice->update(['invoice_no' => 'SI0' . $invoice->id]);

            return to_route('admin.serviceinvoice.index')->withNotify([['success', 'Service Invoice successfully Added']]);
        }

        $request->validate([
            'month_id'    => 'required|exists:months,id',
            'year_id'     => 'required|exists:years,id',
            'term'        => 'required|in:Monthly,Yearly',
            'customer_id' => 'nullable|exists:users,id',
        ], [], ['month_id' => 'month', 'year_id' => 'year']);

        $customers = User::query()
            ->when($request->customer_id, fn ($q) => $q->where('id', $request->customer_id))
            ->where('term', $request->term)
            ->where('status', '1')->where('subscribe', 'Yes')->where('type', 'customer')->get();

        [$made, $already, $noAmount] = [0, 0, 0];

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $customers, &$made, &$already, &$noAmount) {
            foreach ($customers as $customer) {
                // One bill per customer per month, however often the button is pressed.
                $exists = ServiceInvoice::where('customer_id', $customer->id)->where('month_id', $request->month_id)
                    ->where('year_id', $request->year_id)->where('status', '!=', 'Deleted')
                    ->where('approval_status', '!=', 'Rejected')->exists();

                if ($exists) { $already++; continue; }
                if ((float) $customer->amount <= 0) { $noAmount++; continue; }

                // Dated to the last day of the month it bills, which is the
                // column ProfitLoss and the journal both read — so a bill
                // raised late still lands in the month it belongs to.
                $invoice = ServiceInvoice::create([
                    'customer_id' => $customer->id,
                    'month_id'    => $request->month_id,
                    'year_id'     => $request->year_id,
                    'date'        => \App\Lib\DocumentJournal::monthEnd($request->month_id, $request->year_id),
                    'amount'      => $customer->amount,
                    'status'      => 'Generated',
                    'note'        => 'Yearly Service Contract',
                    'type'        => 'Monthy',
                    'entry_id'    => auth('admin')->id(),
                ] + $this->monthlyTotals($customer));
                $invoice->update(['invoice_no' => 'SI0' . $invoice->id]);
                $made++;
            }
        });

        $message = "{$made} service bill(s) created"
            . ($already ? ", {$already} already billed for that month" : '')
            . ($noAmount ? ", {$noAmount} with no service amount" : '');

        return to_route('admin.serviceinvoice.index')->withNotify([[$made ? 'success' : 'info', $message]]);
    }

    public function show(ServiceInvoice $serviceinvoice)
    {
        return view('admin.services.invoices.show', compact('serviceinvoice'));
    }

    public function edit(ServiceInvoice $serviceinvoice)
    {
        $data['customers'] = User::where('type', 'customer')->where('status', '1')->where('subscribe', 'Yes')->get();
        $data['months'] = Month::get();
        $data['years'] = Year::get();

        if ($serviceinvoice->type == "One Call") {
            return view('admin.services.invoices.edit_oncall', compact('serviceinvoice'), $data);
        } else {
            return view('admin.services.invoices.edit', compact('serviceinvoice'), $data);
        }
    }

    public function update(Request $request, ServiceInvoice $serviceinvoice)
    {
        if ($serviceinvoice->type === 'One Call') {
            // The edit form does not post the customer.
            $request->mergeIfMissing(['customer_id' => $serviceinvoice->customer_id]);
            $data = $this->oneCall($request);
        } else {
            $data = $request->validate([
                'customer_id' => 'sometimes|required|exists:users,id',
                'month_id'    => 'required|exists:months,id',
                'year_id'     => 'required|exists:years,id',
                'amount'      => 'sometimes|required|numeric|gt:0',
                'note'        => 'nullable|string|max:500',
            ]);

            $duplicate = ServiceInvoice::where('id', '!=', $serviceinvoice->id)
                ->where('customer_id', $data['customer_id'] ?? $serviceinvoice->customer_id)
                ->where('month_id', $data['month_id'])->where('year_id', $data['year_id'])
                ->where('status', '!=', 'Deleted')->where('approval_status', '!=', 'Rejected')->exists();

            if ($duplicate) {
                throw \Illuminate\Validation\ValidationException::withMessages(['month_id' => 'This customer already has a bill for that month.']);
            }
        }

        $paid = $serviceinvoice->paidAmount();

        if ($paid > 0 && isset($data['customer_id']) && (int) $data['customer_id'] !== (int) $serviceinvoice->customer_id) {
            throw \Illuminate\Validation\ValidationException::withMessages(['customer_id' => 'This bill has payments, so the customer cannot be changed.']);
        }

        if (isset($data['amount']) && $data['amount'] < $paid - 0.009) {
            throw \Illuminate\Validation\ValidationException::withMessages(['amount' => number_format($paid, 2) . ' is already paid. The bill cannot be less than that.']);
        }

        $serviceinvoice->update($data + ['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
        $serviceinvoice->refreshStatus();

        return to_route('admin.serviceinvoice.index')->withNotify([['success', 'Service Invoice successfully Updated']]);
    }

    public function destroy(ServiceInvoice $serviceinvoice)
    {
        if ($serviceinvoice->serviceinvoicepayment()->exists()) {
            return back()->withNotify([['error', 'This bill has payments. Delete the payments first.']]);
        }

        $serviceinvoice->delete();

        return back()->withNotify([['success', 'Service Invoice deleted successfully']]);
    }


    public function printinvoice(Request $request, $id)
    {

        $data['serviceinvoice'] = ServiceInvoice::findOrFail($id);

        // The invoice's own type decides the template, never the query string (FUN-04).
        if($data['serviceinvoice']->type === 'One Call')
        {
            $pdf = Pdf::loadView('admin.services.invoices.invoice_onecall_pdf', $data);
        }
        else{
            $pdf = Pdf::loadView('admin.services.invoices.invoice_pdf', $data);
        }


        return $pdf->stream('services_invoice_' . Date('d-m-Y') . '.pdf');

        //  return view('admin.services.invoices.invoice_pdf');
    }

    /**
     * A one-call bill, with the tax block a sales order has.
     *
     * The arithmetic comes from `App\Lib\DocumentTotals`, the same class the
     * sales documents use, so a percentage VAT means the same thing on both
     * screens and neither can drift from the other.
     */
    private function oneCall(Request $request): array
    {
        $input = $request->validate([
            'customer_id'   => 'required|exists:users,id',
            'date'          => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'amount'        => 'required|numeric|gt:0|max:999999999',
            'discount_type' => 'nullable|in:Fixed,Percentage',
            'discount'      => 'nullable|numeric|min:0',
            'vat_type'      => 'nullable|in:Fixed,Percentage',
            'vat'           => 'nullable|numeric|min:0',
            'ait_type'      => 'nullable|in:Fixed,Percentage',
            'ait'           => 'nullable|numeric|min:0',
            'note'          => 'nullable|string|max:500',
        ], [], ['customer_id' => 'customer']);

        $totals = DocumentTotals::calculate((float) $input['amount'], $request->all());

        return [
            'customer_id' => $input['customer_id'],
            'date'        => $input['date'],
            'note'        => $input['note'] ?? null,
            // `amount` goes on meaning the service charge before tax.
            'amount'      => $totals['sub_total'],
        ] + $totals;
    }

    /**
     * The money columns for a monthly bill.
     *
     * A contract bill carries the customer's agreed VAT and AIT percentages,
     * so the monthly run produces the same bill the one-call screen would.
     */
    private function monthlyTotals(User $customer): array
    {
        return DocumentTotals::calculate((float) $customer->amount, [
            'vat_type' => 'Percentage', 'vat' => (float) ($customer->service_vat ?? 0),
            'ait_type' => 'Percentage', 'ait' => (float) ($customer->service_ait ?? 0),
        ]);
    }
}
