@php
    $canShow   = adminCan('admin.product.show');
    $canEdit   = adminCan('admin.product.edit');
    $canDelete = adminCan('admin.product.destroy');
    $price     = fn ($v) => $v === null ? '—' : showAmount($v);
@endphp

<table class="table table-bordered table-hover table-striped align-middle" id="productsTable">
    <thead>
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Product Name')</th>
            <th>@lang('Code No')</th>
            <th>@lang('Category')</th>
            <th>@lang('Brand')</th>
            <th>@lang('Origin')</th>
            <th class="text-end">@lang('Purchase Price')</th>
            <th class="text-end">@lang('Sale Price')</th>
            <th class="text-end">@lang('Stock')</th>
            <th>@lang('Status')</th>
        </tr>
    </thead>
    <tbody>
        @forelse($products as $item)
            @php $stock = (float) ($stockMap[$item->id] ?? 0); @endphp
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu">
                            @if ($canShow)
                                <li>
                                    <a href="{{ route('admin.product.show', $item->id) }}">
                                        <i class="bi bi-eye"></i> @lang('Show')
                                    </a>
                                </li>
                            @endif
                            @if ($canEdit)
                                <li>
                                    <a href="{{ route('admin.product.edit', $item->id) }}">
                                        <i class="bi bi-pencil"></i> @lang('Edit')
                                    </a>
                                </li>
                            @endif
                            @if ($canDelete)
                                <li>
                                    <button class="dropdown-item text-danger confirmationBtn"
                                        data-action="{{ route('admin.product.destroy', $item->id) }}"
                                        data-question="@lang('Are you sure to Delete this Product?')" type="button">
                                        <i class="fa fa-trash"></i> @lang('Delete')
                                    </button>
                                </li>
                            @endif
                        </ul>
                    </div>
                </td>
                <td>{{ $products->firstItem() + $loop->index }}</td>
                <td style="text-align: left; white-space: normal; min-width: 220px">
                    @if ($canShow)
                        <a href="{{ route('admin.product.show', $item->id) }}">{{ $item->name }}</a>
                    @else
                        {{ $item->name }}
                    @endif
                </td>
                <td>{{ $item->code ?: '—' }}</td>
                <td>{{ $item->category?->name ?: '—' }}</td>
                <td>{{ $item->brand?->name ?: '—' }}</td>
                <td>{{ $item->country?->name ?: '—' }}</td>
                <td class="text-end">{{ $price($item->purchase_price) }}</td>
                <td class="text-end">{{ $price($item->sale_price) }}</td>
                <td class="text-end">
                    <span class="badge bg-{{ $stock > 0 ? 'success' : ($stock < 0 ? 'danger' : 'secondary') }}">
                        {{ $stock + 0 }}
                    </span>
                </td>
                <td>
                    <span class="badge bg-{{ $item->status === 'Active' ? 'success' : 'secondary' }}">{{ __($item->status) }}</span>
                </td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="11">{{ __($emptyMessage) }}</td>
            </tr>
        @endforelse
    </tbody>
</table><!-- table end -->

{{-- Rendered inside the ajax container so the links refresh with the table --}}
@if ($products->total())
    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mt-3">
        <small class="text-muted">
            @lang('Showing') {{ $products->firstItem() }}–{{ $products->lastItem() }} @lang('of') {{ $products->total() }}
        </small>
        {{ $products->links() }}
    </div>
@endif
