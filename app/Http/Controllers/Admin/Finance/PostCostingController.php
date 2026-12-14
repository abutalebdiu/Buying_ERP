<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Finance\PostCostingRequest;
use App\Models\Finance\PostCosting;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Post Costing — made by `php artisan erp:make-crud post_costings --module=Finance`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class PostCostingController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Order' => 'order.id',
            'Cost Head' => 'costHead.code',
            'Planned (cost sheet)' => 'planned',
            'Actual' => 'actual',
            'Currency' => 'currency.code',
            'Rate to BDT' => 'exchange_rate',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = PostCosting::query()
            ->with(['entryuser:id,name', 'order', 'costHead', 'currency'])
            ->latest();

        $this->applySearch($request, $query, []);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Post Costing List')) {
            return $file;
        }

        $data['postcostings'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.finance.postcostings.inc.table', $data)) {
            return $response;
        }

        $data['total'] = PostCosting::count();

        return view('admin.finance.postcostings.view', $data);
    }

    public function create()
    {
        return view('admin.finance.postcostings.create', $this->lookups());
    }

    public function store(PostCostingRequest $request)
    {
        PostCosting::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Post Costing successfully added'];

        return $this->backTo('admin.postcosting.index')->withNotify($notify);
    }

    public function show(PostCosting $postcosting)
    {
        $related = [];

        return view('admin.finance.postcostings.show', compact('postcosting', 'related'));
    }

    public function edit(PostCosting $postcosting)
    {
        return view('admin.finance.postcostings.edit', array_merge(compact('postcosting'), $this->lookups($postcosting)));
    }

    public function update(PostCostingRequest $request, PostCosting $postcosting)
    {
        $postcosting->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Post Costing successfully updated'];

        return $this->backTo('admin.postcosting.index')->withNotify($notify);
    }

    public function destroy(PostCosting $postcosting)
    {
        try {
            $postcosting->update(['deleted_id' => auth('admin')->id()]);
            $postcosting->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Post Costing is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Post Costing deleted successfully'];

        return $this->backTo('admin.postcosting.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?PostCosting $item = null): array
    {
        return [
            'orderOptions' => DB::table('orders')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(oid, concat(\'Order #\', id)), ifnull(concat(\' - \', (select code from users where users.id = orders.customer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'costHeadOptions' => DB::table('cost_heads')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->cost_head_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'currencyOptions' => DB::table('currencies')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->currency_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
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
