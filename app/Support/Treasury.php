<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Treasury (design 7.14, plan step S50): where the money is now, and what is expected in and out week by week.
 *
 * Balances come from the books (each bank or cash account's ledger, in its own currency for a foreign account).
 * The forecast takes the open items the system already knows with their dates: commission invoices and export bills
 * to collect; factory payables, BTB bills at maturity, packing credit and freight bills to pay. Lines typed in by
 * hand (cash_forecasts) add what the system cannot know, such as rent or a tax payment, each with a probability.
 * Everything is valued in taka at the latest rate on or before today.
 */
class Treasury
{
    public const DIRECTIONS = ['in' => 'Money in', 'out' => 'Money out'];

    private static array $rates = [];

    public static function rate(?int $currencyId, float $fallback = 1.0): float
    {
        if (! $currencyId || $currencyId === Finance::baseCurrencyId()) {
            return 1.0;
        }
        $today = Carbon::now()->toDateString();

        self::$rates[$currencyId] ??= Finance::rateOn($currencyId, $today) ?? 0.0;

        return self::$rates[$currencyId] ?: $fallback;
    }

    public static function code(?int $currencyId): string
    {
        static $codes = null;
        $codes ??= DB::table('currencies')->pluck('code', 'id')->all();

        return $codes[$currencyId ?: Finance::baseCurrencyId()] ?? 'BDT';
    }

    /** Each active bank and cash account with its balance in the books, in its currency and in taka. */
    public static function positions(): array
    {
        $base = Finance::baseCurrencyId();
        $out = [];
        foreach (DB::table('accounts')->whereNull('deleted_at')->where('status', 'Active')->orderBy('title')->get() as $a) {
            $cur = $a->currency_id ? (int) $a->currency_id : $base;
            $foreign = $cur && $cur !== $base;
            $q = DB::table('journal_lines as l')->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
                ->where('l.ledger_account_id', $a->ledger_account_id ?: 0)->where('e.date', '<=', Carbon::now()->toDateString());
            $book = round((float) (clone $q)->sum(DB::raw('l.debit - l.credit')), 2);
            $fc = $foreign ? round((float) (clone $q)->where('l.currency_id', $cur)->sum(DB::raw('l.fc_debit - l.fc_credit')), 2) : $book;
            $rate = $foreign ? self::rate($cur) : 1.0;
            $out[] = (object) [
                'id' => $a->id, 'title' => $a->title, 'type' => $a->account_type, 'bank' => $a->bank_name, 'number' => $a->account_number,
                'currency' => self::code($cur), 'foreign' => $foreign, 'linked' => (bool) $a->ledger_account_id,
                'balance' => $fc, 'book' => $book, 'rate' => $rate, 'value' => $foreign ? round($fc * $rate, 2) : $book,
            ];
        }

        return $out;
    }

    /**
     * Every open item with a date, money in and out.
     *
     * @return \Illuminate\Support\Collection of objects: date, dir (in|out), kind, ref, party, currency, amount,
     *                                        bdt, probability, expected (bdt x probability), url
     */
    public static function items()
    {
        $items = collect();
        $add = function (string $date, string $dir, string $kind, string $ref, ?string $party, ?int $cur, float $amount, float $prob = 100, ?string $url = null, float $fallbackRate = 1, bool $ownRate = false) use (&$items) {
            if ($amount <= 0.005) {
                return;
            }
            $bdt = round($amount * ($ownRate ? $fallbackRate : self::rate($cur, $fallbackRate)), 2);
            $items->push((object) ['date' => $date, 'dir' => $dir, 'kind' => $kind, 'ref' => $ref, 'party' => $party,
                'currency' => self::code($cur), 'amount' => round($amount, 2), 'bdt' => $bdt, 'probability' => $prob,
                'expected' => round($bdt * $prob / 100, 2), 'url' => $url]);
        };
        $party = fn ($id) => $id ? DB::table('users')->where('id', $id)->value(DB::raw("coalesce(nullif(company_name, ''), name)")) : null;
        $route = fn ($name, $id) => \Illuminate\Support\Facades\Route::has($name) ? route($name, $id) : null;

        // Commission to collect.
        foreach (DB::table('commission_invoices')->whereNull('deleted_at')->where('status', '!=', 'Inactive')->get() as $inv) {
            $add((string) ($inv->due_on ?: $inv->invoice_on), 'in', __('Commission'), $inv->code, $party($inv->payer_id), (int) $inv->currency_id,
                Income::invoiceOpen($inv), 100, $route('admin.commissioninvoice.show', $inv->id), (float) $inv->exchange_rate);
        }

        // Export bills that come to us: final, shipped, not yet fully realized.
        $days = (int) Budget::setting('treasury.export_days');
        foreach (Income::moneyToCome(500) as $ci) {
            if (! Income::ciIsOurs($ci)) {
                continue;
            }
            $expected = Carbon::parse($ci->bl_date ?: now())->addDays($days)->toDateString();
            if ($ci->repatriation_due_on && $expected > $ci->repatriation_due_on) {
                $expected = (string) $ci->repatriation_due_on;
            }
            $add($expected, 'in', __('Export bill'), $ci->code, $ci->buyer, (int) $ci->currency_id, (float) $ci->open, 100,
                $route('admin.commercialinvoice.show', $ci->id));
        }

        // Factories to pay on the pass-through path.
        foreach (DB::table('factory_payables')->whereNull('deleted_at')->where('status', '!=', 'Inactive')->get() as $p) {
            $open = Income::payableSettled($p)['open'];
            $add((string) ($p->due_on ?: substr((string) $p->created_at, 0, 10)), 'out', __('Factory payable'), $p->code, $party($p->factory_id),
                (int) $p->currency_id, $open, 100, $route('admin.factorypayable.show', $p->id), (float) $p->exchange_rate);
        }

        // BTB bills accepted, paid at maturity.
        foreach (DB::table('btb_acceptances as a')->join('btb_lcs as b', 'b.id', '=', 'a.btb_lc_id')->whereNull('b.deleted_at')
            ->whereNull('a.paid_on')->get(['a.id', 'a.bill_no', 'a.maturity_on', 'a.accepted_on', 'b.id as btb', 'b.btb_no', 'b.supplier_id', 'b.currency_id', 'b.exchange_rate']) as $a) {
            $open = Income::debtOpen('btb', $a->id);
            $add((string) ($a->maturity_on ?: $a->accepted_on), 'out', __('BTB bill'), trim($a->btb_no.' / '.$a->bill_no, ' /'), $party($a->supplier_id),
                (int) $a->currency_id, (float) $open, 100, $route('admin.btblc.show', $a->btb), (float) $a->exchange_rate);
        }

        // Packing credit and EDF to repay.
        foreach (DB::table('export_loans')->whereNull('deleted_at')->where('status', '!=', 'Inactive')->get() as $l) {
            $add((string) ($l->due_on ?: $l->disbursed_on), 'out', __('Packing credit / EDF'), $l->code, null, (int) $l->currency_id,
                (float) Income::debtOpen('pc', $l->id), 100, $route('admin.exportloan.show', $l->id), (float) $l->exchange_rate);
        }

        // Freight, C&F and transport bills.
        foreach (DB::table('freight_bills')->whereNull('deleted_at')->where('status', '!=', 'Inactive')->get() as $f) {
            $add((string) ($f->due_on ?: $f->bill_on), 'out', __('Freight bill'), (string) $f->bill_no, $party($f->vendor_id), (int) $f->currency_id,
                (float) $f->amount - (float) $f->paid_amount, 100, $route('admin.freightbill.show', $f->id), (float) $f->exchange_rate);
        }

        // Lines typed in by hand, at the rate typed with them.
        foreach (DB::table('cash_forecasts')->whereNull('deleted_at')->where('status', 'Active')->whereNull('settled_on')->get() as $c) {
            $add((string) $c->forecast_on, $c->direction === 'out' ? 'out' : 'in', __('Forecast'), (string) ($c->description ?: '#'.$c->id), null,
                (int) $c->currency_id, (float) $c->amount, (float) $c->probability, $route('admin.cashforecast.show', $c->id), (float) $c->exchange_rate, true);
        }

        return $items->sortBy('date')->values();
    }

    /**
     * Week buckets from today: week 0 holds what is already late. Each week has money in, money out and the
     * balance at its end, starting from the cash and bank balance now.
     */
    public static function weeks(float $opening, $items, int $weeks): array
    {
        $today = Carbon::now()->startOfDay();
        $out = [(object) ['label' => __('Late'), 'from' => null, 'to' => $today->copy()->subDay()->toDateString(), 'in' => 0, 'out' => 0]];
        for ($w = 0; $w < $weeks; $w++) {
            $from = $today->copy()->addDays(7 * $w);
            $out[] = (object) ['label' => $from->format('d M'), 'from' => $from->toDateString(), 'to' => $from->copy()->addDays(6)->toDateString(), 'in' => 0, 'out' => 0];
        }
        $later = ['in' => 0, 'out' => 0];
        foreach ($items as $i) {
            $slot = null;
            foreach ($out as $k => $b) {
                if (($b->from === null || $i->date >= $b->from) && $i->date <= $b->to) {
                    $slot = $k;
                    break;
                }
            }
            if ($slot === null) {
                $later[$i->dir] += $i->expected;

                continue;
            }
            $out[$slot]->{$i->dir} += $i->expected;
        }
        $bal = $opening;
        $min = (float) Budget::setting('treasury.min_cash');
        foreach ($out as $b) {
            $b->in = round($b->in, 2);
            $b->out = round($b->out, 2);
            $bal = round($bal + $b->in - $b->out, 2);
            $b->closing = $bal;
            $b->low = $bal < $min;
        }

        return ['weeks' => $out, 'later' => $later, 'min' => $min];
    }
}
