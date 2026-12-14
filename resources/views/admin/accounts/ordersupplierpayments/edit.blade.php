@extends('admin.layouts.app', ['title' => 'Edit Supplier Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card title="Edit Supplier Payment"
                 :action="route('admin.ordersupplierpayment.update', $ordersupplierpayment->id)"
                 method="PUT"
                 :back="route('admin.ordersupplierpayment.index')"
                 back-label="Payment List"
                 submit="Update">

        <x-form-field label="Supplier" name="supplier_id">
            <input type="text" class="form-control" readonly
                   value="{{ $ordersupplierpayment->supplier?->company_name ?: $ordersupplierpayment->supplier?->name }}">
        </x-form-field>

        <x-form-field label="Purchase" name="purchase_id">
            {{-- Which purchase a payment settles is not re-picked on an edit;
                 changing it would unbalance the supplier's ledger. --}}
            <input type="text" class="form-control" readonly
                   value="{{ optional($ordersupplierpayment->purchase)->pid ?: '#' . $ordersupplierpayment->purchase_id }}">
        </x-form-field>

        <x-method-account-fields :method="$ordersupplierpayment->payment_method_id"
                                 :account="$ordersupplierpayment->account_id" :required="false" />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount', $ordersupplierpayment->amount) }}" required>
        </x-form-field>

        @if ($ordersupplierpayment->advance_amount > 0)
            <x-form-field label="Paid From Advance" name="advance_amount">
                <input type="text" class="form-control" readonly
                       value="{{ number_format($ordersupplierpayment->advance_amount, 2) }}">
            </x-form-field>
        @endif

        @foreach (['vat_deducted_amount' => 'VAT Withheld', 'ait_deducted_amount' => 'AIT Withheld', 'other_less_amount' => 'Other Less'] as $name => $text)
            <x-form-field :label="$text" :name="$name">
                <input class="form-control" type="number" step="0.01" min="0" name="{{ $name }}"
                       value="{{ old($name, $ordersupplierpayment->$name) }}">
            </x-form-field>
        @endforeach
        @foreach (['vat_challan_no' => 'VAT Challan No', 'ait_challan_no' => 'AIT Challan No'] as $name => $text)
            <x-form-field :label="$text" :name="$name">
                <input class="form-control" type="text" name="{{ $name }}" value="{{ old($name, $ordersupplierpayment->$name) }}">
            </x-form-field>
        @endforeach

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $ordersupplierpayment->date) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note', $ordersupplierpayment->note) }}</textarea>
        </x-form-field>

        <x-slot:footerActions>
            <span class="text-muted small">
                @lang('TNX No'): <strong>{{ $ordersupplierpayment->tnx_no }}</strong>
            </span>
        </x-slot:footerActions>
    </x-form-card>
    </div>
@endsection

