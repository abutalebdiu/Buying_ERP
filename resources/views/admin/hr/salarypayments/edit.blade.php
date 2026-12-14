@extends('admin.layouts.app', ['title' => 'Edit Salary Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Salary Payment"
                 :action="route('admin.salarypaymenthistory.update', $salarypayment->id)"
                 method="PUT"
                 :back="route('admin.salarypaymenthistory.index')"
                 back-label="Salary Payment List"
                 submit="Update">

        @include('admin.partials.due_picker', [
            'name' => 'salary_generate_id', 'label' => 'Salary Sheet', 'selected' => $salarypayment->salary_generate_id,
            'options' => $sheets->map(fn ($row) => ['id' => $row->id, 'left' => $row->left, 'text' => trim($row->employee?->name . ' · ' . $row->month?->name . ' ' . $row->year?->name)])->all(),
        ])

        <x-method-account-fields :method="$salarypayment->payment_method_id" :account="$salarypayment->account_id" />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0.01" name="amount"
                   value="{{ old('amount', $salarypayment?->amount ?? '') }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $salarypayment?->date ?? date('Y-m-d')) }}" required>
        </x-form-field>
    </x-form-card>
    </div>
@endsection

@include('components.select2')
