@extends('admin.layouts.app', ['title' => 'Edit Conveyance Payment'])

@section('panel')
    <x-form-card title="Edit Conveyance Payment"
                 :action="route('admin.conveyanceallowancepayment.update', $conveyanceallowancepayment->id)"
                 method="PUT"
                 :back="route('admin.conveyanceallowancepayment.index')"
                 back-label="Conveyance Payment List"
                 submit="Update">

        @include('admin.partials.due_picker', [
            'name' => 'conveyance_allowance_id', 'label' => 'Conveyance Allowance', 'selected' => $conveyanceallowancepayment->conveyance_allowance_id,
            'options' => $allowances->map(fn ($row) => ['id' => $row->id, 'left' => $row->left, 'text' => trim($row->employee?->name . ' · ' . $row->month?->name . ' ' . $row->yearname?->name . ($row->note ? ' · ' . \Illuminate\Support\Str::limit($row->note, 30) : ''))])->all(),
        ])

        <x-method-account-fields :method="$conveyanceallowancepayment->payment_method_id" :account="$conveyanceallowancepayment->account_id" />

        <x-form-field label="Amount" name="amount" required>
            <input class="form-control" type="number" step="0.01" min="0.01" name="amount"
                   value="{{ old('amount', $conveyanceallowancepayment?->amount ?? '') }}" required>
        </x-form-field>

        <x-form-field label="Date" name="date" required>
            <input class="form-control" type="date" name="date"
                   value="{{ old('date', $conveyanceallowancepayment?->date ?? date('Y-m-d')) }}" required>
        </x-form-field>

        <x-form-field label="Note" name="note" width="col-12">
            <textarea name="note" class="form-control" rows="3">{{ old('note', $conveyanceallowancepayment?->note ?? '') }}</textarea>
        </x-form-field>
    </x-form-card>
@endsection

@include('components.select2')
