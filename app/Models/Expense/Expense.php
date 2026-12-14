<?php

namespace App\Models\Expense;

use App\Models\Admin;
use App\Models\HR\Employee;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use App\Models\Order\Order;

class Expense extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\JournalisesDocument;

    /** The employee who submitted this, when it came from the employee panel. */
    public function employee()
    {
        return $this->belongsTo(\App\Models\HR\Employee::class, 'employee_id');
    }

    /** The admin who approved or rejected it. */
    public function approvedby()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'approved_id');
    }

    /** Approved documents only — what reports and downstream actions should see. */
    public function scopeApproved($query)
    {
        return $query->where('approval_status', 'Approved');
    }

    public function scopePendingApproval($query)
    {
        return $query->where('approval_status', 'Pending');
    }

    use Searchable;

    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['Paid', 'Unpaid']);
    }
    public function category()
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }
    /**
     * Who the expense was spent by, as a name.
     *
     * `expense_by` is a varchar and has been written two different ways: the
     * admin form posts an employee id, while the employee panel used to post the
     * employee's name. Resolve through the relation, and fall back to whatever
     * the column literally holds so older name-shaped rows still read correctly
     * instead of showing a bare id — or nothing.
     */
    public function getExpenseByNameAttribute(): string
    {
        if ($this->relationLoaded('expenseby') || is_numeric($this->expense_by)) {
            $name = optional($this->expenseby)->name;

            if ($name) {
                return $name;
            }
        }

        return is_numeric($this->expense_by) ? '' : (string) $this->expense_by;
    }
    public function expenseby()
    {
        return $this->belongsTo(Employee::class, 'expense_by');
    }

    public function expensepaymenthistory()
    {
        return $this->hasMany(ExpensePaymentHistory::class,'expense_id');
    }

    public function expensedetail()
    {
        return $this->hasMany(ExpenseDetail::class,'expense_id');
    }

    public function entryuser()
    {
        return $this->belongsTo(Admin::class, 'entry_id');
    }

    public function edituser()
    {
        return $this->belongsTo(Admin::class, 'edit_id');
    }

    public function deleteuser()
    {
        return $this->belongsTo(Admin::class, 'deleted_id');
    }
    
    
    public function order()
    {
        return $this->belongsTo(Order::class,'order_id');
    }


}
