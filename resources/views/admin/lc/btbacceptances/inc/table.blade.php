{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('BTB LC')</th>
            <th>@lang('Supplier Bill No.')</th>
            <th>@lang('Documents Received')</th>
            <th>@lang('Accepted On')</th>
            <th class="text-end">@lang('Bill Amount')</th>
            <th>@lang('Maturity Date')</th>
            <th>@lang('Paid On')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($btbacceptances as $item)
            <tr>
                <td>{{ $btbacceptances->firstItem() + $loop->index }}</td>
                <td>{{ $item->btbLc?->btb_no }}</td>
                <td>{{ $item->bill_no }}</td>
                <td>{{ optional($item->docs_received_on)->format('d M Y') }}</td>
                <td>{{ optional($item->accepted_on)->format('d M Y') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->amount, 4, 2) }}</td>
                <td>{{ optional($item->maturity_on)->format('d M Y') }}</td>
                <td>{{ optional($item->paid_on)->format('d M Y') }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.btbacceptance.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.btbacceptance.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.btbacceptance.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.btbacceptance.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.btbacceptance.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No BTB Acceptances found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $btbacceptances->links() }}</div>
