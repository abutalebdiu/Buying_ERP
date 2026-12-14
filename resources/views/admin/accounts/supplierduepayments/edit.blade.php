@extends('admin.layouts.app', ['title' => 'Edit Supplier Due Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Supplier Due Payment"
                 :action="route('admin.supplierduepayment.update', $supplierduepayment->id)"
                 method="PUT"
                 :back="route('admin.supplierduepayment.index')"
                 back-label="Supplier Due Payment List"
                 submit="Update">

        <x-form-field label="Supplier" name="supplier_id" required>
            <select name="supplier_id" id="supplier_id" class="form-select select2" required>
                <option value="">@lang('Select')</option>
                @foreach ($suppliers as $row)
                    <option value="{{ $row->id }}" @selected((string) old('supplier_id', $supplierduepayment->supplier_id) === (string) $row->id)>
                        {{ $row->company_name ?: $row->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-method-account-fields :method="$supplierduepayment->payment_method_id" :account="$supplierduepayment->account_id" />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount', $supplierduepayment->amount) }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $supplierduepayment->date) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note', $supplierduepayment->note) }}</textarea>
        </x-form-field>
    </x-form-card>
    </div>
@endsection

@include('components.select2')
