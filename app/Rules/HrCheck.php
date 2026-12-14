<?php

namespace App\Rules;

use App\Support\Hr;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Checks of the HR and admin forms that read more than one field or other rows (design 7.15, S51).
 *
 * new HrCheck('what', $this->all(), $id): $in is the form, $id the row being edited (or null).
 */
class HrCheck implements ValidationRule
{
    private ?int $id;

    /** Checks that guard the whole row run even on a blank field. */
    private const IMPLICIT = ['post_stage', 'applicant_stage', 'review_lock', 'custody_return', 'trip_lock', 'trip_vehicle', 'review_people'];

    public bool $implicit = false;

    public function __construct(private string $check, private array $in = [], $id = null)
    {
        $this->implicit = in_array($check, self::IMPLICIT, true);
        $this->id = is_object($id) ? (int) $id->getKey() : (is_numeric($id) ? (int) $id : null);
    }

    private function in(string $key)
    {
        $v = $this->in[$key] ?? null;

        return $v === '' ? null : $v;
    }

    private function row(string $table): ?object
    {
        return $this->id ? DB::table($table)->whereNull('deleted_at')->where('id', $this->id)->first() : null;
    }

    private function date($v): ?Carbon
    {
        try {
            return $v ? Carbon::parse($v)->startOfDay() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function d($v): string
    {
        return $v ? Carbon::parse($v)->format('d M Y') : '';
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $method = 'check' . str_replace('_', '', ucwords($this->check, '_'));
        $this->{$method}($value, $fail);
    }

    /* ---------------- Job posts ---------------- */

    /** A designation that belongs to a department fits a post of that department. */
    private function checkPostDesignation($value, Closure $fail): void
    {
        $g = $value ? DB::table('designations')->whereNull('deleted_at')->where('id', $value)->first() : null;
        $dept = $this->in('department_id');
        if ($g && $g->department_id && $dept && (int) $g->department_id !== (int) $dept) {
            $fail(__(':g belongs to the :d department. Choose that department or another designation.', [
                'g' => $g->name, 'd' => DB::table('departments')->where('id', $g->department_id)->value('name') ?: '?']));
        }
    }

    /** Vacancies cannot go below the people already hired for the post. */
    private function checkPostVacancies($value, Closure $fail): void
    {
        if (! $this->id) {
            return;
        }
        $hired = DB::table('applicants')->whereNull('deleted_at')->where('job_post_id', $this->id)->where('stage', 'hired')->count();
        if ((int) $value < $hired) {
            $fail(__(':n people are already hired for this post, so vacancies cannot be fewer than :n.', ['n' => $hired]));
        }
    }

    /** A closed post says why; "filled" comes once every vacancy is hired. */
    private function checkPostStage($value, Closure $fail): void
    {
        $value = $value ?: 'open';
        if ($value === 'closed' && blank($this->in('closed_reason'))) {
            $fail(__('Say why the post is closed.'));
        }
        if ($value === 'filled') {
            $hired = $this->id ? DB::table('applicants')->whereNull('deleted_at')->where('job_post_id', $this->id)->where('stage', 'hired')->count() : 0;
            if ($hired < (int) $this->in('vacancies')) {
                $fail(__('A post is filled once every vacancy has a hired applicant (:h of :v now). Close it instead if hiring stops.', ['h' => $hired, 'v' => (int) $this->in('vacancies')]));
            }
        }
    }

    /** A post opens no more than a year ahead. */
    private function checkPostOpens($value, Closure $fail): void
    {
        $d = $this->date($value);
        if ($d && $d->gt(now()->startOfDay()->addYear())) {
            $fail(__('The opening date must be within a year from today.'));
        }
    }

    /* ---------------- Applicants ---------------- */

    /** A new applicant goes to an open post, dated within its opening and closing. */
    private function checkApplicantPost($value, Closure $fail): void
    {
        $post = $value ? DB::table('job_posts')->whereNull('deleted_at')->where('id', $value)->first() : null;
        if (! $post) {
            return;
        }
        $old = $this->row('applicants');
        if ((! $old || (int) $old->job_post_id !== (int) $value) && ($post->stage ?: 'open') !== 'open') {
            $fail(__(':p is :s, so it takes no new applicants.', ['p' => $post->code ?: $post->title, 's' => strtolower(Hr::label(Hr::POST_STAGES, $post->stage))]));

            return;
        }
        $on = $this->date($this->in('applied_on'));
        if ($on && $post->opens_on && $on->lt($this->date($post->opens_on))) {
            $fail(__('The post opened on :d; the application date cannot be before it.', ['d' => $this->d($post->opens_on)]));
        }
        if ($on && $post->closes_on && $on->gt($this->date($post->closes_on))) {
            $fail(__('The post closed on :d; the application date cannot be after it.', ['d' => $this->d($post->closes_on)]));
        }
    }

    /** One application per person per post: the same email or mobile cannot apply twice. */
    private function checkApplicantContact($value, Closure $fail): void
    {
        $post = $this->in('job_post_id');
        if (! $value || ! $post) {
            return;
        }
        $column = str_contains((string) $value, '@') ? 'email' : 'phone';
        $v = $column === 'email' ? strtolower(trim((string) $value)) : preg_replace('/[\s\-()]+/', '', (string) $value);
        $dup = DB::table('applicants')->whereNull('deleted_at')->where('job_post_id', $post)->where($column, $v)
            ->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))->value('name');
        if ($dup) {
            $fail(__(':n has already applied for this post with this :c.', ['n' => $dup, 'c' => $column === 'email' ? __('email') : __('mobile number')]));
        }
    }

