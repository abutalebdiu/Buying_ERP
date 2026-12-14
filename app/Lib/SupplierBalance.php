<?php

namespace App\Lib;

use App\Models\Account\PurchaseReturnPayment;
use App\Models\Account\SupplierDuePayment;
use App\Models\Order\Purchse;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** What we pay a supplier without naming a purchase, spread over their purchases. */
class SupplierBalance extends PartyBalance
{
    protected static function party(): string
    {
        return 'supplier';
    }

    protected static function documents(int $partyId): Builder
    {
        return Purchse::where('supplier_id', $partyId);
    }

    protected static function applyDocument(Model $document, float $available): float
    {
        return PurchaseBalance::apply($document, $available);
    }

    protected static function documentFigures(Model $document): array
    {
        return PurchaseBalance::figures($document);
    }

    protected static function returnsRelation(): string
    {
        return 'purchasereturn';
    }

    protected static function duePayments(int $partyId): float
    {
        return (float) SupplierDuePayment::where('supplier_id', $partyId)->sum('amount');
    }

    protected static function refundPayments(User $user): float
    {
        return (float) PurchaseReturnPayment::where('supplier_id', $user->id)->sum('amount');
    }

    protected static function owed(User $user): float
    {
        return (float) $user->payable($user->id);
    }
}
