<?php

namespace App\Lib;

use App\Models\Account\Account;
use App\Models\Account\LedgerAccount;
use App\Models\Account\TaxDeduction;
use App\Models\Expense\ExpenseCategory;

/**
 * The starting chart of accounts, and the codes the rest of the system needs
 * by name rather than by id.
 *
 * Codes are what the journal engine will look accounts up by, so a code is
 * never reused or renumbered. Names may be changed freely — sync() only ever
 * adds what is missing and never overwrites what is already there.
 */
class ChartOfAccounts
{
    /** Accounts the engine must be able to find. Deleting one is refused. */
    public const CASH_AND_BANK      = '1110';
    public const RECEIVABLE         = '1120';
    /** Service bills, which are deliberately not part of the customer due. */
    public const SERVICE_RECEIVABLE = '1125';
    public const SUPPLIER_ADVANCE   = '1130';
    public const INVENTORY          = '1140';
    public const AIT_RECEIVABLE     = '1150';
    public const VAT_RECEIVABLE     = '1160';
    public const EMPLOYEE_ADVANCE   = '1170';
    public const STAFF_CASH_ADVANCE = '1180';
    /** The class an asset is filed under until it is given its own (Equipment). */
    public const FIXED_ASSETS       = '1210';
    public const ACCUM_DEPRECIATION = '1290';
    public const PAYABLE            = '2110';
    public const CUSTOMER_ADVANCE   = '2120';
    public const VAT_PAYABLE        = '2130';
    public const VAT_WITHHELD       = '2140';
    public const AIT_WITHHELD       = '2150';
    public const SALARY_PAYABLE     = '2160';
    public const PF_PAYABLE         = '2170';
    public const EXPENSE_PAYABLE    = '2180';
    public const OFFICIAL_LOAN      = '2210';
    public const CUSTOMER_LOAN      = '2220';
    public const CAPITAL            = '3100';
    public const DRAWINGS           = '3200';
    public const RETAINED_EARNINGS  = '3300';
    public const SALES              = '4100';
    public const SERVICE_INCOME     = '4200';
    public const DISCOUNT_RECEIVED  = '4310';
    public const INTEREST_INCOME    = '4320';
    public const STOCK_FOUND        = '4330';
    public const DISPOSAL_GAIN      = '4340';
    public const COGS               = '5100';
    public const PURCHASE_TRANSPORT = '5200';
    public const SALARY             = '6110';
    public const FESTIVAL_BONUS     = '6120';
    public const PF_COMPANY         = '6130';
    public const PF_INTEREST        = '6135';
    public const OVERTIME           = '6140';
    public const CONVEYANCE         = '6150';
    public const ARREAR             = '6160';
    public const EXPENSE_PARENT     = '6200';
    public const OTHER_EXPENSE      = '6390';
    public const DEPRECIATION       = '6410';
    public const DISCOUNT_ALLOWED   = '6420';
    public const DAMAGED_STOCK      = '6430';
    public const STOCK_SHORT        = '6440';
    public const DISPOSAL_LOSS      = '6450';
    /** What rate x qty differs from the FIFO cost by: credit when the value stated is above the cost taken. */
    public const STOCK_VARIANCE     = '6460';
    public const INTEREST_EXPENSE   = '7100';

    /** Where a bank or cash account from `accounts` is filed. */
    public const BANK_PARENT = self::CASH_AND_BANK;

    /** The four tax holding accounts, by the title TaxDeduction creates them with. */
    public const TAX_ACCOUNTS = [
        'VAT Receivable (Deducted at Source)'  => self::VAT_RECEIVABLE,
        'AIT Receivable (Deducted at Source)'  => self::AIT_RECEIVABLE,
        'VAT Payable (Withheld from Supplier)' => self::VAT_WITHHELD,
        'AIT Payable (Withheld from Supplier)' => self::AIT_WITHHELD,
    ];

