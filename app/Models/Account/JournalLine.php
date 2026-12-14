<?php

namespace App\Models\Account;

use App\Models\HR\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * One side of one journal entry.
 *
 * Exactly one of `debit` and `credit` carries an amount; the other is zero.
 * `party_type` / `party_id` name the customer, supplier or employee the line is
 * about, so a receivable or payable can be read per party without a join
 * through the document it came from.
 */
class JournalLine extends Model
{
    use \App\Traits\ComparesNumericStrings;

    protected $guarded = ['id'];

    protected $casts = [
        'debit'  => 'float',
        'credit' => 'float',
    ];

    public const CUSTOMER = 'customer';
    public const SUPPLIER = 'supplier';
    public const EMPLOYEE = 'employee';

    public function entry()
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function account()
    {
        return $this->belongsTo(LedgerAccount::class, 'ledger_account_id');
    }

    /** Customers and suppliers are both `users` rows; employees are their own. */
    public function party()
    {
        return $this->party_type === self::EMPLOYEE
            ? $this->belongsTo(Employee::class, 'party_id')
            : $this->belongsTo(User::class, 'party_id');
    }

    /** Signed amount on the account's own terms: debit positive. */
    public function signed(): float
    {
        return round((float) $this->debit - (float) $this->credit, 2);
    }
}
