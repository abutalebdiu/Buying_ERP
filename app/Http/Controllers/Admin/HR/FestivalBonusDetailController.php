<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\HR\FestivalBonus;
use App\Models\HR\FestivalBonusDetail;
use Illuminate\Http\Request;

/**
 * The generated sheet: one line per eligible employee for one occasion, with
 * what they are owed and what has been paid.
 */
class FestivalBonusDetailController extends Controller
{
    use \App\Traits\AjaxTable;

    protected function exportColumns(): array
    {
        return [
            'SL'          => null,
            'Employee ID' => 'employee.emp_id',
            'Employee'    => 'employee.name',
            'Department'  => 'employee.department.name',
            'Join Date'   => 'join_date',
            'Salary'      => fn ($d) => number_format((float) $d->salary_amount, 2),
            'Rate'        => fn ($d) => $d->bonus_percentage . '%',
            'Bonus'       => fn ($d) => number_format((float) $d->amount, 2),
            'Paid'        => fn ($d) => number_format((float) $d->payments_sum_amount, 2),
            'Due'         => fn ($d) => number_format((float) $d->amount - (float) $d->payments_sum_amount, 2),
        ];
    }

    public function index(Request $request)
    {
        // The paid figure is a sum over the payment rows; eager it or the sheet
        // costs one query per employee.
        $query = FestivalBonusDetail::query()
            ->with(['employee:id,name,emp_id,department_id', 'employee.department:id,name', 'festivalbonus:id,name,date'])
            ->withSum(['payments as payments_sum_amount' => fn ($q) => $q->where('status', 'Active')], 'amount')
            ->latest();

        if ($request->festival_bonus_id) {
            $query->where('festival_bonus_id', $request->festival_bonus_id);
        }

        // "who still has money owing" is the question this screen is opened for
        if ($request->due === 'yes') {
            $query->whereRaw('amount > COALESCE((select sum(amount) from festival_bonus_payments
                              where festival_bonus_payments.festival_bonus_detail_id = festival_bonus_details.id
                              and festival_bonus_payments.status = "Active"
                              and festival_bonus_payments.deleted_at is null), 0)');
        }

        $this->applySearch($request, $query, ['employee.name', 'employee.emp_id']);

        if ($file = $this->exportResponse($request, clone $query, $this->exportColumns(), 'Festival Bonus Sheet')) {
            return $file;
        }

        $data['totalAmount'] = (clone $query)->reorder()->sum('amount');
        $data['details']     = $this->paginateFor($request, $query);

        if ($response = $this->ajaxTable($request, 'admin.hr.festivalbonusdetails.inc.table', $data)) {
            return $response;
        }

        $data['festivalbonuses']  = FestivalBonus::active()->latest()->get(['id', 'name', 'date']);
        $data['festival_bonus_id'] = $request->festival_bonus_id;

        return view('admin.hr.festivalbonusdetails.view', $data);
    }

    public function edit(FestivalBonusDetail $festivalbonusdetail)
    {
        $festivalbonusdetail->load('employee:id,name,emp_id', 'festivalbonus:id,name');

        return view('admin.hr.festivalbonusdetails.edit', compact('festivalbonusdetail'));
    }

    /**
     * The amount can be adjusted by hand — a long-service allowance, a
     * correction — but never below what has already been paid out.
     */
    public function update(Request $request, FestivalBonusDetail $festivalbonusdetail)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0',
        ]);

        $paid = $festivalbonusdetail->paid();

        if ((float) $request->amount < $paid) {
            return back()
                ->withErrors(['amount' => 'This employee has already been paid ' . number_format($paid, 2)
                    . '. The entitlement cannot be set below that.'])
                ->withInput();
        }

        $festivalbonusdetail->fill([
            'amount'  => $request->amount,
            'edit_id' => auth('admin')->id(),
            'edit_at' => now(),
        ])->save();

        return to_route('admin.festivalbonusdetail.index', ['festival_bonus_id' => $festivalbonusdetail->festival_bonus_id])
            ->withNotify([['success', 'Entitlement updated']]);
    }

    public function destroy(FestivalBonusDetail $festivalbonusdetail)
    {
        if ($festivalbonusdetail->paid() > 0) {
            return back()->withNotify([['error', 'This line has been paid against and cannot be removed.']]);
        }

        $festivalbonusdetail->delete();

        return back()->withNotify([['success', 'Line removed']]);
    }
}
