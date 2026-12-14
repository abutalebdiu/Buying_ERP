{{-- The table alone, so the ajax endpoint can return just this. --}}
<table id="example" class="table table-striped table-bordered" style="width:100%">
                    <thead>
                        <tr>
                            <th>Action</th>
                            <th>#</th>
                            <th>Name</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($salarytypes as $item)
                            <tr>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a href="{{ route('admin.salarytype.edit', $item->id) }}" class="dropdown-item"><i class="bi bi-pencil-fill"></i> @lang('Edit')</a>
                                            </li>
                                            <li>
                                                <a href="javascript:;" class="dropdown-item text-danger" onclick="return confirmDelete('{{ route('admin.salarytype.destroy', $item->id) }}')"><i class="bi bi-trash-fill"></i> @lang('Delete')</a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td>{{ $salarytypes->firstItem() + $loop->index }}</td>
                                <td>{{ $item->name }}</td>
                            </tr>
                        @endforeach

                    </tbody>

                </table>

{{ $salarytypes->links() }}
