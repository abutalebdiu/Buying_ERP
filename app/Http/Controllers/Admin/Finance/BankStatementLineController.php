<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\BankStatementLineRequest;
use App\Models\Finance\BankStatementLine;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Bank Statement Lines — made by `php artisan erp:make-crud bank_statement_lines --module=Finance`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class BankStatementLineController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Reconciliation' => 'bankReconciliation.id',
            'Date' => 'line_on',
            'Narration' => 'description',
            'Money Out' => 'debit',
            'Money In' => 'credit',
        ];
    }

    public function index(Request $request)
    {
        $query = BankStatementLine::query()
            ->with(['bankReconciliation'])
            ->latest();

        $this->applySearch($request, $query, ['description']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Bank Statement Line List')) {
            return $file;
        }

        $data['bankstatementlines'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.finance.bankstatementlines.inc.table', $data)) {
            return $response;
        }

        $data['total'] = BankStatementLine::count();

        return view('admin.finance.bankstatementlines.view', $data);
    }

    public function create()
    {
        return view('admin.finance.bankstatementlines.create', $this->lookups());
    }

    public function store(BankStatementLineRequest $request)
    {
        BankStatementLine::create(array_merge($request->validated(), []));

        $notify[] = ['success', 'Bank Statement Line successfully added'];

        return $this->backTo('admin.bankstatementline.index')->withNotify($notify);
    }

    public function show(BankStatementLine $bankstatementline)
    {
        $related = [];

        return view('admin.finance.bankstatementlines.show', compact('bankstatementline', 'related'));
    }

    public function edit(BankStatementLine $bankstatementline)
    {
        return view('admin.finance.bankstatementlines.edit', array_merge(compact('bankstatementline'), $this->lookups($bankstatementline)));
    }

    public function update(BankStatementLineRequest $request, BankStatementLine $bankstatementline)
    {
        $bankstatementline->update(array_merge($request->validated(), []));

        $notify[] = ['success', 'Bank Statement Line successfully updated'];

        return $this->backTo('admin.bankstatementline.index')->withNotify($notify);
    }

    public function destroy(BankStatementLine $bankstatementline)
    {
        try {
            $bankstatementline->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Bank Statement Line is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Bank Statement Line deleted successfully'];

        return $this->backTo('admin.bankstatementline.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?BankStatementLine $item = null): array
    {
        return [
            'bankReconciliationOptions' => DB::table('bank_reconciliations')
                ->whereNull('deleted_at')
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull((select title from accounts where accounts.id = bank_reconciliations.account_id), \'\'), \' - \', date_format(statement_date, \'%d %b %Y\'))) as label')])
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
