<?php

namespace App\Http\Controllers\Admin\Order\Requisition;

use App\Lib\DocumentSearch;
use App\Lib\DocumentTerms;
use App\Models\Requisition;
use App\Models\RequisitionDetail;
use App\Models\HR\Employee;
use App\Models\Product\Product;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class RequisitionController extends Controller
{
    use \App\Traits\AjaxTable;

    use \App\Traits\ApprovesSubmissions;

    /** Approve an employee-submitted requisition. */
    public function approve(Requisition $requisition)
    {
        return $this->approveSubmission($requisition, 'admin.requisition.index', 'requisition');
    }

    /** Send an employee submission back with a reason. */
    public function reject(Request $request, Requisition $requisition)
    {
        return $this->rejectSubmission($request, $requisition, 'admin.requisition.index', 'requisition', 'media');
    }


    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'        => null,
            'RUID'      => 'ruid',
            'Date'      => 'date',
            'Employee'  => 'employee.name',
            'Issued'    => fn ($r) => 0 + $r->requisitiondetail_sum_qty,
            'Sold'      => fn ($r) => $r->isClosed() ? 0 + $r->sold_sum : '',
            'Returned'  => fn ($r) => $r->isClosed() ? 0 + $r->returned_sum : '',
            'Return'    => fn ($r) => $r->isClosed() ? 'Closed' : 'Pending',
            'Entry By'  => 'entryuser.name',
            'Status'    => 'status',
        ];
    }

    public function index(Request $request)
    {
        return $this->listing($request, false);
    }

    /** Everything issued and not yet brought back, however old. */
    public function pendingReturn(Request $request)
    {
        return $this->listing($request, true);
    }

    private function listing(Request $request, bool $awaitingReturn)
    {
        // requisitiondetail was summed per row; aliased so the partial and the
        // export read the same eager value.
        $query = Requisition::query()
            ->with(['employee:id,name', 'entryuser:id,name'])
            ->withSum('requisitiondetail as requisitiondetail_sum_qty', 'qty')
            ->withSum('requisitiondetail as sold_sum', 'sold_qty')
            ->withSum('requisitiondetail as returned_sum', 'returned_qty')
            ->latest('date')->latest('id');

        // ?approval_status=Pending is the employee-submission review queue.
        if ($request->approval_status) {
            $query->where('approval_status', $request->approval_status);
        }

        if ($awaitingReturn) {
            $query->awaitingReturn();
        } elseif (!$request->approval_status) {
            // The day-to-day list: today and yesterday unless a date is chosen.
            $this->defaultToRecentDays($request);
        }

        if ($request->employee_id) {
            $query->where('employee_id', $request->employee_id);
        }

        $this->applySearch($request, $query, ['ruid', 'employee.name']);
        $this->applyDateRange($request, $query, 'date');

        $title = $awaitingReturn ? 'Pending Return' : 'Requisition List';

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), $title)) {
            return $file;
        }

        $ids = (clone $query)->reorder()->select('requisitions.id');

        $data['totals'] = RequisitionDetail::whereIn('requisition_id', $ids)
            ->selectRaw('COALESCE(SUM(qty), 0) AS issued, COALESCE(SUM(sold_qty), 0) AS sold, COALESCE(SUM(returned_qty), 0) AS returned')
            ->first();
        $data['orders'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.orders.requisitions.inc.table', $data)) {
            return $response;
        }

        $data['awaitingReturn']  = $awaitingReturn;
        $data['listTitle']       = $title;
        $data['employees']       = Employee::orderBy('name')->get(['id', 'name']);
        $data['approval_status'] = $request->approval_status;
        $data['pendingCount']    = Requisition::where('approval_status', 'Pending')->count();

        return view('admin.orders.requisitions.view', $data);
    }

    private function defaultToRecentDays(Request $request): void
    {
        if (!$request->filled('start_date') && !$request->filled('end_date')) {
            // Merged, so the date boxes show the window that is being applied.
            $request->merge(['start_date' => Requisition::defaultFrom(), 'end_date' => now()->toDateString()]);
        }
    }

    /** Sold and returned quantities, totalled per employee and product. */
    public function salesReport(Request $request)
    {
        $this->defaultToRecentDays($request);

        $query = RequisitionDetail::query()
            ->join('requisitions', 'requisitions.id', '=', 'requisition_details.requisition_id')
            ->where('requisitions.approval_status', 'Approved')
            ->selectRaw(
                'requisitions.employee_id, requisition_details.product_id,'
                .' SUM(requisition_details.qty) AS issued,'
                .' COALESCE(SUM(requisition_details.sold_qty), 0) AS sold,'
                .' COALESCE(SUM(requisition_details.returned_qty), 0) AS returned,'
                .' SUM(CASE WHEN requisitions.closed_at IS NULL THEN requisition_details.qty ELSE 0 END) AS outstanding'
            )
            ->groupBy('requisitions.employee_id', 'requisition_details.product_id')
            ->orderBy('requisitions.employee_id')->orderBy('requisition_details.product_id');

        if ($request->employee_id) {
            $query->where('requisitions.employee_id', $request->employee_id);
        }

        $this->applyDateRange($request, $query, 'requisitions.date');

        $totals = (clone $query)->reorder()->get();

        // The ids are looked up once for the whole result, not per row.
        $employeeNames = Employee::whereIn('id', $totals->pluck('employee_id'))->pluck('name', 'id');
        $productNames  = Product::whereIn('id', $totals->pluck('product_id'))->pluck('name', 'id');

        $columns = [
            'SL'          => null,
            'Employee'    => fn ($r) => $employeeNames[$r->employee_id ?? ''] ?? '',
            'Product'     => fn ($r) => $productNames[$r->product_id ?? ''] ?? '',
            'Issued'      => fn ($r) => 0 + $r->issued,
            'Sold'        => fn ($r) => 0 + $r->sold,
            'Returned'    => fn ($r) => 0 + $r->returned,
            'Not Returned Yet' => fn ($r) => 0 + $r->outstanding,
        ];

        if ($file = $this->exportResponse($request, clone $query, $columns, 'Sale and Return Report')) {
            return $file;
        }

        $data = [
            'rows'          => $this->paginateFor($request, $query),
            'employeeNames' => $employeeNames,
            'productNames'  => $productNames,
            'totals'        => [
                'issued'      => $totals->sum('issued'),
                'sold'        => $totals->sum('sold'),
                'returned'    => $totals->sum('returned'),
                'outstanding' => $totals->sum('outstanding'),
            ],
        ];

        if ($response = $this->ajaxTable($request, 'admin.orders.requisitions.inc.report_table', $data)) {
            return $response;
        }

        $data['employees'] = Employee::orderBy('name')->get(['id', 'name']);

        return view('admin.orders.requisitions.report', $data);
    }

    /** The evening entry: how much of each item came back. */
    public function returnForm(Requisition $requisition)
    {
        if ($requisition->approval_status !== 'Approved') {
            return to_route('admin.requisition.show', $requisition->id)
                ->withNotify([['error', 'Approve the requisition before recording a return.']]);
        }

        $requisition->load('requisitiondetail.product', 'employee');

        return view('admin.orders.requisitions.return', compact('requisition'));
    }

    /** `returned` is keyed by requisition_details.id; sold is what did not come back. */
    public function saveReturn(Request $request, Requisition $requisition)
    {
        if ($requisition->approval_status !== 'Approved') {
            return back()->withNotify([['error', 'Approve the requisition before recording a return.']]);
        }

        $request->validate([
            'returned'    => 'required|array',
            'returned.*'  => 'nullable|numeric|min:0',
            'return_note' => 'nullable|string|max:1000',
        ], [], ['returned.*' => 'returned quantity']);

        DB::transaction(function () use ($request, $requisition) {
            foreach ($requisition->requisitiondetail()->with('product')->get() as $line) {
                $value = $request->input("returned.{$line->id}");
                $name  = $line->product?->name ?? 'Item';

                // Blank is not zero: a missed box would record everything as sold.
                if ($value === null || $value === '') {
                    throw ValidationException::withMessages([
                        "returned.{$line->id}" => "{$name}: enter the returned quantity (0 if nothing came back).",
                    ]);
                }

                $returned = round((float) $value, 3);

                if ($returned > (float) $line->qty) {
                    throw ValidationException::withMessages([
                        "returned.{$line->id}" => "{$name}: only " . (float) $line->qty . ' was taken.',
                    ]);
                }

                $line->update([
                    'returned_qty' => $returned,
                    'sold_qty'     => round((float) $line->qty - $returned, 3),
                ]);
            }

            $requisition->update([
                'closed_at'   => $requisition->closed_at ?? now(),
                'closed_id'   => auth('admin')->id(),
                'return_note' => $request->return_note,
            ]);
        });

        return to_route('admin.requisition.show', $requisition->id)
            ->withNotify([['success', 'Return recorded successfully']]);
    }

    /** Clears a return that was entered by mistake, so the requisition can be corrected. */
    public function reopen(Requisition $requisition)
    {
        DB::transaction(function () use ($requisition) {
            $requisition->requisitiondetail()->update(['returned_qty' => null, 'sold_qty' => null]);
            $requisition->update(['closed_at' => null, 'closed_id' => null, 'return_note' => null]);
        });

        return to_route('admin.requisition.show', $requisition->id)
            ->withNotify([['success', 'Return cleared. The requisition is open again.']]);
    }

    public function create()
    {
        return view('admin.orders.requisitions.form', ['requisition' => new Requisition()]);
    }

    public function searchProduct(Request $request)
    {
        return DocumentSearch::products($request);
    }

    public function searchEmployee(Request $request)
    {
        return DocumentSearch::employees($request);
    }

    public function store(Request $request)
    {
        $this->validateForm($request);

        $requisition = DB::transaction(function () use ($request) {
            $requisition = $this->save(new Requisition(['status' => 'Active', 'entry_id' => auth('admin')->id()]), $request);

            $requisition->ruid = 'RUID000' . $requisition->id;
            $requisition->save();

            return $requisition;
        });

        return to_route('admin.requisition.show', $requisition->id)
            ->withNotify([['success', 'Requisition created successfully']]);
    }

    public function show(Requisition $requisition)
    {
        $requisition->load('requisitiondetail.product', 'employee', 'entryuser');

        return view('admin.orders.requisitions.show', compact('requisition'));
    }

    public function edit(Requisition $requisition)
    {
        if ($requisition->isClosed()) {
            return $this->refuseClosed($requisition);
        }

        $requisition->load('requisitiondetail.product', 'employee');

        return view('admin.orders.requisitions.form', compact('requisition'));
    }

    public function update(Request $request, Requisition $requisition)
    {
        if ($requisition->isClosed()) {
            return $this->refuseClosed($requisition);
        }

        $this->validateForm($request);

        DB::transaction(function () use ($request, $requisition) {
            $requisition->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            $this->save($requisition, $request);
        });

        return to_route('admin.requisition.show', $requisition->id)
            ->withNotify([['success', 'Requisition updated successfully']]);
    }

    private function validateForm(Request $request): void
    {
        $request->validate([
            'employee_id'        => 'required|exists:employees,id',
            'date'               => 'required|date',
            'media'              => 'nullable|string|max:255',
            'note'               => 'nullable|string|max:2000',
            'items'              => 'required|array|min:1|max:150',
            'items.*.product_id' => 'required|distinct|exists:products,id',
            'items.*.qty'        => 'required|numeric|gt:0|max:9999999',
            'items.*.note'       => 'nullable|string|max:500',
        ] + DocumentTerms::rules(), [], [
            'employee_id'        => 'employee',
            'items'              => 'product list',
            'items.*.product_id' => 'product',
            'items.*.qty'        => 'quantity',
            'items.*.note'       => 'item note',
            'terms.*.body'       => 'term text',
        ]);
    }

    private function save(Requisition $requisition, Request $request): Requisition
    {
        $existing = $requisition->exists ? $requisition->requisitiondetail()->get()->keyBy('product_id') : collect();

        $requisition->fill([
            'date'        => $request->date,
            'employee_id' => $request->employee_id,
            'media'       => $request->media,
            'note'        => $request->note,
            'terms'       => DocumentTerms::fromInput($request->input('terms')),
            'total_qty'   => collect($request->items)->sum('qty'),
        ])->save();

        $kept = [];

        foreach ($request->items as $item) {
            $line = $existing->get($item['product_id'])
                ?? $requisition->requisitiondetail()->make(['entry_id' => auth('admin')->id()]);

            $line->fill([
                'product_id' => $item['product_id'],
                'qty'        => $item['qty'],
                'note'       => $item['note'] ?? null,
            ]);

            if ($line->exists) {
                $line->fill(['edit_id' => auth('admin')->id(), 'edit_at' => now()]);
            }

            $line->save();
            $kept[] = $line->id;
        }

        $requisition->requisitiondetail()->whereNotIn('id', $kept)->delete();

        return $requisition;
    }


    /** Changing what was taken would falsify what was recorded as sold. */
    private function refuseClosed(Requisition $requisition)
    {
        return to_route('admin.requisition.show', $requisition->id)
            ->withNotify([['error', 'The return is already recorded. Reopen the requisition first.']]);
    }

    public function destroy(Requisition $requisition)
    {
        if ($requisition->isClosed()) {
            return $this->refuseClosed($requisition);
        }

        DB::transaction(function () use ($requisition) {
            $requisition->requisitiondetail()->delete();
            $requisition->delete();
        });

        return to_route('admin.requisition.index')
            ->withNotify([['success', 'Requisition deleted successfully']]);
    }

    public function printinvoice($id)
    {
        $data['requisition'] = Requisition::with('requisitiondetail.product', 'employee')->findOrFail($id);
        $pdf = Pdf::loadView('admin.orders.requisitions.invoice_v2', $data);

        return $pdf->stream(($data['requisition']->ruid ?: 'requisition') . '.pdf');
    }
}
