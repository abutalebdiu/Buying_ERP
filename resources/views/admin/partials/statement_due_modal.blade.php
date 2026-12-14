{{--
    Receive from a customer, or pay a supplier, against the balance.

    Expects: $side ('customer'|'supplier'), $party, $due
--}}
@php
    $customer = $side === 'customer';
    $fields   = ['payment_method_id', 'account_id', 'amount', 'less_amount', 'date', 'note', 'cheque_no', 'cheque_date', 'bank_name'];
@endphp

<div class="modal fade" id="duePaymentModal" tabindex="-1" aria-labelledby="duePaymentTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('admin.' . $side . 'duepayment.store') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="{{ $side }}_id" value="{{ $party->id }}">

            <div class="modal-header">
                <h5 class="modal-title" id="duePaymentTitle">
                    {{ __($customer ? 'Receive Due' : 'Pay Due') }} — {{ $party->company_name ?: $party->name }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
            </div>

            <div class="modal-body">
                <p class="mb-3">
                    {{ __($customer ? 'Current due' : 'Current payable') }}:
                    <strong class="text-danger">{{ gs('cur_sym') }}{{ showAmount($due) }}</strong>
                </p>

                <div class="row g-3">
                    <x-method-account-fields />

                    <x-form-field label="Amount" name="amount" required>
                        <input type="number" step="0.01" min="{{ $customer ? '0' : '0.01' }}" name="amount"
                               class="form-control" value="{{ old('amount') }}" required>
                    </x-form-field>

                    @if ($customer)
                        <x-form-field label="Less Amount" name="less_amount">
                            <input type="number" step="0.01" min="0" name="less_amount" class="form-control"
                                   value="{{ old('less_amount') }}">
                        </x-form-field>
                    @endif

                    <x-form-field label="Date" name="date" required>
                        <input type="date" name="date" class="form-control" value="{{ old('date', date('Y-m-d')) }}" required>
                    </x-form-field>

                    <x-form-field label="Note" name="note" width="col-12">
                        <textarea name="note" class="form-control" rows="2" maxlength="1000">{{ old('note') }}</textarea>
                    </x-form-field>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">@lang('Close')</button>
                <button type="submit" class="btn btn-primary">@lang('Save')</button>
            </div>
        </form>
    </div>
</div>

{{-- A refused payment comes back here: open the form again. --}}
@if ($errors->hasAny($fields))
    @push('script')
        <script>
            (function () {
                'use strict';
                new bootstrap.Modal(document.getElementById('duePaymentModal')).show();
            })();
        </script>
    @endpush
@endif
