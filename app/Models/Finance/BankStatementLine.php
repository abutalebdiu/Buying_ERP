<?php

namespace App\Models\Finance;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class BankStatementLine extends Model
{
    use Searchable, \App\Traits\FinanceRecord;

    protected $table = 'bank_statement_lines';

    protected $guarded = ['id'];

    protected $casts = [
        'line_on' => 'date',
        'debit' => 'decimal:2',
        'credit' => 'decimal:2',
    ];

    public function bankReconciliation()
    {
        return $this->belongsTo(\App\Models\Account\BankReconciliation::class, 'bank_reconciliation_id');
    }

    public function journalLine()
    {
        return $this->belongsTo(\App\Models\Account\JournalLine::class, 'journal_line_id');
    }
}
