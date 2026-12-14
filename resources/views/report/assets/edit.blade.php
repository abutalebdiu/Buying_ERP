@extends('admin.layouts.app', ['title' => 'Edit Asset'])
@section('panel')
    @php $locked = $asset->isCommitted(); @endphp
    <form action="{{ route('admin.asset.update', $asset->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">@lang('Edit Asset')
                    <a href="{{ route('admin.asset.index') }}" class="btn btn-primary btn-sm float-end"> <i
                            class="fa fa-arrow-left"></i> @lang('Asset List')</a>
                </h5>
            </div>
            <div class="card-body">
                @include('admin.orders.documents.errors')
                @if ($locked)
                    <div class="alert alert-info">
                        @lang('Depreciation has been charged against this asset, or it has been disposed of, so its price, quantity, purchase date and how it was paid for can no longer change. The name, description and expiry date can.')
                    </div>
                @endif
                <div class="row">

                    <div class="pb-3 col-12 col-md-9">
                        <div class="form-group">
                            <label class="form-label text-capitalize" for="title">@lang('Asset Name') <span class="text-danger">*</span></label>
                            <input id="title" class="form-control" type="text" name="title" required value="{{ old('title', $asset->title) }}">
                        </div>
                    </div>

                    <div class="col-12 col-md-3">
                        <div class="form-group">
                            <label  for="price" class="form-label">@lang('Price (each)') <span class="text-danger">*</span></label>
                            <input type="text" name="price" value="{{ old('price', $asset->price) }}" id="price"
                                class="form-control" required @readonly($locked)>
                        </div>
                    </div>

                    <div class="col-12 col-md-12 mb-3">
                        <div class="form-group">
                            <label  for="description" class="form-label">@lang('Description')</label>
                            <textarea id="description" name="description" rows="4" class="form-control">{{ old('description', $asset->description) }}</textarea>
                        </div>
                    </div>

                    <div class="col-12 col-md-4">
                        <div class="form-group">
                            <label  for="purchase_date" class="form-label">@lang('Purchase Date') <span class="text-danger">*</span></label>
                            <input type="date" name="purchase_date" value="{{ old('purchase_date', substr((string) $asset->purchase_date, 0, 10)) }}" id="purchase_date"
                                class="form-control" required @readonly($locked)>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="form-group">
                            <label  for="expired_date" class="form-label">@lang('Expired Date')</label>
                            <input type="date" name="expired_date" value="{{ old('expired_date', substr((string) $asset->expired_date, 0, 10)) }}" id="expired_date"
                                class="form-control">
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="form-group">
                            <label  for="qty" class="form-label">@lang('QTY') <span class="text-danger">*</span></label>
                            <input type="text" name="qty" value="{{ old('qty', $asset->qty ?: 1) }}" id="qty"
                                class="form-control" required @readonly($locked)>
                        </div>
                    </div>

                    @include('report.assets._place', ['asset' => $asset])

                    @include('report.assets._funding', ['asset' => $asset, 'locked' => $locked])

                </div>
                <div class="row">
                    <div class="col-12 col-md-4">
                        <a href="{{ route('admin.asset.index') }}" class="btn btn-outline-info mt-4 float-start">Back</a>
                        <button type="submit" class="btn btn-primary mt-4 float-end">@lang('Submit')
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </form>
@endsection
