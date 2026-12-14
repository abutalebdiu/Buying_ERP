<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * The admin side of the employee submission flow.
 *
 * Approving is the same three-line state change for every module, and getting
 * it subtly different per module is how audit trails drift — so it lives here.
 *
 * A Pending row is not yet part of the business: reports and conversions filter
 * it out. Approving is what makes it real.
 */
trait ApprovesSubmissions
{
    /**
     * @param  string  $listRoute  route name to return to, e.g. 'admin.requisition.index'
     */
    protected function approveSubmission(Model $record, string $listRoute, string $label)
    {
        if ($record->approval_status !== 'Pending') {
            return back()->withNotify([['error', "Only pending {$label}s can be approved."]]);
        }

        $record->approval_status = 'Approved';
        $record->approved_id     = auth('admin')->id();
        $record->approved_at     = now();
        $record->save();

        $this->forgetPendingCounts();

        return to_route($listRoute, ['approval_status' => 'Pending'])
            ->withNotify([['success', ucfirst($label) . ' approved successfully']]);
    }

    /**
     * Rejecting records who and when the same way approving does, so a rejected
     * submission is just as auditable as an approved one.
     */
    protected function rejectSubmission(Request $request, Model $record, string $listRoute, string $label, string $noteColumn = 'note')
    {
        $request->validate(['reject_reason' => 'nullable|string|max:255']);

        if ($record->approval_status !== 'Pending') {
            return back()->withNotify([['error', "Only pending {$label}s can be rejected."]]);
        }

        $record->approval_status = 'Rejected';
        $record->approved_id     = auth('admin')->id();
        $record->approved_at     = now();

        if ($request->filled('reject_reason') && $record->isFillable($noteColumn) !== false) {
            $existing = $record->{$noteColumn};
            $record->{$noteColumn} = trim(($existing ? $existing . ' | ' : '') . 'Rejected: ' . $request->reject_reason);
        }

        $record->save();
        $this->forgetPendingCounts();

        return to_route($listRoute, ['approval_status' => 'Pending'])
            ->withNotify([['success', ucfirst($label) . ' rejected']]);
    }

    /**
     * The sidebar caches the pending counts for a minute; acting on a submission
     * has to clear that or the badge keeps showing a queue that is already dealt with.
     */
    private function forgetPendingCounts(): void
    {
        \Illuminate\Support\Facades\Cache::forget('pendingApprovalCounts');
    }
}
