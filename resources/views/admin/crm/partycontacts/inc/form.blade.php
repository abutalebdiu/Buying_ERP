{{--
    Add / edit form for Party Contacts. The rules live in App\Http\Requests\Admin\Crm\PartyContactRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Party Contact') : __('Add New Party Contact')"
             :action="$item ? route('admin.partycontact.update', $item->id) : route('admin.partycontact.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.partycontact.index')"
             back-label="Party Contacts"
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

    <x-form-field label="Party" name="user_id" width="col-12 col-md-4" required>
        <select id="user_id" name="user_id" class="form-select {{ $invalid('user_id') }}" required>
            <option value="">@lang('Select Party')</option>
            @foreach ($userOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('user_id', $item?->user_id ?? request()->query('user_id')) === (string) $optionId)>{{ $optionLabel }}</option>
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


    <x-form-field label="Email" name="email" width="col-12 col-md-4">
        <input type="email" id="email" name="email" class="form-control {{ $invalid('email') }}"
               value="{{ old('email', $item?->email ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Phone" name="phone" width="col-12 col-md-4">
        <input type="text" id="phone" name="phone" class="form-control {{ $invalid('phone') }}"
               value="{{ old('phone', $item?->phone ?? null) }}" maxlength="191">
    </x-form-field>


    <x-form-field label="Is Primary" name="is_primary" width="col-12 col-md-4" required>
        <select id="is_primary" name="is_primary" class="form-select {{ $invalid('is_primary') }}" required>
            <option value="1" @selected((string) (int) old('is_primary', $item ? (int) $item->is_primary : 0) === '1')>@lang('Yes')</option>
            <option value="0" @selected((string) (int) old('is_primary', $item ? (int) $item->is_primary : 0) === '0')>@lang('No')</option>
        </select>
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
