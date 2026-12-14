<?php

namespace App\Http\Requests\Admin\Crm;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Certificates, built from the column types of `certificates`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class CertificateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('certificate')?->id;

        return [
            'holder_type' => ['required', Rule::in(array_keys(['App\\Models\\User' => 'Party']))],
            'holder_id' => ['required', 'integer', 'exists:users,id'],
            'type' => ['required', Rule::in(array_keys(['trade_licence' => 'Trade licence', 'irc' => 'IRC (import)', 'erc' => 'ERC (export)', 'bond_licence' => 'Bond licence', 'bgmea' => 'BGMEA membership', 'bkmea' => 'BKMEA membership', 'fire' => 'Fire licence', 'environment' => 'Environment clearance', 'rsc' => 'RSC / building safety', 'bsci' => 'amfori BSCI', 'sedex' => 'Sedex / SMETA', 'wrap' => 'WRAP', 'oeko_tex' => 'OEKO-TEX', 'gots' => 'GOTS', 'iso' => 'ISO', 'other' => 'Other']))],
            'number' => ['required', 'string', 'max:191'],
            'issued_on' => ['nullable', 'date'],
            'expires_on' => ['nullable', 'date', ...($this->filled('issued_on') ? ['after_or_equal:issued_on'] : [])],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'holder_type' => 'Party Type',
            'holder_id' => 'Party',
            'type' => 'Type',
            'number' => 'Number',
            'issued_on' => 'Issued On',
            'expires_on' => 'Expires On',
        ];
    }
}