    /**
     * Each stage needs its facts: an interview its date, an offer its salary, a rejection its reason. Hiring is
     * done with the Hire button, and a hired applicant stays as hired.
     */
    private function checkApplicantStage($value, Closure $fail): void
    {
        $value = $value ?: 'applied';
        $old = $this->row('applicants');
        if ($old && $old->stage === 'hired') {
            $fail(__('This applicant is hired and has an employee record, so the application stays as it is.'));

            return;
        }
        if (! in_array($value, Hr::FORM_STAGES, true)) {
            $fail(__('Hire an applicant with the Hire button on their page; it makes the employee record too.'));

            return;
        }
        if ($value === 'interview' && ! $this->in('interview_at')) {
            $fail(__('Set the interview date and time.'));
        }
        if ($value === 'offered' && ! $this->in('offered_salary')) {
            $fail(__('Enter the salary offered.'));
        }
        if ($value === 'rejected' && blank($this->in('rejection_reason'))) {
            $fail(__('Say why the applicant was not taken.'));
        }
    }

    /** An offer sits within the post's salary range, when the post gives one. */
    private function checkApplicantOffer($value, Closure $fail): void
    {
        $post = DB::table('job_posts')->where('id', $this->in('job_post_id'))->first(['salary_from', 'salary_to']);
        if (! $post || $value === null || $value === '') {
            return;
        }
        if (($post->salary_from !== null && (float) $value < (float) $post->salary_from) || ($post->salary_to !== null && (float) $value > (float) $post->salary_to)) {
            $fail(__('The post offers :a to :b; the salary offered must be within that.', [
                'a' => number_format((float) $post->salary_from, 2), 'b' => $post->salary_to !== null ? number_format((float) $post->salary_to, 2) : '—']));
        }
    }

    /** Joining comes after the application and within a year. */
    private function checkApplicantJoining($value, Closure $fail): void
    {
        $d = $this->date($value);
        $applied = $this->date($this->in('applied_on'));
        if ($d && $applied && $d->lt($applied)) {
            $fail(__('The joining date cannot be before the application date.'));
        }
        if ($d && $d->gt(now()->startOfDay()->addYear())) {
            $fail(__('The joining date must be within a year from today.'));
        }
    }

    /* ---------------- Performance reviews ---------------- */

    /** Someone else reviews: the reviewer is not the employee, and both are active. */
    private function checkReviewPeople($value, Closure $fail): void
    {
        if ($value && (int) $value === (int) $this->in('employee_id')) {
            $fail(__('An employee cannot review themselves. Choose another reviewer.'));

            return;
        }
        foreach (['employee_id' => 'employee', 'reviewer_id' => 'reviewer'] as $field => $who) {
            $e = $this->in($field) ? DB::table('employees')->whereNull('deleted_at')->where('id', $this->in($field))->first(['name', 'status']) : null;
            if ($e && $e->status !== 'Active' && ! $this->row('performance_reviews')) {
                $fail(__(':n is not an active employee, so cannot be the :w.', ['n' => $e->name, 'w' => __($who)]));
            }
        }
    }

