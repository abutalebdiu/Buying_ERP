<?php

namespace App\Http\Controllers\Admin\Logistics;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Logistics\ContainerRequest;
use App\Models\Logistics\Container;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Containers — made by `php artisan erp:make-crud containers --module=Logistics`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ContainerController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Shipment' => 'shipment.code',
            'Container No.' => 'container_no',
            'Seal No.' => 'seal_no',
            'Size' => 'size',
            'Loaded Volume (CBM)' => 'cbm',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Container::query()
            ->with(['entryuser:id,name', 'shipment'])
            ->latest();

        $this->applySearch($request, $query, ['container_no', 'seal_no']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Container List')) {
            return $file;
        }

        $data['containers'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.logistics.containers.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Container::count();

        return view('admin.logistics.containers.view', $data);
    }

    public function create()
    {
        return view('admin.logistics.containers.create', $this->lookups());
    }

    public function store(ContainerRequest $request)
    {
        Container::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Container successfully added'];

        return $this->backTo('admin.container.index')->withNotify($notify);
    }

    public function show(Container $container)
    {
        $related = [];

        return view('admin.logistics.containers.show', compact('container', 'related'));
    }

    public function edit(Container $container)
    {
        return view('admin.logistics.containers.edit', array_merge(compact('container'), $this->lookups($container)));
    }

    public function update(ContainerRequest $request, Container $container)
    {
        $container->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Container successfully updated'];

        return $this->backTo('admin.container.index')->withNotify($notify);
    }

    public function destroy(Container $container)
    {
        try {
            $container->update(['deleted_id' => auth('admin')->id()]);
            $container->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Container is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Container deleted successfully'];

        return $this->backTo('admin.container.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Container $item = null): array
    {
        return [
            'shipmentOptions' => DB::table('shipments')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->shipment_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = shipments.buyer_id)), \'\'), ifnull(concat(\' (\', bl_no, \')\'), \'\'))) as label')])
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
