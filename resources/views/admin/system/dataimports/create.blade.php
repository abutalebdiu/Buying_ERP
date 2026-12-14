@extends('admin.layouts.app', ['title' => 'Upload a File to Import'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php use App\Support\Import; $sel = old('type', request('type')); @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="row g-3">
            <div class="col-xl-7">
                <div class="card">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-upload"></i></span>
                            <div>
                                <h5 class="erp-title">@lang('Upload a File to Import')</h5>
                                <div class="erp-sub">@lang('Every row is checked first. Nothing is saved until you press Import.')</div>
                            </div>
                        </div>
                        <a href="{{ route('admin.dataimport.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Data Imports')</a>
                    </div>
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> @lang('Please correct the highlighted fields.')</div>
                        @endif
                        <form method="POST" action="{{ route('admin.dataimport.store') }}" enctype="multipart/form-data" class="row g-3" id="importForm">
                            @csrf
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="type">@lang('What to Import') <span class="text-danger">*</span></label>
                                <select class="form-select @error('type') is-invalid @enderror" id="type" name="type" required>
                                    <option value="">@lang('Select')</option>
                                    @foreach (Import::TYPES as $k => [$label])<option value="{{ $k }}" @selected($sel === $k)>{{ __($label) }}</option>@endforeach
                                </select>
                                @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="file">@lang('CSV File') <span class="text-danger">*</span></label>
                                <input type="file" class="form-control @error('file') is-invalid @enderror" id="file" name="file" accept=".csv,text/csv" required>
                                @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">@lang('CSV only, up to 2 MB and :n rows.', ['n' => Import::MAX_ROWS])</div>
                            </div>
                            <div class="col-12">
                                <div class="form-text">টেমপ্লেট ডাউনলোড করে Excel-এ পূরণ করুন, তারপর Save As &gt; CSV UTF-8 দিয়ে সেভ করে এখানে আপলোড করুন। কোনো সারিতে ভুল থাকলে পুরো ফাইলের কিছুই ইমপোর্ট হবে না।</div>
                            </div>
                            <div class="col-12"><button class="btn btn-primary"><i class="bi bi-check2-circle"></i> @lang('Upload and Check')</button></div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-xl-5">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="erp-icon"><i class="bi bi-file-earmark-spreadsheet"></i></span>
                            <div><h5 class="erp-title">@lang('Templates')</h5><div class="erp-sub">@lang('Keep the first row as it is. Columns marked * must be filled.')</div></div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="accordion" id="importTemplates">
                            @foreach (Import::TYPES as $k => [$label, $cols])
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button {{ $sel === $k ? '' : 'collapsed' }} py-2 small" type="button" data-bs-toggle="collapse" data-bs-target="#tpl-{{ $k }}">{{ __($label) }}</button>
                                    </h2>
                                    <div id="tpl-{{ $k }}" class="accordion-collapse collapse {{ $sel === $k ? 'show' : '' }}" data-bs-parent="#importTemplates">
                                        <div class="accordion-body small">
                                            <ul class="ps-3 mb-2">
                                                @foreach ($cols as $col => [$req, $help])<li><code>{{ $col }}</code>@if ($req)<span class="text-danger">*</span>@endif: {{ __($help) }}</li>@endforeach
                                            </ul>
                                            <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.dataimport.template', $k) }}"><i class="bi bi-download"></i> @lang('Download Template')</a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
