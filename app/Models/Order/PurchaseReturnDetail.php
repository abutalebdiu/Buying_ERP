<?php

namespace App\Models\Order;

use App\Models\Admin;
use App\Models\Product\Product;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class PurchaseReturnDetail extends Model
{
    use \App\Traits\ComparesNumericStrings;

    use Searchable;

    protected $guarded = [];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function product()
    {
        return $this->belongsTo(Product::class,'product_id');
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
