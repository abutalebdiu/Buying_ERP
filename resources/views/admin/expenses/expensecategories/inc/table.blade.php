{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table table-bordered table-hover table-striped">
    <thead class="table-light">
        <tr>
            <th>@lang('Action')</th>
            <th>@lang('SL')</th>
            <th>@lang('Name')</th>
            <th>@lang('Status')</th>
        </tr>
    </thead>
    <tbody>
        @forelse($expensecategories as $category)
            <tr>
                <td>
                    <div class="btn-group">
                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="{{ route('admin.expensecategory.edit', $category->id) }}">
                                    <i class="bi bi-pencil"></i> @lang('Edit')
                                </a>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item text-danger confirmationBtn"
                                    data-question="@lang('Are you sure to remove this category? Expenses already filed against it will show no category.')"
                                    data-action="{{ route('admin.expensecategory.destroy', $category->id) }}">
                                    <i class="fa fa-trash-alt"></i> @lang('Remove')
                                </button>
                            </li>
                        </ul>
                    </div>
                </td>
                <td> {{ $expensecategories->firstItem() + $loop->index }} </td>
                <td> {{ $category->name }} </td>
                <td>
                    <span class="btn btn-{{ statusButton($category->status) }} btn-sm">{{ $category->status }}</span>
                </td>
            </tr>
        @empty
            <tr>
                <td class="text-center text-muted" colspan="100%">@lang('No Data Found')</td>
            </tr>
        @endforelse
    </tbody>
</table>

{{ $expensecategories->links() }}
