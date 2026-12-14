<?php

namespace App\Http\Controllers\Admin\Commercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Commercial\ExpFormRequest;
use App\Models\Commercial\ExpForm;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * EXP Forms — made by `php artisan erp:make-crud exp_forms --module=Commercial`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ExpFormController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'EXP No.' => 'exp_no',
            'Shipment' => 'shipment.code',
            'Commercial Invoice' => 'commercialInvoice.code',
            'AD Bank Account' => 'account.title',
            'Issued On' => 'issued_on',
            'Submitted to Bank On' => 'submitted_on',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ExpForm::query()
            ->with(['entryuser:id,name', 'shipment', 'commercialInvoice', 'account'])
            ->latest();

        $this->applySearch($request, $query, ['exp_no']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'EXP Form List')) {
            return $file;
        }

        $data['expforms'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.commercial.expforms.inc.table', $data)) {
            return $response;
        }

        $data['total'] = ExpForm::count();

        return view('admin.commercial.expforms.view', $data);
    }

    public function create()
    {
        return view('admin.commercial.expforms.create', $this->lookups());
    }

    public function store(ExpFormRequest $request)
    {
        ExpForm::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'EXP Form successfully added'];

        return $this->backTo('admin.expform.index')->withNotify($notify);
    }

    public function show(ExpForm $expform)
    {
        $related = [];

        return view('admin.commercial.expforms.show', compact('expform', 'related'));
    }

    public function edit(ExpForm $expform)
    {
        return view('admin.commercial.expforms.edit', array_merge(compact('expform'), $this->lookups($expform)));
    }

    public function update(ExpFormRequest $request, ExpForm $expform)
    {
        $expform->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'EXP Form successfully updated'];

        return $this->backTo('admin.expform.index')->withNotify($notify);
    }

    public function destroy(ExpForm $expform)
    {
        try {
            $expform->update(['deleted_id' => auth('admin')->id()]);
            $expform->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This EXP Form is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'EXP Form deleted successfully'];

        return $this->backTo('admin.expform.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?ExpForm $item = null): array
    {
        return [
            'shipmentOptions' => DB::table('shipments')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->shipment_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = shipments.buyer_id)), \'\'), ifnull(concat(\' (\', bl_no, \')\'), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'commercialInvoiceOptions' => DB::table('commercial_invoices')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->commercial_invoice_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from shipments where shipments.id = commercial_invoices.shipment_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'accountOptions' => DB::table('accounts')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->account_id))
                ->orderBy('title')->get(['id', 'title'])
                ->mapWithKeys(fn ($r) => [$r->id => $r->title]),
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
