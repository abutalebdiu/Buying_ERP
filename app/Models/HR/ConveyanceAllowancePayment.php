<?php

namespace App\Models\HR;

use App\Models\Admin;
use App\Traits\Searchable;
use App\Models\HR\Employee;
use App\Models\Setting\Month;
use App\Models\Account\Account;
use App\Models\Account\PaymentMethod;
use App\Models\HR\ConveyanceAllowance;
use Illuminate\Database\Eloquent\Model;

class ConveyanceAllowancePayment extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\PostsToLedger;

    public function ledgerSpec(): array
    {
        return [
            'module' => 19,
            'direction' => 'debit',
            'amount' => (float) $this->amount,
            'number' => $this->tnx_no,
            'date' => $this->date,
            'client' => $this->employee_id,
            'note' => $this->note,
        ];
    }

    protected static function booted(): void
    {
        $refresh = fn ($row) => $row->conveyanceallowance()->first()?->refreshStatus();

        static::saved($refresh);
        static::deleted($refresh);
    }

    use Searchable;

    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function conveyanceallowance()
    {
        return $this->belongsTo(ConveyanceAllowance::class,'conveyance_allowance_id');
    }
    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
    public function month()
    {
        return $this->belongsTo(Month::class, 'month_id');
    }

    public function paymentmethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }
    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function entryuser()
    {
        return $this->belongsTo(Admin::class,'entry_id');
    }

    public function edituser()
    {
        return $this->belongsTo(Admin::class,'edit_id');
    }

    public function deleteuser()
    {
        return $this->belongsTo(Admin::class,'deleted_id');
    }
}
