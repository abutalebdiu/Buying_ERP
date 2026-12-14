<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

/**
 * Shared behaviour for the employee panel's submission screens.
 *
 * Every module works the same way: an employee only ever sees rows they
 * submitted, and may only change one that nobody has acted on yet. Keeping that
 * in one place means a new module cannot accidentally ship a weaker rule.
 *
 * The consuming controller declares `protected string $model`.
 */
trait EmployeeSubmits
{
    protected function employeeId(): int
    {
        return (int) auth('employee')->id();
    }

    /** Rows submitted by the signed-in employee. */
    protected function ownQuery()
    {
        return ($this->model)::where('employee_id', $this->employeeId());
    }

    /**
     * One of the employee's own rows. Throws a 404 for anyone else's, so the id
     * in the URL is never enough on its own.
     */
    protected function ownRecord($id): Model
    {
        return $this->ownQuery()->findOrFail($id);
    }

    /**
     * A submitter may only change something still awaiting review. Once an
     * admin approves or rejects it, it is out of their hands.
     */
    protected function isEditable(Model $record): bool
    {
        return $record->approval_status === 'Pending' && is_null($record->approved_at);
    }

    /** Applies the shared list filters. */
    protected function applyFilters($query, $request)
    {
        if ($request->approval_status) {
            $query->where('approval_status', $request->approval_status);
        }

        if ($request->start_date && $request->end_date) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        return $query;
    }

    /** The attributes that mark a row as an employee submission awaiting review. */
    protected function submissionAttributes(): array
    {
        return [
            'approval_status' => 'Pending',
            'employee_id'     => $this->employeeId(),
            'entry_id'        => null,
        ];
    }
}
