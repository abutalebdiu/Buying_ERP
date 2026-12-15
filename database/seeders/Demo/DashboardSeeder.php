<?php

namespace Database\Seeders\Demo;

use App\Models\Dashboard\KpiTarget;
use App\Models\Dashboard\ReportSchedule;
use App\Models\Dashboard\SavedReport;
use App\Support\Board;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard part of the CrmSystem stage: KPI targets (the management dashboard works out the actuals itself),
 * saved views of report pages and the report e-mail schedules.
 */
class DashboardSeeder
{
    /** schedule name => [report, frequency, weekday, month day, send at, recipients, created, last run, last result] */
    public function run(): void
    {
        $this->kpiTargets();
        $this->savedViews();
        $this->schedules();
    }

    private function round(float $x, float $step): float
    {
        return round($x / $step) * $step;
    }

    private function kpiTargets(): void
    {
        $actual = fn (string $code, string $from, string $to) => (float) (Board::kpiActual($code, $from, $to) ?? 0);
        $months = ['2026-10' => ['2026-10-01', '2026-10-31'], '2026-11' => ['2026-11-01', '2026-11-30'], '2026-12' => ['2026-12-01', '2026-12-31']];

        // What the story's orders are worth by the month they were confirmed / shipped (used when the books have no figure yet).
        $confirmed = fn (string $a, string $b) => (float) DB::table('orders')->whereNotNull('confirmed_at')->where('order_status', '!=', 'Cancelled')->whereBetween(DB::raw('date(confirmed_at)'), [$a, $b])->sum('base_total');
        $shipped = function (string $a, string $b) {
            $sum = 0.0;
            foreach (Story::ORDERS as $o) {
                if (isset($o['ship']) && $o['ship'] >= $a && $o['ship'] <= $b) {
                    $sum += (float) DB::table('orders')->where('po_number', $o['po'])->value('base_total');
                }
            }

            return $sum;
        };
        $closed = fn () => (float) DB::table('orders')->where('order_status', 'Closed')->sum('base_total');

        $oct = $confirmed(...$months['2026-10']);
        $nov = $confirmed(...$months['2026-11']);
        $targets = [
            // [kpi, period, target]
            ['orders_count', '2026-10', 8], ['orders_count', '2026-11', 8], ['orders_count', '2026-12', 6],
            ['orders_value', '2026-10', $this->round($oct * 0.88, 5000000)],
            ['orders_value', '2026-11', $this->round($nov * 1.12, 5000000)],
            ['orders_value', '2026-12', 90000000],
            ['shipped_value', '2026-11', $this->round(max($actual('shipped_value', ...$months['2026-11']), $shipped(...$months['2026-11'])) * 1.06, 1000000)],
            ['shipped_value', '2026-12', $this->round(max($actual('shipped_value', ...$months['2026-12']), $shipped(...$months['2026-12'])) * 1.35, 5000000)],
            ['on_time_pct', '2026-11', 90], ['on_time_pct', '2026-12', 90],
            ['qc_pass_pct', '2026-Q4', 90],
            ['commission_received', '2026-11', $this->round(max($actual('commission_received', ...$months['2026-11']), $closed() * 0.04) * 0.95, 100000)],
            ['commission_received', '2026-12', $this->round(max($actual('commission_received', ...$months['2026-12']), $closed() * 0.05) * 1.8, 100000)],
            ['export_money', '2026-11', $this->round(max($actual('export_money', ...$months['2026-11']), $closed() * 0.55) * 1.1, 1000000)],
            ['export_money', '2026-12', $this->round(max($actual('export_money', ...$months['2026-12']), $closed() * 0.45) * 1.5, 5000000)],
        ];
        foreach ($targets as [$code, $period, $value]) {
            CrmSystemKit::act('2026-10-15 11:00:00', 'karim', fn () => KpiTarget::create([
                'kpi_code' => $code, 'branch_id' => null, 'period' => $period, 'target' => $value, 'status' => 'Active', 'entry_id' => CrmSystemKit::admin('karim'),
            ]));
        }
        // Next year's plan, set this week.
        foreach ([['orders_count', '2027', 90], ['orders_value', '2027', 1200000000], ['commission_received', '2027', 60000000], ['qc_pass_pct', '2027', 92]] as [$code, $period, $value]) {
            CrmSystemKit::act('2026-12-14 12:30:00', 'karim', fn () => KpiTarget::create([
                'kpi_code' => $code, 'branch_id' => null, 'period' => $period, 'target' => $value, 'status' => 'Active', 'entry_id' => CrmSystemKit::admin('karim'),
            ]));
        }
        // The Chattogram office has its own order target for December.
        CrmSystemKit::act('2026-11-30 10:00:00', 'karim', fn () => KpiTarget::create([
            'kpi_code' => 'orders_count', 'branch_id' => Demo::id('branches', 'code', 'CTG'), 'period' => '2026-12', 'target' => 2, 'status' => 'Active', 'entry_id' => CrmSystemKit::admin('karim'),
        ]));
    }

