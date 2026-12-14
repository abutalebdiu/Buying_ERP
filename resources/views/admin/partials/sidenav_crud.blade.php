{{-- Menus for screens made by `php artisan erp:make-crud`; the list is in resources/menus/erp_crud_menu.php. --}}
@php
    $erpCrudMenu = include resource_path('menus/erp_crud_menu.php');
@endphp
@foreach ($erpCrudMenu as $erpModule)
    @php
        $erpItems = array_values(array_filter($erpModule['items'] ?? [], fn ($i) => \Illuminate\Support\Facades\Route::has($i['route']) && adminCan($i['route'])));
        $erpPatterns = array_map(fn ($i) => \Illuminate\Support\Str::beforeLast($i['route'], '.') . '.*', $erpItems);
    @endphp
    @if (count($erpItems))
        <li class="sidebar--menu sidebar--dropdown {{ menuActive($erpPatterns) }}">
            <a class="has-arrow" href="javascript:;">
                <div class="parent-icon"><i class="{{ $erpModule['icon'] ?? 'bi bi-grid' }}"></i></div>
                <div class="menu-title">@lang($erpModule['label'])</div>
            </a>
            <ul>
                @foreach ($erpItems as $erpItem)
                    <li class="{{ menuActive(\Illuminate\Support\Str::beforeLast($erpItem['route'], '.') . '.*') }}">
                        <a href="{{ route($erpItem['route']) }}"><i class="{{ $erpItem['icon'] ?? 'bi bi-circle' }}"></i>@lang($erpItem['label'])</a>
                    </li>
                @endforeach
            </ul>
        </li>
    @endif
@endforeach
