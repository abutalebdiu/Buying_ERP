<?php

namespace App\Lib;

use App\Models\Account\CustomerDuePayment;
use App\Models\Order\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A customer's due payments and settlements, spread over their sale orders. */
class CustomerBalance extends PartyBalance
{
    protected static function party(): string
    {
        return 'customer';
    }

    protected static function documents(int $partyId): Builder
    {
        return Order::where('customer_id', $partyId);
    }

    protected static function applyDocument(Model $document, float $available): float
    {
        return OrderBalance::apply($document, $available);
    }

    protected static function documentFigures(Model $document): array
    {
        return OrderBalance::figures($document);
    }

    protected static function returnsRelation(): string
    {
        return 'orderreturn';
    }

    protected static function duePayments(int $partyId): float
    {
        // total_amount: cash plus the less amount.
        return (float) CustomerDuePayment::where('customer_id', $partyId)->sum('total_amount');
    }

    protected static function refundPayments(User $user): float
    {
        return (float) $user->orderreturnpayment($user->id);
    }

    protected static function owed(User $user): float
    {
        return (float) $user->receivable($user->id);
    }
}
