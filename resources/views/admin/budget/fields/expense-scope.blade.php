{{-- Branch and department of an expense (design 7.14), so Budget vs Actual can read it. $expense is optional. --}}
@php $item = $expense ?? null; @endphp
<div class="row">
    <div class="pb-3 col-12 col-md-3">
        <label class="form-label" for="branch_id">@lang('Branch')</label>
        <select id="branch_id" class="form-select select2 @error('branch_id') is-invalid @enderror" name="branch_id" data-placeholder="@lang('Select Branch')">
            <option value="">@lang('Select Branch')</option>
            @foreach ($branches as $branch)
                <option value="{{ $branch->id }}" @selected(old('branch_id', $item?->branch_id) == $branch->id)>{{ $branch->code }} - {{ $branch->name }}</option>
            @endforeach
        </select>
        @error('branch_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="pb-3 col-12 col-md-3">
        <label class="form-label" for="cost_center_id">@lang('Department (Cost Center)')</label>
        <select id="cost_center_id" class="form-select select2 @error('cost_center_id') is-invalid @enderror" name="cost_center_id" data-placeholder="@lang('Select Department')">
            <option value="">@lang('Select Department')</option>
            @foreach ($costCenters as $cc)
                <option value="{{ $cc->id }}" data-branch="{{ $cc->branch_id }}" @selected(old('cost_center_id', $item?->cost_center_id) == $cc->id)>{{ $cc->code }} - {{ $cc->name }}</option>
            @endforeach
        </select>
        @error('cost_center_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="pb-3 col-12 col-md-6 d-flex align-items-end">
        <div class="form-text mb-2">@lang('Optional. Checked against approved budgets for this branch and department; a department must belong to the branch.')</div>
    </div>
</div>
