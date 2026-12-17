{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('LC No.')</th>
            <th>@lang('LC Kind')</th>
            <th>@lang('Own LC (in our books)')</th>
            <th>@lang('Buyer (Applicant)')</th>
            <th>@lang('Beneficiary Factory')</th>
            <th>@lang('Payment')</th>
            <th>@lang('Currency')</th>
            <th class="text-end">@lang('LC Amount')</th>
            <th>@lang('Issue Date')</th>
            <th>@lang('Last Shipment Date')</th>
            <th>@lang('Expiry Date')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($lcs as $item)
            <tr>
                <td>{{ $lcs->firstItem() + $loop->index }}</td>
                <td>{{ $item->lc_no }}</td>
                <td>{{ __(\App\Support\Lc::KINDS[$item->kind ?? ''] ?? (string) $item->kind) }}</td>
                <td>{{ $item->is_own ? __('Yes') : __('No') }}</td>
                <td>{{ collect([optional($item->buyer)->code, optional($item->buyer)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ collect([optional($item->beneficiary)->code, optional($item->beneficiary)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ __(\App\Support\Lc::TYPES[$item->lc_type ?? ''] ?? (string) $item->lc_type) }}</td>
                <td>{{ $item->currency?->code }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->amount, 4, 2) }}</td>
                <td>{{ optional($item->issued_on)->format('d M Y') }}</td>
                <td>{{ optional($item->last_ship_on)->format('d M Y') }}</td>
                <td>{{ optional($item->expires_on)->format('d M Y') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.lc.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.lc.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.lc.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.lc.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.lc.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Export LCs found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $lcs->links() }}</div>
