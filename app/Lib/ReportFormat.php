<?php

namespace App\Lib;

/**
 * The parts every report shares: the period line, who printed it and when.
 *
 * Used by the screen toolbar (report.inc.toolbar), the print letterhead
 * (report.inc.letterhead) and the PDF layout (report.print.layouts.app), so a
 * report says the same thing about itself wherever it is read.
 */
class ReportFormat
{
    /** "From 01 Jul 2026 to 31 Dec 2026" from a "<from>to<to>" range, or "As on …" from one date. */
    public static function period(?string $range = null, ?string $asOf = null): ?string
    {
        // A balance-type report (stock, ageing, valuation) is "as on" its day, whatever range it was opened with.
        if ($asOf && ($day = self::day(substr($asOf, 0, 10)))) {
            return __('As on :d', ['d' => $day]);
        }

        $parts = $range ? explode('to', $range) : [];
        $from  = self::day(substr(trim($parts[0] ?? ''), 0, 10));
        $to    = self::day(substr(trim($parts[1] ?? ''), 0, 10));

        if ($from && $to) {
            return $from === $to ? __('For :d', ['d' => $from]) : __('From :a to :b', ['a' => $from, 'b' => $to]);
        }
        return null;
    }

    public static function day(?string $date): ?string
    {
        if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}/', $date) || !strtotime($date)) {
            return null;
        }

        return date('d M Y', strtotime($date));
    }

    public static function printedBy(): string
    {
        return auth('admin')->user()?->name ?? auth('employee')->user()?->name ?? '—';
    }

    public static function printedAt(): string
    {
        return now()->format('d M Y, h:i A');
    }
}
