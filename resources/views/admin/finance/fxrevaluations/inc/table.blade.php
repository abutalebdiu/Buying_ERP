{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Revalue On (month end)')</th>
            <th>@lang('Currency')</th>
            <th>@lang('Ledger')</th>
            <th class="text-end">@lang('Closing Rate to BDT')</th>
            <th class="text-end">@lang('Foreign Balance')</th>
            <th class="text-end">@lang('Book Value (BDT)')</th>
            <th class="text-end">@lang('At Closing Rate (BDT)')</th>
            <th class="text-end">@lang('Gain (+) / Loss (-)')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($fxrevaluations as $item)
            <tr>
                <td>{{ $fxrevaluations->firstItem() + $loop->index }}</td>
                <td>{{ optional($item->revalued_on)->format('d M Y') }}</td>
                <td>{{ $item->currency?->code }}</td>
                <td>{{ $item->ledgerAccount ? $item->ledgerAccount->code.' '.$item->ledgerAccount->name : '' }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->rate, 6, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->fc_balance, 4, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->book_balance, 2, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->revalued_balance, 2, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->gain_loss, 2, 2) }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.fxrevaluation.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.fxrevaluation.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.fxrevaluation.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.fxrevaluation.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.fxrevaluation.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No FX Revaluations found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $fxrevaluations->links() }}</div>
