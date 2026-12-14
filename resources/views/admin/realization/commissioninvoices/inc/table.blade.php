{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Invoice No.')</th>
            <th>@lang('Bill To (Payer)')</th>
            <th>@lang('Order')</th>
            <th>@lang('Shipment')</th>
            <th>@lang('Invoice Date')</th>
            <th>@lang('Currency')</th>
            <th class="text-end">@lang('Commission')</th>
            <th class="text-end">@lang('Received')</th>
            <th>@lang('Due Date')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($commissioninvoices as $item)
            <tr>
                <td>{{ $commissioninvoices->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ collect([optional($item->payer)->code, optional($item->payer)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ $item->order?->oid }}</td>
                <td>{{ $item->shipment?->code }}</td>
                <td>{{ optional($item->invoice_on)->format('d M Y') }}</td>
                <td>{{ $item->currency?->code }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->amount, 4, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->received_amount, 4, 2) }}</td>
                <td>{{ collect([$item->due_on ? \Carbon\Carbon::parse($item->due_on)->format('d M Y') : null, $item->income_state[1]])->filter()->implode(' · ') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.commissioninvoice.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.commissioninvoice.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.commissioninvoice.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.commissioninvoice.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.commissioninvoice.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Commission Invoices found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $commissioninvoices->links() }}</div>
