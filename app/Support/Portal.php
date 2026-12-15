<?php

namespace App\Support;

use App\Models\AdminNotification;
use App\Models\System\Attachment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Buyer and factory portal: who sees what.
 *
 * A party signs in with its own row in users (email or mobile + password that staff set on the
 * party page). Buyers see their own orders, samples, shipments and invoices with their own prices;
 * factories see the POs issued to them with the PO price only. Neither sees costing, commission
 * rates, margins or the other side's prices. Staff files show only when staff tick "Show in portal".
 */
class Portal
{
    public const BUYER_TYPES = ['buyer', 'customer'];

    public const FACTORY_TYPES = ['factory'];

    /** Records whose files can be shown in the portal ("Show in portal" on the file list). */
    public const FILE_TYPES = ['ordermerch', 'sample', 'shipment', 'commercialinvoice', 'factorypo', 'productionupdate'];

    /** Order steps a buyer may see (a Draft is still being written up by staff). */
    public const HIDDEN_ORDER_STATUSES = ['Draft'];

    /** Sample answers a buyer may give. */
    public const SAMPLE_RESULTS = [
        'approved' => 'Approved',
        'approved_with_comments' => 'Approved with comments',
        'resubmit' => 'Resubmit',
        'rejected' => 'Rejected',
    ];

    public static function kind($user): string
    {
        $type = strtolower((string) ($user->type ?? ''));

        return in_array($type, self::BUYER_TYPES, true) ? 'buyer' : (in_array($type, self::FACTORY_TYPES, true) ? 'factory' : 'other');
    }

    /**
     * May this account use the portal? Buyer and factory parties need staff to have turned it on
     * (party page > Portal Access). Old customer and supplier logins keep working as before.
     */
    public static function mayEnter($user): bool
    {
        $type = strtolower((string) ($user->type ?? ''));
        if (in_array($type, ['buyer', 'factory'], true)) {
            return ! empty($user->portal_on_at);
        }

        return true;
    }

    /** Does this file belong to a record the signed-in party may see, and is it shown in the portal? */
    public static function fileAllowed(Attachment $file, $user): bool
    {
        if (! $file->portal && (int) $file->party_id !== (int) $user->id) {
            return false;
        }
        $id = (int) $file->attachable_id;
        $kind = self::kind($user);

        if ($kind === 'buyer') {
            return match ($file->attachable_type) {
                'ordermerch' => self::buyerOrders($user->id)->where('id', $id)->exists(),
                'sample' => DB::table('samples as s')->join('styles as st', 'st.id', '=', 's.style_id')->whereNull('s.deleted_at')
                    ->where('s.id', $id)->where('st.buyer_id', $user->id)->exists(),
                'shipment' => self::buyerShipments($user->id)->where('id', $id)->exists(),
                'commercialinvoice' => DB::table('commercial_invoices')->whereNull('deleted_at')->where('id', $id)
                    ->where('buyer_id', $user->id)->where('stage', 'final')->exists(),
                default => false,
            };
        }
        if ($kind === 'factory') {
            return match ($file->attachable_type) {
                'factorypo' => self::factoryPos($user->id)->where('id', $id)->exists(),
                'productionupdate' => DB::table('production_updates')->whereNull('deleted_at')->where('id', $id)->where('factory_id', $user->id)->exists(),
                default => false,
            };
        }

        return false;
    }

    public static function buyerSeesFactory(): bool
    {
        return (string) DB::table('settings')->where('key', 'portal.buyer_sees_factory')->whereNull('deleted_at')->value('value') === '1';
    }

    /** Orders a buyer may open. */
    public static function buyerOrders(int $buyerId)
    {
        return \App\Models\Order\Order::query()->where('customer_id', $buyerId)
            ->whereNotNull('order_status')->whereNotIn('order_status', self::HIDDEN_ORDER_STATUSES);
    }

    /** POs a factory may open: issued to it (closed and cancelled ones stay visible as history). */
    public static function factoryPos(int $factoryId)
    {
        return \App\Models\Sourcing\FactoryPo::query()->where('factory_id', $factoryId)->whereIn('stage', ['issued', 'closed', 'cancelled']);
    }

    /** Shipments a buyer may open: once staff move them past draft. */
    public static function buyerShipments(int $buyerId)
    {
        return DB::table('shipments')->whereNull('deleted_at')->where('buyer_id', $buyerId)->where('stage', '!=', 'draft');
    }

    /** Files shown in the portal for records of one kind: ticked by staff, or added by this party. */
    public static function files(string $type, array $ids, ?int $partyId = null)
    {
        if (! $ids) {
            return collect();
        }

        return Attachment::query()->where('attachable_type', $type)->whereIn('attachable_id', $ids)
            ->where(fn ($q) => $q->where('portal', true)->when($partyId, fn ($q) => $q->orWhere('party_id', $partyId)))
            ->latest('id')->get();
    }

    /** Tell staff in the bell list that a party did something in the portal. */
    public static function tellStaff(int $partyId, string $title, ?string $url = null): void
    {
        $n = new AdminNotification();
        $n->user_id = $partyId;
        $n->title = Str::limit($title, 250);
        $n->click_url = $url ?? '#';
        $n->save();
    }

    public static function partyName($user): string
    {
        return (string) ($user->company_name ?: $user->name);
    }
}
