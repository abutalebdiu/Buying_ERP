{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Code')</th>
            <th>@lang('Buyer')</th>
            <th>@lang('Factory')</th>
            <th>@lang('Money Path')</th>
            <th>@lang('Payer')</th>
            <th>@lang('Commission Basis')</th>
            <th class="text-end">@lang('Commission Rate')</th>
            <th>@lang('Currency')</th>
            <th>@lang('Valid From')</th>
            <th>@lang('Valid To')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($commissionagreements as $item)
            <tr>
                <td>{{ $commissionagreements->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ collect([optional($item->buyer)->code, optional($item->buyer)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ collect([optional($item->factory)->code, optional($item->factory)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ ['pass_through' => 'Full payment through buying house', 'commission_only' => 'Commission only (buyer pays factory direct)'][$item->money_path ?? ''] ?? $item->money_path }}</td>
                <td>{{ ['buyer' => 'Buyer pays', 'factory' => 'Factory pays'][$item->payer ?? ''] ?? $item->payer }}</td>
                <td>{{ ['percent' => 'Percent of FOB', 'per_piece' => 'Per piece', 'per_dozen' => 'Per dozen', 'per_order' => 'Per order (fixed)'][$item->basis ?? ''] ?? $item->basis }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->rate, 6, 2) }}</td>
                <td>{{ $item->currency?->code }}</td>
                <td>{{ optional($item->valid_from)->format('d M Y') }}</td>
                <td>{{ optional($item->valid_to)->format('d M Y') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.commissionagreement.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.commissionagreement.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.commissionagreement.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.commissionagreement.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.commissionagreement.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Commission Agreements found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $commissionagreements->links() }}</div>
