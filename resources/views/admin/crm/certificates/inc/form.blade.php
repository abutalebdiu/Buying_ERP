{{--
    Add / edit form for Certificates. The rules live in App\Http\Requests\Admin\Crm\CertificateRequest;
    the browser checks here only help the user, the server check is what counts.
    Expects: $item (null when adding) and the dropdown options from the controller.
--}}
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'is-invalid' : '';
    // Opened from another page (a party's page, a visit's page): go back there after saving.
    $returnTo = (string) old('return_to', request('return_to'));
    $returnTo = str_starts_with($returnTo, '/admin/') && ! str_contains($returnTo, '//') ? $returnTo : null;
@endphp

<x-form-card :title="$item ? __('Edit Certificate') : __('Add New Certificate')"
             :action="$item ? route('admin.certificate.update', $item->id) : route('admin.certificate.store')"
             :method="$item ? 'PUT' : 'POST'"
             :back="$returnTo ?: route('admin.certificate.index')"
             back-label="Certificates"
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

    <x-form-field label="Party Type" name="holder_type" width="col-12 col-md-4" required>
        <select id="holder_type" name="holder_type" class="form-select {{ $invalid('holder_type') }}" required>
            <option value="">@lang('Select Party Type')</option>
            @foreach (['App\\Models\\User' => 'Party'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('holder_type', $item?->holder_type ?? 'App\\Models\\User') === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Party" name="holder_id" width="col-12 col-md-4" required>
        <select id="holder_id" name="holder_id" class="form-select {{ $invalid('holder_id') }}" required>
            <option value="">@lang('Select Party')</option>
            @foreach ($holderOptions as $optionId => $optionLabel)
                <option value="{{ $optionId }}" @selected((string) old('holder_id', $item?->holder_id ?? request()->query('holder_id')) === (string) $optionId)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Type" name="type" width="col-12 col-md-4" required>
        <select id="type" name="type" class="form-select {{ $invalid('type') }}" required>
            <option value="">@lang('Select Type')</option>
            @foreach (['trade_licence' => 'Trade licence', 'irc' => 'IRC (import)', 'erc' => 'ERC (export)', 'bond_licence' => 'Bond licence', 'bgmea' => 'BGMEA membership', 'bkmea' => 'BKMEA membership', 'fire' => 'Fire licence', 'environment' => 'Environment clearance', 'rsc' => 'RSC / building safety', 'bsci' => 'amfori BSCI', 'sedex' => 'Sedex / SMETA', 'wrap' => 'WRAP', 'oeko_tex' => 'OEKO-TEX', 'gots' => 'GOTS', 'iso' => 'ISO', 'other' => 'Other'] as $option => $optionLabel)
                <option value="{{ $option }}" @selected((string) old('type', $item?->type ?? null) === (string) $option)>@lang($optionLabel)</option>
            @endforeach
        </select>
    </x-form-field>


    <x-form-field label="Number" name="number" width="col-12 col-md-4" required>
        <input type="text" id="number" name="number" class="form-control {{ $invalid('number') }}"
               value="{{ old('number', $item?->number ?? null) }}" required maxlength="191">
    </x-form-field>


    <x-form-field label="Issued On" name="issued_on" width="col-12 col-md-4">
        <input type="date" id="issued_on" name="issued_on" class="form-control {{ $invalid('issued_on') }}"
               value="{{ old('issued_on', optional($item?->issued_on)->format('Y-m-d')) }}">
    </x-form-field>


    <x-form-field label="Expires On" name="expires_on" width="col-12 col-md-4">
        <input type="date" id="expires_on" name="expires_on" class="form-control {{ $invalid('expires_on') }}"
               value="{{ old('expires_on', optional($item?->expires_on)->format('Y-m-d')) }}">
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
