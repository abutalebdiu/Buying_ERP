{{-- Saved views of a report page: a list to open, and "Save this view" for the page's current filters.
     Include with ['code' => 'route name without admin.'] where Board::VIEWS lists it. --}}
@php
    $me = (int) auth('admin')->id();
    $savedViews = adminCan('admin.savedview.open')
        ? \App\Models\Dashboard\SavedReport::query()->where('report_code', $code)
            ->where(fn ($q) => $q->where('admin_id', $me)->orWhere('is_shared', 1))->orderBy('name')->limit(30)->get(['id', 'name', 'is_shared', 'admin_id'])
        : collect();
@endphp
@if (adminCan('admin.savedview.open') || adminCan('admin.savedview.store'))
    <div class="d-inline-flex gap-2 erp-saved-views">
        @if (adminCan('admin.savedview.open'))
            <div class="dropdown">
                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-bookmark"></i> @lang('Saved Views') <span class="badge bg-light text-dark border">{{ $savedViews->count() }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end small">
                    @forelse ($savedViews as $sv)
                        <li><a class="dropdown-item" href="{{ route('admin.savedview.open', $sv->id) }}">{{ $sv->name }}
                            @if ($sv->is_shared)<span class="badge bg-info-subtle text-info-emphasis ms-1">@lang('Shared')</span>@endif
                            @if ((int) $sv->admin_id !== $me)<span class="text-muted ms-1">· @lang('by someone else')</span>@endif</a></li>
                    @empty
                        <li><span class="dropdown-item-text text-muted">@lang('No saved views for this page yet.')</span></li>
                    @endforelse
                    @if (adminCan('admin.savedview.index'))
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('admin.savedview.index', ['page_code' => $code]) }}"><i class="bi bi-list-ul"></i> @lang('Manage saved views')</a></li>
                    @endif
                </ul>
            </div>
        @endif
        @if (adminCan('admin.savedview.store'))
            <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#saveViewModal"><i class="bi bi-bookmark-plus"></i> @lang('Save This View')</button>
        @endif
    </div>

    @if (adminCan('admin.savedview.store'))
        <div class="modal fade" id="saveViewModal" tabindex="-1" aria-labelledby="saveViewTitle" aria-hidden="true">
            <div class="modal-dialog">
                <form class="modal-content text-start" method="POST" action="{{ route('admin.savedview.store') }}" id="saveViewForm">
                    @csrf
                    <input type="hidden" name="report_code" value="{{ $code }}">
                    <input type="hidden" name="query" value="{{ request()->getQueryString() }}">
                    <div class="modal-header">
                        <h5 class="modal-title" id="saveViewTitle">@lang('Save This View')</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="@lang('Close')"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">@lang('Keeps this page with the filters you have chosen now, so you can open it again in one click.')</p>
                        <div class="mb-3">
                            <label class="form-label" for="save_view_name">@lang('View Name') <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="save_view_name" name="name" required minlength="2" maxlength="191" value="{{ old('report_code') === $code ? old('name') : '' }}">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <input type="hidden" name="is_shared" value="0">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="save_view_shared" name="is_shared">
                            <label class="form-check-label" for="save_view_shared">@lang('Share with everyone who may open this page')</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">@lang('Cancel')</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> @lang('Save View')</button>
                    </div>
                </form>
            </div>
        </div>
        @push('script')
            <script>
                // The page's filters as chosen now: the address plus the filter forms on the page (list filters are not in the address).
                document.getElementById('saveViewForm')?.addEventListener('submit', function () {
                    const q = new URLSearchParams(window.location.search);
                    document.querySelectorAll('form[method="GET"], form[method="get"]').forEach(f => {
                        new FormData(f).forEach((v, k) => { if (typeof v === 'string') { v.trim() === '' ? q.delete(k) : q.set(k, v); } });
                    });
                    this.querySelector('input[name="query"]').value = q.toString();
                });
            </script>
        @endpush
        @if ($errors->has('name') && old('report_code') === $code)
            @push('script')
                <script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('saveViewModal')).show());</script>
            @endpush
        @endif
    @endif
@endif
