<?php

namespace App\Traits;

use Illuminate\Validation\ValidationException;

/** A released reservation is history: only its remarks change, and it is not deleted. */
trait ReservationWorkflow
{
    public static function bootReservationWorkflow(): void
    {
        static::saving(function ($r) {
            if ($r->exists && $r->getOriginal('released_at')) {
                $changed = array_diff(array_keys($r->getDirty()), ['status', 'edit_id', 'updated_at', 'remarks']);
                if ($changed) {
                    throw ValidationException::withMessages(['qty' => $r->isDirty('deleted_id') && count($changed) === 1
                        ? __('A released reservation is kept as history and cannot be deleted.')
                        : __('A released reservation is not changed.')]);
                }
            }
        });

        static::deleting(function ($r) {
            if ($r->released_at) {
                throw ValidationException::withMessages(['qty' => __('A released reservation is kept as history and cannot be deleted.')]);
            }
        });
    }

    public function getRecordLockedAttribute(): bool
    {
        return (bool) $this->released_at;
    }

    public function getReleasedLabelAttribute(): string
    {
        return $this->released_at ? \Carbon\Carbon::parse($this->released_at)->format('d M Y') : __('Held');
    }
}
