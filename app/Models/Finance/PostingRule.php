<?php

namespace App\Models\Finance;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PostingRule extends Model
{
    use Searchable, SoftDeletes, \App\Traits\FinanceRecord;

    protected $table = 'posting_rules';

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function debitLedger()
    {
        return $this->belongsTo(\App\Models\Account\LedgerAccount::class, 'debit_ledger_id');
    }

    public function creditLedger()
    {
        return $this->belongsTo(\App\Models\Account\LedgerAccount::class, 'credit_ledger_id');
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
