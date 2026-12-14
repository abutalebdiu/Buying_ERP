@extends('admin.layouts.app', ['title' => ($settlement->exists ? 'Edit ' : 'New ') . $label . ' Settlement'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <x-form-card :title="($settlement->exists ? 'Edit ' : 'New ') . $label . ' Settlement'"
                 :action="$settlement->exists ? route($prefix . '.update', $settlement->id) : route($prefix . '.store')"
                 :method="$settlement->exists ? 'PUT' : 'POST'"
                 :back="route($prefix . '.index')"
                 back-label="Settlement List"
                 :submit="$settlement->exists ? 'Update' : 'Save'">

        <x-form-field :label="$label" name="user_id" required>
            <select name="user_id" id="user_id" class="form-select select2" required>
                <option value="">@lang('Select')</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" data-balance="{{ round((float) ($balances[$user->id] ?? 0), 2) }}"
                        @selected((string) old('user_id', $settlement->user_id) === (string) $user->id)>
                        {{ $user->company_name ?: $user->name }}
                    </option>
                @endforeach
            </select>
            <small class="d-block mt-1" id="balanceHint" aria-live="polite"></small>
        </x-form-field>

        <x-form-field label="Settlement Type" name="type" required>
            <select name="type" id="type" class="form-select" required>
                @foreach ($types as $type => $text)
                    <option value="{{ $type }}" @selected(old('type', $settlement->type) === $type)>{{ __($text) }}</option>
                @endforeach
            </select>
        </x-form-field>

        <x-method-account-fields :method="$settlement->payment_method_id" :account="$settlement->account_id" />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0.01" name="amount" id="amount"
                   value="{{ old('amount', $settlement->amount) }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $settlement->date ?: date('Y-m-d')) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3" maxlength="1000">{{ old('note', $settlement->note) }}</textarea>
        </x-form-field>
    </x-form-card>
    </div>
@endsection

@include('components.select2')

@php
    $current = [
        'user' => $settlement->exists ? (int) $settlement->user_id : 0,
        'type' => $settlement->type,
        'amount' => (float) $settlement->amount,
        'party' => $party,
        'settling' => $party === 'customer' ? 'Plus' : 'Minus',
    ];
@endphp

@push('script')
    <script>
        // A guide only; the server enforces the limit.
        $(function () {
            'use strict';

            var current = @json($current);

            function money(v) { return v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

            function refresh() {
                var $option = $('#user_id option:selected');
                var $hint = $('#balanceHint').removeClass('text-danger text-success');

                if (!$option.val()) {
                    $hint.text('');
                    $('#amount').removeAttr('max');
                    return;
                }

                var balance = parseFloat($option.data('balance')) || 0;
                var other = current.party === 'customer' ? 'Customer' : 'Supplier';
                var text;

                if (balance > 0) text = (current.party === 'customer' ? 'Customer owes us ' : 'We owe the supplier ') + money(balance);
                else if (balance < 0) text = (current.party === 'customer' ? 'We owe the customer ' : 'Supplier owes us ') + money(-balance);
                else text = other + ' balance is settled';

                // While editing, this settlement's own effect is available again.
                if (current.user === parseInt($option.val(), 10)) {
                    balance += current.type === current.settling ? current.amount : -current.amount;
                }

                var limit = Math.max(0, $('#type').val() === current.settling ? balance : -balance);
                limit = Math.round(limit * 100) / 100;

                $hint.text(text + ' · up to ' + money(limit) + ' can be settled this way')
                     .addClass(limit > 0 ? 'text-success' : 'text-danger');
                $('#amount').attr('max', limit);
            }

            $('#user_id, #type').on('change', refresh);
            refresh();
        });
    </script>
@endpush
