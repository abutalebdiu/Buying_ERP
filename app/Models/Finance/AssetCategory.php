<?php

namespace App\Models\Finance;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AssetCategory extends Model
{
    use Searchable, SoftDeletes;

    protected $table = 'asset_categories';

    protected $guarded = ['id'];

    protected $casts = [
        'rate' => 'decimal:4',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function ledgerAccount()
    {
        return $this->belongsTo(\App\Models\Account\LedgerAccount::class, 'ledger_account_id');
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
