<?php

namespace App\Traits;

/** A KPI target's period is kept as 2027, 2027-Q1 or 2027-01, in capitals and without spaces (design 7.16). */
trait KpiPeriod
{
    public function setPeriodAttribute($value): void
    {
        $this->attributes['period'] = strtoupper(preg_replace('/\s+/', '', (string) $value));
    }
}
