<?php

namespace App\Models\Order;

use App\Models\Admin;
use App\Traits\Searchable;
use App\Models\Product\Product;
use Illuminate\Database\Eloquent\Model;

class PurchaseDetail extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use Searchable;

    protected $guarded = [];



    public function purchase()
    {
        // The foreign key is `purchase_id`. It said `order_id`, a column this
        // table does not have, so the relation always resolved to null — the
        // purchase behind a line could never be reached.
        return $this->belongsTo(Purchse::class, 'purchase_id');
    }


    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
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



    public function returndetails()
    {
        return $this->hasMany(PurchaseReturnDetail::class, 'purchase_detail_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
