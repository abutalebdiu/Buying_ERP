@extends('admin.layouts.app', ['title' => 'Edit Withdrawal'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    {{-- `date` is a real column but the old edit form had no field for it. --}}
    <x-form-card title="Edit Withdrawal"
                 :action="route('admin.withdrawal.update', $withdrawal->id)"
                 method="PUT"
                 :back="route('admin.withdrawal.index')"
                 back-label="Withdrawal List"
                 submit="Update"
                 files>

        <x-method-account-fields :method="$withdrawal->payment_method_id" :account="$withdrawal->account_id" />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0" name="amount"
                   value="{{ old('amount', $withdrawal->amount) }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $withdrawal->date) }}" required>
        </x-form-field>

        <x-form-field label="Attachment" name="attachment" hint="Leave empty to keep the current file">
            <input class="form-control" type="file" name="attachment">
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" id="note" class="form-control" rows="3">{{ old('note', $withdrawal->note) }}</textarea>
        </x-form-field>

        <x-slot:footerActions>
            <span class="text-muted small">
                @lang('TNX No'): <strong>{{ $withdrawal->tnx_no }}</strong>
            </span>
        </x-slot:footerActions>
    </x-form-card>
    </div>
@endsection
