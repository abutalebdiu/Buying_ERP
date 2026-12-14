<?php

namespace App\Traits;

use App\Lib\FinancialYears;

/**
 * A row that belongs to an accounting period.
 *
 * Once that period is closed the row is frozen: it cannot be written, moved
 * to another date, or removed. Moving a row *out* of a closed year is refused
 * too, because the closed year's figures would change behind its back.
 *
 * Query-builder inserts, updates and deletes bypass this — go through the
 * model. From Step 3 the journal entry uses the same trait.
 */
trait LocksClosedYears
{
    public static function bootLocksClosedYears(): void
    {
        static::saving(function ($row) {
            FinancialYears::guard($row->{$row->yearDateColumn()});

            if ($row->exists) {
                $was = $row->getOriginal($row->yearDateColumn());

                if ($was && FinancialYears::normalise($was) !== FinancialYears::normalise($row->{$row->yearDateColumn()})) {
                    FinancialYears::guard($was);
                }
            }
        });

        static::deleting(function ($row) {
            FinancialYears::guard($row->getOriginal($row->yearDateColumn()) ?: $row->{$row->yearDateColumn()});
        });
    }

    /** The column holding the date the entry is recorded on. */
    public function yearDateColumn(): string
    {
        return 'date';
    }
}
