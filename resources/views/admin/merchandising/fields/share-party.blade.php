{{--
    "Paid To" for a commission share: agents (parties of type agent) or employees, one dropdown.
    The type field says which list the id belongs to; the request checks the pair
    (App\Rules\CommissionSharePartyExists). A small script shows only the list that fits.
--}}
@php
    $partyValue = (string) old('party_id', $item?->party_id ?? request()->query('party_id'));
    $partyType = old('party_type', $item?->party_type);
    $shareAgents = \Illuminate\Support\Facades\DB::table('users')->where('type', 'agent')
        ->where(fn ($q) => $q->where('status', 1)->orWhere('id', $item?->party_id))
        ->orderBy('company_name')->get(['id', 'code', 'company_name', 'name'])
        ->mapWithKeys(fn ($p) => [$p->id => trim(($p->code ? $p->code . ' - ' : '') . ($p->company_name ?: $p->name))]);
    $shareEmployees = \Illuminate\Support\Facades\DB::table('employees')->whereNull('deleted_at')
        ->orderBy('name')->get(['id', 'emp_id', 'name'])
        ->mapWithKeys(fn ($e) => [$e->id => trim(($e->emp_id ? $e->emp_id . ' - ' : '') . $e->name)]);
@endphp
<x-form-field label="Paid To" name="party_id" width="col-12 col-md-4" required hint="An agent from the party list, or an employee.">
    <select id="party_id" name="party_id" class="form-select {{ $invalid('party_id') }}" required>
        <option value="">@lang('Select who gets the share')</option>
        <optgroup label="@lang('Agents')" data-type="agent">
            @foreach ($shareAgents as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected($partyType === 'agent' && $partyValue === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </optgroup>
        <optgroup label="@lang('Employees')" data-type="employee">
            @foreach ($shareEmployees as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected($partyType === 'employee' && $partyValue === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </optgroup>
    </select>
</x-form-field>
@push('script')
<script>
    (function () {
        const type = document.getElementById('party_type');
        const target = document.getElementById('party_id');
        if (!type || !target) return;
        function sync() {
            target.querySelectorAll('optgroup').forEach(function (group) {
                const show = group.dataset.type === type.value;
                group.hidden = !show;
                group.disabled = !show;
            });
            const chosen = target.selectedOptions[0];
            if (chosen && chosen.parentElement.disabled) target.value = '';
        }
        type.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
