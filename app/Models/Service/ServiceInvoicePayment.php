<?php

namespace App\Models\Service;

use App\Models\Admin;
use App\Traits\Searchable;
use App\Models\Account\Account;
use App\Models\Account\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ServiceInvoicePayment extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\PostsToLedger;

    public function ledgerSpec(): array
    {
        return [
            'module' => 11,
            'direction' => 'credit',
            'amount' => (float) $this->amount,
            'number' => $this->tnx_no,
            'date' => $this->date,
            'client' => $this->customer_id,
            'note' => $this->note,
        ];
    }

    protected static function booted(): void
    {
        $refresh = fn ($row) => $row->serviceinvoice()->first()?->refreshStatus();

        static::saved($refresh);
        static::deleted($refresh);
    }

    use Searchable;

    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function customer()
    {
        return $this->belongsTo(User::class,'customer_id');
    }

    public function serviceinvoice()
    {
        return $this->belongsTo(ServiceInvoice::class,'service_invoice_id');
    }

    public function paymentmethod()
    {
        return $this->belongsTo(PaymentMethod::class,'payment_method_id');
    }
    public function account()
    {
        return $this->belongsTo(Account::class,'account_id');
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
