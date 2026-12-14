<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * QC & Compliance (design 7.7, Decisions Master D14: AQL levels come from the AQL plans, never from code).
 *
 * Sampling follows ISO 2859-1 / ANSI Z1.4, single sampling, normal inspection: the lot size and the
 * plan's inspection level give a code letter, the code letter gives the sample size, and each AQL
 * gives an accept (Ac) and reject (Re) number. An inspection passes when no severity reaches its
 * reject number. A critical AQL of 0 means no critical defect is accepted.
 */
class Qc
{
    /** AQL values a plan may use (0 = none accepted). */
    public const AQL_VALUES = [0, 0.065, 0.10, 0.15, 0.25, 0.40, 0.65, 1.0, 1.5, 2.5, 4.0, 6.5];

    /** Columns of the standard table, smallest first. */
    private const TABLE_AQLS = [0.010, 0.015, 0.025, 0.040, 0.065, 0.10, 0.15, 0.25, 0.40, 0.65, 1.0, 1.5, 2.5, 4.0, 6.5];

    /** Code letters and their sample sizes. */
    public const SAMPLE_SIZES = [
        'A' => 2, 'B' => 3, 'C' => 5, 'D' => 8, 'E' => 13, 'F' => 20, 'G' => 32, 'H' => 50,
        'J' => 80, 'K' => 125, 'L' => 200, 'M' => 315, 'N' => 500, 'P' => 800, 'Q' => 1250, 'R' => 2000,
    ];

    /** Lot size (up to) => code letter for S-1, S-2, S-3, S-4, I, II, III. */
    private const CODE_LETTERS = [
        8 => ['A', 'A', 'A', 'A', 'A', 'A', 'B'],
        15 => ['A', 'A', 'A', 'A', 'A', 'B', 'C'],
        25 => ['A', 'A', 'B', 'B', 'B', 'C', 'D'],
        50 => ['A', 'B', 'B', 'C', 'C', 'D', 'E'],
        90 => ['B', 'B', 'C', 'C', 'C', 'E', 'F'],
        150 => ['B', 'B', 'C', 'D', 'D', 'F', 'G'],
        280 => ['B', 'C', 'D', 'E', 'E', 'G', 'H'],
        500 => ['B', 'C', 'D', 'E', 'F', 'H', 'J'],
        1200 => ['C', 'C', 'E', 'F', 'G', 'J', 'K'],
        3200 => ['C', 'D', 'E', 'G', 'H', 'K', 'L'],
        10000 => ['C', 'D', 'F', 'G', 'J', 'L', 'M'],
        35000 => ['C', 'D', 'F', 'H', 'K', 'M', 'N'],
        150000 => ['D', 'E', 'G', 'J', 'L', 'N', 'P'],
        500000 => ['D', 'E', 'G', 'J', 'M', 'P', 'Q'],
        PHP_INT_MAX => ['D', 'E', 'H', 'K', 'N', 'Q', 'R'],
    ];

    private const LEVEL_COLUMN = ['S-1' => 0, 'S-2' => 1, 'S-3' => 2, 'S-4' => 3, 'I' => 4, 'II' => 5, 'III' => 6];

    /**
     * Along the diagonal of the standard table the accept numbers run 0, (arrow up), (arrow down), 1, 2, 3,
     * 5, 7, 10, 14, 21. An arrow sends you to the nearest plan in its direction, which is what is used here.
     */
    private const DIAGONAL = [0, 'up', 'down', 1, 2, 3, 5, 7, 10, 14, 21];

    public const TYPES = ['inline' => 'Inline', 'pre_final' => 'Pre-final', 'final' => 'Final'];

    public const RESULT_LABELS = ['pass' => 'Passed', 'fail' => 'Failed'];

    public const RESULT_COLORS = ['pass' => 'success', 'fail' => 'danger'];

    public const SEVERITIES = ['critical' => 'Critical', 'major' => 'Major', 'minor' => 'Minor'];

    /** Order statuses that take an inspection or a lab test. */
    public const QC_ORDER_STATUSES = ['Confirmed', 'In production'];

    public static function codeLetter(float $lot, string $level): string
    {
        $column = self::LEVEL_COLUMN[$level] ?? self::LEVEL_COLUMN['II'];
        foreach (self::CODE_LETTERS as $upTo => $letters) {
            if ($lot <= $upTo) {
                return $letters[$column];
            }
        }

        return 'R';
    }

