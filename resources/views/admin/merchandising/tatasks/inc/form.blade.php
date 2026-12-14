{{--
    Add / edit form for T&A Tasks. The rules live in App\Http\Requests\Admin\Merchandising\TaTaskRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit T&A Task') : __('Add New T&A Task')"
             :action="$item ? route('admin.tatask.update', $item->id) : route('admin.tatask.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.tatask.index')"
             back-label="T&A Tasks"
             :submit="$item ? 'Update' : 'Save'">

    @if ($errors->any())
        <div class="col-12">
            <div class="alert alert-danger mb-0" role="alert">
                <i class="bi bi-exclamation-triangle"></i> @lang('Please correct the highlighted fields.')
            </div>
        </div>
    @endif

    <div class="col-12">
        <small class="text-muted">@lang('Fields marked') <span class="text-danger">*</span> @lang('are required.')</small>
    </div>

    @if ($returnTo)
        <input type="hidden" name="return_to" value="{{ $returnTo }}">
    @endif

    <x-form-field label="Order" name="order_id" width="col-12 col-md-4" required>
        <select id="order_id" name="order_id" class="form-select {{ $invalid('order_id') }}" required>
            <option value="">@lang('Select Order')</option>
            @foreach ($orderOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('order_id', $item?->order_id ?? request()->query('order_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="T&A Template Task" name="ta_template_task_id" width="col-12 col-md-4">
        <select id="ta_template_task_id" name="ta_template_task_id" class="form-select {{ $invalid('ta_template_task_id') }}">
            <option value="">@lang('Select T&A Template Task')</option>
            @foreach ($taTemplateTaskOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('ta_template_task_id', $item?->ta_template_task_id ?? request()->query('ta_template_task_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Name" name="name" width="col-12 col-md-4" required>
        <input type="text" id="name" name="name" class="form-control {{ $invalid('name') }}"
               value="{{ old('name', $item?->name ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Planned On" name="planned_on" width="col-12 col-md-4" required>
        <input type="date" id="planned_on" name="planned_on" class="form-control {{ $invalid('planned_on') }}"
               value="{{ old('planned_on', optional($item?->planned_on)->format('Y-m-d')) }}" required>
    </x-form-field>


    <x-form-field label="Done On" name="actual_on" width="col-12 col-md-4">
        <input type="date" id="actual_on" name="actual_on" class="form-control {{ $invalid('actual_on') }}"
               value="{{ old('actual_on', optional($item?->actual_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Responsible" name="responsible_id" width="col-12 col-md-4">
        <select id="responsible_id" name="responsible_id" class="form-select {{ $invalid('responsible_id') }}">
            <option value="">@lang('Select Responsible')</option>
            @foreach ($responsibleOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('responsible_id', $item?->responsible_id ?? request()->query('responsible_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Delay Reason" name="delay_reason_id" width="col-12 col-md-4">
        <select id="delay_reason_id" name="delay_reason_id" class="form-select {{ $invalid('delay_reason_id') }}">
            <option value="">@lang('Select Delay Reason')</option>
            @foreach ($delayReasonOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('delay_reason_id', $item?->delay_reason_id ?? request()->query('delay_reason_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Remarks" name="remarks" width="col-12">
        <textarea id="remarks" name="remarks" rows="3" class="form-control {{ $invalid('remarks') }}">{{ old('remarks', $item?->remarks ?? null) }}</textarea>
    </x-form-field>


    @if ($item)
        <x-form-field label="Status" name="status" width="col-12 col-md-4" required>
            <select id="status" name="status" class="form-select {{ $invalid('status') }}" required>
                @foreach (['Active', 'Inactive'] as $option)
                    <option value="{{ $option }}" @selected(old('status', $item->status) === $option)>@lang($option)</option>
                @endforeach
            </select>
        </x-form-field>
    @endif

</x-form-card>