    private function savedViews(): void
    {
        // [name, page, filters, shared, owner, saved at]
        $views = [
            ['Nordlys orders (PO NF-)', 'ordermerch.index', ['search' => 'NF-'], 1, 'farhana', '2026-10-21 09:15:00'],
            ['Rhein orders and changes (PO RK-)', 'ordermerch.index', ['search' => 'RK-'], 0, 'farhana', '2026-11-24 10:40:00'],
            ['Management dashboard: December, commercial tab', 'board.index', ['tab' => 'commercial', 'month' => '2026-12'], 1, 'shamima', '2026-12-01 08:50:00'],
            ['Management dashboard: November, accounts tab', 'board.index', ['tab' => 'accounts', 'month' => '2026-11'], 0, 'rubel', '2026-12-02 16:10:00'],
            ['Failed sign-ins', 'auditlog.logins', ['event' => 'failed'], 0, 'karim', '2026-11-05 09:30:00'],
            ['Failed mail and rate-feed calls', 'integrationlog.index', ['status' => 'failed'], 1, 'rubel', '2026-11-30 11:20:00'],
        ];
        foreach ($views as [$name, $page, $filters, $shared, $owner, $when]) {
            CrmSystemKit::act($when, $owner, fn () => SavedReport::create([
                'name' => $name, 'report_code' => $page, 'filters' => json_encode($filters), 'is_shared' => $shared, 'admin_id' => CrmSystemKit::admin($owner),
                'status' => 'Active', 'entry_id' => CrmSystemKit::admin($owner),
            ]));
        }
    }

    /**
     * Every schedule has run on its last due day and its next day is in the future, so nothing goes out now:
     * Sunday 13 Dec was the last Sunday, 1 Dec the last first-of-the-month, and the daily one is paused.
     */
    private function schedules(): void
    {
        $rows = [
            ['Weekly management summary for the MD', 'management', 'weekly', 7, null, '08:00', 'karim@buyinghouse.test', '2026-10-22 15:00:00', 'karim', '2026-12-13 08:00:06', 'sent', 'Active'],
            ['Weekly late work in merchandising', 'merchandising', 'weekly', 7, null, '08:30', 'farhana@buyinghouse.test', '2026-10-22 15:10:00', 'karim', '2026-12-13 08:30:05', 'sent', 'Active'],
            ['Weekly LCs, BTB bills and EXP forms', 'commercial', 'weekly', 7, null, '09:00', 'shamima@buyinghouse.test, karim@buyinghouse.test', '2026-11-05 11:30:00', 'shamima', '2026-12-13 09:00:04', 'sent', 'Active'],
            ['Monthly money to receive', 'receivables', 'monthly', null, 1, '09:00', 'rubel@buyinghouse.test, karim@buyinghouse.test', '2026-10-28 12:00:00', 'rubel', '2026-12-01 09:00:08', 'sent', 'Active'],
            ['Daily needs-attention list (paused after 10 Dec)', 'attention', 'daily', null, null, '08:00', 'karim@buyinghouse.test', '2026-11-30 10:20:00', 'karim', '2026-12-10 08:00:07', 'sent', 'Inactive'],
        ];
        foreach ($rows as [$name, $report, $freq, $weekday, $monthDay, $at, $to, $created, $by, $lastRun, $result, $status]) {
            CrmSystemKit::act($created, $by, fn () => ReportSchedule::create([
                'name' => $name, 'report_code' => $report, 'frequency' => $freq, 'send_at' => $at, 'weekday' => $weekday, 'month_day' => $monthDay, 'recipients' => $to,
                'last_run_at' => $lastRun, 'last_result' => $result, 'last_error' => null, 'status' => $status, 'entry_id' => CrmSystemKit::admin($by),
            ]));
        }
    }
}
