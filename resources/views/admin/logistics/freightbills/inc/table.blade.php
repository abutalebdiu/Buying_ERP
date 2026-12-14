{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Bill No.')</th>
            <th>@lang('Shipment')</th>
            <th>@lang('Billed By')</th>
            <th>@lang('Charge')</th>
            <th>@lang('Bill Date')</th>
            <th>@lang('Currency')</th>
            <th class="text-end">@lang('Bill Amount')</th>
            <th class="text-end">@lang('Paid')</th>
            <th class="text-end">@lang('In BDT')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($freightbills as $item)
            <tr>
                <td>{{ $freightbills->firstItem() + $loop->index }}</td>
                <td>{{ $item->bill_no }}</td>
                <td>{{ $item->shipment?->code }}</td>
                <td>{{ collect([optional($item->vendor)->code, optional($item->vendor)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ $item->costHead?->name }}</td>
                <td>{{ optional($item->bill_on)->format('d M Y') }}</td>
                <td>{{ $item->currency?->code }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->amount, 4, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->paid_amount, 4, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->base_amount, 2, 2) }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.freightbill.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.freightbill.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.freightbill.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.freightbill.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.freightbill.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Freight Bills found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $freightbills->links() }}</div>
