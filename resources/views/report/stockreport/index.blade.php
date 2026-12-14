@extends('admin.layouts.app', ['title' => 'Stock Reports'])
@section('panel')

@include('report.layouts.default',
    ['title' => 'Stock Reports', 'url' => 'admin.reports.stockreport', [
            'range_date' => $range_date ? $range_date : null,
        ]
    ])

    <section>
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <form action="{{ route('admin.reports.stockreport') }}" method="GET">
                            <div class="row">
                                @if(request('filter'))
                                    <input type="hidden" name="filter" value="{{ request('filter') }}">
                                @endif

                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="brand_id" class="form-label">@lang('Brand'):</label>
                                        <select name="brand_id" id="brand_id" class="form-control brand_id">
                                            <option {{ request('brand_id') == 'all' ? 'selected' : '' }} value="all">@lang('All')</option>
                                            @foreach ($brands as $brand)
                                            <option {{ request('brand_id') == $brand->id ? 'selected' : '' }} value="{{ $brand->id }}">{{ $brand->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="category_id" class="form-label">@lang('Category'):</label>
                                        <select name="category_id" id="category_id" class="form-control category_id">
                                            <option value="all">@lang('All')</option>
                                            @foreach ($categories as $category)
                                            <option {{ request('category_id') == $category->id ? 'selected' : '' }} value="{{ $category->id }}">{{ $category->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <div class="mt-2 form-group">
                                        <button type="submit" class="mt-4 btn btn-primary">@lang('Submit')</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section>
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>@lang('Name')</th>
                                        <th>@lang('Category')</th>
                                        <th>@lang('Brand')</th>
                                        <th>@lang('Current Quantity')</th>
                                        <th>@lang('Purchase Value')</th>
                                        <th>@lang('Current Purchase Value')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($products as $item)
                                    <tr>
                                        <td>{{ $item->name }}</td>
                                        <td>{{ $item->category?->name ?? '-' }}</td>
                                        <td>{{ $item->brand?->name ?? '-' }}</td>
                                        <td>{{ $item->getstock($item->id) }}</td>
                                        <td>{{ number_format($item->purchase_price, 3) }}</td>
                                        <td>{{ number_format($item->purchase_price * $item->getstock($item->id), 3) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection


@push('script')
<script>

</script>
@endpush


@push('style')
<style>
    .select2-container--default .select2-selection--single {
        border-radius: .375rem !important;
        height: 42px !important;
    }

    .no-focus:focus {
        outline: none;
    }

    .no-border {
        border: none;
    }

    table tr td p {
        font-size: 10px !important;
    }

    p {
        font-size: 11px !important;
    }
</style>
@endpush
