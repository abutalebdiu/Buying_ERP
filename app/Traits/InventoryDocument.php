<?php

namespace App\Traits;

use App\Support\Inventory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A GRN, a stock transfer or a stock count: numbered by the system (GRN-2026-0001), changed and
 * deleted only while it is a draft. Posting writes the stock movements (App\Support\Inventory).
 */
trait InventoryDocument
{
    /** Child table and its key, per document table. */
    protected static array $documentLines = [
        'grns' => ['grn_lines', 'grn_id'],
        'stock_transfers' => ['stock_transfer_lines', 'stock_transfer_id'],
        'stocktakes' => ['stocktake_lines', 'stocktake_id'],
    ];

    public static function bootInventoryDocument(): void
    {
        static::creating(function ($doc) {
            $doc->code = $doc->code ?: Inventory::nextCode($doc->getTable());
            $doc->stage = 'draft';
        });

        static::saving(function ($doc) {
            if ($doc->exists && ($doc->getOriginal('stage') ?: 'draft') !== 'draft') {
                $changed = array_diff(array_keys($doc->getDirty()), ['status', 'edit_id', 'updated_at', 'remarks', 'deleted_id']);
                if ($changed) {
                    throw ValidationException::withMessages(['stage' => __('A posted or cancelled document is not changed.')]);
                }
                if (array_keys($doc->getDirty()) === ['deleted_id'] || $doc->isDirty('deleted_id')) {
                    throw ValidationException::withMessages(['stage' => __('A posted or cancelled document cannot be deleted.')]);
                }
            }
        });

        static::deleting(function ($doc) {
            if (($doc->stage ?: 'draft') !== 'draft') {
                throw ValidationException::withMessages(['stage' => __('A posted or cancelled document cannot be deleted.')]);
            }
            [$lines, $key] = static::$documentLines[$doc->getTable()];
            DB::table($lines)->where($key, $doc->id)->delete();
        });
    }

    public function getRecordLockedAttribute(): bool
    {
        return ($this->stage ?: 'draft') !== 'draft';
    }

    public function getChildrenLockedAttribute(): bool
    {
        return $this->record_locked;
    }

    /** A GRN's bill matches go on only once it is posted; its lines only while it is a draft. */
    public function childLocked(string $child): bool
    {
        return $child === 'invoice_matches' ? ($this->stage ?: 'draft') !== 'posted' : $this->record_locked;
    }

    public function getStageLabelAttribute(): string
    {
        return __(Inventory::STAGE_LABELS[$this->stage ?: 'draft'] ?? $this->stage);
    }
}
