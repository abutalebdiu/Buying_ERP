{{-- The table alone, so the ajax endpoint can return just this. --}}
<table class="table">
                            <thead class="table-light">
                                <tr>
                                    <th>@lang('Action')</th>
                                    <th>@lang('Extension')</th>
                                    <th>@lang('Status')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($extensions as $extension)
                                    <tr>
                                        <td>
                                            <div class="btn-group">
                                                <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li>
                                                        <button type="button" class="editBtn"
                                                            data-name="{{ __($extension->name) }}"
                                                            data-shortcode="{{ json_encode($extension->shortcode) }}"
                                                            data-action="{{ route('admin.extensions.update', $extension->id) }}">
                                                            <i class="la la-cogs"></i> @lang('Configure')
                                                        </button>
                                                    </li>
                                                    <li>
                                                        <button type="button" class="helpBtn"
                                                            data-description="{{ __($extension->description) }}"
                                                            data-support="{{ __($extension->support) }}">
                                                            <i class="la la-question"></i> @lang('Help')
                                                        </button>
                                                    </li>
                                                    @if ($extension->status == Status::DISABLE)
                                                        <li>
                                                            <button type="button" class="confirmationBtn"
                                                                data-action="{{ route('admin.extensions.status', $extension->id) }}"
                                                                data-question="@lang('Are you sure to enable this extension?')">
                                                                <i class="la la-eye"></i> @lang('Enable')
                                                            </button>
                                                        </li>
                                                    @else
                                                        <button type="button" class="confirmationBtn"
                                                            data-action="{{ route('admin.extensions.status', $extension->id) }}"
                                                            data-question="@lang('Are you sure to disable this extension?')">
                                                            <i class="la la-eye-slash"></i> @lang('Disable')
                                                        </button>
                                                    @endif

                                                </ul>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="user">
                                                <div class="thumb"><img
                                                        src="{{ getImage(getFilePath('extensions') . '/' . $extension->image, getFileSize('extensions')) }}"
                                                        alt="{{ __($extension->name) }}" class="plugin_bg"></div>
                                                <span class="name">{{ __($extension->name) }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            @php
                                                echo $extension->statusBadge;
                                            @endphp
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

{{ $extensions->links() }}
