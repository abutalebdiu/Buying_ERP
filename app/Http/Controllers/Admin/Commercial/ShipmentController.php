<?php

namespace App\Http\Controllers\Admin\Commercial;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Commercial\ShipmentRequest;
use App\Models\Commercial\Shipment;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Shipments — made by `php artisan erp:make-crud shipments --module=Commercial`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class ShipmentController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Buyer' => 'buyer.code',
            'Factory' => 'factory.code',
            'Model' => 'business_model',
            'Ship Mode' => 'ship_mode',
            'Incoterm' => 'incoterm.code',
            'Port of Loading' => 'loadingPort.code',
            'Port of Discharge' => 'dischargePort.code',
            'Final Destination' => 'destination',
            'Forwarder' => 'forwarder.code',
            'Vessel / Flight' => 'vessel',
            'Voyage' => 'voyage',
            'Ex-Factory' => 'ex_factory_on',
            'ETD' => 'etd',
            'ETA' => 'eta',
            'B/L or AWB No.' => 'bl_no',
            'B/L or AWB Date' => 'bl_date',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Shipment::query()
            ->with(['entryuser:id,name', 'buyer', 'factory', 'incoterm', 'loadingPort', 'dischargePort', 'forwarder'])
            ->latest();

        $this->applySearch($request, $query, ['destination', 'vessel', 'voyage', 'bl_no']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Shipment List')) {
            return $file;
        }

        $data['shipments'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.commercial.shipments.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Shipment::count();

        return view('admin.commercial.shipments.view', $data);
    }

    public function create()
    {
        return view('admin.commercial.shipments.create', $this->lookups());
    }

    public function store(ShipmentRequest $request)
    {
        Shipment::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Shipment successfully added'];

        return $this->backTo('admin.shipment.index')->withNotify($notify);
    }

    public function show(Shipment $shipment)
    {
        $related = [
            'shipment_lines' => \App\Models\Commercial\ShipmentLine::query()->where('shipment_id', $shipment->id)->latest('id')->get(),
            'commercial_invoices' => \App\Models\Commercial\CommercialInvoice::query()->where('shipment_id', $shipment->id)->latest('id')->get(),
            'packing_lists' => \App\Models\Commercial\PackingList::query()->where('shipment_id', $shipment->id)->latest('id')->get(),
            'doc_checklists' => \App\Models\Commercial\DocChecklist::query()->where('shipment_id', $shipment->id)->latest('id')->get(),
            'coo_records' => \App\Models\Commercial\CooRecord::query()->where('shipment_id', $shipment->id)->latest('id')->get(),
            'shipping_instructions' => \App\Models\Commercial\ShippingInstruction::query()->where('shipment_id', $shipment->id)->latest('id')->get(),
            'exp_forms' => \App\Models\Commercial\ExpForm::query()->where('shipment_id', $shipment->id)->latest('id')->get(),
            'export_declarations' => \App\Models\Commercial\ExportDeclaration::query()->where('shipment_id', $shipment->id)->latest('id')->get(),
            'bookings' => \App\Models\Logistics\Booking::query()->where('shipment_id', $shipment->id)->latest('id')->get(),
            'containers' => \App\Models\Logistics\Container::query()->where('shipment_id', $shipment->id)->latest('id')->get(),
            'shipment_events' => \App\Models\Logistics\ShipmentEvent::query()->where('shipment_id', $shipment->id)->latest('id')->get(),
            'freight_bills' => \App\Models\Logistics\FreightBill::query()->where('shipment_id', $shipment->id)->latest('id')->get(),
        ];

        return view('admin.commercial.shipments.show', compact('shipment', 'related'));
    }

    public function edit(Shipment $shipment)
    {
        return view('admin.commercial.shipments.edit', array_merge(compact('shipment'), $this->lookups($shipment)));
    }

    public function update(ShipmentRequest $request, Shipment $shipment)
    {
        $shipment->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Shipment successfully updated'];

        return $this->backTo('admin.shipment.index')->withNotify($notify);
    }

    public function destroy(Shipment $shipment)
    {
        try {
            $shipment->update(['deleted_id' => auth('admin')->id()]);
            $shipment->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Shipment is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Shipment deleted successfully'];

        return $this->backTo('admin.shipment.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Shipment $item = null): array
    {
        return [
            'buyerOptions' => DB::table('users')
                ->whereIn('type', ['buyer', 'customer'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->buyer_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'factoryOptions' => DB::table('users')
                ->whereIn('type', ['factory'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->factory_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
            'incotermOptions' => DB::table('incoterms')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->incoterm_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'loadingPortOptions' => DB::table('ports')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->loading_port_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'dischargePortOptions' => DB::table('ports')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->discharge_port_id))
                ->orderBy('code')->get(['id', 'code', 'name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->name])->filter()->implode(' - ')]),
            'forwarderOptions' => DB::table('users')
                ->whereIn('type', ['forwarder'])
                ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->forwarder_id))
                ->orderBy('code')->get(['id', 'code', 'company_name'])
                ->mapWithKeys(fn ($r) => [$r->id => collect([$r->code, $r->company_name])->filter()->implode(' - ')]),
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
