{{--
    Add / edit form for Buyer Visit Members. The rules live in App\Http\Requests\Admin\Crm\BuyerVisitMemberRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Buyer Visit Member') : __('Add New Buyer Visit Member')"
             :action="$item ? route('admin.buyervisitmember.update', $item->id) : route('admin.buyervisitmember.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.buyervisitmember.index')"
             back-label="Buyer Visit Members"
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

    <x-form-field label="Buyer Visit" name="buyer_visit_id" width="col-12 col-md-4" required>
        <select id="buyer_visit_id" name="buyer_visit_id" class="form-select {{ $invalid('buyer_visit_id') }}" required>
            <option value="">@lang('Select Buyer Visit')</option>
            @foreach ($buyerVisitOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('buyer_visit_id', $item?->buyer_visit_id ?? request()->query('buyer_visit_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Name" name="name" width="col-12 col-md-4" required>
        <input type="text" id="name" name="name" class="form-control {{ $invalid('name') }}"
               value="{{ old('name', $item?->name ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Designation" name="designation" width="col-12 col-md-4">
        <input type="text" id="designation" name="designation" class="form-control {{ $invalid('designation') }}"
               value="{{ old('designation', $item?->designation ?? null) }}" maxlength="191">
    </x-form-field>

</x-form-card>
