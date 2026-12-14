@extends('admin.layouts.app', ['title' => 'Add New Product Stock'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <form action="{{ route('admin.productstock.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-plus-square"></i></span><div><h5 class="erp-title">Add New Product Stock</h5></div></div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.order.index') }}"
                        class="btn btn-outline-primary btn-sm "> <i class="fa fa-list"></i> Order
                        List</a>
                </div>
            </div>
            <div class="card-body">
                <div class="mt-2 mb-4 row">
                    <div class="col-12 col-md-4">
                        <div class="form-group">
                            <label class="form-label" for="search">Search Product</label>
                            <div class="input-group">
                                <select class="form-select select2" name="product_id" id="search" required>
                                    <option value="">Search Product name or code</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-12 col-md-3">
                        <div class="form-group">
                            <label class="form-label" for="qty">Qty</label>
                            <div class="input-group">
                                <input id="qty" type="number" name="qty" class="form-control" min="1" step="1" value="{{ old('qty') }}" required>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-1">
                        <div class="form-group">
                            <label class="form-label" for="status">Type</label>
                            <div class="input-group">
                                <select name="status" id="status" class="form-control">
                                    <option value="Plus">Plus</option>
                                    <option value="Minus">Minus</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="form-group">
                            <label class="form-label" for="unit_cost">Rate per unit (Tk) <small class="text-muted">optional</small></label>
                            <div class="input-group">
                                <input id="unit_cost" type="number" name="unit_cost" class="form-control" min="0" step="0.0001" value="{{ old('unit_cost') }}" placeholder="Blank = {{ gs('stock_valuation_basis') === 'purchase_price' ? 'purchase price' : 'FIFO cost' }}">
                            </div>
                            @error('unit_cost') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-12">
                        <a href="{{ route('admin.productstock.index') }}" class="btn btn-outline-info float-start">Back</a>
                        <button type="submit" class="btn btn-primary mx-1">@lang('Submit')
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
    </div>
@endsection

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

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 28px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            top: 0px !important;
        }
    </style>
@endpush

@push('script')
    <script>
        $(document).ready(function() {
            $('#search').select2({
                ajax: {
                    url: "{{ route('admin.order.searchProduct') }}",
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return {
                            search: params.term, // search term
                            type: 'public'
                        };
                    },
                    processResults: function(data) {
                        if (data && Array.isArray(data)) {
                            return {
                                results: data
                            };
                        } else {
                            console.error('Invalid data format:', data);
                            return {
                                results: []
                            };
                        }
                    },
                    cache: true,
                    error: function(xhr, status, error) {
                        console.error('AJAX error:', status, error);
                    }
                }
            });
        });
    </script>
@endpush
