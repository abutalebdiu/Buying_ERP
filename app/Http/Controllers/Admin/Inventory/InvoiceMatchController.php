<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Inventory\InvoiceMatchRequest;
use App\Models\Inventory\InvoiceMatch;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Bill Matches — made by `php artisan erp:make-crud invoice_matches --module=Inventory`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class InvoiceMatchController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Purchase' => 'purchase.id',
            'GRN' => 'grn.code',
            'Supplier Bill No.' => 'bill_no',
            'Bill Date' => 'bill_on',
            'Bill Amount (BDT)' => 'bill_amount',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = InvoiceMatch::query()
            ->with(['entryuser:id,name', 'purchase', 'grn'])
            ->latest();

        $this->applySearch($request, $query, ['bill_no']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Bill Match List')) {
            return $file;
        }

        $data['invoicematches'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.inventory.invoicematches.inc.table', $data)) {
            return $response;
        }

        $data['total'] = InvoiceMatch::count();

        return view('admin.inventory.invoicematches.view', $data);
    }

    public function create()
    {
        return view('admin.inventory.invoicematches.create', $this->lookups());
    }

    public function store(InvoiceMatchRequest $request)
    {
        InvoiceMatch::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Bill Match successfully added'];

        return $this->backTo('admin.invoicematch.index')->withNotify($notify);
    }

    public function show(InvoiceMatch $invoicematch)
    {
        $related = [];

        return view('admin.inventory.invoicematches.show', compact('invoicematch', 'related'));
    }

    public function edit(InvoiceMatch $invoicematch)
    {
        return view('admin.inventory.invoicematches.edit', array_merge(compact('invoicematch'), $this->lookups($invoicematch)));
    }

    public function update(InvoiceMatchRequest $request, InvoiceMatch $invoicematch)
    {
        $invoicematch->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Bill Match successfully updated'];

        return $this->backTo('admin.invoicematch.index')->withNotify($notify);
    }

    public function destroy(InvoiceMatch $invoicematch)
    {
        try {
            $invoicematch->update(['deleted_id' => auth('admin')->id()]);
            $invoicematch->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Bill Match is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Bill Match deleted successfully'];

        return $this->backTo('admin.invoicematch.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?InvoiceMatch $item = null): array
    {
        return [
            'purchaseOptions' => DB::table('purchses')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->purchase_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(pid, concat(\'Purchase #\', id)), ifnull(concat(\' - \', (select code from users where users.id = purchses.supplier_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'grnOptions' => DB::table('grns')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->grn_id))
                ->orderBy('code')->get(['id', 'code'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->code]),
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
