<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Demo data for the last two months (15 Oct - 15 Dec 2026): about twenty buyer orders and everything around
 * them, from price offers to realised export money. Run on a database that has none of it:
 *
 *   php artisan db:seed --class=DemoDataSeeder
 *
 * Stages run in order; each one can also be run alone with --class=Database\\Seeders\\Demo\\<Stage>.
 */
class DemoDataSeeder extends Seeder
{
    /** @var array<int, class-string> */
    public const STAGES = [
        Demo\MasterSeeder::class,
        Demo\PartySeeder::class,
        Demo\MerchSeeder::class,
        Demo\OrderSeeder::class,
        Demo\AccountSeeder::class,
        Demo\SourcingQcSeeder::class,
        Demo\ExportLcSeeder::class,
        Demo\HrPayrollSeeder::class,
        Demo\CrmSystemSeeder::class,   // it attaches files to rows the stages before it made
        Demo\IncomeClaimsSeeder::class,
        Demo\FinanceSeeder::class,     // last: it locks October
    ];

    public function run(): void
    {
        foreach (self::STAGES as $stage) {
            $this->command?->info('Seeding ' . class_basename($stage) . ' ...');
            $this->call($stage);
        }
    }
}
