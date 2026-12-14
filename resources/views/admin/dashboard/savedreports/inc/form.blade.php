{{--
    Add / edit form for Saved Reports. The rules live in App\Http\Requests\Admin\Dashboard\SavedReportRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Saved Report') : __('Add New Saved Report')"
             :action="$item ? route('admin.savedview.update', $item->id) : route('admin.savedview.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.savedview.index')"
             back-label="Saved Views"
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

    <x-form-field label="View Name" name="name" width="col-12 col-md-4" required>
        <input type="text" id="name" name="name" class="form-control {{ $invalid('name') }}"
               value="{{ old('name', $item?->name ?? request()->query('name', null)) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Shared with Everyone" name="is_shared" width="col-12 col-md-4" required>
        <select id="is_shared" name="is_shared" class="form-select {{ $invalid('is_shared') }}" required>
            <option value="1" @selected((string) (int) old('is_shared', $item ? (int) $item->is_shared : 0) === '1')>@lang('Yes')</option>
            <option value="0" @selected((string) (int) old('is_shared', $item ? (int) $item->is_shared : 0) === '0')>@lang('No')</option>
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
