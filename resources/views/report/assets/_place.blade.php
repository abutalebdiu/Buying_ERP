{{--
    Where an asset sits: its code (made as AST-00001 when left blank), category, branch, budget department
    (cost center) and location. Expects $asset (null when adding), $categories, $branches, $costCenters.
--}}
@php
    $v = fn (string $f) => old($f, $asset?->$f);
    $bad = fn (string $f) => $errors->has($f) ? 'is-invalid' : '';
@endphp
<div class="col-12"><h6 class="border-bottom pb-2 mt-2"><i class="bi bi-geo-alt"></i> @lang('Code and Place')</h6></div>
<div class="col-12 col-md-3 mb-3">
    <label class="form-label" for="code">@lang('Asset Code')</label>
    <input type="text" id="code" name="code" maxlength="30" pattern="[A-Za-z0-9\-_\/]+" value="{{ $v('code') }}" class="form-control {{ $bad('code') }}" placeholder="{{ $asset ? '' : \App\Support\Hr::nextAssetCode() }}">
    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <small class="text-muted">@lang('Left blank, the next number is given.')</small>
</div>
<div class="col-12 col-md-3 mb-3">
    <label class="form-label" for="asset_category_id">@lang('Category')</label>
    <select id="asset_category_id" name="asset_category_id" class="form-select {{ $bad('asset_category_id') }}">
        <option value="">@lang('None')</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((string) $v('asset_category_id') === (string) $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    @error('asset_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-12 col-md-3 mb-3">
    <label class="form-label" for="branch_id">@lang('Branch')</label>
    <select id="branch_id" name="branch_id" class="form-select {{ $bad('branch_id') }}">
        <option value="">@lang('From the department, or none')</option>
        @foreach ($branches as $b)<option value="{{ $b->id }}" @selected((string) $v('branch_id') === (string) $b->id)>{{ $b->name }}</option>@endforeach
    </select>
    @error('branch_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-12 col-md-3 mb-3">
    <label class="form-label" for="cost_center_id">@lang('Department (cost center)')</label>
    <select id="cost_center_id" name="cost_center_id" class="form-select {{ $bad('cost_center_id') }}">
        <option value="">@lang('None')</option>
        @foreach ($costCenters as $c)<option value="{{ $c->id }}" data-branch="{{ $c->branch_id }}" @selected((string) $v('cost_center_id') === (string) $c->id)>{{ trim($c->code . ' ' . $c->name) }}</option>@endforeach
    </select>
    @error('cost_center_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-12 col-md-6 mb-3">
    <label class="form-label" for="location">@lang('Location')</label>
    <input type="text" id="location" name="location" maxlength="191" value="{{ $v('location') }}" class="form-control {{ $bad('location') }}" placeholder="@lang('Head office 3rd floor, store room, etc.')">
    @error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
@push('script')
    <script>
        (function () {
            var b = document.getElementById('branch_id'), c = document.getElementById('cost_center_id');
            function narrow() {
                Array.prototype.forEach.call(c.options, function (o) {
                    var x = o.getAttribute('data-branch');
                    o.hidden = !!(o.value && x && b.value && x !== b.value);
                });
                if (c.selectedOptions[0] && c.selectedOptions[0].hidden) c.value = '';
            }
            b.addEventListener('change', narrow);
            narrow();
        })();
    </script>
@endpush
