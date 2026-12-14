<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\Employee;
use App\Models\HR\FestivalBonus;
use App\Models\HR\FestivalBonusDetail;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FestivalBonusController extends Controller
{
    use \App\Traits\AjaxTable;

    /** Declared once; drives both the PDF and the Excel sheet. */
    protected function exportColumns(): array
    {
        return [
            'SL'         => null,
            'Name'       => 'name',
            'Date'       => 'date',
            'Percentage' => fn ($b) => $b->percentage . '%',
            'Year'       => 'year',
            'Employees'  => fn ($b) => 0 + $b->details_count,
            'Total'      => fn ($b) => number_format((float) $b->details_sum_amount, 2),
            'Note'       => 'note',
            'Status'     => 'status',
        ];
    }

    public function index(Request $request)
    {
        $query = FestivalBonus::query()
            ->withCount('details')
            ->withSum('details as details_sum_amount', 'amount')
            ->latest();

        $this->applySearch($request, $query, ['name', 'note', 'year']);
        $this->applyDateRange($request, $query, 'date');

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Festival Bonus List')) {
            return $file;
        }

        $data['totalAmount']     = (clone $query)->reorder()->withSum('details as s', 'amount')->get()->sum('s');
        $data['festivalbonuses'] = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.festivalbonuses.inc.table', $data)) {
            return $response;
        }

        return view('admin.hr.festivalbonuses.view', $data);
    }

    public function create()
    {
        return view('admin.hr.festivalbonuses.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'         => 'required|string|max:120',
            'date'         => 'required|date',
            'percentage'   => 'required|numeric|min:0|max:1000',
            'posting_date' => 'nullable|date',
            'note'         => 'nullable|string',
        ]);

        FestivalBonus::create([
            'name'         => $request->name,
            'date'         => $request->date,
            'percentage'   => $request->percentage,
            'year'         => date('Y', strtotime($request->date)),
            'posting_date' => $request->posting_date,
            'note'         => $request->note,
            'entry_id'     => auth('admin')->id(),
            'status'       => 'Active',
        ]);

        return to_route('admin.festivalbonus.index')
            ->withNotify([['success', 'Festival bonus created. Use Generate to work out each employee\'s entitlement.']]);
    }

    /**
     * Work out every eligible employee's entitlement for this occasion.
     *
     * Eligibility is bonus_eligibility = Yes AND an active employee — a
     * resigned or ineligible person must not appear on the sheet.
     *
     * The amount is a percentage of the employee's salary, pro-rated by service:
     * a full year or more earns the whole bonus; less earns one twelfth for each
     * completed month. That is the rule the reference system uses, and it is why
     * join date is stored on the line — the figure has to stay explicable a year
     * later even if the employee's salary or join date is later corrected.
     *
     * Re-generating is safe: existing lines are updated rather than duplicated,
     * and a line that has already been paid is left alone, because changing an
     * entitlement after money has moved would put the two out of step.
     */
    public function generate(FestivalBonus $festivalbonus)
    {
        $employees = Employee::where('bonus_eligibility', 'Yes')
            ->where('status', 'Active')
            ->get(['id', 'joindate', 'salary_amount']);

        if ($employees->isEmpty()) {
            return back()->withNotify([['error', 'No eligible employee found. Check bonus eligibility on the employee records.']]);
        }

        $occasion = Carbon::parse($festivalbonus->date);
        $created  = 0;
        $updated  = 0;
        $skipped  = 0;

        DB::beginTransaction();
        try {
            foreach ($employees as $employee) {
                $existing = FestivalBonusDetail::where('festival_bonus_id', $festivalbonus->id)
                    ->where('employee_id', $employee->id)
                    ->first();

                // Never restate a line that has been paid against.
                if ($existing && $existing->paid() > 0) {
                    $skipped++;
                    continue;
                }

                $salary = (float) $employee->salary_amount;
                $full   = round($salary * (float) $festivalbonus->percentage / 100, 2);

                $months = 0;
                if ($employee->joindate) {
                    $join = Carbon::parse($employee->joindate);
                    // Someone who joins after the occasion has no entitlement.
                    $months = $join->greaterThan($occasion) ? 0 : $join->diffInMonths($occasion);
                }

                $amount = $months >= 12 ? $full : round($full / 12 * $months, 2);

                $values = [
                    'join_date'        => $employee->joindate,
                    'bonus_percentage' => $festivalbonus->percentage,
                    'salary_amount'    => $salary,
                    // kept for reference: the local convention treats basic as
                    // half of gross, but the bonus itself is computed on salary
                    'basic_amount'     => round($salary / 2, 2),
                    'amount'           => $amount,
                    'status'           => 'Active',
                ];

                if ($existing) {
                    $existing->fill($values + ['edit_id' => auth('admin')->id(), 'edit_at' => now()])->save();
                    $updated++;
                } else {
                    FestivalBonusDetail::create($values + [
                        'festival_bonus_id' => $festivalbonus->id,
                        'employee_id'       => $employee->id,
                        'entry_id'          => auth('admin')->id(),
                    ]);
                    $created++;
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withNotify([['error', 'Could not generate the bonus: ' . $e->getMessage()]]);
        }

        $message = "Generated for {$employees->count()} eligible employees — {$created} new, {$updated} updated";
        if ($skipped) {
            $message .= ", {$skipped} left alone because they have already been paid";
        }

        return to_route('admin.festivalbonusdetail.index', ['festival_bonus_id' => $festivalbonus->id])
            ->withNotify([['success', $message]]);
    }

    public function show(FestivalBonus $festivalbonus)
    {
        return to_route('admin.festivalbonusdetail.index', ['festival_bonus_id' => $festivalbonus->id]);
    }

    public function edit(FestivalBonus $festivalbonus)
    {
        return view('admin.hr.festivalbonuses.edit', compact('festivalbonus'));
    }

    public function update(Request $request, FestivalBonus $festivalbonus)
    {
        $request->validate([
            'name'         => 'required|string|max:120',
            'date'         => 'required|date',
            'percentage'   => 'required|numeric|min:0|max:1000',
            'posting_date' => 'nullable|date',
            'note'         => 'nullable|string',
            'status'       => 'nullable|string|max:20',
        ]);

        $festivalbonus->fill([
            'name'         => $request->name,
            'date'         => $request->date,
            'percentage'   => $request->percentage,
            'year'         => date('Y', strtotime($request->date)),
            'posting_date' => $request->posting_date,
            'note'         => $request->note,
            'status'       => $request->status ?: $festivalbonus->status,
            'edit_id'      => auth('admin')->id(),
            'edit_at'      => now(),
        ])->save();

        return to_route('admin.festivalbonus.index')
            ->withNotify([['success', 'Festival bonus updated. Re-generate if the rate changed.']]);
    }

    public function destroy(FestivalBonus $festivalbonus)
    {
        // Deleting an occasion that has been paid would orphan the payments.
        // Any payment row, whatever its status, still points at its line (foreign key), so any one holds the bonus.
        $paid = $festivalbonus->details()
            ->whereHas('payments')
            ->exists();

        if ($paid) {
            return back()->withNotify([['error', 'This bonus has payments against it and cannot be deleted.']]);
        }

        DB::transaction(function () use ($festivalbonus) {
            $festivalbonus->details()->delete();
            $festivalbonus->delete();
        });

        return back()->withNotify([['success', 'Festival bonus deleted']]);
    }
}
