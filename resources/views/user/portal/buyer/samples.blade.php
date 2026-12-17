@extends('user.layouts.app')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="mb-0">@lang('Samples')</h5>
            <small class="text-muted">@lang('Look at each sample we sent, then approve it or tell us what to change.')</small>
        </div>
        <div class="btn-group btn-group-sm">
            <a href="{{ route('user.buyer.samples') }}" class="btn {{ request('show') === 'all' ? 'btn-outline-primary' : 'btn-primary' }}">@lang('Sent to you')</a>
            <a href="{{ route('user.buyer.samples', ['show' => 'all']) }}" class="btn {{ request('show') === 'all' ? 'btn-primary' : 'btn-outline-primary' }}">@lang('All')</a>
        </div>
    </div>

    @forelse ($samples as $m)
        <div class="card mb-3">
            <div class="card-header py-2 d-flex flex-wrap justify-content-between gap-2">
                <span><strong>{{ $m->code }}</strong> · {{ $m->style_no }} · {{ $m->type }}</span>
                @include('user.portal.status', ['value' => $m->result ?: 'pending', 'label' => $results[$m->result ?? ''] ?? 'Waiting for your answer'])
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-5 small">
                        <div>@lang('Qty'): {{ number_format((float) $m->qty) }}</div>
                        <div>@lang('Sent on'): {{ $m->sent_on ? showDateTime($m->sent_on, 'd M Y') : __('Not sent yet') }}</div>
                        @if ($m->courier || $m->awb_no)
                            <div>@lang('Courier'): {{ $m->courier }} {{ $m->awb_no ? '· AWB ' . $m->awb_no : '' }}</div>
                        @endif
                        <div class="mt-2">@include('user.portal.files', ['files' => $files[$m->id] ?? [], 'empty' => __('No photos shared.')])</div>
                    </div>
                    <div class="col-12 col-md-7">
                        @foreach ($comments[$m->id] ?? [] as $c)
                            <div class="border rounded p-2 mb-2 small">
                                <div class="d-flex justify-content-between">
                                    <strong>{{ $c->party_id ? __('You') : __('Our team') }}</strong>
                                    <span class="text-muted">{{ showDateTime($c->commented_on, 'd M Y') }}</span>
                                </div>
                                @if ($c->result)<div>@include('user.portal.status', ['value' => $c->result, 'label' => $results[$c->result ?? ''] ?? null])</div>@endif
                                <div style="white-space: pre-line">{{ $c->comment }}</div>
                            </div>
                        @endforeach

                        @if ($m->sent_on)
                            <form method="POST" action="{{ route('user.buyer.sample.answer', $m->id) }}">
                                @csrf
                                <div class="row g-2 align-items-start">
                                    <div class="col-12 col-sm-5">
                                        <label class="form-label small mb-1" for="result{{ $m->id }}">@lang('Your answer') <span class="text-danger">*</span></label>
                                        <select id="result{{ $m->id }}" name="result" class="form-select form-select-sm" required>
                                            <option value="">@lang('Select One')</option>
                                            @foreach ($results as $k => $v)
                                                <option value="{{ $k }}" @selected(old('result') === $k)>@lang($v)</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-7">
                                        <label class="form-label small mb-1" for="comment{{ $m->id }}">@lang('Comment')</label>
                                        <textarea id="comment{{ $m->id }}" name="comment" rows="2" maxlength="2000" class="form-control form-control-sm"
                                                  placeholder="@lang('Needed unless you approve as is')"></textarea>
                                    </div>
                                </div>
                                <button class="btn btn-primary btn-sm mt-2"><i class="bi bi-send"></i> @lang('Send Answer')</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="card"><div class="card-body text-center text-muted py-4">@lang('No samples to look at.')</div></div>
    @endforelse
    {{ $samples->links() }}
@endsection
