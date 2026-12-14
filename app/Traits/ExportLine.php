<?php

namespace App\Traits;

use App\Support\Export;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A shipment line, an invoice line, a carton row or a contract's order (design 7.9).
 *
 * Shipment lines and cartons change only while the shipment is a draft; invoice lines only while
 * the invoice is a draft. Each works out its own figures: a shipment line's FOB value from the order
 * price, an invoice line's text, HS code, unit, price and amount from the order line, a carton row's
 * colour and pieces from its size ratio. The parent's totals follow every change.
 */
trait ExportLine
{
    public static function bootExportLine(): void
    {
        $guard = function ($line) {
            $table = $line->getTable();
            if ($table === 'shipment_lines') {
                $stage = DB::table('shipments')->where('id', $line->shipment_id ?: $line->getOriginal('shipment_id'))->value('stage') ?: 'draft';
                if ($stage !== 'draft') {
                    throw ValidationException::withMessages(['shipment_id' => __('This shipment has left or is cancelled, so its lines are fixed.')]);
                }
            }
            if ($table === 'ci_lines') {
                $stage = DB::table('commercial_invoices')->where('id', $line->commercial_invoice_id ?: $line->getOriginal('commercial_invoice_id'))->value('stage') ?: 'draft';
                if ($stage !== 'draft') {
                    throw ValidationException::withMessages(['commercial_invoice_id' => __('This invoice is final, so its lines are fixed.')]);
                }
            }
            if ($table === 'cartons') {
                $stage = DB::table('packing_lists as p')->join('shipments as s', 's.id', '=', 'p.shipment_id')
                    ->where('p.id', $line->packing_list_id ?: $line->getOriginal('packing_list_id'))->value('s.stage') ?: 'draft';
                if ($stage !== 'draft') {
                    throw ValidationException::withMessages(['packing_list_id' => __('The shipment has left or is cancelled, so its cartons are fixed.')]);
                }
            }
        };

        static::saving(function ($line) use ($guard) {
            $guard($line);
            $table = $line->getTable();
            $detail = $line->order_detail_id
                ? DB::table('order_details as d')->leftJoin('products as p', 'p.id', '=', 'd.product_id')->leftJoin('styles as s', 's.id', '=', 'd.style_id')
                    ->where('d.id', $line->order_detail_id)
                    ->first(['d.price', 'd.uom_id', 'd.color_id', 'p.name as product', 'p.hs_code_id as product_hs', 's.style_no', 's.hs_code_id as style_hs'])
                : null;

            if ($table === 'shipment_lines') {
                $line->fob_value = round((float) $line->qty * (float) ($detail?->price ?? 0), 4);
            }
            if ($table === 'ci_lines' && $detail) {
                $line->description = $line->description ?: trim(($detail->style_no ? 'Style ' . $detail->style_no . ' - ' : '') . $detail->product);
                $line->hs_code_id = $line->hs_code_id ?: ($detail->style_hs ?: $detail->product_hs);
                $line->uom_id = $line->uom_id ?: $detail->uom_id;
                $line->unit_price = (float) $line->unit_price > 0 ? $line->unit_price : (float) $detail->price;
                $line->amount = round((float) $line->qty * (float) $line->unit_price, 4);
            }
            if ($table === 'cartons') {
                $line->color_id = $line->color_id ?: $detail?->color_id;
                $ratio = is_array($line->size_ratio) ? $line->size_ratio : Export::parseRatio(is_string($line->size_ratio) && str_starts_with($line->size_ratio, '{') ? Export::ratioLabel($line->size_ratio) : $line->size_ratio);
                $line->size_ratio = $ratio ? json_encode($ratio) : null;
                if ($ratio && ! (int) $line->pcs_per_carton) {
                    $line->pcs_per_carton = array_sum($ratio);
                }
            }
        });

        static::saved(function ($line) {
            if ($line->getTable() === 'ci_lines') {
                Export::refreshCi($line->commercial_invoice_id);
                if ($line->wasChanged('commercial_invoice_id')) {
                    Export::refreshCi($line->getOriginal('commercial_invoice_id'));
                }
            }
            if ($line->getTable() === 'cartons') {
                Export::refreshPackingList($line->packing_list_id);
            }
        });

        static::deleting($guard);

        static::deleted(function ($line) {
            if ($line->getTable() === 'ci_lines') {
                Export::refreshCi($line->commercial_invoice_id);
            }
            if ($line->getTable() === 'cartons') {
                Export::refreshPackingList($line->packing_list_id);
            }
        });
    }

    /** A carton row's size ratio as people type it (S:2, M:4). */
    public function getSizeRatioLabelAttribute(): string
    {
        return Export::ratioLabel($this->size_ratio);
    }
}
