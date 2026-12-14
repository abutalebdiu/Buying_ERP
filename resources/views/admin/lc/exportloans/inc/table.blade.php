{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Loan Ref.')</th>
            <th>@lang('Bank Limit')</th>
            <th>@lang('Export LC')</th>
            <th>@lang('Sales Contract')</th>
            <th>@lang('Disbursed On')</th>
            <th class="text-end">@lang('Loan Amount')</th>
            <th>@lang('Currency')</th>
            <th>@lang('Due On')</th>
            <th class="text-end">@lang('Adjusted from Proceeds')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($exportloans as $item)
            <tr>
                <td>{{ $exportloans->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ collect([$item->bankFacility?->bank_name, strtoupper((string) $item->bankFacility?->facility_type)])->filter()->implode(' - ') }}</td>
                <td>{{ $item->lc?->lc_no }}</td>
                <td>{{ optional($item->salesContract)->code }}</td>
                <td>{{ optional($item->disbursed_on)->format('d M Y') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->amount, 4, 2) }}</td>
                <td>{{ $item->currency?->code }}</td>
                <td>{{ optional($item->due_on)->format('d M Y') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->adjusted_amount, 4, 2) }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.exportloan.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.exportloan.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.exportloan.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.exportloan.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.exportloan.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Packing Credit & EDF found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $exportloans->links() }}</div>
