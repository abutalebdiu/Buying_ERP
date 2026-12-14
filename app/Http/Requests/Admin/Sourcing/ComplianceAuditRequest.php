<?php

namespace App\Http\Requests\Admin\Sourcing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Compliance Audits, built from the column types of `compliance_audits`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ComplianceAuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('complianceaudit')?->id;

        return [
            'factory_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('type', ['factory'])],
            'audit_type' => ['required', Rule::in(array_keys(['bsci' => 'amfori BSCI', 'smeta' => 'Sedex SMETA', 'wrap' => 'WRAP', 'rsc' => 'RSC building safety', 'fire' => 'Fire safety', 'buyer_coc' => 'Buyer code of conduct', 'chemical' => 'Chemical (ZDHC)', 'other' => 'Other']))],
            'auditor' => ['nullable', 'string', 'max:191'],
            'audited_on' => ['required', 'date', 'before_or_equal:today'],
            'result' => ['required', Rule::in(array_keys(['pass' => 'Pass', 'conditional' => 'Pass with corrective actions', 'fail' => 'Fail']))],
            'valid_until' => ['nullable', 'date', ...($this->filled('audited_on') ? ['after_or_equal:audited_on'] : [])],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'factory_id' => 'Factory',
            'audit_type' => 'Audit',
            'auditor' => 'Audit Firm',
            'audited_on' => 'Audited On',
            'result' => 'Result',
            'valid_until' => 'Valid Until',
        ];
    }
}
