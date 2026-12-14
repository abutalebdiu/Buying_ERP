{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Order Line')</th>
            <th>@lang('Delivery')</th>
            <th class="text-end">@lang('Qty (pcs)')</th>
            <th class="text-end">@lang('Cartons')</th>
            <th class="text-end">@lang('FOB Value')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($shipmentlines as $item)
            <tr>
                <td>{{ $shipmentlines->firstItem() + $loop->index }}</td>
                <td>{{ \App\Support\Sourcing::lineLabel($item->order_detail_id) }}</td>
                <td>{{ \App\Support\Qc::deliveryLabel($item->order_delivery_id) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->qty, 3, 2) }}</td>
                <td class="text-end">{{ $item->cartons }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->fob_value, 4, 2) }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.shipmentline.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.shipmentline.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.shipmentline.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.shipmentline.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.shipmentline.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Shipment Lines found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $shipmentlines->links() }}</div>
