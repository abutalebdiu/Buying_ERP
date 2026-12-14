<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DB-02 stage 2 of 5: sales and parties - money columns DOUBLE -> DECIMAL.
 *
 * Never changes a stored value: every column is proved first with
 * CAST(col AS DECIMAL(20,s)) = col on every row, and compared again after (row count and column sum).
 * One ALTER per table, so a table is either wholly old or wholly new. Idempotent (a column already
 * of the target type is skipped). down() restores the original types. NULL / NOT NULL / DEFAULT kept.
 * Quantities stay DOUBLE on purpose (see KEEP).
 * MariaDB DDL commits implicitly: there is no transaction to roll back, hence the preflight.
 */
return new class extends Migration
{
    /** table => column => [target type, original type] */
    private const PLAN = array (
  'orders' => 
  array (
    'commission' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(20,2)',
    ),
    'commission_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'purchase_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'sub_total' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'discount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'discount_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'vat' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'vat_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'ait' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(10,2)',
    ),
    'ait_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'totalamount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'return_purchase_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'return_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'net_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'profit' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'advance_paid_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
    'paid_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'order_due' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
    'due_adjusted' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
    'previous_due' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
    'customer_due' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
    'total_due' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
  ),
  'order_details' => 
  array (
    'purchase_price' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'purchase_total' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'price' => 
    array (
      0 => 'DECIMAL(20,4)',
      1 => 'double',
    ),
    'amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
  ),
  'order_payments' => 
  array (
    'less_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'vat_deducted_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
    'ait_deducted_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
    'other_less_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
    'advance_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
    'amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
    'total_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
  ),
  'order_returns' => 
  array (
    'purchase_total' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'discount_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'vat_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'ait_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'totalamount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
  ),
  'order_return_details' => 
  array (
    'purchase_price' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'purchase_total' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'price' => 
    array (
      0 => 'DECIMAL(20,4)',
      1 => 'double',
    ),
    'amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
  ),
  'order_return_payments' => 
  array (
    'amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
  ),
  'quotations' => 
  array (
    'sub_total' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'discount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'discount_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'ait' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'ait_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'vat' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'vat_amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'totalamount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'previous_due' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
    'total_due' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
  ),
  'quotation_details' => 
  array (
    'purchase_price' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'price' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
  ),
  'users' => 
  array (
    'amount' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'opening' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double(30,2)',
    ),
    'opening_due' => 
    array (
      0 => 'DECIMAL(20,2)',
      1 => 'double',
    ),
  ),
);

    /** quantities and counts, deliberately left DOUBLE */
    private const KEEP = array (
  0 => 'dinos.one_qty',
  1 => 'dinos.two_qty',
  2 => 'dinos.five_qty',
  3 => 'dinos.ten_qty',
  4 => 'dinos.twenty_qty',
  5 => 'dinos.fifty_qty',
  6 => 'dinos.hundred_qty',
  7 => 'dinos.two_hundred_qty',
  8 => 'dinos.five_hundred_qty',
  9 => 'dinos.thousand_qty',
  10 => 'order_details.qty',
  11 => 'order_return_details.qty',
  12 => 'purchase_details.qty',
  13 => 'purchase_return_details.qty',
  14 => 'requisitions.total_qty',
  15 => 'requisition_details.qty',
  16 => 'requisition_details.sold_qty',
  17 => 'requisition_details.returned_qty',
);

    public function up(): void
    {
        foreach (self::PLAN as $table => $cols) {
            if (! Schema::hasTable($table)) { continue; }
            $this->assertNoNewMoneyColumns($table, $cols);
            $this->convert($table, $cols, true);
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::PLAN, true) as $table => $cols) {
            if (! Schema::hasTable($table)) { continue; }
            $this->convert($table, $cols, false);
        }
    }

    private function meta(string $table, string $col): ?object
    {
        return DB::selectOne(
            'select column_type ct, data_type dt, is_nullable n, column_default d, column_comment cm
               from information_schema.columns where table_schema = database() and table_name = ? and column_name = ?',
            [$table, $col]
        );
    }

    /** A float/double column that is in neither PLAN nor KEEP means the plan is stale: stop, regenerate. */
    private function assertNoNewMoneyColumns(string $table, array $cols): void
    {
        $now = DB::select(
            "select column_name c from information_schema.columns
              where table_schema = database() and table_name = ? and data_type in ('double','float')", [$table]);
        foreach ($now as $r) {
            if (! isset($cols[$r->c]) && ! in_array("$table.$r->c", self::KEEP, true)) {
                throw new RuntimeException("DB-02 plan is stale: $table.$r->c is DOUBLE/FLOAT and not in the plan. Regenerate with gen_db02.php.");
            }
        }
    }

    private function same(string $a, string $b): bool
    {
        $n = fn ($s) => preg_replace('/\s+/', '', strtolower($s));

        return $n($a) === $n($b);
    }

    private function convert(string $table, array $cols, bool $forward): void
    {
        $clauses = [];
        $checks = [];

        foreach ($cols as $col => [$to, $from]) {
            $m = $this->meta($table, $col);
            if (! $m) { continue; }
            $target = $forward ? $to : $from;
            if ($this->same($m->ct, $target) || ($forward && $this->same($m->ct, str_replace('BIGINT UNSIGNED', 'bigint(20) unsigned', $to)))) {
                continue;                                   // already there: idempotent
            }
            if ($forward) {
                $checks[$col] = [$m, $to];
            }
            $null = $m->n === 'YES' ? 'NULL' : 'NOT NULL';
            $d = $m->d;
            if ($m->n === 'YES' && ($d === null || strtoupper((string) $d) === 'NULL')) { $def = 'DEFAULT NULL'; }
            elseif ($d === null) { $def = ''; }
            else { $def = 'DEFAULT '.DB::getPdo()->quote((string) $d); }
            $cm = $m->cm !== '' ? ' COMMENT '.DB::getPdo()->quote($m->cm) : '';
            $clauses[] = "MODIFY `$col` $target $null $def$cm";
        }

        if (! $clauses) { return; }

        $before = [];
        $rows = (int) DB::table($table)->count();
        foreach ($cols as $col => $_) {
            if (! $this->meta($table, $col)) { continue; }
            $before[$col] = $this->fingerprint($table, $col);
        }

        if ($forward) {
            foreach ($checks as $col => [$m, $to]) {
                $this->assertLossless($table, $col, $m, $to);
            }
        }

        DB::statement("ALTER TABLE `$table` ".implode(', ', $clauses));

        if ((int) DB::table($table)->count() !== $rows) {
            throw new RuntimeException("DB-02: row count of $table changed during ALTER");
        }
        foreach ($before as $col => $was) {
            if ($this->fingerprint($table, $col) !== $was) {
                throw new RuntimeException("DB-02: $table.$col changed value during the type change ($was -> ".$this->fingerprint($table, $col).')');
            }
        }
    }

    /** sum of values at 4 places + count of non-null: identical before and after or something was rounded */
    private function fingerprint(string $table, string $col): string
    {
        $m = $this->meta($table, $col);
        $v = $m->dt === 'varchar' ? "CAST(`$col` AS DECIMAL(38,4))" : "CAST(`$col` AS DECIMAL(38,4))";
        $r = DB::selectOne("select count(`$col`) c, coalesce(sum($v), 0) s from `$table`");

        return $r->c.'|'.number_format((float) $r->s, 4, '.', '');
    }

    private function assertLossless(string $table, string $col, object $m, string $to): void
    {
        if ($to === 'BIGINT UNSIGNED') {
            $bad = DB::selectOne("select count(*) c from `$table` where `$col` is not null and (`$col` < 0 or `$col` <> floor(`$col`))")->c;
        } elseif ($m->dt === 'varchar') {
            $scale = (int) substr($to, strpos($to, ',') + 1, -1);
            $bad = DB::selectOne("select count(*) c from `$table` where `$col` is not null and (`$col` not regexp '^-?[0-9]+(\\\\.[0-9]+)?$' or CAST(`$col` AS DECIMAL(20,$scale)) <> CAST(`$col` AS DOUBLE))")->c;
        } else {
            $dec = substr($to, 0, -1);                       // DECIMAL(20,2) -> DECIMAL(20,2
            $bad = DB::selectOne("select count(*) c from `$table` where CAST(`$col` AS $dec)) <> `$col`")->c;
        }
        if ($bad > 0) {
            throw new RuntimeException("DB-02: $table.$col has $bad row(s) the type $to would round or reject. Nothing was changed for this table; decide a wider scale.");
        }
    }
};