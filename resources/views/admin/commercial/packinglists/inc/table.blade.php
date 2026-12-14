{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Packing List No.')</th>
            <th>@lang('Shipment')</th>
            <th>@lang('Commercial Invoice')</th>
            <th class="text-end">@lang('Cartons')</th>
            <th class="text-end">@lang('Net Weight (kg)')</th>
            <th class="text-end">@lang('Gross Weight (kg)')</th>
            <th class="text-end">@lang('Volume (CBM)')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($packinglists as $item)
            <tr>
                <td>{{ $packinglists->firstItem() + $loop->index }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ $item->shipment?->code }}</td>
                <td>{{ $item->commercialInvoice?->code }}</td>
                <td class="text-end">{{ $item->total_cartons }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->net_kg, 3, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->gross_kg, 3, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->cbm, 3, 2) }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.packinglist.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.packinglist.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.packinglist.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.packinglist.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.packinglist.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Packing Lists found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $packinglists->links() }}</div>
