<?php

namespace App\Support;

use App\Models\Costing\CommissionAgreement;
use App\Models\Costing\CommissionRule;
use Illuminate\Support\Facades\DB;

/**
 * Commission terms (Decisions Master D03, D04).
 *
 * How it is counted: a percent of the FOB price, a fixed amount per piece, per dozen or per order.
 * Where it is set: the buyer's agreement, then a rule inside it for a product category or a style
 * (the narrower one wins), then the cost sheet or order line itself.
 */
class Commission
{
    public const BASES = [
        'percent' => 'Percent of FOB',
        'per_piece' => 'Per piece',
        'per_dozen' => 'Per dozen',
        'per_order' => 'Per order (fixed)',
    ];

    /** Bangladesh Bank lets up to 5% of the goods value go as foreign agent commission without approval. */
    public const DEFAULT_WARN_ABOVE_PCT = 5;

    /** A percent cannot pass 100; a money amount only needs to be sane. */
    public static function rateLimitRule(?string $basis): string
    {
        return $basis === 'percent' ? 'max:100' : 'max:999999999';
    }

    /**
     * The most commission that may be taken out of export money, in percent of the invoice
     * value (Bangladesh Bank FEPD circular 26, 30 Jul 2026). Setting commission.max_from_proceeds_pct,
     * 5 if not set; 0 turns the check off.
     */
    public static function maxFromProceedsPct(): float
    {
        $value = DB::table('settings')->whereNull('deleted_at')->where('key', 'commission.max_from_proceeds_pct')->value('value');

        return is_numeric($value) ? (float) $value : 5.0;
    }

    /** The warning limit in percent, from settings (key commission.warn_above_pct), 5 if not set. */
    public static function warnAbovePct(): float
    {
        $value = DB::table('settings')->whereNull('deleted_at')->where('key', 'commission.warn_above_pct')->value('value');

        return is_numeric($value) ? (float) $value : self::DEFAULT_WARN_ABOVE_PCT;
    }

    /** Commission on one piece, in the price's currency. */
    public static function perPiece(?string $basis, $rate, $price, $qty): float
    {
        $rate = (float) $rate;

        return match ($basis) {
            'percent' => (float) $price * $rate / 100,
            'per_piece' => $rate,
            'per_dozen' => $rate / 12,
            'per_order' => (float) $qty > 0 ? $rate / (float) $qty : 0.0,
            default => 0.0,
        };
    }

    /** The same commission as a percent of the price, to compare with the warning limit. */
    public static function percentOfPrice(?string $basis, $rate, $price, $qty): float
    {
        return (float) $price > 0 ? self::perPiece($basis, $rate, $price, $qty) / (float) $price * 100 : 0.0;
    }

    /**
     * The agreed terms for a buyer's style on a date: ['basis', 'rate', 'agreement', 'rule'] or null.
     * An agreement for this buyer in force on the date (one with no factory named comes first),
     * then its most specific rule: style before product category before the whole agreement,
     * a higher priority first, the biggest quantity step the quantity reaches.
     */
    public static function resolve($buyerId, $styleId = null, $qty = 0, $date = null, $factoryId = null): ?array
    {
        if (! $buyerId) {
            return null;
        }
        $date = $date ?: now()->toDateString();

        $agreement = CommissionAgreement::query()
            ->where('buyer_id', $buyerId)
            ->where('status', 'Active')
            ->where('valid_from', '<=', $date)
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $date))
            ->when($factoryId, fn ($q) => $q->where(fn ($q) => $q->whereNull('factory_id')->orWhere('factory_id', $factoryId)))
            ->orderByRaw($factoryId ? 'factory_id is null' : 'factory_id is not null')
            ->orderByDesc('valid_from')
            ->first();
        if (! $agreement) {
            return null;
        }

        $categoryId = $styleId ? DB::table('styles')->where('id', $styleId)->value('product_category_id') : null;
        $rule = CommissionRule::query()
            ->where('commission_agreement_id', $agreement->id)
            ->where('min_qty', '<=', (float) $qty)
            ->where(function ($q) use ($styleId, $categoryId) {
                $q->where('scope', 'all')
                    ->orWhere(fn ($q) => $q->where('scope', 'style')->where('scope_id', $styleId ?: 0))
                    ->orWhere(fn ($q) => $q->where('scope', 'product_category')->where('scope_id', $categoryId ?: 0));
            })
            ->orderByRaw("case scope when 'style' then 1 when 'product_category' then 2 else 3 end")
            ->orderByDesc('priority')
            ->orderByDesc('min_qty')
            ->first();

        return [
            'basis' => $rule?->basis ?? $agreement->basis,
            'rate' => $rule?->rate ?? $agreement->rate,
            'agreement' => $agreement,
            'rule' => $rule,
        ];
    }
}
