{{-- Payments made against this supplier's purchases. Expects: $payments --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('SL')</th>
            <th>@lang('Tnx No')</th>
            <th>@lang('Date')</th>
            <th>@lang('Purchase No')</th>
            <th>@lang('Payment Method')</th>
            <th>@lang('Account')</th>
            <th class="text-end">@lang('Advance Amount')</th>
            <th class="text-end">@lang('Less Amount')</th>
            <th class="text-end">@lang('Pay Amount')</th>
            <th>@lang('Note')</th>
            <th>@lang('Entry By')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($payments as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item->tnx_no }}</td>
                <td>{{ $item->date }}</td>
                <td>{{ $item->purchase?->pid }}</td>
                <td>{{ $item->paymentmethod?->name }}</td>
                <td>{{ $item->account?->title }}</td>
                <td class="text-end">{{ number_format((float) $item->advance_amount, 2) }}</td>
                <td class="text-end">{{ number_format((float) $item->less_amount, 2) }}</td>
                <td class="text-end">{{ number_format((float) $item->amount, 2) }}</td>
                <td>{{ $item->note }}</td>
                <td>{{ $item->entryuser?->name }}</td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th colspan="6" class="text-end">@lang('Total')</th>
            <th class="text-end">{{ number_format($payments->sum('advance_amount'), 2) }}</th>
            <th class="text-end">{{ number_format($payments->sum('less_amount'), 2) }}</th>
            <th class="text-end">{{ number_format($payments->sum('amount'), 2) }}</th>
            <th colspan="2"></th>
        </tr>
    </tfoot>
</table>
