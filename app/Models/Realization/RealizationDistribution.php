<?php

namespace App\Models\Realization;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class RealizationDistribution extends Model
{
    use Searchable, \App\Traits\IncomeRecord;

    protected $table = 'realization_distributions';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:4',
        'base_amount' => 'decimal:2',
    ];

    public function realization()
    {
        return $this->belongsTo(\App\Models\Realization\Realization::class, 'realization_id');
    }

    public function account()
    {
        return $this->belongsTo(\App\Models\Account\Account::class, 'account_id');
    }

    public function ledgerAccount()
    {
        return $this->belongsTo(\App\Models\Account\LedgerAccount::class, 'ledger_account_id');
    }

    public function commissionInvoice()
    {
        return $this->belongsTo(\App\Models\Realization\CommissionInvoice::class, 'commission_invoice_id');
    }

    public function factoryPayable()
    {
        return $this->belongsTo(\App\Models\Realization\FactoryPayable::class, 'factory_payable_id');
    }

    public function btbAcceptance()
    {
        return $this->belongsTo(\App\Models\Lc\BtbAcceptance::class, 'btb_acceptance_id');
    }

    public function exportLoan()
    {
        return $this->belongsTo(\App\Models\Lc\ExportLoan::class, 'export_loan_id');
    }
}
