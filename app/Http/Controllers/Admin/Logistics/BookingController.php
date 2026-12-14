<?php

namespace App\Http\Controllers\Admin\Logistics;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Logistics\BookingRequest;
use App\Models\Logistics\Booking;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Bookings — made by `php artisan erp:make-crud bookings --module=Logistics`.
 * Safe to edit: the generator only rewrites this file when run with --force.
 */
class BookingController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL' => null,
            'Shipment' => 'shipment.code',
            'Forwarder' => 'forwarder.code',
            'Booking No.' => 'booking_no',
            'Booked On' => 'booked_on',
            'Cargo Cut-off' => 'cut_off',
            'Container Type' => 'container_type',
            'Containers' => 'container_qty',
            'Vessel / Flight' => 'vessel',
            'ETD' => 'etd',
            'Remarks' => 'remarks',
            'Entry User' => 'entryuser.name',
            'Status' => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = Booking::query()
            ->with(['entryuser:id,name', 'shipment', 'forwarder'])
            ->latest();

        $this->applySearch($request, $query, ['booking_no', 'vessel']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Booking List')) {
            return $file;
        }

        $data['bookings'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.logistics.bookings.inc.table', $data)) {
            return $response;
        }

        $data['total'] = Booking::count();

        return view('admin.logistics.bookings.view', $data);
    }

    public function create()
    {
        return view('admin.logistics.bookings.create', $this->lookups());
    }

    public function store(BookingRequest $request)
    {
        Booking::create(array_merge($request->validated(), ['entry_id' => auth('admin')->id(), 'status' => 'Active']));

        $notify[] = ['success', 'Booking successfully added'];

        return $this->backTo('admin.booking.index')->withNotify($notify);
    }

    public function show(Booking $booking)
    {
        $related = [];

        return view('admin.logistics.bookings.show', compact('booking', 'related'));
    }

    public function edit(Booking $booking)
    {
        return view('admin.logistics.bookings.edit', array_merge(compact('booking'), $this->lookups($booking)));
    }

    public function update(BookingRequest $request, Booking $booking)
    {
        $booking->update(array_merge($request->validated(), ['edit_id' => auth('admin')->id()]));

        $notify[] = ['success', 'Booking successfully updated'];

        return $this->backTo('admin.booking.index')->withNotify($notify);
    }

    public function destroy(Booking $booking)
    {
        try {
            $booking->update(['deleted_id' => auth('admin')->id()]);
            $booking->delete();
        } catch (QueryException $e) {
            $notify[] = ['error', 'This Booking is in use and cannot be deleted'];

            return back()->withNotify($notify);
        }

        $notify[] = ['success', 'Booking deleted successfully'];

        return $this->backTo('admin.booking.index')->withNotify($notify);
    }

    /** Dropdown options for the form. */
    protected function lookups(?Booking $item = null): array
    {
        return [
            'shipmentOptions' => DB::table('shipments')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where('status', 'Active')->orWhere('id', $item?->shipment_id))
                ->orderBy('id')->get(['id', DB::raw('(concat(code, ifnull(concat(\' - \', (select code from users where users.id = shipments.buyer_id)), \'\'), ifnull(concat(\' (\', bl_no, \')\'), \'\'))) as label')])
                ->mapWithKeys(fn ($r) => [$r->id => $r->label]),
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
