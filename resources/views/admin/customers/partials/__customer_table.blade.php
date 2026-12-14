{{--
    Rendered both by the full page and by the ajax reload, so it must not depend
    on anything the ajax response does not carry.

    $receivables comes from User::receivableMapFor() — the per-row receivable()
    and customeradvancebalance() calls cost ten queries per customer, which made
    this list 2,610 queries on 259 customers.
--}}
<table class="table table-bordered table-hover">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Company Name')</th>
            <th>@lang('Short Form')</th>
            <th>@lang('Term')</th>
            <th>@lang('Sub. Amount')</th>
            <th>@lang('Opening Due')</th>
            <th>@lang('Total Due')</th>
            <th>@lang('Advance Balance')</th>
            <th>@lang('Total Order')</th>
            <th>@lang('Address')</th>
        </tr>
    </thead>
    <tbody>
        @forelse($users as $user)
            @php
                $due     = $receivables['receivable'][$user->id] ?? $user->receivable($user->id);
                $advance = $receivables['advance'][$user->id]    ?? $user->customeradvancebalance($user->id);
            @endphp
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a href="{{ route('admin.customers.detail', $user->id) }}">
                                    <i class="las la-desktop"></i> @lang('Details')
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.customers.ledger', $user->id) }}">
                                    <i class="fa fa-file-alt"></i> @lang('Ledger Statement')
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.customers.statement', $user->id) }}">
                                    <i class="fa fa-money-bill"></i> @lang('Statement')
                                </a>
                            </li>
                            <li>
                                <a href="javascript:;"
                                   onclick="return confirmDelete('{{ route('admin.customers.delete', $user->id) }}', '@lang('Delete this customer permanently?')')">
                                    <i class="fa fa-trash"></i> @lang('Remove')
                                </a>
                            </li>
                        </ul>
                    </div>
                </td>
                <td>{{ $loop->iteration }}</td>
                <td style="text-align: left; white-space: normal; min-width: 170px">
                    <a href="{{ route('admin.customers.detail', $user->id) }}">{{ $user->company_name }}</a>
                </td>
                <td>{{ $user->short_company_name }}</td>
                <td>{{ $user->term }}</td>
                <td>{{ $user->amount }}</td>
                <td>{{ number_format((float) $user->opening_due, 2, '.', ',') }}</td>
                <td>{{ number_format((float) $due, 2, '.', ',') }}</td>
                <td>{{ number_format((float) $advance, 2, '.', ',') }}</td>
                {{-- orders_count comes from withCount(); the fallback keeps other callers working --}}
                <td>{{ $user->orders_count ?? $user->orders->count() }}</td>
                <td style="text-align: left; white-space: normal; min-width: 180px">{{ $user->address }}</td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">{{ __($emptyMessage ?? 'No customers found') }}</td>
            </tr>
        @endforelse
    </tbody>
    @isset($totals)
        <tfoot>
            <tr>
                <th colspan="6" class="text-end">@lang('Total')</th>
                <th>{{ number_format($totals['opening'], 2) }}</th>
                <th>{{ number_format($totals['due'], 2) }}</th>
                <th>{{ number_format($totals['advance'], 2) }}</th>
                <th>{{ $totals['orders'] }}</th>
                <th></th>
            </tr>
        </tfoot>
    @endisset
</table>

@if ($users instanceof \Illuminate\Contracts\Pagination\Paginator)
    <div class="mt-3">{{ paginateLinks($users) }}</div>
@endif
