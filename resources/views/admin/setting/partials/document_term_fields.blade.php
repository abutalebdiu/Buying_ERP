@php
    $selected = $term?->applies_to ?? ['quotation', 'order'];
@endphp
<div class="mb-3">
    <label class="form-label" for="title-{{ $key }}">@lang('Title') <span class="text-danger">*</span></label>
    <input type="text" id="title-{{ $key }}" name="title" class="form-control" maxlength="100" required
        value="{{ $term?->title }}" placeholder="@lang('e.g. Payment, Delivery, Warranty')">
</div>
<div class="mb-3">
    <label class="form-label" for="body-{{ $key }}">@lang('Term Text') <span class="text-danger">*</span></label>
    <textarea id="body-{{ $key }}" name="body" class="form-control" rows="3" maxlength="2000" required>{{ $term?->body }}</textarea>
</div>
<div class="mb-3">
    <span class="form-label d-block">@lang('Show On') <span class="text-danger">*</span></span>
    @foreach (\App\Models\Setting\DocumentTerm::TYPES as $type => $label)
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="checkbox" name="applies_to[]" value="{{ $type }}"
                id="type-{{ $key }}-{{ $type }}" @checked(in_array($type, $selected))>
            <label class="form-check-label" for="type-{{ $key }}-{{ $type }}">{{ __($label) }}</label>
        </div>
    @endforeach
</div>
<div class="row g-3 mb-3 align-items-end">
    <div class="col-4">
        <label class="form-label" for="sort-{{ $key }}">@lang('Order')</label>
        <input type="number" id="sort-{{ $key }}" name="sort_order" class="form-control" min="0" max="9999"
            value="{{ $term?->sort_order ?? 0 }}">
    </div>
    <div class="col-8">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_default" value="1" id="default-{{ $key }}"
                @checked($term?->is_default ?? true)>
            <label class="form-check-label" for="default-{{ $key }}">@lang('Selected by default')</label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="status" value="1" id="status-{{ $key }}"
                @checked($term?->status ?? true)>
            <label class="form-check-label" for="status-{{ $key }}">@lang('Active')</label>
        </div>
    </div>
</div>
