@props([
    'url',                 // endpoint that returns {status, html}
    'id' => 'ajaxTable',   // container id
    'perPage' => 50,       // default page size
    'exports' => false,    // show PDF / Excel buttons
    'search' => true,      // show the free-text search box
    'dateRange' => false,  // show start/end date inputs — only for dated tables
    'placeholder' => 'Search...',
])

{{--
    Generic ajax table. The filter form, per-page select and pagination are
    wired up by assets/admin/js/app.js purely from these data attributes —
    the view needs no @push('script') block of its own.

    Extra filters go in the default slot as plain inputs; whatever they are
    named is serialised and sent to the controller.

        <x-ajax-table :url="route('admin.expense.index')" id="expenseTable" exports>
            <div class="col">
                <select name="category_id" class="form-control">...</select>
            </div>
        </x-ajax-table>
--}}

{{-- Click-to-sort: the stylesheet and script are loaded once per page however many tables it holds. The two hidden
     fields carry the chosen column through the filter form, so paging, page size, search and the PDF/Excel buttons
     all keep it. The controller checks them against its own whitelist (App\Lib\ListSort). --}}
@once
    <link rel="stylesheet" href="{{ assetv('assets/admin/css/table-sort.css') }}">
    <script src="{{ assetv('assets/admin/js/table-sort.js') }}" defer></script>
@endonce

<form action="{{ $url }}" method="GET" id="{{ $id }}Form"
      data-ajax-table-form data-target="#{{ $id }}">
    <input type="hidden" name="sort" value="{{ is_string(request('sort')) ? request('sort') : '' }}">
    <input type="hidden" name="dir" value="{{ is_string(request('dir')) ? request('dir') : '' }}">

    <div class="row row-cols-1 row-cols-md-5 mb-3 g-2">

        @if ($search)
            <div class="col">
                <input type="search" name="search" class="form-control" aria-label="{{ __('Search') }}"
                       value="{{ request('search') }}" placeholder="{{ __($placeholder) }}">
            </div>
        @endif

        @if ($dateRange)
            {{-- Only for tables with a real date column. Either bound works
                 alone; the controller decides which column they filter. --}}
            <div class="col">
                <input type="date" name="start_date" class="form-control"
                       value="{{ request('start_date') }}" title="{{ __('Start date') }}">
            </div>
            <div class="col">
                <input type="date" name="end_date" class="form-control"
                       value="{{ request('end_date') }}" title="{{ __('End date') }}">
            </div>
        @endif

        {{ $slot }}

        <div class="col">
            <select name="pagination" class="form-control" aria-label="{{ __('Rows per page') }}"
                    data-ajax-table-perpage data-target="#{{ $id }}">
                @foreach (\App\Traits\AjaxTable::$perPageOptions as $option)
                    <option value="{{ $option }}"
                        @selected((string) request('pagination', $perPage) === (string) $option)>
                        {{ $option === 'All' ? __('All') : $option }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col">
            <button type="submit" class="btn btn-primary">
                <i class="fa fa-search"></i> @lang('Search')
            </button>

            @if ($exports)
                {{-- name="pdf"/"excel" are allowed through as real submits so the file downloads --}}
                <button type="submit" name="pdf" value="1" class="btn btn-info">@lang('PDF')</button>
                <button type="submit" name="excel" value="1" class="btn btn-success">@lang('Excel')</button>
            @endif
        </div>
    </div>
</form>

{{-- The controller's partial is rendered in here, pagination links included. --}}
<div class="table-responsive"
     id="{{ $id }}"
     data-ajax-table
     data-url="{{ $url }}"
     data-form="#{{ $id }}Form"></div>
