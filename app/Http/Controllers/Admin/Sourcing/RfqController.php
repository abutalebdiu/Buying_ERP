<?php

namespace App\Http\Controllers\Admin\Sourcing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sourcing\RfqRequest;
use App\Models\Sourcing\Rfq;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * RFQs — made by `php artisan erp:make-crud rfqs --module=Sourcing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class RfqController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'RFQ No.' => 'code',
            'Style' => 'style.style_no',
            'Order' => 'order.id',
            'Qty' => 'qty',
            'Quotes Due On' => 'due_on',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Rfq::query()
            ->with(['entryuser:id,name', 'style', 'order'])
            ->latest();

        $this->applySearch($request, $query, ['code']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'RFQ List')) {
            return $file;
        }

        $data['rfqs'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sourcing.rfqs.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Rfq::count();

        return view('admin.sourcing.rfqs.view', $data);
    }

    public function create()
    {
        return view('admin.sourcing.rfqs.create', $this->lookups());
    }

    public function store(RfqRequest $request)
    {
        Rfq::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'RFQ successfully added'];

        return $this->backTo('admin.rfq.index')->withNotify($notify);
    }

    public function show(Rfq $rfq)
    {
        $related = [
            'rfq_quotes' => \App\Models\Sourcing\RfqQuote::query()->where('rfq_id', $rfq->id)->latest('id')->get(),
            'comparative_statements' => \App\Models\Sourcing\ComparativeStatement::query()->where('rfq_id', $rfq->id)->latest('id')->get(),
        ];

        return view('admin.sourcing.rfqs.show', compact('rfq', 'related'));
    }

    public function edit(Rfq $rfq)
    {
        return view('admin.sourcing.rfqs.edit', array_merge(compact('rfq'), $this->lookups($rfq)));
    }

    public function update(RfqRequest $request, Rfq $rfq)
    {
        $rfq->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'RFQ successfully updated'];

        return $this->backTo('admin.rfq.index')->withNotify($notify);
    }

    public function destroy(Rfq $rfq)
    {
        try {
            $rfq->update(['deleted_id' => auth('admin')->id()]);
            $rfq->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This RFQ is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'RFQ deleted successfully'];

        return $this->backTo('admin.rfq.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Rfq $item = null): array
    {
        return [
            'styleOptions' => DB::table('styles')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->style_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(style_no, ifnull(concat(\' - \', (select code from users where users.id = styles.buyer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'orderOptions' => DB::table('orders')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(oid, concat(\'Order #\', id)), ifnull(concat(\' - \', (select code from users where users.id = orders.customer_id)), \'\'))) as label')])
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
