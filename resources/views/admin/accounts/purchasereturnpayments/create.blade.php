@extends('admin.layouts.app', ['title' => 'Add New Purchase Return Payment'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{--
        The old form posted order_detail_id and buyer_account_id.
        purchase_return_payments has neither: it is keyed by purchase_return_id
        and supplier_id, so the payment was saved without a link to the return
        it settles — the same failure the loan payments had.
    --}}
    <x-form-card title="Add New Purchase Return Payment"
                 :action="route('admin.purchasereturnpayment.store')"
                 :back="route('admin.purchasereturnpayment.index')"
                 back-label="Payment List">

        <x-form-field label="Supplier" name="supplier_id" required>
            <select name="supplier_id" class="form-select select2" required>
                <option value="">@lang('Select Supplier')</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>
                        {{ $supplier->company_name ?: $supplier->name }}
                    </option>
                @endforeach
            </select>
        </x-form-field>

        <x-form-field label="Purchase Return" name="purchase_return_id" required>
            <select name="purchase_return_id" class="form-select select2" required>
                <option value="">@lang('Select Return')</option>
                @foreach ($purchasereturns as $return)
                    <option value="{{ $return->id }}" @selected((string) old('purchase_return_id') === (string) $return->id)>
                        {{ optional($return->purchase)->pid ?: '#' . $return->id }}
                        — {{ number_format($return->amount, 2) }}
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
    </x-form-card>
    </div>
@endsection

@include('components.select2')
