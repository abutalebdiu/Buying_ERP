{{-- Due payments to this supplier. Expects: $duePayments --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('SL')</th>
            <th>@lang('Tnx No')</th>
            <th>@lang('Date')</th>
            <th>@lang('Payment Method')</th>
            <th>@lang('Account')</th>
            <th class="text-end">@lang('Amount')</th>
            <th>@lang('Note')</th>
            <th>@lang('Entry By')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($duePayments as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td><a href="{{ route('admin.supplierduepayment.edit', $item->id) }}">{{ $item->tnx_no }}</a></td>
                <td>{{ $item->date }}</td>
                <td>{{ $item->paymentmethod?->name }}</td>
                <td>{{ $item->account?->title }}</td>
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
            <th colspan="5" class="text-end">@lang('Total')</th>
            <th class="text-end">{{ number_format($duePayments->sum('amount'), 2) }}</th>
            <th colspan="2"></th>
        </tr>
    </tfoot>
</table>
