<?php

namespace Database\Seeders\Demo;

use App\Lib\ChartOfAccounts;
use App\Models\Account\Account;
use Illuminate\Database\Seeder;

/**
 * Stage 5: the company's cash and bank accounts, with their opening balances, so later stages can pay and receive
 * money (the books refuse to take money out of an account that does not hold it).
 */
class AccountSeeder extends Seeder
{
    public function run(): void
    {
        Demo::boot();
        $bank = Demo::id('payment_methods', 'name', 'Bank');
        $cash = Demo::id('payment_methods', 'name', 'Cash');
        $mobile = Demo::id('payment_methods', 'name', 'Mobile Banking');
        $bdt = Demo::id('currencies', 'code', 'BDT');
        $usd = Demo::id('currencies', 'code', 'USD');
        $ho = Demo::id('branches', 'code', 'HO');

        // [method, title, name, number, branch, bank name, swift, type, currency, ad bank, opening balance]
        $rows = [
            [$cash, 'Cash in Hand', 'Cash in Hand', 'CASH-HO', 'Head Office', null, null, 'cash', $bdt, 0, 250000],
            [$bank, 'DTB Current A/C (BDT)', 'Buying House Ltd', '3011200045817', 'Gulshan Corporate', 'Deshi Trust Bank PLC', 'DTBLBDDH', 'current', $bdt, 0, 14000000],
            [$bank, 'BCB Export Proceeds A/C (USD)', 'Buying House Ltd', '3021100078231', 'Motijheel Principal', 'Bangla Commerce Bank PLC', 'BCBLBDDH', 'export', $usd, 1, 0],
            [$bank, 'RVB ERQ A/C (USD)', 'Buying House Ltd', '3032100011904', 'Agrabad', 'Riverine Bank Ltd', 'RVBLBDDH', 'erq', $usd, 0, 0],
            [$bank, 'BCB BTB Margin A/C (BDT)', 'Buying House Ltd', '3021100078399', 'Motijheel Principal', 'Bangla Commerce Bank PLC', 'BCBLBDDH', 'btb', $bdt, 1, 3000000],
            [$mobile, 'bKash Corporate', 'Buying House Ltd', '01711000222', 'Corporate wallet', null, null, 'mobile', $bdt, 0, 120000],
        ];
        Demo::at('2026-10-01 09:30:00', function () use ($rows, $ho) {
            foreach ($rows as [$method, $title, $name, $number, $branch, $bankName, $swift, $type, $cur, $ad, $opening]) {
                $account = Account::create(['payment_method_id' => $method, 'title' => $title, 'account_name' => $name, 'account_number' => $number, 'branch' => $branch, 'routing' => null,
                    'opening_balance' => $opening, 'main_balance' => 0, 'status' => 'Active', 'account_type' => $type, 'bank_name' => $bankName, 'swift' => $swift,
                    'currency_id' => $cur, 'branch_id' => $ho, 'is_ad_bank' => $ad, 'entry_id' => 1]);
                $account->syncOpeningRow();
            }
            ChartOfAccounts::linkAccounts();
            \App\Lib\PaymentLedger::syncAccounts(Account::pluck('id')->all());
        });
    }
}
