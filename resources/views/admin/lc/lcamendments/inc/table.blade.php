{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('LC')</th>
            <th class="text-end">@lang('Amendment No.')</th>
            <th>@lang('Amendment Date')</th>
            <th>@lang('New LC Amount')</th>
            <th>@lang('New Last Shipment Date')</th>
            <th>@lang('New Expiry Date')</th>
            <th>@lang('Accepted On')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($lcamendments as $item)
            <tr>
                <td>{{ $lcamendments->firstItem() + $loop->index }}</td>
                <td>{{ $item->lc?->lc_no }}</td>
                <td class="text-end">{{ $item->amend_no }}</td>
                <td>{{ optional($item->amended_on)->format('d M Y') }}</td>
                <td>{{ (float) $item->new_amount > 0 ? \App\Lib\ErpFormat::number($item->new_amount, 4, 2) : __('No change') }}</td>
                <td>{{ optional($item->new_last_ship_on)->format('d M Y') }}</td>
                <td>{{ optional($item->new_expires_on)->format('d M Y') }}</td>
                <td>{{ optional($item->accepted_on)->format('d M Y') }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.lcamendment.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.lcamendment.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.lcamendment.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.lcamendment.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.lcamendment.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No LC Amendments found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $lcamendments->links() }}</div>
