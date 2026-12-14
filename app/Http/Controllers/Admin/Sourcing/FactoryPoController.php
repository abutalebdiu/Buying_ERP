<?php

namespace App\Http\Controllers\Admin\Sourcing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Sourcing\FactoryPoRequest;
use App\Models\Sourcing\FactoryPo;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Factory POs — made by `php artisan erp:make-crud factory_pos --module=Sourcing`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class FactoryPoController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'PO No.' => 'code',
            'Order' => 'order.id',
            'Factory' => 'factory.code',
            'PO Date' => 'po_date',
            'Currency' => 'currency.code',
            'Exchange Rate' => 'exchange_rate',
            'Ex-Factory By' => 'ship_on',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = FactoryPo::query()
            ->with(['entryuser:id,name', 'order', 'factory', 'currency'])
            ->latest();

        $this->applySearch($request, $query, ['code']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Factory PO List')) {
            return $file;
        }

        $data['factorypos'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.sourcing.factorypos.inc.table', $data)) {
            return $response;
        }

        $data['total'] = FactoryPo::count();

        return view('admin.sourcing.factorypos.view', $data);
    }

    public function create()
    {
        return view('admin.sourcing.factorypos.create', $this->lookups());
    }

    public function store(FactoryPoRequest $request)
    {
        FactoryPo::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Factory PO successfully added'];

        return $this->backTo('admin.factorypo.index')->withNotify($notify);
    }

    public function show(FactoryPo $factorypo)
    {
        $related = [
            'factory_po_lines' => \App\Models\Sourcing\FactoryPoLine::query()->where('factory_po_id', $factorypo->id)->latest('id')->get(),
        ];

        return view('admin.sourcing.factorypos.show', compact('factorypo', 'related'));
    }

    public function edit(FactoryPo $factorypo)
    {
        return view('admin.sourcing.factorypos.edit', array_merge(compact('factorypo'), $this->lookups($factorypo)));
    }

    public function update(FactoryPoRequest $request, FactoryPo $factorypo)
    {
        $factorypo->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Factory PO successfully updated'];

        return $this->backTo('admin.factorypo.index')->withNotify($notify);
    }

    public function destroy(FactoryPo $factorypo)
    {
        try {
            $factorypo->update(['deleted_id' => auth('admin')->id()]);
            $factorypo->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Factory PO is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Factory PO deleted successfully'];

        return $this->backTo('admin.factorypo.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?FactoryPo $item = null): array
    {
        return [
            'orderOptions' => DB::table('orders')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->order_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(ifnull(oid, concat(\'Order #\', id)), ifnull(concat(\' - \', (select code from users where users.id = orders.customer_id)), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
            'factoryOptions' => DB::table('users')
                ->whereIn('type', ['factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->factory_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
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
