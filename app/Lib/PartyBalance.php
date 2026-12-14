<?php

namespace App\Lib;

use App\Models\Account\Settlement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Spreads money that names a customer or supplier, but no invoice, over their
 * documents (sale orders or purchases).
 *
 * Due payments and settlements pay off the opening balance first (it is the
 * oldest debt) and then the documents, oldest first, each only up to what is
 * still open on it. Anything left over stays as credit and flows to the next one.
 *
 *   pool = due payments + settlements in the paying direction
 *          − settlements paid back − opening balance
 *
 * Nothing is stored about which payment covered which document: the shares are
 * worked out afresh each time, so editing or deleting any row stays consistent.
 * User::receivable() / User::payable() are the party-level figures.
 */
abstract class PartyBalance
{
    /** users.type: 'customer' or 'supplier' */
    abstract protected static function party(): string;

    /** The party's documents. */
    abstract protected static function documents(int $partyId): Builder;

    /** Writes one document's figures, giving it up to $available; returns what it took. */
    abstract protected static function applyDocument(Model $document, float $available): float;

    /** @return array{open: float, adjusted: float, due: float, refunded: float} */
    abstract protected static function documentFigures(Model $document): array;

    /** The relation holding a document's returns. */
    abstract protected static function returnsRelation(): string;

    /** Total received or paid as due payments. */
    abstract protected static function duePayments(int $partyId): float;

    /** Money that has moved back to or from the party for returned goods. */
    abstract protected static function refundPayments(User $user): float;

    /** What the party owes us (customer) or we owe them (supplier). */
    abstract protected static function owed(User $user): float;

    /** Settlement type that pays the balance off. */
    private static function forwardType(): string
    {
        return static::party() === 'customer' ? 'Plus' : 'Minus';
    }

    private static function settlements(int $partyId, bool $forward): float
    {
        $type = $forward ? static::forwardType() : (static::forwardType() === 'Plus' ? 'Minus' : 'Plus');

        return (float) Settlement::where('user_type', ucfirst(static::party()))
            ->where('user_id', $partyId)->where('type', $type)->sum('amount');
    }

    private static function opening(int $partyId): float
    {
        return (float) User::whereKey($partyId)->value('opening');
    }

    /** What is available to the documents, before any of it is handed out. */
    public static function pool(int $partyId): float
    {
        return round(max(0, static::duePayments($partyId)
            + self::settlements($partyId, true)
            - self::settlements($partyId, false)
            - self::opening($partyId)), 2);
    }

    /** Pool money no document has taken. */
    public static function surplus(int $partyId): float
    {
        $used = (float) static::documents($partyId)->sum('due_adjusted');

        return round(max(0, static::pool($partyId) - $used), 2);
    }

    /**
     * @param  Model|null  $current  an instance the caller holds, so it sees the new figures
     */
    public static function refresh(int $partyId, ?Model $current = null): void
    {
        $available = static::pool($partyId);

        $documents = static::documents($partyId)->orderBy('date')->orderBy('id')->lockForUpdate()->get();

        foreach ($documents as $document) {
            if ($current && $current->is($document)) {
                $document = $current;
            }

            $available = round($available - static::applyDocument($document, $available), 2);
        }
    }

    /**
     * What could be refunded against a document: money overpaid on it, plus pool
     * money nothing else has used.
     *
     * @param  float  $own  a refund on this document being edited, which is free to use again
     */
    public static function refundableCredit(Model $document, float $own = 0): float
    {
        $partyId  = (int) $document->{static::party() . '_id'};
        $figures  = static::documentFigures($document);
        $open     = $figures['open'] - $own;
        $released = $figures['adjusted'] - min($figures['adjusted'], max(0, $open));
        $credit   = max(0, -$open) + static::surplus($partyId) + $released;

        return round(max(0, $credit - self::creditPaidBySettlement($partyId)), 2);
    }

    /**
     * Credit already handed back through a settlement beyond what the pool held,
     * i.e. out of money overpaid on documents.
     */
    private static function creditPaidBySettlement(int $partyId): float
    {
        $paidBack = self::settlements($partyId, false);

        if ($paidBack <= 0) {
            return 0;
        }

        // A negative opening is itself credit, so it keeps its sign.
        $shortfall = $paidBack + self::opening($partyId) - static::duePayments($partyId) - self::settlements($partyId, true);

        return round(min($paidBack, max(0, $shortfall)), 2);
    }

    /**
     * How much of the money already handed back nothing accounts for, seen two
     * ways: on the refunded document itself, and across the party — because the
     * pool covers the oldest document first, money removed there can surface as
     * a due on a different one.
     *
     * @return array{documents: float, party: float}
     */
    public static function uncoveredRefunds(int $partyId): array
    {
        $onDocuments = 0.0;

        $documents = static::documents($partyId)->where('order_due', '>', 0)->whereHas(static::returnsRelation())->get();

        foreach ($documents as $document) {
            $figures      = static::documentFigures($document);
            $onDocuments += min($figures['refunded'], max(0, $figures['due']));
        }

        $user     = User::find($partyId);
        $returned = $user ? static::refundPayments($user) + self::settlements($partyId, false) : 0;

        return [
            'documents' => round($onDocuments, 2),
            'party'     => round(min($returned, max(0, $user ? static::owed($user) : 0)), 2),
        ];
    }

    /**
     * After removing or shrinking money paid: a refund already made must not
     * lose the payment that justified it.
     *
     * @param  array  $before  uncoveredRefunds() taken before the change
     */
    public static function assertRefundsStillCovered(int $partyId, array $before, string $field = 'amount'): void
    {
        $after = static::uncoveredRefunds($partyId);
        $lost  = max($after['documents'] - $before['documents'], $after['party'] - $before['party']);

        if ($lost > 0.009) {
            throw ValidationException::withMessages([
                $field => 'This would leave ' . number_format($lost, 2) . ' refunded without cover. Remove or reduce the '
                    . 'return payment or settlement that paid it back first.',
            ]);
        }
    }
}
