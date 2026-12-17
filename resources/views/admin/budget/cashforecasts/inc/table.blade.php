{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Expected On')</th>
            <th>@lang('In or Out')</th>
            <th>@lang('What It Is')</th>
            <th>@lang('Currency')</th>
            <th class="text-end">@lang('Amount')</th>
            <th class="text-end">@lang('Probability (%)')</th>
            <th>@lang('Bank Account (optional)')</th>
            <th>@lang('Settled On (blank: still expected)')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($cashforecasts as $item)
            <tr>
                <td>{{ $cashforecasts->firstItem() + $loop->index }}</td>
                <td>{{ optional($item->forecast_on)->format('d M Y') }}</td>
                <td>{{ __(\App\Support\Treasury::DIRECTIONS[$item->direction ?? ''] ?? $item->direction) }}</td>
                <td>{{ $item->description }}</td>
                <td>{{ collect([optional($item->currency)->code, optional($item->currency)->name])->filter()->implode(' - ') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->amount, 4, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->probability, 4, 2) }}</td>
                <td>{{ optional($item->account)->title }}</td>
                <td>{{ optional($item->settled_on)->format('d M Y') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.cashforecast.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.cashforecast.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.cashforecast.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.cashforecast.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.cashforecast.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Cash Forecasts found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $cashforecasts->links() }}</div>
