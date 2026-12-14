{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Ref.')</th>
            <th>@lang('LC')</th>
            <th>@lang('Commercial Invoice')</th>
            <th>@lang('Submitted On')</th>
            <th>@lang('Bank Bill No. (FDBC)')</th>
            <th class="text-end">@lang('Bill Amount')</th>
            <th>@lang('Accepted On')</th>
            <th>@lang('Maturity Date')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($lcdocumentsubmissions as $item)
            <tr>
                <td>{{ $lcdocumentsubmissions->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ $item->lc?->lc_no }}</td>
                <td>{{ $item->commercialInvoice?->code }}</td>
                <td>{{ optional($item->submitted_on)->format('d M Y') }}</td>
                <td>{{ $item->bill_no }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->amount, 4, 2) }}</td>
                <td>{{ optional($item->accepted_on)->format('d M Y') }}</td>
                <td>{{ optional($item->maturity_on)->format('d M Y') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.lcdocumentsubmission.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.lcdocumentsubmission.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.lcdocumentsubmission.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.lcdocumentsubmission.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.lcdocumentsubmission.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Documents to Bank found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $lcdocumentsubmissions->links() }}</div>
