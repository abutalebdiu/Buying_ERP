<?php

namespace Database\Seeders\Demo;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Shared look-ups for the sourcing / QC / inventory stage: the orders as stage 4 left them (lines, factory, rate,
 * T&A dates), who does what, and a helper that runs a step as a given staff sign-in.
 */
class SqData
{
    /** @var array<string, array> order key (O01 ...) => facts */
    public static array $orders = [];

    /** Orders that have been confirmed: factories are nominated, POs placed. */
    public const CONFIRMED = ['Confirmed', 'In production', 'Shipped', 'Closed', 'Cancelled'];

    public static function load(): void
    {
        self::$orders = [];
        foreach (Story::ORDERS as $key => $s) {
            $row = DB::table('orders')->where('po_number', $s['po'])->first();
            if (! $row) {
                throw new \RuntimeException("Sourcing seed: order {$key} ({$s['po']}) is not in the database");
            }
            $lines = DB::table('order_details as d')->join('styles as st', 'st.id', '=', 'd.style_id')->leftJoin('colors as c', 'c.id', '=', 'd.color_id')
                ->where('d.order_id', $row->id)->whereNull('d.deleted_at')->orderBy('d.id')
                ->get(['d.id', 'd.style_id', 'st.style_no', 'd.color_id', 'c.code as color', 'd.qty', 'd.price', 'd.factory_id', 'd.factory_price', 'd.ship_on']);
            self::$orders[$key] = $s + [
                'key' => $key, 'id' => (int) $row->id, 'oid' => $row->oid, 'status' => $row->order_status, 'rate' => (float) $row->exchange_rate,
                'cur_id' => (int) $row->currency_id, 'tol' => (float) $row->tolerance_pct, 'rows' => $lines,
                'qty' => (float) $lines->sum('qty'), 'factory_id' => (int) $lines->first()->factory_id, 'style_no' => $lines->first()->style_no,
                'style_id' => (int) $lines->first()->style_id, 'fprice' => (float) $lines->first()->factory_price,
            ];
        }
    }

    public static function o(string $key): array
    {
        return self::$orders[$key];
    }

    /** Planned and actual date of a T&A task of an order: [planned, actual] (Y-m-d or null). */
    public static function ta(int $orderId, string $task): array
    {
        $r = DB::table('ta_tasks')->where('order_id', $orderId)->where('name', $task)->first(['planned_on', 'actual_on']);

        return $r ? [$r->planned_on, $r->actual_on] : [null, null];
    }

    /** The date a T&A task happened, or is planned when it has not happened yet. */
    public static function taDate(int $orderId, string $task): ?string
    {
        [$p, $a] = self::ta($orderId, $task);

        return $a ?: $p;
    }

    public static function admin(string $username): int
    {
        return Demo::id('admins', 'username', $username);
    }

    public static function emp(string $empId): int
    {
        return Demo::id('employees', 'emp_id', $empId);
    }

    public static function user(string $short): int
    {
        return Demo::id('users', 'short_company_name', $short);
    }

    /** Runs $fn signed in as another staff login (entry_id, audit and posting hooks then name that person), then back to admin 1. */
    public static function as(string $username, callable $fn)
    {
        Auth::guard('admin')->loginUsingId(self::admin($username));
        try {
            return $fn();
        } finally {
            Auth::guard('admin')->loginUsingId(1);
        }
    }

    /** As a staff login, at a story moment. */
    public static function doAs(string $username, string $when, callable $fn)
    {
        return self::as($username, fn () => Demo::at($when, $fn));
    }

    public static function addDays(string $date, int $days): string
    {
        return Carbon::parse($date)->addDays($days)->toDateString();
    }

    /** A date, never later than today. */
    public static function cap(string $date): string
    {
        return Demo::upToToday($date);
    }

    /** All Thursdays from a date to a date (inclusive). */
    public static function thursdays(string $from, string $to): array
    {
        $d = Carbon::parse($from);
        $out = [];
        while ($d->dayOfWeek !== Carbon::THURSDAY) {
            $d->addDay();
        }
        while ($d->toDateString() <= $to) {
            $out[] = $d->toDateString();
            $d->addWeek();
        }

        return $out;
    }
}
