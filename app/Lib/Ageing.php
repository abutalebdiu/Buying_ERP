<?php

namespace App\Lib;

use App\Models\Order\Order;
use App\Models\Order\Purchse;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * How old the money is, party by party: owed to us, or owed by us.
 *
 * The total of each row is `User::receivable()` / `User::payable()` (their bulk
 * maps). The bands are what is still open on each invoice (`order_due`), aged
 * from the invoice date — there is no due date on file. Whatever the total holds
 * beyond the open invoices has no invoice behind it: mostly the balance brought
 * forward, and a minus figure there is credit the party holds.
 *
 * As at today only. `order_due` is today's figure, so an earlier date cannot be
 * reconstructed from it.
 */
class Ageing
{
    public const RECEIVABLE = 'receivable';
    public const PAYABLE    = 'payable';

    /** Upper age in days => label; null is everything older. */
    public const BANDS = [
        'b30' => [30, '0–30 days'],
        'b60' => [60, '31–60 days'],
        'b90' => [90, '61–90 days'],
        'old' => [null, 'Over 90 days'],
    ];

    public static function build(string $side, ?string $search = null): array
    {
        $receivable = $side === self::RECEIVABLE;
        $type       = $receivable ? 'customer' : 'supplier';

        $parties = User::where('type', $type)->get(['id', 'name', 'company_name', 'mobile']);
        $ids     = $parties->pluck('id')->all();
        $totals  = $receivable ? User::receivableMapFor($ids)['receivable'] : User::payableMapFor($ids);
        $open    = self::openDocuments($side)->groupBy('party_id');

        $term = mb_strtolower(trim((string) $search));

        $rows = $parties->map(function ($party) use ($totals, $open) {
            $documents = $open->get($party->id, collect());
            $row = [
                'id'     => $party->id,
                'name'   => $party->company_name ?: $party->name,
                'mobile' => $party->mobile,
                'total'  => round((float) ($totals[$party->id] ?? 0), 2),
                'count'  => $documents->count(),
                'oldest' => $documents->max('age'),
            ];

            foreach (array_keys(self::BANDS) as $band) {
                $row[$band] = round((float) $documents->where('band', $band)->sum('due'), 2);
            }

            // the remainder, so the columns always add up to the party's balance
            $row['other'] = round($row['total'] - $documents->sum('due'), 2);

            return $row;
        })
            ->filter(fn ($row) => abs($row['total']) > 0.009 || $row['count'] > 0)
            ->when($term !== '', fn ($rows) => $rows->filter(
                fn ($row) => str_contains(mb_strtolower($row['name'] . ' ' . $row['mobile']), $term)))
            ->sortByDesc('total')
            ->values();

        $sums = [];

        foreach (array_merge(array_keys(self::BANDS), ['other', 'total']) as $column) {
            $sums[$column] = round((float) $rows->sum($column), 2);
        }

        return [
            'side'  => $side,
            'rows'  => $rows->all(),
            'sums'  => $sums,
            'as_at' => Carbon::now()->format('Y-m-d'),
        ];
    }

    /** One party's open invoices, oldest first. */
    public static function documentsFor(string $side, int $partyId): array
    {
        return self::openDocuments($side, $partyId)->sortByDesc('age')->values()->all();
    }

    private static function openDocuments(string $side, ?int $partyId = null)
    {
        $receivable = $side === self::RECEIVABLE;
        $column     = $receivable ? 'customer_id' : 'supplier_id';
        $query      = $receivable ? Order::query() : Purchse::query();
        $today      = Carbon::now()->startOfDay();

        return $query
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'Deleted'))
            ->where('order_due', '>', 0.009)
            ->when($partyId, fn ($q) => $q->where($column, $partyId))
            ->get()
            ->map(function ($document) use ($receivable, $column, $today) {
                // a date in the future is not yet old
                $age = max(0, (int) Carbon::parse($document->date)->startOfDay()->diffInDays($today, false));

                return [
                    'id'       => $document->id,
                    'party_id' => $document->{$column},
                    'number'   => $receivable ? $document->oid : $document->pid,
                    'date'     => Carbon::parse($document->date)->format('Y-m-d'),
                    'age'      => $age,
                    'band'     => self::band($age),
                    'total'    => round((float) $document->totalamount, 2),
                    'due'      => round((float) $document->order_due, 2),
                ];
            });
    }

    private static function band(int $age): string
    {
        foreach (self::BANDS as $key => [$limit]) {
            if ($limit === null || $age <= $limit) {
                return $key;
            }
        }

        return 'old';
    }
}
