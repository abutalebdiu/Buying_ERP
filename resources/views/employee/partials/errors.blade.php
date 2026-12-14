@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        @foreach ($errors->unique() as $message)
            <div>{{ __($message) }}</div>
        @endforeach
    </div>
@endif
