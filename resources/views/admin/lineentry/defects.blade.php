@extends('admin.layouts.app', ['title' => 'Add Defects'])
@push('style-lib')
    @once <link rel="stylesheet" href="{{ assetv('assets/admin/css/erp-crud.css') }}"> @endonce
@endpush
@section('panel')
    @php
        $count = max($rows, count((array) old('rows', [])) ? max(array_keys((array) old('rows', []))) + 1 : 0);
        $bad = fn ($f) => $errors->has($f) ? ' is-invalid' : '';
        $sev = ['critical' => 'Critical', 'major' => 'Major', 'minor' => 'Minor'];
        $taken = $saved->pluck('defect_code_id')->map(fn ($v) => (string) $v)->all();
    @endphp
    <div class="erp-crud erp-style-{{ config('crud.style', 'a') }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3">
                    <span class="erp-icon"><i class="bi bi-bug"></i></span>
                    <div><h5 class="erp-title">@lang('Add Defects') · {{ $insp->code ?? ('#' . $insp->id) }}</h5>
                        <div class="erp-sub">@lang('All defects found, one row each. Rows left empty are skipped; a blank severity takes the defect\'s own.')
                            · @lang('already recorded') {{ $saved->count() }} ({{ $saved->sum('qty') }} @lang('found'))</div></div>
                </div>
                <a href="{{ route('admin.inspection.show', $insp->id) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> @lang('Back to inspection')</a>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger py-2">@foreach (collect($errors->all())->unique()->take(6) as $e)<div>{{ $e }}</div>@endforeach</div>
                @endif
                <form method="POST" action="{{ route('admin.inspection.savedefects', $insp->id) }}">
                    @csrf
                    <div class="table-responsive">
                        <table class="table table-sm align-middle" id="defRows">
                            <thead class="table-light"><tr>
                                <th style="width:40px">#</th><th>@lang('Defect') <span class="text-danger">*</span></th><th style="width:150px">@lang('Severity')</th>
                                <th style="width:120px">@lang('Found') <span class="text-danger">*</span></th><th>@lang('Remark')</th>
                            </tr></thead>
                            <tbody>
                            @for ($i = 0; $i < $count; $i++)
                                @php $f = fn ($k) => "rows.$i.$k"; $o = fn ($k) => old("rows.$i.$k"); @endphp
                                <tr>
                                    <td class="text-muted">{{ $i + 1 }}</td>
                                    <td><select name="rows[{{ $i }}][defect_code_id]" class="form-select form-select-sm{{ $bad($f('defect_code_id')) }}">
                                        <option value="">@lang('Select one')</option>
                                        @foreach ($codes as $c)
                                            <option value="{{ $c->id }}" @selected((string) $o('defect_code_id') === (string) $c->id) @disabled(in_array((string) $c->id, $taken, true))>{{ collect([$c->code, $c->name])->filter()->implode(' - ') }}{{ $c->severity ? ' (' . __($sev[$c->severity ?? ''] ?? $c->severity) . ')' : '' }}{{ in_array((string) $c->id, $taken, true) ? ' · ' . __('already recorded') : '' }}</option>
                                        @endforeach
                                    </select></td>
                                    <td><select name="rows[{{ $i }}][severity]" class="form-select form-select-sm{{ $bad($f('severity')) }}">
                                        <option value="">@lang('As the defect')</option>
                                        @foreach ($sev as $k => $v)<option value="{{ $k }}" @selected($o('severity') === $k)>@lang($v)</option>@endforeach
                                    </select></td>
                                    <td><input type="number" min="1" step="1" name="rows[{{ $i }}][qty]" value="{{ $o('qty') }}" class="form-control form-control-sm text-end js-q{{ $bad($f('qty')) }}"></td>
                                    <td><input type="text" maxlength="191" name="rows[{{ $i }}][remark]" value="{{ $o('remark') }}" class="form-control form-control-sm{{ $bad($f('remark')) }}"></td>
                                </tr>
                            @endfor
                            </tbody>
                            <tfoot><tr class="fw-semibold"><td colspan="3" class="text-end">@lang('Total found in these rows')</td><td class="text-end" id="defTotal">0</td><td></td></tr></tfoot>
                        </table>
                    </div>
                    <button class="btn btn-primary"><i class="bi bi-check2"></i> @lang('Save Defects')</button>
                </form>
            </div>
        </div>
    </div>
@endsection
@push('script')
<script>
(function () {
    const t = document.getElementById('defRows');
    const sum = () => document.getElementById('defTotal').textContent = [...t.querySelectorAll('.js-q')].reduce((s, i) => s + (parseInt(i.value) || 0), 0);
    t.addEventListener('input', sum); sum();
})();
</script>
@endpush
