<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * HR and admin, the remaining part (design 7.15, plan step S51): recruitment, performance reviews (optional),
 * who holds which asset, repairs, office travel, vehicles and holidays.
 *
 * Nothing here posts to the books. A trip's advance and its settlement, and a repair's bill, are paid through the
 * existing salary advance and expense screens; a repair can name the expense that paid it.
 */
class Hr
{
    public const SETTINGS = [
        'hr.alert_days' => ['Days ahead to show expiring papers, services due and posts closing', ['required', 'integer', 'min:1', 'max:365'], 'number', '30'],
        'hr.leave_skip_holidays' => ['Leave counts working days only (skips the holiday list)', ['required', 'in:0,1'], 'boolean', '1'],
    ];

    public const EMPLOYMENT_TYPES = ['full_time' => 'Full time', 'part_time' => 'Part time', 'contract' => 'Contract', 'intern' => 'Intern'];

    public const POST_STAGES = ['open' => 'Open', 'on_hold' => 'On hold', 'closed' => 'Closed', 'filled' => 'Filled'];

    public const APPLICANT_STAGES = [
        'applied' => 'Applied', 'shortlisted' => 'Shortlisted', 'interview' => 'Interview', 'offered' => 'Offered',
        'hired' => 'Hired', 'rejected' => 'Rejected', 'withdrawn' => 'Withdrawn',
    ];

    /** Stages the form may set; "hired" comes only from the Hire button, which makes the employee. */
    public const FORM_STAGES = ['applied', 'shortlisted', 'interview', 'offered', 'rejected', 'withdrawn'];

    public const SOURCES = [
        'website' => 'Company website', 'job_portal' => 'Job portal', 'referral' => 'Referral', 'walk_in' => 'Walk-in',
        'agency' => 'Recruitment agency', 'social' => 'Social media', 'other' => 'Other',
    ];

    public const REVIEW_STAGES = ['draft' => 'Draft', 'final' => 'Final'];

    /** Score (0–100) from: rating. The highest band the score reaches. */
    public const RATINGS = [90 => 'Outstanding', 75 => 'Very good', 60 => 'Good', 40 => 'Needs improvement', 0 => 'Unsatisfactory'];

