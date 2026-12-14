<?php

namespace App\Traits;

use App\Support\Export;
use App\Support\Logistics;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A booking, container, tracking event or freight bill of a shipment (design 7.10).
 *
 * A booking is numbered by the system (BKG-2026-0001); while its shipment is a draft, the forwarder,
 * vessel and ETD it confirms fill the shipment where those are still blank. A container number and
 * seal are kept in capitals without spaces. A freight bill that has money paid against it stays.
 */
trait LogisticsRecord
{
    public static function bootLogisticsRecord(): void
    {
        static::creating(function ($row) {
            if ($row->getTable() === 'bookings') {
                $row->code = $row->code ?: Export::nextCode('bookings');
            }
        });

        static::saving(function ($row) {
            if ($row->getTable() === 'containers') {
                $row->container_no = Logistics::cleanContainerNo($row->container_no);
                $row->seal_no = $row->seal_no !== null ? strtoupper(trim($row->seal_no)) : null;
            }
        });

        static::saved(function ($row) {
            if ($row->getTable() !== 'bookings') {
                return;
            }
            $s = DB::table('shipments')->where('id', $row->shipment_id)->first(['id', 'stage', 'forwarder_id', 'vessel', 'etd']);
            if (! $s || ($s->stage ?: 'draft') !== 'draft') {
                return;
            }
            $fill = array_filter([
                'forwarder_id' => $s->forwarder_id ? null : $row->forwarder_id,
                'vessel' => $s->vessel ? null : $row->vessel,
                'etd' => $s->etd ? null : $row->etd,
            ]);
            if ($fill) {
                DB::table('shipments')->where('id', $s->id)->update($fill + ['updated_at' => now()]);
                if (isset($fill['etd'])) {
                    Export::refreshExpDates((int) $s->id);
                }
            }
        });

        static::deleting(function ($row) {
            if ($row->getTable() === 'freight_bills' && (float) $row->paid_amount > 0) {
                throw ValidationException::withMessages(['paid_amount' => __('Money is paid against this bill, so it stays. Set the paid amount to 0 first if the payment was entered by mistake.')]);
            }
        });
    }

    public function getEventLabelAttribute(): string
    {
        return Logistics::eventLabel($this->event);
    }

    public function getDueAmountAttribute(): float
    {
        return round((float) $this->amount - (float) $this->paid_amount, 4);
    }
}
