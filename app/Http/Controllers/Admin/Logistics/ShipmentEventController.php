<?php

namespace App\Http\Controllers\Admin\Logistics;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Logistics\ShipmentEventRequest;
use App\Models\Logistics\ShipmentEvent;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Tracking Events — made by `php artisan erp:make-crud shipment_events --module=Logistics`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ShipmentEventController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Shipment' => 'shipment.code',
            'Event' => 'event',
            'Date & Time' => 'happened_at',
            'Place' => 'location',
            'Note' => 'note',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = ShipmentEvent::query()
            ->with(['entryuser:id,name', 'shipment'])
            ->latest();

        $this->applySearch($request, $query, ['location', 'note']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Tracking Event List')) {
            return $file;
        }

        $data['shipmentevents'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.logistics.shipmentevents.inc.table', $data)) {
            return $response;
        }

        $data['total'] = ShipmentEvent::count();

        return view('admin.logistics.shipmentevents.view', $data);
    }

    public function create()
    {
        return view('admin.logistics.shipmentevents.create', $this->lookups());
    }

    public function store(ShipmentEventRequest $request)
    {
        ShipmentEvent::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Tracking Event successfully added'];

        return $this->backTo('admin.shipmentevent.index')->withNotify($notify);
    }

    public function show(ShipmentEvent $shipmentevent)
    {
        $related = [];

        return view('admin.logistics.shipmentevents.show', compact('shipmentevent', 'related'));
    }

    public function edit(ShipmentEvent $shipmentevent)
    {
        return view('admin.logistics.shipmentevents.edit', array_merge(compact('shipmentevent'), $this->lookups($shipmentevent)));
    }

    public function update(ShipmentEventRequest $request, ShipmentEvent $shipmentevent)
    {
        $shipmentevent->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Tracking Event successfully updated'];

        return $this->backTo('admin.shipmentevent.index')->withNotify($notify);
    }

    public function destroy(ShipmentEvent $shipmentevent)
    {
        try {
            $shipmentevent->update(['deleted_id' => auth('admin')->id()]);
            $shipmentevent->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Tracking Event is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Tracking Event deleted successfully'];

        return $this->backTo('admin.shipmentevent.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?ShipmentEvent $item = null): array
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
