@extends('admin.layouts.app', ['title' => 'Data Import'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        use App\Support\Import;
        $d = $dataimport;
        $color = ['imported' => 'success', 'checked' => 'info', 'has_errors' => 'danger'][$d->stage ?? ''] ?? 'secondary';
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-file-earmark-arrow-up"></i></span>
                    <div>
                        <h5 class="erp-title">{{ __(Import::TYPES[$d->type ?? ''][0] ?? $d->type) }}: {{ $d->original_name }}</h5>
                        <div class="erp-sub"><span class="badge bg-{{ $color }}">{{ __(Import::STAGES[$d->stage ?? ''] ?? $d->stage) }}</span>
                            · @lang(':n row(s)', ['n' => (int) $d->rows_total])
                            @if ($d->stage === 'imported') · @lang(':n imported on :d by :u', ['n' => $d->rows_ok, 'd' => optional($d->imported_at)->format('d M Y h:i A'), 'u' => optional($d->importedBy)->name])@endif
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.dataimport.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul"></i> @lang('Data Imports')</a>
                    @if ($d->stage === 'checked' && adminCan('admin.dataimport.run') && ! $fileGone)
                        <form method="POST" action="{{ route('admin.dataimport.run', $d->id) }}" onsubmit="this.querySelector('button').disabled = true">
                            @csrf
                            <button class="btn btn-success btn-sm"><i class="bi bi-box-arrow-in-down"></i> @lang('Import :n Row(s)', ['n' => (int) $d->rows_total])</button>
                        </form>
                    @endif
                    @if ($d->stage !== 'imported' && adminCan('admin.dataimport.create'))
                        <a href="{{ route('admin.dataimport.create', ['type' => $d->type]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-upload"></i> @lang('Upload Again')</a>
                    @endif
                    @if ($d->stage !== 'imported' && adminCan('admin.dataimport.destroy'))
                        <a href="javascript:;" class="btn btn-outline-danger btn-sm" onclick="return confirmDelete('{{ route('admin.dataimport.destroy', $d->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a>
                    @endif
                </div>
            </div>
            @if ($errors_list)
                <div class="card-body">
                    <div class="alert alert-danger mb-0">
                        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle"></i> @lang(':n problem(s) found. Nothing can be imported until the file is fixed.', ['n' => count($errors_list)])</div>
                        <ul class="mb-0 small ps-3" id="importErrors">
                            @foreach (array_slice($errors_list, 0, 100) as $e)<li>{{ $e }}</li>@endforeach
                        </ul>
                        @if (count($errors_list) > 100)<div class="small mt-1">@lang('And :n more.', ['n' => count($errors_list) - 100])</div>@endif
                    </div>
                </div>
            @elseif ($d->stage === 'checked')
                <div class="card-body pb-0"><div class="alert alert-info small mb-0"><i class="bi bi-info-circle"></i> @lang('All rows are fine. Look over the preview, then press Import. All rows are saved together; if one fails, none is saved.')</div></div>
            @endif
        </div>

        <div class="card mt-3">
            <div class="card-header">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-table"></i></span>
                    <div><h5 class="erp-title">@lang('Preview')</h5><div class="erp-sub">@lang('The first :n row(s) of the file.', ['n' => count($preview)])</div></div>
                </div>
            </div>
            <div class="card-body">
                @if ($fileGone)
                    <div class="text-muted small">@lang('The file is no longer on the server.')</div>
                @elseif (! $preview)
                    <div class="text-muted small">@lang('No rows to show.')</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm small align-middle mb-0">
                            <thead class="table-light"><tr><th>@lang('Row')</th>@foreach ($columns as $c)<th class="text-start">{{ $c }}</th>@endforeach</tr></thead>
                            <tbody>
                            @foreach ($preview as $r)
                                <tr><td class="text-muted">{{ $r['_line'] }}</td>@foreach ($columns as $c)<td class="text-start">{{ \Illuminate\Support\Str::limit((string) $r[$c], 60) }}</td>@endforeach</tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
            <div class="card-footer erp-audit d-flex flex-wrap gap-4">
                <span><i class="bi bi-person-plus"></i> @lang('Uploaded') {{ optional($d->created_at)->format('d M Y h:i A') }} @lang('by') {{ optional($d->entryuser)->name ?? '-' }}</span>
            </div>
        </div>
    </div>
@endsection
