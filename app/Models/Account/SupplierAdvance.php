<?php

namespace App\Models\Account;

use App\Models\User;
use App\Models\Admin;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class SupplierAdvance extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\PostsToLedger;

    public function ledgerSpec(): array
    {
        return [
            'module'    => 16,
            'direction' => 'debit',
            'amount'    => (float) $this->amount,
            'number'    => $this->tnx_no,
            'date'      => $this->date,
            'client'    => $this->supplier_id,
            'note'      => $this->note,
        ];
    }

    use Searchable;

    protected $guarded = ['id'];

    public function paymentmethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function supplier()
    {
        return $this->belongsTo(User::class, 'supplier_id');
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
