{{--
    Bank statement lines against the ledger (design 7.13). Each line of the bank's own statement is matched to a
    journal line on this account's ledger: the old cash book's postings and the export side's (money received,
    commission, BTB, packing credit). Expects $reconciliation and $closed.
--}}
@php
    use App\Http\Controllers\Admin\Finance\StatementMatchController;
    use Carbon\Carbon;
    use Illuminate\Support\Facades\DB;

    $stmt = \App\Models\Finance\BankStatementLine::where('bank_reconciliation_id', $reconciliation->id)->orderBy('line_on')->orderBy('id')->get();
    $matched = $stmt->whereNotNull('journal_line_id');
    $entries = DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
        ->whereIn('l.id', $matched->pluck('journal_line_id'))->get(['l.id', 'e.id as entry_id', 'e.entry_no', 'e.date'])->keyBy('id');
    $acct = DB::table('accounts')->where('id', $reconciliation->account_id)->first(['ledger_account_id', 'currency_id']);
    $ledger = $acct?->ledger_account_id;
    // A foreign account's statement is in its own currency, so its ledger lines show the foreign amount.
    $fc = $acct?->currency_id && (int) $acct->currency_id !== (int) \App\Support\Finance::baseCurrencyId();
    $cur = $fc ? DB::table('currencies')->where('id', $acct->currency_id)->value('code') : null;
    // Export-side postings on this account up to the statement date that no statement line covers yet.
    $unseen = $ledger ? DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
        ->where('l.ledger_account_id', $ledger)->where('e.source_type', 'like', 'erp.%')->where('e.date', '<=', $reconciliation->statement_date)
        ->whereNotIn('l.id', DB::table('bank_statement_lines')->whereNotNull('journal_line_id')->pluck('journal_line_id'))
        ->orderBy('e.date')->orderBy('e.id')->limit(30)->get(['l.id', 'e.id as entry_id', 'e.entry_no', 'e.date', 'e.narration', 'l.debit', 'l.credit', 'l.fc_debit', 'l.fc_credit']) : collect();
    $m = fn ($v) => number_format((float) $v, 2);
