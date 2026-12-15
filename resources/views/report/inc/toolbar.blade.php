{{--
    The top of every report screen: icon, title, period, and the buttons.

    Print uses the browser's own print (report.css lays the page out with the
    letterhead and footer). Download is the report's own PDF / Excel / CSV,
    when it has them.

    Expects: $title; optional $icon, $period, $filters (label => value, shown
    on the printed letterhead), $downloads (list of [label, url, icon]),
    $printTrait (route name: builds the four downloads of App\Traits\PrintTrait), $noPrint (hide Print when the page has its own),
    $note (one line under the title).
--}}
@php
    $downloads = $downloads ?? [];
    if (!empty($printTrait)) {
        $keep = request()->except(['print_type', 'lang', 'page', '_token']);
        $downloads = [
            [__('PDF (English)'), route($printTrait, $keep + ['print_type' => 'pdf', 'lang' => 'en']), 'bi-file-earmark-pdf'],
            [__('PDF (Bangla)'), route($printTrait, $keep + ['print_type' => 'pdf', 'lang' => 'bn']), 'bi-file-earmark-pdf'],
            [__('Excel'), route($printTrait, $keep + ['print_type' => 'excel', 'lang' => 'en']), 'bi-file-earmark-spreadsheet'],
            [__('CSV'), route($printTrait, $keep + ['print_type' => 'csv', 'lang' => 'en']), 'bi-filetype-csv'],
        ];
    }
@endphp

<div class="rpt-head">
    <div class="d-flex align-items-center gap-3">
        <span class="rpt-icon"><i class="bi {{ $icon ?? 'bi-file-earmark-bar-graph' }}"></i></span>
        <div>
            <h5>{{ __($title) }}</h5>
            @if (!empty($period))<div class="rpt-period"><i class="bi bi-calendar3"></i> {{ $period }}</div>@endif
            @if (!empty($note))<div class="rpt-period">{{ $note }}</div>@endif
        </div>
    </div>
    <div class="rpt-actions">
        {!! $actions ?? '' !!}
        @unless (!empty($noPrint))
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer"></i> @lang('Print')
        </button>
        @endunless
        @if ($downloads)
            <div class="dropdown">
                <button class="btn btn-sm btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-download"></i> @lang('Download')
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @foreach ($downloads as [$label, $href, $dlIcon])
                        <li><a class="dropdown-item" href="{{ $href }}" @if (str_contains($href, 'print_type=pdf') || str_contains($href, 'pdf=')) target="_blank" rel="noopener" @endif><i class="bi {{ $dlIcon }}"></i> {{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>

@include('report.inc.print_frame', ['title' => $title, 'period' => $period ?? null, 'filters' => $filters ?? []])
