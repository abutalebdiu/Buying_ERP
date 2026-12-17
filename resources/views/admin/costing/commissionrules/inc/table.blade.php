{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Commission Agreement')</th>
            <th>@lang('Scope')</th>
            <th>@lang('Applies To')</th>
            <th>@lang('Basis')</th>
            <th class="text-end">@lang('Rate')</th>
            <th class="text-end">@lang('From Qty')</th>
            <th class="text-end">@lang('Priority')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($commissionrules as $item)
            <tr>
                <td>{{ $commissionrules->firstItem() + $loop->index }}</td>
                <td>{{ optional($item->commissionAgreement)->code }}</td>
                <td>{{ ['all' => 'Whole agreement', 'product_category' => 'Product category', 'style' => 'Style'][$item->scope ?? ''] ?? $item->scope }}</td>
                <td>{{ $item->scope_label }}</td>
                <td>{{ ['percent' => 'Percent of FOB', 'per_piece' => 'Per piece', 'per_dozen' => 'Per dozen', 'per_order' => 'Per order (fixed)'][$item->basis ?? ''] ?? $item->basis }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->rate, 6, 2) }}</td>
                <td class="text-end">{{ \App\Lib\ErpFormat::number($item->min_qty, 3, 2) }}</td>
                <td class="text-end">{{ $item->priority }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.commissionrule.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.commissionrule.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.commissionrule.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.commissionrule.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.commissionrule.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Commission Rules found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $commissionrules->links() }}</div>
