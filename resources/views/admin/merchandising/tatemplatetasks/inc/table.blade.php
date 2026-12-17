{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('T&A Template')</th>
            <th>@lang('Name')</th>
            <th>@lang('Counted From')</th>
            <th class="text-end">@lang('Days (+ after, - before)')</th>
            <th>@lang('Role')</th>
            <th class="text-end">@lang('Sort')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($tatemplatetasks as $item)
            <tr>
                <td>{{ $tatemplatetasks->firstItem() + $loop->index }}</td>
                <td>{{ $item->ta_template_id }}</td>
                <td>{{ $item->name }}</td>
                <td>{{ ['order_date' => 'Order date', 'confirmed_on' => 'Order confirmation', 'ex_factory' => 'First ex-factory date'][$item->base ?? ''] ?? $item->base }}</td>
                <td class="text-end">{{ $item->offset_days }}</td>
                <td>{{ optional($item->role)->name }}</td>
                <td class="text-end">{{ $item->sort }}</td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.tatemplatetask.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.tatemplatetask.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.tatemplatetask.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.tatemplatetask.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.tatemplatetask.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No T&A Template Tasks found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $tatemplatetasks->links() }}</div>
