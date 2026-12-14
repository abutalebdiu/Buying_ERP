@props([
    'title',
    'action',
    'method'   => 'POST',        // POST | PUT | PATCH — spoofed automatically
    'back'     => null,          // url of the list this form belongs to
    'backLabel'=> 'Back to list',
    'submit'   => 'Submit',
    'files'    => false,
    'size'     => null,          // e.g. 'col-xl-8' to narrow a short form
])

{{--
    The shell every create/edit screen shares.

    Before this, each form repeated the same card + header + stray submit button,
    and the button sat in a `col-*` that was not inside a `.row` — valid-looking
    but broken Bootstrap. Here the actions live in a real card footer, which is
    also where a user expects to find them.
--}}
<form action="{{ $action }}" method="POST"
      @if ($files) enctype="multipart/form-data" @endif
      {{ $attributes->merge(['class' => 'form-card']) }}>
    @csrf
    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif

    <div class="card {{ $size }}">
        <div class="card-header">
            <h6 class="mb-0">{{ __($title) }}</h6>

            @isset($headerActions)
                {{ $headerActions }}
            @endisset

            @if ($back)
                <a href="{{ $back }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-list-ul"></i> {{ __($backLabel) }}
                </a>
            @endif
        </div>

        <div class="card-body">
            <div class="row g-3">
                {{ $slot }}
            </div>
        </div>

        <div class="card-footer">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check2"></i> {{ __($submit) }}
            </button>

            @if ($back)
                <a href="{{ $back }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
            @endif

            @isset($footerActions)
                <div class="ms-auto d-flex gap-2">{{ $footerActions }}</div>
            @endisset
        </div>
    </div>
</form>
