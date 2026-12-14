<?php

namespace App\Http\Controllers\Admin\Realization;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Realization\RealizationRequest;
use App\Models\Realization\Realization;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Export Money Received — made by `php artisan erp:make-crud realizations --module=Realization`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class RealizationController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Commercial Invoice' => 'commercialInvoice.code',
            'Credited to Account' => 'account.title',
            'Value Date' => 'value_on',
            'Rate to BDT' => 'exchange_rate',
            'Money Received' => 'realized_amount',
            'Short (written off)' => 'short_amount',
            'Why Short' => 'short_reason',
            'Bank Charges' => 'bank_charges',
            'PRC No.' => 'prc_no',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Realization::query()
            ->with(['entryuser:id,name', 'commercialInvoice', 'account'])
            ->latest();

        $this->applySearch($request, $query, ['prc_no']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Export Money List')) {
            return $file;
        }

        $data['realizations'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.realization.realizations.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Realization::count();

        return view('admin.realization.realizations.view', $data);
    }

    public function create()
    {
        return view('admin.realization.realizations.create', $this->lookups());
    }

    public function store(RealizationRequest $request)
    {
        Realization::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Export Money successfully added'];

        return $this->backTo('admin.realization.index')->withNotify($notify);
    }

    public function show(Realization $realization)
    {
        $related = [
            'realization_distributions' => \App\Models\Realization\RealizationDistribution::query()->where('realization_id', $realization->id)->latest('id')->get(),
            'factory_payables' => \App\Models\Realization\FactoryPayable::query()->where('realization_id', $realization->id)->latest('id')->get(),
        ];

        return view('admin.realization.realizations.show', compact('realization', 'related'));
    }

    public function edit(Realization $realization)
    {
        return view('admin.realization.realizations.edit', array_merge(compact('realization'), $this->lookups($realization)));
    }

    public function update(RealizationRequest $request, Realization $realization)
    {
        $realization->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Export Money successfully updated'];

        return $this->backTo('admin.realization.index')->withNotify($notify);
    }

    public function destroy(Realization $realization)
    {
        try {
            $realization->update(['deleted_id' => auth('admin')->id()]);
            $realization->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Export Money is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Export Money deleted successfully'];

        return $this->backTo('admin.realization.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Realization $item = null): array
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
