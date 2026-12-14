{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('EXP No.')</th>
            <th>@lang('Shipment')</th>
            <th>@lang('Commercial Invoice')</th>
            <th>@lang('Issued On')</th>
            <th class="text-end">@lang('EXP Value')</th>
            <th>@lang('Currency')</th>
            <th>@lang('Submit to Bank By')</th>
            <th>@lang('Submitted to Bank On')</th>
            <th>@lang('Money Due By')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($expforms as $item)
            <tr>
                <td>{{ $expforms->firstItem() + $loop->index }}</td>
                <td>{{ $item->exp_no }}</td>
                <td>{{ $item->shipment?->code }}</td>
                <td>{{ $item->commercialInvoice?->code }}</td>
                <td>{{ optional($item->issued_on)->format('d M Y') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->value, 4, 2) }}</td>
                <td>{{ $item->currency?->code }}</td>
                <td>{{ optional($item->submit_due_on)->format('d M Y') }}</td>
                <td>{{ ($item->submitted_on ? \Carbon\Carbon::parse($item->submitted_on)->format('d M Y') : $item->exp_state[1]) }}</td>
                <td>{{ optional($item->repatriation_due_on)->format('d M Y') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.expform.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.expform.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.expform.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.expform.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.expform.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No EXP Forms found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $expforms->links() }}</div>
