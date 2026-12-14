<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\HR\ConveyanceAllowance;
use App\Models\Setting\Year;
use Illuminate\Http\Request;

/** Travel cost claims. The admin may change the amount before approving; payment follows. */
class ConveyanceController extends Controller
{
    public const TRANSPORT = ['Bus', 'Rickshaw', 'CNG', 'Ride Share', 'Train', 'Motorcycle', 'Other'];

    public function index(Request $request)
    {
        $mine = ConveyanceAllowance::where('employee_id', auth('employee')->id());
        $all  = (clone $mine)->get();

        return view('employee.conveyance.index', [
            'pageTitle' => 'Conveyance',
            'rows'      => (clone $mine)->orderByDesc('date')->orderByDesc('id')->paginate(20),
            'transport' => self::TRANSPORT,
            'totals'    => [
                'waiting' => $all->where('approval_status', 'Pending')->sum('amount'),
                'approved' => $all->where('approval_status', 'Approved')->sum('amount'),
                'paid'    => $all->sum(fn ($c) => $c->paidAmount()),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date'       => 'required|date|before_or_equal:today|after:' . now()->subDays(90)->toDateString(),
            'from_place' => 'required|string|max:255',
            'to_place'   => 'required|string|max:255',
            'transport'  => 'required|in:' . implode(',', self::TRANSPORT),
            'amount'     => 'required|numeric|gt:0|max:999999',
            'note'       => 'required|string|max:500',
        ], [], ['from_place' => 'from', 'to_place' => 'to', 'note' => 'purpose']);

        $time = strtotime($data['date']);

        ConveyanceAllowance::create($data + [
            'employee_id'     => auth('employee')->id(),
            'month_id'        => (int) date('n', $time),
            'year_id'         => Year::firstOrCreate(['name' => date('Y', $time)])->id,
            'year'            => date('Y', $time),
            'claimed_amount'  => $data['amount'],
            'status'          => 'Pending',
            'approval_status' => 'Pending',
        ]);

        return back()->withNotify([['success', 'Conveyance claim sent for approval.']]);
    }

    public function destroy($id)
    {
        ConveyanceAllowance::where('employee_id', auth('employee')->id())->where('approval_status', 'Pending')->findOrFail($id)->delete();

        return back()->withNotify([['success', 'Claim withdrawn.']]);
    }
}
