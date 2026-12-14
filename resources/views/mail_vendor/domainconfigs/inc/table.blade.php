{{-- The table alone, so the ajax endpoint can return just this. --}}
<table id="example" class="table table-striped table-bordered" style="width:100%">
                        <thead>
                            <tr>
                                <th>@lang('Action')</th>
                                <th>#</th>
                                <th>@lang('Title')</th>
                                <th>@lang('Domain Name')</th>
                                <th>@lang('Note')</th>
                                <th>@lang('Config')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($domainconfigs as $item)
                                <tr>
                                    <td>
                                        <div class="btn-group">
                                            <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                                <i class="fa-solid fa-ellipsis-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li>
                                                    <a href="{{ route('admin.setting.edit.email', $item->id) }}"
                                                        class="dropdown-item"><i class="bi bi-pencil-fill"></i> @lang('Edit')</a>
                                                </li>
                                                <li>
                                                    <a href="javascript:;" class="dropdown-item text-danger"
                                                        onclick="return confirmDelete('{{ route('admin.domainconfig.destroy', $item->id) }}')"><i class="bi bi-trash-fill"></i> @lang('Delete')</a>
                                                </li>
                                            </ul>
                                        </div>
                                    </td>
                                    <td>{{ $domainconfigs->firstItem() + $loop->index }}</td>
                                    <td>{{ $item->title }}</td>
                                    <td>{{ $item->domain }}</td>
                                    <td>{{ $item->note }}</td>

                                    <td>
                                          {{ $item->config }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>

                    </table>

{{ $domainconfigs->links() }}
