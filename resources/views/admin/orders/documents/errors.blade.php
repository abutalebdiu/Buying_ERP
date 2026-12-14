{{-- Server messages, plus the box the browser-side checks write into. --}}
<div class="alert alert-danger {{ $errors->any() ? '' : 'd-none' }}" id="documentErrors" role="alert" tabindex="-1">
    <strong>@lang('Please check the following'):</strong>
    <ul class="mb-0">
        @foreach ($errors->all() as $error)
            <li>{{ __($error) }}</li>
        @endforeach
    </ul>
</div>
