{{-- One product line in a grid. $p from App\Lib\Site::products(). --}}
<a class="xs-pcard" href="{{ $p['url'] }}">
    <div class="xs-pcard-img">
        @if($p['image'])
            <img src="{{ $p['image'] }}" alt="{{ $p['name'] }}" loading="lazy">
        @else
            <div class="xs-illus">@include('web.partials.garment', ['icon' => $p['icon']])</div>
        @endif
        @if($p['category'])<span class="xs-pcard-tag">{{ $p['category'] }}</span>@endif
    </div>
    <div class="xs-pcard-body">
        <h3>{{ $p['name'] }}</h3>
        @if($p['fabrics'])<p class="xs-pcard-fabric">{{ $p['fabrics'] }}</p>@endif
        <dl class="xs-pcard-facts">
            @if($p['moq'])<div><dt>{{ __('MOQ') }}</dt><dd>{{ $p['moq'] }}</dd></div>@endif
            @if($p['lead_time'])<div><dt>{{ __('Lead time') }}</dt><dd>{{ $p['lead_time'] }}</dd></div>@endif
        </dl>
        <span class="xs-link">{{ __('View details') }} <i class="bi bi-arrow-right"></i></span>
    </div>
</a>
