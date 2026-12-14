{{-- Which page opens after sign-in (setting dashboard.home). --}}
@php use App\Support\Board; @endphp
<div class="card mt-3" id="board-home">
    <div class="card-header">
        <div class="d-flex align-items-center gap-3">
            <span class="erp-icon"><i class="bi bi-house-gear"></i></span>
            <div><h5 class="erp-title">@lang('Page After Sign-in')</h5><div class="erp-sub">@lang('Changes are kept in the audit log.')</div></div>
        </div>
    </div>
    <div class="card-body">
        @if (adminCan('admin.board.settings'))
            <form method="POST" action="{{ route('admin.board.settings') }}">
                @csrf
                @foreach (Board::HOMES as $k => $label)
                    <div class="form-check">
                        <input class="form-check-input @error('dashboard_home') is-invalid @enderror" type="radio" name="dashboard_home" id="home_{{ $k }}" value="{{ $k }}" @checked(old('dashboard_home', $home) === $k)>
                        <label class="form-check-label small" for="home_{{ $k }}">{{ __($label) }}</label>
                    </div>
                @endforeach
                @error('dashboard_home')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <div class="form-text">@lang('Users who may not open this dashboard still get the old one.')</div>
                <div class="form-text">সাইন-ইন করার পর কোন পেজ খুলবে। যারা এই ড্যাশবোর্ড দেখার অনুমতি পায়নি, তারা আগের ড্যাশবোর্ডই দেখবে।</div>
                <button class="btn btn-primary btn-sm mt-2"><i class="bi bi-check2"></i> @lang('Save Setting')</button>
            </form>
        @else
            <div class="small">{{ __(Board::HOMES[$home] ?? $home) }}</div>
        @endif
    </div>
</div>
