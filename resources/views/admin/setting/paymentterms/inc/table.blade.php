{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Code')</th>
            <th>@lang('Name')</th>
            <th>@lang('Type')</th>
            <th class="text-end">@lang('Days')</th>
            <th class="text-end">@lang('Advance %')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($paymentterms as $item)
            <tr>
                <td>{{ $paymentterms->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ $item->name }}</td>
                <td>{{ ['lc_sight' => 'LC at sight', 'lc_usance' => 'LC usance', 'tt_advance' => 'TT in advance', 'tt_after' => 'TT after shipment', 'dp' => 'D/P', 'da' => 'D/A', 'cad' => 'CAD', 'open' => 'Open account'][$item->type ?? ''] ?? $item->type }}</td>
                <td class="text-end">{{ $item->days }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->advance_pct, 4, 2) }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.paymentterm.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.paymentterm.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.paymentterm.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.paymentterm.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.paymentterm.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Payment Terms found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $paymentterms->links() }}</div>
