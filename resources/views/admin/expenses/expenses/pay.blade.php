@extends('admin.layouts.app', ['title' => 'Pay Expense Claim'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="card">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-4"><small class="text-muted d-block">@lang('Claim')</small><strong>{{ $expense->invoice_no }}</strong></div>
                <div class="col-md-4"><small class="text-muted d-block">@lang('Employee')</small><strong>{{ $expense->employee?->name ?: '—' }}</strong></div>
                <div class="col-md-4"><small class="text-muted d-block">@lang('Amount to pay')</small><strong class="fs-4 text-danger">{{ number_format($expense->total_amount, 2) }}</strong></div>
                <div class="col-12 small text-muted">
                    {{ $expense->category?->name }} · {{ $expense->date }}
                    @foreach ($expense->expensedetail as $item)
                        · {{ $item->name }} {{ number_format($item->amount, 2) }}
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <x-form-card title="Pay Expense Claim"
                 :action="route('admin.expense.pay.store', $expense->id)"
                 :back="route('admin.expense.index')"
                 back-label="Expense List"
                 submit="Pay">
        <x-form-field label="Pay From" name="payment_type" required width="col-md-6">
            <select name="payment_type" id="payment_type" class="form-select" required>
                @foreach (['Account' => 'Account', 'Advanced' => 'Cash advance', 'Both' => 'Cash advance first, rest from account'] as $value => $text)
                    <option value="{{ $value }}" @selected(old('payment_type', 'Account') === $value)>{{ __($text) }}</option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Advance Account" name="cash_advance_id" width="col-md-6">
            <select name="cash_advance_id" id="cash_advance_id" class="form-select">
                <option value="">@lang('Select')</option>
                @foreach ($cashadvances as $holder)
                    <option value="{{ $holder->id }}" @selected((string) old('cash_advance_id') === (string) $holder->id)>
                        {{ $holder->name }} — {{ number_format($holder->balance($holder->id), 2) }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-method-account-fields :required="false" />
    </x-form-card>
    </div>
@endsection
