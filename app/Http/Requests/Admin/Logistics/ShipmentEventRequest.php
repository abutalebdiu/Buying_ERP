<?php

namespace App\Http\Requests\Admin\Logistics;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Tracking Events, built from the column types of `shipment_events`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ShipmentEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('shipmentevent')?->id;

        return [
            'shipment_id' => ['required', 'integer', 'exists:shipments,id', new \App\Rules\ShipmentOpen],
            'event' => ['required', Rule::in(array_keys(['cargo_received' => 'Cargo received by forwarder / CFS', 'stuffed' => 'Container stuffed and sealed', 'gate_in' => 'Gated in at port / ICD / airport', 'customs_cleared' => 'Export customs cleared', 'loaded' => 'Loaded on board', 'departed' => 'Departed (vessel / flight left)', 'transshipment' => 'Transshipment', 'arrived' => 'Arrived at port of discharge', 'import_cleared' => 'Cleared by import customs', 'delivered' => 'Delivered to buyer', 'delay' => 'Delay / hold'])), new \App\Rules\ShipmentEvent("event", $this->input("shipment_id"), null, $this->route("shipmentevent"))],
            'happened_at' => ['required', 'date', 'before_or_equal:now', new \App\Rules\ShipmentEvent("time", $this->input("shipment_id"), $this->input("event"), $this->route("shipmentevent"))],
            'location' => ['nullable', 'string', 'max:191', 'required_if:event,departed,transshipment,arrived'],
            'note' => ['nullable', 'string', 'max:191', 'required_if:event,delay'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'shipment_id' => 'Shipment',
            'event' => 'Event',
            'happened_at' => 'Date & Time',
            'location' => 'Place',
            'note' => 'Note',
        ];
    }
}
