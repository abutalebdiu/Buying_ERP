@extends('admin.layouts.app', ['title' => 'Add New Supplier Due Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Add New Supplier Due Payment"
                 :action="route('admin.supplierduepayment.store')"
                 :back="route('admin.supplierduepayment.index')"
                 back-label="Supplier Due Payment List">

        <x-form-field label="Supplier" name="supplier_id" required>
            <select name="supplier_id" id="supplier_id" class="form-select select2" required>
                <option value="">@lang('Select')</option>
                @foreach ($suppliers as $row)
                    <option value="{{ $row->id }}" @selected((string) old('supplier_id', null) === (string) $row->id)>
                        {{ $row->company_name ?: $row->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-method-account-fields />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount') }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', date('Y-m-d')) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note') }}</textarea>
        </x-form-field>
    </x-form-card>
    </div>
@endsection

@include('components.select2')
