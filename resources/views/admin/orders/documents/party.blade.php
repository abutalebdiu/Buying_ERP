{{--
    Searchable customer / employee picker with a detail card.
    Expects: $name, $label, $url, $selected (a DocumentSearch row or null), $createUrl (optional)
--}}
<label class="form-label" for="partySelect">{{ __($label) }} <span class="text-danger">*</span></label>
<select name="{{ $name }}" id="partySelect" class="form-select @error($name) is-invalid @enderror"
    data-url="{{ $url }}" data-label="{{ __($label) }}" data-placeholder="@lang('Type name, company, mobile or email')" required>
    <option value=""></option>
    @if ($selected)
        <option value="{{ $selected['id'] }}" selected data-party="{{ json_encode($selected) }}">{{ $selected['text'] }}</option>
    @endif
</select>
@error($name)
    <div class="invalid-feedback d-block">{{ $message }}</div>
@enderror
<div id="partyInfo" class="small text-muted mt-1"></div>
@if (!empty($createUrl))
    <a href="{{ $createUrl }}" target="_blank" rel="noopener" class="small">
        <i class="fa fa-plus"></i> {{ __('Add new ' . strtolower($label)) }}
    </a>
@endif
