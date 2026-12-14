{{-- An account's code and name; on screen it opens that account's ledger. --}}
@if (($linked ?? false) && adminCan('admin.reports.generalledger'))
    <a href="{{ route('admin.reports.generalledger', ['account' => $account->id, 'start_date' => $from, 'end_date' => $to]) }}"
        title="@lang('Open the general ledger')">{{ $account->name }}</a>
@else
    {{ $account->name }}
@endif
