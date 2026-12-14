{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Receipt No.')</th>
            <th>@lang('Received From')</th>
            <th>@lang('Received On')</th>
            <th>@lang('Currency')</th>
            <th class="text-end">@lang('Amount Received')</th>
            <th class="text-end">@lang('Bank Charges')</th>
            <th>@lang('Into Bank Account')</th>
            <th>@lang('Bank Ref. / Swift No.')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($commissionreceipts as $item)
            <tr>
                <td>{{ $commissionreceipts->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ collect([optional($item->payer)->code, optional($item->payer)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ optional($item->received_on)->format('d M Y') }}</td>
                <td>{{ $item->currency?->code }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->amount, 4, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->bank_charges, 4, 2) }}</td>
                <td>{{ optional($item->account)->title }}</td>
                <td>{{ $item->bank_ref }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.commissionreceipt.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.commissionreceipt.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.commissionreceipt.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.commissionreceipt.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.commissionreceipt.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Commission Received found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $commissionreceipts->links() }}</div>