    /** One review per employee per period. Periods read 2026, 2026-H1, 2026-Q2 or 2026-07. */
    private function checkReviewPeriod($value, Closure $fail): void
    {
        $p = strtoupper(trim((string) $value));
        if (! preg_match('/^(19|20)\d{2}(-(H[12]|Q[1-4]|0[1-9]|1[0-2]))?$/', $p)) {
            $fail(__('Write the period as a year (2026), a half (2026-H1), a quarter (2026-Q2) or a month (2026-07).'));

            return;
        }
        if ((int) substr($p, 0, 4) > now()->year + 1) {
            $fail(__('The period cannot be more than a year ahead.'));

            return;
        }
        $dup = DB::table('performance_reviews')->whereNull('deleted_at')->where('employee_id', $this->in('employee_id'))->where('period', $p)
            ->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))->exists();
        if ($dup) {
            $fail(__('This employee already has a review for :p.', ['p' => $p]));
        }
    }

    /** A final review is the record; only a draft changes. */
    private function checkReviewLock($value, Closure $fail): void
    {
        $old = $this->row('performance_reviews');
        if ($old && ($old->stage ?: 'draft') === 'final') {
            $fail(__('This review is final, so it stays as it was finalised.'));
        }
    }

    /* ---------------- Asset custody ---------------- */

    /** An asset in use, not sold or written off, with enough of it free to give out. */
    private function checkCustodyAsset($value, Closure $fail): void
    {
        $a = Hr::asset($value);
        if (! $a) {
            return;
        }
        $old = $this->row('asset_custodies');
        $returned = $this->in('returned_on');
        $given = $this->date($this->in('given_on'));
        $same = $old && (int) $old->asset_id === (int) $value;
        if ($a->disposed_at && ! $same) {
            $fail(__(':a was disposed of on :d, so it cannot be given out.', ['a' => $a->title, 'd' => $this->d($a->disposed_at)]));

            return;
        }
        if (! $same && ! in_array($a->status, ['Active', 'Pending'], true)) {
            $fail(__(':a is :s.', ['a' => $a->title, 's' => strtolower($a->status)]));

            return;
        }
        if ($given && $a->purchase_date && $given->lt($this->date($a->purchase_date))) {
            $fail(__(':a was bought on :d; it cannot be given out before that.', ['a' => $a->title, 'd' => $this->d($a->purchase_date)]));
        }
        if ($given && $a->disposed_at && $given->gt($this->date($a->disposed_at))) {
            $fail(__(':a was disposed of on :d; it cannot be given out after that.', ['a' => $a->title, 'd' => $this->d($a->disposed_at)]));
        }
        if (! $returned) {
            $qty = max(1, (int) $this->in('qty'));
            $free = max(1, (int) $a->qty) - Hr::heldQty((int) $a->id, $this->id);
            if ($qty > $free) {
                $fail($free > 0
                    ? __('Only :f of :t :a are free to give out; the rest are with other people.', ['f' => $free, 't' => max(1, (int) $a->qty), 'a' => $a->title])
                    : __('Every :a is with someone now. Take one back first.', ['a' => $a->title]));
            }
        }
    }

    /** The asset goes to an active employee. */
    private function checkCustodyEmployee($value, Closure $fail): void
    {
        $e = $value ? DB::table('employees')->whereNull('deleted_at')->where('id', $value)->first(['name', 'status']) : null;
        $old = $this->row('asset_custodies');
        if ($e && $e->status !== 'Active' && (! $old || (int) $old->employee_id !== (int) $value)) {
            $fail(__(':n is not an active employee, so cannot be given an asset.', ['n' => $e->name]));
        }
    }

    /** A return says what condition the asset came back in, and comes after it was given and before the asset was disposed. */
    private function checkCustodyReturn($value, Closure $fail): void
    {
        $returned = $this->in('returned_on');
        if ($returned && ! $this->in('condition_in')) {
            $fail(__('Say what condition the asset came back in.'));
        }
        if (! $returned && $this->in('condition_in')) {
            $fail(__('Enter the return date, or leave the condition on return blank.'));
        }
        $a = Hr::asset($this->in('asset_id'));
        $r = $this->date($returned);
        if ($r && $a && $a->disposed_at && $r->gt($this->date($a->disposed_at))) {
            $fail(__('The asset was disposed of on :d; it was returned by then.', ['d' => $this->d($a->disposed_at)]));
        }
    }

    /* ---------------- Asset maintenance ---------------- */

    /** A repair falls between the asset's purchase and its disposal. */
    private function checkMaintAsset($value, Closure $fail): void
    {
        $a = Hr::asset($value);
        $on = $this->date($this->in('serviced_on'));
        if (! $a || ! $on) {
            return;
        }
        if ($a->purchase_date && $on->lt($this->date($a->purchase_date))) {
            $fail(__(':a was bought on :d; it cannot be serviced before that.', ['a' => $a->title, 'd' => $this->d($a->purchase_date)]));
        }
        if ($a->disposed_at && $on->gt($this->date($a->disposed_at))) {
            $fail(__(':a was disposed of on :d.', ['a' => $a->title, 'd' => $this->d($a->disposed_at)]));
        }
    }

    /** The next service is after this one, within five years. */
    private function checkMaintNext($value, Closure $fail): void
    {
        $next = $this->date($value);
        $on = $this->date($this->in('serviced_on'));
        if ($next && $on && $next->lte($on)) {
            $fail(__('The next service date must be after the service date.'));
        }
        if ($next && $on && $next->gt($on->copy()->addYears(5))) {
            $fail(__('The next service date must be within five years of this one.'));
        }
    }

    /** The expense that paid a repair is for at least its cost and pays no other repair. */
    private function checkMaintExpense($value, Closure $fail): void
    {
        if (! $value) {
            return;
        }
        $x = DB::table('expenses')->whereNull('deleted_at')->where('id', $value)->first(['id', 'invoice_no', 'total_amount', 'date']);
        if (! $x) {
            return;
        }
        $other = DB::table('asset_maintenances')->whereNull('deleted_at')->where('expense_id', $value)
            ->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))->exists();
        if ($other) {
            $fail(__('Expense :x already pays for another repair.', ['x' => $x->invoice_no]));

            return;
        }
        if ((float) $this->in('cost') > (float) $x->total_amount + 0.005) {
            $fail(__('Expense :x is for :a, less than this repair\'s cost.', ['x' => $x->invoice_no, 'a' => number_format((float) $x->total_amount, 2)]));
        }
    }

    /* ---------------- Travel ---------------- */

    /** Only a trip waiting for approval changes; after that it moves with the buttons on its page. */
    private function checkTripLock($value, Closure $fail): void
    {
        $old = $this->row('travel_requests');
        if ($old && ($old->stage ?: 'pending') !== 'pending') {
            $fail(__('This trip is :s, so it cannot be edited.', ['s' => strtolower(Hr::label(Hr::TRAVEL_STAGES, $old->stage))]));
        }
    }

    /** An active employee, not already on another trip or on leave on those days. */
    private function checkTripEmployee($value, Closure $fail): void
    {
        $e = $value ? DB::table('employees')->whereNull('deleted_at')->where('id', $value)->first(['name', 'status']) : null;
        $from = $this->in('from_on');
        $to = $this->in('to_on') ?: $from;
        if (! $e || ! $from) {
            return;
        }
        if ($e->status !== 'Active') {
            $fail(__(':n is not an active employee.', ['n' => $e->name]));

            return;
        }
        $trip = DB::table('travel_requests')->whereNull('deleted_at')->where('employee_id', $value)->whereIn('stage', ['pending', 'approved', 'settled'])
            ->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))
            ->where('from_on', '<=', $to)->where('to_on', '>=', $from)->first(['code', 'from_on', 'to_on']);
        if ($trip) {
            $fail(__(':n is already travelling on :c (:a to :b).', ['n' => $e->name, 'c' => $trip->code, 'a' => $this->d($trip->from_on), 'b' => $this->d($trip->to_on)]));

            return;
        }
        $leave = DB::table('attendance_applications')->where('employee_id', $value)->where('status', 'Approved')
            ->whereRaw('COALESCE(approved_start_date, start_date) <= ?', [$to])->whereRaw('COALESCE(approved_end_time, end_time) >= ?', [$from])->exists();
        if ($leave) {
            $fail(__(':n is on approved leave on some of those days.', ['n' => $e->name]));
        }
    }

    /** By office vehicle, the vehicle is named, its papers stay valid to the end of the trip and it is not out on another. */
    private function checkTripVehicle($value, Closure $fail): void
    {
        $mode = $this->in('travel_mode');
        $vid = $this->in('vehicle_id');
        if ($mode === 'office_vehicle' && ! $vid) {
            $fail(__('Choose the office vehicle.'));

            return;
        }
        if ($mode !== 'office_vehicle' && $vid) {
            $fail(__('A vehicle is chosen only when the trip is by office vehicle.'));

            return;
        }
        if (! $vid) {
            return;
        }
        $v = DB::table('vehicles')->whereNull('deleted_at')->where('id', $vid)->first();
        $to = $this->in('to_on') ?: $this->in('from_on');
        $from = $this->in('from_on');
        if (! $v || ! $from) {
            return;
        }
        if ($v->status !== 'Active') {
            $fail(__(':r is not in use.', ['r' => $v->reg_no]));

            return;
        }
        foreach (['fitness_expires_on' => 'fitness certificate', 'tax_token_expires_on' => 'tax token', 'insurance_expires_on' => 'insurance', 'route_permit_expires_on' => 'route permit'] as $col => $what) {
            if ($v->$col && $v->$col < $to) {
                $fail(__('The :w of :r runs out on :d, before the trip ends. Renew it first or choose another vehicle.', ['w' => __($what), 'r' => $v->reg_no, 'd' => $this->d($v->$col)]));

                return;
            }
        }
        $busy = DB::table('travel_requests')->whereNull('deleted_at')->where('vehicle_id', $vid)->whereIn('stage', ['pending', 'approved'])
            ->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))
            ->where('from_on', '<=', $to)->where('to_on', '>=', $from)->value('code');
        if ($busy) {
            $fail(__(':r is booked for :c on some of those days.', ['r' => $v->reg_no, 'c' => $busy]));
        }
    }

    /** The advance is no more than the cost expected. */
    private function checkTripAdvance($value, Closure $fail): void
    {
        if ((float) $value > (float) $this->in('estimated_cost') + 0.005) {
            $fail(__('The advance cannot be more than the expected cost (:a).', ['a' => number_format((float) $this->in('estimated_cost'), 2)]));
        }
    }

    /** A trip starts within a year back and a year ahead. */
    private function checkTripDates($value, Closure $fail): void
    {
        $d = $this->date($value);
        if ($d && ($d->lt(now()->startOfDay()->subYear()) || $d->gt(now()->startOfDay()->addYear()))) {
            $fail(__('The trip must start within a year back and a year ahead.'));
        }
        $to = $this->date($this->in('to_on'));
        if ($d && $to && $d->diffInDays($to) > 90) {
            $fail(__('One trip covers 90 days at most.'));
        }
    }

    /* ---------------- Vehicles ---------------- */

    /** The driver is an active employee who drives no other vehicle in use. */
    private function checkVehicleDriver($value, Closure $fail): void
    {
        if (! $value) {
            return;
        }
        $e = DB::table('employees')->whereNull('deleted_at')->where('id', $value)->first(['name', 'status']);
        $old = $this->row('vehicles');
        if ($e && $e->status !== 'Active' && (! $old || (int) $old->driver_id !== (int) $value)) {
            $fail(__(':n is not an active employee.', ['n' => $e->name]));

            return;
        }
        $other = DB::table('vehicles')->whereNull('deleted_at')->where('status', 'Active')->where('driver_id', $value)
            ->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))->value('reg_no');
        if ($other) {
            $fail(__(':n already drives :r.', ['n' => $e?->name, 'r' => $other]));
        }
    }

    /** The fixed asset a vehicle is carried as, if any, belongs to no other vehicle and is not disposed of. */
    private function checkVehicleAsset($value, Closure $fail): void
    {
        $a = Hr::asset($value);
        if (! $a) {
            return;
        }
        $other = DB::table('vehicles')->whereNull('deleted_at')->where('asset_id', $value)->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))->value('reg_no');
        if ($other) {
            $fail(__(':a is already the asset of :r.', ['a' => $a->title, 'r' => $other]));
        }
        if ($a->disposed_at) {
            $fail(__(':a was disposed of on :d.', ['a' => $a->title, 'd' => $this->d($a->disposed_at)]));
        }
    }

    /** Paper dates read sensibly: not more than 10 years back or ahead. */
    private function checkPaperDate($value, Closure $fail): void
    {
        $d = $this->date($value);
        if ($d && ($d->lt(now()->subYears(10)) || $d->gt(now()->addYears(10)))) {
            $fail(__('The date must be within ten years of today.'));
        }
    }

    /* ---------------- Holidays ---------------- */

    /** One holiday per day; a date within five years back and two ahead. */
    private function checkHolidayDate($value, Closure $fail): void
    {
        $d = $this->date($value);
        if (! $d) {
            return;
        }
        if ($d->lt(now()->startOfYear()->subYears(5)) || $d->gt(now()->endOfYear()->addYears(2))) {
            $fail(__('The date must be within five years back and two years ahead.'));

            return;
        }
        $dup = DB::table('holidays')->whereNull('deleted_at')->whereDate('holiday_on', $d->toDateString())
            ->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))->value('name');
        if ($dup) {
            $fail(__(':d is already on the list as :n.', ['d' => $d->format('d M Y'), 'n' => $dup]));
        }
    }
}
