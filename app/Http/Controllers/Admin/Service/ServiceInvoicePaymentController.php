<?php

namespace App\Http\Controllers\Admin\Service;

use App\Http\Controllers\Controller;
use App\Lib\Funds;
use App\Lib\ServiceBalance;
use App\Lib\ServiceSummary;
use App\Models\Service\ServiceInvoice;
use App\Models\Service\ServiceInvoicePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Collecting a service bill — Step 2 of docs/service-and-banking-plan.md.
 *
 * The same four ways a sales order is received: the full bill, or with the
 * customer withholding VAT, AIT, or both and handing over the challans. What
 * is withheld settles the bill just as cash does, so the customer does not
 * stay in debt for tax they have already paid the government on your behalf.
 *
 * Service money settles `1125 Service Bills Receivable`, never the goods
 * receivable — which is why the deductions use their own direction. See
 * `App\Models\Account\TaxDeduction::MODULE_IDS`.
 */
class ServiceInvoicePaymentController extends Controller
{
    use \App\Traits\FiltersRequestInput;
    use \App\Traits\AjaxTable;
    use \App\Traits\SyncsLedger;
    use \App\Traits\RecordsTaxDeduction;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'             => null,
            'Customer'       => fn ($p) => $p->customer?->company_name ?: $p->customer?->name,
            'Service Bill'   => 'serviceinvoice.invoice_no',
            'Note'           => 'serviceinvoice.note',
            'Payment Method' => 'paymentmethod.name',
            'Account'        => 'account.title',
            'Cash'           => fn ($p) => number_format($p->amount, 2),
            'Deducted'       => fn ($p) => number_format($p->less_amount, 2),
            'Total'          => fn ($p) => number_format($p->total_amount, 2),
            'Date'           => 'date',
            'Status'         => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ServiceInvoicePayment::query()
            ->with(['customer:id,name,company_name', 'serviceinvoice:id,invoice_no,note,month_id,year_id',
                'serviceinvoice.month:id,name', 'serviceinvoice.year:id,name',
                'paymentmethod:id,name', 'account:id,title'])
            ->latest();

        $this->applySearch($request, $query, ['tnx_no', 'note', 'customer.name', 'paymentmethod.name', 'account.title']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Service Invoice Payment List')) {
            return $file;
        }

