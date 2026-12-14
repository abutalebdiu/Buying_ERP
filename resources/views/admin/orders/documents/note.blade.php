<div class="card">
    <div class="card-header"><h6 class="mb-0">@lang('Overall Note')</h6></div>
    <div class="card-body">
        <textarea name="note" class="form-control" rows="4" maxlength="2000" aria-label="@lang('Overall Note')"
            placeholder="@lang('Anything that applies to the whole document. Printed below the item table.')">{{ old('note', $document->note) }}</textarea>
    </div>
</div>
