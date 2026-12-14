@extends('admin.layouts.app', ['title' => 'Edit Order Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{--
        The old edit form asked for a "buyer" and a "buyer account", posting
        buyer_id and buyer_account_id — order_payments has **neither column**;
        it is keyed by customer_id and account_id. It also read $buyers,
        $buyeraccounts and $buyer, none of which the controller passes, so the
        screen returned 500 before it could save anything wrong.
    --}}
    <x-form-card title="Edit Order Payment"
                 :action="route('admin.orderpayment.update', $orderpayment->id)"
                 method="PUT"
                 :back="route('admin.orderpayment.index')"
                 back-label="Payment List"
                 submit="Update">

        <x-form-field label="Customer" name="customer_id">
            <input type="text" class="form-control" readonly
                   value="{{ $orderpayment->customer?->company_name ?: $orderpayment->customer?->name }}">
        </x-form-field>

        <x-form-field label="Order" name="order_id">
            {{-- The order a payment belongs to is not something to re-pick on an
                 edit; showing it keeps the screen honest without inviting a
                 change that would unbalance the ledger. --}}
            <input type="text" class="form-control" readonly
                   value="{{ optional($orderpayment->order)->oid ?: '#' . $orderpayment->order_id }}">
        </x-form-field>

        <x-method-account-fields :method="$orderpayment->payment_method_id"
                                 :account="$orderpayment->account_id" :required="false" />

        @if ($orderpayment->advance_amount > 0)
            <x-form-field label="Paid From Advance" name="advance_amount">
                <input type="text" class="form-control" readonly
                       value="{{ number_format($orderpayment->advance_amount, 2) }}">
            </x-form-field>
        @endif

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount', $orderpayment->amount) }}" required>
        </x-form-field>

        {{-- less_amount is no longer typed in directly: it is the total of the
             three boxes below, recomputed on save, so the parts and the total
             can never disagree. --}}
        <x-form-field label="VAT Deducted" name="vat_deducted_amount">
            <input class="form-control" type="number" step="0.01" min="0" name="vat_deducted_amount"
                   value="{{ old('vat_deducted_amount', $orderpayment->vat_deducted_amount) }}">
        </x-form-field>

        <x-form-field label="VAT Challan / Mushak 6.6 No" name="vat_challan_no">
            <input class="form-control" type="text" name="vat_challan_no"
                   value="{{ old('vat_challan_no', $orderpayment->vat_challan_no) }}">
        </x-form-field>

        <x-form-field label="AIT Deducted" name="ait_deducted_amount">
            <input class="form-control" type="number" step="0.01" min="0" name="ait_deducted_amount"
                   value="{{ old('ait_deducted_amount', $orderpayment->ait_deducted_amount) }}">
        </x-form-field>

        <x-form-field label="AIT Challan No" name="ait_challan_no">
            <input class="form-control" type="text" name="ait_challan_no"
                   value="{{ old('ait_challan_no', $orderpayment->ait_challan_no) }}">
        </x-form-field>

        <x-form-field label="Other Less" name="other_less_amount">
            <input class="form-control" type="number" step="0.01" min="0" name="other_less_amount"
                   value="{{ old('other_less_amount', $orderpayment->other_less_amount) }}">
            <small class="text-muted">@lang('rounding, bank charge, agreed discount')</small>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $orderpayment->date) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note', $orderpayment->note) }}</textarea>
        </x-form-field>

        <x-slot:footerActions>
            <span class="text-muted small">
                @lang('TNX No'): <strong>{{ $orderpayment->tnx_no }}</strong>
            </span>
        </x-slot:footerActions>
    </x-form-card>
    </div>
@endsection

