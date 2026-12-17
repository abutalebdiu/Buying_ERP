@extends('admin.layouts.app', ['title' => 'Production on Phone'])
@include('admin.quality.floor._style')
@section('panel')
<div class="floor">
    <a href="{{ route('admin.floor.index') }}" class="small"><i class="bi bi-arrow-left"></i> @lang('On the Floor')</a>

    <div class="card floor-card my-2">
        <div class="card-body">
            @if ($pos->isEmpty())
                <p class="text-muted text-center mb-0">@lang('No issued factory PO on a running order.')</p>
            @else
            <form method="POST" action="{{ route('admin.floor.saveproduction') }}" enctype="multipart/form-data" class="d-grid gap-3" data-prod-form>
                @csrf
                <div>
                    <label class="form-label" for="factory_po_id">@lang('Factory PO') <span class="text-danger">*</span></label>
                    <select id="factory_po_id" name="factory_po_id" class="form-select form-select-lg @error('factory_po_id') is-invalid @enderror @error('order_id') is-invalid @enderror @error('factory_id') is-invalid @enderror" required>
                        <option value="">@lang('Select One')</option>
                        @foreach ($pos as $p)
                            <option value="{{ $p->id }}" @selected((string) old('factory_po_id') === (string) $p->id)>{{ $p->code }} · {{ $p->oid }} · {{ $p->factory }}</option>
                        @endforeach
                    </select>
                    @foreach (['factory_po_id', 'order_id', 'factory_id'] as $f) @error($f)<div class="invalid-feedback">{{ $message }}</div>@enderror @endforeach
                </div>
                <div>
                    <span class="form-label d-block">@lang('Stage') <span class="text-danger">*</span></span>
                    <div class="btn-group w-100 stage-pick" role="group">
                        @foreach ($stages as $k => $v)
                            <input type="radio" class="btn-check" name="stage" id="stage_{{ $k }}" value="{{ $k }}" @checked(old('stage', 'sewing') === $k) required>
                            <label class="btn btn-outline-primary" for="stage_{{ $k }}">@lang($v)</label>
                        @endforeach
                    </div>
                    @error('stage')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label" for="qty">@lang('Qty (pcs)') <span class="text-danger">*</span></label>
                        <input id="qty" type="number" name="qty" min="1" step="1" inputmode="numeric" required value="{{ old('qty') }}" class="form-control form-control-lg @error('qty') is-invalid @enderror">
                        @error('qty')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="defect_qty">@lang('Defects (pcs)') <span class="text-danger">*</span></label>
                        <input id="defect_qty" type="number" name="defect_qty" min="0" step="1" inputmode="numeric" required value="{{ old('defect_qty', 0) }}" class="form-control form-control-lg @error('defect_qty') is-invalid @enderror">
                        @error('defect_qty')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label" for="report_on">@lang('Report Date') <span class="text-danger">*</span></label>
                        <input id="report_on" type="date" name="report_on" required max="{{ now()->toDateString() }}" value="{{ old('report_on', now()->toDateString()) }}" class="form-control @error('report_on') is-invalid @enderror">
                        @error('report_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="color_id">@lang('Colour')</label>
                        <select id="color_id" name="color_id" class="form-select @error('color_id') is-invalid @enderror" data-colors='@json($colors->map(fn ($g) => $g->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values()))'>
                            <option value="">@lang('All colours')</option>
                        </select>
                        @error('color_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div>
                    <label class="form-label" for="remarks">@lang('Remarks')</label>
                    <input id="remarks" type="text" name="remarks" maxlength="1000" value="{{ old('remarks') }}" class="form-control @error('remarks') is-invalid @enderror">
                </div>
                @if ($canPhoto)
                    <div>
                        <label class="form-label" for="files"><i class="bi bi-camera"></i> @lang('Photos')</label>
                        <input id="files" type="file" name="files[]" accept="image/*" capture="environment" multiple class="form-control @error('files') is-invalid @enderror @error('files.*') is-invalid @enderror">
                        @error('files')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @foreach ($errors->get('files.*') as $m)<div class="invalid-feedback d-block">{{ $m[0] }}</div>@endforeach
                    </div>
                @endif
                <button class="btn btn-primary big-btn"><i class="bi bi-check2-circle"></i> @lang('Save Production')</button>
            </form>
            @endif
        </div>
    </div>

    <h6 class="mt-3">@lang('Reported today')</h6>
    <div class="card floor-card">
        <ul class="list-group list-group-flush small">
            @forelse ($today as $t)
                <li class="list-group-item d-flex justify-content-between">
                    <span>{{ $t->oid }} · {{ $t->factory }} · @lang($stages[$t->stage ?? ''] ?? $t->stage)</span>
                    <strong>{{ number_format((float) $t->qty) }}</strong>
                </li>
            @empty
                <li class="list-group-item text-muted">@lang('Nothing reported today yet.')</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection

@push('script')
<script>
(function () {
    var po = document.getElementById('factory_po_id'), color = document.getElementById('color_id');
    if (!po || !color) return;
    var map = JSON.parse(color.dataset.colors || '{}'), old = @json((string) old('color_id'));
    function fill() {
        var list = map[po.value] || [];
        color.innerHTML = '<option value="">' + @json(__('All colours')) + '</option>';
        list.forEach(function (c) { var o = document.createElement('option'); o.value = c.id; o.textContent = c.name; if (String(c.id) === old) o.selected = true; color.appendChild(o); });
    }
    po.addEventListener('change', function () { old = ''; fill(); });
    fill();
})();
</script>
@endpush
