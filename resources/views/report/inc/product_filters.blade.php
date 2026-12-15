{{-- Brand and category boxes for the product reports; sits inside the report's own filter form. --}}
<div class="col-6 col-md-4">
    <label class="form-label" for="brand_id">@lang('Brand')</label>
    <select name="brand_id" id="brand_id" class="form-select form-select-sm">
        <option value="all">@lang('All')</option>
        @foreach ($brands as $brand)
            <option value="{{ $brand->id }}" @selected(request('brand_id') == $brand->id)>{{ $brand->name }}</option>
        @endforeach
    </select>
</div>
<div class="col-6 col-md-4">
    <label class="form-label" for="category_id">@lang('Category')</label>
    <select name="category_id" id="category_id" class="form-select form-select-sm">
        <option value="all">@lang('All')</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
        @endforeach
    </select>
</div>
<div class="col-12 col-md-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-funnel"></i> @lang('Apply')</button>
</div>
