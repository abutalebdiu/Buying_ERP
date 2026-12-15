<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * A buyer price offer (kept in the quotations table): the styles, quantities and prices offered to a
 * buyer, usually from an inquiry or a cost sheet. It waits for approval, goes to the buyer, and becomes
 * a Draft order on the Order Board once the buyer accepts. A change after approval is a new revision;
 * the earlier one is kept as Replaced.
 */
class PriceOffer
{
    /** What an outcome can be set to by hand. Won is set by the order made from the offer. */
    public const OUTCOMES = ['Open' => 'Open', 'Lost' => 'Lost'];

    /** [label, badge colour] for the list and the offer page. */
    public static function state(object $offer, ?int $orders = null): array
    {
        $orders ??= (int) ($offer->orders_count ?? DB::table('orders')->where('quotation_id', $offer->id)->whereNull('deleted_at')->count());

        if ($orders > 0) {
            return ['Won', 'success'];
        }
        if ($offer->status === 'Inactive') {
            return ['Replaced', 'secondary'];
        }
        if ($offer->approval_status === 'Pending') {
            return ['Waiting Approval', 'warning'];
        }
        if ($offer->approval_status === 'Rejected') {
            return ['Rejected', 'danger'];
        }
        if (($offer->outcome ?? null) === 'Lost') {
            return ['Lost', 'dark'];
        }
        if ($offer->valid_until && $offer->valid_until < now()->toDateString()) {
            return ['Expired', 'secondary'];
        }

        return ['Approved', 'primary'];
    }

    /** Can still be changed: waiting approval or sent back, current, and no order made from it. */
    public static function editable(object $offer, int $orders = 0): bool
    {
        return $orders === 0 && $offer->status === 'Active' && in_array($offer->approval_status, ['Pending', 'Rejected'], true);
    }

    /** Approved, current and no order yet: can be revised, marked lost or made into an order. */
    public static function live(object $offer, int $orders = 0): bool
    {
        return $orders === 0 && $offer->status === 'Active' && $offer->approval_status === 'Approved';
    }

    /** Old offers made in taka have no currency; show the base currency for them. */
    public static function currencyCode($currencyId): string
    {
        static $base = null;
        if ($currencyId) {
            return (string) (DB::table('currencies')->where('id', $currencyId)->value('code') ?: '');
        }

        return $base ??= (string) (DB::table('currencies')->where('is_base', 1)->value('code') ?: 'BDT');
    }

    /** OFR-2026-0007 for a first offer; a revision keeps its first offer's number with -R1, -R2 ... */
    public static function code(object $offer, ?string $rootCode = null): string
    {
        if ($rootCode && (int) $offer->revision > 0) {
            return preg_replace('/-R\d+$/', '', $rootCode) . '-R' . (int) $offer->revision;
        }
        $year = $offer->date ? date('Y', strtotime((string) $offer->date)) : date('Y');

        return 'OFR-' . $year . '-' . str_pad((string) $offer->id, 4, '0', STR_PAD_LEFT);
    }
}
