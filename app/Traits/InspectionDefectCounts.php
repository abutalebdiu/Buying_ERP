<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A defect line takes its severity from its defect code when none is chosen, keeps the inspection's
 * counts up to date, and is fixed once the inspection is finished.
 */
trait InspectionDefectCounts
{
    public static function bootInspectionDefectCounts(): void
    {
        static::saving(function ($line) {
            if (! $line->severity && $line->defect_code_id) {
                $line->severity = DB::table('defect_codes')->where('id', $line->defect_code_id)->value('severity');
            }
        });

        static::saved(fn ($line) => self::refreshInspection($line->inspection_id, $line->getOriginal('inspection_id')));

        static::deleting(function ($line) {
            if (DB::table('inspections')->where('id', $line->inspection_id)->value('result') !== null) {
                throw ValidationException::withMessages(['inspection_id' => __('This inspection is finished, so its defects are fixed.')]);
            }
        });

        static::deleted(fn ($line) => self::refreshInspection($line->inspection_id));
    }

    private static function refreshInspection(...$ids): void
    {
        foreach (array_unique(array_filter($ids)) as $id) {
            \App\Models\Quality\Inspection::find($id)?->refreshCounts();
        }
    }
}
