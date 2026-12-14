{{-- Code, kind and branch of a warehouse (design 7.8). $warehouse is set on edit, absent on create. --}}
@php
    $w = $warehouse ?? null;
    $branches = \Illuminate\Support\Facades\DB::table('branches')->whereNull('deleted_at')->where('status', 'Active')->orderBy('name')->get(['id', 'code', 'name']);
@endphp
<div class="col-12 col-md-4 mb-3">
    <div class="form-group">
        <label for="code">@lang('Code')</label>
        <input id="code" type="text" name="code" value="{{ old('code', $w?->code) }}" maxlength="30" class="form-control @error('code') is-invalid @enderror" placeholder="@lang('e.g. WH-DHK-01')">
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
<div class="col-12 col-md-4 mb-3">
    <div class="form-group">
        <label for="type">@lang('Kind of Store') <span class="text-danger">*</span></label>
        <select id="type" name="type" class="form-select @error('type') is-invalid @enderror" required>
            @foreach (\App\Support\Inventory::WAREHOUSE_TYPES as $key => $label)
                <option value="{{ $key }}" @selected(old('type', $w?->type ?? 'office') === $key)>{{ __($label) }}</option>
            @endforeach
        </select>
        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
<div class="col-12 col-md-4 mb-3">
    <div class="form-group">
        <label for="branch_id">@lang('Branch')</label>
        <select id="branch_id" name="branch_id" class="form-select @error('branch_id') is-invalid @enderror">
            <option value="">@lang('No branch')</option>
            @foreach ($branches as $b)
                <option value="{{ $b->id }}" @selected((string) old('branch_id', $w?->branch_id) === (string) $b->id)>{{ collect([$b->code, $b->name])->filter()->implode(' - ') }}</option>
            @endforeach
        </select>
        @error('branch_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
