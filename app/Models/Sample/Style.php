<?php

namespace App\Models\Sample;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Style extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'styles';

    protected $guarded = ['id'];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function buyer()
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_id');
    }

    public function buyerBrand()
    {
        return $this->belongsTo(\App\Models\Crm\BuyerBrand::class, 'buyer_brand_id');
    }

    public function season()
    {
        return $this->belongsTo(\App\Models\Setting\Season::class, 'season_id');
    }

    public function productCategory()
    {
        return $this->belongsTo(\App\Models\Product\ProductCategory::class, 'product_category_id');
    }

    public function product()
    {
        return $this->belongsTo(\App\Models\Product\Product::class, 'product_id');
    }

    public function sizeSet()
    {
        return $this->belongsTo(\App\Models\Sample\SizeSet::class, 'size_set_id');
    }

    public function hsCode()
    {
        return $this->belongsTo(\App\Models\Setting\HsCode::class, 'hs_code_id');
    }

    public function uom()
    {
        return $this->belongsTo(\App\Models\Setting\Uom::class, 'uom_id');
    }

    public function entryuser()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'entry_id');
    }

    public function edituser()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'edit_id');
    }

    public function deleteuser()
    {
        return $this->belongsTo(\App\Models\Admin::class, 'deleted_id');
    }
}
