<?php

namespace App\Http\Controllers\Admin\Order\Quotation;

use App\Http\Requests\SalesDocumentRequest;
use App\Lib\DocumentSearch;
use App\Lib\DocumentTerms;
use App\Lib\DocumentTotals;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Order\Quotation;
use App\Models\Product\Product;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Controllers\Controller;

class QuotationController extends Controller
{
    use \App\Traits\FiltersRequestInput;

    use \App\Traits\AjaxTable;


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'           => null,
            'QID'          => 'qid',
            'Date'         => 'date',
            'Customer'     => fn ($q) => $q->customer?->company_name ?: $q->customer?->name,
            'Total QTY'    => fn ($q) => 0 + $q->quotationdetail_sum_qty,
            'Sub Total'    => fn ($q) => number_format($q->sub_total, 2),
            'Discount'     => fn ($q) => number_format($q->discount, 2),
            'VAT'          => fn ($q) => number_format($q->vat, 2),
            'Total Amount' => fn ($q) => number_format($q->totalamount, 2),
            'Previous Due' => fn ($q) => $q->previous_due === null ? '' : number_format($q->previous_due, 2),
            'Total Due'    => fn ($q) => $q->total_due === null ? '' : number_format($q->total_due, 2),
            'Entry By'     => 'entryuser.name',
            'Status'       => 'status',
        ];
    }

    /**
     * Header text => column, for the headers whose cell is a plain column the export map does not name
     * (money held in a closure there). Click-to-sort reads this beside exportColumns(); see App\Lib\ListSort.
     */
    protected function sortableColumns(): array
    {
        return [
            'Customer' => 'customer.company_name',
            'Sub Total' => 'sub_total',
            'Discount' => 'discount',
            'VAT' => 'vat',
            'Total Amount' => 'totalamount',
            'Previous Due' => 'previous_due',
            'Total Due' => 'total_due',
        ];
    }

    public function index(Request $request)
    {
        // The row renders a qty sum over quotationdetail plus three belongsTo
        // lookups; loading them per row costs a query each.
        $query = Quotation::query()
            ->with(['customer:id,name,company_name', 'entryuser:id,name', 'employee:id,name'])
            ->withSum('quotationdetail as quotationdetail_sum_qty', 'qty')
            ->withCount('orders')
            ->latest();

        // ?approval_status=Pending is the employee-submission review queue.
        if ($request->approval_status) {
            $query->where('approval_status', $request->approval_status);
        }

        $this->applySearch($request, $query, ['qid', 'media', 'customer.name', 'customer.company_name']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Quotation List')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('totalamount');
        $data['orders']      = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.orders.quotations.inc.table', $data)) {
            return $response;
        }

        $data['approval_status'] = $request->approval_status;
        $data['pendingCount']    = Quotation::where('approval_status', 'Pending')->count();

        return view('admin.orders.quotations.view', $data);
    }


    /**
     * Approve an employee-submitted quotation.
     *
     * Until this runs the quotation is Pending: it is excluded from the reports
     * and cannot be converted, and the employee who submitted it can still edit
     * or withdraw it. Afterwards it behaves exactly like an admin-created one
     * and the submitter can no longer touch it.
     */
    public function approve(Request $request, Quotation $quotation)
    {
        if ($quotation->approval_status !== 'Pending') {
            return back()->withNotify([['error', 'Only pending quotations can be approved.']]);
        }

        $quotation->approval_status = 'Approved';
        $quotation->approved_id     = auth('admin')->id();
        $quotation->approved_at     = now();
        $quotation->save();

        return to_route('admin.quotation.index', ['approval_status' => 'Pending'])
            ->withNotify([['success', 'Quotation approved successfully']]);
    }

    /**
     * Send a submission back with a reason instead of approving it.
     */
    public function reject(Request $request, Quotation $quotation)
    {
        $request->validate(['reject_reason' => 'nullable|string|max:255']);

        if ($quotation->approval_status !== 'Pending') {
            return back()->withNotify([['error', 'Only pending quotations can be rejected.']]);
        }

        $quotation->approval_status = 'Rejected';
        $quotation->approved_id     = auth('admin')->id();
        $quotation->approved_at     = now();

        if ($request->filled('reject_reason')) {
            $quotation->media = trim(($quotation->media ? $quotation->media . ' | ' : '') . 'Rejected: ' . $request->reject_reason);
        }

        $quotation->save();

        return to_route('admin.quotation.index', ['approval_status' => 'Pending'])
            ->withNotify([['success', 'Quotation rejected']]);
    }

    public function create()
    {
        return view('admin.orders.quotations.form', ['quotation' => new Quotation()]);
    }

    public function searchProduct(Request $request)
    {
        return DocumentSearch::products($request);
    }

    public function searchCustomer(Request $request)
    {
        return DocumentSearch::customers($request, withDue: true);
    }

    public function store(SalesDocumentRequest $request)
    {
        $quotation = DB::transaction(function () use ($request) {
            $quotation = $this->save(new Quotation(['status' => 'Active', 'entry_id' => auth('admin')->id()]), $request);

            $quotation->qid = 'QT000' . $quotation->id;
            $quotation->save();

            return $quotation;
        });

        return to_route('admin.quotation.show', $quotation->id)
            ->withNotify([['success', 'Quotation created successfully']]);
    }

    public function show(Quotation $quotation)
    {
        $quotation->load('quotationdetail.product', 'customer', 'entryuser', 'employee', 'orders');

        // For the screen only; it is not part of the printed quotation.
        $customerDue = $quotation->customer
            ? round((float) $quotation->customer->receivable($quotation->customer_id), 2)
            : null;

        return view('admin.orders.quotations.show', compact('quotation', 'customerDue'));
    }

    /** SAL-08: an order has been raised from it, so what was quoted is now a record. */
    private function refusalWhenOrdered(Quotation $quotation): ?\Illuminate\Http\RedirectResponse
    {
        if (!$quotation->orders()->exists()) {
            return null;
        }

        return to_route('admin.quotation.show', $quotation->id)->withNotify([[
            'error', 'A sale order was created from this quotation, so it can no longer be edited. Raise a new quotation instead.',
        ]]);
    }

    public function edit(Quotation $quotation)
    {
        if ($refusal = $this->refusalWhenOrdered($quotation)) {
            return $refusal;
        }

        $quotation->load('quotationdetail.product', 'customer');

        return view('admin.orders.quotations.form', compact('quotation'));
    }

    public function update(SalesDocumentRequest $request, Quotation $quotation)
    {
        if ($refusal = $this->refusalWhenOrdered($quotation)) {
            return $refusal;
        }

        DB::transaction(function () use ($request, $quotation) {
            $quotation->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            $this->save($quotation, $request);
        });

        return to_route('admin.quotation.show', $quotation->id)
            ->withNotify([['success', 'Quotation updated successfully']]);
    }

    /** Writes the header and its lines. All money is recalculated here. */
    private function save(Quotation $quotation, SalesDocumentRequest $request): Quotation
    {
        $items    = $request->validated('items');
        $existing = $quotation->exists ? $quotation->quotationdetail()->get()->keyBy('product_id') : collect();
        $products = Product::whereIn('id', array_column($items, 'product_id'))->get()->keyBy('id');
        $subTotal = collect($items)->sum(fn ($i) => DocumentTotals::line($i['price'], $i['qty']));

        // Recorded when first raised, and again only if the customer is changed.
        if (!$quotation->exists || (int) $quotation->customer_id !== (int) $request->customer_id) {
            $customer = \App\Models\User::findOrFail($request->customer_id);
            $quotation->previous_due = round((float) $customer->receivable($customer->id), 2);
        }

        $quotation->fill(DocumentTotals::calculate($subTotal, $request->all()) + [
            'date'        => $request->date,
            'customer_id' => $request->customer_id,
            'media'       => $request->media,
            'note'        => $request->note,
            'terms'       => DocumentTerms::fromInput($request->input('terms')),
        ])->save();

        $kept = [];

        foreach ($items as $item) {
            $line = $existing->get($item['product_id'])
                ?? $quotation->quotationdetail()->make(['entry_id' => auth('admin')->id()]);

            $line->fill([
                'product_id'     => $item['product_id'],
                // The cost quoted against stays as it was; only new lines take today's.
                'purchase_price' => $line->exists ? $line->purchase_price : (float) $products[$item['product_id'] ?? '']->purchase_price,
                'qty'            => $item['qty'],
                'price'          => $item['price'],
                'amount'         => DocumentTotals::line($item['price'], $item['qty']),
                'note'           => $item['note'] ?? null,
            ]);

            if ($line->exists) {
                $line->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            }

            $line->save();
            $kept[] = $line->id;
        }

        $quotation->quotationdetail()->whereNotIn('id', $kept)->delete();

        return $quotation;
    }


    public function destroy(Quotation $quotation)
    {
        DB::transaction(function () use ($quotation) {
            $quotation->quotationdetail()->delete();
            $quotation->delete();
        });

        return to_route('admin.quotation.index')
            ->withNotify([['success', 'Quotation deleted successfully']]);
    }


    public function printinvoice($id)
    {
        $data['quotation'] = Quotation::with('quotationdetail.product', 'customer')->findOrFail($id);

        $pdf = Pdf::loadView('admin.orders.quotations.invoice_v2', $data);

        return $pdf->stream(($data['quotation']->qid ?: 'quotation') . '.pdf');
    }
}
