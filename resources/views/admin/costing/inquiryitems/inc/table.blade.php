{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Inquiry')</th>
            <th>@lang('Style')</th>
            <th class="text-end">@lang('Qty')</th>
            <th>@lang('UOM')</th>
            <th class="text-end">@lang('Target Price')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($inquiryitems as $item)
            <tr>
                <td>{{ $inquiryitems->firstItem() + $loop->index }}</td>
                <td>{{ optional($item->inquiry)->code }}</td>
                <td>{{ optional($item->style)->style_no }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->qty, 3, 2) }}</td>
                <td>{{ collect([optional($item->uom)->code, optional($item->uom)->name])->filter()->implode(' - ') }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->target_price, 4, 2) }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.inquiryitem.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.inquiryitem.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.inquiryitem.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.inquiryitem.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.inquiryitem.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Inquiry Items found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $inquiryitems->links() }}</div>