    /**
     * code, name, type, subtype, is_group, is_system
     *
     * In code order, parents before children.
     */
    public static function defaults(): array
    {
        $A = 'Asset'; $L = 'Liability'; $E = 'Equity'; $I = 'Income'; $X = 'Expense';
        $ca = 'Current Asset'; $fa = 'Fixed Asset'; $cl = 'Current Liability'; $ll = 'Long-term Liability';

        return [
            ['1000', 'ASSETS',                            $A, $ca, true,  true],
            ['1100', 'Current Assets',                    $A, $ca, true,  true],
            ['1110', 'Cash & Bank',                       $A, $ca, true,  true],
            ['1120', 'Accounts Receivable',               $A, $ca, false, true],
            ['1125', 'Service Bills Receivable',          $A, $ca, false, true],
            ['1130', 'Advance to Suppliers',              $A, $ca, false, true],
            ['1140', 'Inventory',                         $A, $ca, false, true],
            ['1150', 'Advance Income Tax (AIT at source)', $A, $ca, false, true],
            ['1160', 'VAT Receivable (at source)',        $A, $ca, false, true],
            ['1170', 'Employee Loans & Advances',         $A, $ca, false, true],
            ['1180', 'Cash Advance to Staff',             $A, $ca, false, true],
            ['1200', 'Fixed Assets',                      $A, $fa, true,  true],
            ['1210', 'Equipment',                         $A, $fa, false, true],   // FIXED_ASSETS: the engine looks it up
            ['1220', 'Furniture & Fixtures',              $A, $fa, false, false],
            ['1230', 'Vehicle',                           $A, $fa, false, false],
            ['1290', 'Accumulated Depreciation',          $A, $fa, false, true],

            ['2000', 'LIABILITIES',                       $L, $cl, true,  true],
            ['2100', 'Current Liabilities',               $L, $cl, true,  true],
            ['2110', 'Accounts Payable',                  $L, $cl, false, true],
            ['2120', 'Customer Advances',                 $L, $cl, false, true],
            ['2130', 'VAT Payable (on sales)',            $L, $cl, false, true],
            ['2140', 'VAT Withheld from Suppliers',       $L, $cl, false, true],
            ['2150', 'AIT Withheld from Suppliers',       $L, $cl, false, true],
            ['2160', 'Salary Payable',                    $L, $cl, false, true],
            ['2170', 'Provident Fund Payable',            $L, $cl, false, true],
            ['2180', 'Expenses Payable',                  $L, $cl, false, true],
            ['2200', 'Long-term Liabilities',             $L, $ll, true,  true],
            ['2210', 'Official Loans',                    $L, $ll, false, true],
            ['2220', 'Customer Loans',                    $L, $ll, false, true],

            ['3000', 'EQUITY',                            $E, 'Equity', true,  true],
            ['3100', "Owner's Capital",                   $E, 'Equity', false, true],
            ['3200', 'Drawings',                          $E, 'Equity', false, true],
            ['3300', 'Retained Earnings',                 $E, 'Equity', false, true],

            ['4000', 'INCOME',                            $I, 'Direct Income', true,  true],
            ['4100', 'Sales',                             $I, 'Direct Income', false, true],
            ['4200', 'Service Income',                    $I, 'Direct Income', false, true],
            ['4300', 'Other Income',                      $I, 'Other Income',  true,  true],
            ['4310', 'Discount Received',                 $I, 'Other Income',  false, true],
            ['4320', 'Interest Income',                   $I, 'Other Income',  false, true],
            ['4330', 'Stock Found (adjustment)',          $I, 'Other Income',  false, true],
            ['4340', 'Gain on Asset Disposal',            $I, 'Other Income',  false, true],

            ['5000', 'COST OF GOODS SOLD',                $X, 'Cost of Goods Sold', true,  true],
            ['5100', 'Cost of Goods Sold',                $X, 'Cost of Goods Sold', false, true],
            ['5200', 'Purchase Transport',                $X, 'Cost of Goods Sold', false, true],

            ['6000', 'OPERATING EXPENSES',                $X, 'Operating Expense', true,  true],
            ['6100', 'Payroll',                           $X, 'Operating Expense', true,  true],
            ['6110', 'Salary & Wages',                    $X, 'Operating Expense', false, true],
            ['6120', 'Festival Bonus',                    $X, 'Operating Expense', false, true],
            ['6130', 'Provident Fund (company share)',    $X, 'Operating Expense', false, true],
            ['6135', 'Provident Fund Profit to Members',  $X, 'Operating Expense', false, true],
            ['6140', 'Overtime Allowance',                $X, 'Operating Expense', false, true],
            ['6150', 'Conveyance Allowance',              $X, 'Operating Expense', false, true],
            ['6160', 'Arrear Salary',                     $X, 'Operating Expense', false, true],
            ['6200', 'General & Administrative',          $X, 'Operating Expense', true,  true],
            ['6390', 'Other Operating Expense',           $X, 'Operating Expense', false, true],
            ['6400', 'Other Operating Costs',             $X, 'Operating Expense', true,  true],
            ['6410', 'Depreciation',                      $X, 'Operating Expense', false, true],
            ['6420', 'Discount Allowed',                  $X, 'Operating Expense', false, true],
            ['6430', 'Damaged Stock',                     $X, 'Operating Expense', false, true],
            ['6440', 'Stock Short (adjustment)',          $X, 'Operating Expense', false, true],
            ['6450', 'Loss on Asset Disposal',            $X, 'Operating Expense', false, true],
            ['6460', 'Stock Valuation Variance',          $X, 'Operating Expense', false, true],

            ['7000', 'NON-OPERATING',                     $X, 'Non-operating Expense', true,  true],
            ['7100', 'Interest Expense',                  $X, 'Non-operating Expense', false, true],
        ];
    }

    /**
     * Adds whatever is missing. Never renames, never re-types, never deletes —
     * so it is safe to run again after someone has edited the chart by hand.
     *
     * @return int how many accounts were created
     */
    public static function sync(?string $openingDate = null): int
    {
        $made = 0;

        foreach (self::defaults() as [$code, $name, $type, $subtype, $isGroup, $isSystem]) {
            if (LedgerAccount::where('code', $code)->exists()) {
                continue;
            }

            LedgerAccount::create([
                'code'         => $code,
                'name'         => $name,
                'type'         => $type,
                'subtype'      => $subtype,
                'parent_id'    => self::parentIdFor($code),
                'is_group'     => $isGroup,
                'is_system'    => $isSystem,
                'opening_date' => $openingDate,
                'status'       => 'Active',
            ]);

            $made++;
        }

        return $made;
    }

