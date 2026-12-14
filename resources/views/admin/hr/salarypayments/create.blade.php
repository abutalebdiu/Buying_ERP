@extends('admin.layouts.app', ['title' => 'Add New Salary Payment'])

@section('panel')
    <x-form-card title="Add New Salary Payment"
                 :action="route('admin.salarypaymenthistory.store')"
                 :back="route('admin.salarypaymenthistory.index')"
                 back-label="Salary Payment List"
                 submit="Submit">

        @include('admin.partials.due_picker', [
            'name' => 'salary_generate_id', 'label' => 'Salary Sheet', 'selected' => null,
            'options' => $sheets->map(fn ($row) => ['id' => $row->id, 'left' => $row->left, 'text' => trim($row->employee?->name . ' · ' . $row->month?->name . ' ' . $row->year?->name)])->all(),
        ])

        <x-method-account-fields />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0.01" name="amount"
                   value="{{ old('amount', '') }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', date('Y-m-d')) }}" required>
        </x-form-field>
    </x-form-card>
@endsection

@include('components.select2')
