{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Currency')</th>
            <th>@lang('Rate Date')</th>
            <th class="text-end">@lang('Rate')</th>
            <th class="text-end">@lang('Buy Rate')</th>
            <th class="text-end">@lang('Sell Rate')</th>
            <th>@lang('Source')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($exchangerates as $item)
            <tr>
                <td>{{ $exchangerates->firstItem() + $loop->index }}</td>
                <td>{{ collect([optional($item->currency)->code, optional($item->currency)->name])->filter()->implode(' - ') }}</td>
                <td>{{ optional($item->rate_date)->format('d M Y') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->rate, 6, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->buy_rate, 6, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->sell_rate, 6, 2) }}</td>
                <td>{{ $item->source }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.exchangerate.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.exchangerate.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.exchangerate.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.exchangerate.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.exchangerate.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Exchange Rates found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $exchangerates->links() }}</div>
