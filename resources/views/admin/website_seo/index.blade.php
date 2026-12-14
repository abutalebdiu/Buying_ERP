@extends('admin.layouts.app', ['title' => 'SEO & Tracking'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush

@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    @php $canSave = adminCan('admin.websiteseo.update'); @endphp

    <form action="{{ route('admin.websiteseo.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <fieldset @disabled(!$canSave)>
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-table"></i></span><div><h5 class="erp-title">@lang('Google & Facebook codes')</h5></div></div></div>
                <div class="card-body">
                    <p class="text-muted small">@lang('Leave a box empty to switch that service off. Visits by signed-in staff are not counted.')</p>
                    <div class="row g-3">
                        @foreach (\App\Lib\Tracking::FIELDS as $key => [$label, $pattern, $example])
                            <x-form-field :label="$label" :name="$key">
                                <input type="text" name="{{ $key }}" class="form-control" maxlength="300"
                                       value="{{ old($key, $settings[$key] ?? '') }}" placeholder="{{ $example }}" autocomplete="off">
                            </x-form-field>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('AI assistants')</h6></div>
                <div class="card-body">
                    <p class="text-muted small">@lang('Written into robots.txt. Well-behaved crawlers follow it; it does not force anyone.')</p>
                    <div class="row g-3">
                        @foreach (\App\Lib\AiCrawlers::GROUPS as $key => $group)
                            <x-form-field :label="$group['label']" :name="$key" :hint="$group['hint']">
                                <select name="{{ $key }}" class="form-control">
                                    <option value="allow">@lang('Allow')</option>
                                    <option value="block" @selected(old($key, $settings[$key] ?? '') === 'block')>@lang('Block')</option>
                                </select>
                            </x-form-field>
                        @endforeach
                    </div>
                    <p class="small mb-0 mt-3">
                        <a href="{{ route('robots') }}" target="_blank" rel="noopener">robots.txt</a> ·
                        <a href="{{ route('llms') }}" target="_blank" rel="noopener">llms.txt</a>
                    </p>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('Default share image')</h6></div>
                <div class="card-body">
                    <p class="text-muted small">@lang('Shown when a page without its own picture is shared on Facebook or WhatsApp. It is cut to 1200 × 630.')</p>
                    <img src="{{ $shareImage }}" alt="@lang('Current share image')" class="img-fluid border rounded mb-3" style="max-width: 360px">
                    <label class="form-label" for="image">@lang('Upload a new image')</label>
                    <input type="file" name="image" id="image" class="form-control" accept="image/jpeg,image/png,image/webp">
                    @if (!empty($settings['image']))
                        <div class="form-check mt-2">
                            <input type="checkbox" class="form-check-input" name="remove_image" value="1" id="remove_image">
                            <label class="form-check-label" for="remove_image">@lang('Go back to the standard image')</label>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h6 class="mb-0">@lang('Page titles and descriptions')</h6></div>
                <div class="card-body">
                    <p class="text-muted small">@lang('An empty box uses the text shown in grey. Google shows about 60 characters of a title and 160 of a description. Products and events have their own fields under Edit Website Content.')</p>
                    @foreach (\App\Lib\Seo::PAGES as $route => $page)
                        @php $key = str_replace('.', '-', $route); @endphp
                        <div class="border-bottom pb-3 mb-3">
                            <div class="d-flex justify-content-between mb-2">
                                <strong>@lang($page['label'])</strong>
                                <a href="{{ route($route) }}" target="_blank" rel="noopener" class="small">@lang('Open page')</a>
                            </div>
                            <label class="form-label" for="title-{{ $key }}">@lang('Title')</label>
                            <input type="text" id="title-{{ $key }}" name="pages[{{ $key }}][title]" class="form-control mb-2" maxlength="120"
                                   value="{{ old("pages.$key.title", $settings['pages'][$route]['title'] ?? '') }}" placeholder="{{ $page['title'] }}">
                            <label class="form-label" for="description-{{ $key }}">@lang('Description')</label>
                            <textarea id="description-{{ $key }}" name="pages[{{ $key }}][description]" class="form-control" rows="2" maxlength="300"
                                      placeholder="{{ $page['description'] }}">{{ old("pages.$key.description", $settings['pages'][$route]['description'] ?? '') }}</textarea>
                        </div>
                    @endforeach
                    @if ($canSave)
                        <button type="submit" class="btn btn-primary">@lang('Save')</button>
                    @endif
                </div>
            </div>
        </fieldset>
    </form>
    </div>
@endsection

@push('breadcrumb-plugins')
    <a href="{{ route('sitemap') }}" target="_blank" rel="noopener" class="btn btn-outline-primary">@lang('View sitemap')</a>
@endpush
