{{--
    A list of related records under a show page (a party's contacts, a visit's members ...),
    with Add / View / Edit / Delete that come back to this page afterwards.
    Expects: title, route (resource name), rows, columns [label => fn ($row) => value],
    addQuery (fields to preselect on the add form), optional icon, optional rowActions (fn ($row) => html
    built by our own code, never from user input) for extra buttons such as Verify,
    optional locked (true: the parent is fixed, e.g. an issued factory PO, so no Add / Edit / Delete),
    optional addable (false: no Add, while saved rows keep Edit / Delete),
    optional addMany [route name, params] for an "Add Several" form that takes many rows at once.
--}}
@php
    $here = '/' . ltrim(request()->path(), '/');
    $back = ['return_to' => $here];
    $locked = (bool) ($locked ?? false);
    $addable = (bool) ($addable ?? true);
@endphp
<div class="card mt-3">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="erp-icon erp-icon-sm"><i class="{{ $icon ?? 'bi bi-collection' }}"></i></span>
            <h6 class="erp-title mb-0">@lang($title) <span class="badge bg-light text-dark ms-1">{{ $rows->count() }}</span></h6>
        </div>
        <div class="d-flex gap-2">
        @if (! $locked && $addable && ! empty($addMany) && Route::has($addMany[0]) && adminCan($addMany[0]))
            <a href="{{ route($addMany[0], $addMany[1] ?? []) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-list-ol"></i> @lang('Add Several')
            </a>
        @endif
        @if (! $locked && $addable && Route::has("admin.$route.create") && adminCan("admin.$route.create"))
            <a href="{{ route("admin.$route.create", array_merge($addQuery ?? [], $back)) }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> @lang('Add')
            </a>
        @endif
        </div>
    </div>
    <div class="card-body p-0">
        @if ($rows->isEmpty())
            <div class="erp-empty py-4 text-center text-muted"><i class="bi bi-inbox"></i> @lang('Nothing added yet.')</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>@lang('SL')</th>
                            @foreach ($columns as $label => $value)
                                <th>@lang($label)</th>
                            @endforeach
                            <th class="text-end">@lang('Action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                @foreach ($columns as $label => $value)
                                    @php $v = $value($row); @endphp
                                    <td>
                                        @if ($label === 'Status')
                                            <span class="badge bg-{{ statusButton($v) }}">{{ $v }}</span>
                                        @else
                                            {{ $v }}
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-end text-nowrap">
                                    @isset($rowActions) {!! $rowActions($row) !!} @endisset
                                    @if (Route::has("admin.$route.show") && adminCan("admin.$route.show"))
                                        <a href="{{ route("admin.$route.show", $row->id) }}" class="btn btn-sm btn-outline-secondary" title="@lang('View')"><i class="bi bi-eye"></i></a>
                                    @endif
                                    @if (! $locked && Route::has("admin.$route.edit") && adminCan("admin.$route.edit"))
                                        <a href="{{ route("admin.$route.edit", array_merge([$row->id], $back)) }}" class="btn btn-sm btn-outline-primary" title="@lang('Edit')"><i class="bi bi-pencil"></i></a>
                                    @endif
                                    @if (! $locked && Route::has("admin.$route.destroy") && adminCan("admin.$route.destroy"))
                                        <a href="javascript:;" class="btn btn-sm btn-outline-danger" title="@lang('Delete')"
                                           onclick="return confirmDelete('{{ route("admin.$route.destroy", array_merge([$row->id], $back)) }}')"><i class="bi bi-trash"></i></a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
