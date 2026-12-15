{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
    <thead>
    <tr>
        <th>@lang('SL')</th>
        <th>@lang('Offer No')</th>
        <th>@lang('Date')</th>
        <th>@lang('Buyer')</th>
        <th>@lang('Inquiry')</th>
        <th class="text-end">@lang('Total Qty')</th>
        <th class="text-end">@lang('Total')</th>
        <th>@lang('Valid Until')</th>
        <th>@lang('Status')</th>
        <th>@lang('Entry By')</th>
    </tr>
    </thead>
    <tbody>
    @forelse ($offers as $item)
        @php [$label, $tone] = \App\Support\PriceOffer::state($item); @endphp
        <tr>
            <td>{{ $offers->firstItem() + $loop->index }}</td>
            <td><a href="{{ route('admin.quotation.show', $item->id) }}" class="fw-semibold">{{ $item->qid ?: '#' . $item->id }}</a></td>
            <td class="text-nowrap">{{ $item->date ? showDateTime($item->date, 'd M Y') : '' }}</td>
            <td>{{ $item->customer?->company_name ?: $item->customer?->name }}</td>
            <td>{{ $item->inquiry_code }}</td>
            <td class="text-end">{{ rtrim(rtrim(number_format((float) $item->quotationdetail_sum_qty, 3), '0'), '.') }}</td>
            <td class="text-end text-nowrap">{{ \App\Support\PriceOffer::currencyCode($item->currency_id) }} {{ number_format((float) $item->totalamount, 2) }}</td>
            <td class="text-nowrap">{{ $item->valid_until ? showDateTime($item->valid_until, 'd M Y') : '' }}</td>
            <td><span class="badge bg-{{ $tone }}">{{ __($label) }}</span></td>
            <td>{{ $item->entryuser?->name }}@if ($item->employee_id)<small class="d-block text-muted">@lang('from the staff panel')</small>@endif</td>
        </tr>
    @empty
        <tr><td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td></tr>
    @endforelse
    </tbody>
</table>
{{ $offers->links() }}
