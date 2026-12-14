{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('GRN')</th>
            <th>@lang('Supplier Bill No.')</th>
            <th>@lang('Bill Date')</th>
            <th class="text-end">@lang('Bill Amount (BDT)')</th>
            <th class="text-end">@lang('GRN Value (BDT)')</th>
            <th class="text-end">@lang('Difference (BDT)')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($invoicematches as $item)
            <tr>
                <td>{{ $invoicematches->firstItem() + $loop->index }}</td>
                <td>{{ $item->grn?->code }}</td>
                <td>{{ $item->bill_no }}</td>
                <td>{{ optional($item->bill_on)->format('d M Y') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->bill_amount, 4, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->grn_value, 4, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->difference, 4, 2) }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.invoicematch.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.invoicematch.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.invoicematch.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.invoicematch.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.invoicematch.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Bill Matches found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $invoicematches->links() }}</div>
