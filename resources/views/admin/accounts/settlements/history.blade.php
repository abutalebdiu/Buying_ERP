{{-- Settlement history on a statement page. Expects: $userId, $party --}}
@php
    $prefix = 'admin.' . $party . 'settlement';
    $rows = \App\Models\Account\Settlement::with('account:id,title')
        ->where('user_type', ucfirst($party))
        ->where('user_id', $userId)
        ->orderByDesc('date')->orderByDesc('id')
        ->get();
    $labels = $party === 'customer'
        ? ['Plus' => 'Received from customer', 'Minus' => 'Paid to customer']
        : ['Minus' => 'Paid to supplier', 'Plus' => 'Received from supplier'];
@endphp
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0">@lang('Settlement History')</h6>
        <a href="{{ route($prefix . '.create', ['user_id' => $userId]) }}" class="btn btn-sm btn-outline-primary">
            <i class="fa fa-plus"></i> @lang('New Settlement')
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-striped">
                <thead>
                    <tr>
                        <th>@lang('Date')</th>
                        <th>@lang('Tnx No')</th>
                        <th>@lang('Type')</th>
                        <th>@lang('Account')</th>
                        <th>@lang('Note')</th>
                        <th class="text-end">@lang('Amount')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td>{{ $row->date }}</td>
                            <td><a href="{{ route($prefix . '.edit', $row->id) }}">{{ $row->tnx_no ?: $row->id }}</a></td>
                            <td>{{ __($labels[$row->type ?? ''] ?? $row->type) }}</td>
                            <td>{{ $row->account?->title }}</td>
                            <td>{{ $row->note }}</td>
                            <td class="text-end">{{ number_format($row->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">@lang('No settlement yet')</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($rows->isNotEmpty())
                    <tfoot>
                        {{-- The two directions are never added together. --}}
                        @foreach ($labels as $type => $text)
                            <tr>
                                <th colspan="5" class="text-end">@lang('Total') — {{ __($text) }}</th>
                                <th class="text-end">{{ number_format($rows->where('type', $type)->sum('amount'), 2) }}</th>
                            </tr>
                        @endforeach
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
