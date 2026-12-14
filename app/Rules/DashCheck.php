<?php

namespace App\Rules;

use App\Support\Board;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Checks of the KPI target, report schedule and saved view forms that read more than one field or other rows
 * (design 7.16, S52).
 *
 * new DashCheck('what', $this->all(), $id): $in is the form, $id the row being edited (or null).
 */
class DashCheck implements ValidationRule
{
    private ?int $id;

    /** Checks that run even on a blank field. */
    private const IMPLICIT = ['weekday', 'month_day', 'view_owner'];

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

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $method = 'check' . str_replace('_', '', ucwords($this->check, '_'));
        $this->{$method}($value, $fail);
    }

    private function checkKpiPeriod($value, Closure $fail): void
    {
        if (! Board::period((string) $value)) {
            $fail(__('Write the period as a year (2027), a quarter (2027-Q1) or a month (2027-01).'));
        }
    }

    private function checkKpiUnique($value, Closure $fail): void
    {
        $period = strtoupper(trim((string) $this->in('period')));
        if (! $value || ! Board::period($period)) {
            return;
        }
        $branch = $this->in('branch_id');
        $taken = DB::table('kpi_targets')->whereNull('deleted_at')->where('kpi_code', $value)->where('period', $period)
            ->where(fn ($q) => $branch ? $q->where('branch_id', $branch) : $q->whereNull('branch_id'))
            ->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))->exists();
        if ($taken) {
            $fail(__('This KPI already has a target for :p:b. Edit that one instead.', ['p' => $period, 'b' => $branch ? ' ' . __('for this branch') : '']));
        }
    }

    private function checkKpiTarget($value, Closure $fail): void
    {
        $kind = Board::KPIS[$this->in('kpi_code')][1] ?? null;
        if ($kind === 'pct' && (float) $value > 100) {
            $fail(__('A percentage target cannot be more than 100.'));
        }
        if ($kind === 'count' && floor((float) $value) != (float) $value) {
            $fail(__('A target that counts orders must be a whole number.'));
        }
    }

    private function checkKpiBranch($value, Closure $fail): void
    {
        $kpi = Board::KPIS[$this->in('kpi_code')] ?? null;
        if ($value && $kpi && ! $kpi[2]) {
            $fail(__(':k is for the whole company; leave the branch blank.', ['k' => __($kpi[0])]));
        }
    }

    private function checkSendAt($value, Closure $fail): void
    {
        if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $value)) {
            $fail(__('Write the time as HH:MM in 24 hours, like 08:30 or 17:00.'));
        }
    }

    private function checkWeekday($value, Closure $fail): void
    {
        if ($this->in('frequency') === 'weekly' && ! isset(Board::WEEKDAYS[(int) $value])) {
            $fail(__('Choose the day of the week the report goes out.'));
        }
    }

    private function checkMonthDay($value, Closure $fail): void
    {
        if ($this->in('frequency') === 'monthly' && ((int) $value < 1 || (int) $value > 28)) {
            $fail(__('Choose a day of the month from 1 to 28 (every month has these days).'));
        }
    }

    private function checkRecipients($value, Closure $fail): void
    {
        $list = Board::recipients((string) $value);
        if (! $list) {
            $fail(__('Give at least one email address.'));

            return;
        }
        if (count($list) > 20) {
            $fail(__('A schedule can send to at most 20 addresses.'));

            return;
        }
        $bad = array_filter($list, fn ($e) => ! filter_var($e, FILTER_VALIDATE_EMAIL));
        if ($bad) {
            $fail(__('These are not email addresses: :list', ['list' => implode(', ', array_slice($bad, 0, 5))]));
        }
    }

    private function checkViewName($value, Closure $fail): void
    {
        $row = $this->id ? DB::table('saved_reports')->where('id', $this->id)->first() : null;
        $owner = $row?->admin_id ?? auth('admin')->id();
        $code = $row?->report_code ?? $this->in('report_code');
        $taken = DB::table('saved_reports')->whereNull('deleted_at')->where('admin_id', $owner)->where('report_code', $code)
            ->where('name', trim((string) $value))->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))->exists();
        if ($taken) {
            $fail(__('You already have a saved view with this name on this page.'));
        }
    }

    /** Only the person who saved a view (or the super admin) may change it. */
    private function checkViewOwner($value, Closure $fail): void
    {
        $row = $this->id ? DB::table('saved_reports')->where('id', $this->id)->first() : null;
        $me = (int) auth('admin')->id();
        if ($row && (int) $row->admin_id !== $me && $me !== 1) {
            $fail(__('Only the person who saved this view can change it.'));
        }
    }
}
