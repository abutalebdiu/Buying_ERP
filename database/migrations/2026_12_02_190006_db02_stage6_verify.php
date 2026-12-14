<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** DB-02 stage 6 of 6: nothing may be left DOUBLE/FLOAT except the quantities in KEEP. No DDL. */
return new class extends Migration
{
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
        $left = [];
        foreach (DB::select("select table_name t, column_name c from information_schema.columns c
                 join information_schema.tables x using (table_schema, table_name)
                 where table_schema = database() and x.table_type = 'BASE TABLE' and data_type in ('double','float')") as $r) {
            if (! in_array("$r->t.$r->c", self::KEEP, true)) { $left[] = "$r->t.$r->c"; }
        }
        if ($left) {
            throw new RuntimeException('DB-02 incomplete, still DOUBLE/FLOAT: '.implode(', ', $left));
        }
    }

    public function down(): void {}
};