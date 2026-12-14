@extends('admin.layouts.app',['title'=>$section->name])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">

    <div class="cms-hero mb-4">
        <div>
            <span class="cms-eyebrow">@lang('Website CMS')</span>
            <h3 class="mb-1">{{ __($section->name) }}</h3>
            <p class="mb-0">@lang('Update website content, media and repeatable items from one place. Changes appear immediately.')</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('home') }}" target="_blank" class="btn btn-light">
                <i class="las la-external-link-alt"></i> @lang('Preview Website')
            </a>
            @if (@$section->element)
                @if ($section->element->modal)
                    <a href="javascript:void(0)" class="btn btn-primary addBtn"><i class="las la-plus"></i>@lang('Add New Item')</a>
                @else
                    <a href="{{ route('admin.frontend.sections.element', $key) }}" class="btn btn-primary"><i class="las la-plus"></i>@lang('Add New Item')</a>
                @endif
            @endif
        </div>
    </div>

    @if (@$section->content)
        @if($content)
            <div class="mb-3 text-end">
                <button class="btn btn-sm btn-outline-danger confirmationBtn"
                    data-action="{{ route('admin.frontend.remove', $content->id) }}"
                    data-question="@lang('Delete this section content? The section will be hidden from the website.')">
                    <i class="la la-trash"></i> @lang('Delete Section Content')
                </button>
            </div>
        @endif
        <div class="row">
            <div class="col-lg-12 col-md-12 mb-30">
                <div class="card">
                    <div class="card-header cms-card-header">
                        <div>
                            <h5 class="mb-1">@lang('Section Content')</h5>
                            <small class="text-muted">@lang('Main text, buttons and media for this section')</small>
                        </div>
                        <span class="badge bg-success">@lang('Live')</span>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.frontend.sections.content', $key) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="type" value="content">
                            <div class="row">
                                @php
                                    $imgCount = 0;
                                @endphp
                                @foreach ($section->content as $k => $item)
                                    @if ($k == 'videos')
                                        @foreach ($item as $videoKey => $videoConfig)
                                            @php
                                                $currentVideo = @$content->data_values->$videoKey;
                                                $videoPath = $currentVideo ? asset('assets/videos/frontend/' . $key . '/' . $currentVideo) : null;
                                                $acceptedTypes = collect(explode(',', @$videoConfig->types ?: 'mp4,webm,ogg'))->map(fn($type) => 'video/' . trim($type))->implode(',');
                                            @endphp
                                            <div class="col-12">
                                                <input type="hidden" name="has_video" value="1">
                                                <div class="cms-video-box mb-4">
                                                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                                                        <div>
                                                            <label class="form-label fw-semibold mb-1">{{ __(keyToTitle($videoKey)) }}</label>
                                                            <div class="text-muted small">
                                                                @lang('Upload MP4, WebM or OGG. Maximum'): {{ round((@$videoConfig->max ?: 102400) / 1024) }} MB
                                                            </div>
                                                        </div>
                                                        <span class="badge {{ $currentVideo ? 'bg-success' : 'bg-secondary' }}">
                                                            {{ $currentVideo ? __('Video uploaded') : __('Using default video') }}
                                                        </span>
                                                    </div>
                                                    @if($currentVideo)
                                                        <video class="cms-video-preview mb-3" controls preload="metadata">
                                                            <source src="{{ $videoPath }}">
                                                        </video>
                                                    @endif
                                                    <input type="file" class="form-control" name="video_input[{{ $videoKey }}]" accept="{{ $acceptedTypes }}">
                                                    <small class="text-muted d-block mt-2">@lang('Selecting a new file will replace the current video.')</small>
                                                    @if($currentVideo)
                                                        <div class="form-check mt-3">
                                                            <input class="form-check-input" type="checkbox" value="1" name="remove_video[{{ $videoKey }}]" id="remove-{{ $videoKey }}">
                                                            <label class="form-check-label text-danger" for="remove-{{ $videoKey }}">@lang('Remove uploaded video and use default')</label>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    @elseif ($k == 'documents')
                                        @foreach ($item as $docKey => $docConfig)
                                            @php
                                                $currentDoc = @$content->data_values->$docKey;
                                                $docPath = $currentDoc ? asset('assets/documents/frontend/' . $key . '/' . $currentDoc) : null;
                                            @endphp
                                            <div class="col-12">
                                                <input type="hidden" name="has_document" value="1">
                                                <div class="cms-video-box mb-4">
                                                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                                                        <div>
                                                            <label class="form-label fw-semibold mb-1">{{ __(keyToTitle($docKey)) }} @lang('File')</label>
                                                            <div class="text-muted small">
                                                                @lang('Upload a PDF. Maximum'): {{ round((@$docConfig->max ?: 51200) / 1024) }} MB. @lang('If uploaded, the button opens this PDF instead of the URL below.')
                                                            </div>
                                                        </div>
                                                        <span class="badge {{ $currentDoc ? 'bg-success' : 'bg-secondary' }}">
                                                            {{ $currentDoc ? __('PDF uploaded') : __('No PDF (using URL)') }}
                                                        </span>
                                                    </div>
                                                    @if($currentDoc)
                                                        <a href="{{ $docPath }}" target="_blank" rel="noopener" class="d-inline-block mb-3">@lang('View current PDF')</a>
                                                    @endif
                                                    <input type="file" class="form-control" name="document_input[{{ $docKey }}]" accept="application/pdf,.pdf">
                                                    @if($currentDoc)
                                                        <div class="form-check mt-3">
                                                            <input class="form-check-input" type="checkbox" value="1" name="remove_document[{{ $docKey }}]" id="remove-doc-{{ $docKey }}">
                                                            <label class="form-check-label text-danger" for="remove-doc-{{ $docKey }}">@lang('Remove uploaded PDF')</label>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    @elseif ($k == 'images')
                                        @php
                                            $imgCount = collect($item)->count();
                                        @endphp
                                        @foreach ($item as $imgKey => $image)
                                            <div class="col-md-4">
                                                <input type="hidden" name="has_image" value="1">
                                                <div class="mb-3 form-group">
                                                    <label class="form-label fw-semibold">{{ __(keyToTitle(@$imgKey)) }}</label>
                                                    <x-image-uploader class="w-100" name="image_input[{{ @$imgKey }}]" :imagePath="getImage('assets/images/frontend/' . $key . '/' . @$content->data_values->$imgKey, @$section->content->images->$imgKey->size)" id="image-upload-input{{ $loop->index }}" :size="$section->content->images->$imgKey->size" :required="false" />
                                                </div>
                                            </div>
                                        @endforeach
                                        <div class="@if ($imgCount > 1) col-md-12 @else col-md-8 @endif">
                                            @push('divend')
                                            </div>
                                        @endpush
                                    @else
                                        @if ($k != 'images')
                                            @php
                                                $isOpt = is_string($item) && str_ends_with($item, '-optional');
                                                $item = $isOpt ? substr($item, 0, -9) : $item;
                                            @endphp
                                            @if ($item == 'icon')
                                                <div class="col-md-12">
                                                    <div class="form-group ">
                                                        <label class="form-label">{{ __(keyToTitle($k)) }}</label>
                                                        <div class="input-group">
                                                            <input type="text" class="form-control iconPicker icon" autocomplete="off" name="{{ $k }}" value="{{ @$content->data_values->$k }}" required>
                                                            <span class="input-group-text input-group-addon" data-icon="las la-home" role="iconpicker"></span>
                                                        </div>
                                                    </div>
                                                </div>
                                            @elseif($item == 'textarea')
                                                <div class="col-md-12">
                                                    <div class="mb-3 form-group">
                                                        <label class="form-label">{{ __(keyToTitle($k)) }}</label>
                                                        <textarea rows="10" class="form-control" name="{{ $k }}" {{ $isOpt ? '' : 'required' }}>{{ @$content->data_values->$k }}</textarea>
                                                    </div>
                                                </div>
                                            @elseif($item == 'textarea-nic')
                                                <div class="col-md-12">
                                                    <div class="mb-3 form-group">
                                                        <label class="form-label">{{ __(keyToTitle($k)) }}</label>
                                                        <textarea rows="10" class="form-control nicEdit" name="{{ $k }}">{{ @$content->data_values->$k }}</textarea>
                                                    </div>
                                                </div>
                                            @elseif($k == 'select')
                                                @php
                                                    $selectName = $item->name;
                                                @endphp
                                                <div class="col-md-12">
                                                    <div class="mb-3 form-group">
                                                        <label class="form-label">{{ __(keyToTitle(@$selectName)) }}</label>
                                                        <select class="form-control" name="{{ @$selectName }}">
                                                            @foreach ($item->options as $selectItemKey => $selectOption)
                                                                <option value="{{ $selectItemKey }}" @if (@$content->data_values->$selectName == $selectItemKey) selected @endif>{{ $selectOption }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                            @else
                                                <div class="col-md-12">
                                                    <div class="mb-3 form-group">
                                                        <label class="form-label">{{ __(keyToTitle($k)) }}</label>
                                                        <input type="text" class="form-control" name="{{ $k }}" value="{{ @$content->data_values->$k }}" {{ $isOpt ? '' : 'required' }} />
                                                    </div>
                                                </div>
                                            @endif
                                        @endif
                                    @endif
                                @endforeach
                                @stack('divend')
                            </div>
                            <div class="mb-3 form-group">
                                <button type="submit" class="btn btn-primary w-100"><i class="las la-save"></i> @lang('Save Changes')</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if (@$section->element)
        <div class="flex-wrap mb-3 d-flex justify-content-end">
            <div class="d-inline">
                <div class="input-group justify-content-end">
                    <input type="text" name="search_table" class="bg-white form-control" placeholder="@lang('Search')...">
                    <button class="btn btn-primary input-group-text"><i class="fa fa-search"></i></button>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header cms-card-header">
                        <div>
                            <h5 class="mb-1">@lang('Section Items')</h5>
                            <small class="text-muted">{{ $elements->count() }} @lang('items currently published')</small>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive--sm table-responsive">
                            <table class="table">
                                <thead class="table-light">
                                    <tr>
                                        <th>@lang('Action')</th>
                                        <th>@lang('SL')</th>
                                        @if (@$section->element->images)
                                            <th>@lang('Image')</th>
                                        @endif
                                        @foreach ($section->element as $k => $type)
                                            @if ($k != 'modal' && $k != 'seo_title')
                                                @if ($type == 'text' || $type == 'icon' || $type == 'text-optional' || (is_string($type) && (str_starts_with($type, 'select-from:') || str_starts_with($type, 'multi-select-from:'))))
                                                    <th>{{ __(keyToTitle($k === 'parent_id' ? 'parent' : preg_replace('/_ids?$/', '', $k))) }}</th>
                                                @elseif($k == 'select')
                                                    <th>{{ keyToTitle(@$section->element->$k->name) }}</th>
                                                @endif
                                            @endif
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="list">
                                    @forelse($elements as $data)
                                        <tr>
                                            <td>



                                                <div class="btn-group">
                                                <button type="button" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    @if ($section->element->modal)
                                                        @php
                                                            $images = [];
                                                            if (@$section->element->images) {
                                                                foreach ($section->element->images as $imgKey => $imgs) {
                                                                    $images[] = getImage('assets/images/frontend/' . $key . '/' . @$data->data_values->$imgKey, @$section->element->images->$imgKey->size);
                                                                }
                                                            }
                                                        @endphp
                                                       <li>
                                                        <button class="updateBtn" data-id="{{ $data->id }}" data-all="{{ json_encode($data->data_values) }}" @if (@$section->element->images) data-images="{{ json_encode($images) }}" @endif>
                                                            <i class="la la-pencil-alt"></i> @lang('Edit')
                                                        </button>
                                                       </li>
                                                    @else
                                                    <li>
                                                        <a href="{{ route('admin.frontend.sections.element', [$key, $data->id]) }}"><i class="la la-pencil-alt"></i> @lang('Edit')</a>

                                                    </li>
                                                    @endif
                                                    <li>
                                                        <button class="confirmationBtn" data-action="{{ route('admin.frontend.remove', $data->id) }}" data-question="@lang('Are you sure to remove this item?')"><i class="la la-trash"></i> @lang('Remove')</button>
                                                    </li>
                                                </ul>
                                            </div>
                                            </td>
                                            <td>{{ $loop->iteration }}</td>
                                            @if (@$section->element->images)
                                                @php $firstKey = collect($section->element->images)->keys()[0]; @endphp
                                                <td>
                                                    <div class="customer-details d-block">
                                                        <a href="javascript:void(0)" class="thumb">
                                                            <img src="{{ getImage('assets/images/frontend/' . $key . '/' . @$data->data_values->$firstKey, @$section->element->images->$firstKey->size) }}" alt="@lang('image')">
                                                        </a>
                                                    </div>
                                                </td>
                                            @endif
                                            @foreach ($section->element as $k => $type)
                                                @if ($k != 'modal' && $k != 'seo_title')
                                                    @if (is_string($type) && str_starts_with($type, 'multi-select-from:'))
                                                        @php
                                                            $refIds = array_map('intval', (array) @$data->data_values->$k);
                                                            $refNames = $refIds ? \App\Models\Setting\Frontend::whereIn('id', $refIds)->get()->map(fn($r) => @$r->data_values->title)->implode(', ') : '';
                                                        @endphp
                                                        <td>{{ $refNames ?: '-' }}</td>
                                                    @elseif (is_string($type) && str_starts_with($type, 'select-from:'))
                                                        @php
                                                            $refId = @$data->data_values->$k;
                                                            $refRow = $refId ? \App\Models\Setting\Frontend::find($refId) : null;
                                                        @endphp
                                                        <td>{{ @$refRow->data_values->title ?: '-' }}</td>
                                                    @elseif ($type == 'text' || $type == 'icon' || $type == 'text-optional')
                                                        @if ($type == 'icon')
                                                            <td>{!! \App\Lib\CmsText::html(@$data->data_values->$k) !!}</td>
                                                        @else
                                                            <td>{{ __(@$data->data_values->$k) }}</td>
                                                        @endif
                                                    @elseif($k == 'select')
                                                        @php
                                                            $dataVal = @$section->element->$k->name;
                                                        @endphp
                                                        <td>{{ @$data->data_values->$dataVal }}</td>
                                                    @endif
                                                @endif
                                            @endforeach
                                        </tr>
                                    @empty
                                        <tr>
                                            <td class="text-center text-muted" colspan="100%">{{ __($emptyMessage) }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Add METHOD MODAL --}}
        <div id="addModal" class="modal fade" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"> @lang('Add New') {{ __(keyToTitle($key)) }} @lang('Item')</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('admin.frontend.sections.content', $key) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="type" value="element">
                        <div class="modal-body">
                            @foreach ($section->element as $k => $type)
                                @if ($k != 'modal')
                                    @if ($type == 'icon')
                                        <div class="mb-3 form-group">
                                            <label class="form-label">{{ __(keyToTitle($k)) }}</label>
                                            <div class="input-group">
                                                <input type="text" class="form-control iconPicker icon" autocomplete="off" name="{{ $k }}" required>
                                                <span class="input-group-text input-group-addon" data-icon="las la-home" role="iconpicker"></span>
                                            </div>
                                        </div>
                                    @elseif($k == 'select')
                                        <div class="mb-3 form-group">
                                            <label class="form-label">{{ keyToTitle(@$section->element->$k->name) }}</label>
                                            <select class="form-control" name="{{ @$section->element->$k->name }}">
                                                @foreach ($section->element->$k->options as $selectKey => $options)
                                                    <option value="{{ $selectKey }}">{{ $options }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @elseif($k == 'images')
                                        @foreach ($type as $imgKey => $image)
                                            <input type="hidden" name="has_image" value="1">
                                            <div class="mb-3 form-group">
                                                <label class="form-label">{{ __(keyToTitle($k)) }}</label>

                                                <x-image-uploader class="w-100" name="image_input[{{ @$imgKey }}]" :imagePath="getImage('assets/images/frontend/' . $key . '/' . @$content->data_values->$imgKey, @$section->element->images->$imgKey->size)" id="addImage{{ $loop->index }}" :size="$section->element->images->$imgKey->size" />
                                            </div>
                                        @endforeach
                                    @elseif($type == 'textarea')
                                        <div class="mb-3 form-group">
                                            <label class="form-label">{{ __(keyToTitle($k)) }}</label>
                                            <textarea rows="4" class="form-control" name="{{ $k }}" required></textarea>
                                        </div>
                                    @elseif($type == 'textarea-nic')
                                        <div class="mb-3 form-group">
                                            <label class="form-label">{{ __(keyToTitle($k)) }}</label>
                                            <textarea rows="4" class="form-control nicEdit" name="{{ $k }}"></textarea>
                                        </div>
                                    @else
                                        <div class="mb-3 form-group">
                                            <label class="form-label">{{ __(keyToTitle($k)) }}</label>
                                            <input type="text" class="form-control" name="{{ $k }}" required />
                                        </div>
                                    @endif
                                @endif
                            @endforeach
                        </div>
                        <div class="modal-footer">
                            <button type="submit" class="btn btn-primary w-100">@lang('Submit')</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Update METHOD MODAL --}}
        <div id="updateBtn" class="modal fade" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"> @lang('Update') {{ __(keyToTitle($key)) }} @lang('Item')</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('admin.frontend.sections.content', $key) }}" class="edit-route" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="type" value="element">
                        <input type="hidden" name="id">
                        <div class="modal-body">
                            @foreach ($section->element as $k => $type)
                                @if ($k != 'modal')
                                    @if ($type == 'icon')
                                        <div class="mb-3 form-group">
                                            <label class="form-label">{{ keyToTitle($k) }}</label>
                                            <div class="input-group">
                                                <input type="text" class="form-control iconPicker icon" autocomplete="off" name="{{ $k }}" required>
                                                <span class="input-group-text input-group-addon" data-icon="las la-home" role="iconpicker"></span>
                                            </div>
                                        </div>
                                    @elseif($k == 'select')
                                        <div class="mb-3 form-group">
                                            <label class="form-label">{{ keyToTitle(@$section->element->$k->name) }}</label>
                                            <select class="form-control" name="{{ @$section->element->$k->name }}">
                                                @foreach ($section->element->$k->options as $selectKey => $options)
                                                    <option value="{{ $selectKey }}">{{ $options }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @elseif($k == 'images')
                                        @foreach ($type as $imgKey => $image)
                                            <input type="hidden" name="has_image" value="1">
                                            <div class="mb-3 form-group">
                                                <label class="form-label">{{ __(keyToTitle($k)) }}</label>

                                                <x-image-uploader class="w-100" :imagePath="getImage('', $section->element->images->$imgKey->size)" name="image_input[{{ @$imgKey }}]" id="updateImage{{ $loop->index }}" :size="$section->element->images->$imgKey->size" :required="false" />

                                            </div>
                                        @endforeach
                                    @elseif($type == 'textarea')
                                        <div class="mb-3 form-group">
                                            <label class="form-label">{{ keyToTitle($k) }}</label>
                                            <textarea rows="4" class="form-control" name="{{ $k }}" required></textarea>
                                        </div>
                                    @elseif($type == 'textarea-nic')
                                        <div class="mb-3 form-group">
                                            <label class="form-label">{{ keyToTitle($k) }}</label>
                                            <textarea rows="4" class="form-control nicEdit" name="{{ $k }}"></textarea>
                                        </div>
                                    @else
                                        <div class="mb-3 form-group">
                                            <label class="form-label">{{ keyToTitle($k) }}</label>
                                            <input type="text" class="form-control" name="{{ $k }}" required />
                                        </div>
                                    @endif
                                @endif
                            @endforeach
                        </div>

                        <div class="modal-footer">
                            <button type="submit" class="btn btn-primary w-100">@lang('Submit')</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
    {{-- if section element end --}}

    <x-confirmation-modal />
    </div>

@endsection



@push('style')
    <style>
        .cms-hero {
            align-items: center;
            background: linear-gradient(135deg, #35152b 0%, #75114f 60%, #a62b77 100%);
            border-radius: 18px;
            box-shadow: 0 18px 45px rgba(117, 17, 79, .18);
            color: #fff;
            display: flex;
            gap: 24px;
            justify-content: space-between;
            padding: 28px;
        }
        .cms-hero p {
            color: rgba(255, 255, 255, .78);
            max-width: 720px;
        }
        .cms-eyebrow {
            color: #f4bfdc;
            display: block;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .14em;
            margin-bottom: 7px;
            text-transform: uppercase;
        }
        .cms-card-header {
            align-items: center;
            background: #fff;
            display: flex;
            justify-content: space-between;
            padding: 18px 22px;
        }
        .cms-video-box {
            background: #f8f3f6;
            border: 1px solid #ead9e3;
            border-radius: 14px;
            padding: 20px;
        }
        .cms-video-preview {
            background: #111;
            border-radius: 12px;
            display: block;
            max-height: 360px;
            width: 100%;
        }
        @media (max-width: 767px) {
            .cms-hero {
                align-items: flex-start;
                flex-direction: column;
                padding: 22px;
            }
        }
    </style>
@endpush

@push('style-lib')
    <link href="{{ asset('assets/admin/css/fontawesome-iconpicker.min.css') }}" rel="stylesheet">
@endpush

@push('script-lib')
    <script src="{{ asset('assets/admin/js/fontawesome-iconpicker.js') }}"></script>
@endpush

@push('script')
    <script>
        (function($) {
            "use strict";
            $('.addBtn').on('click', function() {
                var modal = $('#addModal');
                modal.modal('show');
            });

            $('.updateBtn').on('click', function() {
                var modal = $('#updateBtn');
                modal.find('input[name=id]').val($(this).data('id'));

                var obj = $(this).data('all');
                var images = $(this).data('images');

                var imagePreviews = modal.find('.image-upload-preview');


                if (images) {

                    for (var i = 0; i < images.length; i++) {

                        var imgloc = images[i];

                        console.log(imgloc);
                        $(imagePreviews[i]).css("background-image", "url(" + imgloc + ")");
                    }
                }
                $.each(obj, function(index, value) {
                    modal.find('[name=' + index + ']').val(value);
                });
                modal.modal('show');
            });

            $('#updateBtn').on('shown.bs.modal', function(e) {
                $(document).off('focusin.modal');
            });
            $('#addModal').on('shown.bs.modal', function(e) {
                $(document).off('focusin.modal');
            });
            $('.iconPicker').iconpicker().on('iconpickerSelected', function(e) {
                $(this).closest('.form-group').find('.iconpicker-input').val(`<i class="${e.iconpickerValue}"></i>`);
            });
        })(jQuery);
    </script>
@endpush