    public const CONDITIONS = ['new' => 'New', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor', 'damaged' => 'Damaged'];

    /** Condition on return may also be "lost". */
    public const RETURN_CONDITIONS = ['new' => 'New', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor', 'damaged' => 'Damaged', 'lost' => 'Lost'];

    public const MAINTENANCE_TYPES = [
        'repair' => 'Repair', 'service' => 'Routine service', 'amc' => 'Maintenance contract (AMC)', 'inspection' => 'Inspection / check', 'parts' => 'Parts replaced',
    ];

    public const TRAVEL_MODES = [
        'air' => 'Air', 'train' => 'Train', 'bus' => 'Bus', 'launch' => 'Launch / ship', 'car' => 'Hired car',
        'office_vehicle' => 'Office vehicle', 'other' => 'Other',
    ];

    public const TRAVEL_STAGES = ['pending' => 'Waiting approval', 'approved' => 'Approved', 'rejected' => 'Rejected', 'settled' => 'Settled', 'cancelled' => 'Cancelled'];

    public const FUEL_TYPES = ['octane' => 'Octane', 'petrol' => 'Petrol', 'diesel' => 'Diesel', 'cng' => 'CNG', 'lpg' => 'LPG', 'hybrid' => 'Hybrid', 'electric' => 'Electric'];

    public const PREFIXES = ['job_posts' => 'JP', 'travel_requests' => 'TR'];

    public const BADGES = [
        'open' => 'success', 'on_hold' => 'warning', 'closed' => 'secondary', 'filled' => 'primary',
        'applied' => 'secondary', 'shortlisted' => 'info', 'interview' => 'warning', 'offered' => 'primary', 'hired' => 'success', 'rejected' => 'danger', 'withdrawn' => 'secondary',
        'draft' => 'secondary', 'final' => 'success',
        'pending' => 'warning', 'approved' => 'success', 'settled' => 'primary', 'cancelled' => 'secondary',
    ];

    public static function setting(string $key)
    {
        $default = self::SETTINGS[$key][3] ?? null;
        if (! Schema::hasTable('settings')) {
            return $default;
        }
        $v = DB::table('settings')->whereNull('deleted_at')->where('key', $key)->value('value');

        return $v === null || $v === '' ? $default : $v;
    }

    public static function alertDays(): int
    {
        return max(1, min(365, (int) self::setting('hr.alert_days')));
    }

    public static function nextCode(string $table): string
    {
        $prefix = self::PREFIXES[$table] . '-' . now()->year . '-';
        $last = DB::table($table)->where('code', 'like', $prefix . '%')->orderByDesc('code')->value('code');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public static function rating($score): ?string
    {
        if ($score === null || $score === '') {
            return null;
        }
        foreach (self::RATINGS as $from => $label) {
            if ((float) $score >= $from) {
                return $label;
            }
        }

        return null;
    }

    public static function label(array $list, ?string $key): string
    {
        return $key === null || $key === '' ? '' : __($list[$key] ?? $key);
    }

    public static function badge(array $list, ?string $key): string
    {
        if ($key === null || $key === '') {
            return '';
        }

        return '<span class="badge bg-' . (self::BADGES[$key] ?? 'secondary') . '">' . e(self::label($list, $key)) . '</span>';
    }

    /* ------------------------------------------------------------------ */
    /*  Holidays and leave                                                  */
    /* ------------------------------------------------------------------ */

    /** Holidays between two dates, date => row. */
    public static function holidays(string $from, string $to): Collection
    {
        return DB::table('holidays')->whereNull('deleted_at')->where('status', 'Active')
            ->whereBetween('holiday_on', [$from, $to])->orderBy('holiday_on')->get()->keyBy(fn ($h) => substr((string) $h->holiday_on, 0, 10));
    }

    /**
     * Days a leave from $from to $to takes: every day, or the working days only when the setting
     * hr.leave_skip_holidays is on (the default). Returns [days, holidays left out].
     */
    public static function leaveDays(string $from, string $to): array
    {
        $start = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->startOfDay();
        $all = (int) $start->diffInDays($end) + 1;
        if ((string) self::setting('hr.leave_skip_holidays') !== '1') {
            return [$all, collect()];
        }
        $off = self::holidays($start->toDateString(), $end->toDateString());

        return [max(0, $all - $off->count()), $off];
    }

    /** The days of one weekday (0 Sunday … 6 Saturday) in a calendar year. */
    public static function weekdaysOf(int $year, array $weekdays): array
    {
        $out = [];
        for ($d = Carbon::create($year, 1, 1); $d->year === $year; $d->addDay()) {
            if (in_array($d->dayOfWeek, $weekdays, true)) {
                $out[] = $d->toDateString();
            }
        }

        return $out;
    }

    /* ------------------------------------------------------------------ */
    /*  Assets                                                              */
    /* ------------------------------------------------------------------ */

    public static function asset($id): ?object
    {
        return $id ? DB::table('assets')->whereNull('deleted_at')->where('id', $id)->first() : null;
    }

    /** How many of an asset are out with people now, leaving out one custody row. */
    public static function heldQty(int $assetId, ?int $exceptId = null): int
    {
        return (int) DB::table('asset_custodies')->whereNull('deleted_at')->where('asset_id', $assetId)->whereNull('returned_on')
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->sum('qty');
    }

    /** Next asset code, AST-00001 and on. */
    public static function nextAssetCode(): string
    {
        $last = DB::table('assets')->where('code', 'like', 'AST-%')->orderByRaw('LENGTH(code) DESC')->orderByDesc('code')->value('code');
        $n = $last ? ((int) substr($last, 4)) + 1 : 1;

        return 'AST-' . str_pad((string) $n, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Who holds what, now: open custody rows with the asset, the person, their department and branch.
     * Filters: employee_id, branch_id, cost_center_id, department_id, search.
     */
    public static function custodyReport(array $f = []): Collection
    {
        return DB::table('asset_custodies as c')
            ->join('assets as a', 'a.id', '=', 'c.asset_id')
            ->join('employees as e', 'e.id', '=', 'c.employee_id')
            ->leftJoin('departments as d', 'd.id', '=', 'e.department_id')
            ->leftJoin('branches as b', 'b.id', '=', 'e.branch_id')
            ->leftJoin('cost_centers as cc', 'cc.id', '=', 'e.cost_center_id')
            ->whereNull('c.deleted_at')->whereNull('a.deleted_at')->whereNull('c.returned_on')
            ->when($f['employee_id'] ?? null, fn ($q, $v) => $q->where('c.employee_id', $v))
            ->when($f['branch_id'] ?? null, fn ($q, $v) => $q->where('e.branch_id', $v))
            ->when($f['cost_center_id'] ?? null, fn ($q, $v) => $q->where('e.cost_center_id', $v))
            ->when($f['department_id'] ?? null, fn ($q, $v) => $q->where('e.department_id', $v))
            ->when(trim((string) ($f['search'] ?? '')), fn ($q, $v) => $q->where(fn ($w) => $w->where('a.title', 'like', "%$v%")
                ->orWhere('a.code', 'like', "%$v%")->orWhere('e.name', 'like', "%$v%")->orWhere('e.emp_id', 'like', "%$v%")))
            ->orderBy('e.name')->orderBy('a.code')
            ->get([
                'c.id', 'c.asset_id', 'c.employee_id', 'c.qty', 'c.location', 'c.purpose', 'c.given_on', 'c.condition_out',
                'a.code as asset_code', 'a.title as asset_title', 'a.price', 'a.qty as asset_qty',
                'e.name as employee_name', 'e.emp_id', 'e.status as employee_status', 'e.designation',
                'd.name as department_name', 'b.name as branch_name', 'cc.name as cost_center_name',
            ])
            ->map(function ($r) {
                $r->value = round((float) $r->price * (int) $r->qty, 2);
                $r->days = (int) Carbon::parse($r->given_on)->startOfDay()->diffInDays(now()->startOfDay());

                return $r;
            });
    }

    /** Assets and how they stand: in store, out (qty), with whom, latest repair, next service. */
    public static function assetStatus(int $assetId): array
    {
        $holders = DB::table('asset_custodies as c')->join('employees as e', 'e.id', '=', 'c.employee_id')
            ->whereNull('c.deleted_at')->where('c.asset_id', $assetId)->whereNull('c.returned_on')
            ->get(['c.id', 'c.qty', 'c.given_on', 'c.location', 'e.id as employee_id', 'e.name', 'e.emp_id']);
        $next = DB::table('asset_maintenances')->whereNull('deleted_at')->where('asset_id', $assetId)->orderByDesc('serviced_on')->orderByDesc('id')->first();

        return ['holders' => $holders, 'out' => (int) $holders->sum('qty'), 'last_service' => $next];
    }

    /* ------------------------------------------------------------------ */
    /*  Trips                                                               */
    /* ------------------------------------------------------------------ */

    public static function trip($id): ?object
    {
        return $id ? DB::table('travel_requests')->whereNull('deleted_at')->where('id', $id)->first() : null;
    }

    /** Money still to settle on a trip: positive = pay the employee, negative = the employee returns it. */
    public static function tripBalance(object $t): ?float
    {
        return $t->actual_cost === null ? null : round((float) $t->actual_cost - (float) $t->advance, 2);
    }

    /* ------------------------------------------------------------------ */
    /*  The desk                                                            */
    /* ------------------------------------------------------------------ */

    public static function desk(): array
    {
        $today = now()->toDateString();
        $soon = now()->addDays(self::alertDays())->toDateString();

        $posts = DB::table('job_posts as p')->leftJoin('departments as d', 'd.id', '=', 'p.department_id')
            ->leftJoin('designations as g', 'g.id', '=', 'p.designation_id')
            ->whereNull('p.deleted_at')->whereIn('p.stage', ['open', 'on_hold'])
            ->orderBy('p.closes_on')->get(['p.*', 'd.name as department_name', 'g.name as designation_name']);
        $counts = DB::table('applicants')->whereNull('deleted_at')->whereIn('job_post_id', $posts->pluck('id')->all() ?: [0])
            ->selectRaw('job_post_id, stage, COUNT(*) n')->groupBy('job_post_id', 'stage')->get()->groupBy('job_post_id');
        $posts->each(function ($p) use ($counts) {
            $p->by_stage = collect($counts->get($p->id, []))->pluck('n', 'stage')->all();
            $p->applicants = array_sum($p->by_stage);
            $p->hired = (int) ($p->by_stage['hired'] ?? 0);
        });

        $pipeline = DB::table('applicants as a')->join('job_posts as p', 'p.id', '=', 'a.job_post_id')
            ->whereNull('a.deleted_at')->whereNull('p.deleted_at')->whereIn('a.stage', ['interview', 'offered'])
            ->orderByRaw('a.interview_at IS NULL, a.interview_at')->limit(15)
            ->get(['a.id', 'a.name', 'a.stage', 'a.interview_at', 'a.offered_salary', 'a.joining_on', 'p.title', 'p.code']);

        $trips = DB::table('travel_requests as t')->join('employees as e', 'e.id', '=', 't.employee_id')
            ->whereNull('t.deleted_at')->whereIn('t.stage', ['pending', 'approved'])
            ->orderBy('t.from_on')->get(['t.*', 'e.name as employee_name', 'e.emp_id']);
        // foreach, not each(): each() stops at the first closure that returns false.
        foreach ($trips as $t) {
            $t->to_settle = $t->stage === 'approved' && $t->to_on < $today;
        }

        $held = self::custodyReport();
        $leavers = $held->filter(fn ($r) => $r->employee_status !== 'Active')->values();

        $maint = DB::table('asset_maintenances as m')->join('assets as a', 'a.id', '=', 'm.asset_id')
            ->whereNull('m.deleted_at')->whereNull('a.deleted_at')->whereNull('a.disposed_at')->whereNotNull('m.next_due_on')
            ->whereRaw('m.id = (SELECT m2.id FROM asset_maintenances m2 WHERE m2.asset_id = m.asset_id AND m2.deleted_at IS NULL ORDER BY m2.serviced_on DESC, m2.id DESC LIMIT 1)')
            ->where('m.next_due_on', '<=', $soon)->orderBy('m.next_due_on')
            ->get(['m.id', 'm.asset_id', 'm.next_due_on', 'm.type', 'm.serviced_on', 'a.code', 'a.title']);

        $papers = collect();
        $fields = ['fitness_expires_on' => 'Fitness', 'tax_token_expires_on' => 'Tax token', 'insurance_expires_on' => 'Insurance', 'route_permit_expires_on' => 'Route permit'];
        foreach (DB::table('vehicles as v')->leftJoin('employees as e', 'e.id', '=', 'v.driver_id')->whereNull('v.deleted_at')->where('v.status', 'Active')
            ->get(['v.*', 'e.name as driver_name']) as $v) {
            foreach ($fields as $col => $what) {
                if ($v->$col && $v->$col <= $soon) {
                    $papers->push((object) ['vehicle_id' => $v->id, 'reg_no' => $v->reg_no, 'model' => $v->model, 'driver' => $v->driver_name,
                        'paper' => $what, 'expires_on' => $v->$col, 'expired' => $v->$col < $today]);
                }
            }
        }

        $holidays = DB::table('holidays')->whereNull('deleted_at')->where('status', 'Active')->where('holiday_on', '>=', $today)
            ->where('type', '!=', 'weekly')->orderBy('holiday_on')->limit(6)->get();

        $reviews = DB::table('performance_reviews')->whereNull('deleted_at')->selectRaw('stage, COUNT(*) n')->groupBy('stage')->pluck('n', 'stage');

        return compact('posts', 'pipeline', 'trips', 'held', 'leavers', 'maint', 'papers', 'holidays', 'reviews', 'today');
    }
}
