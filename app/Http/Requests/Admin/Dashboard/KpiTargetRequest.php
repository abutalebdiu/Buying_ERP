<?php

namespace App\Http\Requests\Admin\Dashboard;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Kpi Targets, built from the column types of `kpi_targets`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class KpiTargetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('kpitarget')?->id;

        return [
            'kpi_code' => ['required', Rule::in(array_keys(['orders_value' => 'Orders confirmed (BDT)', 'orders_count' => 'Orders confirmed (number)', 'shipped_value' => 'Goods shipped (BDT)', 'on_time_pct' => 'Shipments on time (%)', 'qc_pass_pct' => 'Final inspections passed (%)', 'commission_received' => 'Commission received (BDT)', 'export_money' => 'Export money received (BDT)'])), new \App\Rules\DashCheck("kpi_unique", $this->all(), $id)],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id', new \App\Rules\DashCheck("kpi_branch", $this->all(), $id)],
            'period' => ['required', 'string', 'max:191', new \App\Rules\DashCheck("kpi_period", $this->all(), $id)],
            'target' => ['required', 'numeric', 'min:0', 'max:999999999999', new \App\Rules\DashCheck("kpi_target", $this->all(), $id)],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'kpi_code' => 'KPI',
            'branch_id' => 'Branch (blank: whole company)',
            'period' => 'Period',
            'target' => 'Target',
        ];
    }
}
