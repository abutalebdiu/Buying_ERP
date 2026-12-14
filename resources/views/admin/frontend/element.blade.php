@extends('admin.layouts.app')
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <div class="cms-element-hero mb-4">
        <div>
            <span>@lang('Website CMS')</span>
            <h3 class="mb-1">{{ __($title) }}</h3>
            <p class="mb-0">{{ @$data ? __('Update this item and publish the changes immediately.') : __('Create a new item for this website section.') }}</p>
        </div>
        <a href="{{ route('admin.frontend.sections', $key) }}" class="btn btn-light">
            <i class="las la-arrow-left"></i> @lang('Back to Section')
        </a>
    </div>
    <div class="row">
        <div class="col-md-12 mb-30">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin.frontend.sections.content', $key) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="type" value="element">
                        @if (@$data)
                            <input type="hidden" name="id" value="{{ $data->id }}">
                        @endif
                        <div class="row">
                            @php
                                $imgCount = 0;
                            @endphp
                            @foreach ($section->element as $k => $content)
                                @if ($k == 'images')
                                    @php
                                        $imgCount = collect($content)->count();
                                    @endphp
                                    @foreach ($content as $imgKey => $image)
                                        <div class="col-md-4">
                                            <input type="hidden" name="has_image[]" value="1">
                                            <div class="mb-3 form-group">
                                                <label class="form-label">{{ __(keyToTitle($imgKey)) }}</label>

                                                <x-image-uploader class="w-100" :imagePath="getImage('assets/images/frontend/' . $key . '/' . @$data->data_values->$imgKey, @$section->element->images->$imgKey->size)" name="image_input[{{ @$imgKey }}]" id="image-upload-input{{ $loop->index }}" :size="$section->element->images->$imgKey->size" :required="false" />

                                            </div>
                                        </div>
                                    @endforeach
                                    <div class="@if ($imgCount > 1) col-md-12 @else col-md-8 @endif">
                                        @push('divend')
                                        </div>
                                    @endpush
                                @elseif ($k == 'galleries')
                                    @foreach ($content as $galKey => $galConfig)
                                        @php $currentGallery = (array) @$data->data_values->$galKey; @endphp
                                        <div class="col-md-12">
                                            <input type="hidden" name="has_gallery" value="1">
                                            <div class="mb-3 form-group">
                                                <label class="form-label">{{ __(keyToTitle($galKey)) }} @lang('Images') <small class="text-muted">(@lang('multiple'))</small></label>
                                                <input type="file" class="form-control" name="gallery_input[{{ $galKey }}][]" accept="image/png,image/jpeg,image/webp" multiple>
                                                <small class="text-muted d-block mt-1">@lang('Select several images at once (JPG, PNG or WebP). Up to') {{ @$galConfig->max_files ?: 30 }} @lang('images, max') {{ round((@$galConfig->max_kb ?: 10240) / 1024) }} MB @lang('each.')</small>
                                                @if ($currentGallery)
                                                    <div class="d-flex flex-wrap gap-3 mt-3">
                                                        @foreach ($currentGallery as $file)
                                                            <label class="border rounded p-1 text-center" style="width:110px;cursor:pointer">
                                                                <img src="{{ asset('assets/images/frontend/' . $key . '/gallery/' . $file) }}" alt="" style="width:100%;height:76px;object-fit:cover;border-radius:4px">
                                                                <span class="d-block small text-danger mt-1"><input type="checkbox" name="remove_gallery[{{ $galKey }}][]" value="{{ $file }}"> @lang('Remove')</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                @elseif ($k == 'documents')
                                    @foreach ($content as $docKey => $docConfig)
                                        @php
                                            $currentDoc = @$data->data_values->$docKey;
                                            $docPath = $currentDoc ? asset('assets/documents/frontend/' . $key . '/' . $currentDoc) : null;
                                        @endphp
                                        <div class="col-md-12">
                                            <input type="hidden" name="has_document" value="1">
                                            <div class="mb-3 form-group">
                                                <label class="form-label">{{ __(keyToTitle($docKey)) }} @lang('File (PDF)')</label>
                                                <input type="file" class="form-control" name="document_input[{{ $docKey }}]" accept="application/pdf,.pdf">
                                                <small class="text-muted d-block mt-1">@lang('PDF only. Maximum'): {{ round((@$docConfig->max ?: 51200) / 1024) }} MB</small>
                                                @if ($currentDoc)
                                                    <div class="mt-2">
                                                        <a href="{{ $docPath }}" target="_blank" rel="noopener">@lang('View current PDF')</a>
                                                        <div class="form-check d-inline-block ms-3">
                                                            <input class="form-check-input" type="checkbox" value="1" name="remove_document[{{ $docKey }}]" id="remove-doc-{{ $docKey }}">
                                                            <label class="form-check-label text-danger" for="remove-doc-{{ $docKey }}">@lang('Remove PDF')</label>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                @elseif($content == 'icon')
                                    <div class="mb-3 form-group">
                                        <label class="form-label">{{ keyToTitle($k) }}</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control iconPicker icon" autocomplete="off" name="{{ $k }}" required>
                                            <span class="input-group-text input-group-addon" data-icon="las la-home" role="iconpicker"></span>
                                        </div>
                                    </div>
                                @elseif (is_string($content) && (str_starts_with($content, 'select-from:') || str_starts_with($content, 'multi-select-from:')))
                                    @php
                                        $isMulti = str_starts_with($content, 'multi-select-from:');
                                        $refSection = substr($content, $isMulti ? 18 : 12);
                                        if ($refSection === 'product_categories') {
                                            $refRows = \App\Lib\ProductCategories::tree();
                                            if ($k === 'parent_id' && @$data) {
                                                $blocked = \App\Lib\ProductCategories::withDescendants($data->id, $refRows);
                                                $refRows = $refRows->reject(fn($r) => in_array($r['id'], $blocked, true));
                                            }
                                        } else {
                                            $refRows = \App\Models\Setting\Frontend::where('data_keys', $refSection . '.element')->orderBy('id')->get()
                                                ->map(fn($r) => ['id' => $r->id, 'title' => @$r->data_values->title, 'depth' => 0]);
                                        }
                                        $selected = $isMulti ? array_map('intval', (array) @$data->data_values->$k) : [];
                                        $label = $k === 'parent_id' ? 'Parent' : preg_replace('/_ids?$/', '', $k);
                                    @endphp
                                    <div class="col-md-12">
                                        <div class="mb-3 form-group">
                                            {{-- No `for`: this names a group of checkboxes, not one control,
                                                 and $refRow does not exist until the loop below starts. --}}
                                            <label class="form-label">{{ __(keyToTitle($label)) }}</label>
                                            @if ($isMulti)
                                                <div class="border rounded p-3" style="max-height:240px;overflow:auto">
                                                    @foreach ($refRows as $refRow)
                                                        <div class="form-check" style="margin-left: {{ $refRow['depth'] * 22 }}px">
                                                            <input class="form-check-input" type="checkbox" name="{{ $k }}[]" value="{{ $refRow['id'] }}" id="{{ $k }}-{{ $refRow['id'] }}" @checked(in_array($refRow['id'], $selected, true))>
                                                            <label class="form-check-label" for="{{ $k }}-{{ $refRow['id'] }}">{{ $refRow['depth'] ? '↳ ' : '' }}{{ $refRow['title'] }}</label>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <small class="text-muted">@lang('Tick every category this item belongs to.')</small>
                                            @else
                                                <select class="form-control" name="{{ $k }}">
                                                    <option value="">{{ $k === 'parent_id' ? __('-- None (top level) --') : __('-- None --') }}</option>
                                                    @foreach ($refRows as $refRow)
                                                        <option value="{{ $refRow['id'] }}" @selected(@$data->data_values->$k == $refRow['id'])>{{ str_repeat('— ', $refRow['depth']) }}{{ $refRow['title'] }}</option>
                                                    @endforeach
                                                </select>
                                            @endif
                                            @if ($refRows->isEmpty() && $k !== 'parent_id')
                                                <small class="text-muted d-block">@lang('Add items first in') <a href="{{ route('admin.frontend.sections', $refSection) }}">{{ keyToTitle($refSection) }}</a>.</small>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    @php
                                        $isOpt = is_string($content) && str_ends_with($content, '-optional');
                                        $content = $isOpt ? substr($content, 0, -9) : $content;
                                    @endphp
                                    @if ($content == 'textarea')
                                        <div class="col-md-12">
                                            <div class="mb-3 form-group">
                                                <label class="form-label">{{ __(keyToTitle($k)) }}</label>
                                                <textarea rows="10" class="form-control" name="{{ $k }}" {{ $isOpt ? '' : 'required' }}>{{ @$data->data_values->$k }}</textarea>
                                            </div>
                                        </div>
                                    @elseif($content == 'textarea-nic')
                                        <div class="col-md-12">
                                            <div class="mb-3 form-group">
                                                <label class="form-label">{{ __(keyToTitle($k)) }}</label>
                                                <textarea rows="10" class="form-control nicEdit" name="{{ $k }}">{{ @$data->data_values->$k }}</textarea>
                                            </div>
                                        </div>
                                    @elseif($k == 'selects')
                                        @foreach ($content as $selectKey => $selectValue)
                                            @php
                                                $selectName = $selectValue->name;
                                            @endphp
                                            <div class="col-md-12">
                                                <div class="mb-3 form-group">
                                                    <label class="form-label">{{ __(keyToTitle(@$selectName)) }}</label>
                                                    <select class="form-control" name="{{ @$selectName }}" required>
                                                        @foreach ($selectValue->options as $selectItemKey => $selectOption)
                                                            <option value="{{ $selectItemKey }}" @if (@$data->data_values->$selectName == $selectItemKey) selected @endif>{{ __($selectOption) }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        @endforeach
                                    @else
                                        <div class="col-md-12">
                                            <div class="mb-3 form-group">
                                                <label class="form-label">{{ __(keyToTitle($k)) }}</label>
                                                <input type="text" class="form-control" name="{{ $k }}" value="{{ @$data->data_values->$k }}" {{ $isOpt ? '' : 'required' }} />
                                            </div>
                                        </div>
                                    @endif
                                @endif
                            @endforeach
                            @stack('divend')
                        </div>

                        <div class="mb-3 form-group">
                            <button type="submit" class="btn btn-primary w-100 h-45"><i class="las la-save"></i> {{ @$data ? __('Save Changes') : __('Publish Item') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection

@push('style')
    <style>
        .cms-element-hero {
            align-items: center;
            background: linear-gradient(135deg, #35152b, #75114f);
            border-radius: 18px;
            color: #fff;
            display: flex;
            justify-content: space-between;
            gap: 20px;
            padding: 26px;
        }
        .cms-element-hero span {
            color: #f4bfdc;
            display: block;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .14em;
            margin-bottom: 7px;
            text-transform: uppercase;
        }
        .cms-element-hero p { color: rgba(255,255,255,.78); }
        @media (max-width: 767px) {
            .cms-element-hero { align-items: flex-start; flex-direction: column; }
        }
    </style>
@endpush

@push('breadcrumb-plugins')
    <div class="flex-wrap gap-2 d-flex justify-content-end align-items-center">
        <x-back route="{{ route('admin.frontend.sections', $key) }}"></x-back>
    </div>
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
            $('.iconPicker').iconpicker().on('iconpickerSelected', function(e) {
                $(this).closest('.form-group').find('.iconpicker-input').val(`<i class="${e.iconpickerValue}"></i>`);
            });
        })(jQuery);
    </script>
@endpush
