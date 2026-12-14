{{-- Shared by create and edit. $arrear is absent on create, which is what the
     old(..., optional($arrear)->x) fallback handles. --}}
@php $arrear = $arrear ?? null; @endphp

<x-form-field label="Employee" name="employee_id" required>
    <select name="employee_id" id="employee_id" class="form-select" required>
        <option value="">@lang('Select Employee')</option>
        @foreach ($employees as $employee)
            <option value="{{ $employee->id }}"
                @selected((string) old('employee_id', optional($arrear)->employee_id) === (string) $employee->id)>
                {{ $employee->name }} ({{ $employee->emp_id }})
            </option>
        @endforeach
    </select>
</x-form-field>

<x-form-field label="Amount" name="amount" required>
    <input type="number" step="0.01" min="0.01" class="form-control" name="amount" id="amount"
           value="{{ old('amount', optional($arrear)->amount) }}" required>
</x-form-field>

<div class="col-12">
    <hr class="my-1">
    <div class="form-text mb-2">
        @lang('Pay In — the payroll month this arrear is added to.')
    </div>
</div>

<x-form-field label="Pay In Month" name="month_id" width="col-12 col-md-3" required>
    <select name="month_id" id="month_id" class="form-select" required>
        <option value="">@lang('Select Month')</option>
        @foreach ($months as $month)
            <option value="{{ $month->id }}"
                @selected((string) old('month_id', optional($arrear)->month_id) === (string) $month->id)>
                {{ $month->name }}
            </option>
        @endforeach
    </select>
</x-form-field>

<x-form-field label="Pay In Year" name="year_id" width="col-12 col-md-3" required>
    <select name="year_id" id="year_id" class="form-select" required>
        <option value="">@lang('Select Year')</option>
        @foreach ($years as $year)
            <option value="{{ $year->id }}"
                @selected((string) old('year_id', optional($arrear)->year_id) === (string) $year->id)>
                {{ $year->name }}
            </option>
        @endforeach
    </select>
</x-form-field>

<x-form-field label="Arrear For — Month" name="arrear_month_id" width="col-12 col-md-3"
              hint="The month the shortfall belongs to.">
    <select name="arrear_month_id" id="arrear_month_id" class="form-select">
        <option value="">@lang('Not specified')</option>
        @foreach ($months as $month)
            <option value="{{ $month->id }}"
                @selected((string) old('arrear_month_id', optional($arrear)->arrear_month_id) === (string) $month->id)>
                {{ $month->name }}
            </option>
        @endforeach
    </select>
</x-form-field>

<x-form-field label="Arrear For — Year" name="arrear_year_id" width="col-12 col-md-3">
    <select name="arrear_year_id" id="arrear_year_id" class="form-select">
        <option value="">@lang('Not specified')</option>
        @foreach ($years as $year)
            <option value="{{ $year->id }}"
                @selected((string) old('arrear_year_id', optional($arrear)->arrear_year_id) === (string) $year->id)>
                {{ $year->name }}
            </option>
        @endforeach
    </select>
</x-form-field>

<x-form-field label="Note" name="note" width="col-12">
    <textarea name="note" id="note" rows="2" class="form-control">{{ old('note', optional($arrear)->note) }}</textarea>
</x-form-field>
