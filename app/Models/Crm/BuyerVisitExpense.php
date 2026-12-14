<?php

namespace App\Models\Crm;

use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;

class BuyerVisitExpense extends Model
{
    use Searchable;

    protected $table = 'buyer_visit_expenses';

    protected $guarded = ['id'];

    protected $casts = [
        'spent_on' => 'date',
        'amount' => 'decimal:4',
        'exchange_rate' => 'decimal:6',
        'base_amount' => 'decimal:2',
    ];

    public function expenseCategory()
    {
        return $this->belongsTo(\App\Models\Expense\ExpenseCategory::class, 'expense_category_id');
    }

    public function vendor()
    {
        return $this->belongsTo(\App\Models\User::class, 'vendor_id');
    }

    public function currency()
    {
        return $this->belongsTo(\App\Models\Setting\Currency::class, 'currency_id');
    }

    public function expense()
    {
        return $this->belongsTo(\App\Models\Expense\Expense::class, 'expense_id');
    }
}
