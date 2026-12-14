<?php

namespace App\Http\Controllers\Admin\HR;

use Illuminate\Http\Request;
use App\Models\HR\SalarySetup;
use App\Http\Controllers\Controller;

/**
 * Salary setup is edited from the employee's salary-generate screen, which
 * posts the whole salary-type grid at once. There is no separate list screen.
 *
 * Phase 0 removed the scaffolded index/create/show/edit/update: their views did
 * not exist, and update() validated a `name` field that salary_setups does not
 * have, so it could never have succeeded.
 */
class SalarySetupController extends Controller
{
    /**
     * Upsert one row per salary type for the given employee.
     */
    public function store(Request $request)
    {
        $request->validate([
            'employee_id'      => 'required|exists:employees,id',
            'salary_type_id'   => 'required|array',
            'salary_type_id.*' => 'required|exists:salary_types,id',
            'amount'           => 'required|array',
            'amount.*'         => 'required|numeric|min:0',
        ]);

        foreach ($request->salary_type_id as $key => $salaryTypeId) {
            SalarySetup::updateOrCreate(
                [
                    'employee_id'    => $request->employee_id,
                    'salary_type_id' => $salaryTypeId,
                ],
                [
                    'amount' => $request->amount[$key],
                ]
            );
        }

        $notify[] = ['success', 'Salary Setup successfully Added'];
        return back()->withNotify($notify);
    }
}
