<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\PostingRuleRequest;
use App\Models\Finance\PostingRule;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Posting Rules — made by `php artisan erp:make-crud posting_rules --module=Finance`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class PostingRuleController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Event' => 'event',
            'Business Model' => 'business_model',
            'Money Path' => 'money_path',
            'Debit Ledger (blank: from the record)' => 'debitLedger.code',
            'Credit Ledger (blank: from the record)' => 'creditLedger.code',
            'Description' => 'description',
            'Rule Is On' => 'is_active',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = PostingRule::query()
            ->with(['entryuser:id,name', 'debitLedger', 'creditLedger'])
            ->latest();

        $this->applySearch($request, $query, ['description']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Posting Rule List')) {
            return $file;
        }

        $data['postingrules'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.finance.postingrules.inc.table', $data)) {
            return $response;
        }

        $data['total'] = PostingRule::count();

        return view('admin.finance.postingrules.view', $data);
    }

    public function create()
    {
        return view('admin.finance.postingrules.create', $this->lookups());
    }

    public function store(PostingRuleRequest $request)
    {
        PostingRule::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Posting Rule successfully added'];

        return $this->backTo('admin.postingrule.index')->withNotify($notify);
    }

    public function show(PostingRule $postingrule)
    {
        $related = [];

        return view('admin.finance.postingrules.show', compact('postingrule', 'related'));
    }

    public function edit(PostingRule $postingrule)
    {
        return view('admin.finance.postingrules.edit', array_merge(compact('postingrule'), $this->lookups($postingrule)));
    }

    public function update(PostingRuleRequest $request, PostingRule $postingrule)
    {
        $postingrule->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Posting Rule successfully updated'];

        return $this->backTo('admin.postingrule.index')->withNotify($notify);
    }

    public function destroy(PostingRule $postingrule)
    {
        try {
            $postingrule->update(['deleted_id' => auth('admin')->id()]);
            $postingrule->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Posting Rule is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Posting Rule deleted successfully'];

        return $this->backTo('admin.postingrule.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?PostingRule $item = null): array
    {
        return [
            'debitLedgerOptions' => DB::table('ledger_accounts')
                ->whereIn('is_group', [0])
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->debit_ledger_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, \' \', name)) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'creditLedgerOptions' => DB::table('ledger_accounts')
                ->whereIn('is_group', [0])
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->credit_ledger_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, \' \', name)) as label')])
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
