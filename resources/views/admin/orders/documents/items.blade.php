{{-- Product search and the line table. Rows are drawn by document-form.js. Expects: $priced, $url, $showCost (optional) --}}
@php $showCost = $priced && ($showCost ?? true); @endphp
<div class="card">
    <div class="card-header"><h6 class="mb-0">@lang('Products')</h6></div>
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-12 col-lg-6">
                <label class="form-label" for="productSearch">@lang('Search Product')</label>
                <select id="productSearch" class="form-select" data-url="{{ $url }}"
                    data-placeholder="@lang('Type product name or code')">
                    <option value=""></option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle document-items">
                <thead>
                    <tr>
                        <th style="width:60px"><span class="visually-hidden">@lang('Action')</span></th>
                        <th style="width:50px">#</th>
                        <th style="min-width:260px">@lang('Product & Item Note')</th>
                        @if ($showCost)
                            <th style="width:130px">@lang('Purchase Price')</th>
                        @endif
                        @if ($priced)
                            <th style="width:140px">@lang('Price')</th>
                        @endif
                        <th style="width:120px">@lang('Quantity')</th>
                        @if ($priced)
                            <th style="width:150px" class="text-end">@lang('Total')</th>
                        @endif
                    </tr>
                </thead>
                <tbody id="itemRows"></tbody>
                <tfoot>
                    <tr id="noItems">
                        <td colspan="{{ $priced ? ($showCost ? 7 : 6) : 4 }}" class="text-center text-muted py-4">
                            @lang('No product added yet. Search above to add one.')
                        </td>
                    </tr>
                    <tr>
                        <th></th>
                        <th colspan="{{ $priced ? ($showCost ? 4 : 3) : 2 }}" class="text-end">@lang('Total Quantity')</th>
                        <th id="totalQty">0</th>
                        @if ($priced)
                            <th></th>
                        @endif
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
