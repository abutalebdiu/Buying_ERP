{{-- The table alone, so the ajax endpoint can return just this. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th style="width:60px">@lang('SL')</th>
            <th>@lang('Party Type')</th>
            <th>@lang('Party')</th>
            <th>@lang('Type')</th>
            <th>@lang('Number')</th>
            <th>@lang('Issued On')</th>
            <th>@lang('Expires On')</th>
            <th>@lang('Entry By')</th>
            <th>@lang('Status')</th>
            <th class="text-end" style="width:80px">@lang('Action')</th>
        </tr>
        </thead>
        <tbody>
        @forelse($certificates as $item)
            <tr>
                <td>{{ $certificates->firstItem() + $loop->index }}</td>
                <td>{{ ['App\\Models\\User' => 'Party'][$item->holder_type ?? ''] ?? $item->holder_type }}</td>
                <td>{{ collect([optional($item->holder)->code, optional($item->holder)->company_name])->filter()->implode(' - ') }}</td>
                <td>{{ ['trade_licence' => 'Trade licence', 'irc' => 'IRC (import)', 'erc' => 'ERC (export)', 'bond_licence' => 'Bond licence', 'bgmea' => 'BGMEA membership', 'bkmea' => 'BKMEA membership', 'fire' => 'Fire licence', 'environment' => 'Environment clearance', 'rsc' => 'RSC / building safety', 'bsci' => 'amfori BSCI', 'sedex' => 'Sedex / SMETA', 'wrap' => 'WRAP', 'oeko_tex' => 'OEKO-TEX', 'gots' => 'GOTS', 'iso' => 'ISO', 'other' => 'Other'][$item->type ?? ''] ?? $item->type }}</td>
                <td>{{ $item->number }}</td>
                <td>{{ optional($item->issued_on)->format('d M Y') }}</td>
                <td>{{ optional($item->expires_on)->format('d M Y') }}</td>
                <td>{{ optional($item->entryuser)->name }}</td>
                <td><span class="btn btn-{{ statusButton($item->status) }} btn-sm">{{ $item->status }}</span></td>
                <td class="text-end">
                    <div class="dropdown erp-actions">
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="@lang('Action')">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('admin.certificate.show', $item->id) }}"><i class="bi bi-eye"></i> @lang('View')</a></li>
                            @if (adminCan('admin.certificate.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.certificate.edit', $item->id) }}"><i class="bi bi-pencil"></i> @lang('Edit')</a></li>
                            @endif
                            @if (adminCan('admin.certificate.destroy'))
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="javascript:;"
                                       onclick="return confirmDelete('{{ route('admin.certificate.destroy', $item->id) }}')"><i class="bi bi-trash"></i> @lang('Delete')</a></li>
                            @endif
                        </ul>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="100%" class="text-center erp-empty"><i class="bi bi-inbox"></i>@lang('No Certificates found')</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $certificates->links() }}</div>
