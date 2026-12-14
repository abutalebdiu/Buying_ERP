<?php

namespace App\Models\HR;

use App\Models\Account\Account;
use App\Models\Account\PaymentMethod;
use App\Models\Admin;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FestivalBonusPayment extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\PostsToLedger;

    public function ledgerSpec(): array
    {
        return [
            'module' => 26,
            'direction' => 'debit',
            'amount' => (float) $this->amount,
            'number' => $this->tnx_no,
            'date' => $this->date,
            'client' => $this->employee_id,
            'note' => 'Festival bonus payment',
        ];
    }

    use Searchable, SoftDeletes;

    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function detail()
    {
        return $this->belongsTo(FestivalBonusDetail::class, 'festival_bonus_detail_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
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
        return $this->belongsTo(Admin::class, 'entry_id');
    }
}
