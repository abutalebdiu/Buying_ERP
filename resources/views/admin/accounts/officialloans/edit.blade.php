@extends('admin.layouts.app', ['title' => 'Edit Official Loan'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Official Loan"
                 :action="route('admin.officialloan.update', $officialloan->id)"
                 method="PUT"
                 :back="route('admin.officialloan.index')"
                 back-label="Official Loan List"
                 submit="Update">

        <x-form-field label="Title" name="title" required>
            <input class="form-control" type="text" name="title"
                   value="{{ old('title', $officialloan->title) }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $officialloan->date) }}" required>
        </x-form-field>

        <x-form-field label="Start Month" name="start_month_id">
            <select name="start_month_id" class="form-select">
                <option value="">@lang('Select')</option>
                @foreach ($months as $row)
                    <option value="{{ $row->id }}"
                        @selected((string) old('start_month_id', $officialloan->start_month_id) === (string) $row->id)>
                        {{ $row->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Year" name="year_id">
            <select name="year_id" class="form-select">
                <option value="">@lang('Select')</option>
                @foreach ($years as $row)
                    <option value="{{ $row->id }}"
                        @selected((string) old('year_id', $officialloan->year_id) === (string) $row->id)>
                        {{ $row->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-method-account-fields :method="$officialloan->payment_method_id" :account="$officialloan->account_id" />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount', $officialloan->amount) }}" required>
        </x-form-field>

        <x-form-field label="Interest" name="interest">
            <input class="form-control" type="number" step="0.01" min="0" name="interest"
                   value="{{ old('interest', $officialloan->interest) }}">
        </x-form-field>

        <x-form-field label="Total Amount" name="total_amount">
            <input class="form-control" type="number" step="0.01" min="0" name="total_amount"
                   value="{{ old('total_amount', $officialloan->total_amount) }}">
        </x-form-field>

        <x-form-field label="Monthly Settlement" name="monthly_settlement">
            <input class="form-control" type="number" step="0.01" min="0" name="monthly_settlement"
                   value="{{ old('monthly_settlement', $officialloan->monthly_settlement) }}">
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note', $officialloan->note) }}</textarea>
        </x-form-field>
    </x-form-card>
    </div>
@endsection
