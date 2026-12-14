<?php

namespace App\Http\Controllers\Admin\Lc;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Lc\LcDocumentSubmissionRequest;
use App\Models\Lc\LcDocumentSubmission;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Documents to Bank — made by `php artisan erp:make-crud lc_document_submissions --module=Lc`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class LcDocumentSubmissionController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'LC' => 'lc.lc_no',
            'Commercial Invoice' => 'commercialInvoice.code',
            'Negotiating Bank Account' => 'account.title',
            'Submitted On' => 'submitted_on',
            'Bank Bill No. (FDBC)' => 'bill_no',
            'Bill Amount' => 'amount',
            'Accepted On' => 'accepted_on',
            'Maturity Date' => 'maturity_on',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = LcDocumentSubmission::query()
            ->with(['entryuser:id,name', 'lc', 'commercialInvoice', 'account'])
            ->latest();

        $this->applySearch($request, $query, ['bill_no']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Documents to Bank List')) {
            return $file;
        }

        $data['lcdocumentsubmissions'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.lc.lcdocumentsubmissions.inc.table', $data)) {
            return $response;
        }

        $data['total'] = LcDocumentSubmission::count();

        return view('admin.lc.lcdocumentsubmissions.view', $data);
    }

    public function create()
    {
        return view('admin.lc.lcdocumentsubmissions.create', $this->lookups());
    }

    public function store(LcDocumentSubmissionRequest $request)
    {
        LcDocumentSubmission::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Documents to Bank successfully added'];

        return $this->backTo('admin.lcdocumentsubmission.index')->withNotify($notify);
    }

    public function show(LcDocumentSubmission $lcdocumentsubmission)
    {
        $related = [
            'discrepancies' => \App\Models\Lc\Discrepancy::query()->where('lc_document_submission_id', $lcdocumentsubmission->id)->latest('id')->get(),
        ];

        return view('admin.lc.lcdocumentsubmissions.show', compact('lcdocumentsubmission', 'related'));
    }

    public function edit(LcDocumentSubmission $lcdocumentsubmission)
    {
        return view('admin.lc.lcdocumentsubmissions.edit', array_merge(compact('lcdocumentsubmission'), $this->lookups($lcdocumentsubmission)));
    }

    public function update(LcDocumentSubmissionRequest $request, LcDocumentSubmission $lcdocumentsubmission)
    {
        $lcdocumentsubmission->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Documents to Bank successfully updated'];

        return $this->backTo('admin.lcdocumentsubmission.index')->withNotify($notify);
    }

    public function destroy(LcDocumentSubmission $lcdocumentsubmission)
    {
        try {
            $lcdocumentsubmission->update(['deleted_id' => auth('admin')->id()]);
            $lcdocumentsubmission->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Documents to Bank is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Documents to Bank deleted successfully'];

        return $this->backTo('admin.lcdocumentsubmission.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?LcDocumentSubmission $item = null): array
    {
        return [
            'lcOptions' => DB::table('lcs')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->lc_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(lc_no, ifnull(concat(\' - \', (select code from users where users.id = lcs.buyer_id)), \'\'), if(is_own = 1, \'\', \' (factory)\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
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
