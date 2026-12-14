<?php

namespace App\Http\Controllers\Admin\Realization;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Realization\BillSubmissionRequest;
use App\Models\Realization\BillSubmission;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Bills for Collection — made by `php artisan erp:make-crud bill_submissions --module=Realization`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class BillSubmissionController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Commercial Invoice' => 'commercialInvoice.code',
            'Collecting Bank Account' => 'account.title',
            'Payment Terms' => 'payment_mode',
            'D/A Tenor (days)' => 'tenor_days',
            'Sent to Bank On' => 'submitted_on',
            'Bill Amount' => 'amount',
            'Bank Bill No.' => 'bank_ref',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = BillSubmission::query()
            ->with(['entryuser:id,name', 'commercialInvoice', 'account'])
            ->latest();

        $this->applySearch($request, $query, ['bank_ref']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Bill for Collection List')) {
            return $file;
        }

        $data['billsubmissions'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.realization.billsubmissions.inc.table', $data)) {
            return $response;
        }

        $data['total'] = BillSubmission::count();

        return view('admin.realization.billsubmissions.view', $data);
    }

    public function create()
    {
        return view('admin.realization.billsubmissions.create', $this->lookups());
    }

    public function store(BillSubmissionRequest $request)
    {
        BillSubmission::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Bill for Collection successfully added'];

        return $this->backTo('admin.billsubmission.index')->withNotify($notify);
    }

    public function show(BillSubmission $billsubmission)
    {
        $related = [];

        return view('admin.realization.billsubmissions.show', compact('billsubmission', 'related'));
    }

    public function edit(BillSubmission $billsubmission)
    {
        return view('admin.realization.billsubmissions.edit', array_merge(compact('billsubmission'), $this->lookups($billsubmission)));
    }

    public function update(BillSubmissionRequest $request, BillSubmission $billsubmission)
    {
        $billsubmission->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Bill for Collection successfully updated'];

        return $this->backTo('admin.billsubmission.index')->withNotify($notify);
    }

    public function destroy(BillSubmission $billsubmission)
    {
        try {
            $billsubmission->update(['deleted_id' => auth('admin')->id()]);
            $billsubmission->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Bill for Collection is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Bill for Collection deleted successfully'];

        return $this->backTo('admin.billsubmission.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?BillSubmission $item = null): array
    {
        return [
            'commercialInvoiceOptions' => DB::table('commercial_invoices')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->commercial_invoice_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from shipments where shipments.id = commercial_invoices.shipment_id)), \'\'))) as label')])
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
