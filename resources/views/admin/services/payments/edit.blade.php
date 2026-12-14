@extends('admin.layouts.app', ['title' => 'Edit Service Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Service Payment"
                 :action="route('admin.serviceinvoicepayment.update', $payment->id)"
                 method="PUT"
                 :back="route('admin.serviceinvoicepayment.index')"
                 back-label="Service Payment List"
                 submit="Update">

        @include('admin.partials.due_picker', [
            'name' => 'service_invoice_id', 'label' => 'Service Bill', 'selected' => $payment->service_invoice_id,
            'options' => $invoices->map(fn ($row) => ['id' => $row->id, 'left' => $row->left, 'text' => trim($row->invoice_no . ' · ' . ($row->customer?->company_name ?: $row->customer?->name))])->all(),
        ])

        <x-method-account-fields :method="$payment->payment_method_id" :account="$payment->account_id" />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0.01" name="amount"
                   value="{{ old('amount', $payment?->amount ?? '') }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $payment?->date ?? date('Y-m-d')) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note', $payment?->note ?? '') }}</textarea>
        </x-form-field>
    </x-form-card>
    </div>
@endsection

@include('components.select2')
