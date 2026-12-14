{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('BTB LC No.')</th>
            <th>@lang('Master LC')</th>
            <th>@lang('Sales Contract')</th>
            <th>@lang('Supplier (Beneficiary)')</th>
            <th>@lang('Currency')</th>
            <th class="text-end">@lang('BTB Amount')</th>
            <th>@lang('Opening Date')</th>
            <th>@lang('Expiry Date')</th>
            <th class="text-end">@lang('Usance Days')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($btblcs as $item)
            <tr>
                <td>{{ $btblcs->firstItem() + $loop->index }}</td>
                <td>{{ $item->btb_no }}</td>
                <td>{{ $item->masterLc?->lc_no }}</td>
                <td>{{ optional($item->salesContract)->code }}</td>
                <td>{{ collect([optional($item->supplier)->code, optional($item->supplier)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ $item->currency?->code }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->amount, 4, 2) }}</td>
                <td>{{ optional($item->issued_on)->format('d M Y') }}</td>
                <td>{{ optional($item->expires_on)->format('d M Y') }}</td>
                <td class="text-end">{{ $item->usance_days }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.btblc.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.btblc.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.btblc.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.btblc.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.btblc.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No BTB LCs found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $btblcs->links() }}</div>
