{{--
    Goods returned and the money refunded against them.

    Expects: $returns, $refunds, $amountColumn ('totalamount'|'amount'),
             $returnRoute, $refundHeading
--}}
<h6>@lang('Returns')</h6>
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('SL')</th>
            <th>@lang('Date')</th>
            <th>@lang('Return')</th>
            <th>@lang('Against')</th>
            <th class="text-end">@lang('Amount')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($returns as $item)
            @php $document = $item->order ?? $item->purchase; @endphp
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item->created_at?->format('Y-m-d') }}</td>
                <td>
                    @if (adminCan($returnRoute))
                        <a href="{{ route($returnRoute, $item->id) }}">RET-{{ $item->id }}</a>
                    @else
                        RET-{{ $item->id }}
                    @endif
                </td>
                <td>{{ $document?->invoice_no ?: ($document?->reference_invoice_no ?: ($document?->oid ?: $document?->pid)) }}</td>
                <td class="text-end">{{ number_format((float) $item->{$amountColumn}, 2) }}</td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="5">{{ __($emptyMessage) }}</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th colspan="4" class="text-end">@lang('Total')</th>
            <th class="text-end">{{ number_format($returns->sum($amountColumn), 2) }}</th>
        </tr>
    </tfoot>
</table>

<h6 class="mt-4">{{ __($refundHeading) }}</h6>
<table class="table table-bordered table-hover table-striped">
    <thead>
        <tr>
            <th>@lang('SL')</th>
            <th>@lang('Date')</th>
            <th>@lang('Tnx No')</th>
            <th>@lang('Account')</th>
            <th class="text-end">@lang('Amount')</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($refunds as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item->date ?: $item->created_at?->format('Y-m-d') }}</td>
                <td>{{ $item->tnx_no }}</td>
                <td>{{ \App\Models\Account\Account::whereKey($item->account_id)->value('title') }}</td>
                <td class="text-end">{{ number_format((float) $item->amount, 2) }}</td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="5">{{ __($emptyMessage) }}</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th colspan="4" class="text-end">@lang('Total')</th>
            <th class="text-end">{{ number_format($refunds->sum('amount'), 2) }}</th>
        </tr>
    </tfoot>
</table>
