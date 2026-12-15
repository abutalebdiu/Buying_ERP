<?php

namespace App\Lib;

use App\Models\Expense\Expense;
use App\Models\HR\AttendanceApplication;
use App\Models\HR\AttendanceRequest;
use App\Models\HR\ConveyanceAllowance;
use App\Models\HR\Loan;
use App\Models\HR\SalaryAdvance;
use App\Models\Order\Quotation;
use App\Models\Requisition;
use App\Models\Service\ServiceInvoice;

/**
 * Everything an employee can ask for, and how "waiting for a decision" is
 * recorded on each.
 *
 * `review` types are decided on the Employee Requests screen. The others have
 * their own admin screens, which that list links to.
 *
 * `with` names the relations describe() reads, so the desk eager-loads them
 * rather than querying once per row.
 */
class EmployeeRequests
{
    public const TYPES = [
        'conveyance'     => ['label' => 'Conveyance',        'model' => ConveyanceAllowance::class,   'column' => 'approval_status', 'review' => true,  'icon' => 'bi-signpost-2'],
        'leave'          => ['label' => 'Leave',             'model' => AttendanceApplication::class, 'column' => 'status',          'review' => true,  'icon' => 'bi-calendar-x', 'with' => ['leavetype:id,name']],
        'attendance'     => ['label' => 'Attendance',        'model' => AttendanceRequest::class,     'column' => 'status',          'review' => true,  'icon' => 'bi-clock-history'],
        'advance'        => ['label' => 'Salary Advance',    'model' => SalaryAdvance::class,         'column' => 'status',          'review' => true,  'icon' => 'bi-wallet2'],
        'loan'           => ['label' => 'Loan',              'model' => Loan::class,                  'column' => 'status',          'review' => true,  'icon' => 'bi-cash-stack'],
        'requisition'    => ['label' => 'Requisition',       'model' => Requisition::class,           'column' => 'approval_status', 'review' => false, 'icon' => 'bi-box-seam'],
        'expense'        => ['label' => 'Expense Claim',     'model' => Expense::class,               'column' => 'approval_status', 'review' => false, 'icon' => 'bi-receipt'],
        'serviceinvoice' => ['label' => 'Service Bill',      'model' => ServiceInvoice::class,        'column' => 'approval_status', 'review' => false, 'icon' => 'bi-tools', 'with' => ['customer:id,name,company_name']],
        'quotation'      => ['label' => 'Price Offer',       'model' => Quotation::class,             'column' => 'approval_status', 'review' => false, 'icon' => 'bi-file-earmark-text'],
    ];

    public static function pending(string $type)
    {
        $config = self::TYPES[$type];

        return $config['model']::query()
            ->with($config['with'] ?? [])
            ->where($config['column'], 'Pending')
            // Price offers made in the office wait on My Approvals; only staff-panel ones are requests.
            ->when($type === 'quotation', fn ($q) => $q->whereNotNull('employee_id'));
    }

    /** @return array<string, int> */
    public static function counts(): array
    {
        $out = [];

        foreach (array_keys(self::TYPES) as $type) {
            $out[$type] = self::pending($type)->count();
        }

        return $out;
    }

    /** One line saying what is being asked for. */
    public static function describe(string $type, $row): string
    {
        $money = fn ($v) => number_format((float) $v, 2);

        return match ($type) {
            'conveyance'     => trim("{$row->date} · {$row->from_place} → {$row->to_place} · " . $money($row->amount), ' ·'),
            'leave'          => ($row->leavetype?->name ?: 'Leave') . " · {$row->start_date} to {$row->end_time} ({$row->day} day)",
            'attendance'     => "{$row->date} · in " . ($row->in_time ?: '—') . ' · out ' . ($row->out_time ?: '—'),
            'advance'        => $money($row->amount) . " · {$row->date}",
            'loan'           => $money($row->amount) . ' · instalment ' . $money($row->monthly_settlement),
            'requisition'    => "{$row->ruid} · {$row->date} · qty " . (float) $row->total_qty,
            'expense'        => "{$row->invoice_no} · {$row->date} · " . $money($row->total_amount),
            'serviceinvoice' => trim(($row->customer?->company_name ?: $row->customer?->name) . ' · '
                . ($row->date ?: $row->created_at?->format('Y-m-d')) . ' · '
                . $money((float) $row->totalamount ?: $row->amount), ' ·'),
            'quotation'      => "{$row->qid} · {$row->date}",
        };
    }
}
