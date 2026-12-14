<?php

namespace App\Http\Controllers\Admin\Sourcing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sourcing\ComparativeStatementRequest;
use App\Models\Sourcing\ComparativeStatement;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Comparative Statements — made by `php artisan erp:make-crud comparative_statements --module=Sourcing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ComparativeStatementController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'RFQ' => 'rfq.code',
            'Chosen Quote' => 'selectedQuote.id',
            'Why this factory' => 'reason',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ComparativeStatement::query()
            ->with(['entryuser:id,name', 'rfq', 'selectedQuote'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Comparative Statement List')) {
            return $file;
        }

        $data['comparativestatements'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sourcing.comparativestatements.inc.table', $data)) {
            return $response;
        }

        $data['total'] = ComparativeStatement::count();

        return view('admin.sourcing.comparativestatements.view', $data);
    }

    public function create()
    {
        return view('admin.sourcing.comparativestatements.create', $this->lookups());
    }

    public function store(ComparativeStatementRequest $request)
    {
        ComparativeStatement::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Comparative Statement successfully added'];

        return $this->backTo('admin.comparativestatement.index')->withNotify($notify);
    }

    public function show(ComparativeStatement $comparativestatement)
    {
        $related = [];

        return view('admin.sourcing.comparativestatements.show', compact('comparativestatement', 'related'));
    }

    public function edit(ComparativeStatement $comparativestatement)
    {
        return view('admin.sourcing.comparativestatements.edit', array_merge(compact('comparativestatement'), $this->lookups($comparativestatement)));
    }

    public function update(ComparativeStatementRequest $request, ComparativeStatement $comparativestatement)
    {
        $comparativestatement->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Comparative Statement successfully updated'];

        return $this->backTo('admin.comparativestatement.index')->withNotify($notify);
    }

    public function destroy(ComparativeStatement $comparativestatement)
    {
        try {
            $comparativestatement->update(['deleted_id' => auth('admin')->id()]);
            $comparativestatement->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Comparative Statement is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Comparative Statement deleted successfully'];

        return $this->backTo('admin.comparativestatement.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?ComparativeStatement $item = null): array
    {
        return [
            'rfqOptions' => DB::table('rfqs')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->rfq_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select style_no from styles where styles.id = rfqs.style_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'selectedQuoteOptions' => DB::table('rfq_quotes')
                ->orderBy('id')->get(['id', DB::raw('(concat((select code from rfqs where rfqs.id = rfq_quotes.rfq_id), \' - \', ifnull((select code from users where users.id = rfq_quotes.factory_id), \'\'), \' @ \', trim(trailing \'.\' from trim(trailing \'0\' from price)), \' \', ifnull((select code from currencies where currencies.id = rfq_quotes.currency_id), \'\'))) as label')])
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
