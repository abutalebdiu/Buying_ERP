<?php

namespace App\Http\Requests\Admin\Dashboard;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for Report Schedules, built from the column types of `report_schedules`
 * (required/nullable, string length, numbers, dates, lists, related rows, unique keys).
 */
class ReportScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $id = $this->route('reportschedule')?->id;

        return [
            'name' => ['required', 'string', 'max:191', 'min:3'],
            'report_code' => ['required', Rule::in(array_keys(['management' => 'Management summary', 'shipments' => 'Shipments due and late', 'receivables' => 'Money to receive', 'commercial' => 'LCs, BTB bills and EXP forms', 'merchandising' => 'Late work in merchandising']))],
            'frequency' => ['required', Rule::in(array_keys(['daily' => 'Every day', 'weekly' => 'Every week', 'monthly' => 'Every month']))],
            'send_at' => ['required', 'string', 'max:5', new \App\Rules\DashCheck("send_at", $this->all(), $id)],
            'weekday' => ['nullable', Rule::in(array_keys(['1' => 'Monday', '2' => 'Tuesday', '3' => 'Wednesday', '4' => 'Thursday', '5' => 'Friday', '6' => 'Saturday', '7' => 'Sunday'])), new \App\Rules\DashCheck("weekday", $this->all(), $id)],
            'month_day' => ['nullable', 'integer', 'min:1', 'max:28', new \App\Rules\DashCheck("month_day", $this->all(), $id)],
            'recipients' => ['required', 'string', new \App\Rules\DashCheck("recipients", $this->all(), $id)],
            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function attributes(): array
    {
        // Field names as the form shows them, so messages read "The UOM field is required."
        return [
            'name' => 'Schedule Name',
            'report_code' => 'Report',
            'frequency' => 'How Often',
            'send_at' => 'Send At (24-hour, Dhaka time)',
            'weekday' => 'Day of the Week (weekly)',
            'month_day' => 'Day of the Month (monthly)',
            'recipients' => 'Send To (emails)',
        ];
    }
}
