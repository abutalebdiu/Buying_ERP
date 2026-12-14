{{-- One party's cash book rows. Expects: $transactionhistories --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('SL')</th>
            <th>@lang('Date')</th>
            <th>@lang('T. No')</th>
            <th>@lang('Module')</th>
            <th>@lang('Invoice No')</th>
            <th>@lang('Method')</th>
            <th>@lang('Account')</th>
            <th class="text-end">@lang('Money In')</th>
            <th class="text-end">@lang('Money Out')</th>
            <th>@lang('Note')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($transactionhistories as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item->date }}</td>
                <td>{{ $item->txt_no }}</td>
                <td>{{ $item->moduletype?->name }}</td>
                <td>{{ $item->invoice_no }}</td>
                <td>{{ $item->paymentmethod?->name }}</td>
                <td>{{ $item->account?->title }}</td>
                <td class="text-end">{{ $item->cdf_type === 'credit' ? number_format((float) $item->amount, 2) : '' }}</td>
                <td class="text-end">{{ $item->cdf_type === 'debit' ? number_format((float) $item->amount, 2) : '' }}</td>
                <td style="white-space: normal; min-width: 160px">{{ $item->note }}</td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="10">{{ __($emptyMessage) }}</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th colspan="7" class="text-end">@lang('Total')</th>
            <th class="text-end">{{ number_format($transactionhistories->where('cdf_type', 'credit')->sum('amount'), 2) }}</th>
            <th class="text-end">{{ number_format($transactionhistories->where('cdf_type', 'debit')->sum('amount'), 2) }}</th>
            <th></th>
        </tr>
    </tfoot>
</table>