    /** Accept and reject numbers for a code letter and an AQL: [ac, re]. */
    public static function acceptReject(string $letter, float $aql): array
    {
        if ($aql <= 0) {
            return [0, 1];
        }
        $letters = array_keys(self::SAMPLE_SIZES);
        $row = array_search($letter, $letters, true);
        $col = self::aqlColumn($aql);
        $step = $row + $col - 14;
        $last = count(self::DIAGONAL) - 1;

        if ($step < 0) {
            $step = 0;                                   // arrow down to the first plan
        } elseif ($step > $last) {
            $step = $last;                               // arrow up to the last plan
        } elseif (self::DIAGONAL[$step] === 'up') {
            $step = 0;                                   // the row above, first plan
        } elseif (self::DIAGONAL[$step] === 'down') {
            $step = 3;                                   // the row below, next plan
        }
        $ac = self::DIAGONAL[$step];

        return [$ac, $ac === 21 ? 22 : $ac + 1];
    }

    /**
     * The sampling plan for a lot: code letter, sample size (never more than the lot: then everything
     * is checked) and Ac/Re for each severity.
     */
    public static function plan(float $lot, $plan): array
    {
        $plan = is_object($plan) ? $plan : DB::table('aql_plans')->where('id', $plan)->first();
        if (! $plan || $lot < 1) {
            return [];
        }
        $letter = self::codeLetter($lot, (string) $plan->inspection_level);
        $sample = min(self::SAMPLE_SIZES[$letter], (int) floor($lot));
        $out = ['letter' => $letter, 'sample' => $sample, 'full' => $sample >= $lot];
        foreach (['critical', 'major', 'minor'] as $severity) {
            $aql = (float) $plan->{'aql_' . $severity};
            [$ac, $re] = self::acceptReject($letter, $aql);
            $out[$severity] = ['aql' => $aql, 'ac' => $ac, 're' => $re];
        }

        return $out;
    }

    /** Pass when every severity stays at or below its accept number. */
    public static function result(array $plan, int $critical, int $major, int $minor): string
    {
        foreach (['critical' => $critical, 'major' => $major, 'minor' => $minor] as $severity => $found) {
            if ($found > ($plan[$severity]['ac'] ?? 0)) {
                return 'fail';
            }
        }

        return 'pass';
    }

    public static function isAqlValue($value): bool
    {
        if (! is_numeric($value)) {
            return false;
        }
        foreach (self::AQL_VALUES as $allowed) {
            if (abs((float) $value - $allowed) < 0.00001) {
                return true;
            }
        }

        return false;
    }

    /** The most an order (or one delivery) may be inspected as one lot: its qty plus ship tolerance. */
    public static function lotLimit(?int $orderId, ?int $deliveryId = null): float
    {
        if ($deliveryId) {
            $qty = (float) DB::table('order_deliveries')->where('id', $deliveryId)->whereNull('deleted_at')->value('qty');
        } else {
            $qty = (float) DB::table('order_details')->where('order_id', $orderId)->whereNull('deleted_at')->sum('qty');
        }
        $tolerance = (float) DB::table('orders')->where('id', $orderId)->value('tolerance_pct');

        return round($qty * (1 + $tolerance / 100), 3);
    }

    /** Final inspections of an order by delivery: the latest finished result, or null when none. */
    public static function finalByDelivery(int $orderId): array
    {
        $rows = DB::table('inspections')->where('order_id', $orderId)->where('type', 'final')->whereNull('deleted_at')
            ->whereNotNull('result')->orderBy('finished_at')->orderBy('id')->get(['order_delivery_id', 'result', 'code']);
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r->order_delivery_id] = ['result' => $r->result, 'code' => $r->code];
        }

        return $out;
    }

    /** A lab result that has come back (it has a date) is a pass or a fail, not "waiting". */
    public static function labResultRule($resultOn): \Closure
    {
        return function ($attribute, $value, $fail) use ($resultOn) {
            if ($value === 'pending' && filled($resultOn)) {
                $fail(__('The result date is filled in, so choose Pass or Fail.'));
            }
        };
    }

    /** A delivery as people read it: "Delivery 2 · 6,600 pcs · ex-factory 10 Jan 2027". */
    public static function deliveryLabel($id): string
    {
        $d = $id ? DB::table('order_deliveries')->where('id', $id)->first(['delivery_no', 'qty', 'ex_factory_on']) : null;
        if (! $d) {
            return $id ? '' : __('Whole order');
        }

        return __('Delivery') . ' ' . $d->delivery_no . ' · ' . number_format((float) $d->qty) . ' ' . __('pcs')
            . ($d->ex_factory_on ? ' · ' . __('ex-factory') . ' ' . date('d M Y', strtotime($d->ex_factory_on)) : '');
    }

    public static function aqlLabel($value): string
    {
        $v = (float) $value;

        return $v <= 0 ? __('Not accepted (0)') : rtrim(rtrim(number_format($v, 3), '0'), '.');
    }

    private static function aqlColumn(float $aql): int
    {
        $best = 0;
        foreach (self::TABLE_AQLS as $i => $value) {
            if (abs($value - $aql) < 0.00001) {
                return $i;
            }
            if ($value <= $aql) {
                $best = $i;
            }
        }

        return $best;
    }
}
