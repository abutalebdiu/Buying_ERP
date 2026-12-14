<?php

namespace App\Http\Requests\Admin\Commercial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Shipments, built from the column types of `shipments`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('shipment')?->id;

        return [
            'buyer_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['buyer', 'customer']), new \App\Rules\FixedOnceLines('shipments', $this->route('shipment'), 'shipment_lines', 'shipment_id')],
            'factory_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('type', ['factory']), new \App\Rules\FixedOnceLines('shipments', $this->route('shipment'), 'shipment_lines', 'shipment_id')],
            'business_model' => ['required', Rule::in(array_keys(['agency' => 'Buying house commission', 'direct' => 'Direct export'])), new \App\Rules\FixedOnceLines('shipments', $this->route('shipment'), 'shipment_lines', 'shipment_id')],
            'ship_mode' => ['required', Rule::in(array_keys(['sea' => 'Sea', 'air' => 'Air', 'sea_air' => 'Sea-air', 'road' => 'Road', 'courier' => 'Courier']))],
            'incoterm_id' => ['nullable', 'integer', 'exists:incoterms,id'],
            'loading_port_id' => ['required', 'integer', 'exists:ports,id'],
            'discharge_port_id' => ['required', 'integer', 'exists:ports,id', 'different:loading_port_id'],
            'destination' => ['nullable', 'string', 'max:191'],
            'forwarder_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereIn('type', ['forwarder'])],
            'vessel' => ['nullable', 'string', 'max:191'],
            'voyage' => ['nullable', 'string', 'max:191'],
            'ex_factory_on' => ['required', 'date'],
            'etd' => ['nullable', 'date', ...($this->filled('ex_factory_on') ? ['after_or_equal:ex_factory_on'] : [])],
            'eta' => ['nullable', 'date', ...($this->filled('etd') ? ['after_or_equal:etd'] : []), 'after_or_equal:etd'],
            'bl_no' => ['nullable', 'string', 'max:191', 'regex:/^[A-Za-z0-9][A-Za-z0-9\\-\\/ ]{3,39}$/', 'required_with:bl_date'],
            'bl_date' => ['nullable', 'date', 'required_with:bl_no', 'after_or_equal:ex_factory_on', 'before_or_equal:today'],
            'remarks' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'buyer_id' => 'Buyer',
            'factory_id' => 'Factory',
            'business_model' => 'Model',
            'ship_mode' => 'Ship Mode',
            'incoterm_id' => 'Incoterm',
            'loading_port_id' => 'Port of Loading',
            'discharge_port_id' => 'Port of Discharge',
            'destination' => 'Final Destination',
            'forwarder_id' => 'Forwarder',
            'vessel' => 'Vessel / Flight',
            'voyage' => 'Voyage',
            'ex_factory_on' => 'Ex-Factory',
            'etd' => 'ETD',
            'eta' => 'ETA',
            'bl_no' => 'B/L or AWB No.',
            'bl_date' => 'B/L or AWB Date',
            'remarks' => 'Remarks',
        ];
    }
}