        $data['totalAmount']   = (clone $query)->reorder()->sum('amount');
        $data['totalDeducted'] = (clone $query)->reorder()->sum('less_amount');
        $data['payments']      = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.services.payments.inc.table', $data)) {
            return $response;
        }

        return view('admin.services.payments.view', $data);
    }

    public function create()
    {
        return view('admin.services.payments.create', ['invoices' => $this->openInvoices()]);
    }

    /**
     * The proper receive screen, opened from a bill.
     *
     * Everything about that one bill in one place: what it was made of, what
     * has been collected, and the four buttons for what the customer is
     * actually handing over.
     */
    public function receive(Request $request)
    {
        $request->validate(['service_invoice_id' => 'required|exists:service_invoices,id']);

        $invoice = ServiceInvoice::with(ServiceSummary::WITH)->findOrFail($request->service_invoice_id);

        if ($invoice->approval_status !== 'Approved') {
            return back()->withNotify([['error', 'This bill has not been approved yet.']]);
        }

        return view('admin.services.payments.receive', [
            'invoice'   => $invoice,
            'summary'   => ServiceSummary::of($invoice),
            'scenarios' => ServiceSummary::scenarios($invoice),
        ]);
    }

    public function store(Request $request)
    {
        $payment = $this->save(new ServiceInvoicePayment(['entry_id' => auth('admin')->id(), 'status' => 'Paid']), $request);

        return $this->done($request, $payment, 'Payment received');
    }

    public function show(ServiceInvoicePayment $serviceinvoicepayment)
    {
        return view('admin.services.payments.show', ['payment' => $serviceinvoicepayment]);
    }

    public function edit(ServiceInvoicePayment $serviceinvoicepayment)
    {
        return view('admin.services.payments.edit', [
            'payment'  => $serviceinvoicepayment,
            'invoices' => $this->openInvoices($serviceinvoicepayment),
        ]);
    }

    public function update(Request $request, ServiceInvoicePayment $serviceinvoicepayment)
    {
        $serviceinvoicepayment->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
        $payment = $this->save($serviceinvoicepayment, $request);

        return $this->done($request, $payment, 'Payment updated');
    }

    public function destroy(ServiceInvoicePayment $serviceinvoicepayment)
    {
        $invoiceId = $serviceinvoicepayment->service_invoice_id;

        DB::transaction(function () use ($serviceinvoicepayment, $invoiceId) {
            $this->clearTaxDeductions('service_invoice_payments', $serviceinvoicepayment->id);
            $serviceinvoicepayment->delete();

            if ($invoice = ServiceInvoice::find($invoiceId)) {
                ServiceBalance::refresh($invoice);
            }
        });

        return back()->withNotify([['success', 'Service payment deleted']]);
    }

    // ------------------------------------------------------------------

    private function save(ServiceInvoicePayment $payment, Request $request): ServiceInvoicePayment
    {
        $cashGiven = round((float) $request->input('amount', 0), 2);

        $request->validate([
            'service_invoice_id' => 'required|exists:service_invoices,id',
            'amount'             => 'nullable|numeric|min:0',
            'date'               => ['required', 'date', new \App\Rules\OpenFinancialYear],
            'note'               => 'nullable|string|max:1000',
        ] + $this->deductionRules()
          + ($cashGiven > 0 ? Funds::rules($request) : []),
            [], Funds::names() + ['service_invoice_id' => 'service bill']);

        return DB::transaction(function () use ($payment, $request, $cashGiven) {
            $invoice = ServiceInvoice::lockForUpdate()->findOrFail($request->service_invoice_id);

            if ($invoice->approval_status !== 'Approved') {
                throw ValidationException::withMessages(['service_invoice_id' => 'This bill is not approved yet.']);
            }

            $parts = $this->deductionParts($request);

            // Never withhold more tax than the bill actually carries.
            $alreadyCut = ServiceInvoicePayment::where('service_invoice_id', $invoice->id)
                ->when($payment->exists, fn ($q) => $q->where('id', '!=', $payment->id))
                ->selectRaw('COALESCE(SUM(vat_deducted_amount),0) v, COALESCE(SUM(ait_deducted_amount),0) a')->first();

            $tooMuch = $this->deductionExceedsDocument($request,
                round((float) $invoice->vat_amount - (float) $alreadyCut->v, 2),
                round((float) $invoice->ait_amount - (float) $alreadyCut->a, 2));

            if ($tooMuch) {
                throw ValidationException::withMessages(['vat_deducted_amount' => $tooMuch]);
            }

            $settling = round($cashGiven + $parts['less'], 2);

            if ($settling <= 0) {
                throw ValidationException::withMessages(['amount' => 'Enter what the customer is paying.']);
            }

            // What is left on the bill, ignoring this payment's own old figures.
            $settledElsewhere = ServiceInvoicePayment::where('service_invoice_id', $invoice->id)
                ->when($payment->exists, fn ($q) => $q->where('id', '!=', $payment->id))
                ->selectRaw('COALESCE(SUM(amount + less_amount), 0) AS total')->value('total');

            $due = round($invoice->billed() - (float) $settledElsewhere, 2);

            if ($settling > $due + 0.009) {
                throw ValidationException::withMessages([
                    'amount' => 'Only ' . number_format(max(0, $due), 2) . ' is left on this bill.',
                ]);
            }

            $previous = $payment->service_invoice_id;

            $payment->fill($this->deductionColumns($request) + [
                'service_invoice_id' => $invoice->id,
                'customer_id'        => $invoice->customer_id,
                'amount'             => $cashGiven,
                'total_amount'       => $settling,
                'date'               => $request->date,
                'year'               => date('Y', strtotime($request->date)),
                'payment_method_id'  => $cashGiven > 0 ? $request->payment_method_id : null,
                'account_id'         => $cashGiven > 0 ? $request->account_id : null,
                'note'               => $request->note,
            ])->save();

            if (!$payment->tnx_no) {
                $payment->tnx_no = 'SP000' . $payment->id;
                $payment->save();
            }

            // The challans, against the service holding accounts.
            $this->syncTaxDeductions($request, 'service', 'service_invoice_payments',
                $payment->id, $invoice->id, $invoice->customer_id, $request->date);

            ServiceBalance::refresh($invoice);

            if ($previous && (int) $previous !== (int) $invoice->id) {
                if ($old = ServiceInvoice::find($previous)) {
                    ServiceBalance::refresh($old);
                }
            }

            return $payment;
        });
    }

    private function deductionRules(): array
    {
        return [
            'vat_deducted_amount' => 'nullable|numeric|min:0',
            'ait_deducted_amount' => 'nullable|numeric|min:0',
            'other_less_amount'   => 'nullable|numeric|min:0',
            'vat_challan_no'      => 'nullable|string|max:60',
            'ait_challan_no'      => 'nullable|string|max:60',
        ];
    }

    private function done(Request $request, ServiceInvoicePayment $payment, string $message)
    {
        $notify = [['success', $message . ' — ' . number_format($payment->total_amount, 2)]];

        // Back to the bill when that is where the person came from.
        return $request->filled('from_bill')
            ? to_route('admin.serviceinvoice.show', $payment->service_invoice_id)->withNotify($notify)
            : to_route('admin.serviceinvoicepayment.index')->withNotify($notify);
    }

    /** Approved bills with something left, plus the one being edited. */
    private function openInvoices(?ServiceInvoicePayment $editing = null)
    {
        return ServiceInvoice::with('customer:id,name,company_name')
            ->where('approval_status', 'Approved')->where('status', '!=', 'Deleted')->latest()->get()
            ->each(function ($invoice) use ($editing) {
                $settled = ServiceInvoicePayment::where('service_invoice_id', $invoice->id)
                    ->when($editing, fn ($q) => $q->where('id', '!=', $editing->id))
                    ->selectRaw('COALESCE(SUM(amount + less_amount), 0) AS total')->value('total');

                $invoice->left = round($invoice->billed() - (float) $settled, 2);
            })
            ->filter(fn ($i) => $i->left > 0.009 || $i->id === $editing?->service_invoice_id)
            ->values();
    }
}
