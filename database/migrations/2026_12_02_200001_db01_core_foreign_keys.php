<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DB-01: foreign keys on the core links. DRAFT. Apply AFTER DB-02 and after the code/harness fixes listed in
 * fixtures.md (anything that writes 0 for "no parent", or deletes a parent before its children, will fail loudly).
 *
 *  1. preflight: every FK column has no orphan, no 0, no negative value (stop with a list, change nothing)
 *  2. align: child column -> BIGINT UNSIGNED, nullability / default / comment unchanged (parents are all BIGINT UNSIGNED)
 *  3. ADD CONSTRAINT fk_<child>_<col> ... ON DELETE RESTRICT (CASCADE only where listed) ON UPDATE RESTRICT
 *
 * Idempotent: a constraint that already exists is skipped. down() drops the constraints and restores the old column types.
 * Set TIER to 1 for the core set, 2 to include the optional links.
 */
return new class extends Migration
{
    private const TIER = 1;

    /** child, col, parent, pcol, del, tier, from (original column type), why */
    private const FKS = array (
  0 => 
  array (
    'child' => 'order_details',
    'col' => 'order_id',
    'parent' => 'orders',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(11)',
    'why' => 'sale line -> sale',
  ),
  1 => 
  array (
    'child' => 'order_details',
    'col' => 'product_id',
    'parent' => 'products',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'bigint(20) unsigned',
    'why' => 'sale line -> product',
  ),
  2 => 
  array (
    'child' => 'order_payments',
    'col' => 'order_id',
    'parent' => 'orders',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(11)',
    'why' => 'receipt -> sale',
  ),
  3 => 
  array (
    'child' => 'order_payments',
    'col' => 'customer_id',
    'parent' => 'users',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(10) unsigned',
    'why' => 'receipt -> customer',
  ),
  4 => 
  array (
    'child' => 'order_payments',
    'col' => 'account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(10) unsigned',
    'why' => 'receipt -> account',
  ),
  5 => 
  array (
    'child' => 'order_returns',
    'col' => 'order_id',
    'parent' => 'orders',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(10) unsigned',
    'why' => 'return -> sale',
  ),
  6 => 
  array (
    'child' => 'order_return_details',
    'col' => 'order_return_id',
    'parent' => 'order_returns',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(10) unsigned',
    'why' => 'return line -> return',
  ),
  7 => 
  array (
    'child' => 'order_return_details',
    'col' => 'order_detail_id',
    'parent' => 'order_details',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(10) unsigned',
    'why' => 'return line -> sale line',
  ),
  8 => 
  array (
    'child' => 'order_return_payments',
    'col' => 'order_return_id',
    'parent' => 'order_returns',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(10) unsigned',
    'why' => 'refund -> return',
  ),
  9 => 
  array (
    'child' => 'order_supplier_payments',
    'col' => 'purchase_id',
    'parent' => 'purchses',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(11)',
    'why' => 'supplier payment -> purchase',
  ),
  10 => 
  array (
    'child' => 'order_supplier_payments',
    'col' => 'account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(10) unsigned',
    'why' => 'supplier payment -> account',
  ),
  11 => 
  array (
    'child' => 'purchase_details',
    'col' => 'purchase_id',
    'parent' => 'purchses',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(11)',
    'why' => 'purchase line -> purchase',
  ),
  12 => 
  array (
    'child' => 'purchase_details',
    'col' => 'product_id',
    'parent' => 'products',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(11)',
    'why' => 'purchase line -> product',
  ),
  13 => 
  array (
    'child' => 'purchase_returns',
    'col' => 'purchase_id',
    'parent' => 'purchses',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(10) unsigned',
    'why' => 'purchase return -> purchase',
  ),
  14 => 
  array (
    'child' => 'purchase_return_details',
    'col' => 'purchase_return_id',
    'parent' => 'purchase_returns',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(10) unsigned',
    'why' => 'line -> return',
  ),
  15 => 
  array (
    'child' => 'purchase_return_details',
    'col' => 'purchase_detail_id',
    'parent' => 'purchase_details',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(10) unsigned',
    'why' => 'line -> purchase line',
  ),
  16 => 
  array (
    'child' => 'purchase_return_payments',
    'col' => 'purchase_return_id',
    'parent' => 'purchase_returns',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(10) unsigned',
    'why' => 'refund -> return',
  ),
  17 => 
  array (
    'child' => 'quotation_details',
    'col' => 'quotation_id',
    'parent' => 'quotations',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(10) unsigned',
    'why' => 'line -> quotation',
  ),
  18 => 
  array (
    'child' => 'requisition_details',
    'col' => 'requisition_id',
    'parent' => 'requisitions',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(11)',
    'why' => 'line -> requisition',
  ),
  19 => 
  array (
    'child' => 'orders',
    'col' => 'customer_id',
    'parent' => 'users',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(11)',
    'why' => 'sale -> customer',
  ),
  20 => 
  array (
    'child' => 'purchses',
    'col' => 'supplier_id',
    'parent' => 'users',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(11)',
    'why' => 'purchase -> supplier',
  ),
  21 => 
  array (
    'child' => 'quotations',
    'col' => 'customer_id',
    'parent' => 'users',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(10) unsigned',
    'why' => 'quotation -> customer',
  ),
  22 => 
  array (
    'child' => 'journal_lines',
    'col' => 'journal_entry_id',
    'parent' => 'journal_entries',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'bigint(20) unsigned',
    'why' => 'line -> entry',
  ),
  23 => 
  array (
    'child' => 'journal_lines',
    'col' => 'ledger_account_id',
    'parent' => 'ledger_accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'bigint(20) unsigned',
    'why' => 'line -> chart account',
  ),
  24 => 
  array (
    'child' => 'journal_entries',
    'col' => 'financial_year_id',
    'parent' => 'financial_years',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'bigint(20) unsigned',
    'why' => 'entry -> year',
  ),
  25 => 
  array (
    'child' => 'journal_entries',
    'col' => 'reverses_entry_id',
    'parent' => 'journal_entries',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'bigint(20) unsigned',
    'why' => 'reversal -> original',
  ),
  26 => 
  array (
    'child' => 'ledger_accounts',
    'col' => 'parent_id',
    'parent' => 'ledger_accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'bigint(20) unsigned',
    'why' => 'chart tree',
  ),
  27 => 
  array (
    'child' => 'accounts',
    'col' => 'ledger_account_id',
    'parent' => 'ledger_accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'bigint(20) unsigned',
    'why' => 'account -> chart',
  ),
  28 => 
  array (
    'child' => 'expense_categories',
    'col' => 'ledger_account_id',
    'parent' => 'ledger_accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'bigint(20) unsigned',
    'why' => 'category -> chart',
  ),
  29 => 
  array (
    'child' => 'assets',
    'col' => 'ledger_account_id',
    'parent' => 'ledger_accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'bigint(20) unsigned',
    'why' => 'asset -> chart',
  ),
  30 => 
  array (
    'child' => 'transaction_histories',
    'col' => 'account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(10) unsigned',
    'why' => 'cash row -> account',
  ),
  31 => 
  array (
    'child' => 'transaction_histories',
    'col' => 'payment_method_id',
    'parent' => 'payment_methods',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(10) unsigned',
    'why' => 'cash row -> method',
  ),
  32 => 
  array (
    'child' => 'transaction_histories',
    'col' => 'reconciliation_id',
    'parent' => 'bank_reconciliations',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'bigint(20) unsigned',
    'why' => 'cash row -> statement',
  ),
  33 => 
  array (
    'child' => 'bank_reconciliations',
    'col' => 'account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'bigint(20) unsigned',
    'why' => 'statement -> account',
  ),
  34 => 
  array (
    'child' => 'cheques',
    'col' => 'account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'bigint(20) unsigned',
    'why' => 'cheque -> account',
  ),
  35 => 
  array (
    'child' => 'accounts',
    'col' => 'payment_method_id',
    'parent' => 'payment_methods',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(11)',
    'why' => 'account -> method',
  ),
  36 => 
  array (
    'child' => 'customer_advances',
    'col' => 'account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(10) unsigned',
    'why' => '',
  ),
  37 => 
  array (
    'child' => 'customer_due_payments',
    'col' => 'account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(10) unsigned',
    'why' => '',
  ),
  38 => 
  array (
    'child' => 'supplier_advances',
    'col' => 'account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(10) unsigned',
    'why' => '',
  ),
  39 => 
  array (
    'child' => 'supplier_due_payments',
    'col' => 'account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(10) unsigned',
    'why' => '',
  ),
  40 => 
  array (
    'child' => 'deposits',
    'col' => 'account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(10) unsigned',
    'why' => '',
  ),
  41 => 
  array (
    'child' => 'withdrawals',
    'col' => 'account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(10) unsigned',
    'why' => '',
  ),
  42 => 
  array (
    'child' => 'settlements',
    'col' => 'account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(10) unsigned',
    'why' => '',
  ),
  43 => 
  array (
    'child' => 'account_transfers',
    'col' => 'account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(10) unsigned',
    'why' => '',
  ),
  44 => 
  array (
    'child' => 'account_transfers',
    'col' => 'from_account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(10) unsigned',
    'why' => '',
  ),
  45 => 
  array (
    'child' => 'expense_payment_histories',
    'col' => 'account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(11)',
    'why' => '',
  ),
  46 => 
  array (
    'child' => 'expense_payment_histories',
    'col' => 'expense_id',
    'parent' => 'expenses',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(11)',
    'why' => '',
  ),
  47 => 
  array (
    'child' => 'expense_details',
    'col' => 'expense_id',
    'parent' => 'expenses',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(11)',
    'why' => 'line -> expense',
  ),
  48 => 
  array (
    'child' => 'service_invoice_payments',
    'col' => 'service_invoice_id',
    'parent' => 'service_invoices',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(10) unsigned',
    'why' => '',
  ),
  49 => 
  array (
    'child' => 'service_invoice_payments',
    'col' => 'account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(10) unsigned',
    'why' => '',
  ),
  50 => 
  array (
    'child' => 'service_invoices',
    'col' => 'customer_id',
    'parent' => 'users',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(10) unsigned',
    'why' => '',
  ),
  51 => 
  array (
    'child' => 'salary_payment_histories',
    'col' => 'salary_generate_id',
    'parent' => 'salary_generates',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(11)',
    'why' => '',
  ),
  52 => 
  array (
    'child' => 'salary_payment_histories',
    'col' => 'account_id',
    'parent' => 'accounts',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(11)',
    'why' => '',
  ),
  53 => 
  array (
    'child' => 'salary_generates',
    'col' => 'employee_id',
    'parent' => 'employees',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(11)',
    'why' => '',
  ),
  54 => 
  array (
    'child' => 'loan_returns',
    'col' => 'loan_id',
    'parent' => 'loans',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'bigint(20) unsigned',
    'why' => '',
  ),
  55 => 
  array (
    'child' => 'festival_bonus_details',
    'col' => 'festival_bonus_id',
    'parent' => 'festival_bonuses',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'bigint(20) unsigned',
    'why' => '',
  ),
  56 => 
  array (
    'child' => 'festival_bonus_payments',
    'col' => 'festival_bonus_detail_id',
    'parent' => 'festival_bonus_details',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'bigint(20) unsigned',
    'why' => '',
  ),
  57 => 
  array (
    'child' => 'depreciation_runs',
    'col' => 'asset_id',
    'parent' => 'assets',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'bigint(20) unsigned',
    'why' => '',
  ),
  58 => 
  array (
    'child' => 'product_stocks',
    'col' => 'product_id',
    'parent' => 'products',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'int(10) unsigned',
    'why' => '',
  ),
  59 => 
  array (
    'child' => 'product_stocks',
    'col' => 'purchase_detail_id',
    'parent' => 'purchase_details',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 2,
    'from' => 'bigint(20) unsigned',
    'why' => '',
  ),
  60 => 
  array (
    'child' => 'permission_role',
    'col' => 'permission_id',
    'parent' => 'permissions',
    'pcol' => 'id',
    'del' => 'CASCADE',
    'tier' => 1,
    'from' => 'bigint(20) unsigned',
    'why' => 'pure link row',
  ),
  61 => 
  array (
    'child' => 'permission_role',
    'col' => 'role_id',
    'parent' => 'roles',
    'pcol' => 'id',
    'del' => 'CASCADE',
    'tier' => 1,
    'from' => 'bigint(20) unsigned',
    'why' => 'pure link row',
  ),
  62 => 
  array (
    'child' => 'admins',
    'col' => 'role_id',
    'parent' => 'roles',
    'pcol' => 'id',
    'del' => 'RESTRICT',
    'tier' => 1,
    'from' => 'int(10) unsigned',
    'why' => 'admin -> role',
  ),
);

    private function name(array $f): string
    {
        return substr('fk_'.$f['child'].'_'.$f['col'], 0, 64);
    }

    private function wanted(): array
    {
        return array_values(array_filter(self::FKS, fn ($f) => $f['tier'] <= self::TIER));
    }

    public function up(): void
    {
        $problems = [];
        foreach ($this->wanted() as $f) {
            if (! Schema::hasColumn($f['child'], $f['col']) || ! Schema::hasColumn($f['parent'], $f['pcol'])) {
                $problems[] = "missing {$f['child']}.{$f['col']} or {$f['parent']}.{$f['pcol']}";
                continue;
            }
            if ($this->exists($f)) { continue; }
            $zero = DB::selectOne("select count(*) c from `{$f['child']}` where `{$f['col']}` = 0")->c;
            $neg  = DB::selectOne("select count(*) c from `{$f['child']}` where `{$f['col']}` < 0")->c;
            $orph = DB::selectOne("select count(*) c from `{$f['child']}` x where x.`{$f['col']}` is not null and x.`{$f['col']}` <> 0
                      and not exists (select 1 from `{$f['parent']}` p where p.`{$f['pcol']}` = x.`{$f['col']}`)")->c;
            if ($zero + $neg + $orph > 0) {
                $problems[] = "{$f['child']}.{$f['col']}: zero=$zero negative=$neg orphan=$orph";
            }
        }
        if ($problems) {
            throw new RuntimeException("DB-01 preflight failed, nothing changed:\n  ".implode("\n  ", $problems));
        }

        foreach ($this->wanted() as $f) {
            if ($this->exists($f)) { continue; }
            $this->align($f, 'BIGINT UNSIGNED');
            DB::statement(sprintf(
                'ALTER TABLE `%s` ADD CONSTRAINT `%s` FOREIGN KEY (`%s`) REFERENCES `%s` (`%s`) ON DELETE %s ON UPDATE RESTRICT',
                $f['child'], $this->name($f), $f['col'], $f['parent'], $f['pcol'], $f['del']
            ));
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->wanted()) as $f) {
            if ($this->exists($f)) {
                DB::statement("ALTER TABLE `{$f['child']}` DROP FOREIGN KEY `{$this->name($f)}`");
            }
        }
        foreach (array_reverse($this->wanted()) as $f) {
            $this->align($f, $f['from']);              // back to int(11) / int(10) unsigned
        }
    }

    private function exists(array $f): bool
    {
        return (bool) DB::selectOne(
            'select 1 x from information_schema.referential_constraints where constraint_schema = database() and table_name = ? and constraint_name = ?',
            [$f['child'], $this->name($f)]
        );
    }

    /** change only the type; keep NULL-ability, default and comment exactly. Several FKs on one column are fine: it is a no-op the second time. */
    private function align(array $f, string $type): void
    {
        $m = DB::selectOne(
            'select column_type ct, is_nullable n, column_default d, column_comment cm from information_schema.columns
              where table_schema = database() and table_name = ? and column_name = ?', [$f['child'], $f['col']]);
        $norm = fn ($s) => preg_replace('/\s+/', '', strtolower($s));
        if ($norm($m->ct) === $norm($type) || ($norm($type) === 'bigintunsigned' && $norm($m->ct) === 'bigint(20)unsigned')) {
            return;
        }
        $null = $m->n === 'YES' ? 'NULL' : 'NOT NULL';
        if ($m->n === 'YES' && ($m->d === null || strtoupper((string) $m->d) === 'NULL')) { $def = 'DEFAULT NULL'; }
        elseif ($m->d === null) { $def = ''; }
        else { $def = 'DEFAULT '.DB::getPdo()->quote((string) $m->d); }
        $cm = $m->cm !== '' ? ' COMMENT '.DB::getPdo()->quote($m->cm) : '';
        DB::statement("ALTER TABLE `{$f['child']}` MODIFY `{$f['col']}` $type $null $def$cm");
    }
};