    /**
     * 1110 sits under 1100, which sits under 1000. A code ending in two zeros
     * hangs off the thousand, one ending in a zero off the hundred.
     */
    private static function parentIdFor(string $code): ?int
    {
        $parent = match (true) {
            str_ends_with($code, '000') => null,
            str_ends_with($code, '00')  => substr($code, 0, 1) . '000',
            default                     => substr($code, 0, 2) . '00',
        };

        // 6410 belongs to 6400, 6110 to 6100 — but 1120 belongs to 1100, not 1120.
        if ($parent && !LedgerAccount::where('code', $parent)->where('is_group', true)->exists()) {
            $parent = substr($code, 0, 1) . '000';
        }

        return $parent ? LedgerAccount::where('code', $parent)->value('id') : null;
    }

    /** One expense account per expense category, filed under 6200. */
    public static function syncExpenseCategories(): int
    {
        $parent = LedgerAccount::where('code', self::EXPENSE_PARENT)->first();

        if (!$parent) {
            return 0;
        }

        $next = max(
            (int) self::EXPENSE_PARENT + 10,
            ((int) LedgerAccount::where('parent_id', $parent->id)->where('code', '<', self::OTHER_EXPENSE)->max('code')) + 10
        );
        $made = 0;

        foreach (ExpenseCategory::orderBy('name')->get() as $category) {
            if ($category->ledger_account_id && LedgerAccount::whereKey($category->ledger_account_id)->exists()) {
                continue;
            }

            // Reuse an account of the same name rather than making a second one.
            $account = LedgerAccount::where('parent_id', $parent->id)->where('name', $category->name)->first();

            if (!$account) {
                $account = LedgerAccount::create([
                    'code'      => (string) $next,
                    'name'      => $category->name,
                    'type'      => 'Expense',
                    'subtype'   => 'Operating Expense',
                    'parent_id' => $parent->id,
                    'is_group'  => false,
                    'is_system' => false,
                    'status'    => 'Active',
                ]);

                $next += 10;
                $made++;
            }

            $category->forceFill(['ledger_account_id' => $account->id])->save();
        }

        return $made;
    }

    /**
     * Files every cash, bank and tax holding account under the chart.
     *
     * A tax account is recognised by the title TaxDeduction gives it; anything
     * else is cash or bank and goes under 1110.
     */
    public static function linkAccounts(): int
    {
        $byCode = LedgerAccount::pluck('id', 'code');
        $parent = $byCode[self::BANK_PARENT] ?? null;
        $linked = 0;

        foreach (Account::whereNull('ledger_account_id')->get() as $account) {
            if ($code = self::TAX_ACCOUNTS[$account->title ?? ''] ?? null) {
                $account->forceFill(['ledger_account_id' => $byCode[$code] ?? null])->save();
                $linked++;
                continue;
            }

            if (!$parent) {
                continue;
            }

            // Its own leaf under Cash & Bank, carrying its opening balance.
            $code = self::nextBankCode($parent);

            $leaf = LedgerAccount::create([
                'code'            => $code,
                'name'            => $account->title ?: ('Account #' . $account->id),
                'type'            => 'Asset',
                'subtype'         => 'Current Asset',
                'parent_id'       => $parent,
                'is_group'        => false,
                'is_system'       => false,
                'opening_balance' => 0,
                'status'          => $account->status === 'Active' ? 'Active' : 'Inactive',
            ]);

            $account->forceFill(['ledger_account_id' => $leaf->id])->save();
            $linked++;
        }

        return $linked;
    }

    /**
     * The next free code under Cash & Bank. Codes 1111 to 1119 come first; the tenth bank account would take 1120,
     * which is Accounts Receivable, so from then on six-digit codes 111001, 111002 ... are used.
     */
    private static function nextBankCode(int $parent): string
    {
        $base = (int) self::BANK_PARENT;
        $short = LedgerAccount::where('parent_id', $parent)->whereRaw('char_length(code) = ?', [strlen((string) $base)])->max('code');
        $next = ((int) $short ?: $base) + 1;
        if ($next < $base + 10 && ! LedgerAccount::where('code', (string) $next)->exists()) {
            return (string) $next;
        }
        $long = LedgerAccount::where('code', 'like', $base.'%')->whereRaw('char_length(code) = ?', [strlen((string) $base) + 2])->max('code');
        $next = ((int) $long ?: $base * 100) + 1;
        while (LedgerAccount::where('code', (string) $next)->exists()) {
            $next++;
        }

        return (string) $next;
    }

    /** The id behind a code, for the journal engine. */
    public static function id(string $code): ?int
    {
        return LedgerAccount::where('code', $code)->value('id');
    }
}
