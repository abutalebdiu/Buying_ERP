<?php

namespace App\Models\Account;

use App\Models\User;
use App\Models\Admin;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class Settlement extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use \App\Traits\GuardsAccountBalance;

    /** @return array{0: ?int, 1: float} only "Minus" takes money out; "Plus" brings it in */
    public function outgoing(): array
    {
        return [$this->account_id, $this->type === 'Minus' ? (float) $this->amount : 0.0];
    }

    use Searchable;

    protected $guarded = ['id'];

    /**
     * A settlement moves the party's order or purchase dues, so the
     * recalculation hangs off the model.
     */
    protected static function booted(): void
    {
        $refresh = function (self $settlement) {
            $balance = $settlement->user_type === 'Customer'
                ? \App\Lib\CustomerBalance::class
                : \App\Lib\SupplierBalance::class;

            $balance::refresh((int) $settlement->user_id);

            $previous = (int) $settlement->getOriginal('user_id');

            if ($previous && $previous !== (int) $settlement->user_id) {
                $balance::refresh($previous);
            }
        };

        static::saved($refresh);
        static::deleted($refresh);
    }

    public function paymentmethod()
    {
        return $this->belongsTo(PaymentMethod::class,'payment_method_id');
    }
    public function account()
    {
        return $this->belongsTo(Account::class,'account_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class,'user_id');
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
