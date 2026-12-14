<div class="row g-2 align-items-start mb-2 term-row {{ $row['on'] ? '' : 'term-off' }}">
    <div class="col-auto pt-2">
        <input type="checkbox" class="form-check-input term-on" name="{{ $field }}[{{ $i }}][on]" value="1"
            aria-label="@lang('Include this term')" @checked($row['on'])>
        <input type="hidden" name="{{ $field }}[{{ $i }}][id]" value="{{ $row['id'] }}">
    </div>
    <div class="col-11 col-md-3">
        <input type="text" class="form-control form-control-sm" name="{{ $field }}[{{ $i }}][title]" maxlength="100"
            value="{{ $row['title'] }}" placeholder="@lang('Title')" aria-label="@lang('Term title')">
    </div>
    <div class="col">
        <textarea class="form-control form-control-sm term-body" name="{{ $field }}[{{ $i }}][body]" rows="2" maxlength="2000"
            placeholder="@lang('Term text')" aria-label="@lang('Term text')">{{ $row['body'] }}</textarea>
    </div>
    <div class="col-auto">
        <div class="btn-group-vertical btn-group-sm">
            <button type="button" class="btn btn-outline-secondary term-up" title="@lang('Move up')">&uarr;</button>
            <button type="button" class="btn btn-outline-secondary term-down" title="@lang('Move down')">&darr;</button>
        </div>
    </div>
</div>
