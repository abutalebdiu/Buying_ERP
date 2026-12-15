{{--
    Menus for screens made by `php artisan erp:make-crud`; the list is in resources/menus/erp_crud_menu.php.

    Called from the sidebar once per place a group belongs:
      @include('admin.partials.sidenav_crud', ['only' => ['Merchandising']])   one or more groups, in that order
      @include('admin.partials.sidenav_crud', ['setup' => true])               the master lists, gathered in one place
    Child records (a party's contacts, an RFQ's quotes, a PO's lines, a claim's lines) are not in the
    sidebar: they are opened from their parent's page. Their screens and permissions are unchanged.
--}}
@php
    $erpCrudMenu = include resource_path('menus/erp_crud_menu.php');
    $erpHidden = ['admin.partycontact.index', 'admin.partyaddress.index', 'admin.partybankaccount.index',
                  'admin.rfqquote.index', 'admin.factorypoline.index', 'admin.claimline.index',
                  // Already linked from the old Warehouse & Stock menu in the same section.
                  'admin.warehouse.index'];
    // Lists that other screens pick from: looked after now and then, not used every day.
    $erpSetupLists = ['admin.color.index', 'admin.size.index', 'admin.sampletype.index', 'admin.costhead.index',
                      'admin.delayreason.index', 'admin.tatemplate.index', 'admin.aqlplan.index', 'admin.defectcode.index',
                      'admin.taxrate.index', 'admin.assetcategory.index', 'admin.postingrule.index', 'admin.designation.index'];
    $erpVisible = fn (array $items) => array_values(array_filter($items, fn ($i) => ! in_array($i['route'], $erpHidden, true)
        && \Illuminate\Support\Facades\Route::has($i['route']) && adminCan($i['route'])));

    $erpGroups = [];
    if (! empty($setup)) {
        $byLabel = collect($erpCrudMenu)->keyBy('label');
        $erpGroups[] = ['label' => 'Company Setup', 'icon' => 'bi bi-sliders', 'items' => $byLabel['ERP Setup']['items'] ?? []];
        $lists = [];
        foreach ($erpCrudMenu as $m) {
            foreach ($m['items'] as $i) {
                if (in_array($i['route'], $erpSetupLists, true)) {
                    $lists[] = $i;
                }
            }
        }
        $erpGroups[] = ['label' => 'Lists Used in Forms', 'icon' => 'bi bi-card-list', 'items' => $lists];
    } else {
        $byLabel = collect($erpCrudMenu)->keyBy('label');
        foreach ((array) ($only ?? []) as $label) {
            if ($m = $byLabel[$label] ?? null) {
                $m['items'] = array_values(array_filter($m['items'], fn ($i) => ! in_array($i['route'], $erpSetupLists, true)));
                $erpGroups[] = $m;
            }
        }
    }
@endphp
@foreach ($erpGroups as $erpModule)
    @php
        $erpItems = $erpVisible($erpModule['items'] ?? []);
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
