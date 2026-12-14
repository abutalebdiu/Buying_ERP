<?php

namespace App\Http\Requests\Admin\Commercial;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Cartons, built from the column types of `cartons`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CartonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('carton')?->id;

        return [
            'packing_list_id' => ['required', 'integer', 'exists:packing_lists,id', function ($attribute, $value, $fail) { $stage = \Illuminate\Support\Facades\DB::table('packing_lists as p')->join('shipments as s', 's.id', '=', 'p.shipment_id')->where('p.id', $value)->value('s.stage'); if ($stage && $stage !== 'draft') { $fail(__('The shipment has left or is cancelled, so its cartons are fixed.')); } }],
            'carton_from' => ['required', 'integer', 'min:1', 'max:99999'],
            'carton_to' => ['required', 'integer', 'min:1', 'max:99999', 'gte:carton_from', new \App\Rules\CartonRange($this->input('packing_list_id'), $this->input('carton_from'), $this->route('carton'))],
            'order_detail_id' => ['required', 'integer', 'exists:order_details,id', new \App\Rules\OnShipment('carton', $this->input('packing_list_id'))],
            'color_id' => ['nullable', 'integer', 'exists:colors,id'],
            'size_ratio' => ['nullable', 'string', function ($attribute, $value, $fail) { if (\App\Support\Export::parseRatio($value) === null) { $fail(__('Write the ratio as size:pieces, for example S:2, M:4, L:4, XL:2.')); } }],
            'pcs_per_carton' => ['required', 'integer', 'min:1', 'max:9999', new \App\Rules\OnShipment('carton', $this->input('packing_list_id'), $this->input('order_detail_id'), $this->route('carton'), $this->input('carton_from'), $this->input('carton_to')), function ($attribute, $value, $fail) { $ratio = \App\Support\Export::parseRatio($this->input('size_ratio')); if ($ratio && is_numeric($value) && array_sum($ratio) !== (int) $value) { $fail(__('The size ratio adds up to :n pcs a carton.', ['n' => array_sum($ratio)])); } }],
            'net_kg' => ['required', 'numeric', 'min:0.01', 'max:500'],
            'gross_kg' => ['required', 'numeric', 'min:0.01', 'max:500', 'gte:net_kg'],
            'dims' => ['required', 'string', 'max:191', 'regex:/^\\s*\\d+(\\.\\d+)?\\s*[xX*]\\s*\\d+(\\.\\d+)?\\s*[xX*]\\s*\\d+(\\.\\d+)?\\s*(cm)?\\s*$/'],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'packing_list_id' => 'Packing List',
            'carton_from' => 'Carton From',
            'carton_to' => 'Carton To',
            'order_detail_id' => 'Order Line',
            'color_id' => 'Colour',
            'size_ratio' => 'Size Ratio',
            'pcs_per_carton' => 'Pcs / Carton',
            'net_kg' => 'Net kg / Carton',
            'gross_kg' => 'Gross kg / Carton',
            'dims' => 'Carton Size (L x W x H cm)',
        ];
    }
}
