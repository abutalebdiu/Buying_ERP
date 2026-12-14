{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('PI No.')</th>
            <th>@lang('Buyer')</th>
            <th>@lang('Order')</th>
            <th>@lang('PI Date')</th>
            <th>@lang('Valid Until')</th>
            <th>@lang('Currency')</th>
            <th class="text-end">@lang('PI Total')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($proformainvoices as $item)
            <tr>
                <td>{{ $proformainvoices->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ collect([optional($item->buyer)->code, optional($item->buyer)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ $item->order?->oid }}</td>
                <td>{{ optional($item->pi_date)->format('d M Y') }}</td>
                <td>{{ optional($item->valid_until)->format('d M Y') }}</td>
                <td>{{ $item->currency?->code }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->total, 4, 2) }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.proformainvoice.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.proformainvoice.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.proformainvoice.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.proformainvoice.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.proformainvoice.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Proforma Invoices found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $proformainvoices->links() }}</div>
