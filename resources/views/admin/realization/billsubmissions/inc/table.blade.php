{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Ref.')</th>
            <th>@lang('Commercial Invoice')</th>
            <th>@lang('Payment Terms')</th>
            <th>@lang('Sent to Bank On')</th>
            <th class="text-end">@lang('Bill Amount')</th>
            <th>@lang('Currency')</th>
            <th>@lang('Payment Due')</th>
            <th>@lang('Bank Bill No.')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($billsubmissions as $item)
            <tr>
                <td>{{ $billsubmissions->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ $item->commercialInvoice?->code }}</td>
                <td>{{ __(\App\Support\Income::PAYMENT_MODES[$item->payment_mode ?? ''] ?? (string) $item->payment_mode) }}</td>
                <td>{{ optional($item->submitted_on)->format('d M Y') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->amount, 4, 2) }}</td>
                <td>{{ $item->currency?->code }}</td>
                <td>{{ optional($item->due_on)->format('d M Y') }}</td>
                <td>{{ $item->bank_ref }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.billsubmission.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.billsubmission.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.billsubmission.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.billsubmission.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.billsubmission.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Bills for Collection found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $billsubmissions->links() }}</div>
