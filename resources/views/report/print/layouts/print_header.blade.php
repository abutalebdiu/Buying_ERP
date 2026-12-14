<div class="print-header">
    <div class="logo">
        <img src="{{ storage_path('logo/logo.png') }}" alt="">
    </div>
    <h4>{{ $general->site_name }}</h4>

    @php
        $range = explode('to', $data['range_date']);
        $from = $range[0];
        $to = $range[1];
    @endphp

    <h3>@yield('title')</h3>
    <p>{{ $from }} to {{ $to }}</p>
</div>
