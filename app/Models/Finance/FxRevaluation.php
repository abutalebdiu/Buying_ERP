<?php

namespace App\Models\Finance;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FxRevaluation extends Model
{
    use Searchable, SoftDeletes, \App\Traits\FinanceRecord;

    protected $table = 'fx_revaluations';

    protected $guarded = ['id'];

    protected $casts = [
        'revalued_on' => 'date',
        'rate' => 'decimal:6',
        'fc_balance' => 'decimal:4',
        'book_balance' => 'decimal:2',
        'revalued_balance' => 'decimal:2',
        'gain_loss' => 'decimal:2',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function currency()
    {
        return $this->belongsTo(\App\Models\Setting\Currency::class, 'currency_id');
    }

    public function ledgerAccount()
    {
        return $this->belongsTo(\App\Models\Account\LedgerAccount::class, 'ledger_account_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(\App\Models\Account\JournalEntry::class, 'journal_entry_id');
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
