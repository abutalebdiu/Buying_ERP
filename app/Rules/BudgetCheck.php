<?php

namespace App\Rules;

use App\Support\Budget;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Checks of the budget and cash forecast forms that read more than one field or other rows (design 7.14, S50).
 *
 * new BudgetCheck('what', $this->all(), $id): $in is the form, $id the row being edited (or null).
 */
class BudgetCheck implements ValidationRule
{
    private ?int $id;

    /** "draft" runs even on a blank field, since it guards the whole row. */
    public bool $implicit = false;

    public function __construct(private string $check, private array $in = [], $id = null)
    {
        $this->implicit = $check === 'draft';
        $this->id = is_object($id) ? (int) $id->getKey() : (is_numeric($id) ? (int) $id : null);
    }

    private function in(string $key)
    {
        $v = $this->in[$key] ?? null;

        return $v === '' ? null : $v;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $method = 'check'.str_replace('_', '', ucwords($this->check, '_'));
        $this->{$method}($value, $fail);
    }

    /** A budget is made for an open financial year. */
    private function checkYear($value, Closure $fail): void
    {
        $year = DB::table('financial_years')->where('id', $value)->first();
        if ($year && $year->status !== 'Open') {
            $fail(__(':y is closed; a budget is made for an open year.', ['y' => $year->name]));
        }
    }

    /** A cost center that belongs to a branch fits only a budget for that branch (or for no branch). */
    private function checkCostCenter($value, Closure $fail): void
    {
        if (! $value) {
            return;
        }
        $cc = DB::table('cost_centers')->whereNull('deleted_at')->where('id', $value)->first();
        if (! $cc) {
            return;
        }
        if ($cc->status !== 'Active') {
            $fail(__(':n is not active.', ['n' => $cc->name]));

            return;
        }
        $branch = $this->in('branch_id');
        if ($branch && $cc->branch_id && (int) $cc->branch_id !== (int) $branch) {
            $fail(__(':n belongs to :b. Choose that branch or leave the branch blank.', ['n' => $cc->name,
                'b' => DB::table('branches')->where('id', $cc->branch_id)->value('name') ?: '?']));
        }
    }

    /** Only a draft budget changes; an approved or superseded one stays as it was approved. */
    private function checkDraft($value, Closure $fail): void
    {
        if (! $this->id) {
            return;
        }
        $b = Budget::get($this->id);
        if ($b && $b->stage !== 'Draft') {
            $fail(__('This budget is :s, so it cannot change. Copy it as a new version and change that.', ['s' => __($b->stage)]));
        }
    }

    /** A forecast line falls within a year back and two years ahead. */
    private function checkForecastDate($value, Closure $fail): void
    {
        try {
            $d = Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return;
        }
        if ($d->lt(now()->startOfDay()->subYear()) || $d->gt(now()->startOfDay()->addYears(2))) {
            $fail(__('The expected date must be within a year back and two years ahead.'));
        }
    }
}
