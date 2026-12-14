@extends('admin.layouts.app', ['title' => 'Terms & Conditions'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
    <p class="text-muted">
        @lang('Terms marked "Selected by default" are ticked automatically on a new document. You can still untick or reword them there.')
        @lang('Changes here do not alter documents already saved.')
    </p>

    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2"><div class="d-flex align-items-center gap-3"><span class="erp-icon"><i class="bi bi-grid"></i></span><div><h5 class="erp-title">@lang('Add New Term')</h5></div></div></div>
                <div class="card-body">
                    <form action="{{ route('admin.documentterm.store') }}" method="POST">
                        @csrf
                        @include('admin.setting.partials.document_term_fields', ['term' => null, 'key' => 'new'])
                        <button type="submit" class="btn btn-primary w-100">@lang('Add Term')</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            @forelse ($terms as $term)
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-2 align-items-start">
                            <div class="me-auto">
                                <h6 class="mb-1">{{ $term->title }}</h6>
                                <div class="mb-2" style="white-space: pre-line">{{ $term->body }}</div>
                                @foreach ($term->applies_to ?? [] as $type)
                                    <span class="badge bg-secondary">{{ __($types[$type] ?? $type) }}</span>
                                @endforeach
                                @if ($term->is_default)
                                    <span class="badge bg-success">@lang('Selected by default')</span>
                                @endif
                                @unless ($term->status)
                                    <span class="badge bg-danger">@lang('Inactive')</span>
                                @endunless
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse"
                                data-bs-target="#term-{{ $term->id }}">
                                <i class="fa fa-edit"></i> @lang('Edit')
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger confirmationBtn"
                                data-question="@lang('Delete this term? Saved documents keep their copy.')"
                                data-action="{{ route('admin.documentterm.destroy', $term->id) }}">
                                <i class="fa fa-trash-alt"></i> @lang('Remove')
                            </button>
                        </div>

                        <div class="collapse mt-3 border-top pt-3" id="term-{{ $term->id }}">
                            <form action="{{ route('admin.documentterm.update', $term->id) }}" method="POST">
                                @csrf
                                @method('PUT')
                                @include('admin.setting.partials.document_term_fields', ['key' => $term->id])
                                <button type="submit" class="btn btn-primary">@lang('Save Changes')</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="card"><div class="card-body text-center text-muted">@lang('No terms added yet.')</div></div>
            @endforelse

            <div class="mt-3">{{ $terms->links() }}</div>
        </div>
    </div>

    <x-destroy-confirmation-modal />
    </div>
@endsection
