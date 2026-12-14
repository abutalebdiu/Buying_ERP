{{--
    The top of a printed ledger: our letterhead, then who it is for and the
    period. Plain tables, because dompdf has no flexbox.

    Expects: $party (User), $title, $from, $to (Y-m-d or null), $balance
    (positive in the party's usual direction), $balanceLabel, $creditLabel
--}}
@php
    // Embedded, so the PDF engine never has to fetch it over the network.
    $logo    = public_path('assets/images/logoIcon/logo.png');
    $logo    = is_file($logo) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logo)) : null;
    $name    = $party->company_name ?: $party->name;
    $contact = trim((string) $party->name);
    $address = \App\Lib\PartyStatement::address($party);
    $day     = fn ($date) => date('d M Y', strtotime($date));
@endphp

<table class="letterhead">
    <tr>
        <td style="width: 35%">
            @if ($logo)
                <img src="{{ $logo }}" alt="" style="height: 44px">
            @endif
        </td>
        <td style="text-align: right">
            <div class="company">{{ gs('site_name') }}</div>
            @if (gs('address'))
                <div>{{ gs('address') }}</div>
            @endif
            @if (gs('phone'))
                <div>Phone: {{ gs('phone') }}</div>
            @endif
        </td>
    </tr>
</table>

<div class="doc-title">{{ mb_strtoupper($title) }}</div>

<table class="partybox">
    <tr>
        <td style="width: 58%">
            <div class="party-name">{{ $name }}</div>
            @if ($contact !== '' && mb_strtolower($contact) !== mb_strtolower(trim((string) $name)))
                <div>Attention: {{ $contact }}</div>
            @endif
            @if ($address !== '')
                <div>{{ $address }}</div>
            @endif
            @if ($party->mobile)
                <div>Mobile: {{ $party->mobile }}</div>
            @endif
        </td>
        <td class="facts">
            <table>
                <tr><td>Period</td><td>{{ $from ? $day($from) : 'Beginning' }} to {{ $day($to ?: date('Y-m-d')) }}</td></tr>
                <tr><td>Statement date</td><td>{{ $day(date('Y-m-d')) }}</td></tr>
                <tr class="due">
                    <td>{{ $balance < -0.004 ? $creditLabel : $balanceLabel }}</td>
                    <td>{{ gs('cur_sym') === '৳' ? '৳' : 'Tk' }} {{ number_format(abs($balance), 2) }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