@endphp
<div class="card mt-3" id="statement-lines">
    <div class="card-header d-flex flex-wrap gap-2 align-items-center">
        <div class="me-auto">
            <h6 class="mb-0"><i class="bi bi-list-check"></i> @lang('Bank Statement Lines')</h6>
            <small class="text-muted">@lang('Lines from the bank\'s statement, matched to the ledger of this account. Money in matches a debit, money out a credit.')@if ($fc) {{ __('This account is in :c, so its lines are matched on the :c amount.', ['c' => $cur]) }}@endif</small>
        </div>
        <span class="badge bg-{{ $stmt->count() && $matched->count() === $stmt->count() ? 'success' : 'secondary' }}">{{ __(':m of :n matched', ['m' => $matched->count(), 'n' => $stmt->count()]) }}</span>
        @unless ($closed)
            @if (adminCan('admin.bankstatementline.create'))
                <a href="{{ route('admin.bankstatementline.create', ['bank_reconciliation_id' => $reconciliation->id]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-circle"></i> @lang('Add Line')</a>
            @endif
            @if (adminCan('admin.finance.statement.match') && $stmt->whereNull('journal_line_id')->count())
                <form method="POST" action="{{ route('admin.finance.statement.match', $reconciliation->id) }}" class="d-inline">
                    @csrf
                    <button class="btn btn-sm btn-primary"><i class="bi bi-magic"></i> @lang('Match Automatically')</button>
                </form>
            @endif
        @endunless
    </div>
    <div class="card-body table-responsive">
        @if ($stmt->isEmpty())
            <div class="text-muted small">@lang('No statement lines yet. Add the lines of the bank\'s statement to match them with the ledger.')</div>
        @else
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr>
                    <th>@lang('Date')</th><th>@lang('Narration')</th><th class="text-end">@lang('Money Out')</th><th class="text-end">@lang('Money In')</th><th>@lang('Ledger Line')</th><th></th>
                </tr></thead>
                <tbody>
                @foreach ($stmt as $line)
                    @php $e = $line->journal_line_id ? ($entries[$line->journal_line_id ?? ''] ?? null) : null; @endphp
                    <tr>
                        <td class="text-nowrap">{{ Carbon::parse($line->line_on)->format('d M Y') }}</td>
                        <td>{{ $line->description }}</td>
                        <td class="text-end">{{ (float) $line->debit > 0 ? $m($line->debit) : '' }}</td>
                        <td class="text-end">{{ (float) $line->credit > 0 ? $m($line->credit) : '' }}</td>
                        <td>
                            @if ($e)
                                <span class="badge bg-success-subtle text-success-emphasis"><i class="bi bi-check2"></i>
                                    @if (adminCan('admin.journal.show'))<a href="{{ route('admin.journal.show', $e->entry_id) }}">{{ $e->entry_no }}</a>@else{{ $e->entry_no }}@endif
                                    · {{ Carbon::parse($e->date)->format('d M') }}</span>
                            @elseif (! $closed && adminCan('admin.finance.statement.match'))
                                @php $c = StatementMatchController::candidates($reconciliation, $line)->take(5); @endphp
                                @if ($c->isEmpty())
                                    <span class="text-danger small">@lang('No ledger line of this amount')</span>
                                @else
                                    <form method="POST" action="{{ route('admin.finance.statement.match', $reconciliation->id) }}" class="d-flex gap-1">
                                        @csrf
                                        <input type="hidden" name="statement_line_id" value="{{ $line->id }}">
                                        <select name="journal_line_id" class="form-select form-select-sm" aria-label="@lang('Ledger line')">
                                            @foreach ($c as $j)<option value="{{ $j->id }}">{{ $j->entry_no }} · {{ Carbon::parse($j->date)->format('d M') }} · {{ \Illuminate\Support\Str::limit($j->narration, 30) }}</option>@endforeach
                                        </select>
                                        <button class="btn btn-sm btn-outline-success">@lang('Match')</button>
                                    </form>
                                @endif
                            @else
                                <span class="text-muted small">@lang('Not matched')</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            @if ($e && ! $closed && adminCan('admin.finance.statement.unmatch'))
                                <form method="POST" action="{{ route('admin.finance.statement.unmatch', $line->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-secondary" title="@lang('Take the match off')"><i class="bi bi-x-lg"></i></button></form>
                            @endif
                            @if (! $closed && adminCan('admin.bankstatementline.edit'))
                                <a href="{{ route('admin.bankstatementline.edit', $line->id) }}" class="btn btn-sm btn-outline-primary" title="@lang('Edit')"><i class="bi bi-pencil"></i></a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif

        @if ($unseen->isNotEmpty())
            <h6 class="mt-4 mb-2 small text-uppercase text-muted">@lang('Export postings on this account not on the statement yet')</h6>
            <table class="table table-sm mb-0">
                <tbody>
                @foreach ($unseen as $j)
                    <tr>
                        <td class="text-nowrap">{{ Carbon::parse($j->date)->format('d M Y') }}</td>
                        <td class="text-start">@if (adminCan('admin.journal.show'))<a href="{{ route('admin.journal.show', $j->entry_id) }}">{{ $j->entry_no }}</a>@else{{ $j->entry_no }}@endif · {{ $j->narration }}</td>
                        <td class="text-end">{{ (float) $j->credit > 0 ? ($fc && (float) $j->fc_credit != 0 ? $cur.' '.$m($j->fc_credit) : ($fc ? 'BDT ' : '').$m($j->credit)) : '' }}</td>
                        <td class="text-end">{{ (float) $j->debit > 0 ? ($fc && (float) $j->fc_debit != 0 ? $cur.' '.$m($j->fc_debit) : ($fc ? 'BDT ' : '').$m($j->debit)) : '' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
