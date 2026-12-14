@extends('admin.layouts.app', ['title' => 'Purchase list'])
@section('panel')
    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <h6 class="mb-0 text-capitalize">@lang('Purchase List')</h6>
            <div>
                <a href="{{ route('admin.purchase.create') }}" class="btn btn-outline-primary btn-sm float-end ms-2"> <i
                        class="fa fa-plus"></i> @lang('New Purchase')</a>
            </div>
        </div>
        <div class="card-body">

            <x-ajax-table :url="route('admin.purchase.index')" id="purchaseTable" exports date-range
                          placeholder="PID, invoice no or supplier">
                <div class="col">
                    <select class="form-select" name="supplier_id" aria-label="{{ __('Supplier') }}">
                        <option value="">@lang('Select Supplier')</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected(request('supplier_id') == $supplier->id)>
                                {{ $supplier->company_name ?: $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </x-ajax-table>

        </div>
    </div>

    <x-destroy-confirmation-modal />
@endsection
