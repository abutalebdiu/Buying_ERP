<?php

namespace App\Http\Requests\Admin\Logistics;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Bookings, built from the column types of `bookings`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class BookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('booking')?->id;

        return [
            'shipment_id' => ['required', 'integer', 'exists:shipments,id', new \App\Rules\ShipmentOpen],
            'forwarder_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['forwarder'])],
            'booking_no' => ['required', 'string', 'max:191', 'regex:/^[A-Za-z0-9][A-Za-z0-9\\-\\/ ]{3,39}$/', Rule::unique('bookings', 'booking_no')->where('forwarder_id', $this->input('forwarder_id'))->whereNull('deleted_at')->ignore($id)],
            'booked_on' => ['required', 'date', 'before_or_equal:today'],
            'cut_off' => ['nullable', 'date', ...($this->filled('booked_on') ? ['after_or_equal:booked_on'] : []), function ($attribute, $value, $fail) { $etd = $this->input("etd") ?: \Illuminate\Support\Facades\DB::table("shipments")->where("id", $this->input("shipment_id"))->value("etd"); if ($etd && strtotime((string) $value) && substr((string) \Carbon\Carbon::parse($value)->toDateString(), 0, 10) > substr((string) $etd, 0, 10)) { $fail(__("The cargo cut-off has to be on or before the ETD (:d).", ["d" => \Carbon\Carbon::parse($etd)->format("d M Y")])); } }],
            'container_type' => ['nullable', Rule::in(array_keys(['20GP' => '20 ft standard (20GP)', '40GP' => '40 ft standard (40GP)', '40HC' => '40 ft high cube (40HC)', '45HC' => '45 ft high cube (45HC)', '20RF' => '20 ft reefer (20RF)', '40RF' => '40 ft reefer (40RF)', 'LCL' => 'LCL (shared container)'])), \Illuminate\Validation\Rule::requiredIf(fn () => \App\Support\Logistics::usesContainers($this->input("shipment_id"))), function ($attribute, $value, $fail) { if (! \App\Support\Logistics::usesContainers($this->input("shipment_id"))) { $fail(__("This shipment does not go by sea, so it has no container. Leave this blank.")); } }],
            'container_qty' => ['nullable', 'integer', 'min:1', 'max:50', \Illuminate\Validation\Rule::requiredIf(fn () => filled($this->input("container_type")) && $this->input("container_type") !== "LCL"), function ($attribute, $value, $fail) { if (! filled($this->input("container_type")) || $this->input("container_type") === "LCL") { $fail(__("Give a number of containers only for a full-container (FCL) booking.")); } }],
            'vessel' => ['nullable', 'string', 'max:191', 'regex:/^[A-Za-z0-9][A-Za-z0-9 .\\-\\/]{1,59}$/'],
            'etd' => ['nullable', 'date', ...($this->filled('booked_on') ? ['after_or_equal:booked_on'] : [])],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'shipment_id' => 'Shipment',
            'forwarder_id' => 'Forwarder',
            'booking_no' => 'Booking No.',
            'booked_on' => 'Booked On',
            'cut_off' => 'Cargo Cut-off',
            'container_type' => 'Container Type',
            'container_qty' => 'Containers',
            'vessel' => 'Vessel / Flight',
            'etd' => 'ETD',
            'remarks' => 'Remarks',
        ];
    }
}
