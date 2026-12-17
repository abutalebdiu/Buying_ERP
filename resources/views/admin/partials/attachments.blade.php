{{--
    Files on a record (photos, scanned papers, test reports ...), shown on its page.
    Expects: type (the key in App\Support\Attachments, e.g. 'lc') and record (the model).
    Seeing the list needs the record's show permission; adding or removing needs its update permission.
--}}
@php
    $attType = $type;
    $attFiles = \App\Models\System\Attachment::for($attType, (int) $record->getKey())->latest('id')->with('uploader')->get();
    $attChange = \App\Support\Attachments::canChange($attType);
    $attMax = \App\Support\Attachments::maxMb();
    $attMaxText = is_infinite($attMax) ? '' : rtrim(rtrim(number_format($attMax, 1), '0'), '.') . ' MB';
    $attAccept = collect(\App\Support\Attachments::EXTENSIONS)->map(fn ($e) => '.' . $e)->implode(',');
    $attPortal = in_array($attType, \App\Support\Portal::FILE_TYPES, true);
    $attParties = $attPortal ? \Illuminate\Support\Facades\DB::table('users')->whereIn('id', $attFiles->pluck('party_id')->filter()->unique())
        ->get(['id', 'company_name', 'name'])->mapWithKeys(fn ($u) => [$u->id => $u->company_name ?: $u->name]) : collect();
    $attPortalButton = function ($a) use ($attPortal, $attChange, $attParties) {
        if (! $attPortal) {
            return '';
        }
        if ($a->party_id) {
            return '<span class="badge bg-info-subtle text-info-emphasis" title="' . e(__('Sent by the party from the portal')) . '"><i class="bi bi-person-up"></i> '
                . e($attParties[$a->party_id ?? ''] ?? __('Party')) . '</span>';
        }
        $badge = $a->portal
            ? '<i class="bi bi-eye"></i> ' . e(__('In portal'))
            : '<i class="bi bi-eye-slash"></i> ' . e(__('Staff only'));
        if (! $attChange) {
            return '<span class="badge bg-' . ($a->portal ? 'success' : 'secondary') . '">' . $badge . '</span>';
        }

        return '<form action="' . e(route('admin.attachment.portal', $a->id)) . '" method="POST" class="d-inline">' . csrf_field()
            . '<button class="btn btn-sm btn-' . ($a->portal ? 'success' : 'outline-secondary') . ' py-0" title="'
            . e($a->portal ? __('Click to hide from the portal') : __('Show in portal')) . '">' . $badge . '</button></form>';
    };
    $attIcon = fn ($a) => match ($a->extension()) {
        'pdf' => 'bi bi-file-earmark-pdf text-danger',
        'xls', 'xlsx', 'csv' => 'bi bi-file-earmark-spreadsheet text-success',
        'doc', 'docx' => 'bi bi-file-earmark-word text-primary',
        'zip' => 'bi bi-file-earmark-zip',
        default => 'bi bi-file-earmark',
    };
@endphp
@if (\App\Support\Attachments::canView($attType))
<div class="card mt-3" id="attachments">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="erp-icon erp-icon-sm"><i class="bi bi-paperclip"></i></span>
            <h6 class="erp-title mb-0">@lang('Files & Photos') <span class="badge bg-light text-dark ms-1">{{ $attFiles->count() }}</span></h6>
        </div>
    </div>
    <div class="card-body">
        @if ($attChange)
            <form action="{{ route('admin.attachment.store', [$attType, $record->getKey()]) }}" method="POST" enctype="multipart/form-data"
                  class="row g-2 align-items-end mb-3">
                @csrf
                <div class="col-md-6">
                    <label class="form-label small mb-1">@lang('Choose files or take a photo')</label>
                    <input type="file" name="files[]" multiple required accept="{{ $attAccept }},image/*"
                           class="form-control form-control-sm @error('files') is-invalid @enderror @error('files.*') is-invalid @enderror">
                    @error('files')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @foreach ($errors->get('files.*') as $msgs)
                        <div class="invalid-feedback d-block">{{ $msgs[0] }}</div>
                    @endforeach
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">@lang('Kind')</label>
                    <select name="category" class="form-select form-select-sm">
                        <option value="">@lang('Auto (photo or document)')</option>
                        @foreach (\App\Support\Attachments::CATEGORIES as $c)
                            <option value="{{ $c }}">@lang($c)</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-primary btn-sm w-100"><i class="bi bi-upload"></i> @lang('Add Files')</button>
                </div>
                <div class="col-12 form-text mt-1">
                    @lang('Up to 10 files at a time'){{ $attMaxText ? ', ' . __('each at most') . ' ' . $attMaxText : '' }}.
                    @lang('Taken'): {{ implode(', ', \App\Support\Attachments::EXTENSIONS) }}.
                </div>
            </form>
        @endif

        @if ($attPortal)
            <div class="form-text mb-2"><i class="bi bi-info-circle"></i>
                @lang('Files stay with staff until you press Show in portal. Files the buyer or factory sends show their name.')</div>
        @endif
        @if ($attFiles->isEmpty())
            <div class="erp-empty py-3 text-center text-muted"><i class="bi bi-inbox"></i> @lang('No files yet.')</div>
        @else
            @php $attImages = $attFiles->filter->isImage(); $attDocs = $attFiles->reject->isImage(); @endphp
            @if ($attImages->isNotEmpty())
                <div class="d-flex flex-wrap gap-2 mb-3">
                    @foreach ($attImages as $a)
                        <div class="border rounded p-1 text-center" style="width:132px">
                            <a href="{{ route('admin.attachment.download', $a->id) }}" target="_blank" rel="noopener">
                                <img src="{{ route('admin.attachment.download', $a->id) }}" alt="{{ $a->file_name }}" loading="lazy"
                                     style="width:120px;height:90px;object-fit:cover" class="rounded">
                            </a>
                            <div class="small text-truncate" title="{{ $a->file_name }}">{{ $a->file_name }}</div>
                            @if ($attPortal)<div class="my-1">{!! $attPortalButton($a) !!}</div>@endif
                            @if ($attChange)
                                <form action="{{ route('admin.attachment.destroy', $a->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('{{ __('Remove this file?') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-link btn-sm text-danger p-0"><i class="bi bi-trash"></i> @lang('Remove')</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
            @if ($attDocs->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>@lang('File')</th>
                                <th>@lang('Kind')</th>
                                <th class="text-end">@lang('Size')</th>
                                <th>@lang('Added By')</th>
                                <th>@lang('Added On')</th>
                                @if ($attPortal)<th>@lang('Portal')</th>@endif
                                <th class="text-end">@lang('Action')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attDocs as $a)
                                <tr>
                                    <td><i class="{{ $attIcon($a) }}"></i>
                                        <a href="{{ route('admin.attachment.download', $a->id) }}" target="_blank" rel="noopener">{{ $a->file_name }}</a></td>
                                    <td>@lang($a->category)</td>
                                    <td class="text-end">{{ $a->size_kb >= 1024 ? number_format($a->size_kb / 1024, 1) . ' MB' : $a->size_kb . ' KB' }}</td>
                                    <td>{{ $a->uploader?->name ?: $a->uploader?->username }}</td>
                                    <td>{{ $a->created_at?->format('d M Y') }}</td>
                                    @if ($attPortal)<td>{!! $attPortalButton($a) !!}</td>@endif
                                    <td class="text-end">
                                        @if ($attChange)
                                            <form action="{{ route('admin.attachment.destroy', $a->id) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('{{ __('Remove this file?') }}')">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </div>
</div>
@endif